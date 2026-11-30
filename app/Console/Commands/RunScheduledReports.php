<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\ReportController;
use App\Models\EmailLog;
use App\Models\ExportBatch;
use App\Models\ScheduledReport;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class RunScheduledReports extends Command
{
    protected $signature = 'reports:run-scheduled';

    protected $description = 'Run due scheduled reports and email CSV results to recipients';

    public function handle(ReportController $reports): int
    {
        $jobLog = \App\Support\JobRunLogger::begin('reports:run-scheduled');

        try {
            $this->runDue($reports);
            \App\Support\JobRunLogger::finish($jobLog);
        } catch (\Throwable $e) {
            \App\Support\JobRunLogger::finish($jobLog, false, \Illuminate\Support\Str::limit($e->getMessage(), 1000));
            throw $e;
        }

        return self::SUCCESS;
    }

    private function runDue(ReportController $reports): void
    {
        $due = ScheduledReport::where('is_active', true)
            ->where('next_run_at', '<=', now())
            ->get();

        foreach ($due as $schedule) {
            try {
                $this->runOne($schedule, $reports);
            } catch (\Throwable $e) {
                report($e);
                ExportBatch::create([
                    'institution_id' => $schedule->institution_id,
                    'user_id' => $schedule->created_by,
                    'report_key' => $schedule->report_key,
                    'format' => 'csv',
                    'params' => $schedule->params,
                    'row_count' => 0,
                    'status' => 'failed',
                    'error' => \Illuminate\Support\Str::limit($e->getMessage(), 1000),
                ]);
                $schedule->update(['next_run_at' => $this->nextRun($schedule)]);
            }
        }
    }

    private function runOne(ScheduledReport $schedule, ReportController $reports): void
    {
        $creator = $schedule->creator;
        if (! $creator) {
            throw new \RuntimeException('Schedule creator no longer exists.');
        }

        $params = $schedule->params;
        $params = is_string($params) ? (json_decode($params, true) ?: []) : ($params ?? []);

        $request = Request::create('/admin/reports/'.$schedule->report_key, 'GET', $params);
        $request->setUserResolver(fn () => $creator);

        $result = $reports->run($schedule->report_key, $request);
        $csv = $this->toCsv($result['columns'], $result['rows']);
        $filename = str_replace('.', '-', $schedule->report_key).'-'.now()->format('Ymd-His').'.csv';

        $path = 'report-exports/'.$schedule->institution_id.'/'.$filename;
        Storage::disk('local')->put($path, $csv);

        $batch = ExportBatch::create([
            'institution_id' => $schedule->institution_id,
            'user_id' => $schedule->created_by,
            'report_key' => $schedule->report_key,
            'format' => 'csv',
            'params' => $params,
            'row_count' => count($result['rows']),
            'status' => 'completed',
        ]);

        foreach ($schedule->recipients ?? [] as $recipient) {
            $this->email($schedule, $recipient, $filename, $csv);
        }

        $schedule->update([
            'last_run_at' => now(),
            'next_run_at' => $this->nextRun($schedule),
        ]);

        Audit::record('report.schedule.run', $schedule, null, [
            'report' => $schedule->report_key,
            'rows' => count($result['rows']),
            'batch' => $batch->id,
        ], null);

        $this->info("Ran {$schedule->report_key} ({$schedule->name}): ".count($result['rows']).' rows.');
    }

    private function email(ScheduledReport $schedule, string $recipient, string $filename, string $csv): void
    {
        if (! Settings::bool('notifications_email_enabled', true, $schedule->institution_id)) {
            return;
        }

        try {
            Mail::raw("Scheduled report: {$schedule->name}\n\nAttached CSV export.", function ($message) use ($recipient, $schedule, $filename, $csv) {
                $message->to($recipient)
                    ->subject("[{$schedule->name}] scheduled report")
                    ->attachData($csv, $filename, ['mime' => 'text/csv']);
            });
            EmailLog::create([
                'institution_id' => $schedule->institution_id,
                'recipient' => $recipient,
                'subject' => "[{$schedule->name}] scheduled report",
                'mailer' => config('mail.default'),
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            EmailLog::create([
                'institution_id' => $schedule->institution_id,
                'recipient' => $recipient,
                'subject' => "[{$schedule->name}] scheduled report",
                'mailer' => config('mail.default'),
                'status' => 'failed',
                'error' => \Illuminate\Support\Str::limit($e->getMessage(), 1000),
            ]);
        }
    }

    private function toCsv(array $columns, array $rows): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $columns);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv === false ? '' : $csv;
    }

    private function nextRun(ScheduledReport $schedule): \Carbon\Carbon
    {
        return match ($schedule->frequency) {
            'weekly' => now()->addWeek(),
            'monthly' => now()->addMonth(),
            default => now()->addDay(),
        };
    }
}

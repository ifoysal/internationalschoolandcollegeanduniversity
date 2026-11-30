<?php

namespace App\Support;

use App\Models\BackgroundJobLog;

class JobRunLogger
{
    public static function begin(string $jobName, ?string $queue = 'schedule', ?array $payload = null): BackgroundJobLog
    {
        return BackgroundJobLog::create([
            'job_name' => $jobName,
            'queue' => $queue,
            'status' => 'running',
            'payload' => $payload,
            'started_at' => now(),
        ]);
    }

    public static function finish(BackgroundJobLog $log, bool $ok = true, ?string $error = null): void
    {
        $log->update([
            'status' => $ok ? 'completed' : 'failed',
            'finished_at' => now(),
            'error' => $error,
        ]);
    }
}

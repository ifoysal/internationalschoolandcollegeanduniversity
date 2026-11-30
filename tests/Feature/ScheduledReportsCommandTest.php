<?php

namespace Tests\Feature;

use App\Models\EmailLog;
use App\Models\ExportBatch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ScheduledReport;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduledReportsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_schedule_runs_exports_and_emails(): void
    {
        Mail::fake();
        Storage::fake('local');

        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $role = Role::create(['institution_id' => null, 'key' => 't_'.uniqid(), 'name' => 'T', 'is_system' => false]);
        $perm = Permission::firstOrCreate(['key' => 'reports.view'], ['module' => 'reports', 'description' => 'r']);
        $role->permissions()->attach($perm->id);
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        UserRole::create(['user_id' => $user->id, 'role_id' => $role->id, 'starts_on' => now()->subDay()->toDateString()]);

        $schedule = ScheduledReport::create([
            'institution_id' => $institution->id,
            'name' => 'Daily students',
            'report_key' => 'academic.students-by-class',
            'frequency' => 'daily',
            'recipients' => ['admin@example.com'],
            'is_active' => true,
            'next_run_at' => now()->subHour(),
            'created_by' => $user->id,
        ]);

        Artisan::call('reports:run-scheduled');

        $this->assertNotNull($schedule->fresh()->last_run_at);
        $this->assertTrue($schedule->fresh()->next_run_at->isFuture());

        $batch = ExportBatch::sole();
        $this->assertSame('completed', $batch->status);
        $this->assertSame('academic.students-by-class', $batch->report_key);

        $this->assertSame(1, EmailLog::where('recipient', 'admin@example.com')->where('status', 'sent')->count());
        $this->assertNotEmpty(Storage::disk('local')->allFiles('report-exports'));
    }

    public function test_not_due_schedule_is_skipped(): void
    {
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        ScheduledReport::create([
            'institution_id' => $institution->id,
            'name' => 'Future', 'report_key' => 'academic.students-by-class',
            'frequency' => 'daily', 'is_active' => true,
            'next_run_at' => now()->addDay(), 'created_by' => $user->id,
        ]);

        Artisan::call('reports:run-scheduled');

        $this->assertSame(0, ExportBatch::count());
    }

    public function test_failing_report_marks_batch_failed_and_continues(): void
    {
        Mail::fake();
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        ScheduledReport::create([
            'institution_id' => $institution->id,
            'name' => 'Bad', 'report_key' => 'nonexistent.report',
            'frequency' => 'daily', 'is_active' => true,
            'next_run_at' => now()->subHour(), 'created_by' => $user->id,
        ]);

        Artisan::call('reports:run-scheduled');

        $batch = ExportBatch::sole();
        $this->assertSame('failed', $batch->status);
        $this->assertNotNull($batch->error);
    }
}

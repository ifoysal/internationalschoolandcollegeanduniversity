<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Message;
use App\Models\MessageParticipant;
use App\Models\MessageThread;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMessagingTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
    }

    private function userWithPermissions(array $permissionKeys, ?Institution $institution = null): User
    {
        $institution ??= $this->institution;
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($permissionKeys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function sender(): User
    {
        return $this->userWithPermissions(['messaging.view', 'messaging.send']);
    }

    public function test_inbox_requires_permission(): void
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);

        $this->actingAs($user)->get('/admin/inbox')->assertForbidden();
    }

    public function test_create_thread_adds_participants_and_message(): void
    {
        $sender = $this->sender();
        $recipient = $this->sender();

        $this->actingAs($sender)->post('/admin/inbox', [
            'subject' => 'Fee query',
            'body' => 'Please check my fee.',
            'participant_ids' => [$recipient->id],
        ])->assertRedirect();

        $thread = MessageThread::sole();
        $this->assertSame($sender->id, $thread->created_by);
        $this->assertSame(2, MessageParticipant::where('message_thread_id', $thread->id)->count());
        $this->assertSame(1, Message::where('message_thread_id', $thread->id)->count());
    }

    public function test_participant_can_read_and_reply(): void
    {
        $sender = $this->sender();
        $recipient = $this->sender();

        $this->actingAs($sender)->post('/admin/inbox', [
            'subject' => 'Hello', 'body' => 'Hi there',
            'participant_ids' => [$recipient->id],
        ]);
        $thread = MessageThread::sole();

        $this->actingAs($recipient)->get("/admin/inbox/{$thread->id}")->assertOk();

        // Reply marks the replier's participant row as read.
        $this->actingAs($recipient)->post("/admin/inbox/{$thread->id}/reply", [
            'body' => 'Reply body',
        ])->assertRedirect();
        $this->assertSame(2, Message::count());
        $this->assertNotNull(
            MessageParticipant::where('message_thread_id', $thread->id)
                ->where('user_id', $recipient->id)->sole()->last_read_at
        );
    }

    public function test_non_participant_cannot_view_thread(): void
    {
        $sender = $this->sender();
        $outsider = $this->sender();

        $this->actingAs($sender)->post('/admin/inbox', [
            'subject' => 'Private', 'body' => 'Secret',
            'participant_ids' => [$this->sender()->id],
        ]);
        $thread = MessageThread::sole();

        $this->actingAs($outsider)->get("/admin/inbox/{$thread->id}")->assertForbidden();
        $this->actingAs($outsider)->post("/admin/inbox/{$thread->id}/reply", ['body' => 'x'])->assertForbidden();
    }

    public function test_cross_institution_thread_not_found(): void
    {
        $other = Institution::create(['name_en' => 'Other Inst', 'status' => 'active']);
        $sender = $this->sender();
        $foreign = $this->sender();

        $thread = MessageThread::create([
            'institution_id' => $other->id, 'subject' => 'X', 'created_by' => $sender->id,
        ]);
        MessageParticipant::create(['message_thread_id' => $thread->id, 'user_id' => $sender->id]);

        $this->actingAs($sender)->get("/admin/inbox/{$thread->id}")->assertNotFound();
    }

    public function test_store_rejects_foreign_participant(): void
    {
        $sender = $this->sender();
        $foreign = User::factory()->create([
            'institution_id' => Institution::create(['name_en' => 'X', 'status' => 'active'])->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);

        $this->actingAs($sender)->post('/admin/inbox', [
            'subject' => 'Bad', 'body' => 'Bad', 'participant_ids' => [$foreign->id],
        ])->assertStatus(422);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelComplaint;
use App\Models\HostelRoom;
use App\Models\HostelVisitor;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminHostelTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys): User
    {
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
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function officer(): User
    {
        return $this->userWithPermissions([
            'hostel.view', 'hostel.manage', 'hostel.allocate', 'hostel.services',
        ]);
    }

    private function makeBed(): array
    {
        $hostel = Hostel::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'code' => 'H-'.uniqid(), 'name_en' => 'Test Hostel',
            'type' => 'boys', 'status' => 'active',
        ]);
        $building = HostelBuilding::create([
            'hostel_id' => $hostel->id, 'code' => 'A', 'name_en' => 'Building A', 'status' => 'active',
        ]);
        $room = HostelRoom::create([
            'hostel_building_id' => $building->id, 'room_no' => '101',
            'type' => 'shared', 'capacity' => 2, 'status' => 'active',
        ]);
        $bed = HostelBed::create([
            'hostel_room_id' => $room->id, 'bed_no' => 'B1',
            'monthly_fee_poisha' => 300000, 'status' => 'available',
        ]);

        return [$hostel, $building, $room, $bed];
    }

    private function makeStudent(): Student
    {
        return Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);
    }

    public function test_hostel_crud_and_nested_structure(): void
    {
        $user = $this->officer();

        $this->actingAs($user)->post(route('admin.hostels.store'), [
            'campus_id' => $this->campus->id, 'code' => 'HB-1',
            'name_en' => 'Hazi Hostel', 'type' => 'boys',
        ])->assertRedirect();

        $hostel = Hostel::where('code', 'HB-1')->firstOrFail();
        $this->assertSame($this->institution->id, $hostel->institution_id);

        $this->actingAs($user)->post(route('admin.hostels.buildings.store', $hostel), [
            'code' => 'B1', 'name_en' => 'North Wing', 'floors' => 3,
        ])->assertRedirect();
        $building = $hostel->buildings()->firstOrFail();

        $this->actingAs($user)->post(route('admin.hostels.rooms.store', $hostel), [
            'hostel_building_id' => $building->id, 'room_no' => '201',
            'type' => 'shared', 'capacity' => 3, 'monthly_fee' => '2500.00',
        ])->assertRedirect();
        $room = HostelRoom::firstOrFail();
        $this->assertSame(250000, $room->monthly_fee_poisha);

        $this->actingAs($user)->post(route('admin.hostels.beds.store', $hostel), [
            'hostel_room_id' => $room->id, 'bed_no' => 'A',
        ])->assertRedirect();
        $this->assertDatabaseHas('hostel_beds', ['bed_no' => 'A', 'status' => 'available']);

        $this->actingAs($user)->get(route('admin.hostels.show', $hostel))->assertOk();

        // Cross-hostel room injection is rejected.
        [$other] = $this->makeBed();
        $otherRoom = HostelRoom::whereHas('building', fn ($q) => $q->where('hostel_id', $other->id))->firstOrFail();
        $this->actingAs($user)->post(route('admin.hostels.beds.store', $hostel), [
            'hostel_room_id' => $otherRoom->id, 'bed_no' => 'X',
        ])->assertStatus(422);
    }

    public function test_bed_allocation_lifecycle(): void
    {
        $user = $this->officer();
        [$hostel, , , $bed] = $this->makeBed();
        $student = $this->makeStudent();

        $this->actingAs($user)->post(route('admin.hostel-allocations.store'), [
            'student_id' => $student->id, 'hostel_bed_id' => $bed->id,
            'allocated_on' => now()->toDateString(),
        ])->assertRedirect(route('admin.hostel-allocations.index'));

        $allocation = HostelAllocation::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('active', $allocation->status);
        $this->assertSame('occupied', $bed->fresh()->status);
        $this->assertSame(300000, $allocation->monthly_fee_poisha); // bed fee default

        // Second active allocation for same student rejected.
        $student2 = $this->makeStudent();
        $this->actingAs($user)->post(route('admin.hostel-allocations.store'), [
            'student_id' => $student->id, 'hostel_bed_id' => $bed->id,
            'allocated_on' => now()->toDateString(),
        ])->assertStatus(422);

        // Vacate frees the bed.
        $this->actingAs($user)->delete(route('admin.hostel-allocations.destroy', $allocation))
            ->assertRedirect();
        $this->assertSame('vacated', $allocation->fresh()->status);
        $this->assertSame('available', $bed->fresh()->status);

        // Now a different student can take the bed.
        $this->actingAs($user)->post(route('admin.hostel-allocations.store'), [
            'student_id' => $student2->id, 'hostel_bed_id' => $bed->id,
            'allocated_on' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('occupied', $bed->fresh()->status);
    }

    public function test_hostel_services(): void
    {
        $user = $this->officer();
        [$hostel, , , $bed] = $this->makeBed();
        $student = $this->makeStudent();
        $allocation = HostelAllocation::create([
            'institution_id' => $this->institution->id,
            'student_id' => $student->id, 'hostel_bed_id' => $bed->id,
            'allocated_on' => now()->toDateString(), 'status' => 'active',
        ]);

        // Visitor log + checkout
        $this->actingAs($user)->post(route('admin.hostel-ops.visitors.store'), [
            'hostel_id' => $hostel->id, 'hostel_allocation_id' => $allocation->id,
            'visitor_name' => 'Father', 'relation' => 'Parent',
        ])->assertRedirect();
        $visitor = HostelVisitor::firstOrFail();
        $this->actingAs($user)->post(route('admin.hostel-ops.visitors.checkout', $visitor))
            ->assertRedirect();
        $this->assertNotNull($visitor->fresh()->out_at);

        // Attendance mark
        $this->actingAs($user)->post(route('admin.hostel-ops.attendance.store'), [
            'att_date' => now()->toDateString(),
            'records' => [$allocation->id => 'present'],
        ])->assertRedirect();
        $this->assertDatabaseHas('hostel_attendance', [
            'hostel_allocation_id' => $allocation->id, 'status' => 'present',
        ]);

        // Complaint lifecycle
        $this->actingAs($user)->post(route('admin.hostel-ops.complaints.store'), [
            'hostel_id' => $hostel->id, 'student_id' => $student->id,
            'subject' => 'Water shortage', 'priority' => 'high',
        ])->assertRedirect();
        $complaint = HostelComplaint::firstOrFail();
        $this->actingAs($user)->post(route('admin.hostel-ops.complaints.decide', $complaint), [
            'decision' => 'resolved', 'resolution' => 'Tank cleaned.',
        ])->assertRedirect();
        $this->assertSame('resolved', $complaint->fresh()->status);
    }

    public function test_hostel_requires_permission(): void
    {
        $user = $this->userWithPermissions(['announcements.view']);

        $this->actingAs($user)->get(route('admin.hostels.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.hostel-allocations.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.hostel-ops.visitors'))->assertForbidden();
    }

    public function test_hostel_ops_pages_render(): void
    {
        $user = $this->officer();
        [$hostel, $building, $room, $bed] = $this->makeBed();
        $student = $this->makeStudent();
        HostelAllocation::create([
            'institution_id' => $this->institution->id, 'student_id' => $student->id,
            'hostel_bed_id' => $bed->id, 'allocated_on' => now()->toDateString(), 'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('admin.hostel-ops.visitors'))->assertOk();
        $this->actingAs($user)->get(route('admin.hostel-ops.attendance'))->assertOk();
        $this->actingAs($user)->get(route('admin.hostel-ops.complaints'))->assertOk();
        $this->actingAs($user)->get(route('admin.hostels.show', $hostel))->assertOk();
    }
}

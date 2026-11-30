<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Driver;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStop;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTransportTest extends TestCase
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
        return $this->userWithPermissions(['transport.view', 'transport.manage', 'transport.assign']);
    }

    private function makeRouteWithStop(): array
    {
        $route = TransportRoute::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'code' => 'R-'.uniqid(), 'name_en' => 'Test Route',
            'direction' => 'both', 'monthly_fee_poisha' => 1500000, 'status' => 'active',
        ]);
        $stop = TransportStop::create([
            'institution_id' => $this->institution->id, 'name_en' => 'Stop A',
        ]);
        $routeStop = TransportRouteStop::create([
            'transport_route_id' => $route->id,
            'transport_stop_id' => $stop->id,
            'sequence' => 1, 'pickup_time' => '07:00', 'drop_time' => '15:00',
        ]);

        return [$route, $stop, $routeStop];
    }

    public function test_vehicle_crud(): void
    {
        $user = $this->officer();

        $this->actingAs($user)->post(route('admin.vehicles.store'), [
            'campus_id' => $this->campus->id,
            'vehicle_no' => 'DHA-1234', 'type' => 'bus', 'capacity' => 45,
            'registration_no' => 'REG-1', 'status' => 'active',
        ])->assertRedirect(route('admin.vehicles.index'));

        $vehicle = Vehicle::where('vehicle_no', 'DHA-1234')->firstOrFail();
        $this->assertSame($this->institution->id, $vehicle->institution_id);

        $this->actingAs($user)->put(route('admin.vehicles.update', $vehicle), [
            'vehicle_no' => 'DHA-1234', 'type' => 'minibus', 'capacity' => 30,
            'status' => 'maintenance',
        ])->assertRedirect(route('admin.vehicles.index'));
        $this->assertSame('maintenance', $vehicle->fresh()->status);

        $this->actingAs($user)->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertRedirect(route('admin.vehicles.index'));
        $this->assertSoftDeleted('vehicles', ['id' => $vehicle->id]);
    }

    public function test_driver_crud(): void
    {
        $user = $this->officer();

        $this->actingAs($user)->post(route('admin.drivers.store'), [
            'name' => 'Karim Driver', 'name_bn' => 'করিম ড্রাইভার',
            'phone' => '01700000000', 'license_no' => 'LIC-1', 'status' => 'active',
        ])->assertRedirect(route('admin.drivers.index'));

        $driver = Driver::where('license_no', 'LIC-1')->firstOrFail();

        $this->actingAs($user)->put(route('admin.drivers.update', $driver), [
            'name' => 'Karim Updated', 'status' => 'inactive',
        ])->assertRedirect(route('admin.drivers.index'));
        $this->assertSame('Karim Updated', $driver->fresh()->name);

        $this->actingAs($user)->delete(route('admin.drivers.destroy', $driver))
            ->assertRedirect(route('admin.drivers.index'));
        $this->assertSoftDeleted('drivers', ['id' => $driver->id]);
    }

    public function test_route_crud_and_fee_conversion(): void
    {
        $user = $this->officer();

        $this->actingAs($user)->post(route('admin.transport-routes.store'), [
            'campus_id' => $this->campus->id,
            'code' => 'R-01', 'name_en' => 'Mirpur Route', 'name_bn' => 'মিরপুর রুট',
            'direction' => 'both', 'distance_km' => 12.5,
            'monthly_fee' => '1500.00', 'status' => 'active',
        ])->assertRedirect();

        $route = TransportRoute::where('code', 'R-01')->firstOrFail();
        $this->assertSame(150000, $route->monthly_fee_poisha);
        $this->assertSame($this->institution->id, $route->institution_id);

        $this->actingAs($user)->get(route('admin.transport-routes.edit', $route))
            ->assertOk()->assertSee('Mirpur Route');
    }

    public function test_route_stop_management(): void
    {
        $user = $this->officer();
        [$route] = $this->makeRouteWithStop();

        // Add a new stop by name (creates the stop + pivot)
        $this->actingAs($user)->post(route('admin.transport-routes.stops.store', $route), [
            'stop_name_en' => 'New Stop', 'sequence' => 2,
            'pickup_time' => '07:30', 'drop_time' => '15:30',
        ])->assertRedirect();

        $this->assertSame(2, $route->routeStops()->count());
        $newPivot = $route->routeStops()->whereHas('stop', fn ($q) => $q->where('name_en', 'New Stop'))->firstOrFail();

        // Update sequence/times
        $this->actingAs($user)->put(route('admin.transport-routes.stops.update', [$route, $newPivot]), [
            'sequence' => 5, 'pickup_time' => '08:00',
        ])->assertRedirect();
        $this->assertSame(5, $newPivot->fresh()->sequence);

        // Remove the stop
        $this->actingAs($user)->delete(route('admin.transport-routes.stops.destroy', [$route, $newPivot]))
            ->assertRedirect();
        $this->assertDatabaseMissing('transport_route_stops', ['id' => $newPivot->id]);
    }

    public function test_allocation_create_update_and_end(): void
    {
        $user = $this->officer();
        [$route, $stop] = $this->makeRouteWithStop();
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);

        $this->actingAs($user)->post(route('admin.transport-allocations.store'), [
            'student_id' => $student->id,
            'transport_route_id' => $route->id,
            'transport_stop_id' => $stop->id,
            'allocated_on' => now()->toDateString(),
            'monthly_fee' => '1200.00', 'status' => 'active',
        ])->assertRedirect(route('admin.transport-allocations.index'));

        $allocation = StudentTransportAllocation::where('student_id', $student->id)->firstOrFail();
        $this->assertSame(120000, $allocation->monthly_fee_poisha);

        $this->actingAs($user)->put(route('admin.transport-allocations.update', $allocation), [
            'student_id' => $student->id,
            'transport_route_id' => $route->id,
            'transport_stop_id' => $stop->id,
            'allocated_on' => $allocation->allocated_on->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
            'status' => 'ended',
        ])->assertRedirect(route('admin.transport-allocations.index'));
        $this->assertSame('ended', $allocation->fresh()->status);
    }

    public function test_delete_guards(): void
    {
        $user = $this->officer();
        [$route, $stop] = $this->makeRouteWithStop();
        $vehicle = Vehicle::create([
            'institution_id' => $this->institution->id,
            'vehicle_no' => 'V-1', 'type' => 'bus', 'status' => 'active',
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);
        StudentTransportAllocation::create([
            'institution_id' => $this->institution->id,
            'student_id' => $student->id,
            'transport_route_id' => $route->id,
            'transport_stop_id' => $stop->id,
            'vehicle_id' => $vehicle->id,
            'allocated_on' => now()->toDateString(),
            'status' => 'active',
        ]);

        // Vehicle with active allocation cannot be deleted
        $this->actingAs($user)->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertStatus(422);
        $this->assertNotNull($vehicle->fresh());

        // Route with active allocation cannot be deleted
        $this->actingAs($user)->delete(route('admin.transport-routes.destroy', $route))
            ->assertStatus(422);
        $this->assertNotNull($route->fresh());

        // Stop pivot with active allocation cannot be removed
        $routeStop = TransportRouteStop::where('transport_route_id', $route->id)->firstOrFail();
        $this->actingAs($user)->delete(route('admin.transport-routes.stops.destroy', [$route, $routeStop]))
            ->assertStatus(422);
        $this->assertNotNull($routeStop->fresh());
    }

    public function test_transport_requires_permission(): void
    {
        $user = $this->userWithPermissions(['announcements.view']);

        $this->actingAs($user)->get(route('admin.vehicles.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.drivers.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.transport-routes.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.transport-allocations.index'))->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Roles and permissions are keyed by a `uuid` column; the API exposes it as
 * `id` and accepts it back in `permissionIds`.
 */
class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function superAdmin(): User
    {
        return tap(User::factory()->create())->assignRole('Super Admin');
    }

    private function permission(string $name): Permission
    {
        return Permission::create(['name' => $name, 'guard_name' => 'web']);
    }

    public function test_roles_are_listed_with_their_uuid_and_permissions(): void
    {
        $permission = $this->permission('view invoices');
        $role = Role::create(['name' => 'Accountant', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/roles?name=Accountant')
            ->assertOk()
            ->assertJsonPath('data.0.id', $role->uuid)
            ->assertJsonPath('data.0.permissions.0.id', $permission->uuid)
            ->assertJsonPath('data.0.permissions.0.name', 'view invoices');
    }

    public function test_the_picker_list_gives_every_role_its_own_uuid(): void
    {
        $role = Role::create(['name' => 'Accountant', 'guard_name' => 'web']);

        $ids = $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/roles?idAndName=true')
            ->assertOk()
            ->assertJsonMissingPath('data.0.permissions')
            ->json('data.*.id');

        $this->assertContains($role->uuid, $ids);
        $this->assertNotContains(null, $ids);
        $this->assertSame(count($ids), count(array_unique($ids)));
    }

    public function test_a_role_is_shown_by_its_uuid(): void
    {
        $role = Role::create(['name' => 'Caretaker', 'guard_name' => 'web']);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson("/api/roles/{$role->uuid}")
            ->assertOk()
            ->assertJsonPath('data.id', $role->uuid)
            ->assertJsonPath('data.name', 'Caretaker');
    }

    public function test_an_unknown_role_is_not_found(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/roles/does-not-exist')
            ->assertNotFound();
    }

    public function test_the_super_admin_creates_a_role_with_permission_uuids(): void
    {
        $permission = $this->permission('view tenants');

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->postJson('/api/roles', [
                'name' => 'Viewer',
                'permissionIds' => [$permission->uuid],
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertTrue(Role::findByName('Viewer', 'web')->hasPermissionTo('view tenants'));
    }

    public function test_unknown_permissions_are_rejected(): void
    {
        $this->actingAs($this->superAdmin(), 'sanctum')
            ->postJson('/api/roles', [
                'name' => 'Viewer',
                'permissionIds' => ['not-a-permission'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permissionIds.0');
    }

    public function test_a_role_can_be_resaved_with_its_own_name(): void
    {
        $first = $this->permission('view units');
        $second = $this->permission('update units');
        $role = Role::create(['name' => 'Manager', 'guard_name' => 'web']);
        $role->givePermissionTo($first);

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/roles/{$role->uuid}", [
                'name' => 'Manager',
                'permissionIds' => [$second->uuid],
            ])
            ->assertOk();

        $role->refresh();
        $this->assertFalse($role->hasPermissionTo('view units'));
        $this->assertTrue($role->hasPermissionTo('update units'));
    }

    public function test_a_role_cannot_take_another_roles_name(): void
    {
        Role::create(['name' => 'Manager', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Clerk', 'guard_name' => 'web']);

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/roles/{$role->uuid}", ['name' => 'Manager'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_renaming_without_permission_ids_keeps_the_permissions(): void
    {
        $role = Role::create(['name' => 'Clerk', 'guard_name' => 'web']);
        $role->givePermissionTo($this->permission('view payments'));

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/roles/{$role->uuid}", ['name' => 'Senior Clerk'])
            ->assertOk();

        $role->refresh();
        $this->assertSame('Senior Clerk', $role->name);
        $this->assertTrue($role->hasPermissionTo('view payments'));
    }

    public function test_the_super_admin_deletes_a_role(): void
    {
        $role = Role::create(['name' => 'Temp', 'guard_name' => 'web']);

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->deleteJson("/api/roles/{$role->uuid}")
            ->assertOk();

        $this->assertNull(Role::query()->find($role->uuid));
    }

    public function test_landlords_cannot_change_roles(): void
    {
        $role = Role::create(['name' => 'Temp', 'guard_name' => 'web']);
        $landlord = User::factory()->create();

        $this->actingAs($landlord, 'sanctum')
            ->putJson("/api/roles/{$role->uuid}", ['name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($landlord, 'sanctum')
            ->deleteJson("/api/roles/{$role->uuid}")
            ->assertForbidden();
    }
}

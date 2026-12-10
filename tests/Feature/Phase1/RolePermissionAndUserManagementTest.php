<?php

namespace Tests\Feature\Phase1;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(SchoolSettingsSeeder::class);
    }

    public function test_staff_access_follows_dynamic_spatie_permissions_not_hardcoded_roles(): void
    {
        $accountant = User::factory()->create(['phone' => '01766000001']);
        $accountant->assignRole('Accountant');

        Sanctum::actingAs($accountant);

        // Accountant lacks users.view by default
        $this->getJson('/api/v1/users')->assertForbidden();

        // Grant users.view dynamically to Accountant role
        $role = Role::findByName('Accountant', 'web');
        $role->givePermissionTo('users.view');
        $accountant->unsetRelation('roles')->unsetRelation('permissions');

        $this->getJson('/api/v1/users')->assertOk();
    }

    public function test_admin_can_create_user_with_mandatory_phone_and_optional_email(): void
    {
        $admin = User::factory()->create(['phone' => '01766000002']);
        $admin->assignRole('School Admin');
        Sanctum::actingAs($admin);

        // Missing phone fails validation
        $this->postJson('/api/v1/users', [
            'name' => 'No Phone User',
            'email' => 'nophone@example.com',
            'roles' => ['Teacher'],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        // Phone present + email omitted succeeds
        $res = $this->postJson('/api/v1/users', [
            'name' => 'Karim Uddin',
            'name_bn' => 'করিম উদ্দিন',
            'phone' => '01766000003',
            'email' => null,
            'roles' => ['Teacher'],
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.user.phone', '01766000003')
            ->assertJsonPath('data.user.email', null);

        $this->assertNotEmpty($res->json('data.temporary_password'));
    }

    public function test_last_active_super_admin_cannot_be_deactivated(): void
    {
        $superAdmin = User::factory()->create(['phone' => '01766000004']);
        $superAdmin->assignRole('Super Admin');

        $schoolAdmin = User::factory()->create(['phone' => '01766000005']);
        $schoolAdmin->assignRole('School Admin');

        Sanctum::actingAs($schoolAdmin);

        $this->patchJson("/api/v1/users/{$superAdmin->id}/status", [
            'is_active' => false,
            'reason' => 'Test attempt',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'LAST_SUPER_ADMIN');
    }

    public function test_admin_can_create_and_update_custom_role_dynamically(): void
    {
        $superAdmin = User::factory()->create(['phone' => '01766000006']);
        $superAdmin->assignRole('Super Admin');
        Sanctum::actingAs($superAdmin);

        $createRes = $this->postJson('/api/v1/roles', [
            'name' => 'Exam Controller',
            'permissions' => ['dashboard.view', 'exams.manage', 'marks.verify'],
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.name', 'Exam Controller');

        $roleId = $createRes->json('data.id');

        $this->putJson("/api/v1/roles/{$roleId}", [
            'name' => 'Chief Exam Controller',
            'permissions' => ['dashboard.view', 'exams.manage', 'marks.verify', 'results.publish'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Chief Exam Controller');
    }
}

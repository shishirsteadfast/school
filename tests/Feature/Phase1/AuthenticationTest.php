<?php

namespace Tests\Feature\Phase1;

use App\Domains\Identity\Services\AuthService;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(SchoolSettingsSeeder::class);
    }

    public function test_user_without_email_can_login_with_mandatory_phone_and_issue_token(): void
    {
        $user = User::factory()->create([
            'name' => 'Rafiqul Islam',
            'name_bn' => 'রফিকুল ইসলাম',
            'phone' => '01755000001',
            'email' => null,
            'login_id' => 'USR-101',
            'password' => Hash::make('Secret@123'),
        ]);
        $user->assignRole('Office Staff');

        $loginRes = $this->postJson('/api/v1/auth/token', [
            'identifier' => '01755000001',
            'password' => 'Secret@123',
        ]);

        $loginRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.phone', '01755000001')
            ->assertJsonPath('data.user.email', null);

        $token = $loginRes->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.phone', '01755000001');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.login.success',
            'actor_id' => $user->id,
        ]);
    }

    public function test_user_can_also_login_with_login_id_or_optional_email(): void
    {
        User::factory()->create([
            'phone' => '01755000002',
            'email' => 'teacher@example.com',
            'login_id' => 'TCH-99',
            'password' => Hash::make('Secret@123'),
        ]);

        $this->postJson('/api/v1/auth/token', [
            'identifier' => 'TCH-99',
            'password' => 'Secret@123',
        ])->assertOk();

        $this->postJson('/api/v1/auth/token', [
            'identifier' => 'teacher@example.com',
            'password' => 'Secret@123',
        ])->assertOk();
    }

    public function test_inactive_user_cannot_authenticate_and_is_audited(): void
    {
        $user = User::factory()->inactive()->create([
            'phone' => '01755000003',
            'password' => Hash::make('Secret@123'),
        ]);

        $this->postJson('/api/v1/auth/token', [
            'identifier' => '01755000003',
            'password' => 'Secret@123',
        ])->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.login.blocked_inactive',
            'actor_id' => $user->id,
        ]);
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        User::factory()->create([
            'phone' => '01755000004',
            'password' => Hash::make('Secret@123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'identifier' => '01755000004',
                'password' => 'WrongPassword',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'identifier' => '01755000004',
            'password' => 'WrongPassword',
        ])->assertStatus(429);
    }

    public function test_change_password_clears_temporary_password_and_reset_token_works_without_email(): void
    {
        $user = User::factory()->create([
            'phone' => '01755000005',
            'email' => null,
            'password' => Hash::make('TempPass1'),
            'must_change_password' => true,
            'temporary_password_encrypted' => 'TempPass1',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/auth/password/change', [
                'current_password' => 'TempPass1',
                'password' => 'NewStrong99',
                'password_confirmation' => 'NewStrong99',
            ])->assertOk()
            ->assertJsonPath('data.must_change_password', false);

        $user->refresh();
        $this->assertNull($user->temporary_password_encrypted);

        $resetData = app(AuthService::class)->createResetToken('01755000005');

        $this->postJson('/api/v1/auth/password/reset', [
            'identifier' => '01755000005',
            'token' => $resetData['token'],
            'password' => 'ResetStrong99',
            'password_confirmation' => 'ResetStrong99',
        ])->assertOk();

        $this->postJson('/api/v1/auth/token', [
            'identifier' => '01755000005',
            'password' => 'ResetStrong99',
        ])->assertOk();

        $this->assertTrue(
            AuditLog::query()->where('event', 'auth.password.reset_completed')->where('actor_id', $user->id)->exists()
        );
    }

    public function test_failed_login_does_not_attribute_actor_and_targets_matched_user(): void
    {
        $user = User::factory()->create([
            'phone' => '01755000006',
            'email' => 'matched@example.com',
            'password' => Hash::make('Secret@123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'matched@example.com',
            'password' => 'WrongPassword',
        ])->assertStatus(422);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.login.failed',
            'actor_id' => null,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'unknown@example.com',
            'password' => 'WrongPassword',
        ])->assertStatus(422);

        $unknownLog = AuditLog::query()
            ->where('event', 'auth.login.failed')
            ->whereNull('auditable_id')
            ->latest('id')
            ->first();

        $this->assertNotNull($unknownLog);
        $this->assertNull($unknownLog->actor_id);
        $this->assertSame('unknown@example.com', $unknownLog->new_values['identifier'] ?? null);
    }
}

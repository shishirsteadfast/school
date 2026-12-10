<?php

namespace Tests\Feature;

use App\Domains\Audit\Services\AuditLogger;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\FeeAndAccountingSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditLogPresentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
        ]);
    }

    public function test_dashboard_and_audit_logs_present_human_readable_details_and_accurate_failed_login_actor(): void
    {
        $admin = User::factory()->create([
            'name' => 'Super Administrator',
            'name_bn' => 'সুপার অ্যাডমিন',
            'phone' => '01717728779',
            'email' => 'barnomalamodelschool@gmail.com',
        ]);
        $admin->assignRole('Super Admin');

        $this->seed(FeeAndAccountingSeeder::class);

        $logger = app(AuditLogger::class);

        // Unknown identifier failed login
        $logger->log(
            event: 'auth.login.failed',
            actor: null,
            newValues: ['identifier' => 'admin@example.com'],
        );

        // Legacy-style failed login row that had actor_id set
        $logger->log(
            event: 'auth.login.failed',
            actor: $admin,
            newValues: ['identifier' => 'barnomalamodelschool@gmail.com'],
        );

        // New-style failed login row with null actor and targeted user auditable
        $logger->log(
            event: 'auth.login.failed',
            actor: null,
            auditable: $admin,
            newValues: ['identifier' => 'barnomalamodelschool@gmail.com'],
        );

        $logger->log(
            event: 'auth.login.success',
            actor: $admin,
            auditable: $admin,
        );

        Sanctum::actingAs($admin);

        $dashRes = $this->getJson('/api/v1/dashboard')->assertOk();
        $activities = collect($dashRes->json('data.admin_metrics.recent_activities'));

        $this->assertCount(8, $activities);

        $loginSuccess = $activities->firstWhere('event', 'auth.login.success');
        $this->assertSame('Signed in', $loginSuccess['title']);
        $this->assertNull($loginSuccess['detail']);
        $this->assertSame('Super Administrator', $loginSuccess['actor_label']);

        $failedMatches = $activities->where('event', 'auth.login.failed')->values();
        $this->assertCount(3, $failedMatches);
        foreach ($failedMatches as $failed) {
            $this->assertSame('Failed login attempt', $failed['title']);
            $this->assertSame('Unauthenticated', $failed['actor_label']);
        }
        $this->assertTrue(
            $failedMatches->contains(fn (array $item): bool => $item['detail'] === 'admin@example.com')
        );
        $this->assertTrue(
            $failedMatches->contains(fn (array $item): bool => $item['detail'] === 'barnomalamodelschool@gmail.com (Super Administrator)')
        );

        $schemeCreated = $activities->firstWhere('event', 'fee_scheme.created');
        $this->assertSame('Fee concession scheme created', $schemeCreated['title']);
        $this->assertStringContainsString('FULL_WAIVER', (string) $schemeCreated['detail']);

        $structureUpserted = $activities->firstWhere('event', 'fee_structure.upserted');
        $this->assertSame('Fee structure updated', $structureUpserted['title']);
        $this->assertStringContainsString('Monthly Tuition Fee', (string) $structureUpserted['detail']);

        $logsRes = $this->getJson('/api/v1/audit-logs?per_page=10')->assertOk();
        $logItems = collect($logsRes->json('data'));
        $this->assertNotEmpty($logItems);
        $this->assertSame('Signed in', $logItems->firstWhere('event', 'auth.login.success')['title']);

        $reportRes = $this->getJson('/api/v1/reports/audit-activity')->assertOk();
        $rows = collect($reportRes->json('data.rows.data'));
        $failedReportRow = $rows->first(fn (array $row): bool => ($row[1] ?? null) === 'Failed login attempt');
        $this->assertNotNull($failedReportRow);
        $this->assertSame('Unauthenticated', $failedReportRow[3]);

        $this->assertGreaterThan(0, AuditLog::query()->count());
    }
}

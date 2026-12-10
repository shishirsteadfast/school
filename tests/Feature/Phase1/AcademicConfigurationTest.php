<?php

namespace Tests\Feature\Phase1;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01777000001']);
        $this->admin->assignRole('School Admin');
        Sanctum::actingAs($this->admin);
    }

    public function test_scenario_a_dynamic_class_creation_reordering_sections_and_deactivation(): void
    {
        $createRes = $this->postJson('/api/v1/classes', [
            'name' => 'Nursery 2',
            'name_bn' => 'নার্সারি ২',
            'code' => 'NUR2',
            'level_category' => 'Pre-Primary',
            'capacity' => 45,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.name', 'Nursery 2');

        $nursery2Id = $createRes->json('data.id');

        // Reorder so Nursery 2 sits cleanly between Nursery and KG
        $ordered = SchoolClass::query()->orderBy('sequence')->pluck('id')->all();
        $nursery = SchoolClass::query()->where('code', 'NURSERY')->firstOrFail();
        $nurseryIdx = array_search($nursery->id, $ordered, true);
        $orderedWithoutNew = array_values(array_filter($ordered, fn (int $id) => $id !== $nursery2Id));
        array_splice($orderedWithoutNew, $nurseryIdx + 1, 0, [$nursery2Id]);

        $this->postJson('/api/v1/classes/reorder', [
            'ordered_ids' => $orderedWithoutNew,
        ])->assertOk();

        $nursery->refresh();
        $nursery2 = SchoolClass::query()->findOrFail($nursery2Id);
        $kg = SchoolClass::query()->where('code', 'KG')->firstOrFail();

        $this->assertGreaterThan($nursery->sequence, $nursery2->sequence);
        $this->assertLessThan($kg->sequence, $nursery2->sequence);

        // Add section to new class and reject duplicate section code
        $this->postJson('/api/v1/sections', [
            'school_class_id' => $nursery2Id,
            'name' => 'Padma',
            'name_bn' => 'পদ্মা',
            'code' => 'A',
        ])->assertCreated();

        $this->postJson('/api/v1/sections', [
            'school_class_id' => $nursery2Id,
            'name' => 'Duplicate Padma',
            'code' => 'A',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'DUPLICATE_SECTION_CODE');

        // Assign subject to Nursery 2
        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $subject = Subject::query()->where('code', 'BAN')->firstOrFail();

        $this->postJson('/api/v1/class-subjects', [
            'academic_session_id' => $session->id,
            'school_class_id' => $nursery2Id,
            'subject_id' => $subject->id,
            'is_optional' => false,
        ])->assertCreated();

        // Deactivate Nursery 2 without deleting it or its section/class-subject history
        $this->patchJson("/api/v1/classes/{$nursery2Id}/status", [
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('school_classes', ['id' => $nursery2Id, 'is_active' => false]);
        $this->assertDatabaseHas('class_subjects', ['school_class_id' => $nursery2Id, 'subject_id' => $subject->id]);

        // Inactive class cannot be newly assigned subjects
        $eng = Subject::query()->where('code', 'ENG')->firstOrFail();
        $this->postJson('/api/v1/class-subjects', [
            'academic_session_id' => $session->id,
            'school_class_id' => $nursery2Id,
            'subject_id' => $eng->id,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'INACTIVE_ASSIGNMENT_TARGET');
    }

    public function test_academic_session_allows_only_one_current_session_and_preserves_closed_history(): void
    {
        $createRes = $this->postJson('/api/v1/academic-sessions', [
            'name' => '2027',
            'name_bn' => '২০২৭',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
            'is_current' => true,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.is_current', true);

        $this->assertSame(1, AcademicSession::query()->where('is_current', true)->count());

        $session2026 = AcademicSession::query()->where('name', '2026')->firstOrFail();
        $this->assertFalse($session2026->is_current);

        // Close non-current session cleanly
        $this->postJson("/api/v1/academic-sessions/{$session2026->id}/close", [
            'reason' => 'Academic year 2026 completed.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_settings_update_and_public_settings_privacy(): void
    {
        $updateRes = $this->putJson('/api/v1/settings', [
            'settings' => [
                'school.name_bn' => 'শান্তিপুর আদর্শ বিদ্যালয়',
                'identifiers.student_id_prefix' => 'SABS',
            ],
        ])->assertOk();

        $this->assertSame('শান্তিপুর আদর্শ বিদ্যালয়', $updateRes->json('data')['school.name_bn']);

        $publicRes = $this->getJson('/api/v1/public/settings')->assertOk();
        $publicData = $publicRes->json('data');

        $this->assertSame('শান্তিপুর আদর্শ বিদ্যালয়', $publicData['school.name_bn']);
        $this->assertArrayNotHasKey('security.password_min_length', $publicData);
        $this->assertArrayNotHasKey('identifiers.student_id_prefix', $publicData);
    }
}

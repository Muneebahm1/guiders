<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Clearance;
use App\Models\Installment;
use App\Models\Opportunity;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTrackingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_full_counselor_flow_and_travel_lock(): void
    {
        $counselor = $this->user('counselor');
        $processing = $this->user('processing_team');
        $admin = $this->user('admin');

        $opportunity = Opportunity::create(['name' => 'Erasmus Mundus Scholarship', 'country' => 'EU', 'deadline' => now()->addMonths(6)->toDateString()]);
        $student = Student::create(['name' => 'Test Student', 'user_id' => null]);

        // 1. Claim
        $this->actingAs($counselor)->post(route('students.claim', $student), [])->assertRedirect();
        $this->assertEquals($counselor->id, $student->fresh()->counselor_id);

        // 2. Add application
        $this->actingAs($counselor)->post(route('applications.store', $student), ['opportunity_id' => $opportunity->id])->assertRedirect();
        $application = Application::where('student_id', $student->id)->firstOrFail();
        $this->assertEquals('Not Applied', $application->app_stage);
        $this->assertEquals('Not Set', $application->fee_status);

        // 3. Installments
        $this->actingAs($counselor)->post(route('installments.store', $application), [
            'title' => 'Tuition', 'amount' => 1000, 'currency' => 'USD', 'due_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();
        $installment = $application->installments()->firstOrFail();
        $this->assertEquals('Partially Paid', $application->fresh()->fee_status);

        // 4. App stage cycles Not Applied -> Submitted
        $this->actingAs($counselor)->patchJson(route('applications.cycle-app-stage', $application))
            ->assertOk()->assertJson(['app_stage' => 'Submitted']);

        // 5. Mark paid
        $this->actingAs($counselor)->patch(route('installments.mark-paid', $installment))->assertRedirect();
        $this->assertEquals('Paid', $application->fresh()->fee_status);

        // 6. Travel cannot move before sign-off
        $this->actingAs($counselor)->patchJson(route('applications.cycle-travel-status', $application))
            ->assertStatus(422);

        // 6b. Sign-off
        $this->actingAs($counselor)->patch(route('clearance.update', $application), [
            'tuition_cleared' => 1, 'service_dues_cleared' => 1, 'signed_off' => 1,
        ])->assertRedirect();
        $this->assertTrue((bool) Clearance::where('application_id', $application->id)->first()->signed_off);

        // 7. Visa stage: Not Started -> Documentation -> Submitted (date saved)
        $this->actingAs($counselor)->patchJson(route('applications.cycle-visa-stage', $application))
            ->assertJson(['visa_stage' => 'Documentation']);
        $this->actingAs($counselor)->patchJson(route('applications.cycle-visa-stage', $application))
            ->assertJson(['visa_stage' => 'Submitted']);
        $this->assertNotNull($application->fresh()->visa_submission_date);

        // Visa Approved
        $this->actingAs($counselor)->patchJson(route('applications.cycle-visa-stage', $application))
            ->assertJson(['visa_stage' => 'Approved']);

        // 8. Travel: Not Ready -> Cleared -> Travelled
        $this->actingAs($counselor)->patchJson(route('applications.cycle-travel-status', $application))
            ->assertJson(['travel_status' => 'Cleared to Travel']);
        $this->actingAs($counselor)->patchJson(route('applications.cycle-travel-status', $application))
            ->assertJson(['travel_status' => 'Travelled']);
        $this->assertNotNull($application->fresh()->travel_date);

        // Lock: counselor and processing team cannot change anything once Travelled
        $this->actingAs($counselor)->patchJson(route('applications.cycle-visa-stage', $application))
            ->assertStatus(422);
        $this->actingAs($counselor)->patchJson(route('applications.cycle-app-stage', $application))
            ->assertStatus(422);
        $this->actingAs($counselor)->patchJson(route('applications.cycle-travel-status', $application))
            ->assertStatus(422);
        $this->actingAs($processing)->patchJson(route('applications.cycle-visa-stage', $application))
            ->assertStatus(422);

        $fresh = $application->fresh();
        $this->assertEquals('Approved', $fresh->visa_stage);
        $this->assertEquals('Travelled', $fresh->travel_status);

        // Admin may still correct
        $this->actingAs($admin)->patchJson(route('applications.cycle-visa-stage', $application))
            ->assertOk()->assertJson(['visa_stage' => 'Rejected']);
    }

    public function test_next_step_and_set_stage(): void
    {
        $counselor = $this->user('counselor');
        $opportunity = Opportunity::create(['name' => 'Test Program', 'country' => 'EU', 'deadline' => now()->addMonths(6)->toDateString()]);
        $student = Student::create(['name' => 'Stage Student', 'counselor_id' => $counselor->id]);
        $application = Application::create(['student_id' => $student->id, 'opportunity_id' => $opportunity->id, 'app_stage' => 'Not Applied']);

        $this->assertEquals('action', $application->nextStep()['type']);
        $this->assertEquals('Submitted', $application->nextStep()['value']);

        // Explicit set: jump straight to Accepted (no cycling)
        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), ['field' => 'app_stage', 'value' => 'Accepted'])
            ->assertOk()->assertJson(['app_stage' => 'Accepted']);

        // Fee not set -> link, not a blocked action
        $application->refresh();
        $this->assertEquals('link', $application->nextStep()['type']);

        // Invalid value is refused
        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), ['field' => 'app_stage', 'value' => 'Bogus'])
            ->assertStatus(422);

        // Travel cannot be set without sign-off
        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), ['field' => 'travel_status', 'value' => 'Cleared to Travel'])
            ->assertStatus(422);

        // Fee paid -> visa next
        Installment::create(['application_id' => $application->id, 'title' => 'Tuition', 'amount' => 500, 'currency' => 'USD', 'due_date' => now()->toDateString(), 'paid_date' => now()->toDateString()]);
        $application->refresh()->recalculateFeeStatus()->save();
        $this->assertEquals('visa_stage', $application->nextStep()['field']);

        // Sign off -> travel is next, and after travel the lock applies
        Clearance::create(['application_id' => $application->id, 'signed_off' => true]);
        $application->update(['visa_stage' => 'Approved']);
        $application->refresh();
        $this->assertEquals('Clear to travel', $application->nextStep()['label']);

        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), ['field' => 'travel_status', 'value' => 'Travelled'])
            ->assertOk()->assertJson(['travel_status' => 'Travelled']);
        $this->assertEquals('done', $application->refresh()->nextStep()['type']);

        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), ['field' => 'app_stage', 'value' => 'Rejected'])
            ->assertStatus(422);
    }

    public function test_detail_page_renders_stage_bar(): void
    {
        $counselor = $this->user('counselor');
        $student = Student::create(['name' => 'Page Student', 'counselor_id' => $counselor->id]);
        Application::create(['student_id' => $student->id, 'app_stage' => 'Not Applied', 'fee_status' => 'Not Set', 'visa_stage' => 'Not Started', 'travel_status' => 'Not Ready']);

        $this->actingAs($counselor)->get(route('students.detail', $student))
            ->assertOk()
            ->assertSee('Next step')
            ->assertSee('Move to Submitted')
            ->assertSee('stage-select');
    }

    public function test_stage_notes_are_saved_and_visible_only_to_staff(): void
    {
        $counselor = $this->user('counselor');
        $admin = $this->user('admin');
        $partner = $this->user('partner');
        $student = Student::create(['name' => 'Noted Student', 'counselor_id' => $counselor->id]);
        $application = Application::create(['student_id' => $student->id, 'app_stage' => 'Not Applied', 'fee_status' => 'Not Set', 'visa_stage' => 'Not Started', 'travel_status' => 'Not Ready']);

        // Counselor moves stage with a note: saved, with the author.
        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), [
            'field' => 'app_stage', 'value' => 'Submitted', 'note' => 'Sent via portal, ref 123.',
        ])->assertOk();
        $this->assertDatabaseHas('application_stage_notes', [
            'application_id' => $application->id, 'user_id' => $counselor->id, 'field' => 'app_stage', 'value' => 'Submitted', 'note' => 'Sent via portal, ref 123.',
        ]);

        // Empty note: stage still moves, no note row.
        $this->actingAs($counselor)->patchJson(route('applications.set-stage', $application), [
            'field' => 'app_stage', 'value' => 'Waiting for Acceptance', 'note' => '   ',
        ])->assertOk();
        $this->assertDatabaseCount('application_stage_notes', 1);

        // Staff see the note on the page.
        $this->actingAs($counselor)->get(route('students.detail', $student))->assertOk()->assertSee('Sent via portal, ref 123.');
        $this->actingAs($admin)->get(route('students.detail', $student))->assertOk()->assertSee('Sent via portal, ref 123.');

        // Partner and student cannot read the page or write a stage (and so cannot write a note).
        $this->actingAs($partner)->get(route('students.detail', $student))->assertForbidden();
        $this->actingAs($partner)->patchJson(route('applications.set-stage', $application), [
            'field' => 'app_stage', 'value' => 'Accepted', 'note' => 'should not save',
        ])->assertForbidden();
        $this->assertDatabaseMissing('application_stage_notes', ['note' => 'should not save']);
    }

    public function test_counselor_cannot_touch_another_counselors_student(): void
    {
        $owner = $this->user('counselor');
        $other = $this->user('counselor');
        $student = Student::create(['name' => 'Owned', 'counselor_id' => $owner->id]);
        $application = Application::create(['student_id' => $student->id, 'app_stage' => 'Not Applied']);

        $this->actingAs($other)->patchJson(route('applications.cycle-app-stage', $application))->assertStatus(403);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationStageNote;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApplicationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team,counselor');
    }

    public function store(Request $request, Student $student)
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
        ]);

        $application = $student->applications()->create($data);

        ActivityLog::record('application.created', "Added application for \"{$student->name}\"".($application->opportunity ? " to \"{$application->opportunity->name}\"" : ''));

        return redirect()->back()->with('status', 'Application added.');
    }

    public function cycleAppStage(Application $application)
    {
        $this->authorizeApplication($application);

        if ($this->isLocked($application)) {
            return response()->json(['error' => 'Student has already travelled; application stage is locked.'], 422);
        }

        $application->update(['app_stage' => $application->nextAppStage()]);

        ActivityLog::record('application.app_stage_changed', "\"{$application->student->name}\" application stage moved to {$application->app_stage}");

        return response()->json(['app_stage' => $application->app_stage]);
    }

    public function cycleVisaStage(Application $application)
    {
        $this->authorizeApplication($application);

        if ($this->isLocked($application)) {
            return response()->json(['error' => 'Student has already travelled; visa stage is locked.'], 422);
        }

        $next = $application->nextVisaStage();
        $update = ['visa_stage' => $next];

        if ($next === 'Submitted' && ! $application->visa_submission_date) {
            $update['visa_submission_date'] = now();
        }

        $application->update($update);

        ActivityLog::record('application.visa_stage_changed', "\"{$application->student->name}\" visa stage moved to {$application->visa_stage}");

        return response()->json([
            'visa_stage' => $application->visa_stage,
            'visa_submission_date' => $application->visa_submission_date?->toDateString(),
        ]);
    }

    public function cycleTravelStatus(Application $application)
    {
        $this->authorizeApplication($application);

        if ($this->isLocked($application)) {
            return response()->json(['error' => 'Travel is already recorded and cannot be changed.'], 422);
        }

        $next = $application->nextTravelStatus();

        if (in_array($next, ['Cleared to Travel', 'Travelled'], true) && ! $application->canTravel()) {
            return response()->json([
                'error' => 'Dues clearance must be signed off before this application can be marked ready to travel.',
            ], 422);
        }

        $update = ['travel_status' => $next];

        if ($next === 'Travelled' && ! $application->travel_date) {
            $update['travel_date'] = now();
        }

        $application->update($update);

        ActivityLog::record('application.travel_status_changed', "\"{$application->student->name}\" travel status moved to {$application->travel_status}");

        return response()->json([
            'travel_status' => $application->travel_status,
            'travel_date' => $application->travel_date?->toDateString(),
        ]);
    }

    /**
     * Set one track (app_stage, visa_stage or travel_status) to an explicit value.
     * Used by the stage bar's Next step button and its Change dropdowns.
     */
    public function setStage(Request $request, Application $application)
    {
        $this->authorizeApplication($application);

        if ($this->isLocked($application)) {
            return response()->json(['error' => 'Student has already travelled; stages are locked.'], 422);
        }

        $data = $request->validate([
            'field' => ['required', 'in:app_stage,visa_stage,travel_status'],
            'value' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $allowed = match ($data['field']) {
            'app_stage' => Application::APP_STAGES,
            'visa_stage' => Application::VISA_STAGES,
            'travel_status' => Application::TRAVEL_STATUSES,
        };

        if (! in_array($data['value'], $allowed, true)) {
            return response()->json(['error' => 'Invalid value for this stage.'], 422);
        }

        $update = [$data['field'] => $data['value']];

        if ($data['field'] === 'travel_status' && in_array($data['value'], ['Cleared to Travel', 'Travelled'], true) && ! $application->canTravel()) {
            return response()->json(['error' => 'Dues clearance must be signed off first.'], 422);
        }

        if ($data['field'] === 'visa_stage' && $data['value'] === 'Submitted' && ! $application->visa_submission_date) {
            $update['visa_submission_date'] = now();
        }

        if ($data['field'] === 'travel_status' && $data['value'] === 'Travelled' && ! $application->travel_date) {
            $update['travel_date'] = now();
        }

        $application->update($update);

        $note = trim((string) ($data['note'] ?? ''));
        if ($note !== '') {
            ApplicationStageNote::create([
                'application_id' => $application->id,
                'user_id' => Auth::id(),
                'field' => $data['field'],
                'value' => $data['value'],
                'note' => $note,
            ]);
        }

        ActivityLog::record('application.stage_set', "\"{$application->student->name}\" {$data['field']} set to {$data['value']}");

        return response()->json([
            'app_stage' => $application->app_stage,
            'visa_stage' => $application->visa_stage,
            'travel_status' => $application->travel_status,
        ]);
    }

    public function destroy(Application $application)
    {
        if (! Auth::user()->hasBackOfficeAccess()) {
            abort(403);
        }

        $student = $application->student;
        $application->delete();

        ActivityLog::record('application.deleted', "Deleted an application for \"{$student->name}\"");

        return redirect()->back()->with('status', 'Application removed.');
    }

    private function authorizeStudent(Student $student): void
    {
        $user = Auth::user();

        if ($user->hasBackOfficeAccess() || $student->counselor_id === $user->id) {
            return;
        }

        abort(403);
    }

    /**
     * Once a student has travelled, stages are final. Admin may still correct them.
     */
    public static function isLocked(Application $application): bool
    {
        return $application->travel_status === 'Travelled' && ! Auth::user()->isAdmin();
    }

    private function authorizeApplication(Application $application): void
    {
        $this->authorizeStudent($application->student);
    }
}

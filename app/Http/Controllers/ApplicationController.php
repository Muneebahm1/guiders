<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationNoteFile;
use App\Models\ApplicationStageNote;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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

        // The search box submits no program if a name was typed but not picked from the list.
        if (empty($data['opportunity_id'])) {
            return redirect()->back()->with('error', 'Pick a program from the list before adding the application.');
        }

        if ($student->applications()->where('opportunity_id', $data['opportunity_id'])->exists()) {
            return redirect()->back()->with('status', 'This student has already applied for this opportunity.');
        }

        $application = $student->applications()->create($data);

        ActivityLog::record('application.created', "Added application for \"{$student->name}\"".($application->opportunity ? " to \"{$application->opportunity->name}\"" : ''));

        return redirect()->back()->with('status', 'Application added.');
    }

    /**
     * Give a program to an application that has none (opportunity deleted, or added without one).
     * Only for applications with no program: an assigned program is not changed here.
     */
    public function assignOpportunity(Request $request, Application $application)
    {
        $this->authorizeApplication($application);

        if ($application->opportunity_id) {
            return redirect()->back()->with('error', 'This application already has a program.');
        }

        $data = $request->validate([
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
        ]);

        if (empty($data['opportunity_id'])) {
            return redirect()->back()->with('error', 'Pick a program from the list.');
        }

        if ($application->student->applications()->where('opportunity_id', $data['opportunity_id'])->exists()) {
            return redirect()->back()->with('error', 'This student already has an application for that program.');
        }

        $application->update(['opportunity_id' => $data['opportunity_id']]);
        $application->load('opportunity');

        ActivityLog::record('application.program_assigned', "Assigned \"{$application->opportunity->name}\" to application #{$application->id} of \"{$application->student->name}\"");

        return redirect()->back()->with('status', 'Program assigned to application #'.$application->id.'.');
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
            'field' => ['required', 'in:app_stage,visa_stage,travel_status,tuition_status,ministry_status'],
            'value' => ['required', 'string'],
        ] + $this->noteRules());

        $allowed = match ($data['field']) {
            'app_stage' => Application::APP_STAGES,
            'visa_stage' => Application::VISA_STAGES,
            'travel_status' => Application::TRAVEL_STATUSES,
            'tuition_status' => Application::TUITION_STATUSES,
            'ministry_status' => Application::MINISTRY_STATUSES,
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

        $this->saveNote($request, $application, $data, $data['field'], $data['value']);

        ActivityLog::record('application.stage_set', "\"{$application->student->name}\" {$data['field']} set to {$data['value']}");

        return response()->json([
            'app_stage' => $application->app_stage,
            'visa_stage' => $application->visa_stage,
            'travel_status' => $application->travel_status,
            'tuition_status' => $application->tuition_status,
            'ministry_status' => $application->ministry_status,
        ]);
    }

    /**
     * Add a note / missing documents / remarks / files without changing any stage.
     */
    public function addNote(Request $request, Application $application)
    {
        $this->authorizeApplication($application);

        $data = $request->validate($this->noteRules());

        $note = $this->saveNote($request, $application, $data, null, null);

        if (! $note) {
            return response()->json(['error' => 'Write a note, missing documents or remarks, or attach a file.'], 422);
        }

        ActivityLog::record('application.note_added', "Added a note for \"{$application->student->name}\"");

        return response()->json(['success' => true]);
    }

    public function downloadNoteFile(ApplicationNoteFile $file)
    {
        $this->authorizeApplication($file->note->application);

        abort_unless(Storage::disk('local')->exists($file->file_path), 404);

        return Storage::disk('local')->download($file->file_path, $file->file_name);
    }

    public function destroyNoteFile(ApplicationNoteFile $file)
    {
        $user = Auth::user();
        $this->authorizeApplication($file->note->application);

        if (! $user->isAdmin() && $file->uploaded_by_id !== $user->id) {
            abort(403);
        }

        Storage::disk('local')->delete($file->file_path);
        $file->delete();

        ActivityLog::record('application.note_file_deleted', "Deleted file \"{$file->file_name}\" from a stage note");

        return redirect()->back()->with('status', 'File deleted.');
    }

    private function noteRules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
            'missing_documents' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'mimes:'.ApplicationNoteFile::MIMES, 'max:'.ApplicationNoteFile::MAX_KB],
        ];
    }

    /**
     * Save a stage note when anything was written or attached. Returns null when empty.
     */
    private function saveNote(Request $request, Application $application, array $data, ?string $field, ?string $value): ?ApplicationStageNote
    {
        $text = fn ($key) => ($v = trim((string) ($data[$key] ?? ''))) === '' ? null : $v;
        $files = $request->file('files', []);

        if (! $text('note') && ! $text('missing_documents') && ! $text('remarks') && empty($files)) {
            return null;
        }

        $note = ApplicationStageNote::create([
            'application_id' => $application->id,
            'user_id' => Auth::id(),
            'field' => $field,
            'value' => $value,
            'note' => $text('note'),
            'missing_documents' => $text('missing_documents'),
            'remarks' => $text('remarks'),
        ]);

        foreach ($files as $file) {
            $note->files()->create([
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $file->store('application_notes/'.$application->id, 'local'),
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'uploaded_by_id' => Auth::id(),
            ]);
        }

        return $note;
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

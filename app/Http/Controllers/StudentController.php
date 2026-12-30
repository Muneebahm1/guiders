<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Installment;
use App\Models\Meeting;
use App\Models\Opportunity;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();

        if ($user->isStudent()) {
            $student = $user->studentProfile()->with(['counselor', 'applications.opportunity'])->first();

            $reminders = $student
                ? collect()
                    ->concat(Installment::dueOrOverdue()->with('application.student')->whereHas('application', fn ($q) => $q->where('student_id', $student->id))->get()->map->reminderLine())
                    ->concat(Application::pendingTravelClearance()->with('student')->where('student_id', $student->id)->get()->map->reminderLine())
                : collect();

            return view('students.show', compact('student', 'reminders'));
        }

        if ($user->isPartner()) {
            $students = Student::where('partner_id', $user->id)->with('applications.opportunity', 'applications.interviews')->latest()->get();
            $opportunities = Opportunity::where('type', 'study_abroad')->orderBy('name')->get();

            return view('students.partner', compact('students', 'opportunities'));
        }

        $students = $user->hasBackOfficeAccess()
            ? Student::with(['counselor', 'partner', 'applications.opportunity'])->latest()->get()
            : Student::where('counselor_id', $user->id)->with('applications.opportunity')->latest()->get();

        $unassigned = $user->hasBackOfficeAccess() || $user->isCounselor()
            ? Student::whereNull('counselor_id')->whereNull('partner_id')->get()
            : collect();

        $opportunities = Opportunity::orderBy('name')->get();

        $reminders = $user->isCounselor()
            ? collect()
                ->concat(Installment::dueOrOverdue()->with('application.student')->whereHas('application.student', fn ($q) => $q->where('counselor_id', $user->id))->get()->map->reminderLine())
                ->concat(Application::pendingTravelClearance()->with('student')->whereHas('student', fn ($q) => $q->where('counselor_id', $user->id))->get()->map->reminderLine())
            : collect();

        return view('students.index', compact('students', 'unassigned', 'opportunities', 'reminders'));
    }

    public function detail(Student $student)
    {
        $user = Auth::user();

        if (! $user->hasBackOfficeAccess() && $student->counselor_id !== $user->id) {
            abort(403);
        }

        $student->load(['counselor', 'partner', 'applications.opportunity', 'applications.installments', 'applications.clearance', 'documents.uploadedBy']);
        $opportunities = Opportunity::orderBy('name')->get();
        $meetings = Meeting::where('client_type', 'student')->where('client_id', $student->id)
            ->with(['conductedBy', 'participants'])->latest('starts_at')->get();

        return view('students.detail', compact('student', 'opportunities', 'meetings'));
    }

    public function claim(Request $request, Student $student)
    {
        if (! Auth::user()->isCounselor() && ! Auth::user()->hasBackOfficeAccess()) {
            abort(403);
        }

        $data = $request->validate([
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
        ]);

        $student->update(['counselor_id' => Auth::id()]);

        if (! empty($data['opportunity_id'])) {
            $student->applications()->create(['opportunity_id' => $data['opportunity_id']]);
        }

        ActivityLog::record('student.claimed', "Claimed student \"{$student->name}\"");

        return redirect()->route('students.index')->with('status', 'Student assigned.');
    }

    /**
     * Partner registers a student with full details, picks one or more opportunities and can attach documents.
     * The student is created as registered (no follow-up stage) with one application per opportunity,
     * and goes straight to the processing team.
     */
    public function registerPartnerStudent(Request $request)
    {
        if (! Auth::user()->isPartner()) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact' => ['required', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'age' => ['nullable', 'integer', 'min:10', 'max:80'],
            'city' => ['nullable', 'string', 'max:100'],
            'last_qualification' => ['nullable', 'string', 'max:255'],
            'cgpa' => ['nullable', 'string', 'max:20'],
            'english_test' => ['nullable', 'string', 'max:30'],
            'english_score' => ['nullable', 'string', 'max:30'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'desired_program' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'opportunity_ids' => ['required', 'array', 'min:1'],
            'opportunity_ids.*' => ['integer', 'exists:opportunities,id'],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*.type' => ['nullable', 'in:'.implode(',', StudentDocument::TYPES)],
            'documents.*.file' => ['nullable', 'file', 'mimes:'.StudentDocument::MIMES, 'max:'.StudentDocument::MAX_KB],
        ], [
            'opportunity_ids.required' => 'Select at least one opportunity for the student.',
        ]);

        $student = DB::transaction(function () use ($data, $request) {
            $student = Student::create(collect($data)->only([
                'name', 'contact', 'country', 'email', 'age', 'city', 'last_qualification', 'cgpa',
                'english_test', 'english_score', 'budget', 'desired_program', 'remarks',
            ])->all() + [
                'partner_id' => Auth::id(),
                'source' => 'Partner',
            ]);

            foreach (array_unique($data['opportunity_ids']) as $opportunityId) {
                $student->applications()->create(['opportunity_id' => $opportunityId]);
            }

            foreach ($request->file('documents', []) as $i => $row) {
                if (! empty($row['file'])) {
                    $this->storeDocument($student, $row['file'], $data['documents'][$i]['type'] ?? 'Other');
                }
            }

            return $student;
        });

        ActivityLog::record('student.registered', "Partner registered student \"{$student->name}\" with ".count(array_unique($data['opportunity_ids'])).' opportunity(ies)');

        return redirect()->route('students.partner-view', $student)->with('status', 'Student registered and sent to the processing team.');
    }

    /**
     * Partner: read-only journey of one of their own students.
     */
    public function partnerView(Student $student)
    {
        $user = Auth::user();

        if (! $user->isPartner() || $student->partner_id !== $user->id) {
            abort(403);
        }

        $student->load(['counselor', 'applications.opportunity', 'applications.installments', 'applications.interviews', 'documents.uploadedBy']);

        return view('students.partner_detail', compact('student'));
    }

    public function uploadDocument(Request $request, Student $student)
    {
        $user = Auth::user();

        if (! $student->isAccessibleBy($user)) {
            abort(403);
        }

        $data = $request->validate([
            'document_type' => ['required', 'in:'.implode(',', StudentDocument::TYPES)],
            'file' => ['required', 'file', 'mimes:'.StudentDocument::MIMES, 'max:'.StudentDocument::MAX_KB],
        ]);

        $document = $this->storeDocument($student, $request->file('file'), $data['document_type']);

        ActivityLog::record('student.document_uploaded', "Uploaded {$document->document_type} \"{$document->file_name}\" for \"{$student->name}\"");

        return redirect()->back()->with('status', 'Document uploaded.');
    }

    public function downloadDocument(StudentDocument $document)
    {
        if (! $document->student->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }

    public function destroyDocument(StudentDocument $document)
    {
        $user = Auth::user();

        if (! $document->student->isAccessibleBy($user) || (! $user->hasBackOfficeAccess() && $document->uploaded_by_id !== $user->id)) {
            abort(403);
        }

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        ActivityLog::record('student.document_deleted', "Deleted document \"{$document->file_name}\" from \"{$document->student->name}\"");

        return redirect()->back()->with('status', 'Document deleted.');
    }

    private function storeDocument(Student $student, UploadedFile $file, string $type): StudentDocument
    {
        return $student->documents()->create([
            'uploaded_by_id' => Auth::id(),
            'document_type' => $type,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $file->store('student_documents/'.$student->id, 'local'),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);
    }
}

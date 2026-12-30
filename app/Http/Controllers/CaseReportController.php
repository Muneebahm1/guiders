<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Meeting;
use Illuminate\Http\Request;

/**
 * Final stage: completed cases (application marked Travelled) kept as a record for the admin,
 * each with a brief case report of the whole process.
 */
class CaseReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    public function index(Request $request)
    {
        $query = Application::where('travel_status', 'Travelled')
            ->with(['student.counselor:id,name', 'student.partner:id,name', 'opportunity:id,name,country'])
            ->orderByDesc('travel_date')->orderByDesc('updated_at');

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(fn ($w) => $w->whereHas('student', fn ($s) => $s->where('name', 'like', "%{$q}%"))
                ->orWhereHas('opportunity', fn ($o) => $o->where('name', 'like', "%{$q}%")->orWhere('country', 'like', "%{$q}%")));
        }
        if ($request->filled('from')) {
            $query->whereDate('travel_date', '>=', $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('travel_date', '<=', $request->query('to'));
        }

        return view('cases.index', [
            'cases' => $query->get(),
            'filters' => $request->only(['q', 'from', 'to']),
        ]);
    }

    public function show(Application $application)
    {
        abort_unless($application->travel_status === 'Travelled', 404);

        $application->load([
            'student.counselor', 'student.partner', 'student.documents', 'opportunity',
            'installments', 'clearance.signedOffBy', 'interviews',
            'stageNotes' => fn ($q) => $q->reorder()->oldest(), 'stageNotes.user', 'stageNotes.files',
            'stageChanges' => fn ($q) => $q->reorder()->oldest('id'), 'stageChanges.user',
        ]);
        $student = $application->student;

        // Key milestones with a known date, in order.
        $milestones = collect([
            ['label' => 'Student registered', 'date' => $student->created_at],
            ['label' => 'Application added'.($application->opportunity ? ' — '.$application->opportunity->name : ''), 'date' => $application->created_at],
            ['label' => 'Visa submitted', 'date' => $application->visa_submission_date],
            ['label' => 'Dues clearance signed off'.($application->clearance?->signedOffBy ? ' by '.$application->clearance->signedOffBy->name : ''), 'date' => $application->clearance?->signed_off_at],
            ['label' => 'Travelled', 'date' => $application->travel_date],
        ])->filter(fn ($m) => $m['date'])->sortBy(fn ($m) => $m['date'])->values();

        $invoices = Invoice::where('application_id', $application->id)
            ->orWhere(fn ($q) => $q->where('student_id', $student->id)->whereNull('application_id'))
            ->latest('issued_date')->get();

        $contracts = Contract::where('student_id', $student->id)->latest()->get();

        $meetings = Meeting::where('client_type', 'student')->where('client_id', $student->id)
            ->with('conductedBy:id,name')->orderBy('starts_at')->get();

        // Activity log lines mentioning this student (matched by name, so shown as a guide).
        $activity = ActivityLog::with('user:id,name')
            ->where('description', 'like', '%"'.str_replace(['%', '_'], ['\%', '\_'], $student->name).'"%')
            ->orderBy('created_at')->limit(200)->get();

        $installmentsTotal = $application->installments->sum('amount');
        $installmentsPaid = $application->installments->whereNotNull('paid_date')->sum(fn ($i) => $i->paid_amount ?? $i->amount);

        return view('cases.show', compact(
            'application', 'student', 'milestones', 'invoices', 'contracts', 'meetings', 'activity',
            'installmentsTotal', 'installmentsPaid'
        ));
    }
}

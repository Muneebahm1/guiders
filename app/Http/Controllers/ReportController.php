<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\FollowUp;
use App\Models\Installment;
use App\Models\Lead;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\ActivityLog;
use App\Services\WeeklyReportBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin')->only(['staffMonthly', 'weeklyIndex', 'weeklyShow']);
        $this->middleware('role:admin,processing_team')->only('weeklyProcessing');
        $this->middleware('role:admin,counselor')->only('weeklyCounselor');
        $this->middleware('role:processing_team,counselor')->only('submitWeekly');
    }

    /**
     * Processing team weekly report (live). Processing team members can submit it to the admin.
     */
    public function weeklyProcessing(Request $request, WeeklyReportBuilder $builder)
    {
        $start = WeeklyReportBuilder::weekStart($request->query('week'));
        $data = $builder->processing($start);
        $user = Auth::user();

        $rows = collect($data['rows'])
            ->when($request->query('scope') === 'week', fn ($c) => $c->filter(fn ($r) => $r['new_this_week'] || $r['activity'] > 0))
            ->when($request->query('work') === 'started', fn ($c) => $c->where('work_started', true))
            ->when($request->query('work') === 'not', fn ($c) => $c->where('work_started', false))
            ->values();

        $submitted = $user->isProcessingTeam()
            ? WeeklyReport::where(['type' => 'processing', 'user_id' => $user->id, 'week_start' => $start->toDateString()])->first()
            : null;

        return view('reports.weekly_processing', [
            'data' => $data,
            'rows' => $rows,
            'start' => $start,
            'submitted' => $submitted,
            'canSubmit' => $user->isProcessingTeam(),
            'filters' => $request->only(['scope', 'work']),
        ]);
    }

    /**
     * Counselor weekly lead report (live). Counselors see their own and can submit; admin can view any counselor.
     */
    public function weeklyCounselor(Request $request, WeeklyReportBuilder $builder)
    {
        $user = Auth::user();
        $start = WeeklyReportBuilder::weekStart($request->query('week'));
        $counselors = User::where('role', 'counselor')->orderBy('name')->get(['id', 'name']);

        $counselor = $user->isCounselor()
            ? $user
            : ($counselors->firstWhere('id', $request->integer('counselor_id')) ?? $counselors->first());

        $data = $counselor ? $builder->counselor($counselor, $start) : null;

        $submitted = $user->isCounselor()
            ? WeeklyReport::where(['type' => 'counselor', 'user_id' => $user->id, 'week_start' => $start->toDateString()])->first()
            : null;

        return view('reports.weekly_counselor', [
            'data' => $data,
            'start' => $start,
            'submitted' => $submitted,
            'canSubmit' => $user->isCounselor(),
            'counselors' => $counselors,
            'selectedCounselor' => $counselor,
        ]);
    }

    /**
     * Save a frozen copy of this week's report with the user's comment. Re-submitting replaces it.
     */
    public function submitWeekly(Request $request, WeeklyReportBuilder $builder)
    {
        $user = Auth::user();
        $data = $request->validate([
            'week' => ['required', 'date'],
            'comment' => ['nullable', 'string', 'max:3000'],
        ]);

        $start = WeeklyReportBuilder::weekStart($data['week']);
        $type = $user->isProcessingTeam() ? 'processing' : 'counselor';
        $snapshot = $type === 'processing' ? $builder->processing($start) : $builder->counselor($user, $start);

        WeeklyReport::updateOrCreate(
            ['type' => $type, 'user_id' => $user->id, 'week_start' => $start->toDateString()],
            ['data' => $snapshot, 'comment' => $data['comment'] ?? null, 'submitted_at' => now()],
        );

        ActivityLog::record('report.weekly_submitted', "Submitted {$type} weekly report for week of {$start->format('d M Y')}");

        return redirect()->back()->with('status', 'Weekly report submitted to admin.');
    }

    /**
     * Admin: who submitted this week's reports and who has not.
     */
    public function weeklyIndex(Request $request)
    {
        $start = WeeklyReportBuilder::weekStart($request->query('week'));
        $reports = WeeklyReport::with('user')->where('week_start', $start->toDateString())->get();

        $sections = collect(['processing' => 'processing_team', 'counselor' => 'counselor'])->map(function ($role, $type) use ($reports) {
            return User::where('role', $role)->orderBy('name')->get(['id', 'name'])->map(fn (User $u) => [
                'user' => $u,
                'report' => $reports->first(fn ($r) => $r->type === $type && $r->user_id === $u->id),
            ]);
        });

        return view('reports.weekly_index', [
            'start' => $start,
            'sections' => $sections,
            'tab' => $request->query('tab') === 'counselor' ? 'counselor' : 'processing',
        ]);
    }

    public function weeklyShow(WeeklyReport $report)
    {
        $report->load('user');

        return view('reports.weekly_show', compact('report'));
    }

    public function staffMonthly(Request $request)
    {
        $month = $request->filled('month') ? (string) $request->input('month') : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $counselors = User::where('role', 'counselor')->orderBy('name')->get();

        if ($request->filled('counselor_id')) {
            $counselors = $counselors->where('id', $request->integer('counselor_id'))->values();
        }

        $rows = $counselors->map(function (User $counselor) use ($start, $end) {
            return [
                'counselor' => $counselor,
                'leads_added' => Lead::where('counselor_id', $counselor->id)->whereBetween('created_at', [$start, $end])->count(),
                'follow_ups_logged' => FollowUp::where('counselor_id', $counselor->id)->whereBetween('created_at', [$start, $end])->count(),
                'students_registered' => Student::where('counselor_id', $counselor->id)->whereBetween('created_at', [$start, $end])->count(),
                'applications_added' => Application::whereHas('student', fn ($q) => $q->where('counselor_id', $counselor->id))
                    ->whereBetween('applications.created_at', [$start, $end])->count(),
                'amount_collected' => Installment::whereHas('application.student', fn ($q) => $q->where('counselor_id', $counselor->id))
                    ->whereNotNull('paid_date')->whereBetween('paid_date', [$start, $end])->sum('paid_amount'),
            ];
        });

        $allCounselors = User::where('role', 'counselor')->orderBy('name')->get();

        return view('reports.staff', [
            'rows' => $rows,
            'month' => $start->format('Y-m'),
            'allCounselors' => $allCounselors,
            'selectedCounselorId' => $request->integer('counselor_id') ?: null,
        ]);
    }
}

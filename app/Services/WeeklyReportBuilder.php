<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CallLog;
use App\Models\Communication;
use App\Models\FollowUp;
use App\Models\Interview;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Builds the weekly report data as plain arrays, so the same data can be shown live
 * and saved as a frozen copy when submitted.
 */
class WeeklyReportBuilder
{
    /**
     * Monday 00:00 of the week containing the given date (default: this week).
     */
    public static function weekStart(?string $date = null): Carbon
    {
        try {
            $day = $date ? Carbon::parse($date) : now();
        } catch (\Throwable) {
            $day = now();
        }

        return $day->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * Processing team report: enrolled students, who registered them, work started or not, opportunities selected.
     */
    public function processing(Carbon $start): array
    {
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $inWeek = fn ($date) => $date && $date->between($start, $end);

        $students = Student::with([
            'counselor:id,name', 'partner:id,name',
            'applications.opportunity:id,name,country',
            'applications.stageNotes:id,application_id,created_at',
            'applications.interviews:id,application_id,interview_at,created_at',
        ])->where('created_at', '<=', $end)->orderBy('name')->get();

        $rows = $students->map(function (Student $student) use ($inWeek) {
            $apps = $student->applications;

            $workStarted = $apps->contains(fn (Application $a) => $a->app_stage !== 'Not Applied'
                || $a->stageNotes->isNotEmpty() || $a->interviews->isNotEmpty());

            $activity = $apps->sum(fn (Application $a) => ($inWeek($a->created_at) ? 1 : 0)
                + $a->stageNotes->filter(fn ($n) => $inWeek($n->created_at))->count()
                + $a->interviews->filter(fn ($i) => $inWeek($i->created_at))->count());

            return [
                'student_id' => $student->id,
                'name' => $student->name,
                'registered_by' => $student->counselor?->name ?? ($student->partner ? 'Partner: '.$student->partner->name : 'Self-registered'),
                'registered_on' => $student->created_at?->format('d M Y'),
                'new_this_week' => $inWeek($student->created_at),
                'opportunities' => $apps->map(fn ($a) => $a->opportunity?->name ?? 'No program yet')->values()->all(),
                'stages' => $apps->map(fn (Application $a) => trim(($a->opportunity?->name ?? 'Application').': '.$a->app_stage
                    .($a->visa_stage !== 'Not Started' ? ' · Visa '.$a->visa_stage : '')
                    .($a->travel_status !== 'Not Ready' ? ' · '.$a->travel_status : '')))->values()->all(),
                'work_started' => $workStarted,
                'activity' => $activity,
            ];
        })->values();

        return [
            'week_start' => $start->toDateString(),
            'week_end' => $end->toDateString(),
            'summary' => [
                'Total enrolled' => $rows->count(),
                'New this week' => $rows->where('new_this_week', true)->count(),
                'Work started' => $rows->where('work_started', true)->count(),
                'Not started (needs attention)' => $rows->where('work_started', false)->count(),
                'Active this week' => $rows->where('activity', '>', 0)->count(),
                'Interviews this week' => Interview::whereBetween('interview_at', [$start, $end])->count(),
            ],
            'rows' => $rows->all(),
        ];
    }

    /**
     * Counselor report: work on leads during the week.
     */
    public function counselor(User $counselor, Carbon $start): array
    {
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $range = [$start, $end];

        $calledLeadIds = CallLog::where('counselor_id', $counselor->id)->whereBetween('call_date', $range)->pluck('lead_id');
        $messagedLeadIds = Communication::where('counselor_id', $counselor->id)
            ->where(fn ($q) => $q->whereBetween('sent_at', $range)->orWhere(fn ($w) => $w->whereNull('sent_at')->whereBetween('created_at', $range)))
            ->pluck('lead_id');
        $contactedIds = $calledLeadIds->merge($messagedLeadIds)->filter()->unique()->values();

        $numbers = [
            'New leads added' => Lead::where('counselor_id', $counselor->id)->whereBetween('created_at', $range)->count(),
            'Leads contacted' => $contactedIds->count(),
            'Calls logged' => $calledLeadIds->count(),
            'Follow-ups logged' => FollowUp::where('counselor_id', $counselor->id)->whereBetween('created_at', $range)->count(),
            'Moved to follow-up' => ActivityLog::where('user_id', $counselor->id)->where('action', 'lead.moved_to_followup')->whereBetween('created_at', $range)->count(),
            'Converted to students' => ActivityLog::where('user_id', $counselor->id)->where('action', 'lead.converted')->whereBetween('created_at', $range)->count(),
            'Documents collected' => LeadDocument::where('counselor_id', $counselor->id)->whereBetween('created_at', $range)->count(),
        ];

        $leads = Lead::where('counselor_id', $counselor->id)
            ->where(fn ($q) => $q->whereBetween('created_at', $range)->orWhereBetween('updated_at', $range)->orWhereIn('id', $contactedIds))
            ->orderByDesc('updated_at')
            ->get(['id', 'name', 'contact', 'status', 'funnel_stage', 'created_at', 'updated_at'])
            ->map(fn (Lead $lead) => [
                'name' => $lead->name,
                'contact' => $lead->contact,
                'status' => $lead->status,
                'stage' => $lead->funnel_stage,
                'new' => $lead->created_at?->between($start, $end) ?? false,
                'contacted' => $contactedIds->contains($lead->id),
                'last_update' => $lead->updated_at?->format('d M Y, h:i A'),
            ])->values()->all();

        return [
            'week_start' => $start->toDateString(),
            'week_end' => $end->toDateString(),
            'counselor' => $counselor->name,
            'numbers' => $numbers,
            'leads' => $leads,
        ];
    }
}

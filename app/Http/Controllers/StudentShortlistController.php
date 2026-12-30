<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\StudentOpportunity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Opportunity shortlist on the staff Student Detail page.
 * Admin, processing team and the student's assigned counselor only.
 */
class StudentShortlistController extends Controller
{
    public function store(Request $request, Student $student)
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'opportunity_id' => ['required', 'exists:opportunities,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $existing = StudentOpportunity::where('student_id', $student->id)
            ->where('opportunity_id', $data['opportunity_id'])->first();

        if ($existing && $existing->status !== StudentOpportunity::REMOVED) {
            return redirect()->back()->with('status', 'This opportunity is already on the shortlist.');
        }

        // Already applied for: still shortlisted, but shown as Applied and linked to that application.
        $existingApplication = $student->applications()->where('opportunity_id', $data['opportunity_id'])->oldest('id')->first();

        // A removed row is brought back as a fresh shortlist entry by the current user.
        $item = $existing ?? new StudentOpportunity(['student_id' => $student->id, 'opportunity_id' => $data['opportunity_id']]);
        $item->fill([
            'status' => $existingApplication ? StudentOpportunity::APPLIED : StudentOpportunity::SHORTLISTED,
            'note' => $data['note'] ?? null,
            'added_by_id' => Auth::id(),
            'actioned_by_id' => null,
            'actioned_at' => null,
            'application_id' => $existingApplication?->id,
        ])->save();

        ActivityLog::record('shortlist.added', "Shortlisted \"{$item->opportunity->name}\" for \"{$student->name}\"");

        return redirect()->back()->with('status', $existingApplication
            ? 'Opportunity shortlisted. This student has already applied for it, so it is shown as Applied.'
            : 'Opportunity shortlisted.');
    }

    public function apply(StudentOpportunity $item)
    {
        $this->authorizeStudent($item->student);

        if ($item->status !== StudentOpportunity::SHORTLISTED) {
            return redirect()->back()->with('status', 'Only shortlisted opportunities can be applied for.');
        }

        // Never a second application for the same opportunity: link the one that exists instead.
        $existingApplication = $item->student->applications()->where('opportunity_id', $item->opportunity_id)->oldest('id')->first();
        if ($existingApplication) {
            $item->update([
                'status' => StudentOpportunity::APPLIED,
                'application_id' => $existingApplication->id,
                'actioned_by_id' => Auth::id(),
                'actioned_at' => now(),
            ]);

            return redirect()->back()->with('status', 'This student has already applied for this opportunity; the shortlist entry is now marked as applied.');
        }

        DB::transaction(function () use ($item) {
            // Same as "+ Add Application" on this page.
            $application = $item->student->applications()->create(['opportunity_id' => $item->opportunity_id]);

            $item->update([
                'status' => StudentOpportunity::APPLIED,
                'application_id' => $application->id,
                'actioned_by_id' => Auth::id(),
                'actioned_at' => now(),
            ]);
        });

        ActivityLog::record('application.created', "Added application for \"{$item->student->name}\" to \"{$item->opportunity->name}\" (from shortlist)");

        return redirect()->back()->with('status', 'Application added from the shortlist.');
    }

    public function remove(StudentOpportunity $item)
    {
        $this->authorizeStudent($item->student);

        if ($item->status !== StudentOpportunity::SHORTLISTED) {
            return redirect()->back()->with('status', 'Only shortlisted opportunities can be removed.');
        }

        $item->update([
            'status' => StudentOpportunity::REMOVED,
            'actioned_by_id' => Auth::id(),
            'actioned_at' => now(),
        ]);

        ActivityLog::record('shortlist.removed', "Removed \"{$item->opportunity->name}\" from the shortlist of \"{$item->student->name}\"");

        return redirect()->back()->with('status', 'Removed from the shortlist.');
    }

    public function restore(StudentOpportunity $item)
    {
        $this->authorizeStudent($item->student);

        if ($item->status !== StudentOpportunity::REMOVED) {
            return redirect()->back();
        }

        $item->update([
            'status' => StudentOpportunity::SHORTLISTED,
            'actioned_by_id' => null,
            'actioned_at' => null,
        ]);

        ActivityLog::record('shortlist.restored', "Restored \"{$item->opportunity->name}\" to the shortlist of \"{$item->student->name}\"");

        return redirect()->back()->with('status', 'Restored to the shortlist.');
    }

    private function authorizeStudent(Student $student): void
    {
        if (! StudentOpportunity::canManage(Auth::user(), $student)) {
            abort(403);
        }
    }
}

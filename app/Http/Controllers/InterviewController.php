<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Interview;
use App\Models\InterviewNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InterviewController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team')->except('markSeen');
    }

    public function store(Request $request, Application $application)
    {
        $data = $this->validated($request);

        $interview = $application->interviews()->create($data + [
            'created_by_id' => Auth::id(),
            'updated_by_id' => Auth::id(),
        ]);

        $interview->notifyRecipients('created');

        ActivityLog::record('interview.created', "Scheduled interview for \"{$application->student->name}\" on {$interview->interview_at->format('d M Y, h:i A')}");

        return redirect()->back()->with('status', 'Interview scheduled. Counselor, partner and student will be notified.');
    }

    public function update(Request $request, Interview $interview)
    {
        $data = $this->validated($request);

        $interview->update($data + ['updated_by_id' => Auth::id()]);

        $interview->notifyRecipients('updated');

        ActivityLog::record('interview.updated', "Updated interview for \"{$interview->application->student->name}\" to {$interview->interview_at->format('d M Y, h:i A')}");

        return redirect()->back()->with('status', 'Interview updated. Counselor, partner and student will be notified.');
    }

    public function destroy(Interview $interview)
    {
        $name = $interview->application->student->name;
        $interview->delete();

        ActivityLog::record('interview.deleted', "Deleted an interview for \"{$name}\"");

        return redirect()->back()->with('status', 'Interview removed.');
    }

    /**
     * "Got it" on the pop-up: mark the current user's unseen notices as seen.
     */
    public function markSeen(Request $request)
    {
        $ids = array_filter((array) $request->input('notice_ids', []), 'is_numeric');

        InterviewNotice::where('user_id', Auth::id())
            ->whereIn('id', $ids)
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);

        return redirect()->back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'interview_date' => ['required', 'date'],
            'interview_time' => ['required', 'date_format:H:i'],
            'mode' => ['nullable', 'in:'.implode(',', Interview::MODES)],
            'location' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:2000'],
        ]);

        return [
            'interview_at' => $data['interview_date'].' '.$data['interview_time'].':00',
            'mode' => $data['mode'] ?? null,
            'location' => $data['location'] ?? null,
            'requirements' => $data['requirements'] ?? null,
        ];
    }
}

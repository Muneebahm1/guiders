<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\MeetingNotice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeetingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team,counselor')->except(['index', 'markSeen']);
        $this->middleware('role:admin')->only('all');
    }

    /**
     * "My Meetings": every meeting the user was added to. All roles.
     */
    public function index()
    {
        $user = Auth::user();

        $meetings = Meeting::visibleTo($user)
            ->with(['conductedBy', 'createdBy', 'participants'])
            ->orderBy('starts_at')
            ->get();

        [$upcoming, $past] = $meetings->partition(fn (Meeting $m) => $m->isUpcoming());

        return view('meetings.index', [
            'upcoming' => $upcoming->values(),
            'past' => $past->sortByDesc('starts_at')->values(),
            'canSchedule' => $this->isStaff($user),
        ] + ($this->isStaff($user) ? $this->formOptions($user) : []));
    }

    /**
     * Admin: Client Meeting Record (all meetings, filterable).
     */
    public function all(Request $request)
    {
        $query = Meeting::with(['conductedBy', 'createdBy', 'participants'])->latest('starts_at');

        if ($request->filled('from')) {
            $query->where('starts_at', '>=', $request->date('from')->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('starts_at', '<=', $request->date('to')->endOfDay());
        }
        if ($request->filled('staff_id')) {
            $staffId = $request->integer('staff_id');
            $query->where(fn ($q) => $q->where('conducted_by_id', $staffId)
                ->orWhereHas('participants', fn ($p) => $p->where('users.id', $staffId)));
        }
        foreach (['client_type', 'status', 'platform'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        $meetings = $query->get();

        $perStaff = $meetings->groupBy('conducted_by_id')->map(fn ($group) => [
            'name' => $group->first()->conductedBy->name ?? 'Unassigned',
            'total' => $group->count(),
            'completed' => $group->where('status', 'Completed')->count(),
            'no_show' => $group->where('status', 'No-show')->count(),
            'cancelled' => $group->where('status', 'Cancelled')->count(),
        ])->sortByDesc('total')->values();

        return view('meetings.all', [
            'meetings' => $meetings,
            'perStaff' => $perStaff,
            'staff' => $this->staffUsers(),
            'filters' => $request->only(['from', 'to', 'staff_id', 'client_type', 'status', 'platform']),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $data = $this->validated($request, $user);

        $meeting = DB::transaction(function () use ($data, $user) {
            $meeting = Meeting::create($data['meeting'] + [
                'created_by_id' => $user->id,
                'status' => 'Scheduled',
            ]);
            $meeting->participants()->sync($data['participants']);

            return $meeting;
        });

        $meeting->notifyRecipients('created', $user->id);

        ActivityLog::record('meeting.created', "Scheduled {$meeting->platform} meeting \"{$meeting->title}\" with \"{$meeting->client_name}\" on {$meeting->starts_at->format('d M Y, h:i A')}");

        return redirect()->route('meetings.index')->with('status', 'Meeting scheduled. Everyone added will be notified.');
    }

    public function edit(Meeting $meeting)
    {
        $this->authorizeManage($meeting);

        $meeting->load('participants');

        return view('meetings.edit', ['meeting' => $meeting] + $this->formOptions(Auth::user()));
    }

    public function update(Request $request, Meeting $meeting)
    {
        $this->authorizeManage($meeting);
        $user = Auth::user();
        $data = $this->validated($request, $user, $meeting);

        $statusData = $request->validate([
            'status' => ['required', 'in:'.implode(',', Meeting::STATUSES)],
            'outcome_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $watched = ['starts_at', 'duration_minutes', 'link', 'platform', 'title', 'conducted_by_id'];
        $snapshot = fn (Meeting $m) => collect($watched)->mapWithKeys(fn ($f) => [$f => (string) $m->getRawOriginal($f)])->all();
        $before = $snapshot($meeting);
        $beforeParticipants = $meeting->participants()->pluck('users.id')->sort()->values()->all();

        DB::transaction(function () use ($meeting, $data, $statusData) {
            $meeting->update($data['meeting'] + $statusData);
            $meeting->participants()->sync($data['participants']);
        });

        // Only re-notify when something attendees care about changed (not for outcome notes alone).
        $after = $snapshot($meeting->fresh());
        $afterParticipants = $meeting->participants()->pluck('users.id')->sort()->values()->all();
        $detailsChanged = $before !== $after || $beforeParticipants !== $afterParticipants
            || (in_array($statusData['status'], ['Cancelled', 'Rescheduled'], true) && $meeting->wasChanged('status'));

        if ($detailsChanged) {
            $meeting->notifyRecipients($statusData['status'] === 'Cancelled' ? 'cancelled' : 'updated', $user->id);
        }

        ActivityLog::record('meeting.updated', "Updated meeting \"{$meeting->title}\" with \"{$meeting->client_name}\" (status: {$meeting->status})");

        return redirect()->route('meetings.index')->with('status', 'Meeting updated.');
    }

    /**
     * Quick status change from the meeting list (no other fields).
     * Attendees are notified only when it becomes Cancelled or Rescheduled, as in update().
     */
    public function updateStatus(Request $request, Meeting $meeting)
    {
        $this->authorizeManage($meeting);

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Meeting::STATUSES)],
        ]);

        $meeting->update(['status' => $data['status']]);

        if ($meeting->wasChanged('status')) {
            if (in_array($data['status'], ['Cancelled', 'Rescheduled'], true)) {
                $meeting->notifyRecipients($data['status'] === 'Cancelled' ? 'cancelled' : 'updated', Auth::id());
            }

            ActivityLog::record('meeting.updated', "Updated meeting \"{$meeting->title}\" with \"{$meeting->client_name}\" (status: {$meeting->status})");
        }

        return redirect()->back()->with('status', "Meeting status set to {$meeting->status}.");
    }

    public function destroy(Meeting $meeting)
    {
        $user = Auth::user();

        if (! $user->isAdmin() && $meeting->created_by_id !== $user->id) {
            abort(403);
        }

        $title = $meeting->title;
        $client = $meeting->client_name;
        $meeting->delete();

        ActivityLog::record('meeting.deleted', "Deleted meeting \"{$title}\" with \"{$client}\"");

        return redirect()->back()->with('status', 'Meeting deleted.');
    }

    /**
     * "Got it" on the pop-up.
     */
    public function markSeen(Request $request)
    {
        $ids = array_filter((array) $request->input('notice_ids', []), 'is_numeric');

        MeetingNotice::where('user_id', Auth::id())
            ->whereIn('id', $ids)
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);

        return redirect()->back();
    }

    // ---------------------------------------------------------------------

    private function isStaff(User $user): bool
    {
        return $user->isCounselor() || $user->hasBackOfficeAccess();
    }

    private function authorizeManage(Meeting $meeting): void
    {
        if (! $meeting->canBeManagedBy(Auth::user())) {
            abort(403);
        }
    }

    private function staffUsers()
    {
        return User::whereIn('role', ['admin', 'processing_team', 'counselor'])->orderBy('name')->get(['id', 'name', 'role']);
    }

    /**
     * Clients the user may pick. Counselors: own students and leads. Processing team: students (no lead access).
     * Admin: everything. Partner companies: everyone on staff.
     */
    private function clientOptions(User $user): array
    {
        $students = Student::query()
            ->when($user->isCounselor(), fn ($q) => $q->where('counselor_id', $user->id))
            ->orderBy('name')->get(['id', 'name']);

        $leads = $user->isProcessingTeam()
            ? collect()
            : Lead::query()
                ->when($user->isCounselor(), fn ($q) => $q->where('counselor_id', $user->id))
                ->orderBy('name')->get(['id', 'name', 'contact', 'email']);

        $partners = User::where('role', 'partner')->orderBy('name')->get(['id', 'name', 'email']);

        return compact('students', 'leads', 'partners');
    }

    private function formOptions(User $user): array
    {
        return $this->clientOptions($user) + [
            'staff' => $this->staffUsers(),
            // Anyone with a login can be added as a participant (staff, partner companies, students).
            'people' => User::orderByRaw("FIELD(role, 'admin', 'processing_team', 'counselor', 'partner', 'student')")->orderBy('name')->get(['id', 'name', 'role', 'email']),
        ];
    }

    /**
     * Validate the schedule form and resolve the client record.
     */
    private function validated(Request $request, User $user, ?Meeting $meeting = null): array
    {
        $data = $request->validate([
            'client_type' => ['required', 'in:'.implode(',', array_keys(Meeting::CLIENT_TYPES))],
            'client_id' => ['nullable', 'integer'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_contact' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'agenda' => ['nullable', 'string', 'max:2000'],
            'platform' => ['required', 'in:'.implode(',', Meeting::PLATFORMS)],
            'link' => ['nullable', 'url', 'max:500'],
            'meeting_date' => ['required', 'date'],
            'meeting_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'in:'.implode(',', Meeting::DURATIONS)],
            'participants' => ['nullable', 'array'],
            'participants.*' => ['integer', 'exists:users,id'],
        ]);

        [$clientId, $clientName, $contact] = $this->resolveClient($data, $user, $meeting);

        // Conducted by is fixed: the person who scheduled it (kept as-is on edit), never taken from the form.
        $conductedById = $meeting ? (int) $meeting->conducted_by_id : $user->id;

        // Participants: any users (staff, partners, students); the person conducting is not repeated.
        $participants = collect($data['participants'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id !== $conductedById)
            ->unique()->values()->all();

        return [
            'meeting' => [
                'client_type' => $data['client_type'],
                'client_id' => $clientId,
                'client_name' => $clientName,
                'client_contact' => filled($data['client_contact'] ?? null) ? $data['client_contact'] : $contact,
                'title' => $data['title'],
                'agenda' => $data['agenda'] ?? null,
                'platform' => $data['platform'],
                'link' => $data['link'] ?? null,
                'starts_at' => $data['meeting_date'].' '.$data['meeting_time'].':00',
                'duration_minutes' => (int) $data['duration_minutes'],
                'conducted_by_id' => $conductedById,
            ],
            'participants' => $participants,
        ];
    }

    /**
     * @return array{0: ?int, 1: string, 2: ?string} client id, display name, contact
     */
    private function resolveClient(array $data, User $user, ?Meeting $meeting): array
    {
        $type = $data['client_type'];

        if ($type === 'other') {
            $name = trim((string) ($data['client_name'] ?? ''));
            if ($name === '') {
                throw ValidationException::withMessages(['client_name' => 'Enter the client name.']);
            }

            return [null, $name, null];
        }

        $id = (int) ($data['client_id'] ?? 0);

        // Keep the existing client on edit even if it is no longer in the user's own list.
        if ($meeting && $meeting->client_type === $type && (int) $meeting->client_id === $id) {
            return [$id, $meeting->client_name, $meeting->client_contact];
        }

        $options = $this->clientOptions($user);

        $record = match ($type) {
            'student' => $options['students']->firstWhere('id', $id),
            'lead' => $options['leads']->firstWhere('id', $id),
            'partner' => $options['partners']->firstWhere('id', $id),
        };

        if (! $record) {
            throw ValidationException::withMessages(['client_id' => 'Choose a client from the list.']);
        }

        $contact = match ($type) {
            'lead' => $record->contact ?: $record->email,
            'partner' => $record->email,
            default => null,
        };

        return [$record->id, $record->name, $contact];
    }
}

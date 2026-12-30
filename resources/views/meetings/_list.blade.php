{{-- Meeting rows. $meetings, $showOutcome (staff only), $admin (Client Meeting Record view). --}}
@php
    $viewer = auth()->user();
    $isStaff = $viewer->isCounselor() || $viewer->hasBackOfficeAccess();
    $statusClass = fn ($s) => match ($s) { 'Completed' => 'teal', 'Cancelled', 'No-show' => 'coral', 'Rescheduled' => 'amber', default => 'gray' };
@endphp

<div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead>
            <tr>
                <th>When</th>
                <th>Client</th>
                <th>Title</th>
                <th>Platform</th>
                <th>Conducted by</th>
                <th>Status</th>
                @if ($isStaff)<th>Outcome</th>@endif
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($meetings as $meeting)
                <tr @if ($meeting->isToday() && $meeting->isUpcoming()) style="background:#fff8e6;" @endif>
                    <td class="text-nowrap">
                        <div class="fw-semibold">{{ $meeting->starts_at->format('D, d M Y') }}</div>
                        <div class="small text-muted">{{ $meeting->starts_at->format('h:i A') }} &middot; {{ $meeting->duration_minutes }} min</div>
                        @if ($meeting->isToday() && $meeting->isUpcoming())<span class="badge bg-warning text-dark">Today</span>@endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $meeting->client_name }}</div>
                        <div class="small text-muted">{{ $meeting->clientTypeLabel() }}@if ($isStaff && $meeting->client_contact) &middot; {{ $meeting->client_contact }}@endif</div>
                    </td>
                    <td>
                        {{ $meeting->title }}
                        @if ($meeting->agenda)<div class="small text-muted" style="white-space:pre-wrap;">{{ \Illuminate\Support\Str::limit($meeting->agenda, 120) }}</div>@endif
                    </td>
                    <td>{{ $meeting->platform }}</td>
                    <td>
                        {{ $meeting->conductedBy->name ?? '—' }}
                        @if ($meeting->participants->isNotEmpty())
                            <div class="small text-muted">+ {{ $meeting->participants->pluck('name')->join(', ') }}</div>
                        @endif
                    </td>
                    <td><span class="chip static {{ $statusClass($meeting->status) }}">{{ $meeting->status }}</span></td>
                    @if ($isStaff)
                        <td class="small" style="max-width:240px; white-space:pre-wrap;">{{ $meeting->outcome_notes ? \Illuminate\Support\Str::limit($meeting->outcome_notes, 160) : '—' }}</td>
                    @endif
                    <td class="text-nowrap text-end">
                        @if ($meeting->link && $meeting->isUpcoming() && ! in_array($meeting->status, ['Cancelled'], true))
                            <a href="{{ $meeting->link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success">Join</a>
                        @endif
                        {{-- "Add outcome" (past meeting still Scheduled) is hidden for now; Edit shows in every other case. --}}
                        @if ($isStaff && $meeting->canBeManagedBy($viewer) && ! (! $meeting->isUpcoming() && $meeting->status === 'Scheduled'))
                            <a href="{{ route('meetings.edit', $meeting) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        @endif
                        @if ($isStaff && $meeting->canBeManagedBy($viewer))
                            {{-- Quick status change: saves as soon as a new status is picked. --}}
                            <form method="POST" action="{{ route('meetings.status', $meeting) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" aria-label="Update status"
                                        onchange="if (confirm('Set this meeting to ' + this.value + '?' + (['Cancelled','Rescheduled'].includes(this.value) ? ' Everyone added will be notified.' : ''))) { this.form.submit(); } else { this.value = '{{ $meeting->status }}'; }">
                                    @foreach (\App\Models\Meeting::STATUSES as $status)
                                        <option value="{{ $status }}" @selected($meeting->status === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                        @if ($viewer->isAdmin() || $meeting->created_by_id === $viewer->id)
                            <form method="POST" action="{{ route('meetings.destroy', $meeting) }}" class="d-inline" onsubmit="return confirm('Delete this meeting?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $isStaff ? 8 : 7 }}" class="empty-state">No meetings.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

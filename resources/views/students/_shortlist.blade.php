{{-- Opportunity shortlist. Staff only: shown on the Student Detail page to admin, processing team and the assigned counselor. --}}
@php
    $canShortlist = \Illuminate\Support\Facades\Schema::hasTable('student_opportunity')
        && \App\Models\StudentOpportunity::canManage(auth()->user(), $student);

    if ($canShortlist) {
        \App\Models\StudentOpportunity::syncWithApplications($student);

        $shortlistItems = \App\Models\StudentOpportunity::where('student_id', $student->id)
            ->with(['opportunity', 'addedBy', 'actionedBy', 'application'])->get()
            ->filter(fn ($i) => $i->opportunity);

        // Active first, upcoming deadlines first, expired at the bottom.
        $byDeadline = fn ($items) => $items->sortBy(fn ($i) => [$i->opportunity->daysLeft() < 0 ? 1 : 0, $i->opportunity->deadline?->timestamp ?? PHP_INT_MAX])->values();
        $shortlisted = $byDeadline($shortlistItems->where('status', \App\Models\StudentOpportunity::SHORTLISTED));
        $applied = $shortlistItems->where('status', \App\Models\StudentOpportunity::APPLIED)->sortByDesc('actioned_at')->values();
        $removed = $shortlistItems->where('status', \App\Models\StudentOpportunity::REMOVED)->sortByDesc('actioned_at')->values();

        // The add dropdown leaves out opportunities already on the shortlist (an already-applied one can be added: it shows as Applied).
        $takenIds = $shortlistItems->where('status', '!=', \App\Models\StudentOpportunity::REMOVED)->pluck('opportunity_id')->all();
        $shortlistChoices = $opportunities->whereNotIn('id', $takenIds)->values();
    }
@endphp

@if ($canShortlist)
<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Shortlisted Opportunities ({{ $shortlisted->count() }})</h2>
            <p>Options to apply for later &middot; visible to admin, processing team and the counselor only</p>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#addShortlist">+ Shortlist opportunity</button>
    </div>

    <div class="collapse" id="addShortlist">
        <form method="POST" action="{{ route('students.shortlist.store', $student) }}" class="form-row p-3 border-top">
            @csrf
            @include('partials._opportunity_search_select', ['opportunities' => $shortlistChoices])
            <input type="text" class="form-control" name="note" maxlength="1000" placeholder="Note (optional), e.g. Matches budget, Sep intake">
            <button class="btn btn-primary" type="submit">Shortlist</button>
        </form>
    </div>

    <div class="p-3 pt-2">
        @forelse ($shortlisted as $item)
            @php
                $opp = $item->opportunity;
                $days = $opp->deadline ? $opp->daysLeft() : null;
                $deadlineChip = $days === null ? 'gray' : ($days < 0 ? 'coral' : ($days <= 30 ? 'amber' : 'teal'));
                $deadlineText = $days === null ? 'No deadline' : ($days < 0 ? 'Expired' : ($days === 0 ? 'Closes today' : $days.' days left'));
            @endphp
            <div class="d-flex gap-3 border-top py-2 small flex-wrap align-items-start">
                <div class="flex-grow-1" style="min-width:260px;">
                    <div class="fw-bold" style="font-size:14px;">{{ $opp->name }}@if ($opp->country) <span class="text-muted fw-normal">&mdash; {{ $opp->country }}</span>@endif</div>
                    <div class="mt-1 d-flex gap-2 flex-wrap align-items-center">
                        <span class="chip static gray">{{ $opp->type === 'research_publication' ? 'Research' : 'Study abroad' }}</span>
                        <span class="chip static {{ $deadlineChip }}">Deadline: {{ $opp->deadline?->format('d M Y') ?? '—' }} &middot; {{ $deadlineText }}</span>
                        @if ((float) $opp->cost > 0)<span>Cost: <strong>{{ number_format((float) $opp->cost, 0) }} {{ $opp->currency }}</strong></span>@endif
                        @if ($opp->official_link)<a href="{{ $opp->official_link }}" target="_blank" rel="noopener">Official link &#8599;</a>@endif
                    </div>
                    <div class="text-muted mt-1">Shortlisted by <strong>{{ \App\Models\StudentOpportunity::personLabel($item->addedBy) }}</strong> &middot; {{ $item->created_at->format('d M Y') }}</div>
                    @if ($item->note)<div class="mt-1" style="white-space:pre-wrap;"><span class="text-muted">Note:</span> {{ $item->note }}</div>@endif
                </div>
                <div class="d-flex gap-2 ms-auto">
                    <form method="POST" action="{{ route('student-shortlist.apply', $item) }}" onsubmit="return confirm('Create an application for {{ addslashes($opp->name) }}?');">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-primary" type="submit">Apply</button>
                    </form>
                    <form method="POST" action="{{ route('student-shortlist.remove', $item) }}" onsubmit="return confirm('Remove this opportunity from the shortlist?');">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-muted small mb-0 border-top pt-2">No opportunities shortlisted yet.</p>
        @endforelse

        @if ($applied->isNotEmpty())
            <div class="fw-bold small text-uppercase mt-3 mb-1" style="color:#1F4E86;">Applied ({{ $applied->count() }})</div>
            @foreach ($applied as $item)
                <div class="border-top py-2 small">
                    <strong>{{ $item->opportunity->name }}</strong>@if ($item->opportunity->country) <span class="text-muted">&mdash; {{ $item->opportunity->country }}</span>@endif
                    <span class="chip static teal ms-1">Applied</span>
                    <div class="text-muted">
                        Shortlisted by {{ \App\Models\StudentOpportunity::personLabel($item->addedBy) }} &middot; {{ $item->created_at->format('d M Y') }}
                        @if ($item->actionedBy)
                            &middot; Applied by {{ \App\Models\StudentOpportunity::personLabel($item->actionedBy) }} &middot; {{ $item->actioned_at?->format('d M Y') }}
                        @else
                            &middot; Applied {{ $item->application?->created_at?->format('d M Y') }}
                        @endif
                        @if ($item->application_id) &middot; see Applications below @endif
                    </div>
                </div>
            @endforeach
        @endif

        @if ($removed->isNotEmpty())
            <details class="mt-3">
                <summary class="small text-muted">Removed ({{ $removed->count() }})</summary>
                @foreach ($removed as $item)
                    <div class="d-flex border-top py-2 small align-items-center gap-2 flex-wrap">
                        <div>
                            <strong>{{ $item->opportunity->name }}</strong>
                            <div class="text-muted">Shortlisted by {{ \App\Models\StudentOpportunity::personLabel($item->addedBy) }} &middot; Removed by {{ \App\Models\StudentOpportunity::personLabel($item->actionedBy) }} &middot; {{ $item->actioned_at?->format('d M Y') }}</div>
                        </div>
                        <form method="POST" action="{{ route('student-shortlist.restore', $item) }}" class="ms-auto">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-secondary py-0" type="submit">Restore</button>
                        </form>
                    </div>
                @endforeach
            </details>
        @endif
    </div>
</div>
@endif

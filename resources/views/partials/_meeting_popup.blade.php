{{-- Meeting pop-up: shown to everyone added to a meeting when it is scheduled or changed, until "Got it". --}}
@php
    $meetingNotices = auth()->check() ? \App\Models\MeetingNotice::pendingFor(auth()->user()) : collect();
@endphp

@if ($meetingNotices->isNotEmpty())
    <div class="modal fade" id="meetingPopup" tabindex="-1" aria-labelledby="meetingPopupTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header" style="background:#0f766e; color:#fff;">
                    <h5 class="modal-title" id="meetingPopupTitle">&#128249; Meeting {{ $meetingNotices->count() > 1 ? 'Updates' : 'Update' }}</h5>
                </div>
                <div class="modal-body">
                    @foreach ($meetingNotices as $notice)
                        @php $mt = $notice->meeting; @endphp
                        <div class="{{ $loop->last ? '' : 'border-bottom pb-3 mb-3' }}">
                            <span class="badge {{ match ($notice->kind) { 'updated' => 'bg-warning text-dark', 'cancelled' => 'bg-danger', default => 'bg-success' } }} mb-1">
                                {{ match ($notice->kind) { 'updated' => 'Meeting changed', 'cancelled' => 'Meeting cancelled', default => 'New meeting' } }}
                            </span>
                            <div class="fw-bold">{{ $mt->title }}</div>
                            <div class="small text-muted">With {{ $mt->client_name }} ({{ $mt->clientTypeLabel() }}) &middot; conducted by {{ $mt->conductedBy->name ?? '—' }}</div>
                            <div class="mt-2"><strong>When:</strong> {{ $mt->starts_at->format('D, d M Y · h:i A') }} ({{ $mt->duration_minutes }} min)</div>
                            <div><strong>Platform:</strong> {{ $mt->platform }}</div>
                            @if ($mt->link && $notice->kind !== 'cancelled')
                                <div class="mt-1"><a href="{{ $mt->link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success">Join link</a></div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <a href="{{ route('meetings.index') }}" class="btn btn-outline-secondary">My Meetings</a>
                    <form method="POST" action="{{ route('meetings.notices.seen') }}">
                        @csrf
                        @foreach ($meetingNotices as $notice)
                            <input type="hidden" name="notice_ids[]" value="{{ $notice->id }}">
                        @endforeach
                        <button type="submit" class="btn btn-primary">Got it</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // If the interview pop-up is also open, show this one after it closes.
                const interview = document.getElementById('interviewPopup');
                const show = () => new bootstrap.Modal(document.getElementById('meetingPopup')).show();
                if (interview) {
                    interview.addEventListener('hidden.bs.modal', show, { once: true });
                } else {
                    show();
                }
            });
        </script>
    @endpush
@endif

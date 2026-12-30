{{-- Interview pop-up: shown to the student's counselor, partner company and the student
     when the processing team schedules or updates an interview, until they press "Got it". --}}
@php
    $interviewNotices = auth()->check() ? \App\Models\InterviewNotice::pendingFor(auth()->user()) : collect();
@endphp

@if ($interviewNotices->isNotEmpty())
    <div class="modal fade" id="interviewPopup" tabindex="-1" aria-labelledby="interviewPopupTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header" style="background:#6b21a8; color:#fff;">
                    <h5 class="modal-title" id="interviewPopupTitle">&#128197; Interview {{ $interviewNotices->count() > 1 ? 'Updates' : 'Update' }}</h5>
                </div>
                <div class="modal-body">
                    @foreach ($interviewNotices as $notice)
                        @php $iv = $notice->interview; @endphp
                        <div class="{{ $loop->last ? '' : 'border-bottom pb-3 mb-3' }}">
                            <span class="badge {{ $notice->kind === 'updated' ? 'bg-warning text-dark' : 'bg-success' }} mb-1">
                                {{ $notice->kind === 'updated' ? 'Interview changed' : 'New interview' }}
                            </span>
                            <div class="fw-bold">{{ $iv->application->student->name }}</div>
                            @if ($iv->application->opportunity)
                                <div class="small text-muted">{{ $iv->application->opportunity->name }}@if ($iv->application->opportunity->country) &middot; {{ $iv->application->opportunity->country }}@endif</div>
                            @endif
                            <div class="mt-2"><strong>When:</strong> {{ $iv->interview_at->format('D, d M Y · h:i A') }}</div>
                            @if ($iv->mode || $iv->location)
                                <div><strong>Where:</strong> {{ $iv->mode }}@if ($iv->mode && $iv->location) &middot; @endif{{ $iv->location }}</div>
                            @endif
                            @if ($iv->requirements)
                                <div class="mt-1" style="white-space:pre-wrap;"><strong>Requirements:</strong> {{ $iv->requirements }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <form method="POST" action="{{ route('interviews.notices.seen') }}">
                        @csrf
                        @foreach ($interviewNotices as $notice)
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
                new bootstrap.Modal(document.getElementById('interviewPopup')).show();
            });
        </script>
    @endpush
@endif

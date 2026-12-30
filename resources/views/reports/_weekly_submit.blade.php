{{-- Submit box. $start, $submitted (WeeklyReport|null). --}}
<div class="panel no-print">
    <div class="panel-head">
        <div>
            <h2>Submit to Admin</h2>
            <p>
                @if ($submitted)
                    &#10003; Submitted {{ $submitted->submitted_at->format('D d M Y, h:i A') }}. You can submit again to replace it with the latest numbers.
                @else
                    Not submitted yet for this week.
                @endif
            </p>
        </div>
    </div>
    <form method="POST" action="{{ route('reports.weekly.submit') }}" class="p-3">
        @csrf
        <input type="hidden" name="week" value="{{ $start->toDateString() }}">
        <label class="form-label">Summary comment <span class="text-muted small">(optional — highlights, problems, plans for next week)</span></label>
        <textarea class="form-control mb-2" name="comment" rows="3" maxlength="3000">{{ old('comment', $submitted?->comment) }}</textarea>
        <button class="btn btn-primary" type="submit">{{ $submitted ? 'Re-submit' : 'Submit' }} weekly report</button>
    </form>
</div>

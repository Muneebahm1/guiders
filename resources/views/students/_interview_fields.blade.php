{{-- Shared inputs for the schedule and edit interview forms. $interview is null when scheduling. --}}
<label class="small">Date
    <input class="form-control form-control-sm" type="date" name="interview_date" required
           value="{{ $interview?->interview_at->format('Y-m-d') }}">
</label>
<label class="small">Time
    <input class="form-control form-control-sm" type="time" name="interview_time" required
           value="{{ $interview?->interview_at->format('H:i') }}">
</label>
<label class="small">Mode
    <select class="form-select form-select-sm" name="mode">
        <option value="">Select&hellip;</option>
        @foreach (\App\Models\Interview::MODES as $mode)
            <option value="{{ $mode }}" @selected($interview?->mode === $mode)>{{ $mode }}</option>
        @endforeach
    </select>
</label>
<label class="small">Link / Venue
    <input class="form-control form-control-sm" name="location" maxlength="255" placeholder="Meeting link or address"
           value="{{ $interview?->location }}">
</label>
<textarea class="form-control form-control-sm" name="requirements" rows="3" maxlength="2000"
          placeholder="Requirements (documents to bring, preparation, dress code…)">{{ $interview?->requirements }}</textarea>

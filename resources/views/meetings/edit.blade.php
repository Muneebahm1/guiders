@extends('layouts.app')

@section('title', 'Edit Meeting')
@section('subtitle', $meeting->title.' — '.$meeting->client_name)

@section('content')
    <div class="panel">
        <form method="POST" action="{{ route('meetings.update', $meeting) }}" class="p-3">
            @csrf @method('PATCH')

            @include('meetings._form', ['meeting' => $meeting])

            <hr>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" required>
                        @foreach (\App\Models\Meeting::STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('status', $meeting->status) === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Outcome notes <span class="text-muted small">(staff only — what was discussed, next steps)</span></label>
                    <textarea class="form-control" name="outcome_notes" rows="3" maxlength="5000">{{ old('outcome_notes', $meeting->outcome_notes) }}</textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('meetings.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
            <div class="small text-muted mt-2">Changing the date, time, link, platform, title or participants notifies everyone added. Saving only the status or outcome does not.</div>
        </form>
    </div>
@endsection

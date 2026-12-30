@extends('layouts.app')

@section('title', 'My Meetings')
@section('subtitle', 'Online meetings you are part of')

@section('content')
    @if ($canSchedule)
        <div class="panel">
            <div class="panel-head">
                <div><h2>Schedule a Meeting</h2><p>Create the Zoom / Google Meet link first, then paste it here.</p></div>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#meetingForm">+ Schedule meeting</button>
            </div>
            <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="meetingForm">
                <form method="POST" action="{{ route('meetings.store') }}" class="p-3 border-top">
                    @csrf
                    @include('meetings._form', ['meeting' => null])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">Schedule &amp; notify</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <div><h2>Upcoming</h2><p>{{ $upcoming->count() }} meeting{{ $upcoming->count() === 1 ? '' : 's' }}</p></div>
        </div>
        @include('meetings._list', ['meetings' => $upcoming])
    </div>

    <div class="panel">
        <div class="panel-head">
            <div><h2>Past</h2><p>{{ $past->count() }} meeting{{ $past->count() === 1 ? '' : 's' }}</p></div>
        </div>
        @include('meetings._list', ['meetings' => $past])
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Client Meeting Record')
@section('subtitle', 'All online meetings with students and companies')

@section('content')
    <div class="panel no-print">
        <form method="GET" action="{{ route('meetings.all') }}" class="form-row">
            <input class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}" title="From">
            <input class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}" title="To">
            <select class="form-select" name="staff_id">
                <option value="">All staff</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected(($filters['staff_id'] ?? '') == $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
            <select class="form-select" name="client_type">
                <option value="">All clients</option>
                @foreach (\App\Models\Meeting::CLIENT_TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['client_type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-select" name="status">
                <option value="">All statuses</option>
                @foreach (\App\Models\Meeting::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <select class="form-select" name="platform">
                <option value="">All platforms</option>
                @foreach (\App\Models\Meeting::PLATFORMS as $platform)
                    <option value="{{ $platform }}" @selected(($filters['platform'] ?? '') === $platform)>{{ $platform }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a href="{{ route('meetings.all') }}" class="btn btn-outline-secondary">Reset</a>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Print</button>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div><h2>By Staff</h2><p>{{ $meetings->count() }} meeting{{ $meetings->count() === 1 ? '' : 's' }} in this view</p></div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Conducted by</th><th>Total</th><th>Completed</th><th>No-show</th><th>Cancelled</th></tr></thead>
                <tbody>
                    @forelse ($perStaff as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['total'] }}</td>
                            <td>{{ $row['completed'] }}</td>
                            <td>{{ $row['no_show'] }}</td>
                            <td>{{ $row['cancelled'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No meetings.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div><h2>Meetings</h2><p>Newest first</p></div>
        </div>
        @include('meetings._list', ['meetings' => $meetings])
    </div>
@endsection

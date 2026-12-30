@extends('layouts.app')

@section('title', 'Completed Cases')
@section('subtitle', 'Students who travelled — kept as a record, with a brief case report')

@section('content')
    <div class="panel">
        <form method="GET" action="{{ route('cases.index') }}" class="form-row p-3">
            <input class="form-control" name="q" placeholder="Search student, program or country" value="{{ $filters['q'] ?? '' }}">
            <input class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}" title="Travelled from">
            <input class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}" title="Travelled to">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a href="{{ route('cases.index') }}" class="btn btn-outline-secondary">Reset</a>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div><h2>Completed Cases</h2><p>{{ $cases->count() }} case{{ $cases->count() === 1 ? '' : 's' }}</p></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr><th>Student</th><th>Program / University</th><th>Country</th><th>Registered by</th><th>Travelled on</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($cases as $case)
                        <tr>
                            <td class="fw-semibold">{{ $case->student->name ?? '—' }}</td>
                            <td>{{ $case->opportunity->name ?? '—' }}</td>
                            <td>{{ $case->opportunity->country ?? '—' }}</td>
                            <td>{{ $case->student?->counselor?->name ?? ($case->student?->partner ? 'Partner: '.$case->student->partner->name : '—') }}</td>
                            <td class="text-nowrap">{{ $case->travel_date?->format('d M Y') ?? '—' }}</td>
                            <td class="text-end"><a href="{{ route('cases.show', $case) }}" class="btn btn-sm btn-outline-primary">View report</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No completed cases yet. A case appears here when its application is marked Travelled.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

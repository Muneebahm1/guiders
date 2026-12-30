@extends('layouts.app')

@section('title', 'Weekly Reports')
@section('subtitle', 'Reports submitted by the processing team and counselors')

@section('content')
    <div class="panel">
        <div class="p-3">
            @include('reports._weekly_week_picker', ['route' => 'reports.weekly', 'extra' => ['tab' => $tab]])
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        @foreach (\App\Models\WeeklyReport::TYPES as $type => $label)
            @php $list = $sections[$type]; $done = $list->filter(fn ($r) => $r['report'])->count(); @endphp
            <li class="nav-item">
                <a class="nav-link {{ $tab === $type ? 'active' : '' }}" href="{{ route('reports.weekly', ['week' => $start->toDateString(), 'tab' => $type]) }}">
                    {{ $label }} <span class="badge {{ $done === $list->count() && $list->count() ? 'bg-success' : 'bg-secondary' }}">{{ $done }}/{{ $list->count() }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="panel">
        <div class="panel-head">
            <div><h2>{{ \App\Models\WeeklyReport::TYPES[$tab] }} — submissions</h2><p>Not submitted are highlighted</p></div>
            <a class="btn btn-sm btn-outline-secondary" href="{{ $tab === 'processing' ? route('reports.weekly.processing', ['week' => $start->toDateString()]) : route('reports.weekly.counselor', ['week' => $start->toDateString()]) }}">Open live report</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr><th>Name</th><th>Status</th><th>Submitted</th><th>Comment</th><th></th></tr></thead>
                <tbody>
                    @forelse ($sections[$tab] as $entry)
                        <tr @unless ($entry['report']) style="background:#fdecec;" @endunless>
                            <td class="fw-semibold">{{ $entry['user']->name }}</td>
                            <td>
                                @if ($entry['report'])
                                    <span class="chip static teal">&#10003; Submitted</span>
                                @else
                                    <span class="chip static coral">&#10007; Not submitted</span>
                                @endif
                            </td>
                            <td class="small text-nowrap">{{ $entry['report']?->submitted_at->format('D d M, h:i A') ?? '—' }}</td>
                            <td class="small" style="max-width:380px;white-space:pre-wrap;">{{ $entry['report'] ? \Illuminate\Support\Str::limit($entry['report']->comment ?? '—', 200) : '' }}</td>
                            <td class="text-end">
                                @if ($entry['report'])
                                    <a href="{{ route('reports.weekly.show', $entry['report']) }}" class="btn btn-sm btn-outline-primary">View</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No users with this role.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Weekly Report — Processing Team')
@section('subtitle', 'Enrolled students, who registered them, work started and opportunities selected')

@section('content')
    <div class="panel no-print">
        <div class="p-3 d-flex flex-column gap-2">
            @include('reports._weekly_week_picker', ['route' => 'reports.weekly.processing', 'extra' => $filters])
            <form method="GET" action="{{ route('reports.weekly.processing') }}" class="d-flex gap-2 flex-wrap">
                <input type="hidden" name="week" value="{{ $start->toDateString() }}">
                <select class="form-select form-select-sm" name="scope" style="max-width:240px;">
                    <option value="">All enrolled students</option>
                    <option value="week" @selected(($filters['scope'] ?? '') === 'week')>Only new / active this week</option>
                </select>
                <select class="form-select form-select-sm" name="work" style="max-width:200px;">
                    <option value="">Work started: any</option>
                    <option value="started" @selected(($filters['work'] ?? '') === 'started')>Started</option>
                    <option value="not" @selected(($filters['work'] ?? '') === 'not')>Not started</option>
                </select>
                <button class="btn btn-sm btn-primary" type="submit">Filter</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">Print</button>
            </form>
        </div>
    </div>

    @include('reports._weekly_processing_table', ['data' => $data, 'rows' => $rows])

    @if ($canSubmit)
        @include('reports._weekly_submit', ['start' => $start, 'submitted' => $submitted])
    @endif
@endsection

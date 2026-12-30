@extends('layouts.app')

@section('title', 'Weekly Report — Counselor')
@section('subtitle', 'Work on leads this week')

@section('content')
    <div class="panel no-print">
        <div class="p-3 d-flex flex-column gap-2">
            @include('reports._weekly_week_picker', ['route' => 'reports.weekly.counselor', 'extra' => $canSubmit ? [] : ['counselor_id' => $selectedCounselor?->id]])
            @unless ($canSubmit)
                <form method="GET" action="{{ route('reports.weekly.counselor') }}" class="d-flex gap-2">
                    <input type="hidden" name="week" value="{{ $start->toDateString() }}">
                    <select class="form-select form-select-sm" name="counselor_id" style="max-width:260px;" onchange="this.form.submit()">
                        @foreach ($counselors as $counselor)
                            <option value="{{ $counselor->id }}" @selected($selectedCounselor?->id === $counselor->id)>{{ $counselor->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endunless
            <div><button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">Print</button></div>
        </div>
    </div>

    @if ($data)
        @include('reports._weekly_counselor_table', ['data' => $data])
    @else
        <div class="panel"><p class="empty-state">No counselors yet.</p></div>
    @endif

    @if ($canSubmit)
        @include('reports._weekly_submit', ['start' => $start, 'submitted' => $submitted])
    @endif
@endsection

@extends('layouts.app')

@section('title', \App\Models\WeeklyReport::TYPES[$report->type].' Weekly Report')
@section('subtitle', ($report->user->name ?? 'Unknown').' · week of '.$report->week_start->format('d M Y'))

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>{{ $report->user->name ?? 'Unknown' }} — {{ $report->week_start->format('D d M') }} to {{ $report->week_start->copy()->addDays(6)->format('D d M Y') }}</h2>
                <p>Submitted {{ $report->submitted_at->format('D d M Y, h:i A') }} · frozen copy at submission time</p>
            </div>
            <div class="d-flex gap-2 no-print">
                <a href="{{ route('reports.weekly', ['week' => $report->week_start->toDateString(), 'tab' => $report->type]) }}" class="btn btn-sm btn-outline-secondary">&larr; Back</a>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">Print</button>
            </div>
        </div>
        @if ($report->comment)
            <div class="p-3" style="white-space:pre-wrap;"><strong>Comment:</strong> {{ $report->comment }}</div>
        @endif
    </div>

    @if ($report->type === 'processing')
        @include('reports._weekly_processing_table', ['data' => $report->data, 'rows' => $report->data['rows'] ?? []])
    @else
        @include('reports._weekly_counselor_table', ['data' => $report->data])
    @endif
@endsection

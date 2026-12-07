@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Your pipeline at a glance')

@section('content')
    @include('partials._reminder_banner', ['reminders' => $reminders ?? collect()])

    <div class="stat-row">
        @foreach ($stats as $label => $value)
            <div class="stat-card">
                <div class="stat-num">{{ $value }}</div>
                <div class="stat-label">{{ $label }}</div>
            </div>
        @endforeach
    </div>

@endsection

@extends('layouts.app')

@section('title', $student->name)
@section('subtitle', 'Case progress — read-only')

@section('content')
    <div class="readonly-banner">
        This is read-only. The processing team updates each stage as the case moves forward. To change the student's details, contact the team. You can add more documents below.
    </div>

    <p class="text-muted">
        <a href="{{ route('students.index') }}">&larr; My Registered Students</a>
        &middot; Registered {{ $student->created_at->format('d M Y') }}
        @if ($student->counselor) &middot; Counselor: {{ $student->counselor->name }}@endif
    </p>

    @forelse ($student->applications as $application)
        @include('students._application_timeline', ['application' => $application, 'editable' => false])
    @empty
        <div class="panel"><p class="empty-state">No applications on file yet.</p></div>
    @endforelse

    @include('students._profile_documents', ['student' => $student])
@endsection

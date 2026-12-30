@extends('layouts.app')

@section('title', 'Case Report — '.$student->name)
@section('subtitle', ($application->opportunity->name ?? 'Application').' · travelled '.($application->travel_date?->format('d M Y') ?? '—'))

@php
    $section = 'fw-bold text-uppercase small mb-2 mt-3';
    $sectionStyle = 'color:#1F4E86;letter-spacing:.04em;border-left:3px solid #1F4E86;padding-left:8px;';
@endphp

@section('content')
    <div class="panel print-area">
        <div class="panel-head no-print">
            <div><h2>Case Report</h2><p>Read-only record of the whole process</p></div>
            <div class="d-flex gap-2">
                <a href="{{ route('cases.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Completed Cases</a>
                <a href="{{ route('students.detail', $student) }}" class="btn btn-sm btn-outline-secondary">Student page</a>
                <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">Print</button>
            </div>
        </div>

        <div class="p-4">
            {{-- Summary --}}
            <div class="d-flex justify-content-between flex-wrap gap-2 pb-2 mb-2" style="border-bottom:2px solid #1F4E86;">
                <div>
                    <div class="fs-5 fw-bold">{{ $student->name }}</div>
                    <div class="text-muted small">Application #{{ $application->id }} &middot; {{ $application->opportunity->name ?? 'No program' }}@if ($application->opportunity?->country) &middot; {{ $application->opportunity->country }}@endif</div>
                </div>
                <div class="text-end small">
                    <span class="chip static teal">&#10003; Case completed</span>
                    <div class="text-muted mt-1">Travelled {{ $application->travel_date?->format('d M Y') ?? '—' }}</div>
                </div>
            </div>

            <div class="row row-cols-2 row-cols-md-4 g-2 small mb-2">
                <div class="col"><span class="text-muted">Counselor:</span> <strong>{{ $student->counselor->name ?? '—' }}</strong></div>
                <div class="col"><span class="text-muted">Partner:</span> <strong>{{ $student->partner->name ?? '—' }}</strong></div>
                <div class="col"><span class="text-muted">Registered:</span> <strong>{{ $student->created_at->format('d M Y') }}</strong></div>
                <div class="col"><span class="text-muted">Total duration:</span> <strong>{{ $application->travel_date ? (int) $student->created_at->diffInDays($application->travel_date).' days' : '—' }}</strong></div>
            </div>

            {{-- Final status --}}
            <div class="{{ $section }}" style="{{ $sectionStyle }}">Final Status</div>
            <div class="row row-cols-2 row-cols-md-6 g-2 small">
                @foreach (['Application' => $application->app_stage, 'Fee' => $application->fee_status, 'Tuition Fee' => $application->tuition_status, 'Ministry Docs' => $application->ministry_status, 'Visa' => $application->visa_stage, 'Travel' => $application->travel_status] as $label => $value)
                    <div class="col"><div class="border rounded p-2 h-100"><div class="text-muted" style="font-size:.72rem;text-transform:uppercase;">{{ $label }}</div><strong>{{ $value }}</strong></div></div>
                @endforeach
            </div>

            {{-- Milestones --}}
            <div class="{{ $section }}" style="{{ $sectionStyle }}">Key Milestones</div>
            <table class="table table-sm small mb-0">
                <tbody>
                    @foreach ($milestones as $milestone)
                        <tr><td style="width:160px;" class="text-nowrap">{{ $milestone['date']->format('d M Y') }}</td><td>{{ $milestone['label'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Automatic stage history --}}
            <div class="{{ $section }}" style="{{ $sectionStyle }}">Stage History ({{ $application->stageChanges->count() }})</div>
            @if ($application->stageChanges->isNotEmpty())
                <table class="table table-sm small mb-0">
                    <thead><tr><th style="width:160px;">When</th><th>Who</th><th>Track</th><th>Change</th></tr></thead>
                    <tbody>
                        @foreach ($application->stageChanges as $change)
                            <tr>
                                <td class="text-nowrap">{{ $change->created_at?->format('d M Y, h:i A') }}</td>
                                <td>{{ $change->user->name ?? 'System' }}</td>
                                <td>{{ $change->fieldLabel() }}</td>
                                <td>{{ $change->old_value ?? '—' }} &rarr; <strong>{{ $change->new_value }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-muted small mb-0">No recorded stage changes (automatic recording started 24 Dec 2026; earlier changes were not tracked).</p>
            @endif

            {{-- Student profile --}}
            @if ($student->profileDetails())
                <div class="{{ $section }}" style="{{ $sectionStyle }}">Student Profile</div>
                <div class="row row-cols-2 row-cols-md-3 g-1 small">
                    @foreach ($student->profileDetails() as $label => $value)
                        <div class="col"><span class="text-muted">{{ $label }}:</span> <strong>{{ $value }}</strong></div>
                    @endforeach
                </div>
            @endif

            {{-- Stage notes timeline --}}
            <div class="{{ $section }}" style="{{ $sectionStyle }}">Process Timeline (stage notes)</div>
            @forelse ($application->stageNotes as $note)
                <div class="border-bottom py-2 small">
                    <span class="text-muted">{{ $note->created_at->format('d M Y, h:i A') }}</span>
                    &middot; <strong>{{ $note->user->name ?? 'Unknown' }}</strong>
                    &middot; <span class="chip static gray">{{ $note->field ? $note->fieldLabel().' → '.$note->value : 'Note only' }}</span>
                    @if ($note->note)<div style="white-space:pre-wrap;">{{ $note->note }}</div>@endif
                    @if ($note->missing_documents)<div style="white-space:pre-wrap;color:#7a4100;">&#128196; Missing documents: {{ $note->missing_documents }}</div>@endif
                    @if ($note->remarks)<div style="white-space:pre-wrap;">&#128172; Remarks: {{ $note->remarks }}</div>@endif
                    @if ($note->files->isNotEmpty())<div class="text-muted">&#128206; {{ $note->files->pluck('file_name')->join(', ') }}</div>@endif
                </div>
            @empty
                <p class="text-muted small mb-0">No stage notes were written for this application.</p>
            @endforelse

            {{-- Interviews & meetings --}}
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="{{ $section }}" style="{{ $sectionStyle }}">Interviews ({{ $application->interviews->count() }})</div>
                    @forelse ($application->interviews as $interview)
                        <div class="small border-bottom py-1">{{ $interview->interview_at->format('d M Y, h:i A') }} &middot; {{ $interview->mode ?? '—' }}@if ($interview->location) &middot; {{ $interview->location }}@endif</div>
                    @empty
                        <p class="text-muted small mb-0">None.</p>
                    @endforelse
                </div>
                <div class="col-md-6">
                    <div class="{{ $section }}" style="{{ $sectionStyle }}">Client Meetings ({{ $meetings->count() }})</div>
                    @forelse ($meetings as $meeting)
                        <div class="small border-bottom py-1">{{ $meeting->starts_at->format('d M Y') }} &middot; {{ $meeting->title }} &middot; {{ $meeting->status }}@if ($meeting->conductedBy) &middot; {{ $meeting->conductedBy->name }}@endif</div>
                    @empty
                        <p class="text-muted small mb-0">None.</p>
                    @endforelse
                </div>
            </div>

            {{-- Payments --}}
            <div class="{{ $section }}" style="{{ $sectionStyle }}">Payments</div>
            @if ($application->installments->isNotEmpty())
                <table class="table table-sm small mb-1">
                    <thead><tr><th>Installment</th><th>Amount</th><th>Due</th><th>Paid</th></tr></thead>
                    <tbody>
                        @foreach ($application->installments as $installment)
                            <tr>
                                <td>{{ $installment->title }}</td>
                                <td>{{ $installment->currency }} {{ number_format($installment->amount, 2) }}</td>
                                <td>{{ $installment->due_date?->format('d M Y') }}</td>
                                <td>{{ $installment->paid_date?->format('d M Y') ?? 'Unpaid' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="small mb-2">Total: <strong>{{ number_format($installmentsTotal, 2) }}</strong> &middot; Paid: <strong>{{ number_format($installmentsPaid, 2) }}</strong></div>
            @else
                <p class="text-muted small">No installments recorded.</p>
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="{{ $section }}" style="{{ $sectionStyle }}">Invoices ({{ $invoices->count() }})</div>
                    @forelse ($invoices as $invoice)
                        <div class="small border-bottom py-1">
                            <a href="{{ route('invoices.show', $invoice) }}" class="no-print-link">{{ $invoice->invoice_number }}</a>
                            &middot; {{ $invoice->issued_date?->format('d M Y') }} &middot; {{ $invoice->currency }} {{ number_format($invoice->total, 2) }}
                        </div>
                    @empty
                        <p class="text-muted small mb-0">None.</p>
                    @endforelse
                </div>
                <div class="col-md-6">
                    <div class="{{ $section }}" style="{{ $sectionStyle }}">Contracts ({{ $contracts->count() }})</div>
                    @forelse ($contracts as $contract)
                        <div class="small border-bottom py-1">
                            <a href="{{ route('contracts.show', $contract) }}" class="no-print-link">{{ $contract->created_at->format('d M Y') }}</a>
                            &middot; {{ $contract->university_tbd ? 'University TBD' : ($contract->university ?: '—') }}
                            &middot; {{ $contract->total_fee ? number_format($contract->total_fee, 2).' '.$contract->currency : '—' }}
                        </div>
                    @empty
                        <p class="text-muted small mb-0">None.</p>
                    @endforelse
                </div>
            </div>

            {{-- Clearance & documents --}}
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="{{ $section }}" style="{{ $sectionStyle }}">Dues Clearance</div>
                    @if ($application->clearance)
                        <div class="small">
                            Tuition cleared: <strong>{{ $application->clearance->tuition_cleared ? 'Yes' : 'No' }}</strong> &middot;
                            Service dues cleared: <strong>{{ $application->clearance->service_dues_cleared ? 'Yes' : 'No' }}</strong><br>
                            Signed off: <strong>{{ $application->clearance->signed_off ? 'Yes' : 'No' }}</strong>
                            @if ($application->clearance->signed_off_at) on {{ $application->clearance->signed_off_at->format('d M Y') }}@endif
                            @if ($application->clearance->signedOffBy) by {{ $application->clearance->signedOffBy->name }}@endif
                            @if ($application->clearance->remarks)<div class="mt-1" style="white-space:pre-wrap;">Remarks: {{ $application->clearance->remarks }}</div>@endif
                        </div>
                    @else
                        <p class="text-muted small mb-0">No clearance record.</p>
                    @endif
                </div>
                <div class="col-md-6">
                    <div class="{{ $section }}" style="{{ $sectionStyle }}">Student Documents ({{ $student->documents->count() }})</div>
                    @forelse ($student->documents as $document)
                        <div class="small">{{ $document->document_type }} &middot; {{ $document->file_name }}</div>
                    @empty
                        <p class="text-muted small mb-0">None.</p>
                    @endforelse
                </div>
            </div>

            {{-- Activity --}}
            <div class="{{ $section }}" style="{{ $sectionStyle }}">Activity History</div>
            <p class="text-muted small mb-1">Activity log entries that mention this student by name.</p>
            @forelse ($activity as $entry)
                <div class="small border-bottom py-1"><span class="text-muted">{{ $entry->created_at->format('d M Y, h:i A') }}</span> &middot; {{ $entry->user->name ?? 'System' }} &middot; {{ $entry->description }}</div>
            @empty
                <p class="text-muted small mb-0">No entries.</p>
            @endforelse
        </div>
    </div>
@endsection

@push('styles')
<style>
    @media print {
        @page { size: A4; margin: 12mm; }
        .sidebar, .topbar, .no-print { display: none !important; }
        .panel.print-area { border: none !important; box-shadow: none !important; }
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    }
</style>
@endpush

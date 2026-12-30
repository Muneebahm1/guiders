@extends('layouts.app')

@section('title', 'Contract — '.$contract->displayName())
@section('subtitle', 'Student Service Agreement')

@section('content')
    <div class="panel print-area">
        <div class="panel-head no-print">
            <div><h2>Contract for {{ $contract->displayName() }}</h2><p>&nbsp;</p></div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">Print</button>
                <a href="{{ route('contracts.pdf', $contract) }}" class="btn btn-primary btn-sm">Download PDF</a>
                @if ($contract->canBeManagedBy(auth()->user()))
                    <a href="{{ route('contracts.edit', $contract) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                    <form method="POST" action="{{ route('contracts.destroy', $contract) }}" class="d-inline" onsubmit="return confirm('Delete this contract permanently? This cannot be undone.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="contract-sheet p-4" style="--wm: url('{{ $layout['logoUrl'] }}');">
            {{-- Print frame: the empty <tfoot> repeats on every printed page and keeps room for the fixed address footer. --}}
            <table class="print-frame"><tfoot><tr><td><div class="print-footer-space"></div></td></tr></tfoot><tbody><tr><td>
            <div class="contract-letterhead d-flex align-items-center gap-3">
                <img src="{{ $layout['logoUrl'] }}" alt="{{ $layout['companyName'] }} logo" class="contract-logo" style="height:64px;width:auto;">
                <div>
                    <div class="fw-bold" style="font-size:18px;">{{ $layout['companyName'] }}</div>
                    <div class="text-muted small fst-italic">{{ $layout['header'] }}</div>
                </div>
            </div>

            <h2 class="contract-title text-center mb-3">STUDENT SERVICE AGREEMENT</h2>

            <div class="row row-cols-2 g-1 mb-3 contract-details-box" style="font-size:12.5px;">
                <div class="col"><span class="text-muted">Student Name:</span> <strong>{{ $contract->displayName() }}</strong></div>
                <div class="col"><span class="text-muted">Father / Guardian:</span> <strong>{{ $contract->guardian_name ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">CNIC / Passport #:</span> <strong>{{ $contract->cnic ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">Contact Number:</span> <strong>{{ $contract->phone ?: '—' }}</strong></div>
                <div class="col no-print"><span class="text-muted">Client Email:</span> <strong>{{ $contract->client_email ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">Destination Country:</span> <strong>{{ $contract->country ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">University / Institution:</span> <strong>{{ $contract->university_tbd ? 'To be finalized by The Guiders' : ($contract->university ?: '—') }}</strong></div>
                <div class="col"><span class="text-muted">Program / Course:</span> <strong>{{ $contract->course ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">Intake / Session:</span> <strong>{{ $contract->intake ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">Service Type:</span> <strong>{{ $contract->service_type ?: '—' }}</strong></div>
                <div class="col"><span class="text-muted">Agreement Date:</span> <strong>{{ $contract->created_at->format('M j, Y') }}</strong></div>
                <div class="col"><span class="text-muted">Total Contract Fee:</span> <strong>{{ $contract->total_fee ? number_format($contract->total_fee, 2).' '.$contract->currency : '—' }}</strong></div>
            </div>

            <div class="fw-bold text-uppercase small mb-1" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Service Details for This Student</div>
            <p class="mb-2" style="font-size:12.5px;white-space:pre-wrap;">{{ $contract->service_detail }}</p>

            <div class="fw-bold text-uppercase small mb-1 mt-2" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Terms &amp; Conditions</div>
            @if ($contract->selectedClauses())
                <ol class="mb-2" style="font-size:12.5px;">
                    @foreach ($contract->selectedClauses() as $clause)
                        <li class="mb-1"><strong>{{ $clause['title'] }}.</strong> {{ $clause['text'] }}</li>
                    @endforeach
                </ol>
            @endif

            @if ($contract->custom_terms)
                <div class="fw-bold text-uppercase small mb-1 mt-2" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Additional Terms</div>
                <p class="mb-2" style="font-size:12.5px;white-space:pre-wrap;">{{ $contract->custom_terms }}</p>
            @endif

            <div class="fw-bold text-uppercase small mb-1 mt-2" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Payment Installment Schedule</div>
            @if ($contract->installments->isEmpty())
                <p class="text-muted small mb-2">No installments added.</p>
            @else
                <table class="table table-sm mb-2" style="font-size:12px;">
                    <thead style="background:#E7EEF7;">
                        <tr><th>#</th><th>Payment Remarks</th><th>Amount ({{ $contract->currency }})</th><th>Due date</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($contract->installments as $i => $installment)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $installment->description ?: '—' }}</td>
                                <td>{{ number_format($installment->amount, 2) }}</td>
                                <td>{{ $installment->due_date?->format('M j, Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="fw-bold text-uppercase small mb-1 mt-2" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Requirements to be Fulfilled by Student</div>
            @if (empty($contract->requirements))
                <p class="text-muted small mb-2">No specific requirements listed.</p>
            @else
                <ul class="mb-2" style="font-size:12px;">
                    @foreach ($contract->requirements as $req)
                        <li class="mb-0">{{ $req['text'] }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($contract->additional_notes)
                <div class="fw-bold text-uppercase small mb-1 mt-2" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Additional Notes</div>
                <p class="mb-2" style="font-size:12.5px;white-space:pre-wrap;">{{ $contract->additional_notes }}</p>
            @endif

            <div class="row g-3 mt-4">
                <div class="col-6">
                    <div style="border-top:1px solid #1B1F22;padding-top:4px;" class="small text-muted">Signature — The Guiders Representative</div>
                </div>
                <div class="col-6">
                    <div style="border-top:1px solid #1B1F22;padding-top:4px;" class="small text-muted">Signature — Student / Guardian</div>
                </div>
            </div>

            @include('contracts._details', ['layout' => $layout])

            @include('contracts._footer', ['layout' => $layout])

            @if ($contract->updated_by_id)
                <div class="small text-muted mt-2 text-center">Last updated: {{ $contract->updated_at->format('M j, Y') }}@if ($contract->updatedBy) by {{ $contract->updatedBy->name }}@endif</div>
            @endif

            @include('contracts._declaration', ['contract' => $contract, 'layout' => $layout, 'logoSrc' => $layout['logoUrl']])

            <div class="text-muted small mt-3 no-print">Generated by {{ $contract->creator->name ?? '—' }} on {{ $contract->created_at->format('M j, Y') }}</div>
            </td></tr></tbody></table>
        </div>
    </div>

    <div class="panel no-print">
        <div class="panel-head">
            <div><h2>Change History</h2><p>{{ $contract->revisions->count() }} edit{{ $contract->revisions->count() === 1 ? '' : 's' }}</p></div>
        </div>
        @forelse ($contract->revisions->groupBy(fn ($r) => $r->created_at->format('Y-m-d')) as $day => $revisions)
            <div class="px-3 pt-3 fw-bold small text-uppercase" style="color:#1F4E86;">{{ \Illuminate\Support\Carbon::parse($day)->format('l, M j, Y') }}</div>
            @foreach ($revisions as $revision)
                <div class="px-3 py-2 border-bottom">
                    <div class="small"><strong>{{ $revision->user->name ?? 'Unknown' }}</strong> <span class="text-muted">at {{ $revision->created_at->format('h:i A') }}</span></div>
                    <table class="table table-sm mb-0 mt-1" style="font-size:12px;">
                        <thead><tr><th style="width:20%;">Field</th><th style="width:40%;">Before</th><th>After</th></tr></thead>
                        <tbody>
                            @foreach ($revision->changes as $change)
                                <tr>
                                    <td class="text-muted">{{ $change['field'] }}</td>
                                    <td style="white-space:pre-wrap;color:#a32020;">{{ $change['old'] !== '' ? $change['old'] : '—' }}</td>
                                    <td style="white-space:pre-wrap;color:#106b4b;">{{ $change['new'] !== '' ? $change['new'] : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        @empty
            <p class="empty-state">No edits yet.</p>
        @endforelse
    </div>
@endsection

@push('styles')
<style>
    /* Faded company logo watermark behind the contract text. */
    .contract-sheet { position: relative; isolation: isolate; }
    .contract-sheet::before {
        content: ""; position: absolute; inset: 0; z-index: -1; pointer-events: none;
        background: var(--wm) center 30% / 55% auto no-repeat; opacity: .07;
    }
    .contract-letterhead { background: linear-gradient(135deg, #eef4fb, #f8fafc); border-bottom: 3px solid #1F4E86; padding: 12px 14px; border-radius: 10px 10px 0 0; }
    .contract-title { letter-spacing: 2px; font-size: 19px; color: #1F4E86; margin-top: 16px; }
    .contract-details-box { border: 1px solid #d6e0ee; border-radius: 8px; padding: 8px 10px; background: rgba(247, 250, 255, .85); }
    .contract-sheet .text-uppercase[style*="1F4E86"] { border-left: 3px solid #1F4E86; padding-left: 8px; }
    .print-frame { width: 100%; border-collapse: collapse; }
    .contract-sheet table.print-frame > tbody > tr > td,
    .contract-sheet table.print-frame > tfoot > tr > td { padding: 0 !important; border: 0; }
    .print-frame > tfoot { display: none; }
    @media print {
        /* Office address footer at the bottom of every page (it used to spill alone onto page 2). */
        .print-frame > tfoot { display: table-footer-group; }
        .print-footer-space { height: 12mm; }
        .contract-sheet .row.mt-4 { margin-top: .9rem !important; }
        .contract-sheet .contract-details-box { padding: 5px 8px; }
        .contract-sheet table.table-sm th, .contract-sheet table.table-sm td { padding: .12rem .4rem !important; }
        .contract-sheet .contract-footer {
            position: fixed; left: 0; right: 0; bottom: 0;
            margin: 0 !important; padding-top: 3px !important;
            background: #fff; font-size: 9px !important; line-height: 1.25;
        }
        .contract-sheet::before { position: fixed; }
        .declaration-page { page-break-before: always; }
        @page {
            size: A4;
            margin: 8mm 10mm;
        }

        .sidebar, .topbar, .no-print { display: none !important; }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .contract-logo { height: 56px !important; width: auto !important; }

        body, .content, .main-content { margin: 0 !important; padding: 0 !important; }

        .panel.print-area {
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
        }

        .contract-sheet {
            padding: 0 !important;
            font-size: 11px;
            line-height: 1.25;
        }

        .contract-sheet table { font-size: 10.5px; }
        .contract-sheet table th, .contract-sheet table td { padding: .25rem .4rem !important; }
        .contract-sheet p, .contract-sheet ol, .contract-sheet ul { margin-bottom: .3rem !important; }
        .contract-sheet li { margin-bottom: .1rem !important; }
    }
</style>
@endpush

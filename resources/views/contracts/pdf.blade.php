<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Student Service Agreement</title>
    <style>
        @page { margin: 11mm 14mm 18mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1B1F22; line-height: 1.3; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .letterhead td { border-bottom: 2px solid #1F4E86; padding-bottom: 8px; }
        .logo { height: 58px; }
        .company { font-size: 16px; font-weight: bold; }
        .muted { color: #5B6570; }
        .title { text-align: center; font-size: 15px; letter-spacing: 1px; margin: 10px 0 8px; font-weight: bold; }
        .section { color: #1F4E86; font-weight: bold; text-transform: uppercase; font-size: 9.5px; letter-spacing: .04em; margin: 9px 0 4px; }
        .grid td { padding: 1.5px 4px; }
        .grid .label { color: #5B6570; width: 28%; }
        .inst th { background: #E7EEF7; font-size: 9px; text-transform: uppercase; text-align: left; }
        .inst td, .inst th { padding: 3px 6px; border-bottom: 1px solid #DEDCD3; }
        .clauses { margin: 0; padding-left: 18px; } .clauses li { margin-bottom: 2px; }
        ul { margin: 0 0 2px; padding-left: 18px; }
        .sign td { padding-top: 24px; width: 50%; }
        .keep, .keep tr, .inst tr, .grid tr { page-break-inside: avoid; }
        .section { page-break-after: avoid; }
        .sign div { border-top: 1px solid #1B1F22; padding-top: 4px; font-size: 9.5px; color: #5B6570; width: 88%; }
        #footer { position: fixed; bottom: -14mm; left: 0; right: 0; border-top: 1px solid #1F4E86; padding-top: 4px; text-align: center; font-size: 8.5px; color: #5B6570; }
        #footer .pagenum:before { content: counter(page); }
        #watermark { position: fixed; top: 32%; left: 18%; width: 64%; text-align: center; z-index: -1000; }
        #watermark img { width: 100%; opacity: 0.07; }
        .letterhead { background: #EEF4FB; }
        .letterhead td { padding-top: 8px; }
        .details-box { border: 1px solid #D6E0EE; background: #F7FAFF; }
        .section { border-left: 3px solid #1F4E86; padding-left: 6px; }
        .notes { border: 1px solid #D6E0EE; background: #F7FAFF; padding: 6px 8px; white-space: pre-wrap; }
    </style>
</head>
<body>

    <div id="watermark"><img src="{{ $logoData }}" alt=""></div>

    <div id="footer">
        @if ($layout['officeAddress'])
            <div><strong>Office:</strong> {!! nl2br(e($layout['officeAddress'])) !!}</div>
        @endif
        @if ($layout['footer'])
            <div>{!! nl2br(e($layout['footer'])) !!}</div>
        @endif
        <div>Page <span class="pagenum"></span>@if ($contract->updated_by_id) &middot; Last updated {{ $contract->updated_at->format('M j, Y') }}@if ($contract->updatedBy) by {{ $contract->updatedBy->name }}@endif @endif</div>
    </div>

    <table class="letterhead">
        <tr>
            <td style="width:70px;padding-left:8px;">
                <img src="{{ $logoData }}" class="logo" alt="logo">
            </td>
            <td style="padding-left:10px;">
                <div class="company">{{ $layout['companyName'] }}</div>
                <div class="muted" style="font-style:italic;">{{ $layout['header'] }}</div>
            </td>
        </tr>
    </table>

    <div class="title" style="color:#1F4E86;letter-spacing:2px;">STUDENT SERVICE AGREEMENT</div>

    <table class="grid details-box">
        <tr>
            <td class="label">Student Name</td><td><strong>{{ $contract->displayName() }}</strong></td>
            <td class="label">Father / Guardian</td><td><strong>{{ $contract->guardian_name ?: '—' }}</strong></td>
        </tr>
        <tr>
            <td class="label">CNIC / Passport #</td><td><strong>{{ $contract->cnic ?: '—' }}</strong></td>
            <td class="label">Contact Number</td><td><strong>{{ $contract->phone ?: '—' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Destination Country</td><td><strong>{{ $contract->country ?: '—' }}</strong></td>
            <td class="label">University / Institution</td><td><strong>{{ $contract->university_tbd ? 'To be finalized by The Guiders' : ($contract->university ?: '—') }}</strong></td>
        </tr>
        <tr>
            <td class="label">Program / Course</td><td><strong>{{ $contract->course ?: '—' }}</strong></td>
            <td class="label">Intake / Session</td><td><strong>{{ $contract->intake ?: '—' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Service Type</td><td><strong>{{ $contract->service_type ?: '—' }}</strong></td>
            <td class="label">Agreement Date</td><td><strong>{{ $contract->created_at->format('M j, Y') }}</strong></td>
        </tr>
        <tr>
            <td class="label">Total Contract Fee</td>
            <td colspan="3"><strong>{{ $contract->total_fee ? number_format($contract->total_fee, 2).' '.$contract->currency : '—' }}</strong></td>
        </tr>
    </table>

    <div class="section">Service Details for This Student</div>
    <div style="white-space:pre-wrap;">{{ $contract->service_detail }}</div>

    <div class="section">Terms &amp; Conditions</div>
    <ol class="clauses">
        @foreach ($contract->selectedClauses() as $clause)
            <li><strong>{{ $clause['title'] }}.</strong> {{ $clause['text'] }}</li>
        @endforeach
    </ol>

    @if ($contract->custom_terms)
        <div class="section">Additional Terms</div>
        <div style="white-space:pre-wrap;">{{ $contract->custom_terms }}</div>
    @endif

    <div class="section">Payment Installment Schedule</div>
    @if ($contract->installments->isEmpty())
        <div class="muted">No installments added.</div>
    @else
        <table class="inst">
            <thead>
                <tr><th style="width:30px;">#</th><th>Payment Remarks</th><th style="width:120px;">Amount ({{ $contract->currency }})</th><th style="width:100px;">Due date</th></tr>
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

    <div class="section">Requirements to be Fulfilled by Student</div>
    @if (empty($contract->requirements))
        <div class="muted">No specific requirements listed.</div>
    @else
        <ul>
            @foreach ($contract->requirements as $req)
                <li>{{ $req['text'] }}</li>
            @endforeach
        </ul>
    @endif

    @if ($contract->additional_notes)
        <div class="section">Additional Notes</div>
        <div class="notes">{{ $contract->additional_notes }}</div>
    @endif

    <table class="sign keep">
        <tr>
            <td><div>Signature — The Guiders Representative</div></td>
            <td><div>Signature — Student / Guardian</div></td>
        </tr>
    </table>

    @if (! empty($layout['details']))
        <div class="section">Contract Details</div>
        {{-- Two label/value pairs per row to keep the contract on one page. --}}
        <table class="grid">
            @foreach (array_chunk($layout['details'], 2) as $pair)
                <tr>
                    @foreach ($pair as $row)
                        <td class="label" style="width:17%;">{{ $row['label'] }}</td>
                        <td style="width:33%;"><strong>{{ $row['value'] ?: '—' }}</strong></td>
                    @endforeach
                    @if (count($pair) === 1)<td></td><td></td>@endif
                </tr>
            @endforeach
        </table>
    @endif


    @include('contracts._declaration', ['contract' => $contract, 'layout' => $layout, 'logoSrc' => $logoData])

</body>
</html>

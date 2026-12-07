<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Student Service Agreement</title>
    <style>
        @page { margin: 28mm 16mm 26mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1B1F22; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .letterhead td { border-bottom: 2px solid #1F4E86; padding-bottom: 8px; }
        .logo { height: 58px; }
        .company { font-size: 16px; font-weight: bold; }
        .muted { color: #5B6570; }
        .title { text-align: center; font-size: 15px; letter-spacing: 1px; margin: 14px 0 10px; font-weight: bold; }
        .section { color: #1F4E86; font-weight: bold; text-transform: uppercase; font-size: 9.5px; letter-spacing: .04em; margin: 12px 0 5px; }
        .grid td { padding: 3px 4px; }
        .grid .label { color: #5B6570; width: 28%; }
        .inst th { background: #E7EEF7; font-size: 9px; text-transform: uppercase; text-align: left; }
        .inst td, .inst th { padding: 4px 6px; border-bottom: 1px solid #DEDCD3; }
        .clauses li { margin-bottom: 4px; }
        .sign td { padding-top: 34px; width: 50%; }
        .keep, .keep tr, .inst tr, .grid tr { page-break-inside: avoid; }
        .section { page-break-after: avoid; }
        .sign div { border-top: 1px solid #1B1F22; padding-top: 4px; font-size: 9.5px; color: #5B6570; width: 88%; }
        #footer { position: fixed; bottom: -18mm; left: 0; right: 0; border-top: 1px solid #1F4E86; padding-top: 4px; text-align: center; font-size: 8.5px; color: #5B6570; }
    </style>
</head>
<body>

    <div id="footer">
        @if ($layout['officeAddress'])
            <div><strong>Office:</strong> {!! nl2br(e($layout['officeAddress'])) !!}</div>
        @endif
        @if ($layout['footer'])
            <div>{!! nl2br(e($layout['footer'])) !!}</div>
        @endif
    </div>

    <table class="letterhead">
        <tr>
            <td style="width:70px;">
                <img src="{{ $logoData }}" class="logo" alt="logo">
            </td>
            <td style="padding-left:10px;">
                <div class="company">{{ $layout['companyName'] }}</div>
                <div class="muted" style="font-style:italic;">{{ $layout['header'] }}</div>
            </td>
        </tr>
    </table>

    <div class="title">STUDENT SERVICE AGREEMENT</div>

    <table class="grid">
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
                <li>{{ $req['text'] }}@if (empty($req['required'])) <span class="muted">(optional)</span>@endif</li>
            @endforeach
        </ul>
    @endif

    @if (! empty($layout['details']))
        <div class="section">Contract Details</div>
        <table class="grid">
            @foreach ($layout['details'] as $row)
                <tr>
                    <td class="label">{{ $row['label'] }}</td>
                    <td><strong>{{ $row['value'] ?: '—' }}</strong></td>
                </tr>
            @endforeach
        </table>
    @endif

    <table class="sign keep">
        <tr>
            <td><div>Signature — The Guiders Representative</div></td>
            <td><div>Signature — Student / Guardian</div></td>
        </tr>
    </table>

</body>
</html>

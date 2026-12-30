<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cash Receipt {{ $receipt->receipt_number }}</title>
    <style>
        @page { margin: 12mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        .copy-label { text-align: center; font-family: DejaVu Serif, serif; font-weight: bold; font-size: 13px; margin: 0 0 2px; }
        table { border-collapse: collapse; }
        .receipt { width: 100%; border: 1px solid #333; }
        .receipt td { vertical-align: top; }
        .main { padding: 8px 10px; }
        .main-inner { height: 86mm; }
        .band { width: 21mm; background: #EBF0DE; border-left: 1px solid #333; position: relative; }
        .band-inner { position: absolute; top: 1mm; left: 19mm; width: 88mm; transform: rotate(90deg); transform-origin: 0 0; text-align: center; }
        .band-name { font-size: 13px; font-weight: bold; line-height: 1.15; }
        .band-sub { font-size: 7.5px; margin-top: 3px; }
        h1 { font-size: 17px; margin: 0 0 6px; }
        .meta { font-size: 8.5px; color: #555; float: right; margin-top: 4px; }
        .line { margin: 0 0 9px; }
        .line b { white-space: nowrap; }
        .fill { border-bottom: 1px solid #333; display: inline-block; min-height: 13px; padding: 0 3px; }
        .box { border: 1px solid #333; font-size: 9px; }
        .box th { border-bottom: 1px solid #333; font-size: 10px; padding: 2px; }
        .box td { border-top: 1px solid #333; padding: 2px 4px; height: 12px; }
        .box td + td { border-left: 1px solid #333; }
        .sig { border-top: 1px solid #333; text-align: center; padding-top: 2px; font-size: 9px; width: 150px; }
        .gap { height: 14mm; }
        .tick { font-family: DejaVu Sans, sans-serif; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
@foreach (['STUDENT COPY', 'OFFICE COPY'] as $copy)
    <div class="copy-label">{{ $copy }}</div>
    <table class="receipt">
        <tr>
            <td class="main"><div class="main-inner">
                <span class="meta">No. {{ $receipt->receipt_number }}@if ($receipt->invoice)<br>Invoice # {{ $receipt->invoice->invoice_number }}@endif</span>
                <h1>Cash Receipt</h1>

                <div class="line"><b>Date:</b> <span class="fill" style="width:130px">{{ $receipt->receipt_date->format('d M Y') }}</span></div>
                <div class="line"><b>Amount Received From:</b> <span class="fill" style="width:390px">{{ $receipt->received_from }}</span></div>
                <div class="line"><b>Client:</b> <span class="fill" style="width:470px">{{ $receipt->clientDisplay() }}</span></div>
                <div class="line"><b>Amount:</b> <span class="fill" style="width:462px">{{ $receipt->money($receipt->amount) }}</span></div>
                <div class="line"><b>Purpose of Payment:</b> <span class="fill" style="width:403px">{{ $receipt->purpose }}</span></div>

                <table style="width:100%; margin-top:6px;">
                    <tr>
                        <td style="width:50%; padding-left:8px;">
                            <table class="box" style="width:210px;">
                                <tr><th colspan="2">Account</th></tr>
                                <tr><td style="width:55%">Total Amount Due</td><td>{{ $receipt->money($receipt->totalDue()) }}</td></tr>
                                <tr><td>Amount Paid</td><td>{{ $receipt->money($receipt->paidAmount()) }}</td></tr>
                                <tr><td>Balance Due</td><td>{{ $receipt->money($receipt->balanceDue()) }}</td></tr>
                            </table>
                        </td>
                        <td style="width:50%; text-align:right;">
                            <table class="box" style="width:210px; margin-left:auto;">
                                <tr><th colspan="2">Payment Made BY</th></tr>
                                @foreach (\App\Models\Receipt::PAYMENT_METHODS as $method)
                                    <tr>
                                        <td style="width:60%; text-align:left;">{{ $method }}</td>
                                        <td class="tick">{{ $receipt->payment_method === $method ? '✔' : '' }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                </table>
                @if ($receipt->payment_reference)
                    <div style="font-size:8.5px; margin-top:3px;">Ref: {{ $receipt->payment_reference }}</div>
                @endif

                <div class="line" style="margin-top:8px;"><b>Verified By:</b> <span class="fill" style="width:405px"><b>The Guiders</b></span></div>

                <table style="width:100%; margin-top:26px;">
                    <tr>
                        <td><div class="sig">Authorized Signatures</div></td>
                        <td style="text-align:right;"><div class="sig" style="margin-left:auto; width:170px;">Authorized Signatures/ Stamp</div></td>
                    </tr>
                </table>
            </div></td>
            <td class="band">
                <div class="band-inner">
                    <div class="band-name">{!! str_replace('OVERSEAS ', 'OVERSEAS<br>', e(\App\Models\Receipt::LEGAL_NAME)) !!}</div>
                    <div class="band-sub">Business Address<br>{{ $address }}</div>
                </div>
            </td>
        </tr>
    </table>
    @if ($loop->first)<div class="gap"></div>@endif
@endforeach
</body>
</html>

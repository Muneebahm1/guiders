{{-- Student Declaration page, last page of the contract. Used by the web view and the PDF.
     Needs $contract, $layout, $logoSrc (URL or data URI). Inline styles so it renders the same in DomPDF. --}}
@php
    $red = 'color:#A31F1F;font-weight:bold;';
    $blank = '<span style="display:inline-block;min-width:150px;border-bottom:1px solid #1B1F22;">&nbsp;</span>';
    $cell = 'border:1px solid #9AA3AD;padding:6px 8px;font-size:11px;';
    $university = $contract->university_tbd ? null : $contract->university;
    $line = fn ($value) => filled($value) ? '<strong style="border-bottom:1px solid #1B1F22;">'.e($value).'</strong>' : $blank;
@endphp

<div class="declaration-page" style="page-break-before:always;break-before:page;font-family:inherit;color:#1B1F22;">
    <div style="text-align:center;margin-bottom:10px;">
        <div style="font-size:20px;font-weight:bold;color:#1F4E86;letter-spacing:1px;">THE GUIDERS</div>
        <div style="font-size:11px;font-weight:bold;color:#1F4E86;">OVERSEAS EDUCATIONAL SERVICES (PVT.) LTD.</div>
        <img src="{{ $logoSrc }}" alt="logo" style="height:58px;width:auto;margin-top:6px;">
    </div>
    <div style="border-top:1.5px solid #1B1F22;margin:6px 0 10px;"></div>
    <div style="text-align:center;font-size:15px;font-weight:bold;letter-spacing:.5px;margin-bottom:10px;">STUDENT DECLARATION</div>

    <table style="width:100%;border-collapse:collapse;margin-bottom:14px;">
        <tr>
            <td style="{{ $cell }}width:50%;">Student's Full Name: {!! $line($contract->displayName()) !!}</td>
            <td style="{{ $cell }}">Father's/Guardian's Name: {!! $line($contract->guardian_name) !!}</td>
        </tr>
        <tr>
            <td style="{{ $cell }}">Passport/CNIC No.: {!! $line($contract->cnic) !!}</td>
            <td style="{{ $cell }}">Proposed University: {!! $line($university) !!}</td>
        </tr>
        <tr>
            <td style="{{ $cell }}">Programme: {!! $line($contract->course) !!}</td>
            <td style="{{ $cell }}">Date: {!! $line($contract->created_at->format('M j, Y')) !!}</td>
        </tr>
    </table>

    <p style="font-size:12px;line-height:1.7;text-align:justify;margin:0 0 10px;">
        I, the undersigned, am seeking admission to a university programme in {!! $line($contract->country && $contract->country !== 'Other' ? $contract->country : null) !!} (country of enrolment), and I hereby declare that:
    </p>

    <ol style="font-size:12px;line-height:1.75;padding-left:22px;margin:0 0 16px;text-align:justify;">
        <li style="margin-bottom:8px;"><span style="{{ $red }}">All the information and documents I have provided for my admission are true, genuine and complete, and I am responsible for any consequences if any of them is found to be false or incorrect.</span></li>
        <li style="margin-bottom:8px;">I understand that <span style="{{ $red }}">The Guiders' responsibility is limited to my university enrolment and admission processing in the country of my enrolment.</span></li>
        <li style="margin-bottom:8px;">After I reach the country of my enrolment, <span style="{{ $red }}">I am responsible for following all rules and regulations of the relevant ministries and authorities of that country and of my university, and I will comply with them completely.</span></li>
        <li style="margin-bottom:8px;"><span style="{{ $red }}">The Guiders is not responsible for any of my actions or conduct in that country.</span></li>
        <li style="margin-bottom:8px;">I have fully understood this declaration, and I am proceeding with my admission <span style="{{ $red }}">voluntarily and with my own free will.</span></li>
    </ol>

    <div style="font-size:11px;font-weight:bold;color:#1F4E86;margin-bottom:8px;">STUDENT'S ACKNOWLEDGEMENT</div>
    <table style="width:100%;border-collapse:collapse;font-size:11px;margin-bottom:16px;">
        <tr>
            <td style="padding:6px 4px;width:36%;">Student's Signature: {!! $blank !!}</td>
            <td style="padding:6px 4px;width:36%;"><span style="display:inline-block;min-width:150px;border-bottom:1px solid #1B1F22;font-weight:bold;">{{ $contract->displayName() }}</span></td>
            <td style="padding:6px 4px;">Date: {!! $blank !!}</td>
        </tr>
        <tr>
            <td style="padding:6px 4px;">Parent/Guardian: {!! $blank !!}</td>
            <td style="padding:6px 4px;">Relationship: {!! $blank !!}</td>
            <td></td>
        </tr>
    </table>

    <div style="font-size:10px;font-weight:bold;margin-bottom:4px;">FOR OFFICIAL USE &ndash; THE GUIDERS</div>
    <table style="width:100%;border-collapse:collapse;font-size:10px;">
        <tr>
            <td style="{{ $cell }}height:46px;vertical-align:top;font-weight:bold;">Received by:</td>
            <td style="{{ $cell }}vertical-align:top;font-weight:bold;">Designation:</td>
            <td style="{{ $cell }}vertical-align:top;font-weight:bold;">Signature:</td>
            <td style="{{ $cell }}vertical-align:top;font-weight:bold;">Company Stamp:</td>
            <td style="{{ $cell }}vertical-align:top;font-weight:bold;">Date:</td>
        </tr>
    </table>
</div>

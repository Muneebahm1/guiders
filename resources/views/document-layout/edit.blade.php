@extends('layouts.app')

@section('title', 'Contract Settings')
@section('subtitle', 'Header, footer, office address and contract details printed on every contract')

@section('content')
    @php
        $details = old('details', $company->contract_details ?? \App\Models\CompanySettings::DEFAULT_CONTRACT_DETAILS);
        $headerVal = old('header_text', $company->header_text ?? \App\Models\CompanySettings::DEFAULT_HEADER_TEXT);
        $footerVal = old('footer_text', $company->footer_text ?? \App\Models\CompanySettings::DEFAULT_FOOTER_TEXT);
        $officeVal = old('office_address', $company->office_address ?? $company->address);
    @endphp

    <div class="panel">
        <div class="panel-head">
            <div><h2>Contract Header, Footer &amp; Details</h2><p>Only admins can change these. The fields below are prefilled with dummy values, replace them with real ones.</p></div>
        </div>

        <form method="POST" action="{{ route('document-layout.update') }}" class="p-3">
            @csrf
            @method('PATCH')

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label">Header text</label>
                <textarea class="form-control" name="header_text" rows="2">{{ $headerVal }}</textarea>
                <div class="form-text">Printed under the company name at the top of every contract.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Office address</label>
                <textarea class="form-control" name="office_address" rows="2">{{ $officeVal }}</textarea>
                <div class="form-text">Printed in the footer as the office address.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Footer text</label>
                <textarea class="form-control" name="footer_text" rows="2">{{ $footerVal }}</textarea>
                <div class="form-text">Printed in the footer, below the office address.</div>
            </div>

            <hr>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div class="fw-semibold">Contract details</div>
                    <div class="form-text mt-0">Shown in a "Contract Details" table on every contract. Leave a row's value empty to hide it, or delete the row.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="addDetail">+ Add detail</button>
            </div>

            <div id="detailRows">
                @foreach ($details as $i => $row)
                    <div class="row g-2 mb-2 detail-row">
                        <div class="col-md-4">
                            <input class="form-control" name="details[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" placeholder="Label e.g. Office phone" maxlength="100">
                        </div>
                        <div class="col-md-7">
                            <input class="form-control" name="details[{{ $i }}][value]" value="{{ $row['value'] ?? '' }}" placeholder="Value" maxlength="255">
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-outline-danger btn-sm w-100 remove-detail">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        let idx = {{ count($details) }};
        $('#addDetail').on('click', function () {
            $('#detailRows').append(`<div class="row g-2 mb-2 detail-row">
                <div class="col-md-4"><input class="form-control" name="details[${idx}][label]" placeholder="Label e.g. Office phone" maxlength="100"></div>
                <div class="col-md-7"><input class="form-control" name="details[${idx}][value]" placeholder="Value" maxlength="255"></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm w-100 remove-detail">&times;</button></div>
            </div>`);
            idx++;
        });
        $(document).on('click', '.remove-detail', function () { $(this).closest('.detail-row').remove(); });
    });
</script>
@endpush

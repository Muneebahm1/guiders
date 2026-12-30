@extends('layouts.app')

@section('title', 'My Registered Students')
@section('subtitle', "Students you've referred, and where their case stands")

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div><h2>Registered Students</h2><p>&nbsp;</p></div>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#partnerForm">
                + Register Student
            </button>
        </div>

        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="partnerForm">
            <form method="POST" action="{{ route('students.register') }}" enctype="multipart/form-data" class="p-3 border-top">
                @csrf
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
                @endif

                <div class="fw-bold small text-uppercase mb-2" style="color:#1F4E86;">Student details</div>
                <div class="row g-2 mb-3">
                    <div class="col-md-4"><label class="form-label small mb-1">Full name <span class="text-danger">*</span></label><input class="form-control" name="name" required maxlength="255" value="{{ old('name') }}"></div>
                    <div class="col-md-4"><label class="form-label small mb-1">Contact (phone / WhatsApp) <span class="text-danger">*</span></label><input class="form-control" name="contact" required maxlength="50" value="{{ old('contact') }}"></div>
                    <div class="col-md-4"><label class="form-label small mb-1">Desired country <span class="text-danger">*</span></label><input class="form-control" name="country" required maxlength="100" value="{{ old('country') }}" placeholder="e.g. Finland"></div>
                    <div class="col-md-4"><label class="form-label small mb-1">Email</label><input class="form-control" type="email" name="email" maxlength="255" value="{{ old('email') }}"></div>
                    <div class="col-md-2"><label class="form-label small mb-1">Age</label><input class="form-control" type="number" name="age" min="10" max="80" value="{{ old('age') }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-1">City</label><input class="form-control" name="city" maxlength="100" value="{{ old('city') }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-1">Budget</label><input class="form-control" type="number" step="0.01" min="0" name="budget" value="{{ old('budget') }}"></div>
                    <div class="col-md-4"><label class="form-label small mb-1">Last qualification</label><input class="form-control" name="last_qualification" maxlength="255" value="{{ old('last_qualification') }}" placeholder="e.g. FSc Pre-Medical"></div>
                    <div class="col-md-2"><label class="form-label small mb-1">CGPA / %</label><input class="form-control" name="cgpa" maxlength="20" value="{{ old('cgpa') }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-1">English test</label>
                        <select class="form-select" name="english_test">
                            <option value="">None</option>
                            @foreach (['IELTS', 'PTE', 'TOEFL', 'Duolingo', 'Other'] as $test)
                                <option @selected(old('english_test') === $test)>{{ $test }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label small mb-1">Score</label><input class="form-control" name="english_score" maxlength="30" value="{{ old('english_score') }}"></div>
                    <div class="col-md-6"><label class="form-label small mb-1">Desired program</label><input class="form-control" name="desired_program" maxlength="255" value="{{ old('desired_program') }}"></div>
                    <div class="col-md-6"><label class="form-label small mb-1">Remarks</label><input class="form-control" name="remarks" maxlength="2000" value="{{ old('remarks') }}"></div>
                </div>

                <div class="fw-bold small text-uppercase mb-2" style="color:#1F4E86;">Opportunities <span class="text-danger">*</span> <span class="text-muted fw-normal text-lowercase">(select one or more)</span></div>
                <input type="text" class="form-control form-control-sm mb-2" id="oppFilter" placeholder="Search programs, universities, countries…" autocomplete="off">
                <div class="border rounded p-2 mb-1" style="max-height:220px; overflow-y:auto;" id="oppList">
                    @php $picked = collect(old('opportunity_ids', []))->map(fn ($id) => (int) $id)->all(); @endphp
                    @forelse ($opportunities as $opportunity)
                        <label class="d-flex align-items-center gap-2 py-1 opp-option small" data-text="{{ strtolower($opportunity->name.' '.$opportunity->country) }}">
                            <input type="checkbox" class="form-check-input mt-0" name="opportunity_ids[]" value="{{ $opportunity->id }}" @checked(in_array($opportunity->id, $picked, true))>
                            <span>{{ $opportunity->name }}@if ($opportunity->country) <span class="text-muted">&middot; {{ $opportunity->country }}</span>@endif</span>
                        </label>
                    @empty
                        <div class="text-muted small">No opportunities available.</div>
                    @endforelse
                </div>
                <div class="small text-muted mb-3"><span id="oppCount">0</span> selected</div>

                <div class="fw-bold small text-uppercase mb-2" style="color:#1F4E86;">Documents <span class="text-muted fw-normal text-lowercase">(optional — PDF, JPG, PNG, DOC, DOCX, max 10 MB each)</span></div>
                <div id="docRows">
                    <div class="d-flex gap-2 mb-2 doc-row">
                        <select class="form-select form-select-sm" name="documents[0][type]" style="max-width:200px;">
                            @foreach (\App\Models\StudentDocument::TYPES as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach
                        </select>
                        <input class="form-control form-control-sm" type="file" name="documents[0][file]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addDocRow">+ Add another document</button>

                <div>
                    <button class="btn btn-primary" type="submit">Register student</button>
                    <span class="small text-muted ms-2">The student goes straight to the processing team.</span>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Applications</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td class="name-cell">{{ $student->name }}</td>
                            <td>{{ $student->applications->count() }}</td>
                            <td>
                                @forelse ($student->applications as $application)
                                    @php
                                        $appClass = match($application->app_stage) {
                                            'Accepted' => 'teal', 'Rejected' => 'coral', 'Not Applied' => 'gray', default => 'amber',
                                        };
                                    @endphp
                                    <span class="chip static {{ $appClass }}">{{ $application->opportunity->name ?? 'Application' }} — {{ $application->app_stage }}</span>
                                    @foreach ($application->interviews->filter->isUpcoming() as $interview)
                                        <div class="small mt-1" style="color:#6b21a8;">
                                            &#128197; Interview: <strong>{{ $interview->interview_at->format('D, d M Y · h:i A') }}</strong>
                                            @if ($interview->mode) &middot; {{ $interview->mode }}@endif
                                            @if ($interview->location) &middot; {{ $interview->location }}@endif
                                            @if ($interview->requirements)<div class="text-muted" style="white-space:pre-wrap;">Requirements: {{ $interview->requirements }}</div>@endif
                                        </div>
                                    @endforeach
                                @empty
                                    <span class="chip static gray">No applications yet</span>
                                @endforelse
                            </td>
                            <td><a href="{{ route('students.partner-view', $student) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No students registered yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const filter = document.getElementById('oppFilter');
        const count = () => document.getElementById('oppCount').textContent = document.querySelectorAll('#oppList input:checked').length;
        if (filter) {
            filter.addEventListener('input', function () {
                const q = this.value.toLowerCase().trim();
                document.querySelectorAll('.opp-option').forEach(el => el.style.display = !q || el.dataset.text.includes(q) ? '' : 'none');
            });
        }
        document.addEventListener('change', e => { if (e.target.matches('#oppList input')) count(); });
        count();

        let docIndex = 1;
        const addBtn = document.getElementById('addDocRow');
        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const row = document.querySelector('.doc-row').cloneNode(true);
                row.querySelector('select').name = `documents[${docIndex}][type]`;
                const file = row.querySelector('input[type=file]');
                file.name = `documents[${docIndex}][file]`;
                file.value = '';
                document.getElementById('docRows').appendChild(row);
                docIndex++;
            });
        }
    })();
</script>
@endpush

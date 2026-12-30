{{-- Student profile + documents box. Used on the staff Student Detail page and the partner detail page. --}}
@php
    $viewer = auth()->user();
    $keyDetails = $student->keyDetails();
    // The remaining profile fields, minus the ones already shown in the key details row.
    $profile = array_diff_key($student->profileDetails(), array_flip(['Email', 'Budget', 'CGPA', 'Desired program']));
@endphp

<div class="panel">
    <div class="panel-head">
        <div><h2>Student Profile &amp; Documents</h2><p>{{ $student->partner ? 'Registered by partner: '.$student->partner->name : 'Details from registration' }}</p></div>
    </div>

    <div class="p-3">
        <div class="row row-cols-1 row-cols-md-3 g-2 mb-3" style="font-size:13px;">
            @foreach ($keyDetails as $label => $value)
                <div class="col">
                    <span class="text-muted">{{ $label }}:</span>
                    <strong>{{ filled($value) ? $value : '—' }}</strong>
                </div>
            @endforeach
        </div>

        @if ($profile)
            <div class="row row-cols-1 row-cols-md-3 g-2 mb-3" style="font-size:13px;">
                @foreach ($profile as $label => $value)
                    <div class="col {{ $label === 'Remarks' ? 'col-md-12' : '' }}">
                        <span class="text-muted">{{ $label }}:</span>
                        <strong style="white-space:pre-wrap;">{{ $value }}</strong>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="fw-bold small text-uppercase mb-2" style="color:#1F4E86;">Documents ({{ $student->documents->count() }})</div>
        @forelse ($student->documents as $document)
            <div class="d-flex align-items-center gap-2 border-top py-2 small flex-wrap">
                <span class="chip static gray">{{ $document->document_type }}</span>
                <a href="{{ route('students.documents.download', $document) }}" class="fw-semibold">&#128206; {{ $document->file_name }}</a>
                <span class="text-muted">{{ $document->sizeLabel() }} &middot; {{ $document->created_at->format('d M Y') }}@if ($document->uploadedBy) &middot; {{ $document->uploadedBy->name }}@endif</span>
                @if ($viewer->hasBackOfficeAccess() || $document->uploaded_by_id === $viewer->id)
                    <form method="POST" action="{{ route('students.documents.destroy', $document) }}" class="ms-auto" onsubmit="return confirm('Delete this document?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger py-0">Delete</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-muted small mb-2">No documents uploaded yet.</p>
        @endforelse

        <form method="POST" action="{{ route('students.documents.store', $student) }}" enctype="multipart/form-data" class="form-row mt-2 px-0 border-top pt-3">
            @csrf
            <select class="form-select form-select-sm" name="document_type" required style="max-width:200px;">
                @foreach (\App\Models\StudentDocument::TYPES as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
            <input class="form-control form-control-sm" type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            <button class="btn btn-sm btn-outline-primary" type="submit">Upload document</button>
        </form>
        <div class="form-text">PDF, JPG, PNG, DOC, DOCX &middot; max 10 MB</div>
    </div>
</div>

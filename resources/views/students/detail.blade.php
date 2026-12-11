@extends('layouts.app')

@section('title', $student->name)
@section('subtitle', 'All applications for this student')

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>{{ $student->name }}</h2>
                <p>Counselor: {{ $student->counselor->name ?? ($student->partner ? 'Partner: '.$student->partner->name : 'Unassigned') }}</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('invoices.create', ['student_id' => $student->id]) }}" class="btn btn-primary btn-sm">Generate Invoice</a>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#addApplication">
                    + Add Application
                </button>
            </div>
        </div>

        <div class="collapse" id="addApplication">
            <form method="POST" action="{{ route('applications.store', $student) }}" class="form-row p-3 border-top">
                @csrf
                <select class="form-select" name="opportunity_id" required>
                    <option value="">Choose program/journal&hellip;</option>
                    @foreach ($opportunities as $opportunity)
                        <option value="{{ $opportunity->id }}">{{ $opportunity->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">Add</button>
            </form>
        </div>
    </div>

    @forelse ($student->applications as $application)
        @include('students._application_timeline', ['application' => $application, 'editable' => true])
    @empty
        <div class="panel"><p class="empty-state">No applications yet — add one above.</p></div>
    @endforelse
{{-- Note box for stage changes. Shown only on this staff-only page. --}}
<div id="stageModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); align-items:center; justify-content:center; z-index:1050;">
    <div style="background:#fff; border-radius:12px; padding:20px; width:min(480px, 92vw);">
        <h3 id="stageModalTitle" class="h5 mb-1"></h3>
        <p id="stageModalMsg" class="small text-muted mb-2"></p>
        <textarea id="stageModalNote" class="form-control" rows="3" maxlength="1000"
                  placeholder="Add a note (optional). Only admin, processing team and counselors can see this."></textarea>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" id="stageModalCancel">Cancel</button>
            <button type="button" class="btn btn-primary" id="stageModalSave">Save</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>.stage-bar .next-step { min-width: 220px; }</style>
<script>
    $(function () {
        // Opens the note box for one stage change. Nothing is saved until the user clicks Save.
        let pendingStage = null;

        function openStageModal(p) {
            pendingStage = p;
            $('#stageModalTitle').text(p.title);
            $('#stageModalMsg').text(p.message || '');
            $('#stageModalNote').val('');
            $('#stageModal').css('display', 'flex');
            $('#stageModalNote').trigger('focus');
        }

        function closeStageModal() {
            $('#stageModal').hide();
            // A cancelled dropdown change must be reset to the saved value.
            if (pendingStage && pendingStage.fromSelect) { window.location.reload(); }
            pendingStage = null;
        }

        $(document).on('click', '.next-step-btn', function () {
            const $btn = $(this);
            openStageModal({
                title: $btn.data('label'),
                message: $btn.data('confirm') || 'Add a note for the team (optional).',
                url: $btn.data('url'), field: $btn.data('field'), value: $btn.data('value'),
            });
        });

        $(document).on('change', '.stage-select', function () {
            const $select = $(this);
            openStageModal({
                title: 'Change ' + $select.closest('label').find('.box-label').text().toLowerCase() + ' stage',
                message: 'Set to "' + $select.val() + '". Add a note for the team (optional).',
                url: $select.closest('.stage-bar').data('url'), field: $select.data('field'), value: $select.val(),
                fromSelect: true,
            });
        });

        $('#stageModalCancel').on('click', closeStageModal);

        $('#stageModalSave').on('click', function () {
            if (!pendingStage) { return; }
            const $save = $(this).prop('disabled', true);
            $.ajax({
                url: pendingStage.url, method: 'PATCH',
                data: { field: pendingStage.field, value: pendingStage.value, note: $('#stageModalNote').val() },
                success: function () { window.location.reload(); },
                error: function (xhr) {
                    $save.prop('disabled', false);
                    alert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Could not update the stage.');
                },
            });
        });
    });
</script>
@endpush

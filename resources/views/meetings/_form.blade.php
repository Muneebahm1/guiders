{{-- Shared schedule / edit form. $meeting is null when scheduling. Needs $students, $leads, $partners, $staff. --}}
@php
    $m = $meeting ?? null;
    $type = old('client_type', $m?->client_type ?? 'student');
    $clientId = (int) old('client_id', $m?->client_id);
    $participantIds = collect(old('participants', $m ? $m->participants->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
    // Conducted by is fixed: whoever scheduled the meeting (kept as-is on edit).
    $conductedBy = (int) ($m?->conducted_by_id ?? auth()->id());
    $conductedByName = $m ? ($m->conductedBy->name ?? '—') : auth()->user()->name;
    $people = $people->reject(fn ($p) => $p->id === $conductedBy);
    // On edit, keep the current client selectable even if it is not in this user's own list.
    $keepCurrent = $m && $m->client_id && $m->client_type !== 'other';
@endphp

@if ($errors->any())
    <div class="alert alert-danger py-2 small mb-3">
        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Meeting with</label>
        <select class="form-select" name="client_type" id="mtClientType" required>
            @foreach (\App\Models\Meeting::CLIENT_TYPES as $value => $label)
                @if ($value !== 'lead' || $leads->isNotEmpty() || $type === 'lead')
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endif
            @endforeach
        </select>
    </div>

    <div class="col-md-8">
        <label class="form-label">Client</label>
        <select class="form-select mt-client" data-type="student" name="client_id">
            <option value="">Choose student&hellip;</option>
            @if ($keepCurrent && $m->client_type === 'student' && ! $students->contains('id', $m->client_id))
                <option value="{{ $m->client_id }}" selected>{{ $m->client_name }}</option>
            @endif
            @foreach ($students as $student)
                <option value="{{ $student->id }}" @selected($type === 'student' && $clientId === $student->id)>{{ $student->name }}</option>
            @endforeach
        </select>
        <select class="form-select mt-client" data-type="lead" name="client_id">
            <option value="">Choose lead&hellip;</option>
            @if ($keepCurrent && $m->client_type === 'lead' && ! $leads->contains('id', $m->client_id))
                <option value="{{ $m->client_id }}" selected>{{ $m->client_name }}</option>
            @endif
            @foreach ($leads as $lead)
                <option value="{{ $lead->id }}" @selected($type === 'lead' && $clientId === $lead->id)>{{ $lead->name }}@if ($lead->contact) — {{ $lead->contact }}@endif</option>
            @endforeach
        </select>
        <select class="form-select mt-client" data-type="partner" name="client_id">
            <option value="">Choose partner company&hellip;</option>
            @foreach ($partners as $partner)
                <option value="{{ $partner->id }}" @selected($type === 'partner' && $clientId === $partner->id)>{{ $partner->name }}</option>
            @endforeach
        </select>
        <input class="form-control mt-client" data-type="other" name="client_name" maxlength="255"
               placeholder="Client name" value="{{ old('client_name', $m?->client_type === 'other' ? $m->client_name : '') }}">
    </div>

    <div class="col-md-8">
        <label class="form-label">Title / Agenda</label>
        <input class="form-control" name="title" required maxlength="255" placeholder="e.g. Counselling session – Italy options"
               value="{{ old('title', $m?->title) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Client email / phone <span class="text-muted small">(optional)</span></label>
        <input class="form-control" name="client_contact" maxlength="255" placeholder="Auto-filled if on record"
               value="{{ old('client_contact', $m?->client_contact) }}">
    </div>

    <div class="col-md-3">
        <label class="form-label">Platform</label>
        <select class="form-select" name="platform" required>
            @foreach (\App\Models\Meeting::PLATFORMS as $platform)
                <option value="{{ $platform }}" @selected(old('platform', $m?->platform ?? 'Zoom') === $platform)>{{ $platform }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-9">
        <label class="form-label">Meeting link</label>
        <input class="form-control" type="url" name="link" maxlength="500" placeholder="Paste the Zoom / Google Meet link (https://…)"
               value="{{ old('link', $m?->link) }}">
    </div>

    <div class="col-md-4">
        <label class="form-label">Date</label>
        <input class="form-control" type="date" name="meeting_date" required
               value="{{ old('meeting_date', $m?->starts_at->format('Y-m-d')) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Time</label>
        <input class="form-control" type="time" name="meeting_time" required
               value="{{ old('meeting_time', $m?->starts_at->format('H:i')) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Duration</label>
        <select class="form-select" name="duration_minutes" required>
            @foreach (\App\Models\Meeting::DURATIONS as $minutes)
                <option value="{{ $minutes }}" @selected((int) old('duration_minutes', $m?->duration_minutes ?? 30) === $minutes)>{{ $minutes }} min</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Conducted by</label>
        <input type="text" class="form-control bg-light" value="{{ $conductedByName }}" readonly disabled>
        <div class="small text-muted mt-1">Set automatically to the person who scheduled the meeting.</div>
    </div>
    <div class="col-md-8">
        <label class="form-label">Participants <span class="text-muted small">(optional — tick everyone joining: staff, partner companies, students)</span></label>
        <div id="mtChosen" class="d-flex flex-wrap gap-1 mb-1"></div>
        <input type="text" class="form-control form-control-sm mb-1" id="mtPeopleFilter" placeholder="Search by name, email or role…" autocomplete="off">
        <div class="border rounded" style="max-height:260px; overflow-y:auto;" id="mtPeople">
            @php $roleLabels = \App\Models\User::roleLabels(); @endphp
            @foreach ($people->groupBy('role') as $role => $group)
                @php
                    // Big groups (students, partners) start folded unless someone in them is already ticked.
                    $open = ! in_array($role, ['student', 'partner'], true) || $group->contains(fn ($p) => in_array($p->id, $participantIds, true));
                @endphp
                <div class="mt-group {{ $open ? 'open' : '' }}">
                    <button type="button" class="mt-group-head w-100 d-flex justify-content-between align-items-center border-0 bg-light px-2 py-1 small fw-bold text-muted text-uppercase">
                        <span><span class="mt-caret">▸</span> {{ $roleLabels[$role] ?? $role }} <span class="fw-normal">({{ $group->count() }})</span></span>
                        <span class="fw-normal text-lowercase mt-group-sel"></span>
                    </button>
                    <div class="mt-group-body px-2">
                        @foreach ($group as $person)
                            <label class="d-flex align-items-center gap-2 py-1 small mt-person" data-text="{{ strtolower($person->name.' '.$person->email.' '.($roleLabels[$role] ?? $role)) }}">
                                <input type="checkbox" class="form-check-input mt-0" name="participants[]" value="{{ $person->id }}" data-name="{{ $person->name }}" @checked(in_array($person->id, $participantIds, true))>
                                <span>{{ $person->name }} <span class="text-muted">{{ $person->email }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="small text-muted mt-1"><span id="mtPeopleCount">0</span> selected</div>
    </div>

    <div class="col-12">
        <label class="form-label">Agenda / details <span class="text-muted small">(optional)</span></label>
        <textarea class="form-control" name="agenda" rows="2" maxlength="2000" placeholder="Points to discuss…">{{ old('agenda', $m?->agenda) }}</textarea>
    </div>
</div>

@push('scripts')
<script>
    // Show only the client picker for the chosen type; disabled inputs are not submitted.
    (function () {
        const typeSelect = document.getElementById('mtClientType');
        function sync() {
            document.querySelectorAll('.mt-client').forEach(function (el) {
                const active = el.dataset.type === typeSelect.value;
                el.style.display = active ? '' : 'none';
                el.disabled = !active;
                el.required = active;
            });
        }
        typeSelect.addEventListener('change', sync);
        sync();

        // Participants: foldable role groups, search across all groups, ticked people shown as removable tags.
        const filter = document.getElementById('mtPeopleFilter');
        const box = document.getElementById('mtPeople');
        const chosen = document.getElementById('mtChosen');

        function refresh() {
            const ticked = box.querySelectorAll('input:checked');
            document.getElementById('mtPeopleCount').textContent = ticked.length;
            chosen.innerHTML = '';
            ticked.forEach(function (cb) {
                const tag = document.createElement('span');
                tag.className = 'badge rounded-pill text-bg-primary d-inline-flex align-items-center gap-1';
                tag.textContent = cb.dataset.name;
                const x = document.createElement('button');
                x.type = 'button';
                x.className = 'btn-close btn-close-white';
                x.style.fontSize = '.55em';
                x.title = 'Remove';
                x.addEventListener('click', function () { cb.checked = false; refresh(); });
                tag.appendChild(x);
                chosen.appendChild(tag);
            });
            box.querySelectorAll('.mt-group').forEach(function (g) {
                const n = g.querySelectorAll('input:checked').length;
                g.querySelector('.mt-group-sel').textContent = n ? n + ' selected' : '';
            });
        }

        function applyFilter() {
            const q = filter.value.toLowerCase().trim();
            box.querySelectorAll('.mt-group').forEach(function (g) {
                let hits = 0;
                g.querySelectorAll('.mt-person').forEach(function (el) {
                    const show = !q || el.dataset.text.includes(q);
                    el.style.display = show ? '' : 'none';
                    if (show) hits++;
                });
                // While searching, open every group with a match and hide the rest.
                g.style.display = q && !hits ? 'none' : '';
                g.querySelector('.mt-group-body').style.display = (q ? hits : g.classList.contains('open')) ? '' : 'none';
                g.querySelector('.mt-caret').textContent = (q ? hits : g.classList.contains('open')) ? '▾' : '▸';
            });
        }

        box.querySelectorAll('.mt-group-head').forEach(function (head) {
            head.addEventListener('click', function () {
                head.parentElement.classList.toggle('open');
                applyFilter();
            });
        });
        filter.addEventListener('input', applyFilter);
        filter.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
        box.addEventListener('change', refresh);
        applyFilter();
        refresh();
    })();
</script>
@endpush

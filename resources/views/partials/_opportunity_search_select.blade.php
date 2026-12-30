@php
    $small = $small ?? false;
    $required = $required ?? true;
    $showCount = $showCount ?? true;
    $placeholder = $placeholder ?? 'Choose program/journal…';
    $datalistId = 'oppList' . uniqid();
@endphp
<input type="text" class="form-control {{ $small ? 'form-control-sm' : '' }} opp-search-input"
       list="{{ $datalistId }}"
       placeholder="{{ $placeholder }}"
       autocomplete="off"
       aria-label="Search opportunities">
<datalist id="{{ $datalistId }}">
    @foreach ($opportunities as $opportunity)
        <option value="{{ $opportunity->name }}@if ($opportunity->country) — {{ $opportunity->country }}@endif" data-id="{{ $opportunity->id }}"></option>
    @endforeach
</datalist>
<input type="hidden" name="opportunity_id" class="opp-search-id" {{ $required ? 'required' : '' }}>
@if ($showCount)
    <div class="form-text small"><span class="opportunity-option-count">{{ $opportunities->count() }}</span> programs available</div>
@endif
@push('scripts')
<script>
    (function () {
        document.querySelectorAll('.opp-search-input').forEach(function (input) {
            var datalist = document.getElementById(input.getAttribute('list'));
            var hidden = input.parentElement.querySelector('.opp-search-id');
            if (!datalist || !hidden) { return; }
            function sync() {
                var val = input.value.trim();
                var found = '';
                for (var i = 0; i < datalist.options.length; i++) {
                    if (datalist.options[i].value === val) {
                        found = datalist.options[i].dataset.id || '';
                        break;
                    }
                }
                hidden.value = found;
            }
            input.addEventListener('input', sync);
            input.addEventListener('change', sync);
            input.addEventListener('blur', sync);
        });
    })();
</script>
@endpush

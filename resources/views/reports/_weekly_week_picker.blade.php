{{-- Week navigation. $start (Monday), $route, $extra (query params to keep). --}}
@php $extra = $extra ?? []; @endphp
<div class="d-flex align-items-center gap-2 flex-wrap no-print">
    <a class="btn btn-sm btn-outline-secondary" href="{{ route($route, $extra + ['week' => $start->copy()->subWeek()->toDateString()]) }}">&larr; Previous week</a>
    <form method="GET" action="{{ route($route) }}" class="d-flex gap-2 align-items-center">
        @foreach ($extra as $key => $value)
            @if ($value !== null && $value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
        @endforeach
        <input type="date" class="form-control form-control-sm" name="week" value="{{ $start->toDateString() }}" onchange="this.form.submit()" title="Pick any day of the week">
    </form>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route($route, $extra + ['week' => $start->copy()->addWeek()->toDateString()]) }}">Next week &rarr;</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route($route, $extra) }}">This week</a>
    <span class="fw-semibold ms-2">{{ $start->format('D d M') }} – {{ $start->copy()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY)->format('D d M Y') }}</span>
</div>

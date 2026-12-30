{{-- Processing team report body. $data (builder array), $rows (rows to show). --}}
<div class="stat-row">
    @foreach ($data['summary'] as $label => $value)
        <div class="stat-card" @if (str_starts_with($label, 'Not started') && $value > 0) style="border-color:#f5bcbc;background:#fdecec;" @endif>
            <div class="stat-num">{{ $value }}</div>
            <div class="stat-label">{{ $label }}</div>
        </div>
    @endforeach
</div>

<div class="panel">
    <div class="panel-head">
        <div><h2>Enrolled Students</h2><p>{{ count($rows) }} shown</p></div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead>
                <tr><th>Student</th><th>Registered by</th><th>Registered on</th><th>Opportunities selected</th><th>Current stage</th><th>Work started?</th><th>Activity this week</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="fw-semibold">
                            @if (! empty($row['student_id']) && auth()->user()->hasBackOfficeAccess())
                                <a href="{{ route('students.detail', $row['student_id']) }}" class="no-print-link">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endif
                            @if ($row['new_this_week'])<span class="badge bg-info text-dark ms-1">New</span>@endif
                        </td>
                        <td>{{ $row['registered_by'] }}</td>
                        <td class="text-nowrap">{{ $row['registered_on'] }}</td>
                        <td class="small">{!! $row['opportunities'] ? collect($row['opportunities'])->map(fn ($o) => e($o))->join('<br>') : '<span class="text-muted">None yet</span>' !!}</td>
                        <td class="small">{!! $row['stages'] ? collect($row['stages'])->map(fn ($s) => e($s))->join('<br>') : '<span class="text-muted">—</span>' !!}</td>
                        <td>
                            @if ($row['work_started'])
                                <span class="chip static teal">&#10003; Yes</span>
                            @else
                                <span class="chip static coral">&#10007; No</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $row['activity'] ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No students.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-muted">"Work started" = an application has moved past "Not Applied", or has a stage note or an interview. "Activity this week" = applications added, stage notes and interviews scheduled this week.</p>

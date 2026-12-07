{{-- $layout comes from CompanySettings::contractLayout() --}}
<div class="contract-footer mt-4 pt-2 text-center" style="border-top:1px solid #1F4E86;font-size:11px;color:#5B6570;">
    @if ($layout['officeAddress'])
        <div><strong>Office:</strong> {!! nl2br(e($layout['officeAddress'])) !!}</div>
    @endif
    @if ($layout['footer'])
        <div class="mt-1">{!! nl2br(e($layout['footer'])) !!}</div>
    @endif
</div>

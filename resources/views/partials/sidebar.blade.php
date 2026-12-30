@php
    $user = auth()->user();
    $roleLabels = \App\Models\User::roleLabels();
@endphp

<div class="sidebar">
    <div class="brand-block">
        <img src="{{ asset('img/logo/logoguidr.png') }}" alt="The Guiders" class="brand-logo">
        <div class="brand-text">
            <div class="brand">THE GUIDERS</div>
            <div class="brand-sub">Overseas Educational Services</div>
        </div>
    </div>

    <button type="button" class="sidebar-toggle" aria-expanded="false" aria-controls="sidebarMenu"
            onclick="(function(b){var s=b.closest('.sidebar');var o=s.classList.toggle('sidebar-open');b.setAttribute('aria-expanded',o);})(this)">
        <span>Menu</span><span class="sidebar-toggle-icon">&#9776;</span>
    </button>

    <div class="sidebar-menu" id="sidebarMenu">
    <div class="nav-label">{{ $roleLabels[$user->role] }}</div>

    @if ($user->hasBackOfficeAccess())
        <a href="{{ route('home') }}" class="nav-item {{ request()->routeIs('home') ? 'active' : '' }}">
            <span class="nav-dot"></span>Dashboard
        </a>
    @endif

    @if ($user->hasBackOfficeAccess())
        <a href="{{ route('opportunities.index') }}" class="nav-item {{ request()->routeIs('opportunities.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Opportunities
        </a>
        <a href="{{ route('students.index') }}" class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Study Abroad Students
        </a>
        <a href="{{ route('papers.index') }}" class="nav-item {{ request()->routeIs('papers.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Research Papers
        </a>
        <a href="{{ route('invoices.index') }}" class="nav-item {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Invoices
            @php $pendingPayments = \App\Models\Invoice::where('payment_status', \App\Models\Invoice::STATUS_PENDING)->count(); @endphp
            @if ($pendingPayments > 0)
                <span class="badge bg-warning text-dark ms-1" title="Payments waiting for confirmation">{{ $pendingPayments }} to confirm</span>
            @endif
        </a>
        <a href="{{ route('receipts.index') }}" class="nav-item {{ request()->routeIs('receipts.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Cash Receipts
        </a>
        <a href="{{ route('contracts.index') }}" class="nav-item {{ request()->routeIs('contracts.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Contracts
        </a>
    @endif

    @if ($user->isProcessingTeam())
        <a href="{{ route('reports.weekly.processing') }}" class="nav-item {{ request()->routeIs('reports.weekly.processing') ? 'active' : '' }}">
            <span class="nav-dot"></span>Weekly Report
        </a>
    @endif

    @if ($user->isAdmin())
        <a href="{{ route('tasks.index') }}" class="nav-item {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Tasks
        </a>
        <div class="nav-label">Administration</div>
        <a href="{{ route('users.index') }}" class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>User Management
        </a>
        <a href="{{ route('company-settings.edit') }}" class="nav-item {{ request()->routeIs('company-settings.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Company Settings
        </a>
        <a href="{{ route('document-layout.edit') }}" class="nav-item {{ request()->routeIs('document-layout.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Contract Settings
        </a>
        <a href="{{ route('reports.staff') }}" class="nav-item {{ request()->routeIs('reports.staff') ? 'active' : '' }}">
            <span class="nav-dot"></span>Staff Report
        </a>
        <a href="{{ route('reports.weekly') }}" class="nav-item {{ request()->routeIs('reports.weekly*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Weekly Reports
        </a>
        <a href="{{ route('cases.index') }}" class="nav-item {{ request()->routeIs('cases.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Completed Cases
        </a>
        <a href="{{ route('activity.index') }}" class="nav-item {{ request()->routeIs('activity.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Activity Log
        </a>
        <a href="{{ route('leads.all') }}" class="nav-item {{ request()->routeIs('leads.all') ? 'active' : '' }}">
            <span class="nav-dot"></span>All Leads
        </a>
        <a href="{{ route('followups.all') }}" class="nav-item {{ request()->routeIs('followups.all') ? 'active' : '' }}">
            <span class="nav-dot"></span>All Follow-ups
        </a>
    @endif

    @if ($user->isCounselor())
        <a href="{{ route('leads.index') }}" class="nav-item {{ request()->routeIs('leads.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>My Leads
        </a>
        <a href="{{ route('students.index') }}" class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>My Study Abroad Students
        </a>
        <a href="{{ route('papers.index') }}" class="nav-item {{ request()->routeIs('papers.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>My Research Papers
        </a>
        <a href="{{ route('invoices.index') }}" class="nav-item {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Invoices
        </a>
        <a href="{{ route('receipts.index') }}" class="nav-item {{ request()->routeIs('receipts.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Cash Receipts
        </a>
        <a href="{{ route('contracts.index') }}" class="nav-item {{ request()->routeIs('contracts.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Contracts
        </a>
        <a href="{{ route('opportunities.index') }}" class="nav-item {{ request()->routeIs('opportunities.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Browse Opportunities
        </a>
        <a href="{{ route('suggest.index') }}" class="nav-item {{ request()->routeIs('suggest.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Suggest for Client
        </a>
        <a href="{{ route('leads.follow-ups') }}" class="nav-item {{ request()->routeIs('leads.follow-ups') ? 'active' : '' }}">
            <span class="nav-dot"></span>Follow-ups
        </a>
        <a href="{{ route('reports.weekly.counselor') }}" class="nav-item {{ request()->routeIs('reports.weekly.counselor') ? 'active' : '' }}">
            <span class="nav-dot"></span>Weekly Report
        </a>
    @endif

    @if ($user->isStudent())
        <a href="{{ route('students.index') }}" class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>My Progress
        </a>
    @endif

    @if ($user->isPartner())
        <a href="{{ route('students.index') }}" class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>My Registered Students
        </a>
        <a href="{{ route('opportunities.index') }}" class="nav-item {{ request()->routeIs('opportunities.*') ? 'active' : '' }}">
            <span class="nav-dot"></span>Opportunities
        </a>
    @endif

    @php
        $todayMeetings = \App\Models\Meeting::visibleTo($user)
            ->whereBetween('starts_at', [now()->startOfDay(), now()->endOfDay()])
            ->where('status', '!=', 'Cancelled')
            ->count();
    @endphp
    <a href="{{ route('meetings.index') }}" class="nav-item {{ request()->routeIs('meetings.index', 'meetings.edit') ? 'active' : '' }}">
        <span class="nav-dot"></span>My Meetings
        @if ($todayMeetings > 0)
            <span class="badge bg-warning text-dark ms-1" title="Meetings today">{{ $todayMeetings }} today</span>
        @endif
    </a>
    @if ($user->isAdmin())
        <a href="{{ route('meetings.all') }}" class="nav-item {{ request()->routeIs('meetings.all') ? 'active' : '' }}">
            <span class="nav-dot"></span>Client Meeting Record
        </a>
    @endif

    <div class="access-note">
        @if ($user->isAdmin())
            Full access: opportunities, students, papers, user accounts, the activity log, and read-only visibility into every counselor's leads and follow-ups.
        @elseif ($user->isProcessingTeam())
            Can add, edit and delete opportunities, upload fee files, and update application, fee, visa, and paper-review progress for any student across all counselors. No access to leads.
        @elseif ($user->isCounselor())
            Can manage own leads, students, and paper submissions. Can browse all opportunities, get budget-matched suggestions, and track follow-ups. Cannot add opportunities.
        @elseif ($user->isStudent())
            Read-only view of your own case. Nothing here can be edited by you.
        @else
            Can view all opportunities and register new students you've referred. Only sees your own referred students.
        @endif
    </div>
    </div>
</div>

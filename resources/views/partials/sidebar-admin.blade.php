{{--
    ADMIN SIDEBAR (shared) - har admin page isi file ko include karta hai:
        @include('partials.sidebar-admin')
    Active tab route se khud detect hota hai. Naya tab chahiye to sirf yahin add karein.
--}}
@php
    $__sbUser = \App\Models\Userr::find(session('user_id'));
    $__sbName = $__sbUser->name ?? ($adminName ?? 'Admin');

    $__sbTotal    = \App\Models\Userr::count();
    $__sbStudents = \App\Models\Userr::where('role', 'student')->count();
    $__sbTutors   = \App\Models\Userr::where('role', 'tutor')->count();

    $__sbTabs = [
        ['Dashboard',           'bi-speedometer2',       route('admin.login'),               ['admin.login']],
        ['Users Management',    'bi-people',             route('admin.users_magement'),      ['admin.users_magement', 'admin.delete.*', 'admin.chart.data', 'admin.user.stats']],
        ['Tutor Verification',  'bi-person-badge',       route('admin.tutor.verification'),  ['admin.tutor.*']],
        ['Bookings',            'bi-calendar-check',     route('admin.bookings'),            ['admin.bookings*']],
        ['Complaints',          'bi-shield-exclamation', route('admin.complaints.index'),    ['admin.complaints.*']],
        ['Payments & Revenue',  'bi-credit-card',        route('admin.payments'),            ['admin.payments*']],
        ['Reviews',             'bi-star',               route('admin.reviews'),             ['admin.reviews*']],
        ['Reports & Analytics', 'bi-graph-up',           '#',                                []],
        ['Logout',              'bi-box-arrow-right',    route('logout'),                    ['logout']],
    ];
@endphp

<style>
    /* page background - is role ke sab pages par dashboard jaisa */
    html body { background: #f4f7fc !important; }
    /* ===== Admin sidebar - dashboard wali look (sab pages par same) ===== */
    #sidebar.sidebar { width: 280px; background: #0c1427; border-right: 1px solid rgba(255,255,255,0.08); box-shadow: 0 8px 30px rgba(0,0,0,0.2); transition: all 0.25s; font-family: 'Inter', sans-serif; }
    #sidebar.sidebar::-webkit-scrollbar { width: 4px; }
    #sidebar.sidebar::-webkit-scrollbar-track { background: #1e2538; }
    #sidebar.sidebar::-webkit-scrollbar-thumb { background: #ef4444; border-radius: 10px; }
    #sidebar .nav-link { display: block; font-weight: 500; font-size: 1rem; padding: 0.75rem 1.5rem; border-radius: 14px; margin: 0.3rem 1rem; color: #ccd9f0; background: transparent; box-shadow: none; transform: none; transition: all 0.2s; position: static; overflow: visible; }
    #sidebar .nav-link::before { content: none; }
    #sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #f87171; margin-right: .5rem; }
    #sidebar .nav-link.active, #sidebar .nav-link:hover { background: rgba(239, 68, 68, 0.15); color: #fff; }
    #sidebar .nav-link.active i, #sidebar .nav-link:hover i { color: #f87171; }
    #sidebar .sidebar-brand { color: #fff !important; font-weight: 700; background: none; -webkit-text-fill-color: #fff; font-size: 1.5rem; }
    #sidebar .profile-sidebar-card { background: rgba(255,255,255,0.05); border-radius: 24px; border: 1px solid rgba(255,255,255,0.08); }
    #sidebar .assistant-card-sidebar { background: rgba(255,255,255,0.05); border-radius: 24px; border: 1px solid rgba(255,255,255,0.08); color: #ccd9f0; }
</style>

<div class="sidebar" id="sidebar">
    <div class="p-4 pb-3">
        <div class="d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-braces-asterisk fs-3" style="color:#f87171;"></i>
            <span class="fw-bold fs-4 sidebar-brand">MentorAI</span>
            <span class="badge bg-danger rounded-pill ms-1">Admin</span>
        </div>
        <div class="profile-sidebar-card p-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <img src="https://placehold.co/56x56/ef4444/white?text=AD" class="rounded-circle" width="52" height="52" style="border:2px solid #f87171;" alt="">
                <div>
                    <h6 class="mb-0 text-white fw-bold">{{ $__sbName }}</h6>
                    <small style="color:#b0bcd0;">Super Administrator</small>
                    <div><i class="bi bi-shield-check text-success small"></i> <span style="color:#b0bcd0;">Full Access</span></div>
                </div>
            </div>
        </div>
        <ul class="nav flex-column">
            @foreach($__sbTabs as $__t)
                @php $__on = !empty($__t[3]) && request()->routeIs(...$__t[3]); @endphp
                <li class="nav-item">
                    <a class="nav-link {{ $__on ? 'active' : '' }}" href="{{ $__t[2] }}">
                        <i class="bi {{ $__t[1] }} me-2"></i> {{ $__t[0] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="p-3 mt-auto">
        <div class="assistant-card-sidebar p-3 text-center">
            <i class="bi bi-robot fs-4" style="color:#f87171;"></i>
            <p class="small mt-2 mb-0" style="color:#ccd9f0;">AI System Health: <strong class="text-success">All modules active</strong></p>
            <p class="small mb-0 mt-1"><i class="bi bi-database" style="width:auto;font-size:inherit;color:inherit;"></i> {{ $__sbTotal }} users · {{ $__sbStudents }} students · {{ $__sbTutors }} tutors</p>
        </div>
    </div>
</div>
{{--
    TUTOR SIDEBAR (shared) - har tutor page isi file ko include karta hai:
        @include('partials.sidebar-tutor')
    Active tab route se khud detect hota hai. Naya tab chahiye to sirf yahin add karein.
--}}
@php
    $__sbUser = \App\Models\Userr::find(session('user_id'));
    $__sbName = $__sbUser->name ?? ($user->name ?? ($userName ?? 'Tutor'));

    $__sbTabs = [
        ['Dashboard',          'bi-speedometer2',       route('tutor.login'),              ['tutor.login', 'tutor.logi']],
        ['Requests',           'bi-question-circle',    route('tutor.bookings_requests'),  ['tutor.bookings_requests', 'tutor.booking.details']],
        ['Active bookings',    'bi-people',             route('tutor.my_bookings'),        ['tutor.my_bookings', 'tutor.booking.detail']],
        ['Messages',           'bi-chat-dots',          route('tutor.messages'),           ['tutor.messages']],
        ['Profiles',           'bi-person-badge',       route('tutor.profiles'),           ['tutor.profiles*', 'tutor.my-profiles']],
        ['Reviews',            'bi-star',               route('tutor.reviews'),            ['tutor.reviews*', 'tutor.profile.reviews']],
        ['My Students',        'bi-mortarboard',        route('tutor.my_students'),        ['tutor.my_students']],
        ['Earnings & Payouts', 'bi-wallet2',            route('tutor.earning'),            ['tutor.earning']],
        ['Complaints',         'bi-shield-exclamation', route('complaints.index'),         ['complaints.*']],
        ['Logout',              'bi-box-arrow-right',    route('logout'),                    ['logout']],
    ];
@endphp

<style>
    /* ===== Tutor sidebar - dashboard wali look (sab pages par same) ===== */
    #sidebar.sidebar { width: 280px; background: #0c1427; border-right: 1px solid rgba(255,255,255,0.08); box-shadow: 0 8px 30px rgba(0,0,0,0.2); transition: all 0.25s; font-family: 'Inter', sans-serif; }
    #sidebar.sidebar::-webkit-scrollbar { width: 4px; }
    #sidebar.sidebar::-webkit-scrollbar-track { background: #1e2538; }
    #sidebar.sidebar::-webkit-scrollbar-thumb { background: #4f46e5; border-radius: 10px; }
    #sidebar .nav-link { display: block; font-weight: 500; font-size: 1rem; padding: 0.75rem 1.5rem; border-radius: 14px; margin: 0.3rem 1rem; color: #ccd9f0; background: transparent; box-shadow: none; transform: none; transition: all 0.2s; position: static; overflow: visible; }
    #sidebar .nav-link::before { content: none; }
    #sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; margin-right: .5rem; }
    #sidebar .nav-link.active, #sidebar .nav-link:hover { background: rgba(79, 70, 229, 0.2); color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    #sidebar .nav-link.active i, #sidebar .nav-link:hover i { color: #fff; }
    #sidebar .sidebar-brand { color: #fff !important; font-weight: 700; background: none; -webkit-text-fill-color: #fff; font-size: 1.5rem; }
    #sidebar .profile-sidebar-card { background: rgba(255,255,255,0.05); border-radius: 24px; border: 1px solid rgba(255,255,255,0.08); }
</style>

<div class="sidebar" id="sidebar">
    <div class="p-4 pb-3">
        <div class="d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-braces-asterisk fs-3" style="color:#a78bfa;"></i>
            <span class="fw-bold fs-4 sidebar-brand">MentorAI</span>
            <span class="badge bg-primary rounded-pill ms-1" style="background:#4f46e5;">Tutor Pro</span>
        </div>
        <div class="profile-sidebar-card p-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($__sbName) }}" class="rounded-circle" width="52" height="52" style="border:2px solid #a78bfa;" alt="">
                <div>
                    <h6 class="mb-0 text-white fw-bold">{{ $__sbName }}</h6>
                    <small style="color:#b0bcd0;">Professional Tutor</small>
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
</div>
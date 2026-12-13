{{--
    STUDENT SIDEBAR (shared) - har student page isi file ko include karta hai:
        @include('partials.sidebar-student')
    Active tab route se khud detect hota hai. Naya tab chahiye to sirf yahin add karein.
--}}
@php
    $__sbUser  = \App\Models\Userr::find(session('user_id'));
    $__sbName  = $__sbUser->name  ?? ($user->name  ?? 'Student');
    $__sbEmail = $__sbUser->email ?? ($user->email ?? '');

    $__sbTabs = [
        ['Dashboard',            'bi-grid-3x3-gap-fill', route('student.login'),                 ['student.login']],
        ['Find Tutors',          'bi-search',            route('Student_find-tutors'),           ['Student_find-tutors', 'student.tutor.*']],
        ['All profiles',         'bi-people',            route('Student_all-profiles'),          ['Student_all-profiles']],
        ['My sessions',          'bi-calendar-week',     route('Student_my-sessions'),           ['Student_my-sessions', 'student.my.bookings', 'student.booking-details']],
        ['Messages',             'bi-chat-dots',         route('student.messages'),              ['student.messages']],
        ['Quiz & Analysis',      'bi-pencil-square',     route('student.quiz'),                  ['student.quiz', 'student.quiz-analysis', 'quiz.*']],
        ['Field Recommendation', 'bi-compass',           route('student.field.recommendation'),  ['student.field.recommendation*']],
        ['AI Recommendations',   'bi-stars',             route('student.recommendations'),       ['student.recommendations*']],
        ['My Profile',           'bi-person-circle',     route('student.profile'),               ['student.profile*']],
        ['AI Assistant',         'bi-robot',             '#',                                    [], 'chatbot'],
        ['Payments',             'bi-wallet2',           route('student.payments'),              ['student.payments*', 'student.pay.*', 'student.receipt', 'student.invoice']],
        ['Complaints',           'bi-shield-exclamation', route('complaints.index'),             ['complaints.*']],
        ['Logout',              'bi-box-arrow-right',    route('logout'),                    ['logout']],
    ];
    $__sbChatJs = "if(typeof toggleChatbot==='function'){toggleChatbot();}else{window.location.href='" . route('student.login') . "';} return false;";
@endphp

<style>
    /* ===== Student sidebar - dashboard wali look (sab pages par same) ===== */
    #sidebar.sidebar { width: 280px; background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%); border-right: 1px solid rgba(255,255,255,0.08); box-shadow: 0 0 40px rgba(0,0,0,0.1); transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); font-family: 'Inter', sans-serif; }
    #sidebar.sidebar::-webkit-scrollbar { width: 4px; }
    #sidebar.sidebar::-webkit-scrollbar-track { background: #1e293b; }
    #sidebar.sidebar::-webkit-scrollbar-thumb { background: linear-gradient(135deg, #4f46e5, #7c3aed); border-radius: 10px; }
    #sidebar .nav-link { display: block; font-weight: 500; font-size: 0.95rem; padding: 0.75rem 1.5rem; border-radius: 12px; margin: 0.3rem 1rem; color: #cbd5e1; background: transparent; box-shadow: none; transform: none; transition: all 0.3s; position: relative; overflow: hidden; }
    #sidebar .nav-link::before { content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 0; background: linear-gradient(135deg, #4f46e5, #7c3aed); transition: width 0.3s; opacity: 0.1; z-index: -1; }
    #sidebar .nav-link:hover::before { width: 100%; }
    #sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; margin-right: .5rem; }
    #sidebar .nav-link.active, #sidebar .nav-link:hover { background: rgba(79, 70, 229, 0.15); color: #fff; transform: translateX(5px); }
    #sidebar .nav-link.active i, #sidebar .nav-link:hover i { color: #fff; }
    #sidebar .sidebar-brand { color: #fff !important; background: linear-gradient(135deg, #fff, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-size: 1.25rem; font-weight: 800; }
    #sidebar .profile-sidebar-card { background: rgba(255,255,255,0.05); border-radius: 24px; }
    #sidebar .assistant-card-sidebar { background: rgba(79,70,229,0.12); border-radius: 20px; }
</style>

<div class="sidebar" id="sidebar">
    <div class="p-4 pb-3">
        <div class="d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-braces-asterisk fs-3" style="color:#a78bfa;"></i>
            <span class="fw-bold fs-4 sidebar-brand">MentorAI</span>
            <span class="badge bg-primary rounded-pill ms-1" style="background:#4f46e5;">Student</span>
        </div>
        <div class="profile-sidebar-card p-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($__sbName) }}" class="rounded-circle" width="52" height="52" style="border:2px solid #a78bfa;" alt="">
                <div style="min-width:0;">
                    <h6 class="mb-0 text-white fw-bold">{{ $__sbName }}</h6>
                    <small style="color:#94a3b8; word-break:break-all;">{{ $__sbEmail }}</small>
                </div>
            </div>
        </div>
        <ul class="nav flex-column">
            @foreach($__sbTabs as $__t)
                @php $__on = !empty($__t[3]) && request()->routeIs(...$__t[3]); @endphp
                <li class="nav-item">
                    <a class="nav-link {{ $__on ? 'active' : '' }}" href="{{ $__t[2] }}" @if(($__t[4] ?? '') === 'chatbot') onclick="{{ $__sbChatJs }}" @endif>
                        <i class="bi {{ $__t[1] }} me-2"></i> {{ $__t[0] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="p-3 mt-auto">
        <div class="assistant-card-sidebar p-3 text-center">
            <i class="bi bi-chat-square-quote fs-4" style="color:#a78bfa;"></i>
            <p class="small mt-2 mb-0" style="color:#ccd9f0;">Need help? <br><strong style="color:white;">AI Chatbot 24/7</strong></p>
            <button type="button" class="btn btn-sm w-100 mt-2" style="background:#4f46e5; border-radius:40px; color:white;" onclick="{{ $__sbChatJs }}">Ask MentorAI</button>
        </div>
    </div>
</div>
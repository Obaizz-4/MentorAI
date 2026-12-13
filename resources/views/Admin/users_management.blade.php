{{-- resources/views/dashboard/users_management.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Users Management</title>
    <!-- Bootstrap 5, Icons, Google Fonts + Chart.js -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0f172a 0%, #0a0f1f 100%);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.08);
        }
        
        .sidebar::-webkit-scrollbar {
            width: 5px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #ef4444, #dc2626);
            border-radius: 10px;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.5rem 2rem;
            width: calc(100% - 280px);
        }
        
        /* Mobile Responsive */
        .mobile-top-bar {
            display: none;
            background: white;
            padding: 12px 20px;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 1020;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1050;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 1rem;
            }
            .mobile-top-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1040;
                display: none;
            }
            .overlay.active {
                display: block;
            }
        }
        
        /* Navigation Styles */
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #94a3b8;
            transition: all 0.2s;
        }
        
        .sidebar .nav-link i {
            width: 28px;
            font-size: 1.2rem;
            color: #64748b;
        }
        
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(220, 38, 38, 0.1));
            color: white;
        }
        
        .sidebar .nav-link.active i {
            color: #ef4444;
        }
        
        .sidebar .nav-link:hover:not(.active) {
            background: rgba(255, 255, 255, 0.05);
            color: #e2e8f0;
        }
        
        .sidebar .nav-link:hover:not(.active) i {
            color: #94a3b8;
        }
        
        /* Card Styles */
        .glass-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            border: 1px solid rgba(226, 232, 240, 0.6);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
        }
        
        .glass-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.1);
            border-color: rgba(239, 68, 68, 0.2);
        }
        
        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ef4444, #f97316);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #ef4444;
        }
        
        /* Buttons */
        .btn-primary-grad {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 12px;
            transition: all 0.2s;
        }
        
        .btn-primary-grad:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 16px -4px rgba(239, 68, 68, 0.3);
            color: white;
        }
        
        .btn-outline-red {
            border: 1.5px solid #ef4444;
            background: transparent;
            color: #ef4444;
            font-weight: 500;
            border-radius: 12px;
            transition: all 0.2s;
        }
        
        .btn-outline-red:hover {
            background: #ef4444;
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-danger-grad {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            transition: all 0.2s;
            font-size: 0.8rem;
        }
        
        .btn-danger-grad:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
            color: white;
        }
        
        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .data-table thead th {
            background: #f8fafc;
            padding: 1rem;
            font-weight: 600;
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .data-table tbody tr {
            transition: all 0.2s;
        }
        
        .data-table tbody tr:hover {
            background: #faf5ff;
            transform: scale(1.01);
        }
        
        .data-table tbody td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }
        
        /* Tutor Card */
        .tutor-card {
            background: white;
            border-radius: 20px;
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }
        
        .tutor-card:hover {
            box-shadow: 0 12px 24px -12px rgba(0, 0, 0, 0.12);
            border-color: #fecaca;
        }
        
        .tutor-header {
            background: linear-gradient(135deg, #faf5ff, #fef2f2);
            padding: 1.25rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .tutor-header:hover {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
        }
        
        .profile-item {
            background: #fafbfc;
            border-radius: 16px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
            border-left: 3px solid #ef4444;
        }
        
        .profile-item:hover {
            background: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        /* Status Badges */
        .badge-booked {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            color: #dc2626;
            padding: 0.375rem 0.75rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        
        .badge-available {
            background: linear-gradient(135deg, #ecfdf5, #d1fae5);
            color: #059669;
            padding: 0.375rem 0.75rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        
        .badge-pending {
            background: linear-gradient(135deg, #fffbeb, #fef3c7);
            color: #d97706;
            padding: 0.375rem 0.75rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        
        /* Search Box */
        .search-input {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 0.6rem 1rem;
            transition: all 0.2s;
            background: white;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }
        
        /* Section Tabs */
        .section-tab {
            padding: 0.75rem 1.5rem;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
            color: #64748b;
        }
        
        .section-tab.active {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .section-tab:hover:not(.active) {
            background: #f1f5f9;
            color: #1e293b;
        }
        
        /* Time Period Buttons for Chart */
        .time-period-btn {
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s;
            cursor: pointer;
            background: #f1f5f9;
            color: #64748b;
        }
        
        .time-period-btn.active {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        
        .time-period-btn:hover:not(.active) {
            background: #e2e8f0;
            color: #1e293b;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.5s ease-out;
        }
        
        /* Avatar Styles */
        .avatar {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            color: white;
        }
        
        .avatar-student {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        
        .avatar-tutor {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        
        /* Modal Styles */
        .modal-content-custom {
            border-radius: 24px;
            border: none;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        
        /* Loading Animation */
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #f3f4f6;
            border-top: 3px solid #ef4444;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Footer */
        .footer-text {
            font-size: 0.75rem;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 1rem;
            margin-top: 2rem;
        }
        
        .badge-count {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            padding: 0.25rem 0.6rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        
        .profile-stats {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .profile-stat-item {
            background: #f8fafc;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            color: #475569;
        }
        
        /* Delete button hover effect */
        .delete-btn {
            transition: all 0.2s;
        }
        
        .delete-btn:hover {
            transform: scale(1.05);
        }
        
        /* Toast Notification */
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1100;
            min-width: 280px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
            padding: 1rem;
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }
        
        .toast-notification.show {
            transform: translateX(0);
        }
        
        .toast-success {
            border-left: 4px solid #10b981;
        }
        
        .toast-error {
            border-left: 4px solid #ef4444;
        }

        /* ---- Added: live indicator, suspension, detail modals ---- */
        .live-dot { display:inline-block; width:9px; height:9px; border-radius:50%; background:#10b981; margin-right:6px; animation: livePulse 1.6s infinite; }
        .live-dot.off { background:#94a3b8; animation:none; }
        @keyframes livePulse { 0%{box-shadow:0 0 0 0 rgba(16,185,129,.55);} 70%{box-shadow:0 0 0 8px rgba(16,185,129,0);} 100%{box-shadow:0 0 0 0 rgba(16,185,129,0);} }
        .badge-suspended { background: linear-gradient(135deg,#fef2f2,#fecaca); color:#b91c1c; padding:.375rem .75rem; border-radius:40px; font-weight:600; font-size:.75rem; }
        .badge-scheduled { background: linear-gradient(135deg,#fffbeb,#fde68a); color:#92400e; padding:.375rem .75rem; border-radius:40px; font-weight:600; font-size:.75rem; }
        .badge-soft { background:#f1f5f9; color:#334155; padding:.3rem .65rem; border-radius:40px; font-weight:600; font-size:.72rem; }
        .badge-st-approved,.badge-st-completed { background:#d1fae5; color:#065f46; }
        .badge-st-pending,.badge-st-requested { background:#fed7aa; color:#92400e; }
        .badge-st-rejected,.badge-st-cancelled { background:#fee2e2; color:#991b1b; }
        .profile-item.is-suspended { border-left-color:#b91c1c; background:#fff7f7; }
        .profile-item.is-scheduled { border-left-color:#f59e0b; }
        .detail-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:.9rem 1rem; height:100%; }
        .detail-box .lbl { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:600; }
        .detail-box .val { font-weight:700; font-size:1.15rem; }
        .mini-table { width:100%; font-size:.82rem; }
        .mini-table th { color:#64748b; font-weight:600; font-size:.72rem; text-transform:uppercase; padding:.4rem .5rem; border-bottom:1px solid #e2e8f0; }
        .mini-table td { padding:.45rem .5rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        .refresh-banner { display:none; background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:14px; padding:.7rem 1rem; }
        .refresh-banner.show { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
        .stat-number { transition: color .3s; }
        .stat-number.flash { color:#ef4444; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>

    @include('partials.sidebar-admin')

    @php
        $levels = \App\Models\Student::LEVELS;
        $fmtMoney = fn($v) => $currency . ' ' . number_format((float) $v, 2);
        $totalProfiles = $tutors->sum(fn($t) => $t->tutorProfiles->count());

        // CSV export data (browser mein banta hai)
        $exportStudents = $students->map(function ($st) use ($studentBookingStats, $studentSpent, $levels) {
            $sp = $st->studentProfile;
            return [
                'ID' => $st->id, 'Name' => $st->name, 'Email' => $st->email,
                'Joined' => optional($st->created_at)->format('Y-m-d'),
                'Level' => $sp ? ($levels[$sp->academic_level] ?? $sp->academic_level) : '',
                'Bookings' => optional($studentBookingStats->get($st->id))->total ?? 0,
                'Spent' => (float) ($studentSpent[$st->id] ?? 0),
            ];
        })->values();
        $exportProfiles = $tutors->flatMap(function ($tu) use ($profileBooked, $profileIncomeRows, $activeBookings) {
            return $tu->tutorProfiles->map(function ($p) use ($tu, $profileBooked, $profileIncomeRows, $activeBookings) {
                $b = $activeBookings->get($p->id);
                return [
                    'Tutor' => $tu->name, 'Tutor Email' => $tu->email, 'Profile' => $p->profile_name,
                    'Subject' => $p->subject_category, 'Status' => $p->status, 'Suspension' => $p->suspensionState(),
                    'Times Booked' => $profileBooked[$p->id] ?? 0,
                    'Income' => (float) (optional($profileIncomeRows->get($p->id))->income ?? 0),
                    'Booked Now' => $b ? ($b->student->name ?? 'Unknown') . ' until ' . \Carbon\Carbon::parse($b->end_date)->format('Y-m-d') : 'No',
                ];
            });
        })->values();
    @endphp

    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0 p-2 rounded-3" onclick="toggleSidebar()">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="d-flex gap-2 align-items-center">
                <div class="avatar" style="width: 36px; height: 36px; background: linear-gradient(135deg, #ef4444, #dc2626);">
                    <span class="fs-6">{{ substr($adminName, 0, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Header -->
        <div class="fade-in-up">
            <div class="glass-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h1 class="fw-bold mb-1" style="font-size: 1.8rem;">Users Management</h1>
                        <p class="text-secondary mb-0">Manage students, tutors, profiles and suspensions &middot;
                            <span class="small"><span class="live-dot" id="liveDot"></span><span id="liveText">Live</span> &middot; updated <span id="liveTime">{{ $registrationStats['server_time'] }}</span></span>
                        </p>
                    </div>
                    <div class="mt-3 mt-sm-0 d-flex gap-2 flex-wrap">
                        <div class="dropdown">
                            <button class="btn btn-outline-red rounded-3 px-4 dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download me-2"></i>Export</button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" onclick="exportCsv('students'); return false;">Students (CSV)</a></li>
                                <li><a class="dropdown-item" href="#" onclick="exportCsv('profiles'); return false;">Tutor profiles (CSV)</a></li>
                            </ul>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-primary-grad rounded-3 px-4"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="refresh-banner mb-4" id="refreshBanner">
            <span><i class="bi bi-arrow-repeat me-2"></i><strong>New activity:</strong> user counts changed while you were on this page.</span>
            <button class="btn btn-sm btn-primary-grad rounded-3 px-3" onclick="location.reload()">Refresh lists</button>
        </div>

        <!-- Live stat cards -->
        <div class="row g-3 mb-4 fade-in-up">
            @php
                $cards = [
                    ['total_registered',   'Total Users',     'bi-people-fill',          '#ef4444', 'linear-gradient(135deg,#fef2f2,#fee2e2)', 'All roles'],
                    ['total_students',     'Students',        'bi-person',               '#10b981', 'linear-gradient(135deg,#ecfdf5,#d1fae5)', 'Learners'],
                    ['total_tutors',       'Tutors',          'bi-person-badge',         '#f59e0b', 'linear-gradient(135deg,#fffbeb,#fef3c7)', 'Educators'],
                    ['total_profiles',     'Tutor Profiles',  'bi-file-earmark-text',    '#4f46e5', 'linear-gradient(135deg,#eef2ff,#e0e7ff)', 'All profiles'],
                    ['booked_profiles',    'Booked Now',      'bi-bookmark-check-fill',  '#0ea5e9', 'linear-gradient(135deg,#f0f9ff,#e0f2fe)', 'Profiles in class'],
                    ['suspended_profiles', 'Suspended',       'bi-slash-circle-fill',    '#b91c1c', 'linear-gradient(135deg,#fef2f2,#fecaca)', 'Profiles'],
                ];
            @endphp
            @foreach($cards as [$key, $label, $icon, $color, $bg, $sub])
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card" style="padding:1.1rem;">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-secondary text-uppercase fw-semibold" style="font-size:.7rem;">{{ $label }}</span>
                            <h2 class="fw-bold mt-1 mb-0 stat-number" data-stat="{{ $key }}">{{ number_format($registrationStats[$key]) }}</h2>
                            <small class="text-secondary">{{ $sub }}</small>
                        </div>
                        <div class="stat-icon" style="width:40px;height:40px;font-size:1.2rem;background:{{ $bg }};color:{{ $color }};"><i class="bi {{ $icon }}"></i></div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Live chart -->
        <div class="row g-4 mb-5 fade-in-up">
            <div class="col-12">
                <div class="glass-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                        <div>
                            <h5 class="fw-bold mb-1"><i class="bi bi-graph-up text-danger me-2"></i>Platform Activity</h5>
                            <small class="text-secondary">How many students and tutors joined &middot; real data, refreshes every 10 seconds<br>
                                Today: <strong data-stat="new_students_today">{{ $registrationStats['new_students_today'] }}</strong> students, <strong data-stat="new_tutors_today">{{ $registrationStats['new_tutors_today'] }}</strong> tutors &middot;
                                In selected period: <strong id="periodStudents">0</strong> students, <strong id="periodTutors">0</strong> tutors</small>
                        </div>
                        <div class="d-flex gap-2 mt-2 mt-sm-0">
                            <button class="time-period-btn" data-period="daily">Daily</button>
                            <button class="time-period-btn active" data-period="weekly">Weekly</button>
                            <button class="time-period-btn" data-period="monthly">Monthly</button>
                            <button class="time-period-btn" data-period="yearly">Yearly</button>
                        </div>
                    </div>
                    <canvas id="visitorChart" style="max-height: 380px; width: 100%;"></canvas>
                </div>
            </div>
        </div>

        <!-- Section tabs -->
        <div class="d-flex gap-2 mb-4 fade-in-up">
            <div class="section-tab active" data-section="students">
                <i class="bi bi-mortarboard me-2"></i>Students <span class="badge-count">{{ $students->count() }}</span>
            </div>
            <div class="section-tab" data-section="tutors">
                <i class="bi bi-person-badge me-2"></i>Tutors <span class="badge-count">{{ $tutors->count() }}</span>
            </div>
        </div>

        <!-- Students -->
        <div id="studentsSection" class="fade-in-up">
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <h4 class="fw-bold mb-2"><i class="bi bi-mortarboard-fill text-success me-2"></i>All Students</h4>
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute start-0 top-50 translate-middle-y ms-3 text-secondary" style="z-index: 10;"></i>
                        <input type="text" id="studentSearch" class="search-input ps-5" placeholder="Search by name or email..." style="width: 260px;">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Level</th>
                                <th>Bookings</th>
                                <th>Total Paid</th>
                                <th>Joined</th>
                                <th>Email Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTableBody">
                            @forelse($students as $student)
                            @php
                                $sp = $student->studentProfile;
                                $bs = $studentBookingStats->get($student->id);
                            @endphp
                            <tr class="student-row" data-student-id="{{ $student->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar avatar-student"><span>{{ substr($student->name, 0, 2) }}</span></div>
                                        <div>
                                            <div class="fw-semibold">{{ $student->name }}</div>
                                            <div class="small text-secondary">ID: #{{ $student->id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $student->email }}</td>
                                <td>{{ $sp && $sp->academic_level ? ($levels[$sp->academic_level] ?? $sp->academic_level) : '-' }}</td>
                                <td><span class="fw-semibold">{{ $bs->total ?? 0 }}</span> <small class="text-secondary">({{ $bs->completed ?? 0 }} done)</small></td>
                                <td>{{ $fmtMoney($studentSpent[$student->id] ?? 0) }}</td>
                                <td>{{ $student->created_at ? $student->created_at->format('d M Y') : 'N/A' }}</td>
                                <td>
                                    @if($student->email_verified)
                                        <span class="badge-available"><i class="bi bi-check-circle-fill me-1 small"></i>Verified</span>
                                    @else
                                        <span class="badge-scheduled"><i class="bi bi-hourglass-split me-1 small"></i>Unverified</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-outline-red rounded-3 px-3 py-1" style="font-size: 0.8rem;" onclick="openStudent({{ $student->id }})">
                                            <i class="bi bi-eye me-1"></i> View
                                        </button>
                                        <button class="btn btn-danger-grad rounded-3 px-3 py-1 delete-btn" data-name="{{ $student->name }}" onclick="confirmDeleteStudent('{{ $student->id }}', this.dataset.name)">
                                            <i class="bi bi-trash3 me-1"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center text-secondary py-5">No students found</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tutors -->
        <div id="tutorsSection" style="display: none;" class="fade-in-up">
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <h4 class="fw-bold mb-2"><i class="bi bi-person-badge-fill text-warning me-2"></i>All Tutors</h4>
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute start-0 top-50 translate-middle-y ms-3 text-secondary"></i>
                        <input type="text" id="tutorSearch" class="search-input ps-5" placeholder="Search by name, email or profile..." style="width: 260px;">
                    </div>
                </div>

                <div id="tutorsList">
                    @foreach($tutors as $tutor)
                    @php
                        $tIncome   = $tutor->tutorProfiles->sum(fn($p) => (float) (optional($profileIncomeRows->get($p->id))->income ?? 0));
                        $tBooked   = $tutor->tutorProfiles->sum(fn($p) => (int) ($profileBooked[$p->id] ?? 0));
                        $tSuspended = $tutor->tutorProfiles->filter(fn($p) => $p->suspensionState() === 'suspended')->count();
                        $searchText = strtolower($tutor->name . ' ' . $tutor->email . ' ' . $tutor->tutorProfiles->pluck('profile_name')->implode(' '));
                    @endphp
                    <div class="tutor-card" data-tutor-id="{{ $tutor->id }}" data-search="{{ $searchText }}">
                        <div class="tutor-header" onclick="toggleTutorProfiles({{ $tutor->id }})">
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar avatar-tutor"><span>{{ substr($tutor->name, 0, 2) }}</span></div>
                                    <div>
                                        <h5 class="mb-0 fw-semibold">{{ $tutor->name }}</h5>
                                        <div class="small text-secondary">{{ $tutor->email }}</div>
                                        <div class="profile-stats mt-1">
                                            <span class="profile-stat-item"><i class="bi bi-files"></i> {{ $tutor->tutorProfiles->count() }} Profile(s)</span>
                                            <span class="profile-stat-item"><i class="bi bi-bookmark-check"></i> {{ $tBooked }} booking(s)</span>
                                            <span class="profile-stat-item"><i class="bi bi-cash-coin"></i> {{ $fmtMoney($tIncome) }} earned</span>
                                            <span class="profile-stat-item"><i class="bi bi-calendar3"></i> Joined {{ $tutor->created_at ? $tutor->created_at->format('M Y') : 'N/A' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-2 mt-sm-0 d-flex gap-2 align-items-center">
                                    @if($tSuspended)<span class="badge-suspended"><i class="bi bi-slash-circle me-1"></i>{{ $tSuspended }} suspended</span>@endif
                                    <button class="btn btn-danger-grad rounded-3 px-3 py-1 delete-btn" data-name="{{ $tutor->name }}" onclick="event.stopPropagation(); confirmDeleteTutor('{{ $tutor->id }}', this.dataset.name)">
                                        <i class="bi bi-trash3 me-1"></i> Delete Tutor
                                    </button>
                                    <span class="badge bg-light text-dark rounded-3 px-3 py-2">
                                        <i class="bi bi-chevron-down me-1" id="toggleIcon{{ $tutor->id }}"></i> View Profiles
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div id="tutorProfiles{{ $tutor->id }}" class="p-3" style="display: none;">
                            @forelse($tutor->tutorProfiles as $profile)
                            @php
                                $booking = $activeBookings->get($profile->id);
                                $state   = $profile->suspensionState();
                                $income  = (float) (optional($profileIncomeRows->get($profile->id))->income ?? 0);
                            @endphp
                            <div class="profile-item {{ $state === 'suspended' ? 'is-suspended' : ($state === 'scheduled' ? 'is-scheduled' : '') }}" data-profile-id="{{ $profile->id }}">
                                <div class="row align-items-start g-3">
                                    <div class="col-md-4 col-lg-3">
                                        <div class="fw-semibold mb-1">{{ $profile->profile_name ?? 'Untitled Profile' }}</div>
                                        <div class="small text-secondary">{{ $profile->subject_category ?? 'No category' }}</div>
                                        <div class="mt-2">
                                            <span class="badge bg-light text-dark rounded-3 me-1"><i class="bi bi-cash-stack"></i> {{ $currency }} {{ number_format($profile->hourly_rate ?? 0, 2) }}/hr</span>
                                            <span class="badge bg-light text-dark rounded-3"><i class="bi bi-briefcase"></i> {{ $profile->experience_years ?? 0 }} yrs</span>
                                        </div>
                                        <div class="mt-2"><span class="badge-soft badge-st-{{ $profile->status }}">{{ ucfirst($profile->status) }}</span></div>
                                    </div>

                                    <div class="col-md-4 col-lg-3">
                                        @if($booking)
                                            <span class="badge-booked"><i class="bi bi-bookmark-check-fill me-1"></i> Currently Booked</span>
                                            <div class="small mt-2"><i class="bi bi-person"></i> <strong>{{ $booking->student->name ?? 'Unknown' }}</strong></div>
                                            <div class="small text-secondary"><i class="bi bi-calendar-range"></i> Until {{ \Carbon\Carbon::parse($booking->end_date)->format('d M Y') }}</div>
                                        @else
                                            <span class="badge-available"><i class="bi bi-check-circle-fill me-1"></i> Available</span>
                                            <div class="small text-secondary mt-2">No active bookings</div>
                                        @endif
                                        <div class="small text-secondary mt-2">
                                            <i class="bi bi-repeat"></i> Booked <strong>{{ $profileBooked[$profile->id] ?? 0 }}</strong> time(s)<br>
                                            <i class="bi bi-cash-coin"></i> Income <strong>{{ $fmtMoney($income) }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-4 col-lg-3">
                                        @if($state === 'suspended')
                                            <span class="badge-suspended"><i class="bi bi-slash-circle-fill me-1"></i>Suspended</span>
                                            <div class="small mt-2 text-secondary">{{ $profile->suspensionDurationLabel() }}</div>
                                            <div class="small text-secondary">Reason: {{ \Illuminate\Support\Str::limit($profile->suspension_reason, 70) }}</div>
                                        @elseif($state === 'scheduled')
                                            <span class="badge-scheduled"><i class="bi bi-clock-history me-1"></i>Suspension scheduled</span>
                                            <div class="small mt-2 text-secondary">Starts {{ optional($profile->scheduled_suspension_from)->format('d M Y') }}</div>
                                            <div class="small text-secondary">Reason: {{ \Illuminate\Support\Str::limit($profile->scheduled_suspension_reason, 70) }}</div>
                                        @else
                                            @if($profile->specialization)<div class="small text-secondary"><i class="bi bi-star me-1"></i> {{ $profile->specialization }}</div>@endif
                                            @if($profile->qualification)<div class="small text-secondary mt-1"><i class="bi bi-award me-1"></i> {{ $profile->qualification }}</div>@endif
                                        @endif
                                    </div>

                                    <div class="col-12 col-lg-3">
                                        <div class="d-flex gap-2 flex-wrap justify-content-lg-end">
                                            <button class="btn btn-outline-red rounded-3 px-3 py-1" style="font-size:.8rem;" onclick="openProfile({{ $profile->id }})"><i class="bi bi-eye me-1"></i> View</button>
                                            @if($state === 'active')
                                                <button class="btn btn-danger-grad rounded-3 px-3 py-1" style="font-size:.8rem;" data-name="{{ $profile->profile_name }}" onclick="openSuspend({{ $profile->id }}, this.dataset.name)"><i class="bi bi-slash-circle me-1"></i> Suspend</button>
                                            @elseif($state === 'scheduled')
                                                <button class="btn btn-outline-secondary rounded-3 px-3 py-1" style="font-size:.8rem;" data-name="{{ $profile->profile_name }}" onclick="confirmUnsuspend({{ $profile->id }}, this.dataset.name, 'scheduled')"><i class="bi bi-x-circle me-1"></i> Cancel schedule</button>
                                            @else
                                                <button class="btn btn-primary-grad rounded-3 px-3 py-1" style="font-size:.8rem;" data-name="{{ $profile->profile_name }}" onclick="confirmUnsuspend({{ $profile->id }}, this.dataset.name, 'suspended')"><i class="bi bi-arrow-counterclockwise me-1"></i> Unsuspend</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <div class="text-center text-secondary py-4">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i> No profiles created yet
                            </div>
                            @endforelse
                        </div>
                    </div>
                    @endforeach

                    @if($tutors->count() == 0)
                    <div class="text-center text-secondary py-5">
                        <i class="bi bi-person-x fs-1 d-block mb-2 opacity-50"></i> No tutors found
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="footer-text d-flex justify-content-between flex-wrap">
            <span><i class="bi bi-shield-check text-danger"></i> Admin Session Active</span>
            <span>&copy; {{ date('Y') }} MentorAI | All rights reserved</span>
            <span><i class="bi bi-robot"></i> AI Monitoring Active</span>
        </div>
    </div>
</div>

<!-- Student details modal -->
<div class="modal fade" id="studentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content modal-content-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="studentModalBody"></div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-red rounded-3 px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Tutor profile details modal -->
<div class="modal fade" id="profileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content modal-content-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tutor Profile Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="profileModalBody"></div>
            <div class="modal-footer border-0 pt-0" id="profileModalFooter">
                <button type="button" class="btn btn-outline-red rounded-3 px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Suspend modal -->
<div class="modal fade" id="suspendModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-slash-circle me-2"></i>Suspend Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Profile: <strong id="suspendProfileName"></strong></p>

                <label class="form-label fw-semibold">Suspension type</label>
                <div class="d-flex gap-2 mb-3">
                    <input type="radio" class="btn-check" name="suspendType" id="typeTemp" value="temporary" checked>
                    <label class="btn btn-outline-danger rounded-3 flex-fill" for="typeTemp"><i class="bi bi-clock me-1"></i> Temporary</label>
                    <input type="radio" class="btn-check" name="suspendType" id="typePerm" value="permanent">
                    <label class="btn btn-outline-danger rounded-3 flex-fill" for="typePerm"><i class="bi bi-infinity me-1"></i> Permanent</label>
                </div>

                <div id="suspendDaysWrap" class="mb-3">
                    <label class="form-label fw-semibold">Suspend for how many days?</label>
                    <div class="d-flex gap-2 flex-wrap mb-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setDays(1)">1 day</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setDays(3)">3 days</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setDays(7)">1 week</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setDays(15)">15 days</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setDays(30)">1 month</button>
                    </div>
                    <input type="number" id="suspendDays" class="form-control rounded-3" min="1" max="365" value="7">
                    <div class="form-text">Between 1 and 365 days. The profile becomes active again automatically.</div>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                    <textarea id="suspendReason" class="form-control rounded-3" rows="3" maxlength="500" placeholder="This reason is emailed to the tutor..."></textarea>
                </div>
                <div class="small text-danger" id="suspendError" style="display:none;"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger-grad rounded-3 px-4" id="suspendSubmitBtn" onclick="submitSuspend(false)">Suspend</button>
            </div>
        </div>
    </div>
</div>

<!-- Booked profile popup -->
<div class="modal fade" id="bookedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color:#b45309;"><i class="bi bi-exclamation-triangle-fill me-2"></i>This profile is currently booked</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="detail-box mb-3">
                    <div class="mb-2"><span class="lbl">Booked by (student)</span><div class="val" id="bookedStudent"></div><div class="small text-secondary" id="bookedStudentEmail"></div></div>
                    <div class="row">
                        <div class="col-6"><span class="lbl">Booking started</span><div class="fw-semibold" id="bookedStart"></div></div>
                        <div class="col-6"><span class="lbl">Booked until</span><div class="fw-semibold" id="bookedEnd"></div></div>
                    </div>
                </div>
                <p class="mb-1">The student's class is running, so the profile can't be suspended right now.</p>
                <p class="mb-0 small text-secondary">You can let it <strong>suspend automatically after the booking ends</strong> (from <strong id="bookedFrom"></strong>). The tutor will be emailed with your reason and the suspension period, and no new bookings will be accepted meanwhile.</p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-between">
                <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger-grad rounded-3 px-4" id="bookedConfirmBtn" onclick="submitSuspend(true)"><i class="bi bi-clock-history me-1"></i> Suspend after booking ends</button>
            </div>
        </div>
    </div>
</div>

<!-- Unsuspend confirm -->
<div class="modal fade" id="unsuspendModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content modal-content-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="unsuspendTitle">Unsuspend profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="bi bi-arrow-counterclockwise text-success fs-1 mb-3 d-block"></i>
                <p class="mb-0" id="unsuspendMessage"></p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-3">
                <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">No</button>
                <button type="button" class="btn btn-primary-grad rounded-3 px-4" id="unsuspendBtn" onclick="submitUnsuspend()">Yes</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete confirm -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content modal-content-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-1 mb-3 d-block"></i>
                <p class="mb-0" id="deleteConfirmMessage">Are you sure you want to delete this user?</p>
                <small class="text-secondary">This action cannot be undone.</small>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-3">
                <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger-grad rounded-3 px-4" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toastNotification" class="toast-notification">
    <div class="d-flex align-items-center gap-3">
        <i class="bi fs-4" id="toastIcon"></i>
        <div class="flex-grow-1">
            <strong id="toastTitle"></strong>
            <p class="mb-0 small" id="toastMessage"></p>
        </div>
        <button type="button" class="btn-close btn-sm" onclick="hideToast()"></button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const CURRENCY = @json($currency);
    const EXPORT_DATA = { students: @json($exportStudents), profiles: @json($exportProfiles) };
    const POLL_MS = 10000;

    let currentDeleteType = null, currentDeleteId = null;
    let visitorChart = null;
    let baseStats = @json($registrationStats);
    let suspendProfileId = null, unsuspendProfileId = null;
    let pollTimer = null;

    const csrf = () => document.querySelector('meta[name="csrf-token"]').content;
    const money = v => CURRENCY + ' ' + Number(v || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
    function escapeHtml(t) { if (t === null || t === undefined) return ''; const d = document.createElement('div'); d.textContent = String(t); return d.innerHTML; }
    function modal(id) { return bootstrap.Modal.getOrCreateInstance(document.getElementById(id)); }

    async function api(url, method = 'GET', body = null) {
        const res = await fetch(url, {
            method,
            headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : null,
            credentials: 'same-origin'
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        return { ok: res.ok, status: res.status, data };
    }

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('mobileOverlay').classList.toggle('active');
    }

    /* ---------- tabs (remember tab after reload) ---------- */
    function showSection(section) {
        document.querySelectorAll('.section-tab').forEach(t => t.classList.toggle('active', t.dataset.section === section));
        document.getElementById('studentsSection').style.display = section === 'students' ? 'block' : 'none';
        document.getElementById('tutorsSection').style.display = section === 'tutors' ? 'block' : 'none';
        sessionStorage.setItem('um_tab', section);
    }
    document.querySelectorAll('.section-tab').forEach(tab => tab.addEventListener('click', () => showSection(tab.dataset.section)));

    function toggleTutorProfiles(tutorId, forceOpen = false) {
        const div = document.getElementById('tutorProfiles' + tutorId);
        const icon = document.getElementById('toggleIcon' + tutorId);
        if (!div) return;
        const open = forceOpen || div.style.display === 'none';
        div.style.display = open ? 'block' : 'none';
        if (icon) icon.className = 'bi ' + (open ? 'bi-chevron-up' : 'bi-chevron-down') + ' me-1';
        const set = new Set(JSON.parse(sessionStorage.getItem('um_open') || '[]'));
        open ? set.add(tutorId) : set.delete(tutorId);
        sessionStorage.setItem('um_open', JSON.stringify([...set]));
    }

    /* ---------- search ---------- */
    document.getElementById('studentSearch')?.addEventListener('keyup', e => {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('#studentsTableBody .student-row').forEach(r => r.style.display = r.textContent.toLowerCase().includes(term) ? '' : 'none');
    });
    document.getElementById('tutorSearch')?.addEventListener('keyup', e => {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('.tutor-card').forEach(c => c.style.display = (c.dataset.search || '').includes(term) ? '' : 'none');
    });

    /* ---------- toast ---------- */
    function showToast(title, message, ok = true) {
        const t = document.getElementById('toastNotification');
        t.classList.remove('toast-success', 'toast-error');
        t.classList.add(ok ? 'toast-success' : 'toast-error');
        document.getElementById('toastIcon').className = 'bi ' + (ok ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger') + ' fs-4';
        document.getElementById('toastTitle').textContent = title;
        document.getElementById('toastMessage').textContent = message;
        t.classList.add('show');
        setTimeout(hideToast, 4500);
    }
    function hideToast() { document.getElementById('toastNotification').classList.remove('show'); }

    /* ---------- shared render helpers ---------- */
    const stBadge = s => `<span class="badge-soft badge-st-${escapeHtml(s)}">${escapeHtml(s ? s.charAt(0).toUpperCase() + s.slice(1) : '-')}</span>`;
    const box = (label, val) => `<div class="col-6 col-md-3"><div class="detail-box"><div class="lbl">${label}</div><div class="val">${val}</div></div></div>`;
    const kv = (label, val) => val ? `<div class="mb-2"><span class="text-secondary small">${label}</span><div class="fw-semibold">${escapeHtml(val)}</div></div>` : '';

    /* ---------- STUDENT details ---------- */
    async function openStudent(id) {
        const body = document.getElementById('studentModalBody');
        body.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-danger"></div></div>';
        modal('studentModal').show();
        const { ok, data } = await api(`/admin/users/student/${id}/details`);
        if (!ok || !data.success) { body.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.message || 'Could not load student details')}</div>`; return; }
        const s = data.student, st = data.stats;
        const interests = (s.interests || []).map(i => `<span class="badge-soft me-1">${escapeHtml(i)}</span>`).join('') || '<span class="text-secondary small">Not set</span>';
        const rows = (data.bookings || []).map(b => `<tr>
            <td>#${b.id}</td><td><div class="fw-semibold">${escapeHtml(b.tutor)}</div><div class="text-secondary">${escapeHtml(b.tutor_name || '')}</div></td>
            <td>${escapeHtml(b.start)} - ${escapeHtml(b.end)}</td><td>${stBadge(b.status)}</td><td>${escapeHtml(b.payment || '-')}</td><td>${money(b.amount)}</td></tr>`).join('')
            || '<tr><td colspan="6" class="text-center text-secondary py-3">No bookings yet</td></tr>';
        body.innerHTML = `
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="avatar avatar-student" style="width:64px;height:64px;font-size:1.5rem;"><span>${escapeHtml(s.name.substring(0, 2))}</span></div>
                <div>
                    <h4 class="fw-bold mb-0">${escapeHtml(s.name)}</h4>
                    <div class="text-secondary">${escapeHtml(s.email)}</div>
                    <span class="${s.verified ? 'badge-available' : 'badge-scheduled'} mt-1 d-inline-block">${s.verified ? 'Email verified' : 'Email not verified'}</span>
                </div>
            </div>
            <div class="row g-3 mb-4">
                ${box('Student ID', '#' + s.id)}
                ${box('Total bookings', st.total_bookings)}
                ${box('Active classes', st.active)}
                ${box('Total paid', money(st.total_spent))}
                ${box('Requested', st.requested)}
                ${box('Completed', st.completed)}
                ${box('Cancelled / rejected', st.cancelled)}
                ${box('Profile complete', s.profile_completeness + '%')}
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6"><div class="detail-box">
                    <h6 class="fw-bold mb-3">Learning profile</h6>
                    ${kv('Academic level', s.academic_level)}${kv('Learning goal', s.learning_goal)}${kv('Goal details', s.goal_details)}
                    ${kv('Preferred language', s.preferred_language)}${kv('Max budget / hour', s.budget_max ? money(s.budget_max) : null)}${kv('Learning style', s.learning_style)}
                    <div class="mb-1"><span class="text-secondary small">Interests</span><div>${interests}</div></div>
                    ${kv('Career details', s.career_details)}
                    ${kv('Joined', s.joined)}
                </div></div>
                <div class="col-md-6"><div class="detail-box">
                    <h6 class="fw-bold mb-3">Account</h6>
                    ${kv('Email', s.email)}${kv('Member since', s.joined)}
                </div></div>
            </div>
            <h6 class="fw-bold mb-2">Booking history</h6>
            <div class="table-responsive"><table class="mini-table"><thead><tr><th>ID</th><th>Tutor profile</th><th>Dates</th><th>Status</th><th>Payment</th><th>Amount</th></tr></thead><tbody>${rows}</tbody></table></div>`;
    }

    /* ---------- TUTOR PROFILE details ---------- */
    async function openProfile(id) {
        const body = document.getElementById('profileModalBody');
        const footer = document.getElementById('profileModalFooter');
        body.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-danger"></div></div>';
        footer.innerHTML = '<button type="button" class="btn btn-outline-red rounded-3 px-4" data-bs-dismiss="modal">Close</button>';
        modal('profileModal').show();
        const { ok, data } = await api(`/admin/users/tutor-profile/${id}/details`);
        if (!ok || !data.success) { body.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.message || 'Could not load profile details')}</div>`; return; }
        const p = data.profile, st = data.stats, cb = data.current_booking, sp = data.suspension;

        const topics = (p.teaching_topics || []).map(t => `<span class="badge-soft me-1 mb-1 d-inline-block">${escapeHtml(t)}</span>`).join('') || '<span class="text-secondary small">Not set</span>';
        const bookedBox = cb
            ? `<div class="detail-box" style="border-color:#fecaca;background:#fff7f7;">
                   <span class="badge-booked"><i class="bi bi-bookmark-check-fill me-1"></i> Currently booked</span>
                   <div class="mt-2"><i class="bi bi-person"></i> <strong>${escapeHtml(cb.student_name)}</strong> <span class="text-secondary small">${escapeHtml(cb.student_email || '')}</span></div>
                   <div class="small text-secondary"><i class="bi bi-calendar-range"></i> ${escapeHtml(cb.start_date)} &rarr; <strong>${escapeHtml(cb.end_date)}</strong></div>
                   ${cb.topic ? `<div class="small text-secondary">Topic: ${escapeHtml(cb.topic)}</div>` : ''}
               </div>`
            : `<div class="detail-box"><span class="badge-available"><i class="bi bi-check-circle-fill me-1"></i> Available</span><div class="small text-secondary mt-2">Not booked at the moment</div></div>`;

        let susBox = '';
        if (sp.state === 'suspended') {
            susBox = `<div class="detail-box" style="border-color:#fecaca;background:#fef2f2;"><span class="badge-suspended"><i class="bi bi-slash-circle-fill me-1"></i> Suspended</span>
                <div class="small mt-2"><strong>Period:</strong> ${escapeHtml(sp.duration)}</div>
                <div class="small"><strong>Since:</strong> ${escapeHtml(sp.since)}${sp.until ? ' &middot; <strong>Until:</strong> ' + escapeHtml(sp.until) : ''}</div>
                <div class="small"><strong>Reason:</strong> ${escapeHtml(sp.reason)}</div></div>`;
        } else if (sp.state === 'scheduled') {
            susBox = `<div class="detail-box" style="border-color:#fde68a;background:#fffbeb;"><span class="badge-scheduled"><i class="bi bi-clock-history me-1"></i> Suspension scheduled</span>
                <div class="small mt-2">Starts after the booking ends: <strong>${escapeHtml(sp.scheduled_from)}</strong></div>
                <div class="small"><strong>Period:</strong> ${sp.scheduled_type === 'permanent' ? 'Permanent' : escapeHtml(sp.scheduled_days) + ' day(s)'}</div>
                <div class="small"><strong>Reason:</strong> ${escapeHtml(sp.scheduled_reason)}</div></div>`;
        } else {
            susBox = `<div class="detail-box"><span class="badge-available">Not suspended</span><div class="small text-secondary mt-2">Profile is visible to students.</div></div>`;
        }

        const rows = (data.bookings || []).map(b => `<tr>
            <td>#${b.id}</td><td>${escapeHtml(b.student)}</td><td>${escapeHtml(b.topic || '')}</td>
            <td>${escapeHtml(b.start)} - ${escapeHtml(b.end)}</td><td>${stBadge(b.status)}</td><td>${escapeHtml(b.payment || '-')}</td><td>${money(b.amount)}</td></tr>`).join('')
            || '<tr><td colspan="7" class="text-center text-secondary py-3">This profile has never been booked</td></tr>';

        body.innerHTML = `
            <div class="d-flex align-items-center gap-3 mb-3">
                ${p.picture ? `<img src="${escapeHtml(p.picture)}" style="width:64px;height:64px;border-radius:16px;object-fit:cover;" onerror="this.style.display='none'">` : `<div class="avatar avatar-tutor" style="width:64px;height:64px;font-size:1.5rem;"><span>${escapeHtml((p.profile_name || 'T').substring(0, 2))}</span></div>`}
                <div>
                    <h4 class="fw-bold mb-0">${escapeHtml(p.profile_name)}</h4>
                    <div class="text-secondary">${escapeHtml(p.subject_category || '')}${p.specialization ? ' &middot; ' + escapeHtml(p.specialization) : ''}</div>
                    <div class="small">Tutor: <strong>${escapeHtml(p.tutor_name || '-')}</strong> <span class="text-secondary">${escapeHtml(p.tutor_email || '')}</span> ${stBadge(p.status)}</div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                ${box('Times booked', st.times_booked)}
                ${box('Overall income (tutor share)', money(st.income))}
                ${box('Gross paid by students', money(st.gross))}
                ${box('Platform commission', money(st.commission))}
                ${box('Completed classes', st.completed)}
                ${box('Unique students', st.unique_students)}
                ${box('Pending requests', st.requests)}
                ${box('Rating', st.reviews_count ? st.avg_rating + ' / 5 (' + st.reviews_count + ')' : 'No reviews')}
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">${bookedBox}</div>
                <div class="col-md-6">${susBox}</div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6"><div class="detail-box">
                    <h6 class="fw-bold mb-3">Profile information</h6>
                    ${kv('Qualification', p.qualification)}${kv('Experience', p.experience_years + ' years')}${kv('Hourly rate', money(p.hourly_rate))}
                    ${kv('Language', p.language)}${kv('Daily class time', p.class_time)}${kv('Created', p.created)}${kv('Approved on', p.approved)}
                    ${p.cv ? `<a href="${escapeHtml(p.cv)}" target="_blank" class="btn btn-sm btn-outline-red rounded-3 mt-1"><i class="bi bi-file-earmark-text me-1"></i>Open CV</a>` : ''}
                </div></div>
                <div class="col-md-6"><div class="detail-box">
                    <h6 class="fw-bold mb-3">About &amp; topics</h6>
                    <p class="small mb-2">${escapeHtml(p.description || 'No description')}</p>
                    <div>${topics}</div>
                </div></div>
            </div>

            <h6 class="fw-bold mb-2">Booking history (${(data.bookings || []).length})</h6>
            <div class="table-responsive"><table class="mini-table"><thead><tr><th>ID</th><th>Student</th><th>Topic</th><th>Dates</th><th>Status</th><th>Payment</th><th>Amount</th></tr></thead><tbody>${rows}</tbody></table></div>`;

        const name = p.profile_name || 'this profile';
        footer.innerHTML = `<button type="button" class="btn btn-outline-red rounded-3 px-4" data-bs-dismiss="modal">Close</button>` +
            (sp.state === 'active'
                ? `<button type="button" class="btn btn-danger-grad rounded-3 px-4" id="pmSuspend"><i class="bi bi-slash-circle me-1"></i> Suspend</button>`
                : sp.state === 'scheduled'
                    ? `<button type="button" class="btn btn-outline-secondary rounded-3 px-4" id="pmUnsus">Cancel scheduled suspension</button>`
                    : `<button type="button" class="btn btn-primary-grad rounded-3 px-4" id="pmUnsus"><i class="bi bi-arrow-counterclockwise me-1"></i> Unsuspend</button>`);
        document.getElementById('pmSuspend')?.addEventListener('click', () => { modal('profileModal').hide(); openSuspend(p.id, name); });
        document.getElementById('pmUnsus')?.addEventListener('click', () => { modal('profileModal').hide(); confirmUnsuspend(p.id, name, sp.state); });
    }

    /* ---------- SUSPEND flow ---------- */
    function setDays(n) { document.getElementById('suspendDays').value = n; }
    document.querySelectorAll('input[name="suspendType"]').forEach(r => r.addEventListener('change', syncSuspendType));
    function syncSuspendType() {
        const t = document.querySelector('input[name="suspendType"]:checked').value;
        document.getElementById('suspendDaysWrap').style.display = t === 'temporary' ? 'block' : 'none';
    }

    function openSuspend(id, name) {
        suspendProfileId = id;
        document.getElementById('suspendProfileName').textContent = name;
        document.getElementById('typeTemp').checked = true;
        document.getElementById('suspendDays').value = 7;
        document.getElementById('suspendReason').value = '';
        document.getElementById('suspendError').style.display = 'none';
        syncSuspendType();
        modal('suspendModal').show();
    }

    function suspendPayload(afterBooking) {
        const type = document.querySelector('input[name="suspendType"]:checked').value;
        return {
            type,
            days: type === 'temporary' ? parseInt(document.getElementById('suspendDays').value, 10) : null,
            reason: document.getElementById('suspendReason').value.trim(),
            schedule_after_booking: afterBooking ? 1 : 0
        };
    }

    async function submitSuspend(afterBooking) {
        const payload = suspendPayload(afterBooking);
        const err = document.getElementById('suspendError');
        err.style.display = 'none';

        if (payload.reason.length < 5) { err.textContent = 'Please write a reason (at least 5 characters).'; err.style.display = 'block'; return; }
        if (payload.type === 'temporary' && (!payload.days || payload.days < 1 || payload.days > 365)) { err.textContent = 'Days must be between 1 and 365.'; err.style.display = 'block'; return; }

        const btn = document.getElementById(afterBooking ? 'bookedConfirmBtn' : 'suspendSubmitBtn');
        const original = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Please wait...';

        try {
            const { ok, status, data } = await api(`/admin/users/tutor-profile/${suspendProfileId}/suspend`, 'POST', payload);

            if (status === 409 && data.needs_confirmation) {          // profile booked -> popup
                const b = data.booking;
                document.getElementById('bookedStudent').textContent = b.student_name;
                document.getElementById('bookedStudentEmail').textContent = b.student_email || '';
                document.getElementById('bookedStart').textContent = b.start_date;
                document.getElementById('bookedEnd').textContent = b.end_date;
                document.getElementById('bookedFrom').textContent = b.suspend_from;
                modal('suspendModal').hide();
                modal('bookedModal').show();
            } else if (ok && data.success) {
                modal('suspendModal').hide(); modal('bookedModal').hide();
                showToast('Done', data.message, true);
                reloadSoon();
            } else {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Could not suspend this profile');
                if (afterBooking) { showToast('Error', msg, false); } else { err.textContent = msg; err.style.display = 'block'; }
            }
        } catch (e) {
            showToast('Error', 'Network error. Please try again.', false);
        } finally {
            btn.disabled = false; btn.innerHTML = original;
        }
    }

    function confirmUnsuspend(id, name, state) {
        unsuspendProfileId = id;
        const scheduled = state === 'scheduled';
        document.getElementById('unsuspendTitle').textContent = scheduled ? 'Cancel scheduled suspension' : 'Unsuspend profile';
        document.getElementById('unsuspendMessage').innerHTML = scheduled
            ? `Cancel the scheduled suspension of <strong>${escapeHtml(name)}</strong>?`
            : `Unsuspend <strong>${escapeHtml(name)}</strong>? It will be visible to students again and the tutor will get an email.`;
        modal('unsuspendModal').show();
    }
    async function submitUnsuspend() {
        const btn = document.getElementById('unsuspendBtn');
        const original = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const { ok, data } = await api(`/admin/users/tutor-profile/${unsuspendProfileId}/unsuspend`, 'POST');
            if (ok && data.success) { modal('unsuspendModal').hide(); showToast('Done', data.message, true); reloadSoon(); }
            else showToast('Error', data.message || 'Could not unsuspend', false);
        } catch (e) { showToast('Error', 'Network error. Please try again.', false); }
        finally { btn.disabled = false; btn.innerHTML = original; }
    }
    function reloadSoon() { setTimeout(() => location.reload(), 1100); }

    /* ---------- DELETE ---------- */
    function confirmDeleteStudent(id, name) {
        currentDeleteType = 'student'; currentDeleteId = id;
        document.getElementById('deleteConfirmMessage').innerHTML = `Are you sure you want to delete student <strong>${escapeHtml(name)}</strong>?`;
        modal('deleteConfirmModal').show();
    }
    function confirmDeleteTutor(id, name) {
        currentDeleteType = 'tutor'; currentDeleteId = id;
        document.getElementById('deleteConfirmMessage').innerHTML = `Are you sure you want to delete tutor <strong>${escapeHtml(name)}</strong>?<br><small>This will also remove all their tutor profiles.</small>`;
        modal('deleteConfirmModal').show();
    }
    document.getElementById('confirmDeleteBtn').addEventListener('click', async function () {
        if (!currentDeleteId || !currentDeleteType) return;
        const btn = this, original = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Deleting...'; btn.disabled = true;
        try {
            const { ok, data } = await api(`/admin/users/${currentDeleteType}/${currentDeleteId}`, 'DELETE');
            if (ok && data.success) {
                showToast('Success', data.message, true);
                const sel = currentDeleteType === 'student' ? `.student-row[data-student-id="${currentDeleteId}"]` : `.tutor-card[data-tutor-id="${currentDeleteId}"]`;
                document.querySelector(sel)?.remove();
                const badge = document.querySelector(`.section-tab[data-section="${currentDeleteType === 'student' ? 'students' : 'tutors'}"] .badge-count`);
                if (badge) badge.textContent = Math.max(0, parseInt(badge.textContent) - 1);
                modal('deleteConfirmModal').hide();
                await pollLive();            // cards + chart foran update
                baseStats = lastStats || baseStats;
                document.getElementById('refreshBanner').classList.remove('show');
            } else showToast('Error', data.message || 'Failed to delete user', false);
        } catch (e) { showToast('Error', 'An error occurred while deleting the user', false); }
        finally { btn.innerHTML = original; btn.disabled = false; currentDeleteId = null; currentDeleteType = null; }
    });

    /* ---------- EXPORT (CSV) ---------- */
    function exportCsv(kind) {
        const rows = EXPORT_DATA[kind] || [];
        if (!rows.length) { showToast('Nothing to export', 'There are no rows yet.', false); return; }
        const cols = Object.keys(rows[0]);
        const esc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const csv = [cols.map(esc).join(',')].concat(rows.map(r => cols.map(c => esc(r[c])).join(','))).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' }));
        a.download = `mentorai-${kind}-${new Date().toISOString().slice(0, 10)}.csv`;
        a.click(); URL.revokeObjectURL(a.href);
    }

    /* ---------- LIVE CHART + STAT CARDS (real data, polls every 10s) ---------- */
    let lastStats = null;
    const activePeriod = () => document.querySelector('.time-period-btn.active').dataset.period;

    function initChart() {
        visitorChart = new Chart(document.getElementById('visitorChart').getContext('2d'), {
            type: 'line',
            data: { labels: [], datasets: [
                { label: 'Students joined', data: [], borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.08)', tension: .4, fill: true, pointBackgroundColor: '#10b981', pointBorderColor: '#fff', pointRadius: 5, pointHoverRadius: 7, borderWidth: 2 },
                { label: 'Tutors joined', data: [], borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,.08)', tension: .4, fill: true, pointBackgroundColor: '#f59e0b', pointBorderColor: '#fff', pointRadius: 5, pointHoverRadius: 7, borderWidth: 2 }
            ] },
            options: {
                responsive: true, maintainAspectRatio: true,
                animation: { duration: 400 },
                plugins: { legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 10 } }, tooltip: { mode: 'index', intersect: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#e2e8f0' }, title: { display: true, text: 'New registrations', color: '#64748b' } },
                    x: { grid: { display: false }, title: { display: true, text: 'Period', color: '#64748b' } }
                }
            }
        });
    }

    function applyStats(stats) {
        lastStats = stats;
        document.querySelectorAll('[data-stat]').forEach(el => {
            const v = stats[el.dataset.stat];
            if (v === undefined) return;
            const text = Number(v).toLocaleString();
            if (el.textContent.trim() !== text) { el.textContent = text; el.classList.add('flash'); setTimeout(() => el.classList.remove('flash'), 900); }
        });
        document.getElementById('liveTime').textContent = stats.server_time || '';
        // list data (students/tutors/bookings/suspensions) badal gaya? to refresh banner
        const changed = ['total_students', 'total_tutors', 'total_profiles', 'booked_profiles', 'suspended_profiles']
            .some(k => stats[k] !== undefined && baseStats[k] !== undefined && stats[k] !== baseStats[k]);
        document.getElementById('refreshBanner').classList.toggle('show', changed);
    }

    async function pollLive() {
        try {
            const { ok, data } = await api(`/admin/users/chart-data?period=${activePeriod()}`);
            if (!ok || !data.success) throw new Error('bad response');
            if (visitorChart) {
                visitorChart.data.labels = data.labels;
                visitorChart.data.datasets[0].data = data.students;
                visitorChart.data.datasets[1].data = data.tutors;
                visitorChart.update();
            }
            if (data.totals) {
                document.getElementById('periodStudents').textContent = data.totals.students;
                document.getElementById('periodTutors').textContent = data.totals.tutors;
            }
            applyStats(data.stats);
            document.getElementById('liveDot').classList.remove('off');
            document.getElementById('liveText').textContent = 'Live';
        } catch (e) {
            document.getElementById('liveDot').classList.add('off');
            document.getElementById('liveText').textContent = 'Reconnecting';
        }
    }

    function startPolling() { stopPolling(); pollTimer = setInterval(pollLive, POLL_MS); }
    function stopPolling() { if (pollTimer) clearInterval(pollTimer); pollTimer = null; }
    document.addEventListener('visibilitychange', () => { if (document.hidden) stopPolling(); else { pollLive(); startPolling(); } });

    document.querySelectorAll('.time-period-btn').forEach(btn => btn.addEventListener('click', function () {
        document.querySelectorAll('.time-period-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        pollLive();
    }));

    document.addEventListener('DOMContentLoaded', function () {
        // purani tab / khuli hui tutor cards wapas
        showSection(sessionStorage.getItem('um_tab') || 'students');
        JSON.parse(sessionStorage.getItem('um_open') || '[]').forEach(id => toggleTutorProfiles(id, true));
        initChart();
        pollLive();
        startPolling();
    });
</script>
</body>
</html>
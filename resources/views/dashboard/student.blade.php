<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Student Dashboard</title>
    
    <!-- Bootstrap 5 + Icons + Fonts -->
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
            overflow-x: hidden;
        }
        
        /* Dashboard Wrapper */
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar - exactly from findTutors.blade.php */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%);
            border-right: 1px solid rgba(255,255,255,0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: #1e293b;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 10px;
        }
        
        /* Sidebar Links - exact same styling */
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #cbd5e1;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            font-size: 0.95rem;
        }
        
        .sidebar .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            transition: width 0.3s;
            opacity: 0.1;
            z-index: -1;
        }
        
        .sidebar .nav-link:hover::before {
            width: 100%;
        }
        
        .sidebar .nav-link i {
            width: 28px;
            font-size: 1.2rem;
            color: #a78bfa;
        }
        
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: rgba(79, 70, 229, 0.15);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i {
            color: white;
        }
        
        .sidebar-brand {
            color: white !important;
            background: linear-gradient(135deg, #fff, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.25rem;
            font-weight: 800;
        }
        
        /* Profile sidebar card - matching findTutors */
        .profile-sidebar-card {
            background: rgba(255,255,255,0.05);
            border-radius: 24px;
        }
        
        .assistant-card-sidebar {
            background: rgba(79,70,229,0.12);
            border-radius: 20px;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }
        
        /* Mobile Responsive - same as findTutors */
        .mobile-top-bar {
            display: none;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            padding: 12px 20px;
            border-bottom: 1px solid rgba(79,70,229,0.1);
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                transition: transform 0.3s ease;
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
                top:0;left:0;width:100%;height:100%;
                background: rgba(0,0,0,0.5);
                backdrop-filter: blur(4px);
                z-index: 1040;
                display: none;
            }
            .overlay.active {
                display: block;
            }
        }
        
        /* Dashboard specific cards - preserved */
        .stat-card {
            background: white;
            border-radius: 20px;
            border: none;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            padding: 1.5rem;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 40px -12px rgba(79,70,229,0.2);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: #eef2ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #4f46e5;
        }
        
        .stat-label {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #8492a6;
        }
        
        .stat-value {
            font-size: 1.85rem;
            font-weight: 800;
            color: #1e2b48;
            line-height: 1.1;
        }
        
        .dash-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .dash-card-header {
            padding: 18px 22px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 14px;
        }
        
        .dash-card-header h6 {
            font-weight: 700;
            color: #1e2b48;
            margin: 0;
            font-size: 0.95rem;
        }
        
        .dash-card-body {
            padding: 18px 22px;
        }
        
        /* Session items */
        .session-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .session-item:last-child {
            border-bottom: none;
        }
        
        .session-date {
            background: #eef2ff;
            color: #4f46e5;
            border-radius: 12px;
            padding: 8px 12px;
            text-align: center;
            min-width: 54px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        
        .badge-status {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
        }
        
        .badge-approved { background: #dcfce7; color: #16a34a; }
        .badge-requested { background: #fef9c3; color: #ca8a04; }
        .badge-completed { background: #e0e7ff; color: #4f46e5; }
        .badge-rejected { background: #fee2e2; color: #dc2626; }
        .badge-cancelled { background: #f1f5f9; color: #64748b; }
        .badge-pending { background: #fef9c3; color: #ca8a04; }
        
        .spending-highlight {
            background: linear-gradient(135deg, #0f172a 0%, #0c1427 100%);
            border-radius: 24px;
            padding: 1.5rem;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
        }
        
        .empty-state i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
        }
        
        /* Chatbot FAB */
        .chatbot-fab {
            position: fixed;
            bottom: 28px;
            right: 28px;
            width: 54px;
            height: 54px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.4rem;
            cursor: pointer;
            z-index: 2000;
            box-shadow: 0 6px 20px rgba(79,70,229,0.45);
            border: none;
            transition: transform 0.2s;
        }
        
        .chatbot-fab:hover {
            transform: scale(1.08);
        }
        
        .chatbot-panel {
            position: fixed;
            bottom: 90px;
            right: 28px;
            width: 340px;
            height: 460px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.18);
            z-index: 1999;
            display: none;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #e8ecf4;
        }
        
        .chatbot-panel.open {
            display: flex;
        }
        
        .chatbot-head {
            background: #0f172a;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chatbot-head .avatar {
            width: 36px;
            height: 36px;
            background: #4f46e5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: white;
        }
        
        .chatbot-head h6 {
            color: white;
            margin: 0;
            font-size: 0.9rem;
            font-weight: 700;
        }
        
        .chatbot-head small {
            color: #94a3b8;
            font-size: 0.72rem;
        }
        
        .chatbot-messages {
            flex: 1;
            overflow-y: auto;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: #f8fafc;
        }
        
        .msg-bubble {
            max-width: 82%;
            padding: 9px 13px;
            border-radius: 14px;
            font-size: 0.83rem;
            line-height: 1.5;
        }
        
        .msg-bot {
            background: white;
            color: #1e2b48;
            border: 1px solid #e8ecf4;
            align-self: flex-start;
            border-bottom-left-radius: 4px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
        }
        
        .msg-user {
            background: #4f46e5;
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }
        
        .chatbot-input-area {
            padding: 10px 12px;
            background: white;
            border-top: 1px solid #eef2ff;
            display: flex;
            gap: 8px;
        }
        
        .chatbot-input-area input {
            flex: 1;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 0.82rem;
            outline: none;
            font-family: 'Inter', sans-serif;
        }
        
        .chatbot-input-area input:focus {
            border-color: #4f46e5;
        }
        
        .chatbot-input-area button {
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 0.82rem;
            cursor: pointer;
            font-weight: 600;
        }
        
        .quick-replies {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 4px;
        }
        
        .quick-reply-btn {
            background: #eef2ff;
            color: #4f46e5;
            border: 1px solid #c7d2fe;
            border-radius: 20px;
            padding: 4px 11px;
            font-size: 0.76rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.15s;
        }
        
        .quick-reply-btn:hover {
            background: #4f46e5;
            color: white;
        }
        
        .prog-bar {
            height: 7px;
            border-radius: 10px;
            background: #e2e8f0;
            overflow: hidden;
        }
        
        .prog-bar-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
        }
        
        /* Animation */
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
        
        .dashboard-item {
            animation: fadeInUp 0.5s ease-out forwards;
        }
        
        .table > :not(caption) > * > * {
            padding: 0.75rem 0.75rem;
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    <!-- SIDEBAR - EXACTLY FROM findTutors.blade.php -->
    @include('partials.sidebar-student')
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Mobile Top Bar - same as findTutors -->
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0 shadow-sm" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <div class="position-relative">
                    <i class="bi bi-bell fs-5 text-secondary"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">{{ $pendingBookings ?? 0 }}</span>
                </div>
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'Student') }}" class="rounded-circle" width="36" height="36">
            </div>
        </div>
        
        <!-- Desktop Top Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4 desktop-topbar">
            <div>
                <h4 class="fw-bold mb-0" style="color: #1e293b;">Dashboard</h4>
                <p class="text-muted mt-1 mb-0">Welcome back, <strong>{{ $user->name ?? 'Student' }}</strong>!</p>
            </div>
            <div class="d-flex gap-3 align-items-center">
                <span class="text-secondary small">{{ now()->format('l, d M Y') }}</span>
                <div class="position-relative">
                    <i class="bi bi-bell fs-5 text-secondary"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">{{ $pendingBookings ?? 0 }}</span>
                </div>
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'Student') }}" class="rounded-circle" width="40" height="40">
            </div>
        </div>
        
        <!-- STAT CARDS -->
        <div class="row g-4 mb-4 dashboard-item">
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Sessions Done</div>
                        <div class="stat-value">{{ $sessionsCompleted ?? 0 }}</div>
                        <div class="stat-sub text-success mt-1"><i class="bi bi-arrow-up-short"></i>+{{ $sessionsThisMonth ?? 0 }} this month</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Active Tutors</div>
                        <div class="stat-value">{{ $activeTutorsCount ?? 0 }}</div>
                        <div class="stat-sub text-secondary mt-1" style="font-size:0.72rem;">{{ $activeTutorSubjects ?? 'No active tutors' }}</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Total Spending</div>
                        <div class="stat-value">Rs.{{ number_format($totalSpending ?? 0, 0) }}</div>
                        <div class="stat-sub text-secondary mt-1">Completed sessions</div>
                    </div>
                    <div class="stat-icon" style="background:#fff7ed; color:#f97316;"><i class="bi bi-credit-card-2-front"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Pending Requests</div>
                        <div class="stat-value">{{ $pendingBookings ?? 0 }}</div>
                        <div class="stat-sub text-warning mt-1"><i class="bi bi-clock"></i> Awaiting approval</div>
                    </div>
                    <div class="stat-icon" style="background:#fef9c3; color:#ca8a04;"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>
        </div>
        
        <!-- CHART + UPCOMING SESSIONS -->
        <div class="row g-4 mb-4 dashboard-item">
            <div class="col-lg-7">
                <div class="dash-card h-100">
                    <div class="dash-card-header">
                        <h6><i class="bi bi-bar-chart-line me-2 text-primary"></i>Booking Activity (Last 6 Months)</h6>
                    </div>
                    <div class="dash-card-body">
                        <canvas id="bookingChart" style="max-height: 220px; width:100%;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="dash-card h-100">
                    <div class="dash-card-header">
                        <h6><i class="bi bi-calendar-event me-2 text-primary"></i>Upcoming Sessions</h6>
                        <a href="{{ route('Student_my-sessions') }}" class="small text-primary" style="text-decoration:none;">View all <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="dash-card-body">
                        @if(isset($upcomingSessions) && $upcomingSessions->count() > 0)
                            @foreach($upcomingSessions as $session)
                            <div class="session-item">
                                <div class="session-date">
                                    {{ \Carbon\Carbon::parse($session->start_date)->format('d') }}<br>
                                    {{ \Carbon\Carbon::parse($session->start_date)->format('M') }}
                                </div>
                                <div class="flex-grow-1" style="overflow:hidden;">
                                    <div style="font-weight:700; font-size:0.85rem; color:#1e2b48; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        {{ $session->topic ?: 'Session' }}
                                    </div>
                                    <small class="text-secondary">
                                        {{ $session->tutor->profile_name ?? 'Tutor' }}
                                        @if($session->tutor?->subject_category)
                                            · {{ $session->tutor->subject_category }}
                                        @endif
                                    </small>
                                </div>
                                <span class="badge-status badge-approved">Approved</span>
                            </div>
                            @endforeach
                        @else
                            <div class="empty-state">
                                <i class="bi bi-calendar-x"></i>
                                <div>No upcoming sessions</div>
                                <a href="{{ route('Student_find-tutors') }}" class="btn btn-sm mt-2" style="background:#eef2ff; color:#4f46e5; border-radius:20px; font-size:0.78rem;">Find a Tutor</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        
        <!-- NEXT SESSION HIGHLIGHT + RECENT HISTORY -->
        <div class="row g-4 mb-4 dashboard-item">
            <div class="col-lg-4">
                <div class="spending-highlight h-100">
                    <div style="position:relative; z-index:1;">
                        <div style="font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; color:#94a3b8; margin-bottom:6px;">Next Session</div>
                        @if(isset($nextSession) && $nextSession)
                            <div style="font-size:1.6rem; font-weight:800; line-height:1.1;">
                                {{ \Carbon\Carbon::parse($nextSession->start_date)->format('d M') }}
                            </div>
                            <div style="font-size:0.88rem; color:#ccd9f0; margin-top:6px;">
                                <strong style="color:white;">{{ $nextSession->topic ?: 'Session' }}</strong><br>
                                with {{ $nextSession->tutor->profile_name ?? 'Your Tutor' }}
                            </div>
                            <div style="margin-top:12px; font-size:0.78rem; color:#94a3b8;">
                                <i class="bi bi-calendar3 me-1"></i>
                                {{ \Carbon\Carbon::parse($nextSession->start_date)->format('l') }} →
                                {{ \Carbon\Carbon::parse($nextSession->end_date)->format('d M Y') }}
                            </div>
                        @else
                            <div style="font-size:1.1rem; color:#ccd9f0; margin-top:8px;">No upcoming sessions</div>
                            <a href="{{ route('Student_find-tutors') }}" class="btn btn-sm mt-3" style="background:#4f46e5; color:white; border-radius:20px; font-size:0.78rem; border:none;">Book a Session</a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="dash-card h-100">
                    <div class="dash-card-header">
                        <h6><i class="bi bi-clock-history me-2 text-primary"></i>Recent Bookings</h6>
                        <a href="{{ route('Student_my-sessions') }}" class="small text-primary" style="text-decoration:none;">See all <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="dash-card-body p-0">
                        @if(isset($recentBookings) && $recentBookings->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover mb-0" style="font-size:0.82rem;">
                                    <thead style="background:#f8fafc;">
                                        <tr style="color:#8492a6; font-weight:600; text-transform:uppercase; font-size:0.7rem;">
                                            <th class="ps-3 py-3">Tutor</th>
                                            <th class="py-3">Topic</th>
                                            <th class="py-3">Date</th>
                                            <th class="py-3">Amount</th>
                                            <th class="py-3 pe-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentBookings as $booking)
                                        <tr>
                                            <td class="ps-3 py-2 fw-600" style="font-weight:600; color:#1e2b48;">
                                                {{ $booking->tutor->profile_name ?? 'N/A' }}
                                            </td>
                                            <td class="py-2 text-secondary" style="max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                                {{ $booking->topic ?: '—' }}
                                            </td>
                                            <td class="py-2 text-secondary">
                                                {{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}
                                            </td>
                                            <td class="py-2 fw-semibold">
                                                @if($booking->total_amount)
                                                    Rs.{{ number_format($booking->total_amount, 0) }}
                                                @else —
                                                @endif
                                            </td>
                                            <td class="py-2 pe-3">
                                                <span class="badge-status badge-{{ $booking->status }}">
                                                    {{ ucfirst($booking->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="empty-state py-4">
                                <i class="bi bi-inbox"></i>
                                <div>No bookings yet. <a href="{{ route('Student_find-tutors') }}">Find a tutor!</a></div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center text-secondary pt-3 pb-2" style="font-size:0.78rem; border-top:1px solid #eef2ff; margin-top: 8px;">
            <i class="bi bi-shield-check me-1"></i>Secure payments · 24/7 Support · Global Tutors Network
        </div>
    </div>
</div>

<!-- Chatbot FAB -->
<button class="chatbot-fab" onclick="toggleChatbot()" id="chatFab" title="Chat with Support">
    <i class="bi bi-chat-dots-fill" id="chatFabIcon"></i>
</button>

<!-- Chatbot Panel -->
<div class="chatbot-panel" id="chatbotPanel">
    <div class="chatbot-head">
        <div class="avatar"><i class="bi bi-headset"></i></div>
        <div>
            <h6>MentorAI Support</h6>
            <small>Online · Replies instantly</small>
        </div>
        <button onclick="toggleChatbot()" style="background:none;border:none;color:#94a3b8;margin-left:auto;font-size:1.2rem;cursor:pointer;"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="chatbot-messages" id="chatMessages">
        <div class="msg-bubble msg-bot">
            👋 Hi <strong>{{ $user->name ?? 'there' }}</strong>! I'm MentorAI Support.<br>How can I help you today?
        </div>
        <div>
            <div class="quick-replies" id="quickReplies">
                <span class="quick-reply-btn" onclick="sendQuick('How do I book a session?')">Book a session</span>
                <span class="quick-reply-btn" onclick="sendQuick('How do I cancel a booking?')">Cancel booking</span>
                <span class="quick-reply-btn" onclick="sendQuick('How do payments work?')">Payments</span>
                <span class="quick-reply-btn" onclick="sendQuick('How to find a tutor?')">Find tutor</span>
            </div>
        </div>
    </div>
    <div class="chatbot-input-area">
        <input type="text" id="chatInput" placeholder="Type a message…" onkeydown="if(event.key==='Enter') sendMessage()">
        <button onclick="sendMessage()">Send</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar toggle - exactly from findTutors
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.getElementById('menuToggle');
    if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
        toggleSidebar();
    }
});

// Booking Activity Chart
const chartLabels = @json($chartLabels ?? []);
const chartData = @json($chartData ?? []);

if (document.getElementById('bookingChart')) {
    const ctx = document.getElementById('bookingChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Bookings',
                data: chartData,
                backgroundColor: function(ctx) {
                    const gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 220);
                    gradient.addColorStop(0, 'rgba(79,70,229,0.85)');
                    gradient.addColorStop(1, 'rgba(139,92,246,0.3)');
                    return gradient;
                },
                borderRadius: 10,
                barPercentage: 0.6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: '#0c1427', titleColor: '#f1f5f9', bodyColor: '#a78bfa', cornerRadius: 10 }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#eef2ff' },
                    ticks: { stepSize: 1, color: '#8492a6', font: { size: 11 } }
                },
                x: { grid: { display: false }, ticks: { color: '#8492a6', font: { size: 11 } } }
            }
        }
    });
}

// ============ Chatbot functionality (AI connected) ============
let isSending = false;

function toggleChatbot() {
    const panel = document.getElementById('chatbotPanel');
    const icon = document.getElementById('chatFabIcon');
    panel.classList.toggle('open');
    icon.className = panel.classList.contains('open') ? 'bi bi-x-lg' : 'bi bi-chat-dots-fill';
    if (panel.classList.contains('open')) {
        const msgs = document.getElementById('chatMessages');
        msgs.scrollTop = msgs.scrollHeight;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function formatBot(text) {
    let t = escapeHtml(text);
    t = t.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    t = t.replace(/\*(.*?)\*/g, '<em>$1</em>');
    t = t.replace(/\n/g, '<br>');
    return t;
}

function appendMsg(html, type) {
    const msgs = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = 'msg-bubble msg-' + type;
    div.innerHTML = html;
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
}

function appendTyping() {
    const msgs = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = 'msg-bubble msg-bot';
    div.id = 'typingIndicator';
    div.innerHTML = '<i class="bi bi-three-dots" style="letter-spacing:2px;"></i> typing…';
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
}

function removeTyping() {
    const el = document.getElementById('typingIndicator');
    if (el) el.remove();
}

function removeSuggestions() {
    document.querySelectorAll('.quick-replies').forEach(el => el.parentElement && el.remove());
}

function appendSuggestions(list) {
    if (!list || !list.length) return;
    const msgs = document.getElementById('chatMessages');
    const wrap = document.createElement('div');
    wrap.className = 'quick-replies';
    list.forEach(s => {
        const chip = document.createElement('span');
        chip.className = 'quick-reply-btn';
        chip.textContent = s;
        chip.addEventListener('click', () => sendQuick(s));
        wrap.appendChild(chip);
    });
    msgs.appendChild(wrap);
    msgs.scrollTop = msgs.scrollHeight;
}

async function sendToServer(text) {
    if (isSending) return;
    isSending = true;

    removeSuggestions();
    appendMsg(escapeHtml(text), 'user');
    appendTyping();

    try {
        const res = await fetch('/chatbot/message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ message: text })
        });
        const data = await res.json();
        removeTyping();

        if (data.success) {
            appendMsg(formatBot(data.response), 'bot');
            appendSuggestions(data.suggestions || []);
        } else {
            appendMsg(escapeHtml(data.response || 'Unable to connect. Please try again.'), 'bot');
        }
    } catch (err) {
        removeTyping();
        appendMsg('Connection error. Please check your network.', 'bot');
    } finally {
        isSending = false;
    }
}

function sendMessage() {
    const input = document.getElementById('chatInput');
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    sendToServer(text);
}

function sendQuick(text) {
    sendToServer(text);
}

// Purani chat history DB se load karo
document.addEventListener('DOMContentLoaded', async function () {
    try {
        const res = await fetch('/chatbot/history', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success && data.history && data.history.length) {
            removeSuggestions();
            data.history.forEach(h => {
                if (h.sender === 'user') appendMsg(escapeHtml(h.message), 'user');
                else appendMsg(formatBot(h.message), 'bot');
            });
        }
    } catch (e) { console.error('History load error:', e); }
});
</script>
</body>
</html>
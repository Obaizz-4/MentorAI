<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Bookings | MentorAI Tutor</title>
    
    <!-- Bootstrap 5 + Icons + Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
            overflow-x: hidden;
        }
        
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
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
        
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: #1e293b; }
        .sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 10px;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                transition: transform 0.3s ease;
                z-index: 1050;
            }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; }
            .mobile-top-bar {
                display: flex !important;
                align-items: center;
                justify-content: space-between;
                background: white;
                padding: 12px 20px;
                position: sticky;
                top: 0;
                z-index: 1020;
            }
            .overlay {
                position: fixed; top: 0; left: 0;
                width: 100%; height: 100%;
                background: rgba(0,0,0,0.5);
                backdrop-filter: blur(4px);
                z-index: 1040; display: none;
            }
            .overlay.active { display: block; }
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #cbd5e1;
            transition: all 0.3s;
        }
        .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: rgba(79,70,229,0.15);
            color: white;
        }
        .sidebar-brand {
            color: white !important;
            background: linear-gradient(135deg, #fff, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Stats Cards */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
            border: 1px solid rgba(79,70,229,0.1);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px -10px rgba(79,70,229,0.15);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Booking Cards */
        .booking-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 10px 25px -12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .booking-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 35px -12px rgba(79,70,229,0.15);
        }
        .booking-header { padding: 1rem 1.5rem; color: white; }
        .booking-header.active { background: linear-gradient(135deg, #10b981, #059669); }
        .booking-header.upcoming { background: linear-gradient(135deg, #4f46e5, #7c3aed); }
        .booking-header.completed { background: linear-gradient(135deg, #6c757d, #495057); }
        
        .badge-status { padding: 5px 12px; border-radius: 40px; font-size: 0.7rem; font-weight: 600; }
        .badge-active { background: #10b981; color: white; }
        .badge-upcoming { background: #f59e0b; color: white; }
        .badge-completed { background: #6c757d; color: white; }
        
        .btn-view {
            background: #f1f5f9; border: 1px solid #e2e8f0;
            color: #1e293b; font-weight: 500;
            border-radius: 40px; padding: 8px 20px; transition: all 0.3s;
        }
        .btn-view:hover { background: #4f46e5; border-color: #4f46e5; color: white; }
        
        .btn-cancel {
            background: #ef4444; border: none; color: white;
            font-weight: 600; border-radius: 40px; padding: 8px 20px; transition: all 0.3s;
        }
        .btn-cancel:hover {
            background: #dc2626; transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239,68,68,0.3);
        }
        
        .btn-complete {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none; color: white; font-weight: 600;
            border-radius: 40px; padding: 8px 20px; transition: all 0.3s;
        }
        .btn-complete:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16,185,129,0.3);
        }
        
        .btn-start-session {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border: none; color: white; font-weight: 600;
            border-radius: 40px; padding: 10px 24px; transition: all 0.3s;
            animation: pulse-blue 2s infinite;
        }
        .btn-start-session:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59,130,246,0.4);
        }
        
        @keyframes pulse-blue {
            0%   { box-shadow: 0 0 0 0 rgba(59,130,246,0.5); }
            70%  { box-shadow: 0 0 0 12px rgba(59,130,246,0); }
            100% { box-shadow: 0 0 0 0 rgba(59,130,246,0); }
        }
        
        /* =============================================
           CLASS TIMER STYLES
        ============================================= */
        .class-timer-wrapper {
            margin-top: 0.75rem;
            border-radius: 16px;
            overflow: hidden;
        }

        /* State: waiting for class */
        .class-timer-box {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 14px;
            border-left: 5px solid #4f46e5;
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
            transition: all 0.6s ease;
        }
        .class-timer-box.state-waiting {
            border-left-color: #4f46e5;
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
        }
        .class-timer-box.state-ongoing {
            border-left-color: #10b981;
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            animation: glow-green 2s ease-in-out infinite;
        }
        .class-timer-box.state-ended {
            border-left-color: #f97316;
            background: linear-gradient(135deg, #fff7ed, #ffedd5);
        }
        .class-timer-box.state-notime {
            border-left-color: #94a3b8;
            background: #f8fafc;
        }

        @keyframes glow-green {
            0%, 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0.2); }
            50%       { box-shadow: 0 0 16px 4px rgba(16,185,129,0.15); }
        }

        .class-timer-icon {
            font-size: 1.6rem;
            flex-shrink: 0;
            line-height: 1;
        }
        .class-timer-label {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            opacity: 0.7;
            margin-bottom: 2px;
        }
        .class-timer-value {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            font-variant-numeric: tabular-nums;
            line-height: 1;
        }
        .class-timer-sub {
            font-size: 0.75rem;
            opacity: 0.65;
            margin-top: 2px;
        }

        /* State colors */
        .state-waiting .class-timer-icon   { color: #4f46e5; }
        .state-waiting .class-timer-label  { color: #4338ca; }
        .state-waiting .class-timer-value  { color: #3730a3; }
        .state-waiting .class-timer-sub    { color: #6366f1; }

        .state-ongoing .class-timer-icon   { color: #059669; }
        .state-ongoing .class-timer-label  { color: #047857; }
        .state-ongoing .class-timer-value  { color: #065f46; }
        .state-ongoing .class-timer-sub    { color: #10b981; }

        .state-ended .class-timer-icon     { color: #f97316; }
        .state-ended .class-timer-label    { color: #ea580c; }
        .state-ended .class-timer-value    { color: #c2410c; }
        .state-ended .class-timer-sub      { color: #fb923c; }

        .state-notime .class-timer-icon    { color: #94a3b8; }
        .state-notime .class-timer-label   { color: #64748b; }
        .state-notime .class-timer-value   { color: #475569; font-size: 0.9rem; }

        /* Progress bar for class duration */
        .class-progress-bar {
            height: 5px;
            border-radius: 0 0 14px 14px;
            background: rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .class-progress-fill {
            height: 100%;
            border-radius: 0 0 14px 14px;
            transition: width 1s linear;
        }
        .state-waiting  .class-progress-fill { background: #6366f1; }
        .state-ongoing  .class-progress-fill { background: #10b981; }
        .state-ended    .class-progress-fill { background: #f97316; }

        /* =============================================
           REST OF EXISTING STYLES
        ============================================= */
        .countdown-timer {
            background: #f0f3ff;
            border-radius: 12px;
            padding: 8px 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            color: #4f46e5;
        }
        .countdown-timer.large { padding: 12px 20px; font-size: 1.1rem; }
        
        .days-left-badge {
            background: #eef2ff;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #4f46e5;
        }
        
        .section-tab {
            background: white;
            border-radius: 60px;
            padding: 4px;
            display: inline-flex;
            gap: 8px;
            margin-bottom: 24px;
        }
        .tab-btn {
            padding: 10px 24px; border-radius: 40px;
            border: none; background: transparent;
            font-weight: 600; transition: all 0.3s; cursor: pointer;
        }
        .tab-btn.active { background: linear-gradient(135deg, #4f46e5, #7c3aed); color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .empty-state {
            text-align: center; padding: 60px 20px;
            background: white; border-radius: 32px;
        }
        
        .loading {
            display: none; position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 9999; justify-content: center; align-items: center;
        }
        .loading.active { display: flex; }
        
        .spinner-custom {
            width: 60px; height: 60px;
            border: 4px solid rgba(255,255,255,0.2);
            border-top: 4px solid #4f46e5;
            border-right: 4px solid #7c3aed;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
        .custom-swal { border-radius: 28px !important; font-family: 'Inter', sans-serif !important; }
        
        .detail-modal .modal-content { border-radius: 28px; border: none; overflow: hidden; }
        .detail-modal .modal-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white; border: none; padding: 1.5rem;
        }
        .info-row { padding: 1rem 0; border-bottom: 1px solid #f1f5f9; }
        .info-label { font-weight: 600; color: #1e293b; margin-bottom: 0.5rem; }
        .info-value { color: #475569; }
        .progress-info { background: #f8fafc; border-radius: 16px; padding: 12px; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
     <!-- Sidebar -->
    @include('partials.sidebar-tutor')
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="mobile-top-bar" style="display: none;">
            <button class="btn btn-light border-0 shadow-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=4f46e5&color=fff&size=36" class="rounded-circle" width="36" height="36">
            </div>
        </div>
        
        <!-- Page Header -->
        <div class="mb-4">
            <h2 class="fw-bold mb-2">📅 My Bookings</h2>
            <p class="text-secondary">View and manage all your scheduled sessions</p>
        </div>
        
        <!-- Stats Section -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="bi bi-calendar-check text-primary fs-2 mb-2 d-block"></i>
                    <div class="stat-number">{{ $totalBookings }}</div>
                    <small class="text-secondary">Total Bookings</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="bi bi-play-circle-fill text-success fs-2 mb-2 d-block"></i>
                    <div class="stat-number">{{ $totalActive }}</div>
                    <small class="text-secondary">Active Sessions</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="bi bi-clock-history text-warning fs-2 mb-2 d-block"></i>
                    <div class="stat-number">{{ $totalUpcoming }}</div>
                    <small class="text-secondary">Upcoming</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="bi bi-trophy-fill text-primary fs-2 mb-2 d-block"></i>
                    <div class="stat-number">${{ number_format($totalEarnings, 2) }}</div>
                    <small class="text-secondary">Total Earnings</small>
                </div>
            </div>
        </div>
        
        <!-- Section Tabs -->
        <div class="section-tab">
            <button class="tab-btn active" onclick="showTab('active', event)">🟢 Active ({{ count($activeBookings) }})</button>
            <button class="tab-btn" onclick="showTab('upcoming', event)">⏰ Upcoming ({{ count($upcomingBookings) }})</button>
            <button class="tab-btn" onclick="showTab('completed', event)">✅ Completed ({{ count($completedBookings) }})</button>
            <button class="tab-btn" onclick="showTab('awaiting', event)">💳 Awaiting Payment ({{ $totalAwaiting ?? 0 }})</button>
        </div>
        
        <!-- ==========================================
             ACTIVE BOOKINGS TAB
        ========================================== -->
        <div id="active-tab" class="tab-content active">
            @if(count($activeBookings) > 0)
                @foreach($activeBookings as $booking)
                @php
                    $startDate = \Carbon\Carbon::parse($booking->start_date);
                    $endDate   = \Carbon\Carbon::parse($booking->end_date);
                    $today     = \Carbon\Carbon::today();
                    $totalDays = $booking->total_days;
                    $daysPassed = max(0, $today->diffInDays($startDate));
                    $daysLeft   = max(0, $totalDays - $daysPassed);
                    $progressPercent = $totalDays > 0 ? min(100, round(($daysPassed / $totalDays) * 100)) : 0;
                @endphp
                <div class="booking-card" id="booking-card-{{ $booking->id }}">
                    <div class="booking-header active">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <i class="bi bi-camera-video-fill me-2"></i>
                                <strong>Session #{{ $booking->id }}</strong>
                                <span class="badge-status badge-active ms-2">🟢 ACTIVE</span>
                            </div>
                            <span><i class="bi bi-calendar-range me-1"></i> {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Student Name</small>
                                        <strong><i class="bi bi-person-circle me-1"></i> {{ $booking->student->name }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Subject</small>
                                        <strong><i class="bi bi-book me-1"></i> {{ $booking->tutor->subject_category }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Topic</small>
                                        <strong>{{ $booking->topic }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Amount</small>
                                        <strong class="text-primary">${{ number_format($booking->total_amount, 2) }}</strong>
                                    </div>
                                </div>
                                
                                <!-- Booking Progress Section -->
                                <div class="mt-3 progress-info">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="days-left-badge">
                                            <i class="bi bi-calendar-week"></i> Total: {{ $totalDays }} days
                                        </span>
                                        <span class="days-left-badge">
                                            <i class="bi bi-hourglass-split"></i> Days Left: {{ $daysLeft }} days
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 8px; border-radius: 10px;">
                                        <div class="progress-bar bg-success" style="width: {{ $progressPercent }}%; border-radius: 10px;"></div>
                                    </div>
                                    <small class="text-secondary mt-1 d-block">{{ $progressPercent }}% completed</small>
                                </div>
                                
                                <!-- ==========================================
                                     CLASS TIMING LIVE COUNTDOWN
                                     - Shows time until class starts
                                     - When class is ongoing, shows remaining class time
                                     - When class ends, shows time until next class
                                ========================================== -->
                                <div class="class-timer-wrapper" id="class-timer-wrapper-{{ $booking->id }}">
                                    <!-- Timer box -->
                                    <div class="class-timer-box state-waiting" id="class-timer-box-{{ $booking->id }}">
                                        <div class="class-timer-icon" id="class-timer-icon-{{ $booking->id }}">⏳</div>
                                        <div style="flex: 1; min-width: 0;">
                                            <div class="class-timer-label" id="class-timer-label-{{ $booking->id }}">Loading class timing...</div>
                                            <div class="class-timer-value" id="class-timer-value-{{ $booking->id }}">--:--:--</div>
                                            <div class="class-timer-sub" id="class-timer-sub-{{ $booking->id }}">Fetching schedule...</div>
                                        </div>
                                    </div>
                                    <!-- Progress bar for class duration -->
                                    <div class="class-progress-bar" id="class-progress-bar-{{ $booking->id }}">
                                        <div class="class-progress-fill" id="class-progress-fill-{{ $booking->id }}" style="width: 0%;"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4 text-end mt-3 mt-md-0">
                                <div class="d-flex flex-column gap-2">
                                    <button class="btn-view" onclick="viewBookingDetail({{ $booking->id }})">
                                        <i class="bi bi-eye me-1"></i> View Details
                                    </button>
                                    <!-- Start Session button - hidden by default, shown by JS when class is ongoing -->
                                    <button class="btn-start-session"
                                            id="start-session-btn-{{ $booking->id }}"
                                            style="display: none;"
                                            onclick="startSession({{ $booking->id }})">
                                        <i class="bi bi-camera-video-fill me-1"></i> Start Session Now
                                    </button>
                                    <button class="btn-complete" onclick="completeBooking({{ $booking->id }})">
                                        <i class="bi bi-check2-circle me-1"></i> Mark as Completed
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="empty-state">
                    <i class="bi bi-calendar-x display-1 text-secondary mb-3 d-block"></i>
                    <h4 class="text-secondary mb-3">No Active Sessions</h4>
                    <p class="text-secondary">You don't have any active sessions at the moment.</p>
                </div>
            @endif
        </div>
        
        <!-- ==========================================
             UPCOMING BOOKINGS TAB
        ========================================== -->
        <div id="upcoming-tab" class="tab-content">
            @if(count($upcomingBookings) > 0)
                @foreach($upcomingBookings as $booking)
                @php
                    $startDate = \Carbon\Carbon::parse($booking->start_date);
                    $endDate   = \Carbon\Carbon::parse($booking->end_date);
                    $totalDays = $booking->total_days;
                @endphp
                <div class="booking-card" id="booking-card-{{ $booking->id }}">
                    <div class="booking-header upcoming">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <i class="bi bi-calendar-check me-2"></i>
                                <strong>Session #{{ $booking->id }}</strong>
                                <span class="badge-status badge-upcoming ms-2">⏰ UPCOMING</span>
                            </div>
                            <span><i class="bi bi-calendar-range me-1"></i> {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Student Name</small>
                                        <strong><i class="bi bi-person-circle me-1"></i> {{ $booking->student->name }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Subject</small>
                                        <strong><i class="bi bi-book me-1"></i> {{ $booking->tutor->subject_category }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Topic</small>
                                        <strong>{{ $booking->topic }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Amount</small>
                                        <strong class="text-primary">${{ number_format($booking->total_amount, 2) }}</strong>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <span class="days-left-badge">
                                        <i class="bi bi-calendar-week"></i> Total Duration: {{ $totalDays }} days
                                    </span>
                                    <span class="days-left-badge ms-2">
                                        <i class="bi bi-calendar-date"></i> {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}
                                    </span>
                                </div>
                                <div class="mt-3">
                                    <div class="countdown-timer" id="countdown-{{ $booking->id }}" data-start-ts="{{ \Carbon\Carbon::parse($booking->start_date)->startOfDay()->setTimeFromTimeString(optional($booking->tutor)->available_from ?? '00:00:00')->timestamp }}">
                                        <i class="bi bi-hourglass-split"></i>
                                        <span>Loading...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end mt-3 mt-md-0">
                                <div class="d-flex flex-column gap-2">
                                    <button class="btn-view" onclick="viewBookingDetail({{ $booking->id }})">
                                        <i class="bi bi-eye me-1"></i> View Details
                                    </button>
                                    <button class="btn-cancel" onclick="cancelBooking({{ $booking->id }})">
                                        <i class="bi bi-x-circle me-1"></i> Cancel Session
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="empty-state">
                    <i class="bi bi-calendar2-week display-1 text-secondary mb-3 d-block"></i>
                    <h4 class="text-secondary mb-3">No Upcoming Bookings</h4>
                    <p class="text-secondary">You don't have any upcoming sessions scheduled.</p>
                </div>
            @endif
        </div>
        
        <!-- ==========================================
             COMPLETED BOOKINGS TAB
        ========================================== -->
        <div id="completed-tab" class="tab-content">
            @if(count($completedBookings) > 0)
                @foreach($completedBookings as $booking)
                @php
                    $startDate = \Carbon\Carbon::parse($booking->start_date);
                    $endDate   = \Carbon\Carbon::parse($booking->end_date);
                @endphp
                <div class="booking-card" id="booking-card-{{ $booking->id }}">
                    <div class="booking-header completed">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <i class="bi bi-check2-circle me-2"></i>
                                <strong>Session #{{ $booking->id }}</strong>
                                <span class="badge-status badge-completed ms-2">✅ COMPLETED</span>
                            </div>
                            <span><i class="bi bi-calendar-range me-1"></i> {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="row">
                            <div class="col-md-9">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <small class="text-secondary d-block">Student Name</small>
                                        <strong>{{ $booking->student->name }}</strong>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-secondary d-block">Subject</small>
                                        <strong>{{ $booking->tutor->subject_category }}</strong>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-secondary d-block">Topic</small>
                                        <strong>{{ $booking->topic }}</strong>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span class="days-left-badge">
                                        <i class="bi bi-calendar-check"></i> Completed on {{ $endDate->format('M d, Y') }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-3 text-end mt-3 mt-md-0">
                                <button class="btn-view" onclick="viewBookingDetail({{ $booking->id }})">
                                    <i class="bi bi-eye me-1"></i> View Details
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="empty-state">
                    <i class="bi bi-check2-all display-1 text-secondary mb-3 d-block"></i>
                    <h4 class="text-secondary mb-3">No Completed Sessions</h4>
                    <p class="text-secondary">Your completed sessions will appear here.</p>
                </div>
            @endif
        </div>
        <!-- ==========================================
             AWAITING PAYMENT TAB (accepted, student has not paid yet)
        ========================================== -->
        <div id="awaiting-tab" class="tab-content">
            @php $feePct = \App\Models\PlatformSetting::commissionPercent(); @endphp
            @if(isset($awaitingBookings) && count($awaitingBookings) > 0)
                <div class="alert alert-warning rounded-4 small">
                    <i class="bi bi-hourglass-split"></i> You accepted these requests. The class is confirmed only after the student pays. If the student does not pay before the timer ends, the request is cancelled automatically and your schedule is released.
                </div>
                @foreach($awaitingBookings as $booking)
                <div class="booking-card" id="booking-card-{{ $booking->id }}">
                    <div class="booking-header upcoming" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <i class="bi bi-credit-card me-2"></i>
                                <strong>Booking #{{ $booking->id }}</strong>
                                <span class="badge-status badge-upcoming ms-2" style="background:rgba(255,255,255,.25);">💳 AWAITING PAYMENT</span>
                            </div>
                            <span><i class="bi bi-calendar-range me-1"></i> {{ \Carbon\Carbon::parse($booking->start_date)->format('M d, Y') }} - {{ \Carbon\Carbon::parse($booking->end_date)->format('M d, Y') }}</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="row g-3">
                                    <div class="col-md-6"><small class="text-secondary d-block">Student Name</small><strong><i class="bi bi-person-circle me-1"></i> {{ $booking->student->name }}</strong></div>
                                    <div class="col-md-6"><small class="text-secondary d-block">Subject</small><strong><i class="bi bi-book me-1"></i> {{ $booking->tutor->subject_category }}</strong></div>
                                    <div class="col-md-6"><small class="text-secondary d-block">Topic</small><strong>{{ $booking->topic }}</strong></div>
                                    <div class="col-md-6">
                                        <small class="text-secondary d-block">Booking amount</small>
                                        <strong class="text-primary">${{ number_format($booking->total_amount, 2) }}</strong>
                                        <small class="text-secondary d-block">You receive about ${{ number_format($booking->total_amount * (1 - $feePct / 100), 2) }} after the {{ rtrim(rtrim(number_format($feePct, 2), '0'), '.') }}% platform fee</small>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="countdown-timer pay-countdown" data-due-ts="{{ optional($booking->payment_due_at)->timestamp }}">
                                        <i class="bi bi-hourglass-split"></i> <span>Loading...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end mt-3 mt-md-0">
                                <div class="d-flex flex-column gap-2">
                                    <button class="btn-view" onclick="viewBookingDetail({{ $booking->id }})"><i class="bi bi-eye me-1"></i> View Details</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="empty-state">
                    <i class="bi bi-credit-card-2-front display-1 text-secondary mb-3 d-block"></i>
                    <h4 class="text-secondary mb-3">No Payments Pending</h4>
                    <p class="text-secondary">Requests you accept will wait here until the student pays.</p>
                </div>
            @endif
        </div>
    </div><!-- /.main-content -->
</div><!-- /.dashboard-wrapper -->

<!-- Loading Spinner -->
<div class="loading" id="loading">
    <div class="spinner-custom"></div>
</div>

<!-- Booking Detail Modal -->
<div class="modal fade detail-modal" id="bookingDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-info-circle me-2"></i>Session Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailContent"><!-- Dynamic content --></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ============================================================
//  GLOBALS
// ============================================================
let detailModal;
const allIntervals = [];           // Track all setInterval IDs for cleanup
const classTimingCache = {};       // Cache fetched timing per booking

// ---- SERVER CLOCK ----------------------------------------------------
// Sab timers SERVER ke time par chalte hain, laptop ke time par nahi.
// Laptop ka time/timezone ghalat bhi ho to koi farq nahi parta.
let SERVER_OFFSET_MS = ({{ now()->timestamp }} * 1000) - Date.now();
function serverNow() { return Date.now() + SERVER_OFFSET_MS; }

// ============================================================
//  INIT
// ============================================================
document.addEventListener('DOMContentLoaded', function () {
    detailModal = new bootstrap.Modal(document.getElementById('bookingDetailModal'));
    startUpcomingCountdowns();
    startAllClassTimers();
    startPayCountdowns();
});

// ============================================================
//  AWAITING PAYMENT - countdown (server clock)
// ============================================================
function startPayCountdowns() {
    function tick() {
        document.querySelectorAll('.pay-countdown').forEach(el => {
            const due = parseInt(el.getAttribute('data-due-ts'), 10) * 1000;
            const diff = due - serverNow();
            if (isNaN(diff)) return;
            if (diff <= 0) {
                el.innerHTML = '<i class="bi bi-x-circle"></i> <span>Payment time is over - request will be cancelled</span>';
                return;
            }
            el.innerHTML = '<i class="bi bi-hourglass-split"></i> <span>Student must pay within: ' + formatHMS(diff) + '</span>';
        });
    }
    tick();
    allIntervals.push(setInterval(tick, 1000));
}

// ============================================================
//  SIDEBAR / TAB HELPERS
// ============================================================
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('mobileOverlay').classList.toggle('active');
}

function showTab(tabName, event) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (event && event.target) event.target.classList.add('active');
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById(`${tabName}-tab`).classList.add('active');
}

function showLoading()  { document.getElementById('loading').classList.add('active'); }
function hideLoading()  { document.getElementById('loading').classList.remove('active'); }

// ============================================================
//  UPCOMING BOOKINGS — simple date countdown
// ============================================================
function startUpcomingCountdowns() {
    document.querySelectorAll('[id^="countdown-"]').forEach(el => {
        // data-start-ts = server ne banaya hua epoch (start date + tutor ka class start time)
        const ts = parseInt(el.getAttribute('data-start-ts'), 10);
        if (!ts) return;
        runSimpleCountdown(el, ts * 1000);
    });
}

function runSimpleCountdown(el, targetDate) {
    function tick() {
        const diff = targetDate - serverNow();
        if (diff <= 0) {
            el.innerHTML = '<i class="bi bi-play-circle-fill"></i> <span>Session started! 🎯</span>';
            return;
        }
        const d = Math.floor(diff / 86400000);
        const h = Math.floor((diff % 86400000) / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        let text = d > 0
            ? `📅 Starts in: ${d}d ${h}h ${m}m ${s}s`
            : h > 0
                ? `⏰ Starts in: ${h}h ${m}m ${s}s`
                : `⏰ Starts in: ${m}m ${s}s`;
        el.innerHTML = `<i class="bi bi-hourglass-split"></i> <span>${text}</span>`;
    }
    tick();
    const id = setInterval(tick, 1000);
    allIntervals.push(id);
}

// ============================================================
//  ACTIVE BOOKINGS — CLASS TIMING COUNTDOWN
//  Logic:
//    1. Fetch available_from / available_until from /tutor/class-timing/{id}
//    2. Every second:
//       a) now < fromTime  → "Class starts in HH:MM:SS"  (blue)  | hide Start btn
//       b) fromTime ≤ now ≤ untilTime → "Ends in HH:MM:SS"  (green) | SHOW Start btn
//       c) now > untilTime → "Next class in HH:MM:SS"  (orange) | hide Start btn
// ============================================================
function startAllClassTimers() {
    document.querySelectorAll('[id^="class-timer-box-"]').forEach(el => {
        const bookingId = el.id.replace('class-timer-box-', '');
        if (bookingId) loadAndStartClassTimer(parseInt(bookingId));
    });
}

function loadAndStartClassTimer(bookingId) {
    return fetch(`/tutor/class-timing/${bookingId}`, {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            setTimerState(bookingId, 'state-notime', '⚠️', 'Error', 'Could not load', 'Check timing settings', 0);
            return;
        }

        const d = data.data;

        // Server clock se sync (laptop clock ko ignore)
        if (d.server_now_ts) {
            SERVER_OFFSET_MS = d.server_now_ts * 1000 - Date.now();
        }

        if (!d.available_from || !d.available_until || !d.windows || !d.windows.length) {
            setTimerState(bookingId, 'state-notime', '📅', 'Class Schedule', 'Not set', 'Please set available hours in your profile', 0);
            return;
        }

        const firstLoad = !classTimingCache[bookingId];
        classTimingCache[bookingId] = d;

        // Interval sirf ek baar (refetch par cache update hota hai, naya interval nahi)
        if (firstLoad) {
            tickClassTimer(bookingId);
            allIntervals.push(setInterval(() => tickClassTimer(bookingId), 1000));
        }
    })
    .catch(() => {
        setTimerState(bookingId, 'state-notime', '⚠️', 'Network Error', 'Retry later', 'Could not fetch class timing', 0);
    });
}

/**
 * Core tick — har second, har active booking ke liye.
 * Windows server se epoch seconds me aati hain (timezone-independent),
 * "now" server clock se nikalta hai => laptop time ka koi asar nahi.
 */
function tickClassTimer(bookingId) {
    const d = classTimingCache[bookingId];
    if (!d) return;

    const now      = serverNow();
    const windows  = d.windows.map(w => ({ day: w.day, start: w.start * 1000, end: w.end * 1000 }));
    const startBtn = document.getElementById(`start-session-btn-${bookingId}`);
    const range    = `${d.from_label} — ${d.until_label}`;

    // A) Koi window abhi chal rahi hai?
    const live = windows.find(w => now >= w.start && now <= w.end);
    if (live) {
        const total    = live.end - live.start;
        const progress = Math.min(100, Math.round(((now - live.start) / total) * 100));
        setTimerState(bookingId, 'state-ongoing', '🟢', 'Class Ending In', formatHMS(live.end - now),
            `Session active · ${progress}% elapsed · Ends ${d.until_label}`, progress);
        if (startBtn) startBtn.style.display = 'block';
        return;
    }

    // B) Agli class kab hai?
    const next = windows.filter(w => w.start > now).sort((a, b) => a.start - b.start)[0];
    if (!next) {
        // Sab windows guzar gayin (page bohot der se khula hai) -> cache refresh
        if (!d._refreshing) {
            d._refreshing = true;
            loadAndStartClassTimer(bookingId).finally(() => { if (classTimingCache[bookingId]) classTimingCache[bookingId]._refreshing = false; });
        }
        return;
    }

    if (startBtn) startBtn.style.display = 'none';

    if (next.day === 0) {
        // Aaj ki class abhi shuru nahi hui
        setTimerState(bookingId, 'state-waiting', '⏰', 'Class Starts In', formatHMS(next.start - now),
            `Today at ${range}`, 0);
    } else {
        setTimerState(bookingId, 'state-ended', '📅', 'Next Class In', formatHMS(next.start - now),
            `Today's class is over · Next: ${d.from_label} — ${d.until_label}`, 100);
    }
}

/**
 * Updates all DOM elements for a booking's class timer.
 */
function setTimerState(bookingId, stateClass, icon, label, value, sub, progressPct) {
    const box      = document.getElementById(`class-timer-box-${bookingId}`);
    const iconEl   = document.getElementById(`class-timer-icon-${bookingId}`);
    const labelEl  = document.getElementById(`class-timer-label-${bookingId}`);
    const valueEl  = document.getElementById(`class-timer-value-${bookingId}`);
    const subEl    = document.getElementById(`class-timer-sub-${bookingId}`);
    const fillEl   = document.getElementById(`class-progress-fill-${bookingId}`);

    if (!box) return;

    // Remove all state classes, apply new one
    box.classList.remove('state-waiting', 'state-ongoing', 'state-ended', 'state-notime');
    box.classList.add(stateClass);

    if (iconEl)  iconEl.textContent  = icon;
    if (labelEl) labelEl.textContent = label;
    if (valueEl) valueEl.textContent = value;
    if (subEl)   subEl.textContent   = sub;
    if (fillEl)  fillEl.style.width  = progressPct + '%';
}

// ============================================================
//  UTILITY FUNCTIONS
// ============================================================

/** Parse "HH:MM:SS" time string into today's Date object */
function todayAt(timeStr) {
    const now = new Date();
    // Handle full datetime strings from DB (e.g. "2024-01-01 09:00:00" or "09:00:00")
    let timePart = timeStr;
    if (timeStr.includes('T')) {
        timePart = timeStr.split('T')[1].substring(0, 8);
    } else if (timeStr.includes(' ') && timeStr.length > 8) {
        timePart = timeStr.split(' ')[1].substring(0, 8);
    }
    const [h, m, s] = timePart.split(':').map(Number);
    return new Date(now.getFullYear(), now.getMonth(), now.getDate(), h || 0, m || 0, s || 0);
}

/** Format milliseconds to HH:MM:SS */
function formatHMS(ms) {
    if (ms <= 0) return '00:00:00';
    const total = Math.floor(ms / 1000);
    const h = Math.floor(total / 3600);
    const m = Math.floor((total % 3600) / 60);
    const s = total % 60;
    return [h, m, s].map(v => String(v).padStart(2, '0')).join(':');
}

/** Format Date to 12-hour time e.g. "5:00 PM" */
function formatTime12(date) {
    let h = date.getHours();
    const m = String(date.getMinutes()).padStart(2, '0');
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${h}:${m} ${ampm}`;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ============================================================
//  START SESSION (when button clicked)
//  Daily.co video room banata hai, student ko email bhejta hai
//  aur tutor ko video page par le jata hai.
// ============================================================
function startSession(bookingId) {
    Swal.fire({
        title: 'Start Session',
        html: `
            <div style="text-align: left;">
                <p>Ready to start your session?</p>
                <p class="text-info">📹 Make sure your camera and microphone are working.</p>
                <div class="alert alert-primary mt-2">
                    <i class="bi bi-info-circle"></i> The video room will open and your student will get an email that the class has started.
                </div>
            </div>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Start Session',
        cancelButtonText: 'Cancel',
        customClass: { popup: 'custom-swal' }
    }).then(result => {
        if (!result.isConfirmed) return;

        showLoading();
        fetch(`/tutor/video/start/${bookingId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            hideLoading();
            if (!data.success) {
                Swal.fire({
                    title: 'Cannot start session',
                    text: data.message || data.error || 'You cannot start the session right now.',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    customClass: { popup: 'custom-swal' }
                });
                return;
            }
            Swal.fire({
                title: 'Session Started!',
                text: data.notified
                    ? 'Your student has been notified by email. Opening the video room...'
                    : (data.already_live ? 'Re-opening the video room...' : 'Opening the video room... (email could not be sent, please tell your student to join).'),
                icon: 'success',
                timer: 1800,
                showConfirmButton: false,
                customClass: { popup: 'custom-swal' }
            }).then(() => { window.location.href = data.room_url; });
        })
        .catch(() => {
            hideLoading();
            Swal.fire({
                title: 'Error!',
                text: 'Could not start the session. Please check your internet and try again.',
                icon: 'error',
                customClass: { popup: 'custom-swal' }
            });
        });
    });
}

// ============================================================
//  VIEW BOOKING DETAIL (modal)
// ============================================================
function viewBookingDetail(bookingId) {
    showLoading();
    fetch(`/tutor/booking-detail/${bookingId}`, {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            displayBookingDetail(data);
            detailModal.show();
        } else {
            Swal.fire({ title: 'Error!', text: data.error || 'Failed to load details', icon: 'error', customClass: { popup: 'custom-swal' } });
        }
    })
    .catch(() => {
        hideLoading();
        Swal.fire({ title: 'Error!', text: 'An error occurred. Please try again.', icon: 'error', customClass: { popup: 'custom-swal' } });
    });
}

function displayBookingDetail(data) {
    const { booking, student, tutor_profile: tutorProfile, time_info: timeInfo, display } = data;
    const totalDays  = booking.total_days;
    // Sab dates/days server se aati hain (laptop ke timezone/date par depend nahi)
    const daysPassed = display.days_passed;
    const daysLeft   = display.days_left;

    document.getElementById('detailContent').innerHTML = `
        <div class="info-row">
            <div class="info-label"><i class="bi bi-person-circle me-2 text-primary"></i>Student Information</div>
            <div class="info-value">
                <p class="mb-1"><strong>Name:</strong> ${escapeHtml(student.name)}</p>
                <p class="mb-1"><strong>Email:</strong> ${escapeHtml(student.email)}</p>
                <p class="mb-0"><strong>Member Since:</strong> ${escapeHtml(display.member_since)}</p>
            </div>
        </div>
        <div class="info-row">
            <div class="info-label"><i class="bi bi-mortarboard me-2 text-primary"></i>Tutor Profile</div>
            <div class="info-value">
                <p class="mb-1"><strong>Profile:</strong> ${escapeHtml(tutorProfile.profile_name)}</p>
                <p class="mb-1"><strong>Subject:</strong> ${escapeHtml(tutorProfile.subject_category)}</p>
                <p class="mb-0"><strong>Hourly Rate:</strong> $${parseFloat(tutorProfile.hourly_rate || 0).toFixed(2)}</p>
            </div>
        </div>
        <div class="info-row">
            <div class="info-label"><i class="bi bi-calendar-range me-2 text-primary"></i>Session Details</div>
            <div class="info-value">
                <p class="mb-1"><strong>Start Date:</strong> ${escapeHtml(display.start_date)}</p>
                <p class="mb-1"><strong>End Date:</strong> ${escapeHtml(display.end_date)}</p>
                <p class="mb-1"><strong>Class Time:</strong> ${escapeHtml(display.class_time)}</p>
                <p class="mb-1"><strong>Duration:</strong> ${escapeHtml(booking.duration_display)}</p>
                <p class="mb-1"><strong>Total Days:</strong> ${totalDays} days</p>
                <p class="mb-1"><strong>Days Passed:</strong> ${daysPassed} days</p>
                <p class="mb-1"><strong>Days Remaining:</strong> ${daysLeft} days</p>
                <p class="mb-1"><strong>Topic:</strong> ${escapeHtml(booking.topic)}</p>
                <p class="mb-0"><strong>Total Amount:</strong> <span class="text-primary fw-bold">$${parseFloat(booking.total_amount).toFixed(2)}</span></p>
            </div>
        </div>
        <div class="info-row">
            <div class="info-label"><i class="bi bi-clock-history me-2 text-primary"></i>Session Status</div>
            <div class="info-value">
                <p class="mb-1"><strong>Status:</strong> <span class="badge ${getStatusBadgeClass(booking.status)}">${booking.status.toUpperCase()}</span></p>
                <p class="mb-0"><strong>${timeInfo.message}</strong></p>
            </div>
        </div>
        ${booking.message ? `
        <div class="info-row">
            <div class="info-label"><i class="bi bi-chat-dots me-2 text-primary"></i>Student Message</div>
            <div class="info-value"><p class="mb-0">${escapeHtml(booking.message)}</p></div>
        </div>` : ''}
        <div class="info-row">
            <div class="info-label"><i class="bi bi-credit-card me-2 text-primary"></i>Payment Information</div>
            <div class="info-value">
                <p class="mb-1"><strong>Session Fee:</strong> $${parseFloat(booking.total_amount).toFixed(2)}</p>
                <p class="mb-0"><strong>Payment Status:</strong> <span class="text-success">Processed</span></p>
            </div>
        </div>
    `;
}

function getStatusBadgeClass(status) {
    const map = {
        approved:  'bg-success text-white',
        completed: 'bg-secondary text-white',
        cancelled: 'bg-danger text-white'
    };
    return map[status] || 'bg-warning text-dark';
}

// ============================================================
//  CANCEL BOOKING
// ============================================================
function cancelBooking(bookingId) {
    Swal.fire({
        title: 'Cancel Session?',
        html: `
            <div style="text-align: left;">
                <p>Are you sure you want to cancel this session?</p>
                <p class="text-danger small">Note: This action cannot be undone.</p>
                <textarea id="cancelReason" class="swal2-textarea" placeholder="Reason for cancellation..." rows="3"
                    style="width: 100%; padding: 10px; border-radius: 12px;"></textarea>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Cancel Session',
        cancelButtonText: 'No, Keep It',
        customClass: { popup: 'custom-swal' },
        preConfirm: () => {
            const reason = document.getElementById('cancelReason').value;
            if (!reason || reason.trim().length < 5) {
                Swal.showValidationMessage('Please provide a valid reason (min 5 characters)');
                return false;
            }
            return reason;
        }
    }).then(result => {
        if (!result.isConfirmed) return;
        showLoading();
        fetch(`/tutor/booking-cancel/${bookingId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ cancellation_reason: result.value })
        })
        .then(r => r.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                Swal.fire({ title: 'Cancelled!', text: data.message, icon: 'success', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } })
                    .then(() => location.reload());
            } else {
                Swal.fire({ title: 'Error!', text: data.error || 'Failed to cancel', icon: 'error', customClass: { popup: 'custom-swal' } });
            }
        })
        .catch(() => {
            hideLoading();
            Swal.fire({ title: 'Error!', text: 'An error occurred.', icon: 'error', customClass: { popup: 'custom-swal' } });
        });
    });
}

// ============================================================
//  COMPLETE BOOKING
// ============================================================
function completeBooking(bookingId) {
    showLoading();
    fetch(`/tutor/booking-complete/${bookingId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            Swal.fire({
                title: '✅ Completed!', text: data.message, icon: 'success',
                confirmButtonText: 'OK', confirmButtonColor: '#10b981',
                customClass: { popup: 'custom-swal' }
            }).then(() => location.reload());

        } else if (data.error === 'cannot_complete_yet') {
            const totalDaysRemaining = data.days_remaining;
            const maxDays = Math.max(totalDaysRemaining, 30);
            const pct = Math.min(100, Math.round((totalDaysRemaining / maxDays) * 100));

            Swal.fire({
                title: '⏰ Cannot Complete Yet!',
                html: `
                    <div style="text-align:center;">
                        <div class="mb-3"><i class="bi bi-calendar-x" style="font-size:64px;color:#f59e0b;"></i></div>
                        <p style="font-size:16px;color:#475569;">This session is scheduled until</p>
                        <p style="font-size:20px;font-weight:bold;color:#1e293b;">📅 ${data.end_date}</p>
                        <div style="background:#fef3c7;border-radius:16px;padding:15px;margin:15px 0;">
                            <p style="font-size:24px;font-weight:800;color:#d97706;margin:0;">${data.days_remaining_text}</p>
                            <p style="font-size:14px;color:#92400e;margin:5px 0 0 0;">remaining in this session</p>
                        </div>
                        <div class="progress mt-2" style="height:8px;border-radius:10px;background:#e2e8f0;">
                            <div class="progress-bar bg-warning" style="width:${pct}%;border-radius:10px;"></div>
                        </div>
                        <div class="alert alert-warning mt-4" style="border-radius:16px;background:#fffbeb;border-color:#fde68a;">
                            <i class="bi bi-info-circle-fill" style="color:#d97706;"></i>
                            <span style="color:#92400e;"> You can mark a session as completed only after the end date.</span>
                        </div>
                    </div>
                `,
                icon: 'warning',
                confirmButtonText: 'Got it',
                confirmButtonColor: '#4f46e5',
                customClass: { popup: 'custom-swal' }
            });
        } else {
            Swal.fire({ title: 'Error!', text: data.error || 'Failed to complete', icon: 'error', customClass: { popup: 'custom-swal' } });
        }
    })
    .catch(() => {
        hideLoading();
        Swal.fire({ title: 'Error!', text: 'An error occurred.', icon: 'error', customClass: { popup: 'custom-swal' } });
    });
}

// ============================================================
//  CLEANUP
// ============================================================
window.addEventListener('beforeunload', () => {
    allIntervals.forEach(id => clearInterval(id));
});
</script>

</body>
</html>
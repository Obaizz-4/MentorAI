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
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 1rem;
            }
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
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                backdrop-filter: blur(4px);
                z-index: 1040;
                display: none;
            }
            .overlay.active {
                display: block;
            }
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #cbd5e1;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link i {
            width: 28px;
            font-size: 1.2rem;
            color: #a78bfa;
        }
        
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
        
        .booking-header {
            padding: 1rem 1.5rem;
            color: white;
        }
        
        .booking-header.active {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        
        .booking-header.upcoming {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
        }
        
        .booking-header.completed {
            background: linear-gradient(135deg, #6c757d, #495057);
        }
        
        .badge-status {
            padding: 5px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .badge-active {
            background: #10b981;
            color: white;
        }
        
        .badge-upcoming {
            background: #f59e0b;
            color: white;
        }
        
        .badge-completed {
            background: #6c757d;
            color: white;
        }
        
        .btn-view {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            font-weight: 500;
            border-radius: 40px;
            padding: 8px 20px;
            transition: all 0.3s;
        }
        
        .btn-view:hover {
            background: #4f46e5;
            border-color: #4f46e5;
            color: white;
        }
        
        .btn-cancel {
            background: #ef4444;
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 40px;
            padding: 8px 20px;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239,68,68,0.3);
        }
        
        .btn-complete {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 40px;
            padding: 8px 20px;
            transition: all 0.3s;
        }
        
        .btn-complete:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16,185,129,0.3);
        }
        
        .btn-start-session {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 40px;
            padding: 10px 24px;
            transition: all 0.3s;
            animation: pulse 2s infinite;
        }
        
        .btn-start-session:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59,130,246,0.4);
        }
        
        .btn-class-timer {
            background: linear-gradient(135deg, #8b5cf6, #6d28d9);
            border: none;
            color: white;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(59,130,246,0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(59,130,246,0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(59,130,246,0);
            }
        }
        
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
        
        .countdown-timer.large {
            padding: 12px 20px;
            font-size: 1.1rem;
        }
        
        .countdown-timer.warning {
            background: #fef3c7;
            color: #d97706;
        }
        
        .countdown-timer.danger {
            background: #fee2e2;
            color: #dc2626;
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        .days-left-badge {
            background: #eef2ff;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #4f46e5;
        }
        
        /* Section Tabs */
        .section-tab {
            background: white;
            border-radius: 60px;
            padding: 4px;
            display: inline-flex;
            gap: 8px;
            margin-bottom: 24px;
        }
        
        .tab-btn {
            padding: 10px 24px;
            border-radius: 40px;
            border: none;
            background: transparent;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .tab-btn.active {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 32px;
        }
        
        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .loading.active {
            display: flex;
        }
        
        .spinner-custom {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255,255,255,0.2);
            border-top: 4px solid #4f46e5;
            border-right: 4px solid #7c3aed;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .custom-swal {
            border-radius: 28px !important;
            font-family: 'Inter', sans-serif !important;
        }
        
        /* Detail Modal */
        .detail-modal .modal-content {
            border-radius: 28px;
            border: none;
            overflow: hidden;
        }
        
        .detail-modal .modal-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            padding: 1.5rem;
        }
        
        .info-row {
            padding: 1rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .info-label {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }
        
        .info-value {
            color: #475569;
        }
        
        .progress-info {
            background: #f8fafc;
            border-radius: 16px;
            padding: 12px;
        }
        
        .timer-container {
            background: linear-gradient(135deg, #f0f4ff 0%, #e8edff 100%);
            border-radius: 16px;
            padding: 12px 16px;
            border-left: 4px solid #4f46e5;
        }
        
        .class-timer-container {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border-radius: 16px;
            padding: 12px 16px;
            border-left: 4px solid #10b981;
        }
        
        .class-timer {
            font-size: 1.2rem;
            font-weight: 700;
            color: #065f46;
        }
        
        .timer-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            color: #059669;
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="p-4 pb-3">
            <div class="d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-braces-asterisk fs-3" style="color:#a78bfa;"></i>
                <span class="fw-bold fs-4 sidebar-brand">MentorAI</span>
                <span class="badge rounded-pill ms-1" style="background: linear-gradient(135deg, #4f46e5, #7c3aed);">Tutor</span>
            </div>
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=4f46e5&color=fff&size=52&rounded=true&bold=true" class="rounded-circle" width="52" height="52">
                <div>
                    <h6 class="mb-0 fw-bold text-white">{{ $user->name }}</h6>
                    <small style="color:#94a3b8;">{{ $user->email }}</small>
                </div>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="{{ route('tutor.login') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('tutor.profiles') }}"><i class="bi bi-person-badge me-2"></i> My Profiles</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('tutor.bookings_requests') }}"><i class="bi bi-question-circle me-2"></i> Booking Requests</a></li>
                <li class="nav-item"><a class="nav-link active" href="{{ route('tutor.my_bookings') }}"><i class="bi bi-calendar-check me-2"></i> My Bookings</a></li>
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-chat-dots me-2"></i> Messages</a></li>
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-wallet2 me-2"></i> Earnings</a></li>
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-gear me-2"></i> Settings</a></li>
            </ul>
        </div>
    </div>
    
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
            <button class="tab-btn active" onclick="showTab('active')">🟢 Active ({{ count($activeBookings) }})</button>
            <button class="tab-btn" onclick="showTab('upcoming')">⏰ Upcoming ({{ count($upcomingBookings) }})</button>
            <button class="tab-btn" onclick="showTab('completed')">✅ Completed ({{ count($completedBookings) }})</button>
        </div>
        
        <!-- Active Bookings Tab -->
        <div id="active-tab" class="tab-content active">
            @if(count($activeBookings) > 0)
                @foreach($activeBookings as $booking)
                @php
                    $startDate = \Carbon\Carbon::parse($booking->start_date);
                    $endDate = \Carbon\Carbon::parse($booking->end_date);
                    $today = \Carbon\Carbon::today();
                    $totalDays = $booking->total_days;
                    $daysPassed = max(0, $today->diffInDays($startDate));
                    $daysLeft = max(0, $totalDays - $daysPassed);
                    $progressPercent = $totalDays > 0 ? min(100, round(($daysPassed / $totalDays) * 100)) : 0;
                    
                    // Get tutor's available_until time
                    $availableUntil = $booking->tutor->available_until;
                    $availableFrom = $booking->tutor->available_from;
                    
                    // Check if class timer is already running (stored in localStorage)
                    $classTimerStarted = false;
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
                                
                                <!-- Progress Section -->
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
                                
                                <!-- Pre-Class Countdown Timer (shows time until class starts based on available_until) -->
                                <div class="mt-3 timer-container" id="pre-class-timer-container-{{ $booking->id }}">
                                    <div class="countdown-timer large w-100 justify-content-center" id="pre-countdown-{{ $booking->id }}" 
                                         data-available-until="{{ $availableUntil }}" 
                                         data-booking-id="{{ $booking->id }}">
                                        <i class="bi bi-hourglass-split"></i>
                                        <span class="timer-text">Loading timer...</span>
                                    </div>
                                </div>
                                
                                <!-- Class Timer Container (shows after clicking Start Session) -->
                                <div class="mt-3 class-timer-container" id="class-timer-container-{{ $booking->id }}" style="display: none;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div>
                                            <span class="timer-label"><i class="bi bi-play-fill"></i> CLASS IN PROGRESS</span>
                                            <div class="class-timer" id="class-timer-{{ $booking->id }}" 
                                                 data-available-from="{{ $availableFrom }}" 
                                                 data-available-until="{{ $availableUntil }}"
                                                 data-booking-id="{{ $booking->id }}">
                                                Loading...
                                            </div>
                                        </div>
                                        <i class="bi bi-camera-reels-fill fs-3" style="color: #10b981;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end mt-3 mt-md-0">
                                <div class="d-flex flex-column gap-2">
                                    <button class="btn-view" onclick="viewBookingDetail({{ $booking->id }})">
                                        <i class="bi bi-eye me-1"></i> View Details
                                    </button>
                                    <button class="btn-start-session" id="start-session-btn-{{ $booking->id }}" style="display: none;" onclick="startSession({{ $booking->id }}, '{{ $availableFrom }}', '{{ $availableUntil }}')">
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
        
        <!-- Upcoming Bookings Tab -->
        <div id="upcoming-tab" class="tab-content">
            @if(count($upcomingBookings) > 0)
                @foreach($upcomingBookings as $booking)
                @php
                    $startDate = \Carbon\Carbon::parse($booking->start_date);
                    $endDate = \Carbon\Carbon::parse($booking->end_date);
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
                                
                                <!-- Total Days Info -->
                                <div class="mt-3">
                                    <span class="days-left-badge">
                                        <i class="bi bi-calendar-week"></i> Total Duration: {{ $totalDays }} days
                                    </span>
                                    <span class="days-left-badge ms-2">
                                        <i class="bi bi-calendar-date"></i> {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}
                                    </span>
                                </div>
                                
                                <div class="mt-3">
                                    <div class="countdown-timer" id="countdown-{{ $booking->id }}" data-start="{{ $booking->start_date }}">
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
        
        <!-- Completed Bookings Tab -->
        <div id="completed-tab" class="tab-content">
            @if(count($completedBookings) > 0)
                @foreach($completedBookings as $booking)
                @php
                    $startDate = \Carbon\Carbon::parse($booking->start_date);
                    $endDate = \Carbon\Carbon::parse($booking->end_date);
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
    </div>
</div>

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
            <div class="modal-body p-4" id="detailContent">
                <!-- Dynamic content -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let detailModal;
let countdownIntervals = [];
let classTimerIntervals = [];
let activeTimers = {}; // Track active timers per booking

document.addEventListener('DOMContentLoaded', function() {
    detailModal = new bootstrap.Modal(document.getElementById('bookingDetailModal'));
    startAllCountdowns();
    restoreClassTimerState();
});

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

function showTab(tabName) {
    // Update tab buttons
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    if (event && event.target) {
        event.target.classList.add('active');
    } else {
        // Fallback: find button by text
        buttons.forEach(btn => {
            if (btn.textContent.includes(tabName === 'active' ? 'Active' : (tabName === 'upcoming' ? 'Upcoming' : 'Completed'))) {
                btn.classList.add('active');
            }
        });
    }
    
    // Update tab contents
    document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    document.getElementById(`${tabName}-tab`).classList.add('active');
}

function showLoading() {
    document.getElementById('loading').classList.add('active');
}

function hideLoading() {
    document.getElementById('loading').classList.remove('active');
}

function startAllCountdowns() {
    // Start countdown for upcoming bookings (start_date based)
    document.querySelectorAll('[id^="countdown-"]:not([id*="pre-countdown"]):not([id*="class-timer"])').forEach(element => {
        const startDate = element.getAttribute('data-start');
        if (startDate && !element.id.includes('pre-countdown') && !element.id.includes('class-timer')) {
            startCountdown(element.id, startDate, false);
        }
    });
    
    // Start pre-class countdown for active bookings (available_until based)
    document.querySelectorAll('[id^="pre-countdown-"]').forEach(element => {
        const availableUntil = element.getAttribute('data-available-until');
        if (availableUntil) {
            const bookingId = element.getAttribute('data-booking-id');
            startPreClassCountdown(element.id, availableUntil, bookingId);
        }
    });
}

function startPreClassCountdown(elementId, availableUntilStr, bookingId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const availableUntil = new Date(availableUntilStr);
    const startBtn = document.getElementById(`start-session-btn-${bookingId}`);
    const preClassContainer = document.getElementById(`pre-class-timer-container-${bookingId}`);
    const classTimerContainer = document.getElementById(`class-timer-container-${bookingId}`);
    
    function updateCountdown() {
        const now = new Date();
        const diff = availableUntil - now;
        
        // Check if class timer is already running for this booking
        const classTimerRunning = localStorage.getItem(`class_timer_running_${bookingId}`) === 'true';
        
        if (classTimerRunning) {
            // Class timer is running, hide pre-class timer and show class timer
            if (preClassContainer) preClassContainer.style.display = 'none';
            if (classTimerContainer) classTimerContainer.style.display = 'block';
            if (startBtn) startBtn.style.display = 'none';
            
            // Start or restore class timer
            const availableFrom = document.querySelector(`#class-timer-${bookingId}`)?.getAttribute('data-available-from');
            const availableUntilClass = document.querySelector(`#class-timer-${bookingId}`)?.getAttribute('data-available-until');
            if (availableFrom && availableUntilClass && !activeTimers[`class_${bookingId}`]) {
                startClassTimer(bookingId, availableFrom, availableUntilClass);
            }
            return;
        }
        
        if (diff <= 0) {
            // Time's up! Show start session button
            if (startBtn) {
                startBtn.style.display = 'block';
                startBtn.classList.add('animate__animated', 'animate__pulse');
            }
            
            // Update timer text
            const timerSpan = element.querySelector('.timer-text');
            if (timerSpan) {
                timerSpan.innerHTML = '🎯 Ready to start! Click "Start Session Now"';
            } else {
                element.innerHTML = '<i class="bi bi-play-circle-fill"></i> <span class="timer-text">🎯 Ready to start! Click "Start Session Now"</span>';
            }
            element.style.background = '#d1fae5';
            element.style.color = '#065f46';
            return;
        }
        
        // Hide start button if timer is not zero
        if (startBtn) {
            startBtn.style.display = 'none';
        }
        
        // Calculate time remaining
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (86400000)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (3600000)) / (1000 * 60));
        const seconds = Math.floor((diff % (60000)) / 1000);
        
        let countdownText = '';
        let warningClass = '';
        
        if (days > 0) {
            countdownText = `📅 Class starts in: ${days}d ${hours}h ${minutes}m`;
            warningClass = '';
        } else if (hours > 0) {
            countdownText = `⏰ Class starts in: ${hours}h ${minutes}m ${seconds}s`;
            warningClass = hours <= 1 ? 'warning' : '';
        } else if (minutes > 0) {
            countdownText = `⏰ Class starts in: ${minutes}m ${seconds}s`;
            warningClass = minutes <= 5 ? 'danger' : 'warning';
        } else {
            countdownText = `⏰ Class starts in: ${seconds}s`;
            warningClass = 'danger';
        }
        
        // Apply warning/danger classes
        element.classList.remove('warning', 'danger');
        if (warningClass === 'warning') element.classList.add('warning');
        if (warningClass === 'danger') element.classList.add('danger');
        
        const timerSpan = element.querySelector('.timer-text');
        if (timerSpan) {
            timerSpan.innerHTML = countdownText;
        } else {
            element.innerHTML = `<i class="bi bi-hourglass-split"></i> <span class="timer-text">${countdownText}</span>`;
        }
    }
    
    updateCountdown();
    const interval = setInterval(updateCountdown, 1000);
    countdownIntervals.push(interval);
}

function startCountdown(elementId, startDateStr, isActiveBooking = false, bookingId = null) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const startDate = new Date(startDateStr);
    
    function updateCountdown() {
        const now = new Date();
        const diff = startDate - now;
        
        if (diff <= 0) {
            element.innerHTML = '<i class="bi bi-play-circle-fill"></i> <span>Session has started! 🎯</span>';
            return;
        }
        
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (86400000)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (3600000)) / (1000 * 60));
        const seconds = Math.floor((diff % (60000)) / 1000);
        
        let countdownText = '';
        if (days > 0) {
            countdownText = `📅 Starts in: ${days} day${days > 1 ? 's' : ''} ${hours}h ${minutes}m ${seconds}s`;
        } else if (hours > 0) {
            countdownText = `⏰ Starts in: ${hours}h ${minutes}m ${seconds}s`;
        } else if (minutes > 0) {
            countdownText = `⏰ Starts in: ${minutes}m ${seconds}s`;
        } else {
            countdownText = `⏰ Starts in: ${seconds}s`;
        }
        
        const timerSpan = element.querySelector('span');
        if (timerSpan) {
            timerSpan.innerHTML = countdownText;
        } else {
            element.innerHTML = `<i class="bi bi-hourglass-split"></i> <span>${countdownText}</span>`;
        }
    }
    
    updateCountdown();
    const interval = setInterval(updateCountdown, 1000);
    countdownIntervals.push(interval);
}

function startClassTimer(bookingId, availableFromStr, availableUntilStr) {
    // Clear any existing timer for this booking
    if (activeTimers[`class_${bookingId}`]) {
        clearInterval(activeTimers[`class_${bookingId}`]);
    }
    
    const availableFrom = new Date(availableFromStr);
    const availableUntil = new Date(availableUntilStr);
    const totalDuration = (availableUntil - availableFrom) / 1000; // total seconds
    
    const timerElement = document.getElementById(`class-timer-${bookingId}`);
    const preClassContainer = document.getElementById(`pre-class-timer-container-${bookingId}`);
    const classTimerContainer = document.getElementById(`class-timer-container-${bookingId}`);
    const startBtn = document.getElementById(`start-session-btn-${bookingId}`);
    
    function updateClassTimer() {
        const now = new Date();
        
        // If current time is past available_until, class is over
        if (now >= availableUntil) {
            if (timerElement) {
                timerElement.innerHTML = '✅ Class Completed!';
            }
            if (startBtn) startBtn.style.display = 'none';
            
            // Remove from localStorage
            localStorage.removeItem(`class_timer_running_${bookingId}`);
            localStorage.removeItem(`class_timer_elapsed_${bookingId}`);
            
            // Clear interval
            if (activeTimers[`class_${bookingId}`]) {
                clearInterval(activeTimers[`class_${bookingId}`]);
                delete activeTimers[`class_${bookingId}`];
            }
            return;
        }
        
        // Calculate elapsed and remaining time
        let elapsedSeconds;
        const storedElapsed = localStorage.getItem(`class_timer_elapsed_${bookingId}`);
        
        if (storedElapsed && !isNaN(parseInt(storedElapsed))) {
            elapsedSeconds = parseInt(storedElapsed);
        } else {
            elapsedSeconds = Math.floor((now - availableFrom) / 1000);
            if (elapsedSeconds < 0) elapsedSeconds = 0;
        }
        
        const remainingSeconds = Math.max(0, totalDuration - elapsedSeconds);
        const remainingMinutes = Math.floor(remainingSeconds / 60);
        const remainingSecs = remainingSeconds % 60;
        const elapsedMinutes = Math.floor(elapsedSeconds / 60);
        const elapsedSecs = elapsedSeconds % 60;
        
        if (timerElement) {
            timerElement.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    <span><i class="bi bi-hourglass-top"></i> Elapsed: ${String(elapsedMinutes).padStart(2, '0')}:${String(elapsedSecs).padStart(2, '0')}</span>
                    <span class="mx-2">|</span>
                    <span><i class="bi bi-hourglass-bottom"></i> Remaining: ${String(remainingMinutes).padStart(2, '0')}:${String(remainingSecs).padStart(2, '0')}</span>
                </div>
            `;
        }
        
        // Increment elapsed time in localStorage
        localStorage.setItem(`class_timer_elapsed_${bookingId}`, elapsedSeconds + 1);
    }
    
    // Show class timer, hide pre-class timer
    if (preClassContainer) preClassContainer.style.display = 'none';
    if (classTimerContainer) classTimerContainer.style.display = 'block';
    if (startBtn) startBtn.style.display = 'none';
    
    updateClassTimer();
    const interval = setInterval(updateClassTimer, 1000);
    activeTimers[`class_${bookingId}`] = interval;
    classTimerIntervals.push(interval);
}

function startSession(bookingId, availableFrom, availableUntil) {
    Swal.fire({
        title: 'Start Session',
        html: `
            <div style="text-align: left;">
                <p>Ready to start your session?</p>
                <p class="text-info">📹 Make sure your camera and microphone are working.</p>
                <div class="alert alert-primary mt-2">
                    <i class="bi bi-info-circle"></i> Session link will be generated for you and the student.
                </div>
                <div class="alert alert-warning mt-2">
                    <i class="bi bi-clock"></i> Class will run from ${new Date(availableFrom).toLocaleTimeString()} to ${new Date(availableUntil).toLocaleTimeString()}
                </div>
            </div>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Start Session',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Mark class timer as started in localStorage
            localStorage.setItem(`class_timer_running_${bookingId}`, 'true');
            
            // Initialize elapsed time
            const availableFromDate = new Date(availableFrom);
            const now = new Date();
            let initialElapsed = Math.floor((now - availableFromDate) / 1000);
            if (initialElapsed < 0) initialElapsed = 0;
            localStorage.setItem(`class_timer_elapsed_${bookingId}`, initialElapsed);
            
            // Hide pre-class timer and show class timer
            const preClassContainer = document.getElementById(`pre-class-timer-container-${bookingId}`);
            const classTimerContainer = document.getElementById(`class-timer-container-${bookingId}`);
            const startBtn = document.getElementById(`start-session-btn-${bookingId}`);
            
            if (preClassContainer) preClassContainer.style.display = 'none';
            if (classTimerContainer) classTimerContainer.style.display = 'block';
            if (startBtn) startBtn.style.display = 'none';
            
            // Start the class timer
            startClassTimer(bookingId, availableFrom, availableUntil);
            
            Swal.fire({
                title: 'Session Started!',
                text: 'Your session has started. You can now begin teaching.',
                icon: 'success',
                confirmButtonText: 'OK',
                customClass: { popup: 'custom-swal' }
            });
        }
    });
}

function restoreClassTimerState() {
    // Check all active bookings for running class timers
    document.querySelectorAll('[id^="pre-countdown-"]').forEach(element => {
        const bookingId = element.getAttribute('data-booking-id');
        const classTimerRunning = localStorage.getItem(`class_timer_running_${bookingId}`) === 'true';
        
        if (classTimerRunning) {
            const availableFrom = document.querySelector(`#class-timer-${bookingId}`)?.getAttribute('data-available-from');
            const availableUntil = document.querySelector(`#class-timer-${bookingId}`)?.getAttribute('data-available-until');
            
            if (availableFrom && availableUntil) {
                // Hide pre-class timer and show class timer
                const preClassContainer = document.getElementById(`pre-class-timer-container-${bookingId}`);
                const classTimerContainer = document.getElementById(`class-timer-container-${bookingId}`);
                const startBtn = document.getElementById(`start-session-btn-${bookingId}`);
                
                if (preClassContainer) preClassContainer.style.display = 'none';
                if (classTimerContainer) classTimerContainer.style.display = 'block';
                if (startBtn) startBtn.style.display = 'none';
                
                // Start class timer
                startClassTimer(bookingId, availableFrom, availableUntil);
            }
        }
    });
}

function viewBookingDetail(bookingId) {
    showLoading();
    
    fetch(`/tutor/booking-detail/${bookingId}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayBookingDetail(data);
            detailModal.show();
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.error || 'Failed to load details',
                icon: 'error',
                confirmButtonText: 'OK',
                customClass: { popup: 'custom-swal' }
            });
        }
        hideLoading();
    })
    .catch(error => {
        console.error('Error:', error);
        hideLoading();
        Swal.fire({
            title: 'Error!',
            text: 'An error occurred. Please try again.',
            icon: 'error',
            confirmButtonText: 'OK',
            customClass: { popup: 'custom-swal' }
        });
    });
}

function displayBookingDetail(data) {
    const booking = data.booking;
    const student = data.student;
    const tutorProfile = data.tutor_profile;
    const timeInfo = data.time_info;
    
    const startDate = new Date(booking.start_date);
    const endDate = new Date(booking.end_date);
    
    const totalDays = booking.total_days;
    const today = new Date();
    const daysPassed = Math.max(0, Math.floor((today - startDate) / (1000 * 60 * 60 * 24)));
    const daysLeft = Math.max(0, totalDays - daysPassed);
    
    const content = `
        <div class="info-row">
            <div class="info-label"><i class="bi bi-person-circle me-2 text-primary"></i>Student Information</div>
            <div class="info-value">
                <p class="mb-1"><strong>Name:</strong> ${escapeHtml(student.name)}</p>
                <p class="mb-1"><strong>Email:</strong> ${escapeHtml(student.email)}</p>
                <p class="mb-0"><strong>Member Since:</strong> ${new Date(student.created_at).toLocaleDateString()}</p>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-label"><i class="bi bi-mortarboard me-2 text-primary"></i>Tutor Profile</div>
            <div class="info-value">
                <p class="mb-1"><strong>Profile:</strong> ${escapeHtml(tutorProfile.profile_name)}</p>
                <p class="mb-1"><strong>Subject:</strong> ${escapeHtml(tutorProfile.subject_category)}</p>
                <p class="mb-1"><strong>Available From:</strong> ${tutorProfile.available_from ? new Date(tutorProfile.available_from).toLocaleTimeString() : 'N/A'}</p>
                <p class="mb-1"><strong>Available Until:</strong> ${tutorProfile.available_until ? new Date(tutorProfile.available_until).toLocaleTimeString() : 'N/A'}</p>
                <p class="mb-0"><strong>Hourly Rate:</strong> $${parseFloat(tutorProfile.hourly_rate || 0).toFixed(2)}</p>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-label"><i class="bi bi-calendar-range me-2 text-primary"></i>Session Details</div>
            <div class="info-value">
                <p class="mb-1"><strong>Start Date:</strong> ${startDate.toLocaleDateString()}</p>
                <p class="mb-1"><strong>End Date:</strong> ${endDate.toLocaleDateString()}</p>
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
                <p class="mb-0">
                    <strong>Status:</strong> 
                    <span class="badge ${getStatusBadgeClass(booking.status)}">${booking.status.toUpperCase()}</span>
                </p>
                <p class="mb-0 mt-2"><strong>${timeInfo.message}</strong></p>
            </div>
        </div>
        
        ${booking.message ? `
        <div class="info-row">
            <div class="info-label"><i class="bi bi-chat-dots me-2 text-primary"></i>Student Message</div>
            <div class="info-value">
                <p class="mb-0">${escapeHtml(booking.message)}</p>
            </div>
        </div>
        ` : ''}
        
        <div class="info-row">
            <div class="info-label"><i class="bi bi-credit-card me-2 text-primary"></i>Payment Information</div>
            <div class="info-value">
                <p class="mb-1"><strong>Session Fee:</strong> $${parseFloat(booking.total_amount).toFixed(2)}</p>
                <p class="mb-0"><strong>Payment Status:</strong> <span class="text-success">Processed</span></p>
            </div>
        </div>
    `;
    
    document.getElementById('detailContent').innerHTML = content;
}

function getStatusBadgeClass(status) {
    switch(status) {
        case 'approved': return 'bg-success text-white';
        case 'completed': return 'bg-secondary text-white';
        case 'cancelled': return 'bg-danger text-white';
        default: return 'bg-warning text-dark';
    }
}

function cancelBooking(bookingId) {
    Swal.fire({
        title: 'Cancel Session?',
        html: `
            <div style="text-align: left;">
                <p>Are you sure you want to cancel this session?</p>
                <p class="text-danger small">Note: This action cannot be undone.</p>
                <textarea id="cancelReason" class="swal2-textarea" placeholder="Reason for cancellation..." rows="3" style="width: 100%; padding: 10px; border-radius: 12px;"></textarea>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Cancel Session',
        cancelButtonText: 'No, Keep It',
        preConfirm: () => {
            const reason = document.getElementById('cancelReason').value;
            if (!reason || reason.trim().length < 5) {
                Swal.showValidationMessage('Please provide a valid cancellation reason (minimum 5 characters)');
                return false;
            }
            return reason;
        }
    }).then((result) => {
        if (result.isConfirmed) {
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
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    Swal.fire({
                        title: 'Cancelled!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        customClass: { popup: 'custom-swal' }
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.error || 'Failed to cancel booking',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        customClass: { popup: 'custom-swal' }
                    });
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'An error occurred. Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    customClass: { popup: 'custom-swal' }
                });
            });
        }
    });
}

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
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            // Clear any stored timer data for this booking
            localStorage.removeItem(`class_timer_running_${bookingId}`);
            localStorage.removeItem(`class_timer_elapsed_${bookingId}`);
            
            Swal.fire({
                title: '✅ Completed!',
                text: data.message,
                icon: 'success',
                confirmButtonText: 'OK',
                confirmButtonColor: '#10b981',
                customClass: { popup: 'custom-swal' }
            }).then(() => {
                location.reload();
            });
        } 
        else if (data.error === 'cannot_complete_yet') {
            // Calculate progress percentage for visual representation
            const totalDaysRemaining = data.days_remaining;
            const maxDays = Math.max(totalDaysRemaining, 30);
            const progressPercent = Math.min(100, Math.round((totalDaysRemaining / maxDays) * 100));
            
            Swal.fire({
                title: '⏰ Cannot Complete Yet!',
                html: `
                    <div style="text-align: center;">
                        <div class="mb-3">
                            <i class="bi bi-calendar-x" style="font-size: 64px; color: #f59e0b;"></i>
                        </div>
                        <p style="font-size: 16px; margin-bottom: 10px; color: #475569;">
                            This session is scheduled until
                        </p>
                        <p style="font-size: 20px; font-weight: bold; color: #1e293b;">
                            📅 ${data.end_date}
                        </p>
                        <div style="background: #fef3c7; border-radius: 16px; padding: 15px; margin: 15px 0;">
                            <p style="font-size: 24px; font-weight: 800; color: #d97706; margin: 0;">
                                ${data.days_remaining_text}
                            </p>
                            <p style="font-size: 14px; color: #92400e; margin: 5px 0 0 0;">
                                remaining in this session
                            </p>
                        </div>
                        <div class="progress mt-2" style="height: 8px; border-radius: 10px; background-color: #e2e8f0;">
                            <div class="progress-bar bg-warning" style="width: ${progressPercent}%; border-radius: 10px;"></div>
                        </div>
                        <div class="alert alert-warning mt-4" style="border-radius: 16px; background: #fffbeb; border-color: #fde68a;">
                            <i class="bi bi-info-circle-fill" style="color: #d97706;"></i>
                            <span style="color: #92400e;"> You can only mark a session as completed after the end date has passed.</span>
                        </div>
                    </div>
                `,
                icon: 'warning',
                confirmButtonText: 'Got it',
                confirmButtonColor: '#4f46e5',
                customClass: { popup: 'custom-swal' }
            });
        }
        else {
            Swal.fire({
                title: 'Error!',
                text: data.error || 'Failed to complete booking',
                icon: 'error',
                confirmButtonText: 'OK',
                customClass: { popup: 'custom-swal' }
            });
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        Swal.fire({
            title: 'Error!',
            text: 'An error occurred. Please try again.',
            icon: 'error',
            confirmButtonText: 'OK',
            customClass: { popup: 'custom-swal' }
        });
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Cleanup intervals on page unload
window.addEventListener('beforeunload', function() {
    countdownIntervals.forEach(interval => clearInterval(interval));
    classTimerIntervals.forEach(interval => clearInterval(interval));
});
</script>

</body>
</html>
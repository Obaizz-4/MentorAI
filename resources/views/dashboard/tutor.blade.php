<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Tutor Professional Dashboard — Manage & Grow</title>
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
            background: #f4f7fc;
            overflow-x: hidden;
        }
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 280px;
            background: #0c1427;
            border-right: 1px solid rgba(255,255,255,0.08);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.25s;
        }
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: #1e2538;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: #4f46e5;
            border-radius: 10px;
        }
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }
        .mobile-top-bar {
            display: none;
            background: white;
            padding: 12px 20px;
            border-bottom: 1px solid #eef2ff;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); position: fixed; z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1.2rem; }
            .mobile-top-bar { display: flex; align-items: center; justify-content: space-between; }
            .overlay { position: fixed; top:0;left:0;width:100%;height:100%; background: rgba(0,0,0,0.4); z-index: 1040; display: none; }
            .overlay.active { display: block; }
        }
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 14px;
            margin: 0.3rem 1rem;
            color: #ccd9f0;
            transition: all 0.2s;
        }
        .sidebar .nav-link i {
            width: 28px;
            font-size: 1.2rem;
            color: #a78bfa;
        }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: rgba(79, 70, 229, 0.2);
            color: white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i {
            color: white;
        }
        .sidebar-brand {
            color: white !important;
            font-weight: 700;
        }
        .profile-sidebar-card {
            background: rgba(255,255,255,0.05);
            border-radius: 24px;
            border: 1px solid rgba(255,255,255,0.08);
        }
        .dashboard-card {
            background: white;
            border-radius: 28px;
            border: none;
            box-shadow: 0 10px 25px -12px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
        }
        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 30px -14px rgba(79,70,229,0.12);
        }
        .stat-icon {
            width: 54px;
            height: 54px;
            background: #f0f3ff;
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #4f46e5;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 60px;
            box-shadow: 0 6px 14px -6px rgba(79,70,229,0.4);
            transition: all 0.2s;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #4338ca, #6d28d9);
        }
        .btn-outline-custom {
            border: 1.5px solid #4f46e5;
            background: transparent;
            color: #1f2b48;
            border-radius: 60px;
            font-weight: 500;
        }
        .btn-outline-custom:hover {
            background: #4f46e5;
            color: white;
        }
        .btn-soft-primary {
            background: #eef2ff;
            color: #4f46e5;
            border-radius: 40px;
            font-weight: 500;
            transition: 0.2s;
        }
        .btn-soft-primary:hover {
            background: #e0e7ff;
            color: #3730a3;
        }
        .earnings-badge {
            background: #eef2ff;
            color: #4f46e5;
            border-radius: 60px;
            padding: 0.3rem 1rem;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .booking-item {
            border-left: 3px solid #4f46e5;
            background: #fefefe;
        }
        .rating-star {
            color: #fbbf24;
        }
        .progress-custom {
            height: 8px;
            border-radius: 12px;
            background-color: #e2e8f0;
        }
        .progress-custom .progress-bar {
            background: linear-gradient(90deg, #4f46e5, #8b5cf6);
            border-radius: 12px;
        }
        .review-chip {
            background: #f8fafc;
            border-radius: 40px;
        }
        .availability-tag {
            background: #e6f7ec;
            color: #15803d;
            border-radius: 30px;
            padding: 0.2rem 0.7rem;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .assistant-card-sidebar {
            background: rgba(255,255,255,0.05);
            border-radius: 24px;
            border: 1px solid rgba(255,255,255,0.08);
            color: #ccd9f0;
        }
        footer {
            border-top: 1px solid #eef2ff;
        }
        .bg-soft-gradient {
            background: linear-gradient(145deg, #f1f5ff 0%, #ffffff 100%);
        }
        .welcome-gradient {
            background: linear-gradient(120deg, #ffffff, #f8fafc);
            border-radius: 32px;
        }
        .student-avatar-sm {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.8rem;
        }
        .trend-up {
            color: #10b981;
        }
        .trend-down {
            color: #ef4444;
        }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    <!-- SIDEBAR -->
    @include('partials.sidebar-tutor')

    <!-- MAIN DASHBOARD CONTENT -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-bell fs-5 text-secondary"></i>
                <div class="student-avatar-sm">{{ substr($userName ?? 'T', 0, 2) }}</div>
            </div>
        </div>

        <!-- Welcome Section -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="welcome-gradient p-4 p-xl-4 d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h2 class="fw-bold mb-1">Welcome back, {{ $userName ?? 'Tutor' }} 👨‍🏫</h2>
                        <p class="text-secondary mb-0">
                            You have {{ $totalActiveStudents }} active students 
                            @if($newStudentsThisWeek > 0)
                                <span class="text-success">(+{{ $newStudentsThisWeek }} new this week)</span>
                            @endif
                        </p>
                    </div>
                    <div class="mt-3 mt-sm-0">
                        <a href="#" class="btn btn-primary-custom rounded-pill px-4 me-2"><i class="bi bi-plus-circle"></i> Set availability</a>
                        @if($upcomingSessionsCount > 0)
                            <a href="#" class="btn btn-outline-custom rounded-pill px-4"><i class="bi bi-camera-video"></i> {{ $upcomingSessionsCount }} upcoming</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- STATS CARDS - Dynamic from Database -->
        <div class="row g-4 mb-5">
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary text-uppercase small fw-semibold">Total earnings</span>
                        <h2 class="fw-bold mt-1 mb-0">${{ number_format($totalEarnings, 2) }}</h2>
                        @if($earningsChange != 0)
                            <small class="{{ $earningsChange > 0 ? 'text-success' : 'text-danger' }}">
                                <i class="bi bi-arrow-{{ $earningsChange > 0 ? 'up' : 'down' }}-short"></i> 
                                {{ abs($earningsChange) }}% vs last week
                            </small>
                        @else
                            <small class="text-muted">No change vs last week</small>
                        @endif
                    </div>
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary text-uppercase small fw-semibold">Completed sessions</span>
                        <h2 class="fw-bold mt-1 mb-0">{{ $totalCompletedSessions }}</h2>
                        <small>This month: {{ $thisMonthCompletedSessions }} sessions</small>
                    </div>
                    <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary text-uppercase small fw-semibold">Active students</span>
                        <h2 class="fw-bold mt-1 mb-0">{{ $totalActiveStudents }}</h2>
                        @if($newStudentsThisWeek > 0)
                            <small class="text-success">➕ {{ $newStudentsThisWeek }} new this week</small>
                        @else
                            <small class="text-muted">No new students this week</small>
                        @endif
                    </div>
                    <div class="stat-icon"><i class="bi bi-people"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary text-uppercase small fw-semibold">Rating (avg)</span>
                        <h2 class="fw-bold mt-1 mb-0">{{ number_format($averageRating, 2) }} <span class="fs-6">★</span></h2>
                        <small>from {{ $totalReviews }} reviews</small>
                    </div>
                    <div class="stat-icon"><i class="bi bi-star-fill" style="color:#fbbf24;"></i></div>
                </div>
            </div>
        </div>

        <!-- Upcoming Sessions & Performance Insights -->
        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-calendar2-event me-2 text-primary"></i>Upcoming Sessions ({{ $upcomingSessionsCount }})</h5>
                        <span class="availability-tag"><i class="bi bi-check-circle-fill"></i> {{ count($availableTimeSlots) > 0 ? count($availableTimeSlots) . ' slots available' : 'Set availability' }}</span>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($upcomingSessions as $session)
                            <div class="d-flex align-items-center justify-content-between py-3 border-bottom booking-item px-2 rounded-3">
                                <div class="d-flex gap-3">
                                    <div class="bg-light rounded-3 p-2 text-center" style="min-width: 65px;">
                                        <span class="fw-bold">{{ $session->start_date ? $session->start_date->format('D') : 'N/A' }}</span>
                                        <br><small>{{ $session->start_date ? $session->start_date->format('d') : '' }}</small>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">{{ $session->topic ?? 'Tutoring Session' }}</h6>
                                        <small>Student: {{ $session->student->name ?? 'Student' }} · 
                                            <i class="bi bi-clock"></i> {{ $session->class_time_label ?? 'Time not set' }}
                                        </small>
                                        <div class="small text-secondary">
                                            {{ $session->start_date ? $session->start_date->format('d M') : '' }}
                                            &rarr;
                                            {{ $session->end_date ? $session->end_date->format('d M Y') : '' }}
                                            @switch($session->live_status ?? 'upcoming')
                                                @case('live')
                                                    <span class="badge bg-success ms-1"><i class="bi bi-broadcast"></i> Live now</span>
                                                    @break
                                                @case('today_later')
                                                    <span class="badge bg-primary ms-1">Today</span>
                                                    @break
                                                @case('next_class')
                                                    <span class="badge bg-secondary ms-1">Ongoing &middot; next class tomorrow</span>
                                                    @break
                                                @default
                                                    <span class="badge bg-info text-dark ms-1">Upcoming</span>
                                            @endswitch
                                        </div>
                                        @if($session->duration_display)
                                            <div><i class="bi bi-clock text-secondary small"></i> <span class="small">{{ $session->duration_display }}</span></div>
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <a href="#" class="btn btn-sm btn-soft-primary rounded-pill">Join Room <i class="bi bi-box-arrow-up-right"></i></a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x fs-1 text-muted"></i>
                                <p class="text-muted mt-2">No upcoming sessions scheduled</p>
                                <a href="#" class="btn btn-primary-custom btn-sm rounded-pill">Set Availability</a>
                            </div>
                        @endforelse
                    </div>
                    @if($upcomingSessionsCount > 0)
                        <div class="mt-3"><a href="#" class="btn btn-primary-custom w-100 rounded-pill"><i class="bi bi-calendar-plus"></i> Manage schedule</a></div>
                    @endif
                </div>
            </div>
            <div class="col-lg-5">
                <div class="dashboard-card p-4 h-100">
                    <h5 class="fw-bold"><i class="bi bi-graph-up me-2 text-primary"></i> Performance Metrics</h5>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between">
                            <span>Session completion rate</span>
                            <span class="fw-bold">{{ $completionRate }}%</span>
                        </div>
                        <div class="progress progress-custom mb-3">
                            <div class="progress-bar" style="width:{{ $completionRate }}%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <span>Student retention (repeat)</span>
                            <span class="fw-bold">{{ $retentionRate }}%</span>
                        </div>
                        <div class="progress progress-custom mb-3">
                            <div class="progress-bar" style="width:{{ $retentionRate }}%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <span>Response rate</span>
                            <span class="fw-bold">95%</span>
                        </div>
                        <div class="progress progress-custom mb-3">
                            <div class="progress-bar" style="width:95%"></div>
                        </div>
                        
                        <div class="bg-soft-gradient p-3 rounded-4 mt-3">
                            <i class="bi bi-lightbulb-fill text-primary"></i> <strong class="small">Smart Insight</strong>
                            <p class="small mb-0 mt-1">
                                @if($retentionRate < 50)
                                    Focus on building stronger relationships with your students to improve retention.
                                @elseif($completionRate < 80)
                                    Your completion rate can be improved. Consider flexible rescheduling options.
                                @else
                                    Great job! Your high retention rate shows students love your teaching style.
                                @endif
                            </p>
                        </div>
                        
                        @if(count($subjectsTaught) > 0)
                            <div class="mt-3">
                                <i class="bi bi-tags text-primary"></i>
                                <span class="small text-secondary">Popular topics: 
                                    @foreach(array_slice($subjectsTaught, 0, 3) as $subject)
                                        <span class="badge bg-light text-dark ms-1">{{ $subject }}</span>
                                    @endforeach
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Earnings Chart & Recent Reviews -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between flex-wrap">
                        <h5 class="fw-bold"><i class="bi bi-credit-card me-2 text-primary"></i>Earnings Overview</h5>
                        @if($pendingPayout > 0)
                            <span class="earnings-badge">Pending payout: ${{ number_format($pendingPayout, 2) }}</span>
                        @endif
                    </div>
                    <canvas id="earningsChart" style="max-height: 220px; width:100%"></canvas>
                    <div class="row mt-3 text-center">
                        <div class="col-6 border-end">
                            <small class="text-secondary">This week</small>
                            <h6 class="mb-0 fw-bold text-primary">${{ number_format($thisWeekEarnings, 2) }}</h6>
                        </div>
                        <div class="col-6">
                            <small class="text-secondary">Last week</small>
                            <h6 class="mb-0 fw-bold">${{ number_format($lastWeekEarnings, 2) }}</h6>
                        </div>
                    </div>
                    <a href="#" class="btn btn-outline-custom w-100 mt-3 rounded-pill">Withdraw funds →</a>
                </div>
            </div>
            <div class="col-md-6">
                <div class="dashboard-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="fw-bold"><i class="bi bi-chat-quote me-2 text-primary"></i>Recent Student Reviews</h5>
                        <div>
                            <i class="bi bi-star-fill rating-star"></i>
                            <span class="fw-bold">{{ number_format($averageRating, 2) }}</span>
                            <span class="text-muted">({{ $totalReviews }} reviews)</span>
                        </div>
                    </div>
                    <div class="mt-3">
                        @forelse($recentReviews as $review)
                            <div class="review-chip p-3 mb-3">
                                <div class="d-flex gap-2 align-items-start">
                                    <div class="student-avatar-sm" style="width: 36px; height: 36px; font-size: 0.8rem; flex-shrink:0;">
                                        {{ substr($review->student->name ?? 'S', 0, 2) }}
                                    </div>
                                    <div>
                                        <strong>{{ $review->student->name ?? 'Anonymous Student' }}</strong>
                                        <div class="mb-1">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="bi bi-star-fill rating-star small {{ $i <= $review->rating ? '' : 'text-secondary opacity-50' }}"></i>
                                            @endfor
                                            <span class="text-muted small ms-2">{{ $review->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="small text-secondary mb-0">“{{ Str::limit($review->review ?? 'No review text provided.', 100) }}”</p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-chat-dots fs-1 text-muted"></i>
                                <p class="text-muted mt-2">No reviews yet. Complete more bookings!</p>
                            </div>
                        @endforelse
                    </div>
                    @if($totalReviews > 3)
                        <div class="mt-3 text-center">
                            <a href="{{ route('tutor.reviews') }}" class="small text-primary">View all {{ $totalReviews }} reviews →</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Active Students List -->
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between">
                        <h5 class="fw-bold"><i class="bi bi-mortarboard me-2 text-primary"></i>My Active Students ({{ $totalActiveStudents }})</h5>
                        @if($totalActiveStudents > 0)
                            <a href="#" class="small text-primary">Message all</a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr><th>Student</th><th>Total Sessions</th><th>Last Session</th><th>Next Session</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse($activeStudentsList as $studentData)
                                    @php $student = $studentData['student']; @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="student-avatar-sm">{{ substr($student->name ?? 'S', 0, 2) }}</div>
                                                <span class="fw-medium">{{ $student->name ?? 'Student' }}</span>
                                            </div>
                                        </td>
                                        <td>{{ $studentData['total_sessions'] ?? 0 }}</td>
                                        <td>
                                            @if($studentData['last_booking'])
                                                {{ Carbon\Carbon::parse($studentData['last_booking'])->diffForHumans() }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @if($studentData['next_session'] && $studentData['next_session']->start_date)
                                                {{ $studentData['next_session']->start_date->format('M d') }}@if($studentData['next_session']->tutor && $studentData['next_session']->tutor->available_from_label), {{ $studentData['next_session']->tutor->available_from_label }}@endif
                                            @else
                                                <span class="text-muted">No upcoming</span>
                                            @endif
                                        </td>
                                        <td><a href="#" class="btn btn-sm btn-soft-primary rounded-pill">Message</a></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <i class="bi bi-people fs-1 text-muted"></i>
                                            <p class="text-muted mt-2">No active students yet</p>
                                            <a href="#" class="btn btn-primary-custom btn-sm rounded-pill">Share your profile</a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($totalActiveStudents > 0)
                        <div class="bg-soft-gradient mt-2 p-3 rounded-4">
                            <i class="bi bi-robot text-primary"></i>
                            <strong>AI Tutor Assistant:</strong> 
                            {{ $totalActiveStudents }} active students - Keep them engaged with personalized follow-ups!
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-5">
                <div class="dashboard-card p-4 h-100">
                    <h5 class="fw-bold"><i class="bi bi-calendar-range me-2 text-primary"></i>Availability & Timezone</h5>
                    <div class="d-flex flex-wrap gap-2 my-3">
                        @forelse(array_slice($availableTimeSlots, 0, 6) as $slot)
                            <span class="badge bg-dark bg-opacity-10 p-2 rounded-pill">{{ $slot }}</span>
                        @empty
                            <span class="text-muted">No availability set</span>
                            <a href="#" class="btn btn-sm btn-primary-custom rounded-pill">Set Availability</a>
                        @endforelse
                    </div>
                    <p class="small text-secondary"><i class="bi bi-clock-history"></i> Timezone: GMT+5 (Karachi)</p>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span><i class="bi bi-piggy-bank"></i> Current balance:</span>
                        <strong class="text-primary">${{ number_format($totalEarnings, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span><i class="bi bi-calendar-week"></i> Pending payouts:</span>
                        <strong>${{ number_format($pendingPayout, 2) }}</strong>
                    </div>
                    <div class="mt-3">
                        <div class="progress progress-custom">
                            <div class="progress-bar" style="width:{{ min(100, ($totalProfiles > 0 ? 100 : 0)) }}%"></div>
                        </div>
                        <small class="text-secondary">{{ $approvedCount }} approved profiles | {{ $pendingCount }} pending</small>
                    </div>
                    <button class="btn btn-outline-custom w-100 mt-4 rounded-pill"><i class="bi bi-arrow-repeat"></i> Sync Calendar</button>
                </div>
            </div>
        </div>

        <!-- footer -->
        <footer class="mt-5 pt-3 text-center text-secondary small d-flex justify-content-between flex-wrap">
            <span><i class="bi bi-shield-check"></i> secure & verified tutor</span>
            <span>📞 MentorAI support 24/7 | Real-time analytics</span>
        </footer>
    </div>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        sidebar.classList.toggle('open');
        overlay.classList.toggle('active');
    }
    
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const menuBtn = document.getElementById('menuToggle');
        if (window.innerWidth <= 992 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
            toggleSidebar();
        }
    });
    
    // Earnings Chart (Weekly earnings from database)
    const ctx = document.getElementById('earningsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: {!! json_encode($weekLabels) !!},
            datasets: [{
                label: 'Weekly Earnings ($)',
                data: {!! json_encode($weeklyEarnings) !!},
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,0.05)',
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#4f46e5',
                pointBorderColor: 'white',
                pointRadius: 5,
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: { callbacks: { label: (ctx) => `$${ctx.raw.toFixed(2)}` } }
            },
            scales: {
                y: { 
                    ticks: { callback: (value) => '$' + value },
                    beginAtZero: true
                }
            }
        }
    });
</script>
</body>
</html>
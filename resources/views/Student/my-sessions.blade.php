{{-- resources/views/student/my-sessions.blade.php --}}
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>MentorAI | My Sessions — Student Dashboard</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
        <!-- Star Rating CSS -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * { font-family: 'Inter', sans-serif; }
            body { background: #f4f7fc; overflow-x: hidden; }
            .dashboard-wrapper { display: flex; min-height: 100vh; }

            /* SIDEBAR */
            .sidebar {
                width: 280px;
                background: #0c1427;
                border-right: 1px solid rgba(255,255,255,0.08);
                position: fixed;
                height: 100vh;
                overflow-y: auto;
                z-index: 1000;
                box-shadow: 0 8px 30px rgba(0,0,0,0.2);
            }
            .sidebar::-webkit-scrollbar { width: 4px; }
            .sidebar::-webkit-scrollbar-track { background: #1e2538; }
            .sidebar::-webkit-scrollbar-thumb { background: #4f46e5; border-radius: 10px; }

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
                .sidebar {
                    transform: translateX(-100%);
                    position: fixed;
                    transition: transform 0.2s ease;
                    z-index: 1050;
                }
                .sidebar.open { transform: translateX(0); }
                .main-content { margin-left: 0; width: 100%; padding: 1.2rem; }
                .mobile-top-bar { display: flex; align-items: center; justify-content: space-between; }
                .overlay {
                    position: fixed; top:0; left:0; width:100%; height:100%;
                    background: rgba(0,0,0,0.4); z-index: 1040; display: none;
                }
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
            .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; }
            .sidebar .nav-link.active, .sidebar .nav-link:hover {
                background: rgba(79,70,229,0.2);
                color: white;
            }
            .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: white; }
            .sidebar-brand { color: white !important; }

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
            .session-card { transition: all 0.3s ease; }
            .session-card:hover { transform: translateX(5px); }

            .countdown-timer {
                font-weight: 700;
                background: linear-gradient(135deg, #4f46e5, #7c3aed);
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
                font-size: 1.1rem;
            }

            .badge-status {
                padding: 0.5rem 1rem;
                border-radius: 50px;
                font-weight: 600;
                font-size: 0.75rem;
            }
            .badge-active    { background: linear-gradient(135deg, #10b981, #059669); color: white; }
            .badge-completed { background: #3b82f6; color: white; }
            .badge-rejected  { background: #ef4444; color: white; }
            .badge-cancelled { background: #6b7280; color: white; }
            .badge-requested { background: #f59e0b; color: white; }

            .nav-tabs {
                border-bottom: 2px solid #e5e7eb !important;
                gap: 0.5rem;
                flex-wrap: wrap;
            }
            .nav-tabs .nav-link {
                border: none !important;
                font-weight: 600;
                color: #6b7280;
                padding: 0.75rem 1.5rem;
                border-radius: 12px 12px 0 0 !important;
                transition: all 0.2s;
                background: transparent !important;
            }
            .nav-tabs .nav-link:hover {
                color: #4f46e5;
                background: #f3f4f6 !important;
                border-color: transparent !important;
            }
            .nav-tabs .nav-link.active {
                color: #4f46e5 !important;
                background: white !important;
                border-bottom: 3px solid #4f46e5 !important;
                border-color: transparent !important;
            }
            .nav-tabs .nav-item.show .nav-link,
            .nav-tabs .nav-link.active {
                border-color: transparent transparent #4f46e5 !important;
            }

            /* ===== Today's Class tab ===== */
            .today-card { border: 2px solid #e5e7eb; transition: border-color .3s, box-shadow .3s; }
            .today-card.state-soon  { border-color: #f59e0b; }
            .today-card.state-live  { border-color: #10b981; box-shadow: 0 0 0 4px rgba(16,185,129,.15); }
            .today-card.state-ended { border-color: #9ca3af; opacity: .85; }
            .badge-soon  { background: #f59e0b; color: #fff; }
            .badge-live  { background: linear-gradient(135deg,#ef4444,#dc2626); color: #fff; animation: livePulse 1.4s infinite; }
            .badge-ended { background: #6b7280; color: #fff; }
            @keyframes livePulse { 0%,100% { opacity: 1; } 50% { opacity: .55; } }
            .today-timer { font-family: 'Courier New', monospace; letter-spacing: 2px; color: #4f46e5; }
            .state-live .today-timer  { color: #059669; }
            .state-ended .today-timer { color: #6b7280; font-size: 1.1rem !important; letter-spacing: 0; }
            .btn-join-today:disabled { background: #d1d5db; border-color: #d1d5db; color: #6b7280; cursor: not-allowed; }
            .info-row { display: flex; justify-content: space-between; gap: .5rem; padding: .35rem 0; border-bottom: 1px dashed #e5e7eb; font-size: .85rem; }
            .info-row:last-child { border-bottom: none; }
            .info-row span:first-child { color: #6b7280; }
            .info-row span:last-child { font-weight: 600; text-align: right; }

            /* ===== Countdown boxes (Days / Hours / Min / Sec) ===== */
            .cd-wrap { display: flex; justify-content: center; gap: .45rem; flex-wrap: wrap; }
            .cd-seg { min-width: 58px; padding: .4rem .3rem; border-radius: 14px; background: #eef2ff; text-align: center; }
            .cd-seg b { display: block; font-size: 1.5rem; line-height: 1.1; font-family: 'Courier New', monospace; color: #4f46e5; }
            .cd-seg small { display: block; font-size: .62rem; text-transform: uppercase; letter-spacing: .5px; color: #6b7280; }
            .state-live .cd-seg { background: #d1fae5; }
            .state-live .cd-seg b { color: #059669; }
            .state-ended .cd-seg { background: #f3f4f6; }
            .state-ended .cd-seg b { color: #6b7280; }
            .cd-text { font-weight: 700; color: #6b7280; }
            .live-progress { height: 6px; border-radius: 10px; background: #e5e7eb; overflow: hidden; margin-top: .6rem; }
            .live-progress > div { height: 100%; width: 0; background: linear-gradient(90deg,#10b981,#059669); transition: width 1s linear; }

            .tab-count {
                display: inline-block;
                background: #e5e7eb;
                border-radius: 20px;
                padding: 0.15rem 0.6rem;
                font-size: 0.75rem;
                margin-left: 0.5rem;
                color: #374151;
            }
            .nav-tabs .nav-link.active .tab-count {
                background: #4f46e5;
                color: white;
            }

            .tutor-avatar-lg {
                width: 80px; height: 80px;
                border-radius: 50%;
                object-fit: cover;
                border: 3px solid #4f46e5;
            }
            .detail-box {
                background: #f9fafb;
                border-radius: 16px;
                padding: 1rem;
            }
            .modal-content { border-radius: 28px !important; border: none !important; }
            .btn-join-session {
                background: linear-gradient(135deg, #4f46e5, #7c3aed);
                border: none;
                border-radius: 50px;
                padding: 0.5rem 1.5rem;
                font-weight: 600;
                transition: all 0.3s;
            }
            .btn-join-session:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 25px -5px rgba(79,70,229,0.4);
            }
            .empty-state {
                text-align: center;
                padding: 3rem;
                background: #f9fafb;
                border-radius: 24px;
            }
            .badge-subject {
                background: #eef2ff;
                color: #4f46e5;
                padding: 0.2rem 0.6rem;
                border-radius: 20px;
                font-size: 0.7rem;
                font-weight: 600;
            }
            .btn-outline-custom {
                border: 2px solid #4f46e5;
                color: #4f46e5;
                border-radius: 50px;
                font-weight: 600;
                transition: all 0.2s;
            }
            .btn-outline-custom:hover {
                background: #4f46e5;
                color: white;
            }
            
            /* Review Button Styles */
            .btn-review {
                background: linear-gradient(135deg, #f59e0b, #d97706);
                border: none;
                border-radius: 50px;
                padding: 0.5rem 1rem;
                font-weight: 600;
                transition: all 0.3s;
                color: white;
            }
            .btn-review:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 25px -5px rgba(245, 158, 11, 0.4);
                color: white;
            }
            .btn-review-view {
                background: linear-gradient(135deg, #10b981, #059669);
                border: none;
                border-radius: 50px;
                padding: 0.5rem 1rem;
                font-weight: 600;
                transition: all 0.3s;
                color: white;
            }
            .btn-review-view:hover {
                transform: translateY(-2px);
                color: white;
            }
            
            /* Star Rating Styles */
            .star-rating {
                display: flex;
                flex-direction: row-reverse;
                justify-content: flex-end;
                gap: 0.3rem;
            }
            .star-rating input {
                display: none;
            }
            .star-rating label {
                font-size: 2rem;
                color: #ddd;
                cursor: pointer;
                transition: color 0.2s;
            }
            .star-rating label:hover,
            .star-rating label:hover ~ label,
            .star-rating input:checked ~ label {
                color: #ffc107;
            }
            .review-text {
                font-size: 0.9rem;
                line-height: 1.4;
                max-height: 100px;
                overflow-y: auto;
            }
            .review-badge {
                background: #fef3c7;
                color: #d97706;
                padding: 0.25rem 0.75rem;
                border-radius: 20px;
                font-size: 0.7rem;
                font-weight: 600;
            }
        </style>
    </head>
    <body>

    <div class="dashboard-wrapper">
        <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>

        <!-- SIDEBAR - with landing page footer colors (#0c1427) + matching accents -->
    @include('partials.sidebar-student')

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <div class="mobile-top-bar">
                <button class="btn btn-light border-0" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
                <div class="d-flex gap-2 align-items-center">
                    <i class="bi bi-bell fs-5 text-secondary"></i>
                    <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name) }}"
                        class="rounded-circle" width="36" height="36">
                </div>
            </div>

            <div class="mb-4">
                <h2 class="fw-bold mb-2">📚 My Learning Sessions</h2>
                <p class="text-secondary">Track all your booked sessions, join live classes, and review completed lessons</p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger rounded-4">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success rounded-4">{{ session('success') }}</div>
            @endif

            @php $hasToday = count($todayBookings) > 0; @endphp
            <ul class="nav nav-tabs mb-4" id="sessionTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $hasToday ? 'active' : '' }}" id="today-tab"
                            data-bs-toggle="tab" data-bs-target="#today"
                            type="button" role="tab"
                            aria-controls="today" aria-selected="{{ $hasToday ? 'true' : 'false' }}">
                        ⏰ Today's Class <span class="tab-count">{{ count($todayBookings) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="awaiting-tab"
                            data-bs-toggle="tab" data-bs-target="#awaiting"
                            type="button" role="tab"
                            aria-controls="awaiting" aria-selected="false">
                        💳 Awaiting Payment <span class="tab-count" style="{{ count($awaitingPaymentBookings) > 0 ? 'background:#f59e0b;color:#fff;' : '' }}">{{ count($awaitingPaymentBookings) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $hasToday ? '' : 'active' }}" id="active-tab"
                            data-bs-toggle="tab" data-bs-target="#active"
                            type="button" role="tab"
                            aria-controls="active" aria-selected="{{ $hasToday ? 'false' : 'true' }}">
                        🟢 Active <span class="tab-count">{{ count($activeBookings) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="completed-tab"
                            data-bs-toggle="tab" data-bs-target="#completed"
                            type="button" role="tab"
                            aria-controls="completed" aria-selected="false">
                        ✅ Completed <span class="tab-count">{{ count($completedBookings) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="requested-tab"
                            data-bs-toggle="tab" data-bs-target="#requested"
                            type="button" role="tab"
                            aria-controls="requested" aria-selected="false">
                        ⏳ Requested <span class="tab-count">{{ count($requestedBookings) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="rejected-tab"
                            data-bs-toggle="tab" data-bs-target="#rejected"
                            type="button" role="tab"
                            aria-controls="rejected" aria-selected="false">
                        ❌ Rejected <span class="tab-count">{{ count($rejectedBookings) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="cancelled-tab"
                            data-bs-toggle="tab" data-bs-target="#cancelled"
                            type="button" role="tab"
                            aria-controls="cancelled" aria-selected="false">
                        🚫 Cancelled <span class="tab-count">{{ count($cancelledBookings) }}</span>
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="sessionTabsContent">

                <!-- Today's Class Tab (NEW) -->
                <div class="tab-pane fade {{ $hasToday ? 'show active' : '' }}" id="today" role="tabpanel" aria-labelledby="today-tab">
                    @if($hasToday)
                        <div class="alert alert-info rounded-4 small d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                            <div>These classes start within the next 24 hours. The <strong>Join</strong> button is enabled automatically when the countdown reaches zero, then the time left in your class is shown.</div>
                        </div>
                        <div class="row g-4">
                            @foreach($todayBookings as $booking)
                                @php
                                    $tName = $booking->tutor->profile_name ?? ($booking->tutor->user->name ?? 'Tutor');
                                @endphp
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card today-card state-soon p-3"
                                         id="today-card-{{ $booking->id }}"
                                         data-booking-id="{{ $booking->id }}"
                                         data-start-ts="{{ $booking->win_start_ts }}"
                                         data-end-ts="{{ $booking->win_end_ts }}">

                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="badge-status badge-soon today-badge">
                                                <i class="bi bi-hourglass-split me-1"></i> <span class="today-badge-text">Starting Soon</span>
                                            </span>
                                            <small class="text-muted">Booking #{{ $booking->id }}</small>
                                        </div>

                                        <div class="text-center mb-3 p-3 rounded-3" style="background:linear-gradient(135deg,#f0f3ff,#ffffff);">
                                            <small class="text-muted d-block mb-1 today-label">⏰ Class starts in</small>
                                            <div class="today-timer-value cd-wrap my-2"><span class="cd-text">Loading...</span></div>
                                            <div class="live-progress d-none today-progress"><div></div></div>
                                            <small class="text-muted d-block mt-2">
                                                {{ $booking->win_date_text }} &middot;
                                                {{ $booking->win_start_text }} - {{ $booking->win_end_text }}
                                            </small>
                                        </div>

                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=8b5cf6&color=fff&name={{ urlencode($tName) }}"
                                                class="rounded-circle" width="50" height="50" alt="">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $tName }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>

                                        <div class="detail-box mb-3">
                                            <div class="info-row"><span>📖 Topic</span><span>{{ $booking->topic ?? 'General Session' }}</span></div>
                                            <div class="info-row"><span>🕒 Class Time</span><span>{{ $booking->win_start_text }} - {{ $booking->win_end_text }}</span></div>
                                            <div class="info-row"><span>📆 Class Day</span><span>Day {{ $booking->win_day_number }} of {{ $booking->win_total_days }}</span></div>
                                            <div class="info-row"><span>📅 Course Dates</span><span>{{ $booking->start_date->format('M j') }} - {{ $booking->end_date->format('M j, Y') }}</span></div>
                                            <div class="info-row"><span>⏳ Days After This Class</span><span>{{ $booking->win_days_left }}</span></div>
                                            <div class="info-row"><span>📅 Duration</span><span>{{ $booking->duration_display ?? $booking->total_days . ' days' }}</span></div>
                                            <div class="info-row"><span>🗣️ Language</span><span>{{ $booking->tutor->language ?? 'English' }}</span></div>
                                            <div class="info-row"><span>🎓 Qualification</span><span>{{ $booking->tutor->qualification ?? 'Not specified' }}</span></div>
                                            <div class="info-row"><span>💰 Rate</span><span>${{ number_format($booking->tutor->hourly_rate ?? 0, 2) }}/hr</span></div>
                                            <div class="info-row"><span>💵 Total Paid/Due</span><span>${{ number_format($booking->total_amount ?? 0, 2) }}</span></div>
                                            @if(!empty($booking->message))
                                                <div class="info-row"><span>📝 Your Note</span><span>{{ \Illuminate\Support\Str::limit($booking->message, 60) }}</span></div>
                                            @endif
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button class="btn btn-join-session flex-grow-1 text-white"
                                                    onclick="viewBookingDetails({{ $booking->id }})">
                                                <i class="bi bi-info-circle"></i> Details
                                            </button>
                                            <button class="btn btn-success flex-grow-1 btn-join-today today-join-btn"
                                                    disabled
                                                    onclick="joinSession('{{ $booking->id }}')">
                                                <i class="bi bi-camera-video-fill"></i> Join
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-calendar-check fs-1 text-muted"></i>
                            <h5 class="mt-3">No Class Today</h5>
                            <p class="text-muted">you donot have any apporved class today see in  <strong>Active</strong> tab </p>
                        </div>
                    @endif
                </div>

                <!-- Awaiting Payment Tab (Safepay) -->
                <div class="tab-pane fade" id="awaiting" role="tabpanel" aria-labelledby="awaiting-tab">
                    @if(count($awaitingPaymentBookings) > 0)
                        <div class="alert alert-warning rounded-4 small d-flex align-items-center gap-2">
                            <i class="bi bi-hourglass-split fs-5"></i>
                            <div>Your tutor accepted these requests. <strong>Pay before the timer ends</strong> to confirm your sessions, otherwise the request is cancelled automatically.</div>
                        </div>
                        <div class="row g-4">
                            @foreach($awaitingPaymentBookings as $booking)
                                @php $tName = $booking->tutor->profile_name ?? ($booking->tutor->user->name ?? 'Tutor'); @endphp
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card p-3" style="border:2px solid #fde68a;">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="badge-status badge-requested"><i class="bi bi-credit-card me-1"></i> Payment required</span>
                                            <small class="text-muted">Booking #{{ $booking->id }}</small>
                                        </div>

                                        <div class="text-center mb-3 p-3 rounded-3" style="background:linear-gradient(135deg,#fffbeb,#ffffff);">
                                            <small class="text-muted d-block mb-1">⏳ Pay within</small>
                                            <div class="fs-2 fw-bold pay-due" style="font-family:'Courier New',monospace;letter-spacing:2px;color:#b45309;"
                                                 data-due="{{ optional($booking->payment_due_at)->timestamp }}">--:--:--</div>
                                            <small class="text-muted">Deadline: {{ optional($booking->payment_due_at)->format('M j, g:i A') }}</small>
                                        </div>

                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=f59e0b&color=fff&name={{ urlencode($tName) }}" class="rounded-circle" width="50" height="50" alt="">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $tName }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>

                                        <div class="detail-box mb-3">
                                            <div class="info-row"><span>📖 Topic</span><span>{{ $booking->topic ?? 'General Session' }}</span></div>
                                            <div class="info-row"><span>📅 Dates</span><span>{{ $booking->start_date->format('M j') }} - {{ $booking->end_date->format('M j, Y') }}</span></div>
                                            <div class="info-row"><span>⏳ Duration</span><span>{{ $booking->duration_display ?? $booking->total_days . ' days' }}</span></div>
                                            <div class="info-row"><span>💵 Amount</span><span class="text-primary">${{ number_format($booking->total_amount ?? 0, 2) }}</span></div>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <a href="{{ route('student.pay.show', $booking->id) }}" class="btn btn-success flex-grow-1 fw-semibold">
                                                <i class="bi bi-lock-fill"></i> Pay Now
                                            </a>
                                            <button class="btn btn-outline-danger" onclick="cancelBooking({{ $booking->id }})" title="Cancel this request">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-credit-card-2-front fs-1 text-muted"></i>
                            <h5 class="mt-3">Nothing to pay right now</h5>
                            <p class="text-muted">When a tutor accepts your request, you will be able to pay for it here.</p>
                        </div>
                    @endif
                </div>

                <!-- Active Sessions Tab -->
                <div class="tab-pane fade {{ $hasToday ? '' : 'show active' }}" id="active" role="tabpanel" aria-labelledby="active-tab">
                    @if(count($activeBookings) > 0)
                        <div class="row g-4">
                            @foreach($activeBookings as $booking)
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="badge-status badge-active">
                                                <i class="bi bi-play-circle-fill me-1"></i> Active
                                            </span>
                                            <button class="btn btn-sm btn-link text-danger p-0" onclick="cancelBooking({{ $booking->id }})">
                                                <i class="bi bi-x-circle"></i> Cancel
                                            </button>
                                        </div>

                                        <div class="text-center mb-3 p-3 rounded-3" style="background:linear-gradient(135deg,#f0f3ff,#ffffff);">
                                            <small class="text-muted d-block mb-1">⏰ {{ $booking->win_day_number > 1 ? 'Next class starts in' : 'Session starts in' }}</small>
                                            <div class="cd-wrap my-2 active-countdown"
                                                 id="countdown-{{ $booking->id }}"
                                                 data-start-ts="{{ $booking->win_start_ts }}">
                                                <span class="cd-text">Calculating...</span>
                                            </div>
                                            <small class="text-muted">
                                                {{ $booking->win_date_text }} &middot; {{ $booking->win_start_text }} - {{ $booking->win_end_text }}
                                            </small>
                                        </div>

                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=8b5cf6&color=fff&name={{ urlencode($booking->tutor->profile_name ?? $booking->tutor->user->name) }}"
                                                class="rounded-circle" width="50" height="50">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $booking->tutor->profile_name ?? $booking->tutor->user->name }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>

                                        <div class="detail-box mb-3">
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <small class="text-muted d-block">📖 Topic</small>
                                                    <strong class="small">{{ $booking->topic ?? 'General Session' }}</strong>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted d-block">💰 Rate</small>
                                                    <strong>${{ number_format($booking->tutor->hourly_rate ?? 0, 2) }}/hr</strong>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <small class="text-muted d-block">📅 Duration</small>
                                                    <strong>{{ $booking->duration_display ?? $booking->total_days . ' days' }}</strong>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button class="btn btn-join-session flex-grow-1 text-white"
                                                    onclick="viewBookingDetails({{ $booking->id }})">
                                                <i class="bi bi-info-circle"></i> Details
                                            </button>
                                            <button class="btn btn-success flex-grow-1" disabled
                                                    title="Join opens when the class time starts">
                                                <i class="bi bi-camera-video-fill"></i> Join
                                            </button>
                                        </div>
                                        <small class="text-muted d-block text-center mt-2">
                                            This class moves to <strong>Today's Class</strong> 24 hours before it starts.
                                        </small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-calendar-x fs-1 text-muted"></i>
                            <h5 class="mt-3">No Active Sessions</h5>
                            <p class="text-muted">You don't have any upcoming sessions. Book a tutor to get started!</p>
                            <a href="{{ route('Student_find-tutors') }}" class="btn btn-primary">Find Tutors →</a>
                        </div>
                    @endif
                </div>

                <!-- Completed Sessions Tab - UPDATED WITH REVIEW BUTTONS -->
                <div class="tab-pane fade" id="completed" role="tabpanel" aria-labelledby="completed-tab">
                    @if(count($completedBookings) > 0)
                        <div class="row g-4">
                            @foreach($completedBookings as $booking)
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="badge-status badge-completed">
                                                <i class="bi bi-check-circle-fill me-1"></i> Completed
                                            </span>
                                            <small class="text-muted">{{ $booking->end_date_time->format('M j, Y') }}</small>
                                        </div>
                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=3b82f6&color=fff&name={{ urlencode($booking->tutor->profile_name ?? $booking->tutor->user->name) }}"
                                                class="rounded-circle" width="50" height="50">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $booking->tutor->profile_name ?? $booking->tutor->user->name }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>
                                        <div class="detail-box mb-3">
                                            <p class="mb-1"><strong>📖 Topic:</strong> {{ $booking->topic ?? 'General Session' }}</p>
                                            <p class="mb-0"><strong>📅 Date:</strong> {{ $booking->start_date_time->format('F j, Y') }}</p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-outline-custom flex-grow-1" onclick="viewBookingDetails({{ $booking->id }})">
                                                <i class="bi bi-eye"></i> Details
                                            </button>
                                            <button class="btn btn-review flex-grow-1" onclick="openReviewModal({{ $booking->id }})">
                                                <i class="bi bi-star-fill"></i> Write Review
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-folder2-open fs-1 text-muted"></i>
                            <h5 class="mt-3">No Completed Sessions</h5>
                            <p class="text-muted">Your completed sessions will appear here</p>
                        </div>
                    @endif
                </div>

                <!-- Requested Sessions Tab -->
                <div class="tab-pane fade" id="requested" role="tabpanel" aria-labelledby="requested-tab">
                    @if(count($requestedBookings) > 0)
                        <div class="row g-4">
                            @foreach($requestedBookings as $booking)
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="badge-status badge-requested">
                                                <i class="bi bi-clock-history me-1"></i> Pending Approval
                                            </span>
                                            <small class="text-muted">{{ $booking->created_at->format('M j, Y') }}</small>
                                        </div>
                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=f59e0b&color=fff&name={{ urlencode($booking->tutor->profile_name ?? $booking->tutor->user->name) }}"
                                                class="rounded-circle" width="50" height="50">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $booking->tutor->profile_name ?? $booking->tutor->user->name }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>
                                        <div class="detail-box mb-3">
                                            <p class="mb-1"><strong>📖 Topic:</strong> {{ $booking->topic ?? 'General Session' }}</p>
                                            <p class="mb-1"><strong>📅 Proposed Date:</strong> {{ \Carbon\Carbon::parse($booking->start_date)->format('F j, Y') }}</p>
                                            <p class="mb-0"><strong>💬 Message:</strong> {{ Str::limit($booking->message ?? 'No message', 50) }}</p>
                                        </div>
                                        <button class="btn btn-warning w-100 text-white" onclick="viewBookingDetails({{ $booking->id }})">
                                            <i class="bi bi-hourglass-split"></i> Check Status
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-envelope fs-1 text-muted"></i>
                            <h5 class="mt-3">No Pending Requests</h5>
                            <p class="text-muted">You haven't requested any sessions yet</p>
                        </div>
                    @endif
                </div>

                <!-- Rejected Sessions Tab -->
                <div class="tab-pane fade" id="rejected" role="tabpanel" aria-labelledby="rejected-tab">
                    @if(count($rejectedBookings) > 0)
                        <div class="row g-4">
                            @foreach($rejectedBookings as $booking)
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card p-3 opacity-75">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="badge-status badge-rejected">
                                                <i class="bi bi-x-circle-fill me-1"></i> Rejected
                                            </span>
                                            <small class="text-muted">
                                                {{ $booking->rejected_at ? $booking->rejected_at->format('M j, Y') : '' }}
                                            </small>
                                        </div>
                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=ef4444&color=fff&name={{ urlencode($booking->tutor->profile_name ?? $booking->tutor->user->name) }}"
                                                class="rounded-circle" width="50" height="50">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $booking->tutor->profile_name ?? $booking->tutor->user->name }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>
                                        <div class="detail-box mb-3">
                                            <p class="mb-1"><strong>📖 Topic:</strong> {{ $booking->topic ?? 'General Session' }}</p>
                                            <p class="mb-0"><strong>⚠️ Reason:</strong> {{ $booking->cancellation_reason ?? 'Tutor unavailable' }}</p>
                                        </div>
                                        <a href="{{ route('Student_find-tutors') }}" class="btn btn-outline-custom w-100">
                                            <i class="bi bi-search"></i> Find Another Tutor
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-check-circle fs-1 text-muted"></i>
                            <h5 class="mt-3">No Rejected Sessions</h5>
                            <p class="text-muted">All your session requests have been processed</p>
                        </div>
                    @endif
                </div>

                <!-- Cancelled Sessions Tab -->
                <div class="tab-pane fade" id="cancelled" role="tabpanel" aria-labelledby="cancelled-tab">
                    @if(count($cancelledBookings) > 0)
                        <div class="row g-4">
                            @foreach($cancelledBookings as $booking)
                                <div class="col-md-6 col-xl-4">
                                    <div class="dashboard-card session-card p-3 opacity-50">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="badge-status badge-cancelled">
                                                <i class="bi bi-slash-circle me-1"></i> Cancelled
                                            </span>
                                            <small class="text-muted">Cancelled</small>
                                        </div>
                                        <div class="d-flex gap-3 align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?background=6b7280&color=fff&name={{ urlencode($booking->tutor->profile_name ?? $booking->tutor->user->name) }}"
                                                class="rounded-circle" width="50" height="50">
                                            <div>
                                                <h6 class="fw-bold mb-0">{{ $booking->tutor->profile_name ?? $booking->tutor->user->name }}</h6>
                                                <span class="badge-subject">{{ $booking->tutor->subject_category ?? 'General' }}</span>
                                            </div>
                                        </div>
                                        <div class="detail-box mb-3">
                                            <p class="mb-1"><strong>📖 Topic:</strong> {{ $booking->topic ?? 'General Session' }}</p>
                                            <p class="mb-0"><strong>📅 Original Date:</strong> {{ \Carbon\Carbon::parse($booking->start_date)->format('F j, Y') }}</p>
                                        </div>
                                        <a href="{{ route('Student_find-tutors') }}" class="btn btn-outline-custom w-100">
                                            <i class="bi bi-calendar-plus"></i> Book New Session
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-calendar-check fs-1 text-muted"></i>
                            <h5 class="mt-3">No Cancelled Sessions</h5>
                            <p class="text-muted">You haven't cancelled any sessions</p>
                        </div>
                    @endif
                </div>

            </div>

            <footer class="mt-5 pt-3 text-center text-secondary small">
                <i class="bi bi-shield-check"></i> Secure payments · 24/7 AI support · Global tutors network
            </footer>
        </div>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal fade" id="bookingDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">📋 Session Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="bookingDetailsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 text-muted">Loading details...</p>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-star-fill text-warning"></i> Rate Your Session
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="reviewModalContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 text-muted">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ── Sidebar toggle ───────────────────────────────────────────
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('mobileOverlay').classList.toggle('active');
        }
        window.addEventListener('resize', function () {
            if (window.innerWidth > 992) {
                document.getElementById('sidebar').classList.remove('open');
                document.getElementById('mobileOverlay').classList.remove('active');
            }
        });

        // ── Shared helpers ───────────────────────────────────────────
        // Server time se offset: user ki device ghari galat ho to bhi countdown sahi rahe.
        var SERVER_OFFSET = {{ (int) $serverNow }} - Math.floor(Date.now() / 1000);
        function serverNowTs() { return Math.floor(Date.now() / 1000) + SERVER_OFFSET; }
        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function fmtHMS(sec) {
            var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
            return pad2(h) + ':' + pad2(m) + ':' + pad2(s);
        }

        // Days / Hours / Min / Sec boxes. showDays = true => 2 Days 05 Hours 12 Min 30 Sec
        function renderBoxes(el, sec, showDays) {
            sec = Math.max(0, sec);
            var d = Math.floor(sec / 86400);
            var h = Math.floor((sec % 86400) / 3600);
            var m = Math.floor((sec % 3600) / 60);
            var s = sec % 60;
            var seg = function (v, l) { return '<div class="cd-seg"><b>' + pad2(v) + '</b><small>' + l + '</small></div>'; };
            var html = '';
            if (showDays && d > 0) { html += '<div class="cd-seg"><b>' + d + '</b><small>' + (d === 1 ? 'Day' : 'Days') + '</small></div>'; }
            // Din wali countdown mein hours hamesha dikhao; baqi mein hours tab dikhao jab 0 se zyada hon
            if ((showDays && d > 0) || sec >= 3600 || !showDays) { html += seg(showDays && d > 0 ? h : Math.floor(sec / 3600), 'Hours'); }
            html += seg(m, 'Min') + seg(s, 'Sec');
            if (el._last !== html) { el.innerHTML = html; el._last = html; }
        }

        function reloadKeepTab() {
            var active = document.querySelector('#sessionTabs .nav-link.active');
            var target = active ? active.getAttribute('data-bs-target') : '';
            if (target) { window.location.hash = target; }
            window.location.reload();
        }

        // ── Active tab: class kitne din / ghante baad (24h reh jayen to Today's Class mein chali jati hai) ──
        function updateActiveCountdowns() {
            var now = serverNowTs();
            document.querySelectorAll('.active-countdown').forEach(function (el) {
                var diff = parseInt(el.dataset.startTs, 10) - now;
                if (diff < 86400 - 2) {
                    // 24 ghante se kam reh gaye -> page reload, card Today's Class tab mein aa jayega
                    reloadKeepTab();
                    return;
                }
                renderBoxes(el, diff, true);
            });
        }
        setInterval(updateActiveCountdowns, 1000);
        updateActiveCountdowns();

        // ── Today's class: countdown -> Join enable -> class ka bacha hua waqt ──
        function updateTodayCards() {
            var now = serverNowTs();
            document.querySelectorAll('.today-card').forEach(function (card) {
                var start = parseInt(card.dataset.startTs, 10);
                var end   = parseInt(card.dataset.endTs, 10);

                var badge    = card.querySelector('.today-badge');
                var badgeTx  = card.querySelector('.today-badge-text');
                var label    = card.querySelector('.today-label');
                var timer    = card.querySelector('.today-timer-value');
                var joinBtn  = card.querySelector('.today-join-btn');
                var progWrap = card.querySelector('.today-progress');
                var progBar  = progWrap.firstElementChild;

                card.classList.remove('state-soon', 'state-live', 'state-ended');
                badge.classList.remove('badge-soon', 'badge-live', 'badge-ended');

                if (now < start) {
                    // ---- class abhi shuru nahi hui ----
                    card.classList.add('state-soon');
                    badge.classList.add('badge-soon');
                    badgeTx.textContent = 'Starting Soon';
                    label.textContent = '⏰ Class starts in';
                    renderBoxes(timer, start - now, false);
                    progWrap.classList.add('d-none');
                    joinBtn.disabled = true;
                    joinBtn.title = 'Join will be enabled when the class time starts';
                } else if (now < end) {
                    // ---- time 0 ho gaya: class live, ab class ka bacha hua waqt chalega ----
                    card.classList.add('state-live');
                    badge.classList.add('badge-live');
                    badgeTx.textContent = 'LIVE NOW';
                    label.textContent = '🟢 Class in progress - time left';
                    renderBoxes(timer, end - now, false);
                    progWrap.classList.remove('d-none');
                    progBar.style.width = Math.min(100, ((now - start) / (end - start)) * 100) + '%';
                    joinBtn.disabled = false;
                    joinBtn.title = '';
                } else {
                    // ---- class khatam ----
                    card.classList.add('state-ended');
                    badge.classList.add('badge-ended');
                    badgeTx.textContent = 'Class ended';
                    label.textContent = '✅ This class has finished';
                    timer.innerHTML = '<span class="cd-text">See you next class</span>';
                    timer._last = null;
                    progWrap.classList.add('d-none');
                    joinBtn.disabled = true;
                    // thodi der baad reload: agli class Active/Today mein, ya booking Completed mein chali jaye
                    if (now >= end + 5) { reloadKeepTab(); }
                }
            });
        }
        setInterval(updateTodayCards, 1000);
        updateTodayCards();

        // ── Awaiting-payment countdowns ──────────────────────────────
        function updatePayTimers() {
            var now = serverNowTs();
            document.querySelectorAll('.pay-due').forEach(function (el) {
                var left = parseInt(el.dataset.due, 10) - now;
                if (isNaN(left)) { el.textContent = '-'; return; }
                if (left <= 0) { el.textContent = 'Expired'; el.style.color = '#b91c1c'; return; }
                el.textContent = fmtHMS(left);
            });
        }
        setInterval(updatePayTimers, 1000);
        updatePayTimers();

        // ── Safepay status auto-sync (Back button / band tab ke baad bhi status theek) ──
        (function () {
            var SYNC_URL = "{{ route('student.payments.sync') }}";
            var BASE = "{{ app(\App\Services\PaymentService::class)->pollSummary((int) $user->id)['state'] }}";
            var busy = false;
            function check() {
                if (busy) { return; }
                busy = true;
                fetch(SYNC_URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (d) {
                        busy = false;
                        if (d && d.state && d.state !== BASE) {
                            // current tab yaad rakho, phir reload
                            var active = document.querySelector('#sessionTabs .nav-link.active');
                            var target = active ? active.getAttribute('data-bs-target') : '';
                            window.location.hash = target || '';
                            window.location.reload();
                        }
                    })
                    .catch(function () { busy = false; });
            }
            setInterval(function () { if (!document.hidden) { check(); } }, 6000);
            window.addEventListener('pageshow', function (e) { if (e.persisted) { check(); } });
            document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
        })();

        // ── Cancel booking ───────────────────────────────────────────
        function cancelBooking(bookingId) {
            if (!confirm('Are you sure you want to cancel this session? This action cannot be undone.')) return;

            fetch(`/student/cancel-booking/${bookingId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    alert('Session cancelled successfully');
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(function () { alert('An error occurred. Please try again.'); });
        }

        // ── View booking details ──────────────────────────────────────
        function viewBookingDetails(bookingId) {
            var modal = new bootstrap.Modal(document.getElementById('bookingDetailsModal'));
            document.getElementById('bookingDetailsContent').innerHTML =
                '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Loading details...</p></div>';
            modal.show();

            fetch(`/student/booking-details/${bookingId}`)
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    if (!data.success) {
                        document.getElementById('bookingDetailsContent').innerHTML =
                            '<div class="alert alert-danger">Could not load booking: ' + (data.error || 'Unknown error') + '</div>';
                        return;
                    }

                    var b = data.booking;
                    var tutorName = (b.tutor.profile_name || b.tutor.user.name) || 'Tutor';

                    document.getElementById('bookingDetailsContent').innerHTML = `
                        <div class="row g-3">
                            <div class="col-md-4 text-center">
                                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&size=80&name=${encodeURIComponent(tutorName)}"
                                    class="tutor-avatar-lg mb-3" alt="${tutorName}">
                                <h5 class="fw-bold">${tutorName}</h5>
                                <span class="badge-subject">${b.tutor.subject_category || 'General'}</span>
                                <div class="mt-2 text-warning">
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-half"></i>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="detail-box mb-3">
                                    <h6 class="fw-bold mb-3">Session Information</h6>
                                    <p class="mb-1"><strong>📖 Topic:</strong> ${b.topic || 'General Session'}</p>
                                    <p class="mb-1"><strong>📅 Start Date:</strong> ${b.start_date_formatted}</p>
                                    <p class="mb-1"><strong>📅 End Date:</strong> ${b.end_date_formatted}</p>
                                    <p class="mb-1"><strong>🕒 Class Time:</strong> ${b.class_time_formatted || 'Not specified'}</p>
                                    <p class="mb-1"><strong>💰 Total Amount:</strong> $${parseFloat(b.total_amount || 0).toFixed(2)}</p>
                                    <p class="mb-0"><strong>📝 Message:</strong> ${b.message || 'No message provided'}</p>
                                </div>
                                <div class="detail-box">
                                    <h6 class="fw-bold mb-3">Tutor Details</h6>
                                    <p class="mb-1"><strong>🎓 Qualification:</strong> ${b.tutor.qualification || 'Not specified'}</p>
                                    <p class="mb-1"><strong>⭐ Experience:</strong> ${b.tutor.experience_years || 0} years</p>
                                    <p class="mb-1"><strong>🗣️ Languages:</strong> ${b.tutor.language || 'English'}</p>
                                    <p class="mb-0"><strong>📧 Email:</strong> ${b.tutor.user.email}</p>
                                </div>
                            </div>
                        </div>`;
                })
                .catch(function (err) {
                    console.error('Booking details error:', err);
                    document.getElementById('bookingDetailsContent').innerHTML =
                        '<div class="alert alert-danger">Error loading booking details. Please try again.</div>';
                });
        }

        // ── Join session ─────────────────────────────────────────────
        function joinSession(bookingId) {
            window.open('/session/room/' + bookingId, '_blank');
        }

        // ── REVIEW FUNCTIONALITY ─────────────────────────────────────
        let currentBookingId = null;

        async function openReviewModal(bookingId) {
            currentBookingId = bookingId;
            const modal = new bootstrap.Modal(document.getElementById('reviewModal'));
            const modalContent = document.getElementById('reviewModalContent');
            
            modalContent.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Loading session details...</p>
                </div>
            `;
            modal.show();
            
            try {
                const response = await fetch(`/student/review-form/${bookingId}`);
                const data = await response.json();
                
                if (!data.success) {
                    if (data.already_reviewed) {
                        modalContent.innerHTML = `
                            <div class="text-center py-3">
                                <i class="bi bi-check-circle-fill text-success fs-1"></i>
                                <h5 class="mt-3">You've Already Reviewed This Session</h5>
                                <div class="mt-3 p-3 bg-light rounded">
                                    <div class="text-warning mb-2">
                                        ${'⭐'.repeat(data.review.rating)}${'☆'.repeat(5 - data.review.rating)}
                                    </div>
                                    <p class="review-text">${escapeHtml(data.review.review || 'No comment provided')}</p>
                                    <small class="text-muted">Reviewed on ${data.review.created_at}</small>
                                </div>
                                <button class="btn btn-secondary mt-3" data-bs-dismiss="modal">Close</button>
                            </div>
                        `;
                    } else {
                        modalContent.innerHTML = `
                            <div class="alert alert-danger m-3">${escapeHtml(data.error)}</div>
                        `;
                    }
                    return;
                }
                
                const booking = data.booking;
                modalContent.innerHTML = `
                    <div class="text-center mb-3">
                        <img src="https://ui-avatars.com/api/?background=f59e0b&color=fff&size=60&name=${encodeURIComponent(booking.tutor_name)}"
                            class="rounded-circle mb-2" width="60" height="60">
                        <h5 class="fw-bold mb-0">${escapeHtml(booking.tutor_name)}</h5>
                        <span class="badge-subject">${escapeHtml(booking.tutor_subject)}</span>
                        <p class="small text-muted mt-2">
                            <i class="bi bi-calendar"></i> ${booking.start_date}<br>
                            <i class="bi bi-book"></i> Topic: ${escapeHtml(booking.topic || 'General Session')}
                        </p>
                    </div>
                    
                    <form id="reviewForm">
                        <div class="mb-4 text-center">
                            <label class="form-label fw-bold mb-2">Your Rating</label>
                            <div class="star-rating d-flex justify-content-center">
                                <input type="radio" name="rating" value="5" id="star5"><label for="star5" class="fs-1">★</label>
                                <input type="radio" name="rating" value="4" id="star4"><label for="star4" class="fs-1">★</label>
                                <input type="radio" name="rating" value="3" id="star3"><label for="star3" class="fs-1">★</label>
                                <input type="radio" name="rating" value="2" id="star2"><label for="star2" class="fs-1">★</label>
                                <input type="radio" name="rating" value="1" id="star1"><label for="star1" class="fs-1">★</label>
                            </div>
                            <div id="ratingError" class="text-danger small mt-1 d-none">Please select a rating</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Your Review (Optional)</label>
                            <textarea name="review" class="form-control rounded-3" rows="4"
                                    placeholder="Share your learning experience... How was the tutor? What did you learn?"></textarea>
                        </div>
                        
                        <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                        
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-secondary flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-review flex-grow-1">
                                <i class="bi bi-send"></i> Submit Review
                            </button>
                        </div>
                    </form>
                `;
                
                // Add star rating interaction
                const stars = document.querySelectorAll('.star-rating label');
                stars.forEach(star => {
                    star.addEventListener('click', function() {
                        const ratingInput = document.querySelector(`input[name="rating"]:checked`);
                        if (ratingInput) {
                            document.getElementById('ratingError').classList.add('d-none');
                        }
                    });
                });
                
                // Handle form submission
                document.getElementById('reviewForm').addEventListener('submit', async function(e) {
                    e.preventDefault();
                    
                    const rating = document.querySelector('input[name="rating"]:checked');
                    if (!rating) {
                        document.getElementById('ratingError').classList.remove('d-none');
                        return;
                    }
                    
                    const reviewText = document.querySelector('textarea[name="review"]').value;
                    const submitBtn = e.target.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Submitting...';
                    
                    try {
                        const response = await fetch(`/student/submit-review/${currentBookingId}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({
                                rating: parseInt(rating.value),
                                review: reviewText
                            })
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            modalContent.innerHTML = `
                                <div class="text-center py-4">
                                    <i class="bi bi-check-circle-fill text-success fs-1"></i>
                                    <h5 class="mt-3">Review Submitted Successfully!</h5>
                                    <p class="text-muted">Thank you for your feedback!</p>
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <div class="text-warning mb-2">
                                            ${'⭐'.repeat(result.review.rating)}${'☆'.repeat(5 - result.review.rating)}
                                        </div>
                                        <p class="review-text">${escapeHtml(result.review.review || 'No comment provided')}</p>
                                        <small class="text-muted">Submitted on ${result.review.created_at}</small>
                                    </div>
                                    <button class="btn btn-primary mt-3" data-bs-dismiss="modal">Close</button>
                                </div>
                            `;
                            
                            // Refresh the page after 2 seconds to update the UI
                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        } else {
                            throw new Error(result.error);
                        }
                    } catch (error) {
                        modalContent.innerHTML = `
                            <div class="alert alert-danger m-3">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                ${escapeHtml(error.message)}
                            </div>
                            <div class="text-center mb-3">
                                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        `;
                    } finally {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }
                });
                
            } catch (error) {
                modalContent.innerHTML = `
                    <div class="alert alert-danger m-3">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Failed to load review form. Please try again.
                    </div>
                `;
            }
        }
        
        // Helper function to escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // ── Restore tab from URL hash ────────────────────────────────
        var hash = window.location.hash;
        if (hash) {
            var tabBtn = document.querySelector('button[data-bs-target="' + hash + '"]');
            if (tabBtn) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
    </script>
    </body>
    </html>
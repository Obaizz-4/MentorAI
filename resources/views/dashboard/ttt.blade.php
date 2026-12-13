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
    .badge-tutor {
      background: #4f46e5;
      color: white;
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
    .rating-star-empty {
      color: #e2e8f0;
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
    .review-card {
      background: #f8fafc;
      border-radius: 20px;
      transition: all 0.2s;
      border: 1px solid #eef2ff;
    }
    .review-card:hover {
      background: white;
      box-shadow: 0 8px 20px rgba(0,0,0,0.05);
      border-color: #e0e7ff;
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
    .tutor-stats-value {
      font-size: 2rem;
      font-weight: 800;
      color: #0f172a;
    }
    .bg-soft-gradient {
      background: linear-gradient(145deg, #f1f5ff 0%, #ffffff 100%);
    }
    .welcome-gradient {
      background: linear-gradient(120deg, #ffffff, #f8fafc);
      border-radius: 32px;
    }
    .profile-tab {
      cursor: pointer;
      transition: all 0.2s;
    }
    .profile-tab.active {
      background: #4f46e5 !important;
      color: white !important;
    }
    .profile-tab.active .badge {
      background: white !important;
      color: #4f46e5 !important;
    }
    .modal-90w {
      max-width: 90% !important;
    }
    .rating-filter-btn {
      cursor: pointer;
      transition: all 0.2s;
    }
    .rating-filter-btn.active {
      background: #4f46e5 !important;
      color: white !important;
    }
  </style>
</head>
<body>
<div class="dashboard-wrapper">
  <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
  
 <!-- SIDEBAR - identical to student dashboard (#0c1427) -->
  <div class="sidebar" id="sidebar">
    <div class="p-4 pb-3">
      <div class="d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-braces-asterisk fs-3" style="color:#a78bfa;"></i>
        <span class="fw-bold fs-4 sidebar-brand">MentorAI</span>
        <span class="badge bg-primary rounded-pill ms-1" style="background:#4f46e5;">Tutor Pro</span>
      </div>
      <div class="profile-sidebar-card p-3 mb-4">
        <div class="d-flex align-items-center gap-3">
          <img src="https://placehold.co/56x56/4f46e5/white?text=JC" class="rounded-circle" width="52" height="52" style="border:2px solid #a78bfa;">
          <div>
            <h6 class="mb-0 text-white fw-bold">Prof. Jasim </h6>
            <small class="profile-text" style="color:#b0bcd0;">Mathematics & AI Tutor</small>
            <div><i class="bi bi-star-fill rating-star small"></i><i class="bi bi-star-fill rating-star small"></i><i class="bi bi-star-fill rating-star small"></i><i class="bi bi-star-fill rating-star small"></i><i class="bi bi-star-half rating-star small"></i> <span style="color:#b0bcd0;">4.9</span></div>
          </div>
        </div>
      </div>
      <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-calendar-week me-2"></i> My Schedule</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('tutor.bookings_requests') }}"><i class="bi bi-question-circle me-2"></i>Booking Requests</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('tutor.my_bookings') }}"><i class="bi bi-people me-2"></i> Active bookings</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('tutor.reviews') }}"><i class="bi bi-people me-2"></i> Reviews</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-people me-2"></i> My Students</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('tutor.messages') }}"><i class="bi bi-chat-dots me-2"></i> Messages</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-wallet2 me-2"></i> Earnings & Payouts</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-bar-chart me-2"></i> Performance Analytics</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('tutor.profiles') }}"><i class="bi bi-person-badge me-2"></i> Profiles</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-question-circle me-2"></i> Help & AI Support</a></li>
      </ul>
    </div>
    <div class="p-3 mt-auto">
      <div class="assistant-card-sidebar p-3 text-center">
        <i class="bi bi-cpu fs-4" style="color:#a78bfa;"></i>
        <p class="small mt-2 mb-0" style="color:#ccd9f0;">AI recommends: increase weekend availability → <strong style="color:white;">+23% bookings</strong></p>
      </div>
    </div>
  </div>

  <!-- MAIN DASHBOARD CONTENT -->
  <div class="main-content">
    <div class="mobile-top-bar">
      <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
      <div class="d-flex gap-2 align-items-center">
        <i class="bi bi-bell fs-5 text-secondary"></i>
        <img src="https://placehold.co/36x36/4f46e5/white?text={{ substr($userName, 0, 2) }}" class="rounded-circle" width="36" height="36">
      </div>
    </div>

    <!-- DASHBOARD SECTION -->
    <div id="dashboardSection">
      <!-- Welcome -->
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="welcome-gradient p-4 p-xl-4 d-flex flex-wrap justify-content-between align-items-center">
            <div>
              <h2 class="fw-bold mb-1">Welcome back, {{ $userName }}! 👨‍🏫</h2>
              <p class="text-secondary mb-0">Your tutoring impact is growing! You've helped {{ $activeStudents }} students improve their grades.</p>
            </div>
            <div class="mt-3 mt-sm-0">
              <a href="#" class="btn btn-primary-custom rounded-pill px-4 me-2"><i class="bi bi-plus-circle"></i> Set availability</a>
              <a href="#" class="btn btn-outline-custom rounded-pill px-4"><i class="bi bi-camera-video"></i> Start class now</a>
            </div>
          </div>
        </div>
      </div>

      <!-- STATS CARDS -->
      <div class="row g-4 mb-5">
        <div class="col-md-6 col-xl-3">
          <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
            <div><span class="text-secondary text-uppercase small fw-semibold">Total earnings</span><h2 class="fw-bold mt-1 mb-0">${{ number_format($totalEarnings, 0) }}</h2><small class="text-success"><i class="bi bi-arrow-up-short"></i> +18% vs last month</small></div>
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
            <div><span class="text-secondary text-uppercase small fw-semibold">Completed sessions</span><h2 class="fw-bold mt-1 mb-0">{{ $completedSessions }}</h2><small>This month: {{ $upcomingSessions }} upcoming</small></div>
            <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
            <div><span class="text-secondary text-uppercase small fw-semibold">Active students</span><h2 class="fw-bold mt-1 mb-0">{{ $activeStudents }}</h2><small>➕ {{ $recentBookings->where('status', 'approved')->count() }} new this week</small></div>
            <div class="stat-icon"><i class="bi bi-people"></i></div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
            <div><span class="text-secondary text-uppercase small fw-semibold">Rating (avg)</span><h2 class="fw-bold mt-1 mb-0">{{ number_format($averageRating, 2) }} <span class="fs-6">★</span></h2><small>from {{ $totalReviews }} reviews</small></div>
            <div class="stat-icon"><i class="bi bi-star-fill" style="color:#fbbf24;"></i></div>
          </div>
        </div>
      </div>

      <!-- Upcoming Bookings & Reviews Summary -->
      <div class="row g-4 mb-5">
        <div class="col-lg-7">
          <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h5 class="fw-bold mb-0"><i class="bi bi-calendar2-event me-2 text-primary"></i>Upcoming Sessions</h5>
              <span class="availability-tag"><i class="bi bi-check-circle-fill"></i> Available today</span>
            </div>
            <div class="list-group list-group-flush">
              @forelse($recentBookings->where('status', 'approved')->take(3) as $booking)
              <div class="d-flex align-items-center justify-content-between py-3 border-bottom booking-item px-2 rounded-3">
                <div class="d-flex gap-3">
                  <div class="bg-light rounded-3 p-2 text-center" style="min-width: 60px;">
                    <span class="fw-bold">{{ \Carbon\Carbon::parse($booking['start_date'])->format('D') }}</span><br>
                    <small>{{ \Carbon\Carbon::parse($booking['start_date'])->format('d') }}</small>
                  </div>
                  <div>
                    <h6 class="mb-0">{{ $booking['topic'] }}</h6>
                    <small>Student: {{ $booking['student_name'] }} · {{ \Carbon\Carbon::parse($booking['start_date'])->format('h:i A') }}</small>
                  </div>
                </div>
                <div><a href="#" class="btn btn-sm btn-soft-primary rounded-pill">Join Room <i class="bi bi-box-arrow-up-right"></i></a></div>
              </div>
              @empty
              <div class="text-center py-4">
                <i class="bi bi-calendar-x fs-1 text-muted"></i>
                <p class="text-muted mt-2">No upcoming sessions scheduled</p>
              </div>
              @endforelse
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="dashboard-card p-4 h-100">
            <h5 class="fw-bold"><i class="bi bi-graph-up me-2 text-primary"></i> AI Performance Insights</h5>
            <div class="mt-3">
              <div class="d-flex justify-content-between"><span>Response rate</span><span>98%</span></div>
              <div class="progress progress-custom mb-3"><div class="progress-bar" style="width:98%"></div></div>
              <div class="d-flex justify-content-between"><span>Student retention</span><span>87%</span></div>
              <div class="progress progress-custom mb-3"><div class="progress-bar" style="width:87%"></div></div>
              <div class="bg-soft-gradient p-3 rounded-4 mt-3">
                <i class="bi bi-lightbulb-fill text-primary"></i> <strong class="small">Smart recommendation</strong>
                <p class="small mb-0 mt-1">Based on your reviews, students appreciate your clear explanations. Consider creating video tutorials to attract more students.</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Reviews Summary -->
      <div class="row g-4 mb-5">
        <div class="col-12">
          <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
              <h5 class="fw-bold"><i class="bi bi-chat-quote me-2 text-primary"></i>Recent Student Reviews</h5>
              <a href="#" onclick="showSection('reviews'); return false;" class="btn btn-sm btn-outline-custom rounded-pill">View All {{ $totalReviews }} Reviews <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row">
              @forelse($allReviews->take(2) as $review)
              <div class="col-md-6 mb-3">
                <div class="review-card p-3">
                  <div class="d-flex gap-3 align-items-start">
                    <img src="https://placehold.co/44x44/4f46e5/white?text={{ substr($review['student_name'], 0, 1) }}" class="rounded-circle" width="44">
                    <div class="flex-grow-1">
                      <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <strong>{{ $review['student_name'] }}</strong>
                        <div>
                          @for($i = 1; $i <= 5; $i++)
                            @if($i <= $review['rating'])
                              <i class="bi bi-star-fill rating-star"></i>
                            @else
                              <i class="bi bi-star rating-star-empty"></i>
                            @endif
                          @endfor
                        </div>
                      </div>
                      <p class="small text-secondary mt-1 mb-1">"{{ Str::limit($review['review'], 100) }}"</p>
                      <small class="text-muted">
                        <i class="bi bi-calendar3"></i> {{ \Carbon\Carbon::parse($review['created_at'])->format('M d, Y') }}
                        @if($review['booking_details'])
                          · Booking: {{ $review['booking_details']['topic'] ?? 'N/A' }}
                        @endif
                      </small>
                    </div>
                  </div>
                </div>
              </div>
              @empty
              <div class="col-12 text-center py-4">
                <i class="bi bi-star fs-1 text-muted"></i>
                <p class="text-muted mt-2">No reviews yet. Complete more sessions to get feedback!</p>
              </div>
              @endforelse
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- REVIEWS & RATINGS SECTION (FULL DETAILS) -->
    <div id="reviewsSection" style="display: none;">
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
              <div>
                <h3 class="fw-bold"><i class="bi bi-star-fill text-warning me-2"></i> Reviews & Ratings</h3>
                <p class="text-secondary mb-0">Complete feedback from all your students across all profiles</p>
              </div>
              <div class="mt-2 mt-sm-0">
                <div class="bg-light rounded-3 p-2">
                  <span class="fw-bold fs-4 text-primary">{{ number_format($averageRating, 1) }}</span>
                  <span class="text-muted">/ 5.0</span>
                  <div class="small text-muted">Based on {{ $totalReviews }} reviews</div>
                </div>
              </div>
            </div>

            <!-- Rating Distribution -->
            <div class="row mb-4">
              <div class="col-md-6">
                <h6 class="fw-semibold mb-3">Rating Distribution</h6>
                @php
                  $distribution = [5,4,3,2,1];
                @endphp
                @foreach($distribution as $star)
                  @php
                    $count = $allReviews->where('rating', $star)->count();
                    $percentage = $totalReviews > 0 ? ($count / $totalReviews) * 100 : 0;
                  @endphp
                  <div class="d-flex align-items-center mb-2">
                    <div class="me-2" style="width: 60px;">
                      <span class="small">{{ $star }} <i class="bi bi-star-fill rating-star"></i></span>
                    </div>
                    <div class="flex-grow-1 me-2">
                      <div class="progress progress-custom" style="height: 8px;">
                        <div class="progress-bar" style="width: {{ $percentage }}%; background: #4f46e5;"></div>
                      </div>
                    </div>
                    <div class="small text-muted" style="width: 45px;">{{ $count }}</div>
                  </div>
                @endforeach
              </div>
              <div class="col-md-6">
                <h6 class="fw-semibold mb-3">Filter by Profile</h6>
                <div class="d-flex flex-wrap gap-2">
                  <button class="btn btn-sm btn-soft-primary profile-filter-btn active" data-profile="all">All Profiles ({{ $totalReviews }})</button>
                  @foreach($profiles as $profile)
                    <button class="btn btn-sm btn-outline-custom profile-filter-btn" data-profile="{{ $profile->id }}">
                      {{ $profile->profile_name ?? $profile->subject_category }} ({{ $reviewsByProfile[$profile->id]['review_count'] ?? 0 }})
                    </button>
                  @endforeach
                </div>
              </div>
            </div>

            <!-- Search and Filter -->
            <div class="row mb-4">
              <div class="col-md-6">
                <div class="input-group">
                  <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                  <input type="text" class="form-control border-0 bg-light" id="reviewSearch" placeholder="Search by student name or review content...">
                </div>
              </div>
              <div class="col-md-6">
                <div class="d-flex gap-2 justify-content-md-end">
                  <button class="btn btn-sm rating-filter-btn active" data-rating="all">All</button>
                  <button class="btn btn-sm rating-filter-btn" data-rating="5">5 ★</button>
                  <button class="btn btn-sm rating-filter-btn" data-rating="4">4 ★</button>
                  <button class="btn btn-sm rating-filter-btn" data-rating="3">3 ★</button>
                  <button class="btn btn-sm rating-filter-btn" data-rating="2">2 ★</button>
                  <button class="btn btn-sm rating-filter-btn" data-rating="1">1 ★</button>
                </div>
              </div>
            </div>

            <!-- Reviews List -->
            <div id="reviewsList">
              @foreach($allReviews as $review)
              <div class="review-card p-4 mb-3 review-item" data-rating="{{ $review['rating'] }}" data-profile="{{ $review['tutor_profile']['profile_name'] ?? '' }}" data-student="{{ strtolower($review['student_name']) }}" data-review="{{ strtolower($review['review']) }}">
                <div class="row align-items-start">
                  <div class="col-md-8">
                    <div class="d-flex align-items-start gap-3">
                      <img src="https://placehold.co/48x48/4f46e5/white?text={{ substr($review['student_name'], 0, 1) }}" class="rounded-circle" width="48">
                      <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                          <h6 class="mb-0 fw-bold">{{ $review['student_name'] }}</h6>
                          <div>
                            @for($i = 1; $i <= 5; $i++)
                              @if($i <= $review['rating'])
                                <i class="bi bi-star-fill rating-star"></i>
                              @else
                                <i class="bi bi-star rating-star-empty"></i>
                              @endif
                            @endfor
                          </div>
                        </div>
                        <p class="mb-2">{{ $review['review'] }}</p>
                        <div class="d-flex flex-wrap gap-3 small text-muted">
                          <span><i class="bi bi-calendar3"></i> {{ \Carbon\Carbon::parse($review['created_at'])->format('F d, Y') }}</span>
                          @if($review['tutor_profile'])
                          <span><i class="bi bi-person-badge"></i> Profile: {{ $review['tutor_profile']['profile_name'] ?? $review['tutor_profile']['subject_category'] }}</span>
                          @endif
                          @if($review['booking_details'])
                          <span><i class="bi bi-book"></i> Subject: {{ $review['booking_details']['topic'] }}</span>
                          @endif
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-4 mt-3 mt-md-0">
                    <button class="btn btn-sm btn-outline-custom w-100" onclick="showBookingDetails({{ $review['booking_id'] }}, '{{ addslashes($review['student_name']) }}', {{ $review['rating'] }})">
                      <i class="bi bi-info-circle"></i> View Booking Details
                    </button>
                  </div>
                </div>
              </div>
              @endforeach
            </div>

            @if($allReviews->isEmpty())
            <div class="text-center py-5">
              <i class="bi bi-chat-square-dots fs-1 text-muted"></i>
              <h5 class="mt-3 text-muted">No Reviews Yet</h5>
              <p class="text-secondary">Complete more sessions to receive feedback from your students!</p>
            </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- PROFILES SECTION -->
    <div id="profilesSection" style="display: none;">
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
              <div>
                <h3 class="fw-bold"><i class="bi bi-person-badge me-2 text-primary"></i> My Tutor Profiles</h3>
                <p class="text-secondary mb-0">Manage your teaching profiles and specializations</p>
              </div>
              <a href="#" class="btn btn-primary-custom rounded-pill mt-2 mt-sm-0"><i class="bi bi-plus-circle"></i> Create New Profile</a>
            </div>

            <div class="row">
              @forelse($profiles as $profile)
              <div class="col-md-6 col-lg-4 mb-4">
                <div class="dashboard-card p-3 h-100">
                  <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                      <h5 class="fw-bold mb-1">{{ $profile->profile_name ?? $profile->subject_category }}</h5>
                      <span class="badge 
                        @if($profile->status == 'approved') bg-success
                        @elseif($profile->status == 'pending') bg-warning
                        @else bg-danger
                        @endif">
                        {{ ucfirst($profile->status) }}
                      </span>
                    </div>
                    <div class="text-end">
                      <div class="fw-bold text-primary">${{ number_format($profile->hourly_rate ?? 0, 2) }}/hr</div>
                      <small class="text-muted">{{ $profile->experience_years ?? 0 }} years exp</small>
                    </div>
                  </div>
                  <p class="small text-secondary">{{ Str::limit($profile->description ?? 'No description', 100) }}</p>
                  <div class="d-flex justify-content-between align-items-center mt-2">
                    <div>
                      <i class="bi bi-star-fill rating-star"></i>
                      <span class="fw-semibold">{{ number_format($reviewsByProfile[$profile->id]['average_rating'] ?? 0, 1) }}</span>
                      <small class="text-muted">({{ $reviewsByProfile[$profile->id]['review_count'] ?? 0 }} reviews)</small>
                    </div>
                    <button class="btn btn-sm btn-outline-custom" onclick="showProfileReviews({{ $profile->id }})">
                      <i class="bi bi-star"></i> View Reviews
                    </button>
                  </div>
                </div>
              </div>
              @empty
              <div class="col-12 text-center py-5">
                <i class="bi bi-person-x fs-1 text-muted"></i>
                <h5 class="mt-3 text-muted">No Profiles Created</h5>
                <p class="text-secondary">Create your first tutor profile to start accepting students!</p>
              </div>
              @endforelse
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- BOOKINGS SECTION -->
    <div id="bookingsSection" style="display: none;">
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="dashboard-card p-4">
            <h3 class="fw-bold mb-4"><i class="bi bi-calendar-week me-2 text-primary"></i> All Bookings</h3>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Booking ID</th>
                    <th>Student</th>
                    <th>Topic</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Review</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $allBookings = App\Models\Booking::with(['student', 'review'])
                      ->whereIn('tutor_id', $profiles->pluck('id')->toArray())
                      ->orderBy('created_at', 'desc')
                      ->get();
                  @endphp
                  @forelse($allBookings as $booking)
                  <tr>
                    <td>#{{ $booking->id }}</td>
                    <td>{{ $booking->student->name ?? 'Unknown' }}</td>
                    <td>{{ Str::limit($booking->topic, 30) }}</td>
                    <td>{{ \Carbon\Carbon::parse($booking->start_date)->format('M d, Y') }}</td>
                    <td>${{ number_format($booking->total_amount, 2) }}</td>
                    <td>
                      <span class="badge 
                        @if($booking->status == 'completed') bg-success
                        @elseif($booking->status == 'approved') bg-primary
                        @elseif($booking->status == 'requested') bg-warning
                        @else bg-secondary
                        @endif">
                        {{ ucfirst($booking->status) }}
                      </span>
                    </td>
                    <td>
                      @if($booking->review)
                        <i class="bi bi-star-fill text-warning"></i> {{ $booking->review->rating }}/5
                      @else
                        <span class="text-muted">No review yet</span>
                      @endif
                    </td>
                  </tr>
                  @empty
                  <tr>
                    <td colspan="7" class="text-center py-4">No bookings found</td>
                  </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- EARNINGS SECTION -->
    <div id="earningsSection" style="display: none;">
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="dashboard-card p-4">
            <h3 class="fw-bold mb-4"><i class="bi bi-wallet2 me-2 text-primary"></i> Earnings Overview</h3>
            <div class="row">
              <div class="col-md-6">
                <canvas id="earningsChartDetail" style="max-height: 300px; width:100%"></canvas>
              </div>
              <div class="col-md-6">
                <div class="bg-soft-gradient p-4 rounded-4">
                  <h5 class="fw-bold">Total Earnings: <span class="text-primary">${{ number_format($totalEarnings, 2) }}</span></h5>
                  <hr>
                  <div class="d-flex justify-content-between mb-2">
                    <span>Completed Sessions:</span>
                    <strong>{{ $completedSessions }}</strong>
                  </div>
                  <div class="d-flex justify-content-between mb-2">
                    <span>Average per Session:</span>
                    <strong>${{ $completedSessions > 0 ? number_format($totalEarnings / $completedSessions, 2) : '0.00' }}</strong>
                  </div>
                  <div class="d-flex justify-content-between">
                    <span>Pending Payout:</span>
                    <strong>${{ number_format($totalEarnings * 0.15, 2) }}</strong>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- STUDENTS SECTION -->
    <div id="studentsSection" style="display: none;">
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="dashboard-card p-4">
            <h3 class="fw-bold mb-4"><i class="bi bi-people me-2 text-primary"></i> My Students</h3>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Sessions Completed</th>
                    <th>Total Spent</th>
                    <th>Average Rating</th>
                    <th>Last Session</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $studentsData = [];
                    foreach($allReviews as $review) {
                      $studentName = $review['student_name'];
                      if (!isset($studentsData[$studentName])) {
                        $studentsData[$studentName] = [
                          'name' => $studentName,
                          'email' => $review['student_email'],
                          'sessions' => 0,
                          'total_spent' => 0,
                          'ratings' => [],
                          'last_session' => null
                        ];
                      }
                      $studentsData[$studentName]['sessions']++;
                      $studentsData[$studentName]['ratings'][] = $review['rating'];
                      if ($review['booking_details'] && $review['booking_details']['start_date']) {
                        $sessionDate = \Carbon\Carbon::parse($review['booking_details']['start_date']);
                        if (!$studentsData[$studentName]['last_session'] || $sessionDate > $studentsData[$studentName]['last_session']) {
                          $studentsData[$studentName]['last_session'] = $sessionDate;
                        }
                      }
                      if ($review['booking_details'] && isset($review['booking_details']['total_amount'])) {
                        $studentsData[$studentName]['total_spent'] += $review['booking_details']['total_amount'];
                      }
                    }
                  @endphp
                  @forelse($studentsData as $student)
                  <tr>
                    <td><i class="bi bi-person-circle me-2"></i> {{ $student['name'] }}</td>
                    <td>{{ $student['email'] }}</td>
                    <td>{{ $student['sessions'] }}</td>
                    <td>${{ number_format($student['total_spent'], 2) }}</td>
                    <td>
                      @php $avgRating = count($student['ratings']) > 0 ? array_sum($student['ratings']) / count($student['ratings']) : 0; @endphp
                      {{ number_format($avgRating, 1) }} ★
                    </td>
                    <td>{{ $student['last_session'] ? $student['last_session']->format('M d, Y') : 'N/A' }}</td>
                  </tr>
                  @empty
                  <tr>
                    <td colspan="6" class="text-center py-4">No students found</td>
                  </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <footer class="mt-5 pt-3 text-center text-secondary small d-flex justify-content-between flex-wrap">
      <span><i class="bi bi-shield-check"></i> secure & verified tutor</span>
      <span>📞 MentorAI support 24/7 | AI-powered insights</span>
    </footer>
  </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="bookingDetailsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-4">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-info-circle-fill text-primary me-2"></i>Booking & Review Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="bookingDetailsContent">
        <!-- Dynamic content will be loaded here -->
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Sidebar toggle
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
  }

  // Section navigation
  function showSection(sectionName) {
    // Hide all sections
    document.getElementById('dashboardSection').style.display = 'none';
    document.getElementById('reviewsSection').style.display = 'none';
    document.getElementById('profilesSection').style.display = 'none';
    document.getElementById('bookingsSection').style.display = 'none';
    document.getElementById('earningsSection').style.display = 'none';
    document.getElementById('studentsSection').style.display = 'none';
    
    // Show selected section
    document.getElementById(sectionName + 'Section').style.display = 'block';
    
    // Update active nav link
    document.querySelectorAll('.sidebar .nav-link').forEach(link => {
      link.classList.remove('active');
    });
    
    // Close sidebar on mobile
    if (window.innerWidth <= 992) {
      toggleSidebar();
    }
  }

  // Profile filter for reviews
  document.querySelectorAll('.profile-filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      document.querySelectorAll('.profile-filter-btn').forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      
      const profileId = this.getAttribute('data-profile');
      const reviewItems = document.querySelectorAll('.review-item');
      
      reviewItems.forEach(item => {
        if (profileId === 'all') {
          item.style.display = '';
        } else {
          const itemProfile = item.getAttribute('data-profile');
          if (itemProfile && itemProfile.includes(profileId)) {
            item.style.display = '';
          } else {
            item.style.display = 'none';
          }
        }
      });
    });
  });

  // Rating filter
  document.querySelectorAll('.rating-filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      document.querySelectorAll('.rating-filter-btn').forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      
      const rating = parseInt(this.getAttribute('data-rating'));
      const reviewItems = document.querySelectorAll('.review-item');
      
      reviewItems.forEach(item => {
        if (isNaN(rating)) {
          item.style.display = '';
        } else {
          const itemRating = parseInt(item.getAttribute('data-rating'));
          if (itemRating === rating) {
            item.style.display = '';
          } else {
            item.style.display = 'none';
          }
        }
      });
    });
  });

  // Search filter
  document.getElementById('reviewSearch')?.addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const reviewItems = document.querySelectorAll('.review-item');
    
    reviewItems.forEach(item => {
      const student = item.getAttribute('data-student') || '';
      const review = item.getAttribute('data-review') || '';
      
      if (student.includes(searchTerm) || review.includes(searchTerm)) {
        item.style.display = '';
      } else {
        item.style.display = 'none';
      }
    });
  });

  // Show booking details modal
  async function showBookingDetails(bookingId, studentName, rating) {
    const modalContent = document.getElementById('bookingDetailsContent');
    modalContent.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Loading booking details...</p></div>';
    
    const modal = new bootstrap.Modal(document.getElementById('bookingDetailsModal'));
    modal.show();
    
    try {
      const response = await fetch(`/tutor/review-booking-details/${bookingId}`);
      const data = await response.json();
      
      if (data.success) {
        modalContent.innerHTML = `
          <div class="row">
            <div class="col-md-6">
              <div class="bg-light rounded-3 p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="bi bi-person-circle me-2"></i>Student Information</h6>
                <p class="mb-1"><strong>Name:</strong> ${data.student?.name || 'N/A'}</p>
                <p class="mb-1"><strong>Email:</strong> ${data.student?.email || 'N/A'}</p>
              </div>
              
              <div class="bg-light rounded-3 p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="bi bi-star-fill text-warning me-2"></i>Review Details</h6>
                <div class="mb-2">
                  ${Array(5).fill().map((_, i) => `<i class="bi bi-star-fill rating-star"></i>`).join('')}
                </div>
                <p class="mb-0">"${data.review?.review_text || 'No review text'}"</p>
                <small class="text-muted">Reviewed on ${new Date(data.review?.created_at).toLocaleDateString()}</small>
              </div>
            </div>
            
            <div class="col-md-6">
              <div class="bg-light rounded-3 p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="bi bi-book me-2"></i>Booking Details</h6>
                <p class="mb-1"><strong>Topic:</strong> ${data.booking?.topic || 'N/A'}</p>
                <p class="mb-1"><strong>Start Date:</strong> ${data.booking?.start_date ? new Date(data.booking.start_date).toLocaleDateString() : 'N/A'}</p>
                <p class="mb-1"><strong>End Date:</strong> ${data.booking?.end_date ? new Date(data.booking.end_date).toLocaleDateString() : 'N/A'}</p>
                <p class="mb-1"><strong>Total Days:</strong> ${data.booking?.total_days || 'N/A'}</p>
                <p class="mb-1"><strong>Total Amount:</strong> $${data.booking?.total_amount || '0'}</p>
                <p class="mb-1"><strong>Status:</strong> <span class="badge bg-primary">${data.booking?.status || 'N/A'}</span></p>
                ${data.booking?.message ? `<p class="mb-0 mt-2"><strong>Student Message:</strong><br>${data.booking.message}</p>` : ''}
              </div>
              
              <div class="bg-light rounded-3 p-3">
                <h6 class="fw-bold mb-2"><i class="bi bi-person-badge me-2"></i>Profile Information</h6>
                <p class="mb-1"><strong>Profile:</strong> ${data.profile?.name || 'N/A'}</p>
                <p class="mb-0"><strong>Subject:</strong> ${data.profile?.subject || 'N/A'}</p>
              </div>
            </div>
          </div>
        `;
      } else {
        modalContent.innerHTML = `<div class="text-center py-4 text-danger">Failed to load booking details</div>`;
      }
    } catch (error) {
      modalContent.innerHTML = `<div class="text-center py-4 text-danger">Error loading booking details</div>`;
    }
  }

  // Show profile reviews
  function showProfileReviews(profileId) {
    showSection('reviews');
    // Filter by profile
    const profileBtn = document.querySelector(`.profile-filter-btn[data-profile="${profileId}"]`);
    if (profileBtn) {
      profileBtn.click();
    }
  }

  // Initialize charts
  document.addEventListener('DOMContentLoaded', function() {
    // Weekly earnings data from backend
    const weeklyData = @json($weeklyEarnings);
    const weeklyLabels = weeklyData.map(d => d.week);
    const weeklyAmounts = weeklyData.map(d => d.amount);
    
    const ctxDetail = document.getElementById('earningsChartDetail');
    if (ctxDetail) {
      new Chart(ctxDetail, {
        type: 'line',
        data: {
          labels: weeklyLabels,
          datasets: [{
            label: 'Earnings ($)',
            data: weeklyAmounts,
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
            legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
          }
        }
      });
    }
  });
</script>
</body>
</html>
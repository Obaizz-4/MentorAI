<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>MentorAI | Reviews & Ratings — Complete Feedback Analytics</title>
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
        /* Sidebar matching student dashboard */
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
        .rating-star {
            color: #fbbf24;
        }
        .rating-star-empty {
            color: #e2e8f0;
        }
        .review-card {
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .review-card:hover {
            background: #fafbff;
            border-left-color: #4f46e5;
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
        .filter-chip {
            background: #f1f5f9;
            border-radius: 40px;
            padding: 0.5rem 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-chip.active, .filter-chip:hover {
            background: #4f46e5;
            color: white;
        }
        .word-cloud span {
            display: inline-block;
            margin: 0.25rem;
            padding: 0.25rem 0.75rem;
            background: #f1f5f9;
            border-radius: 30px;
            font-size: 0.85rem;
            transition: all 0.2s;
            cursor: pointer;
        }
        .word-cloud span:hover {
            background: #4f46e5;
            color: white;
            transform: scale(1.05);
        }
        .bg-soft-gradient {
            background: linear-gradient(145deg, #f1f5ff 0%, #ffffff 100%);
        }
        .student-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .response-time {
            font-size: 0.7rem;
            color: #10b981;
        }
        .badge-rating {
            background: #fef3c7;
            color: #d97706;
        }
        .profile-selector {
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 0.5rem 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .profile-selector.active, .profile-selector:hover {
            border-color: #4f46e5;
            background: #f8f4ff;
        }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    <!-- Sidebar -->
    @include('partials.sidebar-tutor')
    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-bell fs-5 text-secondary"></i>
                <div class="student-avatar" style="width:36px;height:36px;font-size:0.9rem;">{{ substr($userName ?? 'T', 0, 2) }}</div>
            </div>
        </div>

        <!-- Page Header -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="bg-soft-gradient p-4 rounded-4 d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h2 class="fw-bold mb-1">📊 Reviews & Ratings Analytics</h2>
                        <p class="text-secondary mb-0">Track student feedback, monitor your performance, and improve teaching quality</p>
                    </div>
                    <div class="mt-3 mt-sm-0">
                        <button class="btn btn-outline-custom rounded-pill px-4" onclick="exportReviews()">
                            <i class="bi bi-download"></i> Export Report
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Overview Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="dashboard-card p-4 text-center">
                    <div class="stat-icon mx-auto mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-star-fill fs-1" style="color:#fbbf24;"></i>
                    </div>
                    <h2 class="fw-bold mb-0">{{ number_format($averageRating, 1) }}</h2>
                    <span class="text-secondary">Average Rating</span>
                    <div class="mt-2">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star-fill rating-star {{ $i <= floor($averageRating) ? '' : 'text-secondary opacity-50' }}"></i>
                        @endfor
                    </div>
                    <small class="text-muted">out of 5.0</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-card p-4 text-center">
                    <div class="stat-icon mx-auto mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-chat-quote fs-1"></i>
                    </div>
                    <h2 class="fw-bold mb-0">{{ $totalReviews }}</h2>
                    <span class="text-secondary">Total Reviews</span>
                    <div class="mt-2">
                        <i class="bi bi-person-check text-success"></i>
                        <span class="small">{{ $reviews->where('rating', '>=', 4)->count() }} positive</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-card p-4 text-center">
                    <div class="stat-icon mx-auto mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-trophy fs-1"></i>
                    </div>
                    <h2 class="fw-bold mb-0">{{ $reviews->where('rating', 5)->count() }}</h2>
                    <span class="text-secondary">5-Star Reviews</span>
                    <div class="mt-2">
                        <i class="bi bi-graph-up text-success"></i>
                        <span class="small">{{ $totalReviews > 0 ? round(($reviews->where('rating',5)->count()/$totalReviews)*100) : 0 }}% of total</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Filter Row -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-funnel me-2 text-primary"></i>Filter by Profile</h5>
                    <div class="d-flex flex-wrap gap-2" id="profileFilters">
                        <div class="filter-chip active" data-profile="all">All Profiles</div>
                        @foreach($profiles as $profile)
                            <div class="filter-chip" data-profile="{{ $profile->id }}" data-name="{{ $profile->profile_name }}">
                                {{ $profile->profile_name }}
                                @php $profileReviewCount = $reviewsByProfile[$profile->id]['count'] ?? 0; @endphp
                                @if($profileReviewCount > 0)
                                    <span class="badge bg-primary bg-opacity-25 ms-1">{{ $profileReviewCount }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-5">
            <!-- Rating Distribution Chart -->
            <div class="col-lg-6">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Rating Distribution</h5>
                    <canvas id="ratingDistributionChart" style="max-height: 250px; width:100%"></canvas>
                    <div class="mt-3">
                        @foreach([5,4,3,2,1] as $star)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="fw-bold" style="min-width: 35px;">{{ $star }} ★</span>
                                <div class="progress progress-custom flex-grow-1" style="height: 10px;">
                                    @php $percentage = $totalReviews > 0 ? ($ratingDistribution[$star] / $totalReviews) * 100 : 0; @endphp
                                    <div class="progress-bar" style="width: {{ $percentage }}%; background: {{ $star >= 4 ? '#10b981' : ($star == 3 ? '#f59e0b' : '#ef4444') }};"></div>
                                </div>
                                <span class="text-muted small" style="min-width: 45px;">{{ $ratingDistribution[$star] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Monthly Trend Chart -->
            <div class="col-lg-6">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-graph-up me-2 text-primary"></i>Review Trend (Last 6 Months)</h5>
                    <canvas id="monthlyTrendChart" style="max-height: 250px; width:100%"></canvas>
                    <div class="mt-3 text-center">
                        <span class="small text-secondary">
                            <i class="bi bi-lightbulb"></i> 
                            @if($monthlyTrend->count() > 1 && $monthlyTrend->last()->avg_rating < $monthlyTrend->first()->avg_rating)
                                Your ratings are improving! Keep up the great work!
                            @elseif($monthlyTrend->count() > 0)
                                Consistent performance across months
                            @else
                                Start receiving reviews to see trends
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Word Cloud & Profile Performance -->
        <div class="row g-4 mb-5">
            <div class="col-lg-5">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-cloud me-2 text-primary"></i>Frequently Mentioned Words</h5>
                    @if(count($topWords) > 0)
                        <div class="word-cloud">
                            @foreach($topWords as $word => $count)
                                <span style="font-size: {{ 12 + min($count * 1.5, 20) }}px; padding: {{ 4 + $count * 1 }}px {{ 8 + $count * 1 }}px;">
                                    {{ $word }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted text-center py-4">No reviews available to generate word cloud</p>
                    @endif
                </div>
            </div>
            <div class="col-lg-7">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-layers me-2 text-primary"></i>Profile Performance Summary</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Profile Name</th>
                                    <th>Reviews</th>
                                    <th>Avg Rating</th>
                                    <th>Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($profiles as $profile)
                                    @php $profileData = $reviewsByProfile[$profile->id] ?? ['count' => 0, 'avg_rating' => 0]; @endphp
                                    <tr>
                                        <td class="fw-medium">{{ $profile->profile_name }}</td>
                                        <td>{{ $profileData['count'] }}</td>
                                        <td>
                                            @if($profileData['avg_rating'] > 0)
                                                <div class="d-flex align-items-center gap-1">
                                                    <span>{{ number_format($profileData['avg_rating'], 1) }}</span>
                                                    <i class="bi bi-star-fill rating-star small"></i>
                                                </div>
                                            @else
                                                <span class="text-muted">No reviews</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($profileData['avg_rating'] >= 4.5)
                                                <span class="badge bg-success">Excellent</span>
                                            @elseif($profileData['avg_rating'] >= 3.5)
                                                <span class="badge bg-info">Good</span>
                                            @elseif($profileData['avg_rating'] > 0)
                                                <span class="badge bg-warning">Needs Improvement</span>
                                            @else
                                                <span class="badge bg-secondary">Pending</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- All Reviews Section -->
        <div class="row g-4">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                        <h5 class="fw-bold mb-2 mb-sm-0">
                            <i class="bi bi-list-ul me-2 text-primary"></i>
                            All Student Reviews ({{ $totalReviews }})
                        </h5>
                        <div class="d-flex gap-2">
                            <select id="ratingFilter" class="form-select form-select-sm rounded-pill" style="width: auto;">
                                <option value="all">All Ratings</option>
                                <option value="5">5 ★ - Excellent</option>
                                <option value="4">4 ★ - Good</option>
                                <option value="3">3 ★ - Average</option>
                                <option value="2">2 ★ - Below Average</option>
                                <option value="1">1 ★ - Poor</option>
                            </select>
                            <select id="sortFilter" class="form-select form-select-sm rounded-pill" style="width: auto;">
                                <option value="newest">Newest First</option>
                                <option value="oldest">Oldest First</option>
                                <option value="highest">Highest Rating</option>
                                <option value="lowest">Lowest Rating</option>
                            </select>
                        </div>
                    </div>

                    <!-- Reviews List -->
                    <div id="reviewsList">
                        @forelse($recentReviews as $review)
                            <div class="review-card p-3 mb-3 rounded-3 border" data-rating="{{ $review->rating }}" data-date="{{ $review->created_at }}" data-profile-id="{{ $review->tutor_id }}">
                                <div class="row align-items-start">
                                    <div class="col-md-1 col-3 text-center">
                                        <div class="student-avatar mx-auto" style="width: 45px; height: 45px; font-size: 1rem;">
                                            {{ substr($review->student->name ?? 'S', 0, 2) }}
                                        </div>
                                    </div>
                                    <div class="col-md-9 col-9">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-0 fw-bold">{{ $review->student->name ?? 'Anonymous Student' }}</h6>
                                                <div class="mb-1">
                                                    @for($i = 1; $i <= 5; $i++)
                                                        <i class="bi bi-star-fill {{ $i <= $review->rating ? 'rating-star' : 'rating-star-empty' }} small"></i>
                                                    @endfor
                                                    <span class="ms-2 small text-muted">{{ $review->created_at->format('M d, Y') }}</span>
                                                </div>
                                            </div>
                                            <span class="badge-rating badge rounded-pill px-3 py-1 mt-1">
                                                {{ $review->tutor->profile_name ?? 'Profile' }}
                                            </span>
                                        </div>
                                        <p class="mt-2 mb-2 text-secondary">{{ $review->review ?? 'No written review provided.' }}</p>
                                        @if($review->booking)
                                            <div class="small text-muted">
                                                <i class="bi bi-book me-1"></i> Booking: 
                                                {{ $review->booking->start_date ? $review->booking->start_date->format('M d, Y') : 'N/A' }}
                                                @if($review->booking->topic)
                                                    | Topic: {{ $review->booking->topic }}
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-md-2 col-12 text-md-end mt-2 mt-md-0">
                                        <button class="btn btn-sm btn-outline-custom rounded-pill px-3" onclick="viewBookingDetails({{ $review->booking_id ?? 0 }})">
                                            <i class="bi bi-eye"></i> Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">No reviews yet. Complete more bookings to receive feedback!</p>
                                <button class="btn btn-primary-custom rounded-pill mt-2">View Available Students</button>
                            </div>
                        @endforelse
                    </div>

                    @if($totalReviews > 10)
                        <div class="text-center mt-4">
                            <button class="btn btn-outline-custom rounded-pill" id="loadMoreBtn">
                                <i class="bi bi-arrow-down"></i> Load More Reviews
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-5 pt-3 text-center text-secondary small d-flex justify-content-between flex-wrap">
            <span><i class="bi bi-shield-check"></i> Verified Authentic Reviews</span>
            <span>📊 Reviews help you grow as a tutor | MentorAI Analytics</span>
        </footer>
    </div>
</div>

<script>
    // Sidebar toggle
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

    // Rating Distribution Chart
    const ratingCtx = document.getElementById('ratingDistributionChart').getContext('2d');
    new Chart(ratingCtx, {
        type: 'bar',
        data: {
            labels: ['5 ★', '4 ★', '3 ★', '2 ★', '1 ★'],
            datasets: [{
                label: 'Number of Reviews',
                data: [
                    {{ $ratingDistribution[5] }},
                    {{ $ratingDistribution[4] }},
                    {{ $ratingDistribution[3] }},
                    {{ $ratingDistribution[2] }},
                    {{ $ratingDistribution[1] }}
                ],
                backgroundColor: ['#10b981', '#34d399', '#fbbf24', '#f97316', '#ef4444'],
                borderRadius: 12,
                barPercentage: 0.6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => `${ctx.raw} reviews (${((ctx.raw / {{ $totalReviews ?: 1 }}) * 100).toFixed(1)}%)` } }
            },
            scales: { y: { beginAtZero: true, grid: { drawBorder: false }, title: { display: true, text: 'Number of Reviews' } } }
        }
    });

    // Monthly Trend Chart
    @php
        $trendLabels = [];
        $trendCounts = [];
        $trendRatings = [];
        foreach($monthlyTrend as $trend) {
            $trendLabels[] = $trend->month;
            $trendCounts[] = $trend->count;
            $trendRatings[] = round($trend->avg_rating, 2);
        }
    @endphp
    
    const trendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($trendLabels) !!},
            datasets: [
                {
                    label: 'Number of Reviews',
                    data: {!! json_encode($trendCounts) !!},
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79,70,229,0.05)',
                    yAxisID: 'y',
                    tension: 0.3,
                    fill: false,
                    pointBackgroundColor: '#4f46e5',
                    pointRadius: 5
                },
                {
                    label: 'Average Rating',
                    data: {!! json_encode($trendRatings) !!},
                    borderColor: '#fbbf24',
                    backgroundColor: 'rgba(251,191,36,0.05)',
                    yAxisID: 'y1',
                    tension: 0.3,
                    fill: false,
                    pointBackgroundColor: '#fbbf24',
                    pointRadius: 5,
                    borderDash: [5, 5]
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${ctx.raw}` } } },
            scales: {
                y: { title: { display: true, text: 'Reviews Count' }, beginAtZero: true },
                y1: { position: 'right', title: { display: true, text: 'Average Rating' }, min: 0, max: 5, grid: { drawOnChartArea: false } }
            }
        }
    });

    // Filter by profile
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            
            const profileId = this.dataset.profile;
            const reviews = document.querySelectorAll('.review-card');
            
            reviews.forEach(review => {
                if (profileId === 'all' || review.dataset.profileId === profileId) {
                    review.style.display = '';
                } else {
                    review.style.display = 'none';
                }
            });
        });
    });

    // Rating filter
    document.getElementById('ratingFilter').addEventListener('change', function() {
        const rating = this.value;
        const reviews = document.querySelectorAll('.review-card');
        
        reviews.forEach(review => {
            if (rating === 'all' || parseInt(review.dataset.rating) === parseInt(rating)) {
                review.style.display = '';
            } else {
                review.style.display = 'none';
            }
        });
    });

    // Sort reviews
    document.getElementById('sortFilter').addEventListener('change', function() {
        const sortType = this.value;
        const reviewsList = document.getElementById('reviewsList');
        const reviews = Array.from(document.querySelectorAll('.review-card'));
        
        reviews.sort((a, b) => {
            if (sortType === 'newest') {
                return new Date(b.dataset.date) - new Date(a.dataset.date);
            } else if (sortType === 'oldest') {
                return new Date(a.dataset.date) - new Date(b.dataset.date);
            } else if (sortType === 'highest') {
                return parseInt(b.dataset.rating) - parseInt(a.dataset.rating);
            } else if (sortType === 'lowest') {
                return parseInt(a.dataset.rating) - parseInt(b.dataset.rating);
            }
            return 0;
        });
        
        reviews.forEach(review => reviewsList.appendChild(review));
    });

    // Load more functionality
    let visibleReviews = 10;
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function() {
            const reviews = document.querySelectorAll('.review-card');
            const increment = 10;
            visibleReviews += increment;
            
            for (let i = 0; i < reviews.length; i++) {
                reviews[i].style.display = i < visibleReviews ? '' : 'none';
            }
            
            if (visibleReviews >= reviews.length) {
                loadMoreBtn.style.display = 'none';
            }
        });
        
        // Initially show only first 10
        const reviews = document.querySelectorAll('.review-card');
        for (let i = 10; i < reviews.length; i++) {
            reviews[i].style.display = 'none';
        }
    }

    // Export reviews
    function exportReviews() {
        let csv = '"Student Name","Rating","Review","Date","Profile","Booking Topic"\n';
        const reviews = document.querySelectorAll('.review-card');
        
        reviews.forEach(review => {
            const name = review.querySelector('h6')?.innerText || '';
            const rating = review.dataset.rating || '';
            const reviewText = review.querySelector('p')?.innerText.replace(/"/g, '""') || '';
            const date = review.querySelector('.small.text-muted')?.innerText || '';
            const profile = review.querySelector('.badge-rating')?.innerText || '';
            const bookingTopic = review.querySelector('.bi-book')?.parentElement?.innerText || '';
            
            csv += `"${name}","${rating}","${reviewText}","${date}","${profile}","${bookingTopic}"\n`;
        });
        
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `reviews_export_{{ date('Y-m-d') }}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    }

    // View booking details
    function viewBookingDetails(bookingId) {
        if (bookingId > 0) {
            window.location.href = `{{ url('/tutor/booking') }}/${bookingId}`;
        } else {
            alert('Booking details not available');
        }
    }
</script>
</body>
</html>
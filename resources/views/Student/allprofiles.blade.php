<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Find Tutors | MentorAI</title>
    
    <!-- Bootstrap 5 + Icons + Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
        
        /* Sidebar */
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
        
        /* Mobile Responsive */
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
        
        /* Sidebar Links */
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #cbd5e1;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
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
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 32px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
            background-size: 50px 50px;
            animation: heroAnimation 20s linear infinite;
        }
        
        @keyframes heroAnimation {
            0% {
                transform: translate(0, 0);
            }
            100% {
                transform: translate(50px, 50px);
            }
        }
        
        .hero-section h1 {
            font-size: 2.5rem;
            font-weight: 800;
            position: relative;
            z-index: 1;
        }
        
        .hero-section p {
            position: relative;
            z-index: 1;
            opacity: 0.95;
        }
        
        /* Cards */
        .tutor-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            height: 100%;
            position: relative;
        }
        
        .tutor-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(79,70,229,0.05), transparent);
            transition: left 0.5s;
        }
        
        .tutor-card:hover::before {
            left: 100%;
        }
        
        .tutor-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 30px 45px -12px rgba(79,70,229,0.25);
        }
        
        .tutor-avatar {
            width: 85px;
            height: 85px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 5px 15px rgba(79,70,229,0.2);
            transition: transform 0.3s;
        }
        
        .tutor-card:hover .tutor-avatar {
            transform: scale(1.05);
        }
        
        .badge-subject {
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
            color: #4f46e5;
            font-weight: 600;
            padding: 0.4rem 1rem;
            border-radius: 40px;
            font-size: 0.75rem;
            display: inline-block;
        }
        
        /* Rating Stars */
        .rating-stars {
            display: inline-flex;
            gap: 2px;
        }
        
        .rating-stars i {
            font-size: 0.85rem;
        }
        
        /* Button Styles */
        .btn-view {
            background: #f1f5f9;
            border: 1.5px solid #e2e8f0;
            color: #1e293b;
            font-weight: 600;
            border-radius: 40px;
            padding: 10px 20px;
            transition: all 0.3s;
            width: 32%;
            position: relative;
            overflow: hidden;
        }
        
        .btn-view:hover {
            background: linear-gradient(135deg, #4f46e5, #3b82f6);
            border-color: #4f46e5;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59,130,246,0.3);
        }
        
        /* Contact Button */
        .btn-contact {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 40px;
            padding: 10px 20px;
            transition: all 0.3s;
            width: 32%;
            position: relative;
            overflow: hidden;
        }
        
        .btn-contact::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-contact:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(59,130,246,0.4);
        }
        
        .btn-book {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 40px;
            padding: 10px 20px;
            transition: all 0.3s;
            width: 32%;
            position: relative;
            overflow: hidden;
        }
        
        .btn-book::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-book:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(16,185,129,0.4);
        }
        
        .btn-book:disabled {
            background: linear-gradient(135deg, #94a3b8, #64748b);
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-book:disabled:hover {
            box-shadow: none;
        }
        
        .button-group {
            display: flex;
            gap: 8px;
            margin-top: 1rem;
        }
        
        /* Filter Bar */
        .filter-bar {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.25rem;
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            border: 1px solid rgba(79,70,229,0.1);
        }
        
        .form-control, .form-select {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 0.7rem 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }
        
        .input-group-text {
            background: transparent;
            border-right: none;
            color: #94a3b8;
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border: none;
            color: #1e293b;
            font-weight: 500;
            border-radius: 40px;
            padding: 0.7rem 1.5rem;
            transition: all 0.3s;
        }
        
        .btn-reset:hover {
            background: linear-gradient(135deg, #e2e8f0, #cbd5e1);
            transform: translateY(-2px);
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
        
        /* Modal Styles */
        .modal-content {
            border-radius: 32px;
            border: none;
            overflow: hidden;
        }
        
        .tutor-detail-modal .modal-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            padding: 1.5rem;
        }
        
        .detail-section {
            padding: 1.25rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .detail-section:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.75rem;
            font-size: 1rem;
            display: flex;
            align-items: center;
        }
        
        .detail-value {
            color: #475569;
            line-height: 1.6;
        }
        
        .topic-badge {
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
            color: #4f46e5;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            margin: 0 5px 5px 0;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .info-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 1rem;
            text-align: center;
        }
        
        .info-card i {
            font-size: 1.5rem;
            color: #4f46e5;
            margin-bottom: 0.5rem;
        }
        
        .info-card label {
            font-size: 0.75rem;
            color: #64748b;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .info-card .value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
        }
        
        /* Review Item Styles */
        .review-item {
            transition: all 0.3s ease;
            border: 1px solid rgba(79,70,229,0.1);
        }
        
        .review-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(79,70,229,0.1);
        }
        
        .reviews-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .reviews-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .reviews-list::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 10px;
        }
        
        /* Loading Animation */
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
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 32px;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .tutor-item {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }
        
        .tutor-item:nth-child(1) { animation-delay: 0.1s; }
        .tutor-item:nth-child(2) { animation-delay: 0.2s; }
        .tutor-item:nth-child(3) { animation-delay: 0.3s; }
        .tutor-item:nth-child(4) { animation-delay: 0.4s; }
        .tutor-item:nth-child(5) { animation-delay: 0.5s; }
        .tutor-item:nth-child(6) { animation-delay: 0.6s; }
        
        /* Availability badge */
        .availability-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            z-index: 1;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-pending {
            background: #fed7aa;
            color: #92400e;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .cv-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #f1f5f9;
            border-radius: 40px;
            text-decoration: none;
            color: #4f46e5;
            transition: all 0.3s;
        }
        
        .cv-link:hover {
            background: #4f46e5;
            color: white;
        }
        
        /* Toast Notification */
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }
        
        .toast {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        /* Booking Modal */
        .booking-modal .modal-content {
            border-radius: 28px;
        }
        
        .booking-modal .modal-header {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
        }
        
        /* Success Modal */
        .success-modal .modal-content {
            border-radius: 28px;
        }
        
        .success-modal .modal-header {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
        }
        
        .success-animation {
            animation: successPop 0.5s ease-out;
        }
        
        @keyframes successPop {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                transform: scale(1.2);
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    
  <!-- SIDEBAR - with landing page footer colors (#0c1427) + matching accents -->
  @include('partials.sidebar-student')
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0 shadow-sm" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <div class="position-relative">
                    <i class="bi bi-bell fs-5 text-secondary"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">3</span>
                </div>
                <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=4f46e5&color=fff&size=36&rounded=true" class="rounded-circle" width="36" height="36">
            </div>
        </div>
        
        <!-- Hero Section -->
        <div class="hero-section text-white">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-3 fw-bold">Find Your Perfect Tutor</h1>
                    <p class="mb-0 fs-5">Connect with expert tutors personalized to your learning needs and start excelling today</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="bi bi-mortarboard-fill display-1 opacity-50"></i>
                </div>
            </div>
        </div>
        
        <!-- Stats Section -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="bi bi-people-fill text-primary fs-2 mb-2 d-block"></i>
                    <div class="stat-number">{{ $tutors->count() }}</div>
                    <small class="text-secondary">Available Tutors</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="bi bi-star-fill text-warning fs-2 mb-2 d-block"></i>
                    <div class="stat-number">4.9</div>
                    <small class="text-secondary">Average Rating</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="bi bi-globe2 text-info fs-2 mb-2 d-block"></i>
                    <div class="stat-number">50+</div>
                    <small class="text-secondary">Subjects Covered</small>
                </div>
            </div>
        </div>
        
        <!-- Search and Filter Bar -->
        <div class="filter-bar">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-primary"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" id="searchTutor" placeholder="Search tutors...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="subjectFilter">
                        <option value="">All Subjects</option>
                        <option value="Mathematics">📐 Mathematics</option>
                        <option value="Physics">⚡ Physics</option>
                        <option value="Chemistry">🧪 Chemistry</option>
                        <option value="Biology">🧬 Biology</option>
                        <option value="English">📚 English</option>
                        <option value="Computer Science">💻 Computer Science</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="priceFilter">
                        <option value="">💰 All Prices</option>
                        <option value="0-20">💵 $0 - $20 / hour</option>
                        <option value="20-50">💵 $20 - $50 / hour</option>
                        <option value="50-100">💵 $50 - $100 / hour</option>
                        <option value="100+">💵 $100+ / hour</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="sortBy">
                        <option value="name">📝 Sort by Name</option>
                        <option value="price_low">⬆️ Price: Low to High</option>
                        <option value="price_high">⬇️ Price: High to Low</option>
                        <option value="experience">⭐ Experience: High to Low</option>
                        <option value="rating">⭐ Rating: High to Low</option>
                    </select>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-12">
                    <button class="btn-reset px-4" onclick="resetFilters()">
                        <i class="bi bi-arrow-repeat me-2"></i> Reset All Filters
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Tutors Grid -->
        <div class="row g-4" id="tutorsGrid">
            @forelse($tutors as $tutor)
            @php
                $avgRating = $tutor->avg_rating ?? 0;
                $reviewsCount = $tutor->reviews_count ?? 0;
                $fullStars = floor($avgRating);
                $halfStar = ($avgRating - $fullStars) >= 0.5;
                $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
            @endphp
            <div class="col-lg-6 col-xl-4 tutor-item" 
                 data-id="{{ $tutor->id }}"
                 data-name="{{ strtolower($tutor->profile_name) }}" 
                 data-subject="{{ strtolower($tutor->subject_category) }}"
                 data-specialization="{{ strtolower($tutor->specialization ?? '') }}"
                 data-price="{{ $tutor->hourly_rate ?? 0 }}"
                 data-experience="{{ $tutor->experience_years ?? 0 }}"
                 data-rating="{{ $avgRating }}">
                <div class="tutor-card h-100">
                    @php $bookedUntil = $tutor->booked_until ?? null; @endphp
                    @if(!$bookedUntil)
                        <div class="availability-badge">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Available
                        </div>
                    @else
                        <div class="availability-badge" style="background: #ef4444;">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Booked till {{ \Carbon\Carbon::parse($bookedUntil)->format('d M Y') }}
                        </div>
                    @endif
                    <div class="p-4">
                        <div class="d-flex gap-3 mb-3 align-items-start">
                            <img src="{{ $tutor->profile_picture ? asset('storage/' . $tutor->profile_picture) : 'https://ui-avatars.com/api/?name=' . urlencode($tutor->profile_name) . '&background=4f46e5&color=fff&size=80&rounded=true&bold=true' }}" 
                                 class="tutor-avatar" 
                                 onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($tutor->profile_name) }}&background=4f46e5&color=fff&size=80&rounded=true&bold=true'">
                            <div class="flex-grow-1">
                                <h5 class="fw-bold mb-1">{{ $tutor->profile_name }}</h5>
                                <span class="badge-subject">{{ $tutor->subject_category }}</span>
                            </div>
                        </div>
                        
                        <!-- Rating Section -->
                        <div class="mb-2 d-flex align-items-center gap-2">
                            <div class="rating-stars">
                                @for($i = 1; $i <= $fullStars; $i++)
                                    <i class="bi bi-star-fill text-warning"></i>
                                @endfor
                                @if($halfStar)
                                    <i class="bi bi-star-half text-warning"></i>
                                @endif
                                @for($i = 1; $i <= $emptyStars; $i++)
                                    <i class="bi bi-star text-warning"></i>
                                @endfor
                            </div>
                            <small class="text-muted">
                                @if($reviewsCount > 0)
                                    {{ number_format($avgRating, 1) }} ({{ $reviewsCount }} {{ Str::plural('review', $reviewsCount) }})
                                @else
                                    No reviews yet
                                @endif
                            </small>
                        </div>
                        
                        <div class="mb-3">
                            <p class="text-secondary small mb-3">{{ Str::limit($tutor->description ?? 'Expert tutor ready to help you excel in your studies', 90) }}</p>
                            <div class="d-flex flex-wrap gap-3 mb-2">
                                <small class="text-secondary"><i class="bi bi-briefcase-fill text-primary"></i> {{ $tutor->experience_years ?? 0 }} years</small>
                                <small class="text-secondary"><i class="bi bi-cash-stack text-primary"></i> ${{ number_format($tutor->hourly_rate ?? 0, 2) }}<span class="text-muted">/hr</span></small>
                                <small class="text-secondary"><i class="bi bi-translate text-primary"></i> {{ $tutor->language ?? 'English' }}</small>
                            </div>
                            @if($tutor->specialization)
                                <div class="mt-2">
                                    <span class="badge bg-light text-dark"><i class="bi bi-star-fill text-warning me-1"></i> {{ $tutor->specialization }}</span>
                                </div>
                            @endif
                        </div>
                        
                        <div class="button-group">
                            <button class="btn-view" onclick="viewTutorDetails({{ $tutor->id }})">
                                <i class="bi bi-eye me-1"></i> View
                            </button>
                            <button class="btn-contact" onclick="contactTutor({{ $tutor->user_id }}, {{ $tutor->id }}, '{{ addslashes($tutor->profile_name) }}')">
                                <i class="bi bi-chat-dots me-1"></i> Contact
                            </button>
                            @if($bookedUntil)
                                <button class="btn-book" onclick="openBookingModal({{ $tutor->id }}, '{{ addslashes($tutor->profile_name) }}', {{ $tutor->hourly_rate ?? 0 }}, '{{ $bookedUntil }}')">
                                    <i class="bi bi-calendar-plus me-1"></i> Book After
                                </button>
                            @else
                                <button class="btn-book" onclick="openBookingModal({{ $tutor->id }}, '{{ addslashes($tutor->profile_name) }}', {{ $tutor->hourly_rate ?? 0 }})">
                                    <i class="bi bi-calendar-check me-1"></i> Book Now
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="empty-state">
                    <i class="bi bi-emoji-frown display-1 text-secondary mb-3"></i>
                    <h4 class="text-secondary mb-3">No tutors available at the moment</h4>
                    <p class="text-secondary">Please check back later or contact support for assistance.</p>
                </div>
            </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Loading Spinner -->
<div class="loading" id="loading">
    <div class="spinner-custom"></div>
</div>

<!-- Toast Container -->
<div class="toast-notification" id="toastContainer"></div>

<!-- Tutor Details Modal -->
<div class="modal fade" id="tutorDetailModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content tutor-detail-modal">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-badge me-2"></i>Complete Tutor Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="tutorDetailContent">
                <!-- Dynamic content will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Booking Modal -->
<div class="modal fade booking-modal" id="bookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-plus me-2"></i>Book a Tutor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="bookingForm">
                <div class="modal-body">
                    <input type="hidden" id="bookTutorId" name="tutor_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tutor</label>
                        <input type="text" class="form-control" id="bookTutorName" readonly>
                        <small class="text-muted">Rate: $<span id="ratePerHour">0</span>/hour (4 hours/day estimated)</small>
                    </div>
                    <div class="alert alert-warning small" id="bookedAfterNote" style="display: none;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <span id="bookedAfterNoteText"></span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Start Date *</label>
                            <input type="date" class="form-control" id="startDate" name="start_date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">End Date *</label>
                            <input type="date" class="form-control" id="endDate" name="end_date" required>
                        </div>
                    </div>
                    <div class="mt-2 mb-3">
                        <div class="alert alert-info small" id="durationPreview" style="display: none;">
                            <i class="bi bi-info-circle"></i> 
                            <span id="durationText"></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Topic/Subject *</label>
                        <input type="text" class="form-control" id="topic" name="topic" placeholder="e.g., Calculus, Physics Mechanics" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Additional Message (Optional)</label>
                        <textarea class="form-control" id="message" name="message" rows="3" placeholder="Any specific topics or questions you'd like to cover?"></textarea>
                    </div>
                    <div class="alert alert-success small" id="pricePreview" style="display: none;">
                        <i class="bi bi-calculator"></i> 
                        <strong>Booking Summary:</strong><br>
                        Duration: <span id="previewDuration"></span><br>
                        Total Days: <span id="previewDays"></span> days<br>
                        Total Amount: $<span id="previewTotal">0</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tutor Already Booked Notice -->
<div class="modal fade" id="bookedNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px; border: none; overflow: hidden;">
            <div class="p-4 text-white d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="bi bi-calendar-x-fill fs-2"></i>
                <div>
                    <h5 class="mb-0 fw-bold">Tutor is already booked</h5>
                    <small style="opacity: .9;">You can still reserve the next slot</small>
                </div>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2"><strong id="bookedNoticeTutor"></strong> is booked until <strong id="bookedNoticeDate"></strong>.</p>
                <p class="mb-2">If you want to book this tutor after that, press <strong>Continue</strong>. Your booking can start from <strong id="bookedNoticeNext"></strong>.</p>
                <p class="text-muted small mb-0">Your request will go to the tutor. When the tutor accepts it, they will be warned that the profile is already booked until the date above.</p>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="bookedNoticeContinue">Continue</button>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade success-modal" id="successModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Booking Request Sent!</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="success-animation">
                    <i class="bi bi-send-check-fill display-1 text-success mb-3"></i>
                </div>
                <h4 class="fw-bold mb-3">Request Submitted Successfully!</h4>
                <p class="text-secondary">Your booking request has been sent to the tutor.</p>
                <div class="bg-light p-3 rounded-3 text-start mt-3">
                    <p class="mb-2"><strong><i class="bi bi-person"></i> Tutor:</strong> <span id="successTutorName"></span></p>
                    <p class="mb-2"><strong><i class="bi bi-calendar-range"></i> Duration:</strong> <span id="successDuration"></span></p>
                    <p class="mb-2"><strong><i class="bi bi-cash-stack"></i> Total Amount:</strong> $<span id="successAmount"></span></p>
                    <p class="mb-0"><strong><i class="bi bi-hourglass-split"></i> Status:</strong> <span class="badge bg-warning">Pending Approval</span></p>
                </div>
                <hr>
                <p class="small text-secondary mb-0">The tutor will review your request and confirm the booking. You will be notified once approved.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal" onclick="location.reload()">
                    <i class="bi bi-check-circle me-1"></i> Done
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Global variables
let tutorDetailModal;
let bookingModalInstance;
let successModalInstance;
let currentHourlyRate = 0;

document.addEventListener('DOMContentLoaded', function() {
    tutorDetailModal = new bootstrap.Modal(document.getElementById('tutorDetailModal'));
    bookingModalInstance = new bootstrap.Modal(document.getElementById('bookingModal'));
    successModalInstance = new bootstrap.Modal(document.getElementById('successModal'));
    setupEventListeners();
    
    // Set minimum dates
    const today = new Date().toISOString().split('T')[0];
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');
    if (startDateInput) startDateInput.min = today;
    if (endDateInput) endDateInput.min = today;
});

function setupEventListeners() {
    document.getElementById('searchTutor')?.addEventListener('input', filterTutors);
    document.getElementById('subjectFilter')?.addEventListener('change', filterTutors);
    document.getElementById('priceFilter')?.addEventListener('change', filterTutors);
    document.getElementById('sortBy')?.addEventListener('change', sortTutors);
    
    // Booking form submission
    document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        submitBooking();
    });
    
    // Date change events for preview
    document.getElementById('startDate')?.addEventListener('change', calculateDuration);
    document.getElementById('endDate')?.addEventListener('change', calculateDuration);
}

function filterTutors() {
    const searchTerm = document.getElementById('searchTutor').value.toLowerCase();
    const subjectFilter = document.getElementById('subjectFilter').value.toLowerCase();
    const priceFilter = document.getElementById('priceFilter').value;
    const tutorItems = document.querySelectorAll('.tutor-item');
    let visibleCount = 0;
    
    tutorItems.forEach(item => {
        const name = item.dataset.name || '';
        const subject = item.dataset.subject || '';
        const specialization = item.dataset.specialization || '';
        const price = parseFloat(item.dataset.price) || 0;
        
        const matchesSearch = searchTerm === '' || name.includes(searchTerm) || subject.includes(searchTerm) || specialization.includes(searchTerm);
        const matchesSubject = subjectFilter === '' || subject === subjectFilter;
        
        let matchesPrice = true;
        if (priceFilter !== '') {
            switch(priceFilter) {
                case '0-20': matchesPrice = price >= 0 && price <= 20; break;
                case '20-50': matchesPrice = price > 20 && price <= 50; break;
                case '50-100': matchesPrice = price > 50 && price <= 100; break;
                case '100+': matchesPrice = price > 100; break;
                default: matchesPrice = true;
            }
        }
        
        if (matchesSearch && matchesSubject && matchesPrice) {
            item.style.display = '';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    
    const tutorsGrid = document.getElementById('tutorsGrid');
    let emptyMessage = document.getElementById('noResultsMessage');
    
    if (visibleCount === 0 && tutorItems.length > 0) {
        if (!emptyMessage) {
            emptyMessage = document.createElement('div');
            emptyMessage.id = 'noResultsMessage';
            emptyMessage.className = 'col-12';
            emptyMessage.innerHTML = `
                <div class="empty-state">
                    <i class="bi bi-search fs-1 text-secondary mb-3 d-block"></i>
                    <h4 class="text-secondary">No tutors found</h4>
                    <p class="text-secondary">Try adjusting your search criteria</p>
                </div>
            `;
            tutorsGrid.appendChild(emptyMessage);
        }
    } else if (emptyMessage) {
        emptyMessage.remove();
    }
    
    sortTutors();
}

function sortTutors() {
    const sortBy = document.getElementById('sortBy').value;
    const container = document.getElementById('tutorsGrid');
    const items = Array.from(document.querySelectorAll('.tutor-item')).filter(item => item.style.display !== 'none');
    
    items.sort((a, b) => {
        if (sortBy === 'price_low') return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
        if (sortBy === 'price_high') return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
        if (sortBy === 'experience') return parseInt(b.dataset.experience) - parseInt(a.dataset.experience);
        if (sortBy === 'rating') return parseFloat(b.dataset.rating) - parseFloat(a.dataset.rating);
        if (sortBy === 'name') return (a.dataset.name || '').localeCompare(b.dataset.name || '');
        return 0;
    });
    
    items.forEach(item => container.appendChild(item));
}

function resetFilters() {
    document.getElementById('searchTutor').value = '';
    document.getElementById('subjectFilter').value = '';
    document.getElementById('priceFilter').value = '';
    document.getElementById('sortBy').value = 'name';
    filterTutors();
}

function viewTutorDetails(tutorId) {
    showLoading();
    
    fetch(`/student/tutor-details/${tutorId}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayTutorDetails(data.tutor, data.reviews);
            tutorDetailModal.show();
        } else {
            showError('Failed to load tutor details');
        }
        hideLoading();
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred. Please try again.');
        hideLoading();
    });
}

function renderStars(rating) {
    let fullStars = Math.floor(rating);
    let halfStar = (rating - fullStars) >= 0.5;
    let emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
    let starsHtml = '';
    
    for (let i = 1; i <= fullStars; i++) {
        starsHtml += '<i class="bi bi-star-fill text-warning" style="font-size: 0.9rem;"></i>';
    }
    if (halfStar) {
        starsHtml += '<i class="bi bi-star-half text-warning" style="font-size: 0.9rem;"></i>';
    }
    for (let i = 1; i <= emptyStars; i++) {
        starsHtml += '<i class="bi bi-star text-warning" style="font-size: 0.9rem;"></i>';
    }
    return starsHtml;
}

function displayTutorDetails(tutor, reviewsData = null) {
    // Parse teaching topics
    let teachingTopics = [];
    if (tutor.teaching_topics) {
        if (Array.isArray(tutor.teaching_topics)) {
            teachingTopics = tutor.teaching_topics;
        } else if (typeof tutor.teaching_topics === 'string') {
            try {
                teachingTopics = JSON.parse(tutor.teaching_topics);
            } catch (e) {
                teachingTopics = [tutor.teaching_topics];
            }
        }
    }
    
    // Parse availability
    let availability = [];
    if (tutor.availability) {
        if (Array.isArray(tutor.availability)) {
            availability = tutor.availability;
        } else if (typeof tutor.availability === 'string') {
            try {
                availability = JSON.parse(tutor.availability);
            } catch (e) {
                availability = [tutor.availability];
            }
        }
    }
    
    // Get reviews
    let reviews = reviewsData || (tutor.reviews || []);
    let avgRating = tutor.avg_rating || 0;
    let reviewsCount = tutor.reviews_count || (reviews.length || 0);
    
    // Status badge class
    let statusClass = 'status-pending';
    let statusText = 'Pending';
    if (tutor.status === 'approved') {
        statusClass = 'status-approved';
        statusText = 'Approved';
    } else if (tutor.status === 'rejected') {
        statusClass = 'status-rejected';
        statusText = 'Rejected';
    }
    
    // Generate reviews HTML
    let reviewsHtml = '';
    if (reviews.length > 0) {
        reviewsHtml = `
            <div class="mt-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-chat-dots-fill text-primary me-2"></i>
                        Student Reviews (${reviewsCount})
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        ${renderStars(avgRating)}
                        <span class="fw-bold ms-1">${avgRating.toFixed(1)}</span>
                        <span class="text-muted">/ 5.0</span>
                    </div>
                </div>
                <div class="reviews-list" style="max-height: 400px; overflow-y: auto;">
        `;
        
        reviews.forEach(review => {
            let starsHtml = renderStars(review.rating || 0);
            reviewsHtml += `
                <div class="review-item bg-light p-3 rounded-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <span class="fw-bold">${(review.student_name || 'A').charAt(0).toUpperCase()}</span>
                            </div>
                            <div>
                                <strong class="d-block">${escapeHtml(review.student_name || 'Anonymous Student')}</strong>
                                <div class="d-flex gap-1 mt-1">
                                    ${starsHtml}
                                </div>
                            </div>
                        </div>
                        <small class="text-muted">
                            <i class="bi bi-calendar3"></i> ${review.created_at || new Date().toLocaleDateString()}
                        </small>
                    </div>
                    <p class="mb-0 text-secondary mt-2 ps-2 border-start border-3 border-primary">
                        <i class="bi bi-quote me-1 text-primary opacity-50"></i>
                        "${escapeHtml(review.review || 'No review text provided.')}"
                    </p>
                </div>
            `;
        });
        
        reviewsHtml += `
                </div>
            </div>
        `;
    } else {
        reviewsHtml = `
            <div class="mt-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-chat-dots-fill text-primary me-2"></i>
                    <h5 class="fw-bold mb-0">Student Reviews</h5>
                </div>
                <div class="text-center py-4 bg-light rounded-3">
                    <i class="bi bi-star display-4 text-muted"></i>
                    <p class="mb-0 text-muted mt-2">No reviews yet for this tutor</p>
                    <small class="text-muted">Be the first to leave a review after your session!</small>
                </div>
            </div>
        `;
    }
    
    const content = `
        <div class="p-4">
            <!-- Header Section -->
            <div class="text-center mb-4">
                <img src="${tutor.profile_picture ? '/storage/' + tutor.profile_picture : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(tutor.profile_name) + '&background=4f46e5&color=fff&size=120&rounded=true'}" 
                     class="rounded-circle mb-3" 
                     width="120" height="120" 
                     style="border: 4px solid white; box-shadow: 0 5px 20px rgba(79,70,229,0.3); object-fit: cover;">
                <h2 class="fw-bold mb-2">${escapeHtml(tutor.profile_name)}</h2>
                <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                    <span class="badge-subject px-3 py-2">${escapeHtml(tutor.subject_category)}</span>
                    <span class="status-badge ${statusClass} ms-2">${statusText}</span>
                    ${tutor.booked_until ? '<span class="badge bg-secondary ms-2"><i class="bi bi-check-circle"></i> Booked till ' + escapeHtml(formatDateLabel(tutor.booked_until)) + '</span>' : '<span class="badge bg-success ms-2"><i class="bi bi-check-circle"></i> Available</span>'}
                </div>
                <div class="d-flex align-items-center justify-content-center gap-2 mt-2">
                    ${reviewsCount > 0 ? renderStars(avgRating) : '<i class="bi bi-star text-muted"></i> <i class="bi bi-star text-muted"></i> <i class="bi bi-star text-muted"></i> <i class="bi bi-star text-muted"></i> <i class="bi bi-star text-muted"></i>'}
                    <span class="text-muted">(${reviewsCount} ${reviewsCount === 1 ? 'review' : 'reviews'})</span>
                </div>
            </div>
            
            <!-- Quick Info Grid -->
            <div class="info-grid mb-4">
                <div class="info-card">
                    <i class="bi bi-briefcase-fill"></i>
                    <label>Experience</label>
                    <div class="value">${tutor.experience_years || 0} years</div>
                </div>
                <div class="info-card">
                    <i class="bi bi-cash-stack"></i>
                    <label>Hourly Rate</label>
                    <div class="value text-primary">$${parseFloat(tutor.hourly_rate || 0).toFixed(2)}<span style="font-size:0.8rem;">/hr</span></div>
                </div>
                <div class="info-card">
                    <i class="bi bi-translate"></i>
                    <label>Language</label>
                    <div class="value">${escapeHtml(tutor.language || 'English')}</div>
                </div>
                <div class="info-card">
                    <i class="bi bi-award-fill"></i>
                    <label>Specialization</label>
                    <div class="value">${escapeHtml(tutor.specialization || 'General')}</div>
                </div>
            </div>
            
            <!-- About Section -->
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-info-circle-fill text-primary me-2"></i>
                    About the Tutor
                </div>
                <div class="detail-value">${escapeHtml(tutor.description || 'No description provided.')}</div>
            </div>
            
            <!-- Qualifications Section -->
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-mortarboard-fill text-primary me-2"></i>
                    Qualifications & Education
                </div>
                <div class="detail-value">${escapeHtml(tutor.qualification || 'No qualifications listed.')}</div>
            </div>
            
            <!-- Teaching Topics Section -->
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-book-fill text-primary me-2"></i>
                    Teaching Topics
                </div>
                <div class="topics-list">
                    ${teachingTopics.length > 0 ? teachingTopics.map(topic => `<span class="topic-badge"><i class="bi bi-check-circle-fill me-1" style="font-size:0.7rem;"></i> ${escapeHtml(topic)}</span>`).join('') : '<span class="text-secondary">No specific topics listed</span>'}
                </div>
            </div>
            
            <!-- Availability Section -->
            ${availability.length > 0 ? `
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-calendar-week-fill text-primary me-2"></i>
                    Weekly Availability
                </div>
                <div class="detail-value">
                    <div class="d-flex flex-wrap gap-2">
                        ${availability.map(day => `
                            <span class="topic-badge"><i class="bi bi-check-circle-fill text-success me-1"></i> ${escapeHtml(day)}</span>
                        `).join('')}
                    </div>
                </div>
            </div>
            ` : ''}
            
            <!-- Available Hours Section -->
            ${tutor.available_from && tutor.available_until ? `
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-clock-fill text-primary me-2"></i>
                    Available Hours
                </div>
                <div class="detail-value">
                    <i class="bi bi-sunrise me-1"></i> ${tutor.available_from_label || tutor.available_from.substring(0,5)} 
                    <i class="bi bi-arrow-right mx-2"></i> 
                    <i class="bi bi-sunset me-1"></i> ${tutor.available_until_label || tutor.available_until.substring(0,5)}
                </div>
            </div>
            ` : ''}
            
            <!-- CV Download Section -->
            ${tutor.cv_file ? `
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-file-earmark-text-fill text-primary me-2"></i>
                    Curriculum Vitae (CV)
                </div>
                <div class="detail-value">
                    <a href="/storage/${tutor.cv_file}" target="_blank" class="cv-link">
                        <i class="bi bi-download"></i> Download CV / Resume
                        <i class="bi bi-box-arrow-up-right ms-1" style="font-size:0.7rem;"></i>
                    </a>
                </div>
            </div>
            ` : '<div class="detail-section"><div class="detail-label"><i class="bi bi-file-earmark-text-fill text-primary me-2"></i>CV / Resume</div><div class="detail-value text-secondary">No CV uploaded</div></div>'}
            
            <!-- Reviews Section -->
            ${reviewsHtml}
            
            <!-- Status Info -->
            <div class="detail-section">
                <div class="detail-label">
                    <i class="bi bi-shield-check text-primary me-2"></i>
                    Profile Status
                </div>
                <div class="detail-value">
                    <span class="status-badge ${statusClass}">${statusText}</span>
                    ${tutor.admin_rejection_reason ? `<div class="text-danger mt-2"><i class="bi bi-exclamation-triangle"></i> ${escapeHtml(tutor.admin_rejection_reason)}</div>` : ''}
                    ${tutor.approved_at ? `<div class="text-success mt-1 small"><i class="bi bi-calendar-check"></i> Approved on: ${new Date(tutor.approved_at).toLocaleDateString()}</div>` : ''}
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="text-center pt-3 pb-2 d-flex gap-3 justify-content-center">
                <button class="btn btn-success px-4 py-2 rounded-pill" onclick="closeModalAndBook(${tutor.id}, '${escapeHtml(tutor.profile_name)}', ${tutor.hourly_rate || 0}, ${tutor.booked_until ? `'${tutor.booked_until}'` : 'null'})">
                    <i class="bi bi-calendar-check me-1"></i> ${tutor.booked_until ? 'Book After Current Booking' : 'Book This Tutor'}
                </button>
                <button class="btn btn-secondary px-4 py-2 rounded-pill" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Close
                </button>
            </div>
        </div>
    `;
    
    document.getElementById('tutorDetailContent').innerHTML = content;
}

function closeModalAndBook(tutorId, tutorName, hourlyRate, bookedUntil) {
    tutorDetailModal.hide();
    setTimeout(() => {
        openBookingModal(tutorId, tutorName, hourlyRate, bookedUntil || null);
    }, 300);
}

function calculateDuration() {
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    
    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        
        if (end >= start) {
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            
            let durationDisplay = '';
            if (diffDays >= 30) {
                const months = Math.floor(diffDays / 30);
                const remainingDays = diffDays % 30;
                if (remainingDays > 0) {
                    durationDisplay = months + ' month' + (months > 1 ? 's' : '') + ' and ' + remainingDays + ' day' + (remainingDays > 1 ? 's' : '');
                } else {
                    durationDisplay = months + ' month' + (months > 1 ? 's' : '');
                }
            } else if (diffDays >= 7) {
                const weeks = Math.floor(diffDays / 7);
                const remainingDays = diffDays % 7;
                if (remainingDays > 0) {
                    durationDisplay = weeks + ' week' + (weeks > 1 ? 's' : '') + ' and ' + remainingDays + ' day' + (remainingDays > 1 ? 's' : '');
                } else {
                    durationDisplay = weeks + ' week' + (weeks > 1 ? 's' : '');
                }
            } else {
                durationDisplay = diffDays + ' day' + (diffDays > 1 ? 's' : '');
            }
            
            const dailyRate = currentHourlyRate * 4;
            const totalAmount = dailyRate * diffDays;
            
            document.getElementById('durationPreview').style.display = 'block';
            document.getElementById('durationText').innerHTML = `You are booking for <strong>${durationDisplay}</strong> (${diffDays} days)`;
            
            document.getElementById('pricePreview').style.display = 'block';
            document.getElementById('previewDuration').innerText = durationDisplay;
            document.getElementById('previewDays').innerText = diffDays;
            document.getElementById('previewTotal').innerText = totalAmount.toFixed(2);
        } else {
            document.getElementById('durationPreview').style.display = 'none';
            document.getElementById('pricePreview').style.display = 'none';
            showToast('End date must be after or equal to start date', 'error');
        }
    }
}

// ---------- helpers: tutor already booked (book-after flow) ----------
function nextDayStr(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    d.setDate(d.getDate() + 1);
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + day;
}

function formatDateLabel(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function openBookingModal(tutorId, tutorName, hourlyRate, bookedUntil) {
    if (bookedUntil) {
        // Pehle popup: "tutor end_date tak booked hai, continue karna hai?"
        document.getElementById('bookedNoticeTutor').innerText = tutorName;
        document.getElementById('bookedNoticeDate').innerText = formatDateLabel(bookedUntil);
        document.getElementById('bookedNoticeNext').innerText = formatDateLabel(nextDayStr(bookedUntil));

        const noticeEl = document.getElementById('bookedNoticeModal');
        const noticeModal = bootstrap.Modal.getOrCreateInstance(noticeEl);
        document.getElementById('bookedNoticeContinue').onclick = function () {
            noticeModal.hide();
            setTimeout(() => startBookingForm(tutorId, tutorName, hourlyRate, bookedUntil), 300);
        };
        noticeModal.show();
        return;
    }
    startBookingForm(tutorId, tutorName, hourlyRate, null);
}

function startBookingForm(tutorId, tutorName, hourlyRate, bookedUntil) {
    currentHourlyRate = hourlyRate;
    
    document.getElementById('bookTutorId').value = tutorId;
    document.getElementById('bookTutorName').value = tutorName;
    document.getElementById('ratePerHour').innerText = hourlyRate;
    
    // Reset form
    document.getElementById('bookingForm').reset();
    document.getElementById('topic').value = '';
    document.getElementById('message').value = '';
    document.getElementById('durationPreview').style.display = 'none';
    document.getElementById('pricePreview').style.display = 'none';
    
    // Set minimum dates (tutor booked ho to booking ke BAAD ki date se)
    const today = new Date().toISOString().split('T')[0];
    let minStart = today;
    const bookedNote = document.getElementById('bookedAfterNote');
    if (bookedUntil) {
        const afterDate = nextDayStr(bookedUntil);
        if (afterDate > minStart) { minStart = afterDate; }
        document.getElementById('bookedAfterNoteText').innerText =
            'This tutor is booked until ' + formatDateLabel(bookedUntil) + '. Your booking can start from ' + formatDateLabel(minStart) + ' onwards.';
        bookedNote.style.display = 'block';
    } else {
        bookedNote.style.display = 'none';
    }
    document.getElementById('startDate').min = minStart;
    document.getElementById('endDate').min = minStart;
    if (bookedUntil) {
        document.getElementById('startDate').value = minStart;
    }
    
    bookingModalInstance.show();
}

function submitBooking(confirmPending = false) {
    const tutorId = document.getElementById('bookTutorId').value;
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    const topic = document.getElementById('topic').value;
    const message = document.getElementById('message').value;
    const tutorName = document.getElementById('bookTutorName').value;
    
    if (!startDate || !endDate || !topic) {
        showToast('Please fill in all required fields', 'error');
        return;
    }
    
    const start = new Date(startDate);
    const end = new Date(endDate);
    
    if (end < start) {
        showToast('End date must be after or equal to start date', 'error');
        return;
    }
    
    showLoading();
    
    fetch('/student/book-tutor', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            tutor_id: tutorId,
            start_date: startDate,
            end_date: endDate,
            topic: topic,
            message: message,
            confirm_pending: confirmPending ? 1 : 0
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bookingModalInstance.hide();
            
            document.getElementById('successTutorName').innerText = tutorName;
            document.getElementById('successDuration').innerText = data.duration_display;
            document.getElementById('successAmount').innerText = data.total_amount.toFixed(2);
            
            successModalInstance.show();
        } else if (data.conflict) {
            // Time / date conflict -> popup (soft warning par "Send anyway" dobara submit karta hai)
            hideLoading();
            handleBookingConflict(data.conflict, function () { submitBooking(true); });
            return;
        } else {
            let errorMsg = data.error;
            if (typeof errorMsg === 'object') {
                errorMsg = Object.values(errorMsg).flat().join(', ');
            }
            showToast(errorMsg || 'Failed to book session', 'error');
        }
        hideLoading();
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
        hideLoading();
    });
}

function contactTutor(tutorUserId, tutorProfileId, tutorName) {
    showLoading();
    
    const greetingMessage = `Hello! I'm interested in learning with you. I found your profile on MentorAI and would love to discuss how you can help me improve my skills. Looking forward to hearing from you!`;
    
    fetch('/student/messages/start-conversation', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            tutor_user_id: tutorUserId,
            tutor_profile_id: tutorProfileId,
            greeting_message: greetingMessage
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showToast('Conversation started! Redirecting to messages...', 'success');
            setTimeout(() => {
                window.location.href = `/student/messages?chat_with=${data.chat_with_user_id}`;
            }, 1000);
        } else {
            showToast(data.error || 'Failed to start conversation. Please try again.', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    });
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 mb-2 show`;
    toast.setAttribute('role', 'alert');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 5000);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showError(message) {
    const modalContent = document.getElementById('tutorDetailContent');
    if (modalContent && tutorDetailModal) {
        modalContent.innerHTML = `
            <div class="text-center p-5">
                <i class="bi bi-exclamation-triangle display-1 text-warning"></i>
                <h4 class="mt-3">Failed to load tutor details</h4>
                <p class="text-secondary">${message}</p>
                <button class="btn btn-primary mt-3" data-bs-dismiss="modal">Close</button>
            </div>
        `;
    }
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

function showLoading() {
    document.getElementById('loading').classList.add('active');
}

function hideLoading() {
    document.getElementById('loading').classList.remove('active');
}

document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.getElementById('menuToggle');
    if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
        toggleSidebar();
    }
});
</script>

@include('Student.partials.booking-conflict')
</body>
</html>
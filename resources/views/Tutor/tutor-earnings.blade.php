<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Earnings & Payouts — Complete Financial Analytics</title>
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
        .bg-soft-gradient {
            background: linear-gradient(145deg, #f1f5ff 0%, #ffffff 100%);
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
        .payout-card {
            border-left: 4px solid;
            transition: all 0.2s;
        }
        .profile-card {
            cursor: pointer;
            transition: all 0.2s;
        }
        .profile-card:hover {
            transform: translateY(-5px);
        }
        .earnings-badge {
            background: #eef2ff;
            color: #4f46e5;
            border-radius: 60px;
            padding: 0.3rem 1rem;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .trend-up { color: #10b981; }
        .trend-down { color: #ef4444; }

        /* ---- Earnings breakdown (gross / commission / net) ---- */
        .pay-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .7rem; border-radius:60px; font-size:.72rem; font-weight:600; white-space:nowrap; }
        .pay-paid       { background:#dcfce7; color:#15803d; }
        .pay-awaiting   { background:#fef3c7; color:#b45309; }
        .pay-expired    { background:#fee2e2; color:#b91c1c; }
        .sess-completed { background:#e0e7ff; color:#4338ca; }
        .sess-approved  { background:#ede9fe; color:#6d28d9; }
        .sess-cancelled { background:#f3f4f6; color:#4b5563; }
        .earn-table th, .earn-table td { white-space:nowrap; vertical-align:middle; }
        .earn-table th { font-size:.75rem; text-transform:uppercase; letter-spacing:.03em; color:#64748b; }
        .money-gross { color:#0f172a; font-weight:600; }
        .money-comm  { color:#dc2626; font-weight:600; }
        .money-net   { color:#059669; font-weight:700; }
        .money-est   { opacity:.75; font-style:italic; }
        .formula-strip { background: linear-gradient(135deg,#eef2ff 0%,#f5f3ff 100%); border-radius:20px; }
        .formula-step { text-align:center; padding:.6rem 1rem; }
        .formula-step .v { font-size:1.25rem; font-weight:800; }
        .formula-op { font-size:1.4rem; font-weight:700; color:#94a3b8; align-self:center; }
        .payout-card small.sub { display:block; font-size:.72rem; color:#64748b; margin-top:2px; }
        @media (max-width: 768px) {
            .payout-card h3 { font-size:1.15rem; }
            .payout-card .stat-icon { display:none !important; }
            .formula-op { display:none; }
            .formula-step { padding:.4rem .6rem; }
        }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
   <!-- Sidebar -->
    @include('partials.sidebar-tutor')
<!-- <div class="p-3 mt-auto">
            <div class="assistant-card-sidebar p-3 text-center" style="background:rgba(255,255,255,0.05);border-radius:24px;">
                <i class="bi bi-cpu fs-4" style="color:#a78bfa;"></i>
                <p class="small mt-2 mb-0" style="color:#ccd9f0;">📊 Total Earned: <strong style="color:white;">${{ number_format($totalEarnings, 2) }}</strong></p>
            </div>
        </div> -->
    

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-bell fs-5 text-secondary"></i>
                <div class="student-avatar-sm">{{ substr($userName ?? 'T', 0, 2) }}</div>
            </div>
        </div>

        <!-- Page Header -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="bg-soft-gradient p-4 rounded-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <h2 class="fw-bold mb-1">💰 Earnings & Financial Analytics</h2>
                            <p class="text-secondary mb-0">Track your income, analyze trends, and manage payouts</p>
                        </div>
                        <div class="mt-3 mt-sm-0">
                            <button class="btn btn-primary-custom rounded-pill px-4" onclick="window.print()">
                                <i class="bi bi-printer"></i> Download Report
                            </button>
                            <button class="btn btn-outline-custom rounded-pill px-4 ms-2">
                                <i class="bi bi-envelope"></i> Request Payout
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- How earnings are calculated -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="formula-strip p-3">
                    <div class="d-flex flex-wrap justify-content-center align-items-stretch gap-2">
                        <div class="formula-step"><div class="small text-secondary">Student paid (gross)</div><div class="v">${{ number_format($totalGross, 2) }}</div></div>
                        <div class="formula-op">&minus;</div>
                        <div class="formula-step"><div class="small text-secondary">Platform commission ({{ rtrim(rtrim(number_format($commissionPercent, 2), '0'), '.') }}%)</div><div class="v money-comm">${{ number_format($totalCommission, 2) }}</div></div>
                        <div class="formula-op">=</div>
                        <div class="formula-step"><div class="small text-secondary">You earned (net)</div><div class="v money-net">${{ number_format($totalEarnings, 2) }}</div></div>
                    </div>
                    <div class="text-center small text-secondary mt-2">Based on {{ $paidCount }} paid {{ \Illuminate\Support\Str::plural('session', $paidCount) }}. Commission is fixed at the time each student pays.</div>
                </div>
            </div>
        </div>

        <!-- Summary Cards: row 1 -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #4f46e5;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">Net Earnings</small>
                            <h3 class="fw-bold mb-0 text-primary">${{ number_format($totalEarnings, 2) }}</h3>
                            <small class="sub">After commission, all paid sessions</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px;"><i class="bi bi-cash-stack"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #0ea5e9;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">Student Paid (Gross)</small>
                            <h3 class="fw-bold mb-0" style="color:#0ea5e9;">${{ number_format($totalGross, 2) }}</h3>
                            <small class="sub">Actual amount before deduction</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background:#e0f2fe;"><i class="bi bi-wallet2" style="color:#0ea5e9;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #ef4444;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">Commission Deducted</small>
                            <h3 class="fw-bold mb-0" style="color:#ef4444;">${{ number_format($totalCommission, 2) }}</h3>
                            <small class="sub">{{ rtrim(rtrim(number_format($commissionPercent, 2), '0'), '.') }}% platform fee</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background:#fee2e2;"><i class="bi bi-scissors" style="color:#ef4444;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #f59e0b;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">Awaiting Payment</small>
                            <h3 class="fw-bold mb-0" style="color: #f59e0b;">${{ number_format($pendingNet, 2) }}</h3>
                            <small class="sub">{{ $pendingCount }} {{ \Illuminate\Support\Str::plural('request', $pendingCount) }} accepted, student has not paid (gross ${{ number_format($pendingGross, 2) }})</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background: #fef3c7;"><i class="bi bi-hourglass-split" style="color: #f59e0b;"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Cards: row 2 -->
        <div class="row g-3 mb-5">
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #8b5cf6;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">This Month</small>
                            <h3 class="fw-bold mb-0" style="color: #8b5cf6;">${{ number_format($thisMonthNet, 2) }}</h3>
                            <small class="sub">
                                @if($monthlyTrend > 0)<span class="trend-up"><i class="bi bi-arrow-up-short"></i>{{ $monthlyTrend }}%</span>
                                @elseif($monthlyTrend < 0)<span class="trend-down"><i class="bi bi-arrow-down-short"></i>{{ abs($monthlyTrend) }}%</span>
                                @else <span>0%</span>@endif
                                vs last month &middot; Best: {{ $bestMonthName }}@if($bestMonthEarnings > 0) (${{ number_format($bestMonthEarnings, 2) }})@endif
                            </small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background: #ede9fe;"><i class="bi bi-trophy" style="color: #8b5cf6;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #10b981;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">Completed Sessions</small>
                            <h3 class="fw-bold mb-0" style="color: #10b981;">${{ number_format($completedNet, 2) }}</h3>
                            <small class="sub">Paid and session finished</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background: #d1fae5;"><i class="bi bi-check-circle" style="color: #10b981;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #6366f1;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">In Progress (Paid)</small>
                            <h3 class="fw-bold mb-0" style="color: #6366f1;">${{ number_format($inProgressNet, 2) }}</h3>
                            <small class="sub">Paid, sessions still running / upcoming</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background: #e0e7ff;"><i class="bi bi-play-circle" style="color: #6366f1;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dashboard-card p-3 payout-card" style="border-left-color: #94a3b8;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary">Expired (Not Paid)</small>
                            <h3 class="fw-bold mb-0" style="color: #64748b;">${{ number_format($expiredGross, 2) }}</h3>
                            <small class="sub">{{ $expiredCount }} {{ \Illuminate\Support\Str::plural('request', $expiredCount) }} auto-cancelled, no payment in time</small>
                        </div>
                        <div class="stat-icon" style="width: 45px; height: 45px; background: #f1f5f9;"><i class="bi bi-x-octagon" style="color: #64748b;"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time Period Filter Tabs -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="dashboard-card p-3">
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-sm rounded-pill filter-chip active" data-period="daily">Daily</button>
                        <button class="btn btn-sm rounded-pill filter-chip" data-period="weekly">Weekly</button>
                        <button class="btn btn-sm rounded-pill filter-chip" data-period="monthly">Monthly</button>
                        <button class="btn btn-sm rounded-pill filter-chip" data-period="yearly">Yearly</button>
                        <button class="btn btn-sm rounded-pill filter-chip" data-period="profile">By Profile</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Chart -->
        <div class="row g-4 mb-5" id="dailyChartContainer">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold"><i class="bi bi-calendar-day me-2 text-primary"></i>Daily Earnings (Last 30 Days)</h5>
                        <span class="earnings-badge">Total: ${{ number_format(array_sum($dailyData), 2) }}</span>
                    </div>
                    <canvas id="dailyEarningsChart" style="max-height: 350px; width:100%"></canvas>
                </div>
            </div>
        </div>

        <!-- Weekly Chart -->
        <div class="row g-4 mb-5" id="weeklyChartContainer" style="display: none;">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold"><i class="bi bi-calendar-week me-2 text-primary"></i>Weekly Earnings (Last 12 Weeks)</h5>
                        <span class="earnings-badge">Total: ${{ number_format(array_sum($weeklyData), 2) }}</span>
                    </div>
                    <canvas id="weeklyEarningsChart" style="max-height: 350px; width:100%"></canvas>
                </div>
            </div>
        </div>

        <!-- Monthly Chart -->
        <div class="row g-4 mb-5" id="monthlyChartContainer" style="display: none;">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold"><i class="bi bi-calendar-month me-2 text-primary"></i>Monthly Earnings ({{ $currentYear }})</h5>
                        <span class="earnings-badge">
                            @if($monthlyTrend > 0)
                                <i class="bi bi-arrow-up-short trend-up"></i> {{ $monthlyTrend }}% vs last month
                            @elseif($monthlyTrend < 0)
                                <i class="bi bi-arrow-down-short trend-down"></i> {{ abs($monthlyTrend) }}% vs last month
                            @else
                                No change
                            @endif
                        </span>
                    </div>
                    <canvas id="monthlyEarningsChart" style="max-height: 350px; width:100%"></canvas>
                </div>
            </div>
        </div>

        <!-- Yearly Chart -->
        <div class="row g-4 mb-5" id="yearlyChartContainer" style="display: none;">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold"><i class="bi bi-calendar3 me-2 text-primary"></i>Yearly Earnings Overview</h5>
                    </div>
                    <canvas id="yearlyEarningsChart" style="max-height: 350px; width:100%"></canvas>
                </div>
            </div>
        </div>

        <!-- Profile-wise Earnings -->
        <div class="row g-4 mb-5" id="profileChartContainer" style="display: none;">
            <div class="col-lg-5">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Profile-wise Distribution</h5>
                    <canvas id="profilePieChart" style="max-height: 300px; width:100%"></canvas>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-bar-chart-steps me-2 text-primary"></i>Profile Performance Comparison</h5>
                    <canvas id="profileBarChart" style="max-height: 300px; width:100%"></canvas>
                </div>
            </div>
        </div>

        <!-- Profile Monthly Breakdown -->
        <div class="row g-4 mb-5">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-graph-up me-2 text-primary"></i>Profile Monthly Earnings Comparison</h5>
                    <canvas id="profileMonthlyChart" style="max-height: 400px; width:100%"></canvas>
                    <div class="mt-3 text-center">
                        <small class="text-secondary">Showing monthly earnings breakdown by profile for {{ $currentYear }}</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Cards -->
        <div class="row g-4 mb-5">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-person-badge me-2 text-primary"></i>Your Profiles Performance</h5>
                    <div class="row">
                        @foreach($profileEarnings as $profileId => $profile)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="profile-card p-3 rounded-3 border" style="cursor: default;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="fw-bold mb-1">{{ $profile['profile_name'] }}</h6>
                                            <small class="text-muted">{{ $profile['subject_category'] ?? 'General' }}</small>
                                        </div>
                                        <div class="stat-icon" style="width: 40px; height: 40px; background: {{ $profile['color'] }}20;">
                                            <i class="bi bi-cash-stack" style="color: {{ $profile['color'] }}; font-size: 1.2rem;"></i>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <div class="d-flex justify-content-between">
                                            <small>Hourly Rate:</small>
                                            <strong>${{ number_format($profile['hourly_rate'] ?? 0, 2) }}/hr</strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>Sessions (paid / total):</small>
                                            <strong>{{ $profile['paid_sessions'] }} / {{ $profile['total_sessions'] }}</strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>Student paid (gross):</small>
                                            <strong>${{ number_format($profile['gross'], 2) }}</strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>Commission:</small>
                                            <strong class="money-comm">-${{ number_format($profile['commission'], 2) }}</strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>You earned (net):</small>
                                            <strong class="money-net">${{ number_format($profile['total_earnings'], 2) }}</strong>
                                        </div>
                                        <div class="progress progress-custom mt-2">
                                            @php $percentage = $totalEarnings > 0 ? ($profile['total_earnings'] / $totalEarnings) * 100 : 0; @endphp
                                            <div class="progress-bar" style="width: {{ $percentage }}%; background: {{ $profile['color'] }};"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction History -->
        <div class="row g-4">
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Transaction History</h5>
                        <div class="input-group position-relative" style="max-width: 250px;">
                            <input type="text" class="form-control form-control-sm rounded-pill" id="searchTransaction" placeholder="Search transactions...">
                            <i class="bi bi-search position-absolute end-0 me-3 top-50 translate-middle-y"></i>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle earn-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Profile / Topic</th>
                                    <th class="text-end">Session Amount</th>
                                    <th class="text-end">Commission</th>
                                    <th class="text-end">You Earn</th>
                                    <th>Payment</th>
                                    <th>Session</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transactions as $transaction)
                                    @php
                                        $ps    = $transaction->payment_status;
                                        $gross = (float) $transaction->total_amount;
                                        if ($ps === 'paid') {
                                            $net  = $transaction->tutor_amount !== null ? (float) $transaction->tutor_amount : $gross;
                                            $comm = $transaction->commission_amount !== null ? (float) $transaction->commission_amount : round($gross - $net, 2);
                                            $est  = false;
                                        } elseif ($ps === 'pending') {
                                            $comm = round($gross * $commissionPercent / 100, 2);
                                            $net  = round($gross - $comm, 2);
                                            $est  = true;     // abhi student ne pay nahi kiya: andaza
                                        } else {
                                            $comm = 0; $net = 0; $est = false;
                                        }
                                        $when = $transaction->paid_at ?: $transaction->created_at;
                                    @endphp
                                    <tr>
                                        <td>
                                            {{ $when->format('M d, Y') }}
                                            <div class="small text-secondary">{{ $ps === 'paid' ? 'Paid ' . $when->format('g:i A') : 'Requested ' . $transaction->created_at->format('M d') }}</div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="student-avatar-sm" style="width: 28px; height: 28px; font-size: 0.7rem;">
                                                    {{ substr($transaction->student->name ?? 'S', 0, 2) }}
                                                </div>
                                                <span>{{ $transaction->student->name ?? 'Student' }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $transaction->tutor->profile_name ?? 'N/A' }}</div>
                                            <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($transaction->topic ?? 'Tutoring Session', 28) }}</div>
                                        </td>
                                        <td class="text-end money-gross">${{ number_format($gross, 2) }}</td>
                                        <td class="text-end money-comm {{ $est ? 'money-est' : '' }}">
                                            @if($ps === 'expired') &mdash; @else -${{ number_format($comm, 2) }}@endif
                                        </td>
                                        <td class="text-end money-net {{ $est ? 'money-est' : '' }}">
                                            @if($ps === 'expired') $0.00 @else {{ $est ? '~' : '' }}${{ number_format($net, 2) }}@endif
                                        </td>
                                        <td>
                                            @if($ps === 'paid')
                                                <span class="pay-badge pay-paid"><i class="bi bi-check-circle-fill"></i> Paid</span>
                                            @elseif($ps === 'pending')
                                                <span class="pay-badge pay-awaiting"><i class="bi bi-hourglass-split"></i> Awaiting payment</span>
                                                @if($transaction->payment_due_at)
                                                    <div class="small text-secondary">Due {{ $transaction->payment_due_at->format('M d, g:i A') }}</div>
                                                @endif
                                            @else
                                                <span class="pay-badge pay-expired"><i class="bi bi-x-circle-fill"></i> Expired (not paid)</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($transaction->status == 'completed')
                                                <span class="pay-badge sess-completed">Completed</span>
                                            @elseif($transaction->status == 'approved')
                                                <span class="pay-badge sess-approved">Approved</span>
                                            @else
                                                <span class="pay-badge sess-cancelled">{{ ucfirst($transaction->status) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="bi bi-inbox fs-1 text-muted"></i>
                                            <p class="text-muted mt-2">No transactions found</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-secondary mt-2"><i class="bi bi-info-circle"></i> Rows marked with <strong>~</strong> are estimates: the student has not paid yet, so no money has been received.</div>
                    <div class="mt-3">
                        {{ $transactions->links() }}
                    </div>
                </div>
            </div>
        </div>

        <footer class="mt-5 pt-3 text-center text-secondary small d-flex justify-content-between flex-wrap">
            <span><i class="bi bi-shield-check"></i> Secure & Verified</span>
            <span>💰 Earnings count only after the student has paid. Net = amount paid minus platform commission.</span>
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
    
    // Chart Data from PHP
    const dailyLabels = {!! json_encode($dailyLabels) !!};
    const dailyData = {!! json_encode($dailyData) !!};
    const weekLabels = {!! json_encode($weekLabels) !!};
    const weeklyData = {!! json_encode($weeklyData) !!};
    const monthNames = {!! json_encode($monthNames) !!};
    const monthlyData = {!! json_encode(array_values($monthlyData)) !!};
    const yearlyData = {!! json_encode(array_values($yearlyData)) !!};
    const yearlyLabels = {!! json_encode(array_keys($yearlyData)) !!};
    
    // Profile data
    const profileNames = {!! json_encode(array_column($profileEarnings, 'profile_name')) !!};
    const profileEarnings = {!! json_encode(array_column($profileEarnings, 'total_earnings')) !!};
    const profileColors = {!! json_encode(array_column($profileEarnings, 'color')) !!};
    
    // Profile monthly data
    const profileMonthlyData = {!! json_encode($profileMonthlyData) !!};
    
    // Initialize Daily Chart
    const dailyCtx = document.getElementById('dailyEarningsChart').getContext('2d');
    new Chart(dailyCtx, {
        type: 'bar',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Daily Earnings ($)',
                data: dailyData,
                backgroundColor: 'rgba(79,70,229,0.6)',
                borderColor: '#4f46e5',
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                tooltip: { callbacks: { label: (ctx) => `$${ctx.raw.toFixed(2)}` } }
            },
            scales: {
                y: { ticks: { callback: (value) => '$' + value }, beginAtZero: true }
            }
        }
    });
    
    // Weekly Chart
    const weeklyCtx = document.getElementById('weeklyEarningsChart').getContext('2d');
    new Chart(weeklyCtx, {
        type: 'line',
        data: {
            labels: weekLabels,
            datasets: [{
                label: 'Weekly Earnings ($)',
                data: weeklyData,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,0.05)',
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#4f46e5',
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: { tooltip: { callbacks: { label: (ctx) => `$${ctx.raw.toFixed(2)}` } } },
            scales: { y: { ticks: { callback: (value) => '$' + value }, beginAtZero: true } }
        }
    });
    
    // Monthly Chart
    const monthlyCtx = document.getElementById('monthlyEarningsChart').getContext('2d');
    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: monthNames,
            datasets: [{
                label: 'Monthly Earnings ($)',
                data: monthlyData,
                backgroundColor: 'linear-gradient(135deg, #4f46e5, #8b5cf6)',
                backgroundColor: function(context) {
                    const value = context.raw;
                    return value > 0 ? '#4f46e5' : '#e2e8f0';
                },
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { tooltip: { callbacks: { label: (ctx) => `$${ctx.raw.toFixed(2)}` } } },
            scales: { y: { ticks: { callback: (value) => '$' + value }, beginAtZero: true } }
        }
    });
    
    // Yearly Chart
    const yearlyCtx = document.getElementById('yearlyEarningsChart').getContext('2d');
    new Chart(yearlyCtx, {
        type: 'line',
        data: {
            labels: yearlyLabels,
            datasets: [{
                label: 'Yearly Earnings ($)',
                data: yearlyData,
                borderColor: '#8b5cf6',
                backgroundColor: 'rgba(139,92,246,0.1)',
                fill: true,
                tension: 0.3,
                pointBackgroundColor: '#8b5cf6',
                pointRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { tooltip: { callbacks: { label: (ctx) => `$${ctx.raw.toFixed(2)}` } } },
            scales: { y: { ticks: { callback: (value) => '$' + value }, beginAtZero: true } }
        }
    });
    
    // Profile Pie Chart
    const pieCtx = document.getElementById('profilePieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: profileNames,
            datasets: [{
                data: profileEarnings,
                backgroundColor: profileColors,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: (ctx) => `${ctx.label}: $${ctx.raw.toFixed(2)}` } }
            }
        }
    });
    
    // Profile Bar Chart
    const barCtx = document.getElementById('profileBarChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: profileNames,
            datasets: [{
                label: 'Total Earnings ($)',
                data: profileEarnings,
                backgroundColor: profileColors,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { tooltip: { callbacks: { label: (ctx) => `$${ctx.raw.toFixed(2)}` } } },
            scales: { y: { ticks: { callback: (value) => '$' + value }, beginAtZero: true } }
        }
    });
    
    // Profile Monthly Comparison Chart
    const profileMonthlyCtx = document.getElementById('profileMonthlyChart').getContext('2d');
    const profileMonthlyDatasets = [];
    @foreach($profileEarnings as $profileId => $profile)
    profileMonthlyDatasets.push({
        label: '{{ $profile["profile_name"] }}',
        data: {!! json_encode(array_values($profileMonthlyData[$profileId] ?? array_fill(1, 12, 0))) !!},
        borderColor: '{{ $profile["color"] }}',
        backgroundColor: '{{ $profile["color"] }}20',
        tension: 0.3,
        fill: false,
        pointBackgroundColor: '{{ $profile["color"] }}',
        pointRadius: 4
    });
    @endforeach
    
    new Chart(profileMonthlyCtx, {
        type: 'line',
        data: {
            labels: monthNames,
            datasets: profileMonthlyDatasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: $${ctx.raw.toFixed(2)}` } }
            },
            scales: {
                y: { ticks: { callback: (value) => '$' + value }, beginAtZero: true, title: { display: true, text: 'Earnings ($)' } },
                x: { title: { display: true, text: 'Month' } }
            }
        }
    });
    
    // Period Filter Tabs
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            
            const period = this.dataset.period;
            document.getElementById('dailyChartContainer').style.display = period === 'daily' ? 'block' : 'none';
            document.getElementById('weeklyChartContainer').style.display = period === 'weekly' ? 'block' : 'none';
            document.getElementById('monthlyChartContainer').style.display = period === 'monthly' ? 'block' : 'none';
            document.getElementById('yearlyChartContainer').style.display = period === 'yearly' ? 'block' : 'none';
            document.getElementById('profileChartContainer').style.display = period === 'profile' ? 'block' : 'none';
        });
    });
    
    // Search transaction
    document.getElementById('searchTransaction').addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('.table tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
</script>
</body>
</html>
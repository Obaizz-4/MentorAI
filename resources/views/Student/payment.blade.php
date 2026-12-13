{{-- resources/views/student/payments.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>MentorAI | Payments - Transaction History</title>
    <!-- Google Fonts + Bootstrap 5 + Icons + Chart.js -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
            transition: all 0.25s;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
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
            padding: 20px 24px;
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
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 16px;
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
                background: rgba(0,0,0,0.4);
                z-index: 1040;
                display: none;
            }
            .overlay.active {
                display: block;
            }
        }
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.7rem 1.3rem;
            border-radius: 12px;
            margin: 0.2rem 1rem;
            color: #ccd9f0;
            transition: all 0.2s;
        }
        .sidebar .nav-link i {
            width: 26px;
            font-size: 1.1rem;
            color: #a78bfa;
        }
        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: rgba(79, 70, 229, 0.2);
            color: white;
        }
        .sidebar .nav-link.active i,
        .sidebar .nav-link:hover i {
            color: white;
        }
        .sidebar-brand {
            color: white !important;
        }
        .dashboard-card {
            background: white;
            border-radius: 20px;
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        /* FIX: pehle har .dashboard-card ki height:100% thi, is liye "Payment required" card poori screen
           bhar leta tha aur neeche ke stats nazar nahi aate the. Ab sirf grid ke andar wale cards barabar hote hain. */
        .row > [class*="col"] > .dashboard-card { height: 100%; }
        .stat-icon {
            width: 48px;
            height: 48px;
            background: #f0f3ff;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #4f46e5;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }
        .status-approved {
            background: #dbeafe;
            color: #1e40af;
        }
        .status-requested {
            background: #fed7aa;
            color: #92400e;
        }
        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 40px;
            transition: all 0.2s;
            padding: 8px 20px;
            font-size: 0.85rem;
        }
        .btn-primary-custom:hover {
            transform: translateY(-1px);
            background: linear-gradient(135deg, #4338ca, #6d28d9);
            color: white;
        }
        .btn-outline-custom {
            border: 1.5px solid #4f46e5;
            background: transparent;
            color: #1f2b48;
            border-radius: 40px;
            padding: 8px 20px;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .btn-outline-custom:hover {
            background: #4f46e5;
            color: white;
        }
        .payment-table th {
            background: #f8fafc;
            border-bottom: 2px solid #eef2ff;
            font-weight: 600;
            color: #1e293b;
            font-size: 0.75rem;
            padding: 12px 16px;
        }
        .payment-table td {
            padding: 14px 16px;
            vertical-align: middle;
            font-size: 0.85rem;
        }
        .tutor-avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: 18px;
            object-fit: cover;
        }
        .nav-pills-custom .nav-link {
            border-radius: 40px;
            padding: 0.5rem 1.2rem;
            color: #64748b;
            font-weight: 500;
            font-size: 0.85rem;
        }
        .nav-pills-custom .nav-link.active {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
        }
        .amount-positive {
            color: #10b981;
            font-weight: 700;
        }
        .filter-btn {
            padding: 5px 14px;
            border-radius: 30px;
            background: #f1f5f9;
            border: none;
            font-size: 0.75rem;
            transition: all 0.2s;
        }
        .filter-btn.active {
            background: #4f46e5;
            color: white;
        }
        .search-box {
            border-radius: 30px;
            padding: 6px 14px;
            border: 1px solid #e2e8f0;
            font-size: 0.85rem;
        }
        .search-box:focus {
            border-color: #4f46e5;
            outline: none;
        }
        .assistant-card-sidebar {
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.08);
            color: #ccd9f0;
        }
        .stat-value {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 0;
            line-height: 1.2;
        }
        .stat-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }
        .btn-sm-custom {
            padding: 4px 12px;
            font-size: 0.7rem;
        }
        .cursor-pointer {
            cursor: pointer;
        }
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 250px;
        }

        /* ---- Payment status badges + responsive tweaks ---- */
        .pay-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .7rem; border-radius:60px; font-size:.72rem; font-weight:600; white-space:nowrap; }
        .pay-paid       { background:#dcfce7; color:#15803d; }
        .pay-processing { background:#fef3c7; color:#b45309; }
        .pay-cancelled  { background:#f3f4f6; color:#4b5563; }
        .pay-failed     { background:#fee2e2; color:#b91c1c; }
        .pay-center-card { border:2px solid #fde68a; }
        .pay-item { background:#fffbeb; border-radius:20px; }
        .history-table td, .history-table th { white-space:nowrap; vertical-align:middle; }
        @media (max-width: 768px) {
            .stat-value { font-size:1.4rem; }
            .dashboard-card { border-radius:16px; }
            .pay-center-card h5 { font-size:1rem; }
        }
        @keyframes spinSync { to { transform: rotate(360deg); } }
        .spin-sync { display:inline-block; animation: spinSync 1s linear infinite; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    <!-- SIDEBAR - EXACTLY FROM findTutors.blade.php -->
    @include('partials.sidebar-student')

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <i class="bi bi-bell fs-5 text-secondary"></i>
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'S') }}" class="rounded-circle" width="36" height="36">
            </div>
        </div>

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="fw-bold fs-3 mb-0">Payments</h1>
                <p class="text-secondary mb-0 small">Track your transaction history and spending</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-custom" onclick="window.print()"><i class="bi bi-download me-1"></i> Export</button>
                <a href="{{ route('Student_find-tutors') }}" class="btn btn-primary-custom"><i class="bi bi-plus-circle me-1"></i> Book Session</a>
            </div>
        </div>

        {{-- ===== Payment Center (Safepay): awaiting payments + paid history ===== --}}
        @php
            $payBanner = request()->query('paid');
            $payRef    = request()->query('ref');
            // Agar "verifying" page khulte hi Safepay se confirm ho chuka hai to seedha success dikhao
            if ($payBanner === '2' && $payRef && isset($paymentHistory)
                && $paymentHistory->contains(function ($p) use ($payRef) { return $p->reference === $payRef && $p->status === 'paid'; })) {
                $payBanner = '1';
            }
        @endphp
        @if($payBanner === '1')
            <div class="alert alert-success rounded-4 d-flex align-items-start gap-2"><i class="bi bi-check-circle-fill fs-5"></i><div><strong>Payment successful!</strong> Your sessions are confirmed{{ $payRef ? ' (ref ' . $payRef . ')' : '' }}. You can join each class from <a href="{{ route('Student_my-sessions') }}" class="alert-link">My Sessions</a>.</div></div>
        @elseif($payBanner === '2')
            <div class="alert alert-info rounded-4 d-flex align-items-start gap-2" id="verifyBanner"><i class="bi bi-arrow-repeat fs-5 spin-sync"></i><div><strong>Verifying your payment...</strong> We are confirming it with Safepay. This page updates automatically, no need to refresh.</div></div>
        @elseif($payBanner === '0')
            <div class="alert alert-warning rounded-4 d-flex align-items-start gap-2"><i class="bi bi-exclamation-triangle-fill fs-5"></i><div>We could not confirm your payment. If money was deducted, wait a minute: this page checks Safepay automatically. Otherwise contact support.</div></div>
        @endif
        @if(request()->query('synced'))
            <div class="alert alert-info rounded-4"><i class="bi bi-arrow-repeat"></i> Your payment status was updated. Everything below is up to date.</div>
        @endif
        @if(session('success'))<div class="alert alert-success rounded-4">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger rounded-4">{{ session('error') }}</div>@endif

        @if(isset($awaitingPayments) && $awaitingPayments->count() > 0)
            <div class="dashboard-card pay-center-card p-3 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="fw-bold mb-1"><i class="bi bi-hourglass-split text-warning"></i> Payment required</h5>
                    <span class="pay-badge pay-processing">Total due: ${{ number_format($awaitingAmount ?? 0, 2) }}</span>
                </div>
                <p class="small text-secondary mb-3">These tutors accepted your request. Pay before the timer ends or the request is cancelled automatically.</p>
                <div class="row g-3">
                    @foreach($awaitingPayments as $aw)
                        @php $awName = $aw->tutor->profile_name ?? ($aw->tutor->user->name ?? 'Tutor'); @endphp
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 pay-item">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div><div class="fw-bold">{{ $awName }}</div><div class="small text-secondary">{{ $aw->tutor->subject_category ?? 'General' }} &middot; {{ $aw->total_days }} days</div></div>
                                    <div class="fw-bold text-primary">${{ number_format($aw->total_amount, 2) }}</div>
                                </div>
                                <div class="small text-secondary mb-2">Time left: <strong class="pc-due" style="font-family:'Courier New',monospace;color:#b45309;" data-due="{{ optional($aw->payment_due_at)->timestamp }}">--:--:--</strong></div>
                                <a href="{{ route('student.pay.show', $aw->id) }}" class="btn btn-success btn-sm w-100 fw-semibold"><i class="bi bi-lock-fill"></i> Pay Now</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(isset($paymentHistory) && $paymentHistory->count() > 0)
            <div class="dashboard-card p-3 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-receipt text-success"></i> Payment history</h5>
                    <small class="text-secondary">Every payment attempt with its current status</small>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 history-table">
                        <thead><tr class="small text-secondary"><th>Date</th><th>Tutor</th><th>Subject</th><th>Session dates</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        @foreach($paymentHistory as $pp)
                            @php
                                $bk = $pp->booking;
                                $recent = $pp->created_at && $pp->created_at->gt(now()->subMinutes(30));
                                $canRetry = $bk && $bk->status === 'approved' && $bk->payment_status === 'pending' && !$pp->isPaid();
                            @endphp
                            <tr>
                                <td class="small">{{ optional($pp->paid_at ?? $pp->created_at)->format('M j, Y g:i A') }}</td>
                                <td>{{ optional($pp->tutor)->profile_name ?? optional(optional($pp->tutor)->user)->name }}</td>
                                <td class="small">{{ optional($pp->tutor)->subject_category }}</td>
                                <td class="small">{{ optional(optional($bk)->start_date)->format('M j') }} - {{ optional(optional($bk)->end_date)->format('M j') }}</td>
                                <td class="text-end fw-semibold">{{ $pp->currency }} {{ number_format($pp->amount, 2) }}</td>
                                <td>
                                    @if($pp->status === 'paid')
                                        <span class="pay-badge pay-paid"><i class="bi bi-check-circle-fill"></i> Paid</span>
                                    @elseif($pp->status === 'initiated' && $recent)
                                        <span class="pay-badge pay-processing"><i class="bi bi-hourglass-split"></i> Processing</span>
                                    @elseif($pp->status === 'initiated')
                                        <span class="pay-badge pay-cancelled"><i class="bi bi-dash-circle"></i> Not completed</span>
                                    @elseif($pp->status === 'failed')
                                        <span class="pay-badge pay-failed" title="{{ $pp->failure_reason }}"><i class="bi bi-x-circle-fill"></i> Failed</span>
                                    @else
                                        <span class="pay-badge pay-cancelled" title="{{ $pp->failure_reason }}"><i class="bi bi-slash-circle"></i> Cancelled</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($pp->isPaid())
                                        <a href="{{ route('student.receipt', $pp->id) }}" class="btn btn-outline-primary btn-sm rounded-pill"><i class="bi bi-file-earmark-text"></i> Receipt</a>
                                    @elseif($canRetry)
                                        <a href="{{ route('student.pay.show', $bk->id) }}" class="btn btn-success btn-sm rounded-pill"><i class="bi bi-lock-fill"></i> Pay now</a>
                                    @else
                                        <span class="text-secondary small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Stats Cards Row 1 -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Total Spend</div>
                            <div class="stat-value">${{ number_format($totalSpend, 2) }}</div>
                            <small class="text-success"><i class="bi bi-check-circle-fill"></i> Paid via Safepay</small>
                        </div>
                        <div class="stat-icon"><i class="bi bi-credit-card-fill"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Ongoing</div>
                            <div class="stat-value">${{ number_format($ongoingAmount, 2) }}</div>
                            <small class="text-warning"><i class="bi bi-clock-history"></i> Paid, in progress</small>
                        </div>
                        <div class="stat-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Requested</div>
                            <div class="stat-value">${{ number_format($requestedAmount, 2) }}</div>
                            <small class="text-info"><i class="bi bi-send"></i> Pending approval</small>
                        </div>
                        <div class="stat-icon" style="background:#dbeafe; color:#2563eb;"><i class="bi bi-envelope-paper"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="dashboard-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Monthly Spend</div>
                            <div class="stat-value">${{ number_format($currentMonthEarnings, 2) }}</div>
                            <small class="{{ $percentageChange >= 0 ? 'text-success' : 'text-danger' }}">
                                <i class="bi bi-arrow-{{ $percentageChange >= 0 ? 'up' : 'down' }}-short"></i>
                                {{ abs(round($percentageChange, 1)) }}% vs last month
                            </small>
                        </div>
                        <div class="stat-icon" style="background:#ede9fe; color:#7c3aed;"><i class="bi bi-calendar-month"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Row 2 -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="dashboard-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Total Bookings</div>
                            <div class="stat-value fs-2">{{ $totalBookings }}</div>
                        </div>
                        <div class="bg-light rounded-circle p-2 px-3"><i class="bi bi-journal-bookmark-fill text-primary"></i></div>
                    </div>
                    <div class="mt-2 small text-secondary">
                        <i class="bi bi-check-circle text-success"></i> {{ $completedCount }} completed |
                        <i class="bi bi-hourglass text-warning"></i> {{ $approvedCount }} ongoing |
                        <i class="bi bi-send text-info"></i> {{ $requestedCount }} requested
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Average per Session</div>
                            <div class="stat-value fs-2">${{ number_format($averageAmount, 2) }}</div>
                        </div>
                        <div class="bg-light rounded-circle p-2 px-3"><i class="bi bi-calculator-fill text-primary"></i></div>
                    </div>
                    <div class="mt-2 small text-secondary">Based on your paid sessions</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Estimated Savings</div>
                            <div class="stat-value fs-2">${{ number_format($totalSpend * 0.15, 2) }}</div>
                        </div>
                        <div class="bg-light rounded-circle p-2 px-3"><i class="bi bi-gem text-primary"></i></div>
                    </div>
                    <div class="mt-2 small text-success"><i class="bi bi-star-fill"></i> With MentorAI platform</div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="dashboard-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                        <h6 class="fw-bold mb-0"><i class="bi bi-graph-up me-2 text-primary"></i> Spending Trends</h6>
                        <div class="filter-buttons">
                            <button class="filter-btn active" data-period="6months" onclick="changeChartPeriod('6months', this)">6 Months</button>
                            <button class="filter-btn" data-period="year" onclick="changeChartPeriod('year', this)">This Year</button>
                        </div>
                    </div>
                    <canvas id="spendingChart" height="260" style="max-height:260px;"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="dashboard-card p-3 h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-primary"></i> Distribution</h6>
                    <canvas id="distributionChart" height="180" style="max-height:180px;"></canvas>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between small mb-1"><span><i class="bi bi-circle-fill text-success me-1"></i> Paid &amp; done</span><span class="fw-bold">${{ number_format(max(0, $totalSpend - $ongoingAmount), 2) }}</span></div>
                        <div class="d-flex justify-content-between small mb-1"><span><i class="bi bi-circle-fill text-primary me-1"></i> Paid, ongoing</span><span class="fw-bold">${{ number_format($ongoingAmount, 2) }}</span></div>
                        <div class="d-flex justify-content-between small mb-1"><span><i class="bi bi-circle-fill text-warning me-1"></i> Awaiting payment</span><span class="fw-bold">${{ number_format($awaitingAmount ?? 0, 2) }}</span></div>
                        <div class="d-flex justify-content-between small mb-1"><span><i class="bi bi-circle-fill text-info me-1"></i> Requested</span><span class="fw-bold">${{ number_format($requestedAmount, 2) }}</span></div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between small fw-bold"><span>Total</span><span>${{ number_format($totalSpend + ($awaitingAmount ?? 0) + $requestedAmount, 2) }}</span></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions Section -->
        <div class="dashboard-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-primary"></i> Transaction History</h6>
                <div style="width: 240px;">
                    <input type="text" class="form-control search-box" id="searchTransaction" placeholder="Search transactions...">
                </div>
            </div>

            <ul class="nav nav-pills nav-pills-custom mb-3" id="paymentTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="all-tab" data-bs-toggle="pill" data-bs-target="#all" type="button" role="tab">All ({{ $totalBookings }})</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="completed-tab" data-bs-toggle="pill" data-bs-target="#completed" type="button" role="tab">Completed ({{ $completedCount }})</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="ongoing-tab" data-bs-toggle="pill" data-bs-target="#ongoing" type="button" role="tab">Ongoing ({{ $approvedCount }})</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="requested-tab" data-bs-toggle="pill" data-bs-target="#requested" type="button" role="tab">Requested ({{ $requestedCount }})</button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- ALL TRANSACTIONS -->
                <div class="tab-pane fade show active" id="all" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table payment-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tutor</th>
                                    <th>Topic</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $allBookings = $completedBookings->concat($approvedBookings)->concat($requestedBookings)->sortByDesc('created_at');
                                @endphp
                                @forelse($allBookings as $booking)
                                <tr class="transaction-row" data-search="{{ strtolower(($booking->tutor->profile_name ?? '') . ' ' . ($booking->topic ?? '')) }}">
                                    <td><span class="fw-mono">#{{ str_pad($booking->id, 6, '0', STR_PAD_LEFT) }}</span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($booking->tutor->profile_name ?? 'T') }}" class="tutor-avatar-sm">
                                            <div>
                                                <strong>{{ $booking->tutor->profile_name ?? 'Unknown' }}</strong>
                                                <br><small class="text-secondary">{{ $booking->tutor->subject_category ?? 'General' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ Str::limit($booking->topic ?? 'Session', 35) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->start_date)->format('M d, Y') }}</td>
                                    <td class="amount-positive">${{ number_format($booking->total_amount, 2) }}</td>
                                    <td>
                                        @if($booking->status == 'completed')
                                            <span class="status-badge status-completed"><i class="bi bi-check-circle"></i> Completed</span>
                                        @elseif($booking->status == 'approved' && $booking->payment_status == 'pending')
                                            <span class="pay-badge pay-processing"><i class="bi bi-hourglass-split"></i> Payment due</span>
                                        @elseif($booking->status == 'approved')
                                            <span class="status-badge status-approved"><i class="bi bi-clock"></i> Paid &middot; Ongoing</span>
                                        @elseif($booking->status == 'requested')
                                            <span class="status-badge status-requested"><i class="bi bi-send"></i> Requested</span>
                                        @else
                                            <span class="status-badge status-cancelled">{{ ucfirst($booking->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($booking->status == 'completed')
                                            <a href="{{ route('student.invoice', $booking->id) }}" class="btn btn-sm btn-outline-custom rounded-pill" style="padding:4px 12px; font-size:0.7rem;">
                                                <i class="bi bi-receipt"></i> Invoice
                                            </a>
                                        @elseif($booking->status == 'approved' && $booking->payment_status == 'pending')
                                            <a href="{{ route('student.pay.show', $booking->id) }}" class="btn btn-sm btn-success rounded-pill" style="padding:4px 12px; font-size:0.7rem;">
                                                <i class="bi bi-lock-fill"></i> Pay now
                                            </a>
                                        @elseif($booking->status == 'approved')
                                            <button class="btn btn-sm btn-outline-secondary rounded-pill" style="padding:4px 12px; font-size:0.7rem;" onclick="viewSessionDetails({{ $booking->id }})">
                                                <i class="bi bi-eye"></i> Track
                                            </button>
                                        @elseif($booking->status == 'requested')
                                            <button class="btn btn-sm btn-outline-danger rounded-pill" style="padding:4px 12px; font-size:0.7rem;" onclick="cancelBooking({{ $booking->id }})">
                                                <i class="bi bi-x-circle"></i> Cancel
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-wallet2 fs-1 text-secondary"></i>
                                        <p class="mt-2 text-secondary mb-0">No transactions found</p>
                                        <a href="{{ route('Student_find-tutors') }}" class="btn btn-primary-custom mt-2 btn-sm">Book Your First Session</a>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- COMPLETED TRANSACTIONS -->
                <div class="tab-pane fade" id="completed" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table payment-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tutor</th>
                                    <th>Topic</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Completed On</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($completedBookings as $booking)
                                <tr>
                                    <td>#{{ str_pad($booking->id, 6, '0', STR_PAD_LEFT) }}</span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($booking->tutor->profile_name ?? 'T') }}" class="tutor-avatar-sm">
                                            <strong>{{ $booking->tutor->profile_name ?? 'Unknown' }}</strong>
                                        </div>
                                    </td>
                                    <td>{{ Str::limit($booking->topic ?? 'Session', 35) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->start_date)->format('M d, Y') }}</td>
                                    <td class="amount-positive">${{ number_format($booking->total_amount, 2) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->updated_at)->format('M d, Y') }}</td>
                                    <td>
                                        <a href="{{ route('student.invoice', $booking->id) }}" class="btn btn-sm btn-outline-custom rounded-pill" style="padding:4px 12px; font-size:0.7rem;">
                                            <i class="bi bi-receipt"></i> Invoice
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-check-circle fs-1 text-secondary"></i>
                                        <p class="mt-2 mb-0">No completed sessions yet</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ONGOING TRANSACTIONS -->
                <div class="tab-pane fade" id="ongoing" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table payment-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tutor</th>
                                    <th>Topic</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($approvedBookings as $booking)
                                <tr>
                                    <td>#{{ str_pad($booking->id, 6, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($booking->tutor->profile_name ?? 'T') }}" class="tutor-avatar-sm">
                                            <strong>{{ $booking->tutor->profile_name ?? 'Unknown' }}</strong>
                                        </div>
                                    </td>
                                    <td>{{ Str::limit($booking->topic ?? 'Session', 35) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->start_date)->format('M d, Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->end_date)->format('M d, Y') }}</td>
                                    <td class="amount-positive">${{ number_format($booking->total_amount, 2) }}</td>
                                    <td>
                                        <span class="status-badge status-approved">
                                            <i class="bi bi-hourglass-split"></i> In Progress
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-hourglass fs-1 text-secondary"></i>
                                        <p class="mt-2 mb-0">No ongoing sessions</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- REQUESTED TRANSACTIONS -->
                <div class="tab-pane fade" id="requested" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table payment-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tutor</th>
                                    <th>Topic</th>
                                    <th>Requested</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($requestedBookings as $booking)
                                <tr>
                                    <td>#{{ str_pad($booking->id, 6, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($booking->tutor->profile_name ?? 'T') }}" class="tutor-avatar-sm">
                                            <strong>{{ $booking->tutor->profile_name ?? 'Unknown' }}</strong>
                                        </div>
                                    </td>
                                    <td>{{ Str::limit($booking->topic ?? 'Session', 35) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->created_at)->format('M d, Y') }}</td>
                                    <td class="amount-positive">${{ number_format($booking->total_amount, 2) }}</td>
                                    <td>
                                        <span class="status-badge status-requested">
                                            <i class="bi bi-clock-history"></i> Waiting Approval
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-danger rounded-pill" style="padding:4px 12px; font-size:0.7rem;" onclick="cancelBooking({{ $booking->id }})">
                                            <i class="bi bi-x-circle"></i> Cancel
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-send fs-1 text-secondary"></i>
                                        <p class="mt-2 mb-0">No pending requests</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity Section -->
        @if(isset($paidPayments) && $paidPayments->count() > 0)
        <div class="dashboard-card p-3 mt-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-activity me-2 text-primary"></i> Recent Activity</h6>
            <div>
                @foreach($paidPayments->take(5) as $pp)
                <div class="d-flex align-items-center justify-content-between py-2 border-bottom gap-2 flex-wrap">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-success bg-opacity-10 rounded-circle p-2" style="width: 36px; height: 36px; text-align: center;">
                            <i class="bi bi-check-circle text-success"></i>
                        </div>
                        <div>
                            <strong>Paid to {{ optional($pp->tutor)->profile_name ?? 'Tutor' }}</strong>
                            <p class="mb-0 small text-secondary">{{ optional($pp->booking)->topic ?? 'Session' }} &bull; {{ optional($pp->paid_at)->format('M d, Y') }}</p>
                        </div>
                    </div>
                    <div class="text-end">
                        <strong class="amount-positive">${{ number_format($pp->amount, 2) }}</strong>
                        <br><small class="text-secondary">{{ optional($pp->paid_at)->diffForHumans() }}</small>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Footer -->
        <footer class="mt-4 pt-3 text-center text-secondary small">
            <i class="bi bi-shield-check"></i> Secure payments · 24/7 AI support · Global tutors network
        </footer>
    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-notification" id="toastContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar toggle function
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        sidebar.classList.toggle('open');
        overlay.classList.toggle('active');
    }

    // Close sidebar on outside click for mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const menuBtn = document.getElementById('menuToggle');
        if (window.innerWidth <= 992 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
            toggleSidebar();
        }
    });

    // Show Toast Notification
    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
        toast.role = 'alert';
        toast.style.animation = 'slideIn 0.3s ease';
        toast.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'x-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    // Spending Chart
    let spendingChart = null;
    
    function initSpendingChart() {
        const ctx = document.getElementById('spendingChart').getContext('2d');
        const labels = @json($monthlyData['months']);
        const values = @json($monthlyData['amounts']);
        
        if (spendingChart) {
            spendingChart.destroy();
        }
        
        spendingChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Monthly Spending ($)',
                    data: values,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.05)',
                    borderWidth: 2,
                    pointBackgroundColor: '#4f46e5',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { font: { size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Spent: $' + context.raw.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            },
                            font: { size: 10 }
                        },
                        grid: { color: '#eef2ff' }
                    },
                    x: {
                        ticks: { font: { size: 10 } },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // Change chart period with AJAX
    function changeChartPeriod(period, btn) {
        // Update active button
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        $.ajax({
            url: '{{ route("student.payments.chart") }}',
            method: 'GET',
            data: { period: period },
            success: function(response) {
                if (spendingChart) {
                    spendingChart.data.labels = response.labels;
                    spendingChart.data.datasets[0].data = response.values;
                    spendingChart.update();
                }
            },
            error: function() {
                console.log('Error fetching chart data');
            }
        });
    }

    // Distribution Chart (Pie)
    const distCtx = document.getElementById('distributionChart').getContext('2d');
    new Chart(distCtx, {
        type: 'doughnut',
        data: {
            labels: ['Paid & done', 'Paid, ongoing', 'Awaiting payment', 'Requested'],
            datasets: [{
                data: [{{ max(0, $totalSpend - $ongoingAmount) }}, {{ $ongoingAmount }}, {{ $awaitingAmount ?? 0 }}, {{ $requestedAmount }}],
                backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#3b82f6'],
                borderWidth: 0,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 10,
                        font: { size: 10 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = {{ $totalSpend + ($awaitingAmount ?? 0) + $requestedAmount }};
                            const percentage = total > 0 ? ((context.raw / total) * 100).toFixed(1) : 0;
                            return `${context.label}: $${context.raw.toFixed(2)} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '60%'
        }
    });

    // Search functionality
    document.getElementById('searchTransaction')?.addEventListener('keyup', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#all .transaction-row');
        
        rows.forEach(row => {
            const searchData = row.getAttribute('data-search') || '';
            const text = row.innerText.toLowerCase();
            if (searchData.includes(searchTerm) || text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });

    // Cancel booking function with AJAX
    function cancelBooking(bookingId) {
        if (confirm('Are you sure you want to cancel this booking request?')) {
            $.ajax({
                url: '{{ route("student.cancel-booking") }}',
                method: 'POST',
                data: {
                    booking_id: bookingId,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showToast(response.message, 'error');
                    }
                },
                error: function(xhr) {
                    let message = 'Error cancelling booking';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    showToast(message, 'error');
                }
            });
        }
    }

    // View session details
    function viewSessionDetails(bookingId) {
        showToast('Session tracking feature coming soon!', 'success');
    }

    // Initialize chart on page load
    document.addEventListener('DOMContentLoaded', function() {
        initSpendingChart();
    });

    // Add animation style
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        .toast-notification .alert {
            animation: slideIn 0.3s ease;
            margin-bottom: 10px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
    `;
    document.head.appendChild(style);
</script>
<script>
    // ===== Safepay status auto-sync (Back button / band tab / late confirmation ka hal) =====
    (function () {
        var SYNC_URL = "{{ route('student.payments.sync') }}";
        var PAYMENTS_URL = "{{ route('student.payments') }}";
        var BASE = "{{ $payState ?? '' }}";
        var VERIFYING = {{ $payBanner === '2' ? 'true' : 'false' }};
        var busy = false, tries = 0, MAX_VERIFY_TRIES = 40;    // verifying mode: ~2 minute tak

        function check() {
            if (busy) { return; }
            busy = true; tries++;
            fetch(SYNC_URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    busy = false;
                    if (d && d.state && d.state !== BASE) {
                        window.location.replace(PAYMENTS_URL + '?synced=1');
                    } else if (VERIFYING && tries >= MAX_VERIFY_TRIES) {
                        var b = document.getElementById('verifyBanner');
                        if (b) { b.className = 'alert alert-warning rounded-4'; b.innerHTML = 'We could not confirm the payment yet. If money was deducted, it will show here shortly, or contact support.'; }
                        VERIFYING = false;
                    }
                })
                .catch(function () { busy = false; });
        }

        // Verifying ho to har 3 sec, warna har 6 sec; tab chhupa ho to skip
        setInterval(function () { if (!document.hidden) { check(); } }, VERIFYING ? 3000 : 6000);
        // Back button (bfcache) se wapis aane par foran check
        window.addEventListener('pageshow', function (e) { if (e.persisted) { check(); } });
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
        if (VERIFYING) { check(); }
    })();

    // Payment Center countdowns (server clock)
    (function () {
        var off = {{ (int) ($serverNow ?? now()->timestamp) }} - Math.floor(Date.now() / 1000);
        function p(n) { return n < 10 ? '0' + n : '' + n; }
        function t() {
            document.querySelectorAll('.pc-due').forEach(function (el) {
                var left = parseInt(el.dataset.due, 10) - (Math.floor(Date.now() / 1000) + off);
                if (isNaN(left)) { el.textContent = '-'; return; }
                if (left <= 0) { el.textContent = 'Expired'; el.style.color = '#b91c1c'; return; }
                el.textContent = p(Math.floor(left / 3600)) + ':' + p(Math.floor((left % 3600) / 60)) + ':' + p(left % 60);
            });
        }
        t(); setInterval(t, 1000);
    })();
</script>
</body>
</html>
<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Userr;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Admin: Payments & Revenue (stats, graphs, saari payments, commission settings, CSV export).
 * Auth middleware use nahi hua: admin check session('user_id') + role se controller ke andar.
 */
class AdminPaymentController extends Controller
{
    protected PaymentService $payments;

    public function __construct(PaymentService $payments)
    {
        $this->payments = $payments;
    }

    private function currentAdmin(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && $user->role === 'admin') ? $user : null;
    }

    private function filtered(Request $request)
    {
        $q = Payment::with(['booking', 'student', 'tutor.user'])->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['initiated', 'paid', 'failed', 'cancelled'], true)) {
            $q->where('status', $request->status);
        }
        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->to);
        }
        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $q->where(function ($w) use ($term) {
                $w->where('reference', 'like', $term)
                  ->orWhere('tracker', 'like', $term)
                  ->orWhereHas('student', fn ($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term))
                  ->orWhereHas('tutor', fn ($t) => $t->where('profile_name', 'like', $term)->orWhere('subject_category', 'like', $term))
                  ->orWhereHas('tutor.user', fn ($u) => $u->where('name', 'like', $term));
            });
        }
        return $q;
    }

    public function index(Request $request)
    {
        $admin = $this->currentAdmin();
        if (!$admin) {
            return redirect()->route('login')->with('error', 'Invalid admin access');
        }

        $this->payments->expireOverdue();

        // ---------------- KPIs ----------------
        $paid = Payment::where('status', Payment::STATUS_PAID);

        $gross      = (float) (clone $paid)->sum('amount');
        $revenue    = (float) (clone $paid)->sum('commission_amount');
        $payouts    = (float) (clone $paid)->sum('tutor_amount');
        $paidCount  = (clone $paid)->count();
        $monthRev   = (float) (clone $paid)->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->sum('commission_amount');
        $todayRev   = (float) (clone $paid)->whereDate('paid_at', today())->sum('commission_amount');

        $awaiting = Booking::with(['student', 'tutor.user'])
            ->where('status', Booking::STATUS_APPROVED)
            ->where('payment_status', Booking::PAY_PENDING)
            ->orderBy('payment_due_at')
            ->get();
        $awaitingAmount = (float) $awaiting->sum('total_amount');

        $expiredCount = Booking::where('payment_status', Booking::PAY_EXPIRED)->count();
        $conversion   = ($paidCount + $expiredCount) > 0 ? round($paidCount / ($paidCount + $expiredCount) * 100, 1) : null;
        $avgOrder     = $paidCount > 0 ? round($gross / $paidCount, 2) : 0;

        // ---------------- chart: revenue over time ----------------
        $range = (int) $request->query('range', 30);
        if (!in_array($range, [7, 30, 90, 365], true)) {
            $range = 30;
        }
        $from   = Carbon::today()->subDays($range - 1)->startOfDay();
        $byMonth = $range === 365;

        $series = Payment::where('status', Payment::STATUS_PAID)
            ->where('paid_at', '>=', $from)
            ->get(['paid_at', 'amount', 'commission_amount', 'tutor_amount']);

        $labels = [];
        $buckets = [];
        if ($byMonth) {
            for ($i = 11; $i >= 0; $i--) {
                $d = Carbon::today()->startOfMonth()->subMonths($i);
                $buckets[$d->format('Y-m')] = ['label' => $d->format('M Y'), 'gross' => 0, 'rev' => 0, 'n' => 0];
            }
            $series = Payment::where('status', Payment::STATUS_PAID)
                ->where('paid_at', '>=', Carbon::today()->startOfMonth()->subMonths(11))
                ->get(['paid_at', 'amount', 'commission_amount', 'tutor_amount']);
        } else {
            for ($i = $range - 1; $i >= 0; $i--) {
                $d = Carbon::today()->subDays($i);
                $buckets[$d->format('Y-m-d')] = ['label' => $d->format('M d'), 'gross' => 0, 'rev' => 0, 'n' => 0];
            }
        }
        foreach ($series as $row) {
            $key = $row->paid_at->format($byMonth ? 'Y-m' : 'Y-m-d');
            if (isset($buckets[$key])) {
                $buckets[$key]['gross'] += $row->amount;
                $buckets[$key]['rev']   += $row->commission_amount;
                $buckets[$key]['n']     += 1;
            }
        }
        $trend = [
            'labels' => array_column($buckets, 'label'),
            'gross'  => array_map(fn ($b) => round($b['gross'], 2), array_values($buckets)),
            'rev'    => array_map(fn ($b) => round($b['rev'], 2), array_values($buckets)),
            'count'  => array_column($buckets, 'n'),
        ];

        // ---------------- chart: status mix ----------------
        $statusMix = [
            'Paid'      => $paidCount,
            'Awaiting'  => $awaiting->count(),
            'Expired'   => $expiredCount,
            'Failed'    => Payment::where('status', Payment::STATUS_FAILED)->count(),
            'Cancelled' => Payment::where('status', Payment::STATUS_CANCELLED)->count(),
        ];

        // ---------------- chart: top tutors + subjects ----------------
        $allPaid = Payment::with('tutor.user')->where('status', Payment::STATUS_PAID)->get();

        $byTutor = [];
        $bySubject = [];
        foreach ($allPaid as $p) {
            $name = optional(optional($p->tutor)->user)->name ?: (optional($p->tutor)->profile_name ?: 'Tutor #' . $p->tutor_id);
            $byTutor[$name] = ($byTutor[$name] ?? 0) + $p->tutor_amount;
            $subj = optional($p->tutor)->subject_category ?: 'Other';
            $bySubject[$subj] = ($bySubject[$subj] ?? 0) + $p->commission_amount;
        }
        arsort($byTutor);
        arsort($bySubject);
        $topTutors = array_slice($byTutor, 0, 6, true);
        $subjects  = array_slice($bySubject, 0, 8, true);

        // ---------------- table ----------------
        $payments = $this->filtered($request)->paginate(12)->withQueryString();

        return view('Admin.payments', [
            'admin'          => $admin,
            'adminName'      => $admin->name,
            'currency'       => config('services.safepay.currency', 'USD'),
            'commission'     => PlatformSetting::commissionPercent(),
            'windowHours'    => PlatformSetting::paymentWindowHours(),
            'gross'          => $gross,
            'revenue'        => $revenue,
            'payouts'        => $payouts,
            'paidCount'      => $paidCount,
            'monthRev'       => $monthRev,
            'todayRev'       => $todayRev,
            'awaiting'       => $awaiting,
            'awaitingAmount' => $awaitingAmount,
            'expiredCount'   => $expiredCount,
            'conversion'     => $conversion,
            'avgOrder'       => $avgOrder,
            'range'          => $range,
            'trend'          => $trend,
            'statusMix'      => $statusMix,
            'topTutors'      => $topTutors,
            'subjects'       => $subjects,
            'payments'       => $payments,
            'filters'        => $request->only(['status', 'q', 'from', 'to']),
            'serverNow'      => now()->timestamp,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $admin = $this->currentAdmin();
        if (!$admin) {
            return redirect()->route('login')->with('error', 'Invalid admin access');
        }

        $data = $request->validate([
            'commission_percent'   => 'required|numeric|min:0|max:50',
            'payment_window_hours' => 'required|integer|min:1|max:168',
        ]);

        PlatformSetting::set('commission_percent', round((float) $data['commission_percent'], 2));
        PlatformSetting::set('payment_window_hours', (int) $data['payment_window_hours']);

        return redirect()->route('admin.payments')->with('success', 'Settings saved. New values apply to future payments and accepted requests.');
    }

    public function export(Request $request)
    {
        $admin = $this->currentAdmin();
        if (!$admin) {
            return redirect()->route('login')->with('error', 'Invalid admin access');
        }

        $rows = $this->filtered($request)->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mentorai-payments-' . now()->format('Ymd-His') . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Date', 'Student', 'Tutor', 'Subject', 'Booking start', 'Booking end', 'Days', 'Amount', 'Currency', 'Commission %', 'Commission', 'Tutor amount', 'Status', 'Paid at']);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->reference,
                    $p->created_at->format('Y-m-d H:i'),
                    optional($p->student)->name,
                    optional(optional($p->tutor)->user)->name ?: optional($p->tutor)->profile_name,
                    optional($p->tutor)->subject_category,
                    optional(optional($p->booking)->start_date)->format('Y-m-d'),
                    optional(optional($p->booking)->end_date)->format('Y-m-d'),
                    optional($p->booking)->total_days,
                    number_format($p->amount, 2, '.', ''),
                    $p->currency,
                    $p->commission_percent,
                    number_format($p->commission_amount, 2, '.', ''),
                    number_format($p->tutor_amount, 2, '.', ''),
                    $p->status,
                    optional($p->paid_at)->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, 200, $headers);
    }
}
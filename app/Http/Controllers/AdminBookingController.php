<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Userr;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Admin: Bookings (saari bookings, student + tutor + booking detail, aaj chalne wali classes,
 * din/hafta/mahina/saal ke stats aur graphs).
 *
 * Auth middleware use NAHI hua: admin check session('user_id') + role se controller ke andar hota hai
 * (bilkul AdminPaymentController ki tarah).
 *
 * Booking ka "asal" status (effective status) student ke My Sessions page jaisa hi nikalta hai:
 *   requested          -> tutor ke jawab ka intezar
 *   awaiting_payment   -> tutor ne accept kiya, student ki payment baqi (approved + payment pending)
 *   active             -> approved aur aakhri class abhi khatam nahi hui
 *   completed          -> completed, ya approved magar aakhri class ka waqt guzar chuka
 *   cancelled / rejected
 * Is controller se database mein KUCH write nahi hota (sirf padhta hai).
 */
class AdminBookingController extends Controller
{
    public const STATUSES = ['requested', 'awaiting_payment', 'active', 'completed', 'cancelled', 'rejected'];

    public const LABELS = [
        'requested'        => 'Requested',
        'awaiting_payment' => 'Awaiting Payment',
        'active'           => 'Active',
        'completed'        => 'Completed',
        'cancelled'        => 'Cancelled',
        'rejected'         => 'Rejected',
    ];

    // ------------------------------------------------------------------
    //  Admin check (middleware ke bagair)
    // ------------------------------------------------------------------
    private function currentAdmin(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && $user->role === 'admin') ? $user : null;
    }

    // ------------------------------------------------------------------
    //  Page: /admin/bookings
    // ------------------------------------------------------------------
    public function index(Request $request)
    {
        $admin = $this->currentAdmin();
        if (!$admin) {
            return redirect()->route('Auth.loginpage')->with('error', 'Invalid admin access');
        }

        // Payment window guzar chuki bookings ko pehle hi expire kar do (jaise payments page karta hai)
        try {
            app(PaymentService::class)->expireOverdue();
        } catch (\Throwable $e) {
            \Log::warning('Admin bookings: expireOverdue failed: ' . $e->getMessage());
        }

        $now   = Carbon::now();
        $rows  = $this->allRows($now);                     // har booking ka poora hisaab (array)

        // ---------------- filters ----------------
        $tab     = $request->query('status', 'all');
        $tab     = ($tab === 'all' || in_array($tab, self::STATUSES, true)) ? $tab : 'all';
        $q       = trim((string) $request->query('q', ''));
        $from    = $request->query('from');
        $to      = $request->query('to');
        $payment = $request->query('payment', 'all');
        $basis   = $request->query('basis', 'created') === 'start' ? 'start' : 'created';
        $range   = (int) $request->query('range', 30);
        if (!in_array($range, [7, 30, 90, 365], true)) {
            $range = 30;
        }

        // Tab ke counts (search/date filter ke baghair, taake tabs hamesha poori tasveer dikhayen)
        $tabCounts = array_fill_keys(self::STATUSES, 0);
        foreach ($rows as $r) {
            $tabCounts[$r['status']]++;
        }
        $tabCounts = ['all' => count($rows)] + $tabCounts;

        $filtered = array_values(array_filter($rows, function ($r) use ($tab, $q, $from, $to, $payment) {
            if ($tab !== 'all' && $r['status'] !== $tab) {
                return false;
            }
            if ($payment !== 'all' && $r['payment_status'] !== $payment) {
                return false;
            }
            if ($from && $r['created_at_ts'] < Carbon::parse($from)->startOfDay()->timestamp) {
                return false;
            }
            if ($to && $r['created_at_ts'] > Carbon::parse($to)->endOfDay()->timestamp) {
                return false;
            }
            if ($q !== '') {
                $hay = mb_strtolower(implode(' ', [
                    '#' . $r['id'], $r['id'], $r['topic'], $r['student']['name'], $r['student']['email'],
                    $r['tutor']['name'], $r['tutor']['email'], $r['tutor']['profile_name'], $r['tutor']['subject'],
                ]));
                if (mb_strpos($hay, mb_strtolower($q)) === false) {
                    return false;
                }
            }
            return true;
        }));

        $perPage = 10;
        $page    = max(1, (int) $request->query('page', 1));
        $paged   = new LengthAwarePaginator(
            array_slice($filtered, ($page - 1) * $perPage, $perPage),
            count($filtered),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // ---------------- stats / graphs ----------------
        $periods  = $this->periodStats($rows, $now, $basis);
        $running  = $this->runningToday($rows);
        $charts   = $this->charts($rows, $now, $basis, $range, $periods);
        $insights = $this->insights($rows, $periods, $now);

        return view('Admin.bookings', [
            'admin'     => $admin,
            'adminName' => $admin->name,
            'rows'      => $paged,
            'tabCounts' => $tabCounts,
            'labels'    => self::LABELS,
            'tab'       => $tab,
            'q'         => $q,
            'from'      => $from,
            'to'        => $to,
            'payment'   => $payment,
            'basis'     => $basis,
            'range'     => $range,
            'periods'   => $periods,
            'running'   => $running,
            'charts'    => $charts,
            'insights'  => $insights,
            'serverNow' => $now->timestamp,
            'totalRows' => count($rows),
        ]);
    }

    // ------------------------------------------------------------------
    //  Detail (modal ke liye JSON): /admin/bookings/{id}
    // ------------------------------------------------------------------
    public function show($id)
    {
        if (!$this->currentAdmin()) {
            return response()->json(['error' => 'Invalid admin access'], 401);
        }

        $b = Booking::with(['student', 'tutor.user'])->find($id);
        if (!$b) {
            return response()->json(['error' => 'Booking nahi mili'], 404);
        }

        $now     = Carbon::now();
        $student = Student::where('user_id', $b->student_id)->first();
        $row     = $this->describe($b, $now, $student);

        $payments = Payment::where('booking_id', $b->id)->orderByDesc('id')->get()->map(function ($p) {
            return [
                'reference' => $p->reference,
                'gateway'   => $p->gateway,
                'status'    => $p->status,
                'amount'    => number_format((float) $p->amount, 2),
                'currency'  => $p->currency,
                'paid_at'   => $p->paid_at ? $p->paid_at->format('d M Y, h:i A') : null,
                'created'   => $p->created_at ? $p->created_at->format('d M Y, h:i A') : null,
                'reason'    => $p->failure_reason,
            ];
        })->values();

        $row['payments'] = $payments;
        $row['schedule'] = in_array($row['status'], ['active', 'completed', 'awaiting_payment'], true)
            ? $this->schedule($b, $now)
            : [];

        return response()->json($row);
    }

    // ==================================================================
    //  Andar ka hisaab
    // ==================================================================

    /** Saari bookings -> describe() ka array, naye se purane */
    private function allRows(Carbon $now): array
    {
        $bookings = Booking::with(['student', 'tutor.user'])->orderByDesc('created_at')->get();

        $profiles = Student::whereIn('user_id', $bookings->pluck('student_id')->unique()->all())
            ->get()->keyBy('user_id');

        $out = [];
        foreach ($bookings as $b) {
            $out[] = $this->describe($b, $now, $profiles->get($b->student_id));
        }
        return $out;
    }

    /** Tutor ka roz ka class time: [from 'H:i:s', to 'H:i:s', wraps(bool), isSet(bool)] */
    private function classTimes(Booking $b): array
    {
        $tutor = $b->tutor;
        $set   = (bool) ($tutor && $tutor->available_from && $tutor->available_until);
        $from  = ($tutor && $tutor->available_from)  ? $tutor->available_from  : '00:00:00';
        $to    = ($tutor && $tutor->available_until) ? $tutor->available_until : '23:59:59';
        return [$from, $to, $to <= $from, $set];
    }

    /** Ek booking ka poora, view/JSON ke liye tayyar array */
    public function describe(Booking $b, Carbon $now, $studentProfile = null): array
    {
        [$from, $to, $wraps, $timeSet] = $this->classTimes($b);

        $start = Carbon::parse($b->start_date)->startOfDay();
        $end   = Carbon::parse($b->end_date)->startOfDay();
        $total = $start->diffInDays($end) + 1;
        $lastEnd = $end->copy()->setTimeFromTimeString($to);
        if ($wraps) {
            $lastEnd->addDay();
        }

        // ---- effective status ----
        $db = (string) $b->status;
        if ($db === Booking::STATUS_APPROVED) {
            if ($b->payment_status === Booking::PAY_PENDING) {
                $status = 'awaiting_payment';
            } elseif ($lastEnd->isPast()) {
                $status = 'completed';
            } else {
                $status = 'active';
            }
        } elseif (in_array($db, [Booking::STATUS_COMPLETED, Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED, Booking::STATUS_REQUESTED], true)) {
            $status = $db;
        } else {
            $status = 'requested';
        }

        $tutor      = $b->tutor;
        $tutorUser  = $tutor ? $tutor->user : null;
        $student    = $b->student;
        $fmt        = fn ($t) => Carbon::createFromFormat('H:i:s', $t)->format('g:i A');
        $created    = $b->created_at ?: $now;

        $row = [
            'id'               => $b->id,
            'status'           => $status,
            'status_label'     => self::LABELS[$status],
            'db_status'        => $db,
            'auto_completed'   => ($status === 'completed' && $db === Booking::STATUS_APPROVED),
            'payment_status'   => $b->payment_status ?: 'unpaid',
            'topic'            => (string) $b->topic,
            'message'          => (string) $b->message,
            'start_date'       => $start->format('d M Y'),
            'end_date'         => $end->format('d M Y'),
            'start_iso'        => $start->format('Y-m-d'),
            'end_iso'          => $end->format('Y-m-d'),
            'total_days'       => $total,
            'duration_display' => (string) $b->duration_display,
            'class_from'       => $fmt($from),
            'class_until'      => $fmt($to),
            'class_time_set'   => $timeSet,
            'overnight'        => $wraps,
            'amount'           => (float) $b->total_amount,
            'commission'       => $b->commission_amount !== null ? (float) $b->commission_amount : null,
            'commission_pct'   => $b->commission_percent !== null ? (float) $b->commission_percent : null,
            'tutor_amount'     => $b->tutor_amount !== null ? (float) $b->tutor_amount : null,
            'created_at'       => $created->format('d M Y, h:i A'),
            'created_at_ts'    => $created->timestamp,
            'start_ts'         => $start->timestamp,
            'approved_at'      => $b->approved_at ? $b->approved_at->format('d M Y, h:i A') : null,
            'rejected_at'      => $b->rejected_at ? $b->rejected_at->format('d M Y, h:i A') : null,
            'paid_at'          => $b->paid_at ? $b->paid_at->format('d M Y, h:i A') : null,
            'payment_due_at'   => $b->payment_due_at ? $b->payment_due_at->format('d M Y, h:i A') : null,
            'session_started_at' => $b->session_started_at ? $b->session_started_at->format('d M Y, h:i A') : null,
            'session_ended_at' => $b->session_ended_at ? $b->session_ended_at->format('d M Y, h:i A') : null,
            'cancelled_by'     => $b->getAttribute('cancelled_by'),
            'cancelled_at'     => $b->getAttribute('cancelled_at') ? Carbon::parse($b->getAttribute('cancelled_at'))->format('d M Y, h:i A') : null,
            'completed_at'     => $b->getAttribute('completed_at') ? Carbon::parse($b->getAttribute('completed_at'))->format('d M Y, h:i A') : null,
            'cancel_reason'    => $b->cancellation_reason,
            'student' => [
                'id'       => $student->id ?? null,
                'name'     => $student->name ?? 'Deleted student',
                'email'    => $student->email ?? '-',
                'level'    => $studentProfile ? ($studentProfile->academic_level ? (Student::LEVELS[$studentProfile->academic_level] ?? $studentProfile->academic_level) : null) : null,
                'goal'     => $studentProfile ? ($studentProfile->learning_goal ? (Student::GOALS[$studentProfile->learning_goal] ?? $studentProfile->learning_goal) : null) : null,
                'language' => $studentProfile->preferred_language ?? null,
                'joined'   => ($student && $student->created_at) ? $student->created_at->format('d M Y') : null,
            ],
            'tutor' => [
                'id'           => $tutor->id ?? null,
                'name'         => $tutorUser->name ?? 'Deleted tutor',
                'email'        => $tutorUser->email ?? '-',
                'profile_name' => $tutor->profile_name ?? '-',
                'subject'      => $tutor->subject_category ?? '-',
                'specialization' => $tutor->specialization ?? null,
                'qualification'  => $tutor->qualification ?? null,
                'experience'   => $tutor->experience_years ?? null,
                'rate'         => $tutor ? (float) $tutor->hourly_rate : null,
                'language'     => $tutor->language ?? null,
            ],
            // ---- chalti hui class ka hisaab (sirf active ke liye bharta hai) ----
            'live' => null,
        ];

        if ($status === 'active') {
            $row['live'] = $this->liveInfo($b, $now, $start, $end, $total, $from, $to, $wraps);
        }

        return $row;
    }

    /**
     * Active booking: kaun sa din chal raha hai, aaj ka waqt, class live hai ya nahi, agli class kab.
     */
    private function liveInfo(Booking $b, Carbon $now, Carbon $start, Carbon $end, int $total, string $from, string $to, bool $wraps): array
    {
        $today   = $now->copy()->startOfDay();
        $fmt     = fn (Carbon $c) => $c->format('g:i A');

        $info = [
            'phase'        => 'upcoming',      // upcoming (shuru nahi hui) | running (class din chal rahe hain)
            'day_number'   => 0,
            'total_days'   => $total,
            'days_left'    => max(0, $today->diffInDays($end, false)),
            'percent'      => 0,
            'weekday'      => null,
            'today_date'   => null,
            'today_class'  => false,
            'state'        => 'none',          // upcoming_today | live | done_today | none
            'today_from'   => null,
            'today_to'     => null,
            'win_start_ts' => null,
            'win_end_ts'   => null,
            'next_class'   => null,
            'starts_in'    => null,
            'video_live'   => $b->isLiveSession(),
        ];

        // Raat wali class (22:00 -> 02:00) kal shuru ho kar aaj subah tak chal rahi ho sakti hai
        $windows = [];
        foreach ([-1, 0] as $off) {
            $day = $today->copy()->addDays($off);
            if ($day->lt($start) || $day->gt($end)) {
                continue;
            }
            $s = $day->copy()->setTimeFromTimeString($from);
            $e = $day->copy()->setTimeFromTimeString($to);
            if ($wraps) {
                $e->addDay();
            }
            if ($off === -1 && !($wraps && $now->lt($e))) {
                continue;                       // kal ki class khatam ho chuki
            }
            $windows[] = [$day, $s, $e];
        }

        if ($windows) {
            // pehle live window dhundo, warna aaj wali
            $pick = null;
            foreach ($windows as $w) {
                if ($now->between($w[1], $w[2])) {
                    $pick = $w;
                    break;
                }
            }
            $pick = $pick ?: end($windows);
            [$day, $s, $e] = $pick;

            $info['phase']        = 'running';
            $info['today_class']  = true;
            $info['day_number']   = $start->diffInDays($day) + 1;
            $info['weekday']      = $day->format('l');
            $info['today_date']   = $day->format('d M Y');
            $info['today_from']   = $fmt($s);
            $info['today_to']     = $fmt($e);
            $info['win_start_ts'] = $s->timestamp;
            $info['win_end_ts']   = $e->timestamp;
            $info['state']        = $now->lt($s) ? 'upcoming_today' : ($now->between($s, $e) ? 'live' : 'done_today');
            $info['percent']      = (int) round($info['day_number'] / $total * 100);
        } elseif ($today->gt($start) && $today->lte($end)) {
            $info['phase']      = 'running';
            $info['day_number'] = $start->diffInDays($today) + 1;
            $info['percent']    = (int) round($info['day_number'] / $total * 100);
        } elseif ($today->lt($start)) {
            $info['starts_in'] = $today->diffInDays($start);
        }

        // Agli class (jo abhi shuru nahi hui)
        $cursor = $today->lt($start) ? $start->copy() : $today->copy();
        for ($i = 0; $i < 400 && $cursor->lte($end); $i++, $cursor->addDay()) {
            $s = $cursor->copy()->setTimeFromTimeString($from);
            if ($s->gt($now)) {
                $e = $cursor->copy()->setTimeFromTimeString($to);
                if ($wraps) {
                    $e->addDay();
                }
                $info['next_class'] = [
                    'date'    => $cursor->format('d M Y'),
                    'weekday' => $cursor->format('l'),
                    'from'    => $fmt($s),
                    'to'      => $fmt($e),
                    'day_no'  => $start->diffInDays($cursor) + 1,
                    'is_today' => $cursor->isSameDay($today),
                    'is_tomorrow' => $cursor->isSameDay($today->copy()->addDay()),
                ];
                break;
            }
        }

        return $info;
    }

    /** Din-ba-din schedule (modal mein): har din ki date, weekday, waqt, done/today/upcoming */
    private function schedule(Booking $b, Carbon $now): array
    {
        [$from, $to, $wraps] = $this->classTimes($b);
        $start = Carbon::parse($b->start_date)->startOfDay();
        $end   = Carbon::parse($b->end_date)->startOfDay();
        $out   = [];

        for ($d = $start->copy(), $n = 1; $d->lte($end) && $n <= 120; $d->addDay(), $n++) {
            $s = $d->copy()->setTimeFromTimeString($from);
            $e = $d->copy()->setTimeFromTimeString($to);
            if ($wraps) {
                $e->addDay();
            }
            $state = $e->lt($now) ? 'done' : ($now->between($s, $e) ? 'live' : ($d->isSameDay($now) ? 'today' : 'upcoming'));
            $out[] = [
                'day'     => $n,
                'date'    => $d->format('d M Y'),
                'weekday' => $d->format('l'),
                'from'    => $s->format('g:i A'),
                'to'      => $e->format('g:i A'),
                'state'   => $state,
            ];
        }
        return $out;
    }

    /** "Aaj chalne wali classes" list (active + aaj class-day), jo pehle shuru ho wo pehle */
    private function runningToday(array $rows): array
    {
        $list = array_values(array_filter($rows, fn ($r) => $r['status'] === 'active' && $r['live'] && $r['live']['today_class']));
        usort($list, fn ($a, $b) => ($a['live']['win_start_ts'] ?? 0) <=> ($b['live']['win_start_ts'] ?? 0));
        return $list;
    }

    /** Date jis par booking ko "period" mein ginna hai */
    private function basisDate(array $r, string $basis): Carbon
    {
        return $basis === 'start' ? Carbon::createFromTimestamp($r['start_ts']) : Carbon::createFromTimestamp($r['created_at_ts']);
    }

    /** Aaj / is hafte / is mahine / is saal / sab: har status kitni */
    private function periodStats(array $rows, Carbon $now, string $basis): array
    {
        $bounds = [
            'today' => ['Today',      $now->copy()->startOfDay(),   $now->copy()->endOfDay()],
            'week'  => ['This Week',  $now->copy()->startOfWeek(),  $now->copy()->endOfWeek()],
            'month' => ['This Month', $now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'year'  => ['This Year',  $now->copy()->startOfYear(),  $now->copy()->endOfYear()],
            'all'   => ['All Time',   null, null],
        ];

        $out = [];
        foreach ($bounds as $key => [$label, $a, $z]) {
            $line = ['label' => $label, 'total' => 0, 'value' => 0.0]
                + array_fill_keys(self::STATUSES, 0);
            $out[$key] = $line;
        }

        foreach ($rows as $r) {
            $d = $this->basisDate($r, $basis);
            foreach ($bounds as $key => [$label, $a, $z]) {
                if ($a && !$d->between($a, $z)) {
                    continue;
                }
                $out[$key]['total']++;
                $out[$key][$r['status']]++;
                if ($r['payment_status'] === 'paid') {
                    $out[$key]['value'] += $r['amount'];
                }
            }
        }
        return $out;
    }

    /** Chart.js ke liye data */
    private function charts(array $rows, Carbon $now, string $basis, int $range, array $periods): array
    {
        // 1) status doughnut (all time)
        $doughnut = [];
        foreach (self::STATUSES as $s) {
            $doughnut[] = $periods['all'][$s];
        }

        // 2) trend: stacked bar (range din, ya saal ho to 12 mahine)
        $byMonth = $range === 365;
        $buckets = [];
        if ($byMonth) {
            for ($i = 11; $i >= 0; $i--) {
                $d = $now->copy()->startOfMonth()->subMonths($i);
                $buckets[$d->format('Y-m')] = ['label' => $d->format('M Y'), 'c' => array_fill_keys(self::STATUSES, 0)];
            }
        } else {
            for ($i = $range - 1; $i >= 0; $i--) {
                $d = $now->copy()->startOfDay()->subDays($i);
                $buckets[$d->format('Y-m-d')] = ['label' => $d->format('M d'), 'c' => array_fill_keys(self::STATUSES, 0)];
            }
        }
        foreach ($rows as $r) {
            $key = $this->basisDate($r, $basis)->format($byMonth ? 'Y-m' : 'Y-m-d');
            if (isset($buckets[$key])) {
                $buckets[$key]['c'][$r['status']]++;
            }
        }
        $trend = ['labels' => array_column($buckets, 'label'), 'series' => []];
        foreach (self::STATUSES as $s) {
            $trend['series'][$s] = array_map(fn ($b) => $b['c'][$s], array_values($buckets));
        }

        // 3) period comparison (Today / Week / Month / Year) - har status ka grouped bar
        $compare = ['labels' => [], 'series' => array_fill_keys(self::STATUSES, [])];
        foreach (['today', 'week', 'month', 'year'] as $k) {
            $compare['labels'][] = $periods[$k]['label'];
            foreach (self::STATUSES as $s) {
                $compare['series'][$s][] = $periods[$k][$s];
            }
        }

        // 4) top subjects
        $subjects = [];
        foreach ($rows as $r) {
            $subjects[$r['tutor']['subject']] = ($subjects[$r['tutor']['subject']] ?? 0) + 1;
        }
        arsort($subjects);
        $subjects = array_slice($subjects, 0, 6, true);

        return [
            'statuses' => array_values(self::LABELS),
            'keys'     => self::STATUSES,
            'doughnut' => $doughnut,
            'trend'    => $trend,
            'compare'  => $compare,
            'subjects' => ['labels' => array_keys($subjects), 'data' => array_values($subjects)],
        ];
    }

    /** Graphs ke neeche likhne wali samajh aane wali sentences + top tutors */
    private function insights(array $rows, array $periods, Carbon $now): array
    {
        $all = $periods['all'];
        $closed = $all['completed'] + $all['cancelled'] + $all['rejected'];
        $completionRate = $closed > 0 ? round($all['completed'] / $closed * 100, 1) : null;
        $cancelRate     = $closed > 0 ? round(($all['cancelled'] + $all['rejected']) / $closed * 100, 1) : null;

        // pichle mahine se muqabla (hamesha created_at par, taake saaf rahe)
        $thisStart = $now->copy()->startOfMonth();
        $lastStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $lastEnd   = $now->copy()->subMonthNoOverflow()->endOfMonth();
        $thisCnt = $lastCnt = 0;
        foreach ($rows as $r) {
            $c = Carbon::createFromTimestamp($r['created_at_ts']);
            if ($c->gte($thisStart)) {
                $thisCnt++;
            } elseif ($c->between($lastStart, $lastEnd)) {
                $lastCnt++;
            }
        }
        $change = $lastCnt > 0 ? round(($thisCnt - $lastCnt) / $lastCnt * 100, 1) : null;

        // top tutors
        $tutors = [];
        foreach ($rows as $r) {
            $key = $r['tutor']['id'] ?? ('x' . $r['id']);
            $tutors[$key] = $tutors[$key] ?? ['name' => $r['tutor']['name'], 'subject' => $r['tutor']['subject'], 'total' => 0, 'completed' => 0, 'active' => 0, 'earned' => 0.0];
            $tutors[$key]['total']++;
            if ($r['status'] === 'completed') {
                $tutors[$key]['completed']++;
            }
            if ($r['status'] === 'active') {
                $tutors[$key]['active']++;
            }
            if ($r['payment_status'] === 'paid') {
                $tutors[$key]['earned'] += $r['tutor_amount'] ?? 0;
            }
        }
        usort($tutors, fn ($a, $b) => [$b['total'], $b['completed']] <=> [$a['total'], $a['completed']]);

        $values = array_filter(array_column($rows, 'amount'));
        $avg    = count($values) ? round(array_sum($values) / count($values), 2) : 0;

        return [
            'completion_rate' => $completionRate,
            'cancel_rate'     => $cancelRate,
            'this_month'      => $thisCnt,
            'last_month'      => $lastCnt,
            'change'          => $change,
            'avg_value'       => $avg,
            'top_tutors'      => array_slice($tutors, 0, 5),
        ];
    }
}
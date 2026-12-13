<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Userr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Admin: Reviews (kis student ne kis tutor ko review diya, positive / neutral / negative alag-alag,
 * aur unke graphs).
 *
 * Auth middleware use NAHI hua: admin check session('user_id') + role se controller ke andar hota hai
 * (AdminPaymentController / AdminBookingController ki tarah).
 *
 * Sentiment ka rule (tutor ke apne Reviews page jaisa, wahan 4+ ko positive ginte hain):
 *      4 - 5 star  -> positive
 *      3 star      -> neutral
 *      1 - 2 star  -> negative
 * Is controller se database mein KUCH write nahi hota (sirf padhta hai).
 */
class AdminReviewController extends Controller
{
    public const SENTIMENTS = ['positive', 'neutral', 'negative'];

    public const LABELS = [
        'positive' => 'Positive',
        'neutral'  => 'Neutral',
        'negative' => 'Negative',
    ];

    private const PER_SECTION = 6;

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

    public static function sentimentOf(int $rating): string
    {
        if ($rating >= 4) {
            return 'positive';
        }
        return $rating === 3 ? 'neutral' : 'negative';
    }

    // ------------------------------------------------------------------
    //  Page: /admin/reviews
    // ------------------------------------------------------------------
    public function index(Request $request)
    {
        $admin = $this->currentAdmin();
        if (!$admin) {
            return redirect()->route('Auth.loginpage')->with('error', 'Invalid admin access');
        }

        $now  = Carbon::now();
        $rows = $this->allRows($now);

        // ---------------- filters (sirf neeche wali 3 lists par lagte hain) ----------------
        $q      = trim((string) $request->query('q', ''));
        $from   = $request->query('from');
        $to     = $request->query('to');
        $tutor  = $request->query('tutor', 'all');
        $rating = $request->query('rating', 'all');
        $sort   = $request->query('sort', 'newest');
        $sort   = in_array($sort, ['newest', 'oldest', 'high', 'low'], true) ? $sort : 'newest';
        $range  = (int) $request->query('range', 30);
        if (!in_array($range, [7, 30, 90, 365], true)) {
            $range = 30;
        }

        $tutorOptions = [];
        foreach ($rows as $r) {
            if ($r['tutor']['id']) {
                $tutorOptions[$r['tutor']['id']] = $r['tutor']['name'];
            }
        }
        asort($tutorOptions);

        $filtered = array_values(array_filter($rows, function ($r) use ($q, $from, $to, $tutor, $rating) {
            if ($tutor !== 'all' && (string) $r['tutor']['id'] !== (string) $tutor) {
                return false;
            }
            if ($rating !== 'all' && (int) $rating !== $r['rating']) {
                return false;
            }
            if ($from && $r['ts'] < Carbon::parse($from)->startOfDay()->timestamp) {
                return false;
            }
            if ($to && $r['ts'] > Carbon::parse($to)->endOfDay()->timestamp) {
                return false;
            }
            if ($q !== '') {
                $hay = mb_strtolower(implode(' ', [
                    $r['text'], $r['student']['name'], $r['student']['email'], $r['tutor']['name'],
                    $r['tutor']['subject'], $r['tutor']['profile_name'], $r['booking']['topic'],
                ]));
                if (mb_strpos($hay, mb_strtolower($q)) === false) {
                    return false;
                }
            }
            return true;
        }));

        usort($filtered, function ($a, $b) use ($sort) {
            switch ($sort) {
                case 'oldest':
                    return $a['ts'] <=> $b['ts'];
                case 'high':
                    return [$b['rating'], $b['ts']] <=> [$a['rating'], $a['ts']];
                case 'low':
                    return [$a['rating'], $b['ts']] <=> [$b['rating'], $a['ts']];
                default:
                    return $b['ts'] <=> $a['ts'];
            }
        });

        // ---------------- teen alag sections (har ka apna pagination) ----------------
        $sections = [];
        $pageKeys = ['positive' => 'pos_page', 'neutral' => 'neu_page', 'negative' => 'neg_page'];
        foreach (self::SENTIMENTS as $s) {
            $list = array_values(array_filter($filtered, fn ($r) => $r['sentiment'] === $s));
            $page = max(1, (int) $request->query($pageKeys[$s], 1));
            $sections[$s] = (new LengthAwarePaginator(
                array_slice($list, ($page - 1) * self::PER_SECTION, self::PER_SECTION),
                count($list),
                self::PER_SECTION,
                $page,
                ['path' => $request->url(), 'pageName' => $pageKeys[$s], 'query' => $request->query()]
            ))->fragment($s);
        }

        // ---------------- stats / graphs (hamesha SAARE reviews par) ----------------
        $summary = $this->summary($rows);
        $periods = $this->periodStats($rows, $now);
        $charts  = $this->charts($rows, $now, $range, $summary);
        $insights = $this->insights($rows, $now, $summary);

        return view('Admin.reviews', [
            'admin'        => $admin,
            'adminName'    => $admin->name,
            'sections'     => $sections,
            'labels'       => self::LABELS,
            'summary'      => $summary,
            'periods'      => $periods,
            'charts'       => $charts,
            'insights'     => $insights,
            'q'            => $q,
            'from'         => $from,
            'to'           => $to,
            'tutorFilter'  => $tutor,
            'ratingFilter' => $rating,
            'sort'         => $sort,
            'range'        => $range,
            'tutorOptions' => $tutorOptions,
            'shown'        => count($filtered),
            'totalRows'    => count($rows),
        ]);
    }

    // ==================================================================
    //  Andar ka hisaab
    // ==================================================================

    /** Saare reviews -> describe() ka array, naye se purane */
    private function allRows(Carbon $now): array
    {
        $reviews = Review::with(['student', 'tutor.user', 'booking'])->orderByDesc('created_at')->get();

        $out = [];
        foreach ($reviews as $r) {
            $out[] = $this->describe($r, $now);
        }
        return $out;
    }

    /** Ek review ka view ke liye tayyar array */
    public function describe(Review $r, Carbon $now): array
    {
        $rating   = max(1, min(5, (int) $r->rating));
        $tutor    = $r->tutor;
        $tutorUsr = $tutor ? $tutor->user : null;
        $student  = $r->student;
        $booking  = $r->booking;
        $created  = $r->created_at ?: $now;
        $text     = trim((string) $r->review);

        return [
            'id'        => $r->id,
            'rating'    => $rating,
            'sentiment' => self::sentimentOf($rating),
            'text'      => $text,
            'has_text'  => $text !== '',
            'created_at' => $created->format('d M Y, h:i A'),
            'ago'       => $created->diffForHumans(),
            'ts'        => $created->timestamp,
            'edited'    => ($r->updated_at && $r->created_at && $r->updated_at->diffInMinutes($r->created_at) >= 1),
            'student' => [
                'id'    => $student->id ?? null,
                'name'  => $student->name ?? 'Deleted student',
                'email' => $student->email ?? '-',
            ],
            'tutor' => [
                'id'           => $tutor->id ?? null,
                'name'         => $tutorUsr->name ?? 'Deleted tutor',
                'email'        => $tutorUsr->email ?? '-',
                'profile_name' => $tutor->profile_name ?? '-',
                'subject'      => $tutor->subject_category ?? '-',
            ],
            'booking' => [
                'id'     => $booking->id ?? null,
                'topic'  => $booking->topic ?? '-',
                'start'  => ($booking && $booking->start_date) ? Carbon::parse($booking->start_date)->format('d M Y') : null,
                'end'    => ($booking && $booking->end_date) ? Carbon::parse($booking->end_date)->format('d M Y') : null,
                'amount' => $booking ? (float) $booking->total_amount : null,
            ],
        ];
    }

    /** Pure data ka khulasa: total, average, har sentiment ki ginti/percent/average, 1-5 star ka distribution */
    private function summary(array $rows): array
    {
        $total = count($rows);
        $out = [
            'total'  => $total,
            'avg'    => $total ? round(array_sum(array_column($rows, 'rating')) / $total, 2) : 0,
            'dist'   => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'with_text' => 0,
        ];
        foreach (self::SENTIMENTS as $s) {
            $out[$s] = ['count' => 0, 'percent' => 0, 'avg' => 0, '_sum' => 0];
        }
        foreach ($rows as $r) {
            $out['dist'][$r['rating']]++;
            $out[$r['sentiment']]['count']++;
            $out[$r['sentiment']]['_sum'] += $r['rating'];
            if ($r['has_text']) {
                $out['with_text']++;
            }
        }
        foreach (self::SENTIMENTS as $s) {
            $c = $out[$s]['count'];
            $out[$s]['percent'] = $total ? round($c / $total * 100, 1) : 0;
            $out[$s]['avg']     = $c ? round($out[$s]['_sum'] / $c, 2) : 0;
            unset($out[$s]['_sum']);
        }
        return $out;
    }

    /** Aaj / is hafte / is mahine / is saal / sab: kitne review, sentiment-wise, aur average rating */
    private function periodStats(array $rows, Carbon $now): array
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
            $out[$key] = ['label' => $label, 'total' => 0, 'positive' => 0, 'neutral' => 0, 'negative' => 0, 'sum' => 0, 'avg' => null];
        }
        foreach ($rows as $r) {
            $d = Carbon::createFromTimestamp($r['ts']);
            foreach ($bounds as $key => [$label, $a, $z]) {
                if ($a && !$d->between($a, $z)) {
                    continue;
                }
                $out[$key]['total']++;
                $out[$key][$r['sentiment']]++;
                $out[$key]['sum'] += $r['rating'];
            }
        }
        foreach ($out as $k => $v) {
            $out[$k]['avg'] = $v['total'] ? round($v['sum'] / $v['total'], 2) : null;
            unset($out[$k]['sum']);
        }
        return $out;
    }

    /** Chart.js ke liye data */
    private function charts(array $rows, Carbon $now, int $range, array $summary): array
    {
        // 1) sentiment doughnut
        $doughnut = [$summary['positive']['count'], $summary['neutral']['count'], $summary['negative']['count']];

        // 2) 1..5 star distribution
        $dist = array_values($summary['dist']);

        // 3) trend: sentiment ke hisaab se stacked bar + average rating ki line
        $byMonth = $range === 365;
        $buckets = [];
        if ($byMonth) {
            for ($i = 11; $i >= 0; $i--) {
                $d = $now->copy()->startOfMonth()->subMonths($i);
                $buckets[$d->format('Y-m')] = ['label' => $d->format('M Y'), 'positive' => 0, 'neutral' => 0, 'negative' => 0, 'sum' => 0, 'n' => 0];
            }
        } else {
            for ($i = $range - 1; $i >= 0; $i--) {
                $d = $now->copy()->startOfDay()->subDays($i);
                $buckets[$d->format('Y-m-d')] = ['label' => $d->format('M d'), 'positive' => 0, 'neutral' => 0, 'negative' => 0, 'sum' => 0, 'n' => 0];
            }
        }
        foreach ($rows as $r) {
            $key = Carbon::createFromTimestamp($r['ts'])->format($byMonth ? 'Y-m' : 'Y-m-d');
            if (isset($buckets[$key])) {
                $buckets[$key][$r['sentiment']]++;
                $buckets[$key]['sum'] += $r['rating'];
                $buckets[$key]['n']++;
            }
        }
        $b = array_values($buckets);
        $trend = [
            'labels'   => array_column($b, 'label'),
            'positive' => array_column($b, 'positive'),
            'neutral'  => array_column($b, 'neutral'),
            'negative' => array_column($b, 'negative'),
            'avg'      => array_map(fn ($x) => $x['n'] ? round($x['sum'] / $x['n'], 2) : null, $b),
        ];

        // 4) tutor-wise: sab se zyada reviews wale 8 tutors, sentiment ke hisaab se
        $tutors = $this->tutorTable($rows);
        $top    = array_slice($tutors, 0, 8);
        $tutorChart = [
            'labels'   => array_column($top, 'name'),
            'positive' => array_column($top, 'positive'),
            'neutral'  => array_column($top, 'neutral'),
            'negative' => array_column($top, 'negative'),
        ];

        return [
            'doughnut' => $doughnut,
            'dist'     => $dist,
            'trend'    => $trend,
            'tutors'   => $tutorChart,
        ];
    }

    /** Tutor-wise ginti (zyada reviews wale pehle) */
    private function tutorTable(array $rows): array
    {
        $t = [];
        foreach ($rows as $r) {
            $key = $r['tutor']['id'] ?? ('x' . $r['id']);
            if (!isset($t[$key])) {
                $t[$key] = ['id' => $r['tutor']['id'], 'name' => $r['tutor']['name'], 'subject' => $r['tutor']['subject'],
                    'total' => 0, 'sum' => 0, 'positive' => 0, 'neutral' => 0, 'negative' => 0];
            }
            $t[$key]['total']++;
            $t[$key]['sum'] += $r['rating'];
            $t[$key][$r['sentiment']]++;
        }
        foreach ($t as $k => $v) {
            $t[$k]['avg'] = round($v['sum'] / $v['total'], 2);
            unset($t[$k]['sum']);
        }
        $t = array_values($t);
        usort($t, fn ($a, $b) => [$b['total'], $b['avg']] <=> [$a['total'], $a['avg']]);
        return $t;
    }

    /** Graphs ke neeche likhne wali samajh aane wali baatein + tutor table */
    private function insights(array $rows, Carbon $now, array $summary): array
    {
        // pichle mahine se muqabla
        $thisStart = $now->copy()->startOfMonth();
        $lastStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $lastEnd   = $now->copy()->subMonthNoOverflow()->endOfMonth();
        $thisN = $lastN = $thisSum = $lastSum = 0;
        $recentNeg = 0;
        foreach ($rows as $r) {
            $c = Carbon::createFromTimestamp($r['ts']);
            if ($c->gte($thisStart)) {
                $thisN++;
                $thisSum += $r['rating'];
            } elseif ($c->between($lastStart, $lastEnd)) {
                $lastN++;
                $lastSum += $r['rating'];
            }
            if ($r['sentiment'] === 'negative' && $c->gte($now->copy()->subDays(7))) {
                $recentNeg++;
            }
        }

        $tutors = $this->tutorTable($rows);
        $ranked = $tutors;
        usort($ranked, fn ($a, $b) => [$b['avg'], $b['total']] <=> [$a['avg'], $a['total']]);
        $best  = $ranked ? $ranked[0] : null;
        $worst = count($ranked) > 1 ? end($ranked) : null;
        $attention = array_values(array_filter($tutors, fn ($t) => $t['avg'] < 3));

        return [
            'this_month'   => $thisN,
            'last_month'   => $lastN,
            'change'       => $lastN > 0 ? round(($thisN - $lastN) / $lastN * 100, 1) : null,
            'avg_this'     => $thisN ? round($thisSum / $thisN, 2) : null,
            'avg_last'     => $lastN ? round($lastSum / $lastN, 2) : null,
            'recent_negative' => $recentNeg,
            'best_tutor'   => $best,
            'worst_tutor'  => $worst,
            'attention'    => array_slice($attention, 0, 5),
            'tutor_table'  => array_slice($tutors, 0, 10),
        ];
    }
}
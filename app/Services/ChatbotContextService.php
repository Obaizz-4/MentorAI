<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Message;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\QuizAttempt;
use App\Models\Review;
use App\Models\Student;
use App\Models\Tutor;
use App\Models\Userr;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ChatbotContextService
 * ------------------------------------------------------------------
 * Student ka POORA live data ek jagah jama karta hai taake chatbot
 * (SRS FR19) har sawal ka jawab real data se de sake:
 *
 *   profile · bookings (pending/current/upcoming/past/rejected/cancelled)
 *   payments & total spending · reviews · complaints · quiz history
 *   AI field recommendation · AI tutor recommendation · tutors list
 *
 * Har section alag try/catch mein hai: kisi ek section mein error aaye
 * to baqi chatbot chalta rahe.
 */
class ChatbotContextService
{
    /** Amount ke saath jo currency label dikhana hai (dashboard "Rs" dikhata hai) */
    public const CURRENCY = 'Rs';

    /** Context kitni der cache rahe (seconds). Chhota rakha hai taake data fresh rahe. */
    private const CACHE_SECONDS = 60;

    /** Prompt mein har category ke kitne items dikhane hain */
    private const LIMITS = [
        'pending'   => 10,
        'current'   => 10,
        'upcoming'  => 10,
        'past'      => 12,
        'rejected'  => 8,
        'cancelled' => 8,
    ];

    public function __construct(
        protected FieldRecommendationService $fieldService,
        protected TutorRecommendationService $tutorService
    ) {
    }

    // ═════════════════════════════════════════════════════════════
    //  PUBLIC API
    // ═════════════════════════════════════════════════════════════

    public function get(int $userId): array
    {
        return Cache::remember(
            $this->cacheKey($userId),
            now()->addSeconds(self::CACHE_SECONDS),
            fn () => $this->build($userId)
        );
    }

    public function forget(int $userId): void
    {
        Cache::forget($this->cacheKey($userId));
    }

    public function build(int $userId): array
    {
        $user = null;
        try {
            $user = Userr::find($userId);
        } catch (\Throwable $e) {
            Log::warning('Chatbot ctx user: ' . $e->getMessage());
        }

        $ctx = [
            'today'                => Carbon::now()->format('d M Y (l)'),
            'name'                 => $user->name ?? session('name') ?? 'Student',
            'email'                => $user->email ?? null,
            'role'                 => $user->role ?? 'student',
            'student'              => $this->safe('profile', fn () => $this->profileSection($userId), []),
            'bookings'             => $this->safe('bookings', fn () => $this->bookingsSection($userId), $this->emptyBookings()),
            'payments'             => $this->safe('payments', fn () => $this->paymentsSection($userId), $this->emptyPayments()),
            'reviews'              => $this->safe('reviews', fn () => $this->reviewsSection($userId), $this->emptyReviews()),
            'complaints'           => $this->safe('complaints', fn () => $this->complaintsSection($userId), $this->emptyComplaints()),
            'quiz'                 => $this->safe('quiz', fn () => $this->quizSection($userId), $this->emptyQuiz()),
            'field'                => $this->safe('field', fn () => $this->fieldSection($userId), ['available' => false]),
            'tutor_rec'            => $this->safe('tutor_rec', fn () => $this->tutorRecSection($userId), ['available' => false]),
            'tutors'               => $this->safe('tutors', fn () => $this->tutorsSection(), []),
            'unread_messages'      => $this->safe('messages', fn () => Message::where('to_id', $userId)->where('is_read', false)->count(), 0),
            'payment_window_hours' => $this->safe('settings', fn () => PlatformSetting::paymentWindowHours(), 24),
        ];

        return $ctx;
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: PROFILE
    // ═════════════════════════════════════════════════════════════

    private function profileSection(int $userId): array
    {
        $p = Student::where('user_id', $userId)->first();
        if (!$p) {
            return ['exists' => false];
        }

        $levels = Student::LEVELS;
        $goals  = Student::GOALS;

        $interests = is_array($p->interests) ? $p->interests : [];
        $career    = is_array($p->career_goals) ? $p->career_goals : [];
        $scores    = is_array($p->academic_scores) ? $p->academic_scores : [];

        $scoreText = [];
        foreach ($scores as $subject => $val) {
            if (is_scalar($val) && $val !== '') {
                $scoreText[] = "{$subject}: {$val}";
            }
        }

        return [
            'exists'       => true,
            'level'        => $levels[$p->academic_level] ?? $p->academic_level,
            'goal'         => $goals[$p->learning_goal] ?? $p->learning_goal,
            'goal_details' => $p->goal_details,
            'interests'    => array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : null, $interests))),
            'language'     => $p->preferred_language,
            'budget'       => $p->budget_max,
            'style'        => $p->learning_style,
            'career'       => array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : null, $career))),
            'career_note'  => $p->career_details,
            'scores'       => $scoreText,
            'complete_pct' => $p->completeness(),
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: BOOKINGS
    // ═════════════════════════════════════════════════════════════

    private function emptyBookings(): array
    {
        return [
            'total' => 0,
            'counts' => ['pending' => 0, 'current' => 0, 'upcoming' => 0, 'approved' => 0, 'past' => 0,
                'completed' => 0, 'rejected' => 0, 'cancelled' => 0],
            'pending' => [], 'current' => [], 'upcoming' => [], 'past' => [], 'rejected' => [], 'cancelled' => [],
            'next_class' => null, 'awaiting_payment' => [],
        ];
    }

    private function bookingsSection(int $userId): array
    {
        $today = Carbon::today();

        $all = Booking::with(['tutor.user', 'review'])
            ->where('student_id', $userId)
            ->orderByDesc('created_at')
            ->get();

        $endOf   = fn (Booking $b) => ($b->end_date ?: $b->start_date)?->copy()->startOfDay();
        $startOf = fn (Booking $b) => $b->start_date?->copy()->startOfDay();

        $pending   = $all->whereIn('status', ['requested', 'pending']);
        $approved  = $all->where('status', 'approved');
        $completed = $all->where('status', 'completed');
        $rejected  = $all->where('status', 'rejected');
        $cancelled = $all->where('status', 'cancelled');

        $current = $approved->filter(fn ($b) => $startOf($b) && $endOf($b)
            && $startOf($b)->lte($today) && $endOf($b)->gte($today))->values();

        $upcoming = $approved->filter(fn ($b) => $startOf($b) && $startOf($b)->gt($today))
            ->sortBy('start_date')->values();

        // approved lekin dates guzar chuki (tutor ne abhi "completed" mark nahi kiya) = past
        $endedApproved = $approved->filter(fn ($b) => $endOf($b) && $endOf($b)->lt($today))->values();
        $past = $completed->concat($endedApproved)->sortByDesc('start_date')->values();

        // approved + payment baqi
        $awaitingPay = $approved->filter(fn ($b) => in_array($b->payment_status, [Booking::PAY_PENDING, Booking::PAY_UNPAID], true)
            && $endOf($b) && $endOf($b)->gte($today))->values();

        $map = fn (Booking $b) => $this->mapBooking($b);

        $nextModel = $current->first() ?: $upcoming->first();

        return [
            'total'  => $all->count(),
            'counts' => [
                'pending'   => $pending->count(),
                'current'   => $current->count(),
                'upcoming'  => $upcoming->count(),
                'approved'  => $approved->count(),
                'past'      => $past->count(),
                'completed' => $completed->count(),
                'rejected'  => $rejected->count(),
                'cancelled' => $cancelled->count(),
            ],
            'pending'   => $pending->take(self::LIMITS['pending'])->map($map)->values()->all(),
            'current'   => $current->take(self::LIMITS['current'])->map($map)->values()->all(),
            'upcoming'  => $upcoming->take(self::LIMITS['upcoming'])->map($map)->values()->all(),
            'past'      => $past->take(self::LIMITS['past'])->map($map)->values()->all(),
            'rejected'  => $rejected->take(self::LIMITS['rejected'])->map($map)->values()->all(),
            'cancelled' => $cancelled->take(self::LIMITS['cancelled'])->map($map)->values()->all(),
            'next_class'       => $nextModel ? $map($nextModel) : null,
            'awaiting_payment' => $awaitingPay->take(10)->map($map)->values()->all(),
        ];
    }

    private function mapBooking(Booking $b): array
    {
        $t     = $b->tutor;
        $start = $b->start_date;
        $end   = $b->end_date ?: $b->start_date;

        $days = $b->total_days;
        if (!$days && $start && $end) {
            $days = $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
        }

        $classTime = ($t && $t->available_from_label && $t->available_until_label)
            ? $t->available_from_label . ' - ' . $t->available_until_label . ' (daily)'
            : null;

        $live = false;
        try {
            $live = $b->isLiveSession();
        } catch (\Throwable $e) {
        }

        // Meeting link sirf approved + paid booking ka dikhao jo khatam nahi hui
        $link = null;
        if ($b->status === Booking::STATUS_APPROVED && $b->payment_status === Booking::PAY_PAID
            && $b->daily_room_url && (!$end || $end->copy()->startOfDay()->gte(Carbon::today()))) {
            $link = $b->daily_room_url;
        }

        return [
            'id'             => $b->id,
            'tutor'          => $t->user->name ?? ($t->profile_name ?? 'N/A'),
            'profile'        => $t->profile_name ?? null,
            'subject'        => $t->subject_category ?? 'N/A',
            'topic'          => $b->topic ?: 'N/A',
            'start'          => $start ? $start->format('d M Y (D)') : 'N/A',
            'end'            => $end ? $end->format('d M Y (D)') : 'N/A',
            'days'           => $days,
            'amount'         => (float) ($b->total_amount ?? 0),
            'status'         => $b->status,
            'payment_status' => $b->payment_status,
            'pay_due'        => $b->payment_due_at ? $b->payment_due_at->format('d M Y h:i A') : null,
            'paid_at'        => $b->paid_at ? $b->paid_at->format('d M Y h:i A') : null,
            'class_time'     => $classTime,
            'live_now'       => $live,
            'link'           => $link,
            'review'         => $b->review ? (int) $b->review->rating : null,
            'reason'         => $b->cancellation_reason,
            'requested_on'   => $b->created_at ? $b->created_at->format('d M Y') : null,
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: PAYMENTS & TOTAL SPENDING
    // ═════════════════════════════════════════════════════════════

    private function emptyPayments(): array
    {
        return [
            'paid_bookings_total' => 0.0, 'paid_bookings_count' => 0,
            'paid_by_currency' => [], 'paid_count' => 0, 'failed_count' => 0,
            'this_month_paid' => [], 'due_total' => 0.0, 'due_count' => 0,
            'per_tutor' => [], 'recent' => [], 'expired_count' => 0,
        ];
    }

    private function paymentsSection(int $userId): array
    {
        $bookings = Booking::with('tutor.user')->where('student_id', $userId)->get();

        // TOTAL SPENDING = sirf wo bookings jin ka bookings.payment_status = 'paid' hai
        $paidBookings = $bookings->where('payment_status', Booking::PAY_PAID);

        // Per tutor kharch (sirf paid bookings)
        $perTutor = $paidBookings->groupBy('tutor_id')->map(function ($rows) {
            $t = $rows->first()->tutor;
            return [
                'tutor'    => $t->user->name ?? ($t->profile_name ?? 'N/A'),
                'sessions' => $rows->count(),
                'amount'   => (float) $rows->sum('total_amount'),
            ];
        })->sortByDesc('amount')->values()->take(10)->all();

        // Approved + abhi pay nahi kiya = due
        $due = $bookings->where('status', 'approved')
            ->whereIn('payment_status', [Booking::PAY_PENDING, Booking::PAY_UNPAID]);

        $payments = Payment::where('student_id', $userId)->orderByDesc('id')->get();
        $paid     = $payments->where('status', Payment::STATUS_PAID);

        $byCurrency = $paid->groupBy(fn ($p) => strtoupper($p->currency ?: 'USD'))
            ->map(fn ($rows) => round((float) $rows->sum('amount'), 2))->all();

        $monthStart = Carbon::now()->startOfMonth();
        $thisMonth  = $paid->filter(fn ($p) => $p->paid_at && $p->paid_at->gte($monthStart))
            ->groupBy(fn ($p) => strtoupper($p->currency ?: 'USD'))
            ->map(fn ($rows) => round((float) $rows->sum('amount'), 2))->all();

        $recent = $payments->take(8)->map(fn ($p) => [
            'reference' => $p->reference,
            'booking'   => $p->booking_id,
            'amount'    => (float) $p->amount,
            'currency'  => strtoupper($p->currency ?: 'USD'),
            'status'    => $p->status,
            'paid_at'   => $p->paid_at ? $p->paid_at->format('d M Y h:i A') : null,
            'reason'    => $p->failure_reason,
        ])->values()->all();

        return [
            'paid_bookings_total'      => (float) $paidBookings->sum('total_amount'),
            'paid_bookings_count'      => $paidBookings->count(),
            'paid_by_currency'         => $byCurrency,
            'paid_count'               => $paid->count(),
            'failed_count'             => $payments->whereIn('status', [Payment::STATUS_FAILED, Payment::STATUS_CANCELLED])->count(),
            'this_month_paid'          => $thisMonth,
            'due_total'                => (float) $due->sum('total_amount'),
            'due_count'                => $due->count(),
            'per_tutor'                => $perTutor,
            'recent'                   => $recent,
            'expired_count'            => $bookings->where('payment_status', Booking::PAY_EXPIRED)->count(),
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: REVIEWS
    // ═════════════════════════════════════════════════════════════

    private function emptyReviews(): array
    {
        return ['count' => 0, 'avg' => null, 'list' => [], 'awaiting' => []];
    }

    private function reviewsSection(int $userId): array
    {
        $reviews = Review::with('tutor.user')->where('student_id', $userId)->orderByDesc('created_at')->get();

        $list = $reviews->take(10)->map(fn ($r) => [
            'booking' => $r->booking_id,
            'tutor'   => $r->tutor->user->name ?? ($r->tutor->profile_name ?? 'N/A'),
            'rating'  => (int) $r->rating,
            'text'    => $r->review ? mb_strimwidth(trim($r->review), 0, 140, '…') : null,
            'date'    => $r->created_at ? $r->created_at->format('d M Y') : null,
        ])->values()->all();

        // Completed bookings jin ka review abhi nahi diya
        $reviewedIds = $reviews->pluck('booking_id')->all();
        $awaiting = Booking::with('tutor.user')
            ->where('student_id', $userId)
            ->where('status', 'completed')
            ->whereNotIn('id', $reviewedIds ?: [0])
            ->orderByDesc('start_date')->limit(8)->get()
            ->map(fn ($b) => [
                'booking' => $b->id,
                'tutor'   => $b->tutor->user->name ?? ($b->tutor->profile_name ?? 'N/A'),
                'topic'   => $b->topic ?: 'N/A',
            ])->values()->all();

        return [
            'count'    => $reviews->count(),
            'avg'      => $reviews->count() ? round((float) $reviews->avg('rating'), 1) : null,
            'list'     => $list,
            'awaiting' => $awaiting,
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: COMPLAINTS
    // ═════════════════════════════════════════════════════════════

    private function emptyComplaints(): array
    {
        return ['total' => 0, 'open' => 0, 'closed' => 0, 'against_me' => 0, 'list' => []];
    }

    private function complaintsSection(int $userId): array
    {
        $mine = Complaint::with(['booking.tutor.user', 'against', 'publicUpdates'])
            ->where('complainant_id', $userId)
            ->orderByDesc('created_at')
            ->get();

        $list = $mine->take(10)->map(function (Complaint $c) {
            $statusMeta   = $c->statusMeta();
            $categoryMeta = $c->categoryMeta();

            $against = $c->against->name
                ?? ($c->booking?->tutor?->user?->name ?? 'N/A');

            // Aakhri 2 public updates (admin ke internal notes nahi)
            $updates = $c->publicUpdates->sortByDesc('id')->take(2)->map(function ($u) {
                $msg = $u->message ? mb_strimwidth(trim($u->message), 0, 120, '…') : '';
                $to  = $u->to_status ? " → {$u->to_status}" : '';
                return trim(($u->actor_role ? "{$u->actor_role}: " : '') . $msg . $to);
            })->filter()->values()->all();

            return [
                'no'         => $c->complaint_no ?: ('#' . $c->id),
                'category'   => $categoryMeta['label'],
                'priority'   => $c->priority,
                'subject'    => $c->subject,
                'status'     => $statusMeta['label'],
                'status_key' => $c->status,
                'against'    => $against,
                'booking'    => $c->booking_id,
                'class_date' => $c->classDateLabel(),
                'filed_on'   => $c->created_at ? $c->created_at->format('d M Y') : null,
                'resolution' => $c->resolution_note ? mb_strimwidth(trim($c->resolution_note), 0, 160, '…') : null,
                'updates'    => $updates,
            ];
        })->values()->all();

        return [
            'total'      => $mine->count(),
            'open'       => $mine->whereIn('status', Complaint::OPEN_STATUSES)->count(),
            'closed'     => $mine->whereIn('status', Complaint::CLOSED_STATUSES)->count(),
            'against_me' => Complaint::where('against_id', $userId)->count(),
            'list'       => $list,
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: QUIZ HISTORY
    // ═════════════════════════════════════════════════════════════

    private function emptyQuiz(): array
    {
        return ['count' => 0, 'avg' => null, 'best' => null, 'subjects' => [], 'recent' => [], 'weak_topics' => [], 'recommended_tutors' => []];
    }

    private function quizSection(int $userId): array
    {
        // questions_data (bhaari JSON) ko select nahi karte
        $attempts = QuizAttempt::where('student_id', $userId)
            ->orderByDesc('created_at')
            ->get(['id', 'student_id', 'subject', 'quiz_type', 'total_questions', 'correct_answers', 'wrong_answers',
                'unanswered', 'score_percentage', 'time_taken_seconds', 'weak_topics', 'recommended_tutor_ids',
                'status', 'created_at']);

        if ($attempts->isEmpty()) {
            return $this->emptyQuiz();
        }

        $subjects = $attempts->groupBy('subject')->map(fn ($rows, $s) => [
            'subject'  => (string) $s,
            'attempts' => $rows->count(),
            'avg'      => round((float) $rows->avg('score_percentage'), 1),
            'best'     => round((float) $rows->max('score_percentage'), 1),
        ])->sortBy('avg')->values()->all();

        $recent = $attempts->take(8)->map(fn ($a) => [
            'subject' => $a->subject,
            'type'    => $a->quiz_type,
            'score'   => round((float) $a->score_percentage, 1),
            'correct' => (int) $a->correct_answers,
            'total'   => (int) $a->total_questions,
            'weak'    => is_array($a->weak_topics) ? array_slice(array_filter($a->weak_topics, 'is_string'), 0, 6) : [],
            'date'    => $a->created_at ? $a->created_at->format('d M Y') : null,
        ])->values()->all();

        // weak topics: kitni baar aaye (sab se zyada wale pehle)
        $freq = [];
        foreach ($attempts as $a) {
            foreach ((is_array($a->weak_topics) ? $a->weak_topics : []) as $t) {
                if (is_string($t) && trim($t) !== '') {
                    $freq[trim($t)] = ($freq[trim($t)] ?? 0) + 1;
                }
            }
        }
        arsort($freq);
        $weak = array_slice(array_keys($freq), 0, 12);

        // Sab se naye attempt ke recommended tutors
        $recTutors = [];
        $ids = $attempts->first()->recommended_tutor_ids;
        if (is_array($ids) && !empty($ids)) {
            $recTutors = Tutor::with('user')->whereIn('id', array_slice($ids, 0, 5))->get()
                ->map(fn ($t) => ($t->user->name ?? $t->profile_name) . ' (' . ($t->subject_category ?? 'N/A') . ')')
                ->values()->all();
        }

        return [
            'count'              => $attempts->count(),
            'avg'                => round((float) $attempts->avg('score_percentage'), 1),
            'best'               => round((float) $attempts->max('score_percentage'), 1),
            'subjects'           => $subjects,
            'recent'             => $recent,
            'weak_topics'        => $weak,
            'recommended_tutors' => $recTutors,
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: AI FIELD RECOMMENDATION
    // ═════════════════════════════════════════════════════════════

    private function fieldSection(int $userId): array
    {
        $res = $this->fieldService->recommend($userId);
        $res = $this->fieldService->withTutors($res, $userId);

        $meta = $res['meta'] ?? [];
        $missing = [];
        foreach (($meta['signals'] ?? []) as $name => $present) {
            if (!$present) {
                $missing[] = $name;
            }
        }

        if (($res['top'] ?? null) === null) {
            return [
                'available'  => true,
                'has_result' => false,
                'missing'    => $missing,
                'confidence' => $meta['confidence'] ?? null,
                'fields'     => [],
            ];
        }

        $fields = [];
        foreach (array_slice($res['fields'], 0, 3) as $r) {
            $tutors = [];
            foreach (($r['tutors'] ?? []) as $t) {
                $m = $t['tutor'];
                $tutors[] = ($m->user->name ?? $m->profile_name) . ' (' . ($t['match_pct'] ?? '?') . '% match)';
            }
            $fields[] = [
                'rank'        => $r['rank'],
                'field'       => $r['field'],
                'match_pct'   => $r['match_pct'],
                'jobs'        => array_slice((array) ($r['jobs'] ?? []), 0, 4),
                'reasons'     => array_slice(array_column((array) ($r['reasons'] ?? []), 'text'), 0, 4),
                'explanation' => mb_strimwidth((string) ($r['explanation'] ?? ''), 0, 320, '…'),
                'tutors'      => $tutors,
            ];
        }

        return [
            'available'  => true,
            'has_result' => true,
            'confidence' => $meta['confidence'] ?? null,
            'signals'    => (int) ($meta['signals_count'] ?? 0),
            'missing'    => $missing,
            'fields'     => $fields,
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: AI TUTOR RECOMMENDATION (Hybrid 60% content + 40% collaborative)
    // ═════════════════════════════════════════════════════════════

    private function tutorRecSection(int $userId): array
    {
        $res = $this->tutorService->recommend($userId, [], 5);
        $meta = $res['meta'] ?? [];

        $list = [];
        foreach (($res['tutors'] ?? []) as $r) {
            $t = $r['tutor'];
            $list[] = [
                'rank'     => $r['rank'] ?? null,
                'tutor'    => $t->user->name ?? $t->profile_name,
                'profile'  => $t->profile_name,
                'subject'  => $t->subject_category,
                'rate'     => $t->hourly_rate,
                'rating'   => $r['avg_rating'] ?? 0,
                'reviews'  => $r['review_count'] ?? 0,
                'match'    => $r['match_pct'],
                'content'  => round(((float) ($r['content_score'] ?? 0)) * 100),
                'collab'   => round(((float) ($r['collab_score'] ?? 0)) * 100),
                'source'   => $r['collab_source'] ?? null,
                'reasons'  => array_slice(array_column((array) ($r['reasons'] ?? []), 'text'), 0, 4),
            ];
        }

        return [
            'available'     => true,
            'list'          => $list,
            'subject_source' => $meta['subject_source'] ?? null,
            'weak_topics'   => array_slice((array) ($meta['weak_topics'] ?? []), 0, 8),
            'weights'       => $meta['weights'] ?? ['content' => 0.6, 'collaborative' => 0.4],
        ];
    }

    // ═════════════════════════════════════════════════════════════
    //  SECTION: TUTORS ON PLATFORM
    // ═════════════════════════════════════════════════════════════

    private function tutorsSection(): array
    {
        $stats = Review::selectRaw('tutor_id, AVG(rating) as avg_rating, COUNT(*) as cnt')
            ->groupBy('tutor_id')->get()->keyBy('tutor_id');

        return Tutor::with('user')->where('status', 'approved')->limit(30)->get()->map(function ($t) use ($stats) {
            $s = $stats->get($t->id);
            $topics = is_array($t->teaching_topics) ? array_slice(array_filter($t->teaching_topics, 'is_string'), 0, 6) : [];
            return [
                'name'      => $t->user->name ?? $t->profile_name ?? 'N/A',
                'profile'   => $t->profile_name,
                'subject'   => $t->subject_category ?? 'N/A',
                'spec'      => $t->specialization,
                'topics'    => $topics,
                'rate'      => $t->hourly_rate,
                'language'  => $t->language,
                'exp'       => $t->experience_years,
                'rating'    => $s ? round((float) $s->avg_rating, 1) : null,
                'reviews'   => $s ? (int) $s->cnt : 0,
                'time'      => ($t->available_from_label && $t->available_until_label)
                    ? $t->available_from_label . ' - ' . $t->available_until_label : null,
                'booked'    => $t->is_booked === 'yes',
            ];
        })->values()->all();
    }

    // ═════════════════════════════════════════════════════════════
    //  CONTEXT -> PROMPT TEXT
    // ═════════════════════════════════════════════════════════════

    public function money($v): string
    {
        $n = rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        return self::CURRENCY . ' ' . ($n === '' ? '0' : $n);
    }

    private function currencyMap(array $map): string
    {
        if (empty($map)) {
            return 'none';
        }
        $parts = [];
        foreach ($map as $cur => $amt) {
            $n = rtrim(rtrim(number_format((float) $amt, 2, '.', ''), '0'), '.');
            $parts[] = "{$cur} " . ($n === '' ? '0' : $n);
        }
        return implode(' + ', $parts);
    }

    private function bookingLine(array $b, bool $withLink = false): string
    {
        $s  = "#{$b['id']} | Tutor: {$b['tutor']} | Subject: {$b['subject']} | Topic: {$b['topic']}";
        $s .= " | {$b['start']} to {$b['end']}" . ($b['days'] ? " ({$b['days']} day" . ($b['days'] > 1 ? 's' : '') . ')' : '');
        $s .= ' | Class time: ' . ($b['class_time'] ?: 'not set by tutor');
        $s .= ' | Amount: ' . $this->money($b['amount']);
        $s .= " | Status: {$b['status']}";

        if (in_array($b['status'], ['approved', 'completed'], true)) {
            $s .= " | Payment: {$b['payment_status']}";
            if ($b['payment_status'] === 'pending' && $b['pay_due']) {
                $s .= " (pay before {$b['pay_due']})";
            }
            if ($b['paid_at']) {
                $s .= " (paid {$b['paid_at']})";
            }
        }
        if ($b['live_now']) {
            $s .= ' | LIVE NOW';
        }
        if ($withLink) {
            $s .= ' | Meeting link: ' . ($b['link'] ?: 'not available yet (join from My Sessions once paid and tutor starts)');
        }
        if ($b['review'] !== null) {
            $s .= " | Your review: {$b['review']}/5";
        }
        if ($b['reason']) {
            $s .= " | Reason: {$b['reason']}";
        }
        return $s;
    }

    private function section(array $items, int $total, callable $line): string
    {
        if (empty($items)) {
            return "none\n";
        }
        $out = '';
        foreach ($items as $it) {
            $out .= '- ' . $line($it) . "\n";
        }
        if ($total > count($items)) {
            $out .= '(+' . ($total - count($items)) . " more not shown)\n";
        }
        return $out;
    }

    public function toPrompt(array $ctx): string
    {
        $p = '';

        // ── Profile ──
        $st = $ctx['student'] ?? [];
        $p .= "## STUDENT: {$ctx['name']}" . (!empty($ctx['email']) ? " ({$ctx['email']})" : '') . "\n";
        $p .= "Today: {$ctx['today']}\n";
        if (!empty($st['exists'])) {
            $p .= 'Profile ' . $st['complete_pct'] . '% complete | Level: ' . ($st['level'] ?: 'not set')
                . ' | Goal: ' . ($st['goal'] ?: 'not set')
                . ' | Language: ' . ($st['language'] ?: 'not set')
                . ' | Max budget: ' . ($st['budget'] ? '$' . $st['budget'] . '/hr' : 'not set')
                . ' | Learning style: ' . ($st['style'] ?: 'not set') . "\n";
            $p .= 'Interests: ' . (empty($st['interests']) ? 'not set' : implode(', ', $st['interests']))
                . ' | Career goals: ' . (empty($st['career']) ? 'not set' : implode(', ', $st['career'])) . "\n";
            if (!empty($st['scores'])) {
                $p .= 'Academic scores: ' . implode('; ', $st['scores']) . "\n";
            }
        } else {
            $p .= "Student profile not created yet (student should complete My Profile for better AI recommendations).\n";
        }
        $p .= 'Unread messages: ' . (int) ($ctx['unread_messages'] ?? 0) . "\n\n";

        // ── Bookings ──
        $bk = $ctx['bookings'];
        $c  = $bk['counts'];
        $p .= "## BOOKINGS SUMMARY\n";
        $p .= "Total={$bk['total']} | Pending(waiting tutor)={$c['pending']} | Current(running today)={$c['current']} | Upcoming={$c['upcoming']} | Approved(total)={$c['approved']} | Past(completed or ended)={$c['past']} | Completed={$c['completed']} | Rejected={$c['rejected']} | Cancelled={$c['cancelled']}\n";

        if ($bk['next_class']) {
            $p .= 'NEXT / CURRENT CLASS: ' . $this->bookingLine($bk['next_class'], true) . "\n";
        } else {
            $p .= "NEXT / CURRENT CLASS: none (no approved current or upcoming class).\n";
        }

        $p .= "\n### CURRENT BOOKINGS (approved, class period running today)\n";
        $p .= $this->section($bk['current'], $c['current'], fn ($b) => $this->bookingLine($b, true));
        $p .= "\n### UPCOMING BOOKINGS (approved, start in future)\n";
        $p .= $this->section($bk['upcoming'], $c['upcoming'], fn ($b) => $this->bookingLine($b, true));
        $p .= "\n### PENDING REQUESTS (waiting for tutor to accept/reject)\n";
        $p .= $this->section($bk['pending'], $c['pending'], fn ($b) => $this->bookingLine($b));
        $p .= "\n### AWAITING PAYMENT (approved but not paid; unpaid bookings expire after {$ctx['payment_window_hours']}h)\n";
        $p .= $this->section($bk['awaiting_payment'], count($bk['awaiting_payment']), fn ($b) => $this->bookingLine($b));
        $p .= "\n### PAST BOOKINGS (completed or ended) — booking history\n";
        $p .= $this->section($bk['past'], $c['past'], fn ($b) => $this->bookingLine($b));
        $p .= "\n### REJECTED BOOKINGS\n";
        $p .= $this->section($bk['rejected'], $c['rejected'], fn ($b) => $this->bookingLine($b));
        $p .= "\n### CANCELLED BOOKINGS\n";
        $p .= $this->section($bk['cancelled'], $c['cancelled'], fn ($b) => $this->bookingLine($b));

        // ── Payments ──
        $py = $ctx['payments'];
        $p .= "\n## PAYMENTS & TOTAL SPENDING\n";
        $p .= 'TOTAL SPENDING (sum of bookings with payment_status=paid): ' . $this->money($py['paid_bookings_total'])
            . " across {$py['paid_bookings_count']} paid booking(s)\n";
        $p .= 'Safepay payment records (status=paid, actual gateway currency): ' . $this->currencyMap($py['paid_by_currency']) . " in {$py['paid_count']} successful payment(s)"
            . ' | This month: ' . $this->currencyMap($py['this_month_paid'])
            . " | Failed/cancelled attempts: {$py['failed_count']} | Expired (unpaid) bookings: {$py['expired_count']}\n";
        $p .= 'Amount still due (approved, unpaid): ' . $this->money($py['due_total']) . " in {$py['due_count']} booking(s)\n";
        $p .= "Spending per tutor (paid bookings only):\n";
        $p .= $this->section($py['per_tutor'], count($py['per_tutor']), fn ($r) => "{$r['tutor']}: " . $this->money($r['amount']) . " ({$r['sessions']} session(s))");
        $p .= "Recent payment records:\n";
        $p .= $this->section($py['recent'], count($py['recent']), function ($r) {
            $s = "{$r['reference']} | booking #{$r['booking']} | {$r['currency']} " . rtrim(rtrim(number_format($r['amount'], 2, '.', ''), '0'), '.') . " | {$r['status']}";
            if ($r['paid_at']) {
                $s .= " | {$r['paid_at']}";
            }
            if ($r['reason']) {
                $s .= " | reason: {$r['reason']}";
            }
            return $s;
        });

        // ── Reviews ──
        $rv = $ctx['reviews'];
        $p .= "\n## MY REVIEWS (given by student)\n";
        $p .= "Total reviews given={$rv['count']}" . ($rv['avg'] !== null ? " | Average rating given={$rv['avg']}/5" : '') . "\n";
        $p .= $this->section($rv['list'], $rv['count'], fn ($r) => "Booking #{$r['booking']} | Tutor: {$r['tutor']} | {$r['rating']}/5" . ($r['text'] ? " | \"{$r['text']}\"" : '') . ($r['date'] ? " | {$r['date']}" : ''));
        $p .= "Completed sessions still waiting for a review:\n";
        $p .= $this->section($rv['awaiting'], count($rv['awaiting']), fn ($r) => "Booking #{$r['booking']} | Tutor: {$r['tutor']} | Topic: {$r['topic']}");

        // ── Complaints ──
        $cp = $ctx['complaints'];
        $p .= "\n## MY COMPLAINTS\n";
        $p .= "Total filed={$cp['total']} | Open={$cp['open']} | Closed(resolved/dismissed)={$cp['closed']} | Complaints filed against this student={$cp['against_me']} (details not shared)\n";
        $p .= $this->section($cp['list'], $cp['total'], function ($r) {
            $s = "{$r['no']} | {$r['category']} | Priority: {$r['priority']} | Subject: {$r['subject']} | Against: {$r['against']} | Booking #{$r['booking']} | Class: {$r['class_date']} | Status: {$r['status']} | Filed: {$r['filed_on']}";
            if ($r['resolution']) {
                $s .= " | Resolution: {$r['resolution']}";
            }
            if (!empty($r['updates'])) {
                $s .= ' | Latest updates: ' . implode(' / ', $r['updates']);
            }
            return $s;
        });

        // ── Quiz ──
        $qz = $ctx['quiz'];
        $p .= "\n## QUIZ HISTORY & ANALYSIS\n";
        if ($qz['count'] === 0) {
            $p .= "No quiz attempted yet (Quiz & Analysis in sidebar).\n";
        } else {
            $p .= "Attempts={$qz['count']} | Average score={$qz['avg']}% | Best score={$qz['best']}%\n";
            $p .= "Per subject (weakest first):\n";
            $p .= $this->section($qz['subjects'], count($qz['subjects']), fn ($s) => "{$s['subject']}: avg {$s['avg']}% (best {$s['best']}%, {$s['attempts']} attempt(s))");
            $p .= "Recent attempts:\n";
            $p .= $this->section($qz['recent'], $qz['count'], fn ($a) => "{$a['subject']}" . ($a['type'] ? " ({$a['type']})" : '') . ": {$a['score']}% ({$a['correct']}/{$a['total']} correct) on {$a['date']}" . (!empty($a['weak']) ? ' | weak: ' . implode(', ', $a['weak']) : ''));
            $p .= 'Overall WEAK TOPICS: ' . (empty($qz['weak_topics']) ? 'none detected' : implode(', ', $qz['weak_topics'])) . "\n";
            $p .= 'Tutors recommended after latest quiz: ' . (empty($qz['recommended_tutors']) ? 'none' : implode('; ', $qz['recommended_tutors'])) . "\n";
        }

        // ── Field recommendation ──
        $fd = $ctx['field'];
        $p .= "\n## AI FIELD-OF-STUDY RECOMMENDATION (Student > Field Recommendation)\n";
        if (empty($fd['available'])) {
            $p .= "Not available right now.\n";
        } elseif (empty($fd['has_result'])) {
            $p .= 'No result yet — profile data missing for: ' . (empty($fd['missing']) ? 'all signals' : implode(', ', $fd['missing']))
                . ". Student should fill My Profile (academic scores, interests, career goals, learning style) and take quizzes.\n";
        } else {
            $p .= "Confidence: {$fd['confidence']} (based on {$fd['signals']} of 5 signals)"
                . (empty($fd['missing']) ? '' : ' | missing signals: ' . implode(', ', $fd['missing'])) . "\n";
            foreach ($fd['fields'] as $f) {
                $p .= "- #{$f['rank']} {$f['field']} — {$f['match_pct']}% match";
                if (!empty($f['jobs'])) {
                    $p .= ' | careers: ' . implode(', ', $f['jobs']);
                }
                if (!empty($f['reasons'])) {
                    $p .= ' | why: ' . implode('; ', $f['reasons']);
                }
                if (!empty($f['tutors'])) {
                    $p .= ' | tutors: ' . implode(', ', $f['tutors']);
                }
                $p .= "\n";
            }
            if (!empty($fd['fields'][0]['explanation'])) {
                $p .= 'Top-field explanation: ' . $fd['fields'][0]['explanation'] . "\n";
            }
        }

        // ── Tutor recommendation ──
        $tr = $ctx['tutor_rec'];
        $p .= "\n## AI TUTOR RECOMMENDATION (Hybrid: " . round(($tr['weights']['content'] ?? 0.6) * 100) . '% content-based + '
            . round(($tr['weights']['collaborative'] ?? 0.4) * 100) . "% collaborative filtering)\n";
        if (empty($tr['available']) || empty($tr['list'])) {
            $p .= "No recommendations available right now.\n";
        } else {
            if (!empty($tr['subject_source'])) {
                $p .= "Subject chosen from: {$tr['subject_source']}" . (!empty($tr['weak_topics']) ? ' | quiz weak topics used: ' . implode(', ', $tr['weak_topics']) : '') . "\n";
            }
            foreach ($tr['list'] as $r) {
                $p .= "- #{$r['rank']} {$r['tutor']} ({$r['subject']}) — {$r['match']}% match (content {$r['content']}%, collaborative {$r['collab']}%)";
                $p .= ' | $' . $r['rate'] . '/hr';
                $p .= $r['reviews'] ? " | rating {$r['rating']}/5 ({$r['reviews']} reviews)" : ' | no reviews yet';
                if (!empty($r['reasons'])) {
                    $p .= ' | why: ' . implode('; ', $r['reasons']);
                }
                $p .= "\n";
            }
        }

        // ── Tutors directory ──
        $p .= "\n## TUTORS ON PLATFORM (approved)\n";
        if (empty($ctx['tutors'])) {
            $p .= "No tutor data available.\n";
        } else {
            foreach ($ctx['tutors'] as $t) {
                $p .= "- {$t['name']} | {$t['subject']}" . ($t['spec'] ? " ({$t['spec']})" : '')
                    . ($t['rate'] ? " | \${$t['rate']}/hr" : '')
                    . ($t['language'] ? " | {$t['language']}" : '')
                    . ($t['exp'] ? " | {$t['exp']} yrs exp" : '')
                    . ($t['rating'] !== null ? " | rating {$t['rating']}/5 ({$t['reviews']})" : ' | no reviews')
                    . ($t['time'] ? " | class time {$t['time']}" : '')
                    . ($t['booked'] ? ' | currently booked' : '')
                    . (!empty($t['topics']) ? ' | topics: ' . implode(', ', $t['topics']) : '') . "\n";
            }
        }

        return $p;
    }

    // ═════════════════════════════════════════════════════════════
    //  HELPERS
    // ═════════════════════════════════════════════════════════════

    private function cacheKey(int $userId): string
    {
        return "mentor_chat_ctx_v2_{$userId}";
    }

    private function safe(string $section, callable $fn, $default)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Log::warning("Chatbot context [{$section}] failed: " . $e->getMessage());
            return $default;
        }
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Review;
use App\Models\Student;
use App\Models\Tutor;
use App\Models\Userr;
use Carbon\Carbon;

/**
 * Tutor ka "My Students" tab.
 *
 * - Auth middleware NAHI hai: login check session('user_id') se controller ke andar hota hai
 *   (baqi tutor pages jaisa hi).
 * - Is tutor ki SAARI profiles ke students aate hain:
 *     * Current  = approved booking, end_date abhi nahi guzri (status completed nahi)
 *     * Past     = completed booking jis ki end_date guzar chuki
 *     * Rejected = rejected / cancelled booking (cancellation_reason ke saath)
 *     * Baqi (approved + end_date guzar gayi magar complete nahi hui, ya end_date se pehle
 *       complete) sirf "All" tab mein dikhti hain
 * - Har student ke saath booking detail, review, complaints aur graphs ka data.
 */
class TutorStudentController extends Controller
{
    public function index()
    {
        $tutorUserId = session('user_id');

        if (!$tutorUserId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }

        $user = Userr::find($tutorUserId);
        if (!$user || $user->role !== 'tutor') {
            return redirect()->route('login')->with('error', 'Invalid tutor access');
        }

        $today    = Carbon::today();
        $profiles = Tutor::where('user_id', $tutorUserId)->get()->keyBy('id');
        $profileIds = $profiles->keys()->all();

        // approved + completed + rejected + cancelled (requested = abhi pending, student nahi)
        $bookings = Booking::whereIn('tutor_id', $profileIds)
            ->whereIn('status', ['approved', 'completed', 'rejected', 'cancelled'])
            ->orderBy('start_date', 'desc')
            ->get();

        $bookingIds = $bookings->pluck('id')->all();

        $reviews = Review::whereIn('booking_id', $bookingIds)->get()->keyBy('booking_id');

        $complaints = Complaint::whereIn('booking_id', $bookingIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('booking_id');

        $studentUsers = Userr::whereIn('id', $bookings->pluck('student_id')->unique()->all())
            ->get()->keyBy('id');

        $studentProfiles = Student::whereIn('user_id', $studentUsers->keys()->all())
            ->get()->keyBy('user_id');

        /* ------------------------------------------------------------
         | Har student ke liye ek record (student_id se group)
         ------------------------------------------------------------ */
        $students = [];

        foreach ($bookings->groupBy('student_id') as $studentId => $studentBookings) {
            $u  = $studentUsers->get($studentId);
            if (!$u) {
                continue;
            }
            $sp = $studentProfiles->get($studentId);

            $bookingRows = [];
            $hasCurrent  = false;
            $hasPast     = false;
            $hasRejected = false;
            $ratings     = [];
            $complaintCount = 0;
            $totalPaid   = 0;

            foreach ($studentBookings as $b) {
                $ended = Carbon::parse($b->end_date)->lt($today);

                if ($b->status === 'rejected') {
                    $phase = 'rejected';
                } elseif ($b->status === 'cancelled') {
                    $phase = 'cancelled';
                } elseif ($b->status === 'approved' && !$ended) {
                    // Current: approved + end_date abhi nahi guzri
                    $phase = Carbon::parse($b->start_date)->gt($today) ? 'upcoming' : 'current';
                } elseif ($b->status === 'completed' && $ended) {
                    // Past: completed + end_date guzar chuki
                    $phase = 'past';
                } elseif ($b->status === 'approved') {
                    $phase = 'overdue';          // end_date guzar gayi par tutor ne complete nahi kiya
                } else {
                    $phase = 'completed_early';  // end_date se pehle complete ho gayi
                }

                if (in_array($phase, ['current', 'upcoming'], true))   { $hasCurrent = true; }
                if ($phase === 'past')                                  { $hasPast = true; }
                if (in_array($phase, ['rejected', 'cancelled'], true)) { $hasRejected = true; }

                $rev = $reviews->get($b->id);
                if ($rev) {
                    $ratings[] = (int) $rev->rating;
                }

                $bComplaints = $complaints->get($b->id, collect());
                $complaintCount += $bComplaints->count();

                if ($b->payment_status === Booking::PAY_PAID) {
                    $totalPaid += (float) $b->total_amount;
                }

                $profile = $profiles->get($b->tutor_id);

                $bookingRows[] = [
                    'id'              => $b->id,
                    'profile_id'      => $b->tutor_id,
                    'profile_name'    => $profile->profile_name ?? 'Profile',
                    'subject'         => $profile->subject_category ?? '',
                    'topic'           => $b->topic,
                    'message'         => $b->message,
                    'start_date'      => Carbon::parse($b->start_date)->format('d M Y'),
                    'end_date'        => Carbon::parse($b->end_date)->format('d M Y'),
                    'start_raw'       => Carbon::parse($b->start_date)->format('Y-m-d'),
                    'duration'        => $b->duration_display,
                    'total_days'      => $b->total_days,
                    'amount'          => (float) $b->total_amount,
                    'status'          => $b->status,
                    'phase'           => $phase,
                    'payment_status'  => $b->payment_status,
                    'cancellation_reason' => $b->cancellation_reason,
                    'cancelled_by'    => $b->status === 'rejected' ? 'tutor' : $b->cancelled_by,
                    'closed_at'       => $b->status === 'rejected'
                                            ? ($b->rejected_at ? Carbon::parse($b->rejected_at)->format('d M Y') : null)
                                            : ($b->cancelled_at ? Carbon::parse($b->cancelled_at)->format('d M Y') : null),
                    'review'          => $rev ? [
                        'rating'  => (int) $rev->rating,
                        'text'    => $rev->review,
                        'date'    => Carbon::parse($rev->created_at)->format('d M Y'),
                    ] : null,
                    'complaints'      => $bComplaints->map(fn ($c) => [
                        'id'      => $c->id,
                        'no'      => $c->complaint_no,
                        'subject' => $c->subject,
                        'category'=> $c->category,
                        'status'  => $c->status,
                        'by'      => $c->complainant_role,
                        'date'    => Carbon::parse($c->created_at)->format('d M Y'),
                        'url'     => route('complaints.show', $c->id),
                    ])->values()->all(),
                    'complaint_url'   => route('complaints.create', ['booking' => $b->id]),
                ];
            }

            $students[] = [
                'id'             => $u->id,
                'name'           => $u->name,
                'email'          => $u->email,
                'level'          => $sp && $sp->academic_level
                                        ? (Student::LEVELS[$sp->academic_level] ?? $sp->academic_level) : null,
                'goal'           => $sp && $sp->learning_goal
                                        ? (Student::GOALS[$sp->learning_goal] ?? $sp->learning_goal) : null,
                'status'         => $hasCurrent ? 'current' : 'other',
                'has_current'    => $hasCurrent,
                'has_past'       => $hasPast,
                'has_rejected'   => $hasRejected,
                'bookings_count' => count($bookingRows),
                'avg_rating'     => count($ratings) ? round(array_sum($ratings) / count($ratings), 1) : null,
                'complaints'     => $complaintCount,
                'total_paid'     => $totalPaid,
                'last_start'     => collect($bookingRows)->max('start_raw'),
                'bookings'       => $bookingRows,
            ];
        }

        // Current pehle, phir latest booking wale
        usort($students, function ($a, $b) {
            if ($a['has_current'] !== $b['has_current']) {
                return $a['has_current'] ? -1 : 1;
            }
            return strcmp($b['last_start'], $a['last_start']);
        });

        /* ------------------------------------------------------------
         | Stats + Graphs
         ------------------------------------------------------------ */
        $stats = [
            'total'      => count($students),
            'current'    => collect($students)->where('has_current', true)->count(),
            'past'       => collect($students)->where('has_past', true)->count(),
            'rejected'   => collect($students)->where('has_rejected', true)->count(),
            'complaints' => collect($students)->sum('complaints'),
        ];

        // 1) Har profile ke current / past students (unique students)
        $perProfile = [];
        foreach ($profiles as $pid => $p) {
            $pb = $bookings->where('tutor_id', $pid);
            $curStudents  = $pb->filter(fn ($b) => $b->status === 'approved'
                && Carbon::parse($b->end_date)->gte($today))->pluck('student_id')->unique();
            $pastStudents = $pb->filter(fn ($b) => $b->status === 'completed'
                && Carbon::parse($b->end_date)->lt($today))->pluck('student_id')->unique();
            $rejStudents  = $pb->whereIn('status', ['rejected', 'cancelled'])->pluck('student_id')->unique();

            $ratingsP = $reviews->filter(fn ($r) => (int) $r->tutor_id === (int) $pid)->pluck('rating');

            $perProfile[] = [
                'name'    => $p->profile_name,
                'current' => $curStudents->count(),
                'past'    => $pastStudents->count(),
                'rejected'=> $rejStudents->count(),
                'rating'  => $ratingsP->count() ? round($ratingsP->avg(), 2) : 0,
            ];
        }

        // 2) Naye students per month (last 6 months) - student ki pehli booking ke hisab se
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = Carbon::today()->startOfMonth()->subMonths($i);
            $months[$m->format('Y-m')] = ['label' => $m->format('M Y'), 'count' => 0];
        }
        foreach ($bookings->whereIn('status', ['approved', 'completed'])->groupBy('student_id') as $sb) {
            $first = Carbon::parse($sb->min('start_date'))->format('Y-m');
            if (isset($months[$first])) {
                $months[$first]['count']++;
            }
        }

        // 3) Top 5 students by amount
        $topStudents = collect($students)->sortByDesc('total_paid')->take(5)->values();

        $charts = [
            'perProfile'  => $perProfile,
            'monthly'     => [
                'labels' => collect($months)->pluck('label')->values(),
                'data'   => collect($months)->pluck('count')->values(),
            ],
            'status'      => [$stats['current'], $stats['past'], $stats['rejected']],
            'topStudents' => [
                'labels' => $topStudents->pluck('name')->values(),
                'data'   => $topStudents->pluck('total_paid')->values(),
            ],
        ];

        $userName = $user->name;

        return view('Tutor.my_students', compact(
            'user', 'userName', 'profiles', 'students', 'stats', 'charts'
        ));
    }
}
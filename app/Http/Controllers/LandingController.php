<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Tutor;
use App\Models\Userr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Landing page ka dynamic data (real stats, top tutors, subjects, reviews).
 * 5 minute cache hota hai taake har visitor par DB query na chale.
 * Har section alag try/catch mein hai: ek fail ho to page phir bhi khulta hai.
 */
class LandingController extends Controller
{
    public function index()
    {
        $data = Cache::remember('landing_page_data_v1', now()->addMinutes(5), fn () => $this->build());

        // Login ho to nav mein "Dashboard" dikhao (cache se bahar, har user ke liye alag)
        $role = session('role');
        $dashboard = match ($role) {
            'student' => route('student.login'),
            'tutor'   => route('tutor.login'),
            'admin'   => route('admin.login'),
            default   => null,
        };

        return view('landingPage', $data + [
            'dashboardUrl' => $dashboard,
            'userName'     => session('name'),
        ]);
    }

    private function build(): array
    {
        $tutorTable = (new Tutor)->getTable();
        $userTable  = (new Userr)->getTable();

        $stats = $this->safe(fn () => [
            'tutors'    => Tutor::where('status', 'approved')->count(),
            'students'  => Userr::where('role', 'student')->count(),
            'sessions'  => Booking::where('status', 'completed')->count(),
            'subjects'  => Tutor::where('status', 'approved')->distinct('subject_category')->count('subject_category'),
            'rating'    => round((float) Review::avg('rating'), 1),
            'reviews'   => Review::count(),
        ], ['tutors' => 0, 'students' => 0, 'sessions' => 0, 'subjects' => 0, 'rating' => 0, 'reviews' => 0]);

        $subjects = $this->safe(fn () => Tutor::where('status', 'approved')
            ->select('subject_category', DB::raw('COUNT(*) as total'))
            ->groupBy('subject_category')->orderByDesc('total')->limit(10)->get()
            ->map(fn ($r) => ['name' => $r->subject_category, 'total' => (int) $r->total])->all(), []);

        // Top-rated approved tutors
        $ratings = $this->safe(fn () => Review::select('tutor_id', DB::raw('AVG(rating) as avg_r'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('tutor_id')->get()->keyBy('tutor_id'), collect());

        $tutors = $this->safe(function () use ($ratings) {
            return Tutor::with('user')->where('status', 'approved')->get()
                ->map(function ($t) use ($ratings) {
                    $r = $ratings->get($t->id);
                    return [
                        'name'    => $t->user->name ?? $t->profile_name,
                        'profile' => $t->profile_name,
                        'subject' => $t->subject_category,
                        'spec'    => $t->specialization,
                        'rate'    => $t->hourly_rate,
                        'exp'     => $t->experience_years,
                        'lang'    => $t->language,
                        'photo'   => $t->profile_picture ? asset('storage/' . $t->profile_picture) : null,
                        'rating'  => $r ? round((float) $r->avg_r, 1) : null,
                        'reviews' => $r ? (int) $r->cnt : 0,
                    ];
                })
                ->sortByDesc(fn ($t) => [$t['rating'] ?? 0, $t['reviews'], $t['exp'] ?? 0])
                ->take(6)->values()->all();
        }, []);

        // Real student reviews (4-5 star, text wale)
        $reviews = $this->safe(fn () => DB::table('reviews')
            ->join($userTable, "{$userTable}.id", '=', 'reviews.student_id')
            ->join($tutorTable, "{$tutorTable}.id", '=', 'reviews.tutor_id')
            ->where('reviews.rating', '>=', 4)
            ->whereNotNull('reviews.review')->where('reviews.review', '!=', '')
            ->orderByDesc('reviews.created_at')->limit(3)
            ->get(["{$userTable}.name as student", "{$tutorTable}.profile_name as tutor", 'reviews.rating', 'reviews.review'])
            ->map(fn ($r) => [
                'student' => $r->student, 'tutor' => $r->tutor,
                'rating'  => (int) $r->rating, 'text' => mb_strimwidth(trim($r->review), 0, 190, '…'),
            ])->all(), []);

        $price = $this->safe(fn () => [
            'min' => (float) Tutor::where('status', 'approved')->where('hourly_rate', '>', 0)->min('hourly_rate'),
            'max' => (float) Tutor::where('status', 'approved')->max('hourly_rate'),
        ], ['min' => 0, 'max' => 0]);

        return compact('stats', 'subjects', 'tutors', 'reviews', 'price');
    }

    private function safe(callable $fn, $default)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Log::warning('Landing data failed: ' . $e->getMessage());
            return $default;
        }
    }
}
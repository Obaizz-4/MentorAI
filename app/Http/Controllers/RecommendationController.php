<?php

namespace App\Http\Controllers;

use App\Models\Userr;
use App\Services\TutorRecommendationService;
use Illuminate\Http\Request;

/**
 * Student ke liye "AI Tutor Recommendations" page + JSON API.
 * Login check isi project ke baqi controllers ki tarah session('user_id') se hota hai.
 */
class RecommendationController extends Controller
{
    protected TutorRecommendationService $recommender;

    public function __construct(TutorRecommendationService $recommender)
    {
        $this->recommender = $recommender;
    }

    private function currentStudent(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && $user->role === 'student') ? $user : null;
    }

    /** GET /student/recommendations */
    public function index(Request $request)
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        $prefs = [
            'subject'  => (string) $request->query('subject', ''),
            'budget'   => $request->query('budget'),
            'language' => (string) $request->query('language', ''),
        ];

        $result = $this->recommender->recommend($user->id, $prefs);

        // Dropdown mein SIRF yeh fixed subjects (Tutor form + Quiz wali wohi 10) - config se
        $subjects = collect(config('recommendation.subjects', []));

        $languages = ['English', 'Urdu', 'Hindi', 'Arabic'];

        return view('Student.recommendations', [
            'user'      => $user,
            'tutors'    => $result['tutors'],
            'meta'      => $result['meta'],
            'subjects'  => $subjects,
            'languages' => $languages,
            'prefs'     => $prefs,
        ]);
    }

    /** GET /student/recommendations/data  (JSON - chatbot ya kisi aur page ke liye) */
    public function data(Request $request)
    {
        $user = $this->currentStudent();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $result = $this->recommender->recommend($user->id, [
            'subject'  => (string) $request->query('subject', ''),
            'budget'   => $request->query('budget'),
            'language' => (string) $request->query('language', ''),
        ], (int) $request->query('limit', 10));

        $payload = array_map(function ($r) {
            $t = $r['tutor'];
            return [
                'rank'          => $r['rank'],
                'tutor_id'      => $t->id,
                'name'          => $t->user->name ?? $t->profile_name,
                'profile_name'  => $t->profile_name,
                'subject'       => $t->subject_category,
                'hourly_rate'   => (float) $t->hourly_rate,
                'match_pct'     => $r['match_pct'],
                'content_score' => $r['content_score'],
                'collab_score'  => $r['collab_score'],
                'collab_source' => $r['collab_source'],
                'reasons'       => array_column($r['reasons'], 'text'),
            ];
        }, $result['tutors']);

        return response()->json(['success' => true, 'meta' => $result['meta'], 'tutors' => $payload]);
    }
}
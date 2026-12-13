<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Userr;
use App\Services\FieldRecommendationService;

/**
 * Student ke liye "AI Field Recommendation" page + JSON API.
 * Login check isi project ke baqi controllers ki tarah session('user_id') se hota hai.
 */
class FieldRecommendationController extends Controller
{
    protected FieldRecommendationService $recommender;

    public function __construct(FieldRecommendationService $recommender)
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

    /** GET /student/field-recommendation */
    public function index()
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        $profile = Student::firstOrNew(['user_id' => $user->id]);

        $result = $this->recommender->recommend($user->id);
        $result = $this->recommender->withTutors($result, $user->id);

        return view('Student.field-recommendation', [
            'user'      => $user,
            'profile'   => $profile,
            'fields'    => $result['fields'],
            'top'       => $result['top'],
            'meta'      => $result['meta'],
            'cfg'       => config('field_recommendation'),
            'subjects'  => collect(config('recommendation.subjects', []))->values(),
        ]);
    }

    /** GET /student/field-recommendation/data  (JSON - chatbot ya kisi aur page ke liye) */
    public function data()
    {
        $user = $this->currentStudent();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $result = $this->recommender->recommend($user->id);
        $result = $this->recommender->withTutors($result, $user->id);

        $fields = array_map(function ($r) {
            return [
                'rank'        => $r['rank'],
                'field'       => $r['field'],
                'match_pct'   => $r['match_pct'],
                'explanation' => $r['explanation'],
                'reasons'     => array_column($r['reasons'], 'text'),
                'tutors'      => array_map(function ($t) {
                    $m = $t['tutor'];
                    return [
                        'tutor_id'    => $m->id,
                        'name'        => $m->user->name ?? $m->profile_name,
                        'profile'     => $m->profile_name,
                        'hourly_rate' => (float) $m->hourly_rate,
                        'match_pct'   => $t['match_pct'],
                    ];
                }, $r['tutors']),
            ];
        }, $result['fields']);

        return response()->json([
            'success'       => true,
            'confidence'    => $result['meta']['confidence'],
            'signals_count' => $result['meta']['signals_count'],
            'fields'        => $fields,
        ]);
    }

    /**
     * POST /student/field-recommendation/explain  (AJAX)
     * Page load ke baad top field ki explanation ko AI (Gemini/Groq) se natural banata hai.
     * Fail ho to success=false => page rule-based text hi dikhata rehta hai.
     */
    public function explain()
    {
        $user = $this->currentStudent();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $result = $this->recommender->recommend($user->id);
        if ($result['top'] === null) {
            return response()->json(['success' => false]);
        }

        $text = $this->recommender->llmExplanation($result['top'], array_slice($result['fields'], 1, 2));

        return response()->json($text
            ? ['success' => true, 'text' => $text]
            : ['success' => false]);
    }
}
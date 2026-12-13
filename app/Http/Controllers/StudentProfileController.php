<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Userr;
use Illuminate\Http\Request;

class StudentProfileController extends Controller
{
    private function currentStudent(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && $user->role === 'student') ? $user : null;
    }

    /** GET /student/profile */
    public function show()
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        $profile = Student::firstOrNew(['user_id' => $user->id]);

        // Suggestion chips: wohi fixed 10 subjects (Tutor form + Quiz + Recommendation page). Apne subjects "custom" box mein.
        $subjectOptions = collect(config('recommendation.subjects', []))
            ->filter()->map(fn($s) => trim($s))->unique()->values();

        return view('Student.profile', [
            'user'           => $user,
            'profile'        => $profile,
            'subjectOptions' => $subjectOptions,
            'levels'         => Student::LEVELS,
            'goals'          => Student::GOALS,
            'languages'      => ['English', 'Urdu', 'Hindi', 'Arabic'],
        ]);
    }

    /** POST /student/profile */
    public function update(Request $request)
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        $data = $request->validate([
            'academic_level'     => 'nullable|in:' . implode(',', array_keys(Student::LEVELS)),
            'learning_goal'      => 'nullable|in:' . implode(',', array_keys(Student::GOALS)),
            'goal_details'       => 'nullable|string|max:500',
            'interests'          => 'nullable|array|max:10',
            'interests.*'        => 'string|max:60',
            'custom_interests'   => 'nullable|string|max:200',
            'preferred_language' => 'nullable|in:English,Urdu,Hindi,Arabic',
            'budget_max'         => 'nullable|numeric|min:0|max:10000',
            // AI Field Recommendation data
            'academic_scores'    => 'nullable|array',
            'academic_scores.*'  => 'nullable|numeric|min:0|max:100',
            'learning_style'     => 'nullable|in:' . implode(',', array_keys(config('field_recommendation.learning_styles'))),
            'career_goals'       => 'nullable|array|max:3',
            'career_goals.*'     => 'in:' . implode(',', array_keys(config('field_recommendation.career_goals'))),
            'career_details'     => 'nullable|string|max:300',
        ], [
            'academic_scores.*.numeric' => 'Marks must be a number between 0 and 100.',
            'academic_scores.*.min'     => 'Marks must be between 0 and 100.',
            'academic_scores.*.max'     => 'Marks must be between 0 and 100.',
            'career_goals.max'          => 'Please choose at most 3 career goals.',
        ]);

        // Marks: sirf bhare hue + sirf allowed subjects
        $allowedSubjects = array_keys(config('field_recommendation.academic_subjects'));
        $scores = [];
        foreach (($data['academic_scores'] ?? []) as $subject => $v) {
            if (in_array($subject, $allowedSubjects, true) && $v !== null && $v !== '') {
                $scores[$subject] = round((float) $v, 1);
            }
        }

        // chips + comma-separated custom interests ko merge karo
        $interests = $data['interests'] ?? [];
        if (!empty($data['custom_interests'])) {
            foreach (explode(',', $data['custom_interests']) as $c) {
                $c = trim($c);
                if ($c !== '') {
                    $interests[] = $c;
                }
            }
        }
        $interests = array_values(array_unique(array_slice($interests, 0, 10)));

        Student::updateOrCreate(
            ['user_id' => $user->id],
            [
                'academic_level'     => $data['academic_level'] ?? null,
                'learning_goal'      => $data['learning_goal'] ?? null,
                'goal_details'       => $data['goal_details'] ?? null,
                'interests'          => $interests,
                'preferred_language' => $data['preferred_language'] ?? null,
                'budget_max'         => $data['budget_max'] ?? null,
                'academic_scores'    => $scores ?: null,
                'learning_style'     => $data['learning_style'] ?? null,
                'career_goals'       => $data['career_goals'] ?? null,
                'career_details'     => $data['career_details'] ?? null,
            ]
        );

        return redirect()->route('student.profile')->with('success', 'Profile saved! Your AI tutor and field recommendations will now use it.');
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\QuizQuestion;
use App\Models\QuizAttempt;
use App\Models\Tutor;
use App\Models\Userr;
use App\Services\GeminiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuizController extends Controller
{
    protected $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    private function currentUserId()
    {
        return session('user_id') ?? auth()->id();
    }

    private function currentUser()
    {
        $id = $this->currentUserId();
        return $id ? Userr::find($id) : null;
    }

    /**
     * Show quiz dashboard page
     */
    public function index()
    {
        $user = $this->currentUser();
        if (!$user) {
            return redirect()->route('student.login')->with('error', 'Please login first');
        }

        // Get previous quiz attempts
        $attempts = QuizAttempt::where('student_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        // Get performance trend for chart
        $trend = QuizAttempt::getPerformanceTrend($user->id, 10);
        $chartLabels = $trend->pluck('created_at')->map(fn($d) => $d->format('d M'))->toArray();
        $chartData = $trend->pluck('score_percentage')->toArray();

        // Subject-wise performance
        $subjectPerformance = QuizAttempt::getSubjectWisePerformance($user->id);

        // Get available subjects
        $subjects = QuizQuestion::getSubjects();

        return view('quiz', compact(
            'user',
            'attempts',
            'chartLabels',
            'chartData',
            'subjectPerformance',
            'subjects'
        ));
    }

    /**
     * Start a new quiz
     */
    public function start(Request $request)
    {
        $request->validate([
            'subject' => 'required|string',
            'time_limit' => 'nullable|integer|min:1|max:120',
            'question_count' => 'nullable|integer|min:5|max:100',
        ]);

        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login first']);
        }

        $subject = $request->subject;
        $timeLimit = $request->time_limit ?? 10;
        $questionCount = $request->question_count ?? 20;
        $quizType = $request->quiz_type ?? 'practice';

        // ✅ Handle "all" subject for grand quiz (mixed from all subjects)
        if ($subject === 'all') {
            $questions = $this->getMixedQuestions($questionCount);
            $subjectLabel = 'All Subjects (Mixed)';
        } else {
            $questions = QuizQuestion::getRandomQuestions($subject, $questionCount);
            $subjectLabel = $subject;
        }

        if ($questions->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No questions available']);
        }

        // Prepare questions for client (without correct answer)
        $questionsData = $questions->map(function ($q) {
            return [
                'id' => $q->id,
                'question' => $q->question,
                'options' => [
                    'a' => $q->option_a,
                    'b' => $q->option_b,
                    'c' => $q->option_c,
                    'd' => $q->option_d,
                ],
                'topic' => $q->topic,
                'subject' => $q->subject, // ✅ Show subject for mixed quiz
            ];
        });

        // Store quiz session data
        session([
            'quiz_data' => [
                'subject' => $subjectLabel,
                'subject_key' => $subject, // keep original for tutor matching
                'time_limit' => $timeLimit,
                'question_count' => $questions->count(),
                'questions' => $questions->pluck('id')->toArray(),
                'correct_answers' => $questions->pluck('correct_answer', 'id')->toArray(),
                'started_at' => now()->toISOString(),
                'quiz_type' => $quizType,
            ]
        ]);

        return response()->json([
            'success' => true,
            'quiz' => [
                'subject' => $subjectLabel,
                'time_limit' => $timeLimit,
                'total_questions' => $questions->count(),
                'questions' => $questionsData,
                'started_at' => now()->toISOString(),
                'is_mixed' => $subject === 'all',
            ]
        ]);
    }

    /**
     * Get mixed questions from all subjects
     */
    private function getMixedQuestions(int $count)
    {
        $subjects = QuizQuestion::getSubjects();
        $perSubject = max(2, ceil($count / count($subjects)));

        $allQuestions = collect();
        foreach ($subjects as $subject) {
            $subjectQuestions = QuizQuestion::where('subject', $subject)
                ->inRandomOrder()
                ->limit($perSubject)
                ->get();
            $allQuestions = $allQuestions->merge($subjectQuestions);
        }

        // Shuffle and limit
        return $allQuestions->shuffle()->take($count);
    }

    /**
     * Submit quiz answers
     */
    public function submit(Request $request)
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login first']);
        }

        $quizData = session('quiz_data');
        if (!$quizData) {
            return response()->json(['success' => false, 'message' => 'No active quiz found']);
        }

        $answers = $request->input('answers', []);
        $timeTaken = $request->input('time_taken', 0);

        $questions = QuizQuestion::whereIn('id', $quizData['questions'])->get();

        $correct = 0;
        $wrong = 0;
        $unanswered = 0;
        $wrongQuestionIds = [];
        $questionResults = [];

        // ✅ Track subject-wise performance (for grand/mixed quiz)
        $subjectStats = [];

        foreach ($questions as $q) {
            $userAnswer = $answers[$q->id] ?? null;
            $isCorrect = $userAnswer === $q->correct_answer;

            if (!$userAnswer) {
                $unanswered++;
            } elseif ($isCorrect) {
                $correct++;
            } else {
                $wrong++;
                $wrongQuestionIds[] = $q->id;
            }

            $questionResults[] = [
                'id'             => $q->id,
                'question'       => $q->question,
                'topic'          => $q->topic,
                'subject'        => $q->subject,
                'user_answer'    => $userAnswer,
                'correct_answer' => $q->correct_answer,
                'is_correct'     => $isCorrect,
                'explanation'    => $q->explanation,
            ];

            // Subject-wise stats
            $subj = $q->subject;
            if (!isset($subjectStats[$subj])) {
                $subjectStats[$subj] = ['correct' => 0, 'wrong' => 0, 'total' => 0];
            }
            $subjectStats[$subj]['total']++;
            if ($isCorrect) {
                $subjectStats[$subj]['correct']++;
            } elseif ($userAnswer) {
                $subjectStats[$subj]['wrong']++;
            }
        }

        $total = $questions->count();
        $scorePercentage = $total > 0 ? round(($correct / $total) * 100, 2) : 0;

        // Get weak topics
        $weakTopics = QuizQuestion::getWeakTopics($quizData['subject_key'] === 'all' ? '' : $quizData['subject_key'], $wrongQuestionIds);

        // ✅ For mixed quiz, get weak topics from ALL subjects
        if ($quizData['subject_key'] === 'all') {
            $weakTopics = QuizQuestion::whereIn('id', $wrongQuestionIds)
                ->select('topic')
                ->distinct()
                ->pluck('topic')
                ->toArray();
        }

        // ✅ Build subject performance summary
        $subjectPerformance = [];
        foreach ($subjectStats as $subj => $stats) {
            $subjectPerformance[] = [
                'subject' => $subj,
                'correct' => $stats['correct'],
                'wrong' => $stats['wrong'],
                'total' => $stats['total'],
                'score_percentage' => $stats['total'] > 0 ? round(($stats['correct'] / $stats['total']) * 100, 1) : 0,
            ];
        }
        // Sort by score descending
        usort($subjectPerformance, fn($a, $b) => $b['score_percentage'] <=> $a['score_percentage']);

        // ✅ AI-POWERED ANALYSIS
        $analysis = $this->analyzeWithAI(
            $quizData['subject_key'],
            $scorePercentage,
            $weakTopics,
            $correct,
            $wrong,
            $unanswered,
            $total,
            $questionResults,
            $subjectPerformance,
            $quizData['quiz_type'] ?? 'practice'
        );

        // ✅ SMART TUTOR RECOMMENDATION
        if ($quizData['subject_key'] === 'all') {
            // For mixed quiz, recommend tutors for weak subjects
            $recommendedTutors = $this->getRecommendedTutorsForMixed($subjectPerformance);
        } else {
            $recommendedTutors = $this->getRecommendedTutors($quizData['subject_key']);
        }

        // Save attempt
        $attempt = QuizAttempt::create([
            'student_id'            => $user->id,
            'subject'               => $quizData['subject'],
            'quiz_type'             => $quizData['quiz_type'] ?? 'practice',
            'total_questions'       => $total,
            'correct_answers'       => $correct,
            'wrong_answers'         => $wrong,
            'unanswered'            => $unanswered,
            'score_percentage'      => $scorePercentage,
            'time_limit_minutes'    => $quizData['time_limit'],
            'time_taken_seconds'    => $timeTaken,
            'questions_data'        => $questionResults,
            'weak_topics'           => $weakTopics,
            'recommended_tutor_ids' => $recommendedTutors['tutors']->pluck('id')->toArray(),
            'status'                => 'completed',
        ]);

        session()->forget('quiz_data');

        return response()->json([
            'success' => true,
            'result'  => [
                'attempt_id'          => $attempt->id,
                'score_percentage'    => $scorePercentage,
                'correct'             => $correct,
                'wrong'               => $wrong,
                'unanswered'          => $unanswered,
                'total'               => $total,
                'time_taken'          => $timeTaken,
                'weak_topics'         => $weakTopics,
                'analysis'            => $analysis,
                'subject_performance' => $subjectPerformance, // ✅ NEW
                'is_mixed'            => $quizData['subject_key'] === 'all', // ✅ NEW
                'recommended_tutors'  => $recommendedTutors['tutors'],
                'tutor_message'       => $recommendedTutors['message'],
                'has_tutors'          => $recommendedTutors['has_tutors'],
                'question_results'    => $questionResults,
            ]
        ]);
    }

    /**
     * Get quiz history with details
     */
    public function history()
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login first']);
        }

        $attempts = QuizAttempt::where('student_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'attempts' => $attempts,
        ]);
    }

    /**
     * Get chart data for performance
     */
    public function chartData()
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false]);
        }

        $trend = QuizAttempt::getPerformanceTrend($user->id, 10);
        $subjectPerformance = QuizAttempt::getSubjectWisePerformance($user->id);

        return response()->json([
            'success' => true,
            'trend' => [
                'labels' => $trend->pluck('created_at')->map(fn($d) => $d->format('d M'))->toArray(),
                'data' => $trend->pluck('score_percentage')->toArray(),
            ],
            'subjects' => [
                'labels' => $subjectPerformance->pluck('subject')->toArray(),
                'data' => $subjectPerformance->pluck('avg_score')->toArray(),
                'attempts' => $subjectPerformance->pluck('attempts')->toArray(),
            ],
        ]);
    }

    /**
     * Get all subjects
     */
    public function getSubjects()
    {
        $subjects = QuizQuestion::getSubjects();
        return response()->json(['success' => true, 'subjects' => $subjects]);
    }

    /**
     * Clear quiz history
     */
    public function clearHistory()
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false]);
        }

        QuizAttempt::where('student_id', $user->id)->delete();

        return response()->json(['success' => true, 'message' => 'Quiz history cleared']);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ AI-POWERED QUIZ ANALYSIS
    // ═══════════════════════════════════════════════════════════

    private function analyzeWithAI(
        string $subject,
        float $scorePercentage,
        array $weakTopics,
        int $correct,
        int $wrong,
        int $unanswered,
        int $total,
        array $questionResults,
        array $subjectPerformance = [],
        string $quizType = 'practice'
    ): array {
        $level = $scorePercentage >= 80 ? 'excellent'
               : ($scorePercentage >= 60 ? 'good'
               : ($scorePercentage >= 40 ? 'average' : 'poor'));

        $isMixed = $subject === 'all';
        $ruleBasedFallback = $this->getRuleBasedAnalysis($level, $subject, $scorePercentage, $weakTopics, $isMixed, $subjectPerformance);

        // Try AI
        try {
            $weakTopicsStr = empty($weakTopics) ? 'none' : implode(', ', $weakTopics);

            // Wrong questions sample
            $wrongSamples = collect($questionResults)
                ->where('is_correct', false)
                ->whereNotNull('user_answer')
                ->take(8)
                ->map(fn($q) => "- [{$q['subject']}] Topic: {$q['topic']} | Q: " . substr($q['question'], 0, 80))
                ->implode("\n");

            if (empty($wrongSamples)) {
                $wrongSamples = "No wrong answers.";
            }

            // Subject performance summary
            $subjectSummary = '';
            if ($isMixed && !empty($subjectPerformance)) {
                $subjectSummary = "\nSUBJECT-WISE PERFORMANCE (this quiz):\n";
                foreach ($subjectPerformance as $sp) {
                    $subjectSummary .= "- {$sp['subject']}: {$sp['correct']}/{$sp['total']} correct ({$sp['score_percentage']}%)\n";
                }
            }

            $systemPrompt = "You are an expert educational AI tutor on the MentorAI platform. "
                . "You analyze a student's quiz performance and provide SHORT, SPECIFIC, and ENCOURAGING feedback. "
                . "For grand/mixed quizzes, you MUST identify which subject(s) the student is WEAK in and which they are STRONG in. "
                . "You MUST respond ONLY with valid JSON, no markdown, no extra text. "
                . "Keep total response under 150 words. Be warm but honest.";

            $quizTypeText = $isMixed ? "Grand Quiz (Mixed Subjects)" : "Practice Quiz";
            $subjectText = $isMixed ? "Mixed (All Subjects)" : $subject;

            $userPrompt = "Student just completed a {$quizTypeText}.\n\n"
                . "QUIZ DETAILS:\n"
                . "- Subject: {$subjectText}\n"
                . "- Score: {$scorePercentage}% ({$correct}/{$total} correct)\n"
                . "- Wrong: {$wrong}, Unanswered: {$unanswered}\n"
                . "- Weak Topics: {$weakTopicsStr}\n"
                . $subjectSummary . "\n"
                . "WRONG QUESTIONS SAMPLE:\n{$wrongSamples}\n\n"
                . "Respond in EXACTLY this JSON format (no markdown):\n"
                . "{\n"
                . "  \"level\": \"excellent|good|average|poor\",\n"
                . "  \"message\": \"2-3 sentences. For grand quiz: mention specific strong AND weak subjects by name.\",\n"
                . "  \"suggestions\": [\n"
                . "    \"Specific actionable suggestion mentioning subject/topic name\",\n"
                . "    \"Specific actionable suggestion 2\",\n"
                . "    \"Specific actionable suggestion 3\"\n"
                . "  ],\n"
                . "  \"best_subject\": \"(only for grand quiz) the strongest subject name\",\n"
                . "  \"weakest_subject\": \"(only for grand quiz) the weakest subject name\"\n"
                . "}\n\n"
                . "Rules:\n"
                . "- Level MUST match score\n"
                . "- Message MUST mention actual weak subjects if grand quiz\n"
                . "- Suggestions must be SPECIFIC to the topics\n"
                . "- Keep message under 45 words, each suggestion under 20 words";

            $aiResponse = $this->gemini->generate($userPrompt, $systemPrompt);

            if ($aiResponse && strlen(trim($aiResponse)) > 10) {
                $clean = preg_replace('/```json\s*|\s*```/', '', trim($aiResponse));
                $parsed = json_decode($clean, true);

                if (json_last_error() === JSON_ERROR_NONE
                    && isset($parsed['message'])
                    && !empty($parsed['suggestions'])
                    && is_array($parsed['suggestions'])
                ) {
                    Log::info("Quiz AI analysis success for {$subject}");
                    return [
                        'level'            => $parsed['level'] ?? $level,
                        'message'          => $parsed['message'],
                        'suggestions'      => array_slice($parsed['suggestions'], 0, 4),
                        'best_subject'     => $parsed['best_subject'] ?? null,
                        'weakest_subject'  => $parsed['weakest_subject'] ?? null,
                        'ai_used'          => true,
                    ];
                }
            }

            Log::warning("Quiz AI returned invalid JSON: " . substr($aiResponse ?? 'null', 0, 200));

        } catch (\Throwable $e) {
            Log::error('Quiz AI analysis failed: ' . $e->getMessage());
        }

        return $ruleBasedFallback;
    }

    private function getRuleBasedAnalysis(string $level, string $subject, float $score, array $weakTopics, bool $isMixed = false, array $subjectPerformance = []): array
    {
        $weakStr = !empty($weakTopics) ? implode(', ', array_slice($weakTopics, 0, 4)) : '';

        // ✅ For mixed quiz, build smart message
        if ($isMixed && !empty($subjectPerformance)) {
            $best = $subjectPerformance[0] ?? null;
            $worst = end($subjectPerformance) ?: null;

            $bestStr = $best ? "**{$best['subject']}** ({$best['score_percentage']}%)" : '';
            $worstStr = $worst ? "**{$worst['subject']}** ({$worst['score_percentage']}%)" : '';

            $messages = [
                'excellent' => "Excellent grand quiz performance! Overall: {$score}%. Your strongest subject is {$bestStr}. Keep it up!",
                'good'      => "Good grand quiz performance! Overall: {$score}%. Strong in {$bestStr}, but focus on improving {$worstStr}.",
                'average'   => "Average grand quiz performance. Overall: {$score}%. Best: {$bestStr}. Weakest: {$worstStr}. Focus on the weak subjects.",
                'poor'      => "Grand quiz score needs improvement ({$score}%). Weakest subject: {$worstStr}. Consider getting a tutor for that subject.",
            ];

            return [
                'level'       => $level,
                'message'     => $messages[$level],
                'suggestions' => $worst ? [
                    "Focus on {$worst['subject']} - it's your weakest area",
                    "Review fundamental concepts of {$worst['subject']}",
                    "Consider booking a tutor for {$worst['subject']}",
                    "Practice {$worst['subject']} questions daily",
                ] : [
                    "Review all subjects to identify weak areas",
                    "Practice more questions from every subject",
                    "Focus on topics with most wrong answers",
                ],
                'best_subject'    => $best['subject'] ?? null,
                'weakest_subject' => $worst['subject'] ?? null,
                'ai_used'         => false,
            ];
        }

        // Regular single-subject rule-based
        $data = [
            'excellent' => [
                'message' => "Outstanding performance in {$subject}! Score: {$score}%. You have mastered the fundamentals.",
                'suggestions' => [
                    "Practice advanced-level questions to sharpen your skills further",
                    "Try timed challenges to improve your speed and accuracy",
                    "Explore real-world projects related to {$subject}",
                ],
            ],
            'good' => [
                'message' => "Good job in {$subject}! Score: {$score}%." . ($weakStr ? " Focus on: {$weakStr}." : ""),
                'suggestions' => $weakTopics ? [
                    "Review core concepts of: " . implode(', ', array_slice($weakTopics, 0, 3)),
                    "Practice 20 more questions specifically from weak topics",
                    "Read detailed explanations for every wrong answer",
                ] : [
                    "Keep practicing to push your score above 80%",
                    "Focus on edge cases and tricky questions",
                    "Review topics where you took longer to answer",
                ],
            ],
            'average' => [
                'message' => "Average performance in {$subject}. Score: {$score}%." . ($weakStr ? " Weak areas: {$weakStr}." : ""),
                'suggestions' => $weakTopics ? [
                    "Rebuild fundamentals of: " . implode(', ', array_slice($weakTopics, 0, 3)),
                    "Watch tutorial videos for weak topics before retrying",
                    "Consider booking a tutor for personalized guidance",
                ] : [
                    "Review the basic concepts of {$subject} thoroughly",
                    "Solve easier questions first to build confidence",
                    "Practice daily to see consistent improvement",
                ],
            ],
            'poor' => [
                'message' => "Your score in {$subject} needs significant improvement ({$score}%)." . ($weakStr ? " Major gaps: {$weakStr}." : "") . " Don't give up!",
                'suggestions' => $weakTopics ? [
                    "Start from basics of: " . implode(', ', array_slice($weakTopics, 0, 3)),
                    "Get a tutor for structured learning and regular practice",
                    "Retake the quiz after studying to measure progress",
                ] : [
                    "Start with the fundamentals of {$subject} from scratch",
                    "Get a tutor for personalized step-by-step guidance",
                    "Practice daily and retake this quiz weekly",
                ],
            ],
        ];

        return [
            'level'           => $level,
            'message'         => $data[$level]['message'],
            'suggestions'     => $data[$level]['suggestions'],
            'best_subject'    => null,
            'weakest_subject' => null,
            'ai_used'         => false,
        ];
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ TUTOR RECOMMENDATION
    // ═══════════════════════════════════════════════════════════

    /**
     * For mixed quiz: recommend tutors for weakest subjects
     */
    private function getRecommendedTutorsForMixed(array $subjectPerformance): array
    {
        if (empty($subjectPerformance)) {
            return $this->getRecommendedTutors('');
        }

        // Get bottom 3 weakest subjects (score < 80)
        $weakSubjects = collect($subjectPerformance)
            ->filter(fn($sp) => $sp['score_percentage'] < 80)
            ->sortBy('score_percentage')
            ->take(3);

        // If all subjects are strong, take top 2 (for advanced)
        if ($weakSubjects->isEmpty()) {
            $weakSubjects = collect($subjectPerformance)->take(2);
        }

        $allTutors = collect();
        $messages = [];
        $hasAnyTutors = false;

        foreach ($weakSubjects as $sp) {
            $result = $this->getRecommendedTutors($sp['subject']);

            if ($result['has_tutors'] && $result['tutors']->isNotEmpty()) {
                $hasAnyTutors = true;
                foreach ($result['tutors']->take(3) as $tutor) {
                    $tutorArr = is_array($tutor) ? $tutor : (array) $tutor;
                    $tutorArr['matched_subject'] = $sp['subject'];
                    $allTutors->push($tutorArr);
                }
                $messages[] = "**{$sp['subject']}** ({$sp['score_percentage']}%): " . $result['tutors']->count() . " tutor(s) available";
            } else {
                $messages[] = "**{$sp['subject']}** ({$sp['score_percentage']}%): No tutors available — we'll notify you";
            }
        }

        // Remove duplicates (same tutor for multiple subjects)
        $allTutors = $allTutors->unique('id')->values()->take(6);

        if ($allTutors->isEmpty()) {
            $message = "Based on your grand quiz, these subjects need attention:\n" . implode("\n", $messages)
                     . "\n\nWe'll notify you as soon as tutors become available.";
        } else {
            $message = "Based on your grand quiz, here are tutors for your weak subjects:\n" . implode("\n", $messages);
        }

        return [
            'tutors'     => collect($allTutors),
            'message'    => $message,
            'has_tutors' => $hasAnyTutors,
        ];
    }

    /**
     * Get recommended tutors for a subject
     */
    private function getRecommendedTutors(string $subject): array
    {
        try {
            if (empty($subject)) {
                return [
                    'tutors'     => collect(),
                    'message'    => "No specific subject to match tutors.",
                    'has_tutors' => false,
                ];
            }

            $subjectKeywords = $this->extractSubjectKeywords($subject);

            Log::info("Quiz tutor search for subject: {$subject} | Keywords: " . implode(', ', $subjectKeywords));

            $query = Tutor::where('status', 'approved')
                ->with('user')
                ->where(function ($q) use ($subject, $subjectKeywords) {
                    $q->where('subject_category', 'LIKE', "%{$subject}%");

                    foreach ($subjectKeywords as $kw) {
                        $q->orWhere('subject_category', 'LIKE', "%{$kw}%");
                    }

                    $q->orWhere('profile_name', 'LIKE', "%{$subject}%");
                    foreach ($subjectKeywords as $kw) {
                        $q->orWhere('profile_name', 'LIKE', "%{$kw}%");
                    }

                    $q->orWhere('specialization', 'LIKE', "%{$subject}%");
                })
                ->get();

            Log::info("Quiz tutor search found: {$query->count()} tutors for {$subject}");

            $availableTutors = collect();
            $bookedTutors = collect();

            foreach ($query as $tutor) {
                $isBooked = $tutor->is_booked === 'yes';
                $isAvailableNow = $tutor->isAvailable();

                $avgRating = round($tutor->reviews()->avg('rating') ?? 0, 1);
                $reviewCount = $tutor->reviews()->count();

                $bookedUntil = null;
                if ($isBooked) {
                    $lastBooking = DB::table('bookings')
                        ->where('tutor_id', $tutor->id)
                        ->where('status', 'approved')
                        ->where('end_date', '>=', now())
                        ->orderBy('end_date', 'desc')
                        ->first();
                    $bookedUntil = $lastBooking ? $lastBooking->end_date : null;
                }

                $tutorData = [
                    'id'                 => $tutor->id,
                    'name'               => $tutor->profile_name ?? ($tutor->user->name ?? 'Tutor'),
                    'subject'            => $tutor->subject_category,
                    'specialization'     => $tutor->specialization,
                    'description'        => $tutor->description,
                    'qualification'      => $tutor->qualification,
                    'experience_years'   => $tutor->experience_years,
                    'hourly_rate'        => (float) $tutor->hourly_rate,
                    'rating'             => $avgRating,
                    'review_count'       => $reviewCount,
                    'is_booked'          => $isBooked,
                    'is_available_now'   => $isAvailableNow,
                    'booked_until'       => $bookedUntil,
                    'booked_until_human' => $bookedUntil ? \Carbon\Carbon::parse($bookedUntil)->format('d M Y') : null,
                    'availability'       => $tutor->availability,
                    'profile_picture'    => $tutor->profile_picture,
                    'matched_subject'    => $subject,
                ];

                if ($isBooked) {
                    $bookedTutors->push($tutorData);
                } else {
                    $availableTutors->push($tutorData);
                }
            }

            $availableTutors = $availableTutors->sortByDesc('rating')->values();
            $bookedTutors    = $bookedTutors->sortByDesc('rating')->values();

            $allTutors = $availableTutors->concat($bookedTutors)->take(6);

            if ($allTutors->isEmpty()) {
                $message = "Currently no tutors are available for **{$subject}**. "
                         . "We'll notify you as soon as a tutor becomes available.";
                $hasTutors = false;
            } elseif ($availableTutors->isEmpty()) {
                $earliestDate = $bookedTutors->pluck('booked_until')->filter()->sort()->first();
                $dateStr = $earliestDate ? \Carbon\Carbon::parse($earliestDate)->format('d M Y') : 'soon';

                $message = "All tutors for **{$subject}** are currently booked. "
                         . "Next availability is from **{$dateStr}**.";
                $hasTutors = true;
            } else {
                $count = $availableTutors->count();
                $message = "Found **{$count}** available tutor(s) for **{$subject}**.";
                $hasTutors = true;
            }

            return [
                'tutors'     => $allTutors,
                'message'    => $message,
                'has_tutors' => $hasTutors,
            ];

        } catch (\Throwable $e) {
            Log::error('Tutor recommendation failed: ' . $e->getMessage());

            return [
                'tutors'     => collect(),
                'message'    => "Unable to fetch tutors at the moment. Please try again later.",
                'has_tutors' => false,
            ];
        }
    }

    private function extractSubjectKeywords(string $subject): array
    {
        $aliases = [
            'artificial intelligence'      => ['ai', 'artificial', 'intelligence'],
            'data structures & algorithms' => ['dsa', 'data structures', 'algorithms', 'data'],
            'data science'                 => ['data science', 'data', 'science'],
            'machine learning'             => ['ml', 'machine', 'learning'],
            'web development'              => ['web', 'development', 'html', 'css', 'javascript'],
            'programming fundamentals'     => ['programming', 'fundamentals', 'coding'],
            'database systems'             => ['database', 'db', 'sql', 'dbms'],
            'computer networks'            => ['network', 'networking', 'networks'],
            'operating systems'            => ['os', 'operating', 'systems'],
            'computer science'             => ['cs', 'computer', 'science'],
        ];

        $lowerSubject = strtolower($subject);

        foreach ($aliases as $key => $keywords) {
            if (str_contains($lowerSubject, $key) || str_contains($key, $lowerSubject)) {
                return $keywords;
            }
        }

        $words = preg_split('/[\s&,\-\/]+/', strtolower($subject));
        return array_values(array_filter($words, fn($w) => strlen($w) > 2));
    }
}
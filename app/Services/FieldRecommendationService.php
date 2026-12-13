<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Models\Student;
use Illuminate\Support\Facades\Log;

/**
 * MentorAI - AI Student Profile Analysis & Field Recommendation
 * (SRDS Algorithm Viewpoint #10: RecommendField)
 *
 * Student ke 5 signals se har field ka score nikalta hai:
 *
 *   1. academic  : school marks  x  "is field mein kis subject ki kitni ahmiyat hai"
 *   2. quiz      : MentorAI quizzes ka average (kam attempts => 50% ki taraf shrink)
 *   3. interests : student ne jo subjects/topics pasand kiye (direct / related / keyword)
 *   4. career    : career goal ka field se fit
 *   5. style     : learning style ka field se fit
 *
 *   score(field) = SUM(weight_i * value_i) / SUM(weight_i)     (sirf available signals)
 *   match_pct    = score * 100
 *
 * Phir ranked list + simple English explanation + us field ke best tutors
 * (TutorRecommendationService wala hybrid model use hota hai).
 *
 * Koi naya table nahi: sirf students table ke 4 naye columns (migration) + existing quiz_attempts.
 */
class FieldRecommendationService
{
    private array $cfg;
    private TutorRecommendationService $tutors;

    private const STYLE_PHRASES = [
        'visual'   => 'with diagrams, visuals and demos',
        'hands_on' => 'by practising and building projects',
        'reading'  => 'through reading and documentation',
        'logical'  => 'by solving problems step by step',
    ];

    public function __construct(TutorRecommendationService $tutors)
    {
        $this->cfg    = config('field_recommendation');
        $this->tutors = $tutors;
    }

    // =====================================================================
    //  PUBLIC ENTRY POINT
    // =====================================================================

    /**
     * @param int $studentId  userrs.id (role = student)
     * @return array ['fields' => [ranked...], 'top' => first|null, 'meta' => [...]]
     */
    public function recommend(int $studentId): array
    {
        $profile = $this->loadProfile($studentId);

        // ---------- 1. Student ke signals ----------
        $scores    = $this->cleanScores($profile ? $profile->academic_scores : null);
        $quiz      = $this->quizStats($studentId);
        $interests = $this->cleanInterests($profile ? $profile->interests : null);
        $goals     = $this->cleanGoals($profile ? $profile->career_goals : null);
        $details   = trim((string) ($profile ? $profile->career_details : ''));
        $style     = $this->cleanStyle($profile ? $profile->learning_style : null);

        $interestFields = $this->interestFields($interests);       // canonical fields jo student ne chune
        $customInterest = $this->customInterestText($interests);   // baqi free-text interests
        $detailHitAny   = false;
        if ($goals === [] && $details !== '') {
            foreach ($this->cfg['fields'] as $name => $def) {
                if ($this->keywordHit($details, $def['keywords'] ?? [])) {
                    $detailHitAny = true;
                    break;
                }
            }
        }

        $present = [
            'academic'  => !empty($scores),
            'quiz'      => !empty($quiz),
            'interests' => !empty($interests),
            'career'    => !empty($goals) || $detailHitAny,
            'style'     => $style !== null,
        ];
        $signalsCount = count(array_filter($present));

        // ---------- 2. Har field ka score ----------
        $weights = $this->cfg['weights'];
        $results = [];

        foreach ($this->cfg['fields'] as $name => $def) {
            $features = [
                'academic'  => $present['academic']  ? $this->academicFeature($def, $scores) : null,
                'quiz'      => $present['quiz']      ? $this->quizFeature($name, $quiz) : null,
                'interests' => $present['interests'] ? $this->interestFeature($name, $def, $interestFields, $customInterest) : null,
                'career'    => $present['career']    ? $this->careerFeature($def, $goals, $details) : null,
                'style'     => $present['style']     ? (float) ($def['style'][$style] ?? 0.5) : null,
            ];

            $score = $this->combine($features, $weights);

            $results[] = [
                'field'      => $name,
                'icon'       => $def['icon'],
                'summary'    => $def['summary'],
                'jobs'       => $def['jobs'],
                'score'      => round($score, 4),
                'match_pct'  => round($score * 100, 1),
                'features'   => array_map(fn($v) => $v === null ? null : round($v, 3), $features),
                'quiz_info'  => $quiz[$name] ?? null,
                'tutors'     => [],
            ];
        }

        // ---------- 3. Sort: score desc, phir naam (stable) ----------
        usort($results, function ($a, $b) {
            return [$b['score'], $a['field']] <=> [$a['score'], $b['field']];
        });

        // ---------- 4. Rank + explanation ----------
        foreach ($results as $i => &$r) {
            $r['rank'] = $i + 1;
            $ex = $this->explain($r, $this->cfg['fields'][$r['field']], [
                'scores'         => $scores,
                'quiz'           => $quiz,
                'goals'          => $goals,
                'details'        => $details,
                'style'          => $style,
                'interestFields' => $interestFields,
                'signals'        => $signalsCount,
            ]);
            $r['reasons']     = $ex['reasons'];
            $r['watch']       = $ex['watch'];
            $r['explanation'] = $ex['text'];
        }
        unset($r);

        return [
            'fields' => $results,
            'top'    => ($signalsCount > 0 && !empty($results)) ? $results[0] : null,
            'meta'   => [
                'profile_exists' => (bool) $profile,
                'signals'        => $present,
                'signals_count'  => $signalsCount,
                'confidence'     => $this->confidence($signalsCount),
                'weights'        => $weights,
                'quiz_summary'   => $quiz,
                'style'          => $style,
                'goals'          => $goals,
            ],
        ];
    }

    /**
     * Top N fields ke saath un ke best tutors jod do (Hybrid Tutor Recommendation se).
     * Sirf wohi tutors jin ka subject us field se match karta ho.
     */
    public function withTutors(array $result, int $studentId): array
    {
        $nFields = (int) $this->cfg['tutor_fields_count'];
        foreach ($result['fields'] as $i => &$r) {
            if ($i >= $nFields || ($result['top'] === null)) {
                break;
            }
            $r['tutors'] = $this->tutorsForField($studentId, $r['field']);
        }
        unset($r);

        if ($result['top'] !== null) {
            $result['top'] = $result['fields'][0];
        }
        return $result;
    }

    /** Ek field ke best tutors: [ ['tutor'=>Tutor,'match_pct'=>..,'reasons'=>[..],..], ...] */
    public function tutorsForField(int $studentId, string $field): array
    {
        try {
            $res = $this->tutors->recommend($studentId, ['subject' => $field], 12);
        } catch (\Throwable $e) {
            Log::warning('FieldRecommendation: tutor lookup failed - ' . $e->getMessage());
            return [];
        }

        $min = (float) $this->cfg['tutor_min_subject_match'];
        $out = [];
        foreach ($res['tutors'] as $t) {
            if (($t['features']['subject'] ?? 0) >= $min) {
                $out[] = $t;
            }
            if (count($out) >= (int) $this->cfg['tutors_per_field']) {
                break;
            }
        }
        return $out;
    }

    // =====================================================================
    //  FEATURES  (public => unit test ke liye)
    // =====================================================================

    /** School marks: field ke weighted subjects par student ka average (0..1). Jo subject student ne nahi diya wo ignore. */
    public function academicFeature(array $def, array $scores): ?float
    {
        $num = 0.0;
        $den = 0.0;
        foreach ($def['academic'] as $subject => $w) {
            if (isset($scores[$subject])) {
                $num += $w * ($scores[$subject] / 100.0);
                $den += $w;
            }
        }
        return $den > 0 ? $num / $den : null;
    }

    /**
     * Quiz: field ke quizzes ka average (0..1), Bayesian shrink => 1 quiz par zyada bharosa nahi.
     * Student ne is field ka quiz nahi diya => 0.5 (neutral, na reward na saza).
     */
    public function quizFeature(string $field, array $quiz): float
    {
        $k   = (float) $this->cfg['quiz_prior_weight'];
        $n   = (int) ($quiz[$field]['count'] ?? 0);
        $avg = (float) ($quiz[$field]['avg'] ?? 0) / 100.0;
        return ($k * 0.5 + $n * $avg) / ($k + $n);
    }

    /** Interest: direct = 1.0, related field = 0.4, free-text keyword = 0.8, warna 0 */
    public function interestFeature(string $field, array $def, array $interestFields, string $customText): float
    {
        if (in_array($field, $interestFields, true)) {
            return 1.0;
        }

        $score = 0.0;

        // related (dono taraf): chuna hua field is field ka related ho, ya is field ka related chuna hua ho
        foreach ($interestFields as $chosen) {
            $chosenRelated = $this->cfg['fields'][$chosen]['related'] ?? [];
            if (in_array($field, $chosenRelated, true) || in_array($chosen, $def['related'] ?? [], true)) {
                $score = max($score, (float) $this->cfg['interest_related_score']);
            }
        }

        if ($customText !== '' && $this->keywordHit($customText, $def['keywords'] ?? [])) {
            $score = max($score, (float) $this->cfg['interest_keyword_score']);
        }

        return $score;
    }

    /** Career: chune hue goals mein se best fit; free-text details mein keyword mile to kam az kam 0.8 */
    public function careerFeature(array $def, array $goals, string $details): float
    {
        $best = 0.0;
        foreach ($goals as $g) {
            $best = max($best, (float) ($def['careers'][$g] ?? 0.0));
        }
        if ($details !== '' && $this->keywordHit($details, $def['keywords'] ?? [])) {
            $best = max($best, 0.8);
        }
        return $best;
    }

    /** Available signals ka weighted average (weights khud normalise) */
    public function combine(array $features, array $weights): float
    {
        $num = 0.0;
        $den = 0.0;
        foreach ($features as $name => $value) {
            if ($value === null) {
                continue;
            }
            $w    = (float) ($weights[$name] ?? 0);
            $num += $w * $value;
            $den += $w;
        }
        return $den > 0 ? max(0.0, min(1.0, $num / $den)) : 0.0;
    }

    public function confidence(int $signalsCount): string
    {
        if ($signalsCount <= 0) return 'none';
        if ($signalsCount <= 2) return 'low';
        if ($signalsCount === 3) return 'medium';
        return 'high';
    }

    // =====================================================================
    //  INPUT CLEANERS
    // =====================================================================

    public function cleanScores($raw): array
    {
        $allowed = array_keys($this->cfg['academic_subjects']);
        $out = [];
        foreach ((array) $raw as $subject => $v) {
            if (in_array($subject, $allowed, true) && $v !== null && $v !== '' && is_numeric($v)) {
                $out[$subject] = max(0.0, min(100.0, (float) $v));
            }
        }
        return $out;
    }

    private function cleanInterests($raw): array
    {
        return array_values(array_filter(array_map(fn($x) => trim((string) $x), (array) $raw), fn($x) => $x !== ''));
    }

    private function cleanGoals($raw): array
    {
        $allowed = array_keys($this->cfg['career_goals']);
        return array_values(array_intersect((array) $raw, $allowed));
    }

    private function cleanStyle($raw): ?string
    {
        return (is_string($raw) && isset($this->cfg['learning_styles'][$raw])) ? $raw : null;
    }

    private function subjectKey(string $s): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(str_replace('&', ' and ', $s)));
    }

    /** Interests mein se jo 10 canonical fields hain unke asal naam */
    private function interestFields(array $interests): array
    {
        $map = [];
        foreach (array_keys($this->cfg['fields']) as $f) {
            $map[$this->subjectKey($f)] = $f;
        }
        $out = [];
        foreach ($interests as $i) {
            $k = $this->subjectKey($i);
            if (isset($map[$k])) {
                $out[$map[$k]] = $map[$k];
            }
        }
        return array_values($out);
    }

    /** Interests mein se jo canonical field nahi (free-text, e.g. "Flutter, Cyber Security") */
    private function customInterestText(array $interests): string
    {
        $known = [];
        foreach (array_keys($this->cfg['fields']) as $f) {
            $known[$this->subjectKey($f)] = true;
        }
        $custom = array_filter($interests, fn($i) => !isset($known[$this->subjectKey($i)]));
        return strtolower(implode(' , ', $custom));
    }

    /** Text mein koi keyword (poora lafz) mila? */
    private function keywordHit(string $text, array $keywords): bool
    {
        $text = strtolower($text);
        foreach ($keywords as $kw) {
            if (preg_match('/(?<![a-z0-9])' . preg_quote(strtolower($kw), '/') . '(?![a-z0-9])/', $text)) {
                return true;
            }
        }
        return false;
    }

    // =====================================================================
    //  DATABASE READERS
    // =====================================================================

    private function loadProfile(int $studentId): ?Student
    {
        try {
            return Student::where('user_id', $studentId)->first();
        } catch (\Throwable $e) {
            Log::warning('FieldRecommendation: profile load failed - ' . $e->getMessage());
            return null;
        }
    }

    /** field => ['avg' => 0..100, 'count' => n]  (sirf 10 fields ke quizzes; grand/mixed quiz skip) */
    public function quizStats(int $studentId): array
    {
        $out = [];
        try {
            $canon = [];
            foreach (array_keys($this->cfg['fields']) as $f) {
                $canon[$this->subjectKey($f)] = $f;
            }

            $attempts = QuizAttempt::where('student_id', $studentId)
                ->orderBy('created_at', 'desc')
                ->limit((int) $this->cfg['quiz_lookback'])
                ->get(['subject', 'score_percentage']);

            $sum = [];
            $cnt = [];
            foreach ($attempts as $a) {
                $k = $this->subjectKey((string) $a->subject);
                if (!isset($canon[$k])) {
                    continue;
                }
                $f        = $canon[$k];
                $sum[$f]  = ($sum[$f] ?? 0.0) + (float) $a->score_percentage;
                $cnt[$f]  = ($cnt[$f] ?? 0) + 1;
            }
            foreach ($cnt as $f => $n) {
                $out[$f] = ['avg' => round($sum[$f] / $n, 1), 'count' => $n];
            }
        } catch (\Throwable $e) {
            Log::warning('FieldRecommendation: quiz stats failed - ' . $e->getMessage());
        }
        return $out;
    }

    // =====================================================================
    //  EXPLANATION (simple English)
    // =====================================================================

    /**
     * @return array ['reasons' => [['icon','text']...], 'watch' => [string...], 'text' => string]
     */
    public function explain(array $r, array $def, array $ctx): array
    {
        $field   = $r['field'];
        $f       = $r['features'];
        $reasons = [];
        $watch   = [];

        // --- academic ---
        if ($f['academic'] !== null) {
            $strong = [];
            $weak   = [];
            foreach ($def['academic'] as $subject => $w) {
                if (!isset($ctx['scores'][$subject])) {
                    continue;
                }
                $v = $ctx['scores'][$subject];
                if ($v >= 70) {
                    $strong[] = [$subject, $v, $w];
                } elseif ($v < 55 && $w >= 0.20) {
                    $weak[] = $subject;
                }
            }
            usort($strong, fn($a, $b) => $b[2] <=> $a[2]);
            if (!empty($strong)) {
                $parts = array_map(fn($s) => $s[0] . ' (' . round($s[1]) . '%)', array_slice($strong, 0, 2));
                $reasons[] = ['icon' => 'bi-mortarboard', 'text' => 'Your strong marks in ' . implode(' and ', $parts) . ' count for a lot in ' . $field];
            } elseif ($f['academic'] >= 0.6) {
                $reasons[] = ['icon' => 'bi-mortarboard', 'text' => 'Your overall marks are a good fit for ' . $field];
            }
            if (!empty($weak)) {
                $watch[] = 'Your marks in ' . implode(' and ', array_slice($weak, 0, 2)) . ' are on the lower side, and ' . $field . ' uses them - a tutor can help close that gap.';
            }
        }

        // --- quiz ---
        $qi = $ctx['quiz'][$field] ?? null;
        if ($qi) {
            $avg = round($qi['avg']);
            $n   = $qi['count'];
            if ($qi['avg'] >= 70) {
                $reasons[] = ['icon' => 'bi-pencil-square', 'text' => 'You scored ' . $avg . '% on average in your ' . $field . ' quiz' . ($n > 1 ? 'zes' : '')];
            } elseif ($qi['avg'] >= 50) {
                $reasons[] = ['icon' => 'bi-pencil-square', 'text' => 'Your ' . $field . ' quiz average is ' . $avg . '% - a decent base to build on'];
            } else {
                $watch[] = 'Your ' . $field . ' quiz average is ' . $avg . '% - this is a growth area, and a tutor can help.';
            }
        }

        // --- interests ---
        if ($f['interests'] !== null) {
            if ($f['interests'] >= 1.0) {
                $reasons[] = ['icon' => 'bi-heart', 'text' => 'You picked ' . $field . ' as one of your interests'];
            } elseif ($f['interests'] >= 0.8) {
                $reasons[] = ['icon' => 'bi-heart', 'text' => 'The topics you wrote in your interests belong to ' . $field];
            } elseif ($f['interests'] > 0) {
                $rel = [];
                foreach ($ctx['interestFields'] as $c) {
                    $cr = $this->cfg['fields'][$c]['related'] ?? [];
                    if (in_array($field, $cr, true) || in_array($c, $def['related'] ?? [], true)) {
                        $rel[] = $c;
                    }
                }
                if ($rel) {
                    $reasons[] = ['icon' => 'bi-heart', 'text' => 'It is closely related to your interest in ' . implode(' and ', array_slice($rel, 0, 2))];
                }
            }
        }

        // --- career ---
        if ($f['career'] !== null && $f['career'] >= 0.6) {
            $bestGoal  = null;
            $bestScore = 0;
            foreach ($ctx['goals'] as $g) {
                $s = (float) ($def['careers'][$g] ?? 0);
                if ($s > $bestScore) {
                    $bestScore = $s;
                    $bestGoal  = $g;
                }
            }
            if ($bestGoal && $bestScore >= 0.6) {
                $reasons[] = ['icon' => 'bi-briefcase', 'text' => 'Your career goal (' . $this->cfg['career_goals'][$bestGoal] . ') leads to ' . $field];
            } else {
                $reasons[] = ['icon' => 'bi-briefcase', 'text' => 'The career plans you described fit ' . $field];
            }
        }

        // --- style ---
        if ($f['style'] !== null && $f['style'] >= 0.8 && $ctx['style']) {
            $reasons[] = ['icon' => 'bi-lightbulb', 'text' => $field . ' is usually learned ' . self::STYLE_PHRASES[$ctx['style']] . ', which suits your ' . strtolower($this->cfg['learning_styles'][$ctx['style']]['label']) . ' learning style'];
        }

        // --- paragraph ---
        $text = $this->buildParagraph($r, $reasons, $watch, $ctx['signals']);

        return ['reasons' => $reasons, 'watch' => $watch, 'text' => $text];
    }

    private function buildParagraph(array $r, array $reasons, array $watch, int $signals): string
    {
        $field = $r['field'];
        $pct   = round($r['match_pct']);
        $isTop = $r['rank'] === 1;

        $lead = $isTop
            ? $field . ' is your best match (' . $pct . '%).'
            : $field . ' is a ' . ($pct >= 60 ? 'good' : 'possible') . ' option for you (' . $pct . '% match).';

        if (empty($reasons)) {
            $body = $signals <= 2
                ? ' We only have a little information about you so far, so add more details (marks, interests, career goal) to make this more accurate.'
                : ' It scored best overall, but no single strength stands out yet.';
        } else {
            $texts = array_map(fn($x) => $x['text'], array_slice($reasons, 0, 3));
            $body  = ' Here is why: ' . $this->joinSentences($texts) . '.';
        }

        $jobs = ' ' . ($isTop ? 'It can lead to careers like ' : 'Careers in this area include ')
              . implode(', ', array_slice($r['jobs'], 0, 3)) . '.';

        $w = $watch ? ' Keep in mind: ' . $watch[0] : '';

        return trim($lead . $body . $jobs . $w);
    }

    private function joinSentences(array $texts): string
    {
        if (count($texts) === 1) {
            return $texts[0];
        }
        $last = array_pop($texts);
        if (preg_match('/^(Your|You|The|It)\b/', $last)) {
            $last = lcfirst($last);
        }
        return implode('; ', $texts) . '; and ' . $last;
    }

    // =====================================================================
    //  OPTIONAL: LLM (Gemini/Groq) se explanation ko natural banana
    // =====================================================================

    /**
     * Rule-based facts ko GeminiService se friendly paragraph mein likhwata hai.
     * Koi bhi masla (key nahi, quota khatam, timeout) => null, page rule-based text hi dikhata hai.
     */
    public function llmExplanation(array $top, array $runnersUp = []): ?string
    {
        if (empty($this->cfg['use_llm_explanation'])) {
            return null;
        }

        try {
            $gemini = app(GeminiService::class);

            $system = "You are a friendly academic counsellor on MentorAI, a tutoring platform. "
                    . "Explain in simple English (a school or college student must understand it) why a field of study suits a student. "
                    . "Write 3 to 4 short sentences in one paragraph. No markdown, no bullet points, no emojis. "
                    . "Use ONLY the facts given - never invent marks, scores or facts. Speak directly to the student ('you').";

            $facts = [];
            $facts[] = 'Recommended field: ' . $top['field'] . ' (' . round($top['match_pct']) . '% match)';
            $facts[] = 'What this field is: ' . $top['summary'];
            foreach ($top['reasons'] as $x) {
                $facts[] = 'Strength: ' . $x['text'];
            }
            foreach ($top['watch'] as $x) {
                $facts[] = 'Weak point: ' . $x;
            }
            $facts[] = 'Possible careers: ' . implode(', ', array_slice($top['jobs'], 0, 4));
            if ($runnersUp) {
                $facts[] = 'Other good options: ' . implode(', ', array_map(fn($x) => $x['field'], $runnersUp));
            }

            $prompt = "Facts about the student's result:\n- " . implode("\n- ", $facts)
                    . "\n\nWrite the explanation now. End by saying a MentorAI tutor can help them get started.";

            $out = $gemini->generate($prompt, $system);
            if (!$out) {
                return null;
            }

            $out = trim(preg_replace('/[*_#`]+/', '', $out));
            return (strlen($out) >= 40 && strlen($out) <= 1200) ? $out : null;
        } catch (\Throwable $e) {
            Log::warning('FieldRecommendation: LLM explanation failed - ' . $e->getMessage());
            return null;
        }
    }
}
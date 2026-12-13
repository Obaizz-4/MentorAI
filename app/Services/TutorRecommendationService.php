<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Review;
use App\Models\Student;
use App\Models\Tutor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * MentorAI - Hybrid Tutor Recommendation (SRDS Algorithm Viewpoint #3)
 *
 *   match_score = 0.6 * content_score + 0.4 * collaborative_score
 *   match_pct   = match_score * 100
 *
 * CONTENT-BASED  : student ki zarurat (subject, quiz weak topics, budget, language)
 *                  ko tutor ke profile se compare karta hai.
 * COLLABORATIVE  : "milte-julte students ne kis tutor ko pasand kiya" (user-based
 *                  cosine similarity), aur data kam ho to tutor ki popularity.
 *
 * Yeh class sirf PHP + existing tables use karti hai (koi naya table nahi chahiye).
 */
class TutorRecommendationService
{
    private array $cfg;

    /** Tokens ko expand karne ke liye short-forms (dono taraf: student query + tutor profile) */
    private const ALIASES = [
        'ai'   => ['artificial', 'intelligence'],
        'ml'   => ['machine', 'learning'],
        'dsa'  => ['data', 'structure', 'algorithm'],
        'db'   => ['database'],
        'dbms' => ['database'],
        'sql'  => ['database'],
        'os'   => ['operating', 'system'],
        'cs'   => ['computer', 'science'],
        'cn'   => ['computer', 'network'],
        'pf'   => ['programming', 'fundamental'],
        'oop'  => ['programming'],
        'html' => ['web', 'development'],
        'css'  => ['web', 'development'],
        'js'   => ['web', 'development'],
        'javascript' => ['web', 'development'],
        'php'  => ['web', 'development'],
        'react' => ['web', 'development'],
        'laravel' => ['web', 'development'],
    ];

    private const STOPWORDS = [
        'and', 'the', 'of', 'for', 'in', 'to', 'a', 'an', 'with', 'on', 'at',
        'by', 'is', 'are', 'or', 'general', 'basic', 'basics', 'tutor', 'expert',
    ];

    public function __construct()
    {
        $this->cfg = config('recommendation');
    }

    // =====================================================================
    //  PUBLIC ENTRY POINT
    // =====================================================================

    /**
     * @param int   $studentId  userrs.id (role = student)
     * @param array $prefs      ['subject' => string, 'budget' => number, 'language' => string]
     * @return array            ['tutors' => [...], 'meta' => [...]]
     */
    public function recommend(int $studentId, array $prefs = [], ?int $limit = null): array
    {
        $limit = $limit ?: (int) $this->cfg['default_limit'];

        // Student profile (agar bana hua ho). Form mein jo explicitly chuna ho wo profile par ghalib rahega.
        $profile   = $this->loadProfile($studentId);
        $resolved  = $this->resolvePrefs($prefs, $profile);
        $prefs     = $resolved['prefs'];
        $prefsUsed = $resolved['used'];

        $tutors = Tutor::where('status', 'approved')->with('user')->get();

        if ($tutors->isEmpty()) {
            return ['tutors' => [], 'meta' => $this->buildMeta($prefs, [], [], 'none', 0, 0, 'popularity', $profile, $prefsUsed)];
        }

        // ---------- 1. Data collect karo ----------
        $ratingStats  = $this->ratingStats();                 // tutor_id => [avg, count]
        $bookingCount = $this->bookingCounts();               // tutor_id => int
        $matrix       = $this->interactionMatrix();           // student_id => [tutor_id => 0..1]
        $quiz         = $this->quizSignals($studentId);       // weak_topics[], weak_subjects[]
        $history      = $this->historySubjects($studentId);   // pehle kin subjects ke tutors book kiye

        // ---------- 2. Student ka "query" banao ----------
        // Subject ka order:
        //   (1) form mein chuna hua subject  (sirf config('recommendation.subjects') wali list)
        //   (2) "Auto": quiz ke weak subjects  ->  (3) purani bookings ki history
        //   (4) sab se aakhir mein (sirf agar quiz/history dono khali hon): profile ke interests
        [$subjectQueryText, $subjectSource] = $this->resolveSubject($prefs, $quiz, $history, $profile);

        $subjectTokens = $this->tokenize($subjectQueryText);
        $weakText      = implode(' ', array_merge($quiz['weak_subjects'], $quiz['weak_topics']));
        $weakTokens    = $this->tokenize($weakText);
        $goalTokens    = $this->goalTokens($profile);
        $levelTier     = $this->desiredTier($profile);

        // ---------- 3. Har tutor ka "document" (field-wise tokens) + IDF ----------
        $docs = [];
        foreach ($tutors as $t) {
            $docs[$t->id] = $this->tutorFieldTokens($t);
        }
        $idf = $this->computeIdf($docs);

        // ---------- 4. Content scores ----------
        $subjectCov = [];
        $weakCov    = [];
        $goalCov    = [];
        foreach ($tutors as $t) {
            $subjectCov[$t->id] = $this->coverage($subjectTokens, $docs[$t->id], $idf);
            $weakCov[$t->id]    = $this->coverage($weakTokens, $docs[$t->id], $idf);
            $goalCov[$t->id]    = $this->coverage($goalTokens, $docs[$t->id], $idf);
        }
        // Weak-topic coverage ko best tutor ke muqable normalise karo (relative ranking)
        $maxWeak = empty($weakCov) ? 0 : max($weakCov);
        if ($maxWeak > 0) {
            foreach ($weakCov as $id => $v) {
                $weakCov[$id] = $v / $maxWeak;
            }
        }

        // ---------- 5. Collaborative setup ----------
        $own        = $matrix[$studentId] ?? [];
        $profiles   = $this->allProfiles();                    // user_id => Student
        $neighbors  = $this->nearestNeighbors($studentId, $matrix, $profiles);
        $hasNeigh   = !empty($neighbors);
        $cfMode     = $hasNeigh ? 'similar_students' : (!empty($own) ? 'history' : 'popularity');

        // ---------- 6. Final scoring ----------
        $wC = (float) $this->cfg['weight_content'];
        $wV = (float) $this->cfg['weight_collaborative'];

        $results = [];
        foreach ($tutors as $t) {
            $tid = $t->id;

            // --- Content ---
            $features = [
                'subject'      => $subjectTokens ? $subjectCov[$tid] : null,
                'weak_topics'  => $weakTokens ? $weakCov[$tid] : null,
                'budget'       => $this->budgetScore((float) $t->hourly_rate, $prefs['budget']),
                'language'     => $this->languageScore((string) $t->language, $prefs['language']),
                'rating'       => $this->bayesianRating($ratingStats[$tid] ?? null) / 5.0,
                'experience'   => $this->experienceScore((int) $t->experience_years),
                'availability' => $t->is_booked === 'yes' ? 0.0 : 1.0,
                'goal'         => $goalTokens ? $goalCov[$tid] : null,
                'level'        => $levelTier ? $this->levelFit($t, $levelTier) : null,
            ];
            $content = $this->combineContent($features);

            // --- Collaborative ---
            $popularity = $this->popularityScore($ratingStats[$tid] ?? null, $bookingCount[$tid] ?? 0);
            $cfPred     = $hasNeigh ? $this->predictFromNeighbors($tid, $neighbors, $matrix) : null;

            if ($cfPred !== null) {
                $collabBase = $cfPred;
                $source     = 'similar_students';
            } elseif ($hasNeigh) {
                $collabBase = $popularity * 0.5;     // neighbours ne is tutor ko nahi dekha
                $source     = 'popularity';
            } else {
                $collabBase = $popularity;           // cold start
                $source     = 'popularity';
            }

            if (isset($own[$tid])) {
                $mix    = (float) $this->cfg['own_history_mix'];
                $collab = (1 - $mix) * $collabBase + $mix * $own[$tid];
                $source = 'own_history';
            } else {
                $collab = $collabBase;
            }

            // --- Hybrid ---
            $match = $wC * $content + $wV * $collab;
            $match = max(0.0, min(1.0, $match));

            $results[] = [
                'tutor'         => $t,
                'tutor_id'      => $tid,
                'match_pct'     => round($match * 100, 1),
                'content_score' => round($content, 4),
                'collab_score'  => round($collab, 4),
                'collab_source' => $source,
                'features'      => array_map(fn($v) => $v === null ? null : round($v, 3), $features),
                'avg_rating'    => round($ratingStats[$tid]['avg'] ?? 0, 1),
                'review_count'  => (int) ($ratingStats[$tid]['count'] ?? 0),
                'reasons'       => $this->buildReasons(
                    $t, $features, $source, $prefs, $quiz, $docs[$tid],
                    $ratingStats[$tid] ?? null, $bookingCount[$tid] ?? 0
                ),
            ];
        }

        // ---------- 7. Sort: match% desc, phir rating, phir experience ----------
        usort($results, function ($a, $b) {
            return [$b['match_pct'], $b['avg_rating'], (int) $b['tutor']->experience_years]
               <=> [$a['match_pct'], $a['avg_rating'], (int) $a['tutor']->experience_years];
        });

        $results = array_slice($results, 0, $limit);
        foreach ($results as $i => &$r) {
            $r['rank'] = $i + 1;
        }
        unset($r);

        return [
            'tutors' => $results,
            'meta'   => $this->buildMeta(
                $prefs, $quiz, $subjectTokens, $subjectSource, count($neighbors), count($own), $cfMode, $profile, $prefsUsed
            ),
        ];
    }

    // =====================================================================
    //  CONTENT-BASED PIECES  (public => unit test ke liye)
    // =====================================================================

    /** Text -> normalised tokens (lowercase, stopwords out, light stemming, alias expansion) */
    public function tokenize(string $text): array
    {
        $text   = strtolower(str_replace('&', ' and ', $text));
        $words  = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($words as $w) {
            if (in_array($w, self::STOPWORDS, true)) {
                continue;
            }
            if (isset(self::ALIASES[$w])) {
                foreach (self::ALIASES[$w] as $a) {
                    $tokens[] = $a;
                }
                continue;
            }
            if (strlen($w) < 2) {
                continue;
            }
            $tokens[] = $this->stem($w);
        }

        return array_values(array_unique($tokens));
    }

    private function stem(string $w): string
    {
        if (strlen($w) > 4 && substr($w, -3) === 'ies') {
            return substr($w, 0, -3) . 'y';
        }
        if (strlen($w) > 3 && substr($w, -1) === 's' && substr($w, -2) !== 'ss') {
            return substr($w, 0, -1);
        }
        return $w;
    }

    /** Tutor ke har field ke tokens alag alag (taake field-weight laga sakein) */
    public function tutorFieldTokens($tutor): array
    {
        $topics = $tutor->teaching_topics;
        if (is_string($topics)) {
            $topics = json_decode($topics, true) ?: [];
        }
        $topicsText = is_array($topics) ? implode(' ', array_map('strval', $topics)) : '';

        return [
            'subject_category' => $this->tokenize((string) $tutor->subject_category),
            'specialization'   => $this->tokenize((string) $tutor->specialization),
            'profile_name'     => $this->tokenize((string) $tutor->profile_name),
            'teaching_topics'  => $this->tokenize($topicsText),
            'qualification'    => $this->tokenize((string) $tutor->qualification),
            'description'      => $this->tokenize((string) $tutor->description),
        ];
    }

    /** IDF: jo word kam tutors mein ho wo zyada "qeemti" (TF-IDF ka IDF hissa) */
    public function computeIdf(array $docs): array
    {
        $n  = count($docs);
        $df = [];
        foreach ($docs as $fields) {
            $seen = [];
            foreach ($fields as $tokens) {
                foreach ($tokens as $t) {
                    $seen[$t] = true;
                }
            }
            foreach (array_keys($seen) as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }
        $idf = [];
        foreach ($df as $t => $c) {
            $idf[$t] = log(($n + 1) / ($c + 1)) + 1.0;
        }
        return $idf;
    }

    /**
     * Query ke kitne (IDF-weighted) keywords tutor ke profile mein mile?  Result 0..1
     *   coverage = sum(idf[t] * fieldWeight(t)) / sum(idf[t])   for t in query
     * fieldWeight: keyword subject_category mein mila => 1.0, specialization => 0.9, ...
     */
    public function coverage(array $queryTokens, array $docFields, array $idf): float
    {
        if (empty($queryTokens)) {
            return 0.0;
        }
        $fw  = $this->cfg['field_weights'];
        $num = 0.0;
        $den = 0.0;

        foreach ($queryTokens as $q) {
            $w    = $idf[$q] ?? (log(2) + 1.0);   // query word kisi tutor mein nahi => default idf
            $den += $w;
            $best = 0.0;
            foreach ($docFields as $field => $tokens) {
                if (in_array($q, $tokens, true)) {
                    $best = max($best, (float) ($fw[$field] ?? 0.5));
                }
            }
            $num += $w * $best;
        }

        return $den > 0 ? $num / $den : 0.0;
    }

    public function budgetScore(float $rate, ?float $budget): ?float
    {
        if ($budget === null || $budget <= 0) {
            return null;                       // feature available nahi
        }
        if ($rate <= $budget) {
            return 1.0;
        }
        return max(0.0, 1.0 - (($rate - $budget) / $budget));
    }

    public function languageScore(string $tutorLanguage, ?string $wanted): ?float
    {
        if ($wanted === null || trim($wanted) === '') {
            return null;
        }
        $t = strtolower($tutorLanguage);
        $w = strtolower(trim($wanted));
        if ($t === '' ) {
            return 0.0;
        }
        return str_contains($t, $w) ? 1.0 : 0.0;
    }

    /** Bayesian average: kam reviews wale tutor ka rating prior ki taraf kheencha jata hai */
    public function bayesianRating(?array $stat): float
    {
        $m = (float) $this->cfg['rating_prior_mean'];
        $c = (float) $this->cfg['rating_prior_weight'];
        $n = (int) ($stat['count'] ?? 0);
        $a = (float) ($stat['avg'] ?? 0);
        return ($c * $m + $a * $n) / ($c + $n);
    }

    public function experienceScore(int $years): float
    {
        $cap = max(1, (int) $this->cfg['experience_cap_years']);
        return min(1.0, max(0, $years) / $cap);
    }

    /** Jo features available hain unka weighted average (weights khud normalise hote hain) */
    public function combineContent(array $features): float
    {
        $w   = $this->cfg['content_weights'];
        $num = 0.0;
        $den = 0.0;
        foreach ($features as $name => $value) {
            if ($value === null) {
                continue;
            }
            $weight = (float) ($w[$name] ?? 0);
            $num   += $weight * $value;
            $den   += $weight;
        }
        return $den > 0 ? $num / $den : 0.0;
    }

    // =====================================================================
    //  COLLABORATIVE PIECES
    // =====================================================================

    /** Cosine similarity of two sparse vectors (tutor_id => value) */
    public function cosine(array $a, array $b): float
    {
        if (empty($a) || empty($b)) {
            return 0.0;
        }
        $dot = 0.0;
        foreach ($a as $k => $v) {
            if (isset($b[$k])) {
                $dot += $v * $b[$k];
            }
        }
        if ($dot == 0.0) {
            return 0.0;
        }
        $na = sqrt(array_sum(array_map(fn($x) => $x * $x, $a)));
        $nb = sqrt(array_sum(array_map(fn($x) => $x * $x, $b)));
        return ($na > 0 && $nb > 0) ? $dot / ($na * $nb) : 0.0;
    }

    /** Top-k sabse milte julte students: [ ['id' => , 'sim' => ], ... ] */
    public function nearestNeighbors(int $studentId, array $matrix, array $profiles = []): array
    {
        $mine   = $matrix[$studentId] ?? [];
        $myProf = $profiles[$studentId] ?? null;
        if (empty($mine) && !$myProf) {
            return [];
        }
        $minSim = (float) $this->cfg['cf_min_sim'];
        $scale  = (float) ($this->cfg['profile_sim_scale'] ?? 0.8);
        $list   = [];
        foreach ($matrix as $otherId => $vec) {
            if ((int) $otherId === $studentId) {
                continue;
            }
            // History similarity (purana tareeqa) ya profile similarity - jo zyada ho.
            // Profile similarity ko scale se thoda kam wazan milta hai (booking > declared interest).
            $sim = $this->cosine($mine, $vec);
            if ($myProf && isset($profiles[$otherId])) {
                $sim = max($sim, $scale * $this->profileSimilarity($myProf, $profiles[$otherId]));
            }
            if ($sim >= $minSim) {
                $list[] = ['id' => (int) $otherId, 'sim' => $sim];
            }
        }
        usort($list, fn($a, $b) => $b['sim'] <=> $a['sim']);
        return array_slice($list, 0, (int) $this->cfg['cf_neighbors']);
    }

    /** Neighbours ki similarity-weighted average rating is tutor ke liye (null = kisi ne dekha nahi) */
    public function predictFromNeighbors(int $tutorId, array $neighbors, array $matrix): ?float
    {
        $num = 0.0;
        $den = 0.0;
        foreach ($neighbors as $n) {
            $val = $matrix[$n['id']][$tutorId] ?? null;
            if ($val !== null) {
                $num += $n['sim'] * $val;
                $den += $n['sim'];
            }
        }
        return $den > 0 ? $num / $den : null;
    }

    public function popularityScore(?array $stat, int $bookings): float
    {
        $quality = $this->bayesianRating($stat) / 5.0;
        $cap     = max(1, (int) $this->cfg['popularity_cap']);
        $volume  = min(1.0, log(1 + $bookings) / log(1 + $cap));
        return 0.7 * $quality + 0.3 * $volume;
    }

    // =====================================================================
    //  STUDENT PROFILE PIECES
    // =====================================================================

    private function loadProfile(int $studentId): ?Student
    {
        try {
            return Student::where('user_id', $studentId)->first();
        } catch (\Throwable $e) {
            Log::warning('Recommendation: profile load failed - ' . $e->getMessage());
            return null;
        }
    }

    /** user_id => Student  (similar-students ke liye) */
    private function allProfiles(): array
    {
        try {
            return Student::whereNotNull('user_id')->get()->keyBy('user_id')->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Subject ko canonical form mein badlo (spelling/case/& vs and ka farq ignore) */
    private function subjectKey(string $s): string
    {
        $s = strtolower(str_replace('&', ' and ', $s));
        return preg_replace('/[^a-z0-9]+/', '', $s);
    }

    /**
     * Sirf config('recommendation.subjects') wali list ke subjects qabool.
     * List mein na ho (ya khali ho) => '' (yaani "Auto").
     */
    public function canonicalSubject(string $subject): string
    {
        $key = $this->subjectKey($subject);
        if ($key === '') {
            return '';
        }
        foreach ((array) ($this->cfg['subjects'] ?? []) as $allowed) {
            if ($this->subjectKey($allowed) === $key) {
                return $allowed;
            }
        }
        return '';
    }

    /**
     * Form ki raw values + profile defaults.
     *   subject : sirf list wala subject; baqi => '' (Auto). Profile se NAHI liya jata.
     *   budget  : khali => profile.budget_max;   0 => budget ignore;   number => wohi
     *   language: khali => profile.preferred_language;   'any' => ignore;   naam => wohi
     * @return array ['prefs' => [...], 'used' => ['subject'=>'form|auto', 'budget'=>'form|profile', 'language'=>'form|profile']]
     */
    public function resolvePrefs(array $raw, ?Student $profile = null): array
    {
        $rawBudget   = $raw['budget'] ?? null;
        $budgetGiven = $rawBudget !== null && trim((string) $rawBudget) !== '';
        $budget      = ($budgetGiven && is_numeric($rawBudget) && (float) $rawBudget > 0) ? (float) $rawBudget : null;

        $rawLang = trim((string) ($raw['language'] ?? ''));
        $langAny = strtolower($rawLang) === 'any';
        $lang    = $langAny ? '' : $rawLang;

        $subject = $this->canonicalSubject((string) ($raw['subject'] ?? ''));

        $used = [
            'subject'  => $subject !== '' ? 'form' : 'auto',
            'budget'   => 'form',
            'language' => 'form',
        ];

        if ($profile) {
            if (!$budgetGiven && $profile->budget_max > 0) {
                $budget         = (float) $profile->budget_max;
                $used['budget'] = 'profile';
            }
            if ($lang === '' && !$langAny && $profile->preferred_language) {
                $lang             = (string) $profile->preferred_language;
                $used['language'] = 'profile';
            }
        }

        return [
            'prefs' => ['subject' => $subject, 'budget' => $budget, 'language' => $lang],
            'used'  => $used,
        ];
    }

    /**
     * Subject ka final faisla.  @return array [text, source]
     * source: search | quiz | history | profile | none
     */
    public function resolveSubject(array $prefs, array $quiz, array $history, ?Student $profile = null): array
    {
        if (($prefs['subject'] ?? '') !== '') {
            return [$prefs['subject'], 'search'];
        }
        if (!empty($quiz['weak_subjects'])) {
            return [implode(' ', $quiz['weak_subjects']), 'quiz'];
        }
        if (!empty($history)) {
            return [implode(' ', $history), 'history'];
        }
        if ($profile && !empty($profile->interests)) {
            return [implode(' ', array_map('strval', (array) $profile->interests)), 'profile'];
        }
        return ['', 'none'];
    }

    /** Learning goal ke keywords (preset + free text) */
    public function goalTokens(?Student $profile): array
    {
        if (!$profile) {
            return [];
        }
        $map = $this->cfg['goal_keywords'] ?? [];
        $text = ($map[$profile->learning_goal] ?? '') . ' ' . (string) $profile->goal_details;
        return $this->tokenize($text);
    }

    /** Academic level -> kam az kam kis darje ka tutor (1..3) chahiye; null = unknown */
    public function desiredTier(?Student $profile): ?int
    {
        if (!$profile || !$profile->academic_level) {
            return null;
        }
        return $this->cfg['level_min_tier'][$profile->academic_level] ?? null;
    }

    /** Tutor ki qualification se andaza: PhD=4, MS/MPhil=3, BS/BSc=2, baqi=1 */
    public function tutorTier($tutor): int
    {
        $q = strtolower((string) $tutor->qualification);
        if (preg_match('/ph\.?d|doctor/', $q)) return 4;
        if (preg_match('/\bms\b|\bm\.?sc|mphil|master/', $q)) return 3;
        if (preg_match('/\bbs\b|\bb\.?sc|bachelor|\bbe\b|\bbtech/', $q)) return 2;
        return 1;
    }

    /** Level fit: tutor ka darja >= zaroorat => 1.0, warna kam. Heuristic hai (tutor table mein level field nahi). */
    public function levelFit($tutor, int $needTier): float
    {
        return min(1.0, $this->tutorTier($tutor) / max(1, $needTier));
    }

    /** Do student profiles ki similarity 0..1 (interests Jaccard + level + language) */
    public function profileSimilarity(Student $a, Student $b): float
    {
        $ta = $this->tokenize(implode(' ', (array) $a->interests));
        $tb = $this->tokenize(implode(' ', (array) $b->interests));
        $union = count(array_unique(array_merge($ta, $tb)));
        $jac   = $union > 0 ? count(array_intersect($ta, $tb)) / $union : 0.0;

        $num = 0.7 * $jac;
        $den = 0.7;
        if ($a->academic_level && $b->academic_level) {
            $num += 0.2 * ($a->academic_level === $b->academic_level ? 1 : 0);
            $den += 0.2;
        }
        if ($a->preferred_language && $b->preferred_language) {
            $num += 0.1 * ($a->preferred_language === $b->preferred_language ? 1 : 0);
            $den += 0.1;
        }
        return $den > 0 ? $num / $den : 0.0;
    }

    // =====================================================================
    //  DATABASE READERS
    // =====================================================================

    /** tutor_id => ['avg' => x, 'count' => n] */
    private function ratingStats(): array
    {
        return Review::select('tutor_id', DB::raw('AVG(rating) as avg_rating'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('tutor_id')
            ->get()
            ->mapWithKeys(fn($r) => [(int) $r->tutor_id => ['avg' => (float) $r->avg_rating, 'count' => (int) $r->cnt]])
            ->all();
    }

    /** tutor_id => kitni (non-cancelled, non-rejected) bookings */
    private function bookingCounts(): array
    {
        return Booking::select('tutor_id', DB::raw('COUNT(*) as cnt'))
            ->whereIn('status', ['requested', 'approved', 'completed'])
            ->groupBy('tutor_id')
            ->pluck('cnt', 'tutor_id')
            ->map(fn($v) => (int) $v)
            ->all();
    }

    /**
     * Student x Tutor interaction matrix (0..1).
     *  - booking status se:  completed=1.0, approved=0.8, requested=0.4
     *  - review ho to rating/5 usko override karti hai (2 star => 0.4)
     */
    private function interactionMatrix(): array
    {
        $weights = $this->cfg['interaction_weights'];
        $matrix  = [];

        $bookings = Booking::select('student_id', 'tutor_id', 'status')
            ->whereIn('status', array_keys($weights))
            ->get();

        foreach ($bookings as $b) {
            $sid = (int) $b->student_id;
            $tid = (int) $b->tutor_id;
            $val = (float) $weights[$b->status];
            $matrix[$sid][$tid] = max($matrix[$sid][$tid] ?? 0.0, $val);
        }

        $reviews = Review::select('student_id', 'tutor_id', 'rating')->get();
        foreach ($reviews as $r) {
            $matrix[(int) $r->student_id][(int) $r->tutor_id] = ((int) $r->rating) / 5.0;
        }

        return $matrix;
    }

    /** Quiz se: weak_topics[] aur weak_subjects[] */
    private function quizSignals(int $studentId): array
    {
        $out = ['weak_topics' => [], 'weak_subjects' => []];

        try {
            $attempts = QuizAttempt::where('student_id', $studentId)
                ->orderBy('created_at', 'desc')
                ->limit((int) $this->cfg['quiz_attempts_lookback'])
                ->get();

            if ($attempts->isEmpty()) {
                return $out;
            }

            $topics = [];
            foreach ($attempts as $a) {
                $wt = is_array($a->weak_topics) ? $a->weak_topics : [];
                foreach ($wt as $t) {
                    if (is_string($t) && trim($t) !== '') {
                        $topics[trim($t)] = true;
                    }
                }
            }
            $out['weak_topics'] = array_slice(array_keys($topics), 0, 15);

            $known    = array_map('strtolower', QuizQuestion::getSubjects());
            $thresh   = (float) $this->cfg['weak_subject_threshold'];
            $bySubj   = $attempts->groupBy('subject');
            foreach ($bySubj as $subject => $rows) {
                if (!in_array(strtolower((string) $subject), $known, true)) {
                    continue;   // grand quiz etc. skip
                }
                if ((float) $rows->avg('score_percentage') < $thresh) {
                    $out['weak_subjects'][] = (string) $subject;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Recommendation: quiz signals failed - ' . $e->getMessage());
        }

        return $out;
    }

    /** Student ne pehle kin subjects ke tutors book kiye (history based interest) */
    private function historySubjects(int $studentId): array
    {
        return Booking::where('bookings.student_id', $studentId)
            ->whereIn('bookings.status', ['approved', 'completed', 'requested'])
            ->join('tutor', 'tutor.id', '=', 'bookings.tutor_id')
            ->distinct()
            ->pluck('tutor.subject_category')
            ->filter()
            ->values()
            ->all();
    }

    // =====================================================================
    //  EXPLANATIONS + META
    // =====================================================================

    private function buildReasons($t, array $features, string $source, array $prefs, array $quiz, array $doc, ?array $stat, int $bookings): array
    {
        $reasons = [];

        if (($features['subject'] ?? 0) >= 0.75) {
            $reasons[] = ['icon' => 'bi-book', 'text' => 'Teaches ' . $t->subject_category . ' - matches what you need'];
        } elseif (($features['subject'] ?? 0) >= 0.4) {
            $reasons[] = ['icon' => 'bi-book', 'text' => 'Partly matches your subject (' . $t->subject_category . ')'];
        }

        if (($features['weak_topics'] ?? 0) >= 0.5 && !empty($quiz['weak_topics'])) {
            $matched = $this->matchedWeakTopics($quiz['weak_topics'], $doc);
            if (!empty($matched)) {
                $reasons[] = ['icon' => 'bi-bullseye', 'text' => 'Covers your quiz weak areas: ' . implode(', ', array_slice($matched, 0, 3))];
            } else {
                $reasons[] = ['icon' => 'bi-bullseye', 'text' => 'Relevant to your quiz weak areas'];
            }
        }

        if (($features['goal'] ?? 0) >= 0.5) {
            $reasons[] = ['icon' => 'bi-flag', 'text' => 'Fits your learning goal'];
        }

        if (($features['budget'] ?? null) === 1.0) {
            $reasons[] = ['icon' => 'bi-cash-stack', 'text' => 'Rate $' . number_format((float) $t->hourly_rate, 2) . '/hr is within your budget'];
        } elseif (($features['budget'] ?? null) !== null && $features['budget'] < 0.5) {
            $reasons[] = ['icon' => 'bi-exclamation-circle', 'text' => 'Above your budget ($' . number_format((float) $t->hourly_rate, 2) . '/hr)'];
        }

        if (($features['language'] ?? null) === 1.0) {
            $reasons[] = ['icon' => 'bi-translate', 'text' => 'Teaches in ' . $prefs['language']];
        }

        if ($stat && $stat['count'] > 0) {
            $reasons[] = ['icon' => 'bi-star-fill', 'text' => 'Rated ' . number_format($stat['avg'], 1) . '/5 from ' . $stat['count'] . ' review' . ($stat['count'] > 1 ? 's' : '')];
        }

        if ((int) $t->experience_years >= 3) {
            $reasons[] = ['icon' => 'bi-award', 'text' => $t->experience_years . '+ years of experience'];
        }

        if ($source === 'similar_students') {
            $reasons[] = ['icon' => 'bi-people', 'text' => 'Liked by students with a similar profile or learning history'];
        } elseif ($source === 'own_history') {
            $reasons[] = ['icon' => 'bi-arrow-repeat', 'text' => 'You have learned with this tutor before'];
        } elseif ($bookings > 0) {
            $reasons[] = ['icon' => 'bi-graph-up-arrow', 'text' => 'Popular: booked ' . $bookings . ' time' . ($bookings > 1 ? 's' : '') . ' on MentorAI'];
        }

        if ($t->is_booked === 'yes') {
            $reasons[] = ['icon' => 'bi-clock-history', 'text' => 'Currently booked - may be unavailable right now'];
        }

        return $reasons;
    }

    /** Konse weak topics is tutor ke profile mein mile (kam az kam aadhe tokens) */
    private function matchedWeakTopics(array $weakTopics, array $docFields): array
    {
        $all = [];
        foreach ($docFields as $tokens) {
            foreach ($tokens as $tk) {
                $all[$tk] = true;
            }
        }
        $matched = [];
        foreach ($weakTopics as $topic) {
            $tk = $this->tokenize($topic);
            if (empty($tk)) {
                continue;
            }
            $hit = 0;
            foreach ($tk as $x) {
                if (isset($all[$x])) {
                    $hit++;
                }
            }
            if ($hit / count($tk) >= 0.5) {
                $matched[] = $topic;
            }
        }
        return $matched;
    }

    private function buildMeta(array $prefs, array $quiz, array $subjectTokens, string $subjectSource, int $neighbors, int $ownCount, string $cfMode = 'popularity', ?Student $profile = null, array $prefsUsed = []): array
    {
        return [
            'profile_used'    => (bool) $profile,
            'profile_percent' => $profile ? $profile->completeness() : 0,
            'profile_language' => $profile ? (string) $profile->preferred_language : '',
            'prefs_source'    => $prefsUsed,           // har pref: form | profile
            'weights'         => ['content' => $this->cfg['weight_content'], 'collaborative' => $this->cfg['weight_collaborative']],
            'prefs'           => $prefs,
            'subject_source'  => $subjectSource,         // search | quiz | history | profile | none
            'subject_tokens'  => $subjectTokens,
            'weak_topics'     => $quiz['weak_topics'] ?? [],
            'weak_subjects'   => $quiz['weak_subjects'] ?? [],
            'neighbors'       => $neighbors,
            'own_interactions'=> $ownCount,
            'cf_mode'         => $cfMode,                // similar_students | history | popularity
        ];
    }
}
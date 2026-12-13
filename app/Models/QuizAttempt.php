<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $table = 'quiz_attempts';

    protected $fillable = [
        'student_id',
        'subject',
        'quiz_type',
        'total_questions',
        'correct_answers',
        'wrong_answers',
        'unanswered',
        'score_percentage',
        'time_limit_minutes',
        'time_taken_seconds',
        'questions_data',
        'weak_topics',
        'recommended_tutor_ids',
        'status',
    ];

    /**
     * ✅ FIX: Yeh casts Laravel ko batati hain ke in columns ko 
     * JSON mein encode karke save karo aur read karte waqt decode karo.
     */
    protected $casts = [
        'questions_data'        => 'array',
        'weak_topics'           => 'array',
        'recommended_tutor_ids' => 'array',   // ← Yeh missing tha!
        'score_percentage'      => 'decimal:2',
    ];

    public function student()
    {
        return $this->belongsTo(Userr::class, 'student_id');
    }

    // Get performance trend for charts
    public static function getPerformanceTrend($studentId, $limit = 10)
    {
        return self::where('student_id', $studentId)
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get(['subject', 'score_percentage', 'created_at']);
    }

    // Get subject-wise performance
    public static function getSubjectWisePerformance($studentId)
    {
        return self::where('student_id', $studentId)
            ->selectRaw('subject, AVG(score_percentage) as avg_score, COUNT(*) as attempts')
            ->groupBy('subject')
            ->get();
    }
}
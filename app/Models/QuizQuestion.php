<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    use HasFactory;

    protected $table = 'quiz_questions';

    protected $fillable = [
        'subject',
        'topic',
        'question',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'explanation',
        'difficulty',
    ];

    // Get all unique subjects
    public static function getSubjects()
    {
        return self::select('subject')->distinct()->pluck('subject')->toArray();
    }

    // Get random questions for a subject
    public static function getRandomQuestions($subject, $count = 20)
    {
        return self::where('subject', $subject)
            ->inRandomOrder()
            ->limit($count)
            ->get();
    }

    // Get weak topics based on wrong answers
    public static function getWeakTopics($subject, $wrongQuestionIds)
    {
        if (empty($wrongQuestionIds)) {
            return [];
        }

        return self::whereIn('id', $wrongQuestionIds)
            ->select('topic')
            ->distinct()
            ->pluck('topic')
            ->toArray();
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $table = 'students';

    public const LEVELS = [
        'school'        => 'School (Matric / O-Level)',
        'intermediate'  => 'Intermediate (FSc / A-Level)',
        'undergraduate' => 'Undergraduate (BS)',
        'masters'       => 'Masters / MS',
        'professional'  => 'Working Professional',
    ];

    public const GOALS = [
        'exam_preparation' => 'Exam preparation',
        'homework_help'    => 'Homework / assignment help',
        'skill_building'   => 'Skill building',
        'job_interview'    => 'Job / interview preparation',
        'career_switch'    => 'Career switch',
        'other'            => 'Other',
    ];

    protected $fillable = [
        'user_id', 'academic_level', 'learning_goal', 'goal_details',
        'interests', 'preferred_language', 'budget_max',
        // AI Field Recommendation module
        'academic_scores', 'learning_style', 'career_goals', 'career_details',
    ];

    protected $casts = [
        'interests'       => 'array',
        'budget_max'      => 'float',
        'academic_scores' => 'array',
        'career_goals'    => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(Userr::class, 'user_id');
    }

    /** Profile kitna mukammal hai (0-100) */
    public function completeness(): int
    {
        $filled = 0;
        $filled += !empty($this->interests) ? 1 : 0;
        $filled += $this->preferred_language ? 1 : 0;
        $filled += $this->budget_max ? 1 : 0;
        $filled += $this->learning_goal ? 1 : 0;
        $filled += $this->academic_level ? 1 : 0;
        $filled += !empty($this->academic_scores) ? 1 : 0;   // field recommendation data
        $filled += $this->learning_style ? 1 : 0;
        $filled += !empty($this->career_goals) ? 1 : 0;
        return (int) round($filled / 8 * 100);
    }
}
<?php

/*
|--------------------------------------------------------------------------
| MentorAI - Hybrid Tutor Recommendation Settings
|--------------------------------------------------------------------------
| SRDS (Algorithm Viewpoint #3):  match = 0.6 * content + 0.4 * collaborative
| Sab numbers yahan se change ho sakte hain, code ko touch karne ki zaroorat nahi.
*/

return [

    // ---- Final hybrid formula (SRDS) ----
    'weight_content'       => 0.6,
    'weight_collaborative' => 0.4,

    // ---- Content-based: har feature ka wazan (andar se auto-normalise hota hai) ----
    'content_weights' => [
        'subject'      => 0.35,  // student ne jo subject maanga / tutor ka subject
        'weak_topics'  => 0.20,  // quiz mein kamzor topics tutor cover karta hai?
        'budget'       => 0.15,  // hourly rate budget mein hai?
        'language'     => 0.10,  // tutor ki language
        'rating'       => 0.10,  // bayesian average rating
        'experience'   => 0.05,  // saal ka tajurba
        'availability' => 0.05,  // is_booked = no
        'goal'         => 0.07,  // student profile: learning goal tutor se match?
        'level'        => 0.03,  // student profile: academic level vs tutor qualification
    ],

    // Tutor document ke fields ka wazan (keyword kis field mein mila?)
    'field_weights' => [
        'subject_category' => 1.0,
        'specialization'   => 0.9,
        'profile_name'     => 0.9,
        'teaching_topics'  => 0.8,
        'qualification'    => 0.5,
        'description'      => 0.5,
    ],

    // ---- Rating (Bayesian average) ----
    'rating_prior_mean'   => 3.5,  // naye tutor ko neutral samjho
    'rating_prior_weight' => 3,    // itne "virtual reviews"

    // ---- Experience: itne saal pe full marks ----
    'experience_cap_years' => 10,

    // ---- Collaborative filtering ----
    'interaction_weights' => [      // booking status -> interaction strength (0..1)
        'completed' => 1.0,
        'approved'  => 0.8,
        'requested' => 0.4,
    ],
    'cf_neighbors'    => 10,   // top-k similar students
    'cf_min_sim'      => 0.10, // isse kam similarity ignore
    'popularity_cap'  => 10,   // itni bookings pe popularity full
    'own_history_mix' => 0.5,  // student ne khud tutor se parha ho to uska wazan

    // ---- Student profile ----
    'profile_sim_scale' => 0.8,  // profile-based similar students ka wazan (history similarity ke muqable)

    // learning_goal preset -> keywords (tutor ki description/topics mein dhoondhe jate hain)
    'goal_keywords' => [
        'exam_preparation' => 'exam preparation revision',
        'homework_help'    => 'assignment homework help',
        'skill_building'   => 'skill practical project',
        'job_interview'    => 'interview job career',
        'career_switch'    => 'career professional',
        'other'            => '',
    ],

    // academic_level -> tutor ka kam az kam qualification tier (1=other, 2=BS, 3=MS, 4=PhD)
    'level_min_tier' => [
        'school'        => 1,
        'intermediate'  => 2,
        'undergraduate' => 2,
        'masters'       => 3,
        'professional'  => 3,
    ],

    // ---- Quiz ----
    'weak_subject_threshold' => 60, // avg score isse kam => weak subject
    'quiz_attempts_lookback' => 20,

    // ---- Recommendation page ke Subject dropdown (SIRF yeh subjects) ----
    // Yeh wohi 10 subjects hain jo Tutor profile form aur Quiz mein hain (ek hi list = ek hi spelling).
    'subjects' => [
        'Artificial Intelligence',
        'Data Structures & Algorithms',
        'Data Science',
        'Machine Learning',
        'Web Development',
        'Programming Fundamentals',
        'Database Systems',
        'Computer Networks',
        'Operating Systems',
        'Computer Science',
    ],

    // ---- UI ----
    'default_limit' => 12,
];
<?php

/*
|--------------------------------------------------------------------------
| MentorAI - AI Field Recommendation Settings
|--------------------------------------------------------------------------
| SRDS (Algorithm Viewpoint #10): RecommendField(student_id)
|
| Student ke 5 signals -> har field ka score:
|   academic scores, quiz results, interests, career goals, learning style
|
| Sab numbers yahan se change ho sakte hain, code ko touch karne ki zaroorat nahi.
*/

return [

    // ---- Har signal ka wazan (jo signal available na ho wo auto drop hota hai, baqi normalise) ----
    'weights' => [
        'academic'  => 0.30,   // school/college marks
        'quiz'      => 0.25,   // MentorAI quizzes ka result
        'interests' => 0.20,   // student ne jo subjects pasand kiye
        'career'    => 0.15,   // career goal
        'style'     => 0.10,   // learning style
    ],

    // Quiz score ko 50% (neutral) ki taraf kheenchne ka wazan (1 quiz = bharosa kam)
    'quiz_prior_weight'  => 1,
    'quiz_lookback'      => 30,    // aakhri kitne attempts dekhne hain

    // Interest: field ka "related" field pasand ho to kitne marks
    'interest_related_score' => 0.4,
    'interest_keyword_score' => 0.8,

    // Kitne top fields ke saath tutors dikhane hain
    'tutor_fields_count'   => 3,
    'tutors_per_field'     => 3,
    // Tutor tab dikhane ke liye minimum subject-match (TutorRecommendationService ka 'subject' feature)
    'tutor_min_subject_match' => 0.4,

    // AI (Gemini/Groq) se explanation ko natural banana (fail ho to rule-based text hi rahega)
    'use_llm_explanation' => true,

    // ---- Student ke input options ----

    // Academic marks: student SIRF project ke wohi 10 subjects ke marks (%) dalta hai (jo parh chuka ho).
    // Yeh wohi list hai jo Tutor form, Quiz aur Recommendation page mein hai.
    'academic_subjects' => [
        'Artificial Intelligence' => 'Artificial Intelligence',
        'Data Structures & Algorithms' => 'Data Structures & Algorithms',
        'Data Science' => 'Data Science',
        'Machine Learning' => 'Machine Learning',
        'Web Development' => 'Web Development',
        'Programming Fundamentals' => 'Programming Fundamentals',
        'Database Systems' => 'Database Systems',
        'Computer Networks' => 'Computer Networks',
        'Operating Systems' => 'Operating Systems',
        'Computer Science' => 'Computer Science',
    ],

    'learning_styles' => [
        'visual'   => ['label' => 'Visual',        'icon' => 'bi-easel',          'hint' => 'Diagrams, videos, charts'],
        'hands_on' => ['label' => 'Hands-on',      'icon' => 'bi-tools',          'hint' => 'Practice, projects, building things'],
        'reading'  => ['label' => 'Reading',       'icon' => 'bi-book',           'hint' => 'Notes, books, documentation'],
        'logical'  => ['label' => 'Problem-solving', 'icon' => 'bi-puzzle',       'hint' => 'Puzzles, proofs, step-by-step logic'],
    ],

    'career_goals' => [
        'ai_engineer'       => 'AI / Machine Learning Engineer',
        'data_analyst'      => 'Data Scientist / Analyst',
        'software_engineer' => 'Software Engineer',
        'web_developer'     => 'Web / App Developer',
        'database_admin'    => 'Database / Backend Engineer',
        'network_engineer'  => 'Network / Security Engineer',
        'systems_engineer'  => 'Systems / OS Engineer',
        'researcher'        => 'Researcher / Academia',
        'freelancer'        => 'Freelancer / Startup Founder',
    ],

    // ---- Fields (SIRF yeh 10 - Tutor form, Quiz aur Recommendation page wali wohi list) ----
    //  academic : is field ke score mein kin subjects ke marks kitna kaam karte hain (apna subject + related; sum = 1.0)
    //  style    : learning style ka fit (0..1)
    //  careers  : career goal ka fit (0..1)
    //  related  : milte julte fields (interest ke liye)
    //  keywords : student ke custom interests / career details mein yeh lafz mile to match
    'fields' => [

        'Artificial Intelligence' => [
            'icon'     => 'bi-robot',
            'summary'  => 'Building machines that can reason, perceive and make decisions.',
            'academic' => ['Artificial Intelligence' => 0.35, 'Machine Learning' => 0.20, 'Data Structures & Algorithms' => 0.15, 'Programming Fundamentals' => 0.15, 'Data Science' => 0.10, 'Computer Science' => 0.05],
            'style'    => ['logical' => 0.9, 'hands_on' => 0.7, 'reading' => 0.7, 'visual' => 0.6],
            'careers'  => ['ai_engineer' => 1.0, 'researcher' => 0.8, 'data_analyst' => 0.6, 'software_engineer' => 0.4, 'freelancer' => 0.3],
            'related'  => ['Machine Learning', 'Data Science'],
            'keywords' => ['ai', 'artificial', 'chatgpt', 'robot', 'neural', 'deep learning', 'nlp', 'vision'],
            'jobs'     => ['AI Engineer', 'Research Scientist', 'NLP Engineer', 'Robotics Engineer'],
        ],

        'Data Structures & Algorithms' => [
            'icon'     => 'bi-diagram-3',
            'summary'  => 'The core of problem-solving: organising data and writing efficient algorithms.',
            'academic' => ['Data Structures & Algorithms' => 0.40, 'Programming Fundamentals' => 0.30, 'Computer Science' => 0.15, 'Database Systems' => 0.10, 'Operating Systems' => 0.05],
            'style'    => ['logical' => 1.0, 'hands_on' => 0.8, 'visual' => 0.6, 'reading' => 0.5],
            'careers'  => ['software_engineer' => 1.0, 'systems_engineer' => 0.5, 'ai_engineer' => 0.4, 'researcher' => 0.4, 'web_developer' => 0.4, 'freelancer' => 0.3],
            'related'  => ['Programming Fundamentals', 'Computer Science'],
            'keywords' => ['dsa', 'algorithm', 'data structure', 'leetcode', 'competitive', 'coding interview'],
            'jobs'     => ['Software Engineer', 'Backend Developer', 'Competitive Programmer', 'Algorithm Engineer'],
        ],

        'Data Science' => [
            'icon'     => 'bi-bar-chart-line',
            'summary'  => 'Finding patterns and stories in data using statistics and programming.',
            'academic' => ['Data Science' => 0.35, 'Machine Learning' => 0.20, 'Database Systems' => 0.20, 'Programming Fundamentals' => 0.15, 'Artificial Intelligence' => 0.10],
            'style'    => ['visual' => 0.9, 'logical' => 0.8, 'hands_on' => 0.7, 'reading' => 0.6],
            'careers'  => ['data_analyst' => 1.0, 'ai_engineer' => 0.6, 'researcher' => 0.5, 'freelancer' => 0.4, 'database_admin' => 0.4],
            'related'  => ['Machine Learning', 'Database Systems', 'Artificial Intelligence'],
            'keywords' => ['data science', 'analytics', 'statistics', 'visualization', 'pandas', 'power bi', 'tableau', 'data analyst'],
            'jobs'     => ['Data Scientist', 'Data Analyst', 'Business Intelligence Analyst', 'Data Engineer'],
        ],

        'Machine Learning' => [
            'icon'     => 'bi-cpu',
            'summary'  => 'Teaching computers to learn from data to predict and classify.',
            'academic' => ['Machine Learning' => 0.35, 'Artificial Intelligence' => 0.20, 'Data Science' => 0.20, 'Programming Fundamentals' => 0.15, 'Data Structures & Algorithms' => 0.10],
            'style'    => ['logical' => 0.9, 'hands_on' => 0.8, 'visual' => 0.6, 'reading' => 0.6],
            'careers'  => ['ai_engineer' => 1.0, 'data_analyst' => 0.7, 'researcher' => 0.7, 'software_engineer' => 0.4],
            'related'  => ['Artificial Intelligence', 'Data Science'],
            'keywords' => ['ml', 'machine learning', 'prediction', 'scikit', 'tensorflow', 'pytorch'],
            'jobs'     => ['Machine Learning Engineer', 'MLOps Engineer', 'Applied Scientist', 'Data Scientist'],
        ],

        'Web Development' => [
            'icon'     => 'bi-globe2',
            'summary'  => 'Designing and building websites and web apps people use every day.',
            'academic' => ['Web Development' => 0.40, 'Programming Fundamentals' => 0.25, 'Database Systems' => 0.20, 'Computer Science' => 0.10, 'Computer Networks' => 0.05],
            'style'    => ['visual' => 1.0, 'hands_on' => 1.0, 'logical' => 0.6, 'reading' => 0.5],
            'careers'  => ['web_developer' => 1.0, 'freelancer' => 0.9, 'software_engineer' => 0.7, 'database_admin' => 0.4],
            'related'  => ['Programming Fundamentals', 'Database Systems'],
            'keywords' => ['web', 'html', 'css', 'javascript', 'react', 'laravel', 'php', 'frontend', 'website'],
            'jobs'     => ['Frontend Developer', 'Full-Stack Developer', 'Web Designer', 'Freelance Web Developer'],
        ],

        'Programming Fundamentals' => [
            'icon'     => 'bi-code-slash',
            'summary'  => 'The starting point of every tech career: logic, syntax and thinking like a programmer.',
            'academic' => ['Programming Fundamentals' => 0.50, 'Data Structures & Algorithms' => 0.20, 'Computer Science' => 0.20, 'Web Development' => 0.10],
            'style'    => ['hands_on' => 1.0, 'logical' => 0.8, 'visual' => 0.6, 'reading' => 0.6],
            'careers'  => ['software_engineer' => 1.0, 'web_developer' => 0.7, 'ai_engineer' => 0.4, 'systems_engineer' => 0.4, 'database_admin' => 0.4, 'freelancer' => 0.4],
            'related'  => ['Data Structures & Algorithms', 'Computer Science', 'Web Development'],
            'keywords' => ['programming', 'coding', 'c++', 'python', 'java', 'oop', 'beginner'],
            'jobs'     => ['Junior Software Developer', 'Programmer', 'Automation Engineer', 'Software Tester'],
        ],

        'Database Systems' => [
            'icon'     => 'bi-database',
            'summary'  => 'Storing, organising and querying data safely and quickly.',
            'academic' => ['Database Systems' => 0.40, 'Programming Fundamentals' => 0.20, 'Data Structures & Algorithms' => 0.15, 'Computer Science' => 0.15, 'Data Science' => 0.10],
            'style'    => ['logical' => 0.8, 'reading' => 0.8, 'hands_on' => 0.7, 'visual' => 0.6],
            'careers'  => ['database_admin' => 1.0, 'software_engineer' => 0.6, 'data_analyst' => 0.6, 'systems_engineer' => 0.4],
            'related'  => ['Data Science', 'Web Development'],
            'keywords' => ['database', 'sql', 'mysql', 'dbms', 'query', 'backend', 'oracle'],
            'jobs'     => ['Database Administrator', 'Backend Developer', 'Data Engineer', 'SQL Developer'],
        ],

        'Computer Networks' => [
            'icon'     => 'bi-hdd-network',
            'summary'  => 'How computers talk to each other: the internet, routing and network security.',
            'academic' => ['Computer Networks' => 0.45, 'Operating Systems' => 0.25, 'Computer Science' => 0.15, 'Programming Fundamentals' => 0.15],
            'style'    => ['hands_on' => 1.0, 'visual' => 0.8, 'logical' => 0.7, 'reading' => 0.6],
            'careers'  => ['network_engineer' => 1.0, 'systems_engineer' => 0.7, 'software_engineer' => 0.3],
            'related'  => ['Operating Systems'],
            'keywords' => ['network', 'cisco', 'ccna', 'security', 'cyber', 'router', 'hacking', 'wifi'],
            'jobs'     => ['Network Engineer', 'Cybersecurity Analyst', 'Cloud/Network Administrator', 'IT Support Engineer'],
        ],

        'Operating Systems' => [
            'icon'     => 'bi-motherboard',
            'summary'  => 'What happens inside a computer: processes, memory, files and scheduling.',
            'academic' => ['Operating Systems' => 0.40, 'Computer Science' => 0.20, 'Data Structures & Algorithms' => 0.15, 'Computer Networks' => 0.15, 'Programming Fundamentals' => 0.10],
            'style'    => ['logical' => 0.9, 'hands_on' => 0.8, 'reading' => 0.7, 'visual' => 0.5],
            'careers'  => ['systems_engineer' => 1.0, 'network_engineer' => 0.5, 'software_engineer' => 0.6, 'researcher' => 0.4],
            'related'  => ['Computer Networks', 'Computer Science'],
            'keywords' => ['os', 'linux', 'kernel', 'operating system', 'unix', 'embedded'],
            'jobs'     => ['Systems Engineer', 'Linux Administrator', 'Kernel/Embedded Developer', 'DevOps Engineer'],
        ],

        'Computer Science' => [
            'icon'     => 'bi-pc-display',
            'summary'  => 'A broad, balanced foundation across all of computing - a great first choice.',
            'academic' => ['Computer Science' => 0.30, 'Programming Fundamentals' => 0.20, 'Data Structures & Algorithms' => 0.20, 'Operating Systems' => 0.10, 'Database Systems' => 0.10, 'Computer Networks' => 0.10],
            'style'    => ['logical' => 0.8, 'hands_on' => 0.8, 'reading' => 0.7, 'visual' => 0.7],
            'careers'  => ['software_engineer' => 0.7, 'researcher' => 0.7, 'ai_engineer' => 0.5, 'web_developer' => 0.5, 'systems_engineer' => 0.5, 'database_admin' => 0.4, 'network_engineer' => 0.4, 'data_analyst' => 0.4, 'freelancer' => 0.4],
            'related'  => ['Programming Fundamentals', 'Data Structures & Algorithms'],
            'keywords' => ['computer science', 'cs', 'bscs', 'technology', 'software'],
            'jobs'     => ['Software Engineer', 'Systems Analyst', 'IT Consultant', 'Researcher'],
        ],
    ],
];
<?php
/**
 * Adds the "Field Recommendation" tab to the sidebar of all student pages.
 * How to run it (from the project root):   php add_field_recommendation_link.php
 * Running it again will not create a duplicate link.
 */

$views = __DIR__ . '/resources/views/';
$route = 'student.field.recommendation';

// Link "Quiz & Analysis" wali line ke baad lagta hai (har student page mein yeh line maujood hai)
$marker = '/bi bi-pencil-square me-2"><\/i> Quiz (&amp;|&) Analysis/';

$files = [
    'dashboard/student.blade.php',
    'Student/profile.blade.php',
    'Student/recommendations.blade.php',
    'Student/find-tutors.blade.php',
    'Student/allprofiles.blade.php',
    'Student/my-sessions.blade.php',
    'Student/messages.blade.php',
    'Student/payment.blade.php',
    'Student/quiz-analysis.blade.php',
    'quiz.blade.php',
    'complaints/layout.blade.php',
];

foreach ($files as $rel) {
    $path = $views . $rel;
    if (!file_exists($path)) { echo "MISSING  $rel\n"; continue; }

    $content = file_get_contents($path);
    if (strpos($content, "route('$route')") !== false) { echo "already  $rel\n"; continue; }

    $lines = preg_split('/(?<=\n)/', $content);   // line endings (\r\n / \n) safe rehti hain
    $done = false;
    foreach ($lines as $i => $line) {
        if (preg_match($marker, $line)) {
            $nl  = (substr($line, -2) === "\r\n") ? "\r\n" : "\n";
            $new = '                <li class="nav-item"><a class="nav-link" href="{{ route(\'' . $route . '\') }}"><i class="bi bi-compass me-2"></i> Field Recommendation</a></li>' . $nl;
            array_splice($lines, $i + 1, 0, [$new]);
            $done = true;
            break;
        }
    }

    if ($done) {
        file_put_contents($path, implode('', $lines));
        echo "added    $rel\n";
    } else {
        echo "NOT FOUND (please add it manually)  $rel\n";
    }
}
echo "\nDone.\n";

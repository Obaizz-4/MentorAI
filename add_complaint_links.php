<?php
/**
 * Adds the "Complaints" link to the sidebar of all student / tutor / admin pages.
 * How to run it (from the project root):   php add_complaint_links.php
 * Running it again will not create a duplicate link.
 */

$views = __DIR__ . '/resources/views/';

$targets = [
    // [route, marker (regex of the line after which the link is inserted), files]
    ['complaints.index', '/student\.payments\'\) \}\}"><i class="bi bi-wallet2/', [
        'Student/payment.blade.php', 'Student/profile.blade.php', 'Student/find-tutors.blade.php',
        'Student/messages.blade.php', 'Student/my-sessions.blade.php', 'Student/recommendations.blade.php',
        'Student/allprofiles.blade.php', 'dashboard/student.blade.php', 'quiz.blade.php',
    ]],
    ['complaints.index', '/tutor\.earning\'\)\s*\}\}"><i class="bi bi-wallet2/', [
        'Tutor/tutor-earnings.blade.php', 'Tutor/booking_requests.blade.php', 'Tutor/tutor_profiles.blade.php',
        'Tutor/messages.blade.php', 'Tutor/tutor-reviews.blade.php', 'Tutor/my_bookings.blade.php',
        'dashboard/tutor.blade.php',
    ]],
    ['admin.complaints.index', '/admin\.tutor\.verification\'\)\s*\}\}"><i class="bi bi-person-badge/', [
        'Admin/tutor-verification.blade.php', 'dashboard/Admin.blade.php',
    ]],
];

foreach ($targets as [$route, $marker, $files]) {
    foreach ($files as $rel) {
        $path = $views . $rel;
        if (!file_exists($path)) { echo "MISSING  $rel\n"; continue; }

        $content = file_get_contents($path);
        if (strpos($content, "route('$route')") !== false) { echo "already  $rel\n"; continue; }

        $lines = preg_split('/(?<=\n)/', $content);   // keeps the line endings (\r\n / \n) safe
        $done = false;
        foreach ($lines as $i => $line) {
            if (preg_match($marker, $line)) {
                $nl = (substr($line, -2) === "\r\n") ? "\r\n" : "\n";
                $new = '                <li class="nav-item"><a class="nav-link" href="{{ route(\'' . $route . '\') }}"><i class="bi bi-shield-exclamation me-2"></i> Complaints</a></li>' . $nl;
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
}
echo "\nDone.\n";

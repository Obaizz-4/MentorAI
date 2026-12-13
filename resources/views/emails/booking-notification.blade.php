<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5ff; margin: 0; padding: 30px; }
        .container { max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(79,70,229,0.12); }
        .header { background: linear-gradient(135deg, #1e293b, #0f172a); padding: 30px; text-align: center; }
        .header h1 { color: #a78bfa; margin: 0; font-size: 26px; }
        .header p  { color: #cbd5e1; margin: 6px 0 0; font-size: 13px; }
        .body { padding: 32px 38px; }
        .body p { color: #334155; font-size: 15px; line-height: 1.7; margin: 0 0 14px; }
        .tag { display: inline-block; font-weight: 700; font-size: 12px; letter-spacing: .06em; padding: 4px 12px; border-radius: 999px; }
        .tag-info { background: #dbeafe; color: #1d4ed8; }
        .tag-ok   { background: #dcfce7; color: #166534; }
        .tag-bad  { background: #fee2e2; color: #b91c1c; }
        .info { background: #f8fafc; border-left: 4px solid #4f46e5; border-radius: 4px; padding: 12px 16px; font-size: 14px; color: #334155; margin: 16px 0; line-height: 1.8; }
        .reason { background: #fef2f2; border-left: 4px solid #ef4444; border-radius: 4px; padding: 12px 16px; font-size: 14px; color: #7f1d1d; margin: 16px 0; line-height: 1.7; }
        .btn-wrap { text-align: center; margin: 26px 0; }
        .btn { display: inline-block; background: linear-gradient(135deg,#4f46e5,#7c3aed); color: #ffffff !important; text-decoration: none; padding: 14px 36px; border-radius: 50px; font-size: 15px; font-weight: 600; }
        .footer { border-top: 1px solid #e2e8f0; padding: 18px 38px; text-align: center; font-size: 12px; color: #94a3b8; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🤖 MentorAI</h1>
        <p>AI-powered global tutoring platform</p>
    </div>
    <div class="body">

        @if($type === 'new_request_tutor')
            <p><span class="tag tag-info">● NEW BOOKING REQUEST</span></p>
            <p>Hi <strong>{{ $tutorUser }}</strong>,</p>
            <p>You have a new booking request from <strong>{{ $studentName }}</strong> for your <strong>{{ $subjectName }}</strong> profile ({{ $tutorName }}). Please review the details below and accept or reject the request from your dashboard.</p>
        @elseif($type === 'request_sent_student')
            <p><span class="tag tag-ok">● REQUEST SENT</span></p>
            <p>Hi <strong>{{ $studentName }}</strong>,</p>
            <p>Your booking request has been sent to <strong>{{ $tutorName }}</strong>. You will get an email as soon as the tutor accepts or rejects it.</p>
        @elseif($type === 'rejected_student')
            <p><span class="tag tag-bad">● REQUEST NOT ACCEPTED</span></p>
            <p>Hi <strong>{{ $studentName }}</strong>,</p>
            <p>Unfortunately <strong>{{ $tutorName }}</strong> could not accept your booking request. You are welcome to choose another tutor or send a new request for different dates.</p>
        @else
            <p><span class="tag tag-bad">● REQUEST REJECTED</span></p>
            <p>Hi <strong>{{ $tutorUser }}</strong>,</p>
            <p>You rejected the booking request from <strong>{{ $studentName }}</strong>. The student has been informed with the reason you provided.</p>
        @endif

        @if(in_array($type, ['rejected_student', 'rejected_tutor']) && !empty($reason))
            <div class="reason">
                <strong>Reason for not accepting the booking:</strong><br>
                {{ $reason }}
            </div>
        @endif

        <div class="info">
            <strong>Student:</strong> {{ $studentName }}<br>
            <strong>Tutor profile:</strong> {{ $tutorName }} ({{ $subjectName }})<br>
            @if(!empty($topic))<strong>Topic:</strong> {{ $topic }}<br>@endif
            <strong>Dates:</strong> {{ $startDate }} - {{ $endDate }} ({{ $totalDays }} {{ $totalDays == 1 ? 'day' : 'days' }}{{ (!empty($duration) && $duration !== $totalDays . ($totalDays == 1 ? ' day' : ' days')) ? ' / ' . $duration : '' }})<br>
            <strong>Amount:</strong> {{ $currency }} {{ number_format((float) $amount, 2) }}
            @if(!empty($studentMsg) && in_array($type, ['new_request_tutor', 'request_sent_student']))
                <br><strong>Student message:</strong> {{ $studentMsg }}
            @endif
        </div>

        <div class="btn-wrap">
            <a href="{{ $url }}" class="btn">
                @if($type === 'new_request_tutor' || $type === 'rejected_tutor') Open Booking Requests
                @elseif($type === 'request_sent_student') Open My Bookings
                @else Find Another Tutor @endif
            </a>
        </div>
        <p style="font-size:12px;color:#94a3b8;">You must be logged in to MentorAI to open this link.</p>
    </div>
    <div class="footer">&copy; {{ date('Y') }} MentorAI. You received this email because of activity on your MentorAI account.</div>
</div>
</body>
</html>
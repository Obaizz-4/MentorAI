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
        .tag-warn { background: #fef3c7; color: #92400e; }
        .tag-ok   { background: #dcfce7; color: #166534; }
        .tag-bad  { background: #fee2e2; color: #b91c1c; }
        .info { background: #f8fafc; border-left: 4px solid #4f46e5; border-radius: 4px; padding: 12px 16px; font-size: 14px; color: #334155; margin: 16px 0; line-height: 1.8; }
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

        @if($type === 'pay_request')
            <p><span class="tag tag-warn">● PAYMENT REQUIRED</span></p>
            <p>Hi <strong>{{ $studentName }}</strong>,</p>
            <p><strong>{{ $tutorName }}</strong> has accepted your booking request. To confirm your sessions please complete the payment <strong>before {{ $dueAt }}</strong>. If the payment is not received in time, the request is cancelled automatically.</p>
        @elseif($type === 'paid_student')
            <p><span class="tag tag-ok">● PAYMENT RECEIVED</span></p>
            <p>Hi <strong>{{ $studentName }}</strong>,</p>
            <p>Thank you! Your payment was received and your sessions with <strong>{{ $tutorName }}</strong> are confirmed. You can join each class from <em>My Sessions</em> when it starts.</p>
        @elseif($type === 'paid_tutor')
            <p><span class="tag tag-ok">● CLASS CONFIRMED</span></p>
            <p>Hi <strong>{{ $tutorName }}</strong>,</p>
            <p><strong>{{ $studentName }}</strong> has paid for the booking you accepted. The class is now confirmed and appears in <em>My Bookings</em>. Your share after the platform fee: <strong>{{ $currency }} {{ number_format((float) $tutorAmount, 2) }}</strong>.</p>
        @elseif($type === 'expired_student')
            <p><span class="tag tag-bad">● REQUEST CANCELLED</span></p>
            <p>Hi <strong>{{ $studentName }}</strong>,</p>
            <p>Your booking with <strong>{{ $tutorName }}</strong> was cancelled automatically because the payment was not received within the allowed time. You are welcome to send a new request any time.</p>
        @else
            <p><span class="tag tag-bad">● REQUEST CANCELLED</span></p>
            <p>Hi <strong>{{ $tutorName }}</strong>,</p>
            <p>The booking request from <strong>{{ $studentName }}</strong> was cancelled automatically because the student did not pay in time. Your schedule for those dates is free again.</p>
        @endif

        <div class="info">
            <strong>Subject:</strong> {{ $subjectName }}<br>
            @if(!empty($topic))<strong>Topic:</strong> {{ $topic }}<br>@endif
            <strong>Dates:</strong> {{ $startDate }} - {{ $endDate }} ({{ $totalDays }} days)<br>
            <strong>Amount:</strong> {{ $currency }} {{ number_format((float) $amount, 2) }}
            @if(!empty($reference))<br><strong>Reference:</strong> {{ $reference }}@endif
        </div>

        <div class="btn-wrap">
            <a href="{{ $url }}" class="btn">
                @if($type === 'pay_request') Pay Now
                @elseif($type === 'paid_student') Open My Sessions
                @elseif($type === 'expired_student') Find a Tutor
                @else Open My Bookings @endif
            </a>
        </div>
        <p style="font-size:12px;color:#94a3b8;">You must be logged in to MentorAI to open this link.</p>
    </div>
    <div class="footer">&copy; {{ date('Y') }} MentorAI. You received this email because of activity on your MentorAI account.</div>
</div>
</body>
</html>
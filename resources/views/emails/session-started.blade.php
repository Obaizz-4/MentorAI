<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5ff; margin: 0; padding: 30px; }
        .container { max-width: 580px; margin: 0 auto; background: #ffffff;
                     border-radius: 16px; overflow: hidden;
                     box-shadow: 0 4px 20px rgba(79,70,229,0.12); }
        .header { background: linear-gradient(135deg, #1e293b, #0f172a);
                  padding: 32px; text-align: center; }
        .header h1 { color: #a78bfa; margin: 0; font-size: 28px; }
        .header p  { color: #cbd5e1; margin: 6px 0 0; font-size: 14px; }
        .body { padding: 36px 40px; }
        .body p { color: #334155; font-size: 15px; line-height: 1.7; margin: 0 0 16px; }
        .live { display: inline-block; background: #fee2e2; color: #b91c1c; font-weight: 700;
                font-size: 12px; letter-spacing: .06em; padding: 4px 12px; border-radius: 999px; }
        .info { background: #f8fafc; border-left: 4px solid #4f46e5; border-radius: 4px;
                padding: 12px 16px; font-size: 14px; color: #334155; margin: 16px 0; }
        .btn-wrap { text-align: center; margin: 28px 0; }
        .btn { display: inline-block; background: linear-gradient(135deg,#10b981,#059669);
               color: #ffffff !important; text-decoration: none; padding: 14px 36px;
               border-radius: 50px; font-size: 15px; font-weight: 600; letter-spacing: 0.3px; }
        .url-box { background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px;
                   padding: 12px 16px; margin: 16px 0; word-break: break-all;
                   font-size: 13px; color: #4f46e5; }
        .footer { border-top: 1px solid #e2e8f0; padding: 20px 40px;
                  text-align: center; font-size: 12px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🤖 MentorAI</h1>
            <p>AI-powered global tutoring platform</p>
        </div>
        <div class="body">
            <p><span class="live">● LIVE NOW</span></p>
            <p>Hi <strong>{{ $student->name }}</strong>,</p>
            <p>
                Your class has started and <strong>{{ $tutorName }}</strong> is waiting for you in the video room.
                Please join now so you do not miss your session.
            </p>

            <div class="info">
                <strong>Subject:</strong> {{ $subject_ }}<br>
                @if(!empty($topic))<strong>Topic:</strong> {{ $topic }}<br>@endif
                <strong>Tutor:</strong> {{ $tutorName }}
            </div>

            <div class="btn-wrap">
                <a href="{{ $joinUrl }}" class="btn">Join Class Now</a>
            </div>

            <p style="font-size:13px;color:#64748b;">If the button does not work, copy this link into your browser (you must be logged in to MentorAI):</p>
            <div class="url-box">{{ $joinUrl }}</div>

            <p style="font-size:13px;color:#64748b;">
                Tip: allow camera and microphone access when your browser asks.
            </p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} MentorAI. You received this email because you booked a session on MentorAI.
        </div>
    </div>
</body>
</html>
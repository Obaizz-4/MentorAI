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
        .btn-wrap { text-align: center; margin: 28px 0; }
        .btn { display: inline-block; background: linear-gradient(135deg,#4f46e5,#7c3aed);
               color: #ffffff !important; text-decoration: none; padding: 14px 36px;
               border-radius: 50px; font-size: 15px; font-weight: 600;
               letter-spacing: 0.3px; }
        .url-box { background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px;
                   padding: 12px 16px; margin: 16px 0; word-break: break-all;
                   font-size: 13px; color: #4f46e5; }
        .note { background: #f8fafc; border-left: 4px solid #4f46e5; border-radius: 4px;
                padding: 12px 16px; font-size: 13px; color: #64748b; margin-top: 20px; }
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
            <p>Hi <strong>{{ $user->name }}</strong>,</p>
            <p>
                Welcome to MentorAI! You registered as a
                <strong>{{ ucfirst($user->role) }}</strong>.
                Please verify your email address to activate your account.
            </p>

            {{-- Button --}}
            <div class="btn-wrap">
                <a href="{{ $verificationUrl }}" class="btn" target="_blank">
                    ✅ Verify My Email
                </a>
            </div>

            {{-- Plain URL box (for email clients that block buttons) --}}
            <p style="color:#64748b; font-size:13px; text-align:center; margin-bottom:6px;">
                Button kaam na kare to ye link copy karke browser mein paste karein:
            </p>
            <div class="url-box">
                <a href="{{ $verificationUrl }}" style="color:#4f46e5;">
                    {{ $verificationUrl }}
                </a>
            </div>

            <div class="note">
                This link will expire in <strong>24 hours</strong>.
                If you did not create this account, you can safely ignore this email.
            </div>
        </div>
        <div class="footer">
            © {{ date('Y') }} MentorAI · hello@mentorai.education
        </div>
    </div>
</body>
</html>
@php
    $meta   = $complaint->statusMeta();
    $b      = $complaint->booking;
    $tutor  = $b?->tutor;
    $titles = [
        'filed_confirmation' => ['Complaint received', 'We have received your complaint. An admin will review it shortly.'],
        'filed_against'      => ['A complaint has been filed against you', 'A complaint has been filed against you. It is now with an admin who will investigate it. You can open the complaint page and add your response.'],
        'admin_new'          => ['New complaint needs review', 'A new complaint has been filed on the platform. Please review it and update its status.'],
        'status_update'      => ['Complaint status updated', 'An admin has updated the status of this complaint.'],
        'party_reply'        => ['New reply on a complaint', 'One of the parties has added a new response / message to this complaint.'],
    ];
    [$title, $intro] = $titles[$type] ?? ['Complaint update', ''];
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body{font-family:Arial,sans-serif;background:#f1f5ff;margin:0;padding:30px;}
    .container{max-width:600px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(79,70,229,.12);}
    .header{background:linear-gradient(135deg,#1e293b,#0f172a);padding:28px;text-align:center;}
    .header h1{color:#a78bfa;margin:0;font-size:26px;}
    .header p{color:#cbd5e1;margin:6px 0 0;font-size:13px;}
    .body{padding:32px 36px;}
    .body p{color:#334155;font-size:15px;line-height:1.7;margin:0 0 14px;}
    h2{color:#0f172a;font-size:20px;margin:0 0 12px;}
    .badge{display:inline-block;padding:5px 14px;border-radius:50px;font-size:12px;font-weight:bold;}
    table.info{width:100%;border-collapse:collapse;margin:18px 0;font-size:14px;}
    table.info td{padding:9px 12px;border-bottom:1px solid #e2e8f0;color:#334155;vertical-align:top;}
    table.info td.k{width:36%;color:#64748b;font-weight:bold;background:#f8fafc;}
    .note{background:#f8fafc;border-left:4px solid #4f46e5;border-radius:4px;padding:12px 16px;font-size:14px;color:#334155;margin:16px 0;}
    .btn-wrap{text-align:center;margin:26px 0 8px;}
    .btn{display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff !important;text-decoration:none;padding:13px 34px;border-radius:50px;font-size:15px;font-weight:600;}
    .footer{border-top:1px solid #e2e8f0;padding:18px 36px;text-align:center;font-size:12px;color:#94a3b8;}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🤖 MentorAI</h1>
        <p>Complaint Management</p>
    </div>
    <div class="body">
        <p>Hi <strong>{{ $recipient->name }}</strong>,</p>
        <h2>{{ $title }}</h2>
        <p>{{ $intro }}</p>

        <p>
            Current status:
            <span class="badge" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }};">{{ $meta['label'] }}</span>
        </p>

        <table class="info">
            <tr><td class="k">Complaint No</td><td>{{ $complaint->complaint_no }}</td></tr>
            <tr><td class="k">Filed by</td><td>{{ $complaint->complainant?->name }} ({{ ucfirst($complaint->complainant_role) }})</td></tr>
            <tr><td class="k">Against</td><td>{{ $complaint->against?->name }} ({{ ucfirst($complaint->against_role) }})</td></tr>
            <tr><td class="k">Student</td><td>{{ $complaint->studentName() }}</td></tr>
            <tr><td class="k">Teacher</td><td>{{ $complaint->teacherName() }}</td></tr>
            <tr><td class="k">Subject / Topic</td><td>{{ $tutor?->subject_category ?? 'N/A' }}{{ $b?->topic ? ' - ' . $b->topic : '' }}</td></tr>
            <tr><td class="k">Class date</td><td>
                <strong>{{ $complaint->class_date?->format('l, d M Y') }}</strong>
                @if($complaint->dayNumber()) (Day {{ $complaint->dayNumber() }} of {{ $complaint->totalDays() }})@endif
            </td></tr>
            <tr><td class="k">Class time</td><td>{{ $complaint->classTimeLabel() ?? 'Not specified' }}@if($b?->duration_display) ({{ $b->duration_display }} booking)@endif</td></tr>
            <tr><td class="k">Category</td><td>{{ $complaint->categoryMeta()['label'] }}</td></tr>
            <tr><td class="k">Complaint subject</td><td>{{ $complaint->subject }}</td></tr>
            <tr><td class="k">Filed on</td><td>{{ $complaint->created_at->format('d M Y, h:i A') }}</td></tr>
        </table>

        @if($type !== 'status_update' && $type !== 'party_reply')
            <div class="note"><strong>Details:</strong><br>{!! nl2br(e($complaint->description)) !!}</div>
        @endif

        @if(!empty($note))
            <div class="note"><strong>{{ $type === 'party_reply' ? 'Message' : 'Message from Admin' }}:</strong><br>{!! nl2br(e($note)) !!}</div>
        @endif

        <div class="btn-wrap">
            <a href="{{ $url }}" class="btn" target="_blank">View Complaint</a>
        </div>
    </div>
    <div class="footer">© {{ date('Y') }} MentorAI · This is an automatic email, please do not reply.</div>
</div>
</body>
</html>
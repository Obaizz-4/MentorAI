{{-- Student + Tutor complaint detail. Variables: $complaint, $user, $isComplainant, $backTab --}}
@php
    $meta  = $complaint->statusMeta();
    $cat   = $complaint->categoryMeta();
    $pri   = $complaint->priorityMeta();
    $step  = $complaint->stepIndex();
    $other = $isComplainant ? $complaint->against : $complaint->complainant;
    $steps = [['Filed', 'bi-flag-fill'], ['Under Review', 'bi-eye-fill'], ['Investigating', 'bi-search'],
              [$complaint->status === 'dismissed' ? 'Dismissed' : 'Resolved', $complaint->status === 'dismissed' ? 'bi-x-lg' : 'bi-check-lg']];
@endphp

<a href="{{ route('complaints.index', ['tab' => $isComplainant ? 'filed' : 'received']) }}" class="text-decoration-none small fw-semibold" style="color:var(--a1);"><i class="bi bi-arrow-left"></i> All complaints</a>

<div class="hero my-3">
    <span class="blob b1"></span><span class="blob b2"></span>
    <div style="position:relative;z-index:1;">
        <div class="d-flex flex-wrap gap-2 mb-2">
            <span class="hero-badge"><i class="bi bi-hash"></i>{{ $complaint->complaint_no }}</span>
            <span class="pill" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }};"><i class="bi {{ $meta['icon'] }}"></i>{{ $meta['label'] }}</span>
        </div>
        <h2 class="display-6">{{ $complaint->subject }}</h2>
        <p>
            @if($isComplainant) You reported <strong>{{ $other?->name }}</strong> ({{ ucfirst($complaint->against_role) }})
            @else <strong>{{ $other?->name }}</strong> ({{ ucfirst($complaint->complainant_role) }}) reported you @endif
            for the class on <strong>{{ $complaint->classDateLabel() }}</strong> &middot; filed {{ $complaint->created_at->format('d M Y, h:i A') }}
        </p>
    </div>
</div>

<div class="panel mb-4">
    <div class="panel-head"><h5><i class="bi bi-signpost-split"></i> Complaint journey</h5><span class="small text-muted">{{ $meta['hint'] }}</span></div>
    <div class="panel-body">
        <div class="journey">
            <div class="fill" style="width: {{ $step * 26.6 }}%;"></div>
            @foreach($steps as $i => [$label, $ic])
                <div class="jstep {{ $i <= $step ? 'done' : '' }} {{ $i === $step ? 'now' : '' }}"><span class="dot"><i class="bi {{ $ic }}"></i></span><div class="lbl">{{ $label }}</div></div>
            @endforeach
        </div>
        @if(!$complaint->isOpen() && $complaint->resolution_note)
            <div class="mt-4 p-3 rounded-4" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }};">
                <div class="fw-bold mb-1"><i class="bi {{ $meta['icon'] }} me-1"></i> Admin decision &middot; {{ $complaint->resolved_at?->format('d M Y') }}</div>
                {!! nl2br(e($complaint->resolution_note)) !!}
            </div>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel mb-4">
            <div class="panel-head"><h5><i class="bi bi-card-text"></i> What was reported</h5>
                <div class="d-flex gap-2"><span class="chip"><i class="bi {{ $cat['icon'] }}"></i>{{ $cat['label'] }}</span><span class="pill" style="background:{{ $pri['bg'] }};color:{{ $pri['color'] }};">{{ $pri['label'] }}</span></div></div>
            <div class="panel-body">
                <p style="white-space:pre-line;" class="mb-3">{{ $complaint->description }}</p>
                @if($complaint->evidence_path)<a href="{{ asset('storage/' . $complaint->evidence_path) }}" target="_blank" class="btn btn-ghost btn-sm"><i class="bi bi-paperclip"></i> View evidence</a>@endif
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h5><i class="bi bi-chat-square-text"></i> Conversation</h5><span class="small text-muted">Admin messages and responses from both parties</span></div>
            <div class="panel-body">
                <div class="chat">
                    @foreach($complaint->publicUpdates as $u)
                        @php $mine = $u->user_id === $user->id; $isAdm = $u->actor_role === 'admin'; @endphp
                        @if($u->type === 'filed')
                            <div class="sys"><i class="bi bi-flag-fill"></i> Complaint filed by {{ $u->user?->name }} &middot; {{ $u->created_at->format('d M, h:i A') }}</div>
                        @else
                            @if($u->type === 'status_change')
                                <div class="sys"><i class="bi bi-arrow-repeat"></i> Status: <strong>{{ \App\Models\Complaint::STATUSES[$u->from_status]['label'] ?? '-' }}</strong> &rarr; <strong>{{ \App\Models\Complaint::STATUSES[$u->to_status]['label'] ?? '-' }}</strong> &middot; {{ $u->created_at->format('d M, h:i A') }}</div>
                            @endif
                            @if($u->message)
                                <div class="msg {{ $mine ? 'me' : '' }}">
                                    <div class="avatar {{ $isAdm ? 'admin' : ($mine ? '' : 'other') }}">{{ $isAdm ? 'AD' : \App\Models\Complaint::initials($u->user?->name) }}</div>
                                    <div class="bubble">
                                        <div class="who">{{ $isAdm ? 'Admin' : ($mine ? 'You' : $u->user?->name) }}@if($u->type === 'response') <span class="text-muted">&middot; response</span>@endif</div>
                                        <div style="white-space:pre-line;">{{ $u->message }}</div>
                                        <div class="when">{{ $u->created_at->format('d M Y, h:i A') }}</div>
                                    </div>
                                </div>
                            @endif
                        @endif
                    @endforeach
                </div>

                <hr class="my-4">
                @if($complaint->isOpen())
                    <form method="POST" action="{{ route('complaints.reply', $complaint->id) }}">
                        @csrf
                        <label class="form-label fw-semibold">{{ $isComplainant ? 'Add more information' : 'Your response' }}</label>
                        @unless($isComplainant)<div class="small text-muted mb-2">A complaint has been filed against you. The admin is investigating - please write your side of the story here.</div>@endunless
                        <textarea name="message" rows="3" class="form-control mb-3" maxlength="2000" placeholder="{{ $isComplainant ? 'Any extra information...' : 'Write your response...' }}" required></textarea>
                        <button class="btn btn-grad"><i class="bi bi-send-fill me-1"></i> Send to admin</button>
                    </form>
                @else
                    <div class="text-center text-muted"><i class="bi bi-lock-fill fs-3"></i><div>This complaint is closed.</div></div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @include('complaints.partials.class_info', ['complaint' => $complaint])
        <div class="panel mt-4">
            <div class="panel-body">
                <div class="small text-muted mb-1">{{ $isComplainant ? 'Complaint against' : 'Filed by' }}</div>
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar" style="width:46px;height:46px;">{{ \App\Models\Complaint::initials($other?->name) }}</div>
                    <div><div class="fw-bold">{{ $other?->name }}</div><div class="small text-muted">{{ ucfirst($isComplainant ? $complaint->against_role : $complaint->complainant_role) }}</div></div>
                </div>
            </div>
        </div>
    </div>
</div>
@extends('complaints.layout')
@section('title', $complaint->complaint_no)

@section('css')
    .opt-status { position: absolute; opacity: 0; pointer-events: none; }
    .st-card { display: flex; align-items: center; gap: .6rem; cursor: pointer; border: 2px solid var(--line); border-radius: 14px; padding: .6rem .85rem; background: #fff; font-weight: 600; font-size: .86rem; transition: .2s; }
    .st-card:hover { border-color: #fda4af; }
    .opt-status:checked + .st-card { border-color: var(--c); background: var(--bg); color: var(--c); box-shadow: 0 0 0 4px rgba(225,29,72,.07); }
    .party { border-radius: 22px; padding: 1.1rem 1.2rem; height: 100%; border: 2px solid; }
    .party.who { background: #fffbeb; border-color: #fde68a; } .party.acc { background: #fef2f2; border-color: #fecaca; }
    .vs-badge { position: absolute; left: 50%; top: 50%; transform: translate(-50%,-50%); width: 46px; height: 46px; border-radius: 50%; background: var(--dark); color: #fff; font-weight: 800; display: flex; align-items: center; justify-content: center; z-index: 2; border: 4px solid #f4f6fb; }
    @media (max-width: 767px) { .vs-badge { display: none; } }
    .tpl { cursor: pointer; font-size: .74rem; border: 1px dashed #fda4af; background: #fff1f2; color: #9f1239; border-radius: 50px; padding: .25rem .7rem; font-weight: 600; }
    .tpl:hover { background: #ffe4e6; }
@endsection

@section('content')
@php
    $meta = $complaint->statusMeta(); $cat = $complaint->categoryMeta(); $pri = $complaint->priorityMeta(); $step = $complaint->stepIndex();
    $cur  = old('status', $complaint->status);
    $steps = [['Filed', 'bi-flag-fill'], ['Under Review', 'bi-eye-fill'], ['Investigating', 'bi-search'],
              [$complaint->status === 'dismissed' ? 'Dismissed' : 'Resolved', $complaint->status === 'dismissed' ? 'bi-x-lg' : 'bi-check-lg']];
    $ageDays = (int) $complaint->created_at->diffInDays(now());
@endphp

<a href="{{ route('admin.complaints.index') }}" class="text-decoration-none small fw-semibold" style="color:var(--a1);"><i class="bi bi-arrow-left"></i> All cases</a>

<div class="hero my-3">
    <span class="blob b1"></span><span class="blob b2"></span>
    <div style="position:relative;z-index:1;">
        <div class="d-flex flex-wrap gap-2 mb-2">
            <span class="hero-badge"><i class="bi bi-folder2-open"></i> Case {{ $complaint->complaint_no }}</span>
            <span class="pill" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }};"><i class="bi {{ $meta['icon'] }}"></i>{{ $meta['label'] }}</span>
            <span class="pill" style="background:{{ $pri['bg'] }};color:{{ $pri['color'] }};">{{ $pri['label'] }} priority</span>
            @if($complaint->isOpen())<span class="pill" style="background:{{ $ageDays >= 3 ? '#fee2e2' : 'rgba(255,255,255,.2)' }};color:{{ $ageDays >= 3 ? '#b91c1c' : '#fff' }};"><i class="bi bi-stopwatch"></i> Open {{ $complaint->created_at->diffForHumans(null, true) }}</span>@endif
        </div>
        <h2 class="display-6">{{ $complaint->subject }}</h2>
        <p>{{ $cat['label'] }} &middot; class on <strong>{{ $complaint->classDateLabel() }}</strong> &middot; filed {{ $complaint->created_at->format('d M Y, h:i A') }}</p>
    </div>
</div>

{{-- Parties --}}
<div class="row g-3 mb-4 position-relative">
    <div class="vs-badge">VS</div>
    <div class="col-md-6"><div class="party who">
        <div class="small fw-bold text-uppercase" style="color:#b45309;"><i class="bi bi-megaphone-fill"></i> Complainant &middot; {{ ucfirst($complaint->complainant_role) }}</div>
        <div class="d-flex align-items-center gap-3 mt-2"><div class="avatar" style="width:48px;height:48px;">{{ \App\Models\Complaint::initials($complaint->complainant?->name) }}</div>
            <div><div class="fs-5 fw-bold">{{ $complaint->complainant?->name }}</div><div class="small text-muted">{{ $complaint->complainant?->email }}</div></div></div>
        <div class="small mt-2">Other complaints filed by this user: <strong>{{ $complainantHistory }}</strong></div>
    </div></div>
    <div class="col-md-6"><div class="party acc">
        <div class="small fw-bold text-uppercase" style="color:#b91c1c;"><i class="bi bi-exclamation-octagon-fill"></i> Accused &middot; {{ ucfirst($complaint->against_role) }}</div>
        <div class="d-flex align-items-center gap-3 mt-2"><div class="avatar other" style="width:48px;height:48px;">{{ \App\Models\Complaint::initials($complaint->against?->name) }}</div>
            <div><div class="fs-5 fw-bold">{{ $complaint->against?->name }}</div><div class="small text-muted">{{ $complaint->against?->email }}</div></div></div>
        <div class="small mt-2">Previous complaints against this user: <strong class="{{ $accusedHistory > 0 ? 'text-danger' : '' }}">{{ $accusedHistory }}</strong></div>
    </div></div>
</div>

@if($sameClass->isNotEmpty())
    <div class="alert-soft mb-4" style="background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;">
        <i class="bi bi-arrow-left-right me-1"></i> <strong>Counter-complaint:</strong> the other party has also filed a complaint for this same class (day):
        @foreach($sameClass as $o)<a href="{{ route('admin.complaints.show', $o->id) }}" class="fw-bold" style="color:#9a3412;">{{ $o->complaint_no }}</a> ({{ $o->complainant?->name }}) @endforeach
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-7">
        <div class="panel mb-4">
            <div class="panel-head"><h5><i class="bi bi-signpost-split"></i> Progress</h5>
                @if($complaint->admin)<span class="small text-muted"><i class="bi bi-person-check"></i> {{ $complaint->admin->name }}@if($complaint->reviewed_at) &middot; review started {{ $complaint->reviewed_at->format('d M, h:i A') }}@endif</span>@endif</div>
            <div class="panel-body"><div class="journey">
                <div class="fill" style="width: {{ $step * 26.6 }}%;"></div>
                @foreach($steps as $i => [$label, $ic])<div class="jstep {{ $i <= $step ? 'done' : '' }} {{ $i === $step ? 'now' : '' }}"><span class="dot"><i class="bi {{ $ic }}"></i></span><div class="lbl">{{ $label }}</div></div>@endforeach
            </div></div>
        </div>

        <div class="panel mb-4">
            <div class="panel-head"><h5><i class="bi bi-card-text"></i> Complaint description</h5><span class="chip"><i class="bi {{ $cat['icon'] }}"></i>{{ $cat['label'] }}</span></div>
            <div class="panel-body">
                <p style="white-space:pre-line;">{{ $complaint->description }}</p>
                @if($complaint->evidence_path)<a href="{{ asset('storage/' . $complaint->evidence_path) }}" target="_blank" class="btn btn-ghost btn-sm"><i class="bi bi-paperclip"></i> View evidence</a>
                @else<span class="small text-muted"><i class="bi bi-paperclip"></i> No evidence attached.</span>@endif
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h5><i class="bi bi-journal-text"></i> Investigation log</h5><span class="small text-muted">Dotted yellow = internal note (admins only)</span></div>
            <div class="panel-body"><div class="chat">
                @foreach($complaint->updates as $u)
                    @php $isAdm = $u->actor_role === 'admin'; $mine = $isAdm; @endphp
                    @if($u->type === 'filed')
                        <div class="sys"><i class="bi bi-flag-fill"></i> Complaint filed by {{ $u->user?->name }} &middot; {{ $u->created_at->format('d M, h:i A') }}</div>
                    @else
                        @if($u->type === 'status_change')
                            <div class="sys"><i class="bi bi-arrow-repeat"></i> Status: <strong>{{ \App\Models\Complaint::STATUSES[$u->from_status]['label'] ?? '-' }}</strong> &rarr; <strong>{{ \App\Models\Complaint::STATUSES[$u->to_status]['label'] ?? '-' }}</strong> &middot; {{ $u->created_at->format('d M, h:i A') }}</div>
                        @endif
                        @if($u->message)
                            <div class="msg {{ $mine ? 'me' : '' }}">
                                <div class="avatar {{ $isAdm ? 'admin' : 'other' }}">{{ \App\Models\Complaint::initials($u->user?->name) }}</div>
                                <div class="bubble {{ $u->is_internal ? 'internal' : '' }}">
                                    <div class="who">{{ $u->is_internal ? 'Internal note' : ($isAdm ? 'Admin' : $u->user?->name) }} <span class="text-muted">&middot; {{ $u->user?->name }}@if($u->type === 'response') (accused response)@endif</span></div>
                                    <div style="white-space:pre-line;">{{ $u->message }}</div>
                                    <div class="when">{{ $u->created_at->format('d M Y, h:i A') }}</div>
                                </div>
                            </div>
                        @endif
                    @endif
                @endforeach
            </div></div>
        </div>
    </div>

    <div class="col-xl-5">
        @include('complaints.partials.class_info', ['complaint' => $complaint])

        <div class="panel mt-4" style="position:sticky;top:1rem;">
            <div class="panel-head"><h5><i class="bi bi-clipboard2-check"></i> Take action</h5></div>
            <div class="panel-body">
                @if($complaint->status === 'pending')
                    <form method="POST" action="{{ route('admin.complaints.update', $complaint->id) }}" class="mb-2">
                        @csrf
                        <input type="hidden" name="status" value="under_review"><input type="hidden" name="priority" value="{{ $complaint->priority }}">
                        <input type="hidden" name="public_message" value="Admin has started reviewing your complaint.">
                        <button class="btn btn-grad w-100"><i class="bi bi-play-fill me-1"></i> Start review (assign to me)</button>
                    </form>
                    <div class="text-center small text-muted mb-3">- or choose a status manually -</div>
                @endif

                <form method="POST" action="{{ route('admin.complaints.update', $complaint->id) }}">
                    @csrf
                    <label class="form-label fw-semibold">Status</label>
                    <div class="row g-2 mb-3">
                        @foreach(\App\Models\Complaint::STATUSES as $key => $s)
                            <div class="col-6 position-relative">
                                <input type="radio" class="opt-status" name="status" id="st_{{ $key }}" value="{{ $key }}" {{ $cur === $key ? 'checked' : '' }}>
                                <label class="st-card" for="st_{{ $key }}" style="--c:{{ $s['color'] }};--bg:{{ $s['bg'] }};"><i class="bi {{ $s['icon'] }}"></i>{{ $s['label'] }}</label>
                            </div>
                        @endforeach
                    </div>

                    <label class="form-label fw-semibold">Priority</label>
                    <select name="priority" class="form-select mb-3">@foreach(\App\Models\Complaint::PRIORITIES as $k => $p)<option value="{{ $k }}" {{ old('priority', $complaint->priority) === $k ? 'selected' : '' }}>{{ $p['label'] }}</option>@endforeach</select>

                    <label class="form-label fw-semibold">Message to student &amp; teacher <span class="text-muted fw-normal">(sent by email)</span></label>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="tpl" data-t="We have received both sides and are reviewing the details of this class.">Reviewing</span>
                        <span class="tpl" data-t="Please share any additional proof (screenshots / messages) related to this class within 48 hours.">Ask proof</span>
                        <span class="tpl" data-t="After investigation we found the complaint valid. A warning has been recorded for the accused party.">Valid - warning</span>
                        <span class="tpl" data-t="After investigation we could not find enough evidence, so this complaint is closed without action.">No evidence</span>
                    </div>
                    <textarea name="public_message" id="pubMsg" rows="4" class="form-control mb-1" maxlength="2000" placeholder="An update, a question or the final decision. Required when resolving or dismissing.">{{ old('public_message') }}</textarea>
                    <div class="small text-muted mb-3">Both parties will see this and it will be sent to them by email.</div>

                    <label class="form-label fw-semibold"><i class="bi bi-lock-fill text-warning"></i> Internal note <span class="text-muted fw-normal">(admins only)</span></label>
                    <textarea name="internal_note" rows="3" class="form-control mb-3" maxlength="2000" placeholder="Investigation notes, private remarks...">{{ old('internal_note') }}</textarea>
                    <button class="btn btn-grad w-100 py-2"><i class="bi bi-check2-circle me-1"></i> Save &amp; notify</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>document.querySelectorAll('.tpl').forEach(t => t.addEventListener('click', () => { document.getElementById('pubMsg').value = t.dataset.t; }));</script>
@endpush
@endsection
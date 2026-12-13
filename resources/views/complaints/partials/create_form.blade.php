{{-- New complaint form (used by both student and tutor). Variables: $user, $classes, $selectedKey, $heroTitle, $heroText --}}
@php
    $isStudent = $user->role === 'student';
    $groups    = $classes->groupBy(fn ($c) => $c['booking']->id);
    $selKey    = old('class_slot', $selectedKey);
@endphp

<style>
    .pick { position: absolute; opacity: 0; pointer-events: none; }
    .opt { position: relative; display: block; cursor: pointer; background: #fff; border: 2px solid var(--line); border-radius: 18px; padding: .9rem 1rem; transition: .2s; height: 100%; }
    .opt:hover { border-color: rgba(var(--rgb),.5); transform: translateY(-2px); }
    .pick:checked + .opt { border-color: var(--a1); background: var(--soft); box-shadow: 0 0 0 4px rgba(var(--rgb),.12); }
    .opt .tick { position: absolute; top: 10px; right: 12px; color: var(--a1); font-size: 1.15rem; opacity: 0; transition: .2s; }
    .pick:checked + .opt .tick { opacity: 1; }
    .slot { display: flex; gap: .8rem; align-items: center; }
    .slot .dt { width: 58px; flex-shrink: 0; text-align: center; border-radius: 14px; background: var(--soft); padding: .4rem 0; }
    .slot .dt .m { font-size: .66rem; font-weight: 800; letter-spacing: 1px; color: var(--a1); text-transform: uppercase; }
    .slot .dt .d { font-family: 'Space Grotesk', sans-serif; font-size: 1.5rem; font-weight: 700; line-height: 1; color: var(--ink); }
    .pick:checked + .opt .dt { background: var(--grad); } .pick:checked + .opt .dt .m, .pick:checked + .opt .dt .d { color: #fff; }
    .group-title { font-weight: 700; color: var(--dark); display: flex; align-items: center; gap: .5rem; margin: .2rem 0 .7rem; }
    .snum { width: 32px; height: 32px; border-radius: 50%; background: var(--grad); color: #fff; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; }
    .cat-ico { width: 44px; height: 44px; border-radius: 13px; background: var(--soft); color: var(--a1); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
    .pick:checked + .opt .cat-ico { background: var(--grad); color: #fff; }
    .sev-low:checked + .opt { border-color: #64748b; background: #f1f5f9; box-shadow: none; } .sev-high:checked + .opt { border-color: #ef4444; background: #fef2f2; box-shadow: none; }
    .preview { position: sticky; top: 1rem; }
    .pv-row { display: flex; gap: .7rem; padding: .65rem 0; border-bottom: 1px dashed var(--line); font-size: .86rem; } .pv-row:last-child { border: 0; }
    .pv-row i { color: var(--a1); font-size: 1.05rem; margin-top: 2px; } .pv-row .k { color: var(--muted); font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
    .pv-empty { color: #b6bfd0; font-style: italic; }
    .drop { border: 2px dashed rgba(var(--rgb),.4); border-radius: 18px; padding: 1.1rem; text-align: center; background: var(--soft); cursor: pointer; transition: .2s; }
    .drop:hover { background: #fff; }
</style>

<div class="hero mb-4">
    <span class="blob b1"></span><span class="blob b2"></span>
    <div style="position:relative;z-index:1;">
        <span class="hero-badge mb-2"><i class="bi bi-flag-fill"></i> Report a class</span>
        <h1 class="display-6">{{ $heroTitle }}</h1>
        <p>{{ $heroText }}</p>
    </div>
</div>

@if($classes->isEmpty())
    <div class="panel"><div class="empty">
        <div class="orb"><i class="bi bi-calendar-x"></i></div>
        <h5 class="text-dark">No class is available for a complaint right now</h5>
        <p class="mb-3">A complaint can only be filed for classes that have already taken place (approved / completed bookings) and that do not already have an open complaint from you.</p>
        <a href="{{ route('complaints.index') }}" class="btn btn-grad">Back to complaints</a>
    </div></div>
@else
<form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" id="cForm">
    @csrf
    <div class="row g-4">
        <div class="col-xl-8">

            {{-- STEP 1 : class --}}
            <div class="panel mb-4">
                <div class="panel-head"><h5><span class="snum">1</span> Which class?</h5><span class="small text-muted">Every day of a booking is a separate class</span></div>
                <div class="panel-body">
                    @foreach($groups as $bid => $slots)
                        @php $b = $slots->first()['booking']; $other = $isStudent ? $b->tutor?->user?->name : $b->student?->name; @endphp
                        <div class="group-title">
                            <i class="bi bi-journal-bookmark-fill" style="color:var(--a1);"></i>
                            {{ $b->topic ?? 'General Session' }}
                            <span class="chip">{{ $b->tutor?->subject_category ?? 'General' }}</span>
                            <span class="small text-muted fw-normal">with {{ $other }}</span>
                        </div>
                        <div class="row g-3 mb-4">
                            @foreach($slots as $s)
                                @php
                                    $w = $s['window'];
                                    $time = $w ? $w[0]->format('h:i A') . ' - ' . $w[1]->format('h:i A') : 'Time not set';
                                @endphp
                                <div class="col-md-6 position-relative">
                                    <input type="radio" class="pick slot-radio" name="class_slot" id="s_{{ md5($s['key']) }}" value="{{ $s['key'] }}"
                                           data-other="{{ $other }}" data-date="{{ $s['date']->format('l, d M Y') }}" data-time="{{ $time }}" data-topic="{{ $b->topic ?? 'General Session' }}"
                                           {{ $selKey === $s['key'] ? 'checked' : '' }} required>
                                    <label class="opt" for="s_{{ md5($s['key']) }}">
                                        <i class="bi bi-check-circle-fill tick"></i>
                                        <div class="slot">
                                            <div class="dt"><div class="m">{{ $s['date']->format('M') }}</div><div class="d">{{ $s['date']->format('d') }}</div></div>
                                            <div class="min-w-0">
                                                <div class="fw-bold">{{ $s['date']->format('l') }} <span class="text-muted fw-normal small">&middot; Day {{ $s['day_no'] }} of {{ $s['total_days'] }}</span></div>
                                                <div class="small text-muted"><i class="bi bi-clock"></i> {{ $time }}</div>
                                                @if($s['date']->isToday())<span class="chip mt-1" style="background:#dbeafe;color:#1d4ed8;">Today</span>@endif
                                                @if($s['earlier'] > 0)<span class="chip mt-1" style="background:#fef3c7;color:#b45309;">{{ $s['earlier'] }} earlier complaint(s) closed</span>@endif
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- STEP 2 : category --}}
            <div class="panel mb-4">
                <div class="panel-head"><h5><span class="snum">2</span> What went wrong?</h5></div>
                <div class="panel-body"><div class="row g-3">
                    @foreach(\App\Models\Complaint::CATEGORIES as $key => $cat)
                        <div class="col-md-6 position-relative">
                            <input type="radio" class="pick cat-radio" name="category" id="c_{{ $key }}" value="{{ $key }}" data-label="{{ $cat['label'] }}" {{ old('category') === $key ? 'checked' : '' }} required>
                            <label class="opt" for="c_{{ $key }}"><i class="bi bi-check-circle-fill tick"></i>
                                <div class="d-flex align-items-center gap-3"><div class="cat-ico"><i class="bi {{ $cat['icon'] }}"></i></div>
                                    <div><div class="fw-bold">{{ $cat['label'] }}</div><div class="small text-muted">{{ $cat['desc'] }}</div></div></div>
                            </label>
                        </div>
                    @endforeach
                </div></div>
            </div>

            {{-- STEP 3 : details --}}
            <div class="panel mb-4">
                <div class="panel-head"><h5><span class="snum">3</span> Tell us what happened</h5></div>
                <div class="panel-body">
                    <label class="form-label fw-semibold">How serious is it?</label>
                    <div class="row g-3 mb-4">
                        @foreach(['low' => ['😐', 'Low', 'Minor issue'], 'medium' => ['😟', 'Medium', 'Not acceptable'], 'high' => ['😡', 'High', 'Very serious']] as $k => [$emo, $lbl, $sub])
                            <div class="col-4 position-relative">
                                <input type="radio" class="pick sev-{{ $k }} sev-radio" name="priority" id="p_{{ $k }}" value="{{ $k }}" data-label="{{ $emo }} {{ $lbl }}" {{ old('priority', 'medium') === $k ? 'checked' : '' }}>
                                <label class="opt text-center py-3" for="p_{{ $k }}"><div class="fs-3">{{ $emo }}</div><div class="fw-bold">{{ $lbl }}</div><div class="small text-muted d-none d-sm-block">{{ $sub }}</div></label>
                            </div>
                        @endforeach
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Short title</label>
                        <input type="text" name="subject" id="f_subject" class="form-control" maxlength="150" placeholder="e.g. Teacher joined 30 minutes late" value="{{ old('subject') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full description</label>
                        <textarea name="description" id="desc" rows="6" maxlength="3000" class="form-control" placeholder="What happened, when it happened and what outcome you expect - please explain in detail..." required>{{ old('description') }}</textarea>
                        <div class="d-flex justify-content-between small text-muted mt-1"><span>Minimum 20 characters</span><span><span id="cnt">0</span> / 3000</span></div>
                    </div>
                    <label class="form-label fw-semibold">Evidence <span class="text-muted fw-normal">(optional - JPG / PNG / PDF, max 4 MB)</span></label>
                    <label class="drop w-100" for="evidence"><i class="bi bi-cloud-arrow-up fs-2" style="color:var(--a1);"></i><div id="fname" class="small fw-semibold">Click to choose a screenshot or PDF</div></label>
                    <input type="file" name="evidence" id="evidence" class="d-none" accept=".jpg,.jpeg,.png,.pdf">
                </div>
            </div>
        </div>

        {{-- LIVE PREVIEW --}}
        <div class="col-xl-4">
            <div class="panel preview">
                <div class="panel-head"><h5><i class="bi bi-eye"></i> Your complaint summary</h5></div>
                <div class="panel-body pt-2">
                    <div class="pv-row"><i class="bi bi-person-exclamation"></i><div><div class="k">Complaint against</div><div id="pv_other" class="fw-semibold pv-empty">Select a class</div></div></div>
                    <div class="pv-row"><i class="bi bi-calendar-event"></i><div><div class="k">Class</div><div id="pv_date" class="fw-semibold pv-empty">-</div><div id="pv_time" class="small text-muted"></div></div></div>
                    <div class="pv-row"><i class="bi bi-bookmark-star"></i><div><div class="k">Topic</div><div id="pv_topic" class="fw-semibold pv-empty">-</div></div></div>
                    <div class="pv-row"><i class="bi bi-tag"></i><div><div class="k">Category</div><div id="pv_cat" class="fw-semibold pv-empty">-</div></div></div>
                    <div class="pv-row"><i class="bi bi-speedometer2"></i><div><div class="k">Severity</div><div id="pv_sev" class="fw-semibold">😟 Medium</div></div></div>
                    <div class="pv-row"><i class="bi bi-card-heading"></i><div><div class="k">Title</div><div id="pv_title" class="fw-semibold pv-empty">-</div></div></div>

                    <div class="alert-soft mt-3 mb-3 small" style="background:var(--soft);color:var(--ink);"><i class="bi bi-envelope-check-fill me-1"></i> As soon as you submit, an email is sent to you, the other party and the admin.</div>
                    <button type="submit" class="btn btn-grad w-100 py-2"><i class="bi bi-send-fill me-1"></i> Submit complaint</button>
                    <a href="{{ route('complaints.index') }}" class="btn btn-ghost w-100 mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    function set(id, text) { const e = $(id); e.textContent = text || '-'; e.classList.toggle('pv-empty', !text); }
    function slot() { const r = document.querySelector('.slot-radio:checked'); if (r) { set('pv_other', r.dataset.other); set('pv_date', r.dataset.date); $('pv_time').textContent = r.dataset.time; set('pv_topic', r.dataset.topic); } }
    document.querySelectorAll('.slot-radio').forEach(r => r.addEventListener('change', slot));
    document.querySelectorAll('.cat-radio').forEach(r => r.addEventListener('change', () => set('pv_cat', r.dataset.label)));
    document.querySelectorAll('.sev-radio').forEach(r => r.addEventListener('change', () => $('pv_sev').textContent = r.dataset.label));
    $('f_subject').addEventListener('input', e => set('pv_title', e.target.value));
    const d = $('desc'); d.addEventListener('input', () => $('cnt').textContent = d.value.length); $('cnt').textContent = d.value.length;
    $('evidence').addEventListener('change', e => $('fname').textContent = e.target.files[0] ? e.target.files[0].name : 'Click to choose a screenshot or PDF');
    slot(); const c = document.querySelector('.cat-radio:checked'); if (c) set('pv_cat', c.dataset.label); set('pv_title', $('f_subject').value);
    const s = document.querySelector('.sev-radio:checked'); if (s) $('pv_sev').textContent = s.dataset.label;
    const sel = document.querySelector('.slot-radio:checked'); if (sel) sel.scrollIntoView({ block: 'center' });
})();
</script>
@endpush
@endif
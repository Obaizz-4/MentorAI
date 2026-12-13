@extends('complaints.layout')
@section('title', 'Complaints Management')

@section('css')
    .board { display: grid; grid-template-columns: repeat(4, minmax(250px, 1fr)); gap: 1rem; overflow-x: auto; padding-bottom: .5rem; }
    .col-board { background: rgba(255,255,255,.65); border: 1px solid var(--line); border-radius: 22px; padding: .8rem; min-height: 200px; }
    .col-board h6 { display: flex; align-items: center; justify-content: space-between; font-weight: 700; margin: .2rem .3rem .8rem; }
    .kcard { display: block; background: #fff; border-radius: 16px; padding: .85rem .95rem; margin-bottom: .7rem; border: 1px solid var(--line); border-left: 5px solid var(--bc, #ccc); box-shadow: 0 3px 10px rgba(15,23,42,.05); text-decoration: none; color: inherit; transition: .2s; }
    .kcard:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(var(--rgb),.16); color: inherit; }
    .vs { display: flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 600; }
    .vs .arrow { color: #cbd5e1; }
    tr.row-link { cursor: pointer; } tr.row-link:hover { background: #fafbff; }
    .overdue { animation: blink 1.6s infinite; } @keyframes blink { 50% { opacity: .45; } }
@endsection

@section('content')
@php
    $tiles = [['all','All cases','bi-collection','#f1f5f9','#334155'], ['pending','Pending','bi-hourglass-split','#fef3c7','#b45309'], ['under_review','Under Review','bi-eye-fill','#dbeafe','#1d4ed8'],
              ['investigating','Investigating','bi-search','#ede9fe','#6d28d9'], ['resolved','Resolved','bi-check-circle-fill','#d1fae5','#047857'], ['dismissed','Dismissed','bi-x-circle-fill','#fee2e2','#b91c1c']];
    $cur = $filters['status'] ?? null;
    $cols = ['pending' => ['Pending', '#f59e0b'], 'under_review' => ['Under Review', '#3b82f6'], 'investigating' => ['Investigating', '#8b5cf6'], 'closed' => ['Closed', '#10b981']];
@endphp

<div class="hero mb-4">
    <span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3" style="position:relative;z-index:1;">
        <div>
            <span class="hero-badge mb-2"><i class="bi bi-shield-lock-fill"></i> Admin &middot; Case Desk</span>
            <h1 class="display-6">Complaints &amp; Investigations</h1>
            <p>Complaints about every class, from students and teachers, are listed here. Start with Pending, investigate, and keep the status updated.</p>
        </div>
        <div class="text-end"><div class="display-font" style="font-size:2.6rem;font-weight:700;line-height:1;">{{ $stats['pending'] + $stats['under_review'] + $stats['investigating'] }}</div><div class="small" style="opacity:.9;">open cases</div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach($tiles as [$key, $label, $icon, $bg, $color])
        <div class="col-6 col-md-4 col-xl-2">
            <a class="stat {{ ($key === 'all' && !$cur) || $cur === $key ? 'active' : '' }}" href="{{ route('admin.complaints.index', $key === 'all' ? [] : ['status' => $key]) }}">
                <div class="stat-ico" style="background:{{ $bg }};color:{{ $color }};"><i class="bi {{ $icon }}"></i></div>
                <div><div class="stat-num">{{ $stats[$key] ?? 0 }}</div><div class="stat-lbl">{{ $label }}</div></div>
            </a>
        </div>
    @endforeach
</div>

<form method="GET" class="panel mb-4"><div class="panel-body py-3">
    <div class="row g-2 align-items-end">
        <div class="col-lg-3"><input type="text" name="q" class="form-control" placeholder="Search no, name, subject..." value="{{ $filters['q'] ?? '' }}"></div>
        <div class="col-6 col-lg-2"><select name="status" class="form-select"><option value="">All status</option>@foreach(\App\Models\Complaint::STATUSES as $k => $s)<option value="{{ $k }}" {{ ($filters['status'] ?? '') === $k ? 'selected' : '' }}>{{ $s['label'] }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><select name="category" class="form-select"><option value="">All categories</option>@foreach(\App\Models\Complaint::CATEGORIES as $k => $s)<option value="{{ $k }}" {{ ($filters['category'] ?? '') === $k ? 'selected' : '' }}>{{ $s['label'] }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-1"><select name="priority" class="form-select"><option value="">Priority</option>@foreach(\App\Models\Complaint::PRIORITIES as $k => $s)<option value="{{ $k }}" {{ ($filters['priority'] ?? '') === $k ? 'selected' : '' }}>{{ $s['label'] }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-1"><select name="filed_by" class="form-select"><option value="">By</option><option value="student" {{ ($filters['filed_by'] ?? '') === 'student' ? 'selected' : '' }}>Student</option><option value="tutor" {{ ($filters['filed_by'] ?? '') === 'tutor' ? 'selected' : '' }}>Teacher</option></select></div>
        <div class="col-6 col-lg-2"><input type="date" name="class_date" class="form-control" value="{{ $filters['class_date'] ?? '' }}" title="Class date"></div>
        <div class="col-6 col-lg-1 d-flex gap-1"><button class="btn btn-grad flex-grow-1 px-2"><i class="bi bi-funnel"></i></button><a href="{{ route('admin.complaints.index') }}" class="btn btn-ghost px-2" title="Reset"><i class="bi bi-x-lg"></i></a></div>
    </div>
</div></form>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold">{{ $complaints->count() }} case(s)</h5>
    <div class="btn-group" id="viewToggle">
        <button type="button" class="btn btn-grad btn-sm" data-v="table"><i class="bi bi-table"></i> Table</button>
        <button type="button" class="btn btn-ghost btn-sm" data-v="board"><i class="bi bi-kanban"></i> Board</button>
    </div>
</div>

{{-- ============ TABLE VIEW ============ --}}
<div id="vTable" class="panel"><div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead style="background:#f8fafc;"><tr class="small text-muted text-uppercase">
            <th class="ps-4">Case</th><th>Student</th><th>Teacher</th><th>Subject &amp; class timing</th><th>Category</th><th>Status</th><th class="pe-4"></th></tr></thead>
        <tbody>
        @forelse($complaints as $c)
            @php $m = $c->statusMeta(); $p = $c->priorityMeta(); $cat = $c->categoryMeta(); $b = $c->booking; @endphp
            <tr class="row-link" onclick="location='{{ route('admin.complaints.show', $c->id) }}'">
                <td class="ps-4">
                    <div class="cmp-no fw-bold" style="color:var(--a1);">{{ $c->complaint_no }} @if($c->isOverdue())<i class="bi bi-alarm-fill text-danger overdue" title="Pending 24h+"></i>@endif</div>
                    <div class="small fw-semibold">{{ \Illuminate\Support\Str::limit($c->subject, 32) }}</div>
                    <div class="small text-muted">By {{ ucfirst($c->complainant_role) }} &middot; {{ $c->created_at->diffForHumans() }}</div>
                </td>
                <td><div class="fw-semibold">{{ $c->studentName() }}</div><span class="chip" style="{{ $c->complainant_role === 'student' ? 'background:#fef3c7;color:#b45309;' : 'background:#fee2e2;color:#b91c1c;' }}">{{ $c->complainant_role === 'student' ? 'complainant' : 'accused' }}</span></td>
                <td><div class="fw-semibold">{{ $c->teacherName() }}</div><span class="chip" style="{{ $c->complainant_role === 'tutor' ? 'background:#fef3c7;color:#b45309;' : 'background:#fee2e2;color:#b91c1c;' }}">{{ $c->complainant_role === 'tutor' ? 'complainant' : 'accused' }}</span></td>
                <td>
                    <div class="fw-semibold">{{ $b?->tutor?->subject_category ?? 'General' }} <span class="text-muted fw-normal small">&middot; {{ $b?->topic }}</span></div>
                    <div class="small"><i class="bi bi-calendar-event" style="color:var(--a1);"></i> {{ $c->classDateLabel() }}@if($c->dayNumber()) <span class="text-muted">(Day {{ $c->dayNumber() }}/{{ $c->totalDays() }})</span>@endif</div>
                    @if($c->classTimeLabel())<div class="small"><i class="bi bi-clock" style="color:var(--a1);"></i> {{ $c->classTimeLabel() }}</div>@endif
                </td>
                <td><span class="chip mb-1"><i class="bi {{ $cat['icon'] }}"></i>{{ $cat['label'] }}</span><br><span class="pill" style="background:{{ $p['bg'] }};color:{{ $p['color'] }};">{{ $p['label'] }}</span></td>
                <td><span class="pill" style="background:{{ $m['bg'] }};color:{{ $m['color'] }};"><i class="bi {{ $m['icon'] }}"></i>{{ $m['label'] }}</span>@if($c->admin)<div class="small text-muted mt-1">{{ $c->admin->name }}</div>@endif</td>
                <td class="pe-4 text-end"><a href="{{ route('admin.complaints.show', $c->id) }}" class="btn btn-grad btn-sm" onclick="event.stopPropagation()">{{ $c->isOpen() ? 'Investigate' : 'View' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="empty"><div class="orb"><i class="bi bi-inbox"></i></div><h5 class="text-dark">No complaints found</h5></div></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>

{{-- ============ BOARD VIEW ============ --}}
<div id="vBoard" class="board d-none">
    @foreach($cols as $key => [$title, $color])
        @php $items = $complaints->filter(fn ($c) => $key === 'closed' ? !$c->isOpen() : $c->status === $key); @endphp
        <div class="col-board">
            <h6><span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $color }};margin-right:.4rem;"></span>{{ $title }}</span><span class="chip">{{ $items->count() }}</span></h6>
            @forelse($items as $c)
                <a class="kcard" style="--bc:{{ $c->statusMeta()['color'] }};" href="{{ route('admin.complaints.show', $c->id) }}">
                    <div class="d-flex justify-content-between"><span class="cmp-no fw-bold small" style="color:var(--a1);">{{ $c->complaint_no }}</span>
                        <span class="pill" style="background:{{ $c->priorityMeta()['bg'] }};color:{{ $c->priorityMeta()['color'] }};">{{ $c->priorityMeta()['label'] }}</span></div>
                    <div class="fw-semibold small my-1">{{ \Illuminate\Support\Str::limit($c->subject, 40) }}</div>
                    <div class="vs mb-2"><span>{{ $c->complainant?->name }}</span><i class="bi bi-arrow-right arrow"></i><span>{{ $c->against?->name }}</span></div>
                    <div class="d-flex flex-wrap gap-1"><span class="chip"><i class="bi bi-calendar-event"></i>{{ $c->class_date?->format('d M') ?? 'Booking' }}</span><span class="chip"><i class="bi bi-book"></i>{{ $c->booking?->tutor?->subject_category ?? 'General' }}</span>
                        @if($c->isOverdue())<span class="chip" style="background:#fee2e2;color:#b91c1c;">24h+</span>@endif</div>
                </a>
            @empty
                <div class="text-center text-muted small py-4">No cases</div>
            @endforelse
        </div>
    @endforeach
</div>

@push('scripts')
<script>
(function () {
    const t = document.getElementById('vTable'), b = document.getElementById('vBoard'), btns = document.querySelectorAll('#viewToggle button');
    function show(v) {
        t.classList.toggle('d-none', v !== 'table'); b.classList.toggle('d-none', v !== 'board');
        btns.forEach(x => { x.classList.toggle('btn-grad', x.dataset.v === v); x.classList.toggle('btn-ghost', x.dataset.v !== v); });
        try { localStorage.setItem('cmpView', v); } catch (e) {}
    }
    btns.forEach(x => x.addEventListener('click', () => show(x.dataset.v)));
    let v = 'table'; try { v = localStorage.getItem('cmpView') || 'table'; } catch (e) {}
    show(v);
})();
</script>
@endpush
@endsection
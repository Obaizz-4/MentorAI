{{-- Body of the "Complaints" page for students and tutors. Variables: $user, $filed, $received, $stats, $tab, $heroTitle, $heroText --}}
@php
    $list = $tab === 'filed' ? $filed : $received;
    $rate = $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100) : 0;
@endphp

<div class="hero mb-4">
    <span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3" style="position:relative;z-index:1;">
        <div>
            <span class="hero-badge mb-2"><i class="bi bi-shield-check"></i> Complaint Centre</span>
            <h1 class="display-6">{{ $heroTitle }}</h1>
            <p>{{ $heroText }}</p>
        </div>
        <a href="{{ route('complaints.create') }}" class="btn btn-hero"><i class="bi bi-plus-circle-fill me-1"></i> New complaint</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="stat"><div class="ring" style="--p:{{ $rate }};"><span>{{ $rate }}%</span></div><div><div class="stat-num">{{ $stats['total'] }}</div><div class="stat-lbl">Total &middot; resolved rate</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-ico" style="background:#fef3c7;color:#b45309;"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-num">{{ $stats['open'] }}</div><div class="stat-lbl">In progress</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-ico" style="background:#d1fae5;color:#047857;"><i class="bi bi-check2-circle"></i></div><div><div class="stat-num">{{ $stats['resolved'] }}</div><div class="stat-lbl">Resolved</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-ico" style="background:#fee2e2;color:#b91c1c;"><i class="bi bi-x-circle"></i></div><div><div class="stat-num">{{ $stats['dismissed'] }}</div><div class="stat-lbl">Dismissed</div></div></div></div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div class="d-flex gap-2">
        <a class="btn {{ $tab === 'filed' ? 'btn-grad' : 'btn-ghost' }}" href="{{ route('complaints.index', ['tab' => 'filed']) }}"><i class="bi bi-send me-1"></i> Filed by me <span class="badge bg-light text-dark ms-1">{{ $filed->count() }}</span></a>
        <a class="btn {{ $tab === 'received' ? 'btn-grad' : 'btn-ghost' }}" href="{{ route('complaints.index', ['tab' => 'received']) }}"><i class="bi bi-inbox me-1"></i> Against me <span class="badge bg-light text-dark ms-1">{{ $received->count() }}</span></a>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <div class="btn-group" role="group" id="stateFilter">
            <button type="button" class="btn btn-ghost btn-sm active" data-f="all">All</button>
            <button type="button" class="btn btn-ghost btn-sm" data-f="open">Open</button>
            <button type="button" class="btn btn-ghost btn-sm" data-f="closed">Closed</button>
        </div>
        <input type="search" id="cSearch" class="form-control form-control-sm" style="width:200px;border-radius:50px;" placeholder="Search history...">
    </div>
</div>

<div id="cList">
    @forelse($list as $c)
        @include('complaints.partials.card', ['c' => $c, 'mode' => $tab])
    @empty
        <div class="panel"><div class="empty">
            <div class="orb"><i class="bi bi-shield-check"></i></div>
            <h5 class="text-dark">{{ $tab === 'filed' ? 'No complaints filed yet' : 'No complaints against you' }}</h5>
            <p class="mb-3">{{ $tab === 'filed' ? 'If something went wrong in a class, choose the class of that day and file a complaint.' : 'Good news - there are no complaints against you.' }}</p>
            @if($tab === 'filed')<a href="{{ route('complaints.create') }}" class="btn btn-grad">Report a class</a>@endif
        </div></div>
    @endforelse
    <div id="noMatch" class="panel d-none"><div class="empty py-4"><i class="bi bi-search fs-1"></i><div class="mt-2">No complaints match your search.</div></div></div>
</div>

@push('scripts')
<script>
(function () {
    let state = 'all';
    const cards = [...document.querySelectorAll('#cList .tcard')], q = document.getElementById('cSearch'), none = document.getElementById('noMatch');
    function apply() {
        const t = (q.value || '').toLowerCase().trim(); let shown = 0;
        cards.forEach(c => { const ok = (state === 'all' || c.dataset.state === state) && (!t || c.dataset.text.includes(t)); c.style.display = ok ? '' : 'none'; if (ok) shown++; });
        if (none && cards.length) none.classList.toggle('d-none', shown > 0);
    }
    document.querySelectorAll('#stateFilter button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('#stateFilter button').forEach(x => x.classList.remove('btn-grad')); document.querySelectorAll('#stateFilter button').forEach(x => x.classList.add('btn-ghost'));
        b.classList.remove('btn-ghost'); b.classList.add('btn-grad'); state = b.dataset.f; apply();
    }));
    q && q.addEventListener('input', apply);
})();
</script>
@endpush
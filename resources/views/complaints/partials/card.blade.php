{{-- Complaint "ticket" card. Variables: $c (Complaint), $mode (filed|received) --}}
@php
    $meta  = $c->statusMeta();
    $cat   = $c->categoryMeta();
    $pri   = $c->priorityMeta();
    $step  = $c->stepIndex();
    $other = $mode === 'filed' ? $c->against : $c->complainant;
    $d     = $c->class_date;
    $labels = ['Filed', 'Review', 'Probe', $c->status === 'dismissed' ? 'Dismissed' : 'Resolved'];
@endphp
<div class="tcard" data-state="{{ $c->isOpen() ? 'open' : 'closed' }}"
     data-text="{{ strtolower($c->complaint_no . ' ' . $c->subject . ' ' . ($other?->name ?? '') . ' ' . ($c->booking?->topic ?? '')) }}">
    <div class="ribbon" style="background:{{ $meta['color'] }};"></div>

    <div class="stub">
        @if($d)
            <div class="m">{{ $d->format('M') }}</div>
            <div class="d">{{ $d->format('d') }}</div>
            <div class="w">{{ $d->format('D') }}</div>
        @else
            <i class="bi bi-calendar-range fs-2" style="color:var(--a1);"></i>
            <div class="w">Whole booking</div>
        @endif
    </div>

    <div class="body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="cmp-no fw-bold" style="color:var(--a1);">{{ $c->complaint_no }}</span>
            <span class="pill" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }};"><i class="bi {{ $meta['icon'] }}"></i>{{ $meta['label'] }}</span>
            <span class="pill" style="background:{{ $pri['bg'] }};color:{{ $pri['color'] }};">{{ $pri['label'] }}</span>
        </div>
        <h6 class="fw-bold mb-1" style="color:var(--dark);">{{ $c->subject }}</h6>
        <div class="small text-muted mb-2">
            @if($mode === 'filed') You &rarr; <strong>{{ $other?->name }}</strong> ({{ ucfirst($c->against_role) }})
            @else <strong>{{ $other?->name }}</strong> ({{ ucfirst($c->complainant_role) }}) &rarr; you @endif
            &middot; filed {{ $c->created_at->diffForHumans() }}
        </div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="chip"><i class="bi {{ $cat['icon'] }}"></i>{{ $cat['label'] }}</span>
            <span class="chip"><i class="bi bi-book"></i>{{ $c->booking?->tutor?->subject_category ?? 'General' }}</span>
            @if($c->classTimeLabel())<span class="chip"><i class="bi bi-clock"></i>{{ $c->classTimeLabel() }}</span>@endif
            @if($c->dayNumber())<span class="chip"><i class="bi bi-layers"></i>Day {{ $c->dayNumber() }} of {{ $c->totalDays() }}</span>@endif
        </div>
        <div class="journey mini">
            <div class="fill" style="width: {{ $step * 26.6 }}%;"></div>
            @foreach($labels as $i => $l)
                <div class="jstep {{ $i <= $step ? 'done' : '' }} {{ $i === $step ? 'now' : '' }}">
                    <span class="dot"><i class="bi {{ $i <= $step ? 'bi-check-lg' : 'bi-circle' }}"></i></span>
                    <div class="lbl">{{ $l }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="go"><a href="{{ route('complaints.show', $c->id) }}" class="btn btn-ghost btn-sm">Open <i class="bi bi-arrow-right"></i></a></div>
</div>
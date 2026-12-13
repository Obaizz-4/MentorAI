{{-- Class "ticket": which day, what time, which student/teacher. Variables: $complaint --}}
@php
    $b = $complaint->booking; $t = $b?->tutor; $d = $complaint->class_date;
@endphp
<div class="panel" style="overflow:hidden;">
    <div style="background:var(--grad);color:#fff;padding:1rem 1.4rem;" class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-bold"><i class="bi bi-mortarboard-fill me-1"></i> Class in question</div>
        @if($complaint->dayNumber())<span class="pill" style="background:rgba(255,255,255,.2);color:#fff;">Day {{ $complaint->dayNumber() }} of {{ $complaint->totalDays() }}</span>@endif
    </div>
    <div class="panel-body">
        <div class="d-flex gap-3 align-items-center mb-3">
            <div class="text-center rounded-4 px-3 py-2" style="background:var(--soft);min-width:78px;">
                @if($d)
                    <div class="small fw-bold" style="color:var(--a1);letter-spacing:1px;">{{ strtoupper($d->format('M')) }}</div>
                    <div class="display-font" style="font-size:2rem;font-weight:700;line-height:1;color:var(--ink);">{{ $d->format('d') }}</div>
                    <div class="small text-muted">{{ $d->format('l') }}</div>
                @else
                    <i class="bi bi-calendar-range fs-2" style="color:var(--a1);"></i><div class="small text-muted">Whole booking</div>
                @endif
            </div>
            <div>
                <div class="fw-bold fs-6">{{ $b?->topic ?? 'General Session' }}</div>
                <div class="text-muted small"><i class="bi bi-book"></i> {{ $t?->subject_category ?? 'General' }}</div>
                <div class="text-muted small"><i class="bi bi-clock"></i> {{ $complaint->classTimeLabel() ?? 'Time not set' }}</div>
            </div>
        </div>
        <div class="row g-2">
            <div class="col-6"><div class="small text-muted">Student</div><div class="fw-semibold"><i class="bi bi-person-fill" style="color:var(--a1);"></i> {{ $complaint->studentName() }}</div></div>
            <div class="col-6"><div class="small text-muted">Teacher</div><div class="fw-semibold"><i class="bi bi-person-workspace" style="color:var(--a1);"></i> {{ $complaint->teacherName() }}</div></div>
            <div class="col-12"><div class="small text-muted">Booking</div>
                <div class="fw-semibold small">#{{ $complaint->booking_id }} &middot; {{ $b?->start_date?->format('d M') }}@if($b && $b->end_date && !$b->end_date->isSameDay($b->start_date)) &rarr; {{ $b->end_date->format('d M Y') }}@else {{ $b?->start_date?->format('Y') }}@endif
                    @if($b?->duration_display) &middot; {{ $b->duration_display }}@endif</div></div>
        </div>
    </div>
</div>
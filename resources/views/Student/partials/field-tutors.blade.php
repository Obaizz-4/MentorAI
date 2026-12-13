{{--
    Field Recommendation: ek field ke recommended tutors.
    Variables: $tutors (array from FieldRecommendationService::tutorsForField), $field (string)
--}}
@if(count($tutors))
    <div class="row g-3">
        @foreach($tutors as $r)
            @php
                $t       = $r['tutor'];
                $pct     = $r['match_pct'];
                $ringCol = $pct >= 75 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                $name    = $t->user->name ?? $t->profile_name;
                $picture = $t->profile_picture
                    ? asset('storage/' . $t->profile_picture)
                    : 'https://ui-avatars.com/api/?name=' . urlencode($t->profile_name) . '&background=4f46e5&color=fff&size=96&rounded=true&bold=true';
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="tutor-mini h-100">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="{{ $picture }}" class="tutor-mini-avatar" alt="{{ $name }}">
                        <div class="flex-grow-1" style="min-width:0;">
                            <div class="fw-bold text-truncate">{{ $t->profile_name }}</div>
                            <div class="small text-secondary text-truncate">by {{ $name }}</div>
                        </div>
                        <span class="tutor-pct" style="color: {{ $ringCol }}; border-color: {{ $ringCol }};">{{ round($pct) }}%</span>
                    </div>
                    <div class="small text-secondary mb-2">
                        <i class="bi bi-cash-stack"></i> ${{ number_format((float) $t->hourly_rate, 2) }}/hr
                        &bull; <i class="bi bi-translate"></i> {{ $t->language }}
                        @if($r['review_count'] > 0)
                            &bull; <i class="bi bi-star-fill text-warning"></i> {{ $r['avg_rating'] }} ({{ $r['review_count'] }})
                        @endif
                        @if($t->is_booked === 'yes')
                            &bull; <span class="text-danger">Currently booked</span>
                        @endif
                    </div>
                    <div class="mb-3">
                        @foreach(array_slice($r['reasons'], 0, 2) as $reason)
                            <span class="reason-chip"><i class="bi {{ $reason['icon'] }}"></i> {{ $reason['text'] }}</span>
                        @endforeach
                    </div>
                    <a href="{{ route('Student_find-tutors') }}" class="btn btn-book-rec btn-sm w-100">View &amp; Book</a>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="small text-secondary">
        <i class="bi bi-info-circle"></i>
        No approved tutor teaches <strong>{{ $field }}</strong> yet.
        <a href="{{ route('student.recommendations', ['subject' => $field]) }}">See closest tutors</a>
    </div>
@endif
{{-- ==========================================================
     Booking Conflict Popup  (find-tutors + allprofiles dono me include hota hai)
     Use:  @include('Student.partials.booking-conflict')   (</body> se pehle, bootstrap JS ke baad)
     JS:   handleBookingConflict(conflict, retryCallback)  -> true agar conflict handle hua
     ========================================================== --}}
<style>
    .conflict-modal .modal-content { border-radius: 24px; border: none; overflow: hidden; }
    .conflict-modal .conflict-head { padding: 1.25rem 1.5rem; color: #fff; display: flex; gap: .75rem; align-items: center; }
    .conflict-modal .conflict-head.is-block { background: linear-gradient(135deg, #ef4444, #b91c1c); }
    .conflict-modal .conflict-head.is-soft  { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .conflict-modal .conflict-head.is-info  { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
    .conflict-modal .conflict-item { background: #f9fafb; border-radius: 14px; padding: .75rem 1rem; margin-bottom: .6rem; border-left: 4px solid #ef4444; }
    .conflict-modal .conflict-item.soft { border-left-color: #f59e0b; }
    .conflict-modal .free-after { background: #ecfdf5; border: 1px dashed #10b981; border-radius: 14px; padding: .75rem 1rem; color: #065f46; }
</style>

<div class="modal fade conflict-modal" id="conflictModal" tabindex="-1" aria-hidden="true" style="z-index:2000;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="conflict-head is-block" id="conflictHead">
                <i class="bi bi-exclamation-octagon-fill fs-2" id="conflictIcon"></i>
                <div>
                    <h5 class="mb-0 fw-bold" id="conflictTitle">Time conflict</h5>
                    <small id="conflictSub" style="opacity:.9;"></small>
                </div>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3" id="conflictMessage"></p>
                <div id="conflictList"></div>
                <div class="free-after mt-3" id="conflictFreeAfter" style="display:none;"></div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" id="conflictCloseBtn">Close</button>
                <button type="button" class="btn btn-success" id="conflictPickDateBtn" style="display:none;"></button>
                <button type="button" class="btn btn-warning text-white" id="conflictContinueBtn" style="display:none;">Send anyway</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var conflictModalInstance = null;
    var retryFn = null;

    function esc(t) {
        var d = document.createElement('div');
        d.textContent = (t === null || t === undefined) ? '' : t;
        return d.innerHTML;
    }

    // Booking form ke dates ko suggested date par set karo
    function applySuggestedStart(dateStr) {
        var s = document.getElementById('startDate');
        var e = document.getElementById('endDate');
        if (!s || !e) return;

        // purani duration barqarar rakhna
        var oldS = s.value ? new Date(s.value) : null;
        var oldE = e.value ? new Date(e.value) : null;
        var spanDays = (oldS && oldE) ? Math.round((oldE - oldS) / 86400000) : 0;

        s.min = dateStr;
        s.value = dateStr;
        var ne = new Date(dateStr);
        ne.setDate(ne.getDate() + Math.max(spanDays, 0));
        e.min = dateStr;
        e.value = ne.toISOString().split('T')[0];

        s.dispatchEvent(new Event('change', { bubbles: true }));
        e.dispatchEvent(new Event('change', { bubbles: true }));
    }

    window.handleBookingConflict = function (c, onRetry) {
        if (!c) return false;
        retryFn = onRetry || null;

        var head = document.getElementById('conflictHead');
        var icon = document.getElementById('conflictIcon');
        var list = document.getElementById('conflictList');
        var free = document.getElementById('conflictFreeAfter');
        var pick = document.getElementById('conflictPickDateBtn');
        var cont = document.getElementById('conflictContinueBtn');

        var soft = (c.blocking === false);
        head.className = 'conflict-head ' + (soft ? 'is-soft' : (c.type === 'time_passed' ? 'is-info' : 'is-block'));
        icon.className = 'bi fs-2 ' + (soft ? 'bi-exclamation-triangle-fill' : (c.type === 'time_passed' ? 'bi-clock-history' : 'bi-exclamation-octagon-fill'));

        document.getElementById('conflictTitle').textContent = c.title || 'Time conflict';
        var sub = '';
        if (c.subject_category) sub = 'Subject: ' + c.subject_category;
        document.getElementById('conflictSub').textContent = sub;
        document.getElementById('conflictMessage').textContent = c.message || '';

        // Conflicting bookings ki list
        list.innerHTML = '';
        (c.conflicts || []).forEach(function (x) {
            list.innerHTML += '<div class="conflict-item ' + (soft ? 'soft' : '') + '">' +
                '<div class="d-flex justify-content-between align-items-start">' +
                    '<strong>' + esc(x.subject_category || 'Subject') + '</strong>' +
                    '<span class="badge bg-' + (x.status === 'approved' ? 'success' : 'warning') + '">' + esc(x.status) + '</span>' +
                '</div>' +
                '<div class="small text-muted"><i class="bi bi-calendar-event me-1"></i>' + esc(x.start_date) + ' &rarr; ' + esc(x.end_date) + '</div>' +
                '<div class="small text-muted"><i class="bi bi-clock me-1"></i>' + esc(x.time) + '</div>' +
            '</div>';
        });

        // Overlap summary (student conflict)
        if (c.overlap_from && c.overlap_to) {
            list.innerHTML += '<div class="small text-danger mb-1"><i class="bi bi-exclamation-circle me-1"></i>' +
                'Overlap: ' + esc(c.overlap_from) + (c.overlap_from !== c.overlap_to ? ' &rarr; ' + esc(c.overlap_to) : '') +
                (c.new_window ? ' &middot; ' + esc(c.new_window) : '') + '</div>';
        }

        // "End date ke baad request bhej sakte ho" box
        pick.style.display = 'none';
        cont.style.display = 'none';
        free.style.display = 'none';

        if (c.suggest_start) {
            var endTxt = c.available_after_label ? ('<strong>' + esc(c.available_after_label) + '</strong>') : '';
            free.innerHTML = c.type === 'time_passed'
                ? '<i class="bi bi-lightbulb me-1"></i> Aap <strong>' + esc(c.suggest_start_label) + '</strong> se booking start kar sakte hain.'
                : '<i class="bi bi-check-circle me-1"></i> Ye slot <strong>' + esc(c.subject_category || 'is subject') + '</strong> ki booking ke end date ' + endTxt +
                  ' tak busy hai. Aap <strong>' + esc(c.suggest_start_label) + '</strong> ya uske baad ki date se request bhej sakte hain.';
            free.style.display = 'block';

            pick.innerHTML = '<i class="bi bi-calendar-check me-1"></i> Use ' + esc(c.suggest_start_label);
            pick.style.display = 'inline-block';
            pick.onclick = function () {
                applySuggestedStart(c.suggest_start);
                conflictModalInstance.hide();
            };
        }

        if (soft) {
            cont.style.display = 'inline-block';
            cont.onclick = function () {
                conflictModalInstance.hide();
                if (typeof retryFn === 'function') retryFn();
            };
        }

        if (!conflictModalInstance) {
            conflictModalInstance = new bootstrap.Modal(document.getElementById('conflictModal'));
        }
        conflictModalInstance.show();
        return true;
    };
})();
</script>
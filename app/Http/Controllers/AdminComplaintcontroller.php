<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Models\Userr;
use App\Services\ComplaintNotifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Complaint investigation panel for admins.
 * (No auth middleware is used - the admin check is done from the session inside the controller.)
 */
class AdminComplaintController extends Controller
{
    private function currentAdmin(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && $user->role === 'admin') ? $user : null;
    }

    private function loginRedirect()
    {
        return redirect()->route('Auth.loginpage')->with('error', 'Please login as admin.');
    }

    /* ------------------------------------------------------------------
     | GET /admin/complaints  -> list + filters + stats
     ------------------------------------------------------------------ */
    public function index(Request $request)
    {
        if (!$admin = $this->currentAdmin()) {
            return $this->loginRedirect();
        }

        $query = Complaint::with(['booking.tutor.user', 'booking.student', 'complainant', 'against', 'admin']);

        if ($s = $request->query('status')) {
            if (in_array($s, array_keys(Complaint::STATUSES), true)) {
                $query->where('status', $s);
            }
        }
        if ($c = $request->query('category')) {
            if (array_key_exists($c, Complaint::CATEGORIES)) {
                $query->where('category', $c);
            }
        }
        if ($p = $request->query('priority')) {
            if (array_key_exists($p, Complaint::PRIORITIES)) {
                $query->where('priority', $p);
            }
        }
        if (($d = $request->query('class_date')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            $query->whereDate('class_date', $d);
        }
        if (in_array($request->query('filed_by'), ['student', 'tutor'], true)) {
            $query->where('complainant_role', $request->query('filed_by'));
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('complaint_no', 'like', "%{$q}%")
                  ->orWhere('subject', 'like', "%{$q}%")
                  ->orWhereHas('complainant', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                  ->orWhereHas('against', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                  ->orWhereHas('booking', fn ($b) => $b->where('topic', 'like', "%{$q}%"));
            });
        }

        // Pending first, then high priority, then newest
        $complaints = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'under_review' THEN 1 WHEN 'investigating' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->latest()
            ->limit(300)
            ->get();

        $counts = Complaint::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $stats = ['all' => $counts->sum()];
        foreach (array_keys(Complaint::STATUSES) as $st) {
            $stats[$st] = (int) ($counts[$st] ?? 0);
        }

        return view('Admin.complaints', [
            'admin'      => $admin,
            'complaints' => $complaints,
            'stats'      => $stats,
            'filters'    => $request->only(['status', 'category', 'priority', 'filed_by', 'q', 'class_date']),
        ]);
    }

    /* ------------------------------------------------------------------
     | GET /admin/complaints/{id}  -> full investigation page
     ------------------------------------------------------------------ */
    public function show($id)
    {
        if (!$admin = $this->currentAdmin()) {
            return $this->loginRedirect();
        }

        $complaint = Complaint::with([
            'booking.tutor.user', 'booking.student', 'complainant', 'against', 'admin', 'updates.user',
        ])->findOrFail($id);

        // Accused person's record: how many complaints came before
        $accusedHistory = Complaint::where('against_id', $complaint->against_id)
            ->where('id', '!=', $complaint->id)
            ->count();
        $complainantHistory = Complaint::where('complainant_id', $complaint->complainant_id)
            ->where('id', '!=', $complaint->id)
            ->count();

        // Other complaints for the same class (day), e.g. a counter-complaint from the other party
        $sameClass = $complaint->class_date
            ? Complaint::with(['complainant'])
                ->where('booking_id', $complaint->booking_id)
                ->whereDate('class_date', $complaint->class_date)
                ->where('id', '!=', $complaint->id)
                ->get()
            : collect();

        return view('Admin.complaint-show', compact('admin', 'complaint', 'accusedHistory', 'complainantHistory', 'sameClass'));
    }

    /* ------------------------------------------------------------------
     | POST /admin/complaints/{id}  -> status / priority update + emails
     ------------------------------------------------------------------ */
    public function update(Request $request, $id)
    {
        if (!$admin = $this->currentAdmin()) {
            return $this->loginRedirect();
        }

        $complaint = Complaint::with(['booking', 'complainant', 'against'])->findOrFail($id);

        $data = $request->validate([
            'status'          => ['required', Rule::in(array_keys(Complaint::STATUSES))],
            'priority'        => ['required', Rule::in(array_keys(Complaint::PRIORITIES))],
            'public_message'  => ['nullable', 'string', 'max:2000'],
            'internal_note'   => ['nullable', 'string', 'max:2000'],
        ]);

        $newStatus = $data['status'];
        $oldStatus = $complaint->status;
        $message   = trim((string) ($data['public_message'] ?? ''));
        $internal  = trim((string) ($data['internal_note'] ?? ''));

        // A message (decision / reason) for both parties is required when closing a complaint
        if (in_array($newStatus, Complaint::CLOSED_STATUSES, true) && $message === '') {
            return back()->withInput()->with('error', 'Please write a message (decision / reason) for both parties before closing the complaint.');
        }

        $statusChanged = $newStatus !== $oldStatus;

        $complaint->status            = $newStatus;
        $complaint->priority          = $data['priority'];
        $complaint->assigned_admin_id = $complaint->assigned_admin_id ?: $admin->id;

        if ($statusChanged && $oldStatus === 'pending' && !$complaint->reviewed_at) {
            $complaint->reviewed_at = now();
        }

        if (in_array($newStatus, Complaint::CLOSED_STATUSES, true)) {
            $complaint->resolved_at    = now();
            $complaint->resolution_note = $message;
        } elseif ($statusChanged) {
            // the complaint was re-opened
            $complaint->resolved_at     = null;
            $complaint->resolution_note = null;
        }
        $complaint->save();

        if ($statusChanged || $message !== '') {
            ComplaintUpdate::create([
                'complaint_id' => $complaint->id,
                'user_id'      => $admin->id,
                'actor_role'   => 'admin',
                'type'         => 'status_change',
                'from_status'  => $oldStatus,
                'to_status'    => $newStatus,
                'message'      => $message !== '' ? $message : null,
                'is_internal'  => false,
            ]);
        }

        if ($internal !== '') {
            ComplaintUpdate::create([
                'complaint_id' => $complaint->id,
                'user_id'      => $admin->id,
                'actor_role'   => 'admin',
                'type'         => 'internal_note',
                'message'      => $internal,
                'is_internal'  => true,
            ]);
        }

        // Send emails only when there is something new to tell the parties
        if ($statusChanged || $message !== '') {
            ComplaintNotifier::statusChanged($complaint, $message ?: null);
        }

        return redirect()->route('admin.complaints.show', $complaint->id)
            ->with('success', 'Complaint updated.' . (($statusChanged || $message !== '') ? ' Student and teacher have been notified by email.' : ''));
    }
}
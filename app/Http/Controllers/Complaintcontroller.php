<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Models\Userr;
use App\Services\ComplaintNotifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Complaint module for students and tutors.
 * (No auth middleware is used - the login check is done from the session inside the controller.)
 */
class ComplaintController extends Controller
{
    /** Get the logged-in student/tutor from the session, otherwise null */
    private function currentUser(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && in_array($user->role, ['student', 'tutor'], true)) ? $user : null;
    }

    /** Students use resources/views/Student/..., tutors use resources/views/Tutor/... */
    private function viewFor(Userr $user, string $page): string
    {
        return ($user->role === 'tutor' ? 'Tutor' : 'Student') . '.' . $page;
    }

    private function loginRedirect()
    {
        return redirect()->route('Auth.loginpage')->with('error', 'Please login first.');
    }

    /* ------------------------------------------------------------------
     | GET /complaints  -> complaints I filed + complaints against me
     ------------------------------------------------------------------ */
    public function index(Request $request)
    {
        if (!$user = $this->currentUser()) {
            return $this->loginRedirect();
        }

        $with = ['booking.tutor.user', 'booking.student', 'complainant', 'against'];

        $filed    = Complaint::with($with)->where('complainant_id', $user->id)->latest()->get();
        $received = Complaint::with($with)->where('against_id', $user->id)->latest()->get();

        $all = $filed->merge($received);
        $stats = [
            'total'    => $all->count(),
            'open'     => $all->whereIn('status', Complaint::OPEN_STATUSES)->count(),
            'resolved' => $all->where('status', 'resolved')->count(),
            'dismissed'=> $all->where('status', 'dismissed')->count(),
        ];

        $tab = $request->query('tab') === 'received' ? 'received' : 'filed';

        return view($this->viewFor($user, 'complaints'), compact('user', 'filed', 'received', 'stats', 'tab'));
    }

    /* ------------------------------------------------------------------
     | GET /complaints/create  -> new complaint form
     ------------------------------------------------------------------ */
    public function create(Request $request)
    {
        if (!$user = $this->currentUser()) {
            return $this->loginRedirect();
        }

        $classes = Complaint::eligibleClassesFor($user);

        // ?booking=ID&date=YYYY-MM-DD pre-selects one class directly
        $selectedKey = $request->query('booking') && $request->query('date')
            ? $request->query('booking') . '|' . $request->query('date')
            : null;
        // if only a booking ID is given, select the most recent class of that booking
        if (!$selectedKey && $request->query('booking')) {
            $selectedKey = ($classes->first(fn ($c) => (string) $c['booking']->id === (string) $request->query('booking'))['key'] ?? null);
        }

        return view($this->viewFor($user, 'complaint-create'), compact('user', 'classes', 'selectedKey'));
    }

    /* ------------------------------------------------------------------
     | POST /complaints  -> complaint save + emails
     ------------------------------------------------------------------ */
    public function store(Request $request)
    {
        if (!$user = $this->currentUser()) {
            return $this->loginRedirect();
        }

        $data = $request->validate([
            'class_slot'  => ['required', 'regex:/^\d+\|\d{4}-\d{2}-\d{2}$/'],
            'category'    => ['required', Rule::in(array_keys(Complaint::CATEGORIES))],
            'priority'    => ['required', Rule::in(array_keys(Complaint::PRIORITIES))],
            'subject'     => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'evidence'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'class_slot.required' => 'Please select the class you are complaining about.',
            'class_slot.regex'    => 'Please select a valid class.',
            'description.min'     => 'Please describe the problem in at least 20 characters.',
            'evidence.mimes'      => 'Evidence must be a JPG, PNG or PDF file.',
            'evidence.max'        => 'Evidence file must be smaller than 4 MB.',
        ]);

        // Only a class (day) that is eligible for this user
        $slot = Complaint::eligibleClassesFor($user, 500)->firstWhere('key', $data['class_slot']);
        if (!$slot) {
            return back()->withInput()->with('error', 'This class is not eligible for a complaint (or you already have an open complaint for that class).');
        }
        $booking   = $slot['booking'];
        $classDate = $slot['date']->toDateString();

        // The person the complaint is against
        if ($user->role === 'student') {
            $againstId   = $booking->tutor?->user_id;
            $againstRole = 'tutor';
        } else {
            $againstId   = $booking->student_id;
            $againstRole = 'student';
        }

        if (!$againstId) {
            return back()->withInput()->with('error', 'Could not find the other person for this class.');
        }

        $path = $request->hasFile('evidence')
            ? $request->file('evidence')->store('complaint_evidence', 'public')
            : null;

        $complaint = Complaint::create([
            'booking_id'       => $booking->id,
            'class_date'       => $classDate,
            'complainant_id'   => $user->id,
            'complainant_role' => $user->role,
            'against_id'       => $againstId,
            'against_role'     => $againstRole,
            'category'         => $data['category'],
            'priority'         => $data['priority'],
            'subject'          => $data['subject'],
            'description'      => $data['description'],
            'evidence_path'    => $path,
            'status'           => 'pending',
        ]);

        $complaint->update(['complaint_no' => 'CMP-' . str_pad($complaint->id, 6, '0', STR_PAD_LEFT)]);

        ComplaintUpdate::create([
            'complaint_id' => $complaint->id,
            'user_id'      => $user->id,
            'actor_role'   => $user->role,
            'type'         => 'filed',
            'to_status'    => 'pending',
            'message'      => 'Complaint filed. Waiting for admin review.',
        ]);

        ComplaintNotifier::filed($complaint);

        return redirect()->route('complaints.show', $complaint->id)
            ->with('success', 'Your complaint ' . $complaint->complaint_no . ' for the class on ' . $slot['date']->format('d M Y') . ' has been submitted. Admin and the other party have been notified by email.');
    }

    /* ------------------------------------------------------------------
     | GET /complaints/{id}  -> detail + status + timeline
     ------------------------------------------------------------------ */
    public function show($id)
    {
        if (!$user = $this->currentUser()) {
            return $this->loginRedirect();
        }

        $complaint = Complaint::with(['booking.tutor.user', 'booking.student', 'complainant', 'against', 'publicUpdates.user'])
            ->findOrFail($id);

        if ($complaint->complainant_id !== $user->id && $complaint->against_id !== $user->id) {
            return redirect()->route('complaints.index')->with('error', 'You are not allowed to view this complaint.');
        }

        $isComplainant = $complaint->complainant_id === $user->id;

        return view($this->viewFor($user, 'complaint-show'), compact('user', 'complaint', 'isComplainant'));
    }

    /* ------------------------------------------------------------------
     | POST /complaints/{id}/reply  -> response / extra information
     ------------------------------------------------------------------ */
    public function reply(Request $request, $id)
    {
        if (!$user = $this->currentUser()) {
            return $this->loginRedirect();
        }

        $complaint = Complaint::findOrFail($id);

        if ($complaint->complainant_id !== $user->id && $complaint->against_id !== $user->id) {
            return redirect()->route('complaints.index')->with('error', 'You are not allowed to reply to this complaint.');
        }

        if (!$complaint->isOpen()) {
            return back()->with('error', 'This complaint is closed, so no more replies can be added.');
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        ComplaintUpdate::create([
            'complaint_id' => $complaint->id,
            'user_id'      => $user->id,
            'actor_role'   => $user->role,
            'type'         => $complaint->against_id === $user->id ? 'response' : 'message',
            'message'      => $data['message'],
        ]);

        ComplaintNotifier::partyReply($complaint, $data['message']);

        return back()->with('success', 'Your message has been added to the complaint.');
    }
}
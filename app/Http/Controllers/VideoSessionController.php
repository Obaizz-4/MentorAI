<?php

namespace App\Http\Controllers;

use App\Mail\SessionStartedMail;
use App\Models\Booking;
use App\Models\Tutor;
use App\Models\Userr;
use App\Services\DailyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Video class (Daily.co Prebuilt).
 *
 *   Tutor  : "Start Session" -> POST /tutor/video/start/{id}  -> room banta hai + student ko email
 *   Dono   : GET  /session/room/{id}                          -> video page (iframe)
 *   Dono   : GET  /session/status/{id}                        -> live hai ya nahi (+ join token)
 *   Tutor  : POST /tutor/video/end/{id}                       -> class sab ke liye khatam
 *
 * Auth middleware use nahi hua: login isi project ki tarah session('user_id') se controller ke andar check hota hai.
 */
class VideoSessionController extends Controller
{
    protected DailyService $daily;

    public function __construct(DailyService $daily)
    {
        $this->daily = $daily;
    }

    // ------------------------------------------------------------------
    //  helpers
    // ------------------------------------------------------------------
    private function currentUser(): ?Userr
    {
        $id = session('user_id');
        return $id ? Userr::find($id) : null;
    }

    /** Is booking mein user ka kirdar: 'tutor' | 'student' | null (koi nahi) */
    private function roleIn(Booking $booking, Userr $user): ?string
    {
        if ($user->role === 'student' && (int) $booking->student_id === (int) $user->id) {
            return 'student';
        }
        if ($user->role === 'tutor' && Tutor::where('user_id', $user->id)->where('id', $booking->tutor_id)->exists()) {
            return 'tutor';
        }
        return null;
    }

    private function wasEnded(Booking $booking): bool
    {
        return $booking->session_ended_at
            && $booking->session_started_at
            && $booking->session_ended_at->gte($booking->session_started_at);
    }

    private function backUrl(?string $role): string
    {
        return $role === 'tutor' ? route('tutor.my_bookings') : route('Student_my-sessions');
    }

    private function notifyStudent(Booking $booking): bool
    {
        try {
            $student = $booking->student;
            if (!$student || !$student->email) {
                return false;
            }
            Mail::to($student->email)->send(new SessionStartedMail($booking, route('video.room', $booking->id)));
            return true;
        } catch (\Throwable $e) {
            Log::warning('Session-start email failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Abhi (SERVER time) is booking ki jo class window chal rahi hai uska [start, end].
     * Booking ki date range aur tutor ka daily time dono dekhta hai. Chal nahi rahi to null.
     */
    private function currentClassWindow(Booking $booking): ?array
    {
        $tutor = $booking->tutor;
        $now   = Carbon::now();
        $first = Carbon::parse($booking->start_date)->startOfDay();
        $last  = Carbon::parse($booking->end_date)->startOfDay();

        foreach ([-1, 0] as $offset) {
            $day = $now->copy()->startOfDay()->addDays($offset);
            if ($day->lt($first) || $day->gt($last)) {
                continue;
            }
            if ($tutor && $tutor->available_from && $tutor->available_until) {
                $w = $tutor->classWindowOn($day);
            } else {
                $w = [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
            }
            if ($w && $now->between($w[0], $w[1])) {
                return $w;
            }
        }
        return null;
    }

    /**
     * Student ne Join dabaya aur tutor ne abhi class start nahi ki:
     * class time chal raha ho (aur booking paid ho) to room student hi start kar deta hai,
     * tutor baad mein aa kar usi room mein owner ke taur par join kar leta hai.
     * Agar tutor isi class window mein class "End" kar chuka ho to dobara auto-start nahi hota.
     */
    private function studentAutoStart(Booking $booking): bool
    {
        if ($booking->status !== Booking::STATUS_APPROVED || $booking->payment_status !== Booking::PAY_PAID) {
            return false;
        }

        $win = $this->currentClassWindow($booking);
        if (!$win) {
            return false;   // class ka waqt nahi hua / guzar gaya
        }

        if ($this->wasEnded($booking) && $booking->session_ended_at->gte($win[0])) {
            return false;   // tutor is class ko khatam kar chuka hai
        }

        try {
            $this->daily->ensureRoom($booking);
            $booking->forceFill(['session_started_at' => now(), 'session_ended_at' => null])->save();
            return true;
        } catch (\Throwable $e) {
            Log::error('Student auto-start failed: ' . $e->getMessage());
            return false;
        }
    }

    // ------------------------------------------------------------------
    //  TUTOR: class start
    // ------------------------------------------------------------------
    public function start($id)
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $booking = Booking::with(['tutor.user', 'student'])->find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'error' => 'Booking not found'], 404);
        }
        if ($this->roleIn($booking, $user) !== 'tutor') {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }
        if ($booking->status !== Booking::STATUS_APPROVED) {
            return response()->json(['success' => false, 'error' => 'not_active', 'message' => 'This booking is not active.'], 422);
        }
        if ($booking->payment_status !== Booking::PAY_PAID) {
            return response()->json(['success' => false, 'error' => 'unpaid', 'message' => 'The student has not paid for this booking yet, so the class cannot start.'], 422);
        }

        // booking ki date range (aakhri din ki wrap-around class ke liye +1 din)
        $from = Carbon::parse($booking->start_date)->startOfDay();
        $to   = Carbon::parse($booking->end_date)->endOfDay()->addDay();
        if (!Carbon::now()->between($from, $to)) {
            return response()->json(['success' => false, 'error' => 'not_scheduled', 'message' => 'This class is not scheduled for today.'], 422);
        }

        // SERVER time ke hisab se class ka waqt (laptop ki ghari ka koi asar nahi)
        $tutor = $booking->tutor;
        if ($tutor && $tutor->available_from && $tutor->available_until && !$tutor->isClassLiveNow()) {
            return response()->json([
                'success' => false,
                'error'   => 'outside_class_time',
                'message' => 'Class time is ' . $tutor->available_from_label . ' - ' . $tutor->available_until_label
                           . '. You can start the session only during this time.',
            ], 422);
        }

        try {
            $this->daily->ensureRoom($booking);
        } catch (\Throwable $e) {
            Log::error('Daily room error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'room_failed',
                'message' => 'Video room could not be created: ' . $e->getMessage(),
            ], 500);
        }

        // Email sirf tab jab class abhi live nahi thi (dobara Start dabane par email repeat nahi hoti)
        $alreadyLive = $booking->isLiveSession();
        $notified    = false;

        if (!$alreadyLive) {
            $booking->forceFill(['session_started_at' => now(), 'session_ended_at' => null])->save();
            $notified = $this->notifyStudent($booking);
        }

        return response()->json([
            'success'      => true,
            'message'      => 'Session started successfully',
            'room_url'     => route('video.room', $booking->id),
            'already_live' => $alreadyLive,
            'notified'     => $notified,
        ]);
    }

    // ------------------------------------------------------------------
    //  TUTOR: class end (sab ke liye)
    // ------------------------------------------------------------------
    public function end($id)
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $booking = Booking::find($id);
        if (!$booking || $this->roleIn($booking, $user) !== 'tutor') {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $roomName = $booking->daily_room_name;

        $booking->forceFill([
            'session_ended_at' => now(),
            'daily_room_name'  => null,   // agli class par naya room banega
            'daily_room_url'   => null,
        ])->save();

        if ($roomName) {
            $this->daily->deleteRoom($roomName);
        }

        return response()->json(['success' => true, 'message' => 'Class ended for everyone.']);
    }

    // ------------------------------------------------------------------
    //  BOTH: video page
    // ------------------------------------------------------------------
    public function room($id)
    {
        $user = $this->currentUser();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login first');
        }

        $booking = Booking::with(['tutor.user', 'student'])->find($id);
        if (!$booking) {
            abort(404, 'Booking not found');
        }

        $role = $this->roleIn($booking, $user);
        if (!$role) {
            abort(403, 'You are not part of this session.');
        }

        if ($booking->status !== Booking::STATUS_APPROVED) {
            return redirect($this->backUrl($role))->with('error', 'This session is not active.');
        }
        if ($booking->payment_status !== Booking::PAY_PAID) {
            return redirect($this->backUrl($role))->with('error', 'This session is not paid yet.');
        }

        $tutor     = $booking->tutor;
        $tutorName = $tutor->profile_name ?? ($tutor->user->name ?? 'Tutor');

        return view('video.room', [
            'booking'     => $booking,
            'user'        => $user,
            'role'        => $role,
            'tutorName'   => $tutorName,
            'studentName' => $booking->student->name ?? 'Student',
            'backUrl'     => $this->backUrl($role),
        ]);
    }

    // ------------------------------------------------------------------
    //  BOTH: live status (+ join URL with token)
    //  ?check=1 -> sirf live hai ya nahi (token nahi banta, API call bachti hai)
    // ------------------------------------------------------------------
    public function status(Request $request, $id)
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $booking = Booking::find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'error' => 'Booking not found'], 404);
        }

        $role = $this->roleIn($booking, $user);
        if (!$role) {
            return response()->json(['success' => false, 'error' => 'Forbidden'], 403);
        }

        $isLive = function () use ($booking) {
            return $booking->status === Booking::STATUS_APPROVED
                && $booking->isLiveSession()
                && $booking->daily_room_name
                && $booking->daily_room_url;
        };

        $live = $isLive();

        // Student ne Join dabaya, tutor ne start nahi ki -> class time ho to meeting student start kar de
        if (!$live && $role === 'student' && !$request->boolean('check')) {
            $booking->loadMissing('tutor');
            if ($this->studentAutoStart($booking)) {
                $booking->refresh();
                $live = $isLive();
            }
        }

        if (!$live) {
            return response()->json([
                'success' => true,
                'live'    => false,
                'ended'   => $this->wasEnded($booking),
                'role'    => $role,
            ]);
        }

        if ($request->boolean('check')) {
            return response()->json(['success' => true, 'live' => true, 'role' => $role]);
        }

        try {
            $token = $this->daily->createToken($booking->daily_room_name, $user->name, $role === 'tutor');
        } catch (\Throwable $e) {
            Log::error('Daily token error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Could not create join token: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'success'  => true,
            'live'     => true,
            'role'     => $role,
            'join_url' => $booking->daily_room_url . '?t=' . $token,
        ]);
    }
}
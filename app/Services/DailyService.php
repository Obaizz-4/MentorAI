<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Daily.co REST API wrapper (rooms + meeting tokens).
 *
 *  - Har booking ka ek PRIVATE room hota hai (sirf token walay join kar sakte hain).
 *  - Tutor ko owner token milta hai, student ko normal token.
 *  - API key sirf server par rehti hai (.env), browser ko kabhi nahi bheji jati.
 */
class DailyService
{
    private const BASE = 'https://api.daily.co/v1';

    private function http(): PendingRequest
    {
        $key = config('services.daily.key');
        if (!$key) {
            throw new RuntimeException('DAILY_API_KEY .env mein nahi mili. Key paste karke "php artisan config:clear" chalayein.');
        }

        return Http::withToken($key)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            // XAMPP/Windows par "cURL error 60" aaye to .env mein DAILY_VERIFY_SSL=false (sirf local ke liye)
            ->withOptions(['verify' => (bool) config('services.daily.verify_ssl', true)]);
    }

    private function errorText(Response $res): string
    {
        $err  = $res->json('error');
        $info = $res->json('info');
        return trim(($err ? $err . ': ' : '') . ($info ?: $res->body()));
    }

    /**
     * Booking ka room tayyar rakhta hai. Pehle se hai (aur Daily par maujood hai) to wahi
     * wapas deta hai, warna naya banata hai. Return: ['name' => ..., 'url' => ...]
     */
    public function ensureRoom(Booking $booking): array
    {
        if ($booking->daily_room_name && $booking->daily_room_url) {
            $res = $this->http()->get(self::BASE . '/rooms/' . $booking->daily_room_name);

            if ($res->successful()) {
                return ['name' => $booking->daily_room_name, 'url' => $booking->daily_room_url];
            }
            if ($res->status() !== 404) {
                throw new RuntimeException($this->errorText($res));
            }
            // 404 = room expire/delete ho chuka hai -> naya bana lete hain
        }

        return $this->createRoom($booking);
    }

    private function createRoom(Booking $booking): array
    {
        $name = 'mentorai-b' . $booking->id . '-' . Str::lower(Str::random(6));

        // Room booking ke aakhri din ke 2 din baad khud expire ho jayega
        $exp = max(
            Carbon::parse($booking->end_date)->endOfDay()->addDays(2)->timestamp,
            Carbon::now()->addDay()->timestamp
        );

        $res = $this->http()->post(self::BASE . '/rooms', [
            'name'       => $name,
            'privacy'    => 'private',
            'properties' => [
                'exp'                => $exp,
                'max_participants'   => 4,      // tutor + student (+ thoda buffer)
                'enable_chat'        => true,
                'enable_screenshare' => true,
                'enable_prejoin_ui'  => true,   // join se pehle camera/mic check
            ],
        ]);

        if (!$res->successful()) {
            throw new RuntimeException($this->errorText($res));
        }

        $data = $res->json();

        $booking->forceFill([
            'daily_room_name' => $data['name'],
            'daily_room_url'  => $data['url'],
        ])->save();

        return ['name' => $data['name'], 'url' => $data['url']];
    }

    /** Room join karne ka token. $isOwner = tutor (moderator) */
    public function createToken(string $roomName, string $userName, bool $isOwner): string
    {
        $ttl = max(30, (int) config('services.daily.token_ttl', 180));

        $res = $this->http()->post(self::BASE . '/meeting-tokens', [
            'properties' => [
                'room_name' => $roomName,
                'user_name' => $userName,
                'is_owner'  => $isOwner,
                'exp'       => Carbon::now()->addMinutes($ttl)->timestamp,
            ],
        ]);

        if (!$res->successful() || !$res->json('token')) {
            throw new RuntimeException($this->errorText($res));
        }

        return $res->json('token');
    }

    /** Class khatam: room delete (andar ke sab log nikal jate hain). Fail ho to class phir bhi khatam maani jati hai. */
    public function deleteRoom(string $roomName): void
    {
        try {
            $this->http()->delete(self::BASE . '/rooms/' . $roomName);
        } catch (\Throwable $e) {
            Log::warning('Daily deleteRoom failed: ' . $e->getMessage());
        }
    }
}
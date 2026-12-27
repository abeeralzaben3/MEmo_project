<?php

namespace App\Support;

use App\Models\Session;
use Illuminate\Support\Facades\Http;

final class LiveSession
{
    public static function room(Session $session): string
    {
        return hash_hmac('sha256', 'memo-room:'.$session->id, config('memo.livekit.secret'));
    }

    public static function identity(Session $session, int $user): string
    {
        return hash_hmac('sha256', 'memo-participant:'.$session->id.':'.$user, config('memo.livekit.secret'));
    }

    public static function token(array $claims): string
    {
        $encode = static fn ($value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $header = $encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $header.'.'.$encode(json_encode($claims + [
            'iss' => config('memo.livekit.key'), 'nbf' => time() - 5, 'exp' => time() + 120,
        ], JSON_THROW_ON_ERROR));
        return $body.'.'.$encode(hash_hmac('sha256', $body, config('memo.livekit.secret'), true));
    }

    public static function disconnectAll(Session $session): void
    {
        $url = config('memo.livekit.url');
        if (!$url || !config('memo.livekit.secret') || !config('memo.livekit.key')) return;
        $room = self::room($session);
        $token = self::token(['video' => ['roomCreate' => true, 'room' => $room]]);
        try {
            $response = Http::withoutRedirecting()->timeout(3)->withToken($token)->post(
                preg_replace('/^ws/', 'http', rtrim($url, '/')).'/twirp/livekit.RoomService/DeleteRoom',
                ['room' => $room]
            );
            if (!$response->successful() && !$response->notFound()) {
                logger()->warning('Media room close failed', ['session' => $session->id, 'status' => $response->status()]);
            }
        } catch (\Illuminate\Http\Client\ConnectionException) {
            // Room state polling also disconnects clients when LiveKit is unreachable.
            logger()->warning('Media server unavailable during session close', ['session' => $session->id]);
        }
    }

    public static function bothPresent(Session $session): bool
    {
        $url = config('memo.livekit.url');
        if (!$url || !config('memo.livekit.secret') || !config('memo.livekit.key')) return false;
        $room = self::room($session);
        $token = self::token(['video' => ['roomAdmin' => true, 'room' => $room]]);
        try {
            $response = Http::withoutRedirecting()->timeout(3)->withToken($token)->post(
                preg_replace('/^ws/', 'http', rtrim($url, '/')).'/twirp/livekit.RoomService/ListParticipants',
                ['room' => $room]
            );
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return false;
        }
        if (!$response->successful()) return false;
        $active = collect($response->json('participants', []))
            ->filter(fn ($p) => in_array($p['state'] ?? null, ['ACTIVE', 2], true))->pluck('identity');
        return $active->containsStrict(self::identity($session, $session->specialist->user_id))
            && $active->containsStrict(self::identity($session, $session->child->user_id));
    }
}

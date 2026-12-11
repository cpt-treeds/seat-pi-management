<?php

namespace EveScout\SeatPi\Services;

use Illuminate\Support\Facades\Http;

class DiscordNotifier
{
    public function send(string $message): bool
    {
        $url = config('seat-pi.discord_webhook_url');
        if (!$url) return false;

        return Http::timeout(10)->post($url, [
            'content' => mb_substr($message, 0, 1900),
            'allowed_mentions' => ['parse' => []],
        ])->successful();
    }
}

<?php

namespace App\Support;

final class ActivityDestination
{
    public static function isAllowed(mixed $url): bool
    {
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        if (strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || ($parts['port'] ?? 443) !== 443) {
            return false;
        }

        // Accept public DNS names only. The application never fetches the destination.
        return (bool) preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]+$/D', $host)
            && !preg_match('/\.(?:localhost|local|internal|test|invalid|example|onion)$/D', $host);
    }
}

<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

class DashboardCache
{
    private const VERSION_KEY = 'dashboard:v1:versi';

    private const TTL = 300;

    public static function remember(string $key, Closure $callback): mixed
    {
        return Cache::remember(self::key($key), self::TTL, $callback);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
    }

    private static function key(string $key): string
    {
        $versi = (int) Cache::get(self::VERSION_KEY, 1);

        return "dashboard:v1:{$versi}:{$key}";
    }
}

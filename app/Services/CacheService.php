<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CacheService
{
    public static function dashboardVersion(): int
    {
        return (int) Cache::get('dashboard:version', 1);
    }

    public static function forgetDashboard(): void
    {
        // Invalidation globale simple: on incrémente la version (toutes les clés dashboard deviennent obsolètes).
        if (! Cache::has('dashboard:version')) {
            Cache::forever('dashboard:version', 1);
        }
        Cache::increment('dashboard:version');
    }
}

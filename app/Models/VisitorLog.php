<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorLog extends Model
{
    protected $table = 'visitor_logs';

    protected $fillable = [
        'user_id', 'ip_address', 'user_agent', 'browser', 'platform',
        'device', 'url', 'page_title', 'referer', 'method',
        'country', 'region', 'city', 'isp', 'latitude', 'longitude',
    ];

    // ── Relationship ──────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeInRange($query, string $from, string $to)
    {
        return $query->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', now()->toDateString());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
                     ->whereYear('created_at', now()->year);
    }

    // ── Static helpers ────────────────────────────────────────────────────────

    /**
     * Parse browser name from User-Agent string.
     */
    public static function parseBrowser(?string $ua): string
    {
        if (!$ua) return 'Unknown';

        $browsers = [
            'Edg'      => 'Microsoft Edge',
            'OPR'      => 'Opera',
            'Opera'    => 'Opera',
            'YaBrowser'=> 'Yandex',
            'Chrome'   => 'Chrome',
            'Firefox'  => 'Firefox',
            'Safari'   => 'Safari',
            'MSIE'     => 'Internet Explorer',
            'Trident'  => 'Internet Explorer',
        ];

        foreach ($browsers as $key => $name) {
            if (str_contains($ua, $key)) return $name;
        }

        return 'Other';
    }

    /**
     * Parse OS / platform from User-Agent string.
     */
    public static function parsePlatform(?string $ua): string
    {
        if (!$ua) return 'Unknown';

        $platforms = [
            'Windows NT 10' => 'Windows 10/11',
            'Windows NT 6'  => 'Windows (older)',
            'Windows'       => 'Windows',
            'Android'       => 'Android',
            'iPhone'        => 'iOS (iPhone)',
            'iPad'          => 'iOS (iPad)',
            'Mac OS X'      => 'macOS',
            'Linux'         => 'Linux',
        ];

        foreach ($platforms as $key => $name) {
            if (str_contains($ua, $key)) return $name;
        }

        return 'Other';
    }

    /**
     * Parse device type from User-Agent string.
     */
    public static function parseDevice(?string $ua): string
    {
        if (!$ua) return 'Unknown';

        if (preg_match('/Mobi|Android|iPhone|iPod/i', $ua)) return 'Mobile';
        if (preg_match('/iPad|Tablet/i', $ua))               return 'Tablet';

        return 'Desktop';
    }
}

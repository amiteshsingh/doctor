<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\VisitorLog;

class TrackVisitor
{
    /**
     * Paths that should NOT be tracked.
     */
    protected array $exclude = [
        'admin/*',
        'login', 'logout', 'register',
        'password/*',
        'up',                       // health check
        '_debugbar/*',
        'api/*',
    ];

    /**
     * File extensions that should NOT be tracked.
     */
    protected array $excludeExtensions = [
        'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg',
        'ico', 'woff', 'woff2', 'ttf', 'eot', 'map',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            // Skip excluded paths
            foreach ($this->exclude as $pattern) {
                if ($request->is($pattern)) return $response;
            }

            // Skip file asset requests
            $ext = strtolower(pathinfo($request->path(), PATHINFO_EXTENSION));
            if ($ext && in_array($ext, $this->excludeExtensions)) return $response;

            // Skip AJAX requests
            if ($request->ajax()) return $response;

            // Skip non-2xx responses
            if ($response->getStatusCode() >= 400) return $response;

            $ua       = $request->userAgent();
            $ip       = $request->ip();
            $userId   = Auth::check() ? Auth::id() : null;

            // Try session-based fallback (doctor/admin legacy session)
            if (!$userId && $request->session()->has('user_id')) {
                $userId = $request->session()->get('user_id');
            }

            VisitorLog::create([
                'user_id'    => $userId,
                'ip_address' => $ip,
                'user_agent' => $ua,
                'browser'    => VisitorLog::parseBrowser($ua),
                'platform'   => VisitorLog::parsePlatform($ua),
                'device'     => VisitorLog::parseDevice($ua),
                'url'        => substr($request->fullUrl(), 0, 500),
                'page_title' => null,
                'referer'    => substr($request->headers->get('referer', ''), 0, 500) ?: null,
                'method'     => $request->method(),
                'country'    => null,
                'region'     => null,
                'city'       => null,
                'isp'        => null,
                'latitude'   => null,
                'longitude'  => null,
            ]);
        } catch (\Throwable $e) {
            // Never let tracking break the actual response
            \Log::warning('TrackVisitor middleware error: ' . $e->getMessage());
        }

        return $response;
    }
}

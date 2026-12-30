<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CountryResolverService
{
    /**
     * Resolve the user's real ISO-2 country code for crisis helplines.
     *
     * Priority:
     * 1) Explicit country/locale sent by the client (body `country_code`/`country` or `X-Country-Code`).
     *    Note: if the client sends `US` (very common on LATAM phones with `es_US`/`en_US` OS locale),
     *    we cross-check authoritative proxy geo headers or the client's real public IP so Peruvian/LATAM
     *    users are not mistakenly told they are in the United States.
     * 2) Proxy/CDN geo headers (`CF-IPCountry`, `CloudFront-Viewer-Country`, `X-Geo-Country`, etc.)
     *    or `Accept-Language` region subtag (e.g. `es-PE`).
     * 3) Cached geolocation of the client's real public IP (never loopback, private or server IP).
     * 4) Returns `DEFAULT` when uncertain (never guesses `US`).
     */
    public function resolve(Request $request): string
    {
        $bodyCountry = $this->extractBodyCountry($request);
        $headerCountry = $this->extractHeaderCountry($request);
        $proxyGeo = $this->extractProxyCountryHeader($request);

        // 1) Explicit country field in request payload always takes priority if non-US
        if ($bodyCountry !== null && $bodyCountry !== 'US') {
            return $bodyCountry;
        }

        // 2) Explicit non-US X-Country-Code header (e.g., PE, MX, CO, AR, CL, ES)
        if ($headerCountry !== null && $headerCountry !== 'US') {
            return $headerCountry;
        }

        // 3) Authoritative proxy/CDN country header (Cloudflare, CloudFront, Nginx GeoIP)
        if ($proxyGeo !== null) {
            return $proxyGeo;
        }

        // 4) Specific non-US Accept-Language region (e.g., es-PE, es-MX). Never trust en-US/es-US alone.
        $langCountry = $this->extractFromAcceptLanguage($request);
        if ($langCountry !== null && $langCountry !== 'US') {
            return $langCountry;
        }

        // 5) Real client public IP geolocation (cached, never loopback/private/server IP)
        $ipCountry = $this->resolveFromClientPublicIp($request);
        if ($ipCountry !== null) {
            return $ipCountry;
        }

        // 6) Only return US when explicitly passed in request body (not from default OS/browser en-US locale)
        if ($bodyCountry === 'US') {
            return 'US';
        }

        return 'DEFAULT';
    }

    public function extractClientPublicIp(Request $request): ?string
    {
        $candidates = [];

        $cfIp = $request->header('CF-Connecting-IP');
        if (is_string($cfIp) && trim($cfIp) !== '') {
            $candidates[] = trim($cfIp);
        }

        $forwardedFor = $request->header('X-Forwarded-For');
        if (is_string($forwardedFor) && trim($forwardedFor) !== '') {
            foreach (explode(',', $forwardedFor) as $hop) {
                $hop = trim($hop);
                if ($hop !== '') {
                    $candidates[] = $hop;
                }
            }
        }

        $realIp = $request->header('X-Real-IP');
        if (is_string($realIp) && trim($realIp) !== '') {
            $candidates[] = trim($realIp);
        }

        $requestIp = $request->ip();
        if (is_string($requestIp) && trim($requestIp) !== '') {
            $candidates[] = trim($requestIp);
        }

        $serverAddr = $request->server('SERVER_ADDR');

        foreach ($candidates as $ip) {
            if (is_string($serverAddr) && $serverAddr !== '' && $ip === $serverAddr) {
                continue;
            }

            if ($this->isPublicIp($ip)) {
                return $ip;
            }
        }

        return null;
    }

    private function extractBodyCountry(Request $request): ?string
    {
        foreach ([$request->input('country_code'), $request->input('country')] as $raw) {
            if (! is_string($raw)) {
                continue;
            }
            $normalized = $this->normalizeSupportedCode($raw);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    private function extractHeaderCountry(Request $request): ?string
    {
        $raw = $request->header('X-Country-Code');

        return is_string($raw) ? $this->normalizeSupportedCode($raw) : null;
    }

    private function extractProxyCountryHeader(Request $request): ?string
    {
        $headers = [
            'CF-IPCountry',
            'CloudFront-Viewer-Country',
            'X-Geo-Country',
            'X-Vercel-IP-Country',
            'Fastly-Client-Country',
            'X-AppEngine-Country',
        ];

        foreach ($headers as $header) {
            $raw = $request->header($header);
            if (! is_string($raw)) {
                continue;
            }
            $normalized = $this->normalizeSupportedCode($raw);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    private function extractFromAcceptLanguage(Request $request): ?string
    {
        $header = $request->header('Accept-Language');
        if (! is_string($header) || trim($header) === '') {
            return null;
        }

        if (preg_match('/[a-z]{2,3}[-_]([A-Za-z]{2})\b/', $header, $matches)) {
            return $this->normalizeSupportedCode($matches[1]);
        }

        return null;
    }

    private function resolveFromClientPublicIp(Request $request): ?string
    {
        $ip = $this->extractClientPublicIp($request);
        if ($ip === null) {
            return null;
        }

        $cacheKey = 'geo_country_v1_'.sha1($ip);
        $cached = Cache::get($cacheKey);
        if (is_string($cached)) {
            return $cached === 'NONE' ? null : $this->normalizeSupportedCode($cached);
        }

        try {
            $response = Http::timeout(2.5)
                ->acceptJson()
                ->get("https://ipwho.is/{$ip}");

            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json) && ($json['success'] ?? false) === true) {
                    $code = $this->normalizeSupportedCode((string) ($json['country_code'] ?? ''));
                    Cache::put($cacheKey, $code ?? 'NONE', now()->addHours(24));

                    return $code;
                }
            }
        } catch (\Throwable) {
            // Never block or delay crisis support if geo lookup fails.
        }

        Cache::put($cacheKey, 'NONE', now()->addMinutes(30));

        return null;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }

    private function normalizeSupportedCode(string $raw): ?string
    {
        $clean = strtoupper(trim($raw));
        if ($clean === '' || $clean === 'XX' || $clean === 'T1') {
            return null;
        }

        // Accept locale strings like "es_PE" or "es-PE"
        if (preg_match('/^[A-Z]{2,3}[-_]([A-Z]{2})$/', $clean, $matches)) {
            $clean = $matches[1];
        }

        if (! preg_match('/^[A-Z]{2}$/', $clean)) {
            return null;
        }

        $helplines = config('helplines', []);

        return is_array($helplines) && array_key_exists($clean, $helplines) && $clean !== 'DEFAULT'
            ? $clean
            : null;
    }
}

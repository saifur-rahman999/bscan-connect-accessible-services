<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class StagingAccess
{
    public const PREVIEW_COOKIE = 'bscan_tester_access';

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local', 'testing') || $request->routeIs('tester-preview', 'tester-preview.redeem')) {
            return $next($request);
        }

        if (config('staging.public_directory') && $request->routeIs('public-directory.*')) {
            return $next($request);
        }

        $previewHash = (string) config('staging.preview_link_hash');
        $previewCookie = $request->cookie(self::PREVIEW_COOKIE);
        if ($previewHash !== '' && is_string($previewCookie) && hash_equals($previewHash, $previewCookie)) {
            return $next($request);
        }

        $password = (string) config('staging.tester_password');
        if ($password === '') {
            return response('Tester access has not been configured.', 503);
        }

        $passwordMatches = hash_equals($password, $request->getPassword() ?? '');
        if (!$passwordMatches || $request->getUser() !== 'tester') {
            return response('Enter the tester credentials.', 401, [
                'WWW-Authenticate' => 'Basic realm="B-SCAN Connect Testing", charset="UTF-8"',
                'Cache-Control' => 'no-store',
            ]);
        }

        return $next($request);
    }
}

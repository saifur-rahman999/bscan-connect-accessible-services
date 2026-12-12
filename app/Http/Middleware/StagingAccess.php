<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class StagingAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local', 'testing') || $request->is('up')) {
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

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class MemberSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('member');
        $member = $guard->user();
        if ($member && $request->session()->get('member_password') !== hash('sha256', $member->getAuthPassword())) {
            $guard->logout();
            $request->session()->forget('member_password');
            $request->session()->regenerate();
        }

        $response = $next($request);
        if ($guard->check()) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        return $response;
    }
}

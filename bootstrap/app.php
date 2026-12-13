<?php
use Illuminate\Foundation\Application;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function ($middleware) {
        $middleware->trustProxies(at: '*', headers: Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(append: [App\Http\Middleware\StagingAccess::class]);
        $middleware->prependToPriorityList(
            Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            App\Http\Middleware\MemberSession::class,
        );
        $middleware->redirectGuestsTo(fn ($request) => $request->is('staff', 'staff/*')
            ? '/staff/login'
            : '/'.($request->route('locale') ?? 'bn').'/sign-in');
        $middleware->redirectUsersTo(fn ($request) => '/'.($request->route('locale') ?? 'bn').'/account');
    })
    ->withExceptions(function ($exceptions) {})
    ->create();

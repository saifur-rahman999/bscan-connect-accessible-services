<?php

use App\Http\Controllers\AccountAuthController;
use App\Http\Controllers\MemberController;
use App\Http\Middleware\PrivateResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivateResponse::class)->group(function () {
    Route::get('/sign-in', fn (string $locale) => view('accounts.auth', ['mode' => 'sign_in', 'locale' => $locale]))->name('member.login');
    Route::get('/sign-up', fn (string $locale) => view('accounts.auth', ['mode' => 'sign_up', 'locale' => $locale]))->middleware('guest:member');
    Route::get('/forgot-password', fn (string $locale) => view('accounts.auth', ['mode' => 'forgot', 'locale' => $locale]));
    Route::get('/reset-password/{token}', function (string $locale, string $token) {
        return view('accounts.auth', ['mode' => 'reset', 'token' => $token, 'locale' => $locale]);
    })->where('token', '[a-f0-9]{64}')->name('member.password.reset');

    Route::controller(AccountAuthController::class)->group(function () {
        Route::post('/sign-in', 'signIn')->middleware('throttle:8,1');
        Route::post('/sign-up', 'register')->middleware(['guest:member', 'throttle:5,10']);
        Route::post('/forgot-password', 'forgot')->middleware('throttle:5,10');
        Route::post('/reset-password', 'reset')->middleware('throttle:8,10');
        Route::middleware('auth:member')->group(function () {
            Route::get('/account/verify/{id}/{hash}', 'verify')->middleware(['signed:relative', 'throttle:6,1'])
                ->whereNumber('id')->name('member.verify');
            Route::post('/account/verify', 'resend')->middleware('throttle:3,10');
            Route::post('/sign-out', 'signOut');
        });
    });
    Route::middleware('auth:member')->controller(MemberController::class)->group(function () {
        Route::get('/account', 'dashboard');
        Route::post('/account/preferences', 'preferences');
        Route::post('/account/delete', 'delete')->middleware('throttle:5,10');
        Route::post('/services/{id}/save', 'save')->whereNumber('id');
        Route::post('/services/{id}/unsave', 'unsave')->whereNumber('id');
        Route::post('/services/{id}/review', 'review')->whereNumber('id')->middleware('throttle:8,10');
    });
});

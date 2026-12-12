@extends('layout')
@php
$copy = trans('accounts', [], $locale);
$action = ['sign_in' => 'sign-in', 'sign_up' => 'sign-up', 'forgot' => 'forgot-password', 'reset' => 'reset-password'][$mode];
$languagePath = '/'.$action.($mode === 'reset' ? '/'.$token : '');
$creating = $mode === 'sign_up';
$newPassword = $creating || $mode === 'reset';
$authTitle = $creating ? $copy['create_title'] : $copy[$mode];
@endphp
@section('title', $authTitle)
@section('body')
<div class="auth-shell @if($creating) auth-registration @endif">
@if($creating)
    <aside class="auth-benefits" aria-labelledby="benefit-title">
        <h2 id="benefit-title">{{ $copy['benefit_title'] }}</h2>
        <ul role="list">
            @foreach(['bookmark' => 'benefit_save', 'filter' => 'benefit_personalize', 'conversation' => 'benefit_reviews', 'list' => 'benefit_reports'] as $icon => $key)
            <li>@include('components.icon', ['name' => $icon]) {{ $copy[$key] }}</li>
            @endforeach
        </ul>
    </aside>
@endif
<section class="content-panel auth-panel">
    <h1>{{ $authTitle }}</h1>
    @if(in_array($mode, ['sign_in', 'sign_up'], true))<p class="auth-intro">{{ $copy[$creating ? 'create_intro' : 'signin_intro'] }}</p>@endif
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @include('accounts.errors', ['errorFields' => ['identity' => 'auth-identity', 'name' => 'account-name', 'email' => 'account-email', 'password' => 'account-password']])
    @if($mode === 'forgot')<p>{{ $copy['reset_help'] }}</p>@endif
    <form method="post" action="/{{ $locale }}/{{ $action }}" class="staff-form account-form" data-account-submit>
        @csrf
        @if($mode === 'sign_in')
            <fieldset class="identity-choice">
                <legend>{{ $copy['identity'] }}</legend>
                <label><input id="auth-identity" type="radio" name="identity" value="member" @checked(old('identity', 'member') === 'member') required> {{ $copy['member'] }}</label>
                <label><input type="radio" name="identity" value="staff" @checked(old('identity') === 'staff')> {{ $copy['staff'] }}</label>
                @error('identity')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>
            @if(is_string(request('return_to')))<input type="hidden" name="return_to" value="{{ request('return_to') }}">@endif
        @endif
        @if($creating)
        <div class="account-field">
            <label for="account-name">{{ $copy['name'] }}</label>
            <input id="account-name" name="name" autocomplete="name" maxlength="150" value="{{ old('name') }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror required>
            @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
        </div>
        @endif
        @if($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
        <div class="account-field">
            <label for="account-email">{{ $copy['email'] }}</label>
            <input id="account-email" name="email" type="email" autocomplete="{{ $creating ? 'email' : 'username' }}" maxlength="254"
                value="{{ old('email', $mode === 'reset' && is_string(request('email')) ? request('email') : '') }}"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
            @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
        </div>
        @if($mode !== 'forgot')
            @include('accounts.password-field', ['field' => 'password', 'fieldId' => 'account-password', 'fieldLabel' => $copy['password']])
        @endif
        @if($newPassword)
            @include('accounts.password-field', ['field' => 'password_confirmation', 'fieldId' => 'account-confirm', 'fieldLabel' => $copy['confirm_password'], 'confirmation' => true])
        @endif
        <button class="auth-submit">{{ $copy[$mode === 'forgot' ? 'request_reset' : $mode] }}</button>
        <span class="field-hint" role="status" data-submit-status="{{ $copy['submitting'] }}"></span>
    </form>
    <div class="account-links">
        @if($mode === 'sign_in' || $mode === 'reset')<a href="/{{ $locale }}/forgot-password">{{ $copy['forgot'] }}</a>@endif
        @if($mode === 'sign_in')<a href="/{{ $locale }}/sign-up">{{ $copy['sign_up'] }}</a>
        @else<a href="/{{ $locale }}/sign-in">{{ $copy['sign_in'] }}</a>@endif
        @if($creating)<a href="/{{ $locale }}/information/privacy">{{ $copy['privacy'] }}</a>@endif
        <a href="/{{ $locale }}#services">{{ $copy['browse_guest'] }}</a>
    </div>
</section>
</div>
@endsection

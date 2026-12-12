@extends('layout')
@php
$copy = trans('accounts', [], $locale);
$action = ['sign_in' => 'sign-in', 'sign_up' => 'sign-up', 'forgot' => 'forgot-password', 'reset' => 'reset-password'][$mode];
$languagePath = '/'.$action.($mode === 'reset' ? '/'.$token : '');
@endphp
@section('title', $copy[$mode])
@section('body')
<section class="content-panel auth-panel">
    <h1>{{ $copy[$mode] }}</h1>
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())
        <div class="errors" role="alert"><strong>{{ $copy['fixed_fields'] }}</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if($mode === 'forgot')<p>{{ $copy['reset_help'] }}</p>@endif
    <form method="post" action="/{{ $locale }}/{{ $action }}" class="staff-form">
        @csrf
        @if($mode === 'sign_in')
            <fieldset class="identity-choice">
                <legend>{{ $copy['identity'] }}</legend>
                <label><input type="radio" name="identity" value="member" @checked(old('identity', 'member') === 'member') required> {{ $copy['member'] }}</label>
                <label><input type="radio" name="identity" value="staff" @checked(old('identity') === 'staff')> {{ $copy['staff'] }}</label>
            </fieldset>
        @endif
        @if($mode === 'sign_up')
            <label for="account-name">{{ $copy['name'] }}</label>
            <input id="account-name" name="name" autocomplete="name" maxlength="150" value="{{ old('name') }}" @error('name') aria-invalid="true" @enderror required>
        @endif
        @if($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
        <label for="account-email">{{ $copy['email'] }}</label>
        <input id="account-email" name="email" type="email" autocomplete="username" maxlength="254"
            value="{{ old('email', $mode === 'reset' && is_string(request('email')) ? request('email') : '') }}" @error('email') aria-invalid="true" @enderror required>
        @if($mode !== 'forgot')
            <label for="account-password">{{ $copy['password'] }}</label>
            <input id="account-password" name="password" type="password" autocomplete="{{ $mode === 'sign_in' ? 'current-password' : 'new-password' }}"
                @if($mode !== 'sign_in') minlength="12" aria-describedby="password-hint" @endif @error('password') aria-invalid="true" @enderror required>
        @endif
        @if(in_array($mode, ['sign_up', 'reset'], true))
            <p id="password-hint" class="field-hint">{{ $copy['password_hint'] }}</p>
            <label for="account-confirm">{{ $copy['confirm_password'] }}</label>
            <input id="account-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        @endif
        <button>{{ $copy[$mode === 'forgot' ? 'request_reset' : $mode] }}</button>
    </form>
    <div class="account-links">
        @if($mode === 'sign_in' || $mode === 'reset')<a href="/{{ $locale }}/forgot-password">{{ $copy['forgot'] }}</a>@endif
        @if($mode === 'sign_in')<a href="/{{ $locale }}/sign-up">{{ $copy['sign_up'] }}</a>
        @else<a href="/{{ $locale }}/sign-in">{{ $copy['sign_in'] }}</a>@endif
        @if($mode === 'sign_up')<a href="/{{ $locale }}/information/privacy">{{ $copy['privacy'] }}</a>@endif
    </div>
</section>
@endsection

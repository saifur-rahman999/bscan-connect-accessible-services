@extends('staff.layout')
@section('title','Staff sign-in')
@section('staff')
<form class="staff-form" method="post" action="/staff/login">@csrf
<label for="email">Email</label><input id="email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required>
@include('accounts.password-field', ['copy' => trans('accounts', [], 'en'), 'field' => 'password', 'fieldId' => 'password', 'fieldLabel' => 'Password'])
<button>Sign in</button></form>
@endsection

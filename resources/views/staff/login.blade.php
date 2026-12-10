@extends('staff.layout')
@section('title','Staff sign-in')
@section('staff')
<form class="staff-form" method="post" action="/staff/login">@csrf
<label for="email">Email</label><input id="email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required>
<label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required>
<button>Sign in</button></form>
@endsection

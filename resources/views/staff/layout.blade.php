@extends('layout',['locale'=>'en'])
@section('body')
<section class="staff-page">
<nav class="staff-nav" aria-label="Staff navigation"><a href="/staff">Staff dashboard</a> · <a href="/en">Public directory</a>
@auth <form class="inline" method="post" action="/staff/logout">@csrf<button class="secondary">Sign out</button></form>@endauth</nav>
<h1>@yield('title')</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())
<div role="alert" class="errors"><h2>Check these fields</h2><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@yield('staff')
</section>
@endsection

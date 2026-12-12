@php
$navCopy = trans('accounts', [], $locale);
$accountDestinations = [
    'overview' => ['', 'user'],
    'saved' => ['/saved-services', 'bookmark'],
    'access_preferences' => ['/preferences', 'filter'],
    'reviews' => ['/reviews', 'star'],
    'reports' => ['/reports', 'list'],
    'settings' => ['/settings', 'shield'],
];
@endphp
<nav class="account-destinations" aria-label="{{ $navigationLabel ?? $navCopy['account'] }}">
    @foreach($accountDestinations as $key => [$path, $icon])
    <a href="/{{ $locale }}/account{{ $path }}" @if($activeAccountPage === $key) aria-current="page" @endif>
        @include('components.icon', ['name' => $icon]) {{ $navCopy[$key] }}
    </a>
    @endforeach
    <form method="post" action="/{{ $locale }}/sign-out">
        @csrf
        <button class="text-button">@include('components.icon', ['name' => 'sign-out']) {{ $navCopy['sign_out'] }}</button>
    </form>
</nav>

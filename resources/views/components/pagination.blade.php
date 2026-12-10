@if($entries->previousPageUrl() || $entries->nextPageUrl())
<nav class="pagination" aria-label="{{ $bn ? 'ফলাফল পৃষ্ঠা' : 'Results pages' }}">
    @if($entries->previousPageUrl())<a class="secondary button-link" rel="prev" href="{{ $entries->previousPageUrl() }}#services">@include('components.icon', ['name' => 'back']) {{ $bn ? 'আগের পাতা' : 'Previous page' }}</a>@endif
    @if($entries->nextPageUrl())<a class="secondary button-link" rel="next" href="{{ $entries->nextPageUrl() }}#services">{{ $bn ? 'পরের পাতা' : 'Next page' }} @include('components.icon', ['name' => 'arrow'])</a>@endif
</nav>
@endif

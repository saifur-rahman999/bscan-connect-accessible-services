@if($entries->hasPages())
<nav class="pagination" aria-label="{{ $label }}">
    @if($entries->previousPageUrl())<a class="secondary button-link" rel="prev" href="{{ $entries->previousPageUrl() }}">{{ $bn ? 'আগের পাতা' : 'Previous page' }}</a>@endif
    <span aria-current="page">{{ $bn ? 'পৃষ্ঠা ' : 'Page ' }}{{ $entries->currentPage() }}</span>
    @if($entries->nextPageUrl())<a class="secondary button-link" rel="next" href="{{ $entries->nextPageUrl() }}">{{ $bn ? 'পরের পাতা' : 'Next page' }}</a>@endif
</nav>
@endif

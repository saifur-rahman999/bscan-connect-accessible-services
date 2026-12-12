@php
$saveLabels = trans('accounts', [], $locale);
$isSaved = in_array((int) $item->id, $memberSavedIds, true);
@endphp
<form method="post" action="/{{ $locale }}/services/{{ $item->id }}/{{ $isSaved ? 'unsave' : 'save' }}">
    @csrf <input type="hidden" name="from" value="{{ $returnSource }}">
    @if($returnSource === 'directory')
        <input type="hidden" name="page" value="{{ $results->currentPage() }}">
        <input type="hidden" name="sort" value="{{ $sort }}">
    @endif
    <button class="secondary account-save-button" aria-label="{{ $saveLabels[$isSaved ? 'unsave' : 'save'] }} · {{ $bn ? ($item->title_bn ?? $item->title) : $item->title }}">
        @include('components.icon', ['name' => 'bookmark']) {{ $saveLabels[$isSaved ? 'saved_state' : 'save'] }}
    </button>
</form>

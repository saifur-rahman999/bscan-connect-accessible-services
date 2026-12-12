@if($accountPage === 'saved')<p>{{ trans('accounts.saved_count', ['count' => $savedCount], $locale) }}</p>@endif
@if($saved->isEmpty())
<div class="content-panel account-empty">
    @include('components.icon', ['name' => 'bookmark'])
    <div><p><strong>{{ $copy['nothing_saved'] }}</strong></p><p>{{ $copy['bookmark_help'] }}</p><a href="/{{ $locale }}#services">{{ $copy['explore'] }}</a></div>
</div>
@else
@if($accountPage === 'saved')
<form class="account-links account-sort" method="get" action="{{ $accountBase }}/saved-services">
    <label for="saved-sort">{{ $copy['sort_by'] }}</label>
    <select id="saved-sort" name="sort">
        @foreach(['recent', 'title', 'category'] as $option)
        <option value="{{ $option }}" @selected(request('sort') === $option)>{{ $copy['sort_'.$option] }}</option>
        @endforeach
    </select>
    <button class="secondary">{{ $copy['sort_apply'] }}</button>
</form>
@endif
<div class="account-service-grid">
    @foreach($saved as $item)
    <div class="account-service-item">
        @if($item->id)
            @include('components.result-card', ['cardIdPrefix' => 'saved', 'criteria' => []])
        @else
            <section class="content-panel"><h3>{{ $copy['unpublished'] }}</h3><p>{{ $copy['unavailable_saved'] }}</p></section>
        @endif
        <form method="post" action="/{{ $locale }}/services/{{ $item->saved_id }}/unsave">
            @csrf
            <input type="hidden" name="from" value="account">
            <button class="secondary" @if($item->title) aria-label="{{ $copy['unsave'] }} · {{ $localizedTitle($item) }}" @endif>
                @include('components.icon', ['name' => 'bookmark']) {{ $copy['unsave'] }}
            </button>
        </form>
    </div>
    @endforeach
</div>
@if($accountPage === 'saved') @include('accounts.page-links', ['entries' => $saved, 'label' => $copy['saved']]) @endif
@endif

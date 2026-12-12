@forelse($reviews as $entry)
<article class="content-panel account-record">
    <h2>{{ $localizedTitle($entry) ?? $copy['unpublished'] }}</h2>
    @if($entry->title)<p>{{ $bn ? ($entry->provider_bn ?? $entry->provider) : $entry->provider }} · {{ $bn ? ($entry->branch_bn ?? $entry->branch) : $entry->branch }}</p>@endif
    <p><span class="account-status" data-status="{{ $entry->status }}">{{ $copy[$entry->status] }}</span> <strong>{{ $entry->rating }} / 5</strong> · {{ $formatDate($entry->created_at) }}</p>
    @if($entry->updated_at !== $entry->created_at)<p class="field-hint">{{ $copy['updated'] }} {{ $formatDate($entry->updated_at) }}</p>@endif
    <p class="account-record-copy">{{ $entry->body }}</p>
    <div class="account-links">
        @if($entry->title)<a href="/{{ $locale }}/services/{{ $entry->offering_id }}#community-reviews">{{ $copy['edit_review'] }}</a>@endif
        <details><summary>{{ $copy['delete_review'] }}</summary>
            <form method="post" action="{{ $accountBase }}/reviews/{{ $entry->id }}/remove">
                @csrf <button class="secondary">{{ $copy['confirm_remove_review'] }}</button>
            </form>
        </details>
    </div>
</article>
@empty
<div class="content-panel account-empty"><div><p>{{ $copy['no_reviews'] }}</p><a href="/{{ $locale }}#services">{{ $copy['explore'] }}</a></div></div>
@endforelse
@include('accounts.page-links', ['entries' => $reviews, 'label' => $copy['reviews']])

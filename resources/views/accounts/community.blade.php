@php
$accountCopy = trans('accounts', [], $locale);
@endphp
<section class="content-panel" id="community-reviews" aria-labelledby="community-heading">
    <h2 id="community-heading">{{ $accountCopy['community'] }}</h2>
    @if($community->total)
        <p>{{ trans('accounts.community_summary', ['score' => number_format($community->average, 1), 'count' => $community->total], $locale) }}</p>
        @foreach($publishedReviews as $review)
        <article class="community-entry">
            <p><strong>{{ $review->rating }} / 5</strong></p>
            <p>{{ $review->body }}</p>
        </article>
        @endforeach
        @include('accounts.page-links', ['entries' => $publishedReviews, 'label' => $accountCopy['community']])
    @else
        <p>{{ $accountCopy['community_empty'] }}</p>
    @endif
    @if(session('review_submitted'))<p class="notice" role="status">{{ $accountCopy['review_submitted'] }}</p>@endif
    @if(!$member)
        <a href="/{{ $locale }}/sign-in?{{ http_build_query(['return_to' => '/'.$locale.'/services/'.$item->id.'#community-reviews']) }}">{{ $accountCopy['review_sign_in'] }}</a>
    @elseif(!$member->hasVerifiedEmail())
        <a href="/{{ $locale }}/account">{{ $accountCopy['verify_help'] }}</a>
    @else
        <details @if($errors->hasAny(['rating', 'body', 'experience'])) open @endif>
            <summary>{{ $accountCopy[$memberReview ? 'edit_review' : 'write_review'] }}</summary>
            @if($memberReview)<p>{{ $accountCopy[$memberReview->status] }}</p>@endif
            <p id="review-help">{{ $accountCopy['review_help'] }} {{ $accountCopy['community_identity'] }}</p>
            <form class="staff-form" method="post" action="/{{ $locale }}/services/{{ $item->id }}/review">
                @csrf
                <fieldset class="review-rating-options" @error('rating') aria-describedby="rating-error" @enderror>
                    <legend>{{ $accountCopy['review_rating'] }}</legend>
                    @for($score = 1; $score <= 5; $score++)
                    <label><input type="radio" id="community-rating-{{ $score }}" name="rating" value="{{ $score }}"
                        @checked((string) old('rating', $memberReview?->rating) === (string) $score)
                        @error('rating') aria-invalid="true" @enderror required>
                        @include('components.icon', ['name' => 'star']) {{ trans('accounts.rating_option', ['score' => $score], $locale) }}
                    </label>
                    @endfor
                    @error('rating')<p class="field-error" id="rating-error">{{ $message }}</p>@enderror
                </fieldset>
                <label for="community-body">{{ $accountCopy['review_body'] }}</label>
                <textarea id="community-body" name="body" minlength="10" maxlength="1500" aria-describedby="review-help{{ $errors->has('body') ? ' body-error' : '' }}"
                    @error('body') aria-invalid="true" @enderror required>{{ old('body', $memberReview?->body) }}</textarea>
                @error('body')<p class="field-error" id="body-error">{{ $message }}</p>@enderror
                <label class="account-checkbox"><input type="checkbox" name="experience" value="1" @checked(old('experience'))
                    @error('experience') aria-invalid="true" aria-describedby="experience-error" @enderror required> {{ $accountCopy['review_experience'] }}</label>
                @error('experience')<p class="field-error" id="experience-error">{{ $message }}</p>@enderror
                <button>{{ $accountCopy['submit_review'] }}</button>
            </form>
        </details>
    @endif
</section>

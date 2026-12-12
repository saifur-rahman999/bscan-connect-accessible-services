@extends('staff.layout')
@section('title','Community review moderation')
@section('staff')
@forelse($reviews as $review)
<article class="content-panel community-entry">
    <h2><a href="/en/services/{{ $review->offering_id }}#community-reviews">{{ $review->title }}</a></h2>
    <p>{{ $review->rating }} / 5 · {{ ucfirst($review->status) }}</p>
    <p>{{ $review->body }}</p>
    <form class="account-links" method="post" action="/staff/reviews/{{ $review->id }}">
        @csrf
        <input type="hidden" name="revision" value="{{ $review->revision }}">
        @if($review->status === 'pending')<button name="status" value="published">Publish review</button>@endif
        <button class="secondary" name="status" value="declined">{{ $review->status === 'pending' ? 'Decline review' : 'Unpublish review' }}</button>
    </form>
</article>
@empty<p>No reviews to moderate.</p>@endforelse
@include('accounts.page-links', ['entries' => $reviews, 'label' => 'Community review pages', 'bn' => false])
@endsection

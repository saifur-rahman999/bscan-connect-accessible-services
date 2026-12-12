@if($item->half_stars !== null)
<div class="rating">
    <div class="rating-line">
        <span class="score">
            <span aria-hidden="true" class="stars"><span>☆☆☆☆☆</span><span class="fill" style="width:{{ $item->half_stars * 10 }}%">★★★★★</span></span>
            <span aria-hidden="true">{{ $bn ? \App\Support\SearchText::banglaDigits($item->half_stars / 2).' / ৫' : ($item->half_stars / 2).' / 5' }}</span><span class="visually-hidden">{{ $bn ? '৫ এর মধ্যে '.\App\Support\SearchText::banglaDigits($item->half_stars / 2) : ($item->half_stars / 2).' out of 5' }}</span>
        </span>
        @if($item->is_example)
        <span class="example-label">{{ $bn ? 'উদাহরণ তালিকা' : 'Example listing' }}</span>
        @endif
        {{-- Show a mix of badge states on the fictional local catalogue. --}}
        @if($item->is_example && app()->environment('local', 'testing') && ((int) $item->id % 8 !== 0))
        <span class="verified example-verification" data-verification="example">
            @include('components.icon', ['name' => 'shield']) <span>{{ $bn ? 'উদাহরণ' : 'Example' }} · <span lang="en">Verified by B-SCAN</span></span>
        </span>
        @endif
        @if(!$item->is_example)
        <span class="verified" lang="en" data-verification="official">@include('components.icon', ['name' => 'shield']) Verified by B-SCAN</span>
        @endif
    </div>
    <p class="assessment-meta">
        @if($item->is_example && $item->method === 'visit')
        {{ $bn ? 'উদাহরণ সরেজমিন মূল্যায়ন' : 'Example on-site assessment' }}
        @elseif($item->is_example)
        {{ $bn ? 'উদাহরণ ফর্ম পর্যালোচনা' : 'Example form review' }}
        @else
        {{ $item->method === 'visit' ? ($bn ? 'সরেজমিন নিরীক্ষা' : 'On-site audit') : ($bn ? 'ফর্ম পর্যালোচনার ভিত্তিতে প্রাথমিক রেটিং' : 'Initial rating from form review') }}
        @endif
        <span aria-hidden="true">·</span> <time datetime="{{ $item->assessed }}">{{ \Illuminate\Support\Carbon::parse($item->assessed)->locale($locale)->isoFormat('D MMM YYYY') }}</time>
    </p>
</div>
@else
@if($item->is_example)<p class="example-label">{{ $bn ? 'উদাহরণ তালিকা' : 'Example listing' }}</p>@endif
<p class="assessment-meta unrated">{{ $bn ? 'বর্তমান রেটিং নেই' : 'No current rating' }}</p>
@endif

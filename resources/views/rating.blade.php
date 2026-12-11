@if($item->half_stars !== null)
<div class="rating">
    <div class="rating-line">
        <span class="score">
            <span aria-hidden="true" class="stars"><span>☆☆☆☆☆</span><span class="fill" style="width:{{ $item->half_stars * 10 }}%">★★★★★</span></span>
            <span>{{ $item->half_stars / 2 }} / 5</span>
        </span>
        @if($item->is_example)
        <span class="example-label">{{ $bn ? 'উদাহরণ তালিকা' : 'Example listing' }}</span>
        @endif
        @if(!$item->is_example || (config('bscan.defense_mode') && $item->method === 'visit'))
        <span class="verified" lang="en">@include('components.icon', ['name' => 'shield']) Verified by B-SCAN</span>
        @endif
    </div>
    <p class="assessment-meta">
        {{ $item->method === 'visit' ? ($bn ? 'সরেজমিন নিরীক্ষা' : 'On-site audit') : ($bn ? 'ফর্ম পর্যালোচনার ভিত্তিতে প্রাথমিক রেটিং' : 'Initial rating from form review') }}
        <span aria-hidden="true">·</span> <time datetime="{{ $item->assessed }}">{{ $item->assessed }}</time>
    </p>
</div>
@else
@if($item->is_example)<p class="example-label">{{ $bn ? 'উদাহরণ তালিকা' : 'Example listing' }}</p>@endif
<p class="assessment-meta unrated">{{ $bn ? 'বর্তমান রেটিং নেই' : 'No current rating' }}</p>
@endif

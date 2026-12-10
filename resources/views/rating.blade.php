@if($item->half_stars!==null)
<span aria-hidden="true" class="stars"><span>☆☆☆☆☆</span><span class="fill" style="width:{{ $item->half_stars*10 }}%">★★★★★</span></span>
<span>{{ $item->half_stars/2 }} / 5 · <span lang="en">Verified by B-SCAN</span></span>
<p>{{ $item->method==='visit'?($bn?'সরেজমিন নিরীক্ষা':'On-site audit'):($bn?'ফর্ম পর্যালোচনার ভিত্তিতে প্রাথমিক রেটিং':'Initial rating from form review') }} · {{ $item->assessed }}</p>
@else<p>{{ $bn?'বর্তমান রেটিং নেই':'No current rating' }}</p>@endif

@if($item->min_age !== null && $item->max_age !== null)
    {{ $bn ? $item->min_age.' থেকে '.$item->max_age.' বছর' : 'Ages '.$item->min_age.' to '.$item->max_age }}
@elseif($item->min_age !== null)
    {{ $bn ? $item->min_age.' বছর বা তার বেশি' : 'Ages '.$item->min_age.' and up' }}
@elseif($item->max_age !== null)
    {{ $bn ? $item->max_age.' বছর পর্যন্ত' : 'Up to age '.$item->max_age }}
@else
    {{ $bn ? 'বয়সের সীমা জানা যায়নি। সেবাদাতার কাছে জেনে নিন।' : 'Age limits are unknown. Check with the provider.' }}
@endif

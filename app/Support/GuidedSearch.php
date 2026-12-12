<?php

namespace App\Support;

final class GuidedSearch
{
    private const CATEGORIES = [
        'education' => ['school', 'schooling', 'admission', 'enrol', 'enroll', 'kindergarten', 'college', 'স্কুল', 'ভর্তি', 'বিদ্যালয়', 'কলেজ', 'পড়াশোনা'],
        'health' => ['doctor', 'hospital', 'clinic', 'physiotherapy', 'rehabilitation', 'medical care', 'ডাক্তার', 'হাসপাতাল', 'ক্লিনিক', 'চিকিৎসা', 'ফিজিওথেরাপি', 'পুনর্বাসন', 'থেরাপি'],
        'employment' => ['job', 'jobs', 'work placement', 'looking for work', 'find work', 'চাকরি', 'নিয়োগ', 'কাজ খুঁজছি', 'কাজ করতে চাই'],
        'training' => ['course', 'courses', 'skills', 'workshop', 'কোর্স', 'প্রশিক্ষণের', 'ট্রেনিং', 'কর্মশালা'],
        'entertainment' => ['recreation', 'things to do', 'ঘুরতে', 'বেড়াতে'],
        'sports' => ['sport', 'swimming', 'football', 'cricket', 'সাঁতার', 'ফুটবল', 'ক্রিকেট', 'খেলার'],
        'legal-aid' => ['lawyer', 'legal help', 'legal advice', 'আইনজীবী', 'আইনি সাহায্য', 'আইনি পরামর্শ', 'আইনগত সহায়তা'],
        'accommodation' => ['housing', 'hostel', 'hotel', 'lodging', 'place to stay', 'somewhere to stay', 'হোস্টেল', 'হোটেল', 'থাকার জায়গা', 'বাসস্থান'],
    ];

    private const ENTERTAINMENT = [
        'cafe' => ['restaurant', 'cafe', 'café', 'রেস্তোরাঁ', 'রেস্টুরেন্ট', 'ক্যাফে'],
        'park' => ['park', 'tourist site', 'পার্ক', 'পার্কে', 'পর্যটন স্থান'],
        'cinema' => ['cinema', 'movie theatre', 'theatre', 'theater', 'সিনেমা', 'থিয়েটার'],
        'museum' => ['museum', 'cultural centre', 'cultural center', 'জাদুঘর', 'জাদুঘরে', 'সাংস্কৃতিক কেন্দ্র'],
        'heritage' => ['historic site', 'historical site', 'heritage site', 'ঐতিহাসিক স্থান'],
    ];

    private const NEEDS = [
        'mobility' => ['wheelchair', 'walking difficulty', 'হুইলচেয়ার', 'হুইল চেয়ার', 'হাঁটতে কষ্ট', 'চলাফেরায় অসুবিধা'],
        'vision' => ['blind', 'low vision', 'visually impaired', 'অন্ধ', 'দৃষ্টিপ্রতিবন্ধী', 'দৃষ্টি প্রতিবন্ধী', 'দৃষ্টিহীন', 'কম দেখতে', 'দেখতে পায় না'],
        'hearing' => ['deaf', 'hard of hearing', 'হাতের ইশারা', 'শ্রবণপ্রতিবন্ধী', 'শ্রবণ প্রতিবন্ধী', 'বধির', 'শুনতে পায় না'],
        'sensory' => ['autistic', 'autism', 'sensory sensitivity', 'অটিজম', 'অটিস্টিক', 'শব্দে অস্বস্তি'],
    ];

    private const FEATURES = [
        'step-free' => ['step free', 'step-free entrance', 'ramp', 'ramps', 'accessible ramp', 'wheelchair access', 'হুইলচেয়ার র‍্যাম্প', 'র‍্যাম্প', 'র‌্যাম্প', 'র্যাম্প', 'ধাপবিহীন পথ', 'ধাপবিহীন প্রবেশপথ'],
        'accessible-lift' => ['lift', 'lifts', 'elevator', 'elevators', 'accessible elevator', 'wheelchair accessible lift', 'wheelchair accessible elevator', 'লিফট', 'লিফ্ট', 'এলিভেটর'],
        'toilet' => ['accessible washroom', 'wheelchair accessible toilet', 'প্রবেশযোগ্য টয়লেট', 'প্রবেশগম্য টয়লেট', 'অ্যাক্সেসিবল টয়লেট'],
        'text-contact' => ['text contact', 'written communication', 'লিখিত যোগাযোগ'],
        'interpretation' => ['sign language', 'sign interpreter', 'ইশারা ভাষা', 'সংকেত ভাষা'],
        'tactile' => ['tactile signage', 'tactile signs', 'স্পর্শনির্ভর চিহ্ন'],
        'quiet' => ['quiet room', 'sensory room', 'শান্ত ঘর', 'শান্ত কক্ষ', 'শান্ত পরিবেশ'],
        'braille' => ['braille', 'ব্রেইল', 'ব্রেল'],
        'learning-materials' => ['accessible learning materials', 'accessible books', 'audio books', 'প্রবেশগম্য শিক্ষাসামগ্রী', 'অডিও বই'],
    ];

    private const AGE_WORDS = [
        ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
            'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'],
        ['শূন্য', 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়', 'দশ', 'এগারো', 'বারো'],
    ];

    private const TOPICS = [
        'driving' => [
            'labels' => ['Driving lessons', 'গাড়ি চালানো শেখা'],
            'phrases' => ['learn to drive', 'driving lesson', 'driving course', 'driving courses', 'driving school', 'driver training',
                'ড্রাইভিং', 'গাড়ি চালানো', 'গাড়ি চালাতে', 'গাড়ি চালানোর', 'মোটরযান চালনা'],
            'search' => ['driving', 'driver training', 'learn to drive', 'ড্রাইভিং', 'গাড়ি চালা', 'গাড়ি চালা', 'মোটরযান চালনা'],
        ],
        'computer-skills' => [
            'labels' => ['Computer skills', 'কম্পিউটার প্রশিক্ষণ'],
            'phrases' => ['learn computers', 'computer course', 'computer training', 'কম্পিউটার শিখতে', 'কম্পিউটার শেখার'],
            'search' => ['computer skills', 'computer course', 'computer training', 'কম্পিউটার প্রশিক্ষণ', 'কম্পিউটার কোর্স'],
        ],
    ];

    public static function topics(): array
    {
        return self::TOPICS;
    }

    public static function interpret(string $description, AreaDirectory $areas, array $terms): array
    {
        $text = SearchText::normalize($description);
        $categories = self::matches($text, $terms['categories'], self::CATEGORIES);
        $topics = self::matches($text, array_map(fn ($topic) => $topic['labels'], self::TOPICS),
            array_map(fn ($topic) => $topic['phrases'], self::TOPICS));
        if ($topics && !array_diff($categories, ['education', 'training'])) {
            $categories = ['training'];
        } elseif (!$categories && preg_match('/(?:^| )(?:শিখতে|শেখার|শিখব|শিখবো|শেখা|learn how to|want to learn)(?: |$)/u', $text)) {
            $categories = ['training'];
        }
        $subcategories = self::matches($text, $terms['entertainment'], self::ENTERTAINMENT);
        if ($subcategories && !in_array('entertainment', $categories, true)) {
            $categories[] = 'entertainment';
        }
        $category = count($categories) === 1 ? $categories[0] : null;
        $needs = self::matches($text, array_map(fn ($need) => $need['label'], $terms['access_needs']), self::NEEDS);
        $explicitFeatures = self::matches($text, $terms['features'], self::FEATURES);
        $features = $explicitFeatures;
        foreach ($needs as $need) {
            $features = [...$features, ...$terms['access_needs'][$need]['features']];
        }
        if ($category === 'education' && in_array('vision', $needs, true)) {
            $features = [...$features, 'braille', 'learning-materials'];
        }

        return [
            'category' => $category,
            'topic' => $category === 'training' && count($topics) === 1 ? $topics[0] : null,
            'subcategory' => $category === 'entertainment' && count($subcategories) === 1 ? $subcategories[0] : null,
            'area' => $areas->infer($text),
            'age' => self::age($text),
            'features' => array_unique($features),
            'explicitFeatures' => $explicitFeatures,
            'requiredFeatures' => self::requiredFeatures($description, $terms['features'], $explicitFeatures),
            'needs' => $needs,
            'categories' => $categories,
        ];
    }

    private static function requiredFeatures(string $description, array $labels, array $mentioned): array
    {
        if (!$mentioned) {
            return [];
        }
        $patterns = [];
        foreach ($mentioned as $key) {
            $aliases = array_unique(array_map(SearchText::normalize(...), [...$labels[$key], ...(self::FEATURES[$key] ?? [])]));
            $variants = [];
            foreach ($aliases as $alias) {
                $variants[] = preg_quote($alias, '~').(preg_match('/\p{Bengali}$/u', $alias)
                    ? '(?:ে|তে|টি|টা|য়ের|ের|র)?' : '(?:s)?');
            }
            $patterns[$key] = '(?:'.implode('|', $variants).')';
        }
        $conjunction = ' (?:and|ও|এবং|আর) ';
        $feature = '(?:'.implode('|', $patterns).')';
        $alternative = ' (?:or|বা|অথবা) (?:an? |the )?';
        $precedingList = '(?:'.$feature.$conjunction.'){0,3}';
        $followingList = '(?:'.$conjunction.$feature.'){0,3}';
        $before = '(?:need|needs|require|requires|must have|must include|with|have to have|has to have|দরকার|প্রয়োজন|প্রয়োজন|লাগবে)(?: an?| the)? ';
        $after = ' (?:required|is required|are required|is necessary|must be available|must be provided|must be present|আছে এমন|থাকতে হবে|থাকা চাই|থাকা দরকার|থাকা প্রয়োজন|থাকা প্রয়োজন|দরকার|প্রয়োজন|প্রয়োজন|লাগবে|চাই)(?! (?:না|নেই|নয়|নয়|not)(?: |$))';
        $negated = '(?:do not|don t|does not|doesn t|not|no|without|না|নেই) (?:an? |the )?';
        $clauses = preg_split('/[.!?।;\r\n]+/u', $description);
        $required = [];
        foreach ($patterns as $key => $pattern) {
            foreach ($clauses as $clause) {
                $text = SearchText::normalize($clause);
                // A choice between alternatives is not a requirement for either feature alone.
                if (preg_match('~(?:^| )'.$negated.'(?:'.$before.')?'.$pattern.'(?: |$)~u', $text)
                    || preg_match('~(?:^| )'.$pattern.' (?:if possible|is optional|would be nice|is preferred|ঐচ্ছিক|হলে ভালো|থাকলে ভালো)(?: |$)~u', $text)
                    || preg_match('~(?:^| )(?:'.$pattern.$alternative.$feature.'|'.$feature.$alternative.$pattern.')(?: |$)~u', $text)) {
                    continue;
                }
                if (preg_match('~(?:^| )'.$before.$precedingList.$pattern.'(?: |$)~u', $text)
                    || preg_match('~(?:^| )'.$pattern.$followingList.$after.'(?: |$)~u', $text)) {
                    $required[] = $key;
                    break;
                }
            }
        }
        return $required;
    }

    private static function matches(string $text, array $labels, array $aliases): array
    {
        $keys = [];
        foreach ($labels as $key => $label) {
            foreach ([...$label, ...($aliases[$key] ?? [])] as $name) {
                $term = SearchText::normalize($name);
                $suffix = preg_match('/\p{Bengali}$/u', $term) ? '(?:ে|তে|য়|ের|য়ের|র|দের|গুলো|গুলি)?' : '';
                if (self::contains($text, $term, $suffix)) {
                    $keys[] = $key;
                    break;
                }
            }
        }
        return $keys;
    }

    private static function contains(string $text, string $term, string $suffix = ''): bool
    {
        return $term !== '' && preg_match('/(?:^| )'.preg_quote($term, '/').$suffix.'(?: |$)/u', $text) === 1;
    }

    private static function age(string $text): ?int
    {
        $words = array_flip(self::AGE_WORDS[0]) + array_flip(self::AGE_WORDS[1]);
        $number = '[0-9]{1,3}|'.implode('|', array_keys($words));
        preg_match_all('/(?:^| )('.$number.') (?:বছর(?:ের)?|years? olds?)(?= |$)|(?:^| )age(?:d)? ('.$number.')(?= |$)/u', $text, $matches, PREG_SET_ORDER);
        $ages = array_values(array_unique(array_map(function ($match) use ($words) {
            $number = $match[2] ?? $match[1];
            return $words[$number] ?? (int) $number;
        }, $matches)));
        return count($ages) === 1 && $ages[0] <= 120 ? $ages[0] : null;
    }
}

<?php

use Illuminate\Support\Facades\DB;

return static function (): void {
    // The names, programmes and assessments below belong to the local example catalogue.
    $locations = [
        [
            'Banani', 'বনানী', 'Lakeview Learning and Access Centre', 'লেকভিউ শিক্ষা ও প্রবেশগম্যতা কেন্দ্র', 9, 'visit',
            ['step-free' => 'available', 'toilet' => 'available', 'text-contact' => 'available', 'quiet' => 'conditional'],
            [
                ['education', null, 'After-school reading support', 'স্কুলের পর পড়ার সহায়তা', 'Individual reading sessions include guided practice and a written plan to use at home.', 'একক পড়ার সেশনে নির্দেশনা, অনুশীলন ও বাড়িতে ব্যবহারের জন্য লিখিত পরিকল্পনা দেওয়া হয়।'],
                ['employment', null, 'Workplace accommodation planning', 'কর্মক্ষেত্রে সুবিধার পরিকল্পনা', 'A counsellor helps job seekers prepare a practical list of adjustments to discuss with an employer.', 'নিয়োগদাতার সঙ্গে আলোচনা করার জন্য প্রয়োজনীয় কর্মক্ষেত্রের সুবিধার তালিকা তৈরিতে পরামর্শক সহায়তা করেন।'],
                ['entertainment', 'other', 'Community storytelling circle', 'কমিউনিটি গল্প বলার আসর', 'A small group shares stories with time for spoken, written and illustrated contributions.', 'ছোট দলে গল্প বলার পাশাপাশি লিখিত ও ছবির মাধ্যমে অংশ নেওয়ার সুযোগ থাকে।'],
            ],
        ],
        [
            'Badda', 'বাড্ডা', 'Shapla Family Support Hub', 'শাপলা পরিবার সহায়তা কেন্দ্র', 7, 'form',
            ['step-free' => 'available', 'toilet' => 'unknown', 'text-contact' => 'available', 'interpretation' => 'conditional'],
            [
                ['health', null, 'Communication support consultation', 'যোগাযোগ সহায়তা পরামর্শ', 'The appointment covers everyday communication goals and options for preparing written or visual prompts.', 'পরামর্শে দৈনন্দিন যোগাযোগের লক্ষ্য এবং লিখিত বা ছবির সংকেত ব্যবহারের উপায় নিয়ে আলোচনা হয়।'],
                ['legal-aid', null, 'Help preparing a referral request', 'রেফারালের আবেদন তৈরিতে সহায়তা', 'The intake team helps organise documents and write a brief description for a legal aid referral.', 'আইনি সহায়তার রেফারালের জন্য কাগজপত্র গুছিয়ে সংক্ষিপ্ত বিবরণ লিখতে কর্মীরা সহায়তা করেন।'],
                ['training', null, 'Digital banking and forms workshop', 'ডিজিটাল ব্যাংকিং ও ফর্মের কর্মশালা', 'Learners practise navigating basic online forms and checking transaction details in a class setting.', 'ক্লাসে সাধারণ অনলাইন ফর্ম ব্যবহার ও লেনদেনের বিবরণ যাচাইয়ের অনুশীলন করা হয়।'],
            ],
        ],
        [
            'Uttara', 'উত্তরা', 'Northside Skills and Recreation Centre', 'নর্থসাইড দক্ষতা ও বিনোদন কেন্দ্র', 8, 'visit',
            ['step-free' => 'available', 'toilet' => 'conditional', 'text-contact' => 'available', 'learning-materials' => 'available'],
            [
                ['training', null, 'Introductory driving lessons', 'প্রাথমিক গাড়ি চালানো প্রশিক্ষণ', 'New learners can book an orientation covering vehicle controls, lesson scheduling and support needs before practice sessions.', 'অনুশীলনের আগে নতুন শিক্ষার্থীরা গাড়ির নিয়ন্ত্রণ, ক্লাসের সময় ও সহায়তার প্রয়োজন নিয়ে পরিচিতিমূলক সেশন নিতে পারেন।'],
                ['sports', null, 'Seated badminton practice', 'বসে ব্যাডমিন্টন অনুশীলন', 'Small-group sessions cover basic racket skills, serving and modified rally practice.', 'ছোট দলে র‍্যাকেট চালানো, সার্ভ করা ও বদলে নেওয়া নিয়মে খেলার অনুশীলন হয়।'],
                ['entertainment', 'cafe', 'Courtyard café visit', 'আঙিনার ক্যাফে পরিদর্শন', 'Guests can request a written menu and ask about table layouts before visiting in a group.', 'দল নিয়ে যাওয়ার আগে লিখিত খাবারের তালিকা এবং টেবিলের বিন্যাস সম্পর্কে জেনে নেওয়া যায়।'],
            ],
        ],
        [
            'Savar', 'সাভার', 'Riverbank Community Learning House', 'রিভারব্যাংক কমিউনিটি শিক্ষা কেন্দ্র', 6, 'form',
            ['step-free' => 'conditional', 'toilet' => 'unavailable', 'text-contact' => 'available', 'quiet' => 'available'],
            [
                ['education', null, 'Adult literacy classes', 'প্রাপ্তবয়স্কদের সাক্ষরতা ক্লাস', 'Short weekly classes practise reading common notices and writing basic information on forms.', 'সাপ্তাহিক ক্লাসে সাধারণ নোটিশ পড়া এবং ফর্মে প্রাথমিক তথ্য লেখার অনুশীলন হয়।'],
                ['employment', null, 'Job application drop-in', 'চাকরির আবেদন সহায়তা', 'Visitors can bring a job notice and get help preparing an application checklist.', 'চাকরির বিজ্ঞপ্তি নিয়ে এলে আবেদন করার জন্য প্রয়োজনীয় কাজের তালিকা তৈরিতে সহায়তা পাওয়া যায়।'],
                ['accommodation', null, 'Short-stay room enquiries', 'স্বল্পমেয়াদি কক্ষের খোঁজ', 'The booking desk shares room layouts, check-in times and the arrangements available before booking.', 'বুকিংয়ের আগে কক্ষের বিন্যাস, চেক-ইনের সময় ও কী ব্যবস্থা পাওয়া যায় তা ডেস্ক থেকে জানা যায়।'],
            ],
        ],
        [
            'Mohammadpur', 'মোহাম্মদপুর', 'Kadam Arts and Support Studio', 'কদম শিল্প ও সহায়তা স্টুডিও', 9, 'visit',
            ['step-free' => 'available', 'toilet' => 'available', 'text-contact' => 'available', 'quiet' => 'available'],
            [
                ['entertainment', 'cinema', 'Community film screening', 'কমিউনিটি চলচ্চিত্র প্রদর্শনী', 'Ask the programme desk about screening times, captions and seating options for the selected film.', 'নির্বাচিত সিনেমার প্রদর্শনীর সময়, ক্যাপশন ও আসনের বিকল্প সম্পর্কে ডেস্কে জেনে নিন।'],
                ['health', null, 'Family mobility consultation', 'পরিবারের জন্য চলাফেরা পরামর্শ', 'An intake appointment gathers daily mobility concerns and provides a written list of questions for follow-up care.', 'দৈনন্দিন চলাফেরার সমস্যা শোনা হয় এবং পরবর্তী সেবার জন্য প্রশ্নের লিখিত তালিকা দেওয়া হয়।'],
                ['sports', null, 'Indoor target games', 'ঘরের ভেতর লক্ষ্যভিত্তিক খেলা', 'Small groups practise aiming and turn-taking using lightweight equipment and adjustable targets.', 'হালকা সরঞ্জাম ও বদলানো যায় এমন লক্ষ্য ব্যবহার করে ছোট দলে নিশানা ও পালাক্রমে খেলার অনুশীলন হয়।'],
            ],
        ],
        [
            'Wari', 'ওয়ারী', 'Old City Culture and Advice House', 'পুরান শহর সংস্কৃতি ও পরামর্শ কেন্দ্র', 8, 'form',
            ['step-free' => 'unknown', 'toilet' => 'conditional', 'text-contact' => 'available', 'tactile' => 'unavailable'],
            [
                ['entertainment', 'heritage', 'Neighbourhood heritage walk briefing', 'এলাকার ঐতিহ্যভ্রমণের প্রস্তুতি', 'The introduction covers a short route through the neighbourhood, with information on surfaces and planned rest stops.', 'এলাকার সংক্ষিপ্ত ভ্রমণপথ, রাস্তার অবস্থা ও পরিকল্পিত বিশ্রামের স্থান সম্পর্কে শুরুতেই জানানো হয়।'],
                ['legal-aid', null, 'Documents and appointment clinic', 'কাগজপত্র ও সাক্ষাতের পরামর্শ', 'Bring copies of relevant documents to discuss what to take to an advice appointment.', 'পরামর্শের সাক্ষাতে কী নিয়ে যেতে হবে তা বুঝতে প্রাসঙ্গিক কাগজের কপি নিয়ে আসুন।'],
                ['education', null, 'Accessible reading club', 'প্রবেশগম্য পাঠচক্র', 'Participants can ask for large-print reading notes before joining the weekly discussion.', 'সাপ্তাহিক আলোচনায় যোগ দেওয়ার আগে বড় অক্ষরে লেখা পড়ার নোট চাওয়া যায়।'],
            ],
        ],
        [
            'Tongi', 'টঙ্গী', 'Railgate Community Services Desk', 'রেলগেট কমিউনিটি সেবা ডেস্ক', null, null, [],
            [
                ['employment', null, 'Interview preparation session', 'সাক্ষাৎকার প্রস্তুতির সেশন', 'Participants practise common interview questions and prepare a short introduction for employers.', 'অংশগ্রহণকারীরা সাধারণ সাক্ষাৎকার প্রশ্নের অনুশীলন করেন ও নিজের সংক্ষিপ্ত পরিচিতি প্রস্তুত করেন।'],
                ['training', null, 'Customer communication workshop', 'গ্রাহকের সঙ্গে যোগাযোগের কর্মশালা', 'Role-play exercises cover asking clarifying questions and keeping a written record of customer requests.', 'ভূমিকাভিনয়ে স্পষ্ট করার জন্য প্রশ্ন করা ও গ্রাহকের অনুরোধ লিখে রাখার অনুশীলন করা হয়।'],
                ['accommodation', null, 'Guest room availability desk', 'অতিথিকক্ষের খোঁজ', 'The desk answers questions about dates, fees and the room layout before a reservation is confirmed.', 'সংরক্ষণ নিশ্চিত করার আগে তারিখ, ফি ও কক্ষের বিন্যাস নিয়ে ডেস্কে জিজ্ঞাসা করা যায়।'],
            ],
        ],
        [
            'Narayanganj Sadar', 'নারায়ণগঞ্জ সদর', 'Portside Community Arts Centre', 'পোর্টসাইড কমিউনিটি শিল্পকেন্দ্র', null, null, [],
            [
                ['entertainment', 'museum', 'Local history archive visit', 'স্থানীয় ইতিহাসের সংগ্রহশালা পরিদর্শন', 'A scheduled visit introduces photographs, maps and oral histories from the surrounding community.', 'নির্ধারিত পরিদর্শনে আশপাশের এলাকার আলোকচিত্র, মানচিত্র ও মুখে বলা ইতিহাসের সঙ্গে পরিচয় করানো হয়।'],
                ['entertainment', 'park', 'Riverside group outings', 'নদীর পাড়ে দলীয় ভ্রমণ', 'The coordinator provides a plan for entrances, meeting points and breaks before a group outing.', 'দলীয় ভ্রমণের আগে সমন্বয়কারী প্রবেশপথ, জমায়েতের স্থান ও বিরতির পরিকল্পনা জানান।'],
                ['sports', null, 'Beginner table tennis practice', 'নতুনদের টেবিল টেনিস অনুশীলন', 'Sessions introduce racket handling and easy rally practice with breaks between activities.', 'সেশনে র‍্যাকেট ধরা ও সহজভাবে বল আদান-প্রদানের অনুশীলন হয়, মাঝে বিরতি থাকে।'],
            ],
        ],
    ];

    $features = array_keys(App\Support\Catalogue::terms()['features']);
    foreach ($locations as [$area, $areaBn, $name, $nameBn, $score, $method, $profile, $services]) {
        if (DB::table('organizations')->where('is_example', true)->where('name', $name)->exists()) {
            continue;
        }
        $organization = DB::table('organizations')->insertGetId(['name' => $name, 'name_bn' => $nameBn, 'is_example' => true]);
        $place = DB::table('places')->insertGetId([
            'organization_id' => $organization, 'name' => $area.' centre', 'name_bn' => $areaBn.' কেন্দ্র',
            'area' => $areaBn, 'address' => $area, 'map_query' => $area.', Bangladesh', 'consent' => 1,
        ]);
        $audit = null;
        if ($score !== null) {
            $audit = DB::table('assessments')->insertGetId([
                'place_id' => $place, 'method' => $method, 'assessed' => today()->toDateString(),
                'expires' => today()->addYear()->toDateString(), 'half_stars' => $score,
                'reviewer' => 'Local example reviewer', 'rationale' => 'Example assessment record', 'rubric_version' => 'example-2026-12',
            ]);
            DB::table('approved_assessments')->insert(['place_id' => $place, 'assessment_id' => $audit]);
        }
        foreach ($services as [$category, $subcategory, $title, $titleBn, $details, $detailsBn]) {
            $service = DB::table('services')->insertGetId([
                'organization_id' => $organization, 'category' => $category, 'subcategory' => $subcategory,
                'title' => $title, 'title_bn' => $titleBn, 'details' => $details, 'details_bn' => $detailsBn,
            ]);
            $offering = DB::table('offerings')->insertGetId([
                'organization_id' => $organization, 'place_id' => $place, 'service_id' => $service,
                'hours' => '10:00–16:00', 'contact' => 'enquiries@example.test', 'fee' => 'Ask about fees',
                'booking' => 'Request an appointment and describe any access arrangements you need.',
                'active' => 1,
            ]);
            if ($audit !== null) {
                foreach ($features as $feature) {
                    $state = $profile[$feature] ?? 'unknown';
                    DB::table('findings')->insert([
                        'assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => $feature,
                        'state' => $state, 'note' => $state === 'conditional' ? 'Ask the centre to arrange access before visiting.' : '',
                    ]);
                }
            }
        }
    }
};

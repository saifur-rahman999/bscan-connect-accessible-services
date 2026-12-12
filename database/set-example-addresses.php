<?php

use App\Support\AreaDirectory;
use Illuminate\Support\Facades\DB;

return static function (): void {
    // Fictional plot, lane and landmark names. The surrounding neighbourhoods are used for area search.
    $addresses = [
        ['Mirpur Community Resource Centre', 'East Branch',
            'Plot MP-E12, Ujan House, Prabhat Lane 4, Block C, Mirpur Section 10, Dhaka, Level 1',
            'প্লট এমপি-ই১২, উজান ভবন, প্রভাত লেন ৪, ব্লক সি, মিরপুর সেকশন ১০, ঢাকা, প্রথম তলা',
            'Opposite the Prabhat Reading Pavilion', 'প্রভাত পাঠপ্যাভিলিয়নের বিপরীতে',
            'Use the east-side entrance on Prabhat Lane and follow the lift sign to Level 1.', 'প্রভাত লেনের পূর্ব পাশের প্রবেশপথ দিয়ে ঢুকে লিফটের নির্দেশনা ধরে প্রথম তলায় যান।'],
        ['Mirpur Community Resource Centre', 'West Branch',
            'Plot MP-W07, Pashchima House, Neelpath Lane 2, Block A, Mirpur Section 2, Dhaka, Ground floor',
            'প্লট এমপি-ডব্লিউ০৭, পশ্চিমা ভবন, নীলপথ লেন ২, ব্লক এ, মিরপুর সেকশন ২, ঢাকা, নিচতলা',
            'Beside the Neelpath community courtyard', 'নীলপথ কমিউনিটি আঙিনার পাশে',
            'Enter from the west gate and ask at the ground-floor reception desk.', 'পশ্চিম গেট দিয়ে ঢুকে নিচতলার অভ্যর্থনা ডেস্কে জিজ্ঞাসা করুন।'],
        ['Lakeview Learning and Access Centre', 'Banani centre',
            'Plot BA-09, Lakeview Annex, Shobuj Lake Lane 3, Block D, Banani, Dhaka, Ground floor',
            'প্লট বিএ-০৯, লেকভিউ অ্যানেক্স, সবুজ লেক লেন ৩, ব্লক ডি, বনানী, ঢাকা, নিচতলা',
            'Next to the Shobuj Lake noticeboard', 'সবুজ লেক নোটিশ বোর্ডের পাশে',
            'Use the signed courtyard entrance from Shobuj Lake Lane.', 'সবুজ লেক লেন থেকে নির্দেশনাযুক্ত আঙিনার প্রবেশপথ ব্যবহার করুন।'],
        ['Shapla Family Support Hub', 'Badda centre',
            'Plot BD-11, Pankouri House, Shapla Garden Lane 2, North Badda, Dhaka, Ground floor',
            'প্লট বিডি-১১, পানকৌড়ি ভবন, শাপলা গার্ডেন লেন ২, উত্তর বাড্ডা, ঢাকা, নিচতলা',
            'Opposite the Shapla Garden pavilion', 'শাপলা গার্ডেন প্যাভিলিয়নের বিপরীতে',
            'Enter through the gate facing the lane and follow the reception sign.', 'লেনমুখী গেট দিয়ে ঢুকে অভ্যর্থনার নির্দেশনা অনুসরণ করুন।'],
        ['Northside Skills and Recreation Centre', 'Uttara centre',
            'Plot UT-21, Northstar Annex, Meghmala Lane 6, Sector 7, Uttara, Dhaka, Level 1',
            'প্লট ইউটি-২১, নর্থস্টার অ্যানেক্স, মেঘমালা লেন ৬, সেক্টর ৭, উত্তরা, ঢাকা, প্রথম তলা',
            'Beside the Meghmala waiting pavilion', 'মেঘমালা অপেক্ষা প্যাভিলিয়নের পাশে',
            'Enter at the north reception and follow the signs for Level 1.', 'উত্তরের অভ্যর্থনা দিয়ে ঢুকে প্রথম তলার নির্দেশনা অনুসরণ করুন।'],
        ['Riverbank Community Learning House', 'Savar centre',
            'Plot SV-08, Riverbank House, Shaluk Lane 4, East neighbourhood, Savar, Dhaka District, Ground floor',
            'প্লট এসভি-০৮, রিভারব্যাংক ভবন, শালুক লেন ৪, পূর্ব পাড়া, সাভার, ঢাকা জেলা, নিচতলা',
            'Next to the Shaluk reading courtyard', 'শালুক পাঠচত্বরের পাশে',
            'Check in at the gate before proceeding to the ground-floor room.', 'নিচতলার কক্ষে যাওয়ার আগে গেটে উপস্থিতির কথা জানান।'],
        ['Kadam Arts and Support Studio', 'Mohammadpur centre',
            'Plot MD-12, Kadam Annex, Kadambini Lane 5, Block B, Mohammadpur, Dhaka, Ground floor',
            'প্লট এমডি-১২, কদম অ্যানেক্স, কাদম্বিনী লেন ৫, ব্লক বি, মোহাম্মদপুর, ঢাকা, নিচতলা',
            'Across from the Kadambini arts courtyard', 'কাদম্বিনী শিল্পচত্বরের বিপরীতে',
            'Use the courtyard entrance marked with the reception sign.', 'অভ্যর্থনার চিহ্ন দেওয়া আঙিনার প্রবেশপথটি ব্যবহার করুন।'],
        ['Old City Culture and Advice House', 'Wari centre',
            'Plot WA-16, Sonali House, Kathgolap Lane 3, South neighbourhood, Wari, Dhaka, Level 1',
            'প্লট ডব্লিউএ-১৬, সোনালি ভবন, কাঠগোলাপ লেন ৩, দক্ষিণ পাড়া, ওয়ারী, ঢাকা, প্রথম তলা',
            'Beside the Kathgolap visitors pavilion', 'কাঠগোলাপ দর্শনার্থী প্যাভিলিয়নের পাশে',
            'Ask the front desk about arrangements for reaching Level 1.', 'প্রথম তলায় যাওয়ার ব্যবস্থা সম্পর্কে সামনের ডেস্কে জেনে নিন।'],
        ['Railgate Community Services Desk', 'Tongi centre',
            'Plot TG-05, Railgate House, Shuktara Lane 1, East neighbourhood, Tongi, Gazipur, Ground floor',
            'প্লট টিজি-০৫, রেলগেট ভবন, শুকতারা লেন ১, পূর্ব পাড়া, টঙ্গী, গাজীপুর, নিচতলা',
            'Next to the Shuktara noticeboard', 'শুকতারা নোটিশ বোর্ডের পাশে',
            'The reception counter is just inside the main entrance.', 'প্রধান প্রবেশপথ দিয়ে ঢুকলেই অভ্যর্থনা কাউন্টার।'],
        ['Portside Community Arts Centre', 'Narayanganj Sadar centre',
            'Plot NS-19, Portside Annex, Pal Tola Lane 2, South neighbourhood, Narayanganj Sadar, Ground floor',
            'প্লট এনএস-১৯, পোর্টসাইড অ্যানেক্স, পালতোলা লেন ২, দক্ষিণ পাড়া, নারায়ণগঞ্জ সদর, নিচতলা',
            'Across from the Pal Tola reading courtyard', 'পালতোলা পাঠচত্বরের বিপরীতে',
            'Use the front entry and check in at the visitor desk.', 'সামনের প্রবেশপথ দিয়ে ঢুকে দর্শনার্থী ডেস্কে জানান।'],
        ['Banasree Learning and Inclusion Centre', 'Banasree centre',
            'Plot BN-14, Udayan House, Shapla Shade Lane 4, Block B, Banasree, Dhaka, Level 1',
            'প্লট বিএন-১৪, উদয়ন ভবন, শাপলাছায়া লেন ৪, ব্লক বি, বনশ্রী, ঢাকা, প্রথম তলা',
            'Beside the Shapla Shade reading pavilion', 'শাপলাছায়া পাঠপ্যাভিলিয়নের পাশে',
            'Follow the path from the gate to the lift and the Level 1 reception.', 'গেট থেকে নির্ধারিত পথ ধরে লিফট ও প্রথম তলার অভ্যর্থনায় যান।'],
        ['Banasree Family Care and Stay Desk', 'Banasree centre',
            'Plot BN-23, Sheuli House, Midday Lane 6, Block D, Banasree, Dhaka, Ground floor',
            'প্লট বিএন-২৩, শিউলি ভবন, মধ্যাহ্ন লেন ৬, ব্লক ডি, বনশ্রী, ঢাকা, নিচতলা',
            'Opposite the Midday waiting pavilion', 'মধ্যাহ্ন অপেক্ষা প্যাভিলিয়নের বিপরীতে',
            'The marked reception entrance faces Midday Lane.', 'অভ্যর্থনার চিহ্ন দেওয়া প্রবেশপথটি মধ্যাহ্ন লেনের দিকে।'],
        ['Banasree Skills and Advice Hub', 'Banasree centre',
            'Plot BN-31, Dolon Annex, Krishnachura Lane 2, Block F, Banasree, Dhaka, Level 1',
            'প্লট বিএন-৩১, দোলন অ্যানেক্স, কৃষ্ণচূড়া লেন ২, ব্লক এফ, বনশ্রী, ঢাকা, প্রথম তলা',
            'Beside the Krishnachura noticeboard', 'কৃষ্ণচূড়া নোটিশ বোর্ডের পাশে',
            'From the gate, follow signs for the lift and advice desk.', 'গেট থেকে লিফট ও পরামর্শ ডেস্কের নির্দেশনা অনুসরণ করুন।'],
        ['Banasree Community Culture Centre', 'Banasree centre',
            'Plot BN-40, Alpona Hall, Tuli Lane 7, Block H, Banasree, Dhaka, Ground floor',
            'প্লট বিএন-৪০, আলপনা হল, তুলি লেন ৭, ব্লক এইচ, বনশ্রী, ঢাকা, নিচতলা',
            'Beside the Tuli arts courtyard', 'তুলি শিল্পচত্বরের পাশে',
            'Use the foyer entrance facing the courtyard.', 'চত্বরমুখী প্রবেশলবির দরজা ব্যবহার করুন।'],
        ['Mirpur Learning Bridge Centre', 'Mirpur centre',
            'Plot MP-21, Sopan House, Shikkha Lane 3, Block B, Mirpur Section 6, Dhaka, Level 1',
            'প্লট এমপি-২১, সোপান ভবন, শিক্ষা লেন ৩, ব্লক বি, মিরপুর সেকশন ৬, ঢাকা, প্রথম তলা',
            'Across from the Shikkha reading pavilion', 'শিক্ষা পাঠপ্যাভিলিয়নের বিপরীতে',
            'The main gate leads to the reception and lift.', 'প্রধান গেট থেকে অভ্যর্থনা ও লিফটে যাওয়া যায়।'],
        ['Mirpur Care and Accommodation Desk', 'Mirpur centre',
            'Plot MP-30, Nibash House, Jotsna Lane 1, Block D, Mirpur Section 11, Dhaka, Ground floor',
            'প্লট এমপি-৩০, নিবাস ভবন, জোছনা লেন ১, ব্লক ডি, মিরপুর সেকশন ১১, ঢাকা, নিচতলা',
            'Beside the Jotsna waiting courtyard', 'জোছনা অপেক্ষা চত্বরের পাশে',
            'Check in at the courtyard reception.', 'চত্বরের অভ্যর্থনা ডেস্কে উপস্থিতির কথা জানান।'],
        ['Mirpur Work and Skills Desk', 'Mirpur centre',
            'Plot MP-44, Udyog Annex, Karukaj Lane 6, Block A, Mirpur Section 1, Dhaka, Ground floor',
            'প্লট এমপি-৪৪, উদ্যোগ অ্যানেক্স, কারুকাজ লেন ৬, ব্লক এ, মিরপুর সেকশন ১, ঢাকা, নিচতলা',
            'Opposite the Karukaj noticeboard', 'কারুকাজ নোটিশ বোর্ডের বিপরীতে',
            'Use the lane entrance marked with the employment desk sign.', 'কর্মসংস্থান ডেস্কের চিহ্ন দেওয়া লেনের প্রবেশপথ ব্যবহার করুন।'],
        ['Mirpur Arts, Sports and Visitor Hub', 'Mirpur centre',
            'Plot MP-56, Chitrangan Hall, Rongtuli Lane 5, Block E, Mirpur Section 12, Dhaka, Ground floor',
            'প্লট এমপি-৫৬, চিত্রাঙ্গন হল, রংতুলি লেন ৫, ব্লক ই, মিরপুর সেকশন ১২, ঢাকা, নিচতলা',
            'Beside the Rongtuli visitor courtyard', 'রংতুলি দর্শনার্থী চত্বরের পাশে',
            'Enter through the foyer and ask for the activity room.', 'প্রবেশলবি দিয়ে ঢুকে কার্যক্রমের কক্ষ সম্পর্কে জিজ্ঞাসা করুন।'],
        ['Banasree Open Learning Workshop', 'Banasree centre',
            'Plot BN-52, Projonmo House, Pathshala Lane 8, Block C, Banasree, Dhaka, Level 1',
            'প্লট বিএন-৫২, প্রজন্ম ভবন, পাঠশালা লেন ৮, ব্লক সি, বনশ্রী, ঢাকা, প্রথম তলা',
            'Next to the Pathshala reading pavilion', 'পাঠশালা পাঠপ্যাভিলিয়নের পাশে',
            'Use the front gate and follow the lift sign beyond reception.', 'সামনের গেট দিয়ে ঢুকে অভ্যর্থনার পর লিফটের নির্দেশনা অনুসরণ করুন।'],
        ['Banasree Pathways Care House', 'Banasree centre',
            'Plot BN-63, Disha House, Shiuli Shade Lane 2, Block E, Banasree, Dhaka, Ground floor',
            'প্লট বিএন-৬৩, দিশা ভবন, শিউলিছায়া লেন ২, ব্লক ই, বনশ্রী, ঢাকা, নিচতলা',
            'Opposite the Shiuli Shade bench pavilion', 'শিউলিছায়া বেঞ্চ প্যাভিলিয়নের বিপরীতে',
            'The ground-floor desk is inside the signed main gate.', 'নির্দেশনাযুক্ত প্রধান গেটের ভেতর নিচতলায় ডেস্কটি।'],
        ['Banasree Canvas and Play Studio', 'Banasree centre',
            'Plot BN-75, Akash Hall, Jolrong Lane 9, Block G, Banasree, Dhaka, Ground floor',
            'প্লট বিএন-৭৫, আকাশ হল, জলরং লেন ৯, ব্লক জি, বনশ্রী, ঢাকা, নিচতলা',
            'Beside the Jolrong arts pavilion', 'জলরং শিল্পপ্যাভিলিয়নের পাশে',
            'Use the courtyard entrance and check in at the studio desk.', 'চত্বরের প্রবেশপথ দিয়ে ঢুকে স্টুডিও ডেস্কে জানান।'],
        ['Mirpur Learning and Employment Workshop', 'Mirpur centre',
            'Plot MP-68, Diganta House, Arohon Lane 8, Block C, Mirpur Section 7, Dhaka, Level 1',
            'প্লট এমপি-৬৮, দিগন্ত ভবন, আরোহণ লেন ৮, ব্লক সি, মিরপুর সেকশন ৭, ঢাকা, প্রথম তলা',
            'Opposite the Arohon reading pavilion', 'আরোহণ পাঠপ্যাভিলিয়নের বিপরীতে',
            'The front entrance leads to the lift and Level 1 desk.', 'সামনের প্রবেশপথ দিয়ে লিফট ও প্রথম তলার ডেস্কে যাওয়া যায়।'],
        ['Mirpur Neighbourhood Health and Stay Desk', 'Mirpur centre',
            'Plot MP-79, Chhaya House, Nimchhaya Lane 4, Block B, Mirpur Section 13, Dhaka, Ground floor',
            'প্লট এমপি-৭৯, ছায়া ভবন, নিমছায়া লেন ৪, ব্লক বি, মিরপুর সেকশন ১৩, ঢাকা, নিচতলা',
            'Next to the Nimchhaya waiting pavilion', 'নিমছায়া অপেক্ষা প্যাভিলিয়নের পাশে',
            'Enter through the lane-facing gate and check in at the ground-floor desk.', 'লেনমুখী গেট দিয়ে ঢুকে নিচতলার ডেস্কে জানান।'],
        ['Mirpur Story and Recreation Studio', 'Mirpur centre',
            'Plot MP-88, Kothangon Hall, Chhoto Golpo Lane 7, Block D, Mirpur Section 14, Dhaka, Ground floor',
            'প্লট এমপি-৮৮, কথাঙ্গন হল, ছোটগল্প লেন ৭, ব্লক ডি, মিরপুর সেকশন ১৪, ঢাকা, নিচতলা',
            'Beside the Chhoto Golpo visitors courtyard', 'ছোটগল্প দর্শনার্থী চত্বরের পাশে',
            'Contact reception in advance for the entrance arrangement.', 'প্রবেশপথের ব্যবস্থা জানতে আগে থেকে অভ্যর্থনায় যোগাযোগ করুন।'],
    ];

    $areas = new AreaDirectory([]);
    foreach ($addresses as [$provider, $branch, $address, $addressBn, $landmark, $landmarkBn, $entrance, $entranceBn]) {
        $place = DB::table('places as p')->join('organizations as g', 'g.id', '=', 'p.organization_id')
            ->where('g.is_example', true)->where('g.name', $provider)->where('p.name', $branch)
            ->select('p.*')->lockForUpdate()->first();
        if (!$place) {
            continue;
        }

        $area = $areas->label($place->area, 'en');
        if ($place->address_bn !== null || !in_array($place->address, [$place->area, $area, "$area, Dhaka", "Fictional address in $area"], true)) {
            continue;
        }

        $changes = ['address' => $address, 'address_bn' => $addressBn];
        if ($place->landmark === null && $place->landmark_bn === null) {
            $changes += ['landmark' => $landmark, 'landmark_bn' => $landmarkBn];
        }
        if (in_array($place->entrance, [null, 'East-side entrance.'], true) && $place->entrance_bn === null) {
            $changes += ['entrance' => $entrance, 'entrance_bn' => $entranceBn];
        }
        DB::table('places')->where('id', $place->id)->update($changes);
    }
};

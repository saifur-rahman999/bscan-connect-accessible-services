@extends('layout')
@php
$bn = $locale === 'bn';
$languagePath = '/information/'.$section;
$titles = [
    'ratings' => ['How accessibility ratings work', 'প্রবেশগম্যতার রেটিং কীভাবে দেওয়া হয়'],
    'accessibility' => ['Website accessibility', 'ওয়েবসাইটের প্রবেশগম্যতা'],
    'privacy' => ['Data and privacy', 'তথ্য ও গোপনীয়তা'],
];
$title = $titles[$section][$bn ? 1 : 0];
@endphp
@section('title', $title)
@section('body')
<article class="content-panel information-page">
    <h1>{{ $title }}</h1>
    @switch($section)
    @case('ratings')
        <p>{{ $bn ? 'রেটিংটি সেবাস্থলের জন্য। সেখানে কোনো নির্দিষ্ট সেবা নিতে কী কী সুবিধা পাওয়া যায়, তা সেবার পাতায় আলাদাভাবে দেখানো হয়।' : 'The rating applies to the location. Each service page separately lists the features recorded for that service.' }}</p>
        <h2>{{ $bn ? 'মূল্যায়নের উৎস' : 'Assessment source' }}</h2>
        <p>{{ $bn ? 'বি-স্ক্যান সেবাদাতার ফর্ম পর্যালোচনা করে প্রাথমিক রেটিং দিতে পারে। সরেজমিন মূল্যায়ন হলে তার ধরন ও তারিখ আলাদা করে লেখা থাকে। কেবল চলতি অনুমোদিত মূল্যায়নের রেটিং প্রকাশ করা হয়।' : 'B-SCAN can issue an initial rating after reviewing a provider’s form. An on-site assessment is identified separately and dated. Only a current approved assessment supplies a published rating.' }}</p>
        <p>{{ $bn ? '‘আগে থেকে ব্যবস্থা করতে হবে’ বা ‘তথ্য জানা যায়নি’ লেখা কোনো সুবিধা নিশ্চিত ম্যাচ হিসেবে গণনা করা হয় না। উদাহরণ তালিকার তথ্য ও যাচাইয়ের চিহ্ন কাল্পনিক।' : 'Features that require arrangements or have an unknown status do not count as confirmed matches. Information and verification badges on example listings are fictional.' }}</p>
        @break
    @case('accessibility')
        <p>{{ $bn ? 'কীবোর্ডে Tab দিয়ে লিংক ও ফর্মে যেতে পারেন। প্রথমে মূল অংশে যাওয়ার লিংক পাওয়া যায়। শিরোনামের প্রদর্শন মেনু থেকে লেখার আকার, বৈপরীত্য ও লিংকের দাগ বদলানো যায়।' : 'Use Tab to move through links and forms. The first link skips to the main content. The Display menu lets you change text size, contrast and link underlining.' }}</p>
        <p>{{ $bn ? 'কথা বলে খোঁজার সুবিধা ব্রাউজারের ওপর নির্ভর করে। অনুসন্ধান লিখেও করা যায়। ভুল সেবার তথ্য জানাতে সেই সেবার পাতায় প্রতিবেদন পাঠানোর ফর্ম ব্যবহার করুন।' : 'Voice search depends on your browser. You can also type your request. Use the reporting form on a service page to flag incorrect service information.' }}</p>
        @break
    @case('privacy')
        <p>{{ $bn ? 'অনুসন্ধানে কারও নাম বা পূর্ণ ঠিকানা দেওয়ার প্রয়োজন নেই। মূল লেখা পর্যালোচনা ও সংশোধনের জন্য সংক্ষিপ্ত সময় এই সেশনে রাখা হয়। ফলাফল দেখলে বা নতুন করে শুরু করলে সেই খসড়া সরানো হয়।' : 'You can leave names and exact addresses out of a search. Your description stays briefly in this session for review and editing. The draft is cleared when you view results or start over.' }}</p>
        <p>{{ $bn ? 'কথা থেকে লেখা তৈরি করতে আপনার ব্রাউজার তার নিজস্ব সেবা প্রদানকারীকে অডিও পাঠাতে পারে। বাইরের মানচিত্র খোলা আপনার পছন্দের ওপর নির্ভর করে।' : 'Your browser may send audio to its speech recognition provider. External maps open when you choose a map link.' }}</p>
        <p>{{ $bn ? 'সেবার ভুল তথ্য জানালে কর্মীরা প্রতিবেদনটি দেখতে পারেন। উত্তরের জন্য দেওয়া যোগাযোগের তথ্য ঐচ্ছিক এবং সেবার পাতায় প্রকাশ করা হয় না।' : 'Staff can review service reports. Reply contact information is optional and is kept off public service pages.' }}</p>
        <p>{{ $bn ? 'প্রদর্শনের পছন্দ এবং সাইন ইন ছাড়া সংরক্ষিত সেবা আপনার ব্রাউজারে থাকে।' : 'Display preferences and services saved while signed out are stored in your browser.' }}</p>
        <p>{{ $bn ? 'অ্যাকাউন্ট খুললে আপনার নাম, ইমেইল, সংরক্ষিত সেবা ও ঐচ্ছিক প্রবেশগম্যতার পছন্দ অ্যাকাউন্টে থাকে। কর্মীরা পর্যালোচনা যাচাই করেন, আর অনুমোদিত লেখা আপনার অ্যাকাউন্টের নাম ছাড়া প্রকাশ করা হয়। আমার অ্যাকাউন্ট থেকে তথ্য সংরক্ষণের পছন্দ বদলাতে বা অ্যাকাউন্ট মুছতে পারেন।' : 'Your account stores your name, email, saved services and any accessibility preferences you choose. Staff moderate reviews, and approved reviews are published without your account name. You can change preferences or delete your account from My account.' }}</p>
        @break
    @endswitch
</article>
@endsection

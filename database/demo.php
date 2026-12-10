<?php
use Illuminate\Support\Facades\DB;

return static function (): void {
    DB::transaction(function () {
        if (DB::table('organizations')->exists()) {
            throw new RuntimeException('Demo data requires an empty catalogue.');
        }
        $organization = DB::table('organizations')->insertGetId([
            'name' => 'Fictional Dhaka Learning Centre (demo)',
            'name_bn' => 'কাল্পনিক ঢাকা শিক্ষা কেন্দ্র (নমুনা)',
        ]);
        $branches = [];
        foreach (['East' => ['মিরপুর','পূর্ব শাখা'], 'West' => ['মিরপুর','পশ্চিম শাখা']] as $key => [$area, $branch]) {
            $branches[$key] = DB::table('places')->insertGetId([
                'organization_id' => $organization, 'name' => $key.' Branch (demo)', 'name_bn' => $branch.' (নমুনা)',
                'area' => $area, 'address' => 'Fictional address in Mirpur', 'consent' => 1,
                'entrance' => 'East-side entrance described for demonstration.',
            ]);
        }
        $terms = App\Support\Catalogue::terms();
        $courses = [
            ...array_keys(array_diff_key($terms['categories'], ['training' => true, 'entertainment' => true])),
        ];
        $records = [['training', null, 'Computer skills course', 'কম্পিউটার প্রশিক্ষণ']];
        foreach ($courses as $category) {
            $names = $terms['categories'][$category];
            $records[] = $category === 'education'
                ? [$category, null, 'Primary school admission', 'প্রাথমিক বিদ্যালয়ে ভর্তি']
                : [$category, null, $names[0].' programme', $names[1].' কর্মসূচি'];
        }
        foreach ($terms['entertainment'] as $subcategory => $names) {
            $records[] = ['entertainment', $subcategory, $names[0], $names[1]];
        }
        foreach ($records as [$category, $subcategory, $en, $bn]) {
            $service = DB::table('services')->insertGetId([
                'organization_id' => $organization, 'title' => $en.' (demo)', 'title_bn' => $bn.' (নমুনা)',
                'category' => $category, 'subcategory' => $subcategory,
                'details' => 'Fictional listing for the defense.', 'details_bn' => 'উপস্থাপনার জন্য কাল্পনিক তথ্য।',
            ]);
            $locations = in_array($category, ['education', 'training'], true) ? $branches : ['East' => $branches['East']];
            foreach ($locations as $branch => $place) {
                $school = $category === 'education' && $branch === 'East';
                $offering = DB::table('offerings')->insertGetId([
                    'organization_id' => $organization, 'place_id' => $place, 'service_id' => $service,
                    'hours' => '10:00–15:00', 'contact' => 'training@example.test', 'fee' => 'Free', 'active' => 1,
                    'min_age' => $school ? 5 : null, 'max_age' => $school ? 8 : null,
                ]);
                if ($school) {
                    $assessment = DB::table('approved_assessments')->where('place_id', $place)->value('assessment_id');
                    DB::table('findings')->insert([
                        'assessment_id' => $assessment, 'place_id' => $place, 'offering_id' => $offering,
                        'feature' => 'braille', 'state' => 'available', 'note' => '',
                    ]);
                }
                if ($category !== 'training') {
                    continue;
                }
                $audit = DB::table('assessments')->insertGetId([
                    'place_id' => $place, 'method' => $branch === 'East' ? 'visit' : 'form',
                    'assessed' => today()->toDateString(), 'expires' => today()->addMonth()->toDateString(),
                    'half_stars' => $branch === 'East' ? 9 : 10, 'reviewer' => 'Fictional reviewer',
                    'rationale' => 'Fictional assessment', 'rubric_version' => 'demo',
                ]);
                DB::table('approved_assessments')->insert(['place_id' => $place, 'assessment_id' => $audit]);
                DB::table('findings')->insert([
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'step-free', 'state' => 'available', 'note' => ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'toilet', 'state' => $branch === 'East' ? 'available' : 'unknown', 'note' => ''],
                ]);
            }
        }
    });
};

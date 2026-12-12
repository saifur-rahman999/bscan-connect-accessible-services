<?php

use Illuminate\Support\Facades\DB;

return static function (array $locations): void {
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
        foreach ($services as $entry) {
            [$category, $subcategory, $title, $titleBn, $details, $detailsBn] = $entry;
            $options = $entry[6] ?? [];
            $access = array_replace($profile, $options['access'] ?? []);
            $service = DB::table('services')->insertGetId([
                'organization_id' => $organization, 'category' => $category, 'subcategory' => $subcategory,
                'title' => $title, 'title_bn' => $titleBn, 'details' => $details, 'details_bn' => $detailsBn,
            ]);
            $offering = DB::table('offerings')->insertGetId([
                'organization_id' => $organization, 'place_id' => $place, 'service_id' => $service,
                'hours' => '10:00–16:00', 'contact' => 'enquiries@example.test', 'fee' => 'Ask about fees',
                'booking' => 'Request an appointment and describe any access arrangements you need.',
                'active' => 1, 'min_age' => $options['min_age'] ?? null, 'max_age' => $options['max_age'] ?? null,
            ]);
            if ($audit !== null) {
                foreach ($features as $feature) {
                    $state = $access[$feature] ?? 'unknown';
                    DB::table('findings')->insert([
                        'assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => $feature,
                        'state' => $state, 'note' => $state === 'conditional' ? 'Ask the centre to arrange access before visiting.' : '',
                    ]);
                }
            }
        }
    }
};

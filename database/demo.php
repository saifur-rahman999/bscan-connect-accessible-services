<?php
use Illuminate\Support\Facades\DB;

return static function (): void {
    DB::transaction(function () {
        if (DB::table('organizations')->exists()) {
            throw new RuntimeException('Demo data requires an empty catalogue.');
        }
        $organization = DB::table('organizations')->insertGetId([
            'name' => 'Mirpur Community Resource Centre',
            'is_example' => true,
            'name_bn' => 'মিরপুর কমিউনিটি রিসোর্স সেন্টার',
        ]);
        $branches = [];
        foreach (['East' => ['মিরপুর','পূর্ব শাখা'], 'West' => ['মিরপুর','পশ্চিম শাখা']] as $key => [$area, $branch]) {
            $branches[$key] = DB::table('places')->insertGetId([
                'organization_id' => $organization, 'name' => $key.' Branch', 'name_bn' => $branch,
                'area' => $area, 'address' => 'Mirpur, Dhaka', 'consent' => 1,
                'entrance' => $key === 'East' ? 'East-side entrance.' : null,
            ]);
        }
        $terms = App\Support\Catalogue::terms();
        $records = require database_path('example-services.php');
        foreach ($records as $key => [$titles, $description, $descriptionBn, $booking]) {
            $subcategory = isset($terms['entertainment'][$key]) ? $key : null;
            $category = $subcategory ? 'entertainment' : $key;
            $service = DB::table('services')->insertGetId([
                'organization_id' => $organization, 'title' => $titles[0], 'title_bn' => $titles[1],
                'category' => $category, 'subcategory' => $subcategory,
                'details' => $description, 'details_bn' => $descriptionBn,
            ]);
            $locations = in_array($category, ['education', 'training'], true) ? $branches : ['East' => $branches['East']];
            foreach ($locations as $branch => $place) {
                $school = $category === 'education' && $branch === 'East';
                $offering = DB::table('offerings')->insertGetId([
                    'organization_id' => $organization, 'place_id' => $place, 'service_id' => $service,
                    'hours' => '10:00–15:00', 'contact' => 'enquiries@example.test', 'fee' => 'Ask about fees',
                    'booking' => $booking, 'active' => 1,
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
                    'half_stars' => $branch === 'East' ? 9 : 10, 'reviewer' => 'Local example reviewer',
                    'rationale' => 'Example assessment record', 'rubric_version' => 'demo',
                ]);
                DB::table('approved_assessments')->insert(['place_id' => $place, 'assessment_id' => $audit]);
                DB::table('findings')->insert([
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'step-free', 'state' => 'available', 'note' => ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'toilet', 'state' => $branch === 'East' ? 'available' : 'unknown', 'note' => ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'text-contact', 'state' => 'available', 'note' => ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'interpretation', 'state' => $branch === 'East' ? 'conditional' : 'unknown', 'note' => $branch === 'East' ? 'Request an interpreter before booking.' : ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'tactile', 'state' => 'unknown', 'note' => ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'quiet', 'state' => $branch === 'East' ? 'available' : 'unavailable', 'note' => ''],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'braille', 'state' => 'na', 'note' => 'This course teaches digital tasks. Ask about Braille instruction in the primary education programme.'],
                    ['assessment_id' => $audit, 'place_id' => $place, 'offering_id' => $offering, 'feature' => 'learning-materials', 'state' => $branch === 'East' ? 'available' : 'unknown', 'note' => ''],
                ]);
            }
        }
        (require database_path('additional-examples.php'))();
        (require database_path('seed-example-locations.php'))(require database_path('neighbourhood-examples.php'));
        (require database_path('seed-example-locations.php'))(require database_path('further-neighbourhood-examples.php'));
        (require database_path('set-example-addresses.php'))();
        (require database_path('set-example-service-details.php'))();
        (require database_path('set-example-lifts.php'))();
    });
};

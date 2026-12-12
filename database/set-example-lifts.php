<?php

use Illuminate\Support\Facades\DB;

return static function (): void {
    $locations = [
        ['Mirpur Community Resource Centre', 'East Branch', 'available'],
        ['Banasree Learning and Inclusion Centre', 'Banasree centre', 'available'],
        ['Banasree Skills and Advice Hub', 'Banasree centre', 'conditional'],
        ['Mirpur Learning Bridge Centre', 'Mirpur centre', 'available'],
        ['Mirpur Learning and Employment Workshop', 'Mirpur centre', 'available'],
    ];

    foreach ($locations as [$organization, $branch, $state]) {
        $examples = DB::table('offerings as o')
            ->join('organizations as g', 'g.id', '=', 'o.organization_id')
            ->join('places as p', 'p.id', '=', 'o.place_id')
            ->join('approved_assessments as approved', 'approved.place_id', '=', 'p.id')
            ->join('assessments as a', 'a.id', '=', 'approved.assessment_id')
            ->where('g.is_example', true)->where('g.name', $organization)->where('p.name', $branch)
            ->where('a.reviewer', 'Local example reviewer')
            ->whereIn('a.rubric_version', ['demo', 'example-2026-12'])
            ->get(['o.id as offering_id', 'o.place_id', 'a.id as assessment_id']);

        foreach ($examples as $example) {
            $key = [
                'assessment_id' => $example->assessment_id, 'offering_id' => $example->offering_id,
                'feature' => 'accessible-lift',
            ];
            $values = [
                'state' => $state,
                'note' => $state === 'conditional' ? 'Ask staff to arrange lift access in advance. / লিফট ব্যবহারের ব্যবস্থা করতে আগে কর্মীদের জানান।' : '',
            ];
            DB::table('findings')->where($key)->where('state', 'unknown')->where('note', '')->update($values);
            DB::table('findings')->insertOrIgnore($key + $values + ['place_id' => $example->place_id]);
        }
    }
};

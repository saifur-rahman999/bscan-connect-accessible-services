<?php

use Illuminate\Support\Facades\DB;

return static function (): void {
    $content = json_decode(file_get_contents(database_path('example-service-guidance.json')), true, flags: JSON_THROW_ON_ERROR);
    $services = DB::table('services as s')->join('organizations as g', 'g.id', '=', 's.organization_id')
        ->where('g.is_example', true)->whereNull('s.archived_at')->whereNull('g.archived_at')
        ->select('s.id', 's.title', 's.activities', 's.activities_bn', 's.preparation', 's.preparation_bn')
        ->lockForUpdate()->get();

    foreach ($services as $service) {
        $entry = $content['services'][$service->title] ?? null;
        if ($entry === null) {
            continue;
        }
        [$activities, $activitiesBn] = $entry['activities'];
        [$preparation, $preparationBn] = $content['preparation'][$entry['preparation']];
        $changes = array_filter([
            'activities' => $service->activities === null ? $activities : null,
            'activities_bn' => $service->activities_bn === null ? $activitiesBn : null,
            'preparation' => $service->preparation === null ? $preparation : null,
            'preparation_bn' => $service->preparation_bn === null ? $preparationBn : null,
        ], fn ($value) => $value !== null);
        if ($changes) {
            DB::table('services')->where('id', $service->id)->update($changes);
        }
    }
};

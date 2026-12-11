<?php

namespace App\Support;

final class AreaDirectory
{
    public readonly array $groups;

    private array $byName = [];
    private array $byValue = [];
    private array $publishedByArea = [];

    public function __construct(iterable $published)
    {
        $groups = json_decode(file_get_contents(database_path('areas.json')), true, flags: JSON_THROW_ON_ERROR);
        $groups[] = self::wards('North', 'উত্তর', 'DNCC', 54);
        $groups[] = self::wards('South', 'দক্ষিণ', 'DSCC', 75);
        $otherAreas = [];
        foreach ($groups as $group) {
            foreach ($group['areas'] as $names) {
                $this->index($names);
            }
        }
        foreach ($published as $name) {
            $canonical = $this->canonical($name);
            if (!isset($this->byValue[$canonical])) {
                $otherAreas[] = [$name, $name];
                $this->index([$name, $name]);
            }
            $this->publishedByArea[$canonical][] = $name;
        }
        if ($otherAreas) {
            $groups[] = ['labels' => ['Other published areas', 'অন্যান্য প্রকাশিত এলাকা'], 'areas' => $otherAreas];
        }
        $this->groups = $groups;
    }

    public function canonical(string $name): string
    {
        return $this->byName[SearchText::normalize($name)] ?? $name;
    }

    public function label(string $name, string $locale): string
    {
        return $this->byValue[$this->canonical($name)][$locale === 'bn' ? 1 : 0] ?? $name;
    }

    public function publishedNames(string $name): array
    {
        return $this->publishedByArea[$this->canonical($name)] ?? [];
    }

    public function infer(string $normalizedDescription): ?string
    {
        $mentions = [];
        foreach ($this->byName as $name => $area) {
            $pattern = '/(?:^| )('.preg_quote($name, '/').'(?:ে|ের|য়|য়ের|তে|র)?)(?= |$)/u';
            preg_match_all($pattern, $normalizedDescription, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[1] as [$phrase, $start]) {
                $mentions[] = ['area' => $area, 'start' => $start, 'end' => $start + strlen($phrase)];
            }
        }

        // Distinct places stay ambiguous. An exact compound place outranks a name inside that phrase.
        $specific = array_filter($mentions, function ($mention) use ($mentions) {
            foreach ($mentions as $other) {
                if ($other['start'] <= $mention['start'] && $other['end'] >= $mention['end']
                    && ($other['start'] < $mention['start'] || $other['end'] > $mention['end'])) {
                    return false;
                }
            }
            return true;
        });
        $choices = array_values(array_unique(array_column($specific, 'area')));
        return count($choices) === 1 ? $choices[0] : null;
    }

    private function index(array $names): void
    {
        $this->byValue[$names[1]] = $names;
        foreach ($names as $name) {
            $normalized = SearchText::normalize($name);
            if ($normalized !== '') {
                $this->byName[$normalized] ??= $names[1];
            }
        }
    }

    private static function wards(string $direction, string $directionBn, string $code, int $total): array
    {
        $rows = [];
        for ($number = 1; $number <= $total; $number++) {
            $bangla = strtr((string) $number, ['0'=>'০', '1'=>'১', '2'=>'২', '3'=>'৩', '4'=>'৪', '5'=>'৫', '6'=>'৬', '7'=>'৭', '8'=>'৮', '9'=>'৯']);
            $rows[] = ["Dhaka $direction Ward $number", "ঢাকা $directionBn ওয়ার্ড $bangla", "$code Ward $number"];
        }
        return ['labels' => ["Dhaka $direction city wards", "ঢাকা $directionBn সিটি ওয়ার্ড"], 'areas' => $rows];
    }
}

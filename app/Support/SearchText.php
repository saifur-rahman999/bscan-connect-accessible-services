<?php

namespace App\Support;

final class SearchText
{
    public static function westernDigits(string $text): string
    {
        return strtr($text, ['০'=>'0', '১'=>'1', '২'=>'2', '৩'=>'3', '৪'=>'4', '৫'=>'5', '৬'=>'6', '৭'=>'7', '৮'=>'8', '৯'=>'9']);
    }

    public static function banglaDigits(string|int|float $value): string
    {
        return strtr((string) $value, ['0'=>'০', '1'=>'১', '2'=>'২', '3'=>'৩', '4'=>'৪', '5'=>'৫', '6'=>'৬', '7'=>'৭', '8'=>'৮', '9'=>'৯']);
    }

    public static function normalize(string $text): string
    {
        $text = str_replace(["\u{200C}", "\u{200D}", 'য়', 'ড়', 'ঢ়'], ['', '', 'য়', 'ড়', 'ঢ়'], $text);
        return trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', mb_strtolower(self::westernDigits($text))));
    }
}

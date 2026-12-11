<?php

namespace App\Support;

final class SearchText
{
    public static function westernDigits(string $text): string
    {
        return strtr($text, ['০'=>'0', '১'=>'1', '২'=>'2', '৩'=>'3', '৪'=>'4', '৫'=>'5', '৬'=>'6', '৭'=>'7', '৮'=>'8', '৯'=>'9']);
    }

    public static function normalize(string $text): string
    {
        $text = str_replace(["\u{200C}", "\u{200D}", 'য়', 'ড়', 'ঢ়'], ['', '', 'য়', 'ড়', 'ঢ়'], $text);
        return trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', mb_strtolower(self::westernDigits($text))));
    }
}

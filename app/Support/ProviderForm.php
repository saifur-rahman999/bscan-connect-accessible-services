<?php

namespace App\Support;

final class ProviderForm
{
    private const QUESTIONS = [
        'place' => ['প্রতিষ্ঠান বা স্থানের নাম ও শাখা'],
        'district' => ['জেলা'],
        'address' => ['ঠিকানা'],
        'category' => ['এই প্রতিষ্ঠানটি নিচের কোন সেবা দিয়ে থাকে?'],
        'entertainment' => ['প্রধান বিনোদন সেবাটি কী ধরনের?'],
        'publication' => ['আপনার দেওয়া স্থানের তথ্য ও পর্যবেক্ষণ বি-স্ক্যান কি প্রকাশ করতে পারবে?'],
        'follow_up' => ['আপনার প্রদত্ত তথ্য যাচাই করতে বি-স্ক্যান কি আপনার সঙ্গে যোগাযোগ করতে পারবে?'],
        'entrance' => ['সিঁড়ি বা উঁচু চৌকাঠ পার না হয়ে ভেতরে ঢোকা যায় কি?'],
        'wheelchair_entrance' => ['হুইলচেয়ার ব্যবহারকারী প্রবেশদ্বার দিয়ে ঢুকতে পারেন কি?'],
        'corridor' => [
            'হুইলচেয়ার ব্যবহারকারী করিডোর দিয়ে বাধাহীনভাবে প্রধান সেবার জায়গায় যেতে পারেন কি?',
            'হুইলচেয়ার ব্যবহারকারী করিডোর দিয়ে প্রধান সেবার জায়গায় যেতে পারেন কি?',
        ],
        'floor' => ['কোনো সেবা পেতে অন্য তলায় যেতে হয় কি?'],
        'toilet' => ['হুইলচেয়ার ব্যবহারকারী টয়লেটে পৌঁছে তা ব্যবহার করতে পারেন কি?'],
    ];

    private const CATEGORIES = [
        'শিক্ষা' => 'education',
        'স্বাস্থ্য' => 'health',
        'কর্মসংস্থান' => 'employment',
        'প্রশিক্ষণ/ দক্ষতা উন্নয়ন' => 'training',
        'বিনোদন' => 'entertainment',
        'খেলাধুলা' => 'sports',
        'আইনি সহায়তা' => 'legal-aid',
        'আবাসন' => 'accommodation',
    ];

    private const ENTERTAINMENT = [
        'রেস্তোরাঁ বা ক্যাফে' => 'cafe',
        'পার্ক বা পর্যটনস্থান' => 'park',
        'সিনেমা হল বা থিয়েটার' => 'cinema',
        'জাদুঘর বা সাংস্কৃতিক কেন্দ্র' => 'museum',
        'ঐতিহাসিক স্থান' => 'heritage',
        'অন্যান্য' => 'other',
    ];

    private const INDEPENDENT = [
        'নিজে, কারও সহযোগিতা ছাড়া',
        'নিজে, কারও সহায়তা ছাড়া',
        'নিজে, সহায়তাকারি ছাড়া',
    ];

    public static function rows(array $payload): array
    {
        if (array_is_list($payload)) {
            return $payload;
        }
        $rows = [];
        foreach ($payload as $question => $answer) {
            $rows[] = ['question' => (string) $question, 'answer' => $answer];
        }
        return $rows;
    }

    public static function summarize(array $payload): array
    {
        $byQuestion = [];
        foreach (self::rows($payload) as $row) {
            $label = self::normalize($row['question']);
            $answer = self::normalize($row['answer'] ?? '');
            if ($answer !== '') {
                $byQuestion[$label][] = $answer;
            }
        }
        $answers = $conflicts = [];
        foreach (self::QUESTIONS as $key => $labels) {
            $values = [];
            foreach ($labels as $label) {
                $values = array_merge($values, $byQuestion[self::normalize($label)] ?? []);
            }
            $values = array_unique($values);
            $answers[$key] = count($values) === 1 ? reset($values) : null;
            if (count($values) > 1) {
                $conflicts[] = $key;
            }
        }
        return [
            'place' => $answers['place'],
            'district' => $answers['district'],
            'address' => $answers['address'],
            'category' => self::code($answers['category'], self::CATEGORIES),
            'entertainment' => self::code($answers['entertainment'], self::ENTERTAINMENT),
            'publication' => match ($answers['publication']) {
                self::normalize('হ্যাঁ') => 'allowed',
                self::normalize('না, শুধু অভ্যন্তরীণ পর্যালোচনার জন্য') => 'declined',
                default => 'pending',
            },
            'follow_up' => match ($answers['follow_up']) {
                self::normalize('হ্যাঁ') => 'allowed',
                self::normalize('না') => 'declined',
                default => 'pending',
            },
            'suggestions' => [
                'step-free' => self::stepFree($answers),
                'toilet' => self::toilet($answers['toilet']),
            ],
            'conflicts' => $conflicts,
        ];
    }

    private static function normalize(string $value): string
    {
        $value = \Normalizer::normalize($value, \Normalizer::FORM_C) ?: $value;
        return trim(preg_replace('/[\s\p{Z}\x{FEFF}]+/u', ' ', $value));
    }

    private static function code(?string $answer, array $options): ?string
    {
        foreach ($options as $label => $code) {
            if (self::normalize($label) === $answer) {
                return $code;
            }
        }
        return null;
    }

    private static function is(?string $answer, string ...$options): bool
    {
        return in_array($answer, array_map(self::normalize(...), $options), true);
    }

    private static function stepFree(array $answers): string
    {
        if (self::is($answers['entrance'], 'না') || self::is($answers['wheelchair_entrance'], 'সম্ভব নয়') || self::is($answers['corridor'], 'সম্ভব নয়')) {
            return 'unavailable';
        }
        if (self::is($answers['entrance'], 'হ্যাঁ, বিকল্প প্রবেশপথে')
            || self::is($answers['wheelchair_entrance'], 'সহায়তা নিয়ে') || self::is($answers['corridor'], 'সহায়তা নিয়ে')) {
            return 'conditional';
        }
        if (self::is($answers['entrance'], 'হ্যাঁ, মূল প্রবেশপথে') && self::is($answers['floor'], 'না')
            && self::is($answers['wheelchair_entrance'], ...self::INDEPENDENT)
            && self::is($answers['corridor'], ...self::INDEPENDENT)) {
            return 'available';
        }
        return 'unknown';
    }

    private static function toilet(?string $answer): string
    {
        return match (true) {
            self::is($answer, ...self::INDEPENDENT) => 'available',
            self::is($answer, 'সহায়তা নিয়ে') => 'conditional',
            self::is($answer, 'সম্ভব নয়', 'প্রবেশগম্য টয়লেট নেই') => 'unavailable',
            default => 'unknown',
        };
    }
}

<?php

namespace App\Enums;

enum AssessmentCategory: string implements HasLabel
{
    case UJIKOM = 'ujikom';
    case SHIKEN = 'shiken';
    case KANJI = 'kanji';
    case KOTOBA = 'kotoba';

    public function label(): string
    {
        return match ($this) {
            self::UJIKOM => 'Ujikom',
            self::SHIKEN => 'Shiken',
            self::KANJI => 'Kanji',
            self::KOTOBA => 'Kotoba',
        };
    }
}

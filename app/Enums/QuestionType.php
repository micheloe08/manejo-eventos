<?php

namespace App\Enums;

enum QuestionType: string
{
    case ShortText = 'short_text';
    case LongText = 'long_text';
    case Number = 'number';
    case Currency = 'currency';
    case Date = 'date';
    case SingleChoice = 'single_choice';
    case MultiChoice = 'multi_choice';
    case Boolean = 'boolean';

    public function label(): string
    {
        return match ($this) {
            self::ShortText => 'Texto corto',
            self::LongText => 'Texto largo',
            self::Number => 'Número',
            self::Currency => 'Moneda',
            self::Date => 'Fecha',
            self::SingleChoice => 'Opción única',
            self::MultiChoice => 'Opción múltiple',
            self::Boolean => 'Sí / No',
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::SingleChoice, self::MultiChoice], true);
    }
}

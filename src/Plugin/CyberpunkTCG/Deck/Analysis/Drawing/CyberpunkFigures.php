<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * How a served value is written on screen — cyberpunk E6/3.2. A probability as a percentage with one decimal (two
 * when one would round a value below 1 up to 100.0 %), a count as an integer, any other number with at most two
 * decimals. A writing, never a computation: the value is the served one.
 */
final readonly class CyberpunkFigures
{
    public const string PERCENT = 'percent';

    public const string NUMBER = 'number';

    public function write(mixed $value, string $kind = self::NUMBER): string
    {
        if (!is_numeric($value)) {
            return '—';
        }

        return self::PERCENT === $kind ? $this->percent((float) $value) : $this->number((float) $value);
    }

    public function percent(float $probability): string
    {
        $text = number_format($probability * 100, 1, '.', '');
        if ('100.0' === $text && $probability < 1.0) {
            $text = number_format($probability * 100, 2, '.', '');
        }

        return $text . '%';
    }

    public function number(float $value): string
    {
        if ((float) (int) $value === $value) {
            return (string) (int) $value;
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}

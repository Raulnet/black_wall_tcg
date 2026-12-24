<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * The French words of [a name](CyberpunkDesignationNames.php#les-noms), written once for both engines — cyberpunk
 * E12/4.2: `CyberpunkDesignationNames` reads the piece in a state of the PHP engine, `CyberpunkServedNames` and
 * `CyberpunkServedWords` in what the Rust service returns. No class of the engine is read here.
 */
final class CyberpunkPieceWords
{
    public const string HIDDEN = 'Carte cachée';

    public const string HIDDEN_LINE = 'Capacité d\'une carte cachée';

    private const array ZONES = [
        'hand' => 'de la main',
        'deck' => 'du deck',
        'field' => 'du field',
        'legends' => 'des Legends',
        'eddies' => 'des Eddies',
        'trash' => 'du trash',
        'removed' => 'des cartes retirées',
    ];

    /** « Carte cachée de la main de Player 2 »: the area and the seat of a hidden card, never its rank. */
    public static function hiddenIn(string $zone, string $seat): string
    {
        return sprintf('%s %s de %s', self::HIDDEN, self::ZONES[$zone] ?? $zone, $seat);
    }

    /** « d6 (4) de Player 1 »; the shape alone when no area holds the die. */
    public static function die(string $shape, ?int $value, string $seat): string
    {
        return null === $value ? $shape : sprintf('%s (%d) de %s', $shape, $value, $seat);
    }

    public static function gigArea(string $seat): string
    {
        return 'Gig area de ' . $seat;
    }

    /** The signed gap a number `n1` names: « +1 », « −1 », « 0 ». */
    public static function signed(int $number): string
    {
        return match (true) {
            $number > 0 => '+' . $number,
            $number < 0 => "\u{2212}" . abs($number),
            default => '0',
        };
    }

    /** An option whose text nothing prints. */
    public static function option(int $index): string
    {
        return sprintf('Option %d', $index + 1);
    }

    /** @return array{0: int, 1: string}|null the seat and the area of a [name by place](CyberpunkHiddenCards.php#nom-de-place) */
    public static function place(string $piece): ?array
    {
        $zones = implode('|', array_keys(self::ZONES));

        return 1 === preg_match('/^s([01])-(' . $zones . ')-\d{2}$/', $piece, $match)
            ? [(int) $match[1], $match[2]]
            : null;
    }
}

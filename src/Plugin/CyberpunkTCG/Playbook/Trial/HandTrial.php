<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Trial;

use App\Plugin\CyberpunkTCG\Playbook\DeckDraws;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;

/**
 * One exact hand that was dealt and kept: what the weights answer beside what its games say (cyberpunk E18/3.3,
 * `document/playbook/README.md#confronter`).
 *
 * `given` is the answer of the book, whose weights this very hand made too; `without`, the one of the weights
 * computed again without its games. **The measure of `changed` is of ONE other hand**, the same in every game.
 *
 * @phpstan-import-type Fate from DealtHands
 *
 * @phpstan-type Computed array{decision: string, value: int|float|null, redraw: int|float|null}
 */
final readonly class HandTrial
{
    /** As many wins kept as changed, or never changed: the measure says nothing. */
    public const string UNSETTLED = 'unsettled';

    public const string AGREED = 'agreed';
    public const string DISAGREED = 'disagreed';

    /**
     * @param list<string> $hand    six cards, repeated as they are held
     * @param int          $pieces  {@see MulliganTrials::pieces()}
     * @param Fate         $kept
     * @param Fate         $changed the games where it was dealt, then changed
     * @param Computed     $given
     * @param Computed     $without
     */
    public function __construct(
        public array $hand,
        public int $pieces,
        public array $kept,
        public array $changed,
        public array $given,
        public array $without,
    ) {
    }

    public function repeats(): bool
    {
        return self::holdsTwice($this->hand);
    }

    /** @param list<string> $hand */
    public static function holdsTwice(array $hand): bool
    {
        return \count(array_unique($hand)) < \count($hand);
    }

    /** What keeping it won over changing it, in points: above zero, keeping won more. */
    public function gap(): int|float|null
    {
        return self::points($this->kept, $this->changed);
    }

    /** @return string {@see Mulligan::KEEP}, {@see Mulligan::CHANGE} or {@see UNSETTLED} */
    public function measured(): string
    {
        // Compared as whole numbers: no rounding decides.
        return match ($this->kept['wins'] * $this->changed['games'] <=> $this->changed['wins'] * $this->kept['games']) {
            0 => self::UNSETTLED,
            1 => Mulligan::KEEP,
            -1 => Mulligan::CHANGE,
        };
    }

    /**
     * @param Computed $computed `given` or `without`
     *
     * @return string {@see AGREED}, {@see DISAGREED}, {@see UNSETTLED}, or {@see Mulligan::UNMEASURED} when it is the
     *                computation that has no answer
     */
    public function verdict(array $computed): string
    {
        $measured = $this->measured();

        return match (true) {
            Mulligan::UNMEASURED === $computed['decision'] => Mulligan::UNMEASURED,
            self::UNSETTLED === $measured => self::UNSETTLED,
            $measured === $computed['decision'] => self::AGREED,
            default => self::DISAGREED,
        };
    }

    /**
     * What the weights say the hand is worth over a redraw, in points.
     *
     * @param Computed $computed
     */
    public static function predicted(array $computed): int|float|null
    {
        return null === $computed['value'] || null === $computed['redraw']
            ? null
            : DeckDraws::written($computed['value'] - $computed['redraw'], DeckDraws::VALUE);
    }

    /**
     * A win rate less another, in points; `null` when one has no game.
     *
     * @param Fate $one
     * @param Fate $other
     */
    public static function points(array $one, array $other): int|float|null
    {
        if (0 === $one['games'] || 0 === $other['games']) {
            return null;
        }

        return DeckDraws::written(
            100 * ($one['wins'] / $one['games'] - $other['wins'] / $other['games']),
            DeckDraws::VALUE,
        );
    }
}

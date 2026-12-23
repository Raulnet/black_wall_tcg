<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;

/**
 * The two readers a gesture was made with, and each card as the test read it (cyberpunk E12/2.9). A card is asked once,
 * after the gesture: its reading is a function of its slug.
 */
final class TapedReaders
{
    /** Neither reader: the referee knew no card, a case says `false`. */
    public const string NONE = 'none';
    /** No reader of the CardAst: every trigger met is skipped. */
    public const string PRINTED = 'printed';
    public const string AST = 'ast';

    /** @var array<string, array<string, mixed>|null> by slug, `null` for a card the readers refuse */
    private array $cards = [];

    public function __construct(
        private readonly TapedCards $tape,
        private readonly ?CharacteristicsReader $reader,
        private readonly ?Abilities $abilities,
    ) {
    }

    public function mode(): string
    {
        return match (true) {
            null === $this->reader => self::NONE,
            null === $this->abilities => self::PRINTED,
            default => self::AST,
        };
    }

    public function isMadeOf(?CharacteristicsReader $reader, ?Abilities $abilities): bool
    {
        return $reader === $this->reader && $abilities === $this->abilities;
    }

    /**
     * @param list<string> $slugs
     *
     * @return array<string, array<string, mixed>|null> by slug, `null` for a card the readers refuse
     */
    public function cards(array $slugs): array
    {
        if (null === $this->reader) {
            return [];
        }
        $read = [];
        foreach ($slugs as $slug) {
            if (!\array_key_exists($slug, $this->cards)) {
                $this->cards[$slug] = $this->tape->card($slug, $this->reader, $this->abilities);
            }
            $read[$slug] = $this->cards[$slug];
        }

        return $read;
    }

    /** @param list<string> $slugs the cards both must read alike */
    public function readsAs(self $other, array $slugs): bool
    {
        return $this === $other
            || ($this->mode() === $other->mode() && $this->cards($slugs) === $other->cards($slugs));
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Ce qu'une descente de {@see TerminalSweep} rapporte à la précédente** (task E3/3.5) : la séquence qui atteint le
 * but, ou les dimensions du budget tombées à zéro sur les feuilles qu'elle a fermées (`TerminalSweep#le-budget`).
 * Interne au balayage : la réponse publiée reste `SweepResult`, qui ne porte que des mots.
 */
final readonly class SweepSearch
{
    /**
     * @param list<string>|null $sequence la séquence trouvée, `null` tant qu'aucune
     * @param list<string>      $emptied  les dimensions vidées sur une feuille, sans doublon
     */
    public function __construct(
        public ?array $sequence = null,
        public array $emptied = [],
    ) {
    }

    /** @param list<string> $sequence */
    public static function found(array $sequence): self
    {
        return new self($sequence);
    }

    /** @param list<string> $emptied les dimensions vidées sur une feuille de plus */
    public function leaf(array $emptied): self
    {
        return new self(null, array_values(array_unique([...$this->emptied, ...$emptied])));
    }

    public function merge(self $other): self
    {
        return $this->leaf($other->emptied);
    }
}

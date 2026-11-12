<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Ce qu'une descente de {@see TerminalSweep} rapporte à la précédente** (task E3/3.5) : la séquence qui atteint le
 * but, ou les dimensions du budget tombées à zéro sur les feuilles qu'elle a fermées (`TerminalSweep#le-budget`), ou —
 * depuis la 3.5.1 — que la décision n'avait plus de copie à jouer (`TerminalSweep#budget-de-copies`), auquel cas la
 * descente remonte sans rien explorer de plus. Interne au balayage : la réponse publiée reste `SweepResult`, qui ne
 * porte que des mots.
 */
final readonly class SweepSearch
{
    /**
     * @param list<string>|null $sequence    la séquence trouvée, `null` tant qu'aucune
     * @param list<string>      $emptied     les dimensions vidées sur une feuille, sans doublon
     * @param bool              $outOfCopies le budget de copies de la décision est épuisé
     */
    public function __construct(
        public ?array $sequence = null,
        public array $emptied = [],
        public bool $outOfCopies = false,
    ) {
    }

    /** @param list<string> $sequence */
    public static function found(array $sequence): self
    {
        return new self($sequence);
    }

    /** `TerminalSweep#budget-de-copies` — plus aucune copie : la descente s'arrête et le dit. */
    public function outOfCopies(): self
    {
        return new self(null, $this->emptied, true);
    }

    /** @param list<string> $emptied les dimensions vidées sur une feuille de plus */
    public function leaf(array $emptied): self
    {
        return new self(null, array_values(array_unique([...$this->emptied, ...$emptied])), $this->outOfCopies);
    }

    public function merge(self $other): self
    {
        $merged = $this->leaf($other->emptied);

        return $other->outOfCopies ? $merged->outOfCopies() : $merged;
    }
}

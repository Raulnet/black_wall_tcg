<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use InvalidArgumentException;
use LogicException;

/**
 * **`θ`, le seuil de l'espace de décision : une frontière de bande sur l'échelle de pertinence** (`07-5-1` §3 et
 * Q14) — un seuil **absolu**, donnée du **deck**, écrite dans le Playbook et constante pour un deck en première
 * version. Sa seule source est le terme `theta` de {@see \App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues}.
 *
 * <a id="aveu"></a>
 * ## Un aveu reste un aveu
 *
 * Les 34 Playbooks portent `θ` en `unavailable` (`not_derived`, ⚖️ E2-7). {@see self::fromTerm()} en fait un `θ`
 * **indisponible** qui garde sa raison, et la task 2.14 le lit comme `D(S) = A(S)` (⚖️ E3-2) : aucune valeur par
 * défaut, ici ni ailleurs. Un `θ` `refused` se refuse, comme le fait `DeckValues` : une donnée du deck est mesurée
 * ou non dérivée, jamais refusée.
 *
 * <a id="echelle"></a>
 * ## Un `θ` mesuré l'est sur l'échelle de pertinence, ou il est refusé
 *
 * Deux échelles ne se comparent pas ({@see IncomparablePertinenceScale}) : un `θ` dont le `scale` n'est pas le nom
 * de la {@see PertinenceScale} reçue est refusé, comme un niveau qui n'est pas un entier de l'échelle. La bande
 * qu'il borne est celle où commence `D(S)` — la bande de son niveau — et `null` tant que l'échelle n'a pas de bornes.
 */
final readonly class Theta
{
    private function __construct(
        private ?int $level,
        private ?PertinenceBand $band,
        private ?string $reason,
        private ?string $scale,
    ) {
    }

    public static function fromTerm(Term $theta, PertinenceScale $scale): self
    {
        return match ($theta->status) {
            TermStatus::Unavailable => self::unavailable((string) $theta->reason),
            TermStatus::Refused => throw new InvalidArgumentException(sprintf(
                'Theta "%s" is refused: a deck value is measured or not derived, never refused.',
                $theta->name,
            )),
            TermStatus::Measured => self::measured($theta, $scale),
        };
    }

    public static function unavailable(string $reason): self
    {
        if ('' === trim($reason)) {
            throw new InvalidArgumentException('An unavailable theta needs its reason.');
        }

        return new self(null, null, $reason, null);
    }

    public function isAvailable(): bool
    {
        return $this->level !== null;
    }

    public function level(): int
    {
        if ($this->level === null) {
            throw new LogicException(sprintf('Theta is unavailable (%s): it has no level.', $this->reason));
        }

        return $this->level;
    }

    /** La bande que `θ` borne, `null` s'il est indisponible ou si l'échelle n'a pas de bornes. */
    public function band(): ?PertinenceBand
    {
        return $this->band;
    }

    /**
     * Le nom de l'échelle sur laquelle `θ` est mesuré (`#echelle`), `null` s'il est indisponible — ce que
     * `DecisionSpaceBuilder` (E3/2.14) compare au `scale` de chaque pertinence avant de les comparer entre eux.
     */
    public function scale(): ?string
    {
        return $this->scale;
    }

    /** La raison de l'aveu, `null` pour un `θ` mesuré. */
    public function reason(): ?string
    {
        return $this->reason;
    }

    private static function measured(Term $theta, PertinenceScale $scale): self
    {
        if ($theta->scale !== $scale->name) {
            throw IncomparablePertinenceScale::between($theta->name, (string) $theta->scale, $scale->name);
        }
        if (!\is_int($theta->value) || !$scale->contains($theta->value)) {
            throw new InvalidArgumentException(sprintf(
                'Theta "%s" is %s: a level is an integer of scale "%s" [%d, %d].',
                $theta->name,
                var_export($theta->value, true),
                $scale->name,
                $scale->min,
                $scale->max,
            ));
        }

        return new self($theta->value, $scale->bandOf($theta->value), null, $scale->name);
    }
}

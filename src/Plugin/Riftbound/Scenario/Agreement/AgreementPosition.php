<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario\Agreement;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Scenario\ReferenceBand;
use App\Plugin\Riftbound\Scenario\SecondReading;

/**
 * **Une ligne du rapport d'accord : une position classée, ses deux lectures et leur écart en BANDES** (task E3/2.19).
 *
 * <a id="ecart"></a>
 * ## L'écart se compte en bandes, sur l'ordre des bandes
 *
 * Une bande est **un point de l'échelle grossière** (guideline §6.4, `02-9`) : les quatre {@see PertinenceBand}, dans
 * l'ordre de leurs cas, de *non pertinent* à *très pertinent*. L'écart entre deux lectures est le nombre de pas qui
 * sépare leurs deux bandes dans cet ordre — nul sur la même bande, un pas entre deux bandes voisines. Il ne se lit
 * jamais sur les niveaux 0-10 : une bande n'a pas encore de bornes (`PertinenceBand` `#sans-bornes`), et les poser est
 * ce que la mesure du test d'accord permet (⚖️ n°8).
 *
 * <a id="plus-d-un-point"></a>
 * ## « Plus d'un point » : une bande s'intercale entre les deux lectures
 *
 * Un désaccord (⚖️ n°8, ADR 0169 : « *à plus d'un point d'écart* ») est une position dont les deux bandes ne sont ni
 * la même ni voisines, c'est-à-dire qu'**au moins une bande s'intercale** entre elles ({@see self::bandsBetween()}).
 * La règle se lit sur l'ordre des bandes et ne pose aucun nombre.
 */
final readonly class AgreementPosition
{
    public function __construct(
        public string $slug,
        public ReferenceBand $reading,
    ) {
    }

    /** La lecture de la seconde personne (Q17), ou `null` : la position attend (`pending`). */
    public function second(): ?SecondReading
    {
        return $this->reading->secondReader;
    }

    public function isPending(): bool
    {
        return !$this->reading->isReviewed();
    }

    /** `#ecart` — le nombre de pas entre les deux bandes, `null` tant que la seconde lecture manque. */
    public function gap(): ?int
    {
        $second = $this->second();
        if ($second === null) {
            return null;
        }

        return abs(self::rank($this->reading->band) - self::rank($second->band));
    }

    /** `#plus-d-un-point` — au moins une bande s'intercale entre les deux lectures. */
    public function isDisagreement(): bool
    {
        return $this->bandsBetween() !== [];
    }

    /**
     * Les bandes strictement entre les deux lectures, dans l'ordre ; vide sous une même bande, entre deux bandes
     * voisines, ou quand la seconde lecture manque.
     *
     * @return list<PertinenceBand>
     */
    public function bandsBetween(): array
    {
        $second = $this->second();
        if ($second === null) {
            return [];
        }
        $low = min(self::rank($this->reading->band), self::rank($second->band));
        $high = max(self::rank($this->reading->band), self::rank($second->band));

        return array_values(array_filter(
            PertinenceBand::cases(),
            static fn (PertinenceBand $band): bool => self::rank($band) > $low && self::rank($band) < $high,
        ));
    }

    /** Le rang d'une bande dans l'ordre des cas — `PertinenceBand` : l'ordre des cas EST l'ordre des bandes. */
    private static function rank(PertinenceBand $band): int
    {
        return (int) array_search($band, PertinenceBand::cases(), true);
    }
}

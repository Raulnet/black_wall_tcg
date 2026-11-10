<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use InvalidArgumentException;

/**
 * **L'échelle commune de la pertinence des options**, 0-10 à titre provisoire, et ses bandes nommées.
 *
 * <a id="guideline"></a>
 * Recopié de la guideline IA coach, §6.4 « L'échelle » :
 *
 * > La valeur d'une option est un **niveau absolu et indépendant**, ancré par **bandes**, jamais une part d'un total,
 * > jamais une probabilité, jamais normalisé (`02-9`). Chaque indicateur déclare son **échelle native** ; la
 * > pertinence des options a une échelle commune grossière, **0-10 à titre provisoire**, ramenée à 0-5 si un test
 * > d'accord entre relecteurs la trouve trop fine. Un **coefficient de lecture** est de l'affichage seul. **Q17
 * > ouverte** : les positions de référence qui ancrent les bandes restent à constituer au-delà d'Utrecht (§9.4).
 *
 * <a id="par-version"></a>
 * ## Une échelle se REMPLACE par version, elle ne se paramètre pas
 *
 * Un seul cas se construit : {@see self::provisional()}, nommé `pertinence_0_10_provisional`. Le passage à 0-5 est le
 * ⚖️ n°8 (ADR 0169), qui se tranche **par un ADR sur la mesure de la task 5.4** (le test d'accord : deux relecteurs
 * qui placent une même position à plus d'un point d'écart) ; ce jour-là, une autre fabrique, sous un autre nom,
 * remplace celle-ci. Le nom est porté par le `scale` de tout {@see \App\Core\Evaluation\Term} de pertinence : un
 * niveau lu sur l'ancienne échelle se refuse alors au lieu de se convertir ({@see IncomparablePertinenceScale}).
 *
 * <a id="bornes"></a>
 * ## Aucune borne de bande dans le code
 *
 * Les bornes « se fixent avec les positions de référence » (`02-9`) : {@see self::bandOf()} rend `null` tant
 * qu'aucune n'est déclarée, et {@see self::withBounds()} les pose — en fixture de test, ou depuis la 5.4. Les seuls
 * nombres de cette classe sont les deux extrémités de l'échelle, et un test le vérifie sur la source (RFT-IA-006).
 */
final readonly class PertinenceScale
{
    public const PROVISIONAL = 'pertinence_0_10_provisional';

    /**
     * @param array<string, int> $bounds le plus bas niveau de chaque bande au-dessus de la première, par valeur
     */
    private function __construct(
        public string $name,
        public int $min,
        public int $max,
        private array $bounds,
    ) {
    }

    public static function provisional(): self
    {
        return new self(self::PROVISIONAL, 0, 10, []);
    }

    /**
     * Pose les bornes : pour chaque bande au-dessus de {@see PertinenceBand::Irrelevant}, dans l'ordre, son plus bas
     * niveau. Toutes sont dans l'échelle et **strictement croissantes** depuis `min`, si bien qu'aucune bande n'est
     * vide ; un jeu incomplet, désordonné ou qui nomme une bande inconnue se refuse.
     *
     * @param array<string, int> $bounds par valeur de {@see PertinenceBand}, ex. `['marginal' => …, …]`
     */
    public function withBounds(array $bounds): self
    {
        $expected = array_map(static fn (PertinenceBand $band): string => $band->value, self::upperBands());
        if (array_keys($bounds) !== $expected) {
            throw new InvalidArgumentException(sprintf(
                'Scale "%s" needs one lower bound per band above the lowest, in order: %s; got: %s.',
                $this->name,
                implode(', ', $expected),
                implode(', ', array_keys($bounds)),
            ));
        }
        $previous = $this->min;
        foreach ($bounds as $band => $bound) {
            $this->assertBound($band, $bound, $previous);
            $previous = $bound;
        }

        return new self($this->name, $this->min, $this->max, $bounds);
    }

    public function contains(int $level): bool
    {
        return $level >= $this->min && $level <= $this->max;
    }

    public function hasBounds(): bool
    {
        return $this->bounds !== [];
    }

    /**
     * La bande d'un niveau, ou `null` tant qu'aucune borne n'est déclarée (`#bornes`) — jamais une bande devinée.
     */
    public function bandOf(int $level): ?PertinenceBand
    {
        if (!$this->contains($level)) {
            throw new InvalidArgumentException(sprintf(
                'Level %d is outside scale "%s" [%d, %d].',
                $level,
                $this->name,
                $this->min,
                $this->max,
            ));
        }
        if (!$this->hasBounds()) {
            return null;
        }
        $band = PertinenceBand::Irrelevant;
        foreach (self::upperBands() as $upper) {
            if ($level >= $this->bounds[$upper->value]) {
                $band = $upper;
            }
        }

        return $band;
    }

    /** @return list<PertinenceBand> les bandes qui ont une borne : toutes sauf la plus basse */
    private static function upperBands(): array
    {
        $bands = PertinenceBand::cases();
        array_shift($bands);

        return $bands;
    }

    private function assertBound(string $band, int $bound, int $previous): void
    {
        if (!$this->contains($bound)) {
            throw new InvalidArgumentException(sprintf(
                'Bound of band "%s" (%d) is outside scale "%s" [%d, %d].',
                $band,
                $bound,
                $this->name,
                $this->min,
                $this->max,
            ));
        }
        if ($bound <= $previous) {
            throw new InvalidArgumentException(sprintf(
                'Bound of band "%s" (%d) does not rise above %d: bounds increase strictly, no band is empty.',
                $band,
                $bound,
                $previous,
            ));
        }
    }
}

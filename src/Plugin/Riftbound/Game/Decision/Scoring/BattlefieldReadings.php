<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Les lectures d'un état PAR LIEU** (task E3/1.2, ⚖️ E3-3) — ce que {@see StateReading} `#par-lieu` décrit, au
 * grain du Battlefield.
 *
 * <a id="difference"></a>
 * ## Une différence par lieu, et l'agrégat est leur somme
 *
 * Chaque nombre est **ce que le siège a, moins ce qu'a son adversaire**, l'orientation de toutes les lectures d'état.
 * Par index de champ, quatre natures que `03-1-1` §8 veut « *séparées, jamais pondérées entre elles* » :
 *
 * | Clef | Règle | Ce qu'elle compte à ce lieu |
 * |---|---|---|
 * | `battlefield_units` | 109 | les unités présentes, publiques |
 * | `battlefield_might` | 143.2, 109.2 | la somme de leur Might courante |
 * | `battlefield_hidden` | 811.1.b | la carte cachée — au plus une par siège et par lieu |
 * | `battlefield_deployed_gear` | 830.1.b | les Gear déployés, non attachés |
 *
 * et `base_units` (106, 109) hors des lieux. {@see self::at()} rend le grain du lieu — ce que les termes garderont
 * (`battlefield_might:0`) ; {@see self::flat()} rend les cinq clefs du vecteur de l'étage 4, chacune la **somme des
 * différences** sur les lieux, l'agrégat « *recalculé au besoin* ». Aucune méthode ne compare deux lieux entre eux.
 */
final readonly class BattlefieldReadings
{
    /** Les quatre natures lues à un lieu, dans l'ordre du tableau `#difference`. */
    public const AT_A_BATTLEFIELD = [
        StateReading::BattlefieldUnits,
        StateReading::BattlefieldMight,
        StateReading::BattlefieldHidden,
        StateReading::BattlefieldDeployedGear,
    ];

    /**
     * @param int                            $baseUnits    106, 109 — mes unités en Base moins les siennes
     * @param array<int, array<string, int>> $battlefields par index de champ, les quatre clefs d'`AT_A_BATTLEFIELD`
     */
    public function __construct(
        public int $baseUnits,
        public array $battlefields,
    ) {
        $expected = self::keys();
        sort($expected);
        foreach ($battlefields as $index => $readings) {
            $keys = array_keys($readings);
            sort($keys);
            if ($keys !== $expected) {
                throw new \InvalidArgumentException(sprintf(
                    'Battlefield %d must carry exactly the four per-place readings (%s).',
                    $index,
                    implode(', ', self::keys()),
                ));
            }
        }
    }

    /**
     * Les quatre lectures d'UN lieu, en différence moi moins lui.
     *
     * @return array<string, int>
     */
    public function at(int $battlefield): array
    {
        return $this->battlefields[$battlefield]
            ?? throw new \OutOfRangeException(sprintf('No battlefield at index %d.', $battlefield));
    }

    /**
     * Les cinq clefs du vecteur plat : `base_units`, puis chaque nature sommée sur les lieux (`#difference`).
     *
     * @return array<string, float>
     */
    public function flat(): array
    {
        $flat = [StateReading::BaseUnits->value => (float) $this->baseUnits];
        foreach (self::keys() as $key) {
            $flat[$key] = (float) array_sum(array_column($this->battlefields, $key));
        }

        return $flat;
    }

    /** @return list<string> */
    private static function keys(): array
    {
        return array_map(static fn (StateReading $reading): string => $reading->value, self::AT_A_BATTLEFIELD);
    }
}

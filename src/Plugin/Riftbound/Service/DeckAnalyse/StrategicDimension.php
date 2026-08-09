<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Baseline\CorpusPosition;

/**
 * Une dimension du **profil stratégique** : un axe de jeu, un champ de KPI, et une position dans le
 * corpus (étape 4).
 *
 * <a id="refutable"></a>
 * **La raison d'être du vecteur est qu'il est réfutable, pas qu'il est lisible.** Une étiquette
 * `"aggro"` ne peut être démentie par rien — ni une partie simulée ni un snapshot ne savent quoi en
 * faire. `earlyPressure = 0,91` est en revanche une **prédiction** : « au tour 2, ce deck pose plus
 * de Might que 91 % du corpus ». Une partie jouée la contredit ou non, **dimension par dimension**,
 * et c'est ce que la boucle de validation du projet demande — analyse, puis simulation, puis
 * parties réelles.
 *
 * C'est aussi la forme que la couche décision consomme. Une IA déterministe ne fait rien de
 * « aggro » ; elle fait quelque chose de `earlyPressure` élevé et `lateGameScaling` bas.
 *
 * <a id="ties"></a>
 * **Le partage est un rang moyen, et ce n'est pas un détail.** `CorpusPosition::atOrBelow()` compte
 * les égalités : un deck qui vaut 0 sur `interactionSpeed.abilityOpenCopies` affiche **22/34**
 * parce que 22 decks du corpus valent 0 aussi. Publier 0,65 pour un deck qui n'en joue aucune
 * serait faux, et faux **dans le sens flatteur** — le seul sens où personne ne vérifie.
 *
 * La position est donc le **rang moyen** du groupe d'égalité : la moyenne de « combien sont
 * strictement en dessous » et de « combien sont au plus égaux », divisée par l'effectif. Le deck à
 * zéro sort à 0,32 — « indistinguable des deux tiers du corpus, du côté bas » — au lieu de 0,65.
 * C'est la convention usuelle des rangs avec ex æquo, pas une invention de ce projet.
 *
 * **La valeur brute voyage à côté du partage**, toujours. Un partage seul cacherait qu'un
 * `resourceAcceleration = 0,32` vaut zéro rune, et c'est la valeur brute qu'une simulation
 * mesurera.
 */
final readonly class StrategicDimension
{
    /**
     * @param string $name le nom de l'axe, dans le vocabulaire du profil
     * @param string $path le champ de KPI qui le porte — **un seul**, cité. Une dimension qui
     *                     moyennerait plusieurs champs cacherait lequel a bougé, et c'est
     *                     précisément ce qu'une confrontation doit pouvoir dire
     * @param int    $kpi  le numéro du KPI d'où le champ vient
     * @param string $reads ce que la dimension prédit, en une phrase, écrite de façon à ce qu'une
     *                      partie puisse la démentir
     */
    public function __construct(
        public string $name,
        public string $path,
        public int $kpi,
        public string $reads,
    ) {
    }

    /**
     * @return array{name: string, path: string, kpi: int, reads: string, value: ?float,
     *                position: ?float, rank: ?string, of: int}
     */
    public function measure(?CorpusPosition $position): array
    {
        return [
            'name' => $this->name,
            'path' => $this->path,
            'kpi' => $this->kpi,
            'reads' => $this->reads,
            'value' => $position?->value,
            'position' => $position === null ? null : $this->midrank($position),
            'rank' => $position === null ? null : sprintf('%d/%d', $position->atOrBelow, $position->of),
            'of' => $position === null ? 0 : $position->of,
        ];
    }

    /**
     * Le rang moyen du groupe d'égalité, normalisé — [voir pourquoi](#ties).
     *
     * `null` quand le corpus n'a rien observé : une position sans effectif n'est pas 0, c'est une
     * absence de mesure, et les deux se lisent différemment.
     */
    private function midrank(CorpusPosition $position): ?float
    {
        $value = $position->value;
        $observed = $position->distribution->values;
        if ($value === null || $observed === []) {
            return null;
        }

        $below = 0;
        foreach ($observed as $other) {
            if ($other < $value) {
                ++$below;
            }
        }

        return round((($below + $position->atOrBelow) / 2) / \count($observed), 4);
    }
}

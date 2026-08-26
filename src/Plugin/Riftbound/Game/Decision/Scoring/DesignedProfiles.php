<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

use App\Core\AI\WeightProvenance;

/**
 * **Les profils que le dépôt connaît**, et d'où vient chacun de leurs nombres — la source unique
 * que `riftbound:ai:profiles:import` écrit en base.
 *
 * <a id="deux-natures"></a>
 * ## Cinq profils, deux natures, et il ne faut jamais les confondre
 *
 * `uniform` est **neutre** : tous les poids à 1, ce qui n'est pas un choix mais l'absence d'un
 * ({@see ActionFeature} `#uniform`). C'est le seul que ce chantier ait le droit d'écrire sans
 * mesure, et le seul contre lequel une politique d'aveu se compare honnêtement.
 *
 * Les quatre autres viennent du tableau de `.agent/ai.md` — agressif, défensif, midrange, combo —
 * et ce sont des valeurs de **conception**, écrites avant qu'aucune partie n'ait été jouée et
 * jamais confrontées à un taux de victoire. Ils entrent **étiquetés** `design`
 * ({@see WeightProvenance} `#pourquoi-une-colonne`) : les taire les aurait perdus, les écrire sans
 * le dire les aurait fait passer pour des mesures.
 *
 * <a id="deux-nombres-seulement"></a>
 * ## Ils ne pondèrent que DEUX des SEPT lectures, et c'est la partie la plus importante de ce fichier
 *
 * `.agent/ai.md` publie **trois** valeurs par profil, dont deux seulement sont des nombres :
 * `attack_threshold`, `risk_tolerance`, et `preferred_phase` (« early », « late »…). Les nombres
 * écrits ici sont donc **exactement ceux-là**, posés sur la lecture dont ils nomment la posture :
 *
 * | Valeur de `.agent/ai.md` | Lecture pondérée | Pourquoi celle-là |
 * |---|---|---|
 * | `attack_threshold` | `in_combat` (464.2.c) | le seuil au-delà duquel le profil engage, posé sur « cet objet est engagé » |
 * | `risk_tolerance` | `contested_battlefield` (190.3.a.1) | la tolérance au risque, posée sur le seul lieu où un coup puisse être puni (323.13, 464) |
 * | `preferred_phase` | **rien** | ce n'est pas un nombre, et en fabriquer un serait le seuil choisi que tout ce dépôt refuse |
 *
 * **Les CINQ autres lectures sont ABSENTES de ces profils**, et l'absence est la réponse : ces
 * profils n'ont rien à dire de la Might, du camp, de l'épuisement, du coût ni de la zone, parce que
 * `.agent/ai.md` n'en dit rien. Le Core n'invente aucun poids par défaut
 * ({@see \App\Core\Contract\FeatureScorerInterface::score()} `#absente`), donc ces lectures ne
 * contribuent pas — plutôt que de contribuer d'une valeur que personne n'a écrite.
 *
 * **La conséquence est assumée et se mesure** : ces quatre profils jugent **peu**, et un profil qui
 * ne pondère que deux lectures produira beaucoup d'ex æquo, donc beaucoup de départages par l'ordre
 * de l'offre — c'est-à-dire beaucoup de `first_*` déguisé. C'est ce que valoir « de conception »
 * veut dire, et c'est exactement ce que l'optimiseur de la phase 5 aura à corriger en écrivant des
 * lignes `measured`.
 */
final readonly class DesignedProfiles
{
    /**
     * @return list<array{name: string, label: string, description: string, provenance: WeightProvenance, weights: array<string, float>}>
     */
    public static function all(): array
    {
        return [
            [
                'name' => SeatWeights::UNIFORM,
                'label' => 'Uniform',
                'description' => 'Toutes les lectures au même rang. Ce n’est pas un profil réglé mais '
                    . 'l’ABSENCE de réglage : aucun poids n’a été choisi, ce qui est la seule façon '
                    . 'de n’en préférer aucun — et ce qui rend ce profil comparable aux politiques '
                    . 'd’aveu (`first_play_then_first_move`, `first_legal_target`, '
                    . '`first_card_in_hand`) sans rien décider à leur place.',
                'provenance' => WeightProvenance::Neutral,
                'weights' => ActionFeature::uniform(),
            ],
            self::designed(
                'aggressive',
                'Agressif',
                0.3,
                0.8,
                'early',
            ),
            self::designed(
                'defensive',
                'Défensif',
                0.7,
                0.2,
                'late',
            ),
            self::designed(
                'midrange',
                'Midrange',
                0.5,
                0.5,
                'mid',
            ),
            self::designed(
                'combo',
                'Combo',
                0.6,
                0.4,
                'mid/late',
            ),
        ];
    }

    /**
     * Un profil du tableau de `.agent/ai.md`, avec l'aveu écrit dans sa propre description.
     *
     * @return array{name: string, label: string, description: string, provenance: WeightProvenance, weights: array<string, float>}
     */
    private static function designed(
        string $name,
        string $label,
        float $attackThreshold,
        float $riskTolerance,
        string $preferredPhase,
    ): array {
        return [
            'name' => $name,
            'label' => $label,
            'description' => sprintf(
                'Profil de CONCEPTION repris du tableau de `.agent/ai.md` (attack_threshold %.1f, '
                . 'risk_tolerance %.1f, preferred_phase « %s ») — JAMAIS confronté à un taux de '
                . 'victoire. Il ne pondère que DEUX des sept lectures, parce que ce tableau ne publie '
                . 'que deux nombres ; les cinq autres sont absentes, et l’absence est la réponse. '
                . 'Un écart mesuré contre `uniform` serait donc l’écart d’un goût, pas d’une '
                . 'stratégie : voir `DesignedProfiles` `#deux-nombres-seulement`.',
                $attackThreshold,
                $riskTolerance,
                $preferredPhase,
            ),
            'provenance' => WeightProvenance::Design,
            'weights' => [
                // 464.2.c — « à quel point ce profil engage », posé sur « cet objet est engagé ».
                ActionFeature::InCombat->value => $attackThreshold,
                // 190.3.a.1 — le seul lieu où un coup puisse être puni (323.13 ouvre un Showdown,
                // 464 un Combat), donc le seul sur lequel une tolérance au risque ait un sens.
                ActionFeature::ContestedBattlefield->value => $riskTolerance,
            ],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Baseline\CorpusPosition;

/**
 * Le **profil stratégique** d'un deck : onze dimensions mesurées, chacune réfutable séparément
 * (étape 4).
 *
 * <a id="pourquoi"></a>
 * **C'est le livrable, et l'archétype n'en est que le résumé.** La raison n'est pas qu'un vecteur
 * soit plus riche qu'une étiquette, c'est qu'il est **confrontable** : la boucle de validation du
 * projet va de l'analyse à la simulation puis aux parties réelles, et rien dans cette boucle ne
 * sait quoi faire de `"aggro"`. `earlyPressure` élevé, en revanche, est une prédiction sur ce qui
 * se passe au tour 2 — une partie la contredit ou non, dimension par dimension.
 *
 * C'est aussi la forme que la couche décision consomme : une IA déterministe n'évalue pas un coup
 * à partir d'un mot, elle l'évalue à partir de nombres.
 *
 * <a id="une-source"></a>
 * **Une dimension = un champ, cité.** Aucune n'est la moyenne de plusieurs chemins, et c'est
 * délibéré : moyenner cacherait lequel a bougé, alors que le propre d'une confrontation est de
 * pouvoir le dire. Une dimension qui aurait besoin de deux champs est deux dimensions.
 *
 * **Les onze champs couvrent les 34 decks et séparent** — vérifié par un test contre la ligne de
 * base. Un champ partiel ferait porter l'absence de mesure sur un deck plutôt que sur le corpus,
 * et un champ plat produirait une colonne identique pour tout le monde.
 *
 * **Aucune dimension n'est inversée.** `screwRisk` monte quand le deck est plus fragile et
 * `curveTension` monte quand sa main reste bloquée : les retourner pour que « haut = bien »
 * fabriquerait une note déguisée, et le dossier n'en veut nulle part. Le nom porte le sens.
 */
final readonly class StrategicProfile
{
    /**
     * Les onze axes, chacun avec le KPI qui le porte et ce qu'il prédit.
     *
     * Le vocabulaire vient du profil stratégique décrit dans les notes de conception du projet ;
     * ce qui est propre à cette classe est **le champ retenu pour chacun**, et il est cité pour
     * qu'on puisse contester l'axe plutôt que le chiffre.
     *
     * @return list<StrategicDimension>
     */
    public static function declared(): array
    {
        return [
            new StrategicDimension(
                'earlyPressure',
                'boardPressure.byTurn.2.reachableMight',
                18,
                'le corps que ce deck peut poser au tour 2 — une partie au tour 2 le mesure',
            ),
            new StrategicDimension(
                'initiative',
                'interactionSpeed.actionCopies',
                20,
                'combien de cartes il peut jouer hors de son propre tour',
            ),
            new StrategicDimension(
                'interaction',
                'removalDensity.byTurn.3.affordableCopies',
                23,
                'ce qu\'il peut retirer du plateau d\'en face, et payer, au tour 3',
            ),
            new StrategicDimension(
                'cardAdvantage',
                'drawPotential.ceiling',
                13,
                'combien il peut piocher tout seul, au plus',
            ),
            new StrategicDimension(
                'resourceAcceleration',
                'runePotential.perTurnCeiling',
                27,
                'combien de ressources il ajoute à son Rune Pool par tour — l\'axe Ramp',
            ),
            new StrategicDimension(
                'boardWidth',
                'tokenPressure.bodiedTokens',
                24,
                'combien de corps il met en jeu sans les piocher — l\'axe Swarm',
            ),
            new StrategicDimension(
                'unitDensity',
                'roleDensity.unit.copies',
                9,
                'combien d\'unités il contient, en exemplaires',
            ),
            new StrategicDimension(
                'threatQuality',
                'combatModifiers.mightyCopies',
                21,
                'combien d\'exemplaires sont Mighty dès l\'impression (Might ≥ 5, règle 708) — l\'axe Voltron',
            ),
            new StrategicDimension(
                'curveWeight',
                'costCurve.mean',
                14,
                'son coût CONVERTI moyen, max(energy, power) — pas le coût moyen en Energy',
            ),
            new StrategicDimension(
                'curveTension',
                'runeEconomy.byTurn.1.strandedShare',
                16,
                'la part de sa main qu\'il ne peut pas encore payer au tour 1 — monte avec la lenteur',
            ),
            new StrategicDimension(
                'screwRisk',
                'screwRisk.1.probability',
                8,
                'la probabilité de n\'avoir aucun coup jouable au tour 1 — monte avec la fragilité',
            ),
        ];
    }

    /**
     * Le vecteur d'un deck.
     *
     * @param array<string, CorpusPosition> $positions
     *
     * @return list<array{name: string, path: string, kpi: int, reads: string, value: ?float,
     *                     position: ?float, rank: ?string, of: int}>
     */
    public function measure(array $positions): array
    {
        $vector = [];
        foreach (self::declared() as $dimension) {
            $vector[] = $dimension->measure($positions[$dimension->path] ?? null);
        }

        return $vector;
    }
}

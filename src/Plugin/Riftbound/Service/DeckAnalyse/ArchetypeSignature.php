<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckArchetype;

/**
 * **Ce qui signe un archétype** — la table déclarée que l'étape 4 laissait ouverte, écrite une
 * fois, citée champ par champ, et faite pour être réfutée.
 *
 * Trois axes par signature, et **tous doivent tenir**. Un archétype est une manière de gagner, pas
 * un chiffre élevé : « pose un gros corps au tour 2 » décrit autant un aggro qu'un contrôle qui a
 * bien tiré, et c'est la **conjonction** qui distingue. Un « au moins deux sur trois » serait un
 * seuil choisi sur un compte, ce que le dossier interdit au même titre qu'un seuil sur une valeur.
 *
 * <a id="combo"></a>
 * **`combo` n'a pas de signature, et c'est un résultat mesuré.** Aucun des 710 chemins de la ligne
 * de base ne vient du [KPI 6](document/deck-analyse/kpi-combo.md#kpi-6) : `combo_probabilities`
 * est une **liste** dont chaque entrée nomme les cartes du deck analysé, et la ligne de base
 * exclut délibérément « toute position dans une liste » et « toute clef nommant une carte du deck
 * analysé ». Comparer `combos[0]` de deux decks comparerait deux combos différentes.
 *
 * L'exclusion est juste, donc sa conséquence l'est : avec des signatures faites de positions dans
 * la ligne de base, cet archétype-là **ne peut pas être signé aujourd'hui**. Il reste déclaré ici
 * sans axe plutôt que retiré du vocabulaire — une case nommée est un chantier, une case absente
 * est un oubli. La matière existe d'ailleurs ailleurs : l'inventaire de chaînes de l'étape 12
 * décrit l'interaction réelle de deux cartes, là où le KPI 6 décrit surtout la règle 103.3.a.
 *
 * **Ce que cette table n'est pas.** Elle ne pondère rien : les trois axes d'une signature comptent
 * pour un chacun et ne s'additionnent pas en un score. Et elle ne repondère aucun KPI selon
 * l'archétype trouvé — c'est l'interdit propre à cette étape, et la raison en est que deux KPI qui
 * se contredisent le font exprès.
 */
final readonly class ArchetypeSignature
{
    /**
     * @param list<CorpusAxis> $axes vide pour un archétype que la ligne de base ne peut pas
     *                                  signer — voir [`combo`](#combo)
     */
    public function __construct(
        public DeckArchetype $archetype,
        public array $axes,
        public string $reading,
    ) {
    }

    /**
     * La table, et la justification de chaque axe.
     *
     * Les trois signatures sont bâties sur trois familles seulement — le corps qu'on pose
     * ([KPI 18](document/deck-analyse/kpi-board.md#kpi-18)), ce qu'on retire d'en face
     * ([KPI 23](document/deck-analyse/kpi-board.md#kpi-23)), quand on peut agir
     * ([KPI 20](document/deck-analyse/kpi-permission.md#kpi-20)) — plus la vitesse de la courbe
     * ([KPI 16](document/deck-analyse/kpi-resources.md#kpi-16)) qui dit ce que le deck laisse
     * bloqué en main. Aucune n'emprunte à `costCurve` directement : la courbe brute décrit ce
     * qu'un deck contient, `runeEconomy` décrit ce qu'il peut **payer**, et c'est la seconde
     * question qui sépare un plan d'un autre.
     *
     * @return list<self>
     */
    public static function declared(): array
    {
        return [
            new self(
                DeckArchetype::Aggro,
                [
                    new CorpusAxis(
                        'boardPressure.byTurn.2.reachableMight',
                        CorpusAxis::ABOVE,
                        18,
                        'le corps que le deck peut poser au tour 2, runes comprises',
                    ),
                    new CorpusAxis(
                        'interactionSpeed.actionCopies',
                        CorpusAxis::BELOW,
                        20,
                        'les cartes jouables hors de son propre tour — un aggro n\'en garde pas',
                    ),
                    new CorpusAxis(
                        'runeEconomy.byTurn.1.strandedShare',
                        CorpusAxis::BELOW,
                        16,
                        'la part de la main qu\'on ne peut pas encore payer au tour 1',
                    ),
                ],
                'pose tôt, ne garde rien pour le tour adverse, et paie ce qu\'il tire',
            ),
            new self(
                DeckArchetype::Control,
                [
                    new CorpusAxis(
                        'removalDensity.byTurn.3.affordableCopies',
                        CorpusAxis::ABOVE,
                        23,
                        'ce que le deck peut retirer du plateau d\'en face, et payer, au tour 3',
                    ),
                    new CorpusAxis(
                        'interactionSpeed.abilityOpenCopies',
                        CorpusAxis::ABOVE,
                        20,
                        'les capacités utilisables pendant le tour de l\'adversaire',
                    ),
                    new CorpusAxis(
                        'runeEconomy.byTurn.1.strandedShare',
                        CorpusAxis::ABOVE,
                        16,
                        'une courbe haute laisse la main bloquée tôt — le prix assumé du plan',
                    ),
                ],
                'retire le plateau d\'en face, agit hors de son tour, et accepte de subir le début',
            ),
            new self(
                DeckArchetype::Tempo,
                [
                    new CorpusAxis(
                        'interactionSpeed.actionCopies',
                        CorpusAxis::ABOVE,
                        20,
                        'des actions bon marché, jouables quand il faut',
                    ),
                    new CorpusAxis(
                        'boardPressure.byTurn.2.reachableMight',
                        CorpusAxis::ABOVE,
                        18,
                        'et un corps quand même — c\'est ce qui le sépare d\'un contrôle',
                    ),
                    new CorpusAxis(
                        'runeEconomy.byTurn.2.strandedShare',
                        CorpusAxis::BELOW,
                        16,
                        'rien ne reste bloqué au tour 2 : le plan consiste à ne jamais perdre un tour',
                    ),
                ],
                'agit et pose en même temps, sans jamais laisser une carte dormir en main',
            ),
            new self(DeckArchetype::Combo, [], 'aucun axe : voir le docblock de cette classe'),
        ];
    }
}

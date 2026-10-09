<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If it's a gear…* », « *If it was an enemy unit…* »** — l'objet qu'un pas ANTÉRIEUR a nommé
 * satisfait-il ce filtre ? (359.3.e.14, 355.9, task-127)
 *
 * ```
 * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions in a
 *             card. The referenced and referencing instructions are called "linked instructions."
 * ```
 *
 * <a id="le-quatrieme-genre"></a>
 * ## Le quatrième genre de condition, et ce qui le distingue des trois autres
 *
 * `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` en nommait trois : une condition COMPTE
 * ({@see CountMatches}), COMPARE ({@see CountsCompare}, {@see StatComparison}) ou CONSTATE un état
 * ({@see SubjectHasState}). Celle-ci **qualifie un objet** : elle ne balaie rien, elle prend
 * l'objet que la résolution lui passe et lui pose les questions d'une contrainte de ciblage —
 * classification, contrôleur, tag, état, mot-clef imprimé.
 *
 * <a id="le-meme-lecteur"></a>
 * ## Le lecteur est celui d'une POPULATION, jamais celui d'un CIBLAGE
 *
 * `admitsOne()` est le corps d'`admits()` de {@see BoardPopulation}
 * (`#un-objet-satisfait-il-cette-contrainte`), donc « ce que cette contrainte atteint » n'a
 * toujours qu'une définition dans ce moteur.
 *
 * **Ce n'est PAS `RiftboundTargetView::admits()`, et c'est une règle** : cette vue-là vérifie le
 * surcoût d'un `[Deflect]` (809.1.c) et l'Untargetability (757-758), or une condition n'achète rien
 * et ne désigne personne — `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md#letat-dun-objet` l'écrit pour une existence, et ça
 * vaut mot pour mot ici. Y passer ferait répondre « *non* » à « *l'unité tuée était-elle ennemie ?* »
 * faute de runes pour la cibler.
 *
 * <a id="lobjet-a-pu-quitter-le-board"></a>
 * ## L'objet peut avoir quitté le Board, et c'est le cas normal
 *
 * ```
 * 189.  A Game Object's controller … [ne change pas en changeant de zone]
 * 425.1.a.2. [une carte révélée] does not leave the zone it is in.
 * ```
 *
 * Deux sujets, tous deux hors du Board au moment où la question se pose : la carte **révélée**
 * (425, le dessus du Main Deck, que le pas précédent n'a pas déplacée) et la cible qu'un `kill`
 * vient d'envoyer au Trash (`Blood Money`, « *If it **was** an enemy unit* »). Le contrôleur
 * **survit** au changement de zone (189, ce que la task-80 lit déjà pour un sujet de
 * déclenchement), et la classification vient du corpus : les deux critères que le corpus écrit sont
 * donc lisibles là où un état binaire ne le serait pas (124.1 les fait tomber).
 *
 * <a id="un-sujet-absent-repond-non"></a>
 * **Un sujet absent ou introuvable répond `false`**, la stance de {@see SubjectHasState}
 * `#un-sujet-absent-repond-non` : la 359.3.e.14.a fait ignorer l'instruction liée quand la
 * précédente l'a été, et la réponse sûre est celle qui ne fait rien de plus que ce que la carte
 * imprime.
 */
final readonly class BoundObjectMatches implements BoardPredicate
{
    public function __construct(
        private TargetRequirement $requirement,
        private BoardPopulation $population,
    ) {
    }

    /** 355.9 — la règle qui décrit ce qu'un filtre d'objet peut exiger. */
    public function rule(): string
    {
        return '355.9';
    }

    /** `matches_filter:unit`, `matches_filter:gear` — les types du corpus, jamais une phrase. */
    public function label(): string
    {
        return 'matches_filter:' . ($this->requirement->cardTypeIds === []
            ? 'tag'
            : implode(',', $this->requirement->cardTypeIds));
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        if ($subject === null) {
            // 359.3.e.14.a — `#un-sujet-absent-repond-non`.
            return false;
        }

        $card = $game->findCard($subject);

        return $card !== null && $this->population->admitsOne($game, $card, $this->requirement, $seatIndex);
    }
}

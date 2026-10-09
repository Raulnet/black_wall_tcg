<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **« *If you've spent [4] or more to play a spell this turn…* »** — une SOMME sur le registre du
 * tour, et aucun compteur de plus (task-131).
 *
 * ```
 * 445.1.   Paying a resource is the act of removing that resource from your Rune Pool.
 * 356.7.   … the Total Cost of the card.
 * 420.4.a. … the act of playing the card has been completed by the resolution of the card.
 * 383.1.b. (le registre du tour, schéma 1.35)
 * ```
 *
 * <a id="une-question-et-pas-un-champ"></a>
 * ## Pourquoi rien n'est stocké — le ⚖️ n°1 de la task-131, option A
 *
 * Un compteur `energySpentThisTurn` sur `Player` aurait été un champ de schéma pour un nombre que
 * le plateau porte **déjà** : `Boardgame::$turnLedger` (1.35) garde tous les faits du tour courant
 * et la 98 pose l'Energy payée sur le `card_played` d'un sort (1.42). Un compte est une **QUESTION
 * posée au registre** et jamais un champ à tenir d'accord — c'est l'ADR 0048 mot pour mot, et c'est
 * la même stance que {@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#pourquoi-stocke` prend
 * pour la 383.1 : on stocke ce que rien ne redérive, et une somme se redérive.
 *
 * <a id="elle-ne-relance-pas-la-476"></a>
 * **Elle ne lit AUCUNE Might**, et c'est ce qui l'autorise à porter la condition d'une PASSIVE :
 * une condition évaluée *pendant* le calcul d'une Might ne doit pas en redemander une
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\ComparisonConditionShape} `#un-seul-appelant`).
 * Elle ne touche que le registre, qu'aucune couche de la 478 n'écrit.
 *
 * <a id="card-played-seul"></a>
 * ## Seuls les faits `card_played` sont sommés, et ce n'est pas une commodité
 *
 * `EventFact::EnergySpent` est posée à **deux** sites : le `card_played` d'un sort (420.4.a) et le
 * `chosen` de chaque cible retenue (355.8, `ChainProcess` `#le-choix-est-un-fait`). Le second redit
 * le **même** nombre une fois par cible : sommer le registre sans filtrer ferait payer trois fois
 * un sort à trois cibles. Le filtre est donc une **règle** et non un raccourci.
 *
 * <a id="un-sort-et-rien-dautre"></a>
 * ## « *to play a SPELL* » est tenu par la 420.4.a, et un test le pin
 *
 * Le cri d'un **permanent** part à la POSE — avant que l'étape 4 n'ait payé quoi que ce soit
 * (`PlayCard` `#419-4-a`) —, donc il ne porte **aucune** charge utile. La somme des
 * `energy_spent` du registre est ainsi, par construction, ce qui a été dépensé pour des **sorts**
 * : une unité jouée pour 5 n'y entre pas.
 *
 * C'est une coïncidence de deux règles et non une lecture du type de la carte, donc elle est
 * **verrouillée par un test** (`ResourceSpentThisTurnTest` `#une-unite-ne-compte-pas`) plutôt que
 * supposée — et le lecteur de forme n'accepte que `activityCardTypeIds: ['spell']`, jamais `null`
 * ni un autre type : une carte qui compterait TOUT ce qui a été payé ce tour demanderait une
 * charge utile sur le cri d'un permanent, donc une clef de plus du vocabulaire fermé de la 1.42.
 *
 * <a id="le-siege"></a>
 * ## « *YOU've spent* » (740.1.a) — le siège de l'appelant, jamais le joueur du tour
 *
 * `$seatIndex` est le contrôleur de la capacité ({@see BoardPredicate}), et c'est lui que le
 * registre compare au `seatIndex` de chaque fait. Un sort que l'adversaire a payé 6 ne renforce
 * donc personne de ce côté-ci.
 */
final readonly class ResourceSpentThisTurn implements BoardPredicate
{
    public function __construct(
        private StatComparison $comparison,
        private int $quantity,
    ) {
    }

    public function rule(): string
    {
        return '444.1';
    }

    public function label(): string
    {
        return 'energy_spent_this_turn';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $spent = 0;

        foreach ($game->turnLedger()->entries() as $entry) {
            // `#card-played-seul` et `#le-siege`.
            if ($entry->event !== GameEvent::CardPlayed || $entry->seatIndex !== $seatIndex) {
                continue;
            }

            // `EventFacts` `#absente` — une clef absente dit « non mesuré », donc elle n'ajoute
            // rien. C'est le cas de tout permanent (`#un-sort-et-rien-dautre`).
            $spent += $entry->facts->count(EventFact::EnergySpent) ?? 0;
        }

        return $this->comparison->satisfiedBy($spent, $this->quantity);
    }
}

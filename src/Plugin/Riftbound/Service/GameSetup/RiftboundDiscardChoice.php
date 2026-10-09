<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;

/**
 * **La question qu'une résolution suspendue pose** (423.1.a) — quelles cartes de la main du
 * choisissant sont désignables, et le rang de l'instruction qui demande.
 *
 * Le pendant exact de {@see RiftboundTargetChoice} pour l'autre Decision Request, et la parenté va
 * jusque dans ce qui les sépare :
 *
 * | | 355.8 — la cible | 423.1.a — la défausse |
 * |---|---|---|
 * | **quand** | à l'étape 2 du Process of Play, avant de payer | **pendant** la résolution (340.1) |
 * | **où** | le Board, zone publique (107.1.d) | la **main**, zone privée (108.7, 128) |
 * | **combien** | une par instruction qui cible | `X` par instruction, une désignation à la fois (423.5) |
 * | **où le choix vit** | `ChainItem::$choices`, figé par la 355.15 | consommé sur place — la carte part au Trash |
 *
 * <a id="main-vide"></a>
 * ## Une main vide n'ouvre AUCUNE attente — 423.4, appliquée AILLEURS et une seule fois
 *
 * « *a player must Discard as many cards as possible from their hand. If instructed to discard more
 * cards than they have in their hand, further discard instructions are ignored.* »
 *
 * La règle vit dans `PlayCard` `#quatre-vingt-deux-quatre`, **au moment où la résolution se
 * suspend** : le nombre de désignations dues est déjà borné par la taille de la main, et une
 * instruction que la main ne peut pas honorer du tout ne suspend rien — la résolution enchaîne au
 * rang suivant. Une attente sans candidate est donc un état que ce moteur ne sait pas produire,
 * plutôt qu'un cas qu'il faudrait rattraper ici.
 *
 * L'y avoir écrite aurait donné deux lecteurs à une même règle : celui-ci, et
 * `RiftboundTurnEngine::awaitedSeat()`, qui ne lit aucun corpus et rendrait quand même le siège —
 * c'est-à-dire une partie bloquée sur une question que la projection aurait décidé de ne pas poser.
 *
 * <a id="recompile"></a>
 * **L'instruction est RECOMPILÉE depuis le corpus**, jamais relue d'un snapshot : même argument que
 * `RiftboundTargetChoice::requirementsOf()` — une compilation est une fonction pure d'un `cardId`,
 * donc la recalculer rend la même réponse et ne peut pas se désynchroniser. Ce que le plateau porte
 * est le seul morceau qu'aucun calcul ne retrouve : le rang où l'on s'est arrêté, et combien de
 * désignations restent dues.
 */
final readonly class RiftboundDiscardChoice
{
    public function __construct(
        private RiftboundHandView $hands,
        private RiftboundChoiceActions $actions,
    ) {
    }

    /**
     * **423.1.a** — ce que le siège attendu doit désigner, ou `null` quand rien n'attend.
     *
     * Deux façons de rendre `null`, et aucune n'est une erreur : aucune résolution n'est suspendue,
     * ou toutes les désignations ont été faites — auquel cas c'est le moteur qui reprend, pas un
     * siège qui répond. La troisième que l'on attendrait, « la main est vide », n'existe pas :
     * voir `#main-vide`.
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered()) {
            return null;
        }

        // <a id="pas-toute-suspension"></a>
        // **423.1.a — tous les arrêts ne demandent pas une carte de la MAIN**, et depuis la
        // task-40 il y en a un qui demande un objet du Board : la cible d'une capacité déclenchée
        // (355.5.b). Décrire une main devant cette question-là servirait à l'écran une liste que
        // `POST /action` refuserait, et le refus se lirait comme une règle du jeu — le silence que
        // `#jamais-deux-listes` refuse. Le discriminant vit sur l'arrêt et pas ici
        // ({@see SuspensionStage} `#deux-axes`), parce que c'est lui qui sait ce qu'il a demandé.
        // 417.6 (task-156) — le Trash du siège attendu, zone PUBLIQUE (108.2.d) : le même énumérateur
        // et la même forme d'offre que la main, une autre zone (`SuspensionStage` `#dans-son-trash`).
        if ($suspended->stage->asksForACardInTrash()) {
            return [
                'suspended' => $suspended,
                'actions' => $this->actions->forHand(
                    $suspended->stepIndex,
                    $this->hands->describe($board->player($suspended->seatIndex)->trash->cards()),
                ),
            ];
        }

        // 417.5.a (task-175) — les runes recyclées ensemble qui attendent l'ordre de leur propriétaire,
        // à sa Base, zone PUBLIQUE (107.1.d) : la même offre, une autre population
        // (`PlayCard` `#lordre-des-runes`).
        $resolving = $board->topChainItem();

        if ($suspended->stage->asksForARuneOrder() && $resolving !== null) {
            return [
                'suspended' => $suspended,
                'actions' => $this->actions->forHand(
                    $suspended->stepIndex,
                    $this->hands->describe(PlayCard::runesWaiting($board, $resolving, $suspended->stepIndex, $suspended->seatIndex)),
                ),
            ];
        }

        if (!$suspended->stage->asksForACardInHand()) {
            return null;
        }

        // 108.7 — la main du CHOISISSANT, et jamais celle du spectateur : c'est la 423.1.a qui
        // désigne « *the player who is performing the action* », et la projection masquera ensuite
        // ce que l'autre siège n'a pas à lire (`RiftboundSessionProjection` `#detail-de-defausse`).
        $cards = $this->hands->describe($board->player($suspended->seatIndex)->hand->cards());

        return [
            'suspended' => $suspended,
            'actions' => $this->actions->forHand($suspended->stepIndex, $cards),
        ];
    }
}

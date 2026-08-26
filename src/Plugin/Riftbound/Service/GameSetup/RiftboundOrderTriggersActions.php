<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;

/**
 * Les actions qu'un lot de **déclenchements simultanés** ouvre (383.3.d) — la troisième Decision
 * Request de ce moteur qui énumère, après la 355.8 et la 422.1.a.
 *
 * <a id="forme"></a>
 * ## `order:{rangs}`, la grammaire de `declared:` et non celle de `target:`
 *
 * ```
 * 383.3.d. If a player has multiple Abilities triggering at the same time, the player that
 *          controls the Abilities selects the order to place them on the Chain.
 * ```
 *
 * Un identifiant porte **une liste de rangs séparés par des virgules** — `order:1,0` — et c'est la
 * forme de `declared:0,2` (117.1) reprise mot pour mot. Le motif est que la réponse est une
 * **permutation** et non une désignation : les deux autres Decision Requests qui énumèrent
 * demandent *lequel*, celle-ci demande *dans quel ordre*, donc un identifiant par candidate ne
 * saurait pas exprimer la réponse.
 *
 * **Ce sont des RANGS DANS LE LOT et jamais des `instanceId`**, ce qui est la seconde différence
 * avec `choice:` et `target:`. Une même carte peut porter **deux** capacités qui partent sur le
 * même fait (808.2.a le nomme pour plusieurs Deathknell d'un même permanent), donc un identifiant
 * d'instance ne distinguerait pas les deux entrées à ordonner. Le rang, lui, est ce que la
 * projection sert (`RiftboundSessionProjection` `#detail-d-ordre`) et ce que
 * `PendingTriggers::reordered()` consomme.
 *
 * <a id="une-seule-action"></a>
 * ## L'offre énumère les ORDRES et non les capacités, et elle est bornée
 *
 * Une liste de N capacités a N! ordres. Le corpus n'en produit aujourd'hui que **deux au plus** par
 * siège (`RiftboundTriggerDetector` `#ordre` : la liste des écoutantes exécutables tient en dix-huit
 * cartes, dont aucune n'en porte trois qui partent ensemble), donc l'offre en compte deux — et le
 * plafond est écrit plutôt que subi : au-delà de {@see self::MAX_ORDERED}, la permutation cesse
 * d'être énumérable et il faudrait offrir un geste **incrémental** (« celle-ci d'abord, puis… »).
 * Ce jour-là, c'est l'offre qui change de forme et pas la règle ; le refus levé ici le dit avec son
 * chiffre plutôt que de produire une liste que personne ne peut lire.
 *
 * <a id="l-ordre-de-l-offre-est-l-aveu"></a>
 * ## Le premier ordre offert est celui que le moteur prenait SEUL
 *
 * L'identité (`0,1,2…`) est en tête de la liste, et ce n'est pas un détail de tri : c'est l'ordre
 * que `collect()` produit — zones puis rang de capacité —, celui que le moteur prenait sans
 * demander avant cette tranche, et celui que la politique d'aveu reprend
 * (`OfferOrderPolicy` `#aveu`). Une politique qui « prend la première offerte » se lit donc comme
 * « ne change rien », ce qui est exactement ce qu'un aveu doit être.
 */
final readonly class RiftboundOrderTriggersActions
{
    public const TYPE = AwaitingKind::OrderTriggers->value;

    /** Le préfixe de « je place ces capacités dans cet ordre-là » (383.3.d). */
    public const ORDER = 'order';

    /**
     * Au-delà de ce compte, une offre énumérée cesse d'être lisible — voir `#une-seule-action`.
     *
     * **Six ordres pour trois capacités**, ce que le corpus ne produit pas aujourd'hui : c'est un
     * plafond de FORME et non un seuil de jeu, donc il ne décide d'aucun coup et n'a pas à être
     * mesuré. Le franchir lève, plutôt que de rendre une liste de 24 entrées à un menu.
     */
    public const MAX_ORDERED = 3;

    /**
     * Les ordres offerts au siège que la 383.3.d interroge.
     *
     * `ranks` voyage **à côté** de l'identifiant plutôt que d'en être déduit, la raison de
     * `RiftboundTurnActions::cardAction()` : un écran doit relier une action à ce qu'elle fera sans
     * découper une chaîne.
     *
     * @return list<array{id: string, type: string, rule: string, ranks: list<int>}>
     */
    public function forBatch(PendingTriggers $pending): array
    {
        $batch = $pending->leadingBatch();
        if (count($batch) < 2) {
            // 383.3.d dit « *multiple Abilities* » : à une, il n'y a pas d'ordre à choisir, donc
            // aucune action n'est offerte et `awaitedSeat()` n'attend personne.
            return [];
        }

        $actions = [];
        foreach ($this->permutations(array_keys($batch)) as $ranks) {
            $actions[] = [
                'id' => self::actionId($ranks),
                'type' => self::TYPE,
                // Portée par l'action pour que l'écran affiche la puce `.rb-ruleref` sur le geste
                // lui-même, comme la 305 sur son bouton.
                'rule' => (string) AwaitingKind::OrderTriggers->rule(),
                'ranks' => $ranks,
            ];
        }

        return $actions;
    }

    /**
     * L'ordre qu'un identifiant désigne, ou un refus.
     *
     * **Appartenance et pas revalidation**, la stance de `RiftboundChoiceActions::instanceFor()` et
     * de `RiftboundTargetActions::instanceFor()` : le lot a été énuméré une fois, et recontrôler
     * ici que les rangs forment une permutation produirait une seconde lecture de la 383.3.d qui
     * finirait par diverger de la première.
     *
     * @param list<array{id: string, type: string, rule: string, ranks: list<int>}> $actions
     *
     * @return list<int>
     *
     * @throws SessionActionRefusedException
     */
    public function ranksFor(string $actionId, array $actions): array
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return $action['ranks'];
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal trigger order right now.', $actionId),
            (string) AwaitingKind::OrderTriggers->rule(),
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * `order:1,0` — la grammaire de `declared:0,2` (117.1), pour la raison de `#forme`.
     *
     * @param list<int> $ranks
     */
    public static function actionId(array $ranks): string
    {
        return self::ORDER . ':' . implode(',', $ranks);
    }

    /**
     * Tous les ordres d'un lot, **l'identité en tête** (`#l-ordre-de-l-offre-est-l-aveu`).
     *
     * @param list<int> $ranks
     *
     * @return list<list<int>>
     */
    private function permutations(array $ranks): array
    {
        if (count($ranks) > self::MAX_ORDERED) {
            throw new \LogicException(sprintf(
                'Rule 383.3.d: %d simultaneous triggers cannot be offered as an enumerated order '
                . '(the ceiling is %d — see RiftboundOrderTriggersActions `#une-seule-action`).',
                count($ranks),
                self::MAX_ORDERED,
            ));
        }

        if (count($ranks) <= 1) {
            return [$ranks];
        }

        $out = [];
        foreach ($ranks as $position => $rank) {
            $rest = $ranks;
            unset($rest[$position]);
            foreach ($this->permutations(array_values($rest)) as $tail) {
                $out[] = [$rank, ...$tail];
            }
        }

        return $out;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;

/**
 * Les actions qu'un lot de **déclenchements simultanés** ouvre (383.3.d) — la troisième Decision
 * Request de ce moteur qui énumère, après la 355.8 et la 423.1.a.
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
 * Une liste de N capacités a N! ordres, et le plafond est écrit plutôt que subi : au-delà de
 * {@see self::MAX_ORDERED}, la permutation cesse d'être énumérable et il faudrait offrir un geste
 * **incrémental** (« celle-ci d'abord, puis… »). Ce jour-là, c'est l'offre qui change de forme et
 * pas la règle ; le refus levé ici le dit avec son chiffre plutôt que de produire une liste que
 * personne ne peut lire.
 *
 * <a id="le-plafond-a-gagne-un-occupant"></a>
 * **⚠️ ET CE PLAFOND A GAGNÉ UN OCCUPANT LE 2026-09-06 (task-80), sans qu'on le cherche.** Il valait
 * **3** parce que « *le corpus n'en produit que deux au plus par siège* », ce qui était vrai d'un
 * corpus dont `Ravenbloom Student` (ogn-103-298) était refusée : sa capacité écoute `card_played`,
 * `Lux Proving Grounds` en joue **trois** exemplaires, et la task-80 l'a rendue exécutable — donc
 * **quatre** déclenchements simultanés d'un même siège, mesurés sur la paire de référence dès les
 * dix premières graines. Le plafond monte à **4**, la 383.3.d restant vraie : le joueur reçoit
 * **tous** les ordres, ce qui est ce que la règle lui accorde.
 *
 * **Le prochain occupant ne doit PAS faire monter ce chiffre**, et c'est la borne à retenir : 4!
 * vaut 24 entrées, 5! en vaut 120. Ce qu'un cinquième demandera est le geste **incrémental** que ce
 * docblock nomme depuis la task-40, pas une ligne de plus ici. La lisibilité de ces 24 entrées est
 * une question de FRONT, et elle rejoint la remontée ouverte du panneau d'ordonnancement
 * (`src/Plugin/Riftbound/.agent/plateau.md#ordonner-des-declenchements`) — un siège CPU, lui, ne lit que la première
 * (`OfferOrderPolicy` `#aveu`).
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
     * **Vingt-quatre ordres pour quatre capacités**, ce que le corpus produit depuis la task-80
     * (`#le-plafond-a-gagne-un-occupant`) : c'est un plafond de FORME et non un seuil de jeu, donc
     * il ne décide d'aucun coup. Le franchir réduit l'offre à « laquelle d'abord »
     * (`#au-dela-du-plafond`, task-149), plutôt que de rendre 120 entrées à un écran.
     */
    public const MAX_ORDERED = 4;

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
        foreach ($this->orders($batch) as $ranks) {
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
     * <a id="deux-copies-restent-ensemble"></a>
     * **Les ordres d'un lot, DEUX COPIES D'UNE MÊME CAPACITÉ restant ensemble** (383.1, 383.3.d).
     *
     * Un amplificateur (383.1, task-122) fait partir la MÊME capacité deux fois : deux
     * `PendingTrigger` identiques champ pour champ — même source, même rang, même fait, même charge
     * utile. Ce qui est permuté est donc le **GROUPE** et non l'entrée, et les copies d'un groupe
     * sont posées côte à côte.
     *
     * **C'est OFFRIR MOINS que la 383.3.d, et c'est nommé plutôt que caché** : la règle laisse
     * intercaler une autre capacité entre deux instances, et cet ordre-là n'est pas offert. C'est la
     * stance de l'[ADR 0006] — le moteur offre moins que la carte, jamais plus — et c'est ce qui
     * garde le plafond **atteignable** : un lot de trois capacités doublé vaut six entrées, donc
     * 720 ordres, quand ses trois GROUPES n'en valent que six. **Mesuré** : sans ce groupage,
     * `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` lève au premier Hold que `Blue Sentinel`
     * amplifie (`#une-seule-action`).
     *
     * **Rien n'est stocké pour ça** : l'identité de deux entrées est une fonction PURE de leur
     * payload (`PendingTrigger::jsonSerialize()`), donc aucun champ n'est ajouté et le schéma 1.24
     * ne bouge pas. Deux `[Deathknell]` d'un même permanent (808.2.a) portent deux `abilityIndex`
     * et restent **distincts** : ce sont deux capacités, pas deux copies d'une seule.
     *
     * @param list<\App\Plugin\Riftbound\Game\Trigger\PendingTrigger> $batch
     *
     * @return list<list<int>>
     */
    private function orders(array $batch): array
    {
        /** @var array<string, list<int>> $groups */
        $groups = [];

        foreach ($batch as $rank => $trigger) {
            $signature = (string) json_encode($trigger->jsonSerialize());
            $groups[$signature][] = $rank;
        }

        $keys = array_keys($groups);
        $orders = [];

        foreach ($this->enumerated(array_keys($keys)) as $permutation) {
            $ranks = [];
            foreach ($permutation as $position) {
                foreach ($groups[$keys[$position]] as $rank) {
                    $ranks[] = $rank;
                }
            }

            $orders[] = $ranks;
        }

        return $orders;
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
     * <a id="au-dela-du-plafond"></a>
     * **Au-delà du plafond, « laquelle d'abord » et le reste dans l'ordre de pose** (task-149).
     *
     * `Ekko, Recurrent` a donné au plafond son premier occupant au-delà de quatre : un sort qui
     * balaie le Board fait partir SIX `[Deathknell]` d'un même siège (mesuré, `Lux Infinite 1` /
     * `Leblanc Tempo Primer`, graine 6). Plutôt que de lever — une partie gelée — ou d'énumérer 720
     * ordres, l'offre porte N entrées : l'identité en tête (`#l-ordre-de-l-offre-est-l-aveu`),
     * puis chaque groupe placé EN PREMIER, les autres gardant leur ordre de pose.
     *
     * **⚠️ C'EST UNE DÉCISION PRISE HORS ⚖️**, écrite pendant la mesure de la task-149 pour
     * débloquer une paire qui levait, et SOUMISE à Raulnet au merge. Elle OFFRE MOINS que la
     * 383.3.d — N ordres et non N! — (ADR 0006). L'alternative, nommée depuis la task-40 par
     * `#une-seule-action`, est le geste INCRÉMENTAL (« laquelle ensuite ? », une question par
     * rang), seul à rendre tous les ordres.
     *
     * @param list<int> $ranks
     *
     * @return list<list<int>>
     */
    private function enumerated(array $ranks): array
    {
        if (count($ranks) <= self::MAX_ORDERED) {
            return $this->permutations($ranks);
        }

        $orders = [$ranks];

        foreach ($ranks as $position => $first) {
            if ($position === 0) {
                continue;
            }

            $rest = $ranks;
            unset($rest[$position]);
            $orders[] = [$first, ...array_values($rest)];
        }

        return $orders;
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

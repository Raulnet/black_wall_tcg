<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;

/**
 * **La question qu'un COÛT EN RÉSOLUTION pose** (383.3.a.3) — payer, ou renoncer, sans rien
 * désigner.
 *
 * Le cinquième énumérateur du genre `choice`, après {@see RiftboundDiscardChoice} (422.1.a),
 * {@see RiftboundModeChoice} (355.3), {@see RiftboundPredictChoice} (436.1) et
 * {@see RiftboundLocationChoice} (449.1) — et le premier qui **n'énumère rien** :
 *
 * | | 422.1.a / 436.1 | 355.3 | 449.1 | **383.3.a.3** |
 * |---|---|---|---|---|
 * | **ce qu'on désigne** | une carte d'une zone privée | un rang imprimé | une case du Board | **rien** |
 * | **combien de réponses** | autant que la zone en porte | autant que la carte en imprime | autant que le Board en offre | **deux, toujours** |
 * | **masqué ?** | oui | non | non | **non** (166.3) |
 * | **l'identifiant** | `choice:{rang}:{instance}` | `mode:{rang}:{rang}` | `location:{rang}:{id}` | `rescost:{verbe}:{instance}` |
 *
 * <a id="deux-verbes-et-pas-un-rang"></a>
 * ## Deux verbes, et pourquoi l'identifiant porte l'INSTANCE et non le rang
 *
 * C'est la forme de `basecost:pay:` / `basecost:decline:` (383.3.a) recopiée à un autre moment,
 * pour la raison qui la lui a donnée : ce qu'on décide porte sur **l'item qui résout**, pas sur une
 * position dans un texte — et le navigateur compose ces deux-là depuis `chain.items[]`, où il
 * dessine déjà l'item. Le rang, lui, vit dans `awaiting.detail` comme partout ailleurs.
 *
 * **Le préfixe est distinct de `basecost:` et ce n'est pas de la décoration** : les deux questions
 * se ressemblent au mot près et ne se referment pas pareil — décliner un coût de base RETIRE la
 * capacité (383.3.a.2), décliner celui-ci SAUTE un pas (359.3.e.6). Un identifiant partagé aurait
 * fait router la mauvaise réponse au premier plateau qui porte les deux à une seconde d'écart
 * ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#pourquoi-pas-optionalcost`).
 *
 * <a id="rien-nest-stocke"></a>
 * ## Le coût est RECOMPILÉ et jamais relu du snapshot
 *
 * La stance de {@see RiftboundOptionalBaseCost} `#recompile` et du schéma 1.37 : une compilation est
 * une fonction pure du `cardId` et des choix figés (355.15), donc la relire rend le même coût. Ce
 * que le plateau porte est le seul morceau qu'aucun calcul ne retrouve — **que le moteur doit
 * s'arrêter**, et à quel rang.
 *
 * <a id="payable-nest-pas-couvert"></a>
 * ## `payable` décide de ce qui est OFFERT, jamais de ce qui se produit
 *
 * Exactement `PendingOptionalCost` `#trois-colonnes-un-booleen`, et le prédicat est **le même
 * service** ({@see RiftboundOptionalBaseCost::payable()}) : les trois colonnes de la 356.7, lues
 * ensemble parce que la 358.2 les demande toutes. Le budget des ressources reste le **pool** et
 * jamais les sources — ⚖️ n°3 de la task-81 : le contrôleur tape ses runes pendant l'attente
 * (444.2.c, les `add:` que la même offre porte déjà), donc un pool vide n'est pas un refus mais un
 * geste de plus à faire avant.
 *
 * **`decline` est TOUJOURS offert**, comme `basecost:decline:` : c'est la seule sortie quand rien
 * ne peut plus payer, et la 359.3.e.6 la rend toujours licite.
 */
final readonly class RiftboundResolutionCost
{
    /** Le préfixe de « je paie / je renonce à ce coût, au milieu de cette résolution » (383.3.a.3). */
    public const RESOLUTION_COST = 'rescost';

    public function __construct(
        // 358.2 — le MÊME prédicat de payabilité que la 383.3.a, et pas une seconde lecture des
        // trois colonnes : deux verdicts divergeraient sur la carte qui les départage
        // (`#payable-nest-pas-couvert`).
        private RiftboundOptionalBaseCost $costs,
    ) {
    }

    public static function payActionId(string $instanceId): string
    {
        return sprintf('%s:pay:%s', self::RESOLUTION_COST, $instanceId);
    }

    public static function declineActionId(string $instanceId): string
    {
        return sprintf('%s:decline:%s', self::RESOLUTION_COST, $instanceId);
    }

    /**
     * **383.3.a.3** — les deux gestes offerts au siège attendu, ou `null` quand aucun coût n'attend.
     *
     * L'effet est **passé** plutôt que recompilé ici, la stance de `RiftboundLocationChoice` : la
     * source qui résout est déjà ouverte par `RiftboundPlayCardAction::resolving()`, et une seconde
     * copie de ses branches finirait par diverger de celle que la résolution applique.
     *
     * @return array{suspended: SuspendedResolution, cost: ActivationCosts, actions: list<array{id: string, type: string, rule: string, stepIndex: int}>}|null
     */
    public function outstanding(Boardgame $board, CompiledEffect $effect): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForACost()) {
            return null;
        }

        $step = $effect->steps[$suspended->stepIndex] ?? null;

        if ($step === null || !$step->effect instanceof CostGatedInstruction) {
            // Le plateau porte un arrêt dont le rang n'est plus une porte de coût : du code moteur
            // qui a perdu le fil, pas une partie légale. Bruyant plutôt que poli, la stance de
            // `RiftboundOptionalBaseCost::pendingOn()`.
            throw new \LogicException(sprintf(
                'Rule 383.3.a.3: chain item "%s" is suspended on a cost at step %d, which is not a cost gate.',
                $suspended->instanceId,
                $suspended->stepIndex,
            ));
        }

        $cost = $step->effect->cost;
        $item = $board->topChainItem();

        $actions = [];

        // Une offre doit être vraie : `pay` n'est énuméré que si les trois colonnes sont payables
        // MAINTENANT (`#payable-nest-pas-couvert`).
        if ($item !== null && $this->costs->payable($board, $suspended->seatIndex, $item, $cost)) {
            $actions[] = [
                'id' => self::payActionId($suspended->instanceId),
                'type' => AwaitingKind::Choice->value,
                // La règle du GESTE, comme pour `basecost:` : la 383.3.a.3 met la décision en
                // résolution, la 359.3.e.6 dit ce que devient l'instruction déclinée.
                'rule' => '383.3.a.3',
                'stepIndex' => $suspended->stepIndex,
            ];
        }

        $actions[] = [
            'id' => self::declineActionId($suspended->instanceId),
            'type' => AwaitingKind::Choice->value,
            'rule' => '359.3.e.6',
            'stepIndex' => $suspended->stepIndex,
        ];

        return ['suspended' => $suspended, 'cost' => $cost, 'actions' => $actions];
    }

    /**
     * Le verbe que cet identifiant d'action porte, **vérifié contre l'offre**.
     *
     * La stance de `RiftboundLocationChoice::locationFor()` : ce qui est rendu vient de la liste et
     * jamais de la chaîne reçue — un identifiant bien formé mais hors offre ne devient pas légal en
     * étant analysable.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int}> $actions
     *
     * @return 'pay'|'decline'|null
     */
    public function verbFor(string $actionId, array $actions): ?string
    {
        foreach ($actions as $action) {
            if ($action['id'] !== $actionId) {
                continue;
            }

            return str_starts_with($actionId, self::RESOLUTION_COST . ':pay:') ? 'pay' : 'decline';
        }

        return null;
    }

}

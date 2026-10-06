<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Decision\Split\OfferedSplit;
use App\Plugin\Riftbound\Game\Decision\Split\SplitView;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * <a id="pourquoi"></a>
 * **355.14.e — la répartition d'un SPLIT**, le lecteur UNIQUE de l'offre, de la question servie,
 * de la vue CPU et de la réponse (task-145, ⚖️ n°4 option A, schéma 1.55).
 *
 * ```
 * 355.14.e. The choice of how much damage is divided across the split is not decided until the
 *           resolution of the spell or ability.
 * 355.14.f. Each Target must receive a valid amount of damage.
 * 355.14.g. Valid damage is a positive integer amount, greater than or equal to 1 damage.
 * ```
 *
 * **L'identifiant est `split:{rang}:{instance}:{montant}`** — une cible à la fois : la réponse
 * désigne l'objet ET dit combien. Le montant est borné en haut par ce qu'il faut laisser aux autres
 * (1 chacune, 355.14.g), donc aucune réponse offerte ne rend la répartition impossible.
 *
 * <a id="pas-dinstanceid"></a>
 * **L'entrée d'offre ne porte PAS `instanceId`** mais `splitInstanceId` : la clef `instanceId`
 * dit « *ce geste se fait SUR cette carte* » et pose un menu contextuel (`gestures`), ce que la
 * porte navigateur de la répartition n'a pas — elle est consignée dans
 * `src/Plugin/Riftbound/.agent/plateau.md#repartir-un-split-au-navigateur`.
 *
 * **Rien n'est masqué** : les cibles sont des objets du Board (107.1.d) et la Chain est publique
 * (328), donc le `detail` voyage aux deux sièges.
 */
final readonly class RiftboundSplitChoice
{
    public const SPLIT = 'split';

    public function __construct(
        private PlayCard $playCard,
        private RiftboundTargetChoice $targets,
        private RiftboundHandView $cards,
        // 142.4.b (task-186) — une part létale, lue pour la VUE de la politique (`OfferedSplit::$lethal`).
        private UnitMight $might,
    ) {
    }

    public static function actionId(int $stepIndex, string $instanceId, int $amount): string
    {
        return sprintf('%s:%d:%s:%d', self::SPLIT, $stepIndex, $instanceId, $amount);
    }

    /**
     * La répartition ouverte et ses parts offertes, ou `null`.
     *
     * @return array{suspended: SuspendedResolution, item: ChainItem, actions: list<array{id: string, type: string, rule: string, stepIndex: int, splitInstanceId: string, amount: int}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForASplit()) {
            return null;
        }

        $item = $board->topChainItem();

        if ($item === null) {
            return null;
        }

        $rank = $suspended->stepIndex;
        $unassigned = $this->playCard->unassignedSplitTargets(
            $board,
            $item,
            $rank,
            $this->targets->designationsOn($item)[$rank] ?? [],
        );
        $ceiling = PlayCard::splitCeiling($suspended->remaining, count($unassigned));
        $actions = [];

        foreach ($unassigned as $target) {
            for ($amount = 1; $amount <= $ceiling; $amount++) {
                $actions[] = [
                    'id' => self::actionId($rank, $target->instanceId, $amount),
                    'type' => AwaitingKind::Choice->value,
                    'rule' => '355.14.e',
                    'stepIndex' => $rank,
                    'splitInstanceId' => $target->instanceId,
                    'amount' => $amount,
                ];
            }
        }

        return $actions === [] ? null : ['suspended' => $suspended, 'item' => $item, 'actions' => $actions];
    }

    /**
     * **La QUESTION servie** — `{stepIndex, sourceInstanceId, remaining, candidates[{instanceId,
     * cardId, name, min, max}]}` : `remaining` est le montant restant à répartir, et chaque cible
     * porte ses bornes (`min` vaut toujours 1, 355.14.g). Aucune candidate ne porte d'`id` : le
     * navigateur compose `split:{stepIndex}:{instance}:{montant}`.
     *
     * @return array{stepIndex: int, sourceInstanceId: string, remaining: int, candidates: list<array{instanceId: string, cardId: string, name: string|null, min: int, max: int}>}|null
     */
    public function detail(Boardgame $board): ?array
    {
        $outstanding = $this->outstanding($board);

        if ($outstanding === null) {
            return null;
        }

        $max = [];
        foreach ($outstanding['actions'] as $action) {
            $max[$action['splitInstanceId']] = max($max[$action['splitInstanceId']] ?? 0, $action['amount']);
        }

        $candidates = [];
        foreach (array_keys($max) as $instanceId) {
            $card = $board->findCard($instanceId);

            if ($card === null) {
                continue;
            }

            $described = $this->cards->describe([$card])[0] ?? [];
            $candidates[] = [
                'instanceId' => $instanceId,
                'cardId' => $card->cardId,
                'name' => isset($described['name']) ? (string) $described['name'] : null,
                'min' => 1,
                'max' => $max[$instanceId],
            ];
        }

        return [
            'stepIndex' => $outstanding['suspended']->stepIndex,
            'sourceInstanceId' => $outstanding['suspended']->sourceInstanceId(),
            'remaining' => $outstanding['suspended']->remaining,
            'candidates' => $candidates,
        ];
    }

    /**
     * La part que cet identifiant nomme, ou un refus s'il n'est pas offert.
     *
     * @param list<array{id: string, splitInstanceId: string, amount: int}> $actions
     *
     * @return array{0: string, 1: int}
     */
    public function assignmentFor(string $actionId, array $actions): array
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return [$action['splitInstanceId'], $action['amount']];
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal part of this split right now.', $actionId),
            '355.14.e',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * @param array{suspended: SuspendedResolution, actions: list<array{id: string, splitInstanceId: string, amount: int}>} $outstanding
     */
    public function viewFor(array $outstanding, ?Boardgame $board = null): SplitView
    {
        return new SplitView(
            $outstanding['suspended']->seatIndex,
            $outstanding['suspended']->stepIndex,
            $outstanding['suspended']->remaining,
            array_map(
                fn (array $action): OfferedSplit => new OfferedSplit(
                    $action['id'],
                    $action['splitInstanceId'],
                    $action['amount'],
                    $board !== null && $this->isLethal($board, $action['splitInstanceId'], $action['amount']),
                ),
                $outstanding['actions'],
            ),
        );
    }

    /** 142.4.b — `$amount` de plus atteint-il la Might courante de cette cible ? */
    private function isLethal(Boardgame $board, string $instanceId, int $amount): bool
    {
        $card = $board->findCard($instanceId);
        $might = $card === null ? null : $this->might->of($board, $card);

        return $card !== null && $might !== null && $card->damage() + $amount >= $might;
    }
}

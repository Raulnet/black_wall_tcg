<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Target\OfferedTarget;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * Les actions qu'un choix de cible ouvre (355.8) — la seule Decision Request du Process of Play
 * qui énumère encore, la 444 servant désormais **ce qui reste à payer** plutôt que des façons de le
 * payer (`RiftboundPlayCardAction` `#reste-a-payer`, sous-tranche 5.1.3 de la task-19).
 *
 * L'écart mérite d'être lu, parce qu'il n'est pas un choix de forme : une cible **est** un objet
 * que le joueur désigne (355.8), donc l'énumérer ne décide rien à sa place — un paiement, lui,
 * était une combinaison de runes que le serveur composait pour lui.
 *
 * <a id="forme"></a>
 * ## `target:{rang}:{instance}`, et les deux champs sont nécessaires
 *
 * | Champ | Ce qu'il dit | Pourquoi il ne peut pas manquer |
 * |---|---|---|
 * | le **rang** | à quelle instruction cette cible répond | `Icathian Rain` en demande six d'affilée (`CompiledEffect` `#par-rang`) |
 * | l'**instance** | quel objet du plateau | c'est le vocabulaire de tout le reste (`play:`, `add:`, `move:`) |
 *
 * **Le rang vient en premier**, à l'inverse de `move:{instance}:{location}`, et c'est ce qui rend
 * la découpe triviale là où celle d'un Move a coûté une méthode entière : un identifiant d'instance
 * contient des deux-points (`p0:main-3:0`), un rang est un entier, donc `explode(':', $id, 3)` suffit
 * — le champ variable est **en queue** et non au milieu. `RiftboundTurnActions::parseMove()`
 * documente le cas inverse.
 *
 * <a id="pas-la-carte"></a>
 * **L'action ne dit pas ce que la cible subira.** « Deal 3 » et « Ready » produisent le même
 * `target:0:{id}` ; ce que l'instruction fait est dans la carte, que la Chain porte déjà et que
 * `projection.chain` sert. Le mettre dans l'identifiant obligerait le navigateur à connaître les
 * effets, ce que §12.12 lui refuse partout ailleurs.
 */
final readonly class RiftboundTargetActions
{
    public const TYPE = AwaitingKind::Target->value;

    /** Le préfixe de « je choisis cet objet-ci pour cette instruction-là » (355.5). */
    public const TARGET = 'target';

    /**
     * Les cibles offertes, sous la forme que `legalActions` et `session_decisions.alternatives`
     * portent toutes les deux.
     *
     * `instanceId` et `location` voyagent **à côté** de l'identifiant plutôt que d'en être déduits,
     * pour la raison que `RiftboundTurnActions::cardAction()` donne déjà : un écran doit relier une
     * action à la carte qu'il dessine sans découper une chaîne.
     *
     * @param list<array<string, mixed>> $candidates ce que `RiftboundTargetView::legalFor()` rend
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string, location: string}>
     */
    public function forCandidates(int $stepIndex, array $candidates): array
    {
        $actions = [];

        foreach ($candidates as $candidate) {
            $instanceId = (string) $candidate['instanceId'];
            $actions[] = [
                'id' => self::actionId($stepIndex, $instanceId),
                'type' => self::TYPE,
                // Portée par l'action pour que l'écran affiche la puce `.rb-ruleref` sur le geste
                // lui-même, comme la 305 sur son bouton.
                'rule' => (string) AwaitingKind::Target->rule(),
                'stepIndex' => $stepIndex,
                'instanceId' => $instanceId,
                'cardId' => (string) $candidate['cardId'],
                'name' => (string) $candidate['name'],
                // 355.10.b — la Location n'est pas une cible, mais elle est ce qui rend la
                // restriction lisible : « à un battlefield » se voit sur la carte visée.
                'location' => (string) $candidate['location'],
            ];
        }

        return $actions;
    }

    /**
     * Les mêmes, dans la forme qu'une politique CPU consulte (`TargetView` `#masquage`).
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string, location: string}> $actions
     *
     * @return list<OfferedTarget>
     */
    public function offered(array $actions): array
    {
        return array_map(
            static fn (array $action): OfferedTarget => new OfferedTarget(
                $action['id'],
                $action['stepIndex'],
                $action['rule'],
            ),
            $actions,
        );
    }

    /**
     * L'instance qu'un identifiant désigne pour ce rang, ou un refus.
     *
     * **Appartenance et pas revalidation**, même stance que `RiftboundTurnActions::assertLegal()` :
     * la légalité a été établie une fois en construisant la liste (355.9), et la recontrôler ici
     * produirait une seconde implémentation du ciblage qui finirait par diverger.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string, location: string}> $actions
     *
     * @throws SessionActionRefusedException
     */
    public function instanceFor(string $actionId, array $actions): string
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return $action['instanceId'];
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal target choice right now.', $actionId),
            (string) AwaitingKind::Target->rule(),
            RefusalCode::ActionNotOffered->value,
        );
    }

    public static function actionId(int $stepIndex, string $instanceId): string
    {
        return sprintf('%s:%d:%s', self::TARGET, $stepIndex, $instanceId);
    }
}

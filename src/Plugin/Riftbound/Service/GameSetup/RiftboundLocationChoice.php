<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Location\LocationView;
use App\Plugin\Riftbound\Game\Decision\Location\OfferedLocation;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * **La question qu'une DESTINATION pose** (451.1) — quelles cases du Board sont désignables, et le
 * rang de l'instruction qui demande.
 *
 * Le quatrième énumérateur du genre `choice`, après {@see RiftboundDiscardChoice} (423.1.a),
 * {@see RiftboundModeChoice} (355.3) et {@see RiftboundPredictChoice} (437.1). La parenté va
 * jusque dans ce qui les sépare :
 *
 * | | 423.1.a / 437.1 | 355.3 | **451.1** |
 * |---|---|---|---|
 * | **ce qu'on désigne** | une carte d'une zone privée | un rang imprimé | une **case** du Board |
 * | **masqué ?** | oui (108.7, 108.2.a) | non (328) | **non** (107.1.d) |
 * | **l'identifiant** | `choice:{rang}:{instance}` | `mode:{rang}:{rang}` | `location:{rang}:{id}` |
 *
 * <a id="ni-instance-ni-rang"></a>
 * ## Un verbe à lui, et les deux raisons de ne réemployer aucun des autres
 *
 * `choice:` porte une **instance** et `mode:` un **rang de branche** ; une Location n'est ni l'un
 * ni l'autre — c'est le vocabulaire fermé de {@see PlayLocation} (`base`, `battlefield:N`), le même
 * que `play:{instance}:{location}` (355.2.a) et `move:{instance}:{location}` (144.4) emploient
 * déjà. Le réemployer ici est ce qui garde **une seule** façon de nommer une case dans tout le
 * dossier ; en inventer une seconde ferait deux grammaires pour la même chose.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Les cases légales sont RECALCULÉES, jamais stockées
 *
 * Elles se relisent du Board à chaque question, depuis l'**origine courante** de l'unité (448.1) —
 * la stance de {@see RiftboundPredictChoice} `#rien-nest-stocke` et la raison pour laquelle le
 * schéma 1.34 n'ajoute qu'une valeur à `suspended.stage` et aucun champ. C'est exact et ne peut pas
 * vieillir : la 340.1 interdit que quoi que ce soit d'autre se produise pendant la résolution, donc
 * l'unité n'a pas pu bouger entre la question et la réponse.
 *
 * <a id="un-seul-lecteur"></a>
 * **Il ne lit pas le Board lui-même** : la liste vient de
 * {@see EffectExecutor::destinationsForStep()}, le lecteur unique que l'arrêt et la garde
 * d'exécution consultent aussi. Trois énumérations séparées auraient dû rendre le même verdict à
 * l'octet près, avec la même résolution de `boundToStep` — `#jamais-deux-listes`.
 */
final readonly class RiftboundLocationChoice
{
    /** Le préfixe de « j'envoie l'unité de cette instruction-là sur cette case-ci » (451.1). */
    public const LOCATION = 'location';

    public function __construct(
        private EffectExecutor $effects,
        private RiftboundHandView $cards,
    ) {
    }

    public static function actionId(int $stepIndex, string $locationId): string
    {
        return sprintf('%s:%d:%s', self::LOCATION, $stepIndex, $locationId);
    }

    /**
     * **451.1** — les cases offertes au siège attendu, ou `null` quand aucune destination n'attend.
     *
     * L'effet est **passé** plutôt que recompilé ici, à la différence de `RiftboundModeChoice` : la
     * source qui résout est déjà ouverte par `RiftboundPlayCardAction::resolving()`, et une
     * quatrième copie de ses trois branches finirait par diverger de celle que la résolution
     * applique.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}>}|null
     */
    public function outstanding(
        Boardgame $board,
        CompiledEffect $effect,
        ?string $sourceInstanceId,
        array $targets,
    ): ?array {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForALocation()) {
            return null;
        }

        $destinations = $this->effects->destinationsForStep(
            $board,
            $effect,
            $suspended->stepIndex,
            $targets,
            $sourceInstanceId,
            // 355.2.a — le siège qui répond EST le contrôleur de l'item qui résout, et c'est le
            // seul dont une carte jouée par effet puisse occuper la Base ou un Battlefield. Le
            // Move de la 448.1 ne le lit pas ; le Play, si.
            $suspended->seatIndex,
        );

        if ($destinations === []) {
            // Inatteignable par l'arrêt, qui ne s'ouvre que sur une liste non vide
            // (`PlayCard` `#la-location-demandee`) : y arriver voudrait dire que l'unité a bougé
            // pendant une résolution, ce que la 340.1 interdit.
            return null;
        }

        return [
            'suspended' => $suspended,
            'actions' => $this->describe($board, $suspended->stepIndex, $destinations),
        ];
    }

    /**
     * Les cases, sous la forme de l'**offre du moteur** — celle que
     * `session_decisions.alternatives` porte, et contre laquelle `POST /action` vérifie.
     *
     * **Le NOM du lieu est résolu ici**, et c'est la seule chose que cette classe demande au
     * corpus : une carte de Battlefield est une carte comme une autre (172), et le navigateur n'a
     * aucun moyen de traduire `battlefield:1` en « *Ionia* ». C'est la raison qui met déjà les noms
     * dans `GET /api/decks/{id}/chains` (`.agent/routing.md`).
     *
     * **La Base n'a ni index ni nom, et les deux `null` tombent ensemble** : aucune carte ne la
     * nomme (141.1), donc y recopier « Base » fabriquerait une étiquette que le moteur invente. Un
     * aveu, pas un oubli — l'écran l'imprime comme il imprime tout identifiant servi.
     *
     * @param list<PlayLocation> $destinations
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}>
     */
    private function describe(Boardgame $board, int $stepIndex, array $destinations): array
    {
        $instances = [];
        foreach ($board->battlefields() as $battlefield) {
            $instances[] = $battlefield->card;
        }

        $names = [];
        foreach ($this->cards->describe($instances) as $position => $card) {
            $names[$position] = isset($card['name']) ? (string) $card['name'] : null;
        }

        $actions = [];
        foreach ($destinations as $destination) {
            $index = $destination->battlefieldIndex();
            $actions[] = [
                'id' => self::actionId($stepIndex, $destination->id()),
                'type' => AwaitingKind::Choice->value,
                // Portée par l'action pour que l'écran affiche la puce `.rb-ruleref` sur le geste
                // lui-même, comme la 305 sur son bouton.
                'rule' => '451.1',
                'stepIndex' => $stepIndex,
                'locationId' => $destination->id(),
                'index' => $index,
                'name' => $index === null ? null : ($names[$index] ?? null),
            ];
        }

        return $actions;
    }

    /**
     * Ce que l'attente doit **DIRE** — la forme que `awaiting.detail` sert (⚖️ n°2 de la task-73).
     *
     * `{id, index, name}` par case, et **aucun identifiant d'action** : le navigateur compose
     * `location:{stepIndex}:{id}` comme il compose déjà `target:` et `mode:`, et `POST /action`
     * vérifie l'appartenance à l'offre. C'est la forme des `modes` (355.3) plutôt que celle des
     * `candidates` (423.1.a), pour la raison qui a décidé de l'identifiant : on ne désigne pas un
     * objet, on nomme une case.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}> $actions
     *
     * @return list<array{id: string, index: int|null, name: string|null}>
     */
    public function locationsOf(array $actions): array
    {
        return array_map(
            static fn (array $action): array => [
                'id' => $action['locationId'],
                'index' => $action['index'],
                'name' => $action['name'],
            ],
            $actions,
        );
    }

    /**
     * Les mêmes cases, dans la forme qu'une politique CPU consulte.
     *
     * **Aucun `Boardgame` en paramètre**, à la différence de `RiftboundChoiceActions::offered()` :
     * aucune lecture d'`ActionFeature` ne porte sur une case
     * ({@see OfferedLocation}), donc il n'y a rien à noter et rien à payer.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}> $actions
     *
     * @return list<OfferedLocation>
     */
    public function offered(array $actions): array
    {
        return array_map(
            static fn (array $action): OfferedLocation => new OfferedLocation(
                $action['id'],
                $action['stepIndex'],
                $action['rule'],
            ),
            $actions,
        );
    }

    /**
     * La `PlayLocation` que cet identifiant d'action désigne, **vérifiée contre l'offre**.
     *
     * La stance de `RiftboundChoiceActions::instanceFor()` : le format est découpé **une** fois, et
     * ce qui est rendu vient de la liste plutôt que de la chaîne reçue — un identifiant bien formé
     * mais hors offre ne devient pas légal en étant analysable.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}> $actions
     *
     * @throws SessionActionRefusedException
     */
    public function locationFor(string $actionId, array $actions): PlayLocation
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return PlayLocation::fromId($action['locationId']);
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal Destination right now.', $actionId),
            '451.1',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * La vue qu'une politique CPU reçoit, ou `null` quand aucune destination n'attend.
     *
     * @param array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}>} $outstanding
     */
    public function viewFor(array $outstanding): LocationView
    {
        return new LocationView(
            $outstanding['suspended']->seatIndex,
            $outstanding['suspended']->stepIndex,
            $this->offered($outstanding['actions']),
        );
    }
}

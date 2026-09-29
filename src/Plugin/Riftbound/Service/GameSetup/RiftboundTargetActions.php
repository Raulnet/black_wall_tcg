<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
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
    public function __construct(
        private RiftboundActionFeatures $features,
    ) {
    }

    public const TYPE = AwaitingKind::Target->value;

    /** Le préfixe de « je choisis cet objet-ci pour cette instruction-là » (355.5). */
    public const TARGET = 'target';

    /**
     * <a id="done"></a>
     * **355.13 — « je n'en désigne pas davantage »**, le suffixe d'une clause « *up to N* ».
     *
     * ```
     * 355.13. … they may choose any number of available targets, INCLUDING ZERO.
     * ```
     *
     * Le précédent exact est `predict:{rang}:keep` (436.1.a,
     * {@see RiftboundPredictChoice}) : une réponse de plus dans la MÊME offre plutôt qu'un dixième
     * genre d'attente, et posée en **QUEUE** pour qu'une politique qui prend la première ne renonce
     * pas par accident. Elle ne désigne rien, donc son `instanceId` est **vide** — ce qui la tient
     * hors de `candidatesOf()` sans qu'aucune clef ne s'ajoute à la forme d'une action.
     */
    public const DONE = 'done';

    /**
     * Les cibles offertes, sous la forme de l'**offre du moteur** — celle que
     * `session_decisions.alternatives` porte, et contre laquelle `POST /action` vérifie.
     *
     * Elle portait aussi `legalActions` jusqu'au 2026-08-20 ; ce champ n'est plus servi
     * (`RiftboundSessionProjection` `#plus-de-legalactions`), et ce que l'attente sert au
     * navigateur depuis la tranche 7 est la **projection** de cette liste, `candidatesOf()`
     * `#candidates` — jamais elle-même.
     *
     * `instanceId` et `location` voyagent **à côté** de l'identifiant plutôt que d'en être déduits,
     * pour la raison que `RiftboundTurnActions::cardAction()` donne déjà : un écran doit relier une
     * action à la carte qu'il dessine sans découper une chaîne.
     *
     * @param list<array<string, mixed>> $candidates ce que `RiftboundTargetView::legalFor()` rend
     * @param bool                       $mayStop    355.13 — la clause désigne « *jusqu'à N* »,
     *                                               donc s'arrêter est une réponse (`#done`)
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}>
     */
    public function forCandidates(int $stepIndex, array $candidates, bool $mayStop = false, bool $keep = false): array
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
                // 355.9.a — les TROIS valent `null` ensemble sur un siège, et jamais une étiquette
                // fabriquée : un joueur n'a ni carte, ni nom de corpus, ni Location
                // ({@see RiftboundTargetView} `#les-sieges`).
                'cardId' => self::stringOrNull($candidate['cardId'] ?? null),
                'name' => self::stringOrNull($candidate['name'] ?? null),
                // 355.10.b — la Location n'est pas une cible, mais elle est ce qui rend la
                // restriction lisible : « à un battlefield » se voit sur la carte visée.
                'location' => self::stringOrNull($candidate['location'] ?? null),
                // 355.9.a — le siège que cette candidate EST, `null` pour un objet du Board.
                'seatIndex' => is_int($candidate['seatIndex'] ?? null) ? $candidate['seatIndex'] : null,
            ];
        }

        if ($mayStop) {
            // 355.13 — voir `#done`. En QUEUE, et les cinq aveux qui l'accompagnent sont ceux d'un
            // geste qui ne touche aucun objet : aucune carte, aucun nom, aucune Location, aucun
            // siège — la forme que `RiftboundActionFeatures::forOffers()` rend déjà pour une passe
            // (305), à laquelle elle n'attribue aucune lecture.
            $actions[] = [
                'id' => self::doneId($stepIndex),
                'type' => self::TYPE,
                'rule' => '355.13',
                'stepIndex' => $stepIndex,
                'instanceId' => '',
                'cardId' => null,
                'name' => null,
                'location' => null,
                'seatIndex' => null,
            ];
        }

        if ($keep) {
            // <a id="garder"></a>
            // 753 (task-162) — « ne pas refaire ce rang » sous l'arrêt `new_choices` : les cibles
            // d'origine reviennent (`RiftboundTargetChoice` `#nouveaux-choix`). Un geste qui ne
            // touche aucun objet, les cinq aveux de `done`.
            $actions[] = [
                'id' => self::keepId($stepIndex),
                'type' => self::TYPE,
                'rule' => '753',
                'stepIndex' => $stepIndex,
                'instanceId' => '',
                'cardId' => null,
                'name' => null,
                'location' => null,
                'seatIndex' => null,
            ];
        }

        return $actions;
    }

    /** 753 — l'identifiant de « je garde les cibles d'origine » pour ce rang (`#garder`). */
    public static function keepId(int $stepIndex): string
    {
        return sprintf('%s:%d:keep', self::TARGET, $stepIndex);
    }

    public static function isKeep(string $actionId, int $stepIndex): bool
    {
        return $actionId === self::keepId($stepIndex);
    }

    /** 355.13 — l'identifiant de « je m'arrête là » pour ce rang (`#done`). */
    public static function doneId(int $stepIndex): string
    {
        return sprintf('%s:%d:%s', self::TARGET, $stepIndex, self::DONE);
    }

    /**
     * **355.13 — cet identifiant est-il celui du renoncement offert à ce rang ?**
     *
     * Comparé à l'identifiant COMPOSÉ et jamais découpé : `instanceFor()` refuse déjà tout ce qui
     * n'appartient pas à l'offre, donc ce prédicat n'a qu'à distinguer les deux réponses qu'elle
     * porte — un objet, ou l'arrêt.
     */
    public static function isDone(string $actionId, int $stepIndex): bool
    {
        return $actionId === self::doneId($stepIndex);
    }

    /**
     * Les mêmes, dans la forme qu'une politique CPU consulte (`TargetView` `#masquage`).
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}> $actions
     *
     * @return list<OfferedTarget>
     *
     * <a id="scored-on"></a>
     * **`$scoredOn` dit s'il faut LIRE le plateau, et son absence est le cas normal.** Les six
     * lectures d'`ActionFeature` coûtent une requête de corpus par offre (163.1,
     * `RiftboundActionFeatures` `#une-requete`), et une politique qui ne note pas n'a aucune raison
     * de la payer — la mesure de référence CPU vs CPU déroule 13 630 pas, donc la facturer à
     * `first_play_then_first_move` fausserait la comparaison que la task-31 existe pour produire.
     * Le plateau n'entre donc que lorsque le profil du siège note, et l'appelant le sait
     * (`RiftboundAdvanceSession` `#scores-au-journal`).
     */
    public function offered(array $actions, ?Boardgame $scoredOn = null, int $seatIndex = 0): array
    {
        $features = $scoredOn === null ? [] : $this->features->forOffers($scoredOn, $seatIndex, $actions);

        return array_map(
            static fn (array $action): OfferedTarget => new OfferedTarget(
                $action['id'],
                $action['stepIndex'],
                $action['rule'],
                $features[$action['id']] ?? [],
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
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}> $actions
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

    /**
     * <a id="candidates"></a>
     * Les mêmes, dans la forme que l'attente SERT au navigateur — des **descriptions**, pas des
     * actions (⚖️ n°1 de la tranche 7, Raulnet 2026-08-21).
     *
     * ## Pourquoi la clef `id` tombe, alors qu'elle est déjà calculée
     *
     * Parce que le front **compose** l'identifiant qu'il envoie, depuis la 5.5 et pour tous les
     * gestes de cet écran (`RiftboundSessionProjection` `#plus-de-legalactions`). Servir `id` à
     * côté de `instanceId` remettrait dans la réponse la liste globale que le ⚖️ a retirée, sous
     * un autre nom et pour un seul genre d'attente : le navigateur cesserait de composer là où il
     * compose partout ailleurs, et rien ne dirait pourquoi celui-là fait exception.
     *
     * `type` et `rule` tombent avec elle, pour la même raison : l'attente porte déjà son `kind` et
     * sa `rule`, et les répéter par candidate ferait dire trois fois la même chose. `stepIndex`
     * remonte d'un cran — il est le même pour toutes (une vue par pas d'instruction, `TargetView`
     * `#un-pas`), donc le porter par ligne serait une seconde vérité à tenir d'accord.
     *
     * **C'est une PROJECTION de l'énumération et jamais une seconde**, ce qui est le point : les
     * candidates servies sont exactement les cibles contre lesquelles `POST /action` vérifiera
     * l'identifiant composé, parce qu'elles descendent de la même liste
     * (`RiftboundTargetChoice::outstanding()`).
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}> $actions
     *
     * @return list<array{instanceId: string, cardId: string, name: string, location: string}>
     */
    public function candidatesOf(array $actions): array
    {
        // 355.9.a — un SIÈGE n'a pas de carte à décrire : il voyage par `playersOf()` (`#players`),
        // et le laisser ici servirait trois `null` à un écran qui attend une vignette.
        // 355.9.a / 355.13 — un SIÈGE n'a pas de carte à décrire, et l'ARRÊT n'a pas d'objet du
        // tout : son `instanceId` est vide (`#done`), donc le laisser ici servirait à l'écran une
        // vignette sans carte. Le compte que l'écran lit pour le proposer est `remaining`, jamais
        // une entrée de cette liste.
        $objects = array_values(array_filter(
            $actions,
            static fn (array $a): bool => $a['seatIndex'] === null && $a['instanceId'] !== '',
        ));

        return array_map(
            static fn (array $action): array => [
                'instanceId' => $action['instanceId'],
                'cardId' => (string) $action['cardId'],
                'name' => (string) $action['name'],
                // 355.10.b — voir `forCandidates()` : « à un battlefield » se voit sur la carte
                // visée, et l'écran n'a pas d'autre moyen de rendre la restriction lisible.
                'location' => (string) $action['location'],
            ],
            $objects,
        );
    }

    /**
     * <a id="players"></a>
     * **355.9.a — la TROISIÈME forme de `detail` sous `target`** : des SIÈGES et non des cartes.
     *
     * `{index}` et rien d'autre — pas de nom, pas d'étiquette : la 355.9.a fait d'un joueur une
     * cible légale, et un joueur n'a aucune description que le corpus puisse rendre. C'est le même
     * refus de fabriquer que la Base d'un `location:` (141.1), qui sert `index: null` et
     * `name: null` ensemble.
     *
     * **Rien n'y est masqué** : la 328 fait des choix de la Chain de l'Information Publique, et
     * « qui l'adversaire peut désigner » n'est pas une main.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}> $actions
     *
     * @return list<array{index: int}>
     */
    public function playersOf(array $actions): array
    {
        $players = [];

        foreach ($actions as $action) {
            if ($action['seatIndex'] !== null) {
                $players[] = ['index' => $action['seatIndex']];
            }
        }

        return $players;
    }

    /** Ce que `describe()` a rendu, ou l'aveu d'un siège (`#players`). */
    private static function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }

    public static function actionId(int $stepIndex, string $instanceId): string
    {
        return sprintf('%s:%d:%s', self::TARGET, $stepIndex, $instanceId);
    }
}

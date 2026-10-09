<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * Les actions qu'une **résolution suspendue** ouvre (423.1.a) — la seconde Decision Request de ce
 * moteur qui énumère, après celle de la 355.8.
 *
 * <a id="forme"></a>
 * ## `choice:{rang}:{instance}`, mot pour mot la grammaire de `target:`
 *
 * | Champ | Ce qu'il dit | Pourquoi il ne peut pas manquer |
 * |---|---|---|
 * | le **rang** | à quelle instruction cette défausse répond | un texte peut en porter plusieurs (359.3.d) |
 * | l'**instance** | quelle carte de la main | c'est le vocabulaire de tout le reste (`play:`, `add:`, `move:`, `target:`) |
 *
 * **Le rang vient en premier**, pour la raison que `RiftboundTargetActions` `#forme` donne déjà :
 * un identifiant d'instance contient des deux-points (`p0:main-3:0`), un rang est un entier, donc
 * `explode(':', $id, 3)` suffit — le champ variable est en queue.
 *
 * **Le verbe est `choice` et non `discard`**, et c'est un choix de vocabulaire assumé : il nomme
 * l'**attente** à laquelle il répond (`AwaitingKind::Choice`), comme `chain:pass_priority` nomme la
 * Chain plutôt que le geste. La défausse est ce que la 423.1 *fait* de la réponse ; le jour où une
 * seconde instruction fera choisir — les modes de la 355.3 —, elle empruntera le même verbe sans
 * qu'un second préfixe ait à être inventé.
 *
 * <a id="prive"></a>
 * ## Ce que cette classe énumère est une zone PRIVÉE, et c'est unique
 *
 * Toutes les autres offres de ce moteur portent sur du public — le Board (107.1.d), la Chain (328),
 * les runes d'une Base. Celle-ci porte la **main** du choisissant (108.7, 128), ce que la 423.1.a
 * prévoit explicitement : « *may use **Private Information** to do so* ». La conséquence n'est pas
 * ici mais dans la projection, qui **omet** le `detail` pour l'autre siège
 * (`RiftboundSessionProjection` `#detail-de-defausse`) — l'offre, elle, reste une : `POST /action`
 * vérifie contre cette liste-là, pour le siège attendu et pour lui seul.
 */
final readonly class RiftboundChoiceActions
{
    public function __construct(
        private RiftboundActionFeatures $features,
    ) {
    }

    public const TYPE = AwaitingKind::Choice->value;

    /** Le préfixe de « je désigne cette carte-ci pour cette instruction-là » (423.1.a). */
    public const CHOICE = 'choice';

    /**
     * <a id="keep"></a>
     * **437.1.a — « je garde le reste »**, le préfixe de la SORTIE d'une prédiction.
     *
     * ```
     * 437.1.a. … the Predicting player looks at that many cards and Recycles ANY NUMBER of them
     *          before putting the rest back on top of their Main Deck in any order.
     * ```
     *
     * **Un verbe à lui et pas un `choice:`**, pour la raison qui distingue déjà `basecost:decline:`
     * d'un `unplay:` (383.3.a.2) : un `choice:` porte une **instance**, celui-ci n'en porte aucune —
     * il referme la question sans désigner personne. Le confondre demanderait une instance
     * fictive, c'est-à-dire une carte que le joueur n'a pas choisie.
     *
     * **Il vit dans la MÊME offre que les `choice:`**, donc `POST /action` le vérifie par la même
     * appartenance et le journal le consigne parmi les mêmes alternatives : « il n'avait rien à
     * recycler » et « il a choisi de ne rien recycler » restent distinguables après coup.
     */
    public const KEEP = 'predict';

    /** 437.1.a — la queue invariable de la sortie : elle ne nomme aucune carte. */
    public const KEEP_SUFFIX = 'keep';

    /**
     * Les cartes offertes, sous la forme de l'**offre du moteur** — celle que
     * `session_decisions.alternatives` porte, et contre laquelle `POST /action` vérifie.
     *
     * `instanceId` voyage **à côté** de l'identifiant plutôt que d'en être déduit, pour la raison
     * que `RiftboundTurnActions::cardAction()` donne déjà : un écran doit relier une action à la
     * carte qu'il dessine sans découper une chaîne.
     *
     * @param list<array<string, mixed>> $cards les cartes de la main, décrites par `RiftboundHandView`
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>
     */
    public function forHand(int $stepIndex, array $cards): array
    {
        $actions = [];

        foreach ($cards as $card) {
            $instanceId = (string) $card['instanceId'];
            $actions[] = [
                'id' => self::actionId($stepIndex, $instanceId),
                'type' => self::TYPE,
                // Portée par l'action pour que l'écran affiche la puce `.rb-ruleref` sur le geste
                // lui-même, comme la 305 sur son bouton.
                'rule' => (string) AwaitingKind::Choice->rule(),
                'stepIndex' => $stepIndex,
                'instanceId' => $instanceId,
                'cardId' => (string) $card['cardId'],
                'name' => (string) $card['name'],
            ];
        }

        return $actions;
    }

    /**
     * Les mêmes, dans la forme masquée qu'une politique CPU consulte (`ChoiceView` `#masquage`).
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}> $actions
     *
     * @return list<OfferedDiscard>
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
            static fn (array $action): OfferedDiscard => new OfferedDiscard(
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
     * **Appartenance et pas revalidation**, même stance que `RiftboundTargetActions::instanceFor()`
     * et que `RiftboundTurnActions::assertLegal()` : la main a été énumérée une fois, et la
     * recontrôler ici produirait une seconde lecture de la 423.1 qui finirait par diverger. Le
     * moteur la revérifie tout de même à sa façon — `Discard::fromHand()` refuse une carte absente
     * de la main —, ce qui est la garde de règle et non celle de la liste.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}> $actions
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
            sprintf('"%s" is not a legal discard choice right now.', $actionId),
            (string) AwaitingKind::Choice->rule(),
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * <a id="candidates"></a>
     * Les mêmes, dans la forme que l'attente SERT au navigateur — des **descriptions**, pas des
     * actions (⚖️ n°1 de la tranche 7, appliqué tel quel par la 7b).
     *
     * Trois clefs et pas quatre : `location` tombe, là où une candidate de la 355.8 la porte. La
     * raison est de règle plutôt que d'économie — la 423.1 ne défausse que **depuis la main**, donc
     * toutes les candidates y sont, et une clef qui répéterait « hand » sur chaque ligne serait une
     * seconde vérité à tenir d'accord pour aucune question de plus.
     *
     * `id`, `type` et `rule` tombent pour la raison de la 7a : le front **compose**
     * `choice:{stepIndex}:{instanceId}`, et l'attente porte déjà son `kind` et sa `rule`.
     *
     * **C'est une PROJECTION de l'énumération et jamais une seconde** : les candidates servies sont
     * exactement les cartes contre lesquelles `POST /action` vérifiera l'identifiant composé, parce
     * qu'elles descendent du même appel (`RiftboundDiscardChoice::outstanding()`).
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}> $actions
     *
     * @return list<array{instanceId: string, cardId: string, name: string}>
     */
    public function candidatesOf(array $actions): array
    {
        // 437.1.a — le renoncement n'est PAS une candidate : il ne désigne aucune carte, donc
        // l'écran n'a rien à en dessiner dans la liste (`#keep`). Il reste dans l'**offre**, où
        // `POST /action` le vérifie et où le journal le consigne.
        $named = array_values(array_filter(
            $actions,
            static fn (array $action): bool => $action['instanceId'] !== '',
        ));

        return array_map(
            static fn (array $action): array => [
                'instanceId' => $action['instanceId'],
                'cardId' => $action['cardId'],
                'name' => $action['name'],
            ],
            $named,
        );
    }

    /**
     * **437.1.a — l'entrée « je garde le reste »**, dans la forme de l'offre du moteur (`#keep`).
     *
     * `instanceId`, `cardId` et `name` sont **vides** plutôt qu'absents : la forme de l'offre est
     * un contrat que trois lecteurs partagent (l'`unplayable`, la validation et les
     * `alternatives`), et une entrée à trois clefs de moins leur ferait chacun un `??`. Ce qui dit
     * que rien n'est désigné est l'identifiant lui-même, qui ne porte pas d'instance.
     *
     * @return array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}
     */
    public function keepAction(int $stepIndex, string $rule = '436.1.a'): array
    {
        return [
            'id' => self::keepActionId($stepIndex),
            'type' => self::TYPE,
            'rule' => $rule,
            'stepIndex' => $stepIndex,
            'instanceId' => '',
            'cardId' => '',
            'name' => '',
        ];
    }

    public static function actionId(int $stepIndex, string $instanceId): string
    {
        return sprintf('%s:%d:%s', self::CHOICE, $stepIndex, $instanceId);
    }

    public static function keepActionId(int $stepIndex): string
    {
        return sprintf('%s:%d:%s', self::KEEP, $stepIndex, self::KEEP_SUFFIX);
    }
}

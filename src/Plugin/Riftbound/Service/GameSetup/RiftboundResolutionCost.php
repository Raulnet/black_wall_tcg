<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EachSeatMayInstruction;
use App\Plugin\Riftbound\Game\Effect\ForEachInstruction;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;

/**
 * **La question qu'un « *you may* » pose EN RÉSOLUTION** (383.3.a.3) — accepter, ou renoncer, sans
 * rien désigner.
 *
 * <a id="une-question-deux-formes"></a>
 * **TROIS formes, une seule question** : le « you may » **nu** (« *you may kill a gear* », task-83),
 * celui qui demande un **coût** (« *you may pay X. If you do, Y* », task-81) et celui dont le coût
 * **DÉSIGNE** (« *you may kill a gear. If you do, buff me* », task-117) — ce dernier ne sert
 * **aucun** `cost`, l'objet ayant été choisi à l'étape 2 (355.12) et le Rune Pool n'ayant rien à
 * couvrir ; ce que son `accept` fait de plus est de tuer avant d'exécuter le `then`
 * ({@see \App\Plugin\Riftbound\Game\Effect\CostGatedInstruction} `#le-cout-qui-designe`). La
 * 383.3.a.3 ne les distingue pas — elle dit « *it is decided on resolution* » —, la 359.3.e.6 les referme pareil, et
 * les deux verbes servis sont les mêmes. Ce qui les sépare est **une clef** : `cost` est absente
 * quand il n'y a rien à payer (`#deux-formes`). ⚖️ n°1 de la task-83, décision Raulnet du
 * 2026-09-06 : **aucun dixième `AwaitingKind`**.
 *
 * Le cinquième énumérateur du genre `choice`, après {@see RiftboundDiscardChoice} (423.1.a),
 * {@see RiftboundModeChoice} (355.3), {@see RiftboundPredictChoice} (437.1) et
 * {@see RiftboundLocationChoice} (451.1) — et le premier qui **n'énumère rien** :
 *
 * | | 423.1.a / 437.1 | 355.3 | 451.1 | **383.3.a.3** |
 * |---|---|---|---|---|
 * | **ce qu'on désigne** | une carte d'une zone privée | un rang imprimé | une case du Board | **rien** |
 * | **combien de réponses** | autant que la zone en porte | autant que la carte en imprime | autant que le Board en offre | **deux, toujours** |
 * | **masqué ?** | oui | non | non | **non** (166.3) |
 * | **l'identifiant** | `choice:{rang}:{instance}` | `mode:{rang}:{rang}` | `location:{rang}:{id}` | `rescost:{verbe}:{instance}` |
 *
 * <a id="deux-verbes-et-pas-un-rang"></a>
 * ## Deux verbes, et pourquoi l'identifiant porte l'INSTANCE et non le rang
 *
 * C'est la forme de `basecost:pay:` / `basecost:decline:` (383.3.a) reprise à un autre moment —
 * **`accept` et non `pay`**, parce que le même geste sert un pas gratuit et que « payer » y serait
 * un nom faux (⚖️ n°1 de la task-83, `rescost:pay:` renommé le 2026-09-06) —,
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
 * (445.2.c, les `add:` que la même offre porte déjà), donc un pool vide n'est pas un refus mais un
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
        // 425.4.a — de quoi savoir si accepter mènerait à une question SANS RÉPONSE
        // (`#une-offre-doit-etre-vraie`). C'est le MÊME lecteur que celui des candidates, jamais un
        // second balayage du dessus du deck.
        private RiftboundPredictChoice $revealable,
        // task-151 — le membre qu'un « *for each … you may* » demande, par la MÊME lecture que la
        // boucle qui a posé la question (`PlayCard` `#une-question-par-membre`).
        private PlayCard $playCard,
    ) {
    }

    public static function acceptActionId(string $instanceId): string
    {
        return sprintf('%s:accept:%s', self::RESOLUTION_COST, $instanceId);
    }

    public static function declineActionId(string $instanceId): string
    {
        return sprintf('%s:decline:%s', self::RESOLUTION_COST, $instanceId);
    }

    /**
     * <a id="un-montant-choisi"></a>
     * 204.3.a — « *Pay any amount of [A]* » : la réponse NOMME le montant (`CostGatedInstruction`
     * `#un-montant-choisi`). Le montant est en queue pour que l'instance, qui porte des deux-points,
     * se lise sans découpe ambiguë.
     */
    public static function amountActionId(string $instanceId, int $amount): string
    {
        return sprintf('%s:amount:%d:%s', self::RESOLUTION_COST, $amount, $instanceId);
    }

    /** Le montant qu'une réponse `amount` nomme, ou `null` si ce n'en est pas une. */
    public static function amountOf(string $actionId): ?int
    {
        return preg_match('/^' . self::RESOLUTION_COST . ':amount:(\d+):/', $actionId, $m) === 1 ? (int) $m[1] : null;
    }

    /**
     * **383.3.a.3** — les deux gestes offerts au siège attendu, ou `null` quand aucun coût n'attend.
     *
     * L'effet est **passé** plutôt que recompilé ici, la stance de `RiftboundLocationChoice` : la
     * source qui résout est déjà ouverte par `RiftboundPlayCardAction::resolving()`, et une seconde
     * copie de ses branches finirait par diverger de celle que la résolution applique.
     *
     * <a id="deux-formes"></a>
     * **`cost` vaut `null` pour un « you may » NU** (383.3.a.3, task-83) **et pour un coût qui
     * DÉSIGNE** (355.12, task-117), et ce n'est pas un coût à
     * zéro : la question est la même — faire, ou sauter le pas (359.3.e.6) — et ce qui change est
     * qu'il n'y a **rien à payer**. Un `{energy: 0, power: []}` se lirait « *on a regardé et il ne
     * reste rien à payer* », le fait fabriqué que le ⚖️ n°1 de la task-52 refusait et que l'absence
     * évite (`.agent/routing.md`, « *une ABSENCE et un VIDE ne disent pas la même chose* »).
     * **`accept` est alors TOUJOURS offert** : la payabilité ne borne plus rien quand aucune colonne
     * de la 356.7 n'est demandée — et un coût qui désigne ne peut pas échouer non plus, la 429.1.a.1
     * laissant toujours mourir un objet du Board. Une cible partie entre l'étape 2 et ce rang rend
     * l'instruction **ignorée** (359.3.e.6) plutôt qu'irrecevable : accepter ne fait alors rien, ce
     * qui est ce que décliner aurait fait.
     *
     * @return array{suspended: SuspendedResolution, cost: ActivationCosts|null, member?: string, actions: list<array{id: string, type: string, rule: string, stepIndex: int}>}|null
     */
    public function outstanding(Boardgame $board, CompiledEffect $effect): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForACost()) {
            return null;
        }

        $step = $effect->steps[$suspended->stepIndex] ?? null;

        if ($step?->effect instanceof ForEachInstruction) {
            return $this->forEachOutstanding($board, $effect, $suspended);
        }

        $gate = $step?->effect instanceof CostGatedInstruction ? $step->effect : null;

        // 383.3.a.3 / 412.1 (task-171) — « *you and each opponent may …* » : rien à payer, le siège
        // demandé répond oui ou non ({@see EachSeatMayInstruction} `#un-oui-par-siege`). Les
        // identifiants portent la SOURCE, comme un « *you may* » nu ; c'est le siège attendu qui
        // dit qui répond.
        if ($step?->effect instanceof EachSeatMayInstruction) {
            return ['suspended' => $suspended, 'cost' => null, 'actions' => [
                [
                    'id' => self::acceptActionId($suspended->sourceInstanceId()),
                    'type' => AwaitingKind::Choice->value,
                    'rule' => '383.3.a.3',
                    'stepIndex' => $suspended->stepIndex,
                ],
                [
                    'id' => self::declineActionId($suspended->sourceInstanceId()),
                    'type' => AwaitingKind::Choice->value,
                    'rule' => '359.3.e.6',
                    'stepIndex' => $suspended->stepIndex,
                ],
            ]];
        }

        if ($step === null || ($gate === null && !$step->isOptional())) {
            // Le plateau porte un arrêt dont le rang ne pose aucune des deux questions de la
            // 383.3.a.3 : du code moteur qui a perdu le fil, pas une partie légale. Bruyant plutôt
            // que poli, la stance de `RiftboundOptionalBaseCost::pendingOn()`.
            throw new \LogicException(sprintf(
                'Rule 383.3.a.3: chain item "%s" is suspended at step %d, which decides nothing.',
                $suspended->instanceId,
                $suspended->stepIndex,
            ));
        }

        $cost = $gate?->cost;
        $item = $board->topChainItem();

        if ($gate !== null && $gate->chosenAmount) {
            return ['suspended' => $suspended, 'cost' => null, 'actions' => $this->amountActions($board, $suspended)];
        }

        $actions = [];

        // <a id="une-offre-doit-etre-vraie"></a>
        // **425.4.a — le SECOND motif de ne pas offrir `accept`, et il ne parle d'aucun coût** :
        // un « *you may reveal a gear from among them* » dont aucune des N cartes regardées n'est
        // un gear mènerait à une question sans candidate. La 355.10.d.2 tranche la question à
        // réponse unique ; celle-ci n'en a aucune, donc elle ne se pose pas — et le contrôleur n'a
        // rien perdu : décliner est ce qui serait arrivé.
        $takes = $step->revealsFromAmongTheTop()
            && $this->revealable->revealable($board, $suspended, $step) === [];

        // Une offre doit être vraie : quand un coût est dû, `accept` n'est énuméré que si les trois
        // colonnes sont payables MAINTENANT (`#payable-nest-pas-couvert`). Sans coût, rien ne borne.
        if (!$takes && ($cost === null
            || ($item !== null && $this->costs->payable($board, $suspended->seatIndex, $item, $cost)))
        ) {
            $actions[] = [
                'id' => self::acceptActionId($suspended->sourceInstanceId()),
                'type' => AwaitingKind::Choice->value,
                // La règle du GESTE, comme pour `basecost:` : la 383.3.a.3 met la décision en
                // résolution, la 359.3.e.6 dit ce que devient l'instruction déclinée.
                'rule' => '383.3.a.3',
                'stepIndex' => $suspended->stepIndex,
            ];
        }

        $actions[] = [
            'id' => self::declineActionId($suspended->sourceInstanceId()),
            'type' => AwaitingKind::Choice->value,
            'rule' => '359.3.e.6',
            'stepIndex' => $suspended->stepIndex,
        ];

        return ['suspended' => $suspended, 'cost' => $cost, 'actions' => $actions];
    }

    /**
     * <a id="un-membre-a-la-fois"></a>
     * **383.3.a.3 / 702.2.b — la question d'UN membre d'un « *for each … you may spend its buff* »**
     * (task-151, {@see ForEachInstruction} `#n-questions-a-un-rang`). Les identifiants portent
     * l'instance du MEMBRE et non celle de la source : c'est lui que la réponse décide. Aucun coût
     * de ressources n'est servi (`cost` nul) ; `accept` n'est offert que sur un membre BUFFÉ, sans
     * quoi accepter ne paierait rien (702.2.b.1) — une offre doit être vraie.
     *
     * @return array{suspended: SuspendedResolution, cost: null, member: string, actions: list<array{id: string, type: string, rule: string, stepIndex: int}>}
     */
    private function forEachOutstanding(Boardgame $board, CompiledEffect $effect, SuspendedResolution $suspended): array
    {
        $item = $board->topChainItem() ?? throw new \LogicException('Rule 383.3.a.3: no chain item is resolving.');
        $member = $this->playCard->nextForEachMember($board, $item, $effect, $suspended->stepIndex)
            ?? throw new \LogicException('Rule 383.3.a.3: a "for each" is open with no member to ask.');

        $actions = [];

        if ($member->isBuffed()) {
            $actions[] = [
                'id' => self::acceptActionId($member->instanceId),
                'type' => AwaitingKind::Choice->value,
                'rule' => '702.2.b',
                'stepIndex' => $suspended->stepIndex,
            ];
        }

        $actions[] = [
            'id' => self::declineActionId($member->instanceId),
            'type' => AwaitingKind::Choice->value,
            'rule' => '359.3.e.6',
            'stepIndex' => $suspended->stepIndex,
        ];

        return ['suspended' => $suspended, 'cost' => null, 'member' => $member->instanceId, 'actions' => $actions];
    }

    /**
     * `#un-montant-choisi` — une réponse par X que le Rune Pool couvre en Power de n'importe quel
     * domaine (135.2.e.5, `CardCost::$anyPower`), du plus petit au plus grand, puis le refus de payer
     * (445.2 : l'instruction est ignorée). Une offre doit être vraie : aucun X au-delà du pool.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int}>
     */
    private function amountActions(Boardgame $board, SuspendedResolution $suspended): array
    {
        $actions = [];

        for ($amount = 1; $this->costs->poolCovers($board, $suspended->seatIndex, new CardCost(0, 0, anyPower: $amount)); ++$amount) {
            $actions[] = [
                'id' => self::amountActionId($suspended->sourceInstanceId(), $amount),
                'type' => AwaitingKind::Choice->value,
                'rule' => '204.3.b',
                'stepIndex' => $suspended->stepIndex,
            ];
        }

        $actions[] = [
            'id' => self::declineActionId($suspended->sourceInstanceId()),
            'type' => AwaitingKind::Choice->value,
            'rule' => '444.2',
            'stepIndex' => $suspended->stepIndex,
        ];

        return $actions;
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
     * @return 'accept'|'amount'|'decline'|null
     */
    public function verbFor(string $actionId, array $actions): ?string
    {
        foreach ($actions as $action) {
            if ($action['id'] !== $actionId) {
                continue;
            }

            return match (true) {
                str_starts_with($actionId, self::RESOLUTION_COST . ':accept:') => 'accept',
                // `#un-montant-choisi`
                str_starts_with($actionId, self::RESOLUTION_COST . ':amount:') => 'amount',
                default => 'decline',
            };
        }

        return null;
    }

}

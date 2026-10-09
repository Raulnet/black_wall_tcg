<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Une résolution qui s'est arrêtée pour demander** (420.3, 423.1.a) — l'état minimal que la
 * tranche 7b ajoute au plateau, et le premier de ce moteur.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi une résolution s'arrête, alors que la 340.1 dit « in their entirety »
 *
 * ```
 * 340.1.   The item resolves: execute its game effects in their entirety.
 * 420.3.   Game effects may result in cards being played as part of their resolution.
 * 423.1.a. The player who is performing the action chooses which cards to send to their Trash,
 *          and may use Private Information to do so.
 * ```
 *
 * La 340.1 interdit qu'**autre chose** se glisse dans une résolution — pas qu'une résolution pose
 * une question à celui qui l'exécute. Une défausse en est le premier cas réel de ce moteur : la
 * 423.1.a fait choisir *quelles* cartes, et personne d'autre que le contrôleur ne peut répondre.
 *
 * **Ce n'est donc PAS une fenêtre d'opportunité**, et la distinction décide de tout le reste :
 * personne ne reçoit Priority pendant qu'une résolution attend (312.1.b, la même lecture que
 * pendant une finalisation), aucun Cleanup ne court (321 : « *A cleanup cannot occur during a
 * Resolution* »), et le tour reste gelé — la Chain n'est pas vide, donc `RiftboundTurnEngine::
 * outstanding()` ne rend aucune tâche. L'arrêt est **un état interne du pas**, ce que la suite des
 * snapshots doit néanmoins porter pour qu'une partie reprise sache où elle en était.
 *
 * <a id="minimal"></a>
 * ## Le mécanisme MINIMAL, et ce qu'il n'est pas (⚖️ n°2, Raulnet, 2026-08-22)
 *
 * Quatre champs, et rien d'autre : **quel** item résout, **qui** doit répondre, **à quel rang
 * d'instruction** on s'est arrêté, et **combien** de désignations restent dues. La reprise
 * recompile l'effet depuis le corpus — comme `RiftboundPlayCardAction::resolve()` le fait déjà —
 * et repart au rang suivant.
 *
 * Ce que cette classe n'est **pas**, et qui reste nommé dans `.agent/moteur.md` : la machinerie
 * générique de la 420.3. Le paiement en cours de résolution et le rejeu depuis une zone
 * (`Death from Below`, unl-186-219) demanderaient une pile de continuations ; aucune carte
 * exécutable du corpus ne les consomme, et fabriquer cette généralité est ce que la task-04 a déjà
 * payé une fois en écrivant puis retirant une machinerie sans entrée.
 *
 * <a id="combien"></a>
 * ## `remaining` compte les désignations, pas les cartes déjà parties
 *
 * 423.5 formate l'action « *Discard X* », et la 423.1.a fait choisir carte par carte : « Discard 2 »
 * est donc **deux** questions. Le compte descend à chaque réponse, et l'exécution reprend quand il
 * atteint zéro. Il descend aussi quand la main se vide, ce que la 423.4 impose — « *If instructed
 * to discard more cards than they have in their hand, further discard instructions are ignored* » —
 * et c'est le poseur de question qui le constate (`RiftboundDiscardChoice` `#main-vide`), jamais un
 * `if` de prudence ici.
 *
 * <a id="pas-un-choix-de-355"></a>
 * ## Pourquoi ce n'est pas un `ChainItem::$choices`
 *
 * <a id="une-frame-de-la-pile"></a>
 * ## C'est une FRAME de la pile depuis le schéma 1.49, et rien d'autre n'a bougé
 *
 * Le plateau porte une {@see Continuations} — une pile — là où il portait cet enregistrement seul
 * (task-124, ADR 0070). Cette classe n'a gagné qu'une **sorte** (`kind()`) et un **siège attendu**
 * (`awaitedSeat()`) ; ses quatre champs, `answered()`, `allAnswered()` et `isAnswered()` sont
 * inchangés, et `Boardgame::suspendedResolution()` rend la **TÊTE** de la pile — c'est-à-dire
 * exactement ce que les neuf arrêts lisaient déjà.
 *
 * <a id="parquee"></a>
 * ## Un CINQUIÈME champ, et il PARQUE la frame (420.3 + 359.3)
 *
 * `awaitsChainItem` nomme le Chain Item dont cette résolution attend la SORTIE : un sort qu'elle
 * vient de jouer (420.3) et qui « *lingers on the Chain* » (359.3) le temps de la fenêtre de la
 * 359.3.c. Une frame parquée **n'attend personne** — `awaitedSeat()` rend `null`, `isAnswered()`
 * reste vrai, et ce qui a le sol est la Chain, avec le sort dessus.
 *
 * Il est `null` sur les neuf arrêts, et il l'était **par construction** avant le schéma 1.49 : un
 * payload 1.48 relu en une frame n'en porte aucun, ce qui est la lecture exacte — un moteur 1.48
 * refusait `play:spell` à la compilation.
 *
 * ## Pourquoi ce n'est pas un `ChainItem::$choices`
 *
 * `choices` porte « les choix faits à **l'étape 2** du Process of Play, immuables ensuite »
 * (355.15) — une Location, une cible. Un choix de défausse est fait **à la résolution**, plusieurs
 * étapes plus tard, et il est **consommé sur place** : la carte part au Trash à l'instant où on la
 * désigne, donc rien n'a à s'en souvenir pour exécuter la suite. L'y ranger ferait de `choices` un
 * fourre-tout dont la 355.15 ne serait plus vraie.
 */
final readonly class SuspendedResolution implements Continuation
{
    /**
     * @param string|null $instanceId l'item de Chain dont la résolution attend — une carte (328) ou
     *                           la source d'une capacité (`ChainItem` `#zone`) ; `null` pour la
     *                           CIBLE d'une capacité RETARDÉE et pour elle seule (`#sans-source`)
     * @param int    $seatIndex  337.1 / 423.1.a — le contrôleur de l'item, c'est-à-dire « *the
     *                           player who is performing the action* »
     * @param int    $stepIndex  le rang de l'instruction qui a posé la question ; tout ce qui
     *                           précède est **déjà exécuté** (`CompiledEffect` `#par-rang`)
     * @param int    $remaining  combien de désignations restent dues à ce rang (`#combien`)
     * @param SuspensionStage $stage à quel MOMENT la question a été posée — la résolution (420.3)
     *                               ou le coût de base d'une déclenchée (383.3.b.1). Voir
     *                               {@see SuspensionStage} `#pourquoi-un-champ`
     * @param string|null $awaitsChainItem 359.3 / 420.3 — l'item dont cette frame attend la sortie
     *                                     de Chain, et `null` partout ailleurs (`#parquee`)
     */
    public function __construct(
        public ?string $instanceId,
        public int $seatIndex,
        public int $stepIndex,
        public int $remaining,
        public SuspensionStage $stage = SuspensionStage::Resolution,
        public ?string $awaitsChainItem = null,
    ) {
        // <a id="sans-source"></a>
        // 393 / 355.5.b — une capacité RETARDÉE n'a aucune source sur le Board (`ChainItem`
        // `#sans-source`, schéma 1.39), et la SEULE question qu'elle puisse ouvrir est la cible de
        // son étape 2 : un arrêt de RÉSOLUTION lui reste refusé à la compilation
        // (`RiftboundEffectCompiler` `#une-retardee-ne-suspend-pas`), et elle n'a ni mode, ni coût
        // de base (son `sourceAbilityIndex` est nul). Un `null` sur tout autre arrêt est un moteur
        // qui a perdu l'item, et la construction LÈVE plutôt que de l'écrire (schéma 1.56).
        if ($this->instanceId === null && $this->stage !== SuspensionStage::Target) {
            throw new \LogicException(sprintf(
                'Rule 392: only the target of a delayed ability suspends with no source (stage "%s").',
                $this->stage->value,
            ));
        }
    }

    /**
     * **L'instance SOURCE de l'item suspendu, là où la règle en garantit une** — et un plantage
     * sinon. Le jumeau exact de `ChainItem::sourceInstanceId()` `#la-source-garantie` : dix des
     * onze lecteurs de ce champ vivent sur un arrêt qu'une capacité retardée n'atteint jamais
     * (`#sans-source`), et un `(string)` y écrirait la chaîne vide dans une clef.
     */
    public function sourceInstanceId(): string
    {
        return $this->instanceId ?? throw new \LogicException(
            'Rule 392: a delayed ability has no source instance on the board.',
        );
    }

    /**
     * **420.3 / 359.3 — la frame PARQUÉE qu'un sort joué en résolution laisse derrière lui.**
     *
     * `remaining` y vaut **0** : rien n'est dû à personne. Ce qui la rouvrira n'est pas une réponse
     * mais la SORTIE de Chain du sort, que `PlayCard::resumableResolution()` constate.
     */
    public static function awaitingSpell(
        string $instanceId,
        int $seatIndex,
        int $stepIndex,
        string $spellInstanceId,
    ): self {
        return new self($instanceId, $seatIndex, $stepIndex, 0, SuspensionStage::Resolution, $spellInstanceId);
    }

    /** `#parquee` — cette frame attend qu'un item quitte la Chain, et personne d'autre. */
    public function isParked(): bool
    {
        return $this->awaitsChainItem !== null;
    }

    /** La même attente, une désignation de moins — 423.1.a répond carte par carte. */
    public function answered(): self
    {
        return new self(
            $this->instanceId,
            $this->seatIndex,
            $this->stepIndex,
            max(0, $this->remaining - 1),
            $this->stage,
            $this->awaitsChainItem,
        );
    }

    /**
     * **437.1.a — toutes les désignations d'un coup, parce qu'il n'y en aura plus.**
     *
     * Le pendant d'`answered()` pour la seule question dont **zéro est une réponse** : « je garde
     * le reste » ne désigne rien et referme quand même. Le rang et le siège survivent — c'est la
     * reprise qui efface l'arrêt (`Boardgame::keepTheRestOfTheSuspendedResolution()`).
     */
    public function allAnswered(): self
    {
        return new self($this->instanceId, $this->seatIndex, $this->stepIndex, 0, $this->stage, $this->awaitsChainItem);
    }

    /**
     * Le moteur peut-il reprendre l'exécution, ou reste-t-il quelqu'un à interroger ?
     *
     * C'est la question que `RiftboundTurnEngine::awaitedSeat()` pose en premier : tant qu'il
     * reste une désignation due, la partie attend **le contrôleur de l'item** et personne d'autre.
     */
    public function isAnswered(): bool
    {
        return $this->remaining <= 0;
    }

    public function kind(): ContinuationKind
    {
        return ContinuationKind::Resolution;
    }

    /**
     * Le contrôleur tant qu'une désignation est due, `null` sinon — et `null` aussi quand la frame
     * est PARQUÉE (`#parquee`).
     *
     * C'est la lecture que `RiftboundTurnEngine::awaitedSeat()` faisait déjà en deux lignes ; elle
     * vit ici depuis que la pile existe, parce qu'une frame d'une autre sorte y répondrait
     * autrement.
     */
    public function awaitedSeat(): ?int
    {
        if ($this->isParked()) {
            return null;
        }

        return $this->isAnswered() ? null : $this->seatIndex;
    }

    /**
     * **`kind` voyage avec la frame** (schéma 1.49) : c'est le discriminant que
     * {@see Continuations::fromArray()} lit en premier, et l'écrire ici plutôt qu'à côté est ce qui
     * garantit qu'une frame ne puisse jamais être relue sous une autre sorte que la sienne.
     *
     * **`awaitsChainItem` est ABSENTE quand la frame n'est pas parquée**, jamais `null` écrit : une
     * clef absente dit « la question ne se pose pas », ce que ce dépôt distingue partout d'un vide.
     *
     * **`instanceId` est TOUJOURS présente, `null` compris** (schéma 1.56) : un `null` y dit « *la
     * cible d'une capacité retardée* » (`#sans-source`), ce qu'une clef absente ne dirait pas.
     *
     * @return array{kind: string, instanceId: string|null, seatIndex: int, stepIndex: int, remaining: int, stage: string, awaitsChainItem?: string}
     */
    public function jsonSerialize(): array
    {
        $frame = [
            'kind' => ContinuationKind::Resolution->value,
            'instanceId' => $this->instanceId,
            'seatIndex' => $this->seatIndex,
            'stepIndex' => $this->stepIndex,
            'remaining' => $this->remaining,
            'stage' => $this->stage->value,
        ];

        if ($this->awaitsChainItem !== null) {
            $frame['awaitsChainItem'] = $this->awaitsChainItem;
        }

        return $frame;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            // 1.56 — `null` est la cible d'une capacité RETARDÉE (`#sans-source`), et le
            // constructeur LÈVE sur tout autre arrêt. Une clef ABSENTE reste une faute : aucun
            // moteur n'a jamais écrit une frame sans elle.
            instanceId: array_key_exists('instanceId', $data)
                ? ($data['instanceId'] === null ? null : (string) $data['instanceId'])
                : throw new \LogicException('Schema 1.56: a suspended resolution names its chain item.'),
            seatIndex: (int) $data['seatIndex'],
            stepIndex: (int) $data['stepIndex'],
            remaining: (int) $data['remaining'],
            // Un payload 1.22 se lit `resolution`, et c'est la lecture EXACTE plutôt qu'un défaut :
            // le seul arrêt que ce moteur savait produire avant le schéma 1.23 était celui d'une
            // résolution — aucune capacité déclenchée ne portait de coût de base, la 383.3.b étant
            // refusée à la compilation sous `cost_gated`.
            stage: SuspensionStage::from((string) ($data['stage'] ?? SuspensionStage::Resolution->value)),
            // Absente d'un payload 1.48, et `null` en est la lecture EXACTE : un moteur 1.48
            // refusait `play:spell` à la compilation, donc aucune résolution ne pouvait attendre
            // qu'un item quitte la Chain (`#parquee`).
            awaitsChainItem: isset($data['awaitsChainItem']) ? (string) $data['awaitsChainItem'] : null,
        );
    }
}

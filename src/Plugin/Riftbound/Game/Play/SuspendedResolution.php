<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Une résolution qui s'est arrêtée pour demander** (419.3, 422.1.a) — l'état minimal que la
 * tranche 7b ajoute au plateau, et le premier de ce moteur.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi une résolution s'arrête, alors que la 340.1 dit « in their entirety »
 *
 * ```
 * 340.1.   The item resolves: execute its game effects in their entirety.
 * 419.3.   Game effects may result in cards being played as part of their resolution.
 * 422.1.a. The player who is performing the action chooses which cards to send to their Trash,
 *          and may use Private Information to do so.
 * ```
 *
 * La 340.1 interdit qu'**autre chose** se glisse dans une résolution — pas qu'une résolution pose
 * une question à celui qui l'exécute. Une défausse en est le premier cas réel de ce moteur : la
 * 422.1.a fait choisir *quelles* cartes, et personne d'autre que le contrôleur ne peut répondre.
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
 * générique de la 419.3. Le paiement en cours de résolution et le rejeu depuis une zone
 * (`Death from Below`, unl-186-219) demanderaient une pile de continuations ; aucune carte
 * exécutable du corpus ne les consomme, et fabriquer cette généralité est ce que la task-04 a déjà
 * payé une fois en écrivant puis retirant une machinerie sans entrée.
 *
 * <a id="combien"></a>
 * ## `remaining` compte les désignations, pas les cartes déjà parties
 *
 * 422.5 formate l'action « *Discard X* », et la 422.1.a fait choisir carte par carte : « Discard 2 »
 * est donc **deux** questions. Le compte descend à chaque réponse, et l'exécution reprend quand il
 * atteint zéro. Il descend aussi quand la main se vide, ce que la 422.4 impose — « *If instructed
 * to discard more cards than they have in their hand, further discard instructions are ignored* » —
 * et c'est le poseur de question qui le constate (`RiftboundDiscardChoice` `#main-vide`), jamais un
 * `if` de prudence ici.
 *
 * <a id="pas-un-choix-de-355"></a>
 * ## Pourquoi ce n'est pas un `ChainItem::$choices`
 *
 * `choices` porte « les choix faits à **l'étape 2** du Process of Play, immuables ensuite »
 * (355.15) — une Location, une cible. Un choix de défausse est fait **à la résolution**, plusieurs
 * étapes plus tard, et il est **consommé sur place** : la carte part au Trash à l'instant où on la
 * désigne, donc rien n'a à s'en souvenir pour exécuter la suite. L'y ranger ferait de `choices` un
 * fourre-tout dont la 355.15 ne serait plus vraie.
 */
final readonly class SuspendedResolution implements \JsonSerializable
{
    /**
     * @param string $instanceId l'item de Chain dont la résolution attend — une carte (328) ou la
     *                           source d'une capacité (`ChainItem` `#zone`)
     * @param int    $seatIndex  337.1 / 422.1.a — le contrôleur de l'item, c'est-à-dire « *the
     *                           player who is performing the action* »
     * @param int    $stepIndex  le rang de l'instruction qui a posé la question ; tout ce qui
     *                           précède est **déjà exécuté** (`CompiledEffect` `#par-rang`)
     * @param int    $remaining  combien de désignations restent dues à ce rang (`#combien`)
     * @param SuspensionStage $stage à quel MOMENT la question a été posée — la résolution (419.3)
     *                               ou le coût de base d'une déclenchée (383.3.b.1). Voir
     *                               {@see SuspensionStage} `#pourquoi-un-champ`
     */
    public function __construct(
        public string $instanceId,
        public int $seatIndex,
        public int $stepIndex,
        public int $remaining,
        public SuspensionStage $stage = SuspensionStage::Resolution,
    ) {
    }

    /** La même attente, une désignation de moins — 422.1.a répond carte par carte. */
    public function answered(): self
    {
        return new self(
            $this->instanceId,
            $this->seatIndex,
            $this->stepIndex,
            max(0, $this->remaining - 1),
            $this->stage,
        );
    }

    /**
     * **436.1.a — toutes les désignations d'un coup, parce qu'il n'y en aura plus.**
     *
     * Le pendant d'`answered()` pour la seule question dont **zéro est une réponse** : « je garde
     * le reste » ne désigne rien et referme quand même. Le rang et le siège survivent — c'est la
     * reprise qui efface l'arrêt (`Boardgame::keepTheRestOfTheSuspendedResolution()`).
     */
    public function allAnswered(): self
    {
        return new self($this->instanceId, $this->seatIndex, $this->stepIndex, 0, $this->stage);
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

    /**
     * @return array{instanceId: string, seatIndex: int, stepIndex: int, remaining: int, stage: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'seatIndex' => $this->seatIndex,
            'stepIndex' => $this->stepIndex,
            'remaining' => $this->remaining,
            'stage' => $this->stage->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            instanceId: (string) $data['instanceId'],
            seatIndex: (int) $data['seatIndex'],
            stepIndex: (int) $data['stepIndex'],
            remaining: (int) $data['remaining'],
            // Un payload 1.22 se lit `resolution`, et c'est la lecture EXACTE plutôt qu'un défaut :
            // le seul arrêt que ce moteur savait produire avant le schéma 1.23 était celui d'une
            // résolution — aucune capacité déclenchée ne portait de coût de base, la 383.3.b étant
            // refusée à la compilation sous `cost_gated`.
            stage: SuspensionStage::from((string) ($data['stage'] ?? SuspensionStage::Resolution->value)),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Un effet de jeu qui s'applique encore** — le seul morceau de la couche 473-480 que ce moteur
 * **stocke**, et il est stocké parce que rien ne le redérive.
 *
 * ```
 * 473.     Some effects change the characteristics of objects. These are applied in layers.
 * 480.1.   When an effect begins applying, it establishes a time for which it is compared against
 *          other Game Effects … as its Timestamp.
 * 480.1.a. Timestamps are not rote values.
 * 480.3.   Effects are applied such that the earliest Timestamp within each Layer and Sublayer
 *          applies first, followed by other Effects in that Layer and Sublayer in chronological
 *          order.
 * ```
 *
 * <a id="derive-ou-stocke"></a>
 * ## « Une caractéristique se dérive, un effet se stocke »
 *
 * C'est le principe qui découpe la task-23, et cette classe en est la seconde moitié. La Might
 * n'est jamais un champ : elle se recalcule à chaque lecture (`LayersResolver` `#pure`), et les
 * entrées de ce calcul sont soit déjà sur le plateau (la Might imprimée, un mot-clef imprimé, une
 * désignation posée par le Cleanup 323.2), soit **impossibles à retrouver** — un « *+2 [M] this
 * turn* » joué au tour 4 n'est écrit nulle part ailleurs. Cette liste-là entre donc dans le
 * snapshot, exactement comme `Showdown` y est entré à la 1.13 et pour la même raison.
 *
 * Elle ne porte **jamais** la Might qui en résulte : le résolveur la recompose, et un nombre rangé
 * ici serait la valeur d'avant le mot-clef, d'avant la désignation, ou d'avant un second effet.
 *
 * <a id="pas-d-attribut"></a>
 * ## Ce qu'elle ne porte pas, et pourquoi chaque absence est une décision
 *
 * | Absent | Pourquoi |
 * |---|---|
 * | l'**attribut** (`might`) | le compilateur refuse par leur nom tous les autres (`modifier:attribute:bonus_damage`), donc tout effet stocké est un effet de Might **par construction** — un champ à valeur unique se lirait comme une question ouverte |
 * | la **limitation** (« *to a min of 1* ») | 477.3.b demande le *snapshotting*, qui n'a aucun producteur : la seule forme du corpus (`amount.kind: range`, 16 nœuds) est refusée sous `modifier:limited` (`LayersResolver` `#snapshotting`) |
 * | un **timestamp** | 480.1.a — « *not rote values* » : c'est une comparaison relative, et l'**ordre de la liste** la porte déjà. Un entier de plus serait une seconde vérité à tenir d'accord avec la première (⚖️ n°1 A, Raulnet 2026-08-25) |
 * | la **Might** résultante | voir `#derive-ou-stocke` |
 *
 * <a id="source"></a>
 * ## `sourceInstanceId` est écrit avant d'avoir son lecteur, et c'est délibéré
 *
 * Rien ne le lit aujourd'hui : le résolveur cherche par **cible**, et la 3d expire par durée. Il
 * est écrit quand même parce qu'il est un **fait de partie** qu'on ne peut pas retrouver après
 * coup — quelle carte a posé cet effet —, exactement comme `ChainItem::$origin` l'a été au schéma
 * 1.14, une sous-tranche avant que la reprise ne le relise. La doctrine « un champ que personne ne
 * lit ne dit pas s'il est juste » vise un champ **dérivable** qu'on écrit d'avance ; celui-ci ne
 * l'est pas, et ne pas l'écrire le perdrait.
 *
 * Ses lecteurs sont nommés : la 480.2 (« *When Rules Text becomes Inactive … it loses its
 * Timestamp* »), qui suppose des passives — tranche 4 —, et le journal d'une partie rejouée.
 *
 * @see LayersResolver                                  qui les applique
 * @see \App\Plugin\Riftbound\Game\Boardgame            qui les porte, dans l'ordre (`#effets-actifs`)
 * @see \App\Plugin\Riftbound\Game\Cleanup\Cleanup      la 3d qui en retire (317.2.c)
 */
final readonly class ActiveEffect implements \JsonSerializable
{
    /**
     * @param string|null $sourceInstanceId l'objet dont l'effet vient (`#source`). `null` quand la
     *                                      source n'est pas un objet de partie — aucun producteur
     *                                      ne l'écrit aujourd'hui, et le rendre non nullable
     *                                      interdirait un effet posé par une règle plutôt que par
     *                                      une carte
     * @param string $targetInstanceId      l'objet que l'effet modifie (355.8), la clef par
     *                                      laquelle le résolveur cherche
     * @param int    $amount                positif ou nul — le SENS est porté par `$operation`
     *                                      (`ModifierOperation` `#pas-un-signe`), jamais par le
     *                                      signe
     */
    public function __construct(
        public ?string $sourceInstanceId,
        public string $targetInstanceId,
        public EffectLayer $layer,
        public ModifierOperation $operation,
        public int $amount,
        public EffectDuration $duration,
    ) {
        if ($amount < 0) {
            // 477.3.c — « *Players cannot increase a numeric attribute by a negative amount.* » Un
            // montant négatif rangé sous `increase` serait une baisse déguisée, donc appliquée dans
            // la mauvaise sous-couche de la 477.3.e. C'est du code moteur qui s'est trompé, jamais
            // un joueur qui a mal cliqué — d'où la `LogicException`, comme `EffectStep` `#coherence`.
            throw new \LogicException(sprintf(
                'Rule 477.3.c: an active effect carries a magnitude, never a sign, and %d is negative.',
                $amount,
            ));
        }
    }

    /** Le montant tel qu'il s'ajoute à la Might — dérivé de l'opération, jamais stocké. */
    public function signedAmount(): int
    {
        return $this->operation->applyTo($this->amount);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'source' => $this->sourceInstanceId,
            'target' => $this->targetInstanceId,
            'layer' => $this->layer->value,
            'operation' => $this->operation->value,
            'amount' => $this->amount,
            'duration' => $this->duration->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['source']) ? (string) $data['source'] : null,
            (string) ($data['target'] ?? ''),
            EffectLayer::from((string) ($data['layer'] ?? '')),
            ModifierOperation::from((string) ($data['operation'] ?? '')),
            (int) ($data['amount'] ?? 0),
            EffectDuration::from((string) ($data['duration'] ?? '')),
        );
    }
}

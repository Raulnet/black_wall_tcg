<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

/**
 * Un item de la Chain (règles 328-329) — **plus qu'une carte, et c'est pour ça qu'il existe**.
 *
 * `Boardgame` portait une `Zone` de `CardInstance` nommée `chain`, ce qui suffit à répondre « quel
 * carton est posé là » et à rien d'autre. Or la FEPR (337-340) pose trois questions qu'une carte
 * ne sait pas :
 *
 * | Question | Champ | Règle |
 * |---|---|---|
 * | qui doit finir de le jouer, et qui gagne Priority ensuite | `controllerIndex` | 337.1, 337.4, 340.4 |
 * | reste-t-il quelque chose à finaliser | `status` | 329.2, 336, 337.3 |
 * | est-ce une carte ou une capacité | `kind` | 328, 400 |
 *
 * Une capacité activée le montre à elle seule : elle est un item de plein droit (400) et **aucune
 * carte ne quitte sa zone** pour elle. Une Zone de cartes ne peut pas la représenter du tout.
 *
 * <a id="zone"></a>
 * **L'item n'est pas la carte, et les deux coexistent.** La 328 fait de la Chain une *Non-Board
 * Zone* : le carton d'un sort y est physiquement posé pendant qu'il est joué. `Chain` porte donc
 * les deux — cette liste d'items **et** la `Zone` où les cartes attendent — reliées par
 * `instanceId`. Pour une capacité, cet identifiant désigne la **source** (la carte qui la porte),
 * qui elle ne bouge pas.
 *
 * <a id="choices"></a>
 * **`choices` n'est pas ici, et c'est délibéré.** La spec de la tranche le pose en task-03 : les
 * choix d'un item (location, modes, cibles, coûts optionnels) sont produits par les étapes du
 * Process of Play (349), que cette tranche n'écrit pas. Un champ que rien ne remplit est une
 * promesse vide — la règle que `RefusalCode` et `AwaitingKind::producers()` appliquent déjà.
 */
final class ChainItem implements \JsonSerializable
{
    /**
     * @param string $instanceId la carte jouée, ou la **source** de la capacité activée — voir le docblock `#zone`
     * @param int $controllerIndex 337.1 : c'est lui qui doit finir de jouer l'item, et 337.4/340.4 lui rendent Priority
     */
    public function __construct(
        public readonly string $instanceId,
        public readonly int $controllerIndex,
        public readonly ChainItemKind $kind,
        private ChainItemStatus $status = ChainItemStatus::Pending,
    ) {
    }

    public function status(): ChainItemStatus
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === ChainItemStatus::Pending;
    }

    /**
     * 329.3 — l'item a fini les étapes de son jeu et devient un Finalized Chain Item.
     *
     * **Un second appel est refusé plutôt qu'ignoré**, pour la raison qui fait refuser un second
     * Mulligan (`Boardgame::markMulliganed()`) : la 337.1 fait finaliser *le plus ancien item
     * Pending*, donc un appelant qui finalise deux fois le même a perdu le fil de la Chain, et
     * l'ignorer en silence laisserait la FEPR tourner sur un item déjà traité.
     */
    public function finalize(): void
    {
        if ($this->status === ChainItemStatus::Finalized) {
            throw new \LogicException(sprintf(
                'Chain item "%s" is already finalized (rule 329.3).',
                $this->instanceId,
            ));
        }

        $this->status = ChainItemStatus::Finalized;
    }

    /**
     * @return array{instanceId: string, controllerIndex: int, kind: string, status: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'controllerIndex' => $this->controllerIndex,
            'kind' => $this->kind->value,
            'status' => $this->status->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            instanceId: (string) $data['instanceId'],
            controllerIndex: (int) $data['controllerIndex'],
            kind: ChainItemKind::from($data['kind']),
            status: ChainItemStatus::from($data['status']),
        );
    }
}

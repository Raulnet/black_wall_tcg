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
 * **`choices` est arrivé avec la task-03, quand le Process of Play a eu de quoi le remplir.** La
 * 355 fait faire les choix d'un item à l'étape 2 de son jeu — Location d'une unité (355.2), modes
 * (355.3), cibles (355.5), coûts additionnels optionnels (355.1.a) — et la 355.15 interdit d'en
 * changer ensuite. Un seul y figure aujourd'hui, `location`, parce qu'un seul a un producteur :
 * les autres supposent des cartes que cette tranche ne joue pas.
 *
 * **C'est un tableau opaque et non des champs nommés**, et c'est le même contrat que
 * `GameSession::$mode` ou `DeckCard::$section` : les clefs sont un vocabulaire du Process of Play,
 * hétérogène par nature (une Location est une zone, un mode est un rang, une cible est une
 * instance). Les nommer un par un ferait grossir cette classe d'un champ nullable par forme de
 * carte du corpus.
 */
final class ChainItem implements \JsonSerializable
{
    /**
     * @param string $instanceId la carte jouée, ou la **source** de la capacité activée — voir le docblock `#zone`
     * @param int $controllerIndex 337.1 : c'est lui qui doit finir de jouer l'item, et 337.4/340.4 lui rendent Priority
     * @param array<string, mixed> $choices 355 — les choix faits à l'étape 2, immuables ensuite (355.15)
     */
    public function __construct(
        public readonly string $instanceId,
        public readonly int $controllerIndex,
        public readonly ChainItemKind $kind,
        private ChainItemStatus $status = ChainItemStatus::Pending,
        private array $choices = [],
    ) {
    }

    /**
     * 355 — les choix faits en jouant cet item.
     *
     * @return array<string, mixed>
     */
    public function choices(): array
    {
        return $this->choices;
    }

    public function choice(string $key): mixed
    {
        return $this->choices[$key] ?? null;
    }

    /**
     * 355.15 — « *These choices cannot be changed after this step* ».
     *
     * Un choix déjà posé est donc refusé plutôt qu'écrasé : le seul appelant légitime est l'étape 2
     * du Process of Play, une fois par item et par clef, et un second passage est du code moteur qui
     * a perdu le fil — pas une action de joueur, d'où la `LogicException`.
     */
    public function choose(string $key, mixed $value): void
    {
        if (array_key_exists($key, $this->choices)) {
            throw new \LogicException(sprintf(
                'Rule 355.15: choice "%s" of chain item "%s" cannot be changed once made.',
                $key,
                $this->instanceId,
            ));
        }

        $this->choices[$key] = $value;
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
     * @return array{instanceId: string, controllerIndex: int, kind: string, status: string, choices: array<string, mixed>}
     */
    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'controllerIndex' => $this->controllerIndex,
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            // Un objet et non une liste : les clefs sont celles de la 355, et un item qui n'a fait
            // aucun choix en porte zéro plutôt qu'un tableau de nulls.
            'choices' => $this->choices,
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
            // Absent d'un état 1.7, et vide en est la lecture exacte : aucun item n'y a jamais été
            // posé, la Chain n'ayant pas eu de producteur avant cette tranche.
            choices: is_array($data['choices'] ?? null) ? $data['choices'] : [],
        );
    }
}

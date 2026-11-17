<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * One modification of a value (`ModifiedValue`), and the effect it comes from — what an effect in progress carries and
 * what a permanent effect gives at each read (`Effect/PermanentEffects`).
 *
 * <a id="de-combien"></a>
 * **By how much**: exactly one of the two —
 * - `amount`, a number fixed when the effect resolved: SIGNED for `power` / `cost` (−2000), the value set for
 *   `base_power` / `base_cost`;
 * - `count`, the identifier of a `Count` node of the source card's artefact (`t1.i0.count`, « +1000 for every 4 cards
 *   in your trash »): never frozen, it is recomputed AT EACH READ by `Effect/CountedValues`, which returns the signed
 *   value the modification gives now (the executor of fiche 3.2 fills that port).
 *
 * **From where**: the identity of the card whose effect it is (`sourceCard`, never a card number) and the identifier
 * of that effect in its artefact (`sourceEffect`, `t0.i1`).
 */
#[Draft]
final readonly class Modification
{
    public function __construct(
        public ModifiedValue $modifies,
        public string $sourceCard,
        public string $sourceEffect,
        public ?int $amount = null,
        public ?string $count = null,
    ) {
        if ((null === $amount) === (null === $count)) {
            throw new \InvalidArgumentException('A modification has an amount or a Count, exactly one of the two.');
        }
        if ('' === $sourceEffect || '' === $count) {
            throw new \InvalidArgumentException('A modification names the effect and the Count it comes from.');
        }
        Identities::check([$sourceCard], 'The source of a modification');
        if (!str_contains($sourceCard, '-c')) {
            throw new \InvalidArgumentException(sprintf('The source %s of a modification is not a card.', $sourceCard));
        }
    }

    /** @return array<string, mixed> `amount` or `count`, the one present */
    public function toArray(): array
    {
        $data = ['source' => ['card' => $this->sourceCard, 'effect' => $this->sourceEffect],
            'modifies' => $this->modifies->value];

        return $data + (null === $this->count ? ['amount' => $this->amount] : ['count' => $this->count]);
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $source = ArrayReader::array($data, 'source');
        if (array_key_exists('amount', $data) === array_key_exists('count', $data)) {
            throw new \InvalidArgumentException('State key "amount" or "count" is written, exactly one of the two.');
        }

        return new self(
            ModifiedValue::from(ArrayReader::string($data, 'modifies')),
            ArrayReader::string($source, 'card'),
            ArrayReader::string($source, 'effect'),
            array_key_exists('amount', $data) ? ArrayReader::int($data, 'amount') : null,
            array_key_exists('count', $data) ? ArrayReader::string($data, 'count') : null,
        );
    }
}

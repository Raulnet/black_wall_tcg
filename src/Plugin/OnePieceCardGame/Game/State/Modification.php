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
 * <a id="mot-clef-accorde"></a>
 * **A keyword granted** (`keyword`, 10.1 — « gains [Rush] during this turn ») has neither: what it gives is the
 * keyword itself, the identifier of the compiler's dictionary (`rush`, `blocker`…), read by `Effect/CurrentKeywords`
 * exactly as a keyword the card carries. It is an effect in progress like the others — the same durations, the same
 * end when its card leaves its area (3.1.6) —, so it is this class and not a neighbouring form.
 *
 * **A window negated, a verb forbidden** (`negate`, `cannot`, fiche 3.6.5) carry their name the same way — the window
 * (`on_play`, written `window`) or the verb (`attack`, written `verb`) in place of the keyword; an instruction
 * deferred (`deferred`, fiche 3.6.15) its window (`at_end_of_turn`, written `window`), its source the instruction.
 *
 * **From where**: the identity of the card whose effect it is (`sourceCard`, never a card number) and the identifier
 * of that effect in its artefact (`sourceEffect`, `t0.i1`).
 */
#[Draft]
final readonly class Modification
{
    /** What carries a NAME and no amount (`key()`: its state key). */
    private const array NAMED = [ModifiedValue::Keyword, ModifiedValue::Negate, ModifiedValue::Cannot,
        ModifiedValue::Deferred, ModifiedValue::Can];

    public function __construct(
        public ModifiedValue $modifies,
        public string $sourceCard,
        public string $sourceEffect,
        public ?int $amount = null,
        public ?string $count = null,
        public ?string $keyword = null,
    ) {
        $granted = in_array($modifies, self::NAMED, true);
        if ($granted && ('' === (string) $keyword || null !== $amount || null !== $count)) {
            throw new \InvalidArgumentException('A keyword, a window negated, a verb forbidden is named alone.');
        }
        if (!$granted && (null !== $keyword || (null === $amount) === (null === $count))) {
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

    /** @return array<string, mixed> `amount`, `count` or `keyword`, the one present */
    public function toArray(): array
    {
        $data = ['source' => ['card' => $this->sourceCard, 'effect' => $this->sourceEffect],
            'modifies' => $this->modifies->value];
        if (null !== $this->keyword) {
            return $data + [self::key($this->modifies) => $this->keyword];
        }

        return $data + (null === $this->count ? ['amount' => $this->amount] : ['count' => $this->count]);
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $source = ArrayReader::array($data, 'source');
        $modifies = ModifiedValue::from(ArrayReader::string($data, 'modifies'));
        if (in_array($modifies, self::NAMED, true)) {
            return new self(
                $modifies,
                ArrayReader::string($source, 'card'),
                ArrayReader::string($source, 'effect'),
                keyword: ArrayReader::string($data, self::key($modifies)),
            );
        }
        if (array_key_exists('amount', $data) === array_key_exists('count', $data)) {
            throw new \InvalidArgumentException('State key "amount" or "count" is written, exactly one of the two.');
        }

        return new self(
            $modifies,
            ArrayReader::string($source, 'card'),
            ArrayReader::string($source, 'effect'),
            array_key_exists('amount', $data) ? ArrayReader::int($data, 'amount') : null,
            array_key_exists('count', $data) ? ArrayReader::string($data, 'count') : null,
        );
    }

    /** The state key of the name: the keyword granted, the window negated, the verb forbidden. */
    private static function key(ModifiedValue $modifies): string
    {
        return match ($modifies) {
            ModifiedValue::Negate, ModifiedValue::Deferred => 'window',
            ModifiedValue::Cannot => 'verb',
            default => 'keyword',
        };
    }
}

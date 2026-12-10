<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

/**
 * What an effect request is about — cyberpunk E8/1.8, carried by its `Offer` (`Offer::$ask`) so that a screen says
 * which effect of which card asks, and so that an answer is written back at the right place.
 *
 * - `effect` — the rank of the effect resolving (`EffectInstance::$id`);
 * - `source`, `card`, `line` — the identity of its source (10.1, as last known), its corpus card, its line;
 * - `at` — the place asked, written as the CardAst's `antecedent.at`: `effects.0.modality` (apply or not),
 *   `effects.0.target` (the pieces of that role), `effects.0` (an option of a choice), `effects.0.amount` (a number);
 * - `text` — the printed text of the instruction asked about, the card's own words;
 * - `rule` — the rule that gives THIS choice (2.1.1, 2.7, 10.26, 10.31.2…), narrower than the request's;
 * - `min`, `max` — how many pieces or which numbers the answer may name, `null` where it does not apply.
 *
 * <a id="ce-que-laisse-une-reponse"></a>
 * **What an accepted answer leaves** (the executor writes it, E8/2.12): one `Binding` in `effects.resolving.done` at
 * `at` — the pieces chosen, the option, the number —, and for `apply_effect` an empty binding at `….modality`, which
 * says the « may » was taken; `decline_effect` and `choose_no_target` write none (`if_you_do` reads that absence).
 */
final readonly class EffectAsk
{
    public function __construct(
        public int $effect,
        public string $source,
        public string $card,
        public int $line,
        public string $at,
        public string $text,
        public string $rule,
        public ?int $min = null,
        public ?int $max = null,
    ) {
    }

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return [
            'effect' => $this->effect,
            'source' => $this->source,
            'card' => $this->card,
            'line' => $this->line,
            'at' => $this->at,
            'text' => $this->text,
            'rule' => $this->rule,
            'min' => $this->min,
            'max' => $this->max,
        ];
    }
}

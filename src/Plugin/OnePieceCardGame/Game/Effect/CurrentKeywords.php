<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 10.1 — THE ONE READING of « does this card have this effect keyword now? », which the battle asks (the stance of
 * `Battle/CurrentPower` for the power): recomputed at each read, never stored.
 *
 * <a id="porte-ou-accorde"></a>
 * A card has a keyword in two ways, read the same:
 * - **carried** — an effect of its text the compiler wrote as the keyword alone (`effectKeywords`, `[Blocker]`, its
 *   long form included): a PERMANENT effect (8.1.3.3, the category the compiler gives a lone keyword), read in full
 *   (`resolved`), with no condition and no instruction, valid while its card is in its Leader or Character area —
 *   permanent effects are valid on the field (8.1.3.3.3 makes « selon les règles » the exception) — and while each of
 *   its restrictions holds: `[Votre tour]` (10.2.11.1), `[Tour adverse]` (10.2.12.1), `[DON!! xX]` — X DON!! or more
 *   given to the card (10.2.9.1) — read by `Cost/Restrictions`, the one reading of the conditions of an effect. A
 *   restriction it does not read keeps the keyword off, never on: none of the decks carries one;
 * - **granted** — an effect in progress whose modification is the keyword (`ModifiedValue::Keyword`, « gains [Rush]
 *   during this turn »), with its duration and its end when the card leaves its area (3.1.6), like any other; or a
 *   permanent effect that grants it while its condition holds (« If …, this Character gains [Blocker] »), read by the
 *   port `PermanentEffects` like the power and the cost.
 *
 * <a id="ce-qui-n-est-pas-lu"></a>
 * **Not read here**: an invalidation in play that would negate a keyword (8.2.1.1).
 */
#[Draft]
final readonly class CurrentKeywords
{
    private const string PERMANENT = 'permanent';

    public function __construct(
        private CompiledTexts $texts,
        private PermanentEffects $permanents = new NoPermanentEffects(),
    ) {
    }

    /** Whether `$card`, which belongs to `$seat`, has `$keyword` now. */
    public function has(GameState $state, int $seat, CardInstance $card, EffectKeyword $keyword): bool
    {
        foreach ([...$state->effects->on($card->id), ...$this->permanents->on($state, $card)] as $modification) {
            if (ModifiedValue::Keyword === $modification->modifies && $keyword->value === $modification->keyword) {
                return true;
            }
        }
        $side = $state->seat($seat);
        $field = [...$side->zone(ZoneKind::Leader)->ids(), ...$side->zone(ZoneKind::Character)->ids()];
        if (!in_array($card->id, $field, true)) {
            return false;
        }
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            if ($this->carries($effect, $keyword) && $this->valid($state, $seat, $card, $effect->node)) {
                return true;
            }
        }

        return false;
    }

    private function carries(CompiledEffect $effect, EffectKeyword $keyword): bool
    {
        $node = $effect->node;
        if (CompiledEffect::TEXT !== $effect->section || self::PERMANENT !== $node->string('category')
            || null !== $node->firstUnread() || null !== $node->node('condition') || [] !== $effect->instructions()) {
            return false;
        }
        foreach ($node->nodes('effectKeywords') as $printed) {
            if ($keyword->value === $printed->string('keyword')) {
                return true;
            }
        }

        return false;
    }

    /** The conditions of the effect, by THE one reading of them (`Cost/Restrictions`). */
    private function valid(GameState $state, int $seat, CardInstance $card, Node $effect): bool
    {
        return null === Restrictions::failed($state, $seat, $card->id, $effect);
    }
}

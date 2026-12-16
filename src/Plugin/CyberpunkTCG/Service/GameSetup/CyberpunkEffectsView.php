<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectQueue;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `projection.effects` — what the effects panel paints and the state does not order — cyberpunk E8/4.8, séquences
 * B8 (« file visible ; un effet à la fois ») and B12 (the window of the cards searched).
 *
 * <a id="forme"></a>
 * - `queue` — the pending effects in [the order the queue serves them](../../Game/Effect/EffectQueue.php#l-ordre-de-la-file),
 *   each `{effect, seat, source, card, line, text}`: `seat` its controller, `source` the identity of its source or its
 *   name by place when the seat does not see it, `card` its corpus card, `null` then, `text` the printed text of its
 *   line, the English of the CardAst — `null` with `card`, or when the card has no such line (E9/5.26); and, read by a
 *   projection, `name`, what the seat reads for its source ([the names](CyberpunkDesignationNames.php#les-noms), E9/5.42);
 * - `resolving` — the effect resolving, the same shape plus `next`, the place of its next instruction; `null` when none;
 * - `suspended` — the effect a replacement stopped (10.24, E8/2.21), the same shape; `null` when none;
 * - `replaced` — the replacements an action meets before it happens (10.24 → 10.29, `effects.replaced` in their
 *   order: `r{i}` of `order_replacements` designates the i-th), each `{card, printed, line, text, verb, cards, dice,
 *   applied}`: the piece whose line replaces, its corpus card and the printed text of that line (E9/5.39) — `printed`
 *   and `text` `null` when the seat does not see the piece —, and the mark as the state keeps it, the action it
 *   replaces (`verb`, `cards` named as the seat sees them, `dice`) and `applied`; `name`, what the seat reads for
 *   the piece (E9/5.42);
 * - `sights` — the cards the effect resolving shows the seat beyond what their area says ([`Sights`](../../Game/Effect/Sights.php#qui-voit)):
 *   a card searched or looked at to its controller, a card revealed to both, each `{card, printed, owner, zone, seats}`
 *   — the window of B12; without a seat, every one.
 *
 * Derived from the state on every read, never stored. The effects with a duration, the delayed triggers and the marks
 * stay in `state.effects`, masked there ([the floor](CyberpunkEffectsMask.php#effets)); the open request's options,
 * in their served order, are `legalActions`, and what it is about `awaiting.effect`.
 */
final class CyberpunkEffectsView
{
    /** @return array<string, mixed> */
    public static function of(
        GameState $state,
        ?int $viewer,
        Abilities $abilities,
        ?CyberpunkDesignationNames $names = null,
    ): array {
        $sights = Sights::of($state, $abilities);
        $hidden = null === $viewer ? null : CyberpunkHiddenCards::for($state, $viewer, $sights);
        $effects = $state->effects;

        return [
            'queue' => array_map(
                static fn (EffectInstance $one): array => self::instance($one, $hidden, $abilities, $names),
                EffectQueue::order($state),
            ),
            'resolving' => self::resolution($effects->resolving, $hidden, $abilities, $names),
            'suspended' => self::resolution($effects->suspended, $hidden, $abilities, $names),
            'replaced' => self::replaced($state, $hidden, $abilities, $names),
            'sights' => self::sights($state, $sights, $viewer),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function resolution(
        ?Resolution $resolution,
        ?CyberpunkHiddenCards $hidden,
        Abilities $abilities,
        ?CyberpunkDesignationNames $names,
    ): ?array {
        return null === $resolution
            ? null
            : [...self::instance($resolution->effect, $hidden, $abilities, $names), 'next' => $resolution->next];
    }

    /** @return array<string, mixed> */
    private static function instance(
        EffectInstance $effect,
        ?CyberpunkHiddenCards $hidden,
        Abilities $abilities,
        ?CyberpunkDesignationNames $names,
    ): array {
        $source = $effect->source->id;
        $masked = null !== $hidden && $hidden->hides($source);
        $named = null === $names ? [] : ['name' => $names->name(Designation::effect($effect->id))];

        return [...$named,
            'effect' => $effect->id,
            'seat' => $effect->controller,
            'source' => $masked ? $hidden->name($source) : $source,
            'card' => $masked ? null : $effect->source->card,
            'line' => $effect->line,
            'text' => $masked ? null : self::lineText($abilities, $effect->source->card, $effect->line),
        ];
    }

    /**
     * E9/5.39: the replacements marked, each with the corpus card of its piece and the text of its line.
     *
     * @return list<array<string, mixed>>
     */
    private static function replaced(
        GameState $state,
        ?CyberpunkHiddenCards $hidden,
        Abilities $abilities,
        ?CyberpunkDesignationNames $names,
    ): array {
        $served = [];
        foreach ($state->effects->replaced as $mark) {
            $printed = null !== $hidden && $hidden->hides($mark->card) ? null : self::printed($state, $mark->card);
            $served[] = [
                'card' => null === $hidden ? $mark->card : $hidden->name($mark->card),
                ...(null === $names ? [] : ['name' => $names->card($mark->card)]),
                'printed' => $printed,
                'line' => $mark->line,
                'text' => null === $printed ? null : self::lineText($abilities, $printed, $mark->line),
                'verb' => $mark->verb,
                'cards' => null === $hidden ? $mark->cards : array_map($hidden->name(...), $mark->cards),
                'dice' => array_map(static fn (DieIdentity $die): array => $die->toArray(), $mark->dice),
                'applied' => $mark->applied,
            ];
        }

        return $served;
    }

    /** The corpus card of the instance `$id`, wherever it lies; `null` when it is in no zone. */
    private static function printed(GameState $state, string $id): ?string
    {
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if ($card->id === $id) {
                        return $card->card;
                    }
                }
            }
        }

        return null;
    }

    /** The printed text of the line `$index` of `$card`, read from its CardAst; `null` when it has none. */
    private static function lineText(Abilities $abilities, string $card, int $index): ?string
    {
        foreach ($abilities->abilities($card)->lines as $line) {
            if ($line->index === $index) {
                return $line->text;
            }
        }

        return null;
    }

    /**
     * @param array<string, list<int>> $sights
     *
     * @return list<array{card: string, printed: string, owner: int, zone: string, seats: list<int>}>
     */
    private static function sights(GameState $state, array $sights, ?int $viewer): array
    {
        $served = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    $seats = $sights[$card->id] ?? null;
                    if (null !== $seats && (null === $viewer || \in_array($viewer, $seats, true))) {
                        $served[] = [
                            'card' => $card->id,
                            'printed' => $card->card,
                            'owner' => $card->owner,
                            'zone' => $zone->value,
                            'seats' => $seats,
                        ];
                    }
                }
            }
        }

        return $served;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectQueue;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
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
 *   line, the English of the CardAst — `null` with `card`, or when the card has no such line (E9/5.26);
 * - `resolving` — the effect resolving, the same shape plus `next`, the place of its next instruction; `null` when none;
 * - `suspended` — the effect a replacement stopped (10.24, E8/2.21), the same shape; `null` when none;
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
    public static function of(GameState $state, ?int $viewer, Abilities $abilities): array
    {
        $sights = Sights::of($state, $abilities);
        $hidden = null === $viewer ? null : CyberpunkHiddenCards::for($state, $viewer, $sights);
        $effects = $state->effects;

        return [
            'queue' => array_map(
                static fn (EffectInstance $one): array => self::instance($one, $hidden, $abilities),
                EffectQueue::order($state),
            ),
            'resolving' => self::resolution($effects->resolving, $hidden, $abilities),
            'suspended' => self::resolution($effects->suspended, $hidden, $abilities),
            'sights' => self::sights($state, $sights, $viewer),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function resolution(
        ?Resolution $resolution,
        ?CyberpunkHiddenCards $hidden,
        Abilities $abilities,
    ): ?array {
        return null === $resolution
            ? null
            : [...self::instance($resolution->effect, $hidden, $abilities), 'next' => $resolution->next];
    }

    /** @return array{effect: int, seat: int, source: string, card: string|null, line: int, text: string|null} */
    private static function instance(EffectInstance $effect, ?CyberpunkHiddenCards $hidden, Abilities $abilities): array
    {
        $source = $effect->source->id;
        $masked = null !== $hidden && $hidden->hides($source);

        return [
            'effect' => $effect->id,
            'seat' => $effect->controller,
            'source' => $masked ? $hidden->name($source) : $source,
            'card' => $masked ? null : $effect->source->card,
            'line' => $effect->line,
            'text' => $masked ? null : self::lineText($abilities, $effect->source->card, $effect->line),
        ];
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

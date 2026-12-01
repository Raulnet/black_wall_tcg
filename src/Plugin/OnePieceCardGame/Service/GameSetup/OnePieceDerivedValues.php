<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The values a snapshot does not store and a seat is SERVED (ADR 0365, one-piece E5/4.5): the front recomputes nothing.
 *
 * <a id="forme"></a>
 * One entry per visible card of the field and of a hand the seat sees, keyed by its identity:
 * - `power` — the current power (`Battle/CurrentPower`: printed, `effects`, the permanents, the DON!! given during
 *   their owner's turn, 6.5.5.2), for a card that has one (2.6.2): a Leader, a Character;
 * - `cost` — the current cost (`Play/CurrentCost`), for a card that has one (2.7.5): a Character, an Event, a Stage;
 * - `keywords` — the keywords of effect it has now (`Effect/CurrentKeywords`, `EffectKeyword`: carried by its text or
 *   granted), for a Leader and a Character on the field;
 * - `don` — the number of DON!! given to it (6.5.5.1), for a Leader and a Character;
 * - `donX` — [below](#seuil), for a Leader and a Character on the field with an effect `[DON!! xX]`.
 *
 * <a id="seuil"></a>
 * **The threshold `[DON!! xX]`** (8.3.2.3, 10.2.9.1, one-piece E5/4.22.1, ADR 0490 point 1): one entry per effect of
 * the card's compiled text whose conditions carry `don_x`, in the artefact's order — `effect` its identifier, `x` the
 * value printed, `reached` whether `x` DON!! or more are given to the card now (`Cost/Restrictions::donReached()`, the
 * engine's one reading of it). `reached` reads that condition alone: neither the effect's other conditions
 * (`[Your Turn]`, `[Once Per Turn]`) nor its negation (8.2.1.1). The key is absent for a card with no such effect.
 *
 * A key absent says the card has no such value — never 0 standing for « none ». The readers are the engine's own
 * (`Effect/Readers`, the composition every rule of the Draft asks), so what is served is what the rules read.
 */
final readonly class OnePieceDerivedValues
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    public function __construct(private Readers $readers, private CompiledTexts $texts)
    {
    }

    /**
     * @param int|null $viewer the seat whose hand is visible, null: both
     *
     * @return array<string, array<string, mixed>>
     */
    public function of(GameState $state, ?int $viewer): array
    {
        $values = [];
        foreach ($state->seats as $seat) {
            $zones = null === $viewer || $viewer === $seat->seat ? [...self::FIELD, ZoneKind::Hand] : self::FIELD;
            foreach ($zones as $kind) {
                foreach ($seat->zone($kind)->cards as $card) {
                    $values[$card->id] = $this->card($state, $seat, $kind, $card);
                }
            }
        }

        return $values;
    }

    /** @return array<string, mixed> [Above](#forme) */
    private function card(GameState $state, SeatState $seat, ZoneKind $kind, CardInstance $card): array
    {
        $values = [];
        $power = $this->readers->power->of($state, $seat->seat, $card);
        if (null !== $power) {
            $values['power'] = $power;
        }
        if (null !== $this->readers->cost->base($state, $card)) {
            $values['cost'] = $this->readers->cost->of($state, $card);
        }
        if (ZoneKind::Leader === $kind || ZoneKind::Character === $kind) {
            $values['keywords'] = array_values(array_map(
                static fn (EffectKeyword $keyword): string => $keyword->value,
                array_filter(
                    EffectKeyword::cases(),
                    fn (EffectKeyword $one): bool => $this->readers->keywords->has($state, $seat->seat, $card, $one),
                ),
            ));
            $values['don'] = count($seat->donsGivenTo($card->id));
            $thresholds = $this->thresholds($state, $seat->seat, $card);
            if ([] !== $thresholds) {
                $values['donX'] = $thresholds;
            }
        }

        return $values;
    }

    /**
     * [Above](#seuil) — the `[DON!! xX]` of each effect of `$card`, and whether it is reached.
     *
     * @return list<array{effect: string, x: int, reached: bool}>
     */
    private function thresholds(GameState $state, int $seat, CardInstance $card): array
    {
        $thresholds = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            foreach ($effect->node->nodes('restrictions') as $restriction) {
                if ('don_x' === $restriction->string('keyword')) {
                    $x = (int) $restriction->int('value');
                    $reached = Restrictions::donReached($state, $seat, $card->id, $x);
                    $thresholds[] = ['effect' => $effect->id(), 'x' => $x, 'reached' => $reached];
                }
            }
        }

        return $thresholds;
    }
}

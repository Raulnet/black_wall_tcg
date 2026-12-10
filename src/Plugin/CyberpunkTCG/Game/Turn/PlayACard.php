<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Pended;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="jouer-une-carte"></a>
 * The consequence of `play_unit`, `play_gear`, `play_program` and `play_legend` — 8.13, 11.7, cyberpunk E8/2.8, kit
 * B3 and B5: reveal the card (it is face up from then on), pay its cost by [`Pay`](Pay.php#payer), then follow its
 * type (11.7.1). The Main Phase request stays open, the offer read again.
 *
 * - **Unit** (4.6, 4.7, 5.6.4): last of the field, ready, with Lag.
 * - **Gear** (4.10, 11.9.1, 11.9.1.3): last of the area of its holder (the field, or the Legends area for a face-up
 *   Legend), no orientation of its own, `equippedTo` its holder; its power is its holder's from then on (11.9.5,
 *   `Card\CurrentPower`), never stored.
 * - **Program** (4.14, 4.14.2): paid, then on top of the trash (index 0, 5.9.4) — its time « outside of any area »
 *   holds no state, its effect being skipped.
 * - **Legend** (4.5, 5.7.5): paid without itself (`$except`, fiche 1.5), then last of the field, with Lag, in the
 *   orientation it had in the Legends area (4.5.1, FAQ A24 — not « ready » as 5.6.2 prints), its Gears following it
 *   in their order (4.12), still equipped (11.9.1.2: the field is an area they stay equipped in).
 *
 * The offer judged the action first (`Request\Turn\PlayRules`): the card is payable in full and its type, holder and
 * face are legal, so the rewind of 11.7.1.2 never happens through it. What the card would have resolved by entering
 * is [skipped and named](SkippedGenre.php#les-genres) (ADR 0692): its {PLAY}, a Program's text, a Gear's bottom text
 * — but **a Unit's {PLAY} the engine executes** (E8/2.12, 11.24.2): once the Unit is on the field, its line becomes
 * pending ([`Effect\Triggered`](../Effect/Triggered.php#devenir-en-attente)) and the Main Phase request is closed
 * until the effects are resolved (10.11.1), `resume_main_phase` opening it again.
 */
final readonly class PlayACard
{
    public function __construct(
        private Pay $pay,
        private CharacteristicsReader $cards,
        private ?EffectEngine $effects = null,
    ) {
    }

    public function consequence(GameState $state, int $seat, LegalAction $action): Played
    {
        return ActionKind::PlayLegend === $action->kind
            ? $this->legend($state, $seat, $action->designates[0])
            : $this->fromHand($state, $seat, $action);
    }

    private function fromHand(GameState $state, int $seat, LegalAction $action): Played
    {
        $id = $action->designates[0];
        $owner = $state->seat($seat);
        $card = Board::card($owner, ZoneKind::Hand, $id) ?? throw new \LogicException(sprintf(
            '%s is not in the hand of seat %d: the offer of `%s` names a card of the hand.',
            $id,
            $seat,
            $action->kind->value,
        ));
        $printed = $this->cards->characteristics($card->card);
        $hand = array_values(array_filter(
            $owner->cards(ZoneKind::Hand),
            static fn (CardInstance $one): bool => $one->id !== $id,
        ));
        [$owner, $paid] = $this->pay->spend($owner->withCards(ZoneKind::Hand, $hand), (int) $printed->cost);
        $revealed = $card->withFaceUp(true);
        $owner = match ($action->kind) {
            ActionKind::PlayGear => self::equip($owner, $revealed, $action->designates[1] ?? ''),
            ActionKind::PlayProgram => $owner->withCards(
                ZoneKind::Trash,
                [$revealed, ...$owner->cards(ZoneKind::Trash)],
            ),
            default => $owner->withCards(ZoneKind::Field, [
                ...$owner->cards(ZoneKind::Field),
                $revealed->withReadiness(Readiness::Ready)->withLag(true),
            ]),
        };

        $state = $state->withSeat($owner);
        $pended = ActionKind::PlayUnit === $action->kind && $printed->play
            ? $this->effects?->pend($state, 'play', $id)
            : null;
        if (null !== $pended && $pended->count > 0) {
            $state = $pended->state->withRequest(null); // 10.11.1: no game action until the effects are resolved
        }

        return new Played($state, $paid, self::skipped($revealed, $printed, $pended));
    }

    /** 4.10, 11.9.1.3: the Gear last of its holder's area, no orientation, no Lag. */
    private static function equip(SeatState $owner, CardInstance $gear, string $holder): SeatState
    {
        $zone = $owner->zoneOf($holder);
        if (ZoneKind::Field !== $zone && ZoneKind::Legends !== $zone) {
            throw new \LogicException(sprintf('%s is not in the field nor the Legends area (4.10.2).', $holder));
        }

        return $owner->withCards($zone, [
            ...$owner->cards($zone),
            $gear->withReadiness(null)->withEquippedTo($holder),
        ]);
    }

    /** 4.5, 4.5.1, 4.5.2, 4.12: paid without itself, then to the field with its Gears, its orientation kept. */
    private function legend(GameState $state, int $seat, string $id): Played
    {
        $owner = $state->seat($seat);
        $legend = Board::card($owner, ZoneKind::Legends, $id) ?? throw new \LogicException(sprintf(
            '%s is not in the Legends area of seat %d: the offer of `play_legend` names one.',
            $id,
            $seat,
        ));
        $printed = $this->cards->characteristics($legend->card);
        [$owner, $paid] = $this->pay->spend($owner, (int) $printed->cost, $id);
        $moves = static fn (CardInstance $card): bool => $card->id === $id || $card->equippedTo === $id;
        $area = $owner->cards(ZoneKind::Legends);
        $entering = array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $id ? $card->withLag(true) : $card,
            array_values(array_filter($area, $moves)),
        );
        $owner = $owner
            ->withCards(ZoneKind::Legends, array_values(array_filter(
                $area,
                static fn (CardInstance $card): bool => !$moves($card),
            )))
            ->withCards(ZoneKind::Field, [...$owner->cards(ZoneKind::Field), ...$entering]);

        return new Played($state->withSeat($owner), $paid, self::skipped($legend, $printed));
    }

    /**
     * [What entering would have resolved](SkippedGenre.php#les-genres): its {PLAY} (11.24.1), the text of a Program
     * (4.14), the bottom text of a Gear (11.9.4).
     *
     * @return list<SkippedEffect>
     */
    private static function skipped(CardInstance $card, Characteristics $printed, ?Pended $pended = null): array
    {
        $genres = [];
        if ($printed->play && (null === $pended || $pended->left)) {
            $genres[] = SkippedGenre::Play;
        }
        if ($printed->effectText && CardType::Program === $printed->type) {
            $genres[] = SkippedGenre::Program;
        }
        if ($printed->effectText && CardType::Gear === $printed->type) {
            $genres[] = SkippedGenre::Equip;
        }

        return array_map(
            static fn (SkippedGenre $genre): SkippedEffect => new SkippedEffect($card->id, $card->card, $genre),
            $genres,
        );
    }
}

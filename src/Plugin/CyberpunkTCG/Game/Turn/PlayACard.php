<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Seen;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\GoSoloRules;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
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
 * is [skipped and named](SkippedGenre.php#les-genres) (ADR 0692): a Program's text, a Gear's bottom text — and its
 * {PLAY} unless the engine executes it (E8/2.12, E8/2.13, 11.24.2): once a Unit is on the field, a Gear equipped or a
 * Legend on the field, [its {PLAY}](Triggering.php#les-declencheurs) becomes pending and the Main Phase request is
 * closed until the effects are resolved (10.11.1), `resume_main_phase` opening it again. A Program's text is not a
 * {PLAY} (4.14).
 */
final readonly class PlayACard
{
    private Triggering $triggering;

    public function __construct(
        private Pay $pay,
        private CharacteristicsReader $cards,
        private ?EffectEngine $effects = null,
        private ?Abilities $abilities = null,
    ) {
        $this->triggering = new Triggering($cards, $effects);
    }

    public function consequence(GameState $state, int $seat, LegalAction $action): Played
    {
        return match ($action->kind) {
            ActionKind::PlayLegend => $this->legend($state, $seat, $action->designates[0]),
            ActionKind::GoSolo => $this->legend($state, $seat, $action->designates[0], true),
            default => $this->fromHand($state, $seat, $action),
        };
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
        $cost = (int) $printed->cost;
        if (null !== $this->effects) { // a card of the hand: a Unit, a Gear, a Program
            $cost = $this->effects->costs()->of($state, $seat, $card->card, $cost); // E8/2.17, E8/2.20, 11.1.2.1
        }
        [$owner, $paid] = $this->pay->spend($owner->withCards(ZoneKind::Hand, $hand), $cost);

        return $this->enter($state, $owner, $seat, $card, $action->kind, $action->designates[1] ?? '', $paid);
    }

    /**
     * <a id="jouer-par-un-effet"></a>
     * E8/2.23, 11.7.2, 11.7.3: a card an effect plays « for free » — from its player's hand, trash or deck (the top
     * card revealed, Judy Álvarez) —, or paying its cost when the effect does not say « for free » (`$free` false,
     * E8/2.23.5: what the effects on its cost give, a card that cannot be paid for not played, 11.7.1.1), by the same
     * rules as a card played from the hand: revealed, then its type
     * followed, its {PLAY} and « When you play » met (FAQ A142). A Gear needs `$holder`, a friendly Unit of the field or
     * face-up Legend (4.10.2); a card that cannot follow its type's rules — a Gear without a holder, a Legend — is not
     * played (11.7.1.1): `null`, the state untouched.
     */
    public function byEffect(GameState $state, int $seat, string $id, ?string $holder, bool $free = true): ?Played
    {
        $owner = $state->seat($seat);
        $zone = $owner->zoneOf($id);
        if (!\in_array($zone, [ZoneKind::Hand, ZoneKind::Trash, ZoneKind::Deck], true)) {
            return null;
        }
        $card = Board::card($owner, $zone, $id) ?? throw new \LogicException(sprintf('%s is not in its zone.', $id));
        $kind = match ($this->cards->characteristics($card->card)->type) {
            CardType::Unit => ActionKind::PlayUnit,
            CardType::Program => ActionKind::PlayProgram,
            CardType::Gear => null === $holder ? null : ActionKind::PlayGear,
            default => null,
        };
        if (null === $kind) {
            return null;
        }
        $owner = $owner->withCards($zone, array_values(array_filter(
            $owner->cards($zone),
            static fn (CardInstance $one): bool => $one->id !== $id,
        )));
        $paid = [];
        if (!$free) { // E8/2.23.5: « (You still pay its cost.) », 11.7.1
            $cost = (int) $this->cards->characteristics($card->card)->cost;
            $cost = $this->effects?->costs()->of($state, $seat, $card->card, $cost) ?? $cost; // 11.11.2
            if ((new Payment($this->cards))->payable($owner) < $cost) {
                return null; // 11.7.1.1, 11.7.1.2: it cannot be paid for, the attempt is undone
            }
            [$owner, $paid] = $this->pay->spend($owner, $cost);
        }

        return $this->enter($state, $owner, $seat, $card->withLag(false), $kind, (string) $holder, $paid);
    }

    /**
     * The card out of its zone and paid for, revealed and entering by its type (11.7.1).
     *
     * @param list<string> $paid
     */
    private function enter(
        GameState $state,
        SeatState $owner,
        int $seat,
        CardInstance $card,
        ActionKind $kind,
        string $holder,
        array $paid,
    ): Played {
        $id = $card->id;
        $printed = $this->cards->characteristics($card->card);
        $revealed = $card->withFaceUp(true);
        if (null !== $this->effects) { // E8/2.23.4: « your first … each turn », « your next Program »
            $state = Gestures::of($this->cards)?->played($state, $seat, $card->card) ?? $state;
        }
        if (ActionKind::PlayProgram === $kind) {
            $text = $this->effects?->program($state->withSeat($owner), $revealed, $seat);
            if (null !== $text && $text->count > 0) { // 4.14.2: held by its effects until they are resolved
                $skipped = $text->left ? $this->skipped($revealed, $printed) : [];
                $events = $this->events($text->state, $seat, new Seen($id, $card->card, $seat), $paid);

                return new Played($events->state->withRequest(null), $paid, [...$skipped, ...$events->skipped]);
            }
        }
        $owner = match ($kind) {
            ActionKind::PlayGear => self::equip($owner, $revealed, $holder),
            ActionKind::PlayProgram => $owner->withCards(
                ZoneKind::Trash,
                [$revealed, ...$owner->cards(ZoneKind::Trash)],
            ),
            default => $owner->withCards(ZoneKind::Field, [
                ...$owner->cards(ZoneKind::Field),
                $revealed->withReadiness(Readiness::Ready)->withLag(true),
            ]),
        };

        $entered = ActionKind::PlayProgram === $kind ? [] : [$revealed];
        $reached = $this->triggering->reach($state->withSeat($owner), SkippedGenre::Play, $entered);
        $played = $this->triggering->seen($reached->state, $id) ?? new Seen($id, $card->card, $seat, zone: ZoneKind::Field);
        $reached = $reached->then($this->events($reached->state, $seat, $played, $paid));

        return new Played($reached->closed(), $paid, [...$reached->skipped, ...$this->skipped($revealed, $printed)]);
    }

    /**
     * E8/2.18: the card played heard (« When you play a BRAINDANCE Program »), then each Legend spent to pay for it
     * (« When this Unit or Legend is spent », FAQ A192, A310).
     *
     * @param list<string> $paid
     */
    private function events(GameState $state, int $seat, Seen $played, array $paid): Reached
    {
        $reached = (new Reached($state, 0, []))
            ->then($this->triggering->heard($state, new Occurrence('play', $seat, target: $played)));

        return $reached->then($this->triggering->spent($reached->state, $paid));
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

    /**
     * 4.5, 4.5.1, 4.5.2, 4.12: paid without itself, then to the field with its Gears, its orientation kept.
     *
     * <a id="go-solo"></a>
     * **{Go Solo}** (`$solo`, E8/2.22, 11.29.1, kit B13): its cost plus what its Rival's lines add, the Legend itself
     * among the payers (FAQ A10); it enters the field **ready** (FAQ A9) and with Lag like any card entering the field
     * (FAQ A12: no `{Spend}` that turn), and « can attack this turn »: an entry of `effects.lasting` naming it, its
     * node the keyword of its own line (`keywords.N`, contract 1.10), read by `Persistents::soloed()` and ended with
     * the turn. Its {PLAY} triggers (FAQ A28). « If it leaves the field, remove it from the game » is 4.4.1 for every
     * Legend ([`Moves`](../Effect/Handler/Moves.php#le-retrait-du-jeu), `Defeat`).
     */
    private function legend(GameState $state, int $seat, string $id, bool $solo = false): Played
    {
        $owner = $state->seat($seat);
        $legend = Board::card($owner, ZoneKind::Legends, $id) ?? throw new \LogicException(sprintf(
            '%s is not in the Legends area of seat %d: the offer of `play_legend` names one.',
            $id,
            $seat,
        ));
        $printed = $this->cards->characteristics($legend->card);
        $persistents = $solo && null !== $this->abilities ? new Persistents($this->abilities, $this->cards) : null;
        [$owner, $paid] = null === $persistents
            ? $this->pay->spend($owner, (int) $printed->cost, $id)
            : $this->pay->spend($owner, GoSoloRules::cost($persistents, $state, $seat, (int) $printed->cost, $id));
        $moves = static fn (CardInstance $card): bool => $card->id === $id || $card->equippedTo === $id;
        $area = $owner->cards(ZoneKind::Legends);
        $entering = array_map(
            static fn (CardInstance $card): CardInstance => $card->id !== $id ? $card : ($solo
                ? $card->withLag(true)->withReadiness(Readiness::Ready)
                : $card->withLag(true)),
            array_values(array_filter($area, $moves)),
        );
        $owner = $owner
            ->withCards(ZoneKind::Legends, array_values(array_filter(
                $area,
                static fn (CardInstance $card): bool => !$moves($card),
            )))
            ->withCards(ZoneKind::Field, [...$owner->cards(ZoneKind::Field), ...$entering]);

        $entered = $state->withSeat($owner);
        if ($solo) {
            $entered = $this->soloed($entered, $seat, $legend);
        }
        $reached = $this->triggering->reach($entered, SkippedGenre::Play, [$legend]);
        $played = $this->triggering->seen($reached->state, $id);
        $reached = null === $played ? $reached : $reached->then($this->events($reached->state, $seat, $played, $paid));

        return new Played($reached->closed(), $paid, $reached->skipped);
    }

    /** {Go Solo}'s « It can attack this turn » (11.29.1): an effect lasting this turn, at its own keyword line. */
    private function soloed(GameState $state, int $seat, CardInstance $legend): GameState
    {
        foreach (null === $this->abilities ? [] : $this->abilities->abilities($legend->card)->lines as $line) {
            $at = array_search('go_solo', $line->keywords, true);
            if (LineGenre::Keyword !== $line->genre || false === $at) {
                continue;
            }
            $source = new EffectSource($legend->id, $legend->card, $legend->owner, $seat, ZoneKind::Field, true);
            $lasting = new LastingEffect(
                $source,
                $seat,
                $line->index,
                'keywords.' . $at,
                [$legend->id],
                null,
                EffectDuration::ThisTurn,
                null,
                $state->turn,
            );

            return $state->withEffects($state->effects->withLasting([...$state->effects->lasting, $lasting]));
        }

        throw new \LogicException(sprintf('%s has no {Go Solo}: the offer refuses it (11.29).', $legend->card));
    }

    /**
     * [What entering would have resolved](SkippedGenre.php#les-genres) besides its {PLAY}: the text of a Program
     * (4.14), the bottom text of a Gear (11.9.4) — a card with a line of ability (`Characteristics::$effectText`).
     *
     * <a id="le-texte-d-un-gear"></a>
     * **A Gear's bottom text is inherited, not resolved** (11.9.4, E8/2.20, the doubt 12 of the 5.2): with the
     * CardAst, its triggered lines are heard at their own event and its persistent lines apply while it is equipped
     * (`Effect\Persistent\Persistents`), so equipping skips only an inherited persistent line the engine does not
     * execute — it should apply from now on. Without the CardAst (the palier B) every Gear with a text is counted.
     *
     * @return list<SkippedEffect>
     */
    private function skipped(CardInstance $card, Characteristics $printed): array
    {
        $genres = [];
        if ($printed->effectText && CardType::Program === $printed->type) {
            $genres[] = SkippedGenre::Program;
        }
        $persistents = null === $this->effects ? null : Persistents::of($this->cards);
        $inherited = $persistents?->inheritsUnexecuted($card->card) ?? true;
        if ($printed->effectText && CardType::Gear === $printed->type && $inherited) {
            $genres[] = SkippedGenre::Equip;
        }

        return array_map(
            static fn (SkippedGenre $genre): SkippedEffect => new SkippedEffect($card->id, $card->card, $genre),
            $genres,
        );
    }
}

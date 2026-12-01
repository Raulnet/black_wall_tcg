<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Draws;
use App\Plugin\OnePieceCardGame\Game\Move\Draw;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\SeededDraws;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The verbs, APPLIED — what each instruction of a form `VerbForms` accepts chooses from (`pick()`) and does
 * (`apply()`), on the seat of the effect (8.4.4.3: with no actor, the player of the effect) — or, `Actor`, on the seat
 * of the opponent who performs it. The instructions that act
 * on a card of the field (`FieldVerbForms::VERBS`, the predicate `gains`) designate through `FieldTargets` and apply
 * through `FieldVerbs`; a search in the deck (`SearchForms`) through `Search`; `activate` through `EffectActivation`;
 * `play` through `PlayByEffect`;
 * an invalidation (`negate`, `Negations`) and a prohibition (`cannot attack`, `Prohibitions`; `cannot activate
 * [Blocker]`, `BlockProhibitions`) an effect PRODUCES become effects in progress; the three below are this class'.
 *
 * <a id="les-verbes"></a>
 * - **`draw`** (4.5.1, 4.5.3) — the top cards of the deck to the hand, hidden, no choice. 1.3.2: from a deck shorter
 *   than X, the cards it holds; the empty deck is the defeat the rule processing reads at the next step (9.2.1.2).
 * - **`trash`** from the hand (10.2.14.1) — the player chooses the cards of their hand; each goes on top of the trash
 *   (3.5.2), in the order of their selection (3.1.7, ADR 0302): every order of each choice is an option
 *   (`Pick::inSelectionOrder()`), the last one selected on top.
 * - **`trash`** from the top of the deck (3.2.3, `VerbForms#defausser-du-deck`) — the top cards, by number only, one at
 *   a time on top of the trash.
 * - **`trash`** from the top of a Life (3.10.2, `LifeVerbForms#defausser-de-la-vie`) — the top cards of the player's or
 *   the opponent's Life, by number only, on top of its owner's trash; no damage, no `[Déclenchement]` (10.1.5.1).
 * - **`trash`** from the opponent's hand (`VerbForms#de-la-main-adverse`) — the player of the effect chooses the cards,
 *   face down (FAQ `qa_op03`, `qa_op17`), each on top of the opponent's trash in the order of the selection.
 * - **`add`** of a card of the hand or the trash to the top of the Life (`LifeVerbForms#poser-en-vie`) — chosen, filtered,
 *   placed on top (ADR 0298), face down or, printed « face-up », face up (3.10.2.1).
 * - **`add`** from the top of the deck — the top cards, by number only (the deck is secret): to the TOP of the Life,
 *   face down (3.10.2), or to the hand. Moving a card from a secret zone to another reveals it (11.2.1): the state does
 *   not model a reveal, the projection of E6 will.
 * - **`add`** from the top of the player's own Life to their hand (`LifeVerbForms#sa-vie`) — by number, or the top or the
 *   bottom one to choose from; no damage, so no `[Déclenchement]` (10.1.5.1).
 * - **`add`** from the top of the opponent's Life to its owner's hand (3.10.2: the top card) — by number only, the
 *   Life being secret; no damage, so no `[Déclenchement]` (10.1.5.1).
 * - **`add`** from the trash to the hand (3.5.2) — the trash is an open zone: the player chooses among the cards the
 *   selector designates there (`CardFilters::candidates()`), each to the hand in the order chosen.
 * - **`add`** of the card itself to the hand (`ThisCardToHand#cette-carte`) — from no zone (a `[Trigger]`) or the
 *   trash (an `[On K.O.]`), where it is.
 * - **`add`** of DON!! — the first DON!! of the DON!! deck in identity order (3.9.2), to the cost area, rested when the
 *   artefact says so, active otherwise — « as active » or no state (3.9.3).
 * - **`shuffle`** (3.2.4, `Shuffles#melanger`) — the player's deck in a new order, drawn on the game's generator.
 * - **`give_don`** (6.5.5.1, 4.4.2) — DON!! of the cost area in the state its selector names, given to the card its
 *   `recipient` designates: two designations, `GiveDonByEffect`'s.
 *
 * 1.3.2 holds everywhere: what cannot be done is not done, and the rest is done as far as possible.
 */
#[Draft]
final readonly class Verbs
{
    public function __construct(
        private FieldTargets $field,
        private CardFilters $filters,
        private Search $search,
        private EffectActivation $activation,
        private KnockOut $knockOut,
        private GiveDonByEffect $giveDon,
        private PlayByEffect $play,
        private DonReturns $returns,
        private Draws $draws = new SeededDraws(),
    ) {
    }

    /**
     * 8.4.4 — the id of the selector the instruction still has to designate in the resolution in progress, or null:
     * its target, then the recipient of a `give_don` (`GiveDonByEffect::asked()`).
     */
    public static function asked(GameState $state, ResolvingEffect $current, Node $instruction): ?string
    {
        if (GiveDonByEffect::VERB === $instruction->string('verb')) {
            return GiveDonByEffect::asked($current, $instruction);
        }
        if (Negations::VERB === $instruction->string('verb') && !Negations::ofCard($instruction)) {
            return null; // the effects of a window of a player: nothing to choose (8.2.1.1)
        }
        if (BlockProhibitions::handles($instruction) && null === BlockProhibitions::designating($instruction)) {
            return null; // BlockProhibitions#les-formes: the player, no card to designate
        }
        if (PlayerProhibitions::handles($instruction)) {
            return null; // PlayerProhibitions#les-formes: the player of the effect, no card to designate
        }
        $target = self::selector($instruction);

        return isset($current->designated[$target])
            ? OwnersOrder::asked($state, $current, $instruction) // OwnersOrder: each owner orders theirs
            : $target;
    }

    /**
     * The id of the selector whose designation the resolution keeps for `$instruction`: its target, the actor of a
     * prohibition, the card whose effect a `negate` invalidates (`Negations::ofCard()`, the target's `of`).
     */
    public static function selector(Node $instruction): string
    {
        if (BlockProhibitions::handles($instruction)) {
            return (string) BlockProhibitions::designating($instruction)?->id();
        }
        $field = Prohibitions::handles($instruction) ? Prohibitions::designating($instruction) : 'target';
        $target = $instruction->node($field);

        return (string) (Negations::ofCard($instruction) ? $target?->node('of') : $target)?->id();
    }

    /**
     * 8.4.4 — the resolution once `$asked` (`asked()`) is answered by `$ids`: designated, or one step further in a
     * designation under a sum (`FieldTargets#somme`).
     *
     * @param list<string> $ids
     */
    public static function designating(
        GameState $state,
        ResolvingEffect $current,
        Node $instruction,
        string $asked,
        array $ids,
    ): ResolvingEffect {
        $target = $instruction->node('target');
        if (null !== OwnersOrder::seat($asked)) { // OwnersOrder#rangees-par-leur-proprietaire
            return OwnersOrder::designating($state, $current, $instruction, $asked, $ids);
        }

        return null === $target || !VerbForms::onField($instruction)
            ? $current->designating($asked, $ids)
            : FieldTargets::designating($current, $target, $asked, $ids);
    }

    public function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $ruled = $this->ruledPick($state, $current, $instruction);
        if (null !== $ruled) {
            return $ruled;
        }
        $order = OwnersOrder::asked($state, $current, $instruction);
        if (null !== $order) { // OwnersOrder#rangees-par-leur-proprietaire: the owner orders theirs
            return OwnersOrder::pick($state, $current, $instruction, $order);
        }
        if (Actor::opponent($instruction)) { // Actor#l-acteur: the performer chooses
            return $this->pick($state, Actor::acting($current, $instruction), Actor::transposed($instruction));
        }

        return $this->formPick($state, $current, $instruction)
            ?? $this->fieldPick($state, $current, $instruction)
            ?? $this->zonePick($state, $current, $instruction);
    }

    /** What a prohibition designates, or the nothing a prohibition of the seat leaves to choose — before the actor. */
    private function ruledPick(GameState $state, ResolvingEffect $current, Node $instruction): ?Pick
    {
        $blocking = BlockProhibitions::handles($instruction) ? BlockProhibitions::designating($instruction) : null;
        if (null !== $blocking) { // BlockProhibitions: the opponent's Characters, chosen by the effect's player
            $selector = BlockProhibitions::selector($blocking);

            return $this->field->pick($state, $current, $selector, BlockProhibitions::BLOCK);
        }
        if (PlayerProhibitions::handles($instruction)) {
            return Pick::exactly(0, [], true);
        }
        $ownLife = LifeVerbForms::fromOwnLife($instruction); // PlayerProhibitions#les-formes: by the seat's own effect
        if ($ownLife && PlayerProhibitions::forbids($state, $current->effect->seat, PlayerProhibitions::ADD_LIFE)) {
            return Pick::exactly(0, [], true);
        }

        return null;
    }

    /** The forms another class designates for: `give_don`, `activate`, `shuffle`, this card, `play`, the searches. */
    private function formPick(GameState $state, ResolvingEffect $current, Node $instruction): ?Pick
    {
        if (GiveDonByEffect::VERB === $instruction->string('verb')) {
            return $this->giveDon->pick($state, $current, $instruction);
        }
        if (EffectActivation::VERB === $instruction->string('verb') || Shuffles::handles($instruction)) {
            return Pick::exactly(0, [], true);
        }
        if (ThisCardToHand::handles($instruction)) { // ThisCardToHand#cette-carte: the card where it is
            return ThisCardToHand::pick($state, $current);
        }
        if (PlayForms::VERB === $instruction->string('verb')) {
            return $this->play->pick($state, $current, $instruction);
        }
        if (LifeLooks::handles($instruction)) { // LifeLooks#regarder-la-vie
            return LifeLooks::pick($state, $current, $instruction);
        }
        if (SearchForms::handles($instruction)) {
            return $this->search->pick($state, $current, $instruction);
        }
        if (DonReturns::handles($instruction)) {
            return $this->returns->pick($state, $current, $instruction);
        }

        return null;
    }

    /** 8.4.4 — a card of the field: the actor of a prohibition, the card a `negate` invalidates, a verb's target. */
    private function fieldPick(GameState $state, ResolvingEffect $current, Node $instruction): ?Pick
    {
        $actor = Prohibitions::handles($instruction)
            ? $instruction->node(Prohibitions::designating($instruction))
            : null;
        if (null !== $actor) {
            $verb = 'actor' === Prohibitions::designating($instruction) ? Prohibitions::VERB : Prohibitions::REST;

            return $this->field->pick($state, $current, $actor, $verb);
        }
        $of = Negations::ofCard($instruction) ? $instruction->node('target')?->node('of') : null;
        if (null !== $of) {
            return $this->field->pick($state, $current, $of, Negations::VERB);
        }
        $target = $instruction->node('target');
        if (null !== $target && VerbForms::onField($instruction)) {
            if (FieldVerbForms::RETARGET === FieldVerbForms::verb($instruction)) { // FieldVerbForms#changer-la-cible
                $target = FieldVerbForms::retargetSelector($target);
                $target = OneOf::is($target) ? OneOf::merged($target) : $target;
            }
            $pick = $this->field->pick($state, $current, $target, FieldVerbForms::verb($instruction));
            if (LifeVerbForms::fromField($instruction) && LifeVerbForms::eitherEnd($instruction)) {
                return $pick->withSides(); // LifeVerbForms#ajouter-a-la-vie: top or bottom, asked
            }

            return FieldVerbForms::ordered($instruction) ? $pick->inSelectionOrder() : $pick; // 3.1.7, ADR 0302
        }

        return null;
    }

    /** The cards of a zone off the field: a hand, the deck, a Life, the trash, the DON!! deck. */
    private function zonePick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $target = $instruction->node('target');
        $seat = $current->effect->seat;
        $hand = VerbForms::chosenHand($instruction);
        if (null !== $hand && null !== $target) { // VerbForms#choisir-dans-une-main
            $owner = 'your' === $hand ? $seat : 1 - $seat;
            $cards = $this->filters->candidates($state, $owner, ZoneKind::Hand, $target);
            $count = (int) $target->node('quantity')?->int('value');

            return 'up_to_n' === $target->node('quantity')?->string('quantity')
                ? Pick::upTo($count, $cards, false)
                : Pick::exactly($count, $cards, false);
        }
        $quantity = $target?->node('quantity');
        $value = HandUntil::handles($instruction) // HandUntil#jusqu-a: the cards above the number printed
            ? HandUntil::count($state, $seat, $instruction)
            : (int) $quantity?->int('value');
        $upTo = 'up_to_n' === $quantity?->string('quantity');
        $side = $state->seat($seat);
        $life = LifeVerbForms::lifeTrashed($instruction);
        $toLife = LifeVerbForms::toLife($instruction);
        [$candidates, $byCount] = match (true) {
            'don_card' === VerbForms::category($instruction) => [
                array_map(static fn (DonCard $don): string => $don->id, $side->donsIn(DonState::Deck)), true],
            VerbForms::fromDeck($instruction) => [$side->zone(ZoneKind::Deck)->ids(), true],
            null !== $life => [$state->seat('your' === $life ? $seat : 1 - $seat)->zone(ZoneKind::Life)->ids(), true],
            VerbForms::fromOpponentsHand($instruction) => [$state->seat(1 - $seat)->zone(ZoneKind::Hand)->ids(), false],
            null !== $target && [] !== $target->nodes('filters') && VerbForms::fromOwnHand($instruction)
                => [$this->filters->candidates($state, $seat, ZoneKind::Hand, $target), false],
            'trash' === $instruction->string('verb') => [$side->zone(ZoneKind::Hand)->ids(), false],
            null !== $target && null !== $toLife
                => [$this->lifeCandidates($state, $seat, $instruction, $target), false],
            null !== $target && VerbForms::fromTrash($instruction)
                => [$this->filters->candidates($state, $seat, ZoneKind::Trash, $target), false],
            LifeVerbForms::fromOpponentsLife($instruction) => [$state->seat(1 - $seat)->zone(ZoneKind::Life)->ids(), true],
            LifeVerbForms::fromOwnLife($instruction) => self::ownLife($side->zone(ZoneKind::Life)->ids(), $instruction),
            default => [$side->zone(ZoneKind::Deck)->ids(), true],
        };

        $pick = $upTo ? Pick::upTo($value, $candidates, $byCount) : Pick::exactly($value, $candidates, $byCount);
        if (null !== $toLife && LifeVerbForms::eitherEnd($instruction)) { // LifeVerbForms#poser-en-vie: top or bottom, asked
            return $pick->withSides();
        }

        return 'trash' === $instruction->string('verb') ? $pick->inSelectionOrder() : $pick; // 3.1.7, ADR 0302
    }

    /** @param list<string> $ids what the instruction designates, chosen or the one possible */
    public function apply(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): GameState
    {
        if (BlockProhibitions::handles($instruction)) {
            return BlockProhibitions::produced($state, $current->effect, $instruction, $ids);
        }
        if (PlayerProhibitions::handles($instruction)) {
            return PlayerProhibitions::produced($state, $current->effect, $instruction);
        }
        if (KoProhibitions::handles($instruction)) { // before the verb `ko` of the field: a prohibition, no K.O.
            return Prohibitions::produced($state, $current->effect, $instruction, $ids);
        }
        if (Actor::opponent($instruction)) { // Actor#l-acteur: applied for the performer
            return $this->apply($state, Actor::acting($current, $instruction), Actor::transposed($instruction), $ids);
        }

        return $this->fieldApplied($state, $current, $instruction, $ids)
            ?? $this->formApplied($state, $current, $instruction, $ids)
            ?? $this->zoneApplied($state, $current, $instruction, $ids);
    }

    /**
     * A copied power, a verb of the field.
     *
     * @param list<string> $ids
     */
    private function fieldApplied(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): ?GameState
    {
        if (CopiedPower::handles($instruction)) { // ADR 0305: the power copied now, a number for the duration
            $fixed = CopiedPower::fixed($state, $current, $instruction, $this->filters);

            return null === $fixed ? $state
                : FieldVerbs::apply($state, $current->effect, $fixed, $ids, $this->knockOut);
        }
        if (VerbForms::onField($instruction)) {
            $tops = LifeVerbForms::eitherEnd($instruction) ? self::tops($current, $instruction) : $ids;
            $tops = 'bottom' === $instruction->node('to')?->string('position') ? [] : $tops;

            return FieldVerbs::apply($state, $current->effect, $instruction, $ids, $this->knockOut, $tops);
        }

        return null;
    }

    /**
     * The forms another class applies.
     *
     * @param list<string> $ids
     */
    private function formApplied(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): ?GameState
    {
        if (GiveDonByEffect::VERB === $instruction->string('verb')) {
            return GiveDonByEffect::apply($state, $current, $instruction);
        }
        if (EffectActivation::VERB === $instruction->string('verb')) {
            return $this->activation->apply($state, $current, $instruction);
        }
        if (Shuffles::handles($instruction)) { // Shuffles#melanger: 3.2.4, on the game's generator
            return Shuffles::apply($state, $current->effect->seat, $this->draws);
        }
        if (ThisCardToHand::handles($instruction)) {
            return ThisCardToHand::apply($state, $current, $ids);
        }
        if (PlayForms::VERB === $instruction->string('verb')) {
            return $this->play->apply($state, $current, $instruction, $ids);
        }
        if (LifeLooks::handles($instruction)) {
            return LifeLooks::apply($state, $current, $instruction, $ids);
        }
        if (SearchForms::handles($instruction)) {
            return $this->search->apply($state, $current, $instruction, $ids);
        }
        if (Negations::VERB === $instruction->string('verb')) {
            return Negations::produced($state, $current->effect, $instruction, $ids);
        }
        if (DonReturns::handles($instruction)) {
            return DonReturns::apply($state, $current->effect->seat, $ids);
        }
        if (Prohibitions::handles($instruction)) {
            return Prohibitions::produced($state, $current->effect, $instruction, $ids);
        }

        return null;
    }

    /**
     * The cards of a zone off the field ([Les verbes](#les-verbes)).
     *
     * @param list<string> $ids
     */
    private function zoneApplied(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): GameState
    {
        $seat = $current->effect->seat;
        $life = LifeVerbForms::lifeTrashed($instruction);
        $toLife = LifeVerbForms::toLife($instruction);

        return match (true) {
            null !== VerbForms::chosenHand($instruction) => $state, // 8.4.4: designated, kept for the anaphora
            'draw' === $instruction->string('verb') => $state->withSeat(Draw::cards($state->seat($seat), count($ids))),
            VerbForms::fromDeck($instruction) => self::trashed($state, $seat, $ids, ZoneKind::Deck),
            null !== $life => self::trashed($state, 'your' === $life ? $seat : 1 - $seat, $ids, ZoneKind::Life),
            VerbForms::fromOpponentsHand($instruction) => self::trashed($state, 1 - $seat, $ids, ZoneKind::Hand),
            null !== $toLife => self::toLife(
                $state,
                $seat,
                $ids,
                LifeVerbForms::toLifeZones($instruction),
                $instruction,
                LifeVerbForms::eitherEnd($instruction) ? self::tops($current, $instruction) : $ids,
            ),
            'trash' === $instruction->string('verb') => self::trashed($state, $seat, $ids, ZoneKind::Hand),
            'don_card' === VerbForms::category($instruction) => self::dons($state, $seat, $ids, $instruction),
            VerbForms::fromTrash($instruction) => self::fromTrash($state, $seat, $ids),
            LifeVerbForms::fromOpponentsLife($instruction) => self::lifeToHand($state, 1 - $seat, $ids),
            LifeVerbForms::fromOwnLife($instruction) => self::lifeToHand($state, $seat, $ids),
            default => self::added($state, $seat, $ids, $instruction),
        };
    }

    /**
     * `LifeVerbForms#sa-vie` — the cards of the player's own Life an `add` may take: the top ones by number (3.10.2), or
     * the top and the bottom one to choose from (`top_or_bottom`).
     *
     * @param list<string> $life
     *
     * @return array{0: list<string>, 1: bool} the candidates, and whether they are taken by number
     */
    private static function ownLife(array $life, Node $instruction): array
    {
        if ('top_or_bottom' !== $instruction->node('from')?->string('position') || [] === $life) {
            return [$life, true];
        }

        return [array_values(array_unique([$life[0], $life[count($life) - 1]])), false];
    }

    /**
     * `LifeVerbForms#poser-en-vie` — the card chosen in `$from` (the hand, the trash) on TOP of the seat's Life (3.10.2,
     * ADR 0298) — or at the bottom, « to the top or bottom » answered so —, face up when the instruction says so
     * (3.10.2.1).
     *
     * @param list<string>   $ids
     * @param list<ZoneKind> $zones the zones the cards are in (`ZoneAlternatives#zone-alternative`)
     * @param list<string>   $tops  the cards that go on top
     */
    private static function toLife(
        GameState $state,
        int $seat,
        array $ids,
        array $zones,
        Node $instruction,
        array $tops,
    ): GameState {
        $faceUp = 'face_up' === $instruction->string('state');
        foreach ($ids as $id) {
            $from = ZoneAlternatives::holding($state, $seat, $id, $zones);
            if (null === $from) {
                continue; // it left the zones since it was designated (1.3.2)
            }
            $side = MoveCard::to($state->seat($seat), $id, $from, ZoneKind::Life, $state->turn);
            $life = $side->zone(ZoneKind::Life)->cards;
            $moved = (array_pop($life) ?? throw new \LogicException('The card added to the Life is in it.'))
                ->withFaceUp($faceUp);
            $placed = in_array($id, $tops, true) ? [$moved, ...$life] : [...$life, $moved];
            $side = $side->withZone(new CardZone(ZoneKind::Life, $placed));
            $state = $state->withSeat($side);
        }

        return $state;
    }

    /**
     * `LifeVerbForms#poser-en-vie` — the cards of the zone, or of every zone of an alternative
     * (`ZoneAlternatives#zone-alternative`), the selector designates.
     *
     * @return list<string>
     */
    private function lifeCandidates(GameState $state, int $seat, Node $instruction, Node $target): array
    {
        $candidates = [];
        foreach (LifeVerbForms::toLifeZones($instruction) as $zone) {
            array_push($candidates, ...$this->filters->candidates($state, $seat, $zone, $target));
        }

        return $candidates;
    }

    /** @return list<string> the cards a « top or bottom » answer sends to the top (`Search::TOP`, ADR 0277) */
    private static function tops(ResolvingEffect $current, Node $instruction): array
    {
        return $current->designated[self::selector($instruction) . Search::TOP] ?? [];
    }

    /** @param list<string> $ids the cards chosen in the trash, each to the hand in the order chosen */
    private static function fromTrash(GameState $state, int $seat, array $ids): GameState
    {
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Trash, ZoneKind::Hand);
        }

        return $state;
    }

    /** @param list<string> $ids the top cards of `$seat`'s Life, each to that seat's hand (3.10.2) */
    private static function lifeToHand(GameState $state, int $seat, array $ids): GameState
    {
        foreach ($ids as $id) {
            $side = MoveCard::to($state->seat($seat), $id, ZoneKind::Life, ZoneKind::Hand, $state->turn);
            $state = $state->withSeat($side);
        }

        return $state;
    }

    /** @param list<string> $ids the cards of `$from` (the hand, or the top of the deck), each on top of the trash */
    private static function trashed(GameState $state, int $seat, array $ids, ZoneKind $from): GameState
    {
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, $from, ZoneKind::Trash);
        }

        return $state;
    }

    /** @param list<string> $ids */
    private static function dons(GameState $state, int $seat, array $ids, Node $instruction): GameState
    {
        $arrives = 'rested' === $instruction->string('state') ? DonState::Rested : DonState::Active;
        $side = $state->seat($seat);

        return $state->withSeat($side->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $ids, true) ? $don->withState($arrives) : $don,
            $side->dons,
        )));
    }

    /** @param list<string> $ids the top cards of the deck, top first */
    private static function added(GameState $state, int $seat, array $ids, Node $instruction): GameState
    {
        $toLife = 'life_zone' === $instruction->node('to')?->string('zone');
        foreach ($ids as $id) {
            $to = $toLife ? ZoneKind::Life : ZoneKind::Hand;
            $side = MoveCard::to($state->seat($seat), $id, ZoneKind::Deck, $to, $state->turn);
            if ($toLife) {
                $life = $side->zone(ZoneKind::Life)->cards;
                $moved = array_pop($life) ?? throw new \LogicException('The card added to the Life is in it.');
                $side = $side->withZone(new CardZone(ZoneKind::Life, [$moved, ...$life]));
            }
            $state = $state->withSeat($side);
        }

        return $state;
    }
}

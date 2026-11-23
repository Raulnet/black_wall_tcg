<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.4 — the ACTIONS of a replacement of a K.O. that this class applies besides those `KoReplacements` writes
 * itself: what « instead » does, the ways it can be done now (none: impossible, 8.1.3.4.5, the replacement is not
 * offered), and the action done. Each form reads the replacement's ONE instruction (`optional` aside).
 *
 * <a id="les-actions"></a>
 * - `trash_this` — « trash this Character / this Stage »: the card still in its area; a trash, no K.O. (10.2.1.3);
 * - `rest_this` — « rest this Character »: the card active, nothing forbids resting it (4.4.1, ADR 0261);
 * - `trash_hand` — « trash N card(s) [Event, Character card with …] from your hand »: each set of N cards of the
 *   hand its printed category — or one of its categories, « 1 Event or Stage card » (2.2) — and its filters keep
 *   (8.4.4);
 * - <a id="renvoyer-cette-carte"></a>`return_this` — « return this Character to the owner's hand »: the card that
 *   prints the replacement, still in its area, to its owner's hand — a return, no K.O. (10.2.1.3; 3.1.6: a new card);
 * - `life` — « add 1 card from the top of your Life cards to your hand », « trash 1 card from the top (or bottom) of
 *   your Life cards »: the top card, or the bottom one (3.10.2: no damage, no `[Trigger]`);
 * - `give_power` — « give this Character / your Leader −2000 power during this turn »: the card on the field, an
 *   effect in progress `this_turn` (2.6.3);
 * - `rest_yours` — « rest N of your cards / Characters / DON!! cards »: each set of N of the player's ACTIVE cards —
 *   Leader, Character, Stage and DON!! for « cards » (FAQ `qa_op14_eb04`), the K.O.'d card included (FAQ `qa_op16`);
 *   <a id="jusqu-a"></a>« rest UP TO N of your Characters … »: each set of N or fewer, NONE included — offered even
 *   when no card can be designated, and applied with none it still replaces the K.O. (ADR 0347);
 * - `rest_theirs` — « rest 1 of your opponent's Characters »: each ACTIVE Character of the opponent nothing forbids
 *   resting (FAQ `qa_op07`: none active, or one that cannot be rested, and the replacement cannot be used);
 * - `turn_life` — « turn 1 card from the top of your Life cards face-up »: the top card, face down (FAQ `qa_op13`: a
 *   top card already face-up, and it cannot be used; 3.10.2.1);
 * - `place_yours` — « place 1 of your Characters [other than X] at the bottom of the owner's deck »: each of the
 *   player's Characters its filters keep, the one threatened included (FAQ `faq_op15-eb04`), to the bottom (3.1.7).
 *
 * Several Characters K.O.'d by one instruction are replaced one after the other, each asked (`PendingKnockOut::$then`):
 * the FAQ answers that one application keeps both (`qa_op17`) — a gap named in fiche 3.6.20, not written.
 */
#[Draft]
final readonly class ReplacementActions
{
    public const string TRASH_THIS = 'trash_this';
    public const string REST_THIS = 'rest_this';
    public const string TRASH_HAND = 'trash_hand';
    public const string LIFE = 'life';
    public const string GIVE_POWER = 'give_power';
    public const string REST_YOURS = 'rest_yours';
    public const string REST_THEIRS = 'rest_theirs';
    public const string TURN_LIFE = 'turn_life';
    public const string PLACE_YOURS = 'place_yours';
    public const string RETURN_THIS = 'return_this';

    private const array PLAIN = ['id', 'resolved', 'source', 'optional', 'verb', 'target'];
    private const array SELF = ['id', 'resolved', 'source', 'owner', 'categories'];
    private const array COUNTED = ['id', 'resolved', 'source', 'quantity', 'owner', 'categories', 'filters'];

    public function __construct(private CardFilters $filters)
    {
    }

    /** The form of `$instruction`, the replacement's one instruction, or null when this class does not apply it. */
    public static function form(Node $instruction): ?string
    {
        $verb = $instruction->string('verb');
        $target = $instruction->node('target');
        if (null === $target) {
            return null;
        }
        $fields = array_diff($instruction->filled(), self::PLAIN);

        return match (true) {
            [] === $fields && 'trash' === $verb && self::self($target, ['character', 'stage']) => self::TRASH_THIS,
            [] === $fields && 'rest' === $verb && self::self($target, ['character']) => self::REST_THIS,
            ['from'] === array_values($fields) && 'trash' === $verb && self::fromHand($instruction) => self::TRASH_HAND,
            self::life($instruction) => self::LIFE,
            'give_modifier' === $verb && self::givenPower($instruction) => self::GIVE_POWER,
            [] === $fields && 'rest' === $verb && null !== self::restedKind($target) => self::REST_YOURS,
            [] === $fields && 'rest' === $verb && self::one($target, 'opponents', false) => self::REST_THEIRS,
            'turn_face' === $verb && self::turnedLife($instruction) => self::TURN_LIFE,
            ['to'] === array_values($fields) && 'place' === $verb && self::placedYours($instruction) => self::PLACE_YOURS,
            ['to'] === array_values($fields) && 'return' === $verb && self::returnedThis($instruction)
                => self::RETURN_THIS,
            default => null,
        };
    }

    /**
     * Each way to apply it now, for the card `$queued` that prints it — the cards it designates; none: impossible.
     *
     * @return list<list<string>>
     */
    public function ways(GameState $state, QueuedEffect $queued, CompiledEffect $effect): array
    {
        $instruction = $effect->instructions()[0];
        $side = $state->seat($queued->seat);
        $where = self::areaOf($state, $queued->seat, $queued->card);

        return match (self::form($instruction)) {
            self::TRASH_THIS => null === $where ? [] : [[]],
            self::REST_THIS => null !== $where && Orientation::Active === $side->cardsById()[$queued->card]->orientation
                && !Prohibitions::restForbidden($state, $queued->card) ? [[]] : [],
            self::TRASH_HAND => self::sets(
                $this->filters->candidates($state, $queued->seat, ZoneKind::Hand, self::described($instruction)),
                self::count($instruction),
            ),
            self::RETURN_THIS => null === $where ? [] : [[]],
            self::LIFE => self::lifeWays($state, $queued->seat, $instruction),
            self::GIVE_POWER => null === self::givenTo($state, $queued, $instruction) ? [] : [[]],
            self::REST_YOURS => self::upTo($instruction) // #jusqu-a, ADR 0347: none designated is a way
                ? self::setsUpTo($this->restable($state, $queued, $instruction), self::count($instruction))
                : self::sets($this->restable($state, $queued, $instruction), self::count($instruction)),
            self::REST_THEIRS => self::sets(self::activeOf($state, 1 - $queued->seat), 1),
            self::TURN_LIFE => false === ($side->zone(ZoneKind::Life)->cards[0]->faceUp ?? true)
                ? [[$side->zone(ZoneKind::Life)->cards[0]->id]] : [],
            self::PLACE_YOURS => self::sets($this->placeable($state, $queued, $instruction), 1),
            default => [],
        };
    }

    /**
     * The action done: the K.O. it replaces does not happen (8.1.3.4).
     *
     * @param list<string> $designated the cards of the way chosen
     */
    public function applied(
        GameState $state,
        QueuedEffect $queued,
        CompiledEffect $effect,
        array $designated,
    ): GameState {
        $instruction = $effect->instructions()[0];
        $seat = $queued->seat;

        return match (self::form($instruction)) {
            self::TRASH_THIS => MoveCard::inGame(
                $state,
                $seat,
                $queued->card,
                self::areaOf($state, $seat, $queued->card) ?? throw new \LogicException('The card is in no area.'),
                ZoneKind::Trash,
            ),
            self::REST_THIS => self::rested($state, $seat, [$queued->card]),
            self::TRASH_HAND => self::moved($state, $seat, $designated, ZoneKind::Hand, ZoneKind::Trash),
            self::LIFE => self::moved($state, $seat, $designated, ZoneKind::Life, self::lifeTo($instruction)),
            self::GIVE_POWER => self::given($state, $queued, $instruction),
            self::REST_YOURS => self::rested($state, $seat, $designated),
            self::REST_THEIRS => self::rested($state, 1 - $seat, $designated),
            self::TURN_LIFE => self::turned($state, $seat, $designated),
            self::PLACE_YOURS => MoveCard::inGame($state, $seat, $designated[0], ZoneKind::Character, ZoneKind::Deck),
            self::RETURN_THIS => MoveCard::inGame(
                $state,
                $seat,
                $queued->card,
                self::areaOf($state, $seat, $queued->card) ?? throw new \LogicException('The card is in no area.'),
                ZoneKind::Hand,
            ),
            default => throw new \LogicException('A replacement is applied once its form is read.'),
        };
    }

    /** @param list<string> $categories « this Character » / « this Stage » */
    private static function self(Node $target, array $categories): bool
    {
        return 'this' === $target->string('owner') && [] === array_diff($target->filled(), self::SELF)
            && 1 === count($target->strings('categories'))
            && in_array($target->strings('categories')[0], $categories, true);
    }

    private static function fromHand(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $target = self::target($instruction);
        $read = 'hand_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && [] === array_diff($from->filled(), ['zone', 'owner', 'source'])
            && null === $target->string('owner') && self::count($instruction) >= 1
            && [] === array_diff($target->filled(), self::COUNTED) && [] !== $target->strings('categories')
            && [] === array_filter(
                $target->strings('categories'),
                static fn (string $category): bool => null !== CardFilters::categoryGap([$category]),
            );
        foreach ($read ? $target->nodes('filters') : [] as $filter) {
            $read = $read && null === CardFilters::gap($filter, ZoneKind::Hand);
        }

        return $read;
    }

    /** « add 1 card from the top of your Life cards to your hand », « trash 1 card from the top (or bottom) of … » */
    private static function life(Node $instruction): bool
    {
        $verb = $instruction->string('verb');
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $target = $instruction->node('target');
        $toHand = 'add' === $verb && 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && null === $to->string('position') && 'top' === $from?->string('position');
        $trashed = 'trash' === $verb && null === $to
            && in_array($from?->string('position'), ['top', 'top_or_bottom'], true);

        return ($toHand || $trashed) && 'life_zone' === $from->string('zone') && 'your' === $from->string('owner')
            && [] === array_diff($instruction->filled(), [...self::PLAIN, 'from', 'to'])
            && null !== $target && ['card'] === $target->strings('categories') && null === $target->string('owner')
            && 1 === self::count($instruction) && [] === $target->nodes('filters');
    }

    /** « give this Character / your Leader −2000 power during this turn » */
    private static function givenPower(Node $instruction): bool
    {
        $target = self::target($instruction);
        $modifier = $instruction->node('modifier');
        $self = self::self($target, ['character'])
            || ('your' === $target->string('owner') && ['leader'] === $target->strings('categories')
                && [] === array_diff($target->filled(), self::SELF));

        return $self && [] === array_diff($instruction->filled(), [...self::PLAIN, 'modifier', 'duration'])
            && 'this_turn' === $instruction->string('duration') && null !== $modifier?->int('value')
            && in_array($modifier->string('modifier'), ['power_increase', 'power_decrease'], true)
            && [] === array_diff($modifier->filled(), ['id', 'resolved', 'source', 'modifier', 'value']);
    }

    /** `rest_yours`: what « N of your … » names — `card`, `character` or `don_card` — or null. */
    private static function restedKind(Node $target): ?string
    {
        $categories = $target->strings('categories');
        $kind = 1 === count($categories) && in_array($categories[0], ['card', 'character', 'don_card'], true)
            ? $categories[0] : null;
        $read = null !== $kind && 'your' === $target->string('owner')
            && in_array($target->node('quantity')?->string('quantity'), ['exactly_n', 'up_to_n'], true)
            && [] === array_diff($target->filled(), self::COUNTED);
        foreach ($read ? $target->nodes('filters') : [] as $filter) {
            $active = 'state' === $filter->string('filter') && 'active' === $filter->node('value')?->string('state');
            $read = $read && ('character' === $kind ? null === CardFilters::gap($filter, null, true) : $active);
        }

        return $read ? $kind : null;
    }

    /** @return list<string> the player's active cards `rest_yours` may rest, in zone order, then its DON!! */
    private function restable(GameState $state, QueuedEffect $queued, Node $instruction): array
    {
        $target = self::target($instruction);
        $kind = self::restedKind($target);
        $side = $state->seat($queued->seat);
        $zones = [
            'card' => [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage],
            'character' => [ZoneKind::Character],
        ];
        $ids = [];
        foreach ($zones[$kind] ?? [] as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                if (Orientation::Active === $card->orientation && !Prohibitions::restForbidden($state, $card->id)
                    && $this->filters->hold($state, $queued->seat, $card, $target->nodes('filters'), $queued->card)) {
                    $ids[] = $card->id;
                }
            }
        }
        foreach (in_array($kind, ['card', 'don_card'], true) ? $side->dons : [] as $don) {
            if (DonState::Active === $don->state) {
                $ids[] = $don->id;
            }
        }

        return $ids;
    }

    /** @return list<list<string>> the top Life card, or the top and the bottom ones when « top or bottom » */
    private static function lifeWays(GameState $state, int $seat, Node $instruction): array
    {
        $life = $state->seat($seat)->zone(ZoneKind::Life)->ids();
        $forbidden = ZoneKind::Hand === self::lifeTo($instruction) // PlayerProhibitions#les-formes
            && PlayerProhibitions::forbids($state, $seat, PlayerProhibitions::ADD_LIFE);
        if ([] === $life || $forbidden) {
            return [];
        }
        $bottom = count($life) > 1 && 'top_or_bottom' === $instruction->node('from')?->string('position');

        return $bottom ? [[$life[0]], [$life[count($life) - 1]]] : [[$life[0]]];
    }

    private static function lifeTo(Node $instruction): ZoneKind
    {
        return 'add' === $instruction->string('verb') ? ZoneKind::Hand : ZoneKind::Trash;
    }

    private static function givenTo(GameState $state, QueuedEffect $queued, Node $instruction): ?string
    {
        $side = $state->seat($queued->seat);
        $id = 'this' === self::target($instruction)->string('owner')
            ? $queued->card
            : ($side->zone(ZoneKind::Leader)->cards[0]->id ?? null);

        return null !== $id && null !== self::areaOf($state, $queued->seat, $id, true) ? $id : null;
    }

    private static function given(GameState $state, QueuedEffect $queued, Node $instruction): GameState
    {
        $to = self::givenTo($state, $queued, $instruction) ?? throw new \LogicException('No card to give the power.');
        $amount = (int) $instruction->node('modifier')?->int('value');
        $modification = new Modification(ModifiedValue::Power, $queued->card, (string) $instruction->id(), $amount);
        $effect = new ActiveEffect($queued->seat, $modification, [$to], EffectDuration::ThisTurn);

        return StateEffects::replaced($state, $state->effects->with($effect));
    }

    /** @param list<string> $ids cards (the Leader, Character and Stage areas) and DON!! of `$seat`, rested */
    private static function rested(GameState $state, int $seat, array $ids): GameState
    {
        $side = $state->seat($seat);
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            $side = $side->withZone(new CardZone($zone, array_map(
                static fn (CardInstance $card): CardInstance => in_array($card->id, $ids, true)
                    ? $card->withOrientation(Orientation::Rested)
                    : $card,
                $side->zone($zone)->cards,
            )));
        }

        return $state->withSeat($side->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $ids, true) && DonState::Active === $don->state
                ? $don->withState(DonState::Rested)
                : $don,
            $side->dons,
        )));
    }

    /** « 1 of your opponent's Characters » / « 1 of your Characters »: one Character of that side, `$filtered` or not. */
    private static function one(Node $target, string $owner, bool $filtered): bool
    {
        $quantity = $target->node('quantity');
        $read = $owner === $target->string('owner') && ['character'] === $target->strings('categories')
            && null !== $quantity && 'exactly_n' === $quantity->string('quantity') && 1 === $quantity->int('value')
            && [] === array_diff($target->filled(), self::COUNTED);
        foreach ($read ? $target->nodes('filters') : [] as $filter) {
            $read = $read && $filtered && null === CardFilters::gap($filter, null, true);
        }

        return $read;
    }

    /** « turn 1 card from the top of your Life cards face-up » */
    private static function turnedLife(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $target = self::target($instruction);

        return 'face_up' === $instruction->string('state') && 'life_zone' === $from?->string('zone')
            && 'your' === $from->string('owner') && 'top' === $from->string('position')
            && [] === array_diff($instruction->filled(), [...self::PLAIN, 'from', 'state'])
            && ['card'] === $target->strings('categories') && null === $target->string('owner')
            && 1 === self::count($instruction) && [] === $target->nodes('filters');
    }

    /** « place 1 of your Characters [other than X] at the bottom of the owner's deck » */
    private static function placedYours(Node $instruction): bool
    {
        $to = $instruction->node('to');

        return self::one(self::target($instruction), 'your', true) && 'deck_zone' === $to?->string('zone')
            && 'owners' === $to->string('owner') && 'bottom' === $to->string('position')
            && null === $to->string('order');
    }

    /** @return list<string> the active Characters of `$seat` nothing forbids resting */
    private static function activeOf(GameState $state, int $seat): array
    {
        $ids = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Character)->cards as $card) {
            if (Orientation::Active === $card->orientation && !Prohibitions::restForbidden($state, $card->id)) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /** @return list<string> the player's Characters `place_yours` may place */
    private function placeable(GameState $state, QueuedEffect $queued, Node $instruction): array
    {
        $filters = self::target($instruction)->nodes('filters');
        $ids = [];
        foreach ($state->seat($queued->seat)->zone(ZoneKind::Character)->cards as $card) {
            if ($this->filters->hold($state, $queued->seat, $card, $filters, $queued->card)) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /** @param list<string> $ids the top Life card, turned face up (3.10.2.1) */
    private static function turned(GameState $state, int $seat, array $ids): GameState
    {
        $side = $state->seat($seat);

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Life, array_map(
            static fn (CardInstance $card): CardInstance => in_array($card->id, $ids, true)
                ? $card->withFaceUp(true)
                : $card,
            $side->zone(ZoneKind::Life)->cards,
        ))));
    }

    /** @param list<string> $ids */
    private static function moved(GameState $state, int $seat, array $ids, ZoneKind $from, ZoneKind $to): GameState
    {
        foreach ($ids as $id) {
            $state = $state->withSeat(MoveCard::to($state->seat($seat), $id, $from, $to, $state->turn));
        }

        return $state;
    }

    /** The Character or Stage area holding `$id` — or, `$leader`, the Leader area too —, or null. */
    private static function areaOf(GameState $state, int $seat, string $id, bool $leader = false): ?ZoneKind
    {
        $zones = [ZoneKind::Character, ZoneKind::Stage];
        $zones = $leader ? [ZoneKind::Leader, ...$zones] : $zones;
        foreach ($zones as $zone) {
            if (in_array($id, $state->seat($seat)->zone($zone)->ids(), true)) {
                return $zone;
            }
        }

        return null;
    }

    /**
     * Every set of `$n` of `$ids`, in order — none when there are fewer (8.1.3.4.5).
     *
     * @param list<string> $ids
     *
     * @return list<list<string>>
     */
    private static function sets(array $ids, int $n): array
    {
        if ($n < 1 || count($ids) < $n) {
            return [];
        }
        if (1 === $n) {
            return array_map(static fn (string $id): array => [$id], $ids);
        }
        $sets = [];
        foreach ($ids as $index => $id) {
            foreach (self::sets(array_slice($ids, $index + 1), $n - 1) as $rest) {
                $sets[] = [$id, ...$rest];
            }
        }

        return $sets;
    }

    /**
     * [Jusqu'à](#jusqu-a) — every set of `$n` of `$ids` or fewer, the empty one last (ADR 0347).
     *
     * @param list<string> $ids
     *
     * @return list<list<string>>
     */
    private static function setsUpTo(array $ids, int $n): array
    {
        $sets = [];
        for ($size = min($n, count($ids)); $size >= 1; --$size) {
            $sets = [...$sets, ...self::sets($ids, $size)];
        }

        return [...$sets, []];
    }

    /** « up to N »: the quantity of the replacement's one instruction. */
    private static function upTo(Node $instruction): bool
    {
        return 'up_to_n' === self::target($instruction)->node('quantity')?->string('quantity');
    }

    private static function count(Node $instruction): int
    {
        return (int) self::target($instruction)->node('quantity')?->int('value');
    }

    /** [Renvoyer cette carte](#renvoyer-cette-carte) — « return this Character to the owner's hand ». */
    private static function returnedThis(Node $instruction): bool
    {
        $to = $instruction->node('to');

        return self::self(self::target($instruction), ['character']) && 'hand_zone' === $to?->string('zone')
            && in_array($to->string('owner'), ['owners', 'your'], true)
            && [] === array_diff($to->filled(), ['zone', 'owner', 'source']);
    }

    /**
     * The target of a `trash_hand`, several printed categories read as one description each
     * (`CardFilters#plusieurs-descriptions`), its filters kept on every one.
     */
    private static function described(Node $instruction): Node
    {
        $target = self::target($instruction);
        $categories = $target->strings('categories');
        if (count($categories) < 2) {
            return $target;
        }
        $filters = $target->data['filters'] ?? [];

        return new Node(['any' => array_map(
            static fn (string $category): array => ['categories' => [$category], 'filters' => $filters],
            $categories,
        )] + $target->data);
    }

    private static function target(Node $instruction): Node
    {
        return $instruction->node('target') ?? throw new \LogicException('A replacement action has its target.');
    }
}

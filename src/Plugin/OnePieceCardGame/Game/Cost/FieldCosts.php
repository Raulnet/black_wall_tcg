<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\GiveDons;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoProhibitions;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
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
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.3.1 — the cost actions that take the player's OWN cards of the field, or of the trash, by a selector: read from
 * the artefact (`read()`), what they may take (`candidates()`), and what paying them does (`paid()`).
 *
 * <a id="les-formes"></a>
 * | kind | printed | rule |
 * |---|---|---|
 * | `rest_field` | « rest 1 of your cards », « rest your Leader », « rest 1 of your {Dressrosa} type Leader or Stage cards » | 4.4.1 |
 * | `trash_field` | « trash 1 of your Characters [filtered] », « K.O. 1 of your Stages » ([K.O.](#ko-d-un-lieu)) | 3.5.2 |
 * | `ko_field` | « K.O. 1 of your {Thriller Bark Pirates} type Characters » ([mettre KO](#mettre-ko)) | 10.2.1.2 |
 * | `place_field` | « place 1 of your Characters (or your Stage) at the bottom of the owner's deck » | 3.1.6, 3.1.7 |
 * | `place_field` | « place 1 Stage with a cost of 1 … » ([l'un ou l'autre](#l-un-ou-l-autre)) | 3.1.7 |
 * | `place_trash` | « place 3 cards [filtered] from your trash at the bottom of your deck in any order » | 3.1.7 |
 * | `give_don` | « give 1 active DON!! card to 1 of your [Silvers Rayleigh] » ([plus bas](#donner)) | 6.5.5.1 |
 * | `give_modifier` | « give your 1 active Leader −5000 power during this turn » ([plus bas](#donner)) | 2.6.3 |
 * | `leave_this` | « return this Character to the owner's hand », « place this Character at the bottom of the deck » | 3.1.6 |
 *
 * <a id="vos-cartes"></a>
 * **« Rest 1 of your cards »** names the player's ACTIVE Leader, Characters, Stage and DON!! of the cost area — the
 * FAQ (`qa_op14_eb04`: « You can activate this effect by resting 1 of your active Leader, Character, Stage, or DON!!
 * cards »); a card already rested cannot be rested (4.4.1, 8.3.1.3), nor one an effect forbids to rest (1.3.3). A
 * card that has left the field is not among them (the FAQ: an `[On K.O.]` cannot rest the card K.O.'d).
 *
 * <a id="donner"></a>
 * **A DON!! given, a power given, as a cost** — the player's own: one ACTIVE DON!! of the cost area given to the
 * Leader or Character the recipient designates (6.5.5.1, the first active one in identity order — DON!! are
 * interchangeable, 3.9.2); the modifier printed on the player's Leader, ACTIVE as the selector says, for the duration
 * printed (an effect in progress, 8.1.4.2, coming from the card whose effect it pays). The `target` of the action is
 * the whole instruction, its selector read from it (`selector()`). A DON!! or a recipient of the opponent's
 * (« give 1 of your opponent's rested DON!! cards to 1 of their Characters ») is not this form.
 *
 * <a id="ko-d-un-lieu"></a>
 * **« K.O. 1 of your Stages »** as a cost is the placement of that Stage in the player's trash (ADR 0346): a
 * `trash_field` — nothing that a K.O. reads.
 *
 * <a id="mettre-ko"></a>
 * **« K.O. 1 of your Characters »** as a cost is a K.O. (10.2.1.2): paid through `Resolve/KnockOut` by
 * `CostApplier`, its `[On K.O.]` and « When … is K.O.'d » opened — AFTER the effect the cost activates (the FAQ,
 * `qa_op14_eb04`: « the effect would activate first, and then that Character's [On K.O.] effect »,
 * `CostApplier#apres`).
 * A Character an effect in progress forbids to K.O. is no candidate (1.3.3, 8.3.1.3); a protection of the K.O. printed
 * in play makes the effect a skip, named (`Resolve/Interference`, `EffectCheck::KO_COST`).
 *
 * <a id="l-un-ou-l-autre"></a>
 * **« Place 1 Stage with a cost of 1 at the bottom of the owner's deck »** — no owner printed, the owner's deck: a
 * Stage of EITHER player (the FAQ, `qa_op06`: « Can I use this effect to place my opponent's Stage …? Yes »), to the
 * bottom of its owner's deck.
 *
 * <a id="l-ordre"></a>
 * **Several cards placed at the bottom of the deck** are the player's own, so the order of the selection is the order
 * they are placed in, the last selected the bottom card (3.1.7, ADR 0302, ADR 0310). A card that leaves the field
 * (`trash_field`, `place_field`, `leave_this`) is a new card (3.1.6), its DON!! rested in the cost area (6.5.5.4) —
 * `MoveCard::inGame()`.
 */
#[Draft]
final readonly class FieldCosts
{
    public const string REST_FIELD = 'rest_field';
    public const string TRASH_FIELD = 'trash_field';
    public const string PLACE_FIELD = 'place_field';
    public const string PLACE_TRASH = 'place_trash';
    public const string LEAVE_THIS = 'leave_this';
    public const string KO_FIELD = 'ko_field';
    public const string GIVE_DON = 'give_don';
    public const string GIVE_MODIFIER = 'give_modifier';
    /** The kinds that choose cards (`CostPart::CHOOSING`). */
    public const array CHOOSING = [self::REST_FIELD, self::TRASH_FIELD, self::PLACE_FIELD, self::PLACE_TRASH,
        self::GIVE_DON, self::GIVE_MODIFIER, self::KO_FIELD];
    /** The kinds whose cards are placed in the order of their selection ([l'ordre](#l-ordre)). */
    public const array ORDERED = [self::PLACE_FIELD, self::PLACE_TRASH];
    private const array AREAS = [
        'leader' => [ZoneKind::Leader],
        'character' => [ZoneKind::Character],
        'stage' => [ZoneKind::Stage],
        'stage_card' => [ZoneKind::Stage],
        'card' => [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage],
    ];

    public function __construct(private ?CardFilters $filters)
    {
    }

    /** The cost action of `$instruction`, a gap on a filter, or null when it is none of these forms. */
    public static function read(Node $instruction, Node $target, ?int $count): CostPart|Gap|null
    {
        $verb = (string) $instruction->string('verb');
        $given = self::given($instruction);
        if (null !== $given) { // FieldCosts#donner
            return new CostPart($given, 1, $instruction);
        }
        if ('this' === $target->string('owner')) {
            $to = self::destination($instruction->node('to'), 'return' === $verb ? ZoneKind::Hand : ZoneKind::Deck);
            $one = null === $target->node('quantity') && [] === $target->nodes('filters');

            return in_array($verb, ['return', 'place'], true) && $one && null !== $to
                && null === $instruction->node('from') ? new CostPart(self::LEAVE_THIS, 1, null, $to) : null;
        }
        $kind = match (true) {
            'place' === $verb && null !== $instruction->node('from') => self::fromTrash($instruction),
            'place' === $verb => ZoneKind::Deck === self::destination($instruction->node('to'), ZoneKind::Deck)
                && null === $instruction->node('from') ? self::PLACE_FIELD : null,
            'rest' === $verb && null === $instruction->node('to') => self::REST_FIELD,
            'trash' === $verb && null === $instruction->node('to') => self::TRASH_FIELD,
            'ko' === $verb && null === $instruction->node('to') && null === $instruction->node('from')
                => ['stage'] === $target->strings('categories') ? self::TRASH_FIELD : self::KO_FIELD, // #ko-d-un-lieu
            default => null,
        };
        $count ??= ['leader'] === $target->strings('categories') && null === $target->node('quantity') ? 1 : null;
        if (null === $kind || null === $count || !self::categories($kind, $target, $instruction)) {
            return null;
        }
        $zone = self::PLACE_TRASH === $kind ? ZoneKind::Trash : null;
        foreach ($target->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter, $zone, null === $zone); // #autre-que-cette-carte: the effect's card known
            if (null !== $gap) {
                return Gap::engine('coût : ' . $gap, $target->id());
            }
        }

        return new CostPart($kind, $count, $target);
    }

    /** @return list<string> the cards the action may take, in zone order */
    public function candidates(GameState $state, int $seat, CostPart $part, ?string $cardId = null): array
    {
        $target = self::selector($part);
        $filters = $this->filters ?? throw new \LogicException('This cost plan reads no filters (`CardFilters`).');
        if (self::GIVE_DON === $part->kind && [] === $state->seat($seat)->donsIn(DonState::Active)) {
            return [];
        }
        if (self::PLACE_TRASH === $part->kind) {
            return $filters->candidates($state, $seat, ZoneKind::Trash, $target);
        }
        $side = $state->seat($seat);
        $rest = self::REST_FIELD === $part->kind;
        $ids = [];
        foreach (self::either($part) ? [$seat, 1 - $seat] : [$seat] as $holder) { // #l-un-ou-l-autre
            foreach (self::areas($target) as $zone) {
                foreach ($state->seat($holder)->zone($zone)->cards as $card) {
                    $active = !$rest || (Orientation::Active === $card->orientation
                        && !Prohibitions::restForbidden($state, $card->id));
                    $knocked = self::KO_FIELD !== $part->kind || !KoProhibitions::forbids($state, $card->id, $seat);
                    $held = $filters->hold($state, $seat, $card, $target->nodes('filters'), $cardId);
                    if ($active && $knocked && $held) {
                        $ids[] = $card->id;
                    }
                }
            }
        }
        $dons = $rest && ['card'] === $target->strings('categories') && [] === $target->nodes('filters');
        foreach ($dons ? $side->donsIn(DonState::Active) : [] as $don) { // FieldCosts#vos-cartes
            $ids[] = $don->id;
        }

        return $ids;
    }

    /**
     * @param list<string> $ids    the cards chosen (or the card itself for `leave_this`), in the order chosen
     * @param string       $cardId the card whose effect the cost pays
     */
    public static function paid(GameState $state, int $seat, CostPart $part, array $ids, string $cardId): GameState
    {
        if (self::REST_FIELD === $part->kind) {
            return self::rested($state, $seat, $ids);
        }
        if (self::GIVE_DON === $part->kind) { // FieldCosts#donner: the first active DON!!
            return [] === $ids
                ? $state
                : $state->withSeat(GiveDons::to($state->seat($seat), $ids[0], DonState::Active, 1));
        }
        if (self::GIVE_MODIFIER === $part->kind) {
            return self::modified($state, $seat, $part, $ids, $cardId);
        }
        foreach ($ids as $id) {
            $owner = self::owner($state, $seat, $id); // #l-un-ou-l-autre: the owner's deck
            $from = self::PLACE_TRASH === $part->kind
                ? ZoneKind::Trash
                : CostPlan::zoneOf($state, $owner, $id, false) ?? throw new \LogicException('Checked on the field.');
            $to = match ($part->kind) {
                self::TRASH_FIELD => ZoneKind::Trash,
                self::LEAVE_THIS => $part->to ?? ZoneKind::Hand,
                default => ZoneKind::Deck,
            };
            $state = MoveCard::inGame($state, $owner, $id, $from, $to); // the bottom of the deck: the last card
        }

        return $state;
    }

    /** [L'un ou l'autre](#l-un-ou-l-autre) — a `place_field` of no owner printed, to the owner's deck. */
    private static function either(CostPart $part): bool
    {
        return self::PLACE_FIELD === $part->kind && null === $part->target?->string('owner');
    }

    /** The seat whose field holds `$id`, `$seat` first; `$seat` when neither does (a card of the trash). */
    private static function owner(GameState $state, int $seat, string $id): int
    {
        return null === CostPlan::zoneOf($state, $seat, $id, false)
            && null !== CostPlan::zoneOf($state, 1 - $seat, $id, false) ? 1 - $seat : $seat;
    }

    /**
     * The selector the action takes its cards by: the recipient of a `give_don`, the target of a `give_modifier`
     * (their `target` is the instruction, [donner](#donner)), else its own.
     */
    private static function selector(CostPart $part): Node
    {
        $target = $part->target ?? throw new \LogicException('A choosing cost action has a selector.');

        return match ($part->kind) {
            self::GIVE_DON => $target->node('recipient'),
            self::GIVE_MODIFIER => $target->node('target'),
            default => $target,
        } ?? throw new \LogicException('A given cost action has its selector.');
    }

    /** [Donner](#donner) — `give_don` or `give_modifier` of the player's own, or null. */
    private static function given(Node $instruction): ?string
    {
        $verb = $instruction->string('verb');
        $extra = array_diff($instruction->filled(), ['id', 'resolved', 'source', 'link', 'optional', 'verb', 'target',
            'recipient', 'modifier', 'duration']);
        if ([] !== $extra) {
            return null;
        }
        if (self::GIVE_DON === $verb) {
            $don = $instruction->node('target');
            $recipient = $instruction->node('recipient');
            $state = $don?->nodes('filters')[0] ?? null;
            $read = ['don_card'] === $don?->strings('categories')
                && in_array($don->string('owner'), [null, 'your'], true)
                && 1 === $don->node('quantity')?->int('value') && 1 === count($don->nodes('filters'))
                && 'active' === $state?->node('value')?->string('state') && 'your' === $recipient?->string('owner')
                && [] === array_diff($recipient->strings('categories'), ['leader', 'character', 'leader_or_character'])
                && null === self::filterGap($recipient);

            return $read ? self::GIVE_DON : null;
        }
        $target = $instruction->node('target');
        $modifier = $instruction->node('modifier');
        $read = self::GIVE_MODIFIER === $verb && ['leader'] === $target?->strings('categories')
            && 'your' === $target->string('owner') && null === self::filterGap($target)
            && in_array($modifier?->string('modifier'), ['power_increase', 'power_decrease'], true)
            && null !== $modifier->int('value')
            && null !== EffectDuration::tryFrom((string) $instruction->string('duration'));

        return $read ? self::GIVE_MODIFIER : null;
    }

    private static function filterGap(Node $selector): ?string
    {
        foreach ($selector->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /** @param list<string> $ids the Leader the modifier is given to (`FieldCosts#donner`) */
    private static function modified(GameState $state, int $seat, CostPart $part, array $ids, string $cardId): GameState
    {
        $instruction = $part->target ?? throw new \LogicException('A `give_modifier` cost carries its instruction.');
        $modification = new Modification(
            ModifiedValue::Power,
            $cardId,
            (string) $instruction->id(),
            (int) $instruction->node('modifier')?->int('value'),
        );
        $duration = EffectDuration::from((string) $instruction->string('duration'));

        return [] === $ids ? $state : StateEffects::replaced(
            $state,
            $state->effects->with(new ActiveEffect($seat, $modification, $ids, $duration)),
        );
    }

    /** @param list<string> $ids */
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
            static fn (DonCard $don): DonCard => in_array($don->id, $ids, true)
                ? $don->withState(DonState::Rested)
                : $don,
            $side->dons,
        )));
    }

    /** « place N cards from your trash at the bottom of your deck [in any order] ». */
    private static function fromTrash(Node $instruction): ?string
    {
        $from = $instruction->node('from');

        return 'trash_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('position')
            && ZoneKind::Deck === self::destination($instruction->node('to'), ZoneKind::Deck)
            ? self::PLACE_TRASH
            : null;
    }

    /** The zone `$to` names among the player's hand and the bottom of their deck, if it is `$expected`. */
    private static function destination(?Node $to, ZoneKind $expected): ?ZoneKind
    {
        $owner = in_array($to?->string('owner'), ['owners', 'your'], true)
            && in_array($to->string('order'), [null, 'any_order'], true);
        $zone = match (true) {
            null === $to || !$owner => null,
            'hand_zone' === $to->string('zone') && null === $to->string('position') => ZoneKind::Hand,
            'deck_zone' === $to->string('zone') && 'bottom' === $to->string('position') => ZoneKind::Deck,
            default => null,
        };

        return $zone === $expected ? $zone : null;
    }

    /**
     * The categories the action may take, of the player's own cards: `your`, or no owner printed when the card goes to
     * the player's own deck (« place 1 Character … at the bottom of your deck »: only their own goes there).
     */
    private static function categories(string $kind, Node $target, Node $instruction): bool
    {
        $categories = $target->strings('categories');
        if (self::PLACE_TRASH === $kind) {
            return null === $target->string('owner') && null === CardFilters::categoryGap($categories);
        }
        $allowed = match ($kind) {
            self::REST_FIELD => array_keys(self::AREAS),
            self::PLACE_FIELD, self::TRASH_FIELD => ['character', 'stage'],
            default => ['character'],
        };
        $owner = $target->string('owner');
        $to = $instruction->node('to')?->string('owner');
        $yours = 'your' === $owner || (null === $owner && 'your' === $to)
            || (null === $owner && 'owners' === $to && self::PLACE_FIELD === $kind); // #l-un-ou-l-autre

        return $yours && [] !== $categories && [] === array_diff($categories, $allowed);
    }

    /** @return list<ZoneKind> the areas of the selector's categories — a name alone, the Leader and Characters */
    private static function areas(Node $target): array
    {
        if ([] === $target->strings('categories')) {
            return [ZoneKind::Leader, ZoneKind::Character];
        }
        $zones = [];
        foreach ($target->strings('categories') as $category) {
            foreach (self::AREAS[$category] ?? [] as $zone) {
                if (!in_array($zone, $zones, true)) {
                    $zones[] = $zone;
                }
            }
        }

        return $zones;
    }
}

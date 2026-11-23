<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The FORMS of the instructions that act on a card of the field, as the artefact writes them — and the gap for any
 * other form. What they designate is `FieldTargets`'; what they do is `FieldVerbs`'.
 *
 * <a id="les-formes"></a>
 * | instruction | form read | rule |
 * |---|---|---|
 * | `ko` | a Character of the field, no zone, no state; or a Stage ([le K.O. d'un Lieu](#ko-d-un-lieu)) | 10.2.1.2 |
 * | `rest`, `set_active` | a Leader, Character or Stage of the field, or the seat's DON!! of the cost area | 4.4.1 |
 * | `give_modifier` | a modifier `power_*` / `cost_*` of a fixed signed value, and its duration | 2.6.3, 2.7.6 |
 * | predicate `gains` | the same modifier, and / or effect keywords granted (`grants`), and its duration | 10.1 |
 * | `return` | a Character or a Stage of the field, `to` its owner's hand or the bottom of its owner's deck | 3.1.6 |
 * | `place` | the same, « Place up to 1 Character … at the bottom of the owner's deck » ([placer](#placer)) | 3.1.6 |
 * | `choose` | cards of the field, designated and nothing more ([choisir](#choisir)) | 8.4.4 |
 * | `trash` | a Character or a Stage of the field, no zone ([défausser du terrain](#defausser-du-terrain)) | 10.2.1.3, 3.1.6 |
 * | `add` | a Character of the field, `to` its owner's Life (`LifeVerbForms#ajouter-a-la-vie`) | 3.10.2, 3.1.6 |
 * | `change_attack_target` | the player's own Leader or Character ([changer la cible](#changer-la-cible)) | 7.1.1.2 |
 *
 * <a id="la-duree"></a>
 * **The duration** of a modifier or a keyword granted is one of the three the Règles complètes make expire
 * (`State/EffectDuration`): any other is « durée sans règle », and an instruction of an automatic or activated effect
 * with NO duration is « durée absente » — nothing says when it ends. A modifier whose value is a `Count` is « valeur
 * calculée » here: an effect in progress by a Count is counted at each read, and none of the decks resolves one.
 *
 * <a id="placer"></a>
 * **« Place … at the bottom of the owner's deck »** — `place` of a card of the FIELD (no `from`, a selector of the
 * field, `placedFromField()`) is the `return` to the bottom of its owner's deck: the same move (3.1.6), the same
 * destination read (`destination()`), the same protection of `leave` (ADR 0320). Printed « in any order » or not,
 * several cards placed together are ordered by their OWNER (3.1.7, « of the owner's choosing » restating it): of the
 * player's own (`your`, `this`), the order of the selection is the order they are placed in (ADR 0302, ADR 0310:
 * one verified answer, `ordered()`); several that may be the opponent's are ordered by each owner, the turn player
 * first (`OwnersOrder#rangees-par-leur-proprietaire`) — of an anaphora, a gap named (« plusieurs cartes rangées au
 * deck de leur propriétaire adverse (3.1.7) »). A `place` with a `from`, or of cards looked at, is a search
 * (`SearchForms`).
 *
 * <a id="defausser-du-terrain"></a>
 * **« Trash up to 1 of your opponent's Characters with a cost of 2 or less »**, « trash this Character at the end of
 * this turn » — `trash` with no `from` of a Character or a Stage (`trashedFromField()`): the card leaves the field for
 * the top of its OWNER's trash (3.5.2), the move of a `return` (`FieldVerbs#renvoyer`, ADR 0331) — a new card (3.1.6),
 * its DON!! rested in the cost area (6.5.5.4), a protection of `leave` read. It is NOT a K.O. (10.2.1.3: « Si une
 * carte Personnage est défaussée grâce à une autre méthode, elle n'est pas considérée comme étant mise KO »): no
 * `[On K.O.]`, no « cannot be K.O.'d » applies.
 *
 * <a id="ko-d-un-lieu"></a>
 * **« K.O. up to 1 of your opponent's Stages with a cost of 1 or less »** — `ko` of a selector of Stages only
 * (`stageKnockedOut()`): the Règles complètes define the K.O. for a Character card only (10.2.1.1, 10.2.1.2), and a
 * « K.O. » of a Stage is the placement of that Stage in its OWNER's trash (ADR 0346) — the move of a
 * [défausser du terrain](#defausser-du-terrain), nothing that a K.O. reads: no `[On K.O.]`, no « cannot be
 * K.O.'d », no « When … is K.O.'d », no replacement of a K.O. A selector of Characters AND Stages is not read.
 *
 * <a id="changer-la-cible"></a>
 * **« Change the attack target to the selected Character »**, « Change the target of that attack to this Leader or to
 * one of your {Blackbeard Pirates} type Character cards » — `change_attack_target` of the player's OWN Leader or
 * Character (`your`, `this`, an anaphora of one, a branch of several): the card designated becomes the target of the
 * attack in progress (`State/Battle::withTarget()`), as the [Bloqueur] makes itself the new target (7.1.2.1); with no
 * attack in progress, or a card no longer on the field, nothing changes (1.3.2). Any other owner is a gap.
 *
 * <a id="choisir"></a>
 * **« Select up to 1 of your opponent's Characters … »** — the verb `choose` of cards of the field (no `from`, no value
 * `chosen`), 8.4.4 « choisissez »: the player of the effect designates them like any target, and nothing happens to
 * them; what was designated is kept for the anaphora of the instructions after it (« The selected Character cannot
 * attack … »). A `choose` of a zone (`from`) or of a value (« Choose a cost ») is not this form.
 */
#[Draft]
final class FieldVerbForms
{
    public const array VERBS = ['ko', 'rest', 'set_active', 'give_modifier', self::SET_VALUE, self::RETURN,
        self::PLACE, self::CHOOSE, self::RETARGET];
    /** [Changer la cible](#changer-la-cible) — the attack in progress aimed at the card designated. */
    public const string RETARGET = 'change_attack_target';
    public const string RETURN = 'return';
    public const string PLACE = 'place';
    public const string CHOOSE = 'choose';
    public const string TRASH = 'trash';
    /** `LifeVerbForms#ajouter-a-la-vie` — a Character of the field added to its owner's Life. */
    public const string ADD = 'add';
    public const string GAINS = 'gains';
    public const string BECOMES = 'becomes';
    public const string SET_VALUE = 'set_value';
    /** The predicates that act on a card of the field with no verb. */
    public const array PREDICATES = [self::GAINS, self::BECOMES];
    /**
     * 4.9.2, 4.9.2.1, 4.9.2.2 — the characteristics a resolved effect FIXES (`Instruction.value`, schema 1.7): a base
     * power or a base cost, the printed number replaced while the effect lasts (`Effect/DerivedValue`, the highest of
     * several). « Set the power to N » (4.12.1) and a counter are not read here.
     */
    public const array FIXED = ['base_power' => 'base_power', 'base_cost' => 'base_cost'];

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target'];

    /** `$instruction` is one of this class' (`VERBS`, or the predicate `gains` with no verb): its gap, or null. */
    public static function gap(Node $instruction): ?string
    {
        $verb = self::verb($instruction);
        $modifies = in_array($verb, ['give_modifier', self::GAINS], true);
        $sets = in_array($verb, [self::SET_VALUE, self::BECOMES], true);
        $read = match (true) {
            $modifies => [...self::INSTRUCTION, 'predicate', 'modifier', 'grants', 'duration'],
            $sets => [...self::INSTRUCTION, 'predicate', 'value', 'duration'],
            self::RETURN === $verb, self::PLACE === $verb => [...self::INSTRUCTION, 'to'],
            self::ADD === $verb => [...self::INSTRUCTION, 'to', 'state'],
            default => self::INSTRUCTION,
        };
        $extra = array_values(array_diff($instruction->filled(), $read));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `%s`', implode('`, `', $extra), $verb);
        }
        $target = $instruction->node('target');
        if (null === $target) {
            return sprintf('`%s` sans cible', $verb);
        }
        $target = self::RETARGET === $verb ? self::retargetSelector($target) : $target;
        $read = OneOf::is($target) ? self::oneOfGap($target, $verb) : FieldTargets::gap($target, $verb);
        $form = $read ?? match ($verb) {
            'ko' => self::characters($target),
            self::RETARGET => self::retargeted($target),
            self::RETURN, self::PLACE => self::returned($instruction, $target),
            self::ADD => LifeVerbForms::fieldGap($instruction, $target),
            default => null,
        };

        if (null !== $form || $sets) {
            return $form ?? self::fixed($instruction, $verb);
        }

        return $modifies ? self::modification($instruction, $verb) : null;
    }

    /** The verb, or `gains` for the predicate alone. */
    public static function verb(Node $instruction): string
    {
        return $instruction->string('verb') ?? (string) $instruction->string('predicate');
    }

    /**
     * The modifications the instruction gives, read: `[ModifiedValue value, signed amount]` for its modifier, then
     * each keyword granted, then the base it fixes (`[ModifiedValue value, number]`, 4.9.2).
     *
     * @return array{modifier: array{0: string, 1: int}|null, grants: list<string>, duration: EffectDuration,
     *     value: array{0: string, 1: int}|null}
     */
    public static function reading(Node $instruction): array
    {
        $modifier = $instruction->node('modifier');
        $kind = $modifier?->string('modifier');

        return [
            'modifier' => null === $kind ? null : [str_starts_with($kind, 'power') ? 'power' : 'cost',
                (int) $modifier->int('value')],
            'grants' => array_map(
                static fn (Node $grant): string => (string) $grant->string('keyword'),
                $instruction->nodes('grants'),
            ),
            'duration' => EffectDuration::from((string) $instruction->string('duration')),
            'value' => self::value($instruction),
        ];
    }

    /**
     * 4.9.2.1, 4.9.2.2 — the base fixed and its number (`Instruction.value`), or null.
     *
     * @return array{0: string, 1: int}|null
     */
    private static function value(Node $instruction): ?array
    {
        $value = $instruction->node('value');
        $fixed = self::FIXED[(string) $value?->string('characteristic')] ?? null;

        return null === $fixed || null === $value?->int('value') ? null : [$fixed, (int) $value->int('value')];
    }

    /** What keeps « … base power becomes N during this turn » from being applied, or null. */
    private static function fixed(Node $instruction, string $verb): ?string
    {
        $value = $instruction->node('value');
        $characteristic = (string) $value?->string('characteristic');
        $extra = array_diff($value?->filled() ?? [], ['characteristic', 'value']);
        $copied = CopiedPower::handles($instruction); // CopiedPower#la-puissance-copiee: read at the resolution
        if ($copied && null !== CopiedPower::gap($instruction)) {
            return CopiedPower::gap($instruction);
        }
        if ((!$copied && null === self::value($instruction)) || [] !== $extra) {
            return sprintf('valeur fixée `%s` sur `%s`', '' === $characteristic ? '?' : $characteristic, $verb);
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return sprintf('durée absente sur `%s`', $verb);
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }

    /**
     * 10.2.1.2 — « mettre KO » takes a Character card from the Character area; a Stage alone is placed in the trash
     * ([le K.O. d'un Lieu](#ko-d-un-lieu), ADR 0346).
     */
    private static function characters(Node $target): ?string
    {
        $categories = $target->strings('categories');

        return null !== $target->string('refersTo') || in_array($categories, [['character'], ['stage']], true)
            ? null
            : sprintf('cible `%s` de `ko`', implode('`, `', $categories));
    }

    /**
     * [Changer la cible](#changer-la-cible) — the attack has ONE target (7.1.1.2): a selector printed with no quantity
     * (« to your [Eustass"Captain"Kid] with 5000 base power or more ») designates one card; several branches
     * (`OneOf#une-des-branches`) designate one among them.
     */
    public static function retargetSelector(Node $target): Node
    {
        if (OneOf::is($target) || null !== $target->string('refersTo')) {
            return $target;
        }
        $data = $target->data;
        $data['quantity'] ??= ['quantity' => 'exactly_n', 'value' => 1];

        return new Node($data);
    }

    /** `OneOf#une-des-branches` — the branches read as one card among them, each a target of `$verb`. */
    private static function oneOfGap(Node $target, string $verb): ?string
    {
        $gap = OneOf::gap($target);
        foreach ($target->nodes(OneOf::FIELD) as $branch) {
            $gap ??= FieldTargets::gap($branch, $verb);
        }

        return $gap;
    }

    /** [Changer la cible](#changer-la-cible) — the player's own Leader or Character, or the gap. */
    private static function retargeted(Node $target): ?string
    {
        $branches = OneOf::is($target) ? $target->nodes(OneOf::FIELD) : [$target];
        foreach ($branches as $branch) {
            $own = null !== $branch->string('refersTo') || in_array($branch->string('owner'), ['your', 'this'], true);
            $categories = $branch->strings('categories');
            $cards = null !== $branch->string('refersTo') || [] === array_diff($categories, ['leader', 'character',
                'character_card', 'card', 'leader_or_character']);
            if (!$own || !$cards) {
                return 'cible d\'un `change_attack_target` hors de son Leader et de ses Personnages';
            }
        }

        return null;
    }

    /** [Le K.O. d'un Lieu](#ko-d-un-lieu) — `ko` of a selector of Stages only, no anaphora (ADR 0346). */
    public static function stageKnockedOut(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return 'ko' === $instruction->string('verb') && null === $instruction->string('predicate')
            && null === $target?->string('refersTo') && ['stage'] === $target?->strings('categories');
    }

    /** [Placer](#placer) — `place` of a card of the field: no `from`, a selector that is no anaphora of a search. */
    public static function placedFromField(Node $instruction): bool
    {
        $target = $instruction->node('target');
        $categories = $target?->strings('categories') ?? [];

        return self::PLACE === $instruction->string('verb') && null === $instruction->node('from')
            && null === $target?->string('refersTo') && [] !== $categories
            && [] === array_diff($categories, ['character', 'stage', 'leader', 'leader_or_character', 'card']);
    }

    /**
     * [Défausser du terrain](#defausser-du-terrain) — `trash` of a card of the field: no `from`, a selector of
     * Characters or Stages that is no anaphora (an anaphora of a `trash` is a search's, `SearchForms#le-choisi`).
     */
    public static function trashedFromField(Node $instruction): bool
    {
        $target = $instruction->node('target');
        $categories = $target?->strings('categories') ?? [];

        return self::TRASH === $instruction->string('verb') && null === $instruction->node('from')
            && null === $target?->string('refersTo') && [] !== $categories
            && [] === array_diff($categories, ['character', 'stage']);
    }

    /** [Choisir](#choisir) — `choose` of cards of the field: no `from`, no value chosen, a selector. */
    public static function chosenOnField(Node $instruction): bool
    {
        return self::CHOOSE === $instruction->string('verb') && null === $instruction->node('from')
            && null === $instruction->string('chosen') && null !== $instruction->node('target');
    }

    /**
     * [Placer](#placer) — whether the cards a `return` or a `place` to the bottom of the deck designates are placed in
     * the order of their selection: several of the player's own.
     */
    public static function ordered(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return in_array($instruction->string('verb'), [self::RETURN, self::PLACE], true)
            && ZoneKind::Deck === self::destination($instruction) && null !== $target && self::several($target)
            && in_array($target->string('owner'), ['your', 'this'], true);
    }

    /** Whether the selector may designate more than one card: « all », or a number above one. */
    private static function several(Node $target): bool
    {
        $quantity = $target->node('quantity');

        return 'all' === $quantity?->string('quantity') || (int) $quantity?->int('value') > 1;
    }

    /**
     * `return` (`FieldVerbs#renvoyer`) — a Character or a Stage of the field (a Leader never leaves its area), to its
     * OWNER's hand, or to the bottom of its owner's deck; any other destination is named.
     */
    public static function destination(Node $instruction): ?ZoneKind
    {
        $to = $instruction->node('to');
        $order = in_array($to?->string('order'), [null, 'any_order'], true)
            && in_array($to?->string('orderBy'), [null, 'owners'], true); // 3.1.7: the owner's, printed or not
        $owners = in_array($to?->string('owner'), ['owners', 'your'], true) && $order
            && [] === array_diff($to->filled(), ['zone', 'owner', 'position', 'order', 'orderBy', 'source']);

        return match (true) {
            $owners && 'hand_zone' === $to->string('zone') && null === $to->string('position') => ZoneKind::Hand,
            $owners && 'deck_zone' === $to->string('zone') && 'bottom' === $to->string('position') => ZoneKind::Deck,
            default => null,
        };
    }

    private static function returned(Node $instruction, Node $target): ?string
    {
        if (ZoneAlternatives::is($instruction, 'to')) { // Destinations#destination-alternative: every branch read
            foreach (ZoneAlternatives::branches($instruction, 'to') as $branch) {
                $gap = self::returned($branch, $target);
                if (null !== $gap) {
                    return $gap;
                }
            }

            return null;
        }
        $categories = $target->strings('categories');
        $verb = (string) $instruction->string('verb');
        if (null === $target->string('refersTo') && !in_array($categories, [['character'], ['stage']], true)) {
            return sprintf('cible `%s` de `%s`', implode('`, `', $categories), $verb);
        }
        $to = $instruction->node('to');
        $theirs = !in_array($target->string('owner'), ['your', 'this'], true) || null !== $target->string('refersTo');
        if (ZoneKind::Deck === self::destination($instruction) && self::several($target) && $theirs
            && !OwnersOrder::handles($instruction)) { // OwnersOrder: each owner orders theirs
            return 'plusieurs cartes rangées au deck de leur propriétaire adverse (3.1.7)';
        }
        if ('your' === $to?->string('owner') && $theirs) {
            return sprintf('`%s` vers le deck ou la main du joueur de cartes qui peuvent être adverses', $verb);
        }

        return null !== self::destination($instruction) ? null : sprintf(
            '`%s` vers `%s` `%s` `%s`',
            $verb,
            $to?->string('zone') ?? '?',
            $to?->string('position') ?? '-',
            $to?->string('order') ?? '-',
        );
    }

    private static function modification(Node $instruction, string $verb): ?string
    {
        $modifier = $instruction->node('modifier');
        $grants = $instruction->nodes('grants');
        if (null === $modifier && ([] === $grants || 'give_modifier' === $verb)) {
            return sprintf('`%s` sans modificateur', $verb);
        }
        if (null !== $modifier) {
            $kind = (string) $modifier->string('modifier');
            // « that card gains an ADDITIONAL +2000 power »: one more modification of the card, as any other (4.1.1).
            $extra = array_diff($modifier->filled(), ['id', 'resolved', 'source', 'modifier', 'value', 'additional']);
            if (!in_array($kind, ['power_increase', 'power_decrease', 'cost_increase', 'cost_decrease'], true)
                || [] !== $extra) {
                return sprintf('modificateur `%s`', $kind);
            }
            if (null === $modifier->int('value')) {
                return 'valeur calculée d\'un modificateur (`Count`)';
            }
        }
        foreach ($grants as $grant) {
            $keyword = (string) $grant->string('keyword');
            $plain = [] === array_diff($grant->filled(), ['id', 'resolved', 'source', 'keyword']);
            if (null === EffectKeyword::tryFrom($keyword) || !$plain) {
                return sprintf('mot-clef accordé `%s`', $keyword);
            }
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return sprintf('durée absente sur `%s`', $verb);
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }
}

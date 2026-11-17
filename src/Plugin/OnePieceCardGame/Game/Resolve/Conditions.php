<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.10.1, 8.3.3 — the « si » of an instruction (`Instruction.condition`), read on the state at the moment its clause
 * is reached. A condition is a leaf or an `and` / `or` of conditions (`document/ast/schema.md`).
 *
 * <a id="les-feuilles"></a>
 * The leaves this engine evaluates, and only them — any other is a gap (`gap()`), and the effect is skipped:
 * - **a player HAS a number of cards** (`self_player has 2 or less life_card`): the subject a player (`self_player` is
 *   the player of the effect, 8.4.4.3), the object a selector counted with no filter — `life_card` (the Life, 3.10),
 *   `character` (the Character area, 3.7), `card` in a named zone of that player (hand, trash, deck, Life), `don_card`
 *   on the field (every DON!! not in the DON!! deck, 3.1.2); its comparison `or_less`, `or_more`, or none (exactly);
 * - **your Leader HAS an attribute or a type** (`your leader has attribute=sagesse`, `type={X}`): the attribute
 *   (2.5) among the printed ones, the type (2.4) equal to one printed on the English face, the artefact's references
 *   being English (ADR 0208).
 * - **an `is`**: the existence of a Character on the field and the Leader's name, `IsConditions`'.
 * A leaf may be `negated`.
 */
#[Draft]
final readonly class Conditions
{
    private const array COUNTED = ['life_card', 'character', 'card', 'don_card'];

    private IsConditions $is;

    /** `$field`: what reads an existence condition (`IsConditions`); with none, an existence is a gap. */
    public function __construct(private PrintedCards $cards, ?FieldFilters $field = null)
    {
        $this->is = new IsConditions($cards, $field);
    }

    public function gap(Node $condition): ?Gap
    {
        $operator = $condition->string('operator');
        if (null !== $operator) {
            return $this->operandsGap($condition, $operator);
        }
        $node = $condition->id();
        $read = ['id', 'resolved', 'source', 'subject', 'predicate', 'object', 'negated'];
        $extra = array_diff($condition->filled(), $read);
        if ([] !== $extra) {
            return Gap::engine(sprintf('champ `%s` d\'une condition', implode('`, `', $extra)), $node);
        }
        $predicate = $condition->string('predicate');
        if ('is' === $predicate) {
            return $this->is->gap($condition);
        }
        if ('has' !== $predicate) {
            return Gap::engine(sprintf('condition `%s`', $predicate ?? 'sans prédicat'), $node);
        }

        return null !== $this->player($condition) ? $this->countGap($condition) : $this->leaderGap($condition);
    }

    public function holds(GameState $state, int $seat, Node $condition): bool
    {
        $operator = $condition->string('operator');
        if (null !== $operator) {
            $values = array_map(
                fn (Node $operand): bool => $this->holds($state, $seat, $operand),
                $condition->nodes('operands'),
            );

            return 'and' === $operator ? !in_array(false, $values, true) : in_array(true, $values, true);
        }
        $player = $this->player($condition);
        $held = match (true) {
            'is' === $condition->string('predicate') => $this->is->holds($state, $seat, $condition),
            null === $player => $this->leaderHas($state, $seat, $condition),
            default => $this->counts($state, $seat, $player, $condition),
        };

        return $held !== (true === ($condition->data['negated'] ?? false));
    }

    private function operandsGap(Node $condition, string $operator): ?Gap
    {
        if (!in_array($operator, ['and', 'or'], true)) {
            return Gap::engine(sprintf('opérateur `%s` d\'une condition', $operator), $condition->id());
        }
        foreach ($condition->nodes('operands') as $operand) {
            $gap = $this->gap($operand);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /** `self_player` or `opponent_player` when the subject is a player, null otherwise. */
    private function player(Node $condition): ?string
    {
        $categories = $condition->node('subject')?->strings('categories') ?? [];

        return 1 === count($categories) && in_array($categories[0], ['self_player', 'opponent_player'], true)
            ? $categories[0]
            : null;
    }

    private function countGap(Node $condition): ?Gap
    {
        $object = $condition->node('object');
        $node = $condition->id();
        $subjectKeys = array_diff(
            $condition->node('subject')?->filled() ?? [],
            ['id', 'resolved', 'source', 'categories'],
        );
        if (null === $object || [] !== $subjectKeys) {
            return Gap::engine('condition « a » sans sélecteur compté', $node);
        }
        $categories = $object->strings('categories');
        if (1 !== count($categories) || !in_array($categories[0], self::COUNTED, true)) {
            return Gap::engine(sprintf('compte de `%s` dans une condition', implode('`, `', $categories)), $node);
        }
        $extra = array_diff($object->filled(), ['id', 'resolved', 'source', 'quantity', 'categories', 'zone']);
        if ([] !== $extra) {
            return Gap::engine(sprintf('`%s` d\'un sélecteur compté', implode('`, `', $extra)), $node);
        }
        $owner = $object->node('zone')?->string('owner');
        $own = 'self_player' === $this->player($condition) ? 'your' : 'their';
        $counted = $this->zoneCounted($categories[0], $object->node('zone'));
        if (null === $counted || !in_array($owner, [null, $own], true)) {
            return Gap::engine(sprintf('zone du compte de `%s`', $categories[0]), $node);
        }
        $quantity = $object->node('quantity');
        $comparator = $quantity?->string('comparator');
        if ('exactly_n' !== $quantity?->string('quantity') || null === $quantity->int('value')
            || !in_array($comparator, [null, 'or_less', 'or_more'], true)) {
            return Gap::engine('quantité d\'un sélecteur compté', $node);
        }

        return null;
    }

    /** The zone the count reads (`field` for the DON!! on the field), or null when this engine does not read it. */
    private function zoneCounted(string $category, ?Node $zone): ?string
    {
        $named = $zone?->string('zone');

        return match ($category) {
            'life_card' => null === $zone ? ZoneKind::Life->value : null,
            'character' => null === $zone ? ZoneKind::Character->value : null,
            'don_card' => 'field' === $named ? 'field' : null,
            default => match ($named) {
                'hand_zone' => ZoneKind::Hand->value,
                'trash_zone' => ZoneKind::Trash->value,
                'deck_zone' => ZoneKind::Deck->value,
                'life_zone' => ZoneKind::Life->value,
                default => null,
            },
        };
    }

    private function counts(GameState $state, int $seat, string $player, Node $condition): bool
    {
        $object = $condition->node('object') ?? throw new \LogicException('A count condition has its object.');
        $category = $object->strings('categories')[0];
        $zone = $this->zoneCounted($category, $object->node('zone'));
        $side = $state->seat('self_player' === $player ? $seat : 1 - $seat);
        $count = 'field' === $zone
            ? count($side->dons) - count($side->donsIn(DonState::Deck))
            : $side->zone(ZoneKind::from((string) $zone))->count();
        $quantity = $object->node('quantity') ?? throw new \LogicException('A count condition has its quantity.');
        $value = (int) $quantity->int('value');

        return match ($quantity->string('comparator')) {
            'or_less' => $count <= $value,
            'or_more' => $count >= $value,
            default => $count === $value,
        };
    }

    private function leaderGap(Node $condition): ?Gap
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $node = $condition->id();
        $subjectKeys = array_diff($subject?->filled() ?? [], ['id', 'resolved', 'source', 'categories', 'owner']);
        if (null === $subject || ['leader'] !== $subject->strings('categories') || 'your' !== $subject->string('owner')
            || [] !== $subjectKeys) {
            return Gap::engine('sujet d\'une condition « a »', $node);
        }
        $filter = $object?->string('filter');
        if (null === $object || !in_array($filter, ['attribute', 'type'], true)
            || [] !== array_diff($object->filled(), ['filter', 'value', 'resolved', 'source'])) {
            return Gap::engine(sprintf('filtre `%s` dans une condition', $filter ?? 'sans filtre'), $node);
        }

        return null === $this->wanted($condition) ? Gap::engine('valeur d\'un filtre de condition', $node) : null;
    }

    /** The attribute id or the English type text the condition asks the Leader for. */
    private function wanted(Node $condition): ?string
    {
        $value = $condition->node('object')?->node('value');

        return 'attribute' === $condition->node('object')?->string('filter')
            ? $value?->string('attribute')
            : ('type' === $value?->string('reference') ? $value->string('text') : null);
    }

    private function leaderHas(GameState $state, int $seat, Node $condition): bool
    {
        $leader = $state->seat($seat)->zone(ZoneKind::Leader)->cards[0] ?? null;
        if (null === $leader) {
            return false;
        }
        $printed = $this->cards->card($leader->cardNumber);
        $wanted = (string) $this->wanted($condition);

        return 'attribute' === $condition->node('object')?->string('filter')
            ? in_array($wanted, $printed->attributes, true)
            : in_array($wanted, $printed->types, true);
    }
}

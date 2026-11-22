<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;

/**
 * **The selectors an anaphora may take up, in printed order** (one-piece E4/2.4,
 * `document/ast/instruction.md#anaphores`): the targets and recipients of the instructions read so far in the effect,
 * each with the verb that read it. Immutable: every read returns a new scope, which the caller hands to the next
 * clause of the same effect.
 *
 * **The rule**: `the rest` (`rest_of_cards`) takes the latest target of a `look_at`, else of a `reveal` — the cards
 * looked at or revealed —; `it`, `them`, `they` (`pronoun`) and `that card`, `those cards` (`demonstrative`) take
 * the LATEST selector of the scope. A player (`self_player`, `opponent_player`) is never the referent of a card, nor
 * is a count or a condition's object (they never enter the scope); the one anaphora that takes up a player is a
 * pronoun ACTOR (`If your opponent has 9 or more cards in their hand, they trash 4 cards`, E4/3.1.1): it takes the
 * latest selector of the scope, players included. After an ALTERNATIVE, a pronoun takes up the alternative itself —
 * what the option applied designated (schema 1.5) — when every option has a card target. A referent that is itself
 * an anaphora is followed to its own referent, so that `refersTo` always names a selector that designates something. No candidate: the anaphora stays
 * open (`refersTo: null`), and the caller is told.
 */
final readonly class AnaphoraScope
{
    private const PLAYERS = ['self_player', 'opponent_player'];
    private const REST_VERBS = ['look_at', 'reveal'];
    /** The owner of the card itself (`this Character`): what a demonstrative never takes up (E4/5.1.27, ADR 0274). */
    private const THIS = 'this';

    /**
     * @param list<array{id: string, verb: ?string, referent: ?string, player?: bool, self?: bool}> $candidates a
     *     `null` referent closes the ones before it (an alternative none of whose options it can name, E4/2.4.2); a
     *     player is a candidate for a pronoun actor only; the card itself (`self`) is not one for a demonstrative
     */
    public function __construct(private array $candidates = [])
    {
    }

    /**
     * The scope with a selector added after the others: an instruction's target or recipient.
     *
     * @param array<string, mixed> $selector
     */
    public function with(array $selector, ?string $verb): self
    {
        $id = (string) $selector['id'];
        if (array_intersect((array) ($selector['categories'] ?? []), self::PLAYERS) !== []) {
            return new self([...$this->candidates, ['id' => $id, 'verb' => null, 'referent' => $id, 'player' => true]]);
        }
        $referent = \is_string($selector['refersTo'] ?? null) ? $selector['refersTo'] : $id;

        return new self([...$this->candidates, ['id' => $id, 'verb' => $verb, 'referent' => $referent,
            'self' => ($selector['owner'] ?? null) === self::THIS]]);
    }

    /**
     * The scope with an instruction's selectors added, target first; for an ALTERNATIVE (E4/2.4.2), those of each
     * option in turn.
     *
     * @param array<string, mixed> $instruction
     */
    public function withInstruction(array $instruction): self
    {
        $scope = $this;
        $verb = \is_string($instruction['verb'] ?? null) ? $instruction['verb'] : null;
        foreach (['target', 'recipient'] as $field) {
            $selector = $instruction[$field] ?? null;
            if (!\is_array($selector)) {
                continue;
            }
            // The effect of a card (`CardEffect`) designates no card: an anaphora never takes it up — it takes up the
            // CARD whose effect it is (« negate the effect of up to 1 of … Characters …, and K.O. **it** », E4/5.1.2).
            $selector = \array_key_exists('of', $selector) ? $selector['of'] : $selector;
            $scope = \is_array($selector) ? $scope->with($selector, $verb) : $scope;
        }

        return $scope;
    }

    /**
     * The scope with a condition's subjects added (`If your Character … would be K.O.'d, … give that Character …`):
     * a subject that designates cards is a referent for what follows the condition; its object, a count or a filter,
     * never is.
     *
     * @param array<string, mixed> $condition
     */
    public function withCondition(array $condition): self
    {
        $scope = $this;
        foreach (\is_array($condition['operands'] ?? null) ? $condition['operands'] : [$condition] as $leaf) {
            if (\is_array($leaf['operands'] ?? null)) {
                $scope = $scope->withCondition($leaf);
            } elseif (\is_array($leaf['subject'] ?? null)) {
                $scope = $scope->with($leaf['subject'], null);
            }
        }

        return $scope;
    }

    /**
     * The options of an ALTERNATIVE (E4/2.4.2) resolved in order, each in the scope grown by the options before it
     * (« return it … or place **it** … »): the container, the anaphoras left open, the scope after every option. An
     * option is resolved when it was read whole and its anaphoras found their referents. What follows the alternative
     * finds no referent in it: the scope after it ends on a candidate without referent.
     *
     * @param array<string, mixed>                                    $container
     * @param list<array{array<string, AnaphoraKind>, bool}> $options each option's anaphoras and whether it was read
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>, self}
     */
    public function resolveOptions(array $container, array $options): array
    {
        $scope = $this;
        $open = [];
        foreach ($options as $k => [$anaphora, $read]) {
            [$option, $left] = $scope->resolve($container['choices'][$k][0], $anaphora);
            $option['resolved'] = $read && $left === [] && !isset($option['_unparsed']);
            $container['choices'][$k][0] = $option;
            $open += $left;
            $scope = $scope->withInstruction($option);
        }
        // After the alternative, a pronoun designates whichever option was applied: the alternative itself (schema
        // 1.5), when every option has a card target; else nothing names it.
        $id = (string) $container['id'];
        $after = new self([...$this->candidates, ['id' => $id, 'verb' => null,
            'referent' => self::designates($container) ? $id : null]]);

        return [$container, $open, $after];
    }

    /**
     * The identifier an anaphora of this kind takes up, or `null` when the scope has none for it; a pronoun ACTOR
     * takes a player as well.
     */
    public function referent(AnaphoraKind $kind, bool $actor = false): ?string
    {
        $players = $actor && $kind === AnaphoraKind::Pronoun;
        $candidates = array_values(array_filter(
            array_reverse($this->candidates),
            static fn (array $candidate): bool => ($players || !($candidate['player'] ?? false))
                && !($kind === AnaphoraKind::Demonstrative && ($candidate['self'] ?? false)),
        ));
        if ($kind !== AnaphoraKind::Rest) {
            return $candidates[0]['referent'] ?? null;
        }
        foreach (self::REST_VERBS as $verb) {
            foreach ($candidates as $candidate) {
                if ($candidate['verb'] === $verb) {
                    return $candidate['referent'];
                }
            }
        }

        return null;
    }

    /**
     * Fills `refersTo` of every anaphora of a node (at any depth: a target, a condition's subject), returning the
     * node and the anaphoras left open.
     *
     * @param array<string, mixed>        $node
     * @param array<string, AnaphoraKind> $anaphora selector id => kind
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>}
     */
    public function resolve(array $node, array $anaphora): array
    {
        $open = [];
        $referents = [];
        foreach ($anaphora as $id => $kind) {
            $referent = $this->referent($kind, str_ends_with((string) $id, '.actor'));
            $referent === null ? $open[$id] = $kind : $referents[$id] = $referent;
        }

        return [self::fill($node, $referents), $open];
    }

    /**
     * Whether every option of an alternative opens on an instruction whose target designates cards: a selector,
     * neither a player nor the effect of a card.
     *
     * @param array<string, mixed> $container
     */
    private static function designates(array $container): bool
    {
        foreach ((array) $container['choices'] as $option) {
            $target = \is_array($option) ? ($option[0]['target'] ?? null) : null;
            if (!\is_array($target) || !\array_key_exists('refersTo', $target)
                || array_intersect((array) ($target['categories'] ?? []), self::PLAYERS) !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<mixed>          $node
     * @param array<string, string> $referents
     *
     * @return array<mixed>
     */
    private static function fill(array $node, array $referents): array
    {
        if (isset($node['id']) && \is_string($node['id']) && isset($referents[$node['id']])
            && \array_key_exists('refersTo', $node)) {
            $node['refersTo'] = $referents[$node['id']];
        }
        foreach ($node as $key => $value) {
            if (\is_array($value)) {
                $node[$key] = self::fill($value, $referents);
            }
        }

        return $node;
    }
}

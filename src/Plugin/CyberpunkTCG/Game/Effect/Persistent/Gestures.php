<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\Effect\TurnMark;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-gestes"></a>
 * **What a persistent line changes in a gesture of the turn** — cyberpunk E8/2.23.4, 10.22: read at each reading by
 * the gesture it changes, never stored, through [`Persistents::active()`](Persistents.php#le-lecteur):
 *
 * - **a fight won** (`win_fight`, 11.4.1.4: « This Unit wins all fights against CORPO Units »): it wins whatever the
 *   powers, the opposing Unit loses (11.4.1.1.1) — read by `Turn\Fight` (FAQ A133); a winner of power 0 still
 *   defeats nobody (11.4.2.3.2, FAQ A136);
 * - **a block forbidden** (`block` `cannot`, passive: « If you have less ☆ than a Rival, this Unit can't be
 *   blocked »): no Unit may use {Blocker} on its attack, its condition read when the block is offered (FAQ A183);
 * - **a call for free** (`call`, « During your turn, you may Call a Legend for free »): the €$ of the call of a Legend
 *   in its controller's turn is 0, once per turn still (11.14.2, FAQ A209);
 * - **the first card of a kind each turn played cheaper** (`play`, « Play your first CYBERWARE Gear each turn for -3
 *   €$, to a minimum of 1 €$ »): on the €$ to pay, never on the cost (FAQ A282), not refused (A281), in either turn
 *   (A280). « First » is the first one played this turn, Viktor in play or not, as « the first time … each turn »
 *   counts (FAQ A121): [`played()`](#joue) writes the line's mark (`effects.oncePerTurn`) for every copy its player
 *   has, whatever its zone.
 *
 * <a id="le-prochain-program"></a>
 * And **the next Program played cheaper** (E8/2.23.4, Alt Cunningham: « Your next Program this turn plays for -1 €$
 * for each friendly min Gig, to a minimum of 1 €$ »): an effect with a duration its handler writes for its controller
 * (`effects.lasting`, no card, the reduction counted at the resolution in `amount` — FAQ A41), all of them together
 * held to their minimum (A40), spent by the next Program its controller plays, from any zone (A39).
 */
final class Gestures
{
    /** @var \WeakMap<Abilities, array<string, list<array{0: AbilityLine, 1: Effect}>>>|null by card */
    private static ?\WeakMap $firsts = null;

    private static ?Handlers $handlers = null;

    public function __construct(
        private readonly Abilities $abilities,
        private readonly CharacteristicsReader $cards,
        private readonly Persistents $persistents,
    ) {
    }

    /** The reader of a game whose characteristics carry the CardAst, `null` for the palier B (no effect at all). */
    public static function of(CharacteristicsReader $cards): ?self
    {
        return $cards instanceof AbilityCharacteristics
            ? new self($cards->abilities(), $cards, new Persistents($cards->abilities(), $cards))
            : null;
    }

    /** Whether the persistent instruction is one of the four forms [`PersistentForms`](PersistentForms.php) sends. */
    public static function reads(Effect $effect): bool
    {
        $fields = $effect->fields;
        $keys = array_keys($fields);

        return match ($effect->verb) {
            'win_fight' => [] === array_diff($keys, ['kind', 'verb', 'actor', 'target', 'text', 'condition'])
                && PersistentForms::self($fields['actor'] ?? null) && self::units($fields['target'] ?? null),
            'block' => [] === array_diff($keys, ['kind', 'verb', 'target', 'modality', 'passive', 'text', 'condition'])
                && 'cannot' === $effect->modality && true === ($fields['passive'] ?? null)
                && PersistentForms::self($fields['target'] ?? null),
            'call' => [] === array_diff($keys, ['kind', 'verb', 'target', 'free', 'duration', 'modality', 'text'])
                && true === ($fields['free'] ?? null) && 'during_your_turn' === ($fields['duration'] ?? null)
                && ['legend'] === ($fields['target']['types'] ?? null),
            'play' => self::first($effect),
            default => false,
        };
    }

    /** 11.4.1.4: whether `$unit` wins its fight against `$opposing` by an effect that says so. */
    public function winsFight(GameState $state, string $unit, string $opposing): bool
    {
        foreach ($this->persistents->active($state) as $active) {
            if ('win_fight' === $active->effect->verb && $unit === $active->self()
                && $this->tagged($state, $opposing, $active->effect->fields['target'] ?? [])) {
                return true;
            }
        }

        return false;
    }

    /** « this Unit can't be blocked », applying now to the attacking `$unit`. */
    public function unblockable(GameState $state, string $unit): bool
    {
        foreach ($this->persistents->active($state) as $active) {
            if ('block' === $active->effect->verb && 'cannot' === $active->effect->modality
                && $unit === $active->self()) {
                return true;
            }
        }

        return false;
    }

    /** The €$ `$seat` pays to call a Legend, printed `$cost` (11.14.1): 0 in its turn under « for free ». */
    public function callCost(GameState $state, int $seat, int $cost): int
    {
        if ($seat !== $state->activeSeat) {
            return $cost;
        }
        foreach ($this->persistents->active($state) as $active) {
            if ('call' === $active->effect->verb && $seat === $active->controller) {
                return 0;
            }
        }

        return $cost;
    }

    /** The €$ `$seat` pays to play `$card`, `$cost` already changed by the card's own lines (11.1.2.1). */
    public function playCost(GameState $state, int $seat, string $card, int $cost): int
    {
        foreach ($this->persistents->active($state) as $active) {
            $fields = $active->effect->fields;
            if ('play' === $active->effect->verb && $seat === $active->controller && $this->kind($card, $fields)
                && !self::marked($state, $active->source->card, $active->line->index, $seat)) {
                $cost = self::reduced($cost, (int) ($fields['costChange']['value'] ?? 0), $fields['minimum'] ?? null);
            }
        }
        if (CardType::Program !== $this->cards->characteristics($card)->type) {
            return $cost;
        }
        $change = 0;
        $minimum = null;
        foreach ($this->next($state, $seat) as [$lasting, $node]) {
            $change += (int) $lasting->amount;
            $minimum = \is_int($node->fields['minimum'] ?? null) ? $node->fields['minimum'] : $minimum;
        }

        return 0 === $change ? $cost : self::reduced($cost, $change, $minimum);
    }

    /**
     * <a id="joue"></a>
     * `$card` played by `$seat` (11.7): the mark of each « your first … each turn » line of its copies written, and the
     * effects on « your next Program » spent by a Program.
     */
    public function played(GameState $state, int $seat, string $card): GameState
    {
        $marks = $state->effects->oncePerTurn;
        $copies = array_unique(array_map(static fn ($one): string => $one->card, $state->seat($seat)->allCards()));
        foreach ($copies as $copy) {
            foreach ($this->firsts($copy) as [$line, $node]) {
                if ($this->kind($card, $node->fields) && !self::marked($state, $copy, $line->index, $seat)) {
                    $marks[] = new TurnMark($copy, $line->index, $seat, null, $state->turn);
                }
            }
        }
        $effects = $state->effects->withOncePerTurn($marks);
        if (CardType::Program === $this->cards->characteristics($card)->type) {
            $spent = array_map(static fn (array $next): LastingEffect => $next[0], $this->next($state, $seat));
            $effects = $effects->withLasting(array_values(array_filter(
                $effects->lasting,
                static fn (LastingEffect $lasting): bool => !\in_array($lasting, $spent, true),
            )));
        }

        return $state->withEffects($effects);
    }

    /** « Your next Program this turn plays for -1 €$ … »: the instruction the effect handler writes. */
    public static function nextProgram(Effect $node): bool
    {
        $actor = $node->fields['actor'] ?? null;

        return 'play' === $node->verb && \is_array($actor) && 'next' === ($actor['quantifier'] ?? null)
            && 'you' === ($actor['owner'] ?? null) && ['program'] === ($actor['types'] ?? null)
            && \is_int($node->fields['costChange']['value'] ?? null) && \is_int($node->fields['minimum'] ?? 1);
    }

    /** @return list<array{0: LastingEffect, 1: Effect}> the effects on « your next Program » of `$seat` */
    private function next(GameState $state, int $seat): array
    {
        $next = [];
        foreach ($state->effects->lasting as $lasting) {
            if ($lasting->controller !== $seat || [] !== $lasting->cards || null === $lasting->amount) {
                continue;
            }
            foreach ($this->abilities->abilities($lasting->source->card)->lines as $line) {
                $node = $line->index === $lasting->line && null !== $line->ability
                    ? Paths::node($line->ability, $lasting->at) : null;
                if (null !== $node && self::nextProgram($node)) {
                    $next[] = [$lasting, $node];
                }
            }
        }

        return $next;
    }

    private static function first(Effect $effect): bool
    {
        $fields = $effect->fields;
        $target = $fields['target'] ?? null;

        return [] === array_diff(array_keys($fields), ['kind', 'verb', 'target', 'costChange', 'minimum', 'frequency',
            'text'])
            && 'each_turn' === ($fields['frequency'] ?? null) && \is_int($fields['costChange']['value'] ?? null)
            && \is_int($fields['minimum'] ?? 0) && \is_array($target) && 'first' === ($target['quantifier'] ?? null)
            && 'you' === ($target['owner'] ?? null) && 1 === \count((array) ($target['types'] ?? []))
            && [] === array_diff(array_keys($target), ['quantifier', 'owner', 'tags', 'types', 'text']);
    }

    /** « CORPO Units »: Units, by their Tags or not — every fighter is a Unit (4.2.1). */
    private static function units(mixed $target): bool
    {
        return \is_array($target) && ['unit'] === ($target['types'] ?? null)
            && [] === array_diff(array_keys($target), ['tags', 'types', 'allegianceByRule', 'text']);
    }

    /** @param array<mixed> $target */
    private function tagged(GameState $state, string $piece, array $target): bool
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $piece) {
                    return self::tags($target, $this->cards->characteristics($card->card)->tags);
                }
            }
        }

        return false;
    }

    /**
     * Whether the card played is of the kind « your first CYBERWARE Gear » names: its type and its Tags.
     *
     * @param array<mixed> $fields
     */
    private function kind(string $card, array $fields): bool
    {
        $target = (array) ($fields['target'] ?? []);
        $printed = $this->cards->characteristics($card);

        return [strtolower($printed->type->value)] === ($target['types'] ?? null)
            && self::tags($target, $printed->tags);
    }

    /**
     * Whether the printed `$tags` carry every Tag the target names — the CardAst writes them as printed in the text
     * (`CORPO`), the corpus as its list does (`Corpo`): compared without case, as `PieceFilter` does.
     *
     * @param array<mixed> $target
     * @param list<string> $tags
     */
    private static function tags(array $target, array $tags): bool
    {
        $named = array_map(
            static fn (mixed $tag): string => mb_strtolower(\is_string($tag) ? $tag : ''),
            (array) ($target['tags'] ?? []),
        );

        return [] === array_diff($named, array_map('mb_strtolower', $tags));
    }

    /** 11.1.2.1: the €$ to pay changed by `$change`, never under `$minimum` (nor what it was, if it was less) nor 0. */
    private static function reduced(int $cost, int $change, mixed $minimum): int
    {
        $changed = $cost + $change;

        return \is_int($minimum) ? max(min($cost, $minimum), $changed) : max(0, $changed);
    }

    private static function marked(GameState $state, string $card, int $line, int $seat): bool
    {
        foreach ($state->effects->oncePerTurn as $mark) {
            if ($mark->card === $card && $mark->line === $line && $mark->seat === $seat && null === $mark->about
                && $mark->turn === $state->turn) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{0: AbilityLine, 1: Effect}> the executed « your first … each turn » lines of a card */
    private function firsts(string $card): array
    {
        self::$firsts ??= new \WeakMap();
        $byCard = self::$firsts[$this->abilities] ?? [];
        if (!isset($byCard[$card])) {
            $handlers = self::$handlers ??= Handlers::standard();
            $coverage = new EngineCoverage(new EngineCapabilities($handlers->capabilities(), $handlers));
            $found = [];
            foreach ($this->abilities->abilities($card)->lines as $line) {
                $executed = LineGenre::Persistent === $line->genre && 'executed' === $coverage->verdict($line)->state;
                foreach ($executed ? $line->ability->effects ?? [] : [] as $node) {
                    if ('play' === $node->verb && self::first($node)) {
                        $found[] = [$line, $node];
                    }
                }
            }
            $byCard[$card] = $found;
            self::$firsts[$this->abilities] = $byCard;
        }

        return $byCard[$card];
    }
}

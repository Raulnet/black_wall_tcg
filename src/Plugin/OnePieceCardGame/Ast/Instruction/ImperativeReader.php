<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **The one imperative reader of the plugin** (one-piece E4/2.5, moved and extended by E4/2.4,
 * `document/ast/instruction.md#imperatif`): an action written as an imperative → an `Instruction` node. The cost
 * parser (E4/2.5) reads each action of a cost with it; the instruction parser (E4/2.4) reads each imperative of a
 * clause with it, and the verb after a modal of a declarative (`cannot be K.O.'d`).
 *
 * It reads, in this order: the VERB — the longest form of `instructions` or of a keyword of role `instruction` at the
 * head of the span, a `{selector}` gap read by the selector parser (E4/2.3) —; the TARGET, a noun group; then, in any
 * order and once each, the COMPLEMENTS: a zone given by its direction (`from …` → `from`, `to …` / `at …` → `to`), a
 * RECIPIENT (`to` followed by a noun group that no zone follows), a modifier and its signed value (an indefinite
 * article may open it: `a +1000 Counter`), a duration, a card state (`… rested`), the effect keywords given
 * (`[Rush]`, `[Rush] and [Blocker]`) and a phase (`in your Refresh Phase`). It stops at the first token none of these
 * opens: what follows is the caller's.
 *
 * It does not read a condition, a choice or an anaphora's referent: the selector is returned with `refersTo: null` and
 * its kind in {@see ReadImperative::$anaphora}.
 */
final readonly class ImperativeReader
{
    /** The two entries the shared form `give` leads to, and what tells them apart (the lexicon's declaration). */
    private const GIVE_MODIFIER = 'give_modifier';
    private const GIVE_DON = 'give_don';
    private const DON_CARD = 'don_card';
    private const EFFECT_KEYWORD = 'effect_keyword';
    private const TREAT_NAME_AS = 'treat_name_as';
    private const SET_VALUE = 'set_value';
    /** The verb that EXCHANGES a characteristic between cards (`Instruction.swapped`, schema 1.9). */
    private const SWAP = 'swap';
    /** The verb of a choice: of cards, or (`Instruction.chosen`, schema 1.9) of a value. */
    private const CHOOSE = 'choose';
    private const ADDITIONAL = 'additional';
    /** The lexicon's forms that NAME a comparable filter without comparing it (schema 1.7). */
    private const CHARACTERISTIC = 'characteristic';
    /** The verb whose gap holds the card whose effect it invalidates (`negate the effect of {selector}`, 8.2.1.1). */
    private const NEGATE = 'negate';
    /** The predicate whose modifier a second modifier may follow, the predicate elided (E4/5.1.15). */
    private const GAINS = 'gains';
    private const NAME = 'name';
    /** The predicate id of a prohibition and the two quantities it tells apart (`predicates`, `selector`). */
    private const CANNOT = 'cannot';
    private const ANY_NUMBER = 'any_number';
    private const EACH = 'each';

    private CauseReader $causes;
    private ValueReader $values;
    private CardEffectTarget $effects;
    private LeaderOrCharacter $joined;
    private SharedClosing $closing;

    private PhaseReference $phases;

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
        $this->causes = new CauseReader($selectors, $vocabulary, $language);
        $this->values = new ValueReader($selectors, $vocabulary, $language);
        $this->effects = new CardEffectTarget($vocabulary);
        $this->joined = new LeaderOrCharacter($selectors, $vocabulary, $language);
        $this->closing = new SharedClosing($selectors, $vocabulary, $language);
        $this->phases = new PhaseReference($selectors, $vocabulary, $language);
    }

    /**
     * The cause at `$start` ({@see CauseReader}), read into the draft: its node, the text it could not represent in
     * `_unparsed`; whether one was read.
     */
    public function cause(TokenSpan $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        $read = $draft->cause === null ? $this->causes->read($stream, $start, $id, $section) : null;
        if ($read === null) {
            return false;
        }
        [$draft->cause, $draft->last, $left] = $read;
        array_push($draft->left, ...$left);

        return true;
    }

    /**
     * Reads the imperative whose verb opens at `$index`, or `null` when no verb form opens there.
     *
     * @param int $from where the instruction's source starts (`you may` when it opens it, else `$index`)
     */
    public function read(
        TokenSpan $stream,
        int $index,
        string $id,
        string $section,
        bool $optional,
        ?string $link,
        int $from,
    ): ?ReadImperative {
        $verb = $this->verbAt($stream, $index, $id, $section);
        if ($verb === null) {
            return null;
        }
        [$ids, $end, $target, $state] = $verb;
        $draft = new ImperativeDraft($end);
        $draft->state = $state;
        // A form with no gap that prints a number carries it (« deal 1 damage », schema 1.9): the amount, 4.6.2.2.
        $draft->amount = $target === null ? $this->vocabulary->amount($stream, $index, $end) : null;
        if ($target === null && \in_array(self::GIVE_DON, $ids, true) && $this->dative($stream, $draft, $id, $section)) {
            $this->complements($stream, $draft, $id, $section);
        } elseif ($target === null && $ids === [self::CHOOSE] && $this->chosenValue($stream, $draft)) {
            $this->complements($stream, $draft, $id, $section);
        } else {
            $this->complete($stream, $draft, $id, $section, $target);
        }
        if ($ids === [self::TREAT_NAME_AS]) {
            $this->named($stream, $draft, $target);
        }
        if ($ids === [self::SET_VALUE] && $target !== null) {
            $this->fixed($stream, $draft, $stream->skipSpace($index + 1), $end);
        }
        if ($ids === [self::SWAP] && $target !== null) {
            // « Swap the base power of the selected Characters with each other » (schema 1.9): what is exchanged.
            $draft->swapped = $this->vocabulary->match(self::CHARACTERISTIC, $stream, $stream->skipSpace($index + 1))[1]
                ?? null;
            $draft->resolved = $draft->resolved && $draft->swapped !== null;
        }
        if ($this->decide($ids, $draft) === null && \in_array(self::GIVE_MODIFIER, $ids, true)) {
            $this->sharedModifier($stream, $draft, $id, $section);
        }
        if ($ids === [self::NEGATE] && $target !== null && \is_array($draft->target)) {
            $words = $stream->skipSpace($index + 1);
            $this->effects->ofCard($draft, $stream->source($words, $stream->trimEnd($words, $end)));
        }

        return $this->node($stream, $draft, $this->decide($ids, $draft), $id, $optional, $link, $from);
    }

    /**
     * The DOUBLE OBJECT of a verb that gives a DON!! card (`give this Character up to 2 rested DON!! cards`, 6.5.5.1):
     * two noun groups with no preposition between them, the first the recipient, the second the DON!! cards given.
     * Read only when the second group names DON!! cards — what tells `give_don` (the lexicon's declaration) —, so that
     * a group followed by a modifier (`give … −2000 power`) is left to the plain reading.
     */
    private function dative(TokenSpan $stream, ImperativeDraft $draft, string $id, string $section): bool
    {
        $start = $stream->skipSpace($draft->last);
        $recipient = $this->selector($stream, $start, $id, 'recipient', $section);
        if ($recipient->node === null || $recipient->reading !== SelectorReading::Selection
            || $recipient->zone !== null) {
            return false;
        }
        $recipient = $this->joined->alternative($stream, $start, $recipient, $id, 'recipient');
        $second = $stream->skipSpace($start + $recipient->consumed);
        [$target, $after] = $this->donGiven($stream, $second, $id, $section)
            ?? $this->sharedDon($stream, $second, $id, $section) ?? [null, 0];
        if ($target === null) {
            return false;
        }
        $draft->place($recipient, 'recipient');
        $draft->place($target, 'target');
        $draft->last = $after === $second + $target->consumed ? $after : $start + $recipient->consumed;
        $each = $this->vocabulary->match('each', $stream, $stream->skipSpace($after));
        if ($each !== null) {
            // « … up to 1 rested DON!! card each » (schema 1.9, 6.5.5.1): the quantity holds for each recipient.
            $draft->each = true;
            $draft->last = $draft->last === $after ? $each[0] : $draft->last;
        }

        return true;
    }

    /**
     * **A value the player CHOOSES** (one-piece E4/5.1.24, schema 1.9, 1.3.5): « **Choose a cost** and reveal … » — the
     * verb `choose`, then an indefinite article and a form that names a comparable filter (`characteristic`): no card
     * is chosen, a number is (an integer, 0 or more), which a filter takes up later (`ChosenValue`). Whether one was.
     */
    private function chosenValue(TokenSpan $stream, ImperativeDraft $draft): bool
    {
        $article = $this->vocabulary->match('indefinite', $stream, $stream->skipSpace($draft->last));
        $named = $article === null ? null
            : $this->vocabulary->match(self::CHARACTERISTIC, $stream, $stream->skipSpace($article[0]));
        if ($named === null) {
            return false;
        }
        [$draft->last, $draft->chosen] = $named;

        return true;
    }

    /**
     * The DON!! cards given, a selection at `$at` that names DON!! cards (what tells `give_don`), and the index after
     * it; `null` otherwise.
     *
     * @return array{ParsedSelector, int}|null
     */
    private function donGiven(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $target = $this->selector($stream, $at, $id, 'target', $section);

        return $target->node === null || $target->reading !== SelectorReading::Selection
            || !\in_array(self::DON_CARD, (array) ($target->node['categories'] ?? []), true)
            ? null : [$target, $at + $target->consumed];
    }

    /**
     * **Two recipients, the DON!! cards printed once after the second** (one-piece E4/5.1.24, ADR 0268): « Give your
     * Leader **and 1 Character** up to 1 rested DON!! card each » — at `$at`, the connector `and`, a second
     * recipient, then the DON!! cards given, which the first recipient receives too. The DON!! cards and the index
     * after them; the instruction of the first recipient ends before `and`, and the second is the elided verb's
     * ({@see self::readElided()}, the same double object). `null` when that is not what follows.
     *
     * @return array{ParsedSelector, int}|null
     */
    private function sharedDon(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $and = $this->vocabulary->match('and', $stream, $at);
        $start = $and === null ? null : $stream->skipSpace($and[0]);
        $group = $start === null ? null : $this->selector($stream, $start, $id, 'recipient', $section);
        if ($start === null || $group === null || $group->node === null
            || $group->reading !== SelectorReading::Selection || $group->zone !== null
            || isset($group->node['_unparsed'])) {
            return null;
        }

        return $this->donGiven($stream, $stream->skipSpace($start + $group->consumed), $id, $section);
    }

    /**
     * Reads the object of an ELIDED verb (`rest 1 of your DON!! cards and this Character`): a noun group at `$index`
     * that takes the verb of the action before it, or `null` when no group opens there. A group of NONE (a quantity of
     * value 0, `no base effect`) is never an object: what a verb acts on is something, and `no` is what a condition
     * counts (E4/1.4.2).
     */
    public function readElided(
        TokenSpan $stream,
        int $index,
        string $id,
        string $section,
        string $verb,
        ?string $link,
    ): ?ReadImperative {
        $parsed = $this->selector($stream, $index, $id, 'target', $section);
        if ($parsed->node === null || $parsed->reading !== SelectorReading::Selection
            || ($parsed->node['quantity']['value'] ?? null) === 0 || isset($parsed->node['_unparsed'])) {
            return null;
        }
        $draft = new ImperativeDraft($index);
        if ($verb !== self::GIVE_DON || !$this->dative($stream, $draft, $id, $section)) {
            $draft->last = $index + $parsed->consumed;
            $draft->place($parsed, 'target');
        }
        $closing = $this->closing->afterElided($stream, $verb, $stream->skipSpace($draft->last));
        if ($closing !== null) {
            // The closing part of the verb's gap form, printed once after this second object (E4/5.1.14).
            [$draft->last, $draft->state] = $closing;
        }
        $this->commaComplement($stream, $draft, $id, $section);
        if ($verb === self::NEGATE) {
            // « Negate the effects of your opponent's Leader **and all of their Characters** »: the elided object of
            // `negate` is, like its own, the card whose effect is invalidated.
            $source = $parsed->node['source'];
            $this->effects->ofCard($draft, ['text' => (string) $source['text'], 'start' => (int) $source['start'],
                'end' => (int) $source['end']]);
        }
        $this->complements($stream, $draft, $id, $section);

        return $this->node($stream, $draft, $verb, $id, false, $link, $index);
    }

    /**
     * **The modifier printed once after two objects of `give`** (E4/5.1.15, `document/ast/instruction.md#modificateur-partage`):
     * « give your opponent's Leader **and** all of their Characters **−1000 power during this turn** » — the first
     * object has no complement that tells `give_modifier` from `give_don`; when `and`, a whole selection and a
     * modifier follow it, the modifier and the duration read after the second object are the first's too, the second
     * being read as the elided verb's object ({@see self::readElided()}). Nothing is consumed here: the first
     * instruction ends before `and`. Only when the first object is a selection, nothing but the modifier and a duration
     * is read after the second object, and that object is not a DON!! card (`give_don`'s object).
     */
    private function sharedModifier(TokenSpan $stream, ImperativeDraft $draft, string $id, string $section): void
    {
        $and = \is_array($draft->target) ? $this->vocabulary->match('and', $stream, $stream->skipSpace($draft->last))
            : null;
        $start = $and === null ? null : $stream->skipSpace($and[0]);
        $second = $start === null ? null : $this->selector($stream, $start, $id, 'target', $section);
        if ($second === null || $second->node === null || $second->reading !== SelectorReading::Selection
            || isset($second->node['_unparsed']) || \in_array(self::DON_CARD, $second->node['categories'], true)) {
            return;
        }
        $after = new ImperativeDraft((int) $start + $second->consumed);
        $this->complements($stream, $after, $id, $section);
        $read = array_filter([$after->recipient, $after->from, $after->to, $after->zone, $after->phase, $after->cause,
            $after->state, $after->circumstance, $after->value, $after->grants]);
        if ($after->modifier !== null && $read === [] && $after->left === []) {
            [$draft->modifier, $draft->duration] = [$after->modifier, $draft->duration ?? $after->duration];
            $draft->resolved = $draft->resolved && $after->resolved;
        }
    }

    /**
     * **A second modifier after `and`, verb and object elided** (E4/5.1.15,
     * `document/ast/instruction.md#second-modificateur`): « this Character gains +2000 power **and +5 cost** » — one
     * instruction carries one modifier, so the second is an instruction of its own, with the same subject and the
     * same predicate (`gains`) or verb (`give_modifier`) as the instruction before it, its target recopied under this
     * instruction's identifier. Only when the instruction before has a modifier, a resolved target and nothing that
     * could be shared or not (no grants, no cause), and the modifier read here ends the clause — or a count follows it
     * and ends the clause: « +1000 power and +2 cost **for every 5 cards in your trash** » counts for both (ADR 0268),
     * the second read with its count here, the first given it by {@see SharedPrecision}.
     *
     * @param array<string, mixed> $before
     */
    public function readElidedModifier(
        TokenSpan $stream,
        int $index,
        string $id,
        array $before,
        ?string $link,
        string $section,
    ): ?ReadImperative {
        $target = $before['target'] ?? null;
        $shared = ($before['predicate'] === self::GAINS && $before['verb'] === null)
            || ($before['verb'] === self::GIVE_MODIFIER && $before['predicate'] === null);
        $modifier = $shared ? $this->values->modifier($stream, $index) : null;
        if ($modifier === null || $modifier[1] === null || !\is_array($target) || $before['modifier'] === null
            || $before['resolved'] !== true
            || $before['grants'] !== [] || $before['cause'] !== null || isset($before['_unparsed'])) {
            return null;
        }
        $draft = new ImperativeDraft($modifier[0]);
        $draft->modifier = $modifier[1];
        $draft->resolved = $this->vocabulary->agrees($modifier[1]['modifier'], $modifier[1]['value']);
        $after = $stream->skipSpace($modifier[0]);
        if ($after < $stream->count() && (!\is_int($before['modifier']['value'])
            || !$this->values->count($stream, $draft, $after, $id, $section)
            || $stream->skipSpace($draft->last) < $stream->count())) {
            return null;
        }
        $draft->target = InstructionNode::rehomed($target, (string) $target['id'], "{$id}.target");
        $draft->actor = \is_array($before['actor']) ? InstructionNode::rehomed(
            $before['actor'],
            (string) $before['actor']['id'],
            "{$id}.actor",
        ) : null;
        [$draft->predicate, $draft->duration] = [$before['predicate'], $before['duration']];

        return $this->node($stream, $draft, $before['verb'], $id, false, $link, $index);
    }

    /**
     * The longest verb form at `$index`: the entries it leads to (several for a shared form), the index after it, the
     * selector read in its gap, the state its closing part names, whether it is a past participle, and whether every
     * form read is conjugated (the third person, `reveals`: a subject accomplishes it, printed or elided).
     *
     * @return array{list<string>, int, ?ParsedSelector, ?string, bool, bool}|null
     */
    public function verbAt(TokenSpan $stream, int $index, string $id, string $section): ?array
    {
        $best = null;
        foreach ($this->vocabulary->verbs as $form) {
            $end = $stream->match($form->pattern, $index);
            if ($end === null) {
                continue;
            }
            $read = $form->hasGap() ? $this->gap($stream, $form, $end, $id, $section) : [$end, null, null];
            if ($read === null || ($best !== null && $read[0] < $best[1])) {
                continue;
            }
            $forms = $best !== null && $read[0] === $best[1] ? [...$best[0], $form] : [$form];
            $best = [$forms, $read[0], $read[1] ?? $best[2] ?? null, $read[2] ?? $best[3] ?? null];
        }
        if ($best === null) {
            return null;
        }
        $ids = array_values(array_unique(array_map(static fn (VerbForm $form): string => $form->entry->id, $best[0])));
        $participle = array_filter($best[0], static fn (VerbForm $form): bool => $form->isParticiple()) !== [];

        $conjugated = array_filter($best[0], static fn (VerbForm $form): bool => !$form->isConjugated()) === [];

        return [$ids, $best[1], $best[2], $best[3], $participle, $conjugated];
    }

    /**
     * Reads what follows a verb into the draft: its target (the group read in the verb's gap, or the noun group that
     * follows), then its complements.
     */
    public function complete(
        TokenSpan $stream,
        ImperativeDraft $draft,
        string $id,
        string $section,
        ?ParsedSelector $target = null,
    ): void {
        $before = $draft->resolved;
        if ($target !== null) {
            $resolved = $draft->resolved;
            $draft->place($target, 'target');
            $draft->resolved = $this->additional($draft) ? $resolved : $draft->resolved;
        } else {
            $start = $stream->skipSpace($draft->last);
            $parsed = $this->selector($stream, $start, $id, 'target', $section);
            if ($parsed->node !== null && $this->effects->place($parsed, $draft)) {
                $draft->last = $start + $parsed->consumed;
            } elseif ($parsed->node !== null) {
                $parsed = $this->joined->alternative($stream, $start, $parsed, $id, 'target');
                $resolved = $draft->resolved;
                $draft->place($parsed, 'target');
                $draft->resolved = $this->additional($draft) ? $resolved : $draft->resolved;
                $draft->last = $start + $parsed->consumed;
                $this->alternativeComplement($stream, $draft, $id, $section);
            } elseif ($parsed->reading === SelectorReading::Zone && $parsed->zone !== null
                && $parsed->direction === null) {
                // A zone printed as the verb's object, no preposition (`shuffle your deck`, 3.2.4): `zone`.
                $draft->zone = $parsed->zone;
                $draft->last = $start + $parsed->consumed;
            }
        }
        if ($this->keywordEffect($stream, $draft, $id, $section)) {
            // The bare keyword read as a group was unresolved; the effect it designates is read.
            $draft->resolved = $before && ($draft->target['resolved'] ?? false) === true;
        }
        $this->complements($stream, $draft, $id, $section);
    }

    /**
     * **The effect a bare keyword designates, as the object of the verb** (E4/5.1.24, schema 1.9, `KeywordEffect`):
     * « your opponent cannot activate **[Blocker]** » — the target becomes the `CardEffect` of that keyword; and when
     * the
     * marker of the `effect_possessor` fold follows it with a group read whole (« the [Blocker] **of any Character with
     * a cost of 5 or less** », « Activate the [Trigger] effect **of the revealed card** »), that group is its card
     * (`of`, named `{target}.of`). A group not read whole leaves the text where it was, the effect without a card.
     */
    private function keywordEffect(TokenSpan $stream, ImperativeDraft $draft, string $id, string $section): bool
    {
        $target = $draft->target;
        if (!\is_array($target) || KeywordEffect::keyword($target, $this->vocabulary) === null) {
            return false;
        }
        $marker = $this->vocabulary->match('effect_possessor', $stream, $stream->skipSpace($draft->last));
        $at = $marker === null ? null : $stream->skipSpace($marker[0]);
        $card = $at === null ? null : $this->selector($stream, $at, "{$id}.target", 'of', $section);
        if ($card !== null && $card->node !== null && $card->reading === SelectorReading::Selection
            && $card->isFullyResolved() && ($card->zone === null || $card->direction === 'location')) {
            $end = $at + $card->consumed;
            $first = $stream->indexOf((int) $target['source']['start']) ?? $at;
            $source = $stream->source($first, $stream->trimEnd($at, $end));
            $draft->target = KeywordEffect::of($target, $this->vocabulary, $card->node, $source);
            $draft->last = $end;
            if ($card->anaphora !== null) {
                $draft->anaphora[(string) $card->node['id']] = $card->anaphora;
            }

            return true;
        }
        $draft->target = KeywordEffect::of($target, $this->vocabulary);

        return true;
    }

    /**
     * The zones, the recipient, the modifier, the duration, the state, the keywords given and the phase, in any
     * order, each once.
     */
    public function complements(TokenSpan $stream, ImperativeDraft $draft, string $id, string $section): void
    {
        while (($start = $stream->skipSpace($draft->last)) < $stream->count()) {
            if ($this->complement($stream, $draft, $start, $id, $section)) {
                continue;
            }
            $and = $this->vocabulary->match('and', $stream, $start);
            $last = $draft->last;
            if ($and === null || !$this->complement($stream, $draft, $stream->skipSpace($and[0]), $id, $section)) {
                $draft->last = $last;

                return;
            }
        }
    }

    /** One complement at `$start`, read into the draft; whether one was. */
    private function complement(TokenSpan $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        return $this->value($stream, $draft, $start)
            || $this->grants($stream, $draft, $start)
            || $this->phase($stream, $draft, $start, $id, $section)
            || $this->cause($stream, $draft, $start, $id, $section)
            || $this->values->count($stream, $draft, $start, $id, $section)
            || $this->values->quantity($stream, $draft, $start, $id, $section)
            || $this->zone($stream, $draft, $start, $id, $section)
            || $this->recipient($stream, $draft, $start, $id, $section);
    }

    /**
     * The verb among the entries a form leads to: one, or the entry the complement tells (`give`: a modifier read is
     * `give_modifier`, a DON!! card given is `give_don`); `null` when nothing tells.
     *
     * @param list<string> $ids
     */
    public function decide(array $ids, ImperativeDraft $draft): ?string
    {
        if (\count($ids) === 1) {
            return $ids[0];
        }
        $categories = \is_array($draft->target) ? (array) ($draft->target['categories'] ?? []) : [];
        $told = match (true) {
            $draft->modifier !== null => self::GIVE_MODIFIER,
            \in_array(self::DON_CARD, $categories, true) => self::GIVE_DON,
            default => null,
        };

        return \in_array($told, $ids, true) ? $told : null;
    }

    /**
     * The draft as an `Instruction` node, its source from `$from` to the last token read.
     */
    public function node(
        TokenSpan $stream,
        ImperativeDraft $draft,
        ?string $verb,
        string $id,
        bool $optional,
        ?string $link,
        int $from,
    ): ReadImperative {
        $node = InstructionNode::blank(
            $id,
            $stream->source($from, $stream->trimEnd($from, $draft->last)),
            $link,
            $optional,
        );
        foreach (['also', 'actor', 'target', 'recipient', 'from', 'to', 'zone', 'modifier', 'grants', 'state',
            'duration', 'circumstance', 'phase', 'cause', 'name', 'predicate'] as $field) {
            $node[$field] = $draft->{$field};
        }
        $node['verb'] = $verb;
        foreach (['replacedPredicate', 'value', 'swapped', 'chosen', 'amount', 'attribute'] as $field) {
            if ($draft->{$field} !== null) {
                $node[$field] = $draft->{$field};
            }
        }
        if ($draft->each) {
            $node['each'] = true;
        }
        if ($draft->actorOptional) {
            $node['actorOptional'] = true;
        }
        if ($draft->eachActor) {
            $node['eachActor'] = true;
        }
        if ($draft->additional !== null) {
            $node['_additional'] = $draft->additional;
        }
        if ($verb === self::SET_VALUE && $draft->state !== null && $draft->stateSource !== null) {
            // `set_value` fixes a value (4.12.1) and takes no state: « set X and Y **as active** » is `set_active`
            // split by a coordination, which no form reads — the state stays unread, never set as a value.
            $node['state'] = null;
            $draft->left[] = $draft->stateSource;
        }
        $node['target'] = $this->prohibited($node['target'], $draft->predicate);
        if ($draft->left !== []) {
            $node['_unparsed'] = $draft->left;
        }
        $read = ($verb !== null || $draft->predicate !== null) && $draft->resolved && $draft->left === [];
        $node['resolved'] = $read && $draft->anaphora === [];

        return new ReadImperative(InstructionNode::ordered($node), $draft->last, $draft->anaphora, $read);
    }

    /**
     * **« any » under a prohibition is `each`** (one-piece E4/2.4.3, decided with Raulnet): « your opponent cannot
     * attack any card other than … » (OP01-051) lets nobody choose — the prohibition holds for each of those cards.
     * The lexicon declares the printed form `any` ambiguous between `any_number` and `each` and says the predicate
     * tells; the selector parser reads `any_number`, and only a `cannot` turns a quantity printed with a form `each`
     * also lists into `each`. « any number of » is no form of `each` and never moves.
     */
    private function prohibited(mixed $target, ?string $predicate): mixed
    {
        if (\is_array($target) && \is_array($target['of'] ?? null) && isset($target['keyword'])) {
            // The card of an effect a keyword designates (schema 1.9): « cannot activate the [Blocker] of any
            // Character … » prohibits the effect of each of those cards.
            $target['of'] = $this->prohibited($target['of'], $predicate);

            return $target;
        }
        $quantity = \is_array($target) ? ($target['quantity'] ?? null) : null;
        if ($predicate !== self::CANNOT || !\is_array($quantity) || $quantity['quantity'] !== self::ANY_NUMBER
            || !$this->vocabulary->spells(self::EACH, (string) ($quantity['source']['text'] ?? ''))) {
            return $target;
        }
        $target['quantity']['quantity'] = self::EACH;

        return $target;
    }

    /**
     * The name `treat {selector} name as` gives (2.1.3, E4/2.4.2): the card name printed after the form, a `Reference`
     * the assembler resolves against the corpus; the possessive group read in the gap is the card itself, its source
     * without the suffix (`this card`). No name printed there: the instruction is not resolved.
     */
    private function named(TokenSpan $stream, ImperativeDraft $draft, ?ParsedSelector $target): void
    {
        if ($target?->possessor !== null && \is_array($draft->target)) {
            $draft->target['source'] = $target->possessor;
        }
        $at = $stream->skipSpace($draft->last);
        $token = $stream->tokens[$at] ?? null;
        if ($token === null || $token->kind !== TokenKind::CardName) {
            $draft->resolved = false;

            return;
        }
        $draft->name = ['reference' => self::NAME, 'text' => (string) $token->inner, 'target' => null];
        $draft->last = $at + 1;
    }

    /**
     * A duration, a circumstance (`on the turn in which it is played`, 3.7.4 — schema 1.6), a modifier (an indefinite
     * article may open it) or a card state at `$start`.
     */
    private function value(TokenSpan $stream, ImperativeDraft $draft, int $start): bool
    {
        $duration = $draft->duration === null ? $this->vocabulary->match('duration', $stream, $start) : null;
        if ($duration !== null) {
            [$draft->last, $draft->duration] = $duration;

            return true;
        }
        $circumstance = $draft->circumstance === null
            ? $this->vocabulary->match('circumstance', $stream, $start) : null;
        if ($circumstance !== null) {
            [$draft->last, $draft->circumstance] = $circumstance;

            return true;
        }
        $modifier = $draft->modifier === null ? $this->values->modifier($stream, $start) : null;
        if ($modifier !== null) {
            [$draft->last, $draft->modifier] = $modifier;
            $draft->resolved = $draft->resolved && $draft->modifier !== null
                && $this->vocabulary->agrees($draft->modifier['modifier'], $draft->modifier['value']);

            return true;
        }
        $state = $draft->state === null ? $this->vocabulary->match('state', $stream, $start) : null;
        if ($state !== null) {
            [$draft->last, $draft->state] = $state;
            $draft->stateSource = $stream->source($start, $state[0]);

            return true;
        }

        return false;
    }

    /**
     * The effect keywords given (`[Rush]`, `[Rush] and [Blocker]`, `[Rush], [Blocker]`), at `$start`: each one given.
     *
     * **A list closed by `or` is not read** (E4/5.1.12): « this Character gains [Double Attack], [Banish] **or**
     * [Blocker] » gives ONE of them, the player's choice — `grants` lists what is given, all of it, and reading the
     * list there would be resolved and false. The list is left to the instruction's remainder (`alternative_grant`).
     */
    private function grants(TokenSpan $stream, ImperativeDraft $draft, int $start): bool
    {
        $given = [];
        $at = $start;
        while (($token = $stream->tokens[$at] ?? null) !== null && $token->kind === TokenKind::Keyword
            && $this->vocabulary->hasRole($token->keyword, self::EFFECT_KEYWORD)) {
            $given[] = $at;
            $next = $stream->skipSpace($at + 1);
            if (($stream->tokens[$next] ?? null)?->kind === TokenKind::Comma) {
                $next = $stream->skipSpace($next + 1);
            }
            $or = $this->vocabulary->match('or', $stream, $next);
            if ($or !== null && $this->isEffectKeyword($stream->tokens[$stream->skipSpace($or[0])] ?? null)) {
                return false;
            }
            $joined = $this->vocabulary->match('and', $stream, $next);
            $at = $joined === null ? $next : $stream->skipSpace($joined[0]);
        }
        foreach ($given as $index) {
            $draft->grants[] = ['keyword' => (string) $stream->tokens[$index]->keyword,
                'source' => $stream->source($index, $index + 1), 'longForm' => false];
            $draft->last = $index + 1;
        }
        if ($given !== [] && $at > $stream->skipSpace($draft->last)) {
            $this->grantedAttribute($stream, $draft, $at);
        }

        return $given !== [];
    }

    /**
     * **An attribute given after the keywords** (schema 1.9, 2.5): « gains [Rush: Character] and the <Slash>
     * attribute » — the form of the selector entry `attribute` after `and`, its one attribute the instruction's.
     */
    private function grantedAttribute(TokenSpan $stream, ImperativeDraft $draft, int $at): void
    {
        $form = $this->vocabulary->match('attribute', $stream, $at);
        if ($form === null) {
            return;
        }
        $attributes = array_values(array_filter(array_map(
            fn (Token $token): ?string => $this->vocabulary->attribute($token),
            \array_slice($stream->tokens, $at, $form[0] - $at),
        )));
        if (\count($attributes) === 1) {
            [$draft->attribute, $draft->last] = [$attributes[0], $form[0]];
        }
    }

    private function isEffectKeyword(?Token $token): bool
    {
        return $token !== null && $token->kind === TokenKind::Keyword
            && $this->vocabulary->hasRole($token->keyword, self::EFFECT_KEYWORD);
    }

    /**
     * A phase (`in your Refresh Phase`): a preposition, the owner of the turn, the phase — `next` when the `next`
     * fold's marker opens it (`in your opponent's next Refresh Phase`).
     */
    private function phase(TokenSpan $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        if ($draft->phase !== null) {
            return false;
        }
        $preposition = $this->vocabulary->match('direction', $stream, $start)
            ?? $this->vocabulary->match('destination', $stream, $start);
        $at = $preposition === null ? $start : $stream->skipSpace($preposition[0]);
        $phase = $this->phases->read($stream, $start, $at, $id, $section);
        if ($phase === null) {
            return false;
        }
        [$draft->phase, $draft->last] = $phase;

        return true;
    }

    /**
     * A target whose only remainder is a form of `values:additional` (« add up to 1 **additional** DON!! card »,
     * E4/5.1.3): the word is taken off the target, which is then read whole, and kept under the transient key
     * `_additional` of the draft, for the assembler to give the instruction the source of the one it adds to
     * (`AdditionalSource`); whether it was.
     */
    private function additional(ImperativeDraft $draft): bool
    {
        $target = $draft->target;
        $left = \is_array($target) ? (array) ($target['_unparsed'] ?? []) : [];
        if (!\is_array($target) || \count($left) !== 1 || !\is_array($left[0])
            || !$this->vocabulary->spells(self::ADDITIONAL, (string) $left[0]['text'])
            || array_filter((array) $target['filters'], static fn (array $f): bool => $f['resolved'] !== true) !== []
            || ($target['refersTo'] ?? null) !== null) {
            return false;
        }
        unset($target['_unparsed']);
        $target['resolved'] = true;
        $draft->target = $target;
        $draft->additional = ['text' => (string) $left[0]['text'], 'start' => (int) $left[0]['start'],
            'end' => (int) $left[0]['end']];

        return true;
    }

    /**
     * The value `set_value` FIXES (schema 1.7, 4.12.1): « Set **the power of** up to 1 of your opponent's Characters
     * **to 0** » — the characteristic printed at the head of the verb's gap, a lexicon form that NAMES a comparable
     * filter, and the number its closing part prints. Nothing is written when either is missing.
     */
    private function fixed(TokenSpan $stream, ImperativeDraft $draft, int $head, int $end): void
    {
        $characteristic = $this->vocabulary->match(self::CHARACTERISTIC, $stream, $head);
        $numbers = array_filter(
            $stream->slice($head, $end),
            static fn (Token $token): bool => $token->kind === TokenKind::Number && $token->value !== null,
        );
        $number = end($numbers);
        if ($characteristic !== null && $number !== false && $number->value !== null) {
            $draft->value = ['characteristic' => $characteristic[1], 'value' => $number->value];
        }
    }

    /**
     * A gap form: the group read after its opening part, then its closing part.
     *
     * @return array{int, ParsedSelector, ?string}|null
     */
    private function gap(TokenSpan $stream, VerbForm $form, int $end, string $id, string $section): ?array
    {
        $start = $stream->skipSpace($end);
        $characteristic = \in_array($form->entry->id, [self::SET_VALUE, self::SWAP], true)
            ? $this->vocabulary->match(self::CHARACTERISTIC, $stream, $start) : null;
        $start = $characteristic === null ? $start : $stream->skipSpace($characteristic[0]);
        $parsed = $this->selector($stream, $start, $id, 'target', $section);
        if ($parsed->node === null) {
            return null;
        }
        $after = $start + $parsed->consumed;
        if ($form->suffix === null) {
            return [$after, $parsed, null];
        }
        $closing = $stream->skipSpace($after);
        $close = $stream->match($form->suffix, $closing);
        if ($close === null) {
            // The closing part printed once after a second object (`set A and B as active`, E4/5.1.14): the gap holds
            // the first, and the second is the elided verb's object, read next by the clause.
            $shared = $this->closing->state($stream, $form, $closing, $id, $section);

            return $shared === null ? null : [$after, $parsed, $shared === '' ? null : $shared];
        }
        $state = $form->distinguishes ? $this->vocabulary->match('state', $stream, $closing) : null;

        return [$close, $parsed, $state === null ? null : $state[1]];
    }

    private function zone(TokenSpan $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        $parsed = $this->selector($stream, $start, $id, 'zone', $section);
        if ($parsed->reading !== SelectorReading::Zone || $parsed->zone === null) {
            return false;
        }
        $field = $parsed->direction === 'source' ? 'from' : ($parsed->direction === 'destination' ? 'to' : null);
        if ($field === null || $draft->{$field} !== null) {
            return false;
        }
        $draft->{$field} = $parsed->zone;
        $draft->last = $start + $parsed->consumed;

        return true;
    }

    private function recipient(
        TokenSpan $stream,
        ImperativeDraft $draft,
        int $start,
        string $id,
        string $section,
    ): bool {
        $preposition = $draft->recipient === null ? $this->vocabulary->match('destination', $stream, $start) : null;
        if ($preposition === null) {
            return false;
        }
        $group = $stream->skipSpace($preposition[0]);
        $parsed = $this->selector($stream, $group, $id, 'recipient', $section);
        if ($parsed->node === null || $parsed->reading !== SelectorReading::Selection) {
            return false;
        }
        $parsed = $this->joined->join($stream, $group, $parsed, $id, 'recipient');
        $draft->place($parsed, 'recipient');
        $draft->last = $group + $parsed->consumed;

        return true;
    }

    /**
     * **A complement printed after a comma behind the last object of a series** (ADR 0268, one-piece E4/5.1.23): « play
     * up to 1 [Absalom], up to 1 [Dr. Hogback], and up to 1 [Perona]**, with a cost of 4 or less** from your trash » —
     * the filters are written on this object's group, OUTSIDE its source (they follow the comma), and
     * {@see SharedPrecision} gives them to every object of the series that prints none of that characteristic. Only
     * plain filters, all resolved, read whole by the selector as a complement; anything else leaves the comma to the
     * clause, as before.
     */
    private function commaComplement(TokenSpan $stream, ImperativeDraft $draft, string $id, string $section): void
    {
        $comma = $stream->skipSpace($draft->last);
        if (!\is_array($draft->target) || ($stream->tokens[$comma] ?? null)?->kind !== TokenKind::Comma) {
            return;
        }
        $parsed = $this->selector($stream, $stream->skipSpace($comma + 1), $id, 'target', $section);
        $filters = $parsed->filters;
        $last = $filters === [] ? null : $filters[\count($filters) - 1];
        $end = $last === null ? null : $stream->indexOf((int) $last['source']['end']);
        if ($parsed->reading !== SelectorReading::Filter || $end === null || array_filter(
            $filters,
            static fn (array $filter): bool => $filter['resolved'] !== true || !isset($filter['filter']),
        ) !== []) {
            return;
        }
        $draft->target['filters'] = [...$draft->target['filters'], ...$filters];
        $draft->last = $end;
    }

    /**
     * **A complement printed after a comma behind ONE object whose descriptions are joined by `or`** (one-piece
     * E4/5.1.29): « play up to 1 {Egghead} type Character card or Character card with a [Trigger]**, with a cost of 5
     * or less** from your hand » (`P-118`) — the comma closes the alternative, and what follows it bounds the whole
     * group, both descriptions, as the comma behind the last object of a series bounds every object of it (ADR 0268,
     * {@see self::commaComplement()}). Read only when the group carries a `FilterAny` and the complement is plain
     * filters, all resolved; the filters are written on the group, outside its source.
     */
    private function alternativeComplement(TokenSpan $stream, ImperativeDraft $draft, string $id, string $sec): void
    {
        $filters = \is_array($draft->target) ? (array) ($draft->target['filters'] ?? []) : [];
        $any = static fn (mixed $filter): bool => \is_array($filter) && isset($filter['any']);
        if (array_filter($filters, $any) !== []) {
            $this->commaComplement($stream, $draft, $id, $sec);
        }
    }

    /** The noun group at `$start`, read as the selector parser reads a target (« instead of a Character … », 1.9). */
    public function group(TokenSpan $stream, int $start, string $id, string $section): ParsedSelector
    {
        return $this->selector($stream, $start, $id, 'target', $section);
    }

    private function selector(TokenSpan $stream, int $start, string $id, string $role, string $section): ParsedSelector
    {
        return $this->selectors->parse(
            $stream->slice($start, $stream->count()),
            $id,
            $role,
            $section,
            $this->language,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Assembly\Variant;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\Clause;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\ClauseLink;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\PartKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentPart;
use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **One clause of a One Piece card text → its `Instruction` nodes** (one-piece E4/2.4,
 * `document/ast/instruction.md`): the stage of the compiler that UNDERSTANDS a clause the segmenter (E4/2.2) cut. Pure:
 * no database, no clock; the same clause in the same context gives the same nodes, to the byte.
 *
 * A clause gives one instruction or several, in printed order: an imperative (`Draw 2 cards`, read by the one
 * {@see ImperativeReader} of the plugin), a declarative whose subject is read whole before its predicate
 * ({@see DeclarativeReader}), two of them joined by `and`, the object of an elided verb ({@see ClauseReading}). Its
 * opening condition is a `Condition` ({@see ConditionReader}); its `you may` makes its first instruction optional
 * (8.1.2); its options (`Choose one:` and the `•` lines) are the `choices` of its last instruction; an anaphora takes
 * up an earlier selector of the effect ({@see AnaphoraScope}). Nothing is guessed and nothing is dropped: a verb that
 * no dictionary carries gives an unresolved instruction with its text, text left gives `_unparsed`.
 *
 * What the parser does NOT do is the assembler's (E4/3.1): the effect's category, where a header condition goes
 * ({@see self::condition()}, {@see self::replaced()}, or the `$header` of {@see self::parse()}), the resolution of names
 * and types against the corpus, the diagnostics. No word of a language is written here.
 */
final class OnePieceInstructionParser
{
    /** The suffix of the id of a condition an instruction carries, by field (schema 1.6 `unless`, 1.8 `until`). */
    private const SUFFIXES = ['condition' => '.c', 'unless' => '.u', 'until' => '.until'];

    /** The `instructions.json` verb of « choose one: » and the `selector.json` quantity of « one ». */
    private const CHOOSE = 'choose';
    private const EXACTLY = 'exactly_n';
    /** The `predicates.json` predicate of a replaced event (8.1.3.4: « would »). */
    private const WOULD = 'would';

    /** The prohibition a cost lifts (`Instruction.unlessCost`), and the form that repeats it (schema 1.9, ADR 0271). */
    private const CANNOT = 'cannot';
    private const EACH_TIME = 'each_time';

    /** The connector of two replaced events (schema 1.9, `alternative_event`). */
    private const OR = 'or';
    /**
     * A replaced event printed as what a player has (E4/5.1.13): the predicate `has`, its subject `self_player`, the
     * owner `indefinite` of the group it has, which becomes `your`.
     */
    private const HAS = 'has';
    private const YOU = 'self_player';
    private const INDEFINITE = 'indefinite';
    private const YOURS = 'your';

    /** @var array<string, InstructionVocabulary> */
    private array $vocabularies = [];

    public function __construct(
        private readonly OnePieceLexicon $lexicon,
        private readonly OnePieceSelectorParser $selectors,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private readonly string $directory,
    ) {
    }

    /**
     * Reads a clause and its options.
     *
     * @param SegmentPart|null $header the effect's header condition (`EffectSegment::$condition`) when the assembler
     *                                 decides it opens this clause (`[When Attacking] If …, this Leader gains …`): it
     *                                 becomes the first instruction's condition, whose source then starts at it
     * @param ClauseLink|null  $closing the link of the clause that follows in the same effect: `and` or `then` closes
     *                                 a series of imperatives a comma opened (« A, B **and** C », E4/5.1.2)
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function parse(
        Clause $clause,
        InstructionContext $context,
        ?SegmentPart $header = null,
        ?ClauseLink $closing = null,
    ): ParsedClause {
        if ($header !== null && $clause->condition !== null) {
            throw new \InvalidArgumentException('A clause that prints its own condition takes no header condition.');
        }
        $replaces = null;
        $condition = $header ?? $clause->condition;
        $variant = self::isVariant($clause, $context);
        if ($clause->replacement && $clause->condition !== null && !$variant) {
            $replaces = $this->replaced($clause->condition->tokens, "{$context->prefix}.r", $context);
            $condition = null;
        }
        [$reads, $trailing, $window] = $this->body($clause, $context, $header === null, $closing);
        $opened = $clause->optional && ($reads[0]->node['verb'] ?? null) === null
            && ($reads[0]->node['predicate'] ?? null) === null ? $this->fromOption($clause) : [];
        if ($opened !== []) {
            [$reads, $trailing] = $this->reading($opened, $context)->instructions($clause->link?->value, false);
        }
        if ($reads === []) {
            $reads = [new ReadImperative(InstructionNode::blank(
                $context->id(0),
                $this->span([], $context)->between($clause->start(), $clause->end()),
                $clause->link?->value,
                $clause->optional,
            ), 0)];
        }
        $marker = $variant ? self::insteadMarker($clause) : null;
        if ($marker !== null) {
            $node = [...$reads[0]->node, Variant::MARK => ['source' => $this->span([], $context)->between(
                $marker->start,
                $marker->end,
            )]];
            $reads[0] = $reads[0]->with($node, $reads[0]->anaphora, $reads[0]->read);
        }
        $start = $condition !== null ? $condition->start : $this->opening($clause);
        $parsed = DeferredWindow::carried(
            $this->finish($reads, $trailing, $condition?->tokens, $start, $context),
            $window,
            $this->span([], $context),
        );

        return $this->options($clause, $parsed, $replaces);
    }

    /**
     * **A clause closed by `instead` that is a VARIANT, not a replacement** (schema 1.9, ADR 0269): it prints its own
     * condition and an earlier instruction of the effect exists — « K.O. up to 1 … . If you have a Character with a
     * cost of 8 or more, you may select your opponent's Character with a cost of 6 or less instead. » A replacement
     * effect prints its replaced event (« If … would ») in its FIRST clause (`EffectCategory`).
     */
    private static function isVariant(Clause $clause, InstructionContext $context): bool
    {
        return $clause->replacement && $clause->condition !== null && $context->first > 0
            && self::insteadMarker($clause) !== null;
    }

    private static function insteadMarker(Clause $clause): ?SegmentPart
    {
        foreach ($clause->parts as $part) {
            if ($part->kind === PartKind::Replacement) {
                return $part;
            }
        }

        return null;
    }

    /**
     * The body read, with the deferred window it prints: at its head when the clause prints no condition (« at the end
     * of this turn, return … »), else at its tail when the rest is one instruction with nothing trailing (« trash this
     * Character at the end of this turn », E4/5.1.6) — {@see DeferredWindow}.
     *
     * @return array{list<ReadImperative>, array<int, array{string, TokenSpan}>, array<string, mixed>|null}
     */
    private function body(Clause $clause, InstructionContext $context, bool $headless, ?ClauseLink $closing): array
    {
        $vocabulary = $this->vocabulary($context->language);
        [$body, $window] = $clause->condition === null && $headless
            ? DeferredWindow::read($this->span($clause->body(), $context), $vocabulary)
            : [$clause->body(), null];
        $tail = $window === null ? DeferredWindow::tail($this->span($body, $context), $vocabulary) : null;
        if ($tail !== null) {
            [$reads, $trailing] = $this->reading($tail[0], $context)
                ->instructions($clause->link?->value, $clause->optional, $closing?->value);
            $node = $reads[0]->node ?? [];
            if (\count($reads) === 1 && $trailing === [] && ($node['verb'] ?? $node['predicate'] ?? null) !== null) {
                return [$reads, $trailing, $tail[1]];
            }
        }
        [$reads, $trailing] = $this->reading($body, $context)
            ->instructions($clause->link?->value, $clause->optional, $closing?->value);

        return [$reads, $trailing, $window];
    }

    /**
     * Reads a condition on its own: a header condition the assembler files under `Effect.condition` (a permanent
     * effect, 8.1.3.3.2) or a window's event.
     *
     * @param list<Token> $tokens the condition's tokens, `If` included
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>} the `Condition` node and its open anaphoras
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function condition(array $tokens, string $id, InstructionContext $context): array
    {
        [$node, $anaphora] = $this->conditions($context->language)->read($this->span($tokens, $context), $id, $context->section);

        return $context->scope->resolve($node, $anaphora);
    }

    /**
     * Whether `$tokens` print the NEGATION of a predicate and nothing else (the `predicate_negation` markers, « do
     * not »): what a reader that knows which predicate is negated takes as such — « you do not lose when … »
     * (E4/5.1.28, `Assembly\DeferredGameResult`).
     *
     * @param list<Token> $tokens
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function negation(array $tokens, InstructionContext $context): bool
    {
        $span = $this->span($tokens, $context);
        $match = $this->vocabulary($context->language)->match('negation', $span, $span->skipSpace(0));

        return $match !== null && $span->trimEnd(0, $span->count()) <= $match[0];
    }

    /**
     * Reads the event a replacement effect replaces (8.1.3.4) — `If this Character would be K.O.'d` — as the
     * instruction the schema puts in `Effect.replaces`: a declarative with the predicate `would` (`ko` and `would`),
     * its source after the `If`.
     *
     * @param list<Token> $tokens the condition's tokens, `If` included
     *
     * @return array<string, mixed>
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function replaced(array $tokens, string $id, InstructionContext $context): array
    {
        $span = $this->span($tokens, $context);
        $vocabulary = $this->vocabulary($context->language);
        $at = $span->skipSpace(0);
        $if = $vocabulary->match('if', $span, $at);
        $body = $span->slice($if === null ? $at : $span->skipSpace($if[0]), $span->count());
        $single = new InstructionContext($id, $context->section, $context->text, $context->language, 0, $context->scope);
        [$reads] = $this->reading($body, $single)->instructions(null, false);
        $parsed = $this->finish($reads, [], null, null, $single);
        $node = $parsed->instructions[0] ?? InstructionNode::unreadable($id, $span->source($at, $span->count()), null, false);
        $node = self::renamed($node, $single->id(0), $id);

        return $node['resolved'] === true ? $node : ($this->hadReplaced($span, $node, $id, $context)
            ?? $this->eitherReplaced($span, $id, $context) ?? $node);
    }

    /**
     * **Two replaced events joined by `or`** (schema 1.9, `alternative_event`, 8.1.3.4): « If this Character would be
     * removed from the field by your opponent's effect **or** K.O.'d », « … would be K.O.'d **or** would be removed … »
     * — either event is replaced. Written as an ALTERNATIVE (an instruction with no verb nor predicate, its `choices`
     * the two events, the second opening on `or`). The second event elides what the first prints before it: its
     * subject and `would` (and the `be` after it when the second is a bare participle) are read from the first. Only
     * when both read whole as replaced events; `null` otherwise.
     *
     * @return array<string, mixed>|null
     */
    private function eitherReplaced(TokenSpan $span, string $id, InstructionContext $context): ?array
    {
        $vocabulary = $this->vocabulary($context->language);
        $would = null;
        for ($at = 0; $at < $span->count() && $would === null; ++$at) {
            $form = $vocabulary->match('predicate', $span, $at);
            $would = $form !== null && $form[1] === self::WOULD ? [$at, $form[0]] : null;
        }
        for ($at = $would[1] ?? $span->count(); $at < $span->count(); ++$at) {
            $or = $vocabulary->match(self::OR, $span, $at);
            if ($or === null || $would === null) {
                continue;
            }
            $second = $span->slice($span->skipSpace($or[0]), $span->count());
            $alone = $this->span($second, $context);
            $repeats = ($vocabulary->match('predicate', $alone, $alone->skipSpace(0))[1] ?? null) === self::WOULD;
            $be = $vocabulary->match('predicate', $span, $span->skipSpace($would[1]));
            $elided = $repeats ? $would[0] : ($be === null ? $span->skipSpace($would[1]) : $span->skipSpace($be[0]));
            $first = $this->replaced($span->slice(0, $at), "{$id}.o0.i0", $context);
            $other = $this->replaced([...$span->slice(0, $elided), ...$second], "{$id}.o1.i0", $context);
            if ($first['resolved'] === true && $other['resolved'] === true && $first['predicate'] === self::WOULD
                && $other['predicate'] === self::WOULD) {
                $other['link'] = self::OR;
                $other['source'] = $span->source($span->skipSpace($or[0]), $span->count());
                $node = InstructionNode::blank($id, $span->source($span->skipSpace(0), $span->count()), null, false);

                return [...$node, 'resolved' => true, 'choices' => [[$first], [$other]]];
            }
        }

        return null;
    }

    /**
     * **A replaced event printed as what a player HAS** (E4/5.1.13, 8.1.3.4): « If **you have** a green Character
     * other than [Tashigi] **that would** be removed from the field by your opponent's effect » — the event of one of
     * your cards, its group the object of `has` and the replaced event the relative that follows it. Read as « your
     * green Character other than [Tashigi] would be removed … »: the group, then the event from its auxiliary `would`
     * on, the group's owner the player's (`your` for `you`). Only when the reading of the header is `has` with the
     * subject `you` and text left, the group read whole up to a form of `would` that ends the relative, and the event
     * read whole; `null` otherwise.
     *
     * @param array<string, mixed> $node the header read as printed
     *
     * @return array<string, mixed>|null
     */
    private function hadReplaced(TokenSpan $span, array $node, string $id, InstructionContext $context): ?array
    {
        $left = $node['_unparsed'][0]['start'] ?? null;
        $at = \is_int($left) ? $span->indexOf($left) : null;
        if ($at === null || $node['predicate'] !== self::HAS || ($node['target']['categories'] ?? null) !== [self::YOU]) {
            return null;
        }
        $relative = $this->relative($span, $at, $context);
        $end = $relative === null ? null : $span->trimEnd($at, $relative[0]);
        $group = $end === null ? null
            : $this->selectors->parse($span->slice($at, $end), $id, 'target', $context->section, $context->language);
        if ($group === null || !$group->isFullyResolved() || $group->consumed !== $end - $at) {
            return null;
        }
        $tokens = [...$span->slice($at, $end), ...$span->slice($relative[1] - 1, $span->count())];
        $replaced = $this->replaced($tokens, $id, $context);
        $target = $replaced['target'] ?? null;
        if ($replaced['resolved'] !== true || $replaced['predicate'] !== self::WOULD || !\is_array($target)
            || $target['source']['start'] !== $left || ($target['owner'] ?? null) !== self::INDEFINITE) {
            return null;
        }
        $replaced['target'] = [...$target, 'owner' => self::YOURS];

        return $replaced;
    }

    /**
     * The first form of `would` after `$at` that a relative prints (« that would »): the index where it opens and the
     * index of its auxiliary — the last index inside the form where a form of `would` ending at the same place opens,
     * preceded by a space. `null` when no such form follows `$at`.
     *
     * @return array{int, int}|null
     */
    private function relative(TokenSpan $span, int $at, InstructionContext $context): ?array
    {
        $vocabulary = $this->vocabulary($context->language);
        for ($k = $at + 1; $k < $span->count(); ++$k) {
            $form = $vocabulary->match('predicate', $span, $k);
            if ($form === null || $form[1] !== self::WOULD) {
                continue;
            }
            for ($inner = $k + 1; $inner < $form[0]; ++$inner) {
                $same = $vocabulary->match('predicate', $span, $inner);
                if ($same !== null && $same[0] === $form[0] && $same[1] === self::WOULD
                    && $span->skipSpace($inner - 1) === $inner) {
                    return [$k, $inner];
                }
            }

            return null;
        }

        return null;
    }

    /**
     * A replacement's header that prints a CONDITION before the event it replaces, joined by `and` (E4/5.1.10,
     * 8.1.3.3.2 read for 8.1.3.4): « If your Leader has the {The Seven Warlords of the Sea} type and this Character
     * would be removed from the field by your opponent's effect » — the condition `{prefix}.c` (`Effect.condition`),
     * the replaced event `{prefix}.r`. The first `and` after which the rest reads as ONE replaced event, resolved,
     * with the predicate `would`, and before which the text reads as a resolved condition; `null` otherwise — the
     * header then stays the one unread replaced event it was.
     *
     * @param list<Token> $tokens the header's tokens, `If` included
     *
     * @return array{array<string, mixed>, array<string, mixed>}|null the condition and the replaced event
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function conditionedReplaced(array $tokens, string $prefix, InstructionContext $context): ?array
    {
        $span = $this->span($tokens, $context);
        $vocabulary = $this->vocabulary($context->language);
        for ($at = 0; $at < $span->count(); ++$at) {
            $and = $vocabulary->match('and', $span, $at);
            if ($and === null) {
                continue;
            }
            $replaced = $this->replaced(\array_slice($tokens, $span->skipSpace($and[0])), "{$prefix}.r", $context);
            if ($replaced['resolved'] !== true || $replaced['predicate'] !== self::WOULD) {
                continue;
            }
            $condition = $this->condition(\array_slice($tokens, 0, $at), "{$prefix}.c", $context)[0];
            if ($condition['resolved'] === true) {
                return [$condition, $replaced];
            }
        }

        return null;
    }

    /**
     * The anaphoras resolved, the condition set, the source of the first instruction opened at the clause, the
     * scope grown.
     *
     * @param list<ReadImperative>  $reads
     * @param array<int, array{string, TokenSpan}> $trailing the field (`condition`, `unless`, `until`) and its span
     * @param list<Token>|null                     $condition
     */
    private function finish(
        array $reads,
        array $trailing,
        ?array $condition,
        ?int $start,
        InstructionContext $context,
    ): ParsedClause {
        $scope = $context->scope;
        $nodes = [];
        $open = [];
        foreach ($reads as $rank => $read) {
            $node = $read->node;
            [$field, $span] = $rank === 0 && $condition !== null ? ['condition', $this->span($condition, $context)]
                : ($trailing[$rank] ?? [null, null]);
            $cost = $field === 'unless' && $span !== null ? $this->unlessCost($span, $node, $context) : null;
            if ($cost !== null) {
                // « … cannot attack unless your opponent trashes 2 cards … whenever they attack » (ADR 0271).
                [$node['unlessCost'], $field] = [$cost, 'unlessCost'];
            } elseif ($span !== null && $field !== null) {
                [$node[$field], $left] = $scope->resolve(...$this->conditions($context->language)->read(
                    $span,
                    $node['id'] . self::SUFFIXES[$field],
                    $context->section,
                ));
                $open += $left;
                $scope = $scope->withCondition($node[$field]);
            }
            if (isset($trailing[$rank])) {
                $node['source'] = $trailing[$rank][1]->between(
                    (int) $node['source']['start'],
                    (int) $node[$field]['source']['end'],
                );
            }
            if ($rank === 0 && $start !== null) {
                $node['source'] = $this->span([], $context)->between($start, (int) $node['source']['end']);
            }
            [$node, $left, $scope] = $read->options === []
                ? [...$scope->resolve($node, $read->anaphora), $scope]
                : $scope->resolveOptions($node, array_map(static fn (ReadImperative $o): array => [$o->anaphora,
                    $o->read], $read->options));
            $node['resolved'] = $read->read && $left === [] && !isset($node['_unparsed']);
            $nodes[] = InstructionNode::ordered($node);
            $open += $left;
            $scope = $read->options === [] ? $scope->withInstruction($node) : $scope;
        }

        $actor = $nodes === [] ? null : $nodes[\count($nodes) - 1]['actor'];

        return new ParsedClause(
            $nodes,
            $context->next(\count($nodes), $scope, \is_array($actor) ? $actor : null),
            $open,
            self::references($nodes),
        );
    }

    /**
     * **A COST paid at each occurrence of what a prohibition forbids** (schema 1.9, `Instruction.unlessCost`, ADR 0271,
     * 7.1.1.1): « none of the selected Characters can attack **unless your opponent trashes 2 cards from their hand
     * whenever they attack** » — after `unless`, one instruction whose actor is printed (who pays), then a form of
     * `values:each_time` and the verb the prohibition forbids, to the end of the span: the `Cost` (`{id}.uk`) whose
     * one action is that instruction. The prohibition holds for each occurrence the actor does not pay for; paying
     * once lifts it for that occurrence only. `null` otherwise: the exception is then the condition `unless` reads.
     *
     * @param array<string, mixed> $node the prohibition read so far
     *
     * @return array<string, mixed>|null
     */
    private function unlessCost(TokenSpan $span, array $node, InstructionContext $context): ?array
    {
        $vocabulary = $this->vocabulary($context->language);
        $unless = $vocabulary->match('unless', $span, $span->skipSpace(0));
        if ($unless === null || !\is_string($node['verb']) || $node['predicate'] !== self::CANNOT) {
            return null;
        }
        $start = $span->skipSpace($unless[0]);
        $end = $span->trimEnd($start, $span->count());
        $imperatives = new ImperativeReader($this->selectors, $vocabulary, $context->language);
        for ($at = $start; $at < $end; ++$at) {
            $each = $vocabulary->match(self::EACH_TIME, $span, $at);
            $verb = $each === null ? null
                : $imperatives->verbAt($span, $span->skipSpace($each[0]), "{$node['id']}.uk", $context->section);
            if ($verb === null || $verb[1] !== $end || !\in_array($node['verb'], $verb[0], true)) {
                continue;
            }

            return $this->costAction($span, [$start, $at, $end], (string) $node['id'], $context);
        }

        return null;
    }

    /**
     * The `Cost` of {@see self::unlessCost()}: the instruction printed between `$start` and `$at`, read alone and
     * resolved with its actor printed, as its one action; `null` otherwise.
     *
     * @param array{int, int, int} $bounds where the action opens, where the repeated form opens, where the span ends
     *
     * @return array<string, mixed>|null
     */
    private function costAction(TokenSpan $span, array $bounds, string $owner, InstructionContext $context): ?array
    {
        [$start, $at, $end] = $bounds;
        $id = "{$owner}.uk.i0";
        $single = new InstructionContext($id, $context->section, $context->text, $context->language, 0, $context->scope);
        [$reads, $trailing] = $this->reading($span->slice($start, $span->trimEnd($start, $at)), $single)
            ->instructions(null, false);
        $parsed = $this->finish($reads, $trailing, null, null, $single)->instructions;
        $action = \count($parsed) === 1 ? self::renamed($parsed[0], $single->id(0), $id) : null;
        if ($action === null || $action['resolved'] !== true || $action['actor'] === null) {
            return null;
        }

        return ['id' => "{$owner}.uk", 'source' => $span->source($start, $end), 'resolved' => true,
            'optional' => false, 'actions' => [['instruction' => $action]]];
    }

    /**
     * The options of the clause, each read in its own context, as the `choices` of its last instruction.
     *
     * @param array<string, mixed>|null $replaces
     */
    private function options(Clause $clause, ParsedClause $parsed, ?array $replaces): ParsedClause
    {
        $nodes = $parsed->instructions;
        $open = $parsed->anaphora;
        if ($clause->options !== [] && $nodes !== []) {
            $last = \count($nodes) - 1;
            $choices = [];
            foreach ($clause->options as $k => $option) {
                $context = $parsed->next->option((string) $nodes[$last]['id'], $k);
                $choice = [];
                foreach ($option->clauses as $optionClause) {
                    $read = $this->parse($optionClause, $context);
                    array_push($choice, ...$read->instructions);
                    $open += $read->anaphora;
                    $context = $read->next;
                }
                $choices[] = $choice;
            }
            $nodes[$last]['choices'] = $choices;
            $nodes[$last] = self::chosenOption($nodes[$last]);
        }

        return new ParsedClause($nodes, $parsed->next, $open, self::references($nodes), $replaces);
    }

    /**
     * **« choose one: » followed by its options** (8.4.4, E4/5.1.2): what is chosen is ONE OPTION, which no selector
     * can designate — a `Selector` names cards or a player, and `CategoryId` has nothing for an option. The verb
     * `choose` with its `choices` says it (the schema's `choices`: « for `choose` (« Choose one: • … • … ») »): the
     * group « one » — a quantity of exactly 1 and nothing else — is not kept as a target; the instruction is resolved
     * when nothing else of it is left. A `choose` whose group says anything more keeps it.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function chosenOption(array $node): array
    {
        $target = $node['target'];
        $quantity = \is_array($target) ? ($target['quantity'] ?? null) : null;
        if ($node['verb'] !== self::CHOOSE || !\is_array($quantity) || $quantity['quantity'] !== self::EXACTLY
            || $quantity['value'] !== 1 || $target['categories'] !== [] || $target['filters'] !== []
            || $target['owner'] !== null || $target['zone'] !== null || isset($target['_unparsed'])) {
            return $node;
        }
        $node['target'] = null;
        $node['resolved'] = !isset($node['_unparsed'])
            && (!\is_array($node['condition']) || $node['condition']['resolved'] === true);

        return $node;
    }

    /** Where the first instruction's source starts when no condition opens the clause: `you may`, or the body. */
    /**
     * The tokens from the clause's optional marker to the end of its body, when the body read alone opens nothing: the
     * marker `you can` is the option only before an instruction (`You can trash`, E4/1.4.2); before anything else
     * (`you can only include …`) `can` is the predicate, read with its subject.
     *
     * @return list<Token>
     */
    private function fromOption(Clause $clause): array
    {
        $tokens = [];
        $from = null;
        foreach ($clause->parts as $part) {
            $from ??= $part->kind === PartKind::Optional ? $part->start : null;
            if ($from !== null && \in_array($part->kind, [PartKind::Optional, PartKind::Body, PartKind::NoteKept,
                PartKind::Space], true)) {
                array_push($tokens, ...$part->tokens);
            }
        }

        return $tokens;
    }

    private function opening(Clause $clause): int
    {
        foreach ($clause->parts as $part) {
            if (\in_array($part->kind, [PartKind::Optional, PartKind::Body, PartKind::NoteKept], true)) {
                return $part->start;
            }
        }

        return $clause->start();
    }

    /** @param list<Token> $tokens */
    private function reading(array $tokens, InstructionContext $context): ClauseReading
    {
        $vocabulary = $this->vocabulary($context->language);
        $imperatives = new ImperativeReader($this->selectors, $vocabulary, $context->language);

        return new ClauseReading(
            $this->span($tokens, $context),
            $vocabulary,
            $imperatives,
            new DeclarativeReader(
                $this->selectors,
                $vocabulary,
                $imperatives,
                $context->language,
                new LeaderOrCharacter($this->selectors, $vocabulary, $context->language),
            ),
            $context,
        );
    }

    private function conditions(string $language): ConditionReader
    {
        $vocabulary = $this->vocabulary($language);

        return new ConditionReader(
            $this->selectors,
            $vocabulary,
            new ImperativeReader($this->selectors, $vocabulary, $language),
            $language,
        );
    }

    /** @param list<Token> $tokens */
    private function span(array $tokens, InstructionContext $context): TokenSpan
    {
        return new TokenSpan($tokens, $context->text);
    }

    private function vocabulary(string $language): InstructionVocabulary
    {
        return $this->vocabularies[$language] ??= InstructionVocabulary::fromDirectory(
            $this->lexicon->table($language),
            $this->directory,
        );
    }

    /**
     * Every `Reference` under the nodes, with the identifier of the selector that holds it.
     *
     * @param array<mixed> $node
     *
     * @return list<array{node: string, reference: string, text: string}>
     */
    private static function references(array $node, string $holder = ''): array
    {
        $found = [];
        if (isset($node['reference'], $node['text']) && \is_string($node['reference'])) {
            $found[] = ['node' => $holder, 'reference' => $node['reference'], 'text' => (string) $node['text']];
        }
        $holder = isset($node['id']) && \is_string($node['id']) ? $node['id'] : $holder;
        foreach ($node as $value) {
            if (\is_array($value)) {
                array_push($found, ...self::references($value, $holder));
            }
        }

        return $found;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function renamed(array $node, string $from, string $to): array
    {
        foreach ($node as $key => $value) {
            if ($key === 'id' || $key === 'refersTo') {
                $node[$key] = \is_string($value) && ($value === $from || str_starts_with($value, "{$from}."))
                    ? $to . substr($value, \strlen($from)) : $value;
            } elseif (\is_array($value)) {
                $node[$key] = self::renamed($value, $from, $to);
            }
        }

        return $node;
    }
}

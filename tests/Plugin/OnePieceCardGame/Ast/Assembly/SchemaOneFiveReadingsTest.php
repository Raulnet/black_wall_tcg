<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstIntegrity;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstViolation;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\TestCase;

/**
 * **What the schema 1.5 lets the assembler read, and the two decisions of Raulnet it holds** (one-piece E4/3.1.1,
 * ADR 0220, `document/ast/assembler.md`), each on cards that print it, against their English text:
 *
 * - an anaphora after an ALTERNATIVE takes up the alternative — whichever option was applied —, a pronoun as a
 *   participle; the replaced event, written before the instructions, is a referent of theirs; a pronoun ACTOR takes up
 *   a player;
 * - the event of a condition carries the zone it leaves or reaches and its duration;
 * - a predicate whose subject is elided after `and` has the subject of the declarative before it;
 * - `attack` is always a condition put on the attack the rules define (7.1), never an attack: no resolved instruction
 *   `attack` without a predicate, on the whole corpus;
 * - the flag `also` rises only where the corpus prints it (ADR 0219): « also » coordinating two groups or two actions
 *   leaves the flag down and the node unresolved.
 */
final class SchemaOneFiveReadingsTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';

    private ?TrackedCardCorpus $corpus = null;

    public function testAPronounAfterAnAlternativeTakesUpTheAlternative(): void
    {
        // EB03-010: « reveal up to 1 [X] or up to 1 {Y} type card and add it to your hand »
        $effect = $this->artifact('EB03-010')['text'][1];

        self::assertNull($effect['instructions'][1]['verb']);
        self::assertSame(['t1.i1', true], [$effect['instructions'][2]['target']['refersTo'],
            $effect['instructions'][2]['resolved']]);
    }

    public function testAParticipleAfterAnAlternativeOfItsVerbTakesUpTheAlternative(): void
    {
        // OP14-060: « Select your Leader or 1 of your {Donquixote Pirates} type Characters. Change the attack target to
        // the selected card. »
        $target = $this->artifact('OP14-060')['text'][0]['instructions'][1]['target'];

        self::assertSame(['the selected card', 't0.i0', true], [$target['source']['text'], $target['refersTo'],
            $target['resolved']]);
    }

    public function testTheReplacedEventIsWrittenBeforeTheInstructionsAndIsTheirReferent(): void
    {
        // OP11-101: « If your {Supernovas} type Character other than [Capone"Gang"Bege] would be removed from the field
        // by your opponent's effect, you may add it to the top of your Life cards face-down instead. »
        $effect = $this->artifact('OP11-101')['text'][1];
        $keys = array_keys($effect);

        self::assertLessThan(array_search('instructions', $keys, true), array_search('replaces', $keys, true));
        self::assertSame('t1.r.target', $effect['instructions'][0]['target']['refersTo']);
        self::assertTrue($effect['resolved']);
    }

    public function testAPronounActorTakesUpThePlayerOfTheCondition(): void
    {
        // EB05-028: « If your opponent has 9 or more cards in their hand, they trash 4 cards from their hand. »
        $instruction = $this->artifact('EB05-028')['text'][0]['instructions'][0];

        self::assertSame(['they', 't0.i0.c.subject'], [$instruction['actor']['source']['text'],
            $instruction['actor']['refersTo']]);
        self::assertSame(['opponent_player'], $instruction['condition']['subject']['categories']);
        self::assertTrue($instruction['resolved']);
    }

    public function testTheEventOfAConditionCarriesItsZonesAndItsDuration(): void
    {
        $returned = $this->artifact('EB02-023')['text'][0]['windows'][0]['event'];
        $trashed = $this->artifact('OP14-045')['text'][0]['windows'][0]['event'];
        // E4/5.1.26.1: the event is the replaced event of the replacement EB02-030 grants; its duration, how long the
        // granted effect lasts, is the granting instruction's.
        $granting = $this->artifact('EB02-030')['text'][0]['instructions'][0];
        $during = [...$granting['granted']['replaces'], 'duration' => $granting['duration']];

        self::assertSame(['return', 'hand_zone', 'owners', 'card_effect', true], [$returned['verb'],
            $returned['to']['zone'], $returned['to']['owner'], $returned['cause']['cause'], $returned['resolved']]);
        self::assertSame(['trash', 'hand_zone', null], [$trashed['verb'], $trashed['from']['zone'], $trashed['to']]);
        self::assertSame(['ko', 'battle', 'this_turn', true], [$during['verb'], $during['cause']['cause'],
            $during['duration'], $during['resolved']]);
    }

    public function testTwoCharacteristicsJoinedByOrAreTheObjectOfACondition(): void
    {
        // OP13-025: « If your Leader has the {FILM} type or the <Strike> attribute, … »
        $condition = $this->artifact('OP13-025')['text'][1]['instructions'][0]['condition'];

        self::assertSame(['has', ['type', 'attribute'], true], [$condition['predicate'],
            array_column($condition['object']['any'], 'filter'), $condition['resolved']]);
    }

    public function testAPredicateWhoseSubjectIsElidedHasTheSubjectBeforeIt(): void
    {
        // EB03-018: « This Character cannot be K.O.'d by your opponent's effects and gains [Blocker]. »
        [$first, $second] = $this->artifact('EB03-018')['text'][0]['instructions'];

        self::assertSame(['gains', 'and', ['blocker'], true], [$second['predicate'], $second['link'],
            array_column($second['grants'], 'keyword'), $second['resolved']]);
        self::assertSame(['t0.i1.target', $first['target']['source']], [$second['target']['id'],
            $second['target']['source']]);
    }

    /**
     * Raulnet's decision: « attack » is the action of attacking an opposing unit or the Leader, so these cards put a
     * CONDITION on the attack the rules define (7.1) — an instruction `attack` always carries a predicate.
     */
    public function testNoResolvedAttackInstructionOfTheCorpusLacksAPredicate(): void
    {
        [$resolved, $without] = [0, []];
        foreach (array_unique($this->corpus()->numbers()) as $number) {
            foreach (self::instructions($this->artifact($number, false)) as $instruction) {
                if ($instruction['verb'] === 'attack' && $instruction['resolved'] === true) {
                    ++$resolved;
                    \in_array($instruction['predicate'], ['can', 'cannot'], true)
                        || $without[] = "{$number} {$instruction['id']}";
                }
            }
        }

        self::assertGreaterThan(0, $resolved);
        self::assertSame([], $without);
    }

    /**
     * Raulnet's reserve on `also` (ADR 0219): « also » may say AND or OR. Coordinating two groups or two actions, it
     * raises no flag, stays in `_unparsed`, and the node is not resolved.
     */
    public function testAlsoCoordinatingTwoGroupsOrTwoActionsRaisesNoFlag(): void
    {
        foreach ([
            "[On Play] K.O. up to 1 of your opponent's Characters with a cost of 3 or less and also up to 1 of your "
            . "opponent's Stages with a cost of 3 or less.",
            '[On Play] Draw 1 card and also trash 1 card from your hand.',
        ] as $text) {
            $effect = $this->assemble('OP01-001', new CardFace('en', $text, null))['text'][0];
            $instructions = self::instructions(['text' => [$effect], 'trigger' => []]);

            self::assertSame([], array_filter(array_column($instructions, 'also')), $text);
            self::assertFalse($effect['resolved'], $text);
            self::assertStringContainsString('also', json_encode(
                $effect['instructions'][0]['_unparsed'] ?? [],
                \JSON_UNESCAPED_UNICODE,
            ) ?: '', $text);
        }
    }

    public function testTheTwoPlacesAlsoIsPrintedRaiseTheFlag(): void
    {
        $permission = $this->artifact('OP01-021')['text'][0]['instructions'][0];
        $name = $this->artifact('OP01-121')['text'][0]['instructions'][0];

        self::assertSame([true, true, 'attack', 'treat_name_as'], [$permission['also'], $name['also'],
            $permission['verb'], $name['verb']]);
    }

    public function testAnAnaphoraMayNameAnAlternativeButNoOtherInstruction(): void
    {
        $artifact = $this->artifact('OP12-006');
        $face = $this->corpus()->face('OP12-006');
        $artifact['text'][0]['instructions'][2]['target']['refersTo'] = 't0.i0';
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face?->text, $face?->triggerText);

        self::assertSame([OnePieceAstIntegrity::EARLIER_REFERENT], array_map(
            static fn (OnePieceAstViolation $violation): string => $violation->rule,
            $validation->violations,
        ));
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<array<string, mixed>> every instruction of the artifact, options and costs included
     */
    private static function instructions(array $artifact): array
    {
        $found = [];
        $walk = static function (mixed $node) use (&$walk, &$found): void {
            if (!\is_array($node)) {
                return;
            }
            if (\array_key_exists('verb', $node) && \array_key_exists('choices', $node)) {
                $found[] = $node;
            }
            foreach ($node as $key => $value) {
                if ($key !== 'source' && $key !== '_unparsed') {
                    $walk($value);
                }
            }
        };
        $walk([$artifact['text'], $artifact['trigger']]);

        return $found;
    }

    /** @return array<string, mixed> */
    private function artifact(string $number, bool $validate = true): array
    {
        $face = $this->corpus()->face($number);
        $artifact = $this->assemble($number, $face);
        if ($validate) {
            $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
                ->validate($artifact, $face?->text, $face?->triggerText);
            self::assertSame([], array_map('strval', $validation->violations), $number);
        }

        return $artifact;
    }

    /** @return array<string, mixed> */
    private function assemble(string $number, ?CardFace $face): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        if ($this->assembler === null) {
            $lexicon = new OnePieceLexicon($dictionary);
            $selectors = new OnePieceSelectorParser($lexicon, $dictionary);
            $this->assembler = new OnePieceAstAssembler(
                $lexicon,
                new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
                new OnePieceEffectSegmenter($lexicon, $dictionary),
                new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
                new OnePieceCostParser($lexicon, $selectors, $dictionary),
                $this->corpus(),
                $dictionary,
            );
        }

        return $this->assembler->assemble($number, $face);
    }

    private function corpus(): TrackedCardCorpus
    {
        return $this->corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}

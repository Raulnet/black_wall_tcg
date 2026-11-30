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
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The schema 1.9, its last families** (one-piece E4/5.1.26.1, ADR 0267, 0268, 0271, 0285), on cards that print each
 * form, against their English text:
 *
 * - one GOLDEN test per family read — the new goldens of the task (`producedBy` 5.1.26.1: OP18-069, ST06-016) and the
 *   goldens refreshed with the reading (`covers`, below);
 * - the limits of each reading, and what the task leaves named.
 */
final class SchemaOneNineRemainingTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden';

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function goldens(): iterable
    {
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.26.1') {
                yield $fixture['card'] => [$fixture];
            }
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('goldens')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = $this->corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testEveryFamilyHasItsGoldenCard(): void
    {
        $covers = [];
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            array_push($covers, ...(array) (json_decode((string) file_get_contents($file), true)['covers'] ?? []));
        }
        $forms = ['none_of_read', 'unless_cost_read', 'leading_duration_read', 'refers_to_all_read',
            'don_minus_instruction_read', 'game_result_replaced', 'granted_replacement_read'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** 1.3.3: « None of X can … » is the prohibition `cannot` on X, as « X cannot … » reads. */
    public function testNoneOfIsAProhibition(): void
    {
        $cases = ['OP04-083' => ['text', 1, 0, 'ko'], 'OP08-038' => ['text', 0, 0, 'ko'],
            'OP09-033' => ['text', 0, 0, 'ko'], 'ST06-016' => ['trigger', 0, 1, 'ko'],
            'OP08-043' => ['text', 0, 1, 'attack']];
        foreach ($cases as $number => [$section, $effect, $at, $verb]) {
            $instruction = $this->artifact($number)[$section][$effect]['instructions'][$at];
            self::assertSame([true, 'cannot', $verb], [$instruction['resolved'], $instruction['predicate'],
                $instruction['verb']], $number);
        }
        // The subject is the target of a passive, every card of the bare plural (as « your Characters cannot … »).
        $target = $this->artifact('OP04-083')['text'][1]['instructions'][0]['target'];
        self::assertSame([['character'], 'your', 'all', true], [$target['categories'], $target['owner'],
            $target['quantity']['quantity'], $target['quantity']['implicit']]);
        // An active verb: the subject is the actor, here an anaphora to the selection.
        $actor = $this->artifact('OP08-043')['text'][0]['instructions'][1]['actor'];
        self::assertSame('t0.i0.target', $actor['refersTo']);
    }

    /** ADR 0271: a cost paid at each attack, lifting the prohibition for that attack only; never a condition. */
    public function testTheAttackTaxIsACostPerAttack(): void
    {
        $instruction = $this->artifact('OP08-043')['text'][0]['instructions'][1];
        $action = $instruction['unlessCost']['actions'][0]['instruction'];

        self::assertNull($instruction['unless']);
        self::assertSame('until_end_of_opponents_next_turn', $instruction['duration']);
        self::assertSame(['t0.i1.uk', false], [$instruction['unlessCost']['id'], $instruction['unlessCost']['optional']]);
        self::assertSame([['opponent_player'], 'trash', 2, 'hand_zone', 'their'], [$action['actor']['categories'],
            $action['verb'], $action['target']['quantity']['value'], $action['from']['zone'], $action['from']['owner']]);
        // « unless » followed by a condition stays the condition it was (schema 1.6).
        $condition = $this->artifact('EB04-005')['text'][0]['instructions'][0];
        self::assertSame('has', $condition['unless']['predicate']);
        self::assertArrayNotHasKey('unlessCost', $condition);
    }

    /** 10.2.10.1: « DON!! −X » as an action is the return of X DON!! from the field to the DON!! deck. */
    public function testDonMinusAsAnActionIsAReturn(): void
    {
        $written = $this->artifact('EB04-030')['text'][0]['instructions'][0];
        foreach (['OP18-068' => 0, 'OP18-069' => 0, 'OP18-071' => 0] as $number => $at) {
            $instruction = $this->artifact($number)['text'][0]['instructions'][$at];
            self::assertSame('DON!! −1', $instruction['target']['source']['text'], $number);
            foreach (['optional', 'verb', 'from', 'to'] as $field) {
                self::assertSame(self::bare($written[$field]), self::bare($instruction[$field]), "{$number} {$field}");
            }
            self::assertSame(self::bare($written['target']), self::bare($instruction['target']), $number);
        }
        // « you may DON!! −1 and rest this Character »: one choice for both.
        self::assertSame('t0.i1', $this->artifact('OP18-069')['text'][0]['instructions'][0]['optionalScope']);
    }

    /** ADR 0268: a plural participle takes up every selection of the run; `refersTo` stays a string or null. */
    public function testAPluralAnaphoraNamesEverySelection(): void
    {
        foreach (['OP07-059' => [0, 2, ['t0.i0.target', 't0.i1.target']],
            'OP14-009' => [1, 2, ['t1.i0.target', 't1.i1.target']]] as $number => [$effect, $at, $all]) {
            $target = $this->artifact($number)['text'][$effect]['instructions'][$at]['target'];
            self::assertSame([true, null, $all], [$target['resolved'], $target['refersTo'], $target['refersToAll']]);
        }
        // A singular participle keeps `refersTo`; EB02-021 takes up the target `gains` let the player select (5.1.27).
        self::assertArrayNotHasKey('refersToAll', $this->artifact('EB02-021')['text'][0]['instructions'][1]['target']);
        $selected = $this->artifact('EB02-021')['text'][0]['instructions'][1]['target'];
        self::assertSame('t0.i0.target', $selected['refersTo']);
    }

    /** ADR 0267: Nami's effect replaces the defeat of an empty deck; « you win the game » alone stays automatic. */
    public function testTheDefeatOfAnEmptyDeckIsReplaced(): void
    {
        $effect = $this->artifact('OP03-040')['text'][0];
        $replaces = $effect['replaces'];

        self::assertSame(['replacement', [], true], [$effect['category'], $effect['windows'], $effect['resolved']]);
        self::assertSame(['would', 'loses_game', ['self_player']], [$replaces['predicate'],
            $replaces['replacedPredicate'], $replaces['target']['categories']]);
        self::assertSame(['becomes', 'deck_zone', 'your', 0], [$replaces['condition']['predicate'],
            $replaces['condition']['count']['counted']['zone']['zone'],
            $replaces['condition']['count']['counted']['zone']['owner'], $replaces['condition']['quantity']['value']]);
        self::assertSame('wins_game', $effect['instructions'][0]['predicate']);
        self::assertSame('automatic', $this->artifact('OP09-118')['text'][1]['category']);
    }

    /** 8.1.3.4: a [Counter] that grants a replacement for the duration its event prints. */
    public function testAReplacementIsGranted(): void
    {
        $effect = $this->artifact('EB02-030')['text'][0];
        $granting = $effect['instructions'][0];
        $granted = $granting['granted'];

        self::assertSame(['activated', true, null, null, 'this_turn'], [$effect['category'], $effect['resolved'],
            $granting['verb'], $granting['predicate'], $granting['duration']]);
        self::assertSame(['t0.i0.e', 'replacement', 'would', 'ko', 'battle', null], [$granted['id'],
            $granted['category'], $granted['replaces']['predicate'], $granted['replaces']['verb'],
            $granted['replaces']['cause']['cause'], $granted['replaces']['duration']]);
        self::assertSame([true, 'trash'], [$granted['instructions'][0]['optional'], $granted['instructions'][0]['verb']]);
    }

    /** What the task leaves named, each card still unread, its family on the ledger. */
    public function testTheFamiliesLeftAreStillUnread(): void
    {
        // OP15-008 (Krieg) is read by E4/5.1.27 (`SchemaOneNineReadableFormsTest`), OP15-022 (Brook) by E4/5.1.28,
        // OP05-058 by E4/5.1.31 (schema 1.10, `SchemaOneTenReadingsTest`).
        foreach (['P-117' => 0] as $number => $at) {
            self::assertFalse($this->artifact($number)['text'][$at]['resolved'], $number);
        }
    }

    /**
     * A node with its identifiers and sources set aside.
     *
     * @return mixed
     */
    private static function bare(mixed $node): mixed
    {
        if (!\is_array($node)) {
            return $node;
        }
        unset($node['id'], $node['source']);

        return array_map(self::bare(...), $node);
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        $artifact = $this->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face?->text, $face?->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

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

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function canonical(array $node): array
    {
        if (!array_is_list($node)) {
            ksort($node);
        }

        return array_map(
            static fn (mixed $value): mixed => \is_array($value) ? self::canonical($value) : $value,
            $node,
        );
    }

    private function corpus(): TrackedCardCorpus
    {
        return $this->corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}

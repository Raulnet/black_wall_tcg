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
 * **The schema 1.9, its instructions and its replacements** (one-piece E4/5.1.26, ADR 0281, 0269, 0270, 0272, 0273,
 * 0277, 0280, 0284), on cards that print each form, against their English text:
 *
 * - one GOLDEN test per family and need read — the new goldens of the task (`producedBy` 5.1.26: EB03-055, EB05-061,
 *   OP11-024, P-049) and the goldens of the Sets refreshed with the reading (`covers`, below);
 * - the limits of each reading, on the cards that print the neighbouring form.
 */
final class SchemaOneNineInstructionsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.26') {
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
        $forms = ['instead_of_target', 'instead_of_instruction_read', 'instead_of_bare', 'play_cost_decrease_read',
            'once_per_turn_limit', 'alternative_replaced_event', 'attribute_granted', 'damage_amount_read',
            'actor_optional_read', 'optional_scope_read', 'player_cause_read', 'per_card_position',
            'reorganized_order_read'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** ADR 0269: a variant names the node it takes the place of — a target, an instruction, the target before. */
    public function testAVariantNamesWhatItReplaces(): void
    {
        $cases = ['OP04-094' => [2, 't0.i0.target', false], 'OP04-040' => [1, 't0.i0', true],
            'OP12-096' => [1, 't0.i0.target', true]];
        foreach ($cases as $number => [$at, $replaced, $optional]) {
            $effect = $this->artifact($number)['text'][0];
            $variant = $effect['instructions'][$at];
            self::assertNull($effect['replaces'], $number);
            self::assertNotNull($variant['condition'], $number);
            self::assertSame([$replaced, $optional], [$variant['insteadOf'], $variant['optional']], $number);
        }
        // « select … instead » is a variant, not a replacement: the effect stays activated by its [Main].
        self::assertSame('activated', $this->artifact('OP12-096')['text'][0]['category']);
    }

    /** ADR 0270: the payment, never the cost characteristic; the filter on the current cost. */
    public function testThePlayCostIsReduced(): void
    {
        foreach (['OP05-097', 'OP18-097'] as $number) {
            $effect = $this->artifact($number)['text'][0];
            $instruction = $effect['instructions'][0];
            self::assertSame(['permanent', 'give_modifier', 'play_cost_decrease', -1, 'hand_zone'], [
                $effect['category'], $instruction['verb'], $instruction['modifier']['modifier'],
                $instruction['modifier']['value'], $instruction['from']['zone']], $number);
            self::assertSame(['cost', 'or_more', 2], [$instruction['target']['filters'][1]['filter'],
                $instruction['target']['filters'][1]['comparator'], $instruction['target']['filters'][1]['value']]);
        }
        // « the next time you play … , the cost will be reduced » stays unread: a deferred window (⚖️ E4-19).
        self::assertFalse($this->artifact('OP02-025')['text'][0]['resolved']);
    }

    /** ADR 0272, 0273: a limit of its own, no option; a player as the cause. */
    public function testALimitAndAPlayerCause(): void
    {
        $limited = $this->artifact('OP10-118')['text'][0]['instructions'][0];
        self::assertSame(['cannot', 'ko', 'once_per_turn', false], [$limited['predicate'], $limited['verb'],
            $limited['limit'], $limited['optional']]);

        foreach (['OP15-098', 'EB05-061'] as $number) {
            $cause = $this->artifact($number)['text'][0]['replaces']['cause'];
            self::assertSame(['player', 'opponents'], [$cause['cause'], $cause['owner']], $number);
        }
        // « by your opponent's effect » keeps its reading: the effects only.
        $effect = $this->artifact('OP18-071')['text'][0]['replaces']['cause'];
        self::assertSame('card_effect', $effect['cause']);
    }

    /** 8.1.3.4: two replaced events joined by `or` are the options of one alternative. */
    public function testTwoReplacedEventsAreAnAlternative(): void
    {
        foreach (['OP08-045' => [0, ['leave', 'ko']], 'OP13-046' => [1, ['ko', 'leave']]] as $number => [$at, $verbs]) {
            $replaces = $this->artifact($number)['text'][$at]['replaces'];
            self::assertSame([null, null], [$replaces['verb'], $replaces['predicate']], $number);
            self::assertSame($verbs, [$replaces['choices'][0][0]['verb'], $replaces['choices'][1][0]['verb']]);
            self::assertSame([null, 'or'], [$replaces['choices'][0][0]['link'], $replaces['choices'][1][0]['link']]);
            foreach ($replaces['choices'] as [$event]) {
                self::assertSame(['would', 'this'], [$event['predicate'], $event['target']['owner']], $number);
            }
        }
    }

    /** ADR 0277, 0280: the position chosen card by card, for N cards, whichever printing. */
    public function testTopOrBottomIsChosenCardByCard(): void
    {
        $cases = ['OP17-050' => [0, 1], 'OP18-053' => [1, 1], 'OP01-073' => [1, 1], 'P-049' => [0, 1],
            'ST03-010' => [0, 1]];
        foreach ($cases as $number => [$effect, $at]) {
            $to = $this->artifact($number)['text'][$effect]['instructions'][$at]['to'];
            self::assertSame(['deck_zone', 'top_or_bottom', 'any_order', true], [$to['zone'], $to['position'],
                $to['order'], $to['perCard']], $number);
        }
        // One card revealed and « place the rest at the top or bottom »: nothing to choose card by card.
        self::assertArrayNotHasKey('perCard', $this->artifact('ST12-010')['text'][0]['instructions'][2]['to']);
        // Cards newly chosen from the hand: card by card too, ADR 0308 (E4/5.1.28).
        self::assertTrue($this->artifact('P-103')['text'][0]['instructions'][1]['to']['perCard']);
        // The Life zone, one card: no order printed, no `perCard`.
        self::assertArrayNotHasKey('perCard', $this->artifact('ST07-008')['text'][0]['instructions'][1]['to']);
    }

    /** 4.6.2.2, 2.5, 8.1.2: the amount a form prints, a granted attribute, whose « may » it is and how far it goes. */
    public function testAmountsAttributesAndOptions(): void
    {
        self::assertSame(1, $this->artifact('OP14-115')['text'][0]['instructions'][1]['amount']);
        self::assertSame(1, $this->artifact('EB03-055')['text'][1]['instructions'][0]['amount']);
        self::assertSame('tranche', $this->artifact('OP15-093')['text'][0]['instructions'][0]['attribute']);

        foreach (['OP12-075' => ['text', 1], 'OP17-117' => ['trigger', 0]] as $number => [$section, $at]) {
            $instruction = $this->artifact($number)[$section][0]['instructions'][$at];
            self::assertSame([['opponent_player'], false, true], [$instruction['actor']['categories'],
                $instruction['optional'], $instruction['actorOptional']], $number);
        }
        foreach (['OP11-024', 'OP12-048', 'PRB02-009', 'ST30-009'] as $number) {
            $first = $this->artifact($number)['text'][0]['instructions'][0];
            self::assertSame([true, 't0.i1'], [$first['optional'], $first['optionalScope']], $number);
        }
        // « You may » alone covers its own instruction only.
        self::assertArrayNotHasKey('optionalScope', $this->artifact('OP04-040')['text'][0]['instructions'][1]);
    }

    /**
     * What the task leaves named: each card still unread, its family on the ledger (E4/5.1.26.1 read OP03-040,
     * OP08-043, OP07-059 and OP18-068 — `SchemaOneNineRemainingTest`).
     */
    public function testTheFamiliesLeftAreStillUnread(): void
    {
        // OP15-008 (Krieg) is read by E4/5.1.27 (`SchemaOneNineReadableFormsTest`), and OP05-058, the last one, by
        // E4/5.1.31 (schema 1.10 `Instruction.eachActor`, `SchemaOneTenReadingsTest`): none is left.
        self::assertTrue($this->artifact('OP05-058')['text'][0]['resolved']);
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

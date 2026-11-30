<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Golden;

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
 * **The golden tests of the Set `OP-16`** (one-piece E4/5.1.19, ADR 0245): twenty-three cards whose artifact was read
 * node by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form
 * the Set taught the compiler and per family it named, and one per category of effect it prints. What each card says
 * and what its artifact carries is written in `src/Plugin/OnePieceCardGame/document/ast/op-16.md#tests-dor`.
 *
 * The folder `golden/OP-16/` also holds eight fixtures of E4/5.1.2, 5.1.3 and 5.1.5 (the cards of the deck lists) read
 * by their own tests: this test reads only the fixtures it produced (`producedBy` 5.1.19).
 */
final class SixteenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-16';
    private const PRODUCED_BY = '5.1.19';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.19). */
    private const FORMS = ['change_target_of_attack', 'name_including', 'coordinated_groups', 'alternative_recipient',
        'past_event_object', 'shared_source', 'copied_value', 'distinct_selection', 'deck_construction_rule',
        'keyword_effect', 'alternative_zone', 'only_characters'];

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::GOLDEN . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            if ($fixture['producedBy'] === self::PRODUCED_BY) {
                yield $fixture['card'] => [$fixture];
            }
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('fixtures')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = $this->corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame('OP-16', $fixture['set']);
        self::assertMatchesRegularExpression('/^OP16-/', $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
            "{$number}: the golden face is the tracked corpus's",
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testEveryFormAndFamilyHasAGoldenCard(): void
    {
        $covers = [];
        foreach (self::fixtures() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }

        self::assertCount(23, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * « **Change the target of the attack to** your [Eustass"Captain"Kid] with 5000 base power or more » — the verb
     * `change_attack_target`, its new target the printed group, as « Change the attack target to » reads it. `OP16-080`
     * reads its first target (`this Leader`) and keeps « or to one of … » unread (`alternative_recipient`). The guard:
     * « Change the attack target to the selected Character » still reads its anaphora.
     */
    public function testTheTargetOfTheAttack(): void
    {
        $kid = $this->artifact('ST36-005')['text'][0]['instructions'][0];
        $teach = $this->artifact('OP16-080')['text'][1]['instructions'][0];

        self::assertSame([true, 'change_attack_target', 'your', 'name'], [$kid['resolved'], $kid['verb'],
            $kid['target']['owner'], $kid['target']['filters'][0]['filter']]);
        // Since E4/5.1.31 (schema 1.10): « to this Leader or to one of your … Character cards » is `Selector.oneOf`.
        self::assertSame([true, 'change_attack_target', null, ['leader'], ['character_card']], [$teach['resolved'],
            $teach['verb'], $teach['target']['owner'], $teach['target']['oneOf'][0]['categories'],
            $teach['target']['oneOf'][1]['categories']]);
        $guard = $this->artifact('EB01-038')['text'][0]['instructions'][1];
        self::assertSame(['change_attack_target', 't0.i0.target'], [$guard['verb'], $guard['target']['refersTo']]);
    }

    /**
     * « Then, **if your deck has 0 cards**, set up to 1 of your Characters as active » — the player who owns the zone,
     * `has`, the count of cards with the zone, as « you have 0 cards in your deck » is written. The guards: a zone no
     * player owns, and a negated `has`, are not read.
     */
    public function testAZoneAsTheSubjectOfACount(): void
    {
        $condition = $this->artifact('OP15-022')['text'][1]['instructions'][1]['condition'];

        self::assertSame([true, ['self_player'], 'has', 'exactly_n', 0, 'deck_zone', 'your'], [$condition['resolved'],
            $condition['subject']['categories'], $condition['predicate'], $condition['object']['quantity']['quantity'],
            $condition['object']['quantity']['value'], $condition['object']['zone']['zone'],
            $condition['object']['zone']['owner']]);
        foreach (['if the deck has 0 cards', 'if your deck does not have 0 cards'] as $printed) {
            $guard = $this->assembled('OP15-022', '[Activate: Main] Trash 4 cards from the top of your deck. Then, '
                . "{$printed}, set up to 1 of your Characters as active.");
            $subject = $guard['text'][0]['instructions'][1]['condition']['subject'] ?? null;
            self::assertNotSame(['self_player'], $subject['categories'] ?? null, $printed);
        }
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        self::assertNotNull($face, $number);
        $artifact = $this->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face->text, $face->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    /**
     * An artifact assembled from a text the corpus does not print, under a number it does — a guard with no card.
     *
     * @return array<string, mixed>
     */
    private function assembled(string $number, string $text): array
    {
        return $this->assemble($number, new CardFace('en', $text, null));
    }

    /** @return array<string, mixed> */
    private function assemble(string $number, CardFace $face): array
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

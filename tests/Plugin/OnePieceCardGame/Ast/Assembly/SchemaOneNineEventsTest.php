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
 * **The schema 1.9, its events and its conditions** (one-piece E4/5.1.25, ADR 0281, 0266, 0283), on cards that print
 * each form, against their English text:
 *
 * - one GOLDEN test per family read — the new goldens of the task (`producedBy` 5.1.25: any damage dealt, OP03-043;
 *   a fact of this turn that opens a permanent effect, ST33-004) and the goldens of the Sets refreshed with the
 *   reading (`covers`, below);
 * - the limits of each reading, on the cards that print the neighbouring form.
 */
final class SchemaOneNineEventsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.25') {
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
        $forms = ['damage_event_attack', 'damage_event_any', 'recipient_event_read', 'count_event_read', 'count_leaf_sum',
            'count_leaf_plus', 'past_event_perfect', 'past_event_passive', 'past_turn_read', 'outside_phase_read',
            'turn_number_read', 'both_players_phase_read', 'placed_in_phase_read'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** ADR 0266: with no precision, any damage; the subject of the attack and its cause when « attack » is printed. */
    public function testDamageIsDealtToAPlayer(): void
    {
        $any = $this->artifact('OP03-043')['text'][0]['windows'][0]['event'];
        self::assertSame([['self_player'], null, 'deal_damage', null, ['opponent_player']], [
            $any['subject']['categories'], $any['predicate'], $any['verb'], $any['cause'],
            $any['recipient']['categories']]);

        foreach (['OP03-041' => 1, 'OP03-047' => 0, 'OP03-051' => 0, 'OP03-040' => 1, 'P-117' => 1] as $number => $at) {
            $event = $this->artifact($number)['text'][$at]['windows'][0]['event'];
            self::assertSame(['this', 'deal_damage', 'battle', ['opponent_player']], [$event['subject']['owner'],
                $event['verb'], $event['cause']['cause'], $event['recipient']['categories']], $number);
        }
        // A zone where cards ARRIVE is no recipient (« to the top of your Life cards »).
        self::assertSame('life_zone', $this->artifact('OP05-098')['text'][0]['instructions'][0]['to']['zone']);
    }

    /** 6.5.5.1: the DON!! card undergoes the gift, the card printed as the subject receives it. */
    public function testAGivenCardIsTheRecipient(): void
    {
        $event = $this->artifact('OP02-002')['text'][0]['windows'][0]['event'];
        self::assertSame('or', $event['operator']);
        foreach ($event['operands'] as $operand) {
            self::assertSame([['don_card'], 'is', 'give_don'], [$operand['subject']['categories'],
                $operand['predicate'], $operand['verb']]);
        }
        self::assertSame([['leader'], ['character']], [$event['operands'][0]['recipient']['categories'],
            $event['operands'][1]['recipient']['categories']]);
    }

    /** 1.3.6: a count compared to a number — its sum, two zones added, the event of a count that becomes a value. */
    public function testACountIsCompared(): void
    {
        $sum = $this->artifact('OP10-022')['text'][0]['instructions'][0]['condition'];
        self::assertSame(['is', null, 'cost', 5, 'or_more'], [$sum['predicate'], $sum['subject'],
            $sum['count']['sum'], $sum['quantity']['value'], $sum['quantity']['comparator']]);

        $zones = $this->artifact('OP04-040')['text'][0]['instructions'][0]['condition'];
        self::assertSame(['life_zone', 'hand_zone', 4, 'or_less'], [$zones['count']['counted']['zone']['zone'],
            $zones['count']['plus'][0]['zone']['zone'], $zones['quantity']['value'], $zones['quantity']['comparator']]);

        $event = $this->artifact('OP05-098')['text'][0]['windows'][0]['event'];
        self::assertSame(['becomes', ['life_card'], 'your', 0, null], [$event['predicate'],
            $event['count']['counted']['categories'], $event['count']['counted']['owner'], $event['quantity']['value'],
            $event['quantity']['comparator']]);
    }

    /** 7.1, 10.2.1.1: a fact that HAS happened during the turn — the perfect, or « During the turn in which ». */
    public function testAPastFactIsMarked(): void
    {
        $active = $this->artifact('OP15-002')['text'][1]['instructions'][0]['condition'];
        self::assertSame([null, 'activate', ['event'], 'this_turn', true], [$active['predicate'], $active['verb'],
            $active['object']['categories'], $active['duration'], $active['past']]);

        $passive = $this->artifact('OP16-100')['text'][0]['instructions'][0]['condition'];
        self::assertSame(['is', 'ko', 'this_turn', true], [$passive['predicate'], $passive['verb'],
            $passive['duration'], $passive['past']]);

        $turn = $this->artifact('ST33-004')['text'][0]['condition'];
        self::assertSame(['is', 'trash', 'card_effect', 'this_turn', true], [$turn['predicate'], $turn['verb'],
            $turn['cause']['cause'], $turn['duration'], $turn['past']]);

        // An awaited event over a duration is not a fact (« if the selected Character attacks during this turn »).
        self::assertArrayNotHasKey('past', $this->artifact('ST21-003')['text'][0]['instructions'][1]['condition']);
        // « If this Leader battles your opponent's Character during this turn » (present tense, an action after it): a
        // fact, ADR 0306 (E4/5.1.28).
        self::assertTrue($this->artifact('OP12-020')['text'][0]['instructions'][0]['condition']['past']);
    }

    /** 6.1.1, 6.2, 6.3.1, 6.4.1: a turn's rank, two players' phase, a phase excluded, the phase of a past fact. */
    public function testPhasesAndTurns(): void
    {
        $rank = $this->artifact('OP15-058')['text'][1]['instructions'][0]['condition'];
        self::assertSame(['is', null, ['value' => 2, 'comparator' => 'or_more']], [$rank['predicate'],
            $rank['subject'], array_diff_key($rank['turnNumber'], ['source' => true])]);

        $both = $this->artifact('OP05-040')['text'][0]['instructions'][0];
        self::assertSame(['will_not', 'active', 'refresh_phase', 'your', ['opponents']], [$both['predicate'],
            $both['state'], $both['phase']['phase'], $both['phase']['owner'], $both['phase']['plus']]);

        $outside = $this->artifact('OP05-053')['text'][0]['windows'][0]['event'];
        self::assertSame(['draw', 'draw_phase', 'your'], [$outside['verb'], $outside['outside']['phase'],
            $outside['outside']['owner']]);

        $placed = $this->artifact('OP13-003')['text'][0]['instructions'][0]['target']['filters'][0];
        self::assertSame(['past_event', 'place', 'don_phase'], [$placed['filter'], $placed['value']['verb'],
            $placed['value']['phase']['phase']]);
    }

    /** 5.2.1: « at the start of the game » printed after a deck construction rule in one sentence is not read. */
    public function testTheGameStartIsNotRead(): void
    {
        self::assertFalse($this->artifact('OP13-079')['text'][0]['resolved']);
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

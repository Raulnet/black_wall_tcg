<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\Clause;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\ClauseLink;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\PartKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentedSection;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentPart;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The effect segmenter of the One Piece text compiler** (one-piece E4/2.2) on REAL texts: the ten CardAst fixtures,
 * whose effects, headers, costs, clauses and dropped notes are the target; then one case per rule of the cut, on
 * cards of the tracked corpus; the exact tiling of every English section; determinism; and the cards that print each
 * form of the segmenter supplement of the lexicon.
 */
final class OnePieceEffectSegmenterTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const FIXTURES = __DIR__ . '/../../Fixtures/CardAst/valid';

    /** @var array<string, array{text: ?string, triggerText: ?string}>|null */
    private static ?array $faces = null;
    private static ?OnePieceTextLexer $lexer = null;
    private static ?OnePieceEffectSegmenter $segmenter = null;

    private static function segment(string $text): SegmentedSection
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);
        self::$lexer ??= new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json'));
        self::$segmenter ??= new OnePieceEffectSegmenter($lexicon, $dictionary);

        return self::$segmenter->segment(self::$lexer->lex($text, 'en'));
    }

    /** @return array<string, array{text: ?string, triggerText: ?string}> */
    private static function faces(): array
    {
        if (self::$faces === null) {
            $corpus = json_decode((string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'), true);
            self::$faces = [];
            foreach ($corpus['cards'] as $card) {
                self::$faces[$card['number']] = $card['english'] ?? ['text' => null, 'triggerText' => null];
            }
        }

        return self::$faces;
    }

    private static function face(string $number, string $section = 'text'): string
    {
        $text = self::faces()[$number][$section] ?? null;
        self::assertIsString($text, "{$number} has an English {$section}");

        return $text;
    }

    /** @return list<string> the texts of the parts of some kinds */
    private static function texts(EffectSegment $segment, PartKind ...$kinds): array
    {
        return array_map(static fn (SegmentPart $part): string => $part->text(), $segment->ofKind(...$kinds));
    }

    /** @return list<string> */
    private static function clauseTexts(EffectSegment $segment): array
    {
        return array_map(static fn (Clause $clause): string => $clause->text(), $segment->clauses);
    }

    /** @return iterable<string, array{string}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            yield basename($file, '.json') => [$file];
        }
    }

    #[DataProvider('fixtures')]
    public function test_the_fixture_effects_are_cut_as_the_fixture_reads_them(string $file): void
    {
        $fixture = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        $dropped = [];
        foreach (['text' => 'text', 'trigger' => 'triggerText'] as $section => $field) {
            $text = $fixture['english'][$field];
            $effects = $fixture['artifact'][$section];
            $segmented = $text === null ? null : self::segment($text);
            self::assertCount(\count($effects), $segmented->segments ?? [], "{$fixture['card']} {$section}");
            foreach ($effects as $index => $effect) {
                self::assertNotNull($segmented);
                self::assertEffect($effect, $segmented->segments[$index], "{$fixture['card']} {$effect['id']}");
            }
            foreach ($segmented?->ofKind(PartKind::NoteDropped) ?? [] as $note) {
                $dropped[] = [$section, $note->start, $note->end, $note->keyword, $note->symbol];
            }
        }
        $expected = [];
        foreach ($fixture['artifact']['diagnostics'] as $diagnostic) {
            if ($diagnostic['code'] === 'parenthesis_dropped') {
                $source = $diagnostic['source'];
                $expected[] = [$diagnostic['section'], $source['start'], $source['end'], $diagnostic['keyword'],
                    $diagnostic['symbol']];
            }
        }
        self::assertSame($expected, $dropped, $fixture['card'] . ' dropped notes');
    }

    /**
     * The fixture effect against its segment. The one mapping the segmenter leaves to the assembler (E4/3.1): a header
     * condition is `Effect.condition` for a permanent effect, the end of `replaces` for a replacement, and otherwise
     * the condition of the first instruction, whose `source` then starts with it.
     *
     * @param array<string, mixed> $effect
     */
    private static function assertEffect(array $effect, EffectSegment $segment, string $label): void
    {
        $source = $effect['source'];
        self::assertSame([$source['start'], $source['end']], [$segment->start, $segment->readEnd()], $label);
        $headers = static fn (array $parts): array => array_map(
            static fn (SegmentPart $p): array => [$p->keyword, $p->start, $p->end],
            $parts,
        );
        $nodes = static fn (array $nodes): array => array_map(
            static fn (array $n): array => [$n['keyword'], $n['source']['start'], $n['source']['end']],
            $nodes,
        );
        self::assertSame($nodes($effect['windows']), $headers($segment->windows), "{$label} windows");
        self::assertSame($nodes($effect['restrictions']), $headers($segment->restrictions), "{$label} restrictions");
        self::assertSame(
            array_column($effect['restrictions'], 'value'),
            array_map(static fn (SegmentPart $p): ?int => $p->value, $segment->restrictions),
        );
        self::assertSame($nodes($effect['effectKeywords']), $headers($segment->effectKeywords), "{$label} keywords");
        $cost = $effect['cost'] === null ? null : [$effect['cost']['source']['start'], $effect['cost']['source']['end'],
            $effect['cost']['optional']];
        self::assertSame($cost, $segment->cost === null ? null
            : [$segment->cost->start(), $segment->cost->end(), $segment->cost->optional], "{$label} cost");
        self::assertSame($effect['accordingToRules'], $segment->accordingToRules, "{$label} according to the rules");
        self::assertCondition($effect, $segment, $label);
        self::assertCount(\count($effect['instructions']), $segment->clauses, "{$label} clauses");
        foreach ($effect['instructions'] as $index => $instruction) {
            $clause = $segment->clauses[$index];
            $start = $index === 0 && $segment->condition !== null && $effect['condition'] === null
                && $effect['replaces'] === null ? $segment->condition->start : $clause->start();
            self::assertSame(
                [$instruction['source']['start'], $instruction['source']['end']],
                [$start, $clause->end()],
                "{$instruction['id']} source",
            );
            self::assertSame($instruction['link'], $clause->link?->value, "{$instruction['id']} link");
            self::assertSame($instruction['optional'], $clause->optional, "{$instruction['id']} optional");
            $condition = $instruction['condition']['source'] ?? null;
            $lifted = $effect['condition'] !== null || $effect['replaces'] !== null;
            $read = $clause->condition ?? ($index === 0 && !$lifted ? $segment->condition : null);
            self::assertSame(
                $condition === null ? null : [$condition['start'], $condition['end']],
                $read === null ? null : [$read->start, $read->end],
                "{$instruction['id']} condition",
            );
        }
    }

    /** @param array<string, mixed> $effect */
    private static function assertCondition(array $effect, EffectSegment $segment, string $label): void
    {
        if ($effect['condition'] !== null) {
            $source = $effect['condition']['source'];
            self::assertSame(
                [$source['start'], $source['end']],
                [$segment->condition?->start, $segment->condition?->end],
                "{$label} condition",
            );
        }
        if ($effect['replaces'] !== null) {
            self::assertSame($effect['replaces']['source']['end'], $segment->condition?->end, "{$label} replaces");
            self::assertTrue($segment->clauses[0]->replacement, "{$label} instead");
        }
    }

    public function test_a_simple_effect_is_one_window_and_one_clause(): void
    {
        $effect = self::segment(self::face('OP01-029', 'triggerText'))->segments;

        self::assertCount(1, $effect);
        self::assertSame(['[Trigger]'], self::texts($effect[0], PartKind::EffectKeyword));
        self::assertSame(
            ['Up to 1 of your Leader or Character cards gains +1000 power during this turn'],
            self::clauseTexts($effect[0]),
        );
    }

    public function test_two_lines_are_two_effects_with_their_own_headers(): void
    {
        $effects = self::segment(self::face('EB01-001'))->segments;

        self::assertCount(2, $effects);
        self::assertSame([], $effects[0]->windows);
        self::assertSame(['[DON!! x1]'], self::texts($effects[1], PartKind::Restriction));
        self::assertSame(1, $effects[1]->restrictions[0]->value);
        self::assertSame(['[When Attacking]'], self::texts($effects[1], PartKind::Window));
    }

    public function test_what_precedes_the_colon_is_the_cost(): void
    {
        $effect = self::segment(self::face('OP01-003'))->segments[0];

        self::assertNotNull($effect->cost);
        self::assertFalse($effect->cost->optional);
        self::assertSame('➃', implode('', array_map(static fn ($t): string => $t->text, $effect->cost->actions())));
        self::assertSame(':', $effect->cost->colon()->text());
    }

    public function test_you_may_before_a_cost_makes_it_optional(): void
    {
        $effect = self::segment(self::face('EB01-002'))->segments[1];

        self::assertNotNull($effect->cost);
        self::assertTrue($effect->cost->optional);
        self::assertSame('You may', $effect->cost->optionalMarker?->text());
        self::assertSame(['trash 1 card from your hand'], self::texts($effect, PartKind::Cost));
        self::assertSame(
            ['If your Leader has the {Land of Wano} or {Whitebeard Pirates} type'],
            self::texts($effect, PartKind::Condition),
        );
    }

    public function test_then_does_not_bind_and_if_does(): void
    {
        $then = self::segment(self::face('OP04-038'))->segments[0]->clauses;
        $if = self::segment(self::face('OP03-043'))->segments[0]->clauses;

        self::assertSame([null, ClauseLink::Then], array_map(static fn (Clause $c): ?ClauseLink => $c->link, $then));
        self::assertSame(
            'K.O. up to 1 of your opponent\'s rested Characters with a cost of 6 or less',
            $then[1]->text(),
        );
        self::assertSame([null, ClauseLink::If], array_map(static fn (Clause $c): ?ClauseLink => $c->link, $if));
        self::assertSame('If you do', $if[1]->condition?->text());
        self::assertTrue($if[0]->optional);
    }

    public function test_a_condition_opens_the_effect_and_keeps_its_listed_commas(): void
    {
        $effect = self::segment(self::face('OP11-117'))->segments[0];
        $clause = self::segment(self::face('OP01-029'))->segments[0]->clauses[1];

        self::assertSame('If your Leader is [Shirahoshi]', $effect->condition?->text());
        self::assertSame(ClauseLink::Then, $clause->link);
        self::assertSame('if you have 2 or less Life cards', $clause->condition?->text());
        self::assertSame(
            'If your Leader has the {Blackbeard Pirates} type, and this Character was played on this turn',
            self::segment(self::face('OP10-086'))->segments[1]->condition?->text(),
        );
    }

    public function test_the_note_of_a_keyword_is_dropped_and_names_it(): void
    {
        $effect = self::segment(self::face('EB01-017'))->segments[0];
        $note = $effect->ofKind(PartKind::NoteDropped)[0];

        self::assertSame('blocker', $note->keyword);
        self::assertSame([], $effect->clauses);
        self::assertSame(9, $effect->readEnd());
    }

    public function test_a_parenthesis_that_explains_no_keyword_is_kept_in_the_body(): void
    {
        $clause = self::segment(self::face('OP02-051'))->segments[0]->clauses[0];
        $notes = array_values(array_filter(
            $clause->parts,
            static fn (SegmentPart $p): bool => $p->kind === PartKind::NoteKept,
        ));
        self::assertCount(1, $notes);
        $note = $notes[0];

        self::assertSame('(s)', $note->text());
        self::assertSame('Draw card(s) so that you have 3 cards in your hand', $clause->text());
        $body = implode('', array_map(static fn ($t): string => $t->text, $clause->body()));
        self::assertStringContainsString('card(s)', $body);
    }

    public function test_two_headers_and_a_slash_are_one_effect_with_two_windows(): void
    {
        $effects = self::segment(self::face('OP04-038'))->segments;

        self::assertCount(1, $effects);
        $windows = array_map(static fn (SegmentPart $p): ?string => $p->keyword, $effects[0]->windows);
        self::assertSame(['main', 'counter'], $windows);
        self::assertSame(['/'], self::texts($effects[0], PartKind::HeaderSeparator));
    }

    public function test_a_list_of_options_belongs_to_the_clause_that_announces_it(): void
    {
        $effects = self::segment(self::face('EB01-052'))->segments;
        $dash = self::segment(self::face('ST07-010'))->segments[0]->clauses[0];

        self::assertCount(2, $effects);
        $choose = $effects[1]->clauses[0];
        self::assertSame('Choose one', $choose->text());
        self::assertSame([':'], self::texts($effects[1], PartKind::ListColon));
        self::assertNull($effects[1]->cost);
        self::assertCount(2, $choose->options);
        self::assertSame('Turn all of your Life cards face-down', $choose->options[1]->clauses[0]->text());
        self::assertSame(['-', '-'], array_map(static fn ($o): string => $o->marker->text(), $dash->options));
    }

    public function test_a_permanent_effect_without_a_verb_is_an_effect(): void
    {
        $treat = self::segment(self::face('EB02-016'))->segments;
        $rules = self::segment(self::face('OP01-075'))->segments[0];

        self::assertCount(2, $treat);
        self::assertTrue($treat[0]->accordingToRules);
        self::assertSame(['Also treat this card\'s name as [Tony Tony.Chopper]'], self::clauseTexts($treat[0]));
        self::assertTrue($rules->accordingToRules);
        self::assertSame(['Under the rules of this game'], self::texts($rules, PartKind::AccordingToRules));
        self::assertTrue($rules->clauses[0]->optional);
    }

    public function test_a_colon_inside_a_keyword_or_announcing_a_list_closes_no_cost(): void
    {
        $choose = self::segment(self::face('OP06-021'))->segments[0];

        self::assertSame(['[Activate: Main]'], self::texts($choose, PartKind::Window));
        self::assertNull($choose->cost);
        self::assertSame([':'], self::texts($choose, PartKind::ListColon));
    }

    public function test_a_header_after_the_end_of_a_sentence_opens_an_effect_on_the_same_line(): void
    {
        $period = self::segment(self::face('EB01-002'))->segments;
        $note = self::segment(self::face('EB01-006'))->segments;

        self::assertCount(2, $period);
        self::assertSame(['[On Your Opponent\'s Attack]'], self::texts($period[1], PartKind::Window));
        self::assertCount(2, $note);
        self::assertSame(['[DON!! x2]'], self::texts($note[1], PartKind::Restriction));
    }

    public function test_and_before_a_verb_or_a_condition_opens_a_clause_and_instead_of_stays_in_the_body(): void
    {
        $clauses = self::segment(self::face('OP03-027'))->segments[0]->clauses;
        $insteadOf = self::segment(self::face('OP05-001'))->segments[0]->clauses[0];

        self::assertSame(ClauseLink::And, $clauses[1]->link);
        self::assertSame('if you don\'t have [Buchi]', $clauses[1]->condition?->text());
        self::assertFalse($insteadOf->replacement);
        self::assertStringEndsWith('instead of that Character being K.O.\'d', $insteadOf->text());
    }

    public function test_every_english_section_of_the_corpus_is_tiled_exactly(): void
    {
        $failed = [];
        $sections = 0;
        foreach (self::faces() as $number => $face) {
            foreach (['text', 'triggerText'] as $field) {
                $text = $face[$field] ?? null;
                if ($text === null) {
                    continue;
                }
                ++$sections;
                if (!self::segment($text)->covers($text)) {
                    $failed[] = "{$number} {$field}";
                }
            }
        }

        self::assertGreaterThan(3000, $sections);
        self::assertSame([], $failed);
    }

    public function test_the_same_tokens_give_the_same_segments(): void
    {
        $dump = static fn (SegmentedSection $s): string => (string) json_encode(array_map(
            static fn (SegmentPart $p): array => $p->toArray(),
            $s->parts(),
        ));
        $text = self::face('EB01-052');

        self::assertSame($dump(self::segment($text)), $dump(self::segment($text)));
    }

    public function test_every_form_of_the_segmenter_supplement_is_printed_by_its_cards(): void
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $table = (new OnePieceLexicon($dictionary))->table('en');
        $supplement = json_decode((string) file_get_contents($dictionary . '/lexicon.en.segmenter.json'), true);
        self::assertSame('en', $supplement['language']);
        foreach ($supplement['entries'] as $data) {
            $entry = new LexiconEntry($data['dictionary'], $data['id']);
            self::assertSame([], $table->forms($entry), "{$entry->key()} is not in the lexicon yet");
            foreach ($data['forms'] as $form) {
                $pattern = LexiconFormPattern::compile(new LexiconForm($form['form'], $form['cards']), $table, $entry);
                self::assertNotEmpty($form['cards']);
                foreach ($form['cards'] as $card) {
                    $face = self::faces()[$card] ?? [];
                    self::assertMatchesRegularExpression(
                        $pattern,
                        ($face['text'] ?? '') . "\n" . ($face['triggerText'] ?? ''),
                        "{$card} prints \"{$form['form']}\"",
                    );
                }
            }
        }
    }
}

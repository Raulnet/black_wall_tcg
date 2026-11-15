<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\Keyword;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\OnePieceCardGame\Service\Keyword\KeywordExtraction;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\PrintedKeyword;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * **The keywords a One Piece card text prints, read from the closed dictionary** (one-piece E1/2.2).
 *
 * The sentences are REAL: each is a rule of the « Règles complètes » 1.2.1 read by number through
 * {@see OnePieceRulebookParser}, or a form of the OP-16 fixture — never a sentence written for the test, except
 * the two that the brief names as constructed (a `DON!! -3` and the curly apostrophe), since neither the rulebook
 * nor OP-16 prints an integer after `DON!! -` nor a curly apostrophe inside a bracket.
 */
final class OnePieceKeywordExtractorTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../..';
    private const DICTIONARY = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';
    private const RULEBOOK = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';
    private const SOURCE_DIR = '/src/Plugin/OnePieceCardGame/Service/Keyword/';
    private const CARD_FORMS = __DIR__ . '/../../Fixtures/op16-bracketed-forms.json';
    /** The English harvest's bracketed forms and witness cards (task 1.3.1), replayed in a tracked fixture. */
    private const EN_WITNESSES = __DIR__ . '/../../Fixtures/en-keyword-witnesses.json';

    /** The 18 keyword forms of the OP-16 measure, with the entry each one is. */
    private const OP16_KEYWORDS = [
        '[Jouée]' => ['on_play', null],
        '[Déclenchement]' => ['trigger', null],
        '[Activation : Principale]' => ['activate_main', null],
        '[Bloqueur]' => ['blocker', null],
        '[En cas de KO]' => ['on_ko', null],
        '[Une fois par tour]' => ['once_per_turn', null],
        '[Principale]' => ['main', null],
        '[En attaquant]' => ['when_attacking', null],
        '[DON!! x1]' => ['don_x', 1],
        '[Contre]' => ['counter', null],
        '[Initiative]' => ['rush', null],
        '[Votre tour]' => ['your_turn', null],
        '[Fin de votre tour]' => ['end_of_your_turn', null],
        '[Imblocable]' => ['unblockable', null],
        '[Attaque adverse]' => ['on_opponents_attack', null],
        '[Tour adverse]' => ['opponents_turn', null],
        '[Double attaque]' => ['double_attack', null],
        '[Initiative : Personnage]' => ['rush_character', null],
    ];

    /** @var array<string, ParsedRule>|null */
    private static ?array $rules = null;

    public function test_every_bracketed_entry_is_recognised_in_the_rule_that_defines_it(): void
    {
        foreach (self::dictionary() as $entry) {
            if ($entry['bracketed'] !== true || isset($entry['parameter'])) {
                continue;
            }
            $definition = self::rule($entry['rule'] . '.1');

            self::assertContainsEquals(new PrintedKeyword($entry['id']), self::extract($definition)->keywords);
        }
    }

    public function test_the_parameterised_bracketed_entry_is_recognised_on_its_card_form_with_its_value(): void
    {
        // 10.2.9.1 prints `[DON!! xX]`: X is the symbol, not a value — so the definition gives no keyword…
        self::assertSame([], self::ids(self::extract(self::rule('10.2.9.1'))));
        self::assertContains('[DON!! xX]', self::extract(self::rule('10.2.9.1'))->undeclared);
        // …and the card form gives one, valued.
        self::assertEquals([new PrintedKeyword('don_x', 1)], self::extract('[DON!! x1]')->keywords);
    }

    public function test_the_unbracketed_entries_are_recognised_in_their_definitions(): void
    {
        self::assertEquals([new PrintedKeyword('ko')], self::extract(self::rule('10.2.1.2'))->keywords);
        self::assertEquals([new PrintedKeyword('trash')], self::extract(self::rule('10.2.14.1'))->keywords);
        // 10.2.10.1 prints « DON!! -X »: no integer, no value, no keyword.
        self::assertSame([], self::extract(self::rule('10.2.10.1'))->keywords);
        // Constructed: no text at hand prints an integer there.
        $constructed = self::extract('DON!! -3 : piochez 1 carte.');
        self::assertEquals([new PrintedKeyword('don_minus_x', 3)], $constructed->keywords);
    }

    public function test_the_op16_keyword_forms_are_recognised_and_its_cited_names_are_undeclared(): void
    {
        $measure = self::json(self::CARD_FORMS);
        self::assertCount(18, $measure['keywords']);
        self::assertCount(17, $measure['names']);
        self::assertSame(array_keys(self::OP16_KEYWORDS), array_keys($measure['keywords']));

        foreach (self::OP16_KEYWORDS as $form => [$id, $value]) {
            $extraction = self::extract($form);
            self::assertEquals([new PrintedKeyword($id, $value)], $extraction->keywords, $form);
            self::assertSame([], $extraction->undeclared, $form);
        }
        foreach (array_keys($measure['names']) as $name) {
            $extraction = self::extract((string) $name);
            self::assertSame([], $extraction->keywords, (string) $name);
            self::assertSame([(string) $name], $extraction->undeclared);
        }
    }

    public function test_two_values_of_one_keyword_are_two_occurrences_deduplicated_in_first_appearance_order(): void
    {
        $text = '[DON!! x2] [En attaquant] [Une fois par tour] [DON!! x1] [En attaquant] [Shanks] [DON!! x2] [Shanks]';

        self::assertEquals([
            new PrintedKeyword('don_x', 2),
            new PrintedKeyword('when_attacking'),
            new PrintedKeyword('once_per_turn'),
            new PrintedKeyword('don_x', 1),
        ], self::extract($text)->keywords);
        self::assertSame(['[Shanks]'], self::extract($text)->undeclared);
    }

    public function test_the_order_mixes_bracketed_and_unbracketed_forms_and_runs_through_the_trigger_text(): void
    {
        // 10.2.1.3, as printed: `[En cas de KO]` first, then a « mise KO » outside the brackets.
        self::assertSame(['on_ko', 'ko'], self::ids(self::extract(self::rule('10.2.1.3'))));
        self::assertSame(['on_ko'], self::ids(self::extract('[En cas de KO]')));

        $extraction = (new OnePieceKeywordExtractor(self::ROOT . self::DICTIONARY))
            ->extract('[Jouée] [Monkey D. Luffy]', '[Déclenchement] [Jouée] [Yamato]');
        self::assertSame(['on_play', 'trigger'], self::ids($extraction));
        self::assertSame(['[Monkey D. Luffy]', '[Yamato]'], $extraction->undeclared);
    }

    public function test_the_counter_value_is_not_the_counter_keyword(): void
    {
        // 7.1.3.1.1 prints the Counter value of a Character (2.10), 10.2.4 the keyword of an Event.
        $value = self::extract(self::rule('7.1.3.1.1'));

        self::assertNotContains('counter', self::ids($value));
        self::assertContains('[(Symbole) Contre]', $value->undeclared);
    }

    public function test_the_attested_typography_is_normalised_and_the_printed_span_is_kept(): void
    {
        // The space of the 10.2.9 heading is removed before comparison; the span is returned as printed.
        self::assertSame(['[DON !! xX]'], self::extract(self::rule('10.2.9'))->undeclared);
        self::assertEquals([new PrintedKeyword('don_x', 2)], self::extract('[DON !! x2]')->keywords);
        // Constructed: one cited name in both apostrophes is a single undeclared span, as first printed.
        $curly = "[Prisonniers d\u{2019}Impel Down]";
        self::assertSame([$curly], self::extract($curly . " [Prisonniers d'Impel Down]")->undeclared);
        // Not attested, not normalised: a colon without its spaces is not the keyword.
        self::assertSame(['[Activation: Principale]'], self::extract('[Activation: Principale]')->undeclared);
    }

    /**
     * Attested by the list itself (2.1): the cards print a NO-BREAK SPACE U+00A0 inside their keywords —
     * `[Activation : Principale]` before the colon, `[DON!! x1]` before the `x`, `[Initiative : Personnage]` (the 2.1
     * measures it on the whole Set); it is read as a space, and the span is returned as printed. U+202F is not.
     */
    public function test_a_no_break_space_is_read_as_a_space(): void
    {
        $printed = "[Activation\u{A0}: Principale] [DON!!\u{A0}x1] [Initiative\u{A0}: Personnage] [Nami\u{A0}!!]";
        $extraction = self::extract($printed);

        self::assertEquals([
            new PrintedKeyword('activate_main'),
            new PrintedKeyword('don_x', 1),
            new PrintedKeyword('rush_character'),
        ], $extraction->keywords);
        self::assertSame(["[Nami\u{A0}!!]"], $extraction->undeclared);
        $narrow = "[Activation\u{202F}: Principale]";
        self::assertSame([$narrow], self::extract($narrow)->undeclared);
    }

    public function test_the_whole_rulebook_measures_no_false_positive(): void
    {
        $unbracketed = [];
        $undeclared = [];
        foreach (self::rules() as $number => $rule) {
            $extraction = self::extract($rule->text);
            foreach (array_intersect(self::ids($extraction), ['ko', 'trash', 'don_minus_x']) as $id) {
                $unbracketed[$id][] = $number;
            }
            array_push($undeclared, ...$extraction->undeclared);
        }

        // Measured on the 1.2.1 rulebook: each hit is a use of the keyword (« mise KO », « Défausser »).
        self::assertSame([
            'ko' => ['3.5.1', '7.1.4.1.2', '10.2.1', '10.2.1.1', '10.2.1.2', '10.2.1.3', '10.2.17.1'],
            'trash' => ['10.2.14', '10.2.14.1'],
        ], $unbracketed);
        // Every other bracketed form of the rulebook is a keyword; both DON!! forms print the symbol X, no value.
        self::assertSame(
            ['[ ]', '[(Symbole) Contre]', '[DON!! xX]', '[DON !! xX]', '[Monkey D. Luffy]'],
            array_values(array_unique($undeclared)),
        );
    }

    public function test_one_id_for_the_french_and_the_english_form_and_each_only_in_its_language(): void
    {
        $extractor = new OnePieceKeywordExtractor(self::ROOT . self::DICTIONARY);

        self::assertEquals([new PrintedKeyword('blocker')], $extractor->extract('[Bloqueur]')->keywords);
        self::assertEquals([new PrintedKeyword('blocker')], $extractor->extract('[Bloqueur]', '', 'fr')->keywords);
        self::assertEquals([new PrintedKeyword('blocker')], $extractor->extract('[Blocker]', '', 'en')->keywords);
        self::assertSame(['[Blocker]'], $extractor->extract('[Blocker]')->undeclared);
        self::assertSame(['[Bloqueur]'], $extractor->extract('[Bloqueur]', '', 'en')->undeclared);
        // An entry without an English form is not recognised in English, in neither language's spelling.
        self::assertSame(['[Imblocable]'], $extractor->extract('[Imblocable]', '', 'en')->undeclared);

        $this->expectException(\InvalidArgumentException::class);
        $extractor->extract('[Blocker]', '', 'ja');
    }

    /**
     * The English harvest, replayed from its tracked fixture: each of its 20 bracketed forms that is not the name of
     * a harvested card is a keyword in English, and each witness card gives the entry that cites it.
     */
    public function test_the_english_harvest_forms_and_witness_cards_are_recognised_in_english(): void
    {
        $extractor = new OnePieceKeywordExtractor(self::ROOT . self::DICTIONARY);
        $fixture = self::json(self::EN_WITNESSES);
        foreach (array_keys($fixture['bracketed']['keywords']) as $form) {
            $extraction = $extractor->extract((string) $form, '', 'en');
            self::assertCount(1, $extraction->keywords, (string) $form);
            self::assertSame([], $extraction->undeclared, (string) $form);
        }
        self::assertCount(20, $fixture['bracketed']['keywords']);

        foreach (self::dictionary() as $entry) {
            $shapes = $entry['english'] === null ? [] : [$entry['english'], ...$entry['english']['variants']];
            foreach ($shapes as $shape) {
                $card = $fixture['cards'][$shape['card']];
                $ids = self::ids($extractor->extract($card['text'], $card['trigger'], 'en'));
                self::assertContains($entry['id'], $ids, "{$entry['id']} on {$shape['card']}");
            }
        }
    }

    public function test_the_english_unbracketed_forms_read_their_value_and_leave_the_trash_zone(): void
    {
        $extractor = new OnePieceKeywordExtractor(self::ROOT . self::DICTIONARY);
        $cards = self::json(self::EN_WITNESSES)['cards'];

        self::assertSame(['on_ko', 'ko'], self::ids($extractor->extract($cards['OP01-007']['text'], '', 'en')));
        $kaido = $extractor->extract($cards['OP01-094']['text'], '', 'en')->keywords;
        self::assertContainsEquals(new PrintedKeyword('don_minus_x', 6), $kaido);
        $fullWidth = $extractor->extract($cards['ST10-010_p2']['text'], '', 'en')->keywords;
        self::assertContains('don_minus_x', array_map(static fn (PrintedKeyword $k): string => $k->id, $fullWidth));
        // `Trash` at the start of a sentence is the keyword; the zone « your trash » is not read (measured: 449 cards
        // print the lower-case word, verb and zone alike, and 17 the capitalised verb).
        self::assertContains('trash', self::ids($extractor->extract($cards['OP05-085']['text'], '', 'en')));
        self::assertSame([], $extractor->extract('from your trash to your hand', '', 'en')->keywords);
    }

    public function test_no_keyword_form_is_written_in_the_code(): void
    {
        $forms = [];
        foreach (self::dictionary() as $entry) {
            $forms[] = $entry['printed'];
            foreach ($entry['variants'] as $variant) {
                $forms[] = $variant['form'];
            }
            if ($entry['english'] !== null) {
                $forms[] = $entry['english']['printed'];
                array_push($forms, ...array_column($entry['english']['variants'], 'form'));
            }
        }
        foreach (glob(self::ROOT . self::SOURCE_DIR . '*.php') ?: [] as $file) {
            $code = self::withoutComments((string) file_get_contents($file));
            foreach ($forms as $form) {
                self::assertStringNotContainsString($form, $code, basename($file));
                self::assertStringNotContainsString(trim($form, '[]'), $code, basename($file));
            }
        }
    }

    private static function withoutComments(string $source): string
    {
        $code = '';
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [\T_COMMENT, \T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= \is_array($token) ? $token[1] : $token;
        }

        return $code;
    }

    private static function extract(string $text): KeywordExtraction
    {
        return (new OnePieceKeywordExtractor(self::ROOT . self::DICTIONARY))->extract($text);
    }

    /**
     * @return list<string>
     */
    private static function ids(KeywordExtraction $extraction): array
    {
        return array_map(static fn (PrintedKeyword $keyword): string => $keyword->id, $extraction->keywords);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function dictionary(): array
    {
        return self::json(self::ROOT . self::DICTIONARY)['keywords'];
    }

    private static function rule(string $number): string
    {
        self::assertArrayHasKey($number, self::rules());

        return self::rules()[$number]->text;
    }

    /**
     * @return array<string, ParsedRule>
     */
    private static function rules(): array
    {
        if (self::$rules === null) {
            $parsed = (new OnePieceRulebookParser())->parse((string) file_get_contents(self::ROOT . self::RULEBOOK));
            self::$rules = [];
            foreach ($parsed->rules as $rule) {
                self::$rules[$rule->ruleIndex] = $rule;
            }
        }

        return self::$rules;
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}

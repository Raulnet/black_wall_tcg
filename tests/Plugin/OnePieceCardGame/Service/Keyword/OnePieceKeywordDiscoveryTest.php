<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\Keyword;

use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketClass;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordDiscovery;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceVerbFormCensus;
use App\Plugin\OnePieceCardGame\Service\Keyword\UndeclaredBracket;
use App\Plugin\OnePieceCardGame\Service\Keyword\VerbForm;
use PHPUnit\Framework\TestCase;

/**
 * The entry guard of the One Piece vocabulary (one-piece E1/4.3): its classes on a small corpus written here, the
 * tracked exclusion file held against the dictionary and the corpus, and the counts of the TRACKED corpus as
 * MEASURES on its retrieval day ({@see self::RETRIEVED_ON}) — a re-fetch that moves them moves this test, in the same
 * diff (`4.3-onepiece-keywords-discover.md#mesures-e1-4-3`).
 */
final class OnePieceKeywordDiscoveryTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../..';
    private const PLUGIN = self::ROOT . '/src/Plugin/OnePieceCardGame';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';
    private const EXCLUSIONS = self::PLUGIN . '/Resources/Dictionary/bracket-exclusions.json';
    private const EXCLUSIONS_SCHEMA = self::PLUGIN . '/Resources/Schema/BracketExclusions.schema.json';
    private const CORPUS = self::PLUGIN . '/Cards/cards.normalized.json';
    private const RETRIEVED_ON = '2026-11-15';

    public function test_a_corpus_card_name_is_not_unknown_even_with_a_curly_apostrophe(): void
    {
        $report = $this->discovery()->discoverIn(self::corpus([
            ['A-001', 'Nami', '[Jouée] Jouez jusqu\'à 1 [Nami] de votre main.', null],
            ['A-002', 'Pell d\'Alabasta', 'Jouez jusqu\'à 1 [Pell d’Alabasta].', '[Déclenchement] Jouez [Nami].'],
        ]));

        self::assertSame(['card_name' => 2, 'excluded' => 0, 'unknown' => 0], $report->countsByClass());
        self::assertSame(
            [['[Nami]', 2, ['A-001', 'A-002']], ['[Pell d’Alabasta]', 1, ['A-002']]],
            array_map(
                static fn (UndeclaredBracket $b): array => [$b->form, $b->cards, $b->examples],
                $report->brackets,
            ),
        );
    }

    public function test_an_excluded_form_gives_its_reason_and_an_unknown_one_is_reported(): void
    {
        $report = $this->discovery()->discoverIn(self::corpus([
            ['A-001', 'Carrot', 'Jouez jusqu\'à 1 [Zo] de votre main. Puis, [Rien du tout].', null],
            ['A-002', 'Nami', '[Bloqueur] [Rien du tout]', null],
        ]));

        $excluded = $report->of(BracketClass::Excluded);
        self::assertCount(1, $excluded);
        self::assertSame(['[Zo]', 'card_name_absent_from_corpus', '2.1.2'], [
            $excluded[0]->form,
            $excluded[0]->reason,
            $excluded[0]->rule,
        ]);
        $unknown = $report->of(BracketClass::Unknown);
        self::assertSame([['[Rien du tout]', 2, ['A-001', 'A-002']]], array_map(
            static fn (UndeclaredBracket $b): array => [$b->form, $b->cards, $b->examples],
            $unknown,
        ));
        self::assertNull($unknown[0]->reason);
        self::assertSame(1, $report->keywords['blocker']);
        self::assertSame(0, $report->keywords['on_play'], 'every dictionary id is counted, zero included');
    }

    public function test_the_exclusion_file_validates_its_schema(): void
    {
        $schema = self::json(self::EXCLUSIONS_SCHEMA);
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema));
        self::assertSame([], JsonSchemaSubset::validate(self::json(self::EXCLUSIONS), $schema));
        $entry = self::exclusions()[0];
        foreach ([['reason' => 'looks_like_a_name'], ['rule' => '2.1.2.'], ['form' => 'Zo'], ['note' => 'x']] as $bad) {
            $broken = ['version' => '1.1', 'exclusions' => [$bad + $entry]];
            $label = json_encode($bad, \JSON_THROW_ON_ERROR);
            self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), $label);
        }
    }

    /**
     * Schema 1.1 (one-piece E1/1.3.1): an exclusion's English form answers with the same entry. None of the two is
     * cited by a harvested English card (their cards are EB02 and EB03), so both carry `null` — the two others,
     * `[Charlotte Anana]` and `[Galley-La Company]`, are card names since the English supplement (E1/2.1.6).
     */
    public function test_an_exclusion_answers_in_english_when_it_carries_its_english_form(): void
    {
        self::assertSame([null, null], array_column(self::exclusions(), 'english'));

        $entry = ['english' => ['form' => '[Zo’s friend]', 'card' => 'EB02-013']] + self::exclusions()[0];
        $path = (string) tempnam(sys_get_temp_dir(), 'exclusions');
        file_put_contents($path, json_encode(['version' => '1.1', 'exclusions' => [$entry]], \JSON_THROW_ON_ERROR));
        $exclusions = new BracketExclusions($path);
        unlink($path);

        $french = (string) self::exclusions()[0]['form'];
        self::assertSame($french, $exclusions->of("[Zo's friend]")['form'] ?? null);
        self::assertSame($french, $exclusions->of($french)['form'] ?? null);
    }

    /**
     * An exclusion that is a keyword, or the name of a card of the corpus, is false or useless — a future fetch that
     * brings the cited card makes this test red, and the exclusion is then to remove.
     */
    public function test_no_exclusion_is_a_duplicate_a_keyword_or_a_corpus_card_name(): void
    {
        $forms = array_map(
            static fn (array $e): string => OnePieceKeywordExtractor::normalize((string) $e['form']),
            self::exclusions(),
        );
        self::assertSame(array_values(array_unique($forms)), $forms, 'no duplicate');
        $sorted = $forms;
        sort($sorted);
        self::assertSame($sorted, $forms, 'in the alphabetical order of the form');

        $extractor = new OnePieceKeywordExtractor(self::DICTIONARY);
        $names = array_map(
            static fn (array $c): string => OnePieceKeywordExtractor::normalize((string) $c['name']),
            self::json(self::CORPUS)['cards'],
        );
        foreach ($forms as $form) {
            self::assertSame([], $extractor->extract($form)->keywords, "{$form} is a keyword");
            self::assertSame([$form], $extractor->extract($form)->undeclared, $form);
            self::assertNotContains(mb_substr($form, 1, -1), $names, "{$form} is the name of a card of the corpus");
        }
    }

    public function test_the_tracked_corpus_measures(): void
    {
        $report = $this->discovery()->discover();

        self::assertSame([3001, self::RETRIEVED_ON], [$report->cards, $report->retrievedOn]);
        self::assertSame(['card_name' => 221, 'excluded' => 2, 'unknown' => 0], $report->countsByClass());
        self::assertCount(223, $report->brackets);
        self::assertSame(
            ['[Onigashima]', '[Zo]'],
            self::sortedForms($report->of(BracketClass::Excluded)),
        );
        self::assertSame(['end_of_opponents_turn'], array_keys(array_filter(
            $report->keywords,
            static fn (int $n): bool => $n === 0,
        )));
        self::assertSame([1023, 556, 398, 432], [
            $report->keywords['on_play'],
            $report->keywords['trigger'],
            $report->keywords['blocker'],
            $report->keywords['ko'],
        ]);
        self::assertCount(64, $report->sets);
        self::assertSame(3001, array_sum(array_column($report->sets, 'cards')));
    }

    public function test_the_verb_census_reads_case_and_position_by_its_rule(): void
    {
        $forms = $this->census()->measure(self::corpus([
            ['A-001', 'X', 'Piochez 1 carte et défaussez 1 carte de votre main.', null],
            ['A-002', 'Y', "• Défaussez 1 carte de votre main.\nJouez 1 carte de votre Défausse.", null],
            ['A-003', 'Z', 'Défausse 1 carte. Puis, placez-la dans la défausse. Il est mis KO.', null],
            ['A-004', 'W', '[En cas de KO] Mettez KO jusqu\'à 1 Personnage.', null],
        ]));

        self::assertSame([
            ['ko', 'Mettez KO', VerbForm::PRINTED, 1],
            ['ko', 'mis KO', VerbForm::PRINTED, 1],
            ['trash', 'Défausse', VerbForm::AMBIGUOUS, 1],
            ['trash', 'Défausse', VerbForm::NOUN, 1],
            ['trash', 'Défaussez', VerbForm::VERB, 1],
            ['trash', 'défausse', VerbForm::AMBIGUOUS, 1],
            ['trash', 'défaussez', VerbForm::VERB, 1],
        ], array_map(static fn (VerbForm $f): array => [$f->keyword, $f->form, $f->reading, $f->cards], $forms));
        self::assertSame(
            [['number' => 'A-003', 'sentence' => 'Il est mis KO.']],
            $forms[1]->examples,
        );
    }

    public function test_the_tracked_corpus_verb_forms_measure(): void
    {
        $discovery = $this->discovery();
        $forms = $this->census()->measure($discovery->corpus());

        self::assertSame([
            'ko|Mettez KO|printed' => 112, 'ko|mettez KO|printed' => 72, 'ko|mis KO|printed' => 67,
            'ko|mettre KO|printed' => 9, 'ko|mettez-le KO|printed' => 3,
            'trash|Défausse|noun' => 299, 'trash|défausser|verb' => 211, 'trash|défaussez|verb' => 104,
            'trash|défausse|verb' => 17, 'trash|Défaussez|verb' => 8, 'trash|défaussées|verb' => 7,
            'trash|défaussée|verb' => 3,
        ], array_combine(
            array_map(static fn (VerbForm $f): string => "{$f->keyword}|{$f->form}|{$f->reading}", $forms),
            array_map(static fn (VerbForm $f): int => $f->cards, $forms),
        ));
    }

    private function discovery(): OnePieceKeywordDiscovery
    {
        return new OnePieceKeywordDiscovery(
            new OnePieceKeywordExtractor(self::DICTIONARY),
            new BracketExclusions(self::EXCLUSIONS),
            new OnePieceKeywordDictionary(self::DICTIONARY),
            self::CORPUS,
        );
    }

    private function census(): OnePieceVerbFormCensus
    {
        return new OnePieceVerbFormCensus(
            new OnePieceKeywordExtractor(self::DICTIONARY),
            new OnePieceKeywordDictionary(self::DICTIONARY),
        );
    }

    /**
     * @param list<array{0: string, 1: string, 2: string, 3: ?string}> $cards number, name, text, trigger text
     *
     * @return array<string, mixed>
     */
    public static function corpus(array $cards): array
    {
        return [
            'source' => ['retrievedOn' => '2026-01-01'],
            'sets' => [['seriesId' => '600001', 'code' => 'TS-01']],
            'cards' => array_map(static fn (array $c): array => [
                'number' => $c[0],
                'set' => '600001',
                'name' => $c[1],
                'text' => $c[2],
                'triggerText' => $c[3],
            ], $cards),
        ];
    }

    /**
     * @param list<UndeclaredBracket> $brackets
     *
     * @return list<string>
     */
    private static function sortedForms(array $brackets): array
    {
        $forms = array_map(static fn (UndeclaredBracket $b): string => $b->form, $brackets);
        sort($forms);

        return $forms;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function exclusions(): array
    {
        return self::json(self::EXCLUSIONS)['exclusions'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($decoded));

        return $decoded;
    }
}

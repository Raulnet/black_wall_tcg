<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Command\OnePieceDiscoverKeywordsCommand;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordDiscovery;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceVerbFormCensus;
use App\Tests\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordDiscoveryTest;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `onepiece:keywords:discover` (one-piece E1/4.3): the guard on the TRACKED corpus as the container wires it, and on a
 * small corpus written here that carries an unknown form — which must make it exit non-zero. Reads files only.
 */
final class OnePieceDiscoverKeywordsCommandTest extends KernelTestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';

    private ?string $corpus = null;

    protected function tearDown(): void
    {
        if ($this->corpus !== null && is_file($this->corpus)) {
            unlink($this->corpus);
        }

        parent::tearDown();
    }

    public function test_the_tracked_corpus_has_no_unknown_form(): void
    {
        $tester = $this->wired(['--all' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $display = $tester->getDisplay();
        self::assertStringContainsString('Aucun crochet inconnu', $display);
        self::assertMatchesRegularExpression('/card_name\s+220/', $display);
        self::assertMatchesRegularExpression(
            '/\[Zo\]\s+2\s+EB02-013, EB03-013\s+card_name_absent_from_corpus\s+2\.1\.2/',
            $display,
        );
        self::assertMatchesRegularExpression('/end_of_opponents_turn\s+0/', $display);
    }

    public function test_json_carries_the_counts_and_the_verb_forms_on_request(): void
    {
        $tester = $this->wired(['--format' => 'json', '--verb-forms' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $json = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertSame(['card_name' => 220, 'excluded' => 2, 'unknown' => 0, 'total' => 222], $json['counts']);
        self::assertSame(2967, $json['cards']);
        $first = array_intersect_key($json['verbForms'][5], array_flip(['keyword', 'form', 'reading', 'cards']));
        self::assertSame(['keyword' => 'trash', 'form' => 'Défausse', 'reading' => 'noun', 'cards' => 299], $first);
        self::assertArrayNotHasKey('verbForms', json_decode(
            $this->wired(['--format' => 'json'])->getDisplay(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        ));
    }

    public function test_an_unknown_form_fails_the_guard_and_is_listed_first(): void
    {
        $this->corpus = sys_get_temp_dir() . '/onepiece-discover-' . bin2hex(random_bytes(6)) . '.json';
        file_put_contents($this->corpus, json_encode(OnePieceKeywordDiscoveryTest::corpus([
            ['A-001', 'Nami', 'Jouez [Nami] et [Inventé ici].', null],
        ]), \JSON_THROW_ON_ERROR));
        $command = new OnePieceDiscoverKeywordsCommand(
            new OnePieceKeywordDiscovery(
                new OnePieceKeywordExtractor(self::DICTIONARY),
                new BracketExclusions(self::PLUGIN . '/Resources/Dictionary/bracket-exclusions.json'),
                new OnePieceKeywordDictionary(self::DICTIONARY),
                $this->corpus,
            ),
            new OnePieceVerbFormCensus(
                new OnePieceKeywordExtractor(self::DICTIONARY),
                new OnePieceKeywordDictionary(self::DICTIONARY),
            ),
        );
        $tester = new CommandTester($command);

        self::assertSame(Command::FAILURE, $tester->execute([]));
        $display = $tester->getDisplay();
        self::assertMatchesRegularExpression('/Inconnus : 1.*\[Inventé ici\]\s+1\s+A-001/s', $display);
        self::assertMatchesRegularExpression('/unknown\s+1/', $display);
        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'xml']));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function wired(array $options): CommandTester
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find('onepiece:keywords:discover'));
        $tester->execute($options);

        return $tester;
    }
}

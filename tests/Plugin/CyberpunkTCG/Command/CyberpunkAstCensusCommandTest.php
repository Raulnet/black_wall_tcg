<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Census\CyberpunkCensusCorpusReader;
use App\Plugin\CyberpunkTCG\Command\CyberpunkAstCensusCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:ast:census` (cyberpunk E2/0.1) on a corpus and a rulebook written here: what each family counts, the
 * residue, the rapprochement read from the rulebook, and that two runs give the same bytes.
 */
final class CyberpunkAstCensusCommandTest extends TestCase
{
    private const CARDS = [
        ['slug' => 'alpha', 'print_number' => '001', 'name' => 'Alpha', 'official_rules_text_en' => '{Blocker} (You'
            ." may spend this Unit to redirect a rival Unit's attack to it instead.)\n{Play} Draw 2."],
        ['slug' => 'beta', 'print_number' => '002', 'name' => 'Beta', 'official_rules_text_en' => 'When this Unit'
            .' steals a Gig, draw 1. Then, defeat a rival Unit with power 3 or less.'],
        ['slug' => 'gamma', 'print_number' => '003', 'name' => 'Gamma', 'official_rules_text_en' => null],
        ['slug' => 'delta', 'print_number' => '004', 'name' => 'Delta', 'official_rules_text_en' => 'This Unit wins'
            .' all fights against CORPO Units.'],
    ];

    private const RULES = "## 11 TERMS\n##### 11.4 PLAY\n##### 11.5 DRAW\n11.5.1 “Draw” is a game action in which you"
        ." move the top card of your deck to your hand.\n##### 11.20 PLAY\n##### 11.24 BLOCKER\n11.24.1 The BLOCKER"
        ." keyword is shorthand.\n";

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/cyberpunk-census-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents($this->dir.'/cards.json', json_encode(['cards' => self::CARDS], \JSON_THROW_ON_ERROR));
        file_put_contents($this->dir.'/rules.md', self::RULES);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);
    }

    public function testItCountsTheCorpusAndItsStructure(): void
    {
        $report = $this->json();

        self::assertSame(4, $report['corpus']['cards']);
        self::assertSame(3, $report['corpus']['cards_with_text']);
        self::assertSame(['003 Gamma'], $report['corpus']['cards_without_text']);
        self::assertSame(4, $report['corpus']['lines']);
        self::assertSame(['0' => 1, '1' => 2, '2' => 1], $report['structure']['lines_per_card']);
    }

    public function testEachFamilyReadsItsForms(): void
    {
        $forms = $this->forms($this->json());

        self::assertSame(['{Blocker} · tête' => 1, '{Play} · tête' => 1], $forms['braces']);
        self::assertSame(['when' => 1], $forms['triggers']);
        self::assertSame(2, $forms['verbs']['draw · impératif']);
        self::assertSame(1, $forms['verbs']['defeat · impératif']);
        self::assertSame(1, $forms['verbs']['steal · conjugué']);
        self::assertSame(1, $forms['verbs']['win a fight · conjugué']);
        self::assertSame(1, $forms['targets']['TAG units']);
        self::assertSame(['with power N or less' => 1], $forms['filters']);
        self::assertSame(1, $forms['connectors']['then']);
        self::assertArrayHasKey(
            'rappel de {Blocker} — (You may spend this Unit to redirect a rival Unit\'s attack to it instead.)',
            $forms['parentheses'],
        );
        self::assertArrayNotHasKey('spend · après modal', $forms['verbs'], 'a reminder is read by its family only');
    }

    public function testTheWordsNoFamilyReadsAreTheResidue(): void
    {
        $report = $this->json();

        self::assertSame(1, $report['corpus']['lines_with_residue']);
        self::assertSame(
            [[
                'card' => '004 Delta',
                'line' => 'This Unit wins all fights against CORPO Units.',
                'words' => ['against'],
            ]],
            $report['residue']['lines'],
        );
        self::assertSame([], $report['residue']['without_form']);
    }

    public function testTheRulebookIsReadNeverGuessed(): void
    {
        $refs = $this->json()['references'];
        $braces = array_column($refs['braces'], 'references', 'term');
        $verbs = array_column($refs['verbs'], null, 'term');

        self::assertSame(['11.24'], array_column($braces['Blocker'], 'number'));
        self::assertSame(['11.4', '11.20'], array_column($braces['Play'], 'number'), 'two headings, both listed');
        self::assertSame(['11.5', '11.5.1'], array_column($verbs['draw']['references'], 'number'));
        self::assertSame([], $verbs['defeat']['references']);
        self::assertSame(0, $verbs['defeat']['mentions']);
    }

    public function testTwoRunsGiveTheSameBytes(): void
    {
        foreach (['json', 'markdown'] as $format) {
            self::assertSame($this->census(['--format' => $format]), $this->census(['--format' => $format]), $format);
        }
        self::assertStringContainsString('`003 Gamma`', $this->census(['--format' => 'markdown']));
    }

    public function testOneFamilyAndAnUnknownOne(): void
    {
        self::assertSame(['verbs'], array_column($this->json(['--family' => 'verbs'])['families'], 'name'));

        $tester = new CommandTester($this->command());
        self::assertSame(Command::INVALID, $tester->execute($this->options(['--family' => 'nope'])));
    }

    /**
     * @param array<string, string> $options
     *
     * @return array<string, mixed>
     */
    private function json(array $options = []): array
    {
        $report = json_decode($this->census(['--format' => 'json', ...$options]), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($report);

        return $report;
    }

    /**
     * @param array<string, mixed> $report
     *
     * @return array<string, array<string, int>>
     */
    private function forms(array $report): array
    {
        $forms = [];
        foreach ($report['families'] as $family) {
            $forms[$family['name']] = array_column($family['rows'], 'count', 'form');
        }

        return $forms;
    }

    /** @param array<string, string> $options */
    private function census(array $options): string
    {
        $tester = new CommandTester($this->command());
        self::assertSame(Command::SUCCESS, $tester->execute($this->options($options)));

        return $tester->getDisplay();
    }

    /**
     * @param array<string, string> $options
     *
     * @return array<string, string>
     */
    private function options(array $options): array
    {
        return ['--corpus' => $this->dir.'/cards.json', '--rules' => $this->dir.'/rules.md', ...$options];
    }

    private function command(): CyberpunkAstCensusCommand
    {
        return new CyberpunkAstCensusCommand($this->dir, new CyberpunkCensusCorpusReader());
    }
}

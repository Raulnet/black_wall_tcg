<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Command\CyberpunkCardsVectorCommand;
use App\Plugin\CyberpunkTCG\Service\Native\CardAstCensus;
use App\Plugin\CyberpunkTCG\Service\Native\NativeCardsVector;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:cards:vector` (cyberpunk E12/3.5): what the PHP engine reads of the cards, and the blind census. */
final class CyberpunkCardsVectorCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_the_tracked_vector_is_what_the_php_engine_reads(): void
    {
        $command = new CyberpunkCardsVectorCommand(self::ROOT, new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()));

        self::assertSame(Command::SUCCESS, (new CommandTester($command))->execute(['--check' => true]));
    }

    public function test_the_blind_census_counts_every_kind_verb_and_keyword_at_any_depth(): void
    {
        $artifact = [
            'status' => 'complete',
            'computedFrom' => ['keywords' => '1.3'],
            'lines' => [[
                'genre' => 'triggered', 'status' => 'read', 'keywords' => ['blocker'],
                'ability' => ['triggers' => [['kind' => 'keyword', 'keyword' => 'attack']], 'effects' => [[
                    'kind' => 'instruction', 'verb' => 'draw',
                    'target' => ['verb' => 'discard', 'antecedent' => ['verbs' => ['steal', 'fight']]],
                ]]],
            ]],
        ];

        $census = CardAstCensus::count([$artifact]);

        self::assertSame(['instruction' => 1, 'keyword' => 1], $census['nodeKinds']);
        self::assertSame(['discard' => 1, 'draw' => 1, 'fight' => 1, 'steal' => 1], $census['verbs']);
        self::assertSame(['attack' => 1, 'blocker' => 1], $census['keywords'], 'computedFrom.keywords is a version');
        self::assertSame(1, $census['lines']);
    }

    public function test_the_two_unread_lines_of_burn_bright_are_exported_as_such(): void
    {
        $vector = json_decode((string) file_get_contents(self::ROOT . '/' . NativeCardsVector::VECTOR), true);

        self::assertIsArray($vector);
        self::assertSame(156, $vector['header']['census']['artifacts']);
        self::assertSame(2, $vector['header']['census']['lineStatus']['unparsed']);
        self::assertSame(2, $vector['header']['census']['nodeKinds']['unparsed']);
    }
}

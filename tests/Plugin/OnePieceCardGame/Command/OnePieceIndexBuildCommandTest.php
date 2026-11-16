<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Index\EffectFamilies;
use App\Plugin\OnePieceCardGame\Ast\Index\EffectIndexBuilder;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Command\OnePieceIndexBuildCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/5.2 — the effect index on FIXTURE artifacts, ranged by the real table `effect-families.json`: a
 * resolved card in its families with its window and cost, an option of `choices` and a replaced event ranged, a
 * pronoun never ranged as a Character, a card with one effect not resolved listed apart and in no family (its resolved
 * effect counted only at the effect grain), a number without artifact apart, the counts per Set, the same bytes twice,
 * and a partial run refused.
 */
final class OnePieceIndexBuildCommandTest extends TestCase
{
    private const SCHEMA = OnePieceAstAssembler::SCHEMA_VERSION;

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/onepiece-index-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/ast', 0o775, true);
        file_put_contents($this->root . '/corpus.json', json_encode([
            'sets' => [['seriesId' => '569101', 'code' => 'OP-01'], ['seriesId' => '622901', 'code' => null]],
            'cards' => [
                ['number' => 'OP01-001', 'set' => '569101'], ['number' => 'OP01-002', 'set' => '569101'],
                ['number' => 'OP01-003', 'set' => '569101'], ['number' => 'P-001', 'set' => '622901'],
            ],
        ]));
        $this->write('OP01-001', [
            $this->effect('t0', [['keyword' => 'on_play', 'source' => ['text' => '[On Play]']]], [
                $this->instruction('t0.i0', 'draw', ['card']),
                $this->instruction('t0.i1', 'rest', ['pronoun']),
            ], ['id' => 't0.k', 'resolved' => true, 'optional' => false,
                'actions' => [['symbol' => 'don_rest_symbol', 'value' => 1, 'source' => ['text' => '①']]]]),
            $this->effect('t1', [], [$this->instruction('t1.i0', 'choose', [], ['choices' => [
                [$this->instruction('t1.i0.o0.i0', 'ko', ['character'], ['target' => ['categories' => ['character'],
                    'owner' => 'opponents']])],
                [$this->instruction('t1.i0.o1.i0', 'rest', ['character'])],
            ]])]),
        ]);
        $this->write('OP01-002', [
            $this->effect('t0', [], [$this->instruction('t0.i0', 'draw', ['card'])]),
            $this->effect('t1', [], [$this->instruction('t1.i0', 'ko', ['character'], ['resolved' => false])]),
        ]);
        $this->write('P-001', [$this->effect('t0', [], [], null, ['replaces' => ['id' => 't0.r', 'resolved' => true,
            'verb' => 'ko', 'predicate' => 'would', 'target' => ['categories' => ['character'], 'owner' => 'your']]])]);
        $this->runLog(true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/{,ast/}*.*', \GLOB_BRACE) ?: []);
        rmdir($this->root . '/ast');
        rmdir($this->root);
    }

    public function testTheIndexRangesTheResolvedCardsAndListsTheOthersApart(): void
    {
        self::assertSame(Command::SUCCESS, $this->play());
        $document = json_decode((string) file_get_contents($this->file()), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(
            ['game', 'version', 'families', 'source', 'total', 'bySet', 'apart', 'index'],
            array_keys($document),
        );
        $draw = $document['index']['card_draw'];
        self::assertSame(['OP01-001'], array_column($draw, 'card'));
        self::assertSame([['keyword' => 'on_play']], $draw[0]['windows']);
        self::assertSame(['id' => 't0.k', 'resolved' => true, 'optional' => false,
            'actions' => [['symbol' => 'don_rest_symbol', 'value' => 1]]], $draw[0]['cost']);
        self::assertSame([['id' => 't0.i0', 'owner' => null]], $draw[0]['nodes']);
        self::assertSame([['id' => 't1.i0.o0.i0', 'owner' => 'opponents']], $document['index']['removal'][0]['nodes']);
        self::assertSame(['t1.i0.o1.i0'], array_column($document['index']['resting'][0]['nodes'], 'id'));
        self::assertSame([['id' => 't0.r', 'owner' => 'your']], $document['index']['protection'][0]['nodes']);

        self::assertSame([
            ['card' => 'OP01-002', 'set' => 'OP-01', 'effects' => ['t1']],
            ['card' => 'OP01-003', 'set' => 'OP-01', 'effects' => null],
        ], $document['apart']);
        self::assertSame(
            ['numbers' => 3, 'artifacts' => 2, 'withEffects' => 2, 'apart' => 2],
            \array_slice($document['bySet']['OP-01'], 0, 4),
        );
        self::assertSame(1, $document['bySet']['OP-01']['families']['card_draw']);
        self::assertSame(1, $document['bySet']['622901']['families']['protection']);
        self::assertSame(
            ['cards' => 1, 'effects' => 1, 'cardsAtEffectGrain' => 2],
            $document['total']['byFamily']['card_draw'],
        );
        self::assertSame(
            ['cards' => 1, 'effects' => 1, 'cardsAtEffectGrain' => 1],
            $document['total']['byFamily']['removal'],
        );
        self::assertSame(4, $document['total']['numbers']);
    }

    public function testTheSameArtifactsGiveTheSameBytesAndNoClock(): void
    {
        $this->play();
        $first = (string) file_get_contents($this->file());
        unlink($this->file());
        $this->play();

        self::assertSame($first, file_get_contents($this->file()));
        self::assertStringNotContainsString('ranAt', $first);
        self::assertStringNotContainsString($this->root, $first);
        $tester = $this->tester();
        $tester->execute($this->input());
        self::assertStringStartsWith('Inchangé', $tester->getDisplay());
    }

    public function testAPartialRunIsRefusedAndNothingIsWritten(): void
    {
        $this->runLog(false);

        self::assertSame(Command::INVALID, $this->play());
        self::assertFileDoesNotExist($this->file());
    }

    /**
     * @param list<array<string, mixed>> $windows
     * @param list<array<string, mixed>> $instructions
     * @param array<string, mixed>|null  $cost
     * @param array<string, mixed>       $more
     *
     * @return array<string, mixed>
     */
    private function effect(
        string $id,
        array $windows,
        array $instructions,
        ?array $cost = null,
        array $more = [],
    ): array {
        $resolved = !\in_array(false, array_column($instructions, 'resolved'), true);

        return ['id' => $id, 'source' => ['text' => $id], 'resolved' => $resolved, 'category' => 'automatic',
            'windows' => $windows, 'cost' => $cost, 'instructions' => $instructions, ...$more];
    }

    /**
     * @param list<string>         $categories
     * @param array<string, mixed> $more
     *
     * @return array<string, mixed>
     */
    private function instruction(string $id, string $verb, array $categories, array $more = []): array
    {
        return ['id' => $id, 'source' => ['text' => $verb], 'resolved' => true, 'verb' => $verb,
            'predicate' => null, 'target' => ['categories' => $categories, 'owner' => null], 'from' => null,
            'to' => null, 'modifier' => null, 'choices' => [], ...$more];
    }

    /** @param list<array<string, mixed>> $text */
    private function write(string $number, array $text): void
    {
        file_put_contents($this->root . "/ast/{$number}.json", json_encode(['schemaVersion' => self::SCHEMA,
            'card' => $number, 'language' => 'en', 'text' => $text, 'trigger' => [], 'diagnostics' => []]));
    }

    private function runLog(bool $full): void
    {
        file_put_contents($this->root . '/ast/_run.json', json_encode(['version' => '1.0', 'ranAt' => 'T',
            'scope' => ['full' => $full, 'dryRun' => false], 'refused' => []]));
    }

    private function file(): string
    {
        return $this->root . '/index.json';
    }

    /** @return array<string, mixed> */
    private function input(): array
    {
        return ['--dir' => $this->root . '/ast', '--output' => $this->file()];
    }

    private function play(): int
    {
        return $this->tester()->execute($this->input());
    }

    private function tester(): CommandTester
    {
        return new CommandTester(new OnePieceIndexBuildCommand(
            $this->root,
            new CardSetIndex($this->root . '/corpus.json'),
            new EffectIndexBuilder(new EffectFamilies(
                __DIR__ . '/../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/effect-families.json',
            )),
        ));
    }
}

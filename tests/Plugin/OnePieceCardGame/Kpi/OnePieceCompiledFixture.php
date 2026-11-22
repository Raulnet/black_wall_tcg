<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Ast\Index\EffectFamilies;
use App\Plugin\OnePieceCardGame\Ast\Index\EffectIndexBuilder;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEngineCoverageKpi;

/**
 * A temporary project directory holding what the compiler and the engine leave on disk for the demonstration deck
 * (`OnePieceDemonstrationDeck::ace()`) — the support of the E3/2.8 KPI tests.
 *
 * The artifacts are SYNTHETIC, written by hand to exercise every branch (a draw, a search under a Leader condition
 * met, a condition never met whose « then » inherits it, a removal of each kind, a self K.O., a gain of DON!! rested,
 * a gain that also returns, a `[Déclenchement]`, cards `partial`, `unread` and absent from the compiler's ledger);
 * they keep the schema's node shapes. The effect index is built from them by the REAL `EffectIndexBuilder` and the
 * real `effect-families.json`, so the families are the index's, never the test's.
 */
final class OnePieceCompiledFixture
{
    /** The compiler's ledger states of the deck's numbers not read whole; OP18-014 is absent from the ledger. */
    public const UNREAD = ['OP16-021' => 'unread', 'OP17-012' => 'partial'];

    public readonly string $dir;

    public function __construct()
    {
        $this->dir = sys_get_temp_dir() . '/op-compiled-' . bin2hex(random_bytes(6));
    }

    public function write(bool $index = true, bool $engine = true): self
    {
        $artifacts = $this->dir . OnePieceCompiledKnowledge::ARTIFACTS;
        mkdir($artifacts, 0o775, true);
        mkdir($this->dir . '/resources/ast-coverage', 0o775, true);
        $ledger = [];
        foreach ($this->artifacts() as $number => $sections) {
            $artifact = ['schemaVersion' => 'test', 'card' => $number, 'text' => $sections[0],
                'trigger' => $sections[1]];
            file_put_contents($artifacts . '/' . $number . '.json', json_encode($artifact, \JSON_THROW_ON_ERROR));
            if ('OP18-014' !== $number) {
                $state = self::UNREAD[$number] ?? ([] === $sections[0] && [] === $sections[1] ? 'no_text' : 'treated');
                $ledger[] = ['number' => $number, 'state' => $state];
            }
        }
        $this->json(OnePieceCompiledKnowledge::AST_LEDGER, ['cards' => $ledger]);
        if ($index) {
            $root = \dirname(__DIR__, 4) . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/effect-families.json';
            $builder = new EffectIndexBuilder(new EffectFamilies($root));
            $document = $builder->build(ArtifactShelf::open($artifacts), ['TEST' => array_keys($this->artifacts())]);
            $this->json(OnePieceCompiledKnowledge::INDEX, $document);
        }
        if ($engine) {
            mkdir($this->dir . '/resources/engine-coverage', 0o775, true);
            $this->json(OnePieceEngineCoverageKpi::LEDGER, ['cards' => $this->engine()]);
        }

        return $this;
    }

    public function remove(): void
    {
        if (is_dir($this->dir)) {
            exec('rm -rf ' . escapeshellarg($this->dir));
        }
    }

    /** @param array<mixed> $document */
    private function json(string $relative, array $document): void
    {
        file_put_contents($this->dir . $relative, json_encode($document, \JSON_THROW_ON_ERROR));
    }

    /** @return array<string, array<string, mixed>> */
    private function engine(): array
    {
        $cards = ['OP16-001' => ['state' => 'jouable_en_entier', 'effects' => 2, 'executable' => 2, 'remainders' => []],
            'OP16-004' => ['state' => 'sans_effet', 'effects' => 0, 'executable' => 0, 'remainders' => []],
            'OP17-013' => ['state' => 'partielle', 'effects' => 2, 'executable' => 1,
                'remainders' => [['effect' => 't0', 'missing' => 'draw']]],
            'OP17-009' => ['state' => 'non_executee', 'effects' => 1, 'executable' => 0, 'remainders' => []]];
        foreach (array_keys(OnePieceDemonstrationDeck::ACE_DECK) as $number) {
            $cards[$number] ??= ['state' => 'jouable_en_entier', 'effects' => 1, 'executable' => 1, 'remainders' => []];
        }
        unset($cards['OP16-021']);

        return $cards;
    }

    /** @return array<string, array{list<array<string, mixed>>, list<array<string, mixed>>}> number => [text, trig.] */
    private function artifacts(): array
    {
        $leaderType = self::leaf('has', ['filter' => 'type', 'value' => ['reference' => 'type',
            'text' => 'Whitebeard Pirates']]);
        $leaderName = self::leaf('is', ['filters' => [['filter' => 'name', 'value' => ['reference' => 'name',
            'text' => 'Edward.Newgate']]]]);
        $multicolored = self::leaf('is', ['filter' => 'multicolored']);
        $player = ['subject' => ['categories' => ['self_player']], 'predicate' => 'has', 'resolved' => true];
        $power = self::leaf('has', ['filter' => 'power', 'comparator' => 'or_less']);
        $artifacts = array_fill_keys(['OP16-001', ...array_keys(OnePieceDemonstrationDeck::ACE_DECK)], [[], []]);

        $artifacts['OP16-001'] = [[
            self::effect('t0', [self::don('i0', 1, null, ['operator' => 'or', 'resolved' => true,
                'operands' => [$multicolored, $player]])]),
            self::effect('t1', [self::verb('i0', 'draw', 1, [], null, $power)]),
        ], []];
        $artifacts['OP16-002'] = [[self::effect('t0', [self::verb('i0', 'draw', 1, [])])], []];
        $artifacts['OP16-118'] = [[self::effect('t0', [self::verb('i0', 'look_at', 5, [], null, $leaderType)
            + ['from' => ['zone' => 'deck_zone']]])], []];
        $artifacts['OP17-013'] = [[self::effect('t0', [
            self::verb('i0', 'draw', 2, [], null, $leaderName),
            self::verb('i1', 'ko', 1, ['character'], 'opponents', null, [self::bound('cost', 3)]),
        ])], []];
        $artifacts['OP16-010'] = [[self::effect('t0', [self::verb(
            'i0',
            'ko',
            1,
            ['character'],
            'opponents',
            null,
            [self::bound('base_power', 2000)],
        )])], []];
        $artifacts['OP17-016'] = [
            [self::effect('t0', [self::verb(
                'i0',
                'return',
                1,
                ['character'],
                'opponents',
                null,
                [self::bound('cost', 4)],
            ) + ['to' => ['zone' => 'hand_zone']]], [['keyword' => 'your_turn']])],
            [self::effect('g0', [self::verb('i0', 'rest', 1, ['character'], 'opponents')])],
        ];
        $artifacts['OP17-015'] = [[self::effect('t0', [self::verb('i0', 'ko', null, ['character'], 'this')])], []];
        $artifacts['OP16-009'] = [[self::effect('t0', [self::don('i0', 2, 'rested')])], []];
        $artifacts['OP17-009'] = [[self::effect('t0', [self::don('i0', 1, null), self::verb(
            'i1',
            'return',
            1,
            ['don_card'],
        ) + ['to' => ['zone' => 'don_deck_zone']]])], []];
        $artifacts['OP17-012'] = [[self::effect('t0', [self::verb('i0', 'draw', 1, [])])], []];
        $artifacts['OP16-021'] = [[self::effect('t0', [self::verb('i0', 'draw', 1, [])])], []];
        $artifacts['OP18-014'] = [[self::effect('t0', [self::verb('i0', 'draw', 1, [])])], []];

        return $artifacts;
    }

    /**
     * @param list<array<string, mixed>> $instructions
     * @param list<array<string, mixed>> $restrictions
     *
     * @return array<string, mixed>
     */
    private static function effect(string $id, array $instructions, array $restrictions = []): array
    {
        $prefixed = array_map(static function (array $i) use ($id): array {
            $i['id'] = $id . '.' . $i['id'];

            return $i;
        }, $instructions);

        return ['id' => $id, 'resolved' => true, 'category' => 'triggered', 'windows' => [], 'restrictions' =>
            $restrictions, 'condition' => null, 'replaces' => null, 'cost' => null, 'instructions' => $prefixed];
    }

    /**
     * @param list<string>               $categories
     * @param array<string, mixed>|null  $condition
     * @param list<array<string, mixed>> $filters
     *
     * @return array<string, mixed>
     */
    private static function verb(
        string $id,
        string $verb,
        ?int $value,
        array $categories,
        ?string $owner = null,
        ?array $condition = null,
        array $filters = [],
    ): array {
        $quantity = null === $value ? null : ['quantity' => 'up_to_n', 'value' => $value];
        $categories = [] === $categories ? ['card'] : $categories;

        return ['id' => $id, 'resolved' => true, 'verb' => $verb, 'predicate' => null, 'condition' => $condition,
            'target' => ['resolved' => true, 'quantity' => $quantity, 'owner' => $owner, 'categories' => $categories,
                'filters' => $filters], 'choices' => []];
    }

    /**
     * @param array<string, mixed>|null $condition
     *
     * @return array<string, mixed>
     */
    private static function don(string $id, int $value, ?string $state, ?array $condition = null): array
    {
        return self::verb($id, 'add', $value, ['don_card'], null, $condition)
            + ['from' => ['zone' => 'don_deck_zone'], 'state' => $state];
    }

    /** @return array<string, mixed> */
    private static function bound(string $characteristic, int $value): array
    {
        return ['filter' => $characteristic, 'comparator' => 'or_less', 'value' => $value, 'resolved' => true];
    }

    /**
     * @param array<string, mixed> $object
     *
     * @return array<string, mixed>
     */
    private static function leaf(string $predicate, array $object): array
    {
        return ['resolved' => true, 'negated' => false, 'predicate' => $predicate,
            'object' => $object + ['resolved' => true],
            'subject' => ['resolved' => true, 'owner' => 'your', 'categories' => ['leader']]];
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Ast\Index\EffectFamilies;
use App\Plugin\OnePieceCardGame\Ast\Index\EffectIndexBuilder;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;

/**
 * A temporary project directory holding SYNTHETIC artifacts for the demonstration deck — the support of the E3/2.9
 * KPI tests ({@see OnePieceSecondLotKpiTest}).
 *
 * Each card carries what one branch of the second lot needs: a search taking a described card (OP17-019), a search
 * whose choice names a card or the searching card itself (OP16-118), a description not read (OP16-009, a `rested`
 * filter), a look that takes nothing (OP16-021); a `[Counter]` (OP17-017), an `[Opponent's Turn]` gain (OP17-009), a
 * `[Your Turn]` one (OP16-003), a replacement that protects and a `[Bloqueur]` granted under a trash condition
 * (OP17-015); three `[Déclenchement]` (OP17-019 power, OP16-010 activating its removal, OP17-016 playing itself
 * under a Life condition); a card played from the hand (OP17-012), recovered from the trash with a cost that trashes
 * (OP16-002), required on the field (OP18-014); a Life added and a deck trashed (OP17-013); OP16-004 `partial`.
 * The index is built by the REAL `EffectIndexBuilder` on the real `effect-families.json`.
 */
final class OnePieceSecondLotFixture
{
    public const WB = 'Whitebeard Pirates';

    public readonly string $dir;

    public function __construct()
    {
        $this->dir = sys_get_temp_dir() . '/op-second-lot-' . bin2hex(random_bytes(6));
    }

    /** The demonstration deck with the English names and types the descriptions are matched on. */
    public static function population(): OnePiecePopulation
    {
        $deck = (new OnePieceDemonstrationDeck())->deck();
        $names = ['OP16-118' => 'Portgas.D.Ace', 'OP17-015' => 'Marco', 'OP16-003' => 'Edward.Newgate'];
        foreach ($deck->getDeckCards() as $deckCard) {
            $card = $deckCard->getCard();
            if ($card instanceof CardOnePiece) {
                $number = (string) $card->getCardNumber();
                $card->setEnglishName($names[$number] ?? 'Card ' . $number)->setEnglishTypes([self::WB])
                    ->setEnglishTriggerText(null !== $card->getTriggerText() ? '[Trigger] Activate this card.' : null);
            }
        }

        return (new OnePieceDeckPopulation())->of($deck);
    }

    public function write(): self
    {
        $artifacts = $this->dir . OnePieceCompiledKnowledge::ARTIFACTS;
        mkdir($artifacts, 0o775, true);
        mkdir($this->dir . '/resources/ast-coverage', 0o775, true);
        $ledger = [];
        foreach ($this->artifacts() as $number => [$text, $trigger]) {
            $artifact = ['schemaVersion' => 'test', 'card' => $number, 'text' => $text, 'trigger' => $trigger];
            file_put_contents($artifacts . '/' . $number . '.json', json_encode($artifact, \JSON_THROW_ON_ERROR));
            $state = 'OP16-004' === $number ? 'partial' : ([] === $text && [] === $trigger ? 'no_text' : 'treated');
            $ledger[] = ['number' => $number, 'state' => $state];
        }
        $this->json(OnePieceCompiledKnowledge::AST_LEDGER, ['cards' => $ledger]);
        $root = \dirname(__DIR__, 4) . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/effect-families.json';
        $builder = new EffectIndexBuilder(new EffectFamilies($root));
        $document = $builder->build(ArtifactShelf::open($artifacts), ['TEST' => array_keys($this->artifacts())]);
        $this->json(OnePieceCompiledKnowledge::INDEX, $document);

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

    /** @return array<string, array{list<array<string, mixed>>, list<array<string, mixed>>}> */
    private function artifacts(): array
    {
        $all = array_fill_keys(['OP16-001', ...array_keys(OnePieceDemonstrationDeck::ACE_DECK)], [[], []]);

        return array_merge($all, $this->searches(), $this->defenses(), $this->triggersAndChains());
    }

    /** @return array<string, array{list<array<string, mixed>>, list<array<string, mixed>>}> */
    private function searches(): array
    {
        $look = static fn (string $e, int $n): array => self::node($e . '.i0', 'look_at', self::target(
            $e . '.i0',
            'exactly_n',
            $n,
            null,
            ['card'],
        ), ['from' => ['zone' => 'deck_zone', 'owner' => 'your']]);

        return [
            'OP17-019' => [
                [self::effect('t0', [$look('t0', 5), self::reveal(
                    't0.i1',
                    't0',
                    ['character_card'],
                    [self::filter('cost', 2, 'or_less')],
                )], ['windows' => [['keyword' => 'main']]])],
                [self::effect('g0', [self::gain('g0.i0', 'your', ['leader'], 'this_turn')])],
            ],
            'OP16-118' => [[self::effect('t0', [$look('t0', 3), self::node('t0.i1', null, null, ['choices' => [
                [self::reveal('t0.i1.o0.i0', 't0', [], [self::named('name', 'Marco')])],
                [self::reveal('t0.i1.o1.i0', 't0', ['card'], [self::named('name', 'Portgas.D.Ace')])],
            ]])], ['windows' => [['keyword' => 'on_play']]])], []],
            'OP16-009' => [[self::effect('t0', [$look('t0', 4), self::reveal(
                't0.i1',
                't0',
                ['card'],
                [['filter' => 'state', 'value' => ['state' => 'rested'], 'resolved' => true]],
            )])], []],
            'OP16-021' => [[self::effect('t0', [$look('t0', 3)])], []],
        ];
    }

    /** @return array<string, array{list<array<string, mixed>>, list<array<string, mixed>>}> */
    private function defenses(): array
    {
        $trash = ['resolved' => true, 'predicate' => 'has', 'subject' => ['categories' => ['self_player']],
            'object' => ['quantity' => ['quantity' => 'exactly_n', 'value' => 10, 'comparator' => 'or_more'],
                'categories' => ['card'], 'zone' => ['zone' => 'trash_zone', 'owner' => 'your']]];

        return [
            'OP17-017' => [[self::effect(
                't0',
                [self::gain('t0.i0', 'your', ['leader_or_character'], 'this_battle')],
                ['windows' => [['keyword' => 'counter']]],
            )], []],
            'OP17-009' => [[self::effect(
                't0',
                [self::gain('t0.i0', 'this', ['character'], null)],
                ['category' => 'permanent', 'restrictions' => [['keyword' => 'opponents_turn']]],
            )], []],
            'OP16-003' => [[self::effect(
                't0',
                [self::gain('t0.i0', 'your', ['leader'], null)],
                ['category' => 'permanent', 'restrictions' => [['keyword' => 'your_turn']]],
            )], []],
            'OP17-015' => [[
                self::effect(
                    't0',
                    [self::node('t0.i0', 'ko', self::target('t0.i0', null, null, 'this', ['character']))],
                    ['category' => 'replacement', 'replaces' => self::node('t0.r', 'leave', self::target(
                        't0.r',
                        'exactly_n',
                        1,
                        'your',
                        ['character'],
                    ), ['predicate' => 'would', 'cause' => ['cause' =>
                        'card_effect', 'owner' => 'opponents']])],
                ),
                self::effect(
                    't1',
                    [self::node(
                        't1.i0',
                        null,
                        self::target('t1.i0', null, null, 'this', ['character']),
                        ['predicate' => 'gains', 'grants' => [['keyword' => 'blocker']], 'condition' => $trash],
                    )],
                    ['category' => 'permanent'],
                ),
            ], []],
        ];
    }

    /** @return array<string, array{list<array<string, mixed>>, list<array<string, mixed>>}> */
    private function triggersAndChains(): array
    {
        $life = ['resolved' => true, 'predicate' => 'has', 'subject' => ['categories' => ['self_player']],
            'object' => ['quantity' => ['quantity' => 'exactly_n', 'value' => 2, 'comparator' => 'or_less'],
                'categories' => ['life_card']]];
        $marco = ['resolved' => true, 'predicate' => 'has', 'subject' => ['categories' => ['self_player']],
            'object' => ['filters' => [self::named('name', 'Marco')]]];
        $trashCost = ['actions' => [['instruction' => self::node('t0.k.i0', 'trash', self::target(
            't0.k.i0',
            'exactly_n',
            1,
            null,
            ['card'],
        ), ['from' => ['zone' => 'hand_zone', 'owner' => 'your']])]]];
        $draw = static fn (string $id): array => self::node($id, 'draw', self::target(
            $id,
            'exactly_n',
            1,
            null,
            ['card'],
        ));

        return [
            'OP16-010' => [
                [self::effect('t0', [self::node('t0.i0', 'ko', self::target(
                    't0.i0',
                    'up_to_n',
                    1,
                    'opponents',
                    ['character'],
                    [self::filter('cost', 3, 'or_less')],
                ))], ['windows' => [['keyword' => 'on_play']]])],
                [self::effect('g0', [self::node('g0.i0', 'activate', ['window' => 'on_play'])])],
            ],
            'OP17-016' => [[], [self::effect('g0', [self::node('g0.i0', 'play', self::target(
                'g0.i0',
                null,
                null,
                'this',
                ['card'],
            ), ['condition' => $life])])]],
            'OP17-012' => [[self::effect('t0', [self::node(
                't0.i0',
                'play',
                self::target(
                    't0.i0',
                    'up_to_n',
                    1,
                    null,
                    ['character_card'],
                    [self::filter('cost', 1, 'equal'), self::named('type_including', 'Whitebeard')],
                ),
                ['from' => ['zone' => 'hand_zone', 'owner' => 'your']],
            )])], []],
            'OP18-014' => [[self::effect('t0', [['condition' => $marco] + $draw('t0.i0')])], []],
            'OP16-002' => [[self::effect(
                't0',
                [self::node('t0.i0', 'add', self::target(
                    't0.i0',
                    'up_to_n',
                    1,
                    null,
                    ['character_card'],
                    [self::filter('power', 6000, 'or_more')],
                ), ['from' => ['zone' => 'trash_zone',
                'owner' => 'your'], 'to' => ['zone' => 'hand_zone', 'owner' => 'your']])],
                ['cost' => $trashCost],
            )], []],
            'OP17-013' => [[self::effect('t0', [
                self::node('t0.i0', 'add', self::target('t0.i0', 'up_to_n', 1, null, ['card']), ['from' => ['zone' =>
                    'deck_zone', 'owner' => 'your'], 'to' => ['zone' => 'life_zone', 'owner' => 'your']]),
                self::node('t0.i1', 'trash', self::target('t0.i1', 'exactly_n', 2, null, ['card']), ['from' => [
                    'zone' => 'deck_zone', 'owner' => 'your']]),
            ])], []],
            'OP16-004' => [[self::effect('t0', [$draw('t0.i0')])], []],
        ];
    }

    /**
     * @param list<array<string, mixed>> $instructions
     * @param array<string, mixed>       $with
     *
     * @return array<string, mixed>
     */
    private static function effect(string $id, array $instructions, array $with = []): array
    {
        return $with + ['id' => $id, 'resolved' => true, 'category' => 'automatic', 'windows' => [],
            'restrictions' => [], 'condition' => null, 'replaces' => null, 'cost' => null, 'duration' => null,
            'instructions' => $instructions];
    }

    /**
     * @param array<string, mixed>|null $target
     * @param array<string, mixed>      $with
     *
     * @return array<string, mixed>
     */
    private static function node(string $id, ?string $verb, ?array $target, array $with = []): array
    {
        return $with + ['id' => $id, 'resolved' => true, 'verb' => $verb, 'predicate' => null, 'condition' => null,
            'target' => $target, 'choices' => []];
    }

    /**
     * A `reveal` among the cards the `look_at` of effect `$e` looked at.
     *
     * @param list<string>               $categories
     * @param list<array<string, mixed>> $filters
     *
     * @return array<string, mixed>
     */
    private static function reveal(string $id, string $e, array $categories, array $filters): array
    {
        $target = self::target($id, 'up_to_n', 1, null, $categories, $filters, $e . '.i0.target');

        return self::node($id, 'reveal', $target);
    }

    /**
     * A power gain of 1000 to a target of that owner.
     *
     * @param list<string> $categories
     *
     * @return array<string, mixed>
     */
    private static function gain(string $id, string $owner, array $categories, ?string $duration): array
    {
        return self::node($id, null, self::target($id, null, null, $owner, $categories), ['predicate' => 'gains',
            'modifier' => ['modifier' => 'power_increase', 'value' => 1000], 'duration' => $duration]);
    }

    /**
     * @param list<string>               $categories
     * @param list<array<string, mixed>> $filters
     *
     * @return array<string, mixed>
     */
    private static function target(
        string $node,
        ?string $kind,
        ?int $value,
        ?string $owner,
        array $categories,
        array $filters = [],
        ?string $refersTo = null,
    ): array {
        return ['id' => $node . '.target', 'resolved' => true, 'quantity' => null === $kind ? null
            : ['quantity' => $kind, 'value' => $value], 'owner' => $owner, 'categories' => $categories,
            'filters' => $filters, 'zone' => null, 'refersTo' => $refersTo];
    }

    /** @return array<string, mixed> */
    private static function filter(string $characteristic, int $value, string $comparator): array
    {
        return ['filter' => $characteristic, 'comparator' => $comparator, 'value' => $value, 'resolved' => true];
    }

    /** @return array<string, mixed> */
    private static function named(string $filter, string $text): array
    {
        return ['filter' => $filter, 'value' => ['text' => $text], 'resolved' => true];
    }
}

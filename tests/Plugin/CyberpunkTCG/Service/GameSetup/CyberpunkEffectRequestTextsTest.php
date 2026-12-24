<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDesignationNames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOptionTexts;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustReader;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use App\Tests\Api\AskedNativeEngine;
use App\Tests\Plugin\CyberpunkTCG\Support\CyberpunkRepository;
use App\Tests\Plugin\CyberpunkTCG\Support\HiddenPrints;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use App\Tests\Plugin\CyberpunkTCG\Support\SeatSight;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The texts PHP adds to the view of an effect request — cyberpunk E8/4.8, E9/5.35, E9/5.43, E9/5.44: whole games played
 * by the engine, each list once at each seat (a ring over `Resources/Decks/`, seed 2026), viewed at every rank by both
 * seats. No identity, slug, printed name nor printed text of a card hidden to a seat is in `awaiting` or in the board it
 * is served; a choice of option serves the printed words of each option it offers.
 *
 * `hanako_control_bbg` against `gig_control_ggy` holds the source of a Power modifier gone to a deck: Pyramid Song, a
 * Program that gives -4 « this turn » and is then bottom-decked (11.15.3).
 */
final class CyberpunkEffectRequestTextsTest extends KernelTestCase
{
    use RequiresTheEngine;

    private const int SEED = 2026;

    private const array EFFECT_KINDS = ['optional_effect', 'choose_targets', 'choose_option', 'choose_number',
        'order_effects'];

    /** @return iterable<string, array{string, string}> */
    public static function ring(): iterable
    {
        $lists = CyberpunkRepository::lists();
        foreach ($lists as $index => $first) {
            $second = $lists[($index + 1) % \count($lists)];
            yield $first . ' against ' . $second => [$first, $second];
        }
    }

    #[DataProvider('ring')]
    public function test_an_effect_request_serves_its_texts_and_nothing_hidden(string $first, string $second): void
    {
        $asked = 0;
        foreach (self::states($first, $second) as $rank => $state) {
            $views = $this->views($state, $rank);
            $kind = $state['request']['kind'] ?? null;
            if (\in_array($kind, self::EFFECT_KINDS, true)) {
                ++$asked;
                $this->assertOptions($kind, $views[$state['request']['seat']], $state, 'rank ' . $rank);
            }
        }

        self::assertGreaterThan(0, $asked);
    }

    public function test_the_source_of_a_power_modifier_gone_to_a_deck_is_served_by_its_place(): void
    {
        $found = [0, 0];
        foreach (self::states('hanako_control_bbg.txt', 'gig_control_ggy.txt') as $rank => $state) {
            foreach ($this->views($state, $rank) as $viewer => $view) {
                foreach ($view['board']['seats'] as $seat) {
                    foreach (array_merge([], ...array_column($seat['bodies'], 'modifiers')) as $modifier) {
                        if (null === $modifier['card']) {
                            self::assertMatchesRegularExpression('/^s0-deck-\d\d$/', $modifier['source'], 'its place');
                            self::assertSame(-4, $modifier['amount'], 'the amount stays');
                            ++$found[$viewer];
                        }
                    }
                }
            }
        }

        self::assertGreaterThan(0, $found[0], 'the deck is hidden to its own player too (5.5.4)');
        self::assertSame($found[0], $found[1]);
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return array<int, array<string, mixed>> what each seat is served of a state, its texts added, nothing hidden in it
     */
    private function views(array $state, int $rank): array
    {
        $reader = self::getContainer()->get(CyberpunkRustReader::class);
        \assert($reader instanceof CyberpunkRustReader);
        $cards = new CyberpunkPrintedCards();
        $payload = new CyberpunkStatePayload(GameStateSchema::version(), $state);
        $sights = array_column($reader->view($payload, null)['effects']['sights'], 'seats', 'card');
        $views = [];
        foreach ([0, 1] as $viewer) {
            $view = $reader->view($payload, $viewer);
            $names = CyberpunkDesignationNames::of($view, $payload, ['One', 'Two'], $cards);
            $view['awaiting'] = CyberpunkOptionTexts::of($view['awaiting'], $payload, $cards);
            $source = $view['awaiting']['effect']['source'] ?? null;
            if (\is_string($source)) {
                $view['awaiting']['effect']['name'] = $names->card($source);
            }
            $sight = SeatSight::of($state, $viewer, $sights);
            $where = sprintf('rank %d, seat %d', $rank, $viewer);
            $sight->assertNoneServed($view, $where);
            (new HiddenPrints($cards))->assertNoneServed(
                ['awaiting' => $view['awaiting'], 'board' => $view['board']],
                $state,
                $sight,
                $viewer,
                $where,
            );
            $views[$viewer] = $view;
        }

        return $views;
    }

    /**
     * @param array<string, mixed> $view
     * @param array<string, mixed> $state
     */
    private function assertOptions(string $kind, array $view, array $state, string $where): void
    {
        if ('choose_option' !== $kind) {
            self::assertArrayNotHasKey('options', $view['awaiting'], $where . ': only a choice of option has options');

            return;
        }
        $options = $view['awaiting']['options'];
        $offered = array_map(static fn (array $action): string => $action['designates'][0], $view['legalActions']);
        self::assertSame($offered, array_column($options, 'option'), $where . ': one text per option offered');
        $lines = (new CyberpunkPrintedCards())->lines($state['effects']['resolving']['effect']['source']['card']);
        $printed = implode("\n", array_column($lines, 'text'));
        foreach ($options as $option) {
            self::assertIsString($option['text'], $where . ': ' . $option['option']);
            if (str_starts_with($option['option'], 'o')) {
                self::assertStringContainsString($option['text'], $printed, $where . ': the printed words');
            }
        }
    }

    /** @return list<array<string, mixed>> every state of the game the engine plays alone */
    private static function states(string $first, string $second): array
    {
        $played = (new AskedNativeEngine())->ask(NativeGameRoute::Play, [
            'decks' => array_map(static fn (string $list): array => [
                'name' => basename($list, '.txt'),
                'list' => CyberpunkRepository::list($list),
            ], [$first, $second]),
            'seed' => self::SEED,
            'behaviours' => ['baseline', 'baseline'],
            'trace' => true,
        ])->payload;

        return [$played['origin']['payload'], ...array_column($played['trace'], 'state')];
    }
}

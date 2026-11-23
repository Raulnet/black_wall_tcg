<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceConstructionChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckVerdict;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceFormatCheck;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceOverrideChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePiecePrintings;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompositionKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckAnalyse;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckAnalyseRefused;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDefenseKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDonKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDrawKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLifeKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationGroups;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefusal;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefused;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use App\Repository\CardLegalityRepository;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDeckAnalyse` on the demonstration deck (one-piece E3/3.1): the twenty-four identifiers, sorted, in `payloads`
 * alone; `cards` the population's snapshot; `parameters` the merged set; two runs identical to the byte; a population
 * refusal and an unknown parameter arriving as the `\RuntimeException` the generic command reports and skips.
 */
final class OnePieceDeckAnalyseTest extends TestCase
{
    private const IDENTIFIERS = [
        'blocker_density', 'composition', 'cost_curve', 'counter_density', 'dead_hand', 'deck_exhaustion',
        'don_by_turn', 'effect_chains', 'effect_defense', 'effect_don_acceleration', 'effect_draw_search',
        'effect_removal', 'effect_search_targets', 'effect_trash_life', 'effect_triggers', 'engine_coverage',
        'leader_conditions', 'legality', 'life_triggers', 'mulligan_gain', 'opening_hand', 'playability',
        'redundancy', 'seen_by_turn',
    ];

    public function test_it_supports_the_one_piece_game_only(): void
    {
        self::assertTrue($this->analyser()->supports((new Game())->setSlug('one_piece')));
        self::assertFalse($this->analyser()->supports((new Game())->setSlug('riftbound')));
        self::assertSame('1.3', $this->analyser()->algorithmVersion());
    }

    public function test_the_twenty_four_identifiers_are_in_payloads_sorted(): void
    {
        $result = $this->analyser()->analyse($this->deck());

        self::assertSame(self::IDENTIFIERS, array_keys($result->payloads));
        foreach ($result->payloads as $identifier => $payload) {
            self::assertNotSame([], $payload, $identifier);
        }
    }

    public function test_cards_is_the_population_snapshot_and_named_fields_stay_empty(): void
    {
        $deck = $this->deck();
        $result = $this->analyser()->analyse($deck);

        self::assertSame((new OnePieceDeckPopulation())->of($deck)->snapshot, $result->cards);
        $named = get_object_vars($result);
        unset($named['cards'], $named['parameters'], $named['payloads']);
        self::assertCount(28, $named);
        foreach ($named as $field => $value) {
            self::assertSame([], $value, $field);
        }
    }

    public function test_on_the_play_defaults_to_true_and_is_copied_without_removing_a_seat(): void
    {
        $first = $this->analyser()->analyse($this->deck());
        $second = $this->analyser()->analyse($this->deck(), ['onThePlay' => false]);

        self::assertSame(['onThePlay' => true], $first->parameters);
        self::assertSame(['onThePlay' => false], $second->parameters);
        self::assertSame(json_encode($first->payloads), json_encode($second->payloads));
    }

    public function test_two_runs_are_identical_to_the_byte(): void
    {
        self::assertSame($this->json($this->analyser()->analyse($this->deck())), $this->json(
            $this->analyser()->analyse($this->deck()),
        ));
    }

    public function test_a_deck_the_population_refuses_is_a_runtime_exception_carrying_the_reason(): void
    {
        $deck = (new Deck())->setName('Sans Leader')->setGame((new Game())->setSlug('one_piece'));

        try {
            $this->analyser()->analyse($deck);
            self::fail('Un deck sans Leader doit être refusé.');
        } catch (\RuntimeException $refused) {
            self::assertInstanceOf(OnePieceDeckAnalyseRefused::class, $refused);
            $previous = $refused->getPrevious();
            self::assertInstanceOf(OnePiecePopulationRefused::class, $previous);
            self::assertSame(OnePiecePopulationRefusal::NoLeader, $previous->reason);
            self::assertSame($previous->getMessage(), $refused->getMessage());
        }
    }

    public function test_an_unknown_parameter_is_refused_not_echoed(): void
    {
        $this->expectException(OnePieceDeckAnalyseRefused::class);
        $this->expectExceptionMessage('turns');

        $this->analyser()->analyse($this->deck(), ['turns' => [1, 2, 3]]);
    }

    public function test_a_non_boolean_on_the_play_is_refused(): void
    {
        $this->expectException(OnePieceDeckAnalyseRefused::class);

        $this->analyser()->analyse($this->deck(), ['onThePlay' => 'yes']);
    }

    private function deck(): Deck
    {
        return (new OnePieceDemonstrationDeck())->deck();
    }

    private function json(DeckAnalyseResult $result): string
    {
        return json_encode([$result->payloads, $result->cards, $result->parameters], \JSON_THROW_ON_ERROR);
    }

    private function analyser(): OnePieceDeckAnalyse
    {
        $hypergeometric = new Hypergeometric();
        $turns = new OnePieceTurnModel();
        $groups = new OnePiecePopulationGroups();

        return new OnePieceDeckAnalyse(
            new OnePieceDeckPopulation(),
            new OnePieceDrawKpi($hypergeometric, $turns, $groups),
            new OnePieceDonKpi($hypergeometric, $turns),
            new OnePieceDefenseKpi($hypergeometric, $turns),
            new OnePieceLifeKpi($hypergeometric),
            new OnePieceCompositionKpi($groups, $this->legality(), new OnePieceDeckVerdict()),
            OnePieceCompiledKpiTest::compiled($hypergeometric, $turns, '/nonexistent-project'),
        );
    }

    private function legality(): OnePieceDeckLegality
    {
        $repository = $this->createStub(CardLegalityRepository::class);
        $repository->method('hasFormat')->willReturn(false);
        $repository->method('bannedCardIds')->willReturn([]);
        $repository->method('restrictedCopies')->willReturn([]);
        $repository->method('forbiddenPairs')->willReturn([]);
        $printings = new class () extends OnePiecePrintings {
            public function __construct()
            {
            }

            public function ofNumbers(Game $game, array $numbers): array
            {
                return [];
            }
        };
        $overrides = new DeckConstructionOverrides();

        return new OnePieceDeckLegality(
            new OnePieceConstructionChecks(new OnePieceCopyLimit($overrides)),
            new OnePieceFormatCheck(new CardLegalityResolver($repository), $printings),
            new OnePieceOverrideChecks($overrides),
        );
    }
}

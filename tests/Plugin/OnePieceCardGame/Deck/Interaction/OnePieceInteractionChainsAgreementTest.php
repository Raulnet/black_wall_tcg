<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionDemand;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionIndex;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectChainKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectRows;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSelfModifiers;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The index of interactions and the KPI `effect_chains` held in agreement on the lists of `Resources/Decks/` —
 * one-piece E8/2.1, ADR 0618: every PAIR the KPI finds (A designates B by a search, a play from the hand, the trash or
 * the deck, a recovery from the trash, a condition « on the field ») is found again as one demand of A whose composed
 * key B provides, B answering the demand's whole description by its printed characteristics — the ones the KPI read,
 * its own permanent cost and power included (ADR 0333). The KPI does not change; a pair the index would miss is
 * listed by the failure with its effect and node, never hidden.
 *
 * **One difference of reading is pinned, with its two forms** ({@see self::READING}): a search that takes « up to 1
 * card » — any card, no filter — pairs the searching card with EVERY card of the list in the KPI (its relation is a
 * selection, whatever is selected); in the index, a description that names no form of the dictionary (any card, any
 * Character) makes no key, as the dictionary declares (« Personnage n'est pas une clef »), so the effect demands
 * nothing. Any other pair the index does not find fails.
 */
final class OnePieceInteractionChainsAgreementTest extends TestCase
{
    /** The forms whose demand is a description a printed card of the list answers. */
    private const array DESCRIBED = ['name', 'type', 'attribute', 'color', 'category', 'bound', 'keyword'];

    /**
     * The sites of the KPI whose description names no key form, by list: `number effect node`.
     *
     * @var array<string, list<string>>
     */
    private const array READING = [
        // « look at 3 cards from the top of your deck and add up to 1 card to your hand » (Moby Dick)
        'demonstration-ace-rouge.txt' => ['OP16-021 t0 t0.i0'],
    ];

    /** @return array<string, array{string}> */
    public static function lists(): array
    {
        $lists = [];
        foreach (OnePieceTrackedDecks::lists() as $file) {
            $lists[basename($file, '.txt')] = [$file];
        }

        return $lists;
    }

    public function test_the_six_lists_are_read(): void
    {
        self::assertCount(6, self::lists());
    }

    #[DataProvider('lists')]
    public function test_every_pair_of_effect_chains_is_a_demand_its_target_provides(string $file): void
    {
        self::assertTrue(OnePieceTrackedDecks::artifactsOnDisk(), 'make onepiece-ast-generate, onepiece-index-build');
        $decks = new OnePieceTrackedDecks();
        $population = $decks->population($file);
        $compiled = (new OnePieceCompiledKnowledge(OnePieceTrackedDecks::PROJECT))->of($population);
        $leaderNumber = (string) $population->leader->getCardNumber();
        $leader = OnePieceLeaderConditions::of($population->leader, $compiled->artifacts[$leaderNumber] ?? null);
        $kpi = new OnePieceEffectChainKpi(new OnePieceEffectRows(new Hypergeometric(), new OnePieceTurnModel()));
        $payload = $kpi->payload($compiled, $population, $leader);
        $modifiers = OnePieceSelfModifiers::of($compiled, $population, $leader);
        $index = OnePieceInteractionIndex::fromProjectDir(OnePieceTrackedDecks::PROJECT);

        self::assertSame('measured', $payload['status']);
        self::assertNotSame([], $payload['pairs'], $file . ': the KPI finds no pair to agree with');
        $missed = [];
        $pinned = [];
        foreach ($payload['pairs'] as $pair) {
            $from = (string) $pair['from'];
            $card = $from === $leaderNumber ? OnePiecePopulationCard::of($population->leader, 1)
                : $population->card($from);
            self::assertNotNull($card);
            $demands = $index->of($card, $compiled->artifacts[$from] ?? null, 'treated')->demands;
            $site = $from . ' ' . $pair['effect'] . ' ' . $pair['node'];
            if (\in_array($site, self::READING[$file] ?? [], true)) {
                $pinned[$site] = true;
                continue;
            }
            if (!self::provided($demands, $population, (string) $pair['to'], $from, $modifiers)) {
                $missed[] = sprintf('%s → %s (%s)', $site, $pair['to'], $pair['relation']);
            }
        }

        self::assertSame([], $missed, $file . ': pairs of effect_chains no demand of the index finds');
        self::assertSame(self::READING[$file] ?? [], array_keys($pinned), $file . ': the pinned difference moved');
    }

    /** @param list<OnePieceInteractionDemand> $demands */
    private static function provided(
        array $demands,
        OnePiecePopulation $population,
        string $to,
        string $from,
        OnePieceSelfModifiers $modifiers,
    ): bool {
        $target = $population->card($to);
        foreach ($demands as $demand) {
            if (null !== $target && null !== $demand->description && \in_array($demand->form, self::DESCRIBED, true)
                && OnePieceCardDescription::matches($demand->description, $target, $from, $modifiers)) {
                return true;
            }
        }

        return false;
    }
}

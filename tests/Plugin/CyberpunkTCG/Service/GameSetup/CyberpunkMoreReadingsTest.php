<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOfferPrices;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRefusalText;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatReadings;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * What the projection serves since cyberpunk E9/4.4 — the refusal named for the seat (ADR 0741), the gain of a sale
 * (ADR 0743), each keyword with its definition and rule (ADR 0788), the tie of the d20 (ADR 0790) — on the declared
 * game recorded for the board (`cyberpunk-board`) and on seeded setups. Without a base.
 */
final class CyberpunkMoreReadingsTest extends TestCase
{
    private const string REFUSAL = 'Missing 3 €$: Augmented Negotiators costs 3, Player 1 has 0 €$ payable.'
        . ' A cost is paid in full.';

    /** ADR 0741: the card the seat holds is named by its name; the code and the rule do not change. */
    public function test_a_refusal_names_the_card_the_seat_sees_by_its_name(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'refused');
        $verdict = $points->referee->answer($state, 0, 'play_unit:s0-m04')->verdict;

        self::assertSame('11.1.2', $verdict->rule);
        self::assertStringContainsString('s0-m04', (string) $verdict->reason, 'the engine keeps its words');
        self::assertSame(self::REFUSAL, self::readable($points, (string) $verdict->reason, $state, 0));
    }

    /** ADR 0741: a card the seat does not see is never named — its place, the one its masked offer gives it. */
    public function test_a_refusal_never_names_a_card_hidden_to_the_seat(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'refused');
        $rival = $state->seat(1)->cards(ZoneKind::Hand)[0];
        $reason = (string) $points->referee->answer($state, 0, 'play_unit:' . $rival->id)->verdict->reason;
        self::assertStringContainsString($rival->id, $reason);

        $read = self::readable($points, $reason, $state, 0);
        self::assertStringStartsWith('a hidden card in Player 2\'s hand is not in the hand of Player 1', $read);
        self::assertStringNotContainsString('s1-hand-00', $read, 'E9/5.42: its area and its seat, never its rank');
        self::assertStringNotContainsString($rival->id, $read);
        self::assertStringNotContainsString($points->cards->corpus()->card($rival->card)->name, $read);
        self::assertStringNotContainsString($rival->card, $read);

        $other = self::readable($points, 'play_unit:s0-m04 by augmented-negotiators', $state, 1);
        self::assertSame(
            'play_unit:a hidden card in Player 1\'s hand by a hidden card',
            $other,
            'the other seat\'s hand',
        );
        self::assertSame(
            'Player 1\'s d6, Player 2\'s Gig area, Player 2, e4',
            self::readable($points, 's0-d6, s1-gig, seat 1, e4', $state, 0),
            'E9/5.42: a die, a Gig area and a seat by the name of the seat; an effect stays as written',
        );
    }

    /** ADR 0743: a sale serves what it gives — 11.12.1.1, 5.8.1.2, 5.8.1.3 —, every other action `gain: null`. */
    public function test_a_sale_serves_its_gain(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'sell');
        $offer = $points->referee->offer($state);
        self::assertNotNull($offer);
        $prices = new CyberpunkOfferPrices($points->cards->reader(), $points->cards->abilities());
        $served = CyberpunkSeatMask::actions($offer, $state, 0, $points->cards->abilities(), $prices);
        $gains = array_column($served, 'gain', 'id');

        self::assertSame(1, $gains['sell_for_turn:s0-m37'] ?? null);
        self::assertNull(array_column($served, 'cost', 'id')['sell_for_turn:s0-m37'], 'and still no price');
        self::assertArrayHasKey('pass_turn', $gains);
        self::assertNull($gains['pass_turn']);
        foreach ($served as $action) {
            self::assertArrayHasKey('gain', $action);
            self::assertSame(str_starts_with($action['id'], 'sell_for_turn:') ? 1 : null, $action['gain']);
        }
    }

    /** ADR 0788: each keyword beside the list the screen reads, its definition the rulebook's `{rule}.1`. */
    public function test_each_keyword_is_served_with_its_name_definition_and_rule(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'play-gear');
        $abilities = $points->cards->abilities();
        $card = CyberpunkSeatReadings::of(
            $state,
            0,
            CyberpunkSeatMask::state($state, 0, $abilities),
            $points->cards,
        )['cards']['riot-shield'];

        self::assertContains('blocker', $card['keywords'], 'the list of identifiers is unchanged');
        self::assertSame($card['keywords'], array_column($card['keywordDefinitions'], 'id'));
        $blocker = $card['keywordDefinitions'][array_search('blocker', $card['keywords'], true)];
        self::assertSame([
            'id' => 'blocker',
            'name' => 'Blocker',
            'definition' => 'The {BLOCKER} keyword is shorthand for “When a rival Unit attacks, you may spend this Unit'
                . ' to redirect the attack to it instead.“',
            'rule' => '11.28',
        ], $blocker);
    }

    /**
     * ADR 0788: every keyword of the dictionary has its definition; an undeclared one serves `null`, and so does one
     * the rulebook does not define yet (`[BREACH]`, `[CHROME X]`, ADR 0805): no definition is invented.
     */
    public function test_every_declared_keyword_has_a_definition(): void
    {
        $keywords = (new BoardPoints())->cards->keywords();
        $dictionary = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/Resources/Dictionary/keywords.json'),
            true,
        );
        foreach ($dictionary['keywords'] as $entry) {
            $read = $keywords->of($entry['id']);
            self::assertSame($entry['rule'], $read['rule'], $entry['id']);
            if ($entry['defined'] === false) {
                self::assertNull($read['definition'], $entry['id']);
                continue;
            }
            self::assertNotNull($read['definition'], $entry['id']);
        }
        self::assertSame('Go Solo', $keywords->of('go_solo')['name']);
        self::assertSame('Street Cred', $keywords->of('street_cred')['name']);
        self::assertSame('€$', $keywords->of('eddies')['name']);
        self::assertSame(
            ['id' => 'nothing', 'name' => 'nothing', 'definition' => null, 'rule' => null],
            $keywords->of('nothing'),
        );
    }

    /** ADR 0790: the throw that ties serves « Égalité · on relance »; the one that does not, `label: null`. */
    public function test_a_tie_of_the_d20_serves_its_label(): void
    {
        $cards = (new BoardPoints())->cards;
        $labels = [];
        for ($seed = 1; $seed <= 200 && \count($labels) < 2; ++$seed) {
            $origin = Setups::origin('gig_control.txt', 'hanako_control.txt', $seed);
            $step = Referee::for($origin, null, $cards->reader(), $cards->abilities())->advance($origin);
            self::assertNotNull($step);
            $view = CyberpunkSeatMask::step(CyberpunkStepView::imposed($step, $origin), $origin, $step->state, 0);
            $tie = null === $view['revealed']['chooser'];
            $labels[$tie ? 'tie' : 'chooser'] ??= [$view['label'], $step->state];
        }

        $tie = $labels['tie'] ?? null;
        $chooser = $labels['chooser'] ?? null;
        self::assertNotNull($tie, 'a seed among 200 ties');
        self::assertNotNull($chooser);
        self::assertSame('Égalité · on relance', $tie[0]);
        self::assertNull($tie[1]->request, 'nobody asked: the next step throws again');
        self::assertNull($chooser[0]);
    }

    private static function readable(BoardPoints $points, string $reason, GameState $state, int $viewer): string
    {
        $cards = $points->cards;

        return CyberpunkRefusalText::readable($reason, $state, $viewer, $cards->abilities(), $cards->corpus());
    }
}

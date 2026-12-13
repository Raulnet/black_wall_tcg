<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * « Spend a rival Unit » offers every rival Unit, ready or already spent — cyberpunk E8/2.23.8, ADR 0803, on the
 * CardAst of the corpus: Offduty Malfini (« {Play} Spend this Unit and a rival Unit. », FAQ A197), Memory Relapse
 * (« Spend a rival Unit. It can't ready until your next turn. », A172, A173), Corporate Surveillance (« Spend a rival
 * Unit with cost 4 or less. », A65, A66), Sandayu Oda (« Spend a rival Unit for each friendly value-pair of Gigs. »)
 * and Padre's mode « Spend a rival Unit. » (A205). A Unit already spent is not spent again (10.6.2). The Units around
 * them print no ability (`emergency-atlus` cost 3, `rockn-rockerboy` cost 5).
 */
final class SpendTargetsTest extends TestCase
{
    private const string UNIT = 'emergency-atlus';

    private const string BIG = 'rockn-rockerboy';

    /** ADR 0803: Malfini offers the ready and the spent rival Unit; the ready one chosen is spent, Malfini too. */
    public function test_offduty_malfini_offers_every_rival_unit(): void
    {
        $state = self::board('offduty-malfini', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent)]);
        [$after, $asked] = self::play($state, 'play_unit:s0-h', ['choose_targets:s1-r']);

        self::assertSame([['choose_targets:s1-r', 'choose_targets:s1-s']], $asked, 'both offered');
        self::assertSame(Readiness::Spent, self::find($after, 's1-r')?->readiness);
        self::assertSame(Readiness::Spent, self::find($after, 's0-h')?->readiness, 'this Unit spent too');
    }

    /** ADR 0803, 10.6.2: the spent rival Unit chosen stays spent, the ready one untouched. */
    public function test_offduty_malfini_chooses_a_spent_rival_unit_that_stays_spent(): void
    {
        $state = self::board('offduty-malfini', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent)]);
        [$after] = self::play($state, 'play_unit:s0-h', ['choose_targets:s1-s']);

        self::assertSame(Readiness::Spent, self::find($after, 's1-s')?->readiness, 'not spent again');
        self::assertSame(Readiness::Ready, self::find($after, 's1-r')?->readiness);
        self::assertSame(Readiness::Spent, self::find($after, 's0-h')?->readiness);
    }

    /**
     * Only spent rival Units: a target exists, so the request opens; no rival Unit at all: nothing is asked, and
     * Malfini is spent all the same (A197).
     */
    public function test_offduty_malfini_asks_with_only_spent_rival_units_and_not_with_none(): void
    {
        $only = self::board('offduty-malfini', [self::unit('s1-s', Readiness::Spent)]);
        [, $spent] = self::play($only, 'play_unit:s0-h', []);
        [$after, $none] = self::play(self::board('offduty-malfini', []), 'play_unit:s0-h', []);

        self::assertSame([['choose_targets:s1-s']], $spent, 'a target exists: asked');
        self::assertSame([], $none, 'no rival Unit: nothing asked');
        self::assertSame(Readiness::Spent, self::find($after, 's0-h')?->readiness, 'A197');
    }

    /** ADR 0803: Memory Relapse on a ready rival Unit — spent, and it can't ready. */
    public function test_memory_relapse_spends_a_ready_rival_unit_that_can_t_ready(): void
    {
        $state = self::board('memory-relapse', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent)]);
        [$after, $asked] = self::play($state, 'play_program:s0-h', ['choose_targets:s1-r']);

        self::assertSame([['choose_targets:s1-r', 'choose_targets:s1-s']], $asked, 'A172: both offered');
        self::assertSame(Readiness::Spent, self::find($after, 's1-r')?->readiness);
        self::assertNotNull(self::restrictions()->forbids($after, 'ready', 's1-r', 1), 'it can\'t ready');
        self::assertNull(self::restrictions()->forbids($after, 'ready', 's1-s', 1));
    }

    /** FAQ A172, ADR 0803, 10.6.2: a rival Unit already spent is chosen — not spent again, and it can't ready. */
    public function test_memory_relapse_chooses_a_spent_rival_unit_that_can_t_ready(): void
    {
        $state = self::board('memory-relapse', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent)]);
        [$after] = self::play($state, 'play_program:s0-h', ['choose_targets:s1-s']);

        self::assertSame(Readiness::Spent, self::find($after, 's1-s')?->readiness, 'still spent');
        self::assertSame(Readiness::Ready, self::find($after, 's1-r')?->readiness, 'the other untouched');
        self::assertNotNull(self::restrictions()->forbids($after, 'ready', 's1-s', 1), 'A172: it can\'t ready');
        self::assertNull(self::restrictions()->forbids($after, 'ready', 's1-r', 1));
    }

    /** FAQ A173: no rival Unit — the Program is played, nothing to choose. */
    public function test_memory_relapse_is_played_with_no_rival_unit(): void
    {
        [$after, $asked] = self::play(self::board('memory-relapse', []), 'play_program:s0-h', []);

        self::assertSame([], $asked, 'nothing to choose');
        self::assertSame(ZoneKind::Trash, $after->seat(0)->zoneOf('s0-h'), 'played and resolved');
    }

    /** FAQ A66: Corporate Surveillance offers the spent rival Unit of cost 4 or less too — never the one of cost 5. */
    public function test_corporate_surveillance_offers_a_spent_rival_unit_within_its_cost(): void
    {
        $state = self::board('corporate-surveillance', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent), self::unit('s1-b', Readiness::Ready, self::BIG)]);
        [$after, $asked] = self::play($state, 'play_program:s0-h', ['choose_targets:s1-s']);

        self::assertSame([['choose_targets:s1-r', 'choose_targets:s1-s']], $asked, 'cost 3 both, not the cost 5');
        self::assertSame(Readiness::Spent, self::find($after, 's1-s')?->readiness);
        self::assertSame(Readiness::Ready, self::find($after, 's1-r')?->readiness);
    }

    /**
     * Sandayu Oda with two friendly value-pairs: two rival Units to choose among three, the spent ones among them —
     * each choice offers them all, and the spent one chosen stays spent.
     */
    public function test_sandayu_oda_offers_every_rival_unit_for_each_value_pair(): void
    {
        $state = self::board('sandayu-oda-hanako-s-guardian', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent), self::unit('s1-t', Readiness::Spent)]);
        $state = $state->withSeat($state->seat(0)->withDice(ZoneKind::Gig, [
            new GigDie(0, DieShape::D6, 3), new GigDie(0, DieShape::D8, 3),
            new GigDie(0, DieShape::D10, 5), new GigDie(0, DieShape::D12, 5),
        ]));
        [$after, $asked] = self::play($state, 'play_unit:s0-h', ['choose_targets:s1-r,s1-s']);

        $offered = array_merge([], ...$asked);
        self::assertContains('choose_targets:s1-r,s1-s', $offered);
        self::assertContains('choose_targets:s1-s,s1-t', $offered, 'two spent ones may be chosen together');
        self::assertSame(Readiness::Spent, self::find($after, 's1-r')?->readiness);
        self::assertSame(Readiness::Spent, self::find($after, 's1-s')?->readiness);
    }

    /** FAQ A205: Padre's mode « Spend a rival Unit. » offers the spent rival Unit too. */
    public function test_padre_s_mode_offers_every_rival_unit(): void
    {
        $state = self::board('offduty-malfini', [self::unit('s1-r', Readiness::Ready),
            self::unit('s1-s', Readiness::Spent)]);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Legends, [
            new CardInstance('s0-x', 'padre-man-of-the-cross', 0, false, Readiness::Ready),
        ]));
        [$after, $asked] = self::play($state, 'call_legend:s0-x', ['o0', 'choose_targets:s1-s']);

        self::assertContains(['choose_targets:s1-r', 'choose_targets:s1-s'], $asked, 'both offered');
        self::assertSame(Readiness::Spent, self::find($after, 's1-s')?->readiness);
        self::assertSame(Readiness::Ready, self::find($after, 's1-r')?->readiness);
    }

    /**
     * `$card` as `s0-h` in seat 0's hand, eight ready Eddies, `$rival` on seat 1's field, seat 0's Main Phase.
     *
     * @param list<CardInstance> $rival
     */
    private static function board(string $card, array $rival): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::UNIT, $seat),
            range(1, 5),
        );
        $eddies = array_map(
            static fn (int $i): CardInstance => new CardInstance('s0-e' . $i, self::UNIT, 0, false, Readiness::Ready),
            range(1, 8),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Deck, $deck(0))->withCards(ZoneKind::Eddies, $eddies)
                ->withCards(ZoneKind::Hand, [new CardInstance('s0-h', $card, 0)]),
            (new SeatState(1))->withCards(ZoneKind::Field, $rival)->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main)
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));
    }

    /**
     * Plays `$first`, then every step until the Main Phase is open again, each request answered by the first of
     * `$answers` the offer holds — else by `baseline`.
     *
     * @param list<string> $answers
     *
     * @return array{GameState, list<list<string>>} the state at rest, and the actions each request offered
     */
    private static function play(GameState $state, string $first, array $answers): array
    {
        $referee = Referee::for($state, null, self::cards(), self::abilities());
        $state = $referee->answer($state, 0, $first)->state;
        $asked = [];
        for ($guard = 0; $guard < 40; ++$guard) {
            $state = $referee->settle($state)->state;
            if (null === $state->request || RequestKind::MainPhase === $state->request->kind) {
                break;
            }
            $offer = $referee->offer($state);
            if (null === $offer) {
                break;
            }
            $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
            $chosen = array_values(array_intersect($answers, $ids))[0]
                ?? CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            if (RequestKind::ChooseTargets === $state->request->kind) {
                $asked[] = $ids;
            }
            $state = $referee->answer($state, $state->request->seat, $chosen)->state;
        }

        return [$state, $asked];
    }

    private static function restrictions(): Restrictions
    {
        return Restrictions::of(self::cards()) ?? throw new \LogicException('The corpus reads the CardAst.');
    }

    private static function cards(): AbilityCharacteristics
    {
        return new AbilityCharacteristics(Corpus::tracked(), self::abilities());
    }

    private static function abilities(): Abilities
    {
        return KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    private static function unit(string $id, Readiness $readiness, string $card = self::UNIT): CardInstance
    {
        return new CardInstance($id, $card, 1, true, $readiness);
    }

    private static function find(GameState $state, string $id): ?CardInstance
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $id) {
                    return $card;
                }
            }
        }

        return null;
    }
}

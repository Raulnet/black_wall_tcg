<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\BlockRules;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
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
 * The persistent lines a gesture reads — cyberpunk E8/2.23.4, 10.22, on the CardAst of the corpus: a fight won by an
 * effect (Johnny Silverhand, 11.4.1.4), a block forbidden (MT0D12, FAQ A183), a Legend called for free (Panam Palmer,
 * FAQ A209), the first CYBERWARE Gear of each turn cheaper (Viktor Vektor, FAQ A280 to A282) and « your next Program »
 * (Alt Cunningham, FAQ A39 to A41). One test per line executed.
 */
final class GesturesTest extends TestCase
{
    private const string PLAIN = 'emergency-atlus';

    /** 11.4.1.4: « This Unit wins all fights against CORPO Units » — Johnny (8) beats Yorinobu (9), not a non-CORPO. */
    public function test_johnny_silverhand_wins_every_fight_against_a_corpo_unit(): void
    {
        $state = self::state([self::unit('s0-j', 'johnny-silverhand-never-stop-fighting')], [
            self::unit('s1-y', 'yorinobu-arasaka-steel-dragon'),
            self::unit('s1-r', 'rockn-rockerboy'),
        ]);
        $gestures = self::gestures();
        self::assertTrue($gestures->winsFight($state, 's0-j', 's1-y'));
        self::assertFalse($gestures->winsFight($state, 's0-j', 's1-r'), 'not a CORPO Unit');
        self::assertFalse($gestures->winsFight($state, 's1-y', 's0-j'), 'the line is Johnny\'s, never the Rival\'s');

        $fight = $state->withAttack(new Attack('s0-j', 's1-y', AttackStep::Fight));
        $settled = self::referee($fight)->settle($fight);
        self::assertContains('s1-y', self::ids($settled->state, 1, ZoneKind::Trash), '11.4.1.1.1: the CORPO loses');
        self::assertContains('s0-j', self::ids($settled->state, 0, ZoneKind::Field), 'Johnny won, in spite of 8 < 9');
    }

    /** FAQ A183: « If you have less ☆ than a Rival, this Unit can't be blocked » — read when the block is offered. */
    public function test_mt0d12_cannot_be_blocked_while_its_controller_has_less_street_cred(): void
    {
        $state = self::state(
            [self::unit('s0-m', 'mt0d12-flathead')],
            [self::unit('s1-b', 'corpo-security')],
        )->withAttack(new Attack('s0-m', 's1-gig', AttackStep::React));
        $behind = self::gigs(self::gigs($state, 0, 2), 1, 5);
        $ahead = self::gigs(self::gigs($state, 0, 5), 1, 2);
        $gestures = self::gestures();
        $rules = new BlockRules(new Persistents(self::abilities(), self::cards()), $gestures);
        $block = new LegalAction(ActionKind::Block, ['s1-b']);

        self::assertTrue($gestures->unblockable($behind, 's0-m'));
        self::assertSame('10.22', $rules->refusal($behind, 1, $block)?->rule, 'less ☆: it can\'t be blocked');
        self::assertFalse($gestures->unblockable($ahead, 's0-m'));
        self::assertNotSame('10.22', $rules->refusal($ahead, 1, $block)?->rule, 'more ☆: the block is the rules\'');
    }

    /** FAQ A209: « During your turn, you may Call a Legend for free » — 0 €$ in its turn, the printed 1 otherwise. */
    public function test_panam_palmer_calls_a_legend_for_free_during_her_controller_s_turn(): void
    {
        $state = self::state([self::unit('s0-p', 'panam-palmer-strength-through-family')], []);
        $gestures = self::gestures();

        self::assertSame(0, $gestures->callCost($state, 0, 1), 'her controller\'s turn');
        self::assertSame(1, $gestures->callCost($state, 1, 1), 'the Rival pays');
        $theirs = $state->withTurn(3, 1, Phase::Main);
        self::assertSame(1, $gestures->callCost($theirs, 0, 1), 'in the Rival\'s turn (a React call) she pays');
    }

    /**
     * FAQ A280 to A282: « Play your first CYBERWARE Gear each turn for -3 €$, to a minimum of 1 €$ » — mandatory, the
     * first one only, counted with Viktor in play or not (A121), never for a Gear of another kind.
     */
    public function test_viktor_vektor_lowers_the_first_cyberware_gear_of_each_turn(): void
    {
        $state = self::state([self::unit('s0-v', 'viktor-vektor-drop-your-illusions')], []);
        $gestures = self::gestures();

        self::assertSame(1, $gestures->playCost($state, 0, 'gorilla-arms', 4), '4 - 3');
        self::assertSame(1, $gestures->playCost($state, 0, 'mantis-blades', 1), 'to a minimum of 1 €$');
        self::assertSame(3, $gestures->playCost($state, 0, 'zetatech-berserk', 6));
        self::assertSame(2, $gestures->playCost($state, 0, 'riot-shield', 2), 'a WEAPON, not a CYBERWARE');
        self::assertSame(4, $gestures->playCost($state, 1, 'gorilla-arms', 4), 'the Rival\'s Gear');

        $played = $gestures->played($state, 0, 'kiroshi-optics');
        self::assertSame(4, $gestures->playCost($played, 0, 'gorilla-arms', 4), 'the first one was played');
        $other = $gestures->played($state, 0, 'riot-shield');
        self::assertSame(1, $gestures->playCost($other, 0, 'gorilla-arms', 4), 'a WEAPON does not count');
        $next = $played->withTurn(4, 0, Phase::Main);
        self::assertSame(
            1,
            $gestures->playCost($next->withEffects($next->effects->withOncePerTurn([])), 0, 'gorilla-arms', 4),
            'each turn: the marks cleared at its start',
        );
    }

    /**
     * FAQ A39 to A41: « {Spend} Your next Program this turn plays for -1 €$ for each friendly min Gig, to a minimum of
     * 1 €$ » — counted at resolution, stacked, spent by the next Program.
     */
    public function test_alt_cunningham_lowers_the_next_program_by_the_min_gigs_counted_at_resolution(): void
    {
        $state = self::state([], [])->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Legends, [
                new CardInstance('s0-a', 'alt-cunningham-soulkiller-architect', 0, true, Readiness::Ready),
            ])
            ->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D4, 1), new GigDie(0, DieShape::D6, 1)]);
        $state = $state->withSeat($zero);
        $referee = self::referee($state);
        $settled = $referee->settle($referee->answer($state, 0, 'activate:s0-a,l0')->state);
        $after = $settled->state;
        $gestures = self::gestures();

        self::assertSame([-2], array_map(static fn ($l): ?int => $l->amount, $after->effects->lasting), 'two min Gigs');
        self::assertSame(5, $gestures->playCost($after, 0, 'don-t-fear-the-reaper', 7));
        self::assertSame(1, $gestures->playCost($after, 0, 'detonate', 1), 'to a minimum of 1 €$');
        self::assertSame(3, $gestures->playCost($after, 0, 'gorilla-arms', 3), 'a Gear is no Program');
        self::assertSame(7, $gestures->playCost($after, 1, 'don-t-fear-the-reaper', 7), 'the Rival\'s Program');

        $twice = $after->withEffects($after->effects->withLasting([
            ...$after->effects->lasting,
            ...$after->effects->lasting,
        ]));
        self::assertSame(3, $gestures->playCost($twice, 0, 'don-t-fear-the-reaper', 7), 'A40: stacked');
        self::assertSame(1, $gestures->playCost($twice, 0, 'bonnie-and-clyde', 3), 'A40: a minimum of 1 together');
        $spent = $gestures->played($twice, 0, 'detonate');
        self::assertSame([], $spent->effects->lasting, 'the next Program spends them');
        self::assertSame(7, $gestures->playCost($spent, 0, 'don-t-fear-the-reaper', 7));
    }

    private static function gigs(GameState $state, int $seat, int $value): GameState
    {
        $gig = new GigDie($seat, DieShape::D20, $value);

        return $state->withSeat($state->seat($seat)->withDice(ZoneKind::Gig, [$gig]));
    }

    private static function gestures(): Gestures
    {
        $gestures = Gestures::of(self::cards());
        self::assertNotNull($gestures);

        return $gestures;
    }

    private static function referee(GameState $state): Referee
    {
        return Referee::for($state, null, self::cards(), self::abilities());
    }

    private static function cards(): AbilityCharacteristics
    {
        return new AbilityCharacteristics(Corpus::tracked(), self::abilities());
    }

    private static function abilities(): Abilities
    {
        return KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    private static function unit(string $id, string $card): CardInstance
    {
        return new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, Readiness::Ready);
    }

    /**
     * @param list<CardInstance> $zero
     * @param list<CardInstance> $one
     */
    private static function state(array $zero, array $one): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::PLAIN, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, $zero)->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, $one)->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }
}

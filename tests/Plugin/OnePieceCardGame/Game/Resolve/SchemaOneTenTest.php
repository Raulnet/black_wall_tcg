<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.28 — the engine reads the schema 1.10, on REAL cards and their REAL artefacts: an alternative of zones
 * as an origin and as a destination (`ZoneAlternatives`, `Destinations`), one of the branches (`OneOf`), a card of the
 * battle and the end of a battle (`BattleCards`, `EndOfBattleEvents`), the DON!! given to a card (`GivenDons`). The
 * two actors (`EachActor`) are `EachActorTest`'s.
 */
final class SchemaOneTenTest extends TestCase
{
    private const string BARTHOLOMEW = 'ST35-005'; // [On Play] Give … Then, play up to 1 … from your hand or trash.
    private const string RA_CHARACTER = 'EB05-041'; // a {Revolutionary Army} Character, 4000 power, no text
    private const string ULTI = 'OP04-043';         // [DON!! x1] [When Attacking] Return … to the owner's hand or …
    private const string COST_TWO = 'OP01-012';     // a Character, cost 2, no text
    private const string USOPP = 'P-136';           // [Activate: Main] … to your {Straw Hat Crew} type Leader or 1 …
    private const string SHC_LEADER = 'ST01-001';   // a {Straw Hat Crew} Leader
    private const string OTHER_LEADER = 'OP01-060'; // a Leader of other types
    private const string BENTHAM = 'ST08-013';      // [DON!! x1] At the end of a battle in which this Character …
    private const string BIG = 'OP01-092';          // a Character, 9000 power, no text
    private const string BENTHAM_OP04 = 'OP04-069'; // [On Your Opponent's Attack] DON!! −1: … attacking Leader …
    private const string LUFFY_P = 'P-159';         // [On K.O.] If you have any DON!! cards given to your Leader, …

    /**
     * `ZoneRef.any` as an origin — « play up to 1 … from your hand or trash »: ONE selection over the cards of both
     * zones (the FAQ, `qa_st-13`); the card chosen in the trash is played from the trash.
     */
    public function test_an_origin_of_two_zones_is_one_selection(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $played] = ResolveGames::inHand($game, 0, self::BARTHOLOMEW);
        $game = self::secondInHand($game, self::RA_CHARACTER);
        $inHand = $game->state->seat(0)->zone(ZoneKind::Hand)->cards[1]->id;
        [$game, $inTrash] = self::inTrash($game, 0, self::RA_CHARACTER);

        $asked = self::untilOffered(ResolveGames::play($game, $played), $inHand);
        $offered = ResolveGames::ids($asked);
        self::assertContains('choose_target:' . $inHand, $offered);
        self::assertContains('choose_target:' . $inTrash, $offered);

        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $inTrash));
        self::assertContains($inTrash, $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertNotContains($inTrash, $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertContains($inHand, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * `ZoneRef.any` as a destination — « Return up to 1 Character … to the owner's hand or the bottom of their deck »:
     * the card designated, the attacker's player chooses the branch (the FAQ, `qa_op04`); the bottom of its OWNER's
     * deck.
     */
    public function test_a_destination_of_two_zones_is_chosen_by_the_effects_player(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $attacker);
        [$game, $ulti] = self::put($game, $attacker, self::ULTI);
        $game = BattleGames::donGivenTo($game, $attacker, $ulti, 1);
        [$game, $small] = self::put($game, 1 - $attacker, self::COST_TWO, 'rested');

        $declared = PlayGames::answer($game, 'declare_attack:' . $ulti);
        $aimed = BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:'
            . sprintf('s%d-c00', 1 - $attacker)));
        self::assertContains('choose_target:' . $small, ResolveGames::ids($aimed));
        $where = ResolveGames::answer($aimed, 'choose_target:' . $small);

        $pending = $where->state->pending;
        self::assertSame([RequestKind::Choice, $attacker], [$pending?->kind, $pending?->seat]);
        self::assertSame(['choose_option=0', 'choose_option=1'], ResolveGames::ids($where));
        $done = ResolveGames::answer($where, 'choose_option=1');

        $deck = $done->state->seat(1 - $attacker)->zone(ZoneKind::Deck)->ids();
        self::assertSame($small, $deck[count($deck) - 1]);
        self::assertNotContains($small, $done->state->seat(1 - $attacker)->zone(ZoneKind::Character)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * `Selector.oneOf` — « … to your {Straw Hat Crew} type Leader or 1 of your Characters »: one card among the
     * branches; the Leader offered only when it holds its filter, never an opponent's card.
     */
    public function test_one_of_the_branches_is_one_card_among_them(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $usopp] = FieldGames::place($game, 0, self::USOPP);
        FieldGames::place($game, 1, self::COST_TWO);
        $alone = self::donChosen(self::leader($game, self::OTHER_LEADER), $usopp);
        self::assertSame($usopp, self::holderOf($alone), 'a Leader without the type is no branch: one recipient');

        $asked = self::donChosen(self::leader($game, self::SHC_LEADER), $usopp);
        $offered = array_values(array_filter(ResolveGames::ids($asked), static fn (string $id): bool => str_starts_with(
            $id,
            'choose_target:',
        )));
        self::assertSame(['choose_target:s0-c00', 'choose_target:' . $usopp], $offered);
        $done = ResolveGames::answer($asked, 'choose_target:s0-c00');
        self::assertSame('s0-c00', self::holderOf($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The card a DON!! of seat 0 was given to by the effect: the only DON!! given. */
    private static function holderOf(LiveGame $game): ?string
    {
        foreach ($game->state->seat(0)->dons as $don) {
            if (null !== $don->holder) {
                return $don->holder;
            }
        }

        return null;
    }

    private static function leader(LiveGame $game, string $number): LiveGame
    {
        return PlayGames::arranged($game, 0, static function (array $data) use ($number): array {
            $data['zones']['leader'][0]['card'] = $number;

            return $data;
        });
    }

    /**
     * `Selector.battle` and the window `at_end_of_battle` — « At the end of a battle in which this Character battles
     * your opponent's Character, you may K.O. the opponent's Character you battled with. If you do, K.O. this
     * Character. »: the battle lost, both are K.O.'d at its end.
     */
    public function test_the_card_battled_is_named_at_the_end_of_the_battle(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $attacker);
        [$game, $bentham] = self::put($game, $attacker, self::BENTHAM);
        $game = BattleGames::donGivenTo($game, $attacker, $bentham, 1);
        [$game, $big] = self::put($game, 1 - $attacker, self::BIG, 'rested');

        $ended = BattleGames::attack($game, $bentham, $big);
        self::assertSame([RequestKind::Choice, $attacker], [$ended->state->pending?->kind,
            $ended->state->pending?->seat], 'its « you may », asked at the end of the battle');
        self::assertNotNull($ended->state->battle, 'the battle kept while its end resolves');
        $done = PlayGames::effectAnswers(ResolveGames::answer($ended, 'apply_effect'));

        self::assertContains($big, $done->state->seat(1 - $attacker)->zone(ZoneKind::Trash)->ids());
        self::assertContains($bentham, $done->state->seat($attacker)->zone(ZoneKind::Trash)->ids());
        self::assertNull($done->state->battle);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * `Selector.battle` `attacking_card` — « This Character's base power becomes the same as the power of your
     * opponent's attacking Leader or Character during this turn »: the attacker's power, copied.
     */
    public function test_the_attacking_card_gives_its_power(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = FieldGames::allDon($game, 1 - $attacker);
        [$game, $bentham] = self::put($game, 1 - $attacker, self::BENTHAM_OP04);
        $leader = sprintf('s%d-c00', $attacker);
        $power = FieldGames::readers()->filters->characteristic(
            $game->state,
            $attacker,
            $game->state->seat($attacker)->cardsById()[$leader],
            'power',
        );

        $declared = PlayGames::answer($game, 'declare_attack:' . $leader);
        $aimed = BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:'
            . sprintf('s%d-c00', 1 - $attacker)));
        $done = PlayGames::effectAnswers($aimed);

        $card = $done->state->seat(1 - $attacker)->cardsById()[$bentham];
        self::assertSame($power, FieldGames::readers()->filters->characteristic(
            $done->state,
            1 - $attacker,
            $card,
            'power',
        ));
        self::assertSame([], GameStateInvariants::violations($done->state));
    }

    /** `Selector.givenTo` — « If you have any DON!! cards given to your Leader »: the DON!! of the Leader only. */
    public function test_the_don_given_to_the_leader_only_are_counted(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $other] = FieldGames::place($game, 0, self::COST_TWO);
        $condition = (new ArtefactFiles())->effects(self::LUFFY_P)[0]->instructions()[0]->node('condition');
        self::assertNotNull($condition);
        $conditions = FieldGames::readers()->conditions;

        [$toOther] = FieldGames::give($game, 0, $other);
        self::assertFalse($conditions->holds($toOther->state, 0, $condition, 's0-c00'));
        [$toLeader] = FieldGames::give($game, 0, 's0-c00');
        self::assertTrue($conditions->holds($toLeader->state, 0, $condition, 's0-c00'));
    }

    /** The cards of the five fields read in full, without a game — or their next gap, named. */
    public function test_the_cards_of_the_schema_are_read(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['EB01-033', 'OP06-060', 'OP14-091', 'OP16-102', 'OP17-085', 'OP17-092', self::BARTHOLOMEW,
            self::ULTI, self::USOPP, 'ST01-001', 'OP04-047', self::BENTHAM, self::BENTHAM_OP04, self::LUFFY_P,
            'OP14-054'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** Usopp's effect activated, its cost paid, the rested DON!! chosen: the recipient asked, or given at once. */
    private static function donChosen(LiveGame $game, string $usopp): LiveGame
    {
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['don'][0] = ['id' => $data['don'][0]['id'], 'state' => 'rested'];

            return $data;
        });
        $asked = ResolveGames::answer($game, 'activate_effect:' . $usopp . '=0');
        for ($answers = 0; $answers < 4 && null === self::holderOf($asked); ++$answers) {
            if (in_array('choose_target:' . $usopp, ResolveGames::ids($asked), true)) {
                return $asked;
            }
            $ids = array_values(array_diff(ResolveGames::ids($asked), ['choose_nothing'])); // a DON!! is given
            $asked = ResolveGames::answer($asked, $ids[0]);
        }

        return $asked;
    }

    /** The questions before the `play` answered by « nothing » (the DON!! to give), until `$card` is offered. */
    private static function untilOffered(LiveGame $game, string $card): LiveGame
    {
        for ($asked = 0; $asked < 4 && !in_array('choose_target:' . $card, ResolveGames::ids($game), true); ++$asked) {
            $game = ResolveGames::answer($game, 'choose_nothing');
        }

        return $game;
    }

    /** The second card of `$seat` 0's hand becomes `$number`. */
    private static function secondInHand(LiveGame $game, string $number): LiveGame
    {
        return PlayGames::arranged($game, 0, static function (array $data) use ($number): array {
            $data['zones']['hand'][1]['card'] = $number;

            return $data;
        });
    }

    /**
     * The first card of `$seat`'s deck as `$number`, on top of its trash.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function inTrash(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_shift($data['zones']['deck']);
            $card['card'] = $number;
            array_unshift($data['zones']['trash'], $card);

            return $data;
        });

        return [$game, $id];
    }

    /**
     * The first card of `$seat`'s deck as `$number`, in its Character area, arrived before this turn.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(LiveGame $game, int $seat, string $number, string $state = 'active'): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $state): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 0,
                'state' => $state];

            return $data;
        });

        return [$game, $id];
    }
}

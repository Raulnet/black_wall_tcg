<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\CounterValues;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.11 — what the schema 1.7 makes the engine read, on REAL cards of the lists: a value FIXED (4.9.2.1,
 * 2.10.3), resolved or permanent; the filter `multicolored` (2.3.6); « no other [King] » in a counted selector.
 */
final class FixedValueTest extends TestCase
{
    /**
     * OP16-058 « [Main] If you have 10 DON!! cards on your field, all of your [Prisoner of Impel Down] cards' base
     * power becomes 7000 during this turn. » — 10 DON!! on the field: OP16-042 Prisoner of Impel Down (6000) has a base
     * power of 7000; the base is FIXED, then what is added counts on it (a DON!! given: 8000, 6.5.5.2); the Leader,
     * another name, is not concerned. The effect expires at the end of the turn (6.6.1.2). OP16-042's own permanent,
     * which the AST does not read, would make `Interference` skip every effect of the field: it is left out.
     */
    public function test_a_base_power_fixed_by_a_resolved_effect(): void
    {
        [$game, $prisoner] = self::prisoner(10);
        [$game, $event] = ResolveGames::inHand($game, 0, 'OP16-058');

        $done = ResolveGames::play($game, $event, self::referee());

        self::assertSame(7000, self::power($done, 0, $prisoner));
        self::assertSame(5000, self::power($done, 0, 's0-c00'), 'the Leader is not named so');
        [$given] = FieldGames::give($done, 0, $prisoner);
        self::assertSame(8000, self::power($given, 0, $prisoner), 'the base, then +1000 for the DON!! given');
        $readers = FieldGames::readers();
        $card = self::card($done, 0, $prisoner);
        self::assertSame(7000, $readers->power->base($done->state, $card), 'a `base_power` filter reads 7000 (4.9.2)');

        $next = ResolveGames::answer($done, 'end_main_phase', self::referee());
        self::assertSame(6000, self::power($next, 0, $prisoner), 'this turn only (6.6.1.2)');
    }

    /**
     * The same with 9 DON!! on the field: the head « si » is false — the Event is offered, said idle (ADR 0309); played,
     * its card cost is paid and nothing is fixed.
     */
    public function test_nine_don_fix_nothing(): void
    {
        [$game, $prisoner] = self::prisoner(9);
        [$game, $event] = ResolveGames::inHand($game, 0, 'OP16-058');

        self::assertContains('play_card:' . $event, ResolveGames::idle($game, self::referee()));
        $done = ResolveGames::play($game, $event, self::referee());
        self::assertSame($event, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0], 'played for nothing');
        self::assertSame(6000, self::power($done, 0, $prisoner));
        self::assertSame([], $done->state->effects->effects);
    }

    /**
     * OP17-112 « [Your Turn] The base power of all of your Characters with a [Trigger] and 4000 base power becomes
     * 8000. » — a permanent: OP17-109 (a [Trigger], 4000) is at 8000 during its player's turn; EB04-018 (4000, no
     * [Trigger]) is not; during the opponent's turn, none is ([Your Turn], 10.2.11.1). The filters read what the card
     * PRINTS (4.9.2), so the base it fixes never takes the card out of its own target.
     */
    public function test_a_base_power_fixed_by_a_permanent_on_a_filtered_group(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game] = FieldGames::place($game, 0, 'OP17-112');
        [$game, $trigger] = FieldGames::place($game, 0, 'OP17-109');
        [$game, $plain] = FieldGames::place($game, 0, 'EB04-018');

        self::assertSame(8000, self::power($game, 0, $trigger));
        self::assertSame(4000, self::power($game, 0, $plain), 'no [Trigger] printed');
        $theirs = ResolveGames::answer($game, 'end_main_phase');
        self::assertSame(4000, self::power($theirs, 0, $trigger), 'not during the opponent\'s turn');
    }

    /**
     * OP16-118 « The counter of all of your Character cards with 8000 power in your hand becomes +2000. » — on the
     * field of seat 1: OP17-093 (8000, no Counter printed) in its hand has a Counter of 2000; OP16-026 (4000, a
     * Counter of 1000 printed) keeps its own. Off the field, nothing becomes.
     */
    public function test_a_counter_that_becomes_a_value_in_the_hand(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $eight] = ResolveGames::inHand($game, 1, 'OP17-093');
        $four = $game->state->seat(1)->zone(ZoneKind::Hand)->cards[1]->id;
        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            $data['zones']['hand'][1]['card'] = 'OP16-026';

            return $data;
        });
        $values = new CounterValues(SetupGames::corpus(), new ArtefactFiles());
        $before = self::inZone($game->state->seat(1)->zone(ZoneKind::Hand)->cards, $eight);
        self::assertNull($values->value($game->state, 1, $before), 'OP16-118 is not in play');

        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            $card = array_pop($data['zones']['hand']); // the last card of the hand: the two above stay in it
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => 'OP16-118', 'arrived' => 1,
                'state' => 'active'];

            return $data;
        });
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->cards;
        $eightCard = self::inZone($hand, $eight);
        self::assertSame(2000, $values->value($game->state, 1, $eightCard));
        self::assertSame(1000, $values->value($game->state, 1, self::inZone($hand, $four)), 'not 8000 power');
    }

    /**
     * OP14-108 « [On Play] If your Leader is multicolored and your opponent has 3 or less Life cards, K.O. up to 1 of
     * your opponent's Characters with 7000 base power or less. » — the two bounds: EB05-010 (green and yellow, two
     * colours) is multicolored, OP17-058 (purple) is not.
     */
    public function test_multicolored_holds_on_two_colours_and_not_on_one(): void
    {
        $bounds = [[ResolveGames::ROBIN, ResolveGames::KAIDO, true], [ResolveGames::KAIDO, ResolveGames::ROBIN, false]];
        foreach ($bounds as [$mine, $theirs, $multicolored]) {
            $game = ResolveGames::atTurnFive($mine, $theirs);
            [$game, $target] = FieldGames::place($game, 1, 'EB04-018', 'active');
            $game = ResolveGames::keep($game, 1, 'life', 3);
            [$game, $rayleigh] = ResolveGames::inHand($game, 0, 'OP14-108');
            $game = FieldGames::allDon($game, 0);

            $done = ResolveGames::play($game, $rayleigh);
            if ($multicolored) {
                self::assertContains('choose_target:' . $target, ResolveGames::ids($done), $mine);
                $done = ResolveGames::answer($done, 'choose_target:' . $target);
                self::assertContains($target, $done->state->seat(1)->zone(ZoneKind::Trash)->ids());
            } else {
                self::assertContains($target, $done->state->seat(1)->zone(ZoneKind::Character)->ids(), $mine);
            }
            self::assertSame('executed', $done->state->resolution->outcomes[0]->status ?? 'executed');
        }
    }

    /**
     * EB04-031 King « [Activate: Main] [Once Per Turn] If your Leader has the {Animal Kingdom Pirates} type and you
     * have no other [King] Characters, add up to 1 DON!! card … » — « other » is other than THIS card (8.4.4.3): with
     * King alone the condition holds, a second King makes it fail. (The effect itself stays unoffered for the scope of its
     * « if », 4.10.2 — a question for Raulnet.)
     */
    public function test_no_other_king_counts_the_other_kings_only(): void
    {
        $condition = (new ArtefactFiles())->effects('EB04-031')[1]->instructions()[0]->node('condition');
        self::assertNotNull($condition);
        $conditions = FieldGames::readers()->conditions;
        self::assertNull($conditions->gap($condition), 'read, with the card of the effect');
        foreach ([1 => true, 2 => false] as $kings => $holds) {
            $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
            [$game, $king] = FieldGames::place($game, 0, 'EB04-031');
            if (2 === $kings) {
                [$game] = FieldGames::place($game, 0, 'EB04-031');
            }

            $held = $conditions->holds($game->state, 0, $condition, $king);
            self::assertSame($holds, $held, sprintf('%d King', $kings));
        }
    }

    private static function referee(): Referee
    {
        return DraftRules::referee(SetupGames::corpus(), new WithoutEffectTexts('OP16-042', 't0'));
    }

    /** @return array{0: LiveGame, 1: string} seat 0 at turn 5, OP16-042 on its field, `$don` DON!! on its field */
    private static function prisoner(int $don): array
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0);
        [$game, $prisoner] = FieldGames::place($game, 0, 'OP16-042');
        $game = PlayGames::arranged($game, 0, static function (array $data) use ($don): array {
            foreach (array_keys($data['don']) as $index) {
                if ($index >= $don) {
                    $data['don'][$index] = ['id' => $data['don'][$index]['id'], 'state' => 'deck'];
                }
            }

            return $data;
        });

        return [$game, $prisoner];
    }

    private static function power(LiveGame $game, int $seat, string $id): ?int
    {
        return FieldGames::readers()->power->of($game->state, $seat, self::card($game, $seat, $id));
    }

    private static function card(LiveGame $game, int $seat, string $id): CardInstance
    {
        return $game->state->seat($seat)->cardsById()[$id] ?? self::fail('No card ' . $id);
    }

    /** @param list<CardInstance> $cards */
    private static function inZone(array $cards, string $id): CardInstance
    {
        foreach ($cards as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }
        self::fail('No card ' . $id);
    }
}

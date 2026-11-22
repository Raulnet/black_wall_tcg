<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackBans;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackRights;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterEvents;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterValues;
use App\Plugin\OnePieceCardGame\Game\Battle\DefenderChoices;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\Assert;

/**
 * A test builder for battles: a real game brought to a turn, boards arranged from it through its JSON form, and a seat
 * policy OF THE TEST that attacks whenever it can — every DON!! on its Leader, the Leader on the opposing Leader. A
 * policy of a test, never the engine's (ADR 0065): the engine only offers.
 */
final class BattleGames
{
    /** A game set up (first player, both hands kept), then ended Main phases up to the Main phase of turn `$turn`. */
    /** `AttackRights` on the tracked corpus, as `DraftRules` builds it. */
    public static function rights(): AttackRights
    {
        $texts = new ArtefactFiles();

        $bans = new AttackBans($texts, Readers::of(SetupGames::corpus(), $texts)->filters);

        return new AttackRights(self::keywords(), $bans);
    }

    /** `DefenderChoices` on the tracked corpus and the artefacts, as `DraftRules` builds it. */
    public static function choices(): DefenderChoices
    {
        $texts = new ArtefactFiles();
        $cards = SetupGames::corpus();
        $plan = new CostPlan($cards);
        $check = new EffectCheck($conditions = new Conditions($cards), new EffectActivation($texts));
        $interference = new Interference($texts, new KoGuards($texts));
        $activated = new ActivatedEffects($texts, $check, $interference, $plan, new HeadCondition($conditions));
        $events = new CounterEvents($texts, $cards, new CurrentCost($cards), $activated, $plan);

        return new DefenderChoices(self::keywords(), $texts, new CounterValues($cards), $events);
    }

    public static function keywords(): CurrentKeywords
    {
        return new CurrentKeywords(new ArtefactFiles());
    }

    public static function atTurn(int $seed, string $list0, string $list1, int $turn): LiveGame
    {
        return TurnGames::turns(TurnGames::setUp($seed, $list0, $list1), $turn - 1);
    }

    public static function active(LiveGame $game): int
    {
        $seat = $game->state->activeSeat;
        Assert::assertNotNull($seat);

        return $seat;
    }

    /**
     * Characters of `$seat`'s deck placed in its Character area, the LOWEST printed power first (the highest when
     * `$strongest`), one per spec.
     *
     * @param list<array{0: string, 1: int}> $specs one [orientation, turn of arrival] per Character
     *
     * @return array{0: LiveGame, 1: list<string>} the game and the ids placed, in spec order
     */
    public static function characters(LiveGame $game, int $seat, array $specs, bool $strongest = false): array
    {
        $deck = array_values(array_filter(
            $game->state->seat($seat)->zone(ZoneKind::Deck)->cards,
            static fn ($card): bool => OnePieceCardCategory::Character
                === SetupGames::corpus()->card($card->cardNumber)->category,
        ));
        usort($deck, static fn ($a, $b): int => [self::printed($a->cardNumber), $a->id]
            <=> [self::printed($b->cardNumber), $b->id]);
        if ($strongest) {
            $deck = array_reverse($deck);
        }
        $chosen = array_map(static fn ($card): string => $card->id, array_slice($deck, 0, count($specs)));
        Assert::assertCount(count($specs), $chosen, 'enough Characters in the deck');

        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($chosen, $specs): array {
            foreach ($chosen as $index => $id) {
                $position = array_search($id, array_column($data['zones']['deck'], 'id'), true);
                $card = $data['zones']['deck'][$position];
                array_splice($data['zones']['deck'], (int) $position, 1);
                $data['zones']['character'][] = ['id' => $card['id'], 'card' => $card['card'],
                    'arrived' => $specs[$index][1], 'state' => $specs[$index][0]];
            }

            return $data;
        });

        return [$game, $chosen];
    }

    /**
     * `$seat`'s hand moved to the bottom of its deck, through the JSON form: a hand with no Character and no Event has
     * nothing to counter with (fiche 3.5), so a battle against this seat asks no `counter` — for the tests written
     * before the Counter step, whose battles go from the block to the damage.
     */
    public static function withoutCounters(LiveGame $game, int $seat): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data): array {
            $data['zones']['deck'] = [...$data['zones']['deck'], ...$data['zones']['hand']];
            $data['zones']['hand'] = [];

            return $data;
        });
    }

    /** `$count` DON!! of `$seat`'s DON!! deck given to `$holder`, through the JSON form. */
    public static function donGivenTo(LiveGame $game, int $seat, string $holder, int $count): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($holder, $count): array {
            foreach ($data['don'] as $index => $don) {
                if ($count > 0 && DonState::Deck->value === $don['state']) {
                    $data['don'][$index] = ['id' => $don['id'], 'state' => 'given', 'holder' => $holder];
                    --$count;
                }
            }

            return $data;
        });
    }

    /** The attack declared with `$attacker`, then aimed at `$target`: two answers. */
    public static function attack(LiveGame $game, string $attacker, string $target): LiveGame
    {
        $declared = PlayGames::answer($game, 'declare_attack:' . $attacker);
        Assert::assertSame(RequestKind::AttackTarget, PlayGames::kind($declared));

        return self::declined(PlayGames::answer($declared, 'attack_target:' . $target));
    }

    /**
     * The attacked seat's answers of the test policy (fiches 3.3, 3.5): it never blocks (`no_block`), never counters
     * (`no_counter`) and adds every Life card taken to its hand (`add_to_hand`) — so that the battle ends as it did
     * before the keywords were written. A Leader's action asked when the attack is aimed (Kaido's `DON!! −1`, ADR
     * 0251) is declined first (`leaderActionDeclined()`).
     */
    public static function declined(LiveGame $game): LiveGame
    {
        $game = self::leaderActionDeclined($game);
        while (null === $game->state->outcome
            && in_array(PlayGames::kind($game), [RequestKind::Block, RequestKind::Counter, RequestKind::Trigger], true)
        ) {
            $refusal = array_values(array_filter(
                PlayGames::ids($game),
                static fn (string $id): bool => in_array($id, ['no_block', 'no_counter'], true)
                    || str_starts_with($id, 'add_to_hand:'),
            ));
            $game = PlayGames::answer($game, $refusal[0]);
        }

        return $game;
    }

    /**
     * The test policy before the Block step (7.1.1.3): a Leader's effect that asks its player whether to do its action
     * — Kaido's « [When Attacking]/[On Your Opponent's Attack] [Once Per Turn] DON!! −1 », ADR 0251 — is declined
     * (`decline_effect`), so that the battle goes on as the test wrote it. Nothing else is answered.
     */
    public static function leaderActionDeclined(LiveGame $game, ?Referee $referee = null): LiveGame
    {
        while (null === $game->state->outcome && null !== $game->state->pending
            && RequestKind::Choice === $game->state->pending->kind
            && str_ends_with($game->state->pending->about[0] ?? '', '-c00')
        ) {
            $game = ResolveGames::answer($game, 'decline_effect', $referee);
        }

        return $game;
    }

    /**
     * One Main phase of the test policy: every active DON!! to the Leader, the Leader attacks the Leader, the end —
     * unless the attack ended the game (9.2.1.1).
     */
    public static function aggressiveTurn(LiveGame $game): LiveGame
    {
        $seat = self::active($game);
        $leader = sprintf('s%d-c00', $seat);
        $gifts = array_values(array_filter(
            PlayGames::of($game, ActionKind::GiveDon),
            static fn (string $id): bool => str_starts_with($id, 'give_don:' . $leader . '='),
        ));
        if ([] !== $gifts) {
            usort($gifts, static fn (string $a, string $b): int => self::given($a) <=> self::given($b));
            $game = PlayGames::answer($game, (string) end($gifts));
        }
        if (in_array('declare_attack:' . $leader, PlayGames::ids($game), true)) {
            $game = self::attack($game, $leader, sprintf('s%d-c00', 1 - $seat));
        }

        return null === $game->state->outcome ? PlayGames::answer($game, 'end_main_phase') : $game;
    }

    public static function lifeOf(GameState $state, int $seat): int
    {
        return $state->seat($seat)->zone(ZoneKind::Life)->count();
    }

    private static function given(string $actionId): int
    {
        return (int) explode('=', $actionId)[1];
    }

    private static function printed(string $number): int
    {
        return SetupGames::corpus()->card($number)->power ?? PHP_INT_MAX;
    }
}

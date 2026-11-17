<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackRights;
use App\Plugin\OnePieceCardGame\Game\Battle\DefenderChoices;
use App\Plugin\OnePieceCardGame\Game\Battle\PrintedPower;
use App\Plugin\OnePieceCardGame\Game\Battle\UnknownPowers;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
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
        return new AttackRights(self::unknown(), self::keywords());
    }

    /** `DefenderChoices` on the tracked corpus and the artefacts, as `DraftRules` builds it. */
    public static function choices(): DefenderChoices
    {
        return new DefenderChoices(self::keywords(), self::unknown(), new ArtefactFiles());
    }

    public static function keywords(): CurrentKeywords
    {
        return new CurrentKeywords(new ArtefactFiles());
    }

    private static function unknown(): UnknownPowers
    {
        return new UnknownPowers(new PrintedPower(SetupGames::corpus()));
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
     * The attacked seat's answers of the test policy (fiche 3.3): it never blocks (`no_block`) and adds every Life card
     * taken to its hand (`add_to_hand`) — so that the battle ends as it did before the keywords were written.
     */
    public static function declined(LiveGame $game): LiveGame
    {
        while (null === $game->state->outcome
            && in_array(PlayGames::kind($game), [RequestKind::Block, RequestKind::Trigger], true)) {
            $refusal = array_values(array_filter(
                PlayGames::ids($game),
                static fn (string $id): bool => 'no_block' === $id || str_starts_with($id, 'add_to_hand:'),
            ));
            $game = PlayGames::answer($game, $refusal[0]);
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

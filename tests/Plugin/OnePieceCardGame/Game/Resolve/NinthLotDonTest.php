<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 1 — the recipient of a `give_don` that prints no owner is a card of the player of the effect
 * (`GiveDonByEffect#sans-proprietaire`, ADR 0359), on the REAL card that asked the question.
 */
final class NinthLotDonTest extends TestCase
{
    private const string MARCO = 'OP13-044'; // [When Attacking] Give … to your Leader … or 1 Character with a type …

    /** « … or 1 Character with a type including "Whitebeard Pirates" »: one of yours, never the opponent's. */
    public function test_a_recipient_without_owner_is_one_of_yours(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $attacker);
        [$game, $marco] = self::put($game, $attacker, self::MARCO);
        [$game, $second] = self::put($game, $attacker, self::MARCO);
        [$game, $theirs] = self::put($game, 1 - $attacker, self::MARCO);
        $game = PlayGames::arranged($game, $attacker, static function (array $data): array {
            $data['don'][0] = ['id' => $data['don'][0]['id'], 'state' => 'rested'];

            return $data;
        });

        $declared = PlayGames::answer($game, 'declare_attack:' . $marco);
        $asked = PlayGames::answer($declared, 'attack_target:' . sprintf('s%d-c00', 1 - $attacker));
        for ($answers = 0; $answers < 4 && !in_array('choose_target:' . $second, ResolveGames::ids($asked), true);
            ++$answers) {
            $ids = array_values(array_diff(ResolveGames::ids($asked), ['choose_nothing']));
            $asked = ResolveGames::answer($asked, $ids[0]);
        }
        $offered = ResolveGames::ids($asked);
        self::assertContains('choose_target:' . $marco, $offered);
        self::assertContains('choose_target:' . $second, $offered);
        self::assertNotContains('choose_target:' . $theirs, $offered);

        $done = ResolveGames::answer($asked, 'choose_target:' . $second);
        $holders = array_filter(array_map(
            static fn ($don): ?string => $don->holder,
            $done->state->seat($attacker)->dons,
        ));
        self::assertSame([$second], array_values($holders));
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    public function test_the_card_is_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        self::assertSame([], $coverage->card(self::MARCO)->remainders);
    }

    /**
     * The first card of `$seat`'s deck as `$number`, in its Character area, arrived before this turn.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 0,
                'state' => 'active'];

            return $data;
        });

        return [$game, $id];
    }
}

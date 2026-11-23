<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 5 — « When this Character's attack deals damage to your opponent's Life »
 * (`Resolve/DamageEvents`): opened at the damage, resolved BEFORE the [Trigger] of the Life card taken (the FAQ,
 * `qa_op03`), on the REAL cards OP03-041 and OP03-043.
 */
final class NinthLotDamageTest extends TestCase
{
    private const string USOPP = 'OP03-041';  // [DON!! x1] When this Character's attack deals damage …: trash 7 …
    private const string GAIMON = 'OP03-043'; // When you deal damage to your opponent's Life, you may trash 3 …
    private const string SHOCK = 'OP12-113';  // a card with a [Trigger]
    private const string SCHEMA = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Schema/'
        . 'GameState.schema.json';

    public function test_the_effect_resolves_before_the_trigger_of_the_life_card(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = BattleGames::withoutCounters($game, $defender);
        [$game, $usopp] = self::put($game, $attacker, self::USOPP);
        $game = BattleGames::donGivenTo($game, $attacker, $usopp, 1);
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            $data['zones']['life'][0]['card'] = self::SHOCK;

            return $data;
        });
        $life = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];
        $deck = $game->state->seat($attacker)->zone(ZoneKind::Deck)->count();

        $asked = BattleGames::attack($game, $usopp, sprintf('s%d-c00', $defender));
        self::assertSame([RequestKind::Choice, $attacker], [$asked->state->pending?->kind,
            $asked->state->pending?->seat], 'its « you may », before the [Trigger]');
        self::assertSame($life, $asked->state->battle?->checked, 'the Life card checked waits on the battle');
        self::assertContractHolds($asked);
        $trigger = ResolveGames::answer($asked, 'apply_effect');
        self::assertSame($deck - 7, $trigger->state->seat($attacker)->zone(ZoneKind::Deck)->count());
        self::assertSame([RequestKind::Trigger, $defender], [$trigger->state->pending?->kind,
            $trigger->state->pending?->seat], 'then the [Trigger] of the Life card checked');
        self::assertSame([$life], $trigger->state->pending?->about);

        $done = BattleGames::declined($trigger);
        self::assertContains($life, $done->state->seat($defender)->zone(ZoneKind::Hand)->ids());
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    /** « When you deal damage »: any attack of the player's; no Life card with a [Trigger], nothing waits. */
    public function test_any_attack_of_the_player_opens_it(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $attacker);
        [$game, $gaimon] = self::put($game, $attacker, self::GAIMON);

        $asked = BattleGames::attack($game, sprintf('s%d-c00', $attacker), sprintf('s%d-c00', 1 - $attacker));
        self::assertSame([RequestKind::Choice, $attacker], [$asked->state->pending?->kind,
            $asked->state->pending?->seat]);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'apply_effect'));
        self::assertContains($gaimon, $done->state->seat($attacker)->zone(ZoneKind::Trash)->ids(), 'If you do, …');
    }

    /** `battle.checked` is in the state contract 1.0 (ADR 0366): the schema holds it, the read rewrites it whole. */
    private static function assertContractHolds(LiveGame $game): void
    {
        $stored = (array) json_decode(SetupGames::bytes($game->state), true, flags: JSON_THROW_ON_ERROR);
        $schema = (array) json_decode((string) file_get_contents(self::SCHEMA), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([], JsonSchemaSubset::validate($stored, $schema));
        $read = GameStateVersion::read(GameStateVersion::CURRENT, $stored);
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($read));
    }

    public function test_the_cards_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::USOPP, self::GAIMON, 'OP03-047', 'OP03-051'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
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

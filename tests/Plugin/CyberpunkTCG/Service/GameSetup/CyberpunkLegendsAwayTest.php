<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredTops;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkLegendsAway;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * A Legend out of its Legends area and {Go Solo} (cyberpunk E9/5.38, kit B13): the badge « GO SOLO · PEUT ATTAQUER »
 * and what the place of a Legend in the Legends area says of where it is, read at the points `go-solo` and
 * `defeat-choice` of `cyberpunk-effects` — Rogue Amendiares played by {Go Solo} (tour 7), then defeated by Live with the
 * Aftermath and removed from the game (tour 8). The answers are the referee's, from the recorded points: nothing random
 * is drawn on the way.
 */
final class CyberpunkLegendsAwayTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../../../tests/js/e2e/fixtures/';

    private const string ROGUE = 's0-l3';

    private CyberpunkCards $cards;

    private Referee $referee;

    /** The referee of the declared game: its draws are its declaration's, from its origin (as `BoardPoints`). */
    protected function setUp(): void
    {
        $this->cards = new CyberpunkCards();
        $declaration = Declaration::fromArray((array) self::file()->data['declaration']);
        $origin = Setups::origin('relic_smasher.txt', 'rare_totem_s_yyr.txt', null);
        $draws = new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $origin));
        $this->referee = Referee::for($origin, $draws, $this->cards->reader(), $this->cards->abilities());
    }

    /** Before {Go Solo}: Rogue face up in its Legends area — no badge, nothing away. */
    public function test_a_legend_still_in_its_legends_area_is_not_away(): void
    {
        $seat = $this->board(self::state('go-solo'))['seats'][0];

        self::assertSame([], $seat['legendsAway']);
        foreach ($seat['bodies'] as $body) {
            self::assertNull($body['goSolo'], $body['id']);
        }
    }

    /** {Go Solo} answered: on the field, ready with Lag, its badge served, its place saying where it is. */
    public function test_go_solo_serves_the_badge_and_the_place(): void
    {
        $after = $this->answer(self::state('go-solo'), 'go_solo:' . self::ROGUE);
        $seat = $this->board($after)['seats'][0];
        $body = self::body($seat, self::ROGUE);

        self::assertSame(['field', 'ready', true], [$body['zone'], $body['state'], $body['lag']]);
        self::assertNull($body['cannotAttack'], 'its {Go Solo} lets it attack this turn (11.29.1)');
        self::assertSame(['text' => 'GO SOLO · PEUT ATTAQUER', 'rule' => '11.29.1'], $body['goSolo']);
        self::assertSame(
            [['card' => self::ROGUE, 'zone' => 'field', 'text' => 'sur le field · Go Solo']],
            $seat['legendsAway'],
        );
        self::assertSame([], $this->board($after)['seats'][1]['legendsAway'], 'the Rival has none away');
        foreach ($seat['bodies'] as $other) {
            if (self::ROGUE !== $other['id']) {
                self::assertNull($other['goSolo'], $other['id']);
            }
        }
    }

    /** Its {Go Solo} effect ended (the next turn): still on the field, no badge, its place without « Go Solo ». */
    public function test_once_the_effect_has_ended_the_badge_goes(): void
    {
        $state = self::state('defeat-choice');
        $seat = $this->board($state)['seats'][0];

        self::assertNull(self::body($seat, self::ROGUE)['goSolo']);
        self::assertSame([['card' => self::ROGUE, 'zone' => 'field', 'text' => 'sur le field']], $seat['legendsAway']);
    }

    /** Defeated by an effect: removed from the game (4.4.1), its place says so; no body any more. */
    public function test_a_legend_defeated_is_away_in_the_removed_pile(): void
    {
        $answered = $this->answer(self::state('defeat-choice'), 'choose_targets:' . self::ROGUE);
        $step = $this->referee->advance($answered);
        self::assertNotNull($step);
        $after = $step->state;
        self::assertSame([self::ROGUE], array_map(
            static fn ($card): string => $card->id,
            $after->seat(0)->cards(ZoneKind::Removed),
        ));
        $seat = $this->board($after)['seats'][0];

        self::assertSame([['card' => self::ROGUE, 'zone' => 'removed', 'text' => 'hors du jeu']], $seat['legendsAway']);
        self::assertNotContains(self::ROGUE, array_column($seat['bodies'], 'id'));
    }

    /** Without the CardAst, no keyword is read: no badge, the place without « Go Solo ». */
    public function test_without_the_card_ast_nothing_is_read_as_go_solo(): void
    {
        $after = $this->answer(self::state('go-solo'), 'go_solo:' . self::ROGUE);
        $away = new CyberpunkLegendsAway($this->cards->reader());

        self::assertSame([['card' => self::ROGUE, 'zone' => 'field', 'text' => 'sur le field']], $away->away($after, 0));
        self::assertNull($away->solo($after, $after->seat(0)->cards(ZoneKind::Field)[3]));
    }

    private function answer(GameState $state, string $actionId): GameState
    {
        $answer = $this->referee->answer($state, 0, $actionId);
        self::assertNotNull($answer->fact, (string) $answer->verdict->reason);

        return $answer->state;
    }

    /** @return array<string, mixed> */
    private function board(GameState $state): array
    {
        return CyberpunkBoard::of($state, $this->cards->reader(), $this->cards->abilities());
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>
     */
    private static function body(array $seat, string $id): array
    {
        foreach ($seat['bodies'] as $body) {
            if ($id === $body['id']) {
                return $body;
            }
        }
        throw new \LogicException(sprintf('No body %s.', $id));
    }

    private static function state(string $point): GameState
    {
        foreach (self::file()->record()['points'] as $named) {
            if ($point === $named['name']) {
                return GameStateVersion::read($named['schemaVersion'], $named['state']);
            }
        }
        throw new \LogicException(sprintf('No point %s.', $point));
    }

    private static function file(): E2eFixtureFile
    {
        return E2eFixtureFile::read(self::FIXTURES . 'cyberpunk-effects.json');
    }
}

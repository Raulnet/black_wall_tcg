<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredTops;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepPowers;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;

/**
 * The named points of the declared games recorded for the e2e (`tests/js/e2e/fixtures/cyberpunk-*.json`, ADR 0665),
 * read as states, and the pure engine that plays on from one — cyberpunk E9/4.2. No base: the record is the state the
 * declared game reached there, checked against its declaration by `CyberpunkE2eFixturesTest`.
 */
final class BoardPoints
{
    private const string FIXTURES = __DIR__ . '/../../../../../tests/js/e2e/fixtures/';

    public Referee $referee;

    public CyberpunkCards $cards;

    /** The referee of the declared game `$slug`: its draws are its declaration's, from its origin. */
    public function __construct(string $slug = 'cyberpunk-board')
    {
        $this->cards = new CyberpunkCards();
        $declaration = Declaration::fromArray((array) self::file($slug)->data['declaration']);
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', null);
        $draws = new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $origin));
        $this->referee = Referee::for($origin, $draws, $this->cards->reader(), $this->cards->abilities());
    }

    private static function file(string $slug): E2eFixtureFile
    {
        $file = E2eFixtureFile::read(self::FIXTURES . $slug . '.json');
        if (['gig control GGY', 'Hanako Control BBG'] !== $file->data['decks']) {
            throw new \LogicException(sprintf('%s: not gig control GGY against Hanako Control BBG.', $slug));
        }

        return $file;
    }

    /** The state of the point `$point` of the fixture game `$slug` (`cyberpunk-board`, `cyberpunk-turn`…). */
    public static function state(string $slug, string $point): GameState
    {
        foreach (self::file($slug)->record()['points'] as $named) {
            if ($point === $named['name']) {
                return GameStateVersion::read($named['schemaVersion'], $named['state']);
            }
        }
        throw new \LogicException(sprintf('No point %s in %s.', $point, $slug));
    }

    /**
     * The answer of `$seat`, and its step as the routes serve it (powers included).
     *
     * @return array{0: GameState, 1: array<string, mixed>}
     */
    public function answer(GameState $state, int $seat, string $actionId): array
    {
        $answer = $this->referee->answer($state, $seat, $actionId);
        $fact = $answer->fact ?? throw new \LogicException((string) $answer->verdict->reason);
        $view = CyberpunkStepView::answer($fact, null, $state, $answer->state, $answer->paid, $answer->skipped);

        return [$answer->state, CyberpunkStepPowers::add($view, $answer->state, $this->cards->reader(), $state)];
    }

    /**
     * Plays on — imposed steps, the CPU's answers by `baseline` — until `$until` holds of a state, at most 300 ranks.
     *
     * @param \Closure(GameState): bool $until
     *
     * @return list<array{0: GameState, 1: GameState, 2: ?StepTaken}> each rank: before, after, its imposed step
     */
    public function until(GameState $state, int $human, \Closure $until): array
    {
        $ranks = [];
        while (!$until($state)) {
            if (\count($ranks) > 300 || null !== $state->result) {
                throw new \LogicException('The state looked for is never reached.');
            }
            $step = $this->referee->advance($state);
            if (null === $step) {
                $offer = $this->referee->offer($state) ?? throw new \LogicException('Nothing to take, nobody asked.');
                if ($human === $offer->request->seat) {
                    throw new \LogicException('The human seat is asked: ' . $offer->request->kind->value);
                }
                $actionId = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
                $after = $this->referee->answer($state, $offer->request->seat, $actionId)->state;
            } else {
                $after = $step->state;
            }
            $ranks[] = [$state, $after, $step];
            $state = $after;
        }

        return $ranks;
    }
}

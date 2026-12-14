<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * <a id="les-pas-imposes"></a>
 * **`projection.journalSteps` — the lines of the imposed steps, up to the rank read** (cyberpunk E9/5.24.2,
 * ADR 0835): the shuffles, the draws, the d20 of the setup and the Ready Step, recomposed at every reading from the
 * snapshots and never stored — the way the One Piece journal serves its imposed steps (`projection.journal`,
 * one-piece E5/4.7), written again here (ADR 0064). **No line is written in `session_decisions`**: an imposed step is
 * no decision (`.agent/database.md`); the decisions stay served by `GET /journal`, and the screen ranges both by rank.
 *
 * <a id="lecture"></a>
 * **The walk goes back from the rank read to the origin**, each rank that no accepted line wrote taken again from the
 * rank before (`Referee::advance()`, as [`CyberpunkStepReplay`](CyberpunkStepReplay.php#rederive)) and read only when
 * it leaves exactly the state stored. A rank copied by `/rollback` writes no line and the walk goes on from the rank
 * it copies: the ranks given up are not read. Every reading reads every rank down to the origin, so its cost grows
 * with the game (measured in cyberpunk E9/5.24.2); the One Piece journal bounds its own by pages (ADR 0426), which
 * this one does not have.
 *
 * <a id="les-lignes"></a>
 * Each line is `{sequence, seat, name, turn, step, text}` — the rank of the step, the seat it is about (`null` for
 * both, `name` then `null`), its [name](CyberpunkSeatNames.php#le-nom), the turn of the state it left, the step and its
 * sentence, in French like the labels of the setup:
 *
 * | Step | Lines |
 * |---|---|
 * | `shuffle_and_draw` | « Decks et Legends mélangés » for both seats (7.6.1, 7.7.1), then « Pioche N » per seat (7.9.1) |
 * | `mulligan_redraw` | « Deck mélangé » for its seat (7.9.3.2), then « Pioche N » (7.9.3.3) |
 * | `roll_for_chooser` | « Gagne le d20 » for the seat asked (7.5.2), or « Égalité · on relance » for both (7.5.1) |
 * | `ready` | « Ready Step : tout se redresse » for its seat, when a card was readied (8.6.3) |
 * | `draw`, `resolve_instruction` of the verb `draw` | « Pioche N » for each seat that drew (8.6.4, 11.8) |
 *
 * **A line is a count, never a card**: nothing in it is hidden to a seat, so it is the same for both seats and a
 * spectator — the sweep of the tests checks it on every fixture game.
 */
final readonly class CyberpunkJournalSteps
{
    public const string SHUFFLED = 'Decks et Legends mélangés';

    public const string DECK_SHUFFLED = 'Deck mélangé';

    public const string CHOOSER = 'Gagne le d20';

    public const string READY = 'Ready Step : tout se redresse';

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private CyberpunkSessionEngine $engine,
    ) {
    }

    /** @return list<array{sequence: int, seat: int|null, name: string|null, turn: int, step: string, text: string}> */
    public function of(GameSession $session, GameSnapshot $snapshot, GameState $state): array
    {
        [$ranks, $answered] = $this->ranks($session);
        $names = CyberpunkSeatNames::of($session);
        $referee = null;
        $lines = [];
        while (0 !== $snapshot->getSequence()) {
            $copied = $snapshot->getRolledBackFrom();
            $previous = $ranks[$copied ?? $snapshot->getSequence() - 1] ?? null;
            if (null === $previous) {
                break;
            }
            $before = CyberpunkSessionState::read($previous);
            if (null === $copied && !isset($answered[$snapshot->getSequence()])) {
                try {
                    $referee ??= $this->engine->referee($session, $before);
                } catch (SessionActionRefusedException) {
                    return []; // a seedless session whose declaration is not found: nothing to take again
                }
                $lines = [...self::lines($snapshot->getSequence(), $referee, $before, $state, $names), ...$lines];
            }
            [$snapshot, $state] = [$previous, $before];
        }

        return $lines;
    }

    /**
     * Every rank of the session by its sequence, and the sequences an accepted line wrote.
     *
     * @return array{0: array<int, GameSnapshot>, 1: array<int, true>}
     */
    private function ranks(GameSession $session): array
    {
        $ranks = [];
        foreach ($this->snapshots->findBy(['session' => $session]) as $rank) {
            $ranks[$rank->getSequence()] = $rank;
        }
        $answered = [];
        foreach ($this->decisions->findBy(['session' => $session, 'outcome' => DecisionOutcome::Accepted]) as $row) {
            $written = $row->getSnapshot()?->getSequence();
            if (null !== $written) {
                $answered[$written] = true;
            }
        }

        return [$ranks, $answered];
    }

    /**
     * The lines of ONE imposed rank ([the table](#les-lignes)); none when the step taken again does not leave the
     * state stored.
     *
     * @param array<int, string> $names
     *
     * @return list<array{sequence: int, seat: int|null, name: string|null, turn: int, step: string, text: string}>
     */
    private static function lines(
        int $sequence,
        Referee $referee,
        GameState $before,
        GameState $after,
        array $names,
    ): array {
        $step = $referee->advance($before);
        if (null === $step || $step->state->toArray() !== $after->toArray()) {
            return [];
        }
        $view = CyberpunkStepView::imposed($step, $before);
        $kind = (string) $view['step'];
        $line = static fn (?int $seat, string $text): array => [
            'sequence' => $sequence,
            'seat' => $seat,
            'name' => null === $seat ? null : ($names[$seat] ?? null),
            'turn' => $after->turn,
            'step' => $kind,
            'text' => $text,
        ];
        $draws = array_values(array_map(
            static fn (array $one): array => $line((int) $one['seat'], sprintf(
                CyberpunkStepView::DRAWS,
                \count($one['cards']),
            )),
            (array) ($view['drawn'] ?? []),
        ));
        $chooser = $view['revealed']['chooser'] ?? null;

        return match ($kind) {
            'shuffle_and_draw' => [$line(null, self::SHUFFLED), ...$draws],
            'mulligan_redraw' => [$line($step->seat, self::DECK_SHUFFLED), ...$draws],
            'roll_for_chooser' => [
                \is_int($chooser) ? $line($chooser, self::CHOOSER) : $line(null, CyberpunkStepView::TIE),
            ],
            'ready' => [] === ($view['readied'] ?? []) ? [] : [$line($step->seat ?? $after->activeSeat, self::READY)],
            'draw', 'resolve_instruction' => $draws,
            default => [],
        };
    }
}

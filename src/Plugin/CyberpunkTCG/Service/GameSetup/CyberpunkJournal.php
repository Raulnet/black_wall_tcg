<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionJournalInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Repository\GameSnapshotRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * <a id="le-journal-par-siege"></a>
 * **The journal of a Cyberpunk game served to ONE seat** — cyberpunk E9/4.3, ADR 0730: each line of
 * `session_decisions`, as the Core describes it, [masked for that seat](CyberpunkJournalLine.php#masque) and given its
 * [sentence](CyberpunkJournalText.php#phrases). Nothing is written: the journal stored stays whole, the mask is a
 * reading, rederived each time from the snapshots around each line ([a line](CyberpunkJournalSight.php#une-ligne)).
 * `$forSeat` `null` is a caller who is no seat: every line served whole, sentence included (ADR 0683).
 *
 * <a id="un-refus-a-son-siege"></a>
 * **A refused line is served to the seat refused only** (ADR 0822): the other seat does not receive it at all. The
 * lines served keep the ranks stored (`sequence`), never renumbered: a seat's journal may skip a rank.
 *
 * <a id="le-nom"></a>
 * **Each line served adds `name`**, the [name of the seat](CyberpunkSeatNames.php#le-nom) that acted (cyberpunk
 * E9/5.24.2, ADR 0836), the same for every reader: the screen writes it in place of « Vous » / « Adv. ». The lines of
 * the imposed steps are not here: an imposed step is no decision, the projection serves them
 * ([`CyberpunkJournalSteps`](CyberpunkJournalSteps.php#les-pas-imposes), ADR 0835).
 *
 * **`GET /api/sessions/{id}/journal` reaches it** through the Core's optional contract `GameSessionJournalInterface`,
 * with the seat of the user (ADR 0819). Under the setting `rust`, a session with a seed is read by
 * [`CyberpunkRustJournal`](CyberpunkRustJournal.php) (E12/4.2).
 */
final readonly class CyberpunkJournal implements GameSessionJournalInterface
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private CyberpunkCards $cards,
        private ?CyberpunkRustJournal $rust = null,
        #[Autowire(env: 'enum:' . CyberpunkSessionMotor::class . ':CYBERPUNK_SESSION_ENGINE')]
        private CyberpunkSessionMotor $motor = CyberpunkSessionMotor::Php,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    /**
     * @param list<array<string, mixed>> $rows the lines in the order of the journal, as the Core describes them
     *
     * @return list<array<string, mixed>>
     */
    public function serve(GameSession $session, array $rows, ?int $forSeat): array
    {
        if (null !== $this->rust && $this->motor->isRustFor($session->getRngSeed())) {
            return $this->rust->serve($session, $rows, $forSeat);
        }
        /** @var array<int, GameSnapshot> $snapshots */
        $snapshots = [];
        foreach ($this->snapshots->findBy(['session' => $session]) as $snapshot) {
            $snapshots[$snapshot->getSequence()] = $snapshot;
        }
        /** @var array<int, GameState> $states */
        $states = [];
        $read = static function (int $sequence) use ($snapshots, &$states): ?GameState {
            if (!isset($states[$sequence]) && isset($snapshots[$sequence])) {
                $states[$sequence] = CyberpunkSessionState::read($snapshots[$sequence]);
            }

            return $states[$sequence] ?? null;
        };
        $abilities = $this->cards->abilities();
        $corpus = $this->cards->corpus();
        $names = CyberpunkSeatNames::of($session);

        $rows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => null === $forSeat || 'accepted' === $row['outcome']
                || $forSeat === $row['seat'],
        ));

        return array_map(static function (array $row) use ($read, $forSeat, $abilities, $corpus, $names): array {
            $sequence = (int) $row['sequence'];
            $name = \is_int($row['seat'] ?? null) ? ($names[$row['seat']] ?? null) : null;
            $after = $read($sequence);
            if (null === $after) {
                // a line without its rank: nothing to read it against, never the case in a game
                return [...$row, 'name' => $name];
            }
            $before = 'accepted' === $row['outcome'] ? ($read($sequence - 1) ?? $after) : $after;
            $sight = CyberpunkJournalSight::of($before, $after, $forSeat, $abilities, $corpus, $names);

            return [...CyberpunkJournalLine::serve($row, $sight, $abilities, $corpus, $names), 'name' => $name];
        }, $rows);
    }
}

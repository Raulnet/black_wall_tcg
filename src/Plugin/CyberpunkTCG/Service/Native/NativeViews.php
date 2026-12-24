<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Core\Session\Entity\SeatController;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;

/**
 * <a id="le-corpus-des-vues"></a>
 * What each seat is served of every state of the measured games and of every recorded point of the fixture games, and
 * the journal of each of these games for each seat — cyberpunk E12/1.3, the byte reference of the fiches 2.4 to 2.8,
 * written by `cyberpunk:state:export --views` BESIDE the corpora it leaves unchanged. The projection of the screen is
 * called, never copied ([the game in memory](NativeViewGame.php#la-partie-en-memoire)).
 *
 * `{name}` is the path of the states without its extension (`games/00-…`, `fixtures/cyberpunk-board`):
 *
 * - `views/{name}.seat{0|1}.jsonl` — one line per line of `{name}.jsonl`, in its order: `json_encode()` of
 *   `CyberpunkProjection::project()` for that seat, every key in its order but `journalSteps`, which grows with the
 *   rank;
 * - `views/{name}.whole.jsonl` — the same for a caller without a seat (`forSeat: null`): nothing masked, no offer
 *   (cyberpunk E12/2.4);
 * - `journals/{name}.steps.jsonl` — `journalSteps`, one line per imposed step told, the same for both seats: the
 *   projection of rank N serves those whose `sequence` is at most N;
 * - `journals/{name}.rows.jsonl` — the lines stored, what the journal is given to serve
 *   ([without their hour](NativeViewGame.php#les-lignes));
 * - `journals/{name}.seat{0|1}.jsonl` — those lines as `CyberpunkJournal::serve()` gives them to that seat;
 * - `journals/{name}.whole.jsonl` — the same for a caller without a seat, nothing masked (cyberpunk E12/2.8);
 * - `views/fixtures/{slug}.ranks.jsonl` — the state of EVERY rank of a fixture game up to its last point: the corpus of
 *   states holds its points only, a step and a journal line are read against the rank before;
 * - `views/fixtures/{slug}.steps.jsonl` — the `step` of every one of those ranks, `{seat0, seat1, whole}`: the views hold
 *   that of the points only (cyberpunk E12/2.7);
 * - `views.json` — per game its seats (name, controller), its counts, the SHA-256 of its states and of each file; and,
 *   over the corpus, how many views serve each step and each request.
 *
 * **A game that is not the one of the states stops the export**: every state played again is compared to the line it is
 * the view of, a step the projection cannot give again is refused, and the steps told rank by rank must be those the
 * last rank serves at once.
 */
final class NativeViews
{
    public const string DIR = 'views';
    public const string JOURNALS = 'journals';
    public const string MANIFEST = 'views.json';

    private readonly CyberpunkCards $cards;

    /** @var list<array<string, mixed>> */
    private array $files = [];

    /** @var array<string, int> */
    private array $steps = [];

    /** @var array<string, int> */
    private array $requests = [];

    private int $views = 0;
    private int $whole = 0;
    private int $bytes = 0;

    public function __construct(private readonly string $dir)
    {
        $this->cards = new CyberpunkCards();
        foreach ([self::DIR, self::JOURNALS] as $corpus) {
            foreach (['games', 'fixtures'] as $group) {
                $path = $dir . '/' . $corpus . '/' . $group;
                array_map('unlink', glob($path . '/*.jsonl') ?: []);
                if (!is_dir($path)) {
                    mkdir($path, 0o775, true);
                }
            }
        }
    }

    /** @param list<string> $states the lines of the states of this measured game, one per rank */
    public function game(string $name, Referee $referee, FactLog $log, array $states): void
    {
        $seats = [
            NativeViewGame::seat(0, SeatController::Cpu, null),
            NativeViewGame::seat(1, SeatController::Cpu, null),
        ];
        $decidedBy = static fn (Offer $offer): string => CpuBehaviour::Baseline->profile()->answer($offer)->decidedBy;
        $last = \count($states) - 1;
        $game = NativeViewGame::play($referee, $log, $last, $seats, null, $this->cards, $decidedBy);
        $this->write($name, $game, $states);
    }

    /** @param array<mixed> $fixture a `tests/js/e2e/fixtures/cyberpunk-*.json`, decoded */
    public function fixture(string $name, array $fixture, DeclaredGame $declared, FactLog $log): void
    {
        $seats = [];
        foreach ([0, 1] as $position) {
            $seat = $fixture['seats'][$position];
            $controller = SeatController::from((string) $seat['controller']);
            $seats[] = NativeViewGame::seat($position, $controller, (string) $seat['name']);
        }
        $states = [];
        foreach ($fixture['record']['points'] as $point) {
            $states[(int) $point['rank']] = self::json($point['state']);
        }
        $game = NativeViewGame::play(
            $declared->referee,
            $log,
            (int) array_key_last($states),
            $seats,
            $declared->declaration,
            $this->cards,
            static fn (Offer $offer): ?string => $seats[$offer->request->seat]->isHuman()
                ? null
                : DeclaredAnswers::DECIDED_BY,
        );
        $ranks = array_map(static fn (int $rank): string => self::json($game->state($rank)), range(0, $game->last));
        $steps = array_map(static fn (int $rank): string => self::json([
            'seat0' => $game->view($rank, 0)['step'],
            'seat1' => $game->view($rank, 1)['step'],
            'whole' => $game->view($rank, null)['step'],
        ]), range(0, $game->last));
        $this->write($name, $game, $states, [
            self::DIR . '/' . $name . '.ranks.jsonl' => $ranks,
            self::DIR . '/' . $name . '.steps.jsonl' => $steps,
        ]);
    }

    /** Writes the manifest; the sentence the command prints. */
    public function finish(): string
    {
        ksort($this->steps);
        ksort($this->requests);
        file_put_contents($this->dir . '/' . self::MANIFEST, json_encode([
            'version' => GameStateVersion::CURRENT,
            'views' => $this->views,
            'whole' => $this->whole,
            'byStep' => $this->steps,
            'byRequest' => $this->requests,
            'files' => $this->files,
        ], \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR));

        return sprintf(
            '%d parties vues par leurs deux sièges, %d vues, %d vues sans siège, '
            . '%d lignes de journal servies, %d pas imposés, %d octets',
            \count($this->files),
            $this->views,
            $this->whole,
            3 * array_sum(array_column($this->files, 'rows')),
            array_sum(array_column($this->files, 'steps')),
            $this->bytes,
        );
    }

    /**
     * @param array<int, string>          $states the states seen, one JSON each, by rank
     * @param array<string, list<string>> $files  the lines of the other files of this game, by path
     */
    private function write(string $name, NativeViewGame $game, array $states, array $files = []): void
    {
        foreach ($states as $rank => $state) {
            if (self::json($game->state($rank)) !== $state) {
                throw new \LogicException(sprintf('%s, rank %d: not the state of the corpus.', $name, $rank));
            }
        }
        $steps = [];
        for ($rank = 0; $rank <= $game->last; ++$rank) {
            foreach (isset($states[$rank]) ? [0, 1, null] : [0] as $seat) {
                $view = $game->view($rank, $seat);
                if (0 === $seat) {
                    array_push($steps, ...$view['journalSteps']);
                }
                unset($view['journalSteps']);
                if (null === $seat) {
                    ++$this->whole;
                    $files[sprintf('%s/%s.whole.jsonl', self::DIR, $name)][] = self::json($view);
                } elseif (isset($states[$rank])) {
                    $this->count($name, $rank, $view);
                    $files[sprintf('%s/%s.seat%d.jsonl', self::DIR, $name, $seat)][] = self::json($view);
                }
            }
        }
        if ($steps !== $game->steps(0) || $steps !== $game->steps(1)) {
            throw new \LogicException(sprintf('%s: the imposed steps differ from those its last rank serves.', $name));
        }
        $rows = $game->rows();
        $journal = self::JOURNALS . '/' . $name;
        $files[$journal . '.steps.jsonl'] = array_map(self::json(...), $steps);
        $files[$journal . '.rows.jsonl'] = array_map(self::json(...), $rows);
        foreach (['seat0' => 0, 'seat1' => 1, 'whole' => null] as $reader => $seat) {
            $files["$journal.$reader.jsonl"] = array_map(self::json(...), $game->journal($seat));
        }
        $sums = [];
        foreach ($files as $path => $lines) {
            $sums[$path] = $this->put($path, $lines);
        }
        $this->files[] = [
            'states' => $name . '.jsonl',
            'statesSha256' => hash('sha256', implode("\n", $states) . "\n"),
            'seats' => $game->seats(),
            'views' => 2 * \count($states),
            'whole' => \count($states),
            'rows' => \count($rows),
            'steps' => \count($steps),
            'sha256' => $sums,
        ];
    }

    /** @param array<string, mixed> $view */
    private function count(string $name, int $rank, array $view): void
    {
        $step = $view['step'] ?? throw new \LogicException(sprintf('%s, rank %d: no step served.', $name, $rank));
        $kind = $step['kind'] . (isset($step['step']) ? ':' . $step['step'] : '');
        $request = $view['awaiting']['kind'] ?? 'none';
        $this->steps[$kind] = ($this->steps[$kind] ?? 0) + 1;
        $this->requests[$request] = ($this->requests[$request] ?? 0) + 1;
        ++$this->views;
    }

    /** @param list<string> $lines */
    private function put(string $path, array $lines): string
    {
        $bytes = implode("\n", $lines) . "\n";
        file_put_contents($this->dir . '/' . $path, $bytes);
        $this->bytes += \strlen($bytes);

        return hash('sha256', $bytes);
    }

    /** `json_encode()` with no shape flag, as the export writes a state. */
    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}

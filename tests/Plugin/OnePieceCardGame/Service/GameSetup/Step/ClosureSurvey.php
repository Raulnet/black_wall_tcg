<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use PHPUnit\Framework\Assert;

/**
 * One-piece E5/5.2 — the closing measure of the moves and the lines, on the ranks of a game of the protocol as the
 * session serves them (`DraftRank::read()`, the engine's artefacts read):
 *
 * - each rank counted by its genre (`StepGenre`), `partial` or not; each `partial` rank named by its family, its cause
 *   and its card (`PartialCause`); each journal line whose key has no template counted by its key;
 * - over the seventy games, <a id="garde"></a>**the guard** (`ClosureMeasure::guard()`): every genre the tracked file
 *   `SERVED` lists — the genres no rank of which was `partial` when it was written — is still played and has no
 *   `partial` rank, and every genre with none is listed; `ONEPIECE_CLOSURE_WRITE=1` rewrites the file from the games
 *   (`make onepiece-step-closure WRITE=1`);
 * - `ONEPIECE_CLOSURE_MEASURE=1` writes the whole measure, each `partial` rank named, to
 *   `var/onepiece/closure-measure.json`, and the tables the fiche publishes to `closure-measure.md`.
 */
final class ClosureSurvey implements DraftSurvey
{
    /** The tracked list of the genres served without `partial` — the guard's reference. */
    public const string SERVED = __DIR__ . '/../../../../../../resources/engine-coverage/one_piece.steps.json';

    private const array NAMES = ['Player 1', 'Player 2'];

    /** @var array<string, array{int, int}> per genre, its ranks and its `partial` ranks */
    private array $genres = [];

    private int $plain = 0;

    /** @var list<array{string, string, string, string, string}> each `partial` rank: at, genre, family, cause, card */
    private array $partials = [];

    /** @var array<string, int> */
    private array $untemplated = [];

    private int $lines = 0;

    private ?string $previous = null;

    public function rank(DraftRank $rank): void
    {
        $moves = $rank->read();
        $genre = StepGenre::of($rank->before, $rank->after, $rank->fact);
        $this->genres[$genre] ??= [0, 0];
        ++$this->genres[$genre][0];
        $this->plain += $rank->plain()->partial ? 1 : 0;
        if ($moves->partial) {
            ++$this->genres[$genre][1];
            $this->partials[] = [$rank->at, $genre, ...PartialCause::of($rank, $this->previous)];
        }
        $this->previous = $rank->fact->kind ?? $this->previous;
        foreach (RankLines::of(1, $rank->before, $moves, $rank->fact, self::NAMES, $rank->after) as $line) {
            ++$this->lines;
            if (null === $line->template()) {
                $this->untemplated[$line->key] = ($this->untemplated[$line->key] ?? 0) + 1;
            }
        }
    }

    public function record(): array
    {
        return ['genres' => $this->genres, 'plain' => $this->plain, 'partials' => $this->partials,
            'untemplated' => $this->untemplated, 'lines' => $this->lines];
    }

    public static function compare(array $records): void
    {
        $measure = ClosureMeasure::of($records);
        if ('1' === getenv('ONEPIECE_CLOSURE_MEASURE')) {
            $path = dirname(__DIR__, 6) . '/var/onepiece/closure-measure';
            ClosureMeasure::write($measure, $path . '.json');
            file_put_contents($path . '.md', ClosureMeasure::markdown($measure));
        }
        if ('1' === getenv('ONEPIECE_CLOSURE_WRITE')) { // the list of the games against the CPU kept (E5/5.5)
            $file = json_decode((string) file_get_contents(self::SERVED), true, 512, JSON_THROW_ON_ERROR);
            ClosureMeasure::write(['game' => 'one_piece', 'served' => ClosureMeasure::served($measure),
                'human' => $file['human'] ?? []], self::SERVED);
        }
        $tracked = json_decode((string) file_get_contents(self::SERVED), true, 512, JSON_THROW_ON_ERROR)['served'];
        Assert::assertSame([], ClosureMeasure::guard($measure, $tracked), basename(self::SERVED) . ', against the '
            . 'seventy games');
    }
}

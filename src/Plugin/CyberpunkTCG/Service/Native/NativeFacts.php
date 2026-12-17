<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;

/**
 * <a id="le-corpus-des-faits"></a>
 * The facts of the measured games and of the fixture games, for the Rust engine to read back and rewrite to the
 * byte — cyberpunk E11/2.1, written by `cyberpunk:state:export` BESIDE the corpus of states, which it leaves as the
 * fiche 1.2 checks it (`manifest.json` and its files unchanged).
 *
 * - `facts/games/{NN}-{first}-{second}.json` — one line, `json_encode($log->toArray())` of the game's `FactLog`: its
 *   origin and every fact `baseline` answered, the same facts whose fingerprint the export checks against the tracked
 *   report;
 * - `facts/fixtures/{slug}.json` — the same for each fixture game, its log rebuilt by `DeclaredGame::reach()` up to
 *   its last recorded point: the origin from its two lists without a seed, the declaration played by the referee as
 *   the session plays it — a declaration that no longer passes through that point stops the export;
 * - `facts.json` — the two closed lists a fact names (`ActionKind::cases()` with the one request each answers,
 *   `RequestKind::cases()`) and, per file, its count of facts, their count per option and the SHA-256 of its bytes.
 */
final class NativeFacts
{
    public const string DIR = 'facts';
    public const string MANIFEST = 'facts.json';

    /** @return array{path: string, facts: int, byOption: array<string, int>, sha256: string} */
    public static function write(string $dir, string $path, FactLog $log): array
    {
        $bytes = json_encode($log->toArray(), \JSON_THROW_ON_ERROR) . "\n";
        file_put_contents($dir . '/' . self::DIR . '/' . $path, $bytes);
        $byOption = [];
        foreach ($log->facts as $fact) {
            $option = $fact->action->kind->value;
            $byOption[$option] = ($byOption[$option] ?? 0) + 1;
        }
        ksort($byOption);

        return ['path' => $path, 'facts' => $log->count(), 'byOption' => $byOption, 'sha256' => hash('sha256', $bytes)];
    }

    /**
     * The log of a fixture game up to its last recorded point, and the declared game that played it — whose referee
     * replays it for the offers ([`NativeOffers`](NativeOffers.php#le-corpus-des-offres)).
     *
     * @param array<mixed>             $fixture a `tests/js/e2e/fixtures/cyberpunk-*.json`, decoded
     * @param array<string, GameDeck> $decks   the tracked lists, by the name their first line gives
     *
     * @return array{0: FactLog, 1: DeclaredGame}
     */
    public static function fixture(array $fixture, array $decks, AbilityCharacteristics $cards): array
    {
        [$first, $second] = array_map(
            static fn (mixed $name): GameDeck => $decks[(string) $name]
                ?? throw new \RuntimeException(sprintf('No tracked list is named "%s".', (string) $name)),
            (array) $fixture['decks'],
        );
        $declaration = Declaration::fromArray((array) $fixture['declaration']);
        $game = DeclaredGame::of(GameOrigin::of($first, $second, null), $declaration, $cards, $cards->abilities());
        $points = (array) $fixture['record']['points'];
        $last = (array) end($points);

        return [$game->reach(GameStateVersion::read((string) $last['schemaVersion'], (array) $last['state'])), $game];
    }

    /**
     * @param list<array{path: string, facts: int, byOption: array<string, int>, sha256: string}> $files
     *
     * @return array<string, mixed>
     */
    public static function manifest(array $files): array
    {
        $actionKinds = [];
        foreach (ActionKind::cases() as $kind) {
            $actionKinds[$kind->value] = $kind->request()->value;
        }

        return [
            'version' => GameStateVersion::CURRENT,
            'actionKinds' => $actionKinds,
            'requestKinds' => array_map(static fn (RequestKind $kind): string => $kind->value, RequestKind::cases()),
            'files' => $files,
        ];
    }
}

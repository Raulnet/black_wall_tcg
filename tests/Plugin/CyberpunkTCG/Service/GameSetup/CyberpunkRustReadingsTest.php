<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\SeatController;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\Native\NativeFacts;
use App\Plugin\CyberpunkTCG\Service\Native\NativeViewGame;
use App\Tests\Api\AskedNativeEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E12/4.2 — what a session reads of the Rust service is what the PHP engine reads of the same ranks, to the
 * byte, texts included: at EVERY point of every fixture game, for each seat and for no seat, the whole projection, then
 * the journal, a refused line of each seat in it. Both read the same game held in memory: no database, no route.
 */
final class CyberpunkRustReadingsTest extends TestCase
{
    private const string PLUGIN = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG';

    /** @return iterable<string, array{E2eFixtureFile}> */
    public static function fixtures(): iterable
    {
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            yield $file->slug => [$file];
        }
    }

    #[DataProvider('fixtures')]
    public function test_each_point_and_the_journal_read_the_same_bytes(E2eFixtureFile $file): void
    {
        [$game, $readers, $native] = self::readers($file);

        foreach ($file->record()['points'] as $point) {
            foreach ([0, 1, null] as $seat) {
                [$php, $rust] = $readers->projections((int) $point['rank'], $seat);
                self::assertSame($php, $rust, sprintf('rank %d, seat %s', $point['rank'], $seat ?? 'none'));
            }
        }
        $rows = self::withRefusals($game->rows(), $game->last);
        foreach ([0, 1, null] as $seat) {
            [$php, $rust] = $readers->journals($rows, $seat);
            self::assertSame($php, $rust, sprintf('journal, seat %s', $seat ?? 'none'));
        }
        $asked = $native->asked;
        $readers->journals($rows, 0);
        self::assertSame($asked, $native->asked, 'a journal already read asks nothing');
    }

    /**
     * The journal of the game, and the last line refused to each seat at the last rank: an action naming a card by its
     * identity, whose sentence says it.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private static function withRefusals(array $rows, int $last): array
    {
        $line = $rows[\count($rows) - 1] ?? self::fail('No line.');
        foreach ([0, 1] as $seat) {
            $rows[] = [
                ...$line,
                'sequence' => $last,
                'seat' => $seat,
                'actionId' => 'sell_for_turn:s1-m01',
                'detail' => ['asked' => $seat],
                'outcome' => 'refused',
                'refusedReason' => 'The card s1-m01 is not in the hand of seat 0, nor s0-m02.',
                'refusedCode' => 'action_refused',
            ];
        }

        return $rows;
    }

    /** @return array{0: NativeViewGame, 1: CyberpunkTwoReaders, 2: AskedNativeEngine} */
    private static function readers(E2eFixtureFile $file): array
    {
        $printed = AbilityCharacteristics::inPlugin(self::PLUGIN, SetupCampaign::CORPUS);
        $reader = new GameDeckReader($printed->corpus());
        $decks = [];
        foreach (glob(self::PLUGIN . '/' . SetupCampaign::DECKS . '/*.txt') ?: [] as $list) {
            $text = (string) file_get_contents($list);
            $decks[trim(substr(strtok($text, "\n") ?: '', 1))] = $reader->read($text);
        }
        [$log, $declared] = NativeFacts::fixture($file->data, $decks, $printed);
        $seats = array_map(static fn (int $position) => NativeViewGame::seat(
            $position,
            SeatController::from((string) $file->data['seats'][$position]['controller']),
            (string) $file->data['seats'][$position]['name'],
        ), [0, 1]);
        $cards = new CyberpunkCards();
        $game = NativeViewGame::play(
            $declared->referee,
            $log,
            (int) max([0, ...array_column($file->record()['points'], 'rank')]),
            $seats,
            $declared->declaration,
            $cards,
            static fn (Offer $offer): ?string => $seats[$offer->request->seat]->isHuman() ? null : 'baseline',
        );
        $native = new AskedNativeEngine();

        return [$game, new CyberpunkTwoReaders($game, $declared->declaration, $cards, $native), $native];
    }
}

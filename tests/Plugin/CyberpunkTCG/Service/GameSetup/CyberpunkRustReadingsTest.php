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
 * the journal, and what a refusal says at every point (E12/4.3). Both read the same game held in memory: no database, no route.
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
        $rows = [...$game->rows(), ...self::refusals($game, array_column($file->record()['points'], 'rank'))];
        foreach ([0, 1, null] as $seat) {
            [$php, $rust] = $readers->journals($rows, $seat);
            self::assertSame($php, $rust, sprintf('journal, seat %s', $seat ?? 'none'));
            if (null !== $seat) {
                self::assertStringContainsString(sprintf('a hidden card in %s', (string) $file->data['seats'][1 - $seat]['name']), $rust);
            }
        }
        $asked = $native->asked;
        $readers->journals($rows, 0);
        self::assertSame($asked, $native->asked, 'a journal already read asks nothing');
    }

    /**
     * An answer refused to each seat at each of these ranks, its sentence naming every card of the state by its identity
     * and by its slug, every die, the two Gig areas, the two seats, and what is left as written.
     *
     * @param list<int> $ranks
     *
     * @return list<array<string, mixed>>
     */
    private static function refusals(NativeViewGame $game, array $ranks): array
    {
        $line = $game->rows()[0] ?? self::fail('No line.');
        $rows = [];
        foreach ($ranks as $rank) {
            $named = [];
            foreach ($game->snapshots->rank($rank)->getState()['seats'] as $seat) {
                foreach (array_merge(...array_values($seat['zones'])) as $piece) {
                    $named = isset($piece['card'])
                        ? [...$named, $piece['id'], $piece['card']]
                        : [...$named, sprintf('s%d-%s', $piece['owner'], $piece['shape'])];
                }
            }
            foreach ([0, 1] as $seat) {
                $rows[] = [
                    ...$line,
                    'sequence' => $rank,
                    'seat' => $seat,
                    'actionId' => 'sell_for_turn:s1-m01',
                    'detail' => ['asked' => $seat],
                    'outcome' => 'refused',
                    'refusedReason' => implode(', ', $named) . ' of s0-gig, s1-gig, Seat 0, seat 1: s0-m99, e4, l2, "o0".',
                    'refusedCode' => 'action_refused',
                ];
            }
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

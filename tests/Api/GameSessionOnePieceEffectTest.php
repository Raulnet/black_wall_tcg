<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.19 — the effect that opens and resolves, on the CPU game of the seed 7 played through the Core's
 * routes and read rank by rank: every `effect` move its card, its window, its outcome as the state wrote them; its line
 * in English and in French, the card named; an effect of a card hidden from a seat not served to it. The windows the
 * seventy Draft games open are each read in `EffectStepsTest`.
 */
final class GameSessionOnePieceEffectTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    /** The labels of the windows this game opens, English then French (`window.{id}` of the pool). */
    private const array LABELS = [
        'activate_main' => ['[Activate: Main]', '[Activation : Principale]'],
        'counter' => ['[Counter]', '[Contre]'],
        'on_play' => ['[On Play]', '[Jouée]'],
        'when_attacking' => ['[When Attacking]', '[En attaquant]'],
    ];

    public function test_every_effect_of_the_game_is_served_with_its_outcome_and_its_line_in_both_languages(): void
    {
        $id = $this->create();
        $last = $this->advance($id);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        [$windows, $lines, $example] = [[], 0, null];
        for ($rank = 1; $rank <= $last; ++$rank) {
            $this->entityManager()->clear();
            $step = $this->projection($id, $rank, null)['step'];
            $effects = array_values(array_filter($step['moves'], static fn (array $move): bool => 'effect'
                === $move['kind']));
            foreach ($effects as $effect) {
                self::assertArrayHasKey($effect['window'], self::LABELS, (string) json_encode($effect));
                self::assertContains($effect['outcome'], ['executed', 'not_activated', 'skipped', null]);
                $windows[$effect['window']]['ranks'][$rank] = true;
                $windows[$effect['window']]['partial'][$rank] = $step['partial'] ?? false;
            }
            $english = $this->effectLines($this->projection($id, $rank, null)['journal'], $rank);
            $french = $switcher->runWithLocale('fr', fn (): array => $this->effectLines(
                $this->projection($id, $rank, null)['journal'],
                $rank,
            ));
            $executed = array_values(array_filter($effects, static fn (array $one): bool => 'executed'
                === $one['outcome']));
            self::assertCount(count($executed), $english, sprintf('rank %d: one line per effect executed', $rank));
            foreach ($english as $index => $line) {
                [$en, $fr] = self::LABELS[$line['params']['window']];
                $name = (string) $line['params']['cardname'];
                self::assertSame($executed[$index]['window'], $line['params']['window']);
                self::assertSame($executed[$index]['seat'], $line['seat']);
                self::assertSame($name . ': ' . $en . self::tail($line['key'], 'en'), $line['text']);
                $nom = (string) $french[$index]['params']['cardname'];
                self::assertSame($nom . ' : ' . $fr . self::tail($line['key'], 'fr'), $french[$index]['text']);
                ++$lines;
            }
            $example ??= [] !== $english ? ['rank' => $rank, 'step' => $step, 'en' => $english,
                'fr' => $switcher->runWithLocale('fr', fn (): array => $this->effectLines(
                    $this->projection($id, $rank, null)['journal'],
                    $rank,
                ))] : null;
            $this->assertMasked($id, $rank, $effects);
        }
        self::assertSame(['activate_main', 'counter', 'on_play', 'when_attacking'], self::sorted(array_keys($windows)));
        self::assertGreaterThan(0, $lines);
        $this->measure($windows, $example);
    }

    /**
     * For each seat: the effects it is served are the effects of the cards it sees at the end of the rank, the
     * masking of `resolution` (`OnePieceSeatMask`).
     *
     * @param list<array<string, mixed>> $effects the rank's effects, without a seat
     */
    private function assertMasked(int $id, int $rank, array $effects): void
    {
        $state = GameStateVersion::read(GameStateVersion::CURRENT, $this->snapshot($id, $rank)->getState());
        foreach ([0, 1] as $viewer) {
            $hidden = OnePieceHiddenCards::for($state, $viewer);
            $seen = array_values(array_filter(
                $this->projection($id, $rank, $viewer)['step']['moves'],
                static fn (array $move): bool => 'effect' === $move['kind'],
            ));
            $expected = array_values(array_filter($effects, static fn (array $one): bool => !$hidden->hides(
                (string) $one['card'],
            )));
            self::assertSame($expected, $seen, sprintf('rank %d, seat %d', $rank, $viewer));
        }
    }

    private static function tail(string $key, string $locale): string
    {
        return match ($key) {
            'effect.nothing' => 'en' === $locale ? ' — nothing happens' : ' — rien ne se passe',
            'effect.skipped' => 'en' === $locale ? ' — effect not executed by the engine'
                : ' — effet non exécuté par le moteur',
            default => '',
        };
    }

    /**
     * @param list<array<string, mixed>> $journal
     *
     * @return list<array<string, mixed>> the effect lines `$rank` wrote — an answer's (E5/4.23) is not one
     */
    private function effectLines(array $journal, int $rank): array
    {
        return array_values(array_filter($journal, static fn (array $line): bool => $rank === $line['sequence']
            && in_array($line['key'], ['effect.resolve', 'effect.nothing', 'effect.skipped'], true)));
    }

    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    private static function sorted(array $keys): array
    {
        sort($keys);

        return $keys;
    }

    /**
     * The table of the fiche and its real example, written only when asked (`ONEPIECE_EFFECT_MEASURE=1`): for each
     * window, the ranks that serve it and how many of them stay `partial`.
     *
     * @param array<string, array{ranks: array<int, true>, partial: array<int, bool>}> $windows
     * @param array<string, mixed>|null                                              $example
     */
    private function measure(array $windows, ?array $example): void
    {
        if ('1' !== getenv('ONEPIECE_EFFECT_MEASURE')) {
            return;
        }
        ksort($windows);
        $table = array_map(static fn (array $one): array => [
            'ranks' => count($one['ranks']),
            'partial' => count(array_filter($one['partial'])),
        ], $windows);
        $directory = dirname(__DIR__, 2) . '/var/onepiece/';
        file_put_contents($directory . 'effect-measure.json', json_encode(['seed' => self::SEED, 'windows' => $table])
            . "\n");
        file_put_contents($directory . 'effect-example.json', json_encode($example, JSON_PRETTY_PRINT) . "\n");
    }

    private function create(): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'cpu'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], self::SEED);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /** @return int the last rank of the game, played to its end */
    private function advance(int $id): int
    {
        $sequence = 0;
        for ($step = 0; $step < 5000; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $sequence]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
        }

        return $sequence;
    }

    /** @return array<string, mixed> */
    private function projection(int $id, int $rank, ?int $viewer): array
    {
        return $this->projector()->project($this->session($id), $this->snapshot($id, $rank), $viewer);
    }

    private function snapshot(int $id, int $rank): GameSnapshot
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository->findOneBySequence($this->session($id), $rank) ?? self::fail(sprintf('No rank %d.', $rank));
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
        self::assertInstanceOf(GameSession::class, $session);

        return $session;
    }

    private function projector(): OnePieceProjection
    {
        $projection = static::getContainer()->get(OnePieceProjection::class);
        \assert($projection instanceof OnePieceProjection);

        return $projection;
    }
}

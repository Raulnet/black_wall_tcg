<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * What the functional tests of the facts of a battle read (one-piece E5/4.14, E5/4.15): the CPU game of seed 7 played
 * through the Core's routes, a human's game, and a rank read back — its step for a reader, its journal lines, its
 * state. Used with `OnePieceSessions`, in a `WebTestCase`.
 */
trait OnePieceBattleRanks
{
    private int $id = 0;

    /** The CPU game of `$seed` to its end: its last rank. */
    private function play(int $seed): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'cpu'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        $sequence = 0;
        for ($step = 0; $step < 5000; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $sequence]);
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
            $this->entityManager()->clear();
        }

        return $sequence;
    }

    /**
     * A human at seat 0 with the list `$lists[0]`, a CPU at seat 1 with `$lists[1]`, played on until the human is
     * offered an action with `$prefix`: the CPU advanced, any other request of the human answered by its passing
     * action, else its first — a card numbered `$develop` played first when one is offered (a [Blocker] must be on
     * the field to block; a card without an effect, so that no other request comes of it).
     *
     * @param array{string, string} $lists
     *
     * @return array<string, mixed> the projection that offers it
     */
    private function humanUntil(int $seed, string $prefix, array $lists = self::LISTS, ?string $develop = null): array
    {
        $body = $this->post([
            ['deck' => $this->decks[$lists[0]], 'controller' => 'human'],
            ['deck' => $this->decks[$lists[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
        $content = (string) $this->client->getResponse()->getContent();
        $projection = ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
        for ($moves = 0; $moves < 900 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            self::assertNotSame([], $actions, (string) json_encode(array_diff_key($projection, ['state' => 0])));
            if ('' !== $this->first($projection, $prefix)) {
                return $projection;
            }
            $played = null === $develop ? '' : $this->played((int) $projection['sequence'], $actions, $develop);
            $next = '' !== $played ? $played
                : array_values(array_intersect(['pay_cost', 'end_main_phase', 'no_block', 'no_counter'], $actions))[0]
                    ?? $actions[0];
            $projection = $this->act((int) $projection['sequence'], $next);
            $this->entityManager()->clear();
        }

        self::fail(sprintf('No %s offered to the human.', $prefix));
    }

    /**
     * @param list<string> $actions
     *
     * @return string the first `play_card` offered of a card numbered `$number`, '' without one
     */
    private function played(int $rank, array $actions, string $number): string
    {
        $hand = $this->state($rank)->seat(0)->cardsById();
        foreach ($actions as $action) {
            $card = $hand[substr($action, strlen('play_card:'))] ?? null;
            if (str_starts_with($action, 'play_card:') && $number === $card?->cardNumber) {
                return $action;
            }
        }

        return '';
    }

    /** @param array<string, mixed> $projection the first action offered with this prefix, '' without one */
    private function first(array $projection, string $prefix): string
    {
        foreach (array_column($projection['legalActions'], 'id') as $action) {
            if (str_starts_with($action, $prefix)) {
                return $action;
            }
        }

        return '';
    }

    /** @return array<string, mixed> the projection the human's answer is served */
    private function act(int $sequence, string $actionId): array
    {
        $path = sprintf('/api/sessions/%d/action', $this->id);
        $body = $this->send($path, ['seq' => $sequence, 'actionId' => $actionId]);
        self::assertTrue($body['success'] ?? false, $actionId . ': ' . json_encode($body));

        return $body['data'];
    }

    /**
     * The one line rank `$rank` writes, in English and in French: its key and params, its two sentences.
     *
     * @param array<string, int|string> $params the params of the line, `cardname` excluded
     * @param array{string, string}     $texts  the English then the French sentence, `%s` the subject then the name,
     *                                          then `$more`
     * @param list<int|string>          $more
     */
    private function assertOneLine(int $rank, string $key, array $params, array $texts, array $more = []): void
    {
        $at = sprintf('rank %d', $rank);
        $lines = $this->journalOf($rank);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        if ([] !== $lines && 'battle.clash' === $lines[0]['key']) {
            $this->assertClash($rank);
            [$lines, $french] = [array_slice($lines, 1), array_slice($french, 1)];
        }
        [$englishName, $frenchName] = isset($params['number']) ? $this->names((string) $params['number']) : ['', ''];
        $served = isset($params['number']) ? [...$params, 'cardname' => $englishName] : $params;
        self::assertCount(1, $lines, $at);
        self::assertSame([$key, $served], [$lines[0]['key'], $lines[0]['params']], $at);
        self::assertSame(sprintf($texts[0], $params['subject'], $englishName, ...$more), $lines[0]['text'], $at);
        self::assertSame(sprintf($texts[1], $params['subject'], $frenchName, ...$more), $french[0]['text'], $at);
    }

    /**
     * E5/4.33 (ADR 0432) — the first line of a rank that compares: `battle.clash`, the attacker's, the two powers of
     * its `clash` move, in English and in French.
     */
    private function assertClash(int $rank): void
    {
        $at = sprintf('rank %d', $rank);
        $clash = $this->step($rank, null)['moves'][0];
        self::assertSame('clash', $clash['kind'], $at);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $english = $this->journalOf($rank)[0];
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank))[0];
        $params = ['attack' => $clash['attack'], 'defense' => $clash['defense']];
        self::assertSame(
            ['battle.clash', (int) $this->state($rank - 1)->activeSeat, $params],
            [$english['key'], $english['seat'], $english['params']],
            $at,
        );
        self::assertSame(sprintf('%d against %d', $clash['attack'], $clash['defense']), $english['text'], $at);
        self::assertSame(sprintf('%d contre %d', $clash['attack'], $clash['defense']), $french['text'], $at);
    }

    /** @return array{string, string} the English then the French name of the base printing of `$number` */
    private function names(string $number): array
    {
        $card = $this->entityManager()->getRepository(CardOnePiece::class)->findOneBy([
            'cardNumber' => $number,
            'originId' => $number,
        ]);
        self::assertInstanceOf(CardOnePiece::class, $card);

        return [(string) $card->getEnglishName(), (string) $card->getName()];
    }

    /** @return list<array<string, mixed>> the journal lines written by rank `$rank` */
    private function journalOf(int $rank): array
    {
        $journal = $this->projector()->project($this->session(), $this->snapshot($rank), null)['journal'];

        return array_values(array_filter($journal, static fn (array $line): bool => $rank === $line['sequence']));
    }

    /** @return array<string, mixed> */
    private function step(int $rank, ?int $viewer): array
    {
        return $this->projector()->project($this->session(), $this->snapshot($rank), $viewer)['step'];
    }

    /** @return array<string, mixed> the whole projection of rank `$rank` for `$viewer` */
    private function projectionOf(int $rank, ?int $viewer): array
    {
        return $this->projector()->project($this->session(), $this->snapshot($rank), $viewer);
    }

    private function state(int $rank): GameState
    {
        $snapshot = $this->snapshot($rank);

        return GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
    }

    private function snapshot(int $rank): GameSnapshot
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository->findOneBySequence($this->session(), $rank) ?? self::fail(sprintf('No rank %d.', $rank));
    }

    private function session(): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $this->id);
        self::assertInstanceOf(GameSession::class, $session);

        return $session;
    }

    private function projector(): OnePieceProjection
    {
        $projection = static::getContainer()->get(OnePieceProjection::class);
        \assert($projection instanceof OnePieceProjection);

        return $projection;
    }

    /** What the game served, written only when asked (`ONEPIECE_STEP_MEASURE=1`) — the example of a fiche. */
    private function writeExample(string $file, mixed $data): void
    {
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/' . $file;
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
    }
}

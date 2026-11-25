<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.12 — the fact `play_card` of a Character in `projection.step` and `projection.journal`, on a CPU game
 * played through the Core's routes (seed 7, the game of the measures) and read rank by rank: every Character placed
 * serves the payment (`don`, active → rested, absent at cost 0) then the placing (`move`, hand → character), without
 * `partial`; the other seat reads the card by its place in the hand (`revealed`) and its identity where it lands; the
 * line `main.play_character` in English and in French. Any other `play_card` stays `partial`, its line untemplated.
 */
final class GameSessionOnePiecePlayCharacterTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    private int $id = 0;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_character_played_of_the_game_serves_its_moves_and_its_line(): void
    {
        $last = $this->play(self::SEED);
        $seen = ['characters' => 0, 'free' => 0, 'others' => 0];
        $example = [];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            if ('play_card' === $step['kind']) {
                $character = $this->placed($before, $after, (int) $step['seat']);
                if (null === $character) {
                    ++$seen['others'];
                    $this->stillPartial($rank, $step);
                } else {
                    $cost = $this->playCharacter($rank, $step, $before, $after, $character);
                    ++$seen['characters'];
                    $seen['free'] += 0 === $cost ? 1 : 0;
                    $example = $example ?: [$rank => [
                        'spectator' => $step,
                        'opponent' => $this->step($rank, 1 - (int) $step['seat']),
                        'journal' => $this->journalOf($rank),
                    ]];
                }
            }
            $before = $after;
            $this->entityManager()->clear(); // a game read whole keeps no snapshot behind it (memory of the run)
        }

        self::assertSame(['characters' => 8, 'free' => 0, 'others' => 0], $seen, 'seed 7: 8 Characters');
        $this->example($seen, $example);
    }

    /**
     * One Character placed: the `don` of its payment then its `move`, the same for the spectator and its seat, with
     * `revealed` for the other; one line `main.play_character` in English and in French.
     *
     * @param array<string, mixed> $step
     *
     * @return int the cost paid
     */
    private function playCharacter(int $rank, array $step, GameState $before, GameState $after, string $card): int
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        $paid = count($after->seat($seat)->donsIn(DonState::Rested)) - count($before->seat($seat)->donsIn(
            DonState::Rested,
        ));
        $move = ['kind' => 'move', 'card' => $card, 'from' => ['seat' => $seat, 'zone' => 'hand'],
            'to' => ['seat' => $seat, 'zone' => 'character'], 'faceDown' => false];
        $don = ['kind' => 'don', 'seat' => $seat, 'count' => $paid, 'from' => 'active', 'to' => 'rested',
            'card' => null];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame(0 === $paid ? [$move] : [$don, $move], $step['moves'], $at);
        self::assertSame($step['moves'], $this->step($rank, $seat)['moves'], $at);
        $place = OnePieceHiddenCards::for($before, 1 - $seat)->name($card);
        self::assertMatchesRegularExpression(sprintf('/^s%d-hand-\d\d$/', $seat), $place, $at);
        $opponent = $this->step($rank, 1 - $seat)['moves'];
        self::assertSame(['kind' => 'move', 'card' => $card, 'revealed' => $place, ...array_slice($move, 2)], end(
            $opponent,
        ), $at);
        $this->line($rank, $seat, $paid, $before->seat($seat)->cardsById()[$card]->cardNumber);

        return $paid;
    }

    /** @param array<string, mixed> $step */
    private function stillPartial(int $rank, array $step): void
    {
        self::assertTrue($step['partial'] ?? false, sprintf('rank %d', $rank));
        $lines = $this->journalOf($rank);
        self::assertSame(['play_card', null], [$lines[0]['key'], $lines[0]['text']], sprintf('rank %d', $rank));
    }

    private function line(int $rank, int $seat, int $cost, string $number): void
    {
        $card = $this->entityManager()->getRepository(CardOnePiece::class)->findOneBy([
            'cardNumber' => $number,
            'originId' => $number,
        ]);
        self::assertInstanceOf(CardOnePiece::class, $card);
        [$french, $english] = [(string) $card->getName(), (string) $card->getEnglishName()];
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $lines = $this->journalOf($rank);
        $frenchLines = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        $name = sprintf('Player %d', $seat + 1);
        self::assertCount(1, $lines, sprintf('rank %d', $rank));
        self::assertSame(
            ['main.play_character', ['subject' => $name, 'cost' => $cost, 'number' => $number, 'cardname' => $english]],
            [$lines[0]['key'], $lines[0]['params']],
        );
        self::assertSame(sprintf('%s play %s (%d)', $name, $english, $cost), $lines[0]['text']);
        self::assertSame(sprintf('%s joue %s (%d)', $name, $french, $cost), $frenchLines[0]['text']);
    }

    /** The one card of `$seat` that went from its hand to its Character area, else null. */
    private function placed(GameState $before, GameState $after, int $seat): ?string
    {
        $placed = array_values(array_intersect(
            $before->seat($seat)->zone(ZoneKind::Hand)->ids(),
            $after->seat($seat)->zone(ZoneKind::Character)->ids(),
        ));

        return 1 === count($placed) ? $placed[0] : null;
    }

    /**
     * What the game served, written only when asked (`ONEPIECE_STEP_MEASURE=1`) — the example of the fiche.
     *
     * @param array<string, int> $seen
     * @param array<int, mixed>  $example
     */
    private function example(array $seen, array $example): void
    {
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/play-character-example.json';
            $data = ['seen' => $seen, 'first' => $example];
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
    }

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
}

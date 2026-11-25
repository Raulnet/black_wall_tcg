<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.13 — the two facts of an attack in `projection.step` and `projection.journal`, on a CPU game played
 * through the Core's routes (seed 7, the game of the measures) and read rank by rank: every `declare_attack` serves
 * `rest` of its attacker, every `choose_attack_target` serves `attack`, without `partial`, the same for the spectator
 * and both seats; the lines `battle.declare_attack` and `battle.attack_target` in English and in French. A human's
 * attack, answered by `/action`, serves the same form. E5/4.13.1: each `declare_attack` offered carries `targets`.
 */
final class GameSessionOnePieceAttackTest extends WebTestCase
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

    public function test_every_attack_of_the_cpu_game_serves_its_two_moves_and_its_two_lines(): void
    {
        $last = $this->play();
        $seen = ['declare_attack' => 0, 'choose_attack_target' => 0, 'leader' => 0, 'character' => 0];
        $example = [];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            if (in_array($step['kind'], ['declare_attack', 'choose_attack_target'], true)) {
                $card = $this->fact($rank, $step, $before, $after);
                ++$seen[$step['kind']];
                if ('choose_attack_target' === $step['kind']) {
                    ++$seen[str_ends_with($card, '-c00') ? 'leader' : 'character'];
                }
                $example[$step['kind']] ??= [$rank => [
                    'spectator' => $step,
                    'seat' => $this->step($rank, (int) $step['seat']),
                    'opponent' => $this->step($rank, 1 - (int) $step['seat']),
                    'journal' => $this->journalOf($rank),
                ]];
            }
            $before = $after;
            $this->entityManager()->clear();
        }

        self::assertSame(18, $seen['declare_attack'], 'seed 7: 18 attacks');
        self::assertSame(18, $seen['choose_attack_target']);
        self::assertGreaterThan(0, $seen['character'], 'a Character attacked');
        $this->example($seen, $example);
    }

    /** A human's attack answered by `/action`: the same two moves and the same two lines as a CPU's. */
    public function test_a_human_attack_serves_the_form_of_a_cpu_attack(): void
    {
        $this->id = $this->create();
        $projection = $this->untilAnAttack();
        $attacker = substr($this->first($projection, 'declare_attack:'), strlen('declare_attack:'));

        $declared = $this->act((int) $projection['sequence'], 'declare_attack:' . $attacker);
        self::assertSame(['declare_attack', 0], [$declared['step']['kind'], $declared['step']['seat']]);
        self::assertSame([['kind' => 'rest', 'seat' => 0, 'cards' => [$attacker]]], $declared['step']['moves']);
        self::assertArrayNotHasKey('partial', $declared['step']);
        self::assertSame('battle.declare_attack', $declared['journal'][count($declared['journal']) - 1]['key']);

        $target = substr($this->first($declared, 'attack_target:'), strlen('attack_target:'));
        $aimed = $this->act((int) $declared['sequence'], 'attack_target:' . $target);
        $attack = [['kind' => 'attack', 'attacker' => $attacker, 'target' => $target]];
        self::assertSame(['choose_attack_target', 0, $attack], [$aimed['step']['kind'], $aimed['step']['seat'],
            $aimed['step']['moves']]);
        self::assertArrayNotHasKey('partial', $aimed['step']);
        foreach ([null, 1] as $reader) {
            self::assertSame($aimed['step'], $this->step((int) $aimed['sequence'], $reader), (string) $reader);
        }
        self::assertSame('battle.attack_target', $aimed['journal'][count($aimed['journal']) - 1]['key']);
    }

    /**
     * E5/4.13.1, ADR 0384 — the human's `main` serves, with each `declare_attack`, the targets the `attack_target`
     * request offers once that attacker is declared (read on the engine, nothing written); the identifier is the one
     * the offer derives; no other action carries `targets`; the other seat and the spectator are served no offer.
     */
    public function test_each_attacker_offered_carries_the_targets_its_declaration_will_offer(): void
    {
        $this->id = $this->create();
        $projection = $this->untilAnAttack();
        $engine = static::getContainer()->get(OnePieceEngine::class);
        \assert($engine instanceof OnePieceEngine);
        $state = $this->state((int) $projection['sequence']);
        $attacks = 0;
        foreach ($projection['legalActions'] as $action) {
            if ('declare_attack' !== $action['kind']) {
                self::assertArrayNotHasKey('targets', $action, $action['id']);
                continue;
            }
            ++$attacks;
            self::assertSame('declare_attack:' . $action['designates'][0], $action['id']);
            $ruling = $engine->referee()->answer(new LiveGame($state), 0, $action['id']);
            self::assertTrue($ruling->verdict->isAccepted(), $action['id']);
            $offer = $engine->referee()->offer($ruling->game);
            self::assertSame('attack_target', $offer?->request->kind->value);
            $targets = array_map(static fn (LegalAction $one): string => $one->designates[0], $offer->actions);
            self::assertSame($targets, $action['targets'], $action['id']);
        }
        self::assertGreaterThan(0, $attacks);
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) { // the example of the fiche
            $path = dirname(__DIR__, 2) . '/var/onepiece/attack-targets-example.json';
            $data = ['sequence' => $projection['sequence'], 'legalActions' => $projection['legalActions']];
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
        foreach ([1, null] as $reader) {
            $snapshot = $this->snapshot((int) $projection['sequence']);
            $other = $this->projector()->project($this->session(), $snapshot, $reader);
            self::assertSame([], $other['legalActions'], (string) $reader);
        }
        self::assertSame((int) $projection['sequence'], $this->latest(), 'reading the targets wrote no rank');
    }

    /**
     * One fact of an attack: its one move, the same for every reader, and its line in both languages.
     *
     * @param array<string, mixed> $step
     *
     * @return string the card its line names
     */
    private function fact(int $rank, array $step, GameState $before, GameState $after): string
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        $battle = $after->battle;
        self::assertNotNull($battle, $at);
        $declare = 'declare_attack' === $step['kind'];
        $moves = $declare
            ? [['kind' => 'rest', 'seat' => $seat, 'cards' => [$battle->attacker]]]
            : [['kind' => 'attack', 'attacker' => $battle->attacker, 'target' => $battle->target]];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame($moves, $step['moves'], $at);
        self::assertSame($step, $this->step($rank, $seat), $at);
        self::assertSame($step, $this->step($rank, 1 - $seat), $at);
        $card = $declare ? $battle->attacker : (string) $battle->target;
        $number = ($before->seat(0)->cardsById() + $before->seat(1)->cardsById())[$card]->cardNumber;
        $this->line($rank, $seat, $declare, $number);

        return $card;
    }

    private function line(int $rank, int $seat, bool $declare, string $number): void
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
        $key = $declare ? 'battle.declare_attack' : 'battle.attack_target';
        self::assertCount(1, $lines, sprintf('rank %d', $rank));
        self::assertSame(
            [$key, ['subject' => $name, 'number' => $number, 'cardname' => $english]],
            [$lines[0]['key'], $lines[0]['params']],
        );
        self::assertSame(sprintf($declare ? '%s attack with %s' : '%s target %s', $name, $english), $lines[0]['text']);
        self::assertSame(
            sprintf($declare ? '%s attaque avec %s' : '%s vise %s', $name, $french),
            $frenchLines[0]['text'],
        );
    }

    /**
     * What the game served, written only when asked (`ONEPIECE_STEP_MEASURE=1`) — the example of the fiche.
     *
     * @param array<string, int>   $seen
     * @param array<string, mixed> $example
     */
    private function example(array $seen, array $example): void
    {
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/attack-example.json';
            $data = ['seen' => $seen, 'first' => $example];
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
    }

    /** The CPU game of seed 7 to its end: its last rank. */
    private function play(): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'cpu'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], self::SEED);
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

    /** A human at seat 0 (the red list), a CPU at seat 1. */
    private function create(): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'human'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], self::SEED);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /**
     * Plays on until the human's `main` offers an attack: the CPU advanced, any other request of the human answered by
     * its passing action (end the main phase, no block, no counter), else its first.
     *
     * @return array<string, mixed> the projection that offers `declare_attack`
     */
    private function untilAnAttack(): array
    {
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
        $content = (string) $this->client->getResponse()->getContent();
        $projection = ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
        for ($moves = 0; $moves < 600 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            if ('' !== $this->first($projection, 'declare_attack:')) {
                return $projection;
            }
            $next = array_values(array_intersect(['end_main_phase', 'no_block', 'no_counter'], $actions))[0]
                ?? $actions[0];
            $projection = $this->act((int) $projection['sequence'], $next);
        }

        self::fail('No attack offered to the human.');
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
        $body = $this->send(sprintf('/api/sessions/%d/action', $this->id), ['seq' => $sequence, 'actionId' => $actionId]);
        self::assertTrue($body['success'] ?? false, $actionId . ': ' . json_encode($body));

        return $body['data'];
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

    private function latest(): ?int
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository->findLatest($this->session())?->getSequence();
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

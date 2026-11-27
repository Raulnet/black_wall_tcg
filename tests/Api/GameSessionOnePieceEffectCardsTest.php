<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.20 — the cards an effect moves, on the CPU game of the seed 7 played through the Core's routes and
 * read rank by rank: every rank an effect's card moves say in full is not `partial`; each card move is served to each
 * seat as it may see it — a card it does not see by its place, `hidden: true`, never by its identity —, and to a
 * reader without a seat by its identity; each line is written in English and in French, a card named only when public.
 * The reasons this game does not play are each read in `EffectCardsTest`.
 */
final class GameSessionOnePieceEffectCardsTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    /** The lines of the cards an effect moves, `%s` the subject then the card or the count — English, French. */
    private const array TEXTS = [
        'effect.draw' => ['%s draw %s', '%s pioche %s'],
        'effect.discard' => ['%s trash %s from hand', '%s défausse %s de sa main'],
        'effect.mill' => ['%s trash %s from the deck', '%s défausse %s du deck'],
        'effect.search' => ['%s add %s from the deck to hand', '%s ajoute %s du deck à sa main'],
        'effect.to_deck_count' => ['%s place %s in the deck', '%s place %s dans le deck'],
        'effect.to_hand' => ['%2$s returns to hand', '%2$s retourne en main'],
        'effect.to_deck' => ['%2$s goes to the deck', '%2$s va dans le deck'],
        'effect.play' => ['%s play %s by an effect', '%s joue %s par un effet'],
        'effect.ko' => ['%2$s is K.O.\'d', '%2$s est mis K.O.'],
        'effect.trash' => ['%2$s is trashed', '%2$s est défaussé'],
        'effect.reveal' => ['%s reveal %s', '%s révèle %s'],
        'effect.life_add' => ['%s add 1 card to Life', '%s ajoute 1 carte à sa Vie'],
        'effect.life_take' => ['%s take 1 Life card', '%s prend 1 carte de Vie'],
    ];

    public function test_the_cards_an_effect_moves_are_served_to_each_reader_with_their_line_in_both_languages(): void
    {
        $id = $this->create();
        $last = $this->advance($id);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        [$keys, $ranks, $example] = [[], [], null];
        for ($rank = 1; $rank <= $last; ++$rank) {
            $this->entityManager()->clear();
            $english = $this->movedLines($this->projection($id, $rank, null)['journal'], $rank);
            if ([] === $english) {
                continue;
            }
            $step = $this->projection($id, $rank, null)['step'];
            self::assertArrayNotHasKey('partial', $step, 'rank ' . $rank);
            self::assertSame('imposed', $step['kind']);
            $french = $switcher->runWithLocale('fr', fn (): array => $this->movedLines(
                $this->projection($id, $rank, null)['journal'],
                $rank,
            ));
            foreach ($english as $index => $line) {
                $keys[$line['key']] = true;
                self::assertSame(self::sentence($line, 0), $line['text'], 'rank ' . $rank);
                self::assertSame(self::sentence($french[$index], 1), $french[$index]['text'], 'rank ' . $rank);
            }
            $served = ['none' => $step['moves']];
            foreach ([0, 1] as $viewer) {
                $served['seat' . $viewer] = $this->projection($id, $rank, $viewer)['step']['moves'];
                $this->assertMasked($served['seat' . $viewer], $viewer, $rank);
            }
            $ranks[] = $rank;
            $example ??= ['rank' => $rank, 'served' => $served, 'en' => $english, 'fr' => $french];
        }
        self::assertNotSame([], $ranks);
        ksort($keys);
        $this->measure(array_keys($keys), $ranks, $example);
    }

    /**
     * The card moves `$viewer` is served: a card that lands in a hand, a deck or a Life of the other seat is its place,
     * `hidden: true`; any other by its identity.
     *
     * @param list<array<string, mixed>> $moves
     */
    private function assertMasked(array $moves, int $viewer, int $rank): void
    {
        foreach ($moves as $move) {
            if ('move' !== $move['kind']) {
                continue;
            }
            $secret = in_array($move['to']['zone'], ['hand', 'deck', 'life'], true);
            if ($viewer === $move['to']['seat'] && $secret && 'hand' !== $move['to']['zone']) {
                continue; // a card its owner placed face down: OnePieceHiddenCards says whether it sees it
            }
            $hidden = $viewer !== $move['to']['seat'] && $secret;
            self::assertSame($hidden, true === ($move['hidden'] ?? false), sprintf('rank %d seat %d', $rank, $viewer));
            self::assertMatchesRegularExpression(
                $hidden ? '/^s\d-(hand|deck|life)-\d\d$/' : '/^s\d-c\d\d$/',
                $move['card'],
                sprintf('rank %d seat %d', $rank, $viewer),
            );
        }
    }

    /** @param array<string, mixed> $line */
    private static function sentence(array $line, int $language): string
    {
        $params = $line['params'];
        $count = $params['count'] ?? null;
        $what = null === $count ? (string) ($params['cardname'] ?? '') : sprintf(
            '%d %s',
            $count,
            [['card', 'cards'], ['carte', 'cartes']][$language][1 === $count ? 0 : 1],
        );

        return sprintf(self::TEXTS[$line['key']][$language], $params['subject'] ?? '', $what);
    }

    /**
     * @param list<array<string, mixed>> $journal
     *
     * @return list<array<string, mixed>> the lines of the cards an effect moves that `$rank` wrote
     */
    private function movedLines(array $journal, int $rank): array
    {
        return array_values(array_filter($journal, static fn (array $line): bool => $rank === $line['sequence']
            && isset(self::TEXTS[$line['key']])));
    }

    /**
     * The measure of the fiche and its real example, written only when asked (`ONEPIECE_CARDS_MEASURE=1`).
     *
     * @param list<string>              $keys
     * @param list<int>                 $ranks
     * @param array<string, mixed>|null $example
     */
    private function measure(array $keys, array $ranks, ?array $example): void
    {
        if ('1' !== getenv('ONEPIECE_CARDS_MEASURE')) {
            return;
        }
        $directory = dirname(__DIR__, 2) . '/var/onepiece/';
        file_put_contents($directory . 'effect-cards-game.json', json_encode(['seed' => self::SEED, 'keys' => $keys,
            'ranks' => $ranks]) . "\n");
        file_put_contents($directory . 'effect-cards-example.json', json_encode($example, JSON_PRETTY_PRINT) . "\n");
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

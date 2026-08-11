<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * La Base d'un joueur, telle que la projection la sépare : les runes d'un côté, les permanents
 * de l'autre.
 *
 * **C'est le seul endroit du projet où « cette carte est une rune » est décidé pour le plateau**,
 * et c'est la raison d'être de ce test. 107.1.c met les deux dans la même zone et un
 * `CardInstance` ne porte pas de type : la réponse vient de la classification `rune` du corpus,
 * donc d'une base de données, donc d'un test qui la traverse. Un `filter()` écrit dans le
 * navigateur aurait la même apparence et rien pour le vérifier.
 *
 * Aucune entité n'est persistée : `project()` lit une session et un instantané, il n'écrit rien.
 */
final class RiftboundSessionProjectionBaseTest extends KernelTestCase
{
    public function test_a_channeled_rune_is_served_apart_from_the_permanents(): void
    {
        [$rune, $other] = $this->twoCards();

        $board = Boardgame::newDuel('m-base', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->base->add($this->instance($rune->getOriginId(), 'r1', exhausted: true));
        $board->player(0)->base->add($this->instance($other->getOriginId(), 'p1'));

        $seat = $this->project($board)['seats'][0];

        self::assertCount(1, $seat['runes'], 'la rune, et elle seule');
        self::assertSame($rune->getOriginId(), $seat['runes'][0]['cardId']);
        self::assertTrue($seat['runes'][0]['exhausted'], '415.1.a — l’état est celui de l’instance');
        self::assertNotEmpty($seat['runes'][0]['domains'], 'le domaine, sur quoi le tri s’appuie');

        self::assertCount(1, $seat['permanents'], 'le reste de la Base');
        self::assertSame($other->getOriginId(), $seat['permanents'][0]['cardId']);
    }

    /**
     * Une carte que le corpus ne connaît pas n'est pas une rune : elle n'a aucune
     * classification, et la ranger dans les runes serait deviner. C'est le pendant du choix de
     * `RiftboundHandView`, qui décrit une carte inconnue plutôt que de refuser — l'écran reste
     * jouable, et la carte se voit là où elle est.
     */
    public function test_an_unknown_card_is_not_taken_for_a_rune(): void
    {
        $board = Boardgame::newDuel('m-unknown', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->base->add($this->instance('pas-dans-le-corpus', 'x1'));

        $seat = $this->project($board)['seats'][0];

        self::assertSame([], $seat['runes']);
        self::assertCount(1, $seat['permanents']);
    }

    /** Rule 416 — le compteur existe, il vaut zéro, et il le dit. Voir `Boardgame::$recycledRunes`. */
    public function test_the_recycled_tally_is_served_and_reads_zero(): void
    {
        $board = Boardgame::newDuel('m-tally', 'Alice', 'Bo', rngSeed: 7);

        self::assertSame(0, $this->project($board)['seats'][0]['recycledRunes']);

        $board->recordRecycledRunes(0, 2);

        self::assertSame(2, $this->project($board)['seats'][0]['recycledRunes']);
    }

    /**
     * @return array<string, mixed>
     */
    private function project(Boardgame $board): array
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())->setSequence(0)->setState($state);

        return $projection->project(new GameSession(), $snapshot, 0);
    }

    private function instance(?string $cardId, string $suffix, bool $exhausted = false): CardInstance
    {
        return new CardInstance(
            'p0:'.$suffix,
            (string) $cardId,
            0,
            0,
            ZoneId::Base,
            $exhausted,
        );
    }

    /**
     * Une vraie rune du corpus, et une carte qui n'en est pas une.
     *
     * Les deux sont lues en base plutôt qu'écrites ici : c'est la classification du corpus qui
     * fait foi, et une carte inventée ne prouverait que ce que le test a inventé.
     *
     * @return array{CardRiftbound, CardRiftbound}
     */
    private function twoCards(): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        // `unit` plutôt que « n'importe quoi qui ne soit pas une rune » : une unité EST un
        // permanent (107.1.c), donc le test compare deux cartes réelles et nommées, pas une
        // carte et son complément.
        $rune = $this->oneCard($entityManager, 'rune');
        $other = $this->oneCard($entityManager, 'unit');

        if ($rune === null || $other === null) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }

        return [$rune, $other];
    }

    private function oneCard(EntityManagerInterface $entityManager, string $type): ?CardRiftbound
    {
        $cards = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 't')
            ->where('t.originId = :type')
            ->setParameter('type', $type)
            ->orderBy('c.originId', 'ASC')->setMaxResults(1)
            ->getQuery()->getResult();

        return $cards[0] ?? null;
    }
}

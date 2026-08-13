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
 * Ce que la projection sert **parce qu'un écran l'affiche enfin** — la task-11.
 *
 * Deux champs, et le premier est le seul qui touche au masquage : le **contenu du Trash**. La
 * task-04 l'avait volontairement rétréci à un compte, en écrivant pourquoi — « le contenu arrivera
 * avec l'écran qui l'affiche ; servir une liste que personne ne rend serait un champ dont rien ne
 * vérifierait la forme ». Ce test est ce qui la vérifie.
 *
 * **Le point qui compte est qu'il sorte pour les DEUX sièges.** 108.2.d fait du Trash de l'information
 * publique : le masquer pour le siège d'en face ne serait pas de la prudence, ce serait une règle
 * inventée. Un test qui n'aurait regardé que le siège du lecteur aurait laissé passer exactement
 * l'erreur qu'on craint ici, puisque `hand` — juste à côté dans la même méthode — est masquée, elle.
 *
 * Aucune entité n'est persistée : `project()` lit une session et un instantané, il n'écrit rien.
 */
final class RiftboundSessionProjectionPublicZonesTest extends KernelTestCase
{
    /**
     * 108.2.d — le Trash est public, donc il sort en entier, pour les deux sièges.
     */
    public function test_the_trash_is_served_in_full_for_both_seats(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-trash', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 't1'));
        $board->player(1)->trash->add($this->instance($card->getOriginId(), 't2', owner: 1));
        $board->player(1)->trash->add($this->instance($card->getOriginId(), 't3', owner: 1));

        $seats = $this->project($board)['seats'];

        self::assertCount(1, $seats[0]['trash'], 'le sien');
        self::assertCount(2, $seats[1]['trash'], '108.2.d — et celui d’en face, qui est public');

        self::assertSame($card->getOriginId(), $seats[1]['trash'][0]['cardId']);
        self::assertSame(
            $card->getName(),
            $seats[1]['trash'][0]['name'],
            'décrit par le serveur : un nom de carte n’est pas quelque chose que le navigateur assemble',
        );
    }

    /**
     * `trashCount` reste, à côté du contenu.
     *
     * Ce n'est pas une redondance : la case du plateau affiche un compte sans jamais ouvrir la
     * liste, et le jour où le contenu serait paginé, le compte resterait la seule réponse exacte à
     * « combien ». Les deux doivent s'accorder, et rien d'autre ne le dirait.
     */
    public function test_the_count_and_the_content_agree(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-count', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 't1'));
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 't2'));

        $seat = $this->project($board)['seats'][0];

        self::assertSame(2, $seat['trashCount']);
        self::assertCount($seat['trashCount'], $seat['trash']);
    }

    /**
     * Un Trash vide est une liste vide, jamais `null`.
     *
     * Même distinction que le Rune Pool qui « affiche 0, jamais — » (§12.9) : `null` dirait
     * « inconnu » là où la réponse est connue et vaut « rien ».
     */
    public function test_an_empty_trash_is_an_empty_list(): void
    {
        $board = Boardgame::newDuel('m-empty', 'Alice', 'Bo', rngSeed: 7);

        self::assertSame([], $this->project($board)['seats'][0]['trash']);
        self::assertSame(0, $this->project($board)['seats'][0]['trashCount']);
    }

    /**
     * 194.3 — le seuil de victoire, servi par la projection.
     *
     * L'écran en tire la longueur de la piste de score. Il vit aussi dans le snapshot, et c'est
     * exactement la raison de ce champ : ce que la projection sait dire, l'écran ne le lit plus
     * dans `state` (`.agent/roadmap.md`, « le masquage s'arrête à projection »). 194.3.a le rend
     * altérable, donc la valeur est **lue** et jamais écrite en dur côté navigateur.
     */
    public function test_the_victory_score_is_served(): void
    {
        $board = Boardgame::newDuel('m-victory', 'Alice', 'Bo', rngSeed: 7);

        self::assertSame(
            $board->victoryScore,
            $this->project($board)['victoryScore'],
            'la valeur du plateau, pas une constante recopiée',
        );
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

    private function instance(?string $cardId, string $suffix, int $owner = 0): CardInstance
    {
        return new CardInstance(
            sprintf('p%d:%s', $owner, $suffix),
            (string) $cardId,
            $owner,
            $owner,
            ZoneId::Trash,
        );
    }

    /**
     * Une carte réelle du corpus, lue en base : une carte inventée ne prouverait que ce que le
     * test a inventé, et c'est justement la résolution par le corpus qu'on vérifie ici.
     */
    private function aCard(): CardRiftbound
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $card = $entityManager->getRepository(CardRiftbound::class)
            ->createQueryBuilder('c')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        self::assertInstanceOf(CardRiftbound::class, $card, 'le corpus doit être chargé (make db-test)');

        return $card;
    }
}

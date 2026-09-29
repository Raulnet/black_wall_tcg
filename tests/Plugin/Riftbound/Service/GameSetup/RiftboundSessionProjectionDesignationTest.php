<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Une candidate servie est TROUVABLE** (task-173) — ce que la désignation du navigateur
 * (`public/js/session/designate.js` `#une-seule-designation`) suppose de la projection.
 *
 * Le navigateur ne demande jamais d'où vient une candidate : il cherche le nœud qui porte son
 * `instanceId`. Ce test tient la moitié serveur de ce contrat pour les trois surfaces dont une
 * candidate peut venir sans être une unité — le carton d'un Battlefield (355.9, « *choose a
 * battlefield* »), le Legend de la Legend Zone et une carte du Trash (355.9.a, 416.6) : chacune
 * sert l'instance que la 355.8 ou la 422.1.a désignera. Une surface qui la perdrait laisserait
 * une candidate servie sans aucun nœud, et la question passerait en silence au panneau des
 * réponses au lieu d'être marquée là où la carte est dessinée.
 *
 * Deux questions qu'AUCUNE liste du corpus n'atteint aujourd'hui y trouvent leur garde : un
 * Legend en cible (`Royal Entourage`, SFD) et un item de la Chain — le reste est éprouvé dans le
 * navigateur (`tests/js/e2e/session-designate.spec.js`).
 */
final class RiftboundSessionProjectionDesignationTest extends KernelTestCase
{
    public function test_every_surface_a_candidate_comes_from_serves_its_instance(): void
    {
        $card = (string) $this->aCard()->getOriginId();

        $board = Boardgame::newDuel('m-designate', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->legendZone->add(new CardInstance('p0:legend:0', $card, 0, 0, ZoneId::LegendZone));
        $board->player(1)->trash->add(new CardInstance('p1:trash:0', $card, 1, 1, ZoneId::Trash));
        $board->setBattlefields([
            new Battlefield(new CardInstance('p0:field:0', $card, 0, 0, ZoneId::Battlefield)),
        ]);

        $projection = $this->project($board);

        self::assertSame('p0:legend:0', $projection['seats'][0]['legend']['instanceId'], 'la Legend Zone');
        self::assertSame('p0:field:0', $projection['battlefields'][0]['card']['instanceId'], 'le carton du lieu');
        self::assertSame('p1:trash:0', $projection['seats'][1]['trash'][0]['instanceId'], 'le Trash d’en face');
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

        return $projection->project(new GameSession(), (new GameSnapshot())->setSequence(0)->setState($state), 0);
    }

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

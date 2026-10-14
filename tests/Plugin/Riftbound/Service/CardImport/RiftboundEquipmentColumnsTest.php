<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\CardImport;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Les deux colonnes que la 150.2 donne aux Equipment arrivent **en base**, et pas seulement dans
 * la carte normalisée : `might_bonus` (règle 137) et `effect_text` (règle 136).
 *
 * Ce test lit la base construite par `make db-test`, donc il constate ce que
 * `riftbound:game:create` a réellement écrit — c'est le seul endroit où un `setMightBonus()`
 * oublié dans l'importeur se verrait. Les deux cartes choisies séparent les deux champs, que
 * rien n'oblige à aller ensemble :
 *
 * - `B.F. Sword` — un Might Bonus de +3, **aucun** Effect Text ;
 * - `Eye of the Herald` — un Might Bonus de **+0** (137.2 : « *can be +0* ») et un Effect Text.
 *
 * Le second est le piège de la paire : un import qui traiterait `0` comme « pas de valeur »
 * rendrait `null` et effacerait six cartes du corpus sans qu'aucun compte total ne bouge.
 */
final class RiftboundEquipmentColumnsTest extends KernelTestCase
{
    public function testAnEquipmentWithoutEffectTextStillCarriesItsMightBonus(): void
    {
        $card = $this->card('sfd-161-221');

        self::assertSame('B.F. Sword', $card->getName());
        self::assertSame(3, $card->getMightBonus());
        self::assertNull($card->getEffectText());
    }

    public function testAZeroMightBonusIsAValueAndTheEffectTextIsStored(): void
    {
        $card = $this->card('sfd-153-221');

        self::assertSame('Eye of the Herald', $card->getName());
        self::assertSame(0, $card->getMightBonus(), '137.2 — un bonus +0 est une valeur, jamais null.');
        self::assertSame(
            'When I move, play a 1 :rb_might: Recruit unit token here.',
            $card->getEffectText(),
        );
    }

    /**
     * Une carte ordinaire répond `null` aux deux. Sans ce contrôle, un importeur qui écrirait `0`
     * partout passerait les deux tests ci-dessus.
     */
    public function testACardThatIsNotAnEquipmentCarriesNeither(): void
    {
        $card = $this->card('ogn-005-298');

        self::assertNull($card->getMightBonus());
        self::assertNull($card->getEffectText());
    }

    /**
     * Le compte sur toute la base, pour la raison que `RiftboundCorpusLegalityTest` donne de son
     * côté : trois cartes nommées prouvent que la lecture marche, jamais qu'aucune quatrième n'a
     * été perdue en chemin.
     */
    public function testTheWholeImportedCorpusCarriesTheExpectedCounts(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $withBonus = (int) $entityManager->createQuery(
            'SELECT COUNT(c.id) FROM ' . CardRiftbound::class . ' c WHERE c.mightBonus IS NOT NULL',
        )->getSingleScalarResult();

        $withEffectText = (int) $entityManager->createQuery(
            'SELECT COUNT(c.id) FROM ' . CardRiftbound::class . ' c WHERE c.effectText IS NOT NULL',
        )->getSingleScalarResult();

        // **42 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        // **43 le 2026-10-14 : `rad-123-167` (Protector's Shield, [Quick-Draw] + [Equip]), parmi les 27 cartes qui complètent la galerie de Radiance.**
        self::assertSame(43, $withBonus);
        self::assertSame(34, $withEffectText);
    }

    private function card(string $originId): CardRiftbound
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $card = $entityManager->getRepository(CardRiftbound::class)->findOneBy(['originId' => $originId]);
        self::assertInstanceOf(CardRiftbound::class, $card, "Card {$originId} is not in the test database.");

        return $card;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Kpi;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * La facette **imprimée** du KPI 21 : le Might Bonus des Equipment (règle 137).
 *
 * Les trois autres facettes de ce KPI lisent du texte ; celle-ci lit un nombre sur le carton,
 * comme le KPI 18 lit `might`. Ce que le test tient, et qui est le point entier de la facette :
 *
 * - **elle compte carte par carte**, jamais une estimation. Le deck monté ici est celui du
 *   contrôle de la task-20 (`Azir Emperor Of The Sands Germany Rocklho`), reconstruit à partir de
 *   ses six Equipment réels, et le total attendu est posé exemplaire par exemplaire :
 *   3×(+3) + 3×(+1) + 3×(+1) + 3×(+0) + 3×(+1) + 1×(+1) = **19** pour **16 exemplaires** ;
 * - **`+0` est une valeur** (137.2) : `Eye of the Herald` compte trois exemplaires dans `copies`
 *   et rien dans `bonusTotal`, et il apparaît dans `byBonus` sous la clef `0`. Une facette qui le
 *   traiterait comme « pas d'Equipment » perdrait trois cartes du deck ;
 * - **elle ne s'additionne PAS au Might imprimé.** La 435.1.d module le Top-Most Card : un bonus
 *   se porte, il ne se pose pas. Ce deck-ci le montre à l'extrême — `unitCopies` **1** pour
 *   16 Equipment —, et un KPI qui aurait sommé aurait annoncé un Might que ce deck ne peut
 *   atteindre qu'en fabriquant des tokens. `printedMight` est donc vérifié inchangé dans le même
 *   test, sinon rien ne dirait que la séparation tient.
 */
final class RiftboundEquipmentBonusKpiTest extends KernelTestCase
{
    /** Les six Equipment du deck de contrôle, avec leur nombre d'exemplaires au main deck. */
    private const EQUIPMENT = [
        'sfd-161-221' => 3, // B.F. Sword,        +3
        'sfd-042-221' => 3, // Brutalizer,        +1
        'sfd-033-221' => 3, // Doran's Shield,    +1
        'sfd-153-221' => 3, // Eye of the Herald, +0
        'unl-039-219' => 3, // Soul Sword,        +1
        'ven-027-166' => 1, // Hand Hammer,       +1
    ];

    public function testTheFacetCountsEveryPrintedMightBonusCopyByCopy(): void
    {
        $facet = $this->analyse()->combatModifiers['equipment'];

        self::assertSame(16, $facet['copies']);
        self::assertSame(6, $facet['cards']);
        self::assertSame(19, $facet['bonusTotal']);
        self::assertSame([0 => 3, 1 => 10, 3 => 3], $facet['byBonus']);
    }

    /**
     * La séparation d'avec le KPI 18, tenue par le même montage : le deck n'a **aucune** unité
     * imprimée, donc `printedMight` vaut 0 malgré ses 19 points de bonus. Additionner les deux
     * aurait affiché 19 de Might sur un plateau qui ne peut rien porter.
     */
    public function testTheBonusNeverLeaksIntoThePrintedMight(): void
    {
        $combat = $this->analyse()->combatModifiers;

        self::assertSame(0, $combat['unitCopies']);
        self::assertSame(0, $combat['printedMight']);
        self::assertSame(0, $combat['attackMight']);
        self::assertSame(19, $combat['equipment']['bonusTotal']);
    }

    /** Un deck sans Equipment répond zéro partout, et `byBonus` est vide plutôt qu'absent. */
    public function testADeckWithoutEquipmentAnswersZero(): void
    {
        $deck = $this->deck(['ogn-005-298' => 3]);

        $facet = $this->analyseDeck($deck)->combatModifiers['equipment'];

        self::assertSame(0, $facet['copies']);
        self::assertSame(0, $facet['cards']);
        self::assertSame(0, $facet['bonusTotal']);
        self::assertSame([], $facet['byBonus']);
    }

    private function analyse(): DeckAnalyseResult
    {
        return $this->analyseDeck($this->deck(self::EQUIPMENT));
    }

    private function analyseDeck(Deck $deck): DeckAnalyseResult
    {
        $analyse = static::getContainer()->get(RiftboundDeckAnalyse::class);
        \assert($analyse instanceof RiftboundDeckAnalyse);

        return $analyse->analyse($deck);
    }

    /**
     * @param array<string, int> $cards originId => exemplaires
     */
    private function deck(array $cards): Deck
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $repository = $entityManager->getRepository(CardRiftbound::class);

        $deck = new Deck();
        $deck->setName('task-20 equipment facet');

        foreach ($cards as $originId => $quantity) {
            $card = $repository->findOneBy(['originId' => $originId]);
            self::assertInstanceOf(CardRiftbound::class, $card, "Card {$originId} is not in the test database.");

            $deck->setGame($card->getGame());

            $deckCard = new DeckCard();
            $deckCard->setCard($card);
            $deckCard->setQuantity($quantity);
            $deckCard->setSection('main');
            $deck->addDeckCard($deckCard);
        }

        return $deck;
    }
}

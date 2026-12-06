<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Entity;

use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use PHPUnit\Framework\TestCase;

/**
 * The Sell Tag accessor — cyberpunk E5/1.2: `isEddiable()` reads the printed Sell Tag (3.12.1) the import writes, the
 * same value `characteristics()` gives, and the rule it cites is read in the rulebook.
 */
final class CardCyberpunkTest extends TestCase
{
    private const RULEBOOK = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/'
        . 'RULE_Cyberpunk_TCG_EN_2026.md';

    public function testACardPrintsNoSellTagUntilTheImportSaysSo(): void
    {
        $card = new CardCyberpunk();

        self::assertFalse($card->isEddiable());
        self::assertSame($card->characteristics()['eddiable'], $card->isEddiable());
    }

    public function testTheAccessorReadsWhatTheImportWrites(): void
    {
        $sellable = (new CardCyberpunk())->setCharacteristics(['eddiable' => true]);
        $unsellable = (new CardCyberpunk())->setCharacteristics(['eddiable' => false]);

        self::assertTrue($sellable->isEddiable());
        self::assertFalse($unsellable->isEddiable());
        self::assertSame($sellable->characteristics()['eddiable'], $sellable->isEddiable());
    }

    public function testTheRuleItCitesIsTheSellTag(): void
    {
        $rulebook = file_get_contents(self::RULEBOOK);
        self::assertIsString($rulebook);

        self::assertMatchesRegularExpression('/^3\.12\.1 If a card in your hand has a “Sell Tag,”/m', $rulebook);
    }
}

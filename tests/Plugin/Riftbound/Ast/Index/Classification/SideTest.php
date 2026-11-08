<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use PHPUnit\Framework\TestCase;

/** Les trois côtés sont ceux qu'`InteractionIndexBuilder` écrit déjà, et chacun cite une règle de l'index. */
final class SideTest extends TestCase
{
    public function testTheVocabularyHasThreeCasesWithTheBuilderValues(): void
    {
        self::assertSame(
            ['self', 'opponent', 'either'],
            CaseValues::of(Side::class),
        );
        self::assertContains(InteractionIndexBuilder::SIDE_EITHER, CaseValues::of(Side::class));
    }

    public function testEachSideCitesAnIndexedRule(): void
    {
        foreach (Side::cases() as $side) {
            self::assertContains($side->rule(), RulebookNumbers::indexed(), $side->value);
        }
    }
}

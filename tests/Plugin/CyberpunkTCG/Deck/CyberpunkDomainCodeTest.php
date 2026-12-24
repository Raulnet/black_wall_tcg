<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDomainCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The domain code of three Legends, and a name that carries it (cyberpunk E12/5.0, ADR 0903). */
final class CyberpunkDomainCodeTest extends TestCase
{
    /** @param list<CyberpunkColor> $colors */
    #[DataProvider('codes')]
    public function testTheCodeIsTheDoubledColorThenTheOtherWhateverTheOrder(array $colors, string $code): void
    {
        [$a, $b, $c] = $colors;
        foreach ([[$a, $b, $c], [$a, $c, $b], [$b, $a, $c], [$b, $c, $a], [$c, $a, $b], [$c, $b, $a]] as $order) {
            self::assertSame($code, (string) CyberpunkDomainCode::of($order));
        }
    }

    /** @return iterable<string, array{list<CyberpunkColor>, string}> */
    public static function codes(): iterable
    {
        yield 'two and one' => [[CyberpunkColor::Yellow, CyberpunkColor::Red, CyberpunkColor::Yellow], 'yyr'];
        yield 'the doubled one first' => [[CyberpunkColor::Green, CyberpunkColor::Blue, CyberpunkColor::Blue], 'bbg'];
        yield 'three colors' => [[CyberpunkColor::Yellow, CyberpunkColor::Green, CyberpunkColor::Blue], 'bgy'];
        yield 'one color' => [[CyberpunkColor::Blue, CyberpunkColor::Blue, CyberpunkColor::Blue], 'bbb'];
    }

    public function testTheCodeNeedsThreeLegends(): void
    {
        $this->expectExceptionMessage('2 Légende(s) au lieu de 3');

        CyberpunkDomainCode::of([CyberpunkColor::Red, CyberpunkColor::Red]);
    }

    public function testANameReceivesTheCodeOnlyWhenNoWholeWordOfItIsTheCode(): void
    {
        $code = CyberpunkDomainCode::of([CyberpunkColor::Yellow, CyberpunkColor::Yellow, CyberpunkColor::Red]);

        foreach (['yyr', 'yyr_river', 'ola_yyr_jackie', 'YYR River', 'Deck (YYR)'] as $carries) {
            self::assertTrue($code->isIn($carries), $carries);
            self::assertSame($carries, $code->title($carries));
            self::assertSame($carries, $code->named($carries));
        }
        self::assertFalse($code->isIn('yyrs'));
        self::assertFalse($code->isIn('ÉYYR'));
        self::assertSame('Chrome Dome YYR', $code->title('Chrome Dome'));
        self::assertSame('chrome-dome-yyr', $code->named('chrome-dome'));
    }
}

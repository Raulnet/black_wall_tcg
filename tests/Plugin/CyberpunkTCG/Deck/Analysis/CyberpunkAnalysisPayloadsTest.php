<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkAnalysisPayloads;
use PHPUnit\Framework\TestCase;

/**
 * The merge of the families' payloads (cyberpunk E5/3.1): the order kept, an identifier published twice refused.
 */
final class CyberpunkAnalysisPayloadsTest extends TestCase
{
    public function testTheFamiliesAreMergedInTheirOrderNeverSorted(): void
    {
        $merged = CyberpunkAnalysisPayloads::merge([['zeta' => [1]], ['alpha' => [2], 'mu' => [3]]]);

        self::assertSame(['zeta' => [1], 'alpha' => [2], 'mu' => [3]], $merged);
    }

    public function testAnIdentifierPublishedByTwoFamiliesIsADefect(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('« legality »');

        CyberpunkAnalysisPayloads::merge([['legality' => [1]], ['legality' => [2]]]);
    }
}

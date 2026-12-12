<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native;

use App\Plugin\CyberpunkTCG\Native\CyberpunkOpsSerializer;
use PHPUnit\Framework\TestCase;

final class CyberpunkOpsSerializerTest extends TestCase
{
    public function testSerializeCardExtractsTriggers(): void
    {
        $ast = [
            'card' => ['slug' => '6th-street-recruits'],
            'lines' => [
                [
                    'index' => 0,
                    'status' => 'read',
                    'rule' => '10.16',
                    'ability' => [
                        'triggers' => [
                            ['event' => ['verbs' => ['steal']]],
                        ],
                    ],
                ],
                [
                    'index' => 1,
                    'status' => 'unparsed', // ignorée
                    'ability' => [],
                ],
            ],
        ];

        $ops = (new CyberpunkOpsSerializer())->serializeCard($ast);

        self::assertCount(1, $ops);
        self::assertSame('trigger', $ops[0]['op']);
        self::assertSame('steal', $ops[0]['event']);
        self::assertSame('6th-street-recruits', $ops[0]['card']);
        self::assertSame('10.16', $ops[0]['rule']);
    }

    public function testSerializeDeck(): void
    {
        $deck = [
            'card-a' => ['card' => ['slug' => 'card-a'], 'lines' => []],
            'card-b' => ['card' => ['slug' => 'card-b'], 'lines' => []],
        ];
        $out = (new CyberpunkOpsSerializer())->serializeDeck($deck);
        self::assertSame(['card-a', 'card-b'], array_keys($out));
    }
}

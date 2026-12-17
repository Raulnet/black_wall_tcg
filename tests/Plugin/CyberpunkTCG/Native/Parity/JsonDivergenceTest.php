<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Native\Parity\JsonDivergence;
use PHPUnit\Framework\TestCase;

/** Where two JSON texts first part — cyberpunk E11/1.6, the reading of a gap of parity. */
final class JsonDivergenceTest extends TestCase
{
    public function test_the_same_bytes_have_no_divergence(): void
    {
        self::assertNull(JsonDivergence::first('{"a":[1,{}]}', '{"a":[1,{}]}'));
    }

    public function test_a_value_is_named_by_its_path_with_both_values(): void
    {
        self::assertSame(
            ['path' => '$.state.payload.seats[1].hand[0]', 'php' => '"s1-m01"', 'rust' => 'absent'],
            JsonDivergence::first(
                '{"state":{"payload":{"seats":[{"hand":[]},{"hand":["s1-m01"]}]}}}',
                '{"state":{"payload":{"seats":[{"hand":[]},{"hand":[]}]}}}',
            ),
        );
    }

    public function test_the_first_divergence_in_document_order_wins(): void
    {
        self::assertSame(
            ['path' => '$.step.draws[1]', 'php' => '1', 'rust' => '7'],
            JsonDivergence::first('{"step":{"draws":[0,1]},"turn":3}', '{"step":{"draws":[0,7]},"turn":4}'),
        );
    }

    public function test_the_order_of_keys_and_an_empty_object_are_part_of_the_bytes(): void
    {
        self::assertSame(
            ['path' => '$', 'php' => 'clefs ["a","b"]', 'rust' => 'clefs ["b","a"]'],
            JsonDivergence::first('{"a":1,"b":2}', '{"b":2,"a":1}'),
        );
        self::assertSame(
            ['path' => '$.revealed', 'php' => '[]', 'rust' => '{}'],
            JsonDivergence::first('{"revealed":[]}', '{"revealed":{}}'),
        );
        self::assertSame(
            ['path' => '$.paid[1]', 'php' => '"s0-l2"', 'rust' => 'absent'],
            JsonDivergence::first('{"paid":["s0-l3","s0-l2"]}', '{"paid":["s0-l3"]}'),
        );
    }

    public function test_the_same_values_in_other_bytes_are_named_at_the_first_byte(): void
    {
        $divergence = JsonDivergence::first('{"to":"a\\/b"}', '{"to":"a/b"}');

        self::assertNotNull($divergence);
        self::assertSame('$', $divergence['path']);
        self::assertStringStartsWith('mêmes valeurs, octets différents à l\'octet 8', $divergence['php']);
    }
}

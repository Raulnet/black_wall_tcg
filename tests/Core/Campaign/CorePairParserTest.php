<?php

declare(strict_types=1);

namespace App\Tests\Core\Campaign;

use App\Core\Campaign\Service\CorePairParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CorePairParserTest extends TestCase
{
    private CorePairParser $parser;

    protected function setUp(): void
    {
        $this->parser = new CorePairParser();
    }

    public function testParseSinglePair(): void
    {
        $result = $this->parser->parse(['lux,garen']);
        self::assertSame([['deck1' => 'lux', 'deck2' => 'garen']], $result);
    }

    public function testParseIgnoresSpaces(): void
    {
        $result = $this->parser->parse(['lux, garen', 'lee_sin ,garen']);
        self::assertSame([
            ['deck1' => 'lux', 'deck2' => 'garen'],
            ['deck1' => 'lee_sin', 'deck2' => 'garen'],
        ], $result);
    }

    public function testParseEmptyList(): void
    {
        self::assertSame([], $this->parser->parse([]));
    }

    #[DataProvider('invalidPairs')]
    public function testParseInvalidThrows(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->parser->parse([$input]);
    }

    /** @return array<string, array{string}> */
    public static function invalidPairs(): array
    {
        return [
            'single name' => ['lux'],
            'empty second' => ['lux,'],
            'empty first' => [',garen'],
            'double comma' => ['lux,,garen'],
            'empty string' => [''],
        ];
    }
}

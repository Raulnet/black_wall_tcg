<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ArrayReader;

/**
 * Re-reads a list of strings from a fact payload, and THROWS on anything else — the stance of `ArrayReader`.
 */
#[Draft]
final class StringList
{
    /**
     * @param array<mixed> $data
     *
     * @return list<string>
     */
    public static function read(array $data, string $key): array
    {
        $list = ArrayReader::array($data, $key);
        if (!array_is_list($list)) {
            throw new \InvalidArgumentException(sprintf('Fact key "%s" must be a list.', $key));
        }

        return array_map(static function (mixed $item) use ($key): string {
            if (!is_string($item)) {
                throw new \InvalidArgumentException(sprintf('Fact key "%s" must list strings.', $key));
            }

            return $item;
        }, $list);
    }
}

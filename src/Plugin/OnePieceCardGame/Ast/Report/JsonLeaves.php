<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **The leaves of a decoded JSON document, by path** (one-piece E4/4.3, shared with the ledger of E4/4.3.1): what the
 * two tracked files compare to name what moved — `bySet.OP-01.withoutDiagnostic`, never « the file differs ».
 */
final class JsonLeaves
{
    /** @return array<string, string> path => the leaf, as JSON */
    public static function of(mixed $value, string $path = ''): array
    {
        if (!\is_array($value) || $value === []) {
            $leaf = json_encode($value, \JSON_UNESCAPED_UNICODE);

            // `?:` would turn the leaf `0` (the string "0", falsy) into `?`, as the coverage file's copy did.
            return [$path === '' ? '.' : $path => $leaf === false ? '?' : $leaf];
        }
        $leaves = [];
        foreach ($value as $key => $child) {
            $leaves += self::of($child, $path === '' ? (string) $key : "{$path}.{$key}");
        }

        return $leaves;
    }
}

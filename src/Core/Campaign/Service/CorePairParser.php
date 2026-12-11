<?php

declare(strict_types=1);

namespace App\Core\Campaign\Service;

use App\Core\Contract\PairParserInterface;

/**
 * Implémentation Core du parseur de paires — générique, aucun nom de jeu.
 */
final class CorePairParser implements PairParserInterface
{
    public function parse(array $raw): array
    {
        $pairs = [];
        foreach ($raw as $entry) {
            $parts = array_map('trim', explode(',', (string) $entry));
            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                throw new \InvalidArgumentException(sprintf(
                    'Invalid pair "%s" — expected "deck1,deck2" with both names non-empty.',
                    $entry
                ));
            }
            $pairs[] = ['deck1' => $parts[0], 'deck2' => $parts[1]];
        }
        return $pairs;
    }
}

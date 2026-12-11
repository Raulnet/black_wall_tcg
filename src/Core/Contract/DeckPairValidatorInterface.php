<?php

declare(strict_types=1);

namespace App\Core\Contract;

/**
 * **Valider qu'une paire de decks existe** — contrat Core, la résolution par nom est du ressort du plugin.
 */
interface DeckPairValidatorInterface
{
    /**
     * @param array{deck1: string, deck2: string} $pair
     * @return array{deck1_id: int, deck2_id: int}
     * @throws \InvalidArgumentException si un deck n'existe pas
     */
    public function validate(array $pair): array;
}

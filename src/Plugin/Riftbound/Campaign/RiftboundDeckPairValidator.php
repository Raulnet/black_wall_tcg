<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Campaign;

use App\Core\Contract\DeckPairValidatorInterface;
use App\Repository\DeckRepository;

/**
 * Valide qu'une paire de decks existe en base (résolution par nom) — implémentation Riftbound.
 */
final class RiftboundDeckPairValidator implements DeckPairValidatorInterface
{
    public function __construct(
        private DeckRepository $deckRepository,
    ) {
    }

    public function validate(array $pair): array
    {
        $deck1 = $this->deckRepository->findOneBy(['name' => $pair['deck1']]);
        $deck2 = $this->deckRepository->findOneBy(['name' => $pair['deck2']]);

        if ($deck1 === null) {
            throw new \InvalidArgumentException(sprintf('Deck "%s" not found.', $pair['deck1']));
        }
        if ($deck2 === null) {
            throw new \InvalidArgumentException(sprintf('Deck "%s" not found.', $pair['deck2']));
        }

        return ['deck1_id' => $deck1->getId(), 'deck2_id' => $deck2->getId()];
    }
}

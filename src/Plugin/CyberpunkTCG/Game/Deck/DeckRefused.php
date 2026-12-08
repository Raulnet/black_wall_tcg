<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Deck;

/**
 * A deck list the engine cannot start a game with — cyberpunk E8/2.2. It carries EVERY fault found, never the first
 * only: a refusal is read once and fixed once.
 */
final class DeckRefused extends \DomainException
{
    /** @param non-empty-list<DeckFault> $faults */
    public function __construct(public readonly ?string $title, public readonly array $faults)
    {
        parent::__construct(sprintf(
            'The deck « %s » is refused: %s.',
            $title ?? '?',
            implode('; ', array_map(static fn (DeckFault $fault): string => $fault->describe(), $faults)),
        ));
    }

    /** @return list<string> the rules broken, in the order found, `null` (the list format) left out */
    public function rules(): array
    {
        $rules = array_filter(array_map(static fn (DeckFault $fault): ?string => $fault->rule, $this->faults));

        return array_values(array_unique($rules));
    }
}

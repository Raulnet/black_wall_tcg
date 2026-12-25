<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkListDomains;

/**
 * The signature of a deck (cyberpunk E14/2.1, ADR 0897): the label a synthesis files an opponent under until the deck
 * analysis can name an archetype. It is read from the TEXT of a list, without a database.
 *
 * It is the domain code the name of a list carries, from the same service ({@see CyberpunkListDomains}): there is no
 * second calculation, here or in the Rust engine, which receives it with the list
 * (`document/engine/campaign.md#signature`).
 */
final readonly class CyberpunkDeckSignature
{
    public function __construct(private CyberpunkDeckListParser $parser, private CyberpunkListDomains $domains)
    {
    }

    /**
     * @param string $list the text of a deck list, as `Resources/Decks/*.txt` holds it
     *
     * @return string one of the codes the schemas of a campaign enumerate: `yyr`, `bbg`
     *
     * @throws \InvalidArgumentException when the list has not three Legends, or one of them has no readable color
     */
    public function of(string $list): string
    {
        return $this->domains->of($this->parser->parse($list))->code;
    }
}

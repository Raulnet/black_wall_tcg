<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **A number whose printings do not all print the same English text** (one-piece E4/0.2). The census reads the text
 * of the retained printing ({@see CensusCard::$retainedId}) and never picks another in silence: every distinct pair
 * (text, trigger) is listed with the printings that carry it, in selector order.
 */
final readonly class CensusDivergence
{
    /**
     * @param list<array{ids: list<string>, text: string, trigger: ?string}> $variants
     */
    public function __construct(
        public string $number,
        public string $retainedId,
        public array $variants,
    ) {
    }

    /**
     * @return array{number: string, retained: string, variants: list<array{ids: list<string>, text: string,
     *     trigger: ?string}>}
     */
    public function toArray(): array
    {
        return ['number' => $this->number, 'retained' => $this->retainedId, 'variants' => $this->variants];
    }
}

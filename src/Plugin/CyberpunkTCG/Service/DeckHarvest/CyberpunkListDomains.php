<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckList;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDomainCode;

/** The domain code of a deck LIST: its Legends, their colors read in the tracked corpus, without a database. */
final readonly class CyberpunkListDomains
{
    public function __construct(private CyberpunkPrintedCards $cards)
    {
    }

    /** @throws \InvalidArgumentException when the list has not three Legends, or one of them has no readable color */
    public function of(CyberpunkDeckList $list): CyberpunkDomainCode
    {
        $legends = [];
        foreach ($list->lines as $line) {
            if (CyberpunkDeckSection::Legends === $line->section) {
                array_push($legends, ...array_fill(0, $line->quantity, $line->displayName()));
            }
        }

        return $this->ofLegends($legends);
    }

    /**
     * @param list<string> $legends their display names, one per copy
     *
     * @throws \InvalidArgumentException
     */
    public function ofLegends(array $legends): CyberpunkDomainCode
    {
        return CyberpunkDomainCode::of(array_map(
            fn (string $name): CyberpunkColor => CyberpunkColor::tryFrom((string) $this->cards->find($name)?->getColor())
                ?? throw new \InvalidArgumentException(\sprintf('couleur illisible : « %s »', $name)),
            $legends,
        ));
    }
}

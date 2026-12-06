<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build\Interaction;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The printing a card node of the interaction graph shows — cyberpunk E5/3.2: the card's DEFAULT printing, the one the
 * builder's catalogue serves (`CyberpunkBuildCatalog`, ADR 0563), its image and its page read from it.
 *
 * A line of the deck that already carries the default printing answers without a query; the cards whose lines carry
 * only a variant are looked up in one query, by their source id; a card with no default printing in the base keeps
 * the printing its line carries. Reads only.
 */
final readonly class CyberpunkDefaultPrintings
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /** @return array<string, CardCyberpunk> source card id => its default printing (or the deck's, when none) */
    public function of(Deck $deck): array
    {
        $printings = [];
        foreach ($deck->getDeckCards() as $line) {
            $card = $line->getCard();
            $source = $card instanceof CardCyberpunk ? $card->getSourceCardId() : null;
            if (null === $source || ($printings[$source] ?? null)?->isDefaultPrinting()) {
                continue;
            }
            \assert($card instanceof CardCyberpunk);
            if (!isset($printings[$source]) || $card->isDefaultPrinting()) {
                $printings[$source] = $card;
            }
        }
        $variants = array_keys(array_filter(
            $printings,
            static fn (CardCyberpunk $card): bool => !$card->isDefaultPrinting(),
        ));
        if ([] === $variants || null === $deck->getGame()) {
            return $printings;
        }
        /** @var list<CardCyberpunk> $defaults */
        $defaults = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardCyberpunk::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.defaultPrinting = true')
            ->andWhere('c.sourceCardId IN (:sources)')
            ->setParameter('game', $deck->getGame())
            ->setParameter('sources', array_map('strval', $variants))
            ->getQuery()
            ->getResult();
        foreach ($defaults as $card) {
            $printings[(string) $card->getSourceCardId()] = $card;
        }

        return $printings;
    }
}

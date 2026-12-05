<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Resolves the names of a deck list into the DEFAULT PRINTING of each card — cyberpunk E4/3.2, ADR 0563.
 *
 * A list names the card by `Nom: Sous-titre` (the source's `display_name`), never a printing; the game holds one
 * `card` row per printing (ADR 0502) and marks one per card as its default (`CardCyberpunk::$defaultPrinting`,
 * ADR 0509), English, whose `Card::$name` is exactly that display name. A name therefore resolves to the default
 * printings whose name matches it, compared without case (the format tolerates the case of a card name,
 * `document/deck/README.md`).
 *
 * The answer keeps EVERY match: zero is an unknown name, two or more an ambiguous one — deciding is the importer's
 * business, never a guess here. The game is the first filter of the query.
 */
final readonly class CyberpunkDeckCardResolver
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<string> $names display names as the list writes them
     *
     * @return array<string, list<CardCyberpunk>> lower-cased name => the default printings carrying it, this game only
     */
    public function resolve(Game $game, array $names): array
    {
        $keys = array_values(array_unique(array_map(self::key(...), $names)));
        if ([] === $keys) {
            return [];
        }
        /** @var list<CardCyberpunk> $cards */
        $cards = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardCyberpunk::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.defaultPrinting = true')
            ->andWhere('LOWER(c.name) IN (:names)')
            ->setParameter('game', $game)
            ->setParameter('names', $keys)
            ->orderBy('c.id')
            ->getQuery()
            ->getResult();

        $resolved = [];
        foreach ($cards as $card) {
            $resolved[self::key((string) $card->getName())][] = $card;
        }

        return $resolved;
    }

    /** The comparison key of a name: lower-cased, as the query compares it. */
    public static function key(string $name): string
    {
        return mb_strtolower($name);
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Maps a deck-list card name onto one imported `CardRiftbound`.
 *
 * Two problems have to be solved deterministically here:
 *
 * 1. **Deck lists name legends by champion.** The file writes `Jinx, Loose Cannon` while
 *    the printed card is named `Loose Cannon` and only carries `Jinx` as a tag. Same for
 *    the starter legends (`Annie, Dark Child` => `Dark Child - Starter`) and for the
 *    starter units (`Master Yi, Honed` => `Yi, Honed`, tag `Master Yi`). So a name that
 *    does not match head-on is retried as a `<champion>, <title>` pair.
 * 2. **A name maps to several printings.** Alternate arts (`OGN-119a/298`), star variants
 *    (collector number suffixed with a star) and reprints share one name. The preference
 *    order is: non-showcase rarity first, then non-variant collector number, then the
 *    lowest collector number, then the origin id — so the same deck list always resolves
 *    to the same printing.
 */
final class RiftboundDeckCardResolver
{
    /** @var array<string, list<CardRiftbound>> lowercased card name => printings */
    private array $byName = [];

    /** @var array<string, list<CardRiftbound>> lowercased tag label => cards */
    private array $byTag = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Loads the whole game corpus once — a deck list touches ~30 distinct names, but the
     * classifications are needed for the champion fallback, and one join-fetch beats a
     * query per line.
     */
    public function prime(Game $game): void
    {
        $this->byName = [];
        $this->byTag = [];

        $cards = $this->entityManager->createQueryBuilder()
            ->select('c', 'cl')
            ->from(CardRiftbound::class, 'c')
            ->leftJoin('c.classifications', 'cl')
            ->andWhere('c.game = :game')
            ->setParameter('game', $game)
            ->getQuery()
            ->getResult();

        foreach ($cards as $card) {
            $this->byName[$this->key((string) $card->getName())][] = $card;

            foreach ($card->getClassifications() as $classification) {
                if ($classification->getCategory() === Classification::CATEGORY_TAG) {
                    $this->byTag[$this->key((string) $classification->getName())][] = $card;
                }
            }
        }
    }

    /**
     * @return CardRiftbound|null null when the name is in no imported set
     */
    public function resolve(string $name): ?CardRiftbound
    {
        $exact = $this->byName[$this->key($name)] ?? [];
        if ($exact !== []) {
            return $this->preferred($exact);
        }

        return $this->resolveByChampion($name);
    }

    /**
     * `<champion>, <title>`: keep the cards tagged with the champion whose own title
     * matches, the printed name being either `<title>`, `<title> - Starter` or
     * `<short champion>, <title>`.
     */
    private function resolveByChampion(string $name): ?CardRiftbound
    {
        $parts = explode(', ', $name, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$champion, $title] = $parts;
        $wanted = $this->key($title);

        $candidates = [];
        foreach ($this->byTag[$this->key($champion)] ?? [] as $card) {
            if ($this->titleOf((string) $card->getName()) === $wanted) {
                $candidates[] = $card;
            }
        }

        return $candidates === [] ? null : $this->preferred($candidates);
    }

    /**
     * @param list<CardRiftbound> $cards
     */
    private function preferred(array $cards): CardRiftbound
    {
        usort($cards, fn (CardRiftbound $a, CardRiftbound $b): int
            => $this->rank($a) <=> $this->rank($b));

        return $cards[0];
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: string} showcase, variant, collector n°, id
     */
    private function rank(CardRiftbound $card): array
    {
        $publicCode = (string) $card->getPublicCode();
        $collector = 0;
        $variant = str_contains($publicCode, '*') ? 1 : 0;

        if (preg_match('/-(\d+)([a-z]?)\*?\//i', $publicCode, $matches) === 1) {
            $collector = (int) $matches[1];
            $variant = $matches[2] !== '' ? 1 : $variant;
        }

        return [
            $card->getRarity() === 'showcase' ? 1 : 0,
            $variant,
            $collector,
            (string) $card->getOriginId(),
        ];
    }

    /** `Yi, Honed` and `Dark Child - Starter` both boil down to their title. */
    private function titleOf(string $name): string
    {
        $name = preg_replace('/\s*-\s*Starter$/i', '', $name) ?? $name;
        $parts = explode(', ', $name, 2);

        return $this->key(count($parts) === 2 ? $parts[1] : $name);
    }

    private function key(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}

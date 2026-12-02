<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The `CardSet` rows of Cyberpunk TCG, created or found by (game, code). `CardSet` has no column for a code and the
 * Core is not changed for it: `originId` holds the source's code (`welcometonightcityretail-fr`), kept as printed —
 * its case is not uniform (`-fr`, `-FR`) — and `name` its name. `imgUrl` is never written: the source has no image
 * of a Set. Looked up by its game FIRST, so a code another game's Set would carry is never matched.
 */
final readonly class CyberpunkCardImporterSets
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<string, string> $wanted code => name
     * @return array{
     *     sets: array<string, CardSet>,
     *     created: list<string>,
     *     updated: list<string>,
     *     unchanged: list<string>,
     * }
     */
    public function sync(Game $game, array $wanted, bool $write): array
    {
        $existing = $this->existing($game);
        $result = ['sets' => [], 'created' => [], 'updated' => [], 'unchanged' => []];
        foreach ($wanted as $code => $name) {
            $code = (string) $code;
            $cardSet = $existing[$code] ?? null;
            if ($cardSet === null) {
                $cardSet = (new CardSet())->setOriginId($code)->setName($name)->setGame($game);
                if ($write) {
                    $this->entityManager->persist($cardSet);
                }
                $result['created'][] = $code;
            } elseif ($cardSet->getName() !== $name) {
                if ($write) {
                    $cardSet->setName($name);
                }
                $result['updated'][] = $code;
            } else {
                $result['unchanged'][] = $code;
            }
            $result['sets'][$code] = $cardSet;
        }

        return $result;
    }

    /** @return array<string, CardSet> code => row */
    private function existing(Game $game): array
    {
        if ($game->getId() === null) {
            return [];
        }
        $indexed = [];
        foreach ($this->entityManager->getRepository(CardSet::class)->findBy(['game' => $game]) as $cardSet) {
            $indexed[(string) $cardSet->getOriginId()] = $cardSet;
        }

        return $indexed;
    }
}

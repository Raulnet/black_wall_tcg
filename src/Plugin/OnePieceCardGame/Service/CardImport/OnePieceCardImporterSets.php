<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The `CardSet` rows of the One Piece game, created or found by (game, `seriesId`) — one-piece E1/3.1.
 *
 * **`CardSet` has no column for a Set's code** (`name`, `originId`, `imgUrl` only), and the Core is not changed for
 * it: `originId` holds the `seriesId` of the source (`622116`, the key of a Set in the corpus — the code is nullable,
 * 1.2), and `name` holds the name followed by the code between brackets when there is one
 * (`-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]`, the label the source's selector prints), the name alone otherwise.
 * `imgUrl` is never written: the corpus carries no image of a Set.
 *
 * **Found by its game FIRST**: the lookup is `findBy(['game' => $game])`, so a `seriesId` another game's Set would
 * carry is never matched.
 */
final readonly class OnePieceCardImporterSets
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<string, array{code: ?string, name: string}> $wanted seriesId => code and name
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
        ksort($wanted, \SORT_STRING);
        foreach ($wanted as $seriesId => $set) {
            $seriesId = (string) $seriesId;
            $label = self::label($set['code'], $set['name']);
            $cardSet = $existing[$seriesId] ?? null;
            if ($cardSet === null) {
                $cardSet = (new CardSet())->setOriginId($seriesId)->setName($label)->setGame($game);
                if ($write) {
                    $this->entityManager->persist($cardSet);
                }
                $result['created'][] = $seriesId;
            } elseif ($cardSet->getName() !== $label) {
                if ($write) {
                    $cardSet->setName($label);
                }
                $result['updated'][] = $seriesId;
            } else {
                $result['unchanged'][] = $seriesId;
            }
            $result['sets'][$seriesId] = $cardSet;
        }

        return $result;
    }

    public static function label(?string $code, string $name): string
    {
        return $code === null ? $name : $name . ' [' . $code . ']';
    }

    /** @return array<string, CardSet> seriesId => row */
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

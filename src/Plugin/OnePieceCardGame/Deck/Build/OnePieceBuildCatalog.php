<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardPages;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The deck builder's catalogue — one-piece E2/3.3, specification §2-§3, ADR 0196 hypotheses 2 and 3: **one entry
 * per card number**, shown by its base printing, each with its copy limit; only Leaders until a Leader is set; then
 * deck cards only, of the Leader's colours by default; and how many entries those rules hide.
 *
 * **Distinct from `/cards`' catalogue** (`Query/OnePieceCardCatalog`, one row per PRINTING): it shares its query
 * reader, its labels, its keyword dictionary and its page size, and changes none of them.
 *
 * **It reads no deck.** The caller hands the Leader's colours (`null`: no Leader yet) — what the API (E2/4.2) reads
 * off the deck's Leader card; the catalogue never filters on the Leader's TEXT (specification §6: nothing compiles a
 * card's text, a guessed filter would be an invented rule).
 *
 * **Two queries for a page, one when nothing is shown**: the counts (shown, hidden by category, hidden by the
 * Leader's colours) in one `COUNT(*) FILTER`, then the page's base rows with their number of printings. The copy
 * limits are read from the tracked list, no query. A third reads the Sets of its vocabulary
 * ({@see OnePieceBuildVocabulary}, E2/5.2.1), served on every page beside the entries.
 *
 * **Two modes, named by the page** (`mode`): `leaders` while the deck has no Leader or the criteria pick one
 * (`pick=leader`, E2/5.2.1) — the Leader's colours then filter nothing, so `leaderColors` is `null` —, `deck` otherwise.
 */
final readonly class OnePieceBuildCatalog
{
    public const PER_PAGE = OnePieceCardPages::PER_PAGE;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private OnePieceCopyLimit $limit,
        private OnePieceKeywordDictionary $dictionary,
        private OnePieceBuildVocabulary $vocabulary,
    ) {
    }

    /** @param array<string, mixed> $query the raw query bag */
    public function criteria(array $query): OnePieceBuildCriteria
    {
        return OnePieceBuildCriteria::fromQuery($query, $this->dictionary->ids());
    }

    /** @param list<OnePieceColor>|null $leaderColours the deck's Leader's colours, `null` while it has none */
    public function page(Game $game, OnePieceBuildCriteria $criteria, ?array $leaderColours): OnePieceBuildPage
    {
        $picking = $leaderColours === null || $criteria->pickingLeader;
        $query = OnePieceBuildQuery::of($criteria, (int) $game->getId(), $leaderColours);
        $counts = $this->entityManager->getConnection()->fetchAssociative(
            'SELECT COUNT(*) FILTER (WHERE ' . $query->shown() . ') AS shown,'
            . ' COUNT(*) FILTER (WHERE ' . $query->hiddenByCategory() . ') AS by_category,'
            . ' COUNT(*) FILTER (WHERE ' . $query->hiddenByLeaderColours() . ') AS by_colours '
            . $query->sql(),
            $query->parameters(),
            $query->types(),
        ) ?: [];
        $total = (int) ($counts['shown'] ?? 0);
        $hidden = new OnePieceBuildHidden(
            (int) ($counts['by_category'] ?? 0),
            (int) ($counts['by_colours'] ?? 0),
            !$picking,
            $picking && $leaderColours !== null,
        );
        $page = max(1, min($criteria->page, (int) ceil($total / self::PER_PAGE)));
        $entries = $total === 0 ? [] : $this->entries($query, $criteria->sort, $page);

        return new OnePieceBuildPage(
            $entries,
            $total,
            $page,
            self::PER_PAGE,
            $hidden,
            $picking ? null : $leaderColours,
            $criteria,
            $this->vocabulary->of($game),
        );
    }

    /** @return list<OnePieceBuildEntry> */
    private function entries(OnePieceBuildQuery $query, OnePieceBuildSort $sort, int $page): array
    {
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT op.card_number, c.name, op.category, op.colors, op.cost, op.power, op.counter, op.life,'
            . ' op.keywords, op.language, c.img_url, (SELECT COUNT(*) FROM card p INNER JOIN card_one_piece pp ON pp.id = p.id'
            . ' WHERE p.game_id = c.game_id AND pp.card_number = op.card_number) AS printings '
            . $query->sql() . ' AND ' . $query->shown()
            . ' ORDER BY ' . $sort->orderBy() . ', c.id ASC'
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $query->parameters(),
            $query->types(),
        );
        $limits = $this->limit->ofNumbers(
            array_map(static fn (array $row): string => (string) $row['card_number'], $rows),
        );

        return array_map(fn (array $row): OnePieceBuildEntry => $this->entry($row, $limits), $rows);
    }

    /**
     * @param array<string, mixed>    $row
     * @param array<string, int|null> $limits
     */
    private function entry(array $row, array $limits): OnePieceBuildEntry
    {
        $number = (string) $row['card_number'];
        // A keyword is shown as the card prints it, in the card's language (5.1.4).
        $keywords = $this->dictionary->carriedBy(
            self::list($row['keywords']),
            OnePieceCardLanguage::from((string) $row['language']),
        );

        return new OnePieceBuildEntry(
            $number,
            (string) $row['name'],
            OnePieceCardCategory::from((string) $row['category']),
            array_map(static fn (string $c): OnePieceColor => OnePieceColor::from($c), self::list($row['colors'])),
            self::int($row['cost']),
            self::int($row['power']),
            self::int($row['counter']),
            self::int($row['life']),
            $keywords,
            $row['img_url'] === null ? null : (string) $row['img_url'],
            (int) $row['printings'],
            $limits[$number] ?? null,
        );
    }

    /** @return list<string> a JSON list column, as the DBAL hands it (text) */
    private static function list(mixed $json): array
    {
        $decoded = \is_string($json) ? json_decode($json, true, 512, \JSON_THROW_ON_ERROR) : [];

        return \is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
    }

    private static function int(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}

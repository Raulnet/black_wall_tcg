<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\RuleKind;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameRule>
 *
 * Every query here joins the text of **one** locale explicitly rather than letting the
 * association lazy-load. A rulebook section holds up to two hundred rules, and each one
 * lazy-loading its own translations is the textbook N+1 — with the extra sting that it
 * would also load the languages the page is not showing.
 *
 * The join is a `LEFT` join on purpose: a rule with no translation in the requested locale
 * must still appear, numbered and in place, rather than vanish from the middle of a
 * section (`GameRule::getText()` explains why that gap is nominal).
 */
class GameRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRule::class);
    }

    /**
     * One entry by its printed number — the lookup behind `/rules/{index}` and the API.
     *
     * Accepts headings as well as rules: `§ 101` is a number a reader can legitimately
     * type, and answering "no such rule" for a number the document prints would be a lie.
     */
    public function findOneByIndex(Game $game, string $ruleIndex, string $locale): ?GameRule
    {
        return $this->localized($game, $locale)
            ->andWhere('r.ruleIndex = :ruleIndex')
            ->setParameter('ruleIndex', $ruleIndex)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * Several entries at once, keyed by index — the "See also" block resolves its outgoing
     * and incoming references in a single round trip rather than one query per citation.
     *
     * @param list<string> $ruleIndexes
     * @return array<string, GameRule>
     */
    public function findByIndexes(Game $game, array $ruleIndexes, string $locale): array
    {
        if ($ruleIndexes === []) {
            return [];
        }

        $rules = $this->localized($game, $locale)
            ->andWhere('r.ruleIndex IN (:ruleIndexes)')
            ->setParameter('ruleIndexes', $ruleIndexes)
            ->getQuery()
            ->getResult()
        ;

        $byIndex = [];
        foreach ($rules as $rule) {
            $byIndex[(string) $rule->getRuleIndex()] = $rule;
        }

        return $byIndex;
    }

    /**
     * Everything printed under a section heading, in document order — one page of §12.5.
     *
     * The section is the unit of page because the alternative is not viable: 2 332 rules on
     * one page is a document, not a screen.
     *
     * @return GameRule[]
     */
    public function findSectionContent(Game $game, string $sectionIndex, string $locale): array
    {
        return $this->localized($game, $locale)
            ->andWhere('r.sectionIndex = :sectionIndex')
            ->andWhere('r.kind = :kind')
            ->setParameter('sectionIndex', $sectionIndex)
            ->setParameter('kind', RuleKind::Rule)
            ->orderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Every entry printed under one unnumbered table-of-contents title of one chapter, in document order (ADR 0531).
     *
     * Rules and numbered headings alike — what the title encompasses is what the document printed after it. A title
     * is identified by its chapter and its text together, never by its text alone (ADR 0542): one title may open two
     * chapters, and the two groups are not one. Matched exactly as printed, and only inside one game.
     *
     * @return GameRule[]
     */
    public function findUnderHeading(Game $game, string $sectionIndex, string $heading, string $locale): array
    {
        return $this->localized($game, $locale)
            ->andWhere('r.sectionIndex = :sectionIndex')
            ->andWhere('r.heading = :heading')
            ->setParameter('sectionIndex', $sectionIndex)
            ->setParameter('heading', $heading)
            ->orderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * The headings alone — parts and sections, in document order.
     *
     * Returned flat rather than nested: the parts are four rows among forty-five, the view
     * opens a group when it meets one, and a nested structure would cost a second pass here
     * to save nothing there.
     *
     * @return GameRule[]
     */
    public function findTableOfContents(Game $game, string $locale): array
    {
        return $this->localized($game, $locale)
            ->andWhere('r.kind IN (:kinds)')
            ->setParameter('kinds', [RuleKind::Part, RuleKind::Section])
            ->orderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * The chain of parents above a rule, outermost first — `103`, `103.2`, `103.2.b` for
     * `103.2.b.1`.
     *
     * §12.6 exists because of this: at a median of 105 characters a rule is one sentence,
     * and one sentence out of its chain is routinely unreadable. The parents are what make
     * it mean something, so they are fetched with it, not offered as a link.
     *
     * Derived from the number rather than walked row by row — the ancestors of a rule are
     * exactly its number's prefixes, which is one query instead of one per level.
     *
     * @return GameRule[] ordered from the outermost parent to the direct one
     */
    public function findAncestors(Game $game, GameRule $rule, string $locale): array
    {
        $segments = explode('.', (string) $rule->getRuleIndex());
        array_pop($segments);

        $prefixes = [];
        for ($length = 1; $length <= count($segments); ++$length) {
            $prefixes[] = implode('.', array_slice($segments, 0, $length));
        }

        if ($prefixes === []) {
            return [];
        }

        return $this->localized($game, $locale)
            ->andWhere('r.ruleIndex IN (:prefixes)')
            ->setParameter('prefixes', $prefixes)
            ->orderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * The rules hanging directly under one — its clarifications and exceptions.
     *
     * Direct children only: `103.2.b.1` is a precision on `103.2.b`, but `103.2.b.1.a` is a
     * precision on *that*, and flattening the two would present a nested exception as a
     * sibling of the rule it does not qualify.
     *
     * @return GameRule[]
     */
    public function findChildren(Game $game, string $parentIndex, string $locale): array
    {
        return $this->localized($game, $locale)
            ->andWhere('r.parentIndex = :parentIndex')
            ->setParameter('parentIndex', $parentIndex)
            ->orderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * The rule printed just before and just after this one, at the same level.
     *
     * Neighbours in the *document*, not in the number space: reading `103.2.a` then
     * `103.2.b` is how a constraint and the constraint next to it are compared, and §12.6
     * puts them at the bottom of the page so that comparison does not go back through the
     * index.
     *
     * @return array{previous: ?GameRule, next: ?GameRule}
     */
    public function findNeighbours(Game $game, GameRule $rule, string $locale): array
    {
        return [
            'previous' => $this->neighbour($game, $rule, $locale, 'previous'),
            'next' => $this->neighbour($game, $rule, $locale, 'next'),
        ];
    }

    /**
     * Full-text search over the rule bodies of one locale.
     *
     * A `LIKE` and nothing more. The corpus is 2 332 short lines read by one local user, so
     * the cost of a scan is invisible, and a real index would have to choose a language
     * configuration — which is exactly the kind of guess this project writes down instead
     * of making (`PROJECT_GUIDELINES.md`).
     *
     * @return GameRule[]
     */
    public function search(Game $game, string $query, string $locale, int $limit = 50): array
    {
        return $this->localized($game, $locale)
            ->andWhere('LOWER(t.text) LIKE :query')
            ->setParameter('query', '%' . mb_strtolower(trim($query)) . '%')
            ->orderBy('r.position', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * How many rule lines the game has, headings excluded — the count the page header shows
     * next to the title, and the one an import reports against the source document.
     */
    public function countRules(Game $game): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.game = :game')
            ->andWhere('r.kind = :kind')
            ->setParameter('game', $game)
            ->setParameter('kind', RuleKind::Rule)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * Rule count of every game in one query — the console shows the total and the games it
     * comes from, and would otherwise issue one count per game.
     *
     * Same exception as `DeckRepository::countGroupedByGame()`: nothing is mixed across games,
     * the result groups by `game_id` and returns counts. Headings are excluded here too — a
     * part or a section is not a rule one can cite by number.
     *
     * @return array<int, int> game id => rule count
     */
    public function countGroupedByGame(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.game) AS gameId', 'COUNT(r.id) AS total')
            ->andWhere('r.kind = :kind')
            ->setParameter('kind', RuleKind::Rule)
            ->groupBy('r.game')
            ->getQuery()
            ->getScalarResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['gameId']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Base query: one game, one locale's text eagerly joined.
     */
    private function localized(Game $game, string $locale): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->addSelect('t')
            ->leftJoin('r.texts', 't', 'WITH', 't.locale = :locale')
            ->andWhere('r.game = :game')
            ->setParameter('game', $game)
            ->setParameter('locale', $locale)
        ;
    }

    /**
     * The nearest rule sharing this one's parent, on one side of it.
     *
     * A top-level rule has no parent to share, so its siblings are scoped to the section
     * instead — without that, "next" would walk out of the page and into the next section.
     */
    private function neighbour(Game $game, GameRule $rule, string $locale, string $direction): ?GameRule
    {
        $isPrevious = $direction === 'previous';

        $qb = $this->localized($game, $locale)
            ->andWhere('r.kind = :kind')
            ->andWhere($isPrevious ? 'r.position < :position' : 'r.position > :position')
            ->setParameter('kind', RuleKind::Rule)
            ->setParameter('position', $rule->getPosition())
            ->orderBy('r.position', $isPrevious ? 'DESC' : 'ASC')
            ->setMaxResults(1)
        ;

        if ($rule->getParentIndex() !== null) {
            $qb->andWhere('r.parentIndex = :parentIndex')
                ->setParameter('parentIndex', $rule->getParentIndex());
        } else {
            $qb->andWhere('r.parentIndex IS NULL')
                ->andWhere('r.sectionIndex = :sectionIndex')
                ->setParameter('sectionIndex', $rule->getSectionIndex());
        }

        return $qb->getQuery()->getOneOrNullResult();
    }
}

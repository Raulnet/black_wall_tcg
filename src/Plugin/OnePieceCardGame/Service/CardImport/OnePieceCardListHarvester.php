<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use Symfony\Component\Clock\ClockInterface;

/**
 * **Reads the Sets of the official list, ONE PAGE AT A TIME** (one-piece E1/4.1): the selector first
 * ({@see CardListPages::index()}), then one page per Set asked for, strictly in series and in selector order, with
 * a pause of `$delay` seconds between two calls to the source — the clock sleeps, so a test advances a mock clock
 * instead of waiting. Pages read from a cache cost no call and owe no pause, page by page
 * ({@see CardListPages::isRemote()}): a resumed fetch pauses only before the pages it really asks for.
 *
 * A Set whose page cannot be had is a FAILED result, and the next Sets are still read: the report names every
 * failure at once. A Set asked for that the selector does not list is refused before any Set is fetched. When
 * `$keepIn` is given, each page fetched is written there (`index.html`, `{seriesId}.html`) with the day of the
 * fetch (`retrieved-on.txt`), the layout {@see CachedCardListPages} reads back.
 */
final readonly class OnePieceCardListHarvester
{
    public function __construct(
        private ClockInterface $clock,
        private OnePieceCardListPage $page = new OnePieceCardListPage(),
    ) {
    }

    /**
     * The same harvester reading the pages of the list in that language (2.1.6): `en` reads the English list.
     */
    public function inLanguage(string $language): self
    {
        return new self($this->clock, new OnePieceCardListPage($language));
    }

    /**
     * @param list<string>|\Closure(list<CardListSet>): list<string> $selection series ids or codes (`622116`,
     *        `OP-16`) — empty means every Set of the selector —, or what gives them from the selector once it is read
     *        (the English supplement, {@see OnePieceEnglishSupplement::selection()})
     */
    public function harvest(
        CardListPages $pages,
        array|\Closure $selection,
        float $delay,
        ?string $keepIn,
    ): CardListHarvest {
        $calls = $pages->isRemote(CachedCardListPages::INDEX) ? 1 : 0;
        $index = $pages->index();
        $retrievedOn = $pages->retrievedOn() ?? $this->clock->now()->format('Y-m-d');
        $this->keep($keepIn, CachedCardListPages::INDEX . '.html', $index);
        $this->keep($keepIn, CachedCardListPages::RETRIEVED_ON, $retrievedOn . "\n");
        $sets = $this->page->sets($index);
        $results = [];
        $selection = $selection instanceof \Closure ? $selection($sets) : $selection;
        foreach (self::select($sets, $selection) as $set) {
            $remote = $pages->isRemote($set->seriesId);
            if ($calls > 0 && $remote) {
                $this->clock->sleep($delay);
            }
            $calls += $remote ? 1 : 0;
            try {
                $html = $pages->series($set->seriesId);
            } catch (CardListUnavailable $unavailable) {
                $results[] = CardListSetHarvest::failed($set, $unavailable->getMessage());
                continue;
            }
            $this->keep($keepIn, $set->seriesId . '.html', $html);
            $language = OnePieceCardListPage::languageOf($set->source);
            $reading = $this->page->printings($html)->forSeries($set->seriesId, $language);
            $results[] = CardListSetHarvest::read($set, $reading);
        }

        return new CardListHarvest($sets, $results, $calls, $retrievedOn);
    }

    /** The code a Set's label prints between its last brackets (`OP-16`), read as the normalizer reads it. */
    public static function code(CardListSet $set): ?string
    {
        return PrintedSetIndex::fromRaw([$set->toArray()])->describe($set->seriesId)['code'];
    }

    /**
     * @param list<CardListSet> $sets
     * @param list<string>      $selection
     *
     * @return list<CardListSet>
     */
    private static function select(array $sets, array $selection): array
    {
        if ($selection === []) {
            return $sets;
        }
        $unknown = array_filter($selection, static fn (string $asked): bool => array_filter(
            $sets,
            static fn (CardListSet $set): bool => $set->seriesId === $asked || self::code($set) === $asked,
        ) === []);
        if ($unknown !== []) {
            throw new \InvalidArgumentException(\sprintf(
                'Aucun Set du sélecteur ne porte « %s » (ni identifiant de série, ni code).',
                implode(' », « ', $unknown),
            ));
        }

        return array_values(array_filter(
            $sets,
            static fn (CardListSet $set): bool => \in_array($set->seriesId, $selection, true)
                || \in_array(self::code($set), $selection, true),
        ));
    }

    private function keep(?string $directory, string $file, string $content): void
    {
        if ($directory === null) {
            return;
        }
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer le cache : %s', $directory));
        }
        if (file_put_contents(rtrim($directory, '/') . '/' . $file, $content) === false) {
            throw new \RuntimeException(\sprintf('Impossible d\'écrire %s dans le cache.', $file));
        }
    }
}

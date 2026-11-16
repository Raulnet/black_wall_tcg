<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use Symfony\Component\Clock\ClockInterface;

/**
 * **A fetch that resumes on its own cache** (one-piece E1/4.1.1, ADR 0199): a page the directory already holds is
 * read from it and costs no call; a page it does not hold is asked of the source, then written there at once — so a
 * fetch interrupted by a slow site (the English list can take minutes per page) starts again where it stopped.
 *
 * The directory keeps the layout {@see CachedCardListPages} reads, so `--from-cache-en` replays it: `{seriesId}.html`
 * for a Set, `index.html` for a selector this class fetched — and a selector taken by hand under `_selector.html`
 * (2.1.6) is read as it is, never asked again nor rewritten. `retrieved-on.txt` is written with the day of the fetch
 * the first time a page is really fetched in this run, and only then: a resume that fetched nothing leaves the
 * cache's day as it was — `null` for the hand-taken cache —, so its replay gives the same bytes.
 *
 * A page the source refuses is not written: it stays missing, and the next run asks it again.
 *
 * `$dates` says which pages, once fetched, date the cache (E4/0.1): every page by default. The whole English harvest
 * (`--fetch-en-all`) dates it only by the selector and the pages of the supplement — the cache's day is the day of
 * the pages the corpus reads, so a page fetched for nothing else never moves the replayed bytes.
 */
final class ResumableCardListPages implements CardListPages
{
    private bool $dated = false;

    /**
     * @param (\Closure(string): bool)|null $dates whether fetching that page dates the cache; `null`: every page
     */
    public function __construct(
        private readonly CardListPages $source,
        private readonly string $directory,
        private readonly ClockInterface $clock,
        private readonly ?\Closure $dates = null,
    ) {
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer le cache : %s', $directory));
        }
    }

    public function index(): string
    {
        if ($this->holds(CachedCardListPages::INDEX)) {
            return (new CachedCardListPages($this->directory))->index();
        }

        return $this->kept(CachedCardListPages::INDEX, $this->source->index());
    }

    public function series(string $seriesId): string
    {
        if ($this->holds($seriesId)) {
            return (new CachedCardListPages($this->directory))->series($seriesId);
        }

        return $this->kept($seriesId, $this->source->series($seriesId));
    }

    public function isRemote(string $page): bool
    {
        return !$this->holds($page) && $this->source->isRemote($page);
    }

    /** The day the cache says (written by a page fetched, in this run or a previous one), `null` when it says none. */
    public function retrievedOn(): ?string
    {
        return (new CachedCardListPages($this->directory))->retrievedOn();
    }

    /** Whether the directory already holds that page — the selector under either of its two names. */
    public function holds(string $page): bool
    {
        if (is_file(CachedCardListPages::file($this->directory, $page))) {
            return true;
        }

        return $page === CachedCardListPages::INDEX
            && is_file(CachedCardListPages::file($this->directory, CachedCardListPages::HAND_INDEX));
    }

    private function kept(string $page, string $html): string
    {
        $this->write(CachedCardListPages::file($this->directory, $page), $html);
        if (!$this->dated && ($this->dates === null || ($this->dates)($page) === true)) {
            $this->write(
                rtrim($this->directory, '/') . '/' . CachedCardListPages::RETRIEVED_ON,
                $this->clock->now()->format('Y-m-d') . "\n",
            );
            $this->dated = true;
        }

        return $html;
    }

    /** Through a temporary file renamed into place: an interrupted write never leaves a page the resume would take. */
    private function write(string $file, string $content): void
    {
        $temporary = $file . '.part';
        if (file_put_contents($temporary, $content) === false || !rename($temporary, $file)) {
            @unlink($temporary);

            throw new \RuntimeException(\sprintf('Impossible d\'écrire %s dans le cache.', $file));
        }
    }
}

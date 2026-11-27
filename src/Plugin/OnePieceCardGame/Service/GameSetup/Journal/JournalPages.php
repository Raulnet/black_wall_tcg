<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * `projection.journalPage` (one-piece E5/4.34, ADR 0426): the page of the journal that `GET /api/sessions/{id}/state`
 * asks for by `?journalBefore=S&journalSkip=K` — read here, from the request, because the Core's contract carries no
 * parameter to the plugin (`GameSessionPlayInterface::project()`) and the fiche keeps the Core untouched
 * ([the relevé](../../../../../../docs/tasks/one-piece/E5-moteur/4.34-le-journal-par-pages.md#releve)).
 *
 * <a id="page-servie"></a>
 * - **Not asked** (no `journalBefore`, or no request at all — a command, a test): no key, the projection as before.
 * - **Asked**: `{lines, before}` — the lines of the page, oldest first, served exactly like `projection.journal`
 *   (translated, cards named in the language served, the same for every reader), and the cursor of the page before,
 *   `null` once the origin is reached.
 * - **Asked wrong**: `null` — a cursor that is not two non-negative integers, a rank past the rank read, a rank the
 *   session does not have. A page never reads past the rank read.
 */
final readonly class JournalPages
{
    public function __construct(
        private RequestStack $requests,
        private OnePieceJournal $journal,
    ) {
    }

    /**
     * @return array{journalPage?: array{lines: list<array<string, mixed>>, before: array<string, int>|null}|null}
     */
    public function of(GameSession $session, GameSnapshot $snapshot): array
    {
        $request = $this->requests->getMainRequest();
        if (null === $request || !$request->query->has(JournalCursor::BEFORE)) {
            return [];
        }
        $cursor = JournalCursor::fromQuery($request->query->all());
        $page = null === $cursor || $cursor->sequence > $snapshot->getSequence()
            ? null
            : $this->journal->page($session, $cursor);

        return ['journalPage' => null === $page ? null : [
            'lines' => $this->journal->served($session, $page),
            'before' => $page->before?->toArray(),
        ]];
    }
}

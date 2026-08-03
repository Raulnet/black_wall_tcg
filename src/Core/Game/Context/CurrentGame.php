<?php

declare(strict_types=1);

namespace App\Core\Game\Context;

use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The game the application is currently working in — `docs/getdesign.md` §8.2.
 *
 * Until now the navbar selector navigated and remembered nothing, and every game-scoped
 * screen re-asked the question through its own query string. That works with one game and
 * falls apart with three: "the deck list" means nothing without a game, and picking one on
 * a screen had no effect on the next.
 *
 * **One rule, written once, applied by every game-scoped controller:**
 *
 * | The url says | What happens |
 * |---|---|
 * | `?game=1` | game 1 becomes the current game, and stays it |
 * | `?game=0`, `?game=` | the context is cleared — an explicit "all games" |
 * | nothing | the current game applies as the default |
 *
 * The consequence that matters: `/cards` is no longer a cross-game list by default, it is
 * *the current game's* cards. That is the point of the feature and also its one danger —
 * a filter nobody chose on this page is a filter nobody knows about. Two things keep it
 * visible, and neither is optional: the resolved game is fed back into the page's own
 * filter object, so it appears as a removable chip and in the "N of TOTAL" counter, and the
 * navbar names it permanently.
 *
 * **An explicit url always wins over the session, and updates it.** A link, a bookmark or a
 * pasted url must show what it says — that is why the context is written from the url and
 * never the reverse, and why `?game=1` stays a shareable address rather than becoming a
 * request whose result depends on who is looking.
 */
final class CurrentGame
{
    /**
     * Session key. Prefixed because the session is shared with the security and CSRF
     * tokens, and a bare `game` would be one collision away from an unrelated bundle.
     */
    private const SESSION_KEY = 'app.current_game';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly GameRepository $gameRepository,
    ) {
    }

    /**
     * Reads the request's `game` parameter against the stored context, and returns the game
     * the page should work in — storing it on the way when the url named one.
     *
     * The whole policy of the table above lives here so that no controller re-implements a
     * corner of it. A controller that only wants the stored value calls `get()`.
     */
    public function apply(Request $request, string $parameter = 'game'): ?Game
    {
        if (!$request->query->has($parameter)) {
            return $this->get();
        }

        $requested = $request->query->get($parameter);
        $game = is_numeric($requested) && (int) $requested > 0
            ? $this->gameRepository->find((int) $requested)
            : null;

        // An unknown id clears rather than falls back to the session: a url naming game 99
        // must not silently render game 1's cards under game 99's address.
        $this->remember($game);

        return $game;
    }

    /**
     * The stored game, or null when none was ever chosen — the state of a first visit, and
     * the one every cross-game list renders as "All games".
     *
     * Re-read from the repository on each call rather than kept as an entity in the session:
     * a session holds an id, and a detached entity that survives a re-import is a stale row
     * waiting to be displayed.
     */
    public function get(): ?Game
    {
        $session = $this->requestStack->getSession();
        $id = $session->get(self::SESSION_KEY);

        if (!is_int($id)) {
            return null;
        }

        $game = $this->gameRepository->find($id);

        // The game was deleted (or the database rebuilt by `make db`, which renumbers).
        // Dropping the key here means the next page is merely context-less, instead of
        // carrying a dangling id for the rest of the session.
        if ($game === null) {
            $session->remove(self::SESSION_KEY);
        }

        return $game;
    }

    /**
     * Makes a game current, or clears the context when given null.
     *
     * Called by the collection views through `apply()`, and directly by the detail views:
     * opening a card, a deck or a game's own page is as explicit a choice of context as
     * using the selector, and leaving it unregistered is what made the selector feel broken
     * in the first place.
     */
    public function remember(?Game $game): ?Game
    {
        $session = $this->requestStack->getSession();

        if ($game === null) {
            $session->remove(self::SESSION_KEY);

            return null;
        }

        $session->set(self::SESSION_KEY, (int) $game->getId());

        return $game;
    }

    /**
     * The query bag with `game` resolved — what a list view hands to its filter object.
     *
     * Going through the filter rather than around it is what keeps an implicit filter
     * visible: `CardListFilter` and `DeckListFilter` are what produce the removable chips,
     * the "N of TOTAL" counter and the pagination links, so a game that came from the
     * session behaves exactly like one the reader typed.
     *
     * @return array<string, mixed>
     */
    public function applyToQuery(Request $request, string $parameter = 'game'): array
    {
        $query = $request->query->all();
        $query[$parameter] = $this->apply($request, $parameter)?->getId();

        return $query;
    }
}

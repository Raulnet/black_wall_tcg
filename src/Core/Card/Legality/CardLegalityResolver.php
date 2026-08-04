<?php

declare(strict_types=1);

namespace App\Core\Card\Legality;

use App\Core\Game\Entity\Game;
use App\Repository\CardLegalityRepository;

/**
 * Resolves *which* banlist answers a legality question — the `card_legality` rows of a named
 * format, or the `Card::$banned` flag when that format has none.
 *
 * The fallback keys on **whether the format has any row at all**, never on whether the result
 * set came back empty, and the difference is the reason this class exists. "No card is banned
 * in Standard" and "nobody has entered Standard's banlist yet" produce the same empty set and
 * mean opposite things; keying on emptiness would make a fresh database confidently declare
 * every deck legal.
 *
 * Core rather than plugin, like the table: every TCG has a banlist and every TCG has formats
 * (`.agent/database.md`). Nothing here knows a rune from a mana symbol.
 */
final readonly class CardLegalityResolver
{
    public function __construct(private CardLegalityRepository $repository)
    {
    }

    /**
     * The banlist to answer with.
     *
     * `$format` null asks the only question this project could ask until now — "banned in the
     * format we care about" — and is answered by the flag. A named format is answered by its
     * rows, and falls back to the flag when it has none rather than to an empty banlist: an
     * unfilled format is an unknown, and the flag is the best-known answer, not a worse one.
     */
    public function forGame(Game $game, ?string $format = null): BannedCards
    {
        if ($format === null || $format === '' || !$this->repository->hasFormat($game, $format)) {
            return new BannedCards(null, BannedCards::SOURCE_FLAG);
        }

        return new BannedCards(
            $format,
            BannedCards::SOURCE_TABLE,
            $this->repository->bannedCardIds($game, $format),
        );
    }

    /**
     * The formats this game has a banlist for — what a caller offers as choices. Empty is the
     * ordinary state, and means every question falls back to the flag.
     *
     * @return list<string>
     */
    public function formatsOf(Game $game): array
    {
        return $this->repository->formatsOf($game);
    }
}

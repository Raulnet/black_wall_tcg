<?php

declare(strict_types=1);

namespace App\Core\Rule\Query;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRuleText;

/**
 * The locale a rulebook is served in — one answer for `/rules` and `/api/rules/…` (one-piece E0/5.1).
 *
 * Three answers, in order: a locale the caller asked for explicitly, then the game's reference locale
 * (`Game::$rulesLocale`, ADR 0180), then `GameRuleText::DEFAULT_LOCALE` when the game has imported no
 * rulebook yet — the `null` of that column is an answer, and this is where it is read.
 *
 * **A service and not a method of `Game`**: an entity carries no logic here (`.agent/conventions.md`),
 * and the two controllers that serve the rulebook would otherwise each write the same fallback twice.
 * Stateless, and in `Core/Rule/Query/` beside `RulePointFactory`, the other piece both screens share.
 * It names no game: the locale is data the import wrote, never a constant chosen per plugin.
 */
final class RuleLocaleResolver
{
    /**
     * @param string|null $requested an explicit locale (the API's `?locale=`); empty counts as absent
     */
    public function resolve(Game $game, ?string $requested = null): string
    {
        if ($requested !== null && $requested !== '') {
            return $requested;
        }

        return $game->getRulesLocale() ?? GameRuleText::DEFAULT_LOCALE;
    }

    /**
     * The `lang` attribute of a text served in `$locale` — its language subtag, lower-cased: `fr_FR` → `fr`,
     * `en_EN` → `en`. The language only, because the stored locales are not BCP 47 (`en_EN` names no
     * region), and the language is all a screen reader needs to pick its voice (one-piece E0/5.1.2).
     */
    public function languageTag(string $locale): string
    {
        return strtolower(explode('_', str_replace('-', '_', $locale))[0]);
    }
}

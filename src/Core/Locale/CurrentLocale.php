<?php

declare(strict_types=1);

namespace App\Core\Locale;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * The language the application is currently shown in — ADR 0514, on the model of `CurrentGame`.
 *
 * Until now the language of a request was whatever Symfony's `LocaleListener` resolved: `framework.default_locale`,
 * no route carrying `{_locale}`, nothing read from the session — so no page could ask for another language and keep
 * it. The rule is the one the current game already follows, written once:
 *
 * | The url says | What happens |
 * |---|---|
 * | `?locale=fr` (an enabled locale) | `fr` becomes the current language, and stays it |
 * | `?locale=de` (any other value) | ignored: the request keeps the stored language, the session is untouched |
 * | nothing | the stored language applies; none stored, Symfony's default |
 *
 * **Bounded by `framework.enabled_locales`, never by a list of its own**: the configuration already names the
 * languages the application ships, and a second list would drift from it. An ignored value does not CLEAR the stored
 * language, unlike `?game=0`: `locale` is also the parameter the rules API reads with its own vocabulary
 * (`?locale=fr_FR`, ADR 0180), and a rulebook request must not reset the language of the site.
 *
 * It names no game (ADR 0064): every page receives the language, those that translate nothing render as before.
 */
final class CurrentLocale
{
    /** The query parameter that chooses the language. */
    public const PARAMETER = 'locale';

    /** Session key, prefixed like `CurrentGame`'s: the session is shared with the security and CSRF tokens. */
    private const SESSION_KEY = 'app.current_locale';

    /**
     * @param list<string> $enabledLocales `framework.enabled_locales`
     */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private readonly array $enabledLocales,
    ) {
    }

    /**
     * The language this request is served in, or null to leave Symfony's default — remembering it on the way when the
     * url named an enabled one. The whole table above lives here.
     */
    public function apply(Request $request): ?string
    {
        $requested = $request->query->all()[self::PARAMETER] ?? null;
        if (\is_string($requested) && $this->isEnabled($requested)) {
            if ($request->hasSession()) {
                $request->getSession()->set(self::SESSION_KEY, $requested);
            }

            return $requested;
        }

        return $this->stored($request);
    }

    /**
     * The stored language, or null when none was ever chosen. A request without a previous session reads nothing, so
     * a first visit does not start one; a stored value the configuration no longer enables is not served.
     */
    public function stored(Request $request): ?string
    {
        if (!$request->hasPreviousSession()) {
            return null;
        }
        $stored = $request->getSession()->get(self::SESSION_KEY);

        return \is_string($stored) && $this->isEnabled($stored) ? $stored : null;
    }

    private function isEnabled(string $locale): bool
    {
        return \in_array($locale, $this->enabledLocales, true);
    }
}

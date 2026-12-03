<?php

declare(strict_types=1);

namespace App\Core\Locale;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Poses the current language on every main request — ADR 0514.
 *
 * Priority 20: after the router (32), which fills the route attributes, and before Symfony's `LocaleListener` (16),
 * which reads `_locale` into `Request::setLocale()` — the translator, `<html lang>` and every API route (the journal
 * writes its `text` in the request's language) then follow without a parameter of their own.
 *
 * A route that names its own `_locale` keeps it, as an explicit url keeps its game; a stateless route is not asked
 * about a session it must not open. A sub-request inherits its parent's language from Symfony.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final class CurrentLocaleListener
{
    public function __construct(private readonly CurrentLocale $currentLocale)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->attributes->has('_locale')
            || $request->attributes->getBoolean('_stateless')) {
            return;
        }
        $locale = $this->currentLocale->apply($request);
        if (null !== $locale) {
            $request->attributes->set('_locale', $locale);
        }
    }
}

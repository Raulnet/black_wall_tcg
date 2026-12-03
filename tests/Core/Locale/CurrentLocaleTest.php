<?php

declare(strict_types=1);

namespace App\Tests\Core\Locale;

use App\Core\Locale\CurrentLocale;
use App\Core\Locale\CurrentLocaleListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * The language the site is shown in is a session-backed choice applied to every request (ADR 0514), so a mistake in
 * it is not a wrong word — it is a whole site that switches language under a url that never asked, or a choice that
 * does not hold to the next page. Each rule of `CurrentLocale`'s table has its test.
 */
final class CurrentLocaleTest extends TestCase
{
    private const ENABLED = ['en', 'fr'];

    private Session $session;

    private CurrentLocale $currentLocale;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $this->currentLocale = new CurrentLocale(self::ENABLED);
    }

    public function test_a_first_visit_has_no_language_and_starts_no_session(): void
    {
        $request = new Request();
        $request->setSession($this->session);

        self::assertNull($this->currentLocale->apply($request));
        self::assertFalse($this->session->isStarted(), 'a request without a previous session opens none');
    }

    public function test_an_enabled_locale_in_the_url_is_served_and_remembered(): void
    {
        self::assertSame('fr', $this->currentLocale->apply($this->request(['locale' => 'fr'])));
        self::assertSame('fr', $this->currentLocale->apply($this->request()), 'the next page, no parameter');
        self::assertSame('fr', $this->currentLocale->stored($this->request()));
    }

    public function test_the_url_always_wins_over_the_session_and_updates_it(): void
    {
        $this->currentLocale->apply($this->request(['locale' => 'fr']));

        self::assertSame('en', $this->currentLocale->apply($this->request(['locale' => 'en'])));
        self::assertSame('en', $this->currentLocale->apply($this->request()));
    }

    /**
     * A value outside `framework.enabled_locales` is ignored, and does not clear: `?locale=fr_FR` is the rules API's
     * own vocabulary (ADR 0180), `?locale=de` a language the site does not ship.
     */
    public function test_a_value_outside_the_enabled_locales_is_ignored_and_keeps_the_stored_one(): void
    {
        self::assertNull($this->currentLocale->apply($this->request(['locale' => 'de'])));
        $this->currentLocale->apply($this->request(['locale' => 'fr']));

        foreach (['de', 'fr_FR', 'FR', '', 'en '] as $ignored) {
            self::assertSame('fr', $this->currentLocale->apply($this->request(['locale' => $ignored])), $ignored);
        }
        self::assertSame('fr', $this->currentLocale->apply($this->request(['locale' => ['fr']])), 'an array');
        self::assertSame('fr', $this->currentLocale->stored($this->request()));
    }

    public function test_a_stored_language_the_configuration_no_longer_enables_is_not_served(): void
    {
        $this->currentLocale->apply($this->request(['locale' => 'fr']));

        self::assertNull((new CurrentLocale(['en']))->apply($this->request()));
    }

    public function test_without_a_session_the_url_still_says_the_language_of_its_own_request(): void
    {
        self::assertSame('fr', $this->currentLocale->apply(new Request(['locale' => 'fr'])));
        self::assertNull($this->currentLocale->apply(new Request()));
    }

    public function test_the_listener_poses_the_language_before_symfony_reads_it(): void
    {
        $this->currentLocale->apply($this->request(['locale' => 'fr']));
        $request = $this->request();

        $this->listen($request, HttpKernelInterface::MAIN_REQUEST);

        self::assertSame('fr', $request->attributes->get('_locale'));
    }

    public function test_the_listener_leaves_a_request_it_has_nothing_to_say_about(): void
    {
        $request = $this->request();
        $this->listen($request, HttpKernelInterface::MAIN_REQUEST);
        self::assertFalse($request->attributes->has('_locale'), 'no language chosen: Symfony default');

        $this->currentLocale->apply($this->request(['locale' => 'fr']));
        $sub = $this->request();
        $this->listen($sub, HttpKernelInterface::SUB_REQUEST);
        self::assertFalse($sub->attributes->has('_locale'), 'a sub-request inherits from its parent');

        $named = $this->request();
        $named->attributes->set('_locale', 'en');
        $this->listen($named, HttpKernelInterface::MAIN_REQUEST);
        self::assertSame('en', $named->attributes->get('_locale'), 'a route that names its language keeps it');

        $stateless = $this->request();
        $stateless->attributes->set('_stateless', true);
        $this->listen($stateless, HttpKernelInterface::MAIN_REQUEST);
        self::assertFalse($stateless->attributes->has('_locale'), 'a stateless route opens no session');
    }

    /** @param array<string, mixed> $query */
    private function request(array $query = []): Request
    {
        $request = new Request($query);
        $request->setSession($this->session);
        // What a browser sends back once a session exists: the cookie that makes it a PREVIOUS session.
        $request->cookies->set($this->session->getName(), 'id');

        return $request;
    }

    private function listen(Request $request, int $type): void
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        (new CurrentLocaleListener($this->currentLocale))(new RequestEvent($kernel, $request, $type));
    }
}

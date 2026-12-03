<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalCardNames;
use App\Repository\DeckRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Yaml\Yaml;

/**
 * One-piece E6/4.1 and E6/4.2 — the creation screen and the game page (the Ink Panel board) for One Piece.
 *
 * The creation screen offers One Piece from the contracts: the decks are the viewer's or imported ones whose checklist
 * holds (`PlayableDecks`), each naming its Leader; seat 0 is the human, seat 1 the CPU at the plugin's default. The
 * game page is the plugin's own template (`session/one_piece/play.html.twig`), the read-only board.
 *
 * E6/4.2.1 (ADR 0370): the board speaks the language of the request, English by default, its texts from the
 * `onepiece_board` pool — the template translates its own and serves the JS the whole catalogue (`data-texts`), each
 * hole left named. The older French tests set the request's `_locale` themselves, before Symfony's locale listener
 * reads it; since E6/4.26 (ADR 0514, 0515) the board asks for it by its selector, `?locale=` kept in session by the
 * Core, and the tests of the selector go through that real path.
 *
 * Fixtures: the technique of `GameSessionOnePieceTest` — the game, the cards of the two demonstration lists and the
 * decks they import into, written inside a transaction rolled back after each test.
 */
final class SessionOnePiecePagesTest extends WebTestCase
{
    private const string DECKS = __DIR__ . '/../../src/Plugin/OnePieceCardGame/Resources/Decks/';
    private const array LISTS = ['demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'];
    private const string ILLEGAL = "# Illégal pour l'écran\n1xOP16-001 Portgas D. Ace\n4xOP16-002 Izo\n";
    private const string POOL = __DIR__
        . '/../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.%s.yaml';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    /** @var array<string, int> deck id by list name */
    private array $decks = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->game = $this->importCards();
        $this->decks = $this->importDecks($this->game);
        $this->client->loginUser($this->player());
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_creation_screen_offers_the_legal_decks_with_their_leader(): void
    {
        $crawler = $this->client->request('GET', sprintf('/games/%d/sessions/new', $this->game->getId()));

        self::assertResponseIsSuccessful();
        foreach ([0, 1] as $seat) {
            $options = $crawler->filter(sprintf('#deck-%d option', $seat));
            $values = $options->each(static fn ($option): string => (string) $option->attr('value'));
            self::assertSame(
                ['random', (string) $this->decks[self::LISTS[1]], (string) $this->decks[self::LISTS[0]]],
                $values,
                'the two legal lists by name, and not the imported list whose checklist fails',
            );
            $ace = $crawler->filter(sprintf('#deck-%d option[value="%d"]', $seat, $this->decks[self::LISTS[0]]));
            self::assertStringContainsString('Portgas D. Ace', $ace->text(), 'the option names its Leader');
            self::assertSame('Leader — Portgas D. Ace · OP16-001', $ace->attr('data-preview-text'));
            self::assertCount(1, $crawler->filter(sprintf('[data-seat="%d"] [data-deck-preview]', $seat)));
        }
    }

    public function test_seat_0_is_the_human_and_seat_1_the_cpu_at_the_plugin_default(): void
    {
        $crawler = $this->client->request('GET', sprintf('/games/%d/sessions/new', $this->game->getId()));

        self::assertResponseIsSuccessful();
        self::assertSame(['human'], $crawler->filter('[data-seat="0"] [data-controller]')->each(
            static fn ($radio): string => (string) $radio->attr('value'),
        ));
        self::assertSame(['cpu'], $crawler->filter('[data-seat="1"] [data-controller]')->each(
            static fn ($radio): string => (string) $radio->attr('value'),
        ));
        $selected = $crawler->filter('#behaviour-1 option[selected]');
        self::assertSame('random_legal:kind', $selected->attr('value'));
        self::assertStringContainsString('(default)', $selected->text());
        self::assertCount(1, $crawler->filter('#behaviour-1 option'), 'the only behaviour offered (ADR 0365)');
    }

    public function test_the_game_page_is_the_plugin_s_read_only_page_without_the_riftbound_board(): void
    {
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $this->createSession()));

        self::assertResponseIsSuccessful();
        $board = $crawler->filter('.op-ink.op-game[data-op-board]');
        self::assertCount(1, $board, 'the Ink Panel board (E6/4.2), on its .op-ink container');
        self::assertSame('0', $board->attr('data-viewer'), 'the connected player holds seat 0');
        $cards = (array) json_decode((string) $board->attr('data-cards'), true);
        self::assertArrayHasKey('OP16-001', $cards);
        self::assertArrayHasKey('OP16-022', $cards, 'the printed catalogue of both lists, keyed by number');
        [$french, $english] = $this->names('OP16-001');
        self::assertNotSame($french, $english, 'the Leader has two names (Portgas D. Ace, Portgas.D.Ace)');
        self::assertSame(
            ['name' => $english, 'category' => 'leader', 'life' => 5],
            array_intersect_key((array) $cards['OP16-001'], ['name' => 1, 'category' => 1, 'life' => 1]),
            'the English page names a card in English (ADR 0433)',
        );
        foreach (['top', 'bottom'] as $half) {
            self::assertCount(1, $crawler->filter(sprintf('.op-bd > section.op-bp[data-half="%s"]', $half)));
            self::assertCount(1, $crawler->filter(sprintf('.op-bd > .op-bd-hand[data-hand="%s"]', $half)));
        }
        self::assertCount(1, $crawler->filter('.op-bd > .op-mid[data-mid]'));
        self::assertCount(1, $crawler->filter('.op-side .op-side__sec--log ol.op-log:empty'), 'the journal, EMPTY');
        self::assertCount(1, $crawler->filter('.op-side [data-ask]'));
        self::assertSame(['keys', 'hands'], $crawler->filter('.op-tools button:not([disabled])')->each(
            static fn ($button): string => (string) $button->attr('data-tool'),
        ), 'two tools on, the board keys (E6/4.28) and the hands (E6/4.6.2)');
        self::assertSame('false', $crawler->filter('[data-tool="hands"]')->attr('aria-pressed'));
        self::assertCount(1, $crawler->filter('.op-bd > .op-handbar--mine[data-handbar="bottom"][hidden]'));
        self::assertCount(1, $crawler->filter('ol.op-log[tabindex="0"][role="log"]'), 'the journal takes the focus');
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('/js/session/main.js', $html, 'the Riftbound board is not loaded');
        self::assertStringNotContainsString('/css/rb-bd-', $html);
        foreach (['theme-ink-panel.css', 'op-anim.css', 'op-fonts.css', 'op-anim.js', 'op-dnd.js', 'op-look.js'] as $file) {
            self::assertStringContainsString('/onepiece/ink-panel/' . $file, $html);
        }
        self::assertStringContainsString('/js/session-onepiece/board.js', $html);
        // The board's application sheet (E6/4.36), after the layer it completes; every file it names is served.
        self::assertGreaterThan(
            (int) strpos($html, '/onepiece/ink-panel/theme-ink-panel.css'),
            (int) strpos($html, '/css/op-app.css'),
            'op-app.css is loaded after the theme',
        );
        $public = __DIR__ . '/../../public';
        preg_match_all('~url\((/[^)]+)\)~', (string) file_get_contents($public . '/css/op-app.css'), $urls);
        self::assertSame([
            '/images/game/one_piece/back-deck.png', '/images/game/one_piece/back-don.png',
            '/images/game/one_piece/back-leader.png', '/images/game/one_piece/don_face.jpg',
        ], $urls[1]);
        foreach ($urls[1] as $url) {
            self::assertFileExists($public . $url);
        }
        $outside = '//*[contains(concat(" ", normalize-space(@class)), " op-")'
            . ' and not(ancestor-or-self::*[contains(concat(" ", normalize-space(@class), " "), " op-ink ")])]';
        self::assertCount(0, $crawler->filterXPath($outside), 'no .op-* class outside an .op-ink container (ADR 0184)');
    }

    public function test_the_board_speaks_english_by_default_word_for_word(): void
    {
        $id = $this->createSession();
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));

        self::assertResponseIsSuccessful();
        self::assertSame(sprintf('Game #%d — One Piece Card Game', $id), $crawler->filter('title')->text());
        self::assertSame('Game tools', $crawler->filter('nav.op-tools')->attr('aria-label'));
        self::assertSame(
            ['Games played', 'Resume the game at the start of a turn', 'Board keys',
                'Show or hide the hands', 'Full journal (to come)', 'Concede the game', 'English', 'Français'],
            $crawler->filter('.op-tools__btn')->each(static fn ($button): string => (string) $button->attr('title')),
        );
        // « Concede » (E6/4.22) is served hidden and off: `board.js` shows it to the seat that plays, from turn 1 on.
        $concede = $crawler->filter('.op-tools__btn[data-tool="concede"]');
        self::assertNotNull($concede->attr('hidden'));
        self::assertNotNull($concede->attr('disabled'));
        self::assertSame('Concede the game?', $crawler->filter('[data-concede] .op-modal__title')->text());
        self::assertNotNull($crawler->filter('[data-concede]')->attr('hidden'), 'the confirmation is served closed');
        self::assertSame(sprintf('/api/sessions/%d/concede', $id), $crawler->filter('[data-op-board]')
            ->attr('data-concede-url'));
        // The board keys (E6/4.28): the tool is on, its sheet served closed and empty — `board-keys-gesture.js` lists.
        self::assertNull($crawler->filter('.op-tools__btn[data-tool="keys"]')->attr('disabled'));
        self::assertNotNull($crawler->filter('[data-keys]')->attr('hidden'), 'the key list is served closed');
        self::assertSame('Board keys', $crawler->filter('[data-keys] .op-modal__title')->text());
        self::assertSame('', trim($crawler->filter('[data-keys] [data-keys-list]')->text()));
        self::assertSame(['R', '?', 'Spc'], $crawler->filter('.op-tools__key')->each(
            static fn ($key): string => $key->text(),
        ));
        // The way back to the games list (E6/4.35): a button of the bar that stays a link, named by its key — and the
        // FIRST child of the bar, before « resume » (E6/4.37.1, ADR 0465).
        $games = $crawler->filter(sprintf('.op-tools a.op-tools__btn[href="/sessions?game=%d"]', $this->game->getId()));
        self::assertCount(1, $games);
        self::assertSame('games', $games->attr('aria-label'));
        self::assertSame('Games played', $games->attr('title'));
        self::assertSame('', trim($games->text()), 'no text in the button, its icon only');
        self::assertCount(1, $games->filter('svg[aria-hidden="true"]'));
        self::assertSame('a', $crawler->filter('nav.op-tools > *')->first()->nodeName());
        self::assertCount(0, $crawler->filter('a.op-tools__label'), 'the rank alone stays a label');
        self::assertSame("Opponent's hand", $crawler->filter('[data-hand="top"]')->attr('aria-label'));
        self::assertSame(['Journal', 'In play'], $crawler->filter('.op-side__tag')->each(
            static fn ($tag): string => $tag->text(),
        ));
        // The marker of a requested journal page (E6/4.32) is served hidden, next to the hint it stands in for.
        self::assertSame(
            ['the whole game · scroll up ↑', 'loading earlier moves…', 'battle'],
            $crawler->filter('.op-side__hint')->each(static fn ($hint): string => $hint->text()),
        );
        self::assertSame($this->pool('en'), $this->texts($crawler), 'the whole English catalogue, holes named');
    }

    public function test_the_board_speaks_french_when_the_request_does(): void
    {
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        \assert($dispatcher instanceof EventDispatcherInterface);
        // Before `LocaleListener::onKernelRequest` (16), which reads `_locale`, after the router (32).
        $dispatcher->addListener(KernelEvents::REQUEST, static function (RequestEvent $event): void {
            $event->getRequest()->attributes->set('_locale', 'fr');
        }, 20);
        $id = $this->createSession();
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));

        self::assertResponseIsSuccessful();
        self::assertSame(sprintf('Partie #%d — One Piece Card Game', $id), $crawler->filter('title')->text());
        self::assertSame('Outils de la partie', $crawler->filter('nav.op-tools')->attr('aria-label'));
        // The way back to the games list is the first of the bar (E6/4.37.1, ADR 0465), « resume » the second.
        self::assertSame('Parties jouées', $crawler->filter('.op-tools__btn')->first()->attr('title'));
        self::assertSame(
            "Reprendre la partie au début d'un tour",
            $crawler->filter('.op-tools__btn')->eq(1)->attr('title'),
        );
        self::assertSame(['R', '?', 'Esp'], $crawler->filter('.op-tools__key')->each(
            static fn ($key): string => $key->text(),
        ));
        self::assertSame('parties', $crawler->filter('.op-tools a.op-tools__btn')->attr('aria-label'));
        self::assertSame('Parties jouées', $crawler->filter('.op-tools a.op-tools__btn')->attr('title'));
        self::assertSame('Main adverse', $crawler->filter('[data-hand="top"]')->attr('aria-label'));
        self::assertSame('Adversaire', $crawler->filter('[data-half="top"]')->attr('aria-label'));
        self::assertSame(['Journal', 'En jeu'], $crawler->filter('.op-side__tag')->each(
            static fn ($tag): string => $tag->text(),
        ));
        self::assertSame($this->pool('fr'), $this->texts($crawler), 'the whole French catalogue, holes named');
    }

    /**
     * One-piece E6/4.26: each language renders the board without a text of the other. Every text the page shows — the
     * text of each leaf element and its `aria-label`, `title`, `alt` — is set against the texts that only the other
     * pool writes (those with no hole, and that the own pool does not write too: « Journal » is both).
     */
    public function test_each_language_renders_the_board_without_a_text_of_the_other(): void
    {
        $id = $this->createSession();
        $pools = ['en' => $this->pool('en'), 'fr' => $this->pool('fr')];
        foreach (['en' => 'fr', 'fr' => 'en'] as $locale => $other) {
            $crawler = $this->client->request('GET', sprintf('/sessions/%d?locale=%s', $id, $locale));

            self::assertResponseIsSuccessful();
            self::assertSame($locale, $crawler->filter('html')->attr('lang'));
            self::assertSame($pools[$locale], $this->texts($crawler), $locale);
            $foreign = array_diff(
                array_filter($pools[$other], static fn (mixed $text): bool => !str_contains((string) $text, '{')),
                $pools[$locale],
            );
            $shown = $this->shown($crawler);
            self::assertGreaterThan(40, count($shown), $locale);
            self::assertSame([], array_values(array_intersect($shown, $foreign)), "no $other text on the $locale board");
        }
    }

    /**
     * One-piece E6/4.26 (ADR 0514, 0515): the selector of the toolbar is two links that reload THIS address — its
     * query kept, the rank `?sequence=N` with it — with `locale` set; the language rendered carries `aria-current`.
     * The choice holds: the next page without a parameter, and the journal line `/state` serves, are in French.
     */
    public function test_the_language_chosen_on_the_board_holds_to_the_next_page_and_the_journal(): void
    {
        $id = $this->createSession(['cpu', 'cpu']);
        $line = $this->namingLine($id);
        [$french, $english] = $this->names((string) $line['params']['number']);
        $crawler = $this->client->request('GET', sprintf('/sessions/%d?sequence=%d', $id, $line['sequence']));

        $links = $crawler->filter('nav.op-tools [role="group"] a.op-tools__btn.op-tools__lang');
        self::assertSame('Language', $crawler->filter('nav.op-tools [role="group"]')->attr('aria-label'));
        self::assertSame(['EN', 'FR'], $links->each(static fn ($link): string => trim($link->text())));
        self::assertSame(['en', 'fr'], $links->each(static fn ($link): string => (string) $link->attr('hreflang')));
        self::assertSame(['English', 'Français'], $links->each(static fn ($link): string => (string) $link->attr('title')));
        self::assertSame(['true', null], $links->each(static fn ($link): ?string => $link->attr('aria-current')));
        self::assertSame(
            sprintf('/sessions/%d?sequence=%d&locale=fr', $id, $line['sequence']),
            $links->eq(1)->attr('href'),
            'the same address, at the same rank',
        );
        self::assertSame($english, $this->lineAt($id, $line['sequence'], $line['key'])['params']['cardname']);

        $crawler = $this->client->click($links->eq(1)->link());
        self::assertResponseIsSuccessful();
        self::assertSame('fr', $crawler->filter('html')->attr('lang'));
        self::assertSame([null, 'true'], $crawler->filter('nav.op-tools a.op-tools__lang')
            ->each(static fn ($link): ?string => $link->attr('aria-current')));
        self::assertSame('Langue', $crawler->filter('nav.op-tools [role="group"]')->attr('aria-label'));

        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));
        self::assertSame('fr', $crawler->filter('html')->attr('lang'), 'the next page, no parameter');
        self::assertSame('Outils de la partie', $crawler->filter('nav.op-tools')->attr('aria-label'));
        $served = $this->lineAt($id, $line['sequence'], $line['key']);
        self::assertSame($french, $served['params']['cardname'], 'the journal follows the language of the session');
        self::assertStringContainsString((string) $french, (string) $served['text']);

        $crawler = $this->client->request('GET', sprintf('/sessions/%d?locale=en', $id));
        self::assertSame('en', $crawler->filter('html')->attr('lang'));
        self::assertSame($english, $this->lineAt($id, $line['sequence'], $line['key'])['params']['cardname']);
    }

    /**
     * One-piece E5/4.33, livrable 3 (ADR 0433): a card bears the same name in the board's catalogue (`data-cards`, read
     * by the panel, the hand, the enlarged card, `alt` and `aria-label`) and in the journal line that names it, in
     * both languages — the fallback of `JournalCardNames::pick()`. Every number of the two lists is checked against
     * that fallback, and one real line of a CPU-against-CPU game against the catalogue of the page.
     */
    public function test_a_card_bears_the_same_name_on_the_board_and_in_the_journal_in_both_languages(): void
    {
        $id = $this->createSession(['cpu', 'cpu']);
        $line = $this->namingLine($id);
        $number = (string) $line['params']['number'];
        [$french, $english] = $this->names($number);
        self::assertNotSame($french, $english, sprintf('%s has two names', $number));
        self::assertNotNull($french, $number);
        self::assertNotNull($english, $number);
        $twoNames = 0;
        foreach (['en' => $english, 'fr' => $french] as $locale => $name) {
            if ('fr' === $locale) {
                $this->speakFrench();
            }
            $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));
            self::assertResponseIsSuccessful();
            $cards = (array) json_decode((string) $crawler->filter('[data-op-board]')->attr('data-cards'), true);
            foreach ($cards as $each => $card) {
                [$fr, $en] = $this->names((string) $each);
                $twoNames += $fr !== $en ? 1 : 0;
                self::assertSame(JournalCardNames::pick($fr, $en, $locale), $card['name'], "$each in $locale");
            }
            $served = $this->lineAt($id, $line['sequence'], $line['key']);
            self::assertSame($name, $served['params']['cardname'], $locale);
            self::assertSame($name, $cards[$number]['name'], $locale);
            self::assertStringContainsString($name, (string) $served['text'], $locale);
        }
        self::assertGreaterThan(0, $twoNames, 'the lists carry cards with two names');
    }

    /**
     * One-piece E6/4.12.1 (ADR 0455, point 1): the catalogue serves each card's printed text in English, the cards'
     * reference language (ADR 0206), in both languages of the page — its text, then its `[Trigger]` text (2.11.2) on
     * the next line, `null` for a card that prints neither. Every number of the two lists is checked.
     */
    public function test_the_catalogue_serves_the_printed_english_text_in_both_languages(): void
    {
        $id = $this->createSession();
        $served = [];
        foreach (['en', 'fr'] as $locale) {
            if ('fr' === $locale) {
                $this->speakFrench();
            }
            $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));
            self::assertResponseIsSuccessful();
            $served[$locale] = (array) json_decode((string) $crawler->filter('[data-op-board]')->attr('data-cards'), true);
        }
        self::assertSame(array_column($served['en'], 'text'), array_column($served['fr'], 'text'), 'English in both');
        $texts = 0;
        foreach ($served['en'] as $number => $printed) {
            $card = $this->entityManager()->getRepository(CardOnePiece::class)->findOneBy([
                'game' => $this->game, 'cardNumber' => (string) $number, 'originId' => (string) $number,
            ]);
            self::assertInstanceOf(CardOnePiece::class, $card, (string) $number);
            $parts = array_values(array_filter(
                [$card->getEnglishText(), $card->getEnglishTriggerText()],
                static fn (?string $part): bool => null !== $part && '' !== $part,
            ));
            $text = [] === $parts ? null : implode("\n", $parts);
            self::assertSame($text, null === $printed['text'] ? null : self::read($printed['text']), (string) $number);
            $texts += null !== $printed['text'] ? 1 : 0;
        }
        self::assertGreaterThan(0, $texts, 'the lists carry cards with a text');
    }

    /**
     * One-piece E6/4.12.2 (ADR 0458, point 2): the text the catalogue serves is ALREADY MARKED UP — escaped, each
     * bracketed keyword of the dictionary a pastille (`.op-kw`), every other `[…]` in letters. Every number of the
     * two lists of the e2e: its markup, read back (pastilles turned into their brackets, entities decoded), is the
     * printed English text (a DON!! threshold « ×N » read back as its printed « xN », E6/4.12.3); no `<` of the text
     * survives unescaped; every pastille names a bracketed form the dictionary declares; and the lists do carry
     * pastilles of the three kinds the design draws.
     */
    public function test_the_catalogue_serves_the_text_marked_up_with_the_keywords_of_the_dictionary(): void
    {
        $id = $this->createSession();
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));
        self::assertResponseIsSuccessful();
        $served = (array) json_decode((string) $crawler->filter('[data-op-board]')->attr('data-cards'), true);
        $declared = $this->declaredEnglishForms();
        $classes = [];
        foreach ($served as $number => $printed) {
            if (null === $printed['text']) {
                continue;
            }
            $html = (string) $printed['text'];
            $outside = (string) preg_replace('~<span class="op-kw[^"]*">.*?</span>(</span>)?~', '', $html);
            self::assertStringNotContainsString('<', $outside, "$number: nothing but a pastille is markup");
            preg_match_all(
                '~<span class="(op-kw[^"]*)">((?:[^<]|<span class="op-kw__x">×[0-9]+</span>)*)</span>~',
                $html,
                $pastilles,
                \PREG_SET_ORDER,
            );
            foreach ($pastilles as [, $class, $word]) {
                $classes[$class] = true;
                $printed = self::printedThreshold(html_entity_decode(strip_tags($word), \ENT_QUOTES | \ENT_HTML5));
                $form = '[' . $printed . ']';
                self::assertContains((string) preg_replace('/[0-9]+/', 'X', $form), $declared, "$number: $form");
            }
        }
        self::assertSame(
            ['op-kw', 'op-kw op-kw--effect', 'op-kw op-kw--trigger'],
            self::sorted(array_keys($classes)),
            'the three weights of the design are served',
        );
    }

    /** The text a served markup says: each pastille back into its brackets, its entities decoded. */
    private static function read(string $html): string
    {
        $bracketed = (string) preg_replace_callback(
            '~<span class="op-kw[^"]*">((?:[^<]|<span class="op-kw__x">×[0-9]+</span>)*)</span>~',
            static fn (array $m): string => '[' . self::printedThreshold(strip_tags($m[1])) . ']',
            $html,
        );

        return html_entity_decode($bracketed, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
    }

    /**
     * The one rewrite the markup makes of a printed word (E6/4.12.3, ADR 0489 point 3): the threshold of `[DON!! xN]`
     * served « ×N » reads back as the « xN » the card prints.
     */
    private static function printedThreshold(string $word): string
    {
        return (string) preg_replace('/×([0-9]+)$/u', 'x$1', $word);
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }

    /** @return list<string> every bracketed English form the dictionary declares, its parameter as `X` */
    private function declaredEnglishForms(): array
    {
        $path = \dirname(__DIR__, 2) . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';
        $dictionary = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        $forms = [];
        foreach ($dictionary['keywords'] as $entry) {
            if (true === $entry['bracketed'] && \is_array($entry['english'] ?? null)) {
                $forms[] = (string) $entry['english']['printed'];
                foreach ($entry['english']['variants'] ?? [] as $variant) {
                    $forms[] = (string) $variant['form'];
                }
            }
        }

        return $forms;
    }

    /** Before `LocaleListener::onKernelRequest` (16), which reads `_locale`, after the router (32). */
    private function speakFrench(): void
    {
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        \assert($dispatcher instanceof EventDispatcherInterface);
        $dispatcher->addListener(KernelEvents::REQUEST, static function (RequestEvent $event): void {
            $event->getRequest()->attributes->set('_locale', 'fr');
        }, 20);
    }

    /**
     * Advances a CPU-against-CPU game until a journal line names a card with two names.
     *
     * @return array<string, mixed> that line, as `/state` serves it in English
     */
    private function namingLine(int $id): array
    {
        for ($guard = 0; $guard < 400; ++$guard) {
            $projection = $this->projection($id);
            foreach ((array) $projection['journal'] as $line) {
                \assert(is_array($line) && is_array($line['params']));
                if (isset($line['params']['number'])) {
                    [$french, $english] = $this->names((string) $line['params']['number']);
                    if ($french !== $english) {
                        return $line;
                    }
                }
            }
            $this->client->request(
                'POST',
                sprintf('/api/sessions/%d/advance', $id),
                server: ['CONTENT_TYPE' => 'application/json'],
                content: json_encode(['seq' => $projection['sequence']], JSON_THROW_ON_ERROR),
            );
            self::assertResponseIsSuccessful();
        }
        self::fail('no journal line names a card with two names');
    }

    /** @return array<string, mixed> the line of `$sequence` and `$key`, as `/state` serves it now */
    private function lineAt(int $id, mixed $sequence, mixed $key): array
    {
        foreach ((array) $this->projection($id)['journal'] as $line) {
            \assert(is_array($line));
            if ($line['sequence'] === $sequence && $line['key'] === $key) {
                return $line;
            }
        }
        self::fail('the line is no longer served');
    }

    /** @return array<string, mixed> the projection `/state` serves */
    private function projection(int $id): array
    {
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        self::assertResponseIsSuccessful();
        $body = (array) json_decode((string) $this->client->getResponse()->getContent(), true);
        \assert(is_array($body['data']) && is_array($body['data']['projection']));

        return $body['data']['projection'];
    }

    /** @return array{?string, ?string} the French then the English name of `$number`'s base printing (ADR 0191) */
    private function names(string $number): array
    {
        $card = $this->entityManager()->getRepository(CardOnePiece::class)->findOneBy([
            'game' => $this->game, 'cardNumber' => $number, 'originId' => $number,
        ]);
        self::assertInstanceOf(CardOnePiece::class, $card, $number);

        return [$card->getName(), $card->getEnglishName()];
    }

    /**
     * Creates a game and returns its id.
     *
     * @param array{string, string} $controllers who plays each seat: the human at seat 0 against the CPU by default
     */
    private function createSession(array $controllers = ['human', 'cpu']): int
    {
        $this->client->request(
            'POST',
            '/api/sessions',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seats' => [
                ['deck' => $this->decks[self::LISTS[0]], 'controller' => $controllers[0]],
                ['deck' => $this->decks[self::LISTS[1]], 'controller' => $controllers[1]],
            ], 'seed' => 7], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $body = (array) json_decode((string) $this->client->getResponse()->getContent(), true);
        \assert(is_array($body['data']));

        return (int) $body['data']['sessionId'];
    }

    /** @return array<mixed> the catalogue the board serves its JS (`data-texts`) */
    private function texts(\Symfony\Component\DomCrawler\Crawler $crawler): array
    {
        return (array) json_decode((string) $crawler->filter('[data-op-board]')->attr('data-texts'), true);
    }

    /** @return list<string> what the page shows: each leaf element's text and its `aria-label`, `title`, `alt` */
    private function shown(\Symfony\Component\DomCrawler\Crawler $crawler): array
    {
        $shown = [];
        foreach ($crawler->filter('body *') as $node) {
            \assert($node instanceof \DOMElement);
            if (\in_array($node->nodeName, ['script', 'style'], true)) {
                continue;
            }
            if (0 === $node->childElementCount && '' !== trim($node->textContent)) {
                $shown[] = trim($node->textContent);
            }
            foreach (['aria-label', 'title', 'alt'] as $attribute) {
                if ('' !== $node->getAttribute($attribute)) {
                    $shown[] = $node->getAttribute($attribute);
                }
            }
        }

        return $shown;
    }

    /** @return array<mixed> a translation file of the board, as written */
    private function pool(string $locale): array
    {
        return (array) Yaml::parseFile(sprintf(self::POOL, $locale));
    }

    private function importCards(): Game
    {
        $entityManager = $this->entityManager();
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $entityManager->persist($game);
        $entityManager->flush();

        $parser = new OnePieceDeckListParser();
        $numbers = [];
        foreach (self::LISTS as $list) {
            foreach ($parser->parse($this->text($list))->lines as $line) {
                $numbers[$line->cardNumber] = true;
            }
        }
        $document = json_decode((string) file_get_contents(TrackedCorpus::PATH), true, flags: JSON_THROW_ON_ERROR);
        \assert(is_array($document) && is_array($document['cards']));
        $document['cards'] = array_values(array_filter(
            $document['cards'],
            static fn (array $card): bool => isset($numbers[$card['number']]),
        ));
        (new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        ))->import($game, $document, new OnePieceCardImportOptions());

        return $game;
    }

    /** @return array<string, int> */
    private function importDecks(Game $game): array
    {
        $importer = static::getContainer()->get(OnePieceDeckImporter::class);
        \assert($importer instanceof OnePieceDeckImporter);
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);
        $parser = new OnePieceDeckListParser();
        $decks = [];
        foreach ([...self::LISTS, null] as $list) {
            $parsed = $parser->parse($list === null ? self::ILLEGAL : $this->text($list));
            $importer->import($parsed, $game);
            $this->entityManager()->flush();
            $deck = $repository->findOneBy(['name' => $parsed->name, 'game' => $game]);
            self::assertNotNull($deck, $parsed->name);
            $decks[$list ?? 'illegal'] = (int) $deck->getId();
        }

        return $decks;
    }

    private function text(string $list): string
    {
        return (string) file_get_contents(self::DECKS . $list . '.txt');
    }

    private function player(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);

        return $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\Service\GameSessionService;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `/sessions` — la collection des parties jouées.
 *
 * Ce qu'elle garde tient en trois faits, et chacun a coûté une décision :
 *
 * - **elle liste tout**, y compris les parties de `{jeu}:game:init` qui n'ont pas de joueur :
 *   les cacher ferait d'elle une vue partielle sans le dire ;
 * - **elle demande un compte** depuis le 2026-08-16, comme le reste du bloc « session »
 *   (`.agent/routing.md`) — la deuxième puce disait l'inverse jusque-là, et la moitié de ce
 *   fichier a été retournée avec elle : chaque test se connecte, et un test dédié éprouve le
 *   refus. **Ce que la page montre n'a pas changé**, ce qui est la propriété que les trois
 *   filtres continuent de tenir : un compte connecté voit TOUTES les parties, y compris celles
 *   des autres, `?user=` restant un critère et jamais une garde ;
 * - **ses critères sont dans l'URL**, donc « mes parties » est `?user=<id>` et se partage.
 *
 * Les sessions sont montées **à la main** ici, sans passer par le moteur : ce qu'on éprouve est
 * une requête et un gabarit, et un vrai montage lierait ce test à la disponibilité du corpus.
 * `GameSessionControllerTest` couvre le chemin qui produit réellement une partie.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class SessionListPageTest extends WebTestCase
{
    /** @var list<int> */
    private array $sessionIds = [];

    private ?int $userId = null;

    private ?int $deckId = null;

    /**
     * La graine des trois parties montées ici, tirée par exécution.
     *
     * Les assertions portent sur **la présence de ces graines-là** et non sur un nombre de lignes :
     * la base de test n'est vidée qu'entre deux `make db-test`, donc un décompte absolu compterait
     * ce qu'un autre test aurait laissé et échouerait au mauvais endroit. Une graine est de toute
     * façon ce qui identifie une manche dans ce projet.
     *
     * @var array<string, int>
     */
    private array $seeds = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();

            // Après les sièges : la colonne est en `SET NULL`, donc l'ordre inverse passerait
            // sans erreur en laissant des sièges sans joueur.
            if ($this->userId !== null) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id = :id')
                    ->setParameter('id', $this->userId)->execute();
            }

            if ($this->deckId !== null) {
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :id')
                    ->setParameter('id', $this->deckId)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userId = null;
        $this->deckId = null;

        parent::tearDown();
    }

    /** Sans critère, la liste montre tout — y compris ce qu'aucun joueur n'a démarré. */
    public function test_the_list_shows_every_game_including_those_with_no_player(): void
    {
        $client = $this->clientWithSessions();

        $rows = $this->rows($client, '/sessions?game=0');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString((string) $this->seeds['owned'], $rows);
        self::assertStringContainsString((string) $this->seeds['anonymous'], $rows);
        self::assertStringContainsString((string) $this->seeds['cpu'], $rows);
    }

    /**
     * Le filtre « joueur » ne retient que les sièges de ce compte-là.
     *
     * C'est la question à laquelle `GameSession` seul ne sait pas répondre : `winnerIndex` est un
     * index et non un `User`, parce qu'un siège CPU n'a aucune ligne dans `user`. Un siège humain
     * **sans** compte — celui d'une ligne de commande — est donc écarté comme n'importe quel autre.
     */
    public function test_filtering_by_player_keeps_only_that_players_games(): void
    {
        $client = $this->clientWithSessions();

        $rows = $this->rows($client, sprintf('/sessions?game=0&user=%d', $this->userId));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString((string) $this->seeds['owned'], $rows);
        self::assertStringNotContainsString((string) $this->seeds['anonymous'], $rows);
        self::assertStringNotContainsString((string) $this->seeds['cpu'], $rows);
    }

    /** Le filtre de sièges sépare ce qu'un humain joue de ce que la machine joue seule. */
    public function test_filtering_by_seats_separates_human_games_from_cpu_only_ones(): void
    {
        $client = $this->clientWithSessions();

        $withHuman = $this->rows($client, '/sessions?game=0&players=with_human');
        self::assertStringContainsString((string) $this->seeds['owned'], $withHuman);
        self::assertStringContainsString((string) $this->seeds['anonymous'], $withHuman);
        self::assertStringNotContainsString((string) $this->seeds['cpu'], $withHuman);

        $cpuOnly = $this->rows($client, '/sessions?game=0&players=cpu_only');
        self::assertStringContainsString((string) $this->seeds['cpu'], $cpuOnly);
        self::assertStringNotContainsString((string) $this->seeds['owned'], $cpuOnly);
    }

    /**
     * **Un filtre sur les sièges ne doit pas amputer les sièges affichés.**
     *
     * C'est le piège que l'`EXISTS` de `GameSessionRepository` évite : réutiliser l'alias que la
     * requête sélectionne restreindrait la collection hydratée aux seules lignes retenues, et un
     * duel filtré sur « avec un humain » s'afficherait avec un seul joueur. Une corruption
     * silencieuse et purement visuelle, qu'aucune erreur ne signale.
     */
    public function test_a_seat_filter_does_not_hide_the_other_seat(): void
    {
        $client = $this->clientWithSessions();

        $crawler = $client->request('GET', '/sessions?game=0&players=with_human');

        $row = $crawler->filter('table.rb-table tbody tr')->reduce(
            fn ($node): bool => str_contains($node->text(), (string) $this->seeds['owned']),
        );

        self::assertCount(1, $row);
        self::assertStringContainsString('Human', $row->text());
        self::assertStringContainsString('CPU', $row->text());
    }

    /** Le statut est le seul état que le Core distingue sans ouvrir un payload du plugin. */
    public function test_filtering_by_state_uses_the_stored_status(): void
    {
        $client = $this->clientWithSessions();

        $rows = $this->rows($client, '/sessions?game=0&status=finished');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString((string) $this->seeds['cpu'], $rows);
        self::assertStringNotContainsString((string) $this->seeds['owned'], $rows);
    }

    /**
     * **La liste demande un compte, comme le reste du bloc** (Raulnet, 2026-08-16).
     *
     * Ce test disait le contraire — « un anonyme lit les parties et se voit proposer de se
     * connecter » — et il est retourné plutôt que supprimé : c'est le même énoncé, à l'envers, et
     * garder la route qu'il interroge est ce qui rend le revirement lisible dans le diff.
     *
     * La redirection vient du point d'entrée du pare-feu `form_login`, ce qu'on veut d'un écran
     * HTML — les lectures JSON du même bloc rendent un `401` écrit à la main, sans quoi `fetch()`
     * suivrait cette redirection jusqu'à parser du HTML.
     */
    public function test_an_anonymous_visitor_is_sent_to_the_login(): void
    {
        $client = static::createClient();

        $client->request('GET', '/sessions?game=0');

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    /**
     * Connecté, la liste sert **toutes** les parties — pas seulement celles du compte.
     *
     * L'autre moitié du test ci-dessus, et la seule qui dise que le revirement est bien une porte
     * et non un filtre : le compte de ce test ne tient aucun siège dans la partie `cpu`, et il la
     * voit quand même.
     */
    public function test_a_logged_in_visitor_is_offered_to_play(): void
    {
        $client = $this->clientWithSessions();

        $crawler = $client->request('GET', '/sessions?game=0');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('New game', $crawler->filter('.rb-pagehead__actions')->text());
        self::assertStringContainsString(
            (string) $this->seeds['cpu'],
            $crawler->filter('table.rb-table tbody')->text(),
            'se connecter ouvre la porte, ça ne restreint pas la liste',
        );
    }

    /** L'écran de création redirige un anonyme vers l'authentification, il ne l'affiche pas. */
    public function test_the_creation_screen_sends_an_anonymous_visitor_to_the_login(): void
    {
        $client = static::createClient();
        $game = $this->riftbound();

        $client->request('GET', sprintf('/games/%d/sessions/new', $game->getId()));

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    /**
     * Connecté, l'écran de création **nomme le compte sans en faire un champ**.
     *
     * `data-viewer` est ce que le JS écrit sous le siège humain ; c'est un affichage, jamais une
     * valeur envoyée — un champ « joueur » serait un champ qu'on pourrait mentir, et la route lit
     * de toute façon l'utilisateur de la requête. Le formulaire annonce aussi la règle du siège
     * unique là où §13.1 veut l'aide : sous le champ, avant toute erreur.
     */
    public function test_the_creation_screen_names_the_account_without_making_it_a_field(): void
    {
        $client = $this->clientWithSessions();

        // L'écran ne rend ses sièges que s'il a une liste à leur proposer, et `make db-test`
        // n'importe pas les decks : sans celui-ci, le gabarit affiche « no deck to play » et
        // l'assertion porterait sur un formulaire vide.
        $this->persistDeck();

        $crawler = $client->request('GET', sprintf('/games/%d/sessions/new', $this->riftbound()->getId()));

        self::assertResponseIsSuccessful();
        self::assertSame('lister-test', $crawler->filter('#session-form')->attr('data-viewer'));
        self::assertCount(0, $crawler->filter('#session-form input[name="user"], #session-form select[name="user"]'));
        self::assertStringContainsString('Only one seat can be human', $crawler->filter('.rb-seat')->first()->text());
    }

    /**
     * **Le comportement d'un siège CPU se CHOISIT à la création** (task-178, entrée 3, ADR 0105) : un
     * `<select>` par siège, une option par comportement que le plugin offre — avec son libellé et
     * sa description servis —, le défaut du plugin présélectionné et nommé. La description du choix
     * courant est déjà sous le champ au premier rendu, avant tout JS.
     */
    public function test_the_creation_screen_offers_the_plugin_behaviours_with_its_default_selected(): void
    {
        $client = $this->clientWithSessions();
        $this->persistDeck();

        $crawler = $client->request('GET', sprintf('/games/%d/sessions/new', $this->riftbound()->getId()));

        self::assertResponseIsSuccessful();
        $sessions = static::getContainer()->get(GameSessionService::class);
        \assert($sessions instanceof GameSessionService);
        $offered = array_map(
            static fn (SeatBehaviour $behaviour): string => $behaviour->id,
            $sessions->seatBehaviours($this->riftbound()),
        );

        foreach ([0, 1] as $seat) {
            $select = $crawler->filter(sprintf('#behaviour-%d[data-behaviour]', $seat));
            self::assertCount(1, $select, 'un sélecteur par siège');
            self::assertSame($offered, $select->filter('option')->each(
                static fn ($option): string => (string) $option->attr('value'),
            ), 'exactement la liste que le plugin offre, dans son ordre');

            $selected = $select->filter('option[selected]');
            self::assertCount(1, $selected);
            self::assertSame('deck_plan', $selected->attr('value'), 'le défaut du plugin est présélectionné');
            self::assertStringContainsString('(default)', $selected->text(), 'et nommé comme tel');

            $plays = $select->filter('option[value="plays_everything"]');
            self::assertSame('Plays everything', trim($plays->text()), 'le libellé servi, jamais l\'identifiant');
            self::assertNotSame('', (string) $plays->attr('data-description'));
        }

        self::assertStringContainsString(
            'Suit le plan déclaré du deck',
            $crawler->filter('#behaviour-help-1[data-behaviour-description]')->text(),
            'la description du défaut est sous le champ dès le premier rendu',
        );
    }

    /** La liste des parties écrit le LIBELLÉ du comportement d'un siège CPU, l'identifiant en titre. */
    public function test_the_list_names_a_cpu_behaviour_by_its_label(): void
    {
        $client = $this->clientWithSessions();

        $crawler = $client->request('GET', '/sessions?game=0');

        self::assertResponseIsSuccessful();
        $keywords = $crawler->filter('table.rb-table tbody .rb-keyword[title="keep"]');
        self::assertGreaterThan(0, $keywords->count());
        self::assertSame('Keep', trim($keywords->first()->text()));
    }

    /**
     * Trois parties du même jeu, choisies pour que chaque critère en retienne un nombre différent :
     * une avec un joueur nommé, une avec un humain anonyme (celle d'une ligne de commande), une
     * jouée par la machine seule et terminée.
     *
     * **Le client est connecté sur le joueur nommé** (2026-08-16) : la liste demande un compte
     * depuis le revirement, donc un client anonyme ne verrait plus qu'une redirection. C'est ce
     * compte-là et non celui des fixtures parce que `?user=` est éprouvé sur son identifiant — les
     * deux questions se répondent avec la même ligne.
     */
    private function clientWithSessions(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $game = $this->riftbound();

        $user = (new User())
            ->setEmail(sprintf('lister-%s@test.local', uniqid()))
            ->setUsername('lister-test')
            ->setPassword('irrelevant')
        ;
        $entityManager->persist($user);

        // Trois graines contiguës et improbables : elles identifient les lignes dans le HTML sans
        // qu'un décompte absolu ait à supposer une base vide.
        $base = random_int(1_000_000, 2_000_000_000);
        $this->seeds = ['owned' => $base, 'anonymous' => $base + 1, 'cpu' => $base + 2];

        $this->persistSession($entityManager, $game, $this->seeds['owned'], SessionStatus::Setup, $user);
        $this->persistSession($entityManager, $game, $this->seeds['anonymous'], SessionStatus::Setup, null);
        $this->persistSession(
            $entityManager,
            $game,
            $this->seeds['cpu'],
            SessionStatus::Finished,
            null,
            cpuOnly: true,
        );

        $entityManager->flush();

        $this->userId = (int) $user->getId();
        $client->loginUser($user);

        return $client;
    }

    /**
     * Un deck vide, juste pour que l'écran de création ait une liste à proposer.
     *
     * Aucune carte : le formulaire n'affiche qu'un nom, et le montage d'une manche — le seul geste
     * qui exigerait un deck jouable — appartient à `GameSessionControllerTest`.
     */
    private function persistDeck(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $deck = (new Deck())->setName('Session list test ' . uniqid());
        $deck->setGame($this->riftbound());

        $entityManager->persist($deck);
        $entityManager->flush();

        $this->deckId = (int) $deck->getId();
    }

    /** Le corps de la table, en texte — ce que les assertions de présence interrogent. */
    private function rows(KernelBrowser $client, string $url): string
    {
        $crawler = $client->request('GET', $url);

        return $crawler->filter('table.rb-table tbody')->text();
    }

    /**
     * Une session à deux sièges, montée à la main et **sans snapshot**.
     *
     * L'absence de snapshot est délibérée : la liste n'en lit aucun, elle en compte, et une
     * session sans état éprouve donc que le comptage rend zéro plutôt que de tomber.
     */
    private function persistSession(
        EntityManagerInterface $entityManager,
        Game $game,
        int $seed,
        SessionStatus $status,
        ?User $user,
        bool $cpuOnly = false,
    ): void {
        $session = (new GameSession())
            ->setGame($game)
            ->setMode('1v1_duel')
            ->setRngSeed($seed)
            ->setStatus($status)
        ;

        $session->addSeat(
            (new GameSessionSeat())
                ->setPosition(0)
                ->setController($cpuOnly ? SeatController::Cpu : SeatController::Human)
                ->setBehaviour($cpuOnly ? 'keep' : null)
                ->setUser($cpuOnly ? null : $user)
                ->setDisplayName($cpuOnly ? null : 'Seat zero'),
        );
        $session->addSeat(
            (new GameSessionSeat())
                ->setPosition(1)
                ->setController(SeatController::Cpu)
                ->setBehaviour('keep'),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }

        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();
    }

    private function riftbound(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        return $game;
    }
}

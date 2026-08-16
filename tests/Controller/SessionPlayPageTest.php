<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/sessions/{id}` — le **shell** de la vue de partie.
 *
 * Ce gabarit ne rend aucun état : le premier geste de son JS est d'appeler
 * `GET /api/sessions/{id}/state`, et servir l'état dans le HTML puis le rafraîchir en JSON
 * donnerait deux sérialisations du même plateau. Ce qu'un test peut donc éprouver ici est
 * exactement ce que le shell porte : des conteneurs vides et les URL que le JS appellera — parce
 * qu'une route se construit avec `path()` et jamais en concaténant une chaîne côté navigateur.
 *
 * La session est montée **à la main**, comme dans `SessionListPageTest` et pour la même raison :
 * un vrai montage lierait ce test à la disponibilité du corpus.
 *
 * **Tous ces tests sont CONNECTÉS depuis le 2026-08-16** : la vue de partie demande un compte comme
 * le reste du bloc « session » (`.agent/routing.md`) — c'est un écran de jeu, pas la publication
 * d'une manche. Ce que chaque test éprouvait par ailleurs n'a pas bougé d'une assertion : c'est le
 * mode d'accès qui a changé, pas le HTML servi, et `test_an_anonymous_visitor_is_sent_to_the_login`
 * est le seul à regarder la porte plutôt que ce qu'il y a derrière.
 *
 * **QUATRE MÉTHODES ONT ÉTÉ RETIRÉES le 2026-08-16** — le JS du plateau a été supprimé en entier
 * (décision Raulnet : « on supprime tout le JS du boardgame et on reprend étape par étape ») et
 * elles ne prouvaient rien du HTML servi : elles lisaient la SOURCE des modules par
 * `file_get_contents()`, ce qui n'a plus de fichier à ouvrir. Ce qui reste ici est exactement ce
 * que la décision conserve — le shell, ses crochets, ses hôtes vides, ses feuilles de style — et
 * c'est contre lui que les modules reviendront, un geste à la fois.
 *
 * L'idiome lui-même reste discutable et l'était déjà : lire une chaîne dans un fichier ne constate
 * rien du navigateur, ce que la task-17 avait commencé à corriger en déplaçant trois de ces
 * assertions vers `make js-test` et une vers `make js-e2e`. La suppression n'annule pas ce
 * jugement — elle en retire simplement l'objet.
 */
final class SessionPlayPageTest extends WebTestCase
{
    private ?int $sessionId = null;

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionId !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session = :id')
                ->setParameter('id', $this->sessionId)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                ->setParameter('id', $this->sessionId)->execute();
        }

        $this->sessionId = null;

        parent::tearDown();
    }

    /**
     * La colonne d'outils est dans le cadre, et elle porte les deux URL du retour arrière.
     *
     * Les deux ensemble : une colonne sans URL serait un bouton qui ne peut rien demander, et une
     * URL sans colonne un point d'entrée que rien n'atteint.
     */
    public function test_the_board_carries_the_tool_column_and_its_two_routes(): void
    {
        $client = $this->client();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.rb-bd [data-tools]', 'la colonne vit DANS le cadre 16/9');
        self::assertSelectorExists('[data-tools][data-targets-url][data-rollback-url]');
        self::assertSelectorExists('[data-tools] [data-rollback-open]');
    }

    /**
     * La colonne d'outils vient AVANT la piste de score, et le gabarit est le seul à le dire.
     *
     * `rb-bd-tools.css` ajoute une piste de grille en tête (`calc(--bd-rail / 2)`) sans aucune
     * règle de placement explicite : chaque enfant de `.rb-bd` prend donc la piste suivante dans
     * l'ordre du document. C'est cette balise-ci, en premier, qui met la colonne tout à gauche —
     * la déplacer dans le gabarit la renverrait dans l'aire de jeu **en silence**, sans qu'une
     * ligne de CSS ni de JS ne change, et aucun autre test ne le verrait.
     *
     * L'ordre est éprouvé sur les trois enfants et pas sur la seule colonne : « outils, rail,
     * aire de jeu » est l'énoncé, et un test qui ne tiendrait que le premier laisserait
     * intervertir les deux autres.
     */
    public function test_the_tool_column_precedes_the_score_rail_in_document_order(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();

        $tracks = $crawler->filter('.rb-bd > [data-tools], .rb-bd > [data-rail], .rb-bd > .rb-bd__play')
            ->each(static fn ($node): string => (string) $node->attr('class'));

        self::assertSame(
            ['rb-bd__tools', 'rb-bd__rail rb-bd__rail--seg', 'rb-bd__play'],
            $tracks,
            'les pistes du cadre sont, de gauche à droite : outils, piste de score, aire de jeu',
        );
    }

    /**
     * Le bouton part **éteint** : il n'a de cible qu'une fois un tour joué.
     *
     * Éteint et non absent, et c'est la différence que ce test verrouille — une commande qui
     * disparaîtrait dirait « elle n'existe pas » là où elle dit « pas encore ».
     */
    public function test_the_rollback_button_starts_disabled(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertNotNull($crawler->filter('[data-rollback-open]')->attr('disabled'));
    }

    /**
     * La modale de confirmation existe, **vide**, et elle dit que rien n'est supprimé.
     *
     * Vide parce que ses points de reprise viennent de l'API comme tout le reste de cet écran ; et
     * la phrase est éprouvée parce que c'est elle qui rend l'outil utilisable : un joueur qui
     * croirait effacer douze tours n'oserait pas s'en servir.
     */
    public function test_the_confirmation_modal_is_served_empty_and_promises_nothing_is_deleted(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#rollback-modal [data-rollback-list]');
        self::assertSelectorExists('#rollback-modal [data-rollback-confirm]');
        self::assertSame('', trim($crawler->filter('[data-rollback-list]')->text()));
        self::assertStringContainsString(
            'Rien n\'est supprimé',
            html_entity_decode($crawler->filter('#rollback-modal .modal-body')->text()),
        );
    }

    /**
     * La séquence de phases est servie **vide**, et c'est ce qui garde la décision d'abréviation
     * du bon côté de la frontière.
     *
     * `.agent/routing.md` l'écrit pour tout cet écran — « la vue de jeu ne rend aucun état dans
     * son HTML » — mais la turnbar est l'endroit où on serait le plus tenté d'y déroger : écrire
     * « A B C D Main Ending » dans le gabarit rendrait les lettres immédiatement testables, au
     * prix d'une seconde copie du vocabulaire fermé `Phase` que rien ne resynchroniserait. Le
     * conteneur vide est donc l'assertion : les segments viennent de `turn.phases` ou de rien.
     */
    public function test_the_phase_sequence_is_served_as_an_empty_host(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.rb-turnbar .rb-phases[data-phases]');
        self::assertSame('', trim($crawler->filter('[data-phases]')->text()));
    }

    /**
     * L'hôte du Mulligan est servi **vide**, avec sa route (task-19, tranche 2).
     *
     * Les deux moitiés ensemble, et c'est ce qui fait le test. **Vide** : ce que la modale affiche
     * dépend de ce que le moteur attend, et le rendre ici obligerait le serveur à décider deux fois
     * — une pour le HTML, une pour la projection JSON — de ce qu'est « la main du joueur 0 ». **Avec
     * sa route** : `data-action-url` est la seule chose que le JS ne peut pas déduire, et une route
     * se construit avec `path()`, jamais en concaténant une chaîne côté navigateur.
     *
     * C'est le premier hôte de cet écran à cesser d'être inerte, et il n'a pas eu besoin de changer
     * pour ça — ce que ce test verrouille dans les deux sens : le remplir côté serveur serait une
     * régression aussi sûrement que lui retirer son URL.
     */
    public function test_the_mulligan_host_is_served_empty_and_carries_its_action_route(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-mulligan][data-action-url]');
        self::assertSame('', trim($crawler->filter('[data-mulligan]')->text()));
        self::assertNotNull($crawler->filter('[data-mulligan]')->attr('hidden'));
    }

    /**
     * Le JS du plateau revient par UNE balise, et une seule (task-19, tranche 1).
     *
     * C'est le contrat de la reprise rendu vérifiable : tout le JavaScript de cette vue a été
     * supprimé le 2026-08-16 (décision Raulnet) parce qu'il portait de la logique métier, et il
     * revient interaction par interaction sous `public/js/session/`, derrière un point d'entrée
     * unique. Une seconde balise serait une seconde façon d'ajouter du comportement à cet écran —
     * exactement ce que les onze modules avaient fini par devenir.
     *
     * `type="module"` et non `defer` : ce sont des modules ES importés tels quels, sans chaîne
     * d'assets (`.agent/frontend.md`), et c'est `main.js` qui importe les six autres.
     *
     * `card-modal.js` n'est pas visé par ce compte : il est partagé avec les écrans de deck et de
     * carte, et il est classique (une IIFE), pas un module.
     */
    public function test_the_board_script_is_a_single_module_entry_point(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['/js/session/main.js'],
            $crawler->filter('script[type="module"]')->each(
                static fn (Crawler $node): string => (string) $node->attr('src'),
            ),
            'la vue de partie charge un seul module ES, et c’est le point d’entrée du plateau',
        );
    }

    /**
     * Le compteur de Rune Pool a été RETIRÉ, et il ne revient pas (Raulnet, 2026-08-16).
     *
     * `.rb-bd__res` affichait l'Energy et le Power du réservoir (166.2) au bord extérieur de chaque
     * BoardPlayer ; il est jugé « inutile et faux » parce qu'il annonçait un TOTAL là où ce qui se
     * lit sur un plateau est **d'où** la ressource vient — une rune couchée est une Energy produite
     * (164.2.a), une rune recyclée un Power de son domaine (164.2.b).
     *
     * Les deux assertions vont ensemble et c'est ce qui fait le test : ce n'est pas une suppression
     * mais un DÉPLACEMENT de la lecture, et vérifier l'absence sans vérifier ce qui la remplace
     * laisserait passer un écran qui ne dit plus rien des ressources.
     */
    public function test_the_rune_pool_counter_is_gone_and_the_rune_row_reads_the_resources(): void
    {
        $client = $this->client();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.rb-bd__res');
        self::assertSelectorNotExists('[data-energy]');
        self::assertSelectorNotExists('[data-power]');

        foreach (['p1', 'p2'] as $side) {
            self::assertSelectorExists(sprintf('[data-runes-exhausted="%s"]', $side));
            self::assertSelectorExists(sprintf('[data-runes-recycled="%s"] [data-pair]', $side));
        }
    }

    /**
     * La rangée des runes porte QUATRE cases, et les compteurs en sont une (Raulnet, 2026-08-16).
     *
     * L'énoncé est « un deck de runes, une div de compteurs, la zone des runes » : les trois
     * compteurs ne vivent plus DANS la zone mais à côté d'elle, au même rang structurel que la
     * case Legend une rangée plus loin. Ce test tient l'ordre du document et pas seulement la
     * présence, pour la raison qui fait déjà tenir l'ordre des pistes du cadre : `.rb-bp__row--lv1`
     * n'a aucune règle de placement explicite, donc chaque enfant prend la piste suivante dans
     * l'ordre du balisage — un include déplacé dans le gabarit réordonnerait la rangée **en
     * silence**, sans qu'une ligne de CSS ni de JS ne change.
     *
     * **Les deux moitiés, et l'ordre inversé** : c'est la rotation de 180° du plateau, la loi de
     * `_boardplayer.html.twig`. Un test qui n'éprouverait qu'un siège laisserait la moitié haute
     * dériver, et c'est précisément la moitié où l'ancienne colonne était du mauvais côté.
     */
    public function test_the_rune_row_carries_the_counters_as_a_slot_of_its_own(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();

        self::assertSame(
            ['rune-deck', 'counters', 'runes', 'trash'],
            $this->runeRow($crawler, 'p1'),
            'moitié basse : le bord extérieur du joueur ouvre la rangée, les compteurs suivent '
            . 'le deck de runes',
        );
        self::assertSame(
            ['trash', 'runes', 'counters', 'rune-deck'],
            $this->runeRow($crawler, 'p2'),
            'moitié haute : le miroir exact, rotation de 180° du plateau',
        );
    }

    /**
     * Et ils sont DEHORS, ce qui est la moitié de la demande que la présence ne prouve pas.
     *
     * Une case de plus dans la rangée serait satisfaite par des compteurs restés imbriqués dans
     * la zone ; l'absence sous `.rb-bd__slot--runes` est la seule assertion qui dise « sortis ».
     * Les trois crochets `data-*` sont éprouvés un par un parce que le JS du plateau les atteignait
     * un par un, depuis `#board` et jamais par une imbrication — c'est ce qui avait permis au
     * déplacement de ne toucher aucune ligne de JS, et c'est le contrat que le prochain module
     * héritera.
     */
    public function test_the_three_counters_left_the_rune_zone_with_their_hooks_intact(): void
    {
        $client = $this->client();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();

        foreach (['p1', 'p2'] as $side) {
            foreach (['runes-exhausted', 'runes-recycled', 'runes-sort'] as $hook) {
                self::assertSelectorExists(
                    sprintf('[data-rune-counters="%s"] [data-%s="%s"]', $side, $hook, $side),
                );
                self::assertSelectorNotExists(
                    sprintf('.rb-bd__slot--runes [data-%s="%s"]', $hook, $side),
                    'un compteur resté dans la case des runes n’en est pas sorti',
                );
            }

            // La zone, elle, ne porte plus que ce qui y RÉSIDE — des cartes.
            self::assertSelectorExists(sprintf('.rb-bd__slot--runes [data-runes="%s"]', $side));
        }
    }

    /** Le composant est neuf : sa feuille est chargée par la seule vue qui en a l'usage. */
    public function test_the_view_loads_the_tool_column_stylesheet(): void
    {
        $client = $this->client();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('link[href="/css/rb-bd-tools.css"]');
    }

    /**
     * Les cases du niveau 1 d'un siège, dans l'ordre du document, nommées par ce qu'elles sont.
     *
     * Chaque case est reconnue par le crochet que le JS lui-même utilise — `data-pile`,
     * `data-rune-counters`, `data-runes` — et jamais par sa classe : une classe est du rendu,
     * un crochet est le contrat. La zone des runes est nommée par le flux qu'elle CONTIENT,
     * puisque c'est là que `data-runes` est posé. Une case qu'aucun des trois ne nomme ressort
     * en `?`, ce qui fait échouer la comparaison plutôt que de la laisser passer en silence.
     *
     * @return list<string>
     */
    private function runeRow(Crawler $crawler, string $side): array
    {
        return $crawler->filter(sprintf('[data-seat="%s"] .rb-bp__row--lv1 > *', $side))
            ->each(static function (Crawler $node): string {
                if ($node->attr('data-rune-counters') !== null) {
                    return 'counters';
                }

                if ($node->filter('[data-runes]')->count() > 0) {
                    return 'runes';
                }

                return $node->attr('data-pile') ?? '?';
            });
    }

    public function test_the_view_loads_the_drop_stylesheet(): void
    {
        $client = $this->client();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('link[href="/css/rb-bd-drop.css"]');
    }

    /**
     * Un anonyme n'atteint plus cet écran — il est renvoyé sur `/login` (Raulnet, 2026-08-16).
     *
     * Le seul test de ce fichier qui ne demande pas de client connecté, et le seul qui ne regarde
     * pas le HTML : c'est la porte qu'il éprouve, pas ce qu'il y a derrière. La redirection vient
     * du point d'entrée du pare-feu `form_login`, ce qu'on veut d'un écran HTML — les lectures
     * JSON du même bloc rendent un `401` écrit à la main, sinon `fetch()` suivrait cette
     * redirection jusqu'à parser du HTML (`.agent/routing.md`).
     */
    public function test_an_anonymous_visitor_is_sent_to_the_login(): void
    {
        $client = static::createClient();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    /**
     * Le client de tous les autres tests : connecté, parce que l'écran le demande.
     *
     * Le compte est celui des fixtures (`fixtures/user.yaml`) et non un compte fabriqué : ce
     * fichier n'éprouve **que du HTML servi** et ne tient aucun siège — le contenu du plateau vient
     * de `GET /state`, pas d'ici. Un compte de plus à créer et à nettoyer ne dirait rien de plus,
     * et ce shell est identique pour un joueur, un spectateur et un compte qui passe.
     */
    private function client(): KernelBrowser
    {
        $client = static::createClient();

        $users = static::getContainer()->get(EntityManagerInterface::class);
        \assert($users instanceof EntityManagerInterface);

        $user = $users->getRepository(User::class)->findOneBy(['email' => 'player@blackwall.local']);
        if (!$user instanceof User) {
            self::markTestSkipped('No fixture player in the database — run `make db-test` first.');
        }

        $client->loginUser($user);

        return $client;
    }

    private function game(): int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $session = (new GameSession())
            ->setGame($game)
            ->setMode('1v1_duel')
            ->setRngSeed(random_int(1, 999999))
            ->setStatus(SessionStatus::InProgress)
        ;
        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour('keep'),
            );
        }

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        $entityManager->flush();

        $this->sessionId = (int) $session->getId();

        return $this->sessionId;
    }
}

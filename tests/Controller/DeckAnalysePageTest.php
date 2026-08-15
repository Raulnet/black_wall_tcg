<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La page `/decks/{id}/analyse` vue du navigateur (`getdesign.md` §12.7).
 *
 * `RiftboundKpiPageTest` couvre les vingt-sept lectures sans base ; ce qui reste à éprouver
 * ici est le **câblage** : la route existe, elle ne recalcule rien, et l'état « jamais
 * analysé » est une page utile plutôt qu'une erreur.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class DeckAnalysePageTest extends WebTestCase
{
    private ?int $deckId = null;

    protected function tearDown(): void
    {
        if ($this->deckId !== null && static::$kernel !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            foreach (['DeckCard dc WHERE dc.deck', 'DeckAnalyse a WHERE a.deck'] as $target) {
                $entityManager->createQuery(sprintf('DELETE FROM App\Core\Deck\Entity\%s = :deck', $target))
                    ->setParameter('deck', $this->deckId)->execute();
            }

            $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
                ->setParameter('deck', $this->deckId)->execute();
        }

        $this->deckId = null;

        parent::tearDown();
    }

    /**
     * **Jamais analysé n'est pas une erreur** : c'est l'état d'un deck qu'on vient de créer.
     *
     * §14.3 impose de nommer la commande manquante plutôt que d'afficher une page vide — la
     * page qui dit « lance ceci » est utile, la page blanche envoie chercher un bug.
     */
    public function test_a_deck_never_analysed_gets_the_command_rather_than_an_error(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('app:deck:analyse', $crawler->filter('.rb-diag')->text());
        self::assertCount(0, $crawler->filter('.rb-kpi'), 'Aucune carte inventée sans analyse.');
    }

    /**
     * Une fois l'analyse calculée, la page rend **les sept familles et le bandeau d'horizon**.
     *
     * Le calcul passe par l'API, pas par la page : `GET` ne doit rien écrire, et cette
     * séparation est ce qui rend la page rejouable sans effet de bord.
     */
    public function test_an_analysed_deck_shows_the_families_the_horizon_and_the_bound(): void
    {
        $client = $this->clientWithDeck();
        $client->request('POST', sprintf('/api/decks/%d/analysis', $this->deckId), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{}');
        self::assertResponseIsSuccessful();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(7, $crawler->filter('.rb-famrail__link'), 'Sept familles, une par population.');
        self::assertCount(1, $crawler->filter('.rb-horizon'), "Le KPI 12 ouvre la page en chrome.");
        self::assertCount(1, $crawler->filter('.rb-kpi--meta'), 'Et se distingue dans sa famille.');
        self::assertStringContainsString('27 KPI', $crawler->filter('.rb-pagehead__count')->text());

        // La population est affichée sous le nom de la famille, dans le rail : c'est la
        // frontière que le découpage sert à rendre visible, pas un sous-titre décoratif.
        self::assertStringContainsString('main deck seul', $crawler->filter('.rb-famrail__pop')->first()->text());
    }

    /**
     * La page ne recalcule pas.
     *
     * Un `GET` qui écrit est un `GET` qu'un préchargement de lien déclenche — c'est la même
     * raison qui a fait de `/decks/new` un `POST`. Ici la conséquence serait plus sournoise :
     * une analyse rejouée à chaque affichage rendrait la marque de fraîcheur inutile.
     */
    public function test_opening_the_page_writes_no_analysis(): void
    {
        $client = $this->clientWithDeck();

        $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->storedAnalyses());
    }

    /**
     * **La section « Chaînes » ne dépend pas de l'analyse stockée**, et ce test le prouve sur le
     * deck qui n'en a aucune.
     *
     * Une chaîne se dérive de la liste et de l'index d'interactions ; la rattacher au bloc
     * `page` l'aurait rendue invisible sur un deck qu'on vient de créer, c'est-à-dire au moment
     * précis où l'on regarde ce qu'il porte. La coque est vide à dessein — le JS la remplit
     * depuis l'API, qui est ce que `DeckChainsControllerTest` éprouve.
     */
    /**
     * **Le budget de Power est une section SŒUR des chaînes, dans le même onglet** (Raulnet,
     * 2026-08-16). Deux choses sont verrouillées ici, et chacune est une façon de se tromper :
     * qu'il ne soit pas NICHÉ dans la section des chaînes — il compte des ressources, pas des
     * appariements, et un titre subordonné à « Chaînes » le ferait lire comme l'une d'elles — et
     * qu'il n'apporte **aucune seconde route** : il est rempli depuis la réponse que les chaînes
     * ont déjà demandée.
     */
    public function test_the_power_budget_is_a_sibling_of_the_chains_and_adds_no_second_route(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('#chaines [data-power-budget]'));

        // Sœur et non fille : hors de la section qui porte l'URL des chaînes.
        self::assertCount(0, $crawler->filter('[data-chains-url] [data-power-budget]'));

        // Aucune URL propre : la seule route de cet onglet reste celle des chaînes.
        self::assertSame('', (string) $crawler->filter('[data-power-budget]')->attr('data-power-budget'));
    }

    public function test_the_chains_section_is_served_even_without_a_stored_analysis(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('#chaines [data-chains-url]'));
        self::assertStringContainsString(
            sprintf('/api/decks/%d/chains', $this->deckId),
            (string) $crawler->filter('#chaines [data-chains-url]')->attr('data-chains-url'),
        );

        // Le nom juste, et pas l'autre : les combos n'ont aucun producteur, et donner à une
        // chaîne le nom d'un combo serait un nom faux.
        $title = $crawler->filter('#chaines .rb-hud-title')->text();
        self::assertStringContainsString('Chaînes', $title);
        self::assertStringNotContainsStringIgnoringCase('combos', $title);

        // La coque est vide par construction : sans son module, la section resterait au message
        // de chargement. Les deux vont ensemble ou aucune des deux ne sert.
        self::assertCount(1, $crawler->filter('script[type="module"][src="/js/deck-chains.js"]'));
    }

    /**
     * **Une vignette de chaîne ouvre une fiche, donc la page porte la modale et son module.**
     *
     * Les vignettes sont peintes par `deck-chains.js` et portent `data-card-preview` ; sans ces
     * deux balises, le clic ne ferait que naviguer vers la fiche — ce qui reste correct, mais
     * n'est pas ce qui a été demandé. Les trois vont ensemble ou la modale ne s'ouvre jamais.
     *
     * **C'est LA modale du dépôt, pas une seconde**, et le test s'accroche à son identifiant :
     * `card-modal.js` cherche `#card-preview-modal` et abandonne en silence s'il ne le trouve
     * pas. Une copie du balisage sous un autre nom passerait ici et ne s'ouvrirait jamais.
     */
    public function test_the_chain_tiles_can_open_a_card_without_leaving_the_analysis(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('#card-preview-modal.modal'));

        // Le pied de la modale mène à la fiche complète : un aperçu n'est pas un cul-de-sac.
        self::assertCount(1, $crawler->filter('#card-preview-modal [data-card-preview-link]'));

        // Le corps est vide à dessein — il est rempli au clic, jamais pré-rendu.
        self::assertSame('', trim($crawler->filter('#card-preview-modal [data-card-preview-body]')->text()));

        self::assertCount(1, $crawler->filter('script[src="/js/card-modal.js"]'));
    }

    /**
     * **Les chaînes sont un ONGLET, plus un bloc en bas de page** (demande de Raulnet,
     * 2026-08-15 : « celui-ci est en bas et il faut scroller à chaque fois »), **et le graphe est
     * le troisième** (14.4, 2026-08-16).
     *
     * Trois onglets et pas neuf : §12.7 fait des sept familles un seul parcours, rail compris, et
     * les couper en onglets séparerait le rail de ce qu'il désigne. La frontière est celle que le
     * modèle trace déjà — les KPI viennent de l'analyse stockée, les chaînes de la liste — et le
     * graphe est la **même** donnée que les chaînes dans une autre forme, ce que §9.4 autorise
     * explicitement : des vues d'un même objet, jamais une navigation entre objets.
     */
    public function test_the_page_offers_three_tabs_and_each_view_lives_in_its_own(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(3, $crawler->filter('[data-analyse-tabs] [data-bs-toggle="tab"]'));

        // L'analyse ouvre la page : c'est la vue par défaut, et un onglet Chaînes ou Graphe actif
        // d'entrée ferait de la section demandée la page entière.
        self::assertCount(1, $crawler->filter('#analyse.tab-pane.active'));
        self::assertCount(1, $crawler->filter('#chaines.tab-pane:not(.active)'));
        self::assertCount(1, $crawler->filter('#graphe.tab-pane:not(.active)'));

        // Chaque section est DANS son panneau : c'est tout l'objet du découpage. Les trouver
        // ailleurs voudrait dire qu'elles sont restées en bas de page sous un onglet décoratif.
        self::assertCount(1, $crawler->filter('#chaines [data-chains-url]'));
        self::assertCount(1, $crawler->filter('#graphe [data-graph-url]'));
        self::assertCount(0, $crawler->filter('#analyse [data-chains-url]'));
        self::assertCount(0, $crawler->filter('#analyse [data-graph-url]'));
    }

    /**
     * **Le graphe lit la MÊME route que les chaînes**, et le test s'accroche à ça.
     *
     * Deux vues d'un même objet ne sont pas deux objets : un second point d'entrée aurait fini par
     * répondre autre chose, et l'écran aurait montré deux mesures là où il n'y en a qu'une. C'est
     * la même discipline que « une seule façon de démarrer une partie » côté moteur.
     */
    public function test_the_graph_reads_the_same_route_as_the_chains(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertSame(
            (string) $crawler->filter('#chaines [data-chains-url]')->attr('data-chains-url'),
            (string) $crawler->filter('#graphe [data-graph-url]')->attr('data-graph-url'),
        );
        self::assertStringContainsString(
            sprintf('/api/decks/%d/chains', $this->deckId),
            (string) $crawler->filter('#graphe [data-graph-url]')->attr('data-graph-url'),
        );

        // La coque est vide par construction, comme celle des chaînes : sans son module, la
        // section resterait au message de chargement. Les deux vont ensemble ou aucune ne sert.
        self::assertCount(1, $crawler->filter('#graphe [data-graph-body]'));
        self::assertCount(1, $crawler->filter('script[type="module"][src="/js/deck-graph.js"]'));
    }

    /**
     * **La bibliothèque de graphe arrive par CDN, épinglée et scellée** — la forme que
     * `.agent/frontend.md` impose déjà à Bootstrap.
     *
     * Le test tient les trois choses qu'un client HTTP peut tenir : la balise existe, sa version
     * est **épinglée** (jamais une plage ni un `latest`, qui ferait changer le code exécuté sans
     * qu'aucun diff ne le dise), et elle porte un `integrity` non vide avec son `crossorigin` —
     * sans ce dernier le navigateur n'appliquerait pas le contrôle d'intégrité, ce qui est le
     * défaut silencieux que cette paire d'attributs existe pour éviter.
     *
     * **Et elle n'est PAS dans `base.html.twig`** : une bibliothèque de 425 Kio n'a rien à faire
     * sur la fiche d'une carte. Le contrôle est ici parce que c'est ici que la balise vit.
     */
    public function test_the_graph_library_is_pinned_and_carries_its_integrity_hash(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        $tag = $crawler->filter('script[src*="cytoscape"]');
        self::assertCount(1, $tag);

        $source = (string) $tag->attr('src');
        self::assertMatchesRegularExpression('~/cytoscape@\d+\.\d+\.\d+/~', $source, 'Version non épinglée.');

        self::assertNotSame('', (string) $tag->attr('integrity'), 'Une balise CDN sans hash ne scelle rien.');
        self::assertStringStartsWith('sha384-', (string) $tag->attr('integrity'));
        self::assertSame('anonymous', (string) $tag->attr('crossorigin'), 'Sans lui, integrity est ignoré.');

        // La feuille de l'aire de dessin suit la même condition : `.rb-graph` n'a de sens que là
        // où un graphe est rendu, et `app.css` est servi partout.
        self::assertCount(1, $crawler->filter('link[href="/css/deck-graph.css"]'));
    }

    /**
     * **Le clic droit isole le voisinage** (Raulnet, 2026-08-16), et ce test lit la SOURCE du
     * module — même idiome que `SessionPlayPageTest::test_the_turnbar_abbreviates_…`.
     *
     * **Ce qu'il ne prouve pas, dit avant ce qu'il prouve** : le dépôt n'a aucune chaîne d'assets
     * et donc aucun exécuteur de JavaScript (`.agent/frontend.md`), et le dessin vit sur un
     * `<canvas>` qu'un client HTTP ne peint pas. Aucun test d'ici ne peut constater qu'un nœud
     * s'atténue. Il garde les quatre **disciplines** dont l'oubli produirait une faute et non un
     * défaut d'aspect — le reste (que le trait soit joli, que l'opacité soit la bonne) est une
     * question de rendu qui se voit à l'œil.
     *
     * - **le voisinage se lit dans le graphe**, jamais recomposé depuis `candidates` : `paths()`
     *   ne connaît que les arêtes que la mesure a posées, donc un chemin affiché est un chemin
     *   mesuré. Le recalculer serait la seconde dérivation d'un même fait que ces deux écrans
     *   refusent partout ailleurs, et elle pourrait diverger en silence ;
     * - **rien n'est retiré** : un `display: none` laisserait le voisinage éparpillé aux places
     *   qu'il occupait dans l'anneau, puisque `concentric` ne recalcule jamais ses positions ;
     * - **le dessin ne bouge pas** : un recadrage ou un second layout au clic rendrait la vue
     *   incomparable d'une ouverture à l'autre, ce que le choix même de `concentric` refuse ;
     * - **aucune animation**, ce qui garde `prefers-reduced-motion` structurel plutôt que
     *   conditionnel — il n'y a pas de branche qui pourrait un jour oublier de le respecter.
     *
     * La cinquième discipline — le menu contextuel coupé sur un nœud et pas sur le fond — est
     * tenue par la forme du code (`aimed` renseigné par `cxttapstart`) et demanderait d'exécuter
     * le module pour être éprouvée. Le geste lui-même, lui, est vérifié là où un lecteur le
     * cherche : dans la légende.
     */
    public function test_the_graph_isolates_a_neighbourhood_without_moving_or_removing_anything(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/deck-graph.js');

        self::assertStringContainsString(
            'closedNeighborhood()',
            $source,
            'Le voisinage doit être LU dans le graphe : le recomposer depuis le payload en ferait '
            .'une seconde dérivation du même fait, qui pourrait diverger de la mesure.',
        );
        self::assertStringContainsString(
            "cy.on('cxttap'",
            $source,
            'L’isolement est sur le clic DROIT : le laisser au clic gauche le ferait entrer en '
            .'collision avec la modale de fiche, qui garde son bouton.',
        );
        self::assertStringNotContainsString(
            "display: 'none'",
            $source,
            'On atténue, on ne retire pas — un nœud retiré laisserait un trou à sa place, puisque '
            .'`concentric` ne recalcule jamais ses positions.',
        );
        self::assertStringNotContainsString(
            'cy.fit(',
            $source,
            'Un recadrage au clic rendrait le dessin incomparable d’une ouverture à l’autre.',
        );
        self::assertStringNotContainsString(
            'cy.layout(',
            $source,
            'Et un second layout encore plus : le graphe est dessiné UNE fois, exprès.',
        );
        self::assertStringNotContainsString(
            '.animate(',
            $source,
            'Aucune animation : c’est ce qui rend `prefers-reduced-motion` structurel ici, donc '
            .'impossible à oublier dans une branche.',
        );
        self::assertStringContainsString(
            'clic droit',
            $source,
            'Un bouton secondaire ne s’essaie pas au hasard : la légende doit nommer le geste, '
            .'sans quoi il n’existe pas pour le lecteur.',
        );
    }

    /**
     * **L'onglet actif est adressable** — §9.4 : « un onglet non adressable ne peut pas être
     * partagé ni rechargé ».
     *
     * Le test tient les deux bouts du contrat que le HTML peut tenir : chaque bouton déclare la
     * cible qui SERA le fragment, et le module qui fait les deux sens est chargé. L'activation
     * elle-même est du JS, qu'un client HTTP n'exécute pas — mais un bouton dont la cible ne
     * correspond à aucun panneau produirait une adresse qui n'ouvre rien, et ça se vérifie ici.
     */
    public function test_each_tab_names_a_panel_that_the_url_can_address(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        $targets = $crawler->filter('[data-analyse-tabs] [data-bs-toggle="tab"]')
            ->each(static fn ($node) => (string) $node->attr('data-bs-target'));

        self::assertSame(['#analyse', '#chaines', '#graphe'], $targets);
        foreach ($targets as $target) {
            self::assertCount(1, $crawler->filter($target.'.tab-pane'), $target.' ne désigne aucun panneau.');
        }

        self::assertCount(1, $crawler->filter('script[type="module"][src="/js/deck-analyse-tabs.js"]'));
    }

    /**
     * **Un jeu sans chaînes n'obtient pas une barre d'onglets à un onglet.**
     *
     * Un onglet unique est un cadre autour de rien : il annonce une seconde vue qu'on cherchera
     * sans la trouver. La page retombe alors exactement sur sa mise en page d'avant — le panneau
     * d'analyse existe toujours, mais plus rien ne prétend qu'il y a un choix.
     */
    public function test_a_game_without_chains_gets_no_tab_bar_at_all(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $game = new Game();
        $game->setName('Magic (analyse tabs test)');
        $game->setSlug('magic-analyse-tabs-test');
        $entityManager->persist($game);

        $deck = new Deck();
        $deck->setName('Analyse tabs foreign '.uniqid());
        $deck->setGame($game);
        $entityManager->persist($deck);
        $entityManager->flush();
        $this->deckId = (int) $deck->getId();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-analyse-tabs]'));
        self::assertCount(1, $crawler->filter('#analyse.tab-pane.active'));

        $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
            ->setParameter('deck', $this->deckId)->execute();
        $entityManager->createQuery('DELETE FROM App\Core\Game\Entity\Game g WHERE g.id = :game')
            ->setParameter('game', $game->getId())->execute();
        $this->deckId = null;
    }

    /**
     * **Un jeu « règlement seul » n'obtient pas une section vide**, il n'en obtient aucune.
     *
     * Magic et Cyberpunk n'ont ni corpus ni index d'interactions (`.agent/plugin.md`). Une
     * section rendue vide se lirait « ce deck n'a aucune chaîne », qui est une réponse d'étude
     * et non l'absence de la capacité — et le JS irait chercher une route qui répond `404`.
     */
    public function test_a_game_that_derives_no_chain_gets_no_section_at_all(): void
    {
        $client = static::createClient();
        // Le type est resserré ici plutôt que laissé à `object` : sans cette ligne, PHPStan
        // ajoute cinq entrées au baseline gelé, qui ne doit grandir que pour une vraie dette.
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $game = new Game();
        $game->setName('Magic (analyse page test)');
        $game->setSlug('magic-analyse-page-test');
        $entityManager->persist($game);

        $deck = new Deck();
        $deck->setName('Analyse page foreign '.uniqid());
        $deck->setGame($game);
        $entityManager->persist($deck);
        $entityManager->flush();
        $this->deckId = (int) $deck->getId();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('#chaines'));

        // Le graphe suit les chaînes sans réserve : il lit la MÊME route, donc un jeu qui ne dérive
        // aucun appariement n'a pas plus de graphe que de table. Une aire de dessin vide se lirait
        // « ce deck n'a aucune chaîne », qui est une réponse d'étude et non l'absence de capacité.
        self::assertCount(0, $crawler->filter('#graphe'));
        self::assertCount(0, $crawler->filter('script[type="module"][src="/js/deck-graph.js"]'));

        // Et la bibliothèque avec — 425 Kio de CDN pour une vue qui n'existe pas serait le coût
        // exact que la charger sur cette page seule évitait.
        self::assertCount(0, $crawler->filter('script[src*="cytoscape"]'));
        self::assertCount(0, $crawler->filter('link[href="/css/deck-graph.css"]'));

        // La modale d'aperçu n'existe QUE pour les vignettes de chaîne : sans elles, elle serait
        // du balisage que rien ne peut ouvrir. Elle suit donc la section, elle ne traîne pas.
        self::assertCount(0, $crawler->filter('#card-preview-modal'));
        self::assertCount(0, $crawler->filter('script[src="/js/card-modal.js"]'));

        $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
            ->setParameter('deck', $this->deckId)->execute();
        $entityManager->createQuery('DELETE FROM App\Core\Game\Entity\Game g WHERE g.id = :game')
            ->setParameter('game', $game->getId())->execute();
        $this->deckId = null;
    }

    private function storedAnalyses(): int
    {
        return (int) static::getContainer()->get(EntityManagerInterface::class)
            ->createQuery('SELECT COUNT(a.id) FROM App\Core\Deck\Entity\DeckAnalyse a WHERE a.deck = :deck')
            ->setParameter('deck', $this->deckId)
            ->getSingleScalarResult();
    }

    private function clientWithDeck(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $game = static::getContainer()->get(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $deck = new Deck();
        $deck->setName('Analyse page test '.uniqid());
        $deck->setGame($game);

        $card = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 'cl')->where('cl.originId = :type')
            ->setParameter('type', 'unit')->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();

        if ($card !== null) {
            $line = new DeckCard();
            $line->setCard($card)->setSection('main')->setQuantity(3);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }

        $entityManager->persist($deck);
        $entityManager->flush();

        $this->deckId = (int) $deck->getId();

        return $client;
    }
}

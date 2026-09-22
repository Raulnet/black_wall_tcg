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
     * Le second outil de la colonne : l'aide, et elle part **active** (2026-08-24).
     *
     * C'est exactement l'inverse du bouton voisin, et les deux assertions se lisent ensemble : ↺ est
     * servi éteint parce que sa commande n'a de cible qu'une fois un tour joué, l'aide n'a aucune
     * condition — elle ne dépend ni d'un point de reprise, ni d'un siège, ni d'un tour. L'éteindre
     * au chargement dirait « pas encore » d'une chose qui est vraie tout de suite.
     */
    public function test_the_tool_column_carries_an_always_enabled_help_button(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-tools] [data-help-open]');
        self::assertNull(
            $crawler->filter('[data-help-open]')->attr('disabled'),
            'l’aide n’a aucune condition : elle ne s’allume pas, elle est allumée',
        );
    }

    /**
     * La modale d'aide est servie **pleine**, et c'est la seule de cet écran dont ce soit vrai.
     *
     * Tous les autres hôtes de ce gabarit sont vides parce qu'ils décrivent la partie, et que la
     * décrire ici obligerait le serveur à le faire deux fois. Celle-ci ne décrit pas la partie mais
     * ce que l'ÉCRAN promet : aucune de ses lignes ne dépend d'un état, d'un siège ni d'un tour. La
     * composer en JavaScript en ferait une seconde vérité à côté des modules qui lient les touches
     * — celle qui se trompe en silence dans le seul endroit censé les expliquer.
     *
     * L'assertion porte donc sur le CONTRAIRE de ce que ce fichier vérifie partout ailleurs : un
     * corps vide serait la régression.
     */
    public function test_the_help_modal_is_served_with_its_content(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#help-modal .modal-body table');

        $body = html_entity_decode($crawler->filter('#help-modal .modal-body')->text());
        self::assertStringContainsString('un clic sur une carte est un geste de jeu', $body);
        self::assertStringContainsString('détail de la carte survolée ou focalisée', $body);
    }

    /**
     * **Le garde anti-dérive** : chaque touche annoncée est une touche que ce dépôt lie vraiment.
     *
     * Une liste de raccourcis est la seule documentation d'un écran que personne ne relit — elle est
     * juste le jour où on l'écrit, et elle devient un mensonge au premier module qui change de
     * geste. Ce test confronte donc les deux moitiés : les `<kbd>` du gabarit d'un côté, les
     * littéraux de touche des modules de `public/js/session/` de l'autre. Une ligne d'aide dont le
     * geste a disparu rougit **ici**, dans le commit qui le retire.
     *
     * **Il lit la SOURCE des modules, et c'est l'idiome que ce fichier a par ailleurs abandonné.**
     * L'en-tête raconte pourquoi quatre méthodes sont parties le 2026-08-16 : elles prétendaient
     * prouver un COMPORTEMENT en cherchant une chaîne dans un fichier, ce qui ne constate rien du
     * navigateur. Celui-ci ne prouve aucun comportement — les gestes sont éprouvés par
     * `make js-test` et `make js-e2e`, l'aide elle-même par `session-skeleton.spec.js`. Il vérifie
     * la COHÉRENCE de deux artefacts du dépôt, ce qu'aucune exécution ne peut voir : un tableau qui
     * décrit des touches, et les touches liées. C'est un renvoi croisé, pas une preuve d'exécution.
     *
     * **Deux lignes n'ont pas de littéral — `Tab` et `F11` — et ce ne sont pas des exceptions
     * tolérées** : personne ne les lie et personne ne doit les lier, ce sont l'ordre de tabulation
     * et le plein écran du navigateur. Elles ne sont pas dispensées de preuve pour autant, elles en
     * changent : `assertBrowserBoundKeyStillMeansSomething()` donne à chacune l'assertion qui rend
     * sa promesse vraie — la page reste atteignable au clavier pour la première, **aucun module ne
     * lie `'F11'`** pour la seconde. Une troisième ligne sans littéral qu'on ajouterait sans écrire
     * la sienne fait échouer le `default` de ce `match`, ce qui est le contraire d'une échappoire.
     */
    public function test_every_documented_key_is_bound_by_a_board_module(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();

        $printed = array_values(array_unique($crawler->filter('#help-modal kbd')->each(
            static fn (Crawler $node): string => trim($node->text()),
        )));
        sort($printed);

        $documented = array_keys(self::DOCUMENTED_KEYS);
        sort($documented);

        self::assertSame(
            $documented,
            $printed,
            'la table de ce test et les `<kbd>` du gabarit doivent nommer les MÊMES touches — '
            . 'une touche annoncée sans entrée ici passerait sans être confrontée',
        );

        $sources = $this->boardModules();

        foreach (self::DOCUMENTED_KEYS as $key => $needle) {
            if ($needle === null) {
                $this->assertBrowserBoundKeyStillMeansSomething($key, $sources);

                continue;
            }

            self::assertStringContainsString(
                $needle,
                $sources,
                sprintf('la modale annonce « %s », qu’aucun module du plateau ne lie plus', $key),
            );
        }
    }

    /**
     * Les touches annoncées par la modale, et le littéral qui les lie sous `public/js/session/`.
     *
     * Le littéral est écrit avec ses guillemets : c'est ce qui distingue `'Enter'` — le
     * `KeyboardEvent.key` qu'un module compare — d'un mot croisé au hasard d'un commentaire.
     * `Espace` est cherchée par `'Spacebar'` plutôt que par `' '` pour la même raison : le second
     * apparaîtrait dans n'importe quel fichier, et un garde qui ne peut pas rougir n'en est pas un.
     * `Maj` n'est pas une touche mais un modificateur, d'où `event.shiftKey`.
     *
     * **`null` veut dire « le NAVIGATEUR la lie, pas nous »**, et il y a désormais deux lignes dans
     * ce cas — `Tab` (l'ordre de tabulation) et `F11` (le plein écran). Ce n'est pas une échappoire
     * pour les touches difficiles à confronter : c'est la moitié de la convention de
     * `src/Plugin/Riftbound/.agent/plateau.md#touches` qui dit qu'une bascule d'affichage se lit dans la rangée
     * F9 → F10 → F11, dont le dernier cran n'est pas à nous. Une touche que ce dépôt lie vraiment
     * et qu'on rangerait ici cesserait d'être confrontée, donc `null` se justifie ligne par ligne et
     * l'assertion qui le remplace est écrite en face (voir le `foreach` ci-dessus).
     *
     * @var array<string, ?string>
     */
    private const DOCUMENTED_KEYS = [
        'I' => "'KeyI'",
        'F9' => "'F9'",
        'F10' => "'F10'",
        'F11' => null,
        'Tab' => null,
        'Entrée' => "'Enter'",
        'Espace' => "'Spacebar'",
        'Menu' => "'ContextMenu'",
        'Maj' => 'event.shiftKey',
        'Échap' => "'Escape'",
    ];

    /**
     * Les deux touches que le NAVIGATEUR lie, et ce qui est asséré à la place du littéral.
     *
     * Une ligne d'aide sans littéral ne peut pas être confrontée aux modules : il n'y a rien à y
     * chercher. Elle n'est donc pas dispensée de preuve, elle en change — chacune reçoit
     * l'assertion qui rend sa promesse vraie, et la lister sans en écrire une serait le contournement
     * que ce garde existe pour empêcher.
     *
     * Elles sont **deux et pas une** depuis le 2026-08-25 : `F11` a rejoint `Tab` avec la rangée
     * F9 → F10 → F11 (`src/Plugin/Riftbound/.agent/plateau.md#touches`), dont le dernier cran est le plein écran du
     * navigateur. Le refus explicite est ce qui compte ici — une ligne d'aide qui annoncerait `F11`
     * pendant qu'un module la lie serait un raccourci volé au navigateur, et c'est exactement ce que
     * l'assertion cherche.
     */
    private function assertBrowserBoundKeyStillMeansSomething(string $key, string $sources): void
    {
        match ($key) {
            // `Tab` : ce qui la rend vraie est qu'il reste quelque chose à atteindre — le gabarit
            // donne `role` et `tabindex` aux cases consultables (`_slot_pile.html.twig`), et les
            // retirer ferait de cette ligne d'aide une promesse vide.
            'Tab' => self::assertSelectorExists('#board [role="button"][tabindex]'),
            // `F11` : ce qui la rend vraie est que PERSONNE ne la lie ici. C'est l'assertion
            // inverse des autres, et c'est le sens de la ligne d'aide elle-même — « touche du
            // navigateur, rien n'est lié ici ».
            'F11' => self::assertStringNotContainsString(
                "'F11'",
                $sources,
                'la modale annonce F11 comme une touche du NAVIGATEUR : un module du plateau qui la '
                . 'lierait volerait le plein écran, et la ligne d’aide deviendrait fausse',
            ),
            default => self::fail(sprintf(
                'la touche « %s » est listée sans littéral et sans assertion de remplacement : '
                . 'une ligne d’aide non confrontée est exactement ce que ce garde interdit',
                $key,
            )),
        };
    }

    /** Tout le JavaScript du plateau, concaténé — la moitié « ce qui est lié » du garde. */
    private function boardModules(): string
    {
        $files = glob(\dirname(__DIR__, 2) . '/public/js/session/*.js');
        self::assertNotFalse($files);
        self::assertNotEmpty($files, 'aucun module de plateau à confronter : le chemin a bougé');

        return implode("\n", array_map(
            static fn (string $file): string => (string) file_get_contents($file),
            $files,
        ));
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
     * L'hôte de l'ORDRE DES DÉCLENCHEMENTS est servi **vide**, avec sa route (382, 383.3.d).
     *
     * Le second hôte de décision de cet écran, et le premier ajouté depuis la reprise du plateau
     * (task-40, mini-tranche de plateau). Les deux moitiés sont vérifiées ensemble pour la raison
     * qui vaut pour le Mulligan juste au-dessus, à une nuance près qui vient d'une règle : ce que
     * ce panneau montre est le **lot de tête** que la 383.3.d.1 interroge, servi par
     * `awaiting.detail` — le rendre ici obligerait le serveur à décider deux fois quelles capacités
     * sont parties, une pour le HTML et une pour la projection.
     *
     * **Un hôte distinct de `[data-mulligan]`, et pas un partage** : ce sont deux décisions et non
     * deux moments d'une seule — la 117 se pose une fois par siège à la mise en place, celle-ci au
     * milieu d'un tour et autant de fois qu'un lot part. Un hôte commun ferait qu'un module devrait
     * deviner à quelle question l'autre répondait.
     */
    public function test_the_trigger_order_host_is_served_empty_and_carries_its_action_route(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-order-triggers][data-action-url]');
        self::assertSame('', trim($crawler->filter('[data-order-triggers]')->text()));
        self::assertNotNull($crawler->filter('[data-order-triggers]')->attr('hidden'));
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

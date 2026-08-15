<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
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
        $client = static::createClient();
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
        $client = static::createClient();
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
        $client = static::createClient();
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
        $client = static::createClient();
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
        $client = static::createClient();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.rb-turnbar .rb-phases[data-phases]');
        self::assertSame('', trim($crawler->filter('[data-phases]')->text()));
    }

    /**
     * L'abréviation des phases d'avant la Main (Raulnet, 2026-08-16) tient à deux propriétés du
     * module, et celui-ci les lit dans sa source.
     *
     * **Ce que ce test ne prouve pas, dit avant ce qu'il prouve** : le dépôt n'a aucune chaîne
     * d'assets et donc aucun exécuteur de JavaScript (`.agent/frontend.md`), et les segments sont
     * construits par `phases()` dans le navigateur. Aucun test d'ici ne peut donc constater qu'un
     * « A » s'affiche. Il garde la **discipline** du module, pas son rendu — même idiome que
     * `MulliganCriterionVocabularyTest` et `CardLegalityResolverTest`, qui lisent une source
     * plutôt que de laisser une règle d'écriture dériver en silence.
     *
     * Les deux propriétés sont celles dont l'oubli produirait une faute plutôt qu'un défaut :
     * une frontière recopiée au lieu d'être lue afficherait une lettre fausse le jour où l'enum
     * bouge, et une initiale sans son nom complet retirerait l'information au lieu de l'abréger.
     */
    public function test_the_turnbar_abbreviates_from_the_served_list_and_keeps_the_full_name(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/public/js/session-play.js');

        self::assertStringContainsString(
            "list.indexOf('main')",
            $source,
            'La frontière de l’abréviation doit être LUE dans la liste servie par le moteur : une '
            . 'liste de phases recopiée dans le navigateur divergerait de l’enum `Phase`.',
        );
        self::assertStringNotContainsString(
            "'awaken'",
            $source,
            'Une phase nommée en dur ici est le début de la seconde copie du vocabulaire fermé que '
            . 'le docblock de `phases()` interdit — seul `main` est nommé, comme frontière.',
        );
        self::assertStringContainsString(
            'node.title = label;',
            $source,
            'Le nom complet doit rester disponible au survol : sans lui l’initiale tronque '
            . 'l’information au lieu de l’abréger.',
        );
        self::assertStringContainsString(
            "node.setAttribute('aria-label', label)",
            $source,
            'Et disponible au lecteur d’écran, pour la même raison.',
        );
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
        $client = static::createClient();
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
     * Les trois crochets `data-*` sont éprouvés un par un parce que `session-play.js` les atteint
     * un par un, depuis `#board` et jamais par une imbrication — c'est ce qui a permis au
     * déplacement de ne toucher aucune ligne de ce module.
     */
    public function test_the_three_counters_left_the_rune_zone_with_their_hooks_intact(): void
    {
        $client = static::createClient();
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
        $client = static::createClient();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('link[href="/css/rb-bd-tools.css"]');
    }

    /**
     * Le tiroir replie les gestes de rune isolés (Raulnet, 2026-08-16), et c'est un filtre
     * d'AFFICHAGE : la donnée reste entière en base.
     *
     * **Ce que ce test ne prouve pas, dit avant ce qu'il prouve** — même réserve que
     * `test_the_turnbar_abbreviates_…` : le dépôt n'a aucun exécuteur de JavaScript
     * (`.agent/frontend.md`), donc aucun test d'ici ne constate qu'une ligne se replie. Il garde la
     * **discipline** du filtre, c'est-à-dire les trois façons de le desserrer dont chacune
     * produirait une faute et non un défaut d'aspect.
     *
     * - **filtrer sans le préfixe `add:`** attraperait le paiement de la 444, qui emploie les
     *   mêmes verbes exprès (`PaymentMode` : « un journal ne doit pas avoir deux mots pour le même
     *   geste »). La ligne que la décision veut garder disparaîtrait, et c'est précisément la
     *   seule qui dise comment un coût a été payé ;
     * - **replier un refus** ferait passer pour du bruit un siège qui butte sur une règle — le
     *   défaut d'interface que `session_decisions` existe pour rendre visible ;
     * - **un résumé sans les rangs** rendrait le journal troué : une ligne porte son `#12`, donc
     *   des rangs qui sautent sans rien pour les expliquer se lisent comme des décisions perdues.
     *
     * La quatrième discipline — un verbe inconnu reste affiché — est tenue par la forme même du
     * code (une liste fermée qu'on interroge), et se lirait ici comme l'absence de tout
     * `startsWith` plus large ; l'éprouver demanderait d'exécuter le module.
     */
    public function test_the_journal_folds_rune_gestures_without_swallowing_a_payment(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/public/js/session-journal.js');

        self::assertStringContainsString(
            'actionId.startsWith(`${ADD}:`)',
            $source,
            'Le repli doit exiger le préfixe `add:` : les verbes seuls sont ceux de `PaymentMode`, '
            . 'et un filtre qui s’en contenterait masquerait la décision de paiement (444).',
        );
        self::assertStringContainsString(
            "const RUNE_GESTURES = ['exhaust', 'recycle', 'ready', 'takeback'];",
            $source,
            'La liste des verbes est fermée et recopiée de `RiftboundTurnActions` : un verbe qui '
            . 'n’y est pas doit rester affiché plutôt que de disparaître dans un filtre trop large.',
        );
        self::assertStringContainsString(
            'entry.outcome === ACCEPTED && runeGesture(entry.actionId)',
            $source,
            'Un geste REFUSÉ ne se replie jamais : un siège qui butte sur une règle est une '
            . 'information, et ce tiroir est le seul endroit qui la montre.',
        );
        self::assertStringContainsString(
            '`#${first} → #${last}`',
            $source,
            'Le résumé porte les rangs repliés : sans eux, les `#` des lignes voisines sautent '
            . 'sans explication et le journal se lit comme troué.',
        );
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
        $client = static::createClient();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('link[href="/css/rb-bd-drop.css"]');
    }

    /**
     * **355.2 — la discipline du drag-and-drop, tenue par la source.**
     *
     * **Ce que ce test ne prouve pas, dit avant ce qu'il prouve** : le dépôt n'a aucun exécuteur de
     * JavaScript (`.agent/frontend.md`), donc rien ici ne constate qu'une carte se glisse. Il garde
     * la **discipline** du module, c'est-à-dire les façons de le desserrer dont chacune produirait
     * une faute de règle et non un défaut d'aspect :
     *
     * - **dériver une case valide** au lieu de la lire dans `legalActions` remettrait la 355.2.a
     *   dans le navigateur (§12.12). Le module ne doit connaître qu'un vocabulaire de destination,
     *   `base` et `battlefield:{n}`, et jamais ce qu'est un contrôle de Battlefield ;
     * - **construire un identifiant d'action** au lieu de rejouer celui que le serveur a servi : la
     *   règle 1 du bandeau de `session-turn.js`, et le module la tient en lisant `action.id` ;
     * - **signaler un geste raté** ferait d'un lâcher hors case une erreur, là où UX §14 en fait un
     *   non-événement. Le `drop` sort sans rien envoyer quand aucune case ne correspond.
     */
    public function test_the_drag_module_reads_the_served_actions_and_never_derives_a_legality(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/session-drag.js');

        self::assertStringContainsString(
            "action.id?.startsWith('play:')",
            $source,
            'les cases viennent des actions servies, pas d’un calcul',
        );
        self::assertStringContainsString(
            "typeof action.destination === 'string'",
            $source,
            'la destination est LUE à côté de l’identifiant, jamais découpée dedans',
        );
        self::assertStringContainsString(
            'onDrop(actionId)',
            $source,
            'le drop rejoue un identifiant du serveur — il n’en fabrique aucun',
        );
        self::assertStringNotContainsString(
            'controllerIndex',
            $source,
            'rule 355.2.a : « le siège contrôle-t-il ce Battlefield » est une question du SERVEUR',
        );
    }

    /**
     * **355.2 — ce qui se glisse est un sous-ensemble de ce qui est jouable, et le chemin sans
     * souris reste entier.**
     *
     * Deux exigences que la task-11 avait payées une fois et qu'un geste de souris pourrait défaire
     * sans bruit : une carte doit rester activable **sans** glisser (a11y), et une carte qui n'entre
     * nulle part ne doit pas se saisir — un sort posé sur la Base affirmerait qu'il y va, quand la
     * 355.2 dit « *For Units* » et la 359.3.d l'envoie au Trash.
     */
    public function test_only_a_card_with_a_location_is_graspable_and_the_button_path_offers_each_one(): void
    {
        $highlight = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/session-highlight.js');

        self::assertStringContainsString(
            "typeof action.destination === 'string'",
            $highlight,
            'rule 355.2 : sans Location, pas de prise — un sort n’entre nulle part',
        );
        self::assertStringContainsString(
            "node.removeAttribute('draggable')",
            $highlight,
            'la marque se RETIRE aussi : sinon on saisirait ce que le moteur n’offre plus',
        );

        $turn = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/session-turn.js');

        self::assertStringContainsString(
            'for (const action of offered)',
            $turn,
            'rule 355.2 : un bouton PAR Location — tout ce qu’un glissé pose, un clic doit le nommer',
        );
    }

    /**
     * **Une carte NON jouable ne produit AUCUN fantôme** — défaut reproduit en navigateur par
     * Raulnet le 2026-08-16, sur le D&D de la 355.2 livré la veille.
     *
     * Une `<img>` est **nativement glissable** : saisir une carte que le moteur n'offre pas
     * démarrait le drag natif de l'illustration — fantôme sous la souris, curseur d'interdiction —
     * sans qu'aucun gestionnaire de `session-drag.js` ne tourne, puisqu'il n'écoute que
     * `[data-instance-id][draggable="true"]`. Deux gestes se ressemblaient et un seul était le
     * nôtre.
     *
     * Le correctif se tient dans les deux **fabriques** d'images de l'écran, et c'est ce que ce
     * test garde : la marque doit rester sur la fabrique et pas sur ses appelants, sinon la
     * prochaine zone dessinée la reperdra en silence. Le drag jouable, lui, ne s'en trouve pas
     * affecté — le drag source est l'ancêtre glissable le plus proche, donc la face `draggable`
     * reprend le geste fait sur son illustration.
     */
    public function test_card_images_are_never_the_drag_source(): void
    {
        $play = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/session-play.js');

        self::assertStringContainsString(
            'node.draggable = false;',
            $play,
            'la fabrique du plateau désarme le drag natif : main, Battlefields, Trash, Legend et '
            . 'Chosen Champion en sortent tous, et aucune illustration n’est jamais une source',
        );

        $mulligan = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/session-mulligan.js');

        self::assertStringContainsString(
            'image.draggable = false;',
            $mulligan,
            'la 117 se joue au clic : aucune carte n’y est saisissable, donc aucun fantôme',
        );

        $drag = (string) file_get_contents(\dirname(__DIR__, 2).'/public/js/session-drag.js');

        self::assertStringContainsString(
            '[data-instance-id][draggable="true"]',
            $drag,
            'le geste part de la FACE que `reflectDraggable()` marque, et d’elle seule',
        );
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

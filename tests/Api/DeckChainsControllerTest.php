<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les chaînes d'un deck, servies à l'écran d'analyse — et les trois réponses qui ne se
 * confondent pas : un plan, une liste sans plan, et un jeu qui ne dérive rien.
 *
 * <a id="zed-lex"></a>
 * **Le deck de l'épreuve porte le nom d'un deck du corpus, et c'est le mécanisme qu'on teste.**
 * Un playbook se retrouve par le slug dérivé du **nom** du deck (rien ne stocke ce slug), donc une
 * liste nommée `Zed Lex 1` charge `zed_lex_1.playbook.json` — le fichier que
 * `riftbound:playbook:derive` a écrit et que git suit. Les cinq cartes ci-dessous sont exactement
 * les deux extrémités que ce playbook nomme, ce qui fait de ce test la vérification que l'écran
 * retrouve le plan dérivé plutôt qu'un plan qu'il se serait fabriqué.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class DeckChainsControllerTest extends WebTestCase
{
    /** Les fournisseurs de `event:move_completed` dans `zed_lex_1.playbook.json`. */
    private const PROVIDERS = ['ogn-173-298', 'ogn-199-298'];

    /** Ses consommateurs, dans le même fichier. */
    private const CONSUMERS = ['ogn-185-298', 'sfd-130-221', 'ven-095-166'];

    /**
     * Les deux cartes de `event:card_played`, **la clef sur laquelle la lecture s'est trompée**
     * (Raulnet, 2026-08-15).
     *
     * `sfd-140-221` fournit la clef ET l'écoute — c'est l'auto-appariement que l'inventaire range à
     * part —, `ogn-199-298` ne fait que l'écouter. Une liste explicite plutôt que le deck complet
     * `Zed Lex 1` : les fixtures de ce fichier ne montent que les cartes qu'on leur nomme, et il
     * faut ici les deux rôles d'une clef que le montage du plan ne porte pas.
     */
    private const BOTH_ENDS = ['sfd-140-221', 'ogn-199-298'];

    /** @var list<int> */
    private array $deckIds = [];

    private ?int $gameId = null;

    /**
     * Le gestionnaire d'entités, **typé** — `getContainer()->get()` rend `object`, et laisser le
     * type se perdre ajouterait douze entrées au baseline PHPStan gelé, qui ne doit grandir que
     * pour une vraie dette.
     */
    private function entityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        return $entityManager;
    }

    protected function tearDown(): void
    {
        if (static::$kernel !== null) {
            $entityManager = $this->entityManager();
            foreach ($this->deckIds as $deckId) {
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\DeckCard dc WHERE dc.deck = :deck')
                    ->setParameter('deck', $deckId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
                    ->setParameter('deck', $deckId)->execute();
            }

            if ($this->gameId !== null) {
                $entityManager->createQuery('DELETE FROM App\Core\Game\Entity\Game g WHERE g.id = :game')
                    ->setParameter('game', $this->gameId)->execute();
            }
        }

        $this->deckIds = [];
        $this->gameId = null;

        parent::tearDown();
    }

    /**
     * Le cas que Raulnet a demandé : **la liste des cartes enchaînables**, avec leurs noms.
     *
     * Les identifiants de corpus sont résolus côté serveur — c'est la seule couche qui ait la
     * liste en base — et le plan retenu est celui du playbook dérivé, jamais une chaîne que cet
     * écran aurait choisie.
     */
    public function test_a_deck_with_a_playbook_names_its_planned_chain_and_its_cards(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        self::assertResponseIsSuccessful();
        self::assertNull($data['planless']);
        self::assertSame('event:move_completed', $data['plan']['key']);
        self::assertSame('chain_distance:event:move_completed:d0', $data['plan']['criterion']);
        self::assertTrue($data['plan']['carried']);

        // Des NOMS, pas des identifiants : c'est la question posée, et l'identifiant reste à côté
        // pour que rien ne se compare sur un libellé.
        foreach ([...$data['plan']['providers'], ...$data['plan']['consumers']] as $card) {
            self::assertNotNull($card['name'], sprintf('La carte %s n\'a pas été nommée.', $card['id']));
            self::assertNotSame($card['id'], $card['name']);
            self::assertGreaterThan(0, $card['quantity']);
            self::assertArrayHasKey('image', $card);
        }

        self::assertSame(self::PROVIDERS, array_column($data['plan']['providers'], 'id'));
        self::assertSame(self::CONSUMERS, array_column($data['plan']['consumers'], 'id'));
    }

    /**
     * **L'illustration voyage avec le nom**, et pour la raison qui a fait résoudre le nom ici :
     * une chaîne ne connaît qu'un identifiant de corpus, et `cards.img_url` est en base.
     *
     * Le test demande qu'au moins une carte du plan en porte une plutôt que toutes : une carte
     * sans illustration est un état réel du corpus, que l'écran rend en carte-texte. Exiger
     * `notNull` partout ferait de ce test le gardien d'une donnée d'import, pas du contrat.
     */
    public function test_the_planned_cards_carry_their_artwork_for_the_screen_to_show(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        $images = array_column([...$data['plan']['providers'], ...$data['plan']['consumers']], 'image');
        self::assertNotEmpty(array_filter($images), 'Aucune carte du plan ne porte son illustration.');

        foreach ($images as $image) {
            self::assertTrue($image === null || \is_string($image));
        }
    }

    /**
     * **Chaque carte porte les deux chemins de sa fiche**, pour que la vignette soit un vrai lien.
     *
     * Le payload ne connaît qu'un identifiant de corpus (`ogn-173-298`) et les deux routes de la
     * fiche sont clefées sur la **clef primaire** : seule cette couche tient les deux bouts, comme
     * pour le nom et l'illustration. Les recomposer dans le navigateur ferait d'une route Symfony
     * une constante de JavaScript.
     *
     * Le test vérifie qu'ils désignent la **même** carte — un `preview` qui pointerait ailleurs
     * que son `page` ouvrirait une fiche et en lierait une autre, ce qu'aucun écran ne pourrait
     * rattraper.
     */
    public function test_each_chained_card_carries_the_paths_that_make_its_tile_a_link(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        foreach ([...$data['plan']['providers'], ...$data['plan']['consumers']] as $card) {
            self::assertIsString($card['page'], sprintf('La carte %s n\'a pas de fiche.', $card['id']));
            self::assertIsString($card['preview']);

            self::assertMatchesRegularExpression('#^/cards/\d+$#', $card['page']);
            self::assertSame($card['page'] . '/preview', $card['preview']);
        }
    }

    /**
     * **Les deux chemins tombent ENSEMBLE avec le nom**, et cet aveu est le contrat.
     *
     * Une carte que l'index apparie mais que la liste ne porte pas n'a aucune entité derrière
     * elle : ni nom, ni illustration, ni fiche. Servir un chemin là serait un lien mort ; servir
     * `null` laisse l'écran rendre un cadre inerte, ce qui est l'information exacte.
     */
    public function test_a_card_the_list_does_not_carry_has_neither_name_nor_path(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        $cards = [];
        foreach ($data['candidates'] as $candidate) {
            $cards = [...$cards, ...$candidate['providers'], ...$candidate['consumers']];
        }

        self::assertNotEmpty($cards);
        foreach ($cards as $card) {
            // Les deux chemins viennent de la même entité et de la même clef : jamais l'un seul.
            self::assertSame(
                $card['page'] === null,
                $card['preview'] === null,
                sprintf('La carte %s lie à moitié.', $card['id']),
            );

            // Pas de fiche ⇒ pas d'entité derrière, donc pas de nom non plus. L'inverse n'est pas
            // vrai : `cards.name` est nullable, une carte importée sans nom garderait sa fiche.
            if ($card['page'] === null) {
                self::assertNull($card['name'], sprintf('La carte %s nomme sans fiche.', $card['id']));
            }
        }
    }

    /**
     * **Une carte de candidate est décrite exactement comme une carte du plan** — et c'est ce que
     * la table des candidates dépense pour rendre ses miniatures (demande de Raulnet, 2026-08-15).
     *
     * Le contrat était déjà tenu quand l'écran ne s'en servait pas : `RiftboundDeckChains` décrit
     * les deux extrémités par **la même** méthode, donc `image`, `page` et `preview` voyageaient
     * déjà avec les candidates. Rien n'en verrouillait la moitié `image`, si bien qu'un chemin qui
     * aurait cessé de la servir n'aurait rien fait rougir — et l'écran serait passé en pastilles
     * sans que personne ne sache pourquoi.
     *
     * `notEmpty` sur les images plutôt que `notNull` partout, comme pour le plan : une carte sans
     * illustration est un état réel du corpus, que l'écran rend en pastille de nom. Ce test garde
     * le **contrat**, pas la complétude d'un import.
     */
    public function test_every_candidate_card_is_described_like_a_planned_one(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        $cards = [];
        foreach ($data['candidates'] as $candidate) {
            $cards = [...$cards, ...$candidate['providers'], ...$candidate['consumers']];
        }

        self::assertNotEmpty($cards);
        foreach ($cards as $card) {
            foreach (['id', 'name', 'quantity', 'image', 'page', 'preview'] as $field) {
                self::assertArrayHasKey($field, $card, sprintf('La carte %s n\'a pas de %s.', $card['id'], $field));
            }

            self::assertTrue($card['image'] === null || \is_string($card['image']));
        }

        self::assertNotEmpty(
            array_filter(array_column($cards, 'image')),
            'Aucune carte de candidate ne porte son illustration — la table ne peut rendre aucune miniature.',
        );
    }

    /**
     * Les colonnes de la table `--candidates`, sous les mêmes noms que la commande.
     *
     * Le test s'accroche à la **structure** et non à une valeur : les chiffres sont mesurés
     * ailleurs et re-mesurés par `riftbound:deck-analyse:remeasure`, les figer ici en ferait une
     * seconde source de vérité.
     */
    public function test_every_candidate_carries_the_measured_columns_and_its_diagnostics(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        self::assertNotEmpty($data['candidates']);
        foreach ($data['candidates'] as $candidate) {
            foreach ([
                'key', 'nature', 'assemblyAtOpening', 'assemblyAnswersTheMulligan', 'providerCopies',
                'consumerCopies', 'bottleneckCopies', 'ceiling', 'unplannableReason', 'providers',
                'consumers', 'selfPaired', 'link',
            ] as $column) {
                self::assertArrayHasKey($column, $candidate);
            }

            self::assertContains(
                $candidate['unplannableReason'],
                [
                    null, 'not_a_trigger_chain', 'either_side', 'no_assembly', 'practically_inert', 'inert_in_hand',
                    'out_of_hand', 'degenerate',
                ],
            );
        }

        self::assertSame(
            \count($data['candidates']),
            $data['counts']['plannable'] + $data['counts']['setAside'],
        );
    }

    /**
     * **14.1 — le niveau de lien est servi, et il n'existe que là où il a un sens.**
     *
     * Une clef d'événement porte des déclenchements dont on peut confronter le sujet ; une clef de
     * zone ou de ressource n'en a aucun. Servir `practical` sur ces dernières affirmerait une
     * compatibilité que rien n'a mesurée, d'où le `null` — le même aveu que le plafond, qui est
     * `null` sur exactement les mêmes clefs.
     *
     * Ce test **aurait rougi avant 14.1** : le champ n'existait pas, et l'écran ne pouvait pas
     * distinguer une chaîne dont les cartes se déclenchent d'une qui ne partage qu'un mot.
     */
    public function test_only_event_keys_carry_a_link_level(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        $events = 0;
        foreach ($data['candidates'] as $candidate) {
            if (!str_starts_with($candidate['key'], 'event:')) {
                self::assertNull($candidate['link'], sprintf('%s n\'a aucun déclenchement.', $candidate['key']));

                continue;
            }

            ++$events;
            self::assertIsArray($candidate['link']);
            self::assertContains($candidate['link']['level'], ['practical', 'nominal', 'indeterminate']);
            self::assertGreaterThan(0, array_sum($candidate['link']['pairs']), 'Un lien compte ses couples.');
        }

        self::assertGreaterThan(0, $events, 'Cette liste porte au moins une chaîne d\'événement.');
    }

    /**
     * **Le cas qui a ouvert l'étape 14, servi pour ce qu'il est : un lien VIDE.**
     *
     * `Fizz, Trickster` rejoue un **sort** depuis la corbeille ; `Tideturner` est une **unité** dont
     * la capacité écoute sa propre entrée (383.4.a). Ils partagent `event:card_played` et ne se
     * déclenchent jamais l'un l'autre — la ligne disait « ces cartes partagent un événement » et se
     * lisait « ces cartes se déclenchent entre elles ».
     *
     * La chaîne **reste servie**, avec toutes ses colonnes : c'est la moitié du contrat qu'il ne
     * faut pas perdre — du vocabulaire partagé est un signal de construction, et 14.1 qualifie le
     * lien au lieu de supprimer la ligne.
     */
    public function test_the_motivating_chain_is_served_as_nominal_and_is_not_removed(): void
    {
        $client = $this->clientWithDeck('Chains link ' . uniqid(), self::BOTH_ENDS);

        $data = $this->chains($client);

        $chain = $this->candidate($data, 'event:card_played');

        self::assertSame('nominal', $chain['link']['level']);
        self::assertSame(1, $chain['link']['pairs']['nominal']);
        self::assertSame(0, $chain['link']['pairs']['practical']);

        // La ligne n'a pas disparu, et aucun de ses chiffres n'a bougé.
        self::assertNotEmpty($chain['providers']);
        self::assertSame(1, $chain['ceiling']);
    }

    /**
     * **Le niveau de lien est aussi servi PAR EXTRÉMITÉ** (14.4) — la maille dont un graphe biparti
     * a besoin, et la seule qu'il puisse dessiner.
     *
     * Une arête du graphe est une extrémité dans un rôle (`fournisseur → clef`, `clef → écouteur`),
     * jamais un couple : un couple est un CHEMIN de deux arêtes. Servir les couples n'aurait donc
     * rien à colorer, et les recomposer dans le navigateur serait la seconde dérivation que tout cet
     * écran refuse — le front n'a ni artefact ni table de règles.
     *
     * **Ce n'est pas une mesure de plus** : `RiftboundDeckInteractions::linkFor()` confrontait déjà
     * chaque couple et n'en gardait que la somme. Le test tient donc la propriété qui le prouve —
     * le résumé de ligne est exactement le **plus fort** des niveaux par extrémité —, parce que
     * c'est elle qui empêche les deux lectures de diverger, et que rien d'autre ne le ferait.
     */
    public function test_a_link_names_the_level_of_each_end_and_agrees_with_its_own_summary(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        $seen = 0;
        foreach ($data['candidates'] as $candidate) {
            if ($candidate['link'] === null) {
                continue;
            }

            ++$seen;
            $levels = [...array_values($candidate['link']['byProvider']), ...array_values($candidate['link']['byConsumer'])];
            self::assertNotEmpty($levels, sprintf('%s a confronté des couples sans nommer d\'extrémité.', $candidate['key']));

            foreach ($levels as $level) {
                self::assertContains($level, ['practical', 'nominal', 'indeterminate']);
            }

            // Le résumé de ligne EST le plus fort des extrémités : les deux lectures sortent de la
            // même boucle, et ce test est ce qui le restera si l'une des deux est retouchée.
            $order = ['nominal' => 0, 'indeterminate' => 1, 'practical' => 2];
            self::assertSame(
                $order[$candidate['link']['level']],
                max(array_map(static fn (string $level): int => $order[$level], $levels)),
                sprintf('Le résumé de %s ne suit pas ses extrémités.', $candidate['key']),
            );
        }

        self::assertGreaterThan(0, $seen, 'Cette liste porte au moins une chaîne d\'événement.');
    }

    /**
     * **Et sur la chaîne qui a ouvert l'étape 14, l'écouteur est nommé inerte À LUI SEUL.**
     *
     * C'est ce que le résumé de ligne ne pouvait pas dire : `nominal 1/1` qualifie la chaîne, pas
     * la carte. Le graphe, lui, dessine une arête par extrémité — donc il lui faut le verdict de
     * `ogn-199-298` en propre, et c'est exactement le renseignement utile de la 14.1 : cet écouteur
     * ne se déclenche d'aucun fournisseur de cette liste.
     *
     * Les deux bouts sont vérifiés, sans quoi une carte servie `nominal` partout passerait.
     */
    public function test_each_end_of_the_motivating_chain_carries_its_own_verdict(): void
    {
        $client = $this->clientWithDeck('Chains ends ' . uniqid(), self::BOTH_ENDS);

        $chain = $this->candidate($this->chains($client), 'event:card_played');

        self::assertSame(['sfd-140-221' => 'nominal'], $chain['link']['byProvider']);
        self::assertSame(['ogn-199-298' => 'nominal'], $chain['link']['byConsumer']);
    }

    /**
     * **Aucun score, aucun classement** — l'interdit de `ChainCandidate` se propage au payload.
     *
     * Le contrôle est le même que celui de `app:deck:position` : on vérifie l'**absence**, parce
     * qu'un champ de score qui apparaîtrait un jour n'aurait rien pour le refuser.
     */
    public function test_the_payload_carries_no_score_and_no_rank(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');
        $this->chains($client);

        $body = (string) $client->getResponse()->getContent();

        foreach (['score', 'rank', 'rating', 'severity', 'grade', 'best', 'recommended'] as $forbidden) {
            self::assertStringNotContainsStringIgnoringCase(
                sprintf('"%s"', $forbidden),
                $body,
                sprintf('Le payload porte un champ "%s" — un score de synergie est interdit.', $forbidden),
            );
        }
    }

    /**
     * **Une extrémité hors du main deck est servie comme telle** — le défaut que Raulnet a vu sur
     * `Zed Lex 1` le 2026-08-15, et que rien ne pouvait attraper avant.
     *
     * Le compteur et la liste ne portent pas sur la même population : « Copies P/C » compte les
     * exemplaires au MAIN DECK (`limits.md#decisions` : legend, chosen champion et battlefields
     * sont exclus), la quantité d'une vignette est la ligne de la liste. Les deux étaient justes,
     * et rien ne le disait — un lecteur voyait `consumerCopies: 2` sous cinq cartes totalisant sept
     * exemplaires et n'avait qu'une conclusion possible.
     *
     * **Pourquoi aucun test ne rougissait** : tous les decks montés ici mettent leurs cartes en
     * section `main`, donc les deux populations coïncidaient dans chaque fixture. Celui-ci est le
     * premier à poser une extrémité au **sideboard**, ce qui est la seule façon de faire diverger
     * les deux nombres — et il vérifie les DEUX sens, sans quoi un `counted` toujours faux
     * passerait.
     */
    public function test_an_endpoint_outside_the_main_deck_is_served_as_uncounted(): void
    {
        $client = $this->clientWithDeck('Chains sideboard ' . uniqid(), sections: [
            // Les deux fournisseurs restent au main deck, un consommateur part au sideboard :
            // la chaîne reste appariée (l'index apparie des cartes, pas des sections) et le
            // compteur cesse de voir ce consommateur-là.
            'ogn-173-298' => 'main',
            'ogn-199-298' => 'main',
            'ogn-185-298' => 'main',
            'sfd-130-221' => 'main',
            'ven-095-166' => 'sideboard',
        ]);

        $data = $this->chains($client);

        self::assertResponseIsSuccessful();

        $chain = null;
        foreach ($data['candidates'] as $candidate) {
            if ($candidate['key'] === 'event:move_completed') {
                $chain = $candidate;
                break;
            }
        }

        self::assertNotNull($chain, 'La chaîne du sideboard n\'est plus appariée.');

        $counted = [];
        foreach ($chain['consumers'] as $card) {
            $counted[$card['id']] = $card['counted'];
        }

        // La carte du sideboard EST une extrémité de la chaîne — elle est listée — et n'entre dans
        // aucun compte. C'est exactement l'écart que l'écran taisait.
        self::assertArrayHasKey('ven-095-166', $counted, 'La carte du sideboard a disparu de la liste.');
        self::assertFalse($counted['ven-095-166']);
        self::assertTrue($counted['ogn-185-298']);
        self::assertTrue($counted['sfd-130-221']);

        // Et le compteur ne compte QUE les deux autres : la somme des quantités listées vaut 9,
        // la colonne 6. Le test tient le rapprochement, qui est la question posée.
        self::assertSame(6, $chain['consumerCopies']);
        self::assertSame(9, array_sum(array_column($chain['consumers'], 'quantity')));
    }

    /**
     * **`counted` accompagne chaque carte, des deux côtés et dans le plan** — sans quoi la marque
     * manquerait précisément là où l'écran la rend.
     */
    public function test_every_served_card_says_whether_the_counters_count_it(): void
    {
        $client = $this->clientWithDeck('Zed Lex 1');

        $data = $this->chains($client);

        $cards = [...$data['plan']['providers'], ...$data['plan']['consumers']];
        foreach ($data['candidates'] as $candidate) {
            $cards = [...$cards, ...$candidate['providers'], ...$candidate['consumers']];
        }

        self::assertNotEmpty($cards);
        foreach ($cards as $card) {
            self::assertArrayHasKey('counted', $card, sprintf('La carte %s ne dit pas si elle compte.', $card['id']));
            self::assertIsBool($card['counted']);
        }
    }

    /**
     * **La carte qui est aux DEUX bouts est enfin servie comme telle** — second défaut trouvé par
     * Raulnet le 2026-08-15, sur cette clef exacte.
     *
     * `RiftboundDeckInteractions::derive()` range à part la carte qui fournit ce qu'elle écoute et
     * la **retire** de la liste des consommateurs qu'il publie. L'écran lisait `providers` et
     * `consumers`, donc il montrait un fournisseur **pur** là où la mesure sait « fournit et
     * consomme ». Sur `Zed Lex 1`, `sfd-140-221` est le seul fournisseur de `event:card_played`
     * **et** l'un de ses consommateurs.
     *
     * Le test tient les deux moitiés, et la seconde est celle qui aurait manqué : la carte est
     * servie dans `selfPaired`, **et** elle est bien absente de `consumers` — sans quoi la première
     * assertion passerait sur un payload qui n'aurait jamais eu le défaut.
     */
    public function test_a_card_at_both_ends_of_a_key_is_served_as_such(): void
    {
        $client = $this->clientWithDeck('Chains both ' . uniqid(), self::BOTH_ENDS);

        $data = $this->chains($client);

        $chain = $this->candidate($data, 'event:card_played');

        self::assertSame(['sfd-140-221'], array_column($chain['selfPaired'], 'id'));

        // Elle est du côté fournisseur, et l'inventaire l'a ôtée du côté consommateur : c'est
        // exactement ce qui la faisait passer pour un fournisseur pur.
        self::assertContains('sfd-140-221', array_column($chain['providers'], 'id'));
        self::assertNotContains('sfd-140-221', array_column($chain['consumers'], 'id'));
    }

    /**
     * **Une carte auto-appariée est décrite comme n'importe quelle autre**, sinon la colonne
     * « Écoute » rendrait une vignette muette là où sa jumelle de « Fournit » est cliquable.
     *
     * Le contrat est tenu par construction — `RiftboundDeckChains` décrit les trois listes par la
     * **même** méthode — et c'est précisément ce qu'un test doit verrouiller : une troisième liste
     * décrite à part aurait divergé au premier champ ajouté.
     */
    public function test_a_self_paired_card_is_described_like_every_other(): void
    {
        $client = $this->clientWithDeck('Chains both ' . uniqid(), self::BOTH_ENDS);

        $data = $this->chains($client);

        $seen = 0;
        foreach ($data['candidates'] as $candidate) {
            $providers = array_column($candidate['providers'], 'id');

            foreach ($candidate['selfPaired'] as $card) {
                ++$seen;
                foreach (['id', 'name', 'quantity', 'counted', 'image', 'page', 'preview'] as $field) {
                    self::assertArrayHasKey($field, $card, sprintf('%s n\'a pas de %s.', $card['id'], $field));
                }

                // L'inventaire construit ses auto-appariements en intersectant les deux extrémités,
                // donc une carte des deux bouts est TOUJOURS un fournisseur publié. L'inverse
                // signalerait une liste reconstituée ailleurs qu'à la mesure.
                self::assertContains($card['id'], $providers, sprintf('%s fournit sans fournir.', $card['id']));
            }
        }

        self::assertGreaterThan(0, $seen, 'Aucun auto-appariement servi — le test ne prouve rien.');
    }

    /**
     * **Montrer n'est pas compter : les colonnes de copies ne bougent pas d'un exemplaire.**
     *
     * C'est la garde de la demande. Le deck ci-dessous porte les deux cartes de la clef
     * `event:card_played` — `sfd-140-221` fournit ET écoute, `ogn-199-298` écoute seulement — donc
     * la colonne « Écoute » de l'écran affichera **deux** cartes. `consumerCopies`, lui, ne compte
     * que ce que la mesure a retenu : les trois exemplaires du second.
     *
     * Le test vaut par son rapprochement, pas par le nombre : si un jour quelqu'un « complétait »
     * le compteur avec les auto-appariés pour le faire coller à la colonne, cette égalité tombe.
     */
    public function test_serving_a_self_paired_card_moves_no_counter(): void
    {
        $client = $this->clientWithDeck('Chains self ' . uniqid(), self::BOTH_ENDS);

        $data = $this->chains($client);

        $chain = $this->candidate($data, 'event:card_played');

        self::assertSame(['sfd-140-221'], array_column($chain['selfPaired'], 'id'));
        self::assertSame(['ogn-199-298'], array_column($chain['consumers'], 'id'));

        // Trois exemplaires, ceux de `ogn-199-298` seul — la carte des deux bouts n'en ajoute
        // aucun, et le goulot reste le minimum des deux colonnes.
        self::assertSame(3, $chain['consumerCopies']);
        self::assertSame(3, $chain['providerCopies']);
        self::assertSame(3, $chain['bottleneckCopies']);
    }

    /**
     * Un deck sans playbook rend ses candidates **et l'aveu**, jamais un plan par défaut.
     *
     * C'est le cas de 9 decks du corpus : aucune chaîne `trigger_enabling` ne fonde de plan, donc
     * le dériveur n'écrit pas de fichier. Choisir ici « la meilleure » serait le verdict que tout
     * ce chantier refuse.
     */
    public function test_a_deck_without_a_playbook_serves_its_candidates_and_admits_it(): void
    {
        $client = $this->clientWithDeck('Chains test ' . uniqid());

        $data = $this->chains($client);

        self::assertResponseIsSuccessful();
        self::assertNull($data['plan']);
        self::assertSame('no_playbook', $data['planless']);
        self::assertNotEmpty($data['candidates']);
    }

    /** Un deck sans aucune chaîne est une réponse d'étude, pas une erreur. */
    public function test_a_deck_without_any_chain_is_an_answer(): void
    {
        $client = $this->clientWithDeck('Chains empty ' . uniqid(), []);

        $data = $this->chains($client);

        self::assertResponseIsSuccessful();
        self::assertSame([], $data['candidates']);
        self::assertSame(0, $data['counts']['total']);
        self::assertNull($data['plan']);
    }

    /**
     * **Un jeu « règlement seul » ne casse pas la fiche**, et ne rend pas non plus une liste vide.
     *
     * Magic n'a ni corpus ni index d'interactions (`.agent/plugin.md`) : « ce jeu ne dérive pas de
     * chaînes » et « ce deck n'en a aucune » sont deux réponses opposées, et les rendre
     * identiques ferait lire la première comme la seconde. L'écran, lui, n'affiche pas la section.
     */
    public function test_a_game_that_derives_no_chain_is_refused_rather_than_served_empty(): void
    {
        $client = static::createClient();
        $entityManager = $this->entityManager();

        $game = new Game();
        $game->setName('Magic (chains test)');
        $game->setSlug('magic-chains-test');
        $entityManager->persist($game);
        $entityManager->flush();
        $this->gameId = (int) $game->getId();

        $deck = new Deck();
        $deck->setName('Magic deck ' . uniqid());
        $deck->setGame($game);
        $entityManager->persist($deck);
        $entityManager->flush();
        $this->deckIds[] = (int) $deck->getId();

        $client->request('GET', sprintf('/api/decks/%d/chains', $deck->getId()));
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertResponseStatusCodeSame(404);
        self::assertFalse($body['success']);
        self::assertSame('UNSUPPORTED_GAME', $body['error']['code']);
    }

    /**
     * <a id="budget-de-power"></a>
     * **Le budget de Power — le cas qui a motivé le panneau** (Raulnet, 2026-08-16 : « Fizz
     * demande une rune Chaos et n'est pas relié au Seal »).
     *
     * Le rattachement que le graphe ne pouvait pas tracer sans devenir illisible — 485 cartes du
     * corpus impriment un Power — se lit ici comme deux nombres : `Angler Beast` consomme du Chaos,
     * `Seal of Discord` en offre.
     *
     * <a id="seal-des-deux-cotes"></a>
     * **Et le Seal est des DEUX côtés, ce que le montage a appris plutôt que supposé** : il coûte
     * 1 Power Chaos *et* en ajoute 1. Les deux colonnes le comptent donc chacune une fois, et c'est
     * exact — un fournisseur qu'il faut d'abord payer n'est pas un fournisseur gratuit. C'est
     * précisément le genre de lecture qu'un écart ou un ratio aurait effacée en les soustrayant.
     */
    public function test_the_power_budget_counts_a_named_provider_against_the_domain_it_supplies(): void
    {
        $client = $this->clientWithDeck('Power budget seal', ['ogn-204-298', 'unl-132-219']);

        $chaos = $this->domainRow($this->chains($client), 'chaos');

        // 3 Seal x 1 Power + 3 Angler Beast x 1 Power : le Seal paie sa place comme les autres.
        self::assertSame(6, $chaos['demand']['printed']);
        self::assertSame(3, $chaos['supply']['providers']);
    }

    /** Sans fournisseur, la colonne d'offre ne porte que les runes — jamais un nombre inventé. */
    public function test_a_deck_without_a_provider_offers_no_power_beyond_its_runes(): void
    {
        $client = $this->clientWithDeck('Power budget bare', ['unl-132-219']);

        $chaos = $this->domainRow($this->chains($client), 'chaos');

        self::assertSame(3, $chaos['demand']['printed']);
        self::assertSame(0, $chaos['supply']['providers']);
    }

    /**
     * **La ligne ambiguë sur une carte réelle.** `Arcane Shift` imprime 1 Power sous *mind* ET
     * *chaos* : la donnée source ne dit pas si le coût est « l'un ou l'autre » ou « un de chaque »,
     * donc il n'est attribué à aucun des deux — le même refus que `CardCost::isRepresentable()`.
     */
    public function test_a_two_domain_printed_cost_is_admitted_rather_than_split(): void
    {
        $client = $this->clientWithDeck('Power budget hybrid', ['sfd-200-221']);

        $budget = $this->chains($client)['powerBudget'];

        foreach ($budget['byDomain'] as $row) {
            self::assertSame(0, $row['demand']['printed'], $row['domain'] . ' ne reçoit rien');
        }

        self::assertSame(
            [['reason' => 'multi_domain', 'cards' => 1, 'copies' => 3, 'power' => 3]],
            $budget['ambiguous']['demand'],
        );
    }

    /** Aucun verdict dans la charge utile : ni écart, ni ratio, ni note — la règle du dossier. */
    public function test_the_power_budget_carries_no_verdict(): void
    {
        $client = $this->clientWithDeck('Power budget verdict', ['ogn-204-298', 'unl-132-219']);

        $flat = json_encode($this->chains($client)['powerBudget'], \JSON_THROW_ON_ERROR);

        foreach (['gap', 'ratio', 'score', 'severity', 'status', 'grade'] as $forbidden) {
            self::assertStringNotContainsString('"' . $forbidden . '"', $flat);
        }
    }

    /**
     * La ligne d'un domaine dans le budget — et un échec parlant si le deck ne le porte plus.
     *
     * @param array<string, mixed> $data
     *
     * @return array{domain: string, demand: array{printed: int, text: int}, supply: array{runes: int, providers: int}}
     */
    private function domainRow(array $data, string $domain): array
    {
        foreach ($data['powerBudget']['byDomain'] as $row) {
            if ($row['domain'] === $domain) {
                return $row;
            }
        }

        self::fail(sprintf('Le budget de Power ne porte aucune ligne %s.', $domain));
    }

    /**
     * La candidate d'une clef nommée — et un échec parlant quand la liste ne l'apparie plus.
     *
     * Chercher à la main dans `candidates` était déjà écrit deux fois dans ce fichier ; une
     * troisième aurait été la fois de trop, et un `foreach` qui ne trouve rien laisse un `null`
     * traverser jusqu'à une erreur de type qui ne dit pas ce qui manquait.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function candidate(array $data, string $key): array
    {
        foreach ($data['candidates'] as $candidate) {
            if ($candidate['key'] === $key) {
                return $candidate;
            }
        }

        self::fail(sprintf('La chaîne %s n\'est plus appariée par ce deck.', $key));
    }

    /** @return array<string, mixed> */
    private function chains(KernelBrowser $client): array
    {
        $client->request('GET', sprintf('/api/decks/%d/chains', end($this->deckIds)));
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $body['data'] ?? $body;
    }

    /**
     * @param list<string>|null          $originIds les cartes de la liste ; `null` prend les deux
     *                                              extrémités de la chaîne du playbook
     * @param array<string, string>|null $sections  la section de chaque carte ; `null` met tout au
     *                                              main deck, ce que faisait chaque montage de ce
     *                                              fichier — et c'est ce qui a rendu invisible la
     *                                              divergence entre la liste et les compteurs
     */
    private function clientWithDeck(
        string $name,
        ?array $originIds = null,
        ?array $sections = null,
    ): KernelBrowser {
        $client = static::createClient();
        $entityManager = $this->entityManager();

        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $deck = new Deck();
        $deck->setName($name);
        $deck->setGame($game);

        $list = $originIds
            ?? ($sections === null ? [...self::PROVIDERS, ...self::CONSUMERS] : array_keys($sections));

        foreach ($list as $originId) {
            $card = $entityManager->getRepository(CardRiftbound::class)->findOneBy(['originId' => $originId]);
            if ($card === null) {
                self::markTestSkipped(sprintf('Card %s absent — run `make db-test` first.', $originId));
            }

            $line = new DeckCard();
            $line->setCard($card)->setSection($sections[$originId] ?? 'main')->setQuantity(3);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }

        $entityManager->persist($deck);
        $entityManager->flush();

        $this->deckIds[] = (int) $deck->getId();

        return $client;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `POST /api/sessions` — la route qui démarre une partie.
 *
 * Ce qu'elle garde tient en une phrase : **une partie démarrée par HTTP est la même qu'une
 * partie démarrée par la commande**. C'est la condition de toute la stratégie du projet
 * (analyse → simulation → parties réelles) : trois chemins qui ne traversent pas le même
 * service ne se comparent pas. Le test l'éprouve par le résultat plutôt que par la lecture —
 * même graine, mêmes decks, même état.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class GameSessionControllerTest extends WebTestCase
{
    /** @var list<int> */
    private array $deckIds = [];

    /** @var list<int> */
    private array $sessionIds = [];

    /**
     * Le compte qui poste. Il est indispensable et non décoratif : la route exige d'être
     * connecté, parce qu'un siège humain **est** un compte.
     */
    private ?User $user = null;

    private ?int $userId = null;

    protected function tearDown(): void
    {
        if (static::$kernel !== null) {
            $entityManager = $this->entityManager();

            foreach ($this->sessionIds as $sessionId) {
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session = :id')
                    ->setParameter('id', $sessionId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session = :id')
                    ->setParameter('id', $sessionId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                    ->setParameter('id', $sessionId)->execute();
            }

            foreach ($this->deckIds as $deckId) {
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\DeckCard dc WHERE dc.deck = :id')
                    ->setParameter('id', $deckId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :id')
                    ->setParameter('id', $deckId)->execute();
            }

            // Après les sièges, jamais avant : la colonne est en `SET NULL`, donc supprimer le
            // compte d'abord passerait sans erreur en laissant des sièges sans joueur — le test
            // suivant verrait une base qui n'est pas celle qu'il croit.
            if ($this->userId !== null) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id = :id')
                    ->setParameter('id', $this->userId)->execute();
            }
        }

        $this->deckIds = [];
        $this->sessionIds = [];
        $this->user = null;
        $this->userId = null;

        parent::tearDown();
    }

    /**
     * **Anonyme, la route dit non en JSON** — et le format compte autant que le refus.
     *
     * Sur un pare-feu `form_login`, un refus d'accès classique redirige vers `/login` ; le
     * `fetch()` du formulaire suivrait cette redirection et finirait par parser du HTML. Une
     * route `/api/` répond en JSON, y compris pour refuser.
     */
    public function test_an_anonymous_client_cannot_start_a_game(): void
    {
        $client = $this->clientWithDecks(login: false);

        $body = $this->post($client, ['seats' => $this->seats()]);

        self::assertResponseStatusCodeSame(401);
        self::assertFalse($body['success']);
        self::assertSame('UNAUTHENTICATED', $body['error']['code']);
    }

    /**
     * **Le siège humain est le compte connecté**, et le client n'a rien envoyé à ce sujet.
     *
     * C'est ce qui rend « mes parties » interrogeable : `GameSession::$winnerIndex` est un index
     * et non un `User` parce qu'un siège CPU n'a pas de ligne dans `user`, donc seule cette
     * colonne-ci sait répondre. Le siège CPU, lui, reste sans joueur — pas par défaut manquant,
     * mais parce que la question ne se pose pas.
     */
    public function test_the_human_seat_belongs_to_the_logged_in_user(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => $this->seats()]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([$this->userId, null], array_column($body['data']['seats'], 'user'));

        $seats = $this->entityManager()->getRepository(GameSessionSeat::class)
            ->findBy(['session' => $body['data']['sessionId']], ['position' => 'ASC']);

        self::assertSame($this->userId, $seats[0]->getUser()?->getId());
        self::assertNull($seats[1]->getUser());
    }

    /**
     * **Deux sièges humains sont refusés** — voir `Api\GameSessionController`, « un seul humain » :
     * ce serait un hotseat (une interface capable de cacher une main à quelqu'un qui regarde le
     * même écran) ou un multijoueur, et ni l'un ni l'autre n'existe. Refuser vaut mieux que
     * produire une partie qu'aucun écran ne sait jouer.
     */
    public function test_a_second_human_seat_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0], 'controller' => 'human'],
            ['deck' => $this->deckIds[1], 'controller' => 'human'],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
    }

    /**
     * **Zéro siège humain reste valide** : c'est une partie CPU contre CPU, exactement ce que la
     * mesure produit. La règle porte sur le second humain, pas sur l'absence du premier.
     */
    public function test_a_game_with_no_human_seat_is_accepted(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0], 'controller' => 'cpu', 'behaviour' => 'keep'],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'keep'],
        ]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([null, null], array_column($body['data']['seats'], 'user'));
    }

    /**
     * Une session s'arrête **toujours** avant la 117 : le mulligan est une décision de joueur,
     * et une partie qui la prendrait à la place d'un siège humain ne serait pas la sienne.
     */
    public function test_a_session_stops_before_the_mulligan(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => $this->seats(), 'seed' => 42]);

        self::assertResponseStatusCodeSame(201);
        self::assertTrue($body['success']);
        self::assertSame(42, $body['data']['seed']);
        self::assertSame('setup', $body['data']['status']);
        self::assertSame('117', $body['meta']['setup']['stoppedBeforeRule']);
        self::assertSame(0, $body['meta']['snapshotSequence']);
        self::assertContains($body['meta']['setup']['firstPlayerIndex'], [0, 1]);
    }

    /** Les sièges sont rendus dans l'ordre des positions, avec qui les contrôle. */
    public function test_the_seats_are_stored_and_returned(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0], 'controller' => 'human', 'name' => 'Raulnet'],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'unplayable_first_turn'],
        ]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([0, 1], array_column($body['data']['seats'], 'position'));
        self::assertSame(['human', 'cpu'], array_column($body['data']['seats'], 'controller'));
        self::assertSame([null, 'unplayable_first_turn'], array_column($body['data']['seats'], 'behaviour'));
        self::assertSame('Raulnet', $body['data']['seats'][0]['name']);
    }

    /**
     * **Un siège CPU sans comportement reçoit celui du plugin**, il ne reste jamais vide.
     *
     * Le refus qui vivait ici s'est déplacé d'un cran, il n'a pas disparu. `.agent/database.md`
     * exige qu'une partie mesurée puisse nommer la stratégie qui l'a jouée, et c'est toujours le
     * cas : la colonne porte un identifiant nommé. Un appelant qui n'en nomme aucun reçoit le
     * défaut du plugin ; l'écran de création, lui, le présélectionne et laisse choisir parmi la
     * liste offerte (ADR 0105).
     */
    public function test_a_cpu_seat_without_a_behaviour_gets_the_plugin_default(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu'],
        ]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([null, 'deck_plan'], array_column($body['data']['seats'], 'behaviour'));
    }

    /**
     * **Le second profil se demande par le payload que l'écran envoie** (task-178, entrée 3, ADR
     * 0105) : `plays_everything` est dans la liste que le plugin offre, la route l'accepte et la
     * colonne `game_session_seats.behaviour` le porte — lue en base, pas seulement dans la réponse.
     */
    public function test_a_cpu_seat_can_ask_for_plays_everything(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0], 'controller' => 'human'],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'plays_everything'],
        ]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([null, 'plays_everything'], array_column($body['data']['seats'], 'behaviour'));

        $this->entityManager()->clear();
        $seats = $this->entityManager()->getRepository(GameSessionSeat::class)
            ->findBy(['session' => $body['data']['sessionId']], ['position' => 'ASC']);

        self::assertNull($seats[0]->getBehaviour());
        self::assertSame('plays_everything', $seats[1]->getBehaviour());
    }

    /**
     * E3/3.7 — **la chaîne se demande par le payload que l'écran envoie** (ADR 0105) : `chain:uniform` est offert,
     * la colonne le porte ; un profil inconnu derrière le préfixe est refusé en `422` à la création, rien n'est écrit.
     * Le défaut ne bouge pas (⚖️ E3-1) — `test_a_cpu_seat_without_a_behaviour_gets_the_plugin_default`.
     */
    public function test_a_cpu_seat_can_ask_for_the_chain_and_an_unknown_profile_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0], 'controller' => 'human'],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'chain:uniform'],
        ]]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame([null, 'chain:uniform'], array_column($body['data']['seats'], 'behaviour'));

        $refused = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'chain:inconnu'],
        ]]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $refused['error']['code']);
        self::assertStringContainsString('chain:inconnu', $refused['error']['message']);
        self::assertArrayNotHasKey('data', $refused, 'aucune session écrite');
    }

    /**
     * Le journal nomme **ce qui a décidé**, pas ce qu'on a demandé.
     *
     * C'est toute la raison d'être de `decidedBy` : le siège porte `deck_plan`, et tant qu'aucun
     * deck ne déclare de playbook cette demande se replie sur une politique nommée. Deux valeurs
     * identiques ici voudraient dire que le journal recopie le siège au lieu de l'observer, et le
     * repli redeviendrait invisible — exactement le trou que cette table est venue combler.
     */
    public function test_the_journal_names_the_policy_a_cpu_seat_actually_used(): void
    {
        $client = $this->clientWithDecks();

        // **La graine est fixée ici, contrairement aux autres tests de ce fichier.** 117 décide
        // dans l'ordre du tour (115), tiré au hasard : sans graine, le CPU n'ouvre qu'une fois sur
        // deux et ce test ne vérifierait rien la moitié du temps. Ailleurs on éprouve l'invariant
        // « la partie n'attend jamais une machine », qui vaut des deux côtés du tirage ; ici on a
        // besoin qu'une décision CPU ait eu lieu, donc du tirage lui-même.
        $body = $this->post($client, ['seed' => 7, 'seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu'],
        ]]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(1, $body['data']['state']['firstPlayerIndex'], 'la graine 7 fait ouvrir le siège 1');

        // La création monte la partie et s'arrête là ; c'est `advance` qui joue un pas, et un
        // seul. Sans cet appel il n'y a rien au journal, ce qui est désormais la bonne réponse.
        $this->advance($client, (int) $body['data']['sessionId'], 0);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $body['data']['sessionId']));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        self::assertCount(1, $entries);
        self::assertSame('cpu', $entries[0]['controller']);
        self::assertSame(1, $entries[0]['seat']);
        self::assertSame('117', $entries[0]['rule']);
        self::assertSame(
            'unplayable_first_turn',
            $entries[0]['decidedBy'],
            'ce qui a décidé, jamais le `deck_plan` qu’on a demandé',
        );
        self::assertSame('deck_plan', $body['data']['seats'][1]['behaviour'], 'et les deux diffèrent');

        // **Ce que la 117 a fait, et pas seulement qu'elle a eu lieu** (task-15). Le snapshot ne
        // porte que `mulliganedSeats` ; les cartes vivent ici, et c'est ce qui rend une décision
        // surprenante réinstruisible sur la main exacte qui l'a produite.
        self::assertArrayHasKey('setAside', $entries[0]['detail']);
        self::assertArrayHasKey('drawn', $entries[0]['detail']);

        // **Pas d'égalité des tailles ici, et c'est le deck de test qui l'interdit** : sa section
        // `main` porte quatre cartes, que la main d'ouverture épuise. La 117.2 repioche donc dans
        // un Main Deck vide et rend moins de cartes qu'on n'en a écarté — ce qui est le
        // comportement correct et non un défaut. L'égalité se vérifie sur une vraie liste, dans
        // `PerformMulliganTest` et sur le chemin humain de `GameSessionActionControllerTest`.
        self::assertLessThanOrEqual(
            count($entries[0]['detail']['setAside']),
            count($entries[0]['detail']['drawn']),
            '117.2 ne repioche jamais plus qu\'on n\'a écarté',
        );

        // **L'absence EST l'information** : ce deck de test ne déclare aucun plan, donc le repli a
        // joué et le journal ne cite aucun playbook. Un `plan` vide ou nul se lirait comme un plan
        // sans nom, ce que ce dépôt refuse partout ailleurs.
        self::assertArrayNotHasKey(
            'plan',
            $entries[0]['detail'],
            'un repli ne cite aucun plan, il n\'en invente pas un anonyme',
        );
    }

    /**
     * **Le journal demande un compte** — `401` en JSON (Raulnet, 2026-08-16).
     *
     * Il était public « comme la liste des parties », et cet appui a cédé : tout le bloc
     * « session » est passé derrière l'authentification. Ce n'est pas un secret qu'on protège
     * (une décision ne porte que des identifiants de cartes **déjà jouées**) mais la porte de
     * l'écran dont ce journal est le tiroir.
     *
     * Le format compte autant que le refus, comme pour la création juste au-dessus : un
     * `IsGranted` renverrait une redirection HTML que `fetch()` suivrait.
     */
    public function test_an_anonymous_client_cannot_read_the_journal(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seed' => 7, 'seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu'],
        ]]);
        $sessionId = (int) $body['data']['sessionId'];

        // Connecté d'abord : sans ça, le `401` pourrait aussi bien venir d'une session absente.
        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();

        // Puis déconnecté par le pare-feu — `createClient()` deux fois refuse de démarrer un noyau
        // déjà démarré, et se déconnecter est de toute façon le geste réel.
        $client->request('GET', '/logout');

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));

        self::assertResponseStatusCodeSame(401);
        $refusal = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertFalse($refusal['success']);
        self::assertSame('UNAUTHENTICATED', $refusal['error']['code']);
    }

    /**
     * La création **monte** et rien de plus, et un siège CPU joue tout seul **au pas suivant**.
     *
     * Les deux moitiés comptent. La première dit que `201` rend l'état du montage et pas un état
     * de partie : la réponse avançait autrefois d'un cran, si bien qu'elle ne décrivait ni l'un ni
     * l'autre. La seconde est la condition pour qu'une partie humain contre CPU atteigne le
     * joueur — sans elle, l'état s'arrête sur le mulligan de la machine, que le refus inter-sièges
     * empêche l'humain de prendre à sa place, donc une partie qui ne repart jamais.
     */
    public function test_creation_stops_at_setup_and_a_cpu_seat_decides_on_the_next_step(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu'],
        ]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([], $body['data']['state']['mulliganedSeats'], 'la création ne décide rien');
        self::assertSame(0, $body['meta']['snapshotSequence'], 'le montage, et lui seul');
        self::assertSame('117', $body['meta']['setup']['stoppedBeforeRule'], 'le montage s\'arrête toujours à 116');

        $step = $this->advance($client, (int) $body['data']['sessionId'], 0);

        // L'invariant est « la partie n'attend jamais une machine », pas « le CPU a joué » : 117
        // fait décider **dans l'ordre du tour** (115), tiré au hasard. Quand l'humain est premier,
        // le CPU attend son tour et il n'y a aucun pas à faire. Un test qui figerait la graine
        // vérifierait un tirage plutôt qu'une règle.
        $cpuFirst = $body['data']['state']['firstPlayerIndex'] === 1;
        $projection = $step['data']['projection'];

        self::assertFalse($projection['seats'][0]['hasMulliganed'], 'personne ne décide pour le joueur');
        if ($cpuFirst) {
            self::assertSame('mulligan', $step['data']['step']['kind'], 'le CPU ouvre, donc il décide');
            self::assertSame(1, $step['data']['step']['seat']);
            self::assertSame('mulligan', $projection['awaiting']['kind'], 'et c\'est au joueur ensuite');
            self::assertSame(0, $projection['awaiting']['seat']);
        } else {
            self::assertNull($step['data']['step'], 'le joueur ouvre : il n\'y a aucun pas à faire seul');
            self::assertSame(0, $projection['awaiting']['seat']);
        }
        self::assertFalse($projection['advance'], 'dans les deux cas, la partie attend le joueur');
    }

    /**
     * Un comportement inconnu échoue **à la création**, pendant que le client est encore devant
     * son formulaire — pas à l'étape de décision, trois écrans plus loin.
     */
    public function test_an_unknown_behaviour_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'always_win'],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
        self::assertStringContainsString('unplayable_first_turn', $body['error']['message']);
    }

    /**
     * Task 3.6 — **un `behaviour` déclaré n'entre jamais dans une session** (RFT-IA-011) : ni `declared:…`, que
     * les catalogues de politique savent résoudre depuis la 2.5, ni sa forme derrière le préfixe du plan. La liste
     * fermée de `seatBehaviours()` le refuse en `422`, et rien n'est écrit.
     *
     * @return iterable<string, array{string}>
     */
    public static function declaredBehaviours(): iterable
    {
        yield 'declared answers' => ['declared:pass'];
        yield 'declared mulligan' => ['declared:0,2'];
        yield 'behind the plan prefix' => ['deck_plan:declared:pass'];
    }

    #[DataProvider('declaredBehaviours')]
    public function test_a_declared_behaviour_is_refused(string $behaviour): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seed' => 5, 'seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => $behaviour],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
        self::assertStringContainsString($behaviour, $body['error']['message']);
        self::assertArrayNotHasKey('data', $body, 'aucune session écrite');
    }

    /**
     * Task 3.6 — **la graine d'une session n'est jamais nulle** : sans `seed`, `SeedFactory` en tire une, et la
     * colonne comme le snapshot la portent. Rien ne change, et c'est ce que ce test tient.
     */
    public function test_a_session_without_a_seed_gets_a_drawn_one(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => $this->seats()]);

        self::assertResponseStatusCodeSame(201);
        self::assertIsInt($body['data']['seed']);
        $session = $this->entityManager()->find(GameSession::class, (int) $body['data']['sessionId']);
        self::assertNotNull($session);
        self::assertSame($body['data']['seed'], $session->getRngSeed());
        $snapshot = $session->getSnapshots()->first();
        self::assertInstanceOf(GameSnapshot::class, $snapshot);
        self::assertSame($body['data']['seed'], $snapshot->getState()['rngSeed']);
    }

    public function test_an_unknown_deck_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => 999999999],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
    }

    /** Un duel a deux sièges. Trois n'est pas un duel, et un n'est pas une partie. */
    public function test_a_duel_needs_exactly_two_seats(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [['deck' => $this->deckIds[0]]]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
    }

    /**
     * **La garantie du découpage** : la même graine et les mêmes decks rendent le même état par
     * HTTP que par le service. Si la route montait la manche autrement, ces deux JSON
     * différeraient — et le simulateur, qui appelle le service, émulerait une partie que
     * personne ne joue.
     */
    public function test_the_route_produces_the_state_the_service_produces(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, [
            'seats' => $this->seats(),
            'seed' => 4242,
            'matchId' => 'iso-check',
        ]);

        $setup = static::getContainer()->get(RiftboundGameSetup::class);
        \assert($setup instanceof RiftboundGameSetup);

        $deckOne = $this->entityManager()->find(Deck::class, $this->deckIds[0]);
        $deckTwo = $this->entityManager()->find(Deck::class, $this->deckIds[1]);
        self::assertNotNull($deckOne);
        self::assertNotNull($deckTwo);

        $direct = $setup->setUp('iso-check', 4242, $deckOne, $deckTwo);

        self::assertSame(
            json_decode(json_encode($direct->game, JSON_THROW_ON_ERROR), true),
            $body['data']['state'],
        );
    }

    /** L'état rendu est bien celui qui a été écrit : la réponse ne re-sérialise rien. */
    public function test_the_response_state_is_the_stored_snapshot(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => $this->seats(), 'seed' => 11]);

        $session = $this->entityManager()->find(GameSession::class, $body['data']['sessionId']);
        self::assertNotNull($session);
        self::assertCount(1, $session->getSnapshots());

        $snapshot = $session->getSnapshots()->first();
        self::assertInstanceOf(GameSnapshot::class, $snapshot);
        self::assertSame($body['data']['state'], $snapshot->getState());
    }

    /**
     * La forme la plus simple qu'un duel accepte : **un humain, un CPU**, un deck chacun.
     *
     * Le siège 0 s'appuie sur le défaut `human` du payload plutôt que de le nommer, ce qui garde
     * ce défaut sous test. Le siège 1 est CPU parce qu'un second humain est refusé — un seul
     * compte peut tenir un siège, et deux demanderaient un hotseat ou un multijoueur.
     *
     * @return list<array<string, mixed>>
     */
    private function seats(): array
    {
        return [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'keep'],
        ];
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    /**
     * Un pas, demandé comme l'écran le demande — `POST /advance` avec le rang courant.
     *
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId, int $seq): array
    {
        $client->request(
            'POST',
            sprintf('/api/sessions/%d/advance', $sessionId),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['seq' => $seq], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(KernelBrowser $client, array $payload): array
    {
        $client->request(
            'POST',
            '/api/sessions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        if (($body['data']['sessionId'] ?? null) !== null) {
            $this->sessionIds[] = (int) $body['data']['sessionId'];
        }

        return $body;
    }

    /**
     * Deux decks jouables **au sens de `assertPlayable`**, et rien de plus : un Champion
     * Legend, un Chosen Champion, exactement trois Battlefields (487.4.a) et de quoi tirer
     * quatre cartes (116). Le setup ne lit que des `originId` — construire un deck de corpus
     * complet n'éprouverait rien de plus et lierait le test à une liste importée.
     *
     * Le compte est créé dans tous les cas et connecté seulement si on le demande : le test du
     * refus anonyme a besoin de la même base que les autres, pas d'une base différente.
     */
    private function clientWithDecks(bool $login = true): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = $this->entityManager();

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $cards = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->orderBy('c.originId', 'ASC')->setMaxResults(12)
            ->getQuery()->getResult();

        if (count($cards) < 12) {
            self::markTestSkipped('Not enough Riftbound cards in the database — run `make db-test` first.');
        }

        $this->user = (new User())
            ->setEmail(sprintf('player-%s@test.local', uniqid()))
            ->setUsername('session-test')
            ->setPassword('irrelevant')
        ;
        $entityManager->persist($this->user);
        $entityManager->flush();
        $this->userId = (int) $this->user->getId();

        if ($login) {
            $client->loginUser($this->user);
        }

        foreach ([0, 1] as $seat) {
            $deck = new Deck();
            $deck->setName(sprintf('Session test %d %s', $seat, uniqid()));
            $deck->setGame($game);

            $sections = [
                'legend' => [$cards[0]],
                'champion' => [$cards[1]],
                'battlefield' => [$cards[2], $cards[3], $cards[4]],
                'main' => [$cards[5], $cards[6], $cards[7], $cards[8]],
                'rune' => [$cards[9], $cards[10], $cards[11]],
            ];

            foreach ($sections as $section => $sectionCards) {
                foreach ($sectionCards as $card) {
                    $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity(1);
                    $deck->addDeckCard($line);
                    $entityManager->persist($line);
                }
            }

            $entityManager->persist($deck);
            $entityManager->flush();

            $this->deckIds[] = (int) $deck->getId();
        }

        return $client;
    }
}

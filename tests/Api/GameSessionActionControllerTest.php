<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le contrat d'état pour le front (`docs/getdesign.md` §12.12), éprouvé de bout en bout sur la
 * seule attente qui ait un producteur : la règle 117.
 *
 * Ce que ces tests gardent, et pourquoi chacun compte :
 *
 * - **`awaiting` nomme le siège et cite sa règle**, sinon l'écran ne sait ni quoi demander ni à
 *   qui, et n'a aucun moyen de montrer que sa demande est légitime ;
 * - **la liste des actions n'est plus servie du tout** (sous-tranche 5.5, 2026-08-20) : la clef
 *   `legalActions` a quitté la réponse, un test l'affirme par son ABSENCE sur les deux sièges, et
 *   le front **compose** l'identifiant qu'il envoie — c'est tout le contrat. L'énumération reste au
 *   moteur, où trois lecteurs en dépendent, et le journal la publie toujours (`alternatives`, onze
 *   décisions pour une main de quatre) ;
 * - **un `seq` périmé rend `409`**, ce qui tue le double-clic sans une ligne de JS ;
 * - **la projection masque** : la main d'en face n'en sort pas, et l'ordre d'un deck non plus.
 *   C'est la propriété la plus facile à casser sans que rien ne le dise.
 *
 * Le plateau est monté à la main par `Boardgame::newDuel()` puis garni de cartes du corpus : ce
 * qu'on éprouve est le contrat HTTP, et un vrai montage lierait ces tests à la présence d'un deck
 * jouable en base.
 */
final class GameSessionActionControllerTest extends WebTestCase
{
    private const HAND_SIZE = 4;

    /** 117.1 sur quatre cartes : un keep, quatre singletons, six paires. */
    private const LEGAL_MULLIGANS = 11;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * Un compte par siège, indexé par position.
     *
     * Deux comptes et non un, alors que `POST /api/sessions` refuse deux sièges humains : ce que
     * ces tests éprouvent est le contrat du moteur, qui doit refuser qu'un joueur décide à la
     * place de l'autre **avant** qu'une interface hotseat existe. Un compte unique sur les deux
     * sièges rendrait ce refus intestable.
     *
     * @var array<int, User>
     */
    private array $users = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();

            if ($this->userIds !== []) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id IN (:ids)')
                    ->setParameter('ids', $this->userIds)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userIds = [];
        $this->users = [];

        parent::tearDown();
    }

    /**
     * L'attente nomme son siège, sa règle, et **les bornes de la 117.1** — de quoi composer les
     * onze identifiants sans qu'aucun ne soit servi.
     *
     * <a id="bornes-et-pas-liste"></a>
     * La dernière assertion disait « le siège reçoit ses onze actions » et lisait `legalActions` ;
     * la sous-tranche 5.5 a retiré ce champ, donc elle a changé d'étage plutôt que de disparaître —
     * le compte de l'énumération est tenu par `RiftboundMulliganActionsTest`, qui interroge
     * l'énumérateur lui-même. Ce qui reste ici est ce que la réponse porte encore, et c'est ce dont
     * la modale se sert réellement depuis la tranche 2 : `min` / `max` (117.1, « up to two »), plus
     * la taille de la main. Le front en **compose** `declared:0,2` ; il ne l'a jamais cherché.
     */
    public function test_the_state_says_what_it_awaits_and_carries_the_bounds_of_rule_117(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        self::assertResponseIsSuccessful();
        $projection = $this->projectionOf($client);

        self::assertSame(AwaitingKind::Mulligan->value, $projection['awaiting']['kind']);
        self::assertSame('117', $projection['awaiting']['rule'], 'chaque attente cite sa règle');
        self::assertIsInt($projection['awaiting']['seat']);
        self::assertSame(0, $projection['awaiting']['min'], 'rule 117.1 : zéro est une réponse');
        self::assertSame(2, $projection['awaiting']['max'], 'rule 117.1 : « up to two »');
        self::assertCount(
            self::HAND_SIZE,
            $projection['seats'][$projection['viewerSeat']]['hand'],
            'les positions parmi lesquelles la modale compose son identifiant',
        );
    }

    /**
     * **Le contrat de la sous-tranche 5.5 : la clef `legalActions` est ABSENTE**, sur les deux
     * sièges d'une même réponse.
     *
     * <a id="absence"></a>
     * Ni `null` ni `[]` — l'absence *est* le contrat, et c'est le patron de l'assertion d'absence
     * de `severity` que `app:deck:position` tient déjà : un champ retiré ne se vérifie que par son
     * absence, et une valeur vide se lirait « rien n'est ouvert », ce qui est une réponse — fausse
     * ici, puisque le siège attendu a onze décisions devant lui.
     *
     * **Les deux sièges**, parce que le champ n'était pas servi de la même façon aux deux : celui
     * qu'on n'attend pas en recevait une liste vide, et c'est précisément la forme qu'un `[]`
     * résiduel imiterait sans qu'on le remarque.
     */
    public function test_the_projection_no_longer_serves_a_list_of_legal_actions(): void
    {
        [$client, $sessionId] = $this->game();

        foreach ([0, 1] as $seat) {
            $client->loginUser($this->users[$seat]);
            $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

            self::assertArrayNotHasKey(
                'legalActions',
                $this->projectionOf($client),
                sprintf('sous-tranche 5.5 : rien n’est énuméré pour le siège %d', $seat),
            );
        }
    }

    /**
     * Le masquage, éprouvé sur ce qui sortirait le plus discrètement : la main d'en face.
     *
     * Un `Boardgame` porte l'ordre des deux decks, donc la partie entière. Ce qui traverse la
     * projection doit être ce qu'un joueur assis à la table voit.
     */
    public function test_the_projection_never_shows_the_other_seats_hand(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $projection = $this->projectionOf($client);

        $mine = 0;
        foreach ($projection['seats'] as $seat) {
            if ($seat['index'] === 0) {
                self::assertIsArray($seat['hand'], 'a seat sees its own hand');
                $mine = count($seat['hand']);
                continue;
            }

            self::assertNull($seat['hand'], 'and never the one across the table');
            self::assertSame(self::HAND_SIZE, $seat['handCount'], 'though its size is public');
        }

        self::assertSame(self::HAND_SIZE, $mine);
    }

    /**
     * **729.2 — l'XP est de l'Information Publique**, donc servi aux DEUX sièges et **toujours
     * présent** : `0` est un fait (« ce joueur n'en a pas gagné ») et non une question qui ne se
     * pose pas. C'est la stance de `points`, à côté duquel il est servi, et l'inverse de `hand`,
     * qui vaut `null` pour le siège d'en face.
     *
     * **Aucun pixel ne le rend** : la remontée au design est nommée dans `.agent/plateau.md`.
     */
    public function test_the_projection_serves_the_xp_of_both_seats(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $projection = $this->projectionOf($client);

        foreach ($projection['seats'] as $seat) {
            self::assertArrayHasKey('xp', $seat, 'rule 729.2');
            self::assertSame(0, $seat['xp'], 'rule 730.1 : rien n’en a encore fait gagner');
        }
    }

    /** Rejouer une action légale écrit un snapshot de plus et fait avancer la file d'attente. */
    public function test_playing_a_legal_mulligan_advances_the_queue_and_writes_a_snapshot(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $before = $this->projectionOf($client);
        $seat = $before['awaiting']['seat'];

        $client->loginUser($this->users[$seat]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $before['seq'],
            'actionId' => 'declared:0,2',
        ]);

        self::assertResponseIsSuccessful();
        $after = $this->dataOf($client);

        self::assertSame($before['seq'] + 1, $after['seq'], 'une action est un état de plus');
        self::assertNotSame($seat, $after['awaiting']['seat'], 'le siège suivant décide');
        self::assertSame(AwaitingKind::Mulligan->value, $after['awaiting']['kind']);
    }

    /** Un `seq` périmé est un conflit, et la réponse dit où en est réellement la partie. */
    public function test_a_stale_sequence_is_refused_with_409(): void
    {
        [$client, $sessionId] = $this->game();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 99,
            'actionId' => 'declared:none',
        ]);

        self::assertResponseStatusCodeSame(409);
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame('STALE_SEQUENCE', $body['error']['code']);
        self::assertSame(0, $body['error']['latestSequence']);
    }

    /** Un identifiant qui ne figure pas dans la liste est refusé, avec le numéro de règle. */
    public function test_an_action_that_was_never_offered_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[$this->awaitedSeat($client, $sessionId)]);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:0,1,2',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        // **`code` est le refus nommé, pas un `ILLEGAL_ACTION` générique.** Un `422` ne peut venir
        // que du moteur sur cette route, donc la seule chose utile que le code puisse porter est
        // laquelle des règles a refusé — et c'est ce à quoi un test s'accroche désormais, jamais à
        // la phrase, qui cite l'action et bouge avec elle (`RefusalCode`).
        self::assertSame(RefusalCode::ActionNotOffered->value, $body['error']['code']);
        self::assertSame('117.1', $body['error']['rule']);
    }

    /**
     * **Et ce refus laisse une trace.** C'était le trou : une action illégale rendait un `422` et
     * rien d'autre, si bien que le journal ne racontait que ce qui avait réussi. Un siège qui butte
     * trois fois sur la même règle est un défaut d'interface, et il faut pouvoir le lire.
     *
     * La ligne n'a **pas** de snapshot — aucun état n'a été écrit — ce qui est la seule différence
     * de forme entre une tentative et une décision.
     */
    public function test_a_refused_action_is_journalled_with_its_reason(): void
    {
        [$client, $sessionId] = $this->game();
        $seat = $this->awaitedSeat($client, $sessionId);
        $client->loginUser($this->users[$seat]);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:0,1,2',
        ]);
        self::assertResponseStatusCodeSame(422);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true)['data'];

        self::assertCount(1, $entries, 'la tentative est une ligne');
        self::assertSame('refused', $entries[0]['outcome']);
        self::assertSame('117.1', $entries[0]['rule'], 'la règle qui a refusé');
        self::assertSame('declared:0,1,2', $entries[0]['actionId'], 'ce qui a été tenté');
        self::assertSame(RefusalCode::ActionNotOffered->value, $entries[0]['refusedCode'], 'le refus nommé');
        // La phrase reste consignée à côté du code, et le journal la rend : elle dit *ce qui*,
        // dans cette tentative-là, ne convenait pas. Aucun test ne s'y accroche.
        self::assertNotNull($entries[0]['refusedReason']);
        self::assertCount(self::LEGAL_MULLIGANS, $entries[0]['alternatives'], 'et ce qui était ouvert');
        self::assertSame(0, $entries[0]['sequence'], 'classée sur l’état depuis lequel elle a été tentée');
        self::assertSame(0, $this->latestSequence($client, $sessionId), 'et rien n’a été écrit');
    }

    /**
     * Un joueur qui répond à la place de l'autre est refusé **et** consigné.
     *
     * Le journal porte alors les alternatives vides : ce qui était ouvert lui était ouvert à lui,
     * et rien ne l'était.
     */
    public function test_answering_for_the_other_seat_is_journalled_too(): void
    {
        [$client, $sessionId] = $this->game();
        $awaited = $this->awaitedSeat($client, $sessionId);

        $client->loginUser($this->users[1 - $awaited]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:none',
        ]);
        self::assertResponseStatusCodeSame(422);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        $entries = json_decode((string) $client->getResponse()->getContent(), true)['data'];

        self::assertCount(1, $entries);
        self::assertSame('refused', $entries[0]['outcome']);
        self::assertSame(1 - $awaited, $entries[0]['seat'], 'le siège qui a tenté, pas celui qu’on attendait');
        self::assertSame([], $entries[0]['alternatives'], 'rien ne lui était ouvert');
    }

    /**
     * Un anonyme ne peut **ni** lire une partie **ni** la jouer (Raulnet, 2026-08-16).
     *
     * Ce test disait « il peut lire — ce projet publie ses mesures — et ne peut pas jouer », et il
     * est retourné plutôt que supprimé : tout le bloc « session » est passé derrière
     * l'authentification, et les deux moitiés de son énoncé rendent maintenant le **même** code.
     *
     * Le garder à deux appels n'est pas une redondance : ils refusent au même endroit et pour la
     * même raison, ce qui est exactement ce que le revirement a fait — la frontière entre lire et
     * écrire n'est plus dans l'authentification, elle est dans le **siège** (voir
     * `test_a_player_cannot_answer_for_the_other_seat`).
     */
    public function test_an_anonymous_visitor_may_neither_read_nor_play(): void
    {
        [$client, $sessionId] = $this->game(login: false);

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseStatusCodeSame(401);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:none',
        ]);
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Les deux sièges ont décidé : la 118 est franchie, et plus rien n'est attendu.
     *
     * C'est la jonction des deux machines — la file de la 117 se vide, la garde du workflow
     * l'accepte, et `lifecycle` passe à `in_progress` sans qu'aucun appelant ne pose de statut.
     *
     * **« Plus rien n'est ouvert » se lisait sur `legalActions: []`** ; la sous-tranche 5.5 a
     * retiré la clef, donc l'assertion se reformule sur ce que la réponse porte encore et qui dit
     * la même chose, carte par carte : **aucune** carte de la main ne porte `unplayable: null`,
     * c'est-à-dire qu'aucune n'est offerte. C'est le même verdict que la liste vide portait, dit
     * par le champ qui reste — et il le dit une carte à la fois, donc plus précisément.
     *
     * Le motif exact n'est **pas** asserté ici, et c'est délibéré : le montage tient des
     * identifiants inventés (`dealFourEach()`), donc l'offre les écarte pour ce qu'elles sont avant
     * même de regarder le moment. Ce que ce test garde est l'équivalence « rien n'est ouvert ⇔
     * rien n'est offert » ; les motifs de moment ont leur test à eux
     * (`GameSessionUnplayableHandTest`).
     */
    public function test_the_last_mulligan_begins_the_game(): void
    {
        [$client, $sessionId] = $this->game();

        foreach ([0, 1] as $step) {
            $client->loginUser($this->users[$this->awaitedSeat($client, $sessionId)]);
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
                'seq' => $step,
                'actionId' => 'declared:none',
            ]);
            self::assertResponseIsSuccessful();
        }

        $final = $this->dataOf($client);
        self::assertSame(AwaitingKind::None->value, $final['awaiting']['kind']);
        self::assertSame(SessionStatus::InProgress->value, $final['lifecycle'], 'rule 118');

        $hand = $final['seats'][$final['viewerSeat']]['hand'];
        self::assertCount(self::HAND_SIZE, $hand, 'le montage tient bien une main à annoter');
        self::assertSame(
            [],
            array_values(array_filter($hand, static fn (array $card): bool => $card['unplayable'] === null)),
            'aucune carte n’est offerte : c’est ce que `legalActions: []` disait avant 5.5',
        );
    }

    /**
     * Tenir un siège n'est pas tenir **celui** qu'on attend.
     *
     * 117 fait décider chaque joueur pour lui-même, et rien d'autre ne l'empêche : un client n'a
     * jamais eu besoin qu'on lui serve un identifiant pour le poster — c'était déjà vrai quand la
     * projection en listait, et la sous-tranche 5.5 n'a fait que retirer la liste. Le refus doit
     * donc vivre dans le moteur, pas dans la vue.
     */
    public function test_a_player_cannot_answer_for_the_other_seat(): void
    {
        [$client, $sessionId] = $this->game();
        $awaited = $this->awaitedSeat($client, $sessionId);

        $client->loginUser($this->users[1 - $awaited]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:none',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        // Le même statut et la même route que le refus précédent, et pourtant deux refus
        // différents : c'est exactement ce que le code sert à distinguer, et ce qu'un
        // `ILLEGAL_ACTION` partagé par les deux ne pouvait pas dire.
        self::assertSame(RefusalCode::NotYourSeat->value, $body['error']['code']);
        self::assertSame('117', $body['error']['rule']);
    }

    private function awaitedSeat(KernelBrowser $client, int $sessionId): int
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $seat = $this->projectionOf($client)['awaiting']['seat'];
        self::assertIsInt($seat);

        return $seat;
    }

    /**
     * Le journal — et **la distinction qui lui donne sa raison d'être**.
     *
     * `game_session_seats.behaviour` dit ce qu'on a *demandé* au siège CPU (`deck_plan`) ;
     * `decidedBy` dit ce qui a *répondu*. Quand le deck ne déclare aucun plan utilisable,
     * `deck_plan` se replie — et c'est la seule colonne où ce repli devient visible après coup.
     * Deux valeurs identiques ici voudraient dire que le journal recopie le siège au lieu de
     * l'observer.
     */
    public function test_the_journal_records_who_decided_and_by_what(): void
    {
        [$client, $sessionId] = $this->game();
        $seat = $this->awaitedSeat($client, $sessionId);

        $client->loginUser($this->users[$seat]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->latestSequence($client, $sessionId),
            'actionId' => 'declared:0,2',
        ]);
        self::assertResponseIsSuccessful();

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true)['data'];

        $mine = array_values(array_filter($entries, static fn (array $e): bool => $e['seat'] === $seat));
        self::assertCount(1, $mine, 'une décision, une ligne');
        self::assertSame('human', $mine[0]['controller']);
        self::assertSame('declared:0,2', $mine[0]['actionId']);
        self::assertNull($mine[0]['decidedBy'], 'personne n’a répondu à la place du joueur');
        self::assertSame('117', $mine[0]['rule']);
        self::assertCount(2, $mine[0]['detail']['setAside'], '117.1');
        self::assertCount(2, $mine[0]['detail']['drawn'], '117.2 repioche autant');
        self::assertCount(self::LEGAL_MULLIGANS, $mine[0]['alternatives'], 'et ce qu’il aurait pu faire');

        // **Un humain ne suit aucun plan dérivé**, et le journal ne lui en prête pas un : le plan
        // est ce qui a répondu POUR un siège, or `decidedBy` est nul ci-dessus précisément parce
        // que personne n'a répondu. Citer un playbook ici ferait dire à la mesure qu'un plan a
        // décidé là où un joueur a cliqué (task-15).
        self::assertArrayNotHasKey('plan', $mine[0]['detail'], 'le joueur a décidé lui-même');
    }

    /** Une partie sans décision rend un journal vide, pas une erreur. */
    public function test_a_game_where_nobody_decided_has_an_empty_journal(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));

        self::assertResponseIsSuccessful();
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame([], $body['data']);
        self::assertSame(0, $body['meta']['count']);
    }

    private function latestSequence(KernelBrowser $client, int $sessionId): int
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        return $this->projectionOf($client)['seq'];
    }

    /**
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(bool $login = true): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ([0, 1] as $position) {
            $suffix = random_int(1, 999999999);
            $user = (new User())
                ->setEmail(sprintf('seat-%d@example.test', $suffix))
                ->setUsername(sprintf('seat-%d', $suffix))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $this->users[$position] = $user;
        }
        $entityManager->flush();
        foreach ($this->users as $user) {
            $this->userIds[] = (int) $user->getId();
        }

        $board = Boardgame::newDuel('m-http', 'Seat zero', 'Seat one', rngSeed: 4242);
        $this->dealFourEach($board);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Human)
                    ->setUser($this->users[$position]),
            );
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot(
            (new GameSnapshot())
                ->setSequence(0)
                ->setState($state)
                ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
                ->setTurnNumber($board->turnNumber())
                ->setPhase($board->currentPhase()->value),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();

        if ($login) {
            $client->loginUser($this->users[0]);
        }

        return [$client, (int) $session->getId()];
    }

    /**
     * Quatre cartes en main et quelques-unes au deck, sans passer par un vrai montage.
     *
     * Les identifiants sont inventés : `RiftboundHandView` décrit une carte inconnue du corpus par
     * son seul identifiant plutôt que de refuser, ce qui est exactement le comportement qu'un test
     * du contrat HTTP doit pouvoir exercer sans dépendre de l'import du corpus.
     */
    private function dealFourEach(Boardgame $board): void
    {
        foreach ([0, 1] as $seat) {
            $player = $board->player($seat);
            for ($i = 0; $i < self::HAND_SIZE; $i++) {
                $player->hand->add(new CardInstance(
                    sprintf('p%d:test-%d:0', $seat, $i),
                    sprintf('test-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::Hand,
                ));
            }
            for ($i = 0; $i < 10; $i++) {
                $player->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
            }
        }
    }

    /** @return array<string, mixed> */
    private function projectionOf(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($body['data']['projection'], 'a Riftbound session always projects');

        return $body['data']['projection'];
    }

    /** @return array<string, mixed> */
    private function dataOf(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        return $body['data'];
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

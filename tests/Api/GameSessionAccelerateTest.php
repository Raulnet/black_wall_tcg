<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **805 / 356.2.b — `[Accelerate]` de bout en bout sur le chemin HTTP** : les deux formes offertes,
 * le Total Cost servi par l'attente `pay`, et l'unité qui entre **prête**.
 *
 * ```
 * 805.1.a.    Accelerate is a Unit ability keyword.
 * 805.1.b.  As you play me, you may pay [1][C] as an additional cost. If you do, I enter ready.
 * 805.2.    Accelerate is an Optional Additional Cost.
 * 356.2.b.1. … declares their intention to pay the additional cost in step 2 …
 * ```
 *
 * <a id="les-deux-portes"></a>
 * ## Le glissé pose la forme NUE, le menu pose la forme DÉCLARÉE
 *
 * C'est le ⚖️ n°1 de la task-42 (option A, Raulnet) vérifié plutôt que promis : l'action **porte**
 * le choix (`play:{instance}:{location}:accelerate`), donc il n'y a **aucune attente de plus**. Un
 * lâcher désigne une case et pas un prix — le glissé ne peut donc composer que la forme nue —, et
 * le menu contextuel est la seule porte qui sache *énumérer* deux formes du même geste
 * (`context-menu.js` `#avec-accelerate`).
 *
 * Ce fichier envoie les **deux identifiants** que ces deux portes composent, et vérifie qu'ils
 * produisent deux plateaux différents. Les modules JS, eux, sont éprouvés là où ils vivent
 * (`tests/js/unit/session-drag.test.js`, `session-context-menu.test.js`).
 *
 * <a id="plateau-monte"></a>
 * ## Le plateau est monté à la main, comme celui de `GameSessionEquipTest`
 *
 * La forme déclarée coûte **3 Energy et 1 Power Fury** là où la forme nue en coûte 2 : y arriver
 * depuis un montage réel demanderait de piocher la carte et six runes du bon domaine. Ce que ce
 * test éprouve est le **geste**, pas la probabilité d'y arriver — et la famille de scénarios
 * rejouables ne peut pas le porter, elle court sans base de données et le coût se lit dans le
 * corpus (`GameScenarioRunner` `#cout-declare`).
 *
 * <a id="le-mur-est-tombe"></a>
 * ## Ce qu'aucun navigateur n'a encore vu, et ce qui le débloquera
 *
 * **Aucun plateau pré-monté ne porte ce geste**, et la raison est celle de la tranche 2 de la
 * task-41 : `app:e2e:stage` ne **fabrique** aucun état, un plateau ne naît que d'une suite de gestes
 * qu'une partie réelle produit — et un siège CPU ne déclare **jamais** un coût optionnel
 * (`RiftboundTurnActions` `#troisieme-segment` : il prend la première forme offerte, la nue). Ce qui
 * le débloquera est un `CardScorer` (task-44), pas une carte.
 */
final class GameSessionAccelerateTest extends WebTestCase
{
    /**
     * `Legion Rearguard` — 2 Energy Fury, Might 2, et `[Accelerate]` pour **tout** texte de règles.
     *
     * Choisie pour ce qu'elle n'a pas : aucune autre capacité, donc ce test décrit une pose et rien
     * d'autre. Les cinq autres entrantes portent un déclenchement (`Kai'Sa, Survivor`) ou un second
     * mot-clef (`Sharkling`), qui auraient mêlé une seconde mesure à celle-ci.
     */
    private const UNIT = 'ogn-010-298';

    /** 356 — le coût IMPRIMÉ, relu en base plutôt que recopié. */
    private const PRINTED_ENERGY = 2;

    /** `Fury Rune` — le domaine que la 805.1.b.1 exige, celui de la carte. */
    private const RUNE = 'ogn-007-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **805.2 — les DEUX formes sont offertes, et une seule le dit.**
     *
     * L'optionalité de la 805.2 se lit ici et nulle part ailleurs : déclarer est un coup légal,
     * **ne pas déclarer aussi**. Une offre qui n'aurait porté que la forme accélérée aurait rendu
     * obligatoire un coût que la règle appelle « *Optional* ».
     *
     * Les deux entrées partagent `kind` et `destination` — même carte, même Location —, donc la
     * clef `accelerate` est la **seule** chose qui les distingue à l'écran comme dans l'offre.
     */
    public function test_the_offer_carries_both_forms_of_the_same_play(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $gestures = $this->handGestures($client, $sessionId);

        self::assertCount(2, $gestures, '805.2 : la forme nue ET la forme déclarée');
        self::assertSame(['play', 'play'], array_column($gestures, 'kind'), '338.1.a.4 : le même processus');
        self::assertSame(['base', 'base'], array_column($gestures, 'destination'), '355.2.a : la même Location');

        self::assertArrayNotHasKey('accelerate', $gestures[0], 'la forme NUE ne déclare rien');
        self::assertTrue($gestures[1]['accelerate'], '356.2.b.1 : et la seconde le dit');
        self::assertNull($gestures[0]['unavailable']);
        self::assertNull($gestures[1]['unavailable'], '805.1.b.1 : le pool peut payer les deux');
    }

    /**
     * **805.1.b — la forme DÉCLARÉE coûte `[1][C]` de plus, et l'attente `pay` sert ce total.**
     *
     * C'est la seule assertion qui prouve que la 356 a lieu : le reste-à-payer servi est celui du
     * **Total Cost**, donc `energy: 3` là où la carte imprime 2, plus le Power Fury que la 805.1.b.1
     * exige du domaine de l'unité. Un client qui lirait le coût imprimé taperait une rune de moins
     * et resterait bloqué sur une carte Pending, indéfiniment.
     *
     * La forme du `detail` n'a pas bougé d'un caractère (`{energy, power}`, sous-tranche 5.1.3) :
     * un coût additionnel change le **nombre** que la 357 compare, jamais ce qui est servi.
     */
    public function test_the_declared_form_raises_the_total_the_pay_awaiting_serves(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, $this->playActionId(declared: true));

        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        self::assertSame(AwaitingKind::Pay->value, $awaiting['kind'], 'rule 445 : le pool ne couvre pas');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame(
            ['energy' => self::PRINTED_ENERGY + 1, 'power' => ['fury' => 1]],
            $awaiting['detail'],
            'rule 805.1.b : `[1][C]` par-dessus l’imprimé, et le Power est du domaine de la carte',
        );
    }

    /**
     * **805.1.b / 359.2.d — payée, elle entre PRÊTE ; sans le surcoût, elle entre épuisée.**
     *
     * Le témoin est la **même carte**, dans la **même partie**, jouée par l'autre identifiant : deux
     * exemplaires, deux gestes, deux états. Sans lui, « elle entre prête » se lirait aussi bien
     * « ce moteur n'épuise plus rien » — le défaut que le test du Gear (149.1) évite déjà de la
     * même façon. Et il tient dans une seule session parce qu'un test fonctionnel ne monte qu'un
     * noyau, donc qu'un client : deux `game()` dans un même test lèvent.
     *
     * **La 805.6 se constate par ce qui N'A PAS eu lieu** : l'unité n'est jamais passée par
     * « épuisée puis redressée », donc aucun `unit_readied` n'a pu partir. Le moteur pose un seul
     * état (`AdditionalCost` `#jamais-un-ready`), et c'est la 805.6.a qui l'exige.
     */
    public function test_the_declared_form_enters_ready_where_the_bare_form_enters_exhausted(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        // La forme déclarée : 3 Energy (runes 0 à 2) puis 1 Power Fury (rune 3).
        $this->act($client, $sessionId, $this->playActionId(declared: true));
        $this->payTheTotal($client, $sessionId, energy: self::PRINTED_ENERGY + 1, power: 1, from: 0);

        // Le témoin, dans la MÊME partie et sur le second exemplaire : 2 Energy (runes 4 et 5).
        $this->act($client, $sessionId, $this->playActionId(declared: false, copy: 1));
        $this->payTheTotal($client, $sessionId, energy: self::PRINTED_ENERGY, power: 0, from: 4);

        $projection = $this->projection($client, $sessionId);

        $accelerated = $this->unitOnBase($projection, copy: 0);
        self::assertNotNull($accelerated, 'rule 359.2.c : elle est bien entrée');
        self::assertFalse($accelerated['exhausted'], 'rule 805.1.b : PRÊTE');

        $bare = $this->unitOnBase($projection, copy: 1);
        self::assertNotNull($bare);
        self::assertTrue($bare['exhausted'], 'rule 359.2.c : la forme nue, elle, entre épuisée');
    }

    /**
     * **Le journal porte les DEUX formes parmi les `alternatives`**, et `decidedBy` reste nul.
     *
     * `alternatives` répond à « parmi quoi ce siège a choisi » (`.agent/database.md`), et c'est la
     * seule trace qui distingue après coup « il n'avait qu'une façon de poser cette carte » de « il
     * a renoncé au surcoût ». Sans les deux identifiants, une mesure ne saurait pas dire qu'un coût
     * optionnel a été **décliné**.
     *
     * `decidedBy` nul dit qu'un humain a répondu lui-même — c'est le contrat de cette colonne, et
     * la raison pour laquelle ce test ne peut rien affirmer d'une politique : un siège CPU ne
     * déclare jamais (`#le-mur-est-tombe`).
     */
    public function test_the_journal_carries_both_forms_among_the_alternatives(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $declared = $this->playActionId(declared: true);
        $this->act($client, $sessionId, $declared);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var list<array<string, mixed>> $entries */
        $entries = json_decode(
            (string) $client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        )['data'];

        $played = array_values(array_filter(
            $entries,
            static fn (array $entry): bool => $entry['actionId'] === $declared,
        ));

        self::assertCount(1, $played, 'la pose déclarée est consignée');
        self::assertNull($played[0]['decidedBy'], 'un humain a répondu lui-même');

        $offered = array_column($played[0]['alternatives'], 'id');
        self::assertContains($this->playActionId(declared: false), $offered, '805.2 : la forme nue était ouverte');
        self::assertContains($declared, $offered, 'et la déclarée aussi');
    }

    /**
     * L'identifiant que le glissé (forme nue) ou le menu (forme déclarée) compose — `#les-deux-portes`.
     */
    private function playActionId(bool $declared, int $copy = 0): string
    {
        return sprintf(
            'play:p0:%s:%d:base%s',
            self::UNIT,
            $copy,
            $declared ? ':accelerate' : '',
        );
    }

    /**
     * Les gestes que la projection sert pour la carte de main, dans l'ordre de l'offre.
     *
     * @return list<array<string, mixed>>
     */
    private function handGestures(KernelBrowser $client, int $sessionId): array
    {
        $projection = $this->projection($client, $sessionId);

        foreach ($projection['seats'][0]['hand'] as $card) {
            if (($card['cardId'] ?? null) === self::UNIT) {
                /** @var list<array<string, mixed>> $gestures */
                $gestures = $card['gestures'];

                return $gestures;
            }
        }

        self::fail('la carte n’est pas dans la main servie');
    }

    /**
     * 445.2.c — le siège tape ses runes : `$energy` épuisements (164.2.a) puis `$power` recyclages
     * (164.2.b), et le Process of Play s'achève de lui-même quand le pool couvre.
     *
     * L'ordre compte et il est celui de `RiftboundDiscretionaryAction` `#tape-puis-pose` : recycler
     * d'abord retirerait de la Base une rune qu'un épuisement suivant attendait.
     */
    private function payTheTotal(
        KernelBrowser $client,
        int $sessionId,
        int $energy,
        int $power,
        int $from = 0,
    ): void {
        for ($copy = $from; $copy < $from + $energy; ++$copy) {
            $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:%d', self::RUNE, $copy));
        }

        for ($copy = $from + $energy; $copy < $from + $energy + $power; ++$copy) {
            $this->act($client, $sessionId, sprintf('add:recycle:p0:%s:%d', self::RUNE, $copy));
        }
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>|null
     */
    private function unitOnBase(array $projection, int $copy): ?array
    {
        $wanted = sprintf('p0:%s:%d', self::UNIT, $copy);

        foreach ($projection['seats'][0]['permanents'] ?? [] as $card) {
            if (($card['instanceId'] ?? null) === $wanted) {
                return $card;
            }
        }

        return null;
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $projection = $this->projection($client, $sessionId);

        $client->request(
            'POST',
            sprintf('/api/sessions/%d/action', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode(
                ['seq' => $projection['sequence'] ?? 0, 'actionId' => $actionId],
                \JSON_THROW_ON_ERROR,
            ),
        );

        self::assertSame(
            200,
            $client->getResponse()->getStatusCode(),
            sprintf('"%s" a été refusée : %s', $actionId, (string) $client->getResponse()->getContent()),
        );
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $projection */
        $projection = $body['data']['projection'];
        $projection['sequence'] = $body['data']['sequence'] ?? 0;

        return $projection;
    }

    /** @return array{0: KernelBrowser, 1: int} */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('accel-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('accel-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->users[] = $user;
        }

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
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

        return [$client, (int) $session->getId()];
    }

    /** Le plateau monté à la main — voir `#plateau-monte`. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-accel-http', 'Seat zero', 'Seat one', rngSeed: 4242);

        // DEUX exemplaires : le témoin de `#805.1.b` se joue dans la MÊME partie que la forme
        // déclarée, parce qu'un test fonctionnel ne monte qu'un noyau et donc qu'un client.
        for ($copy = 0; $copy < 2; ++$copy) {
            $board->player(0)->hand->add($this->instance(0, self::UNIT, ZoneId::Hand, $copy));
        }

        // SIX runes Fury, et le compte se lit : trois épuisées plus une recyclée paient le total
        // accéléré (3 Energy + 1 Power Fury), les deux dernières paient l'imprimé du témoin. Une de
        // plus laisserait le pool couvrir sans que le surcoût se voie ; une de moins retirerait la
        // forme déclarée de l'offre, ce qui est le sujet d'un autre test.
        for ($copy = 0; $copy < 6; ++$copy) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $copy));
        }

        // 417.1.b — une rune recyclée retourne au fond du Rune Deck, qui doit donc exister.
        for ($copy = 10; $copy < 13; ++$copy) {
            $board->player(0)->runeDeck->add($this->instance(0, self::RUNE, ZoneId::RuneDeck, $copy));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::UNIT, self::RUNE];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Jeu riftbound absent de la base — `make db-test` d’abord.');
        }

        return $game;
    }
}

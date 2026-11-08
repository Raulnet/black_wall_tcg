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
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OfferOrderPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **383.3.d — deux capacités d'un même siège partent ensemble, et le joueur dit dans quel ORDRE**,
 * de bout en bout sur le chemin HTTP.
 *
 * <a id="la-paire-est-du-corpus"></a>
 * ## Les deux cartes sont du corpus, et ce ne sont PAS celles que le cadrage nommait
 *
 * Le dossier de la task-40 désignait `Kai'Sa, Survivor` (« *When I conquer, draw 1* ») et
 * `Minefield` (« *When you conquer here, [Burn 2]* »), en prévoyant que la seconde ne compile
 * peut-être pas. **Aucune des deux ne compile**, et pour des motifs qu'il n'annonçait ni l'un ni
 * l'autre — mesuré carte par carte le 2026-08-26 :
 *
 * | Carte | Ce qui la refuse | Ce que le cadrage prévoyait |
 * |---|---|---|
 * | `Kai'Sa, Survivor` (ogn-039-298) | `unsupported_keyword` — son `[Accelerate]` | « *draw, mais `[Accelerate]` la retient ailleurs ?* » — la question était la bonne, la réponse est oui |
 * | `Minefield` (sfd-212-221) | `unsupported_effect: place_in_zone` | « *si `Minefield` (`burn`, sans handler) ne compile pas* » — l'effet n'est même pas celui-là |
 *
 * La paire retenue est donc **deux exemplaires de `Glorious Executioner`**, et elle est meilleure
 * que celle du cadrage pour une raison de forme : les deux portent le **même** sujet
 * `any/any` + `role: controller` (« *When you win a combat, draw 1* »), donc elles partent toutes
 * les deux sur le même fait **sans qu'aucune localité ni aucun `instanceId` n'entre en jeu**. Ce
 * que le test mesure est l'ORDRE et rien d'autre.
 *
 * <a id="deux-entrees-sur-une-carte"></a>
 * **C'est aussi ce qui justifie que l'offre porte des RANGS et non des `instanceId`**
 * (`RiftboundOrderTriggersActions` `#forme`) : les deux entrées à ordonner sont ici deux
 * exemplaires distincts, mais la 808.2.a décrit le cas où ce serait **la même carte** portant deux
 * Deathknell. Un identifiant d'instance ne les distinguerait pas.
 *
 * <a id="non-executable"></a>
 * Ce fichier ne tourne **pas** sur l'hôte : il lui faut Postgres et le corpus en base
 * (`make db-test`). Voir le `CLAUDE.md` racine.
 */
final class GameSessionOrderTriggersTest extends WebTestCase
{
    /** `Glorious Executioner` — « When you win a combat, draw 1 » (468.3), sujet `any/any`. */
    private const EXECUTIONER = 'sfd-185-221';

    /** Le second tirage de la même carte — deux exemplaires, deux capacités, un seul siège. */
    private const EXECUTIONER_ALT = 'sfd-242-221';

    /**
     * `Recruit (DE)` — unité 1 Might **sans aucune capacité**, de quoi peupler un Battlefield.
     *
     * <a id="une-unite-muette-et-c-est-voulu"></a>
     * Le premier montage employait `Watchful Sentry`, et il a **fait rougir le test en disant la
     * vérité** : son `[Deathknell]` (808.1.c) part quand elle meurt au Combat, donc le lot du siège
     * 0 comptait **trois** capacités au lieu de deux. C'est ce que le correctif de
     * `RiftboundAdvanceSession` `#un-combat-ne-drainait-rien` vient de rendre possible, et c'est
     * une bonne nouvelle — mais ce test-ci mesure l'ORDRE, donc son plateau doit porter exactement
     * ce qu'il annonce. Une unité muette est ce qui l'y ramène.
     */
    private const SENTRY = 'ogn-271-298';

    private const SMALL_SPELL = 'ogn-083-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * **Un siège CPU ordonne, et les DEUX capacités gagnent la Chain dans le même pas.**
     *
     * <a id="l-aveu-ne-deplace-rien"></a>
     * Le pas est une **décision** et pas une tâche imposée : la 383.3.d dit « *the player …
     * selects* », donc il porte son `decided_by` et ses `alternatives`. Et l'aveu retenu est
     * `offer_order`, qui prend le premier ordre offert — c'est-à-dire **exactement** ce que le
     * moteur faisait seul avant cette tranche (`OfferOrderPolicy` `#rien-n-a-change-pour-une-machine`).
     */
    public function test_a_cpu_seat_orders_its_two_triggers_and_both_reach_the_chain(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), humanSeats: []);

        $step = $this->advanceUntil($client, $sessionId, AwaitingKind::OrderTriggers->value);

        self::assertNotNull($step, 'règle 383.3.d — le pas d’ordonnancement a bien eu lieu');
        self::assertSame(0, $step['seat'], 'le contrôleur des deux capacités');
        self::assertSame(OfferOrderPolicy::NAME, $step['decidedBy'], 'l’aveu, nommé');
        // 382 — l'attente garde le numéro de la SECTION des Triggered Abilities, et c'est exact :
        // la 383.3.d en est la sous-règle qui confie l'ordre au joueur (`AwaitingKind`
        // `#382-ou-383-3-d`). Le refus, lui, cite la 383.3.d — voir le test du bas.
        self::assertSame('382', $step['rule']);
        self::assertStringStartsWith('order:', (string) $step['actionId']);

        /** @var list<array<string, mixed>> $triggered */
        $triggered = $step['detail']['triggered'];
        self::assertCount(2, $triggered, 'les DEUX capacités sont placées dans le même pas');
        self::assertSame(
            [self::EXECUTIONER, self::EXECUTIONER_ALT],
            array_column($triggered, 'cardId'),
            'l’ordre de l’offre : celui que le moteur prenait seul',
        );
    }

    /**
     * **Le journal porte les autres ordres**, ce qui est ce qui rend l'aveu mesurable.
     *
     * C'est le bénéfice que la task-12 avait donné à `pass_always` : « il n'avait pas le choix » et
     * « il a pris le premier » se distinguent après coup. Ici les deux ordres d'un lot de deux sont
     * consignés, donc une mesure peut compter combien de fois le défaut a été **retenu** plutôt que
     * **imposé**.
     */
    public function test_the_other_order_is_recorded_as_an_alternative(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), humanSeats: []);

        $step = $this->advanceUntil($client, $sessionId, AwaitingKind::OrderTriggers->value);
        self::assertNotNull($step);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        /** @var array{data: list<array<string, mixed>>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        $ordered = array_values(array_filter(
            $payload['data'],
            static fn (array $row): bool => $row['kind'] === AwaitingKind::OrderTriggers->value,
        ));

        self::assertCount(1, $ordered, 'une seule question d’ordre dans cette partie');
        /** @var list<array<string, mixed>> $alternatives */
        $alternatives = $ordered[0]['alternatives'];
        self::assertSame(
            ['order:0,1', 'order:1,0'],
            array_column($alternatives, 'id'),
            'les DEUX ordres d’un lot de deux, l’identité en tête',
        );
    }

    /**
     * **Un siège HUMAIN reçoit la question, et son `detail` décrit ce qu'il ordonne.**
     *
     * Trois choses, et chacune est une façon de se tromper :
     *
     * - la **source** est décrite par le serveur, dans la forme de la 7a — un navigateur n'a pas le
     *   corpus, donc sans elle le menu afficherait deux identifiants d'instance ;
     * - le **rang** est servi et non compté par l'écran, comme l'`index` d'un Battlefield ;
     * - **aucune entrée ne porte d'`id`** : le navigateur compose `order:{rangs}` comme il compose
     *   `declared:0,2` (`RiftboundSessionProjection` `#detail-d-ordre`).
     */
    public function test_a_human_seat_is_asked_and_the_detail_describes_what_it_orders(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), humanSeats: [0]);

        $awaiting = $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::OrderTriggers->value);

        self::assertSame(0, $awaiting['seat']);
        self::assertSame('382', $awaiting['rule'], '`AwaitingKind` `#382-ou-383-3-d`');

        /** @var list<array<string, mixed>> $triggers */
        $triggers = $awaiting['detail']['triggers'];
        self::assertCount(2, $triggers);
        self::assertSame([0, 1], array_column($triggers, 'rank'), 'les rangs sont SERVIS');

        foreach ($triggers as $trigger) {
            self::assertSame('combat_won', $trigger['event']);
            self::assertSame('rules_text', $trigger['section'], '136 — laquelle des deux listes');
            self::assertArrayNotHasKey('id', $trigger, 'le navigateur compose (`#detail-d-ordre`)');
            self::assertSame(
                ['instanceId', 'cardId', 'name', 'location'],
                array_keys($trigger['source']),
                'la forme de la 7a, et pas une cinquième',
            );
            self::assertNotNull($trigger['source']['name'], 'décrite par le serveur');
        }
    }

    /**
     * **Le siège d'en face voit la question et son détail**, à l'inverse de celui de la 423.1.a.
     *
     * Ce n'est pas une main (108.7) : la 383.3 met ces capacités sur la Chain, où la 328 les rend
     * publiques, donc l'adversaire les verra de toute façon au pas suivant. Cacher ce que le siège
     * ordonne n'aurait rien protégé et aurait fait de ce `detail` une seconde forme à tenir.
     */
    public function test_the_detail_is_served_to_both_seats(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), humanSeats: [1]);

        $awaiting = $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::OrderTriggers->value);

        self::assertSame(0, $awaiting['seat'], 'c’est le siège 0 qui ordonne');
        self::assertArrayHasKey('detail', $awaiting, '328 — ce qui a déclenché est public');
        self::assertCount(2, $awaiting['detail']['triggers']);
    }

    /**
     * **Le chemin HUMAIN répond, et le second ordre place les deux capacités à l'envers.**
     *
     * C'est la preuve que l'offre n'est pas décorative : `order:1,0` produit une Chain dont la pile
     * est l'inverse de celle qu'`order:0,1` aurait produite — et la 340.1 résolvant du plus récent,
     * c'est bien l'ordre de RÉSOLUTION que le joueur vient de choisir (`OfferOrderPolicy`
     * `#pire-cas` dit pourquoi ce n'est pas intuitif).
     */
    public function test_a_human_seat_can_choose_the_other_order(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), humanSeats: [0]);

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::OrderTriggers->value);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'order:1,0',
        ]);

        self::assertResponseIsSuccessful();

        $chain = $this->projection($client, $sessionId)['chain']['items'];
        self::assertCount(2, $chain, 'les deux capacités sont sur la Chain');
        self::assertSame(
            [self::EXECUTIONER_ALT, self::EXECUTIONER],
            array_map(static fn (array $item): string => (string) $item['source']['cardId'], $chain),
            '383.3.d — l’ordre que le joueur a donné, et non celui de l’offre',
        );
    }

    /**
     * **Un ordre que l'offre ne porte pas est refusé en `422`**, comme partout ailleurs.
     *
     * `order:0,0` est syntaxiquement lisible et ferait partir deux fois la première capacité en en
     * perdant une autre — exactement le silence qu'une garde d'appartenance existe pour empêcher
     * (`RiftboundOrderTriggersActions` `#une-seule-action`).
     */
    public function test_an_order_that_is_not_offered_is_refused(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), humanSeats: [0]);

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::OrderTriggers->value);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'order:0,0',
        ]);

        self::assertResponseStatusCodeSame(422);
        /** @var array{error: array{code: string}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('action_not_offered', $payload['error']['code']);
    }

    protected function tearDown(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ($this->sessionIds as $id) {
            $session = $entityManager->find(GameSession::class, $id);
            if ($session !== null) {
                $entityManager->remove($session);
            }
        }
        foreach ($this->userIds as $id) {
            $user = $entityManager->find(User::class, $id);
            if ($user !== null) {
                $entityManager->remove($user);
            }
        }
        $entityManager->flush();

        parent::tearDown();
    }

    /**
     * Avance jusqu'au pas de ce genre, ou `null` si la partie s'arrête avant.
     *
     * @return array<string, mixed>|null
     */
    private function advanceUntil(KernelBrowser $client, int $sessionId, string $kind): ?array
    {
        for ($i = 0; $i < 40; $i++) {
            $step = $this->advance($client, $sessionId);
            if ($step === null) {
                return null;
            }
            if ($step['kind'] === $kind) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Avance jusqu'à ce que la projection annonce cette attente.
     *
     * @return array<string, mixed>
     */
    private function advanceUntilAwaiting(KernelBrowser $client, int $sessionId, string $kind): array
    {
        for ($i = 0; $i < 40; $i++) {
            $projection = $this->projection($client, $sessionId);
            if ($projection['awaiting']['kind'] === $kind) {
                /** @var array<string, mixed> $awaiting */
                $awaiting = $projection['awaiting'];

                return $awaiting;
            }

            $this->advance($client, $sessionId);
        }

        self::fail(sprintf('L’attente « %s » n’a jamais été atteinte.', $kind));
    }

    /**
     * Un pas du moteur, ou `null` quand il n'y a plus rien à faire seul.
     *
     * @return array<string, mixed>|null
     */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        /** @var array{data: array{step: array<string, mixed>|null}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['step'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array{projection: array<string, mixed>}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['projection'];
    }

    /**
     * **Un Combat que le siège 0 va gagner, et ses DEUX écoutantes à sa Base.**
     *
     * <a id="deux-attaquants-pour-un-survivant"></a>
     * ## Il faut DEUX attaquants, et le montage évident ne marche pas
     *
     * La 468.3.a demande une désignation **et** un seul camp debout. Les deux montages plus simples
     * échouent, chacun à sa façon, et les nommer évite de les réessayer :
     *
     * - **un seul camp présent** — la 323.8 ne stage alors aucun Combat (elle en exige deux), donc
     *   le Showdown se referme par la 348.2 et il n'y a jamais de `combat_won` ;
     * - **un contre un** — la 467.2 les fait se **tuer mutuellement** (1 Might contre 1 Might),
     *   donc plus personne n'occupe le Battlefield et la 468.3.d rend « No Result ». Mesuré : la
     *   file ne porte alors que deux `permanent_killed`.
     *
     * **Deux attaquants contre un défenseur** produisent le seul vainqueur qu'un plateau de
     * `Watchful Sentry` (1 Might) puisse donner : le camp attaquant somme 2 et tue le défenseur, le
     * défenseur somme 1 et n'en tue qu'un — la 467.2.c.4 mettant tout le reliquat sur la dernière
     * cible. Un attaquant survit, il porte la désignation, et la 468.3.a le déclare vainqueur.
     *
     * C'est le pendant de `CombatProcessTest` `#zero-might` : là-bas le Might nul était la seule
     * façon d'obtenir un « No Result », ici le nombre est la seule façon d'obtenir un survivant.
     */
    private function combatBoard(): Boardgame
    {
        $board = $this->board();

        $battlefield = new Battlefield($this->instance(0, self::SENTRY, ZoneId::Battlefield, 90), controllerIndex: 1);
        $battlefield->units->add($this->instance(1, self::SENTRY, ZoneId::Battlefield, 91));
        $battlefield->units->add($this->instance(0, self::SENTRY, ZoneId::Battlefield, 92));
        $battlefield->units->add($this->instance(0, self::SENTRY, ZoneId::Battlefield, 94));
        $battlefield->applyContested(0);
        $board->setBattlefields([
            $battlefield,
            new Battlefield($this->instance(0, self::SENTRY, ZoneId::Battlefield, 93), controllerIndex: null),
        ]);

        // Les DEUX écoutantes, à la Base du siège 0 : leur sujet est `any/any`, donc leur localité
        // n'entre pas en jeu — seule compte l'identité de leur contrôleur (383, `role: controller`).
        $board->player(0)->base->add($this->instance(0, self::EXECUTIONER, ZoneId::Base, 1));
        $board->player(0)->base->add($this->instance(0, self::EXECUTIONER_ALT, ZoneId::Base, 2));

        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-order-http', 'Seat zero', 'Seat one', rngSeed: 4242);
        // 414.1.a — sans Main Deck, « draw 1 » ferait un Burn Out (414.4) et le test mesurerait
        // autre chose que ce qu'il annonce.
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SMALL_SPELL, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::SMALL_SPELL, ZoneId::MainDeck, 40 + $i));
        }
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    /**
     * @param list<int> $humanSeats les sièges tenus par un compte ; les autres sont CPU
     *
     * @return array{KernelBrowser, int}
     */
    private function game(Boardgame $board, array $humanSeats): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $user = (new User())
            ->setEmail(sprintf('order-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('order-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);
            if (in_array($position, $humanSeats, true)) {
                $seat->setController(SeatController::Human)->setUser($user);
            } else {
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
            }
            $session->addSeat($seat);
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

        $client->loginUser($user);

        return [$client, (int) $session->getId()];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::EXECUTIONER, self::EXECUTIONER_ALT, self::SENTRY, self::SMALL_SPELL];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('Jeu Riftbound absent de la base.');
    }
}

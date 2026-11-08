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
 * **821 — `[Weaponmaster]` de bout en bout sur le chemin HTTP**, depuis un plateau monté à la main.
 *
 * ```
 * 821.1.b.   Weaponmaster is a Play Effect that chooses an Equipment you control and allows you to
 *            pay its Equip cost at a discount … to Attach that Equipment to the unit …
 * 821.1.c.5. If the Equip cost can't be paid … it stays in its current location …
 * 821.1.c.6. The Equip ability is not activated this way …
 * ```
 *
 * <a id="pourquoi-a-la-main"></a>
 * ## Pourquoi un plateau MONTÉ et pas une partie jouée
 *
 * Aucune partie réelle ni mesurée ne produira jamais ce geste, et c'est mesuré : le navigateur ne
 * compose pas `basecost:` (`.agent/routing.md`, l'écart daté) et le siège CPU répond
 * `declines_optional_costs` à tout coût optionnel. Le précédent est celui d'`[Accelerate]` et
 * d'`[Empower]` (`.agent/plateau.md`) — un plateau posé à la main, et le chemin HTTP réel par
 * dessus.
 *
 * <a id="deux-equipment"></a>
 * ## DEUX Equipment sur le plateau, et le compte est le sujet
 *
 * Avec un seul, la 355.10.d.2 tranche sans demander et le geste `target:` n'existerait pas. Le
 * second est donc le témoin qu'une **question** est posée — et la carte non retenue est aussi ce
 * qui prouve que l'attache a visé celle qu'on a désignée.
 */
final class GameSessionWeaponmasterTest extends WebTestCase
{
    /** `Veteran Poro` — 2 Energy, Body, `[Weaponmaster]` pour seule capacité, 2 de Might. */
    private const UNIT = 'sfd-099-221';

    /** `Boneshiver` — Equipment, `[Equip]` à 1 Energy + 1 Power Body, Might Bonus +2 (137). */
    private const EQUIPMENT = 'sfd-118-221';

    /** `Skyfall of Areion` — le SECOND Equipment, celui qu'on ne retient pas (`#deux-equipment`). */
    private const OTHER_EQUIPMENT = 'sfd-030-221';

    private const RUNE = 'ogn-126-298';

    /** 142.4.b + 137 — la Might imprimée de l'unité, et le bonus que l'attaché lui ajoute. */
    private const PRINTED_MIGHT = 2;

    private const MIGHT_BONUS = 2;

    /** @var list<User> */
    private array $users = [];

    /**
     * **821.1.c — désigner, payer, attacher : les trois gestes sur une seule requête chacun.**
     *
     * Ce que le test prouve et qu'aucun unitaire ne pouvait : la capacité SYNTHÉTISÉE ouvre bien
     * une attente `target` que l'API sert avec ses candidates, puis une attente `pay` dont le
     * reste-à-payer porte **la remise de [A]** — 1 Energy là où l'`[Equip]` imprime 1 Energy + 1
     * Power Body —, et l'attache a lieu à la résolution avec le Might Bonus qui suit (137).
     */
    public function test_a_weaponmaster_designates_pays_and_attaches_over_http(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->playTheUnit($client, $sessionId);

        // 355.5.b — la capacité synthétisée demande sa cible, et les DEUX Equipment y sont.
        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame(AwaitingKind::Target->value, $awaiting['kind'], 'rule 355.5.b');
        self::assertSame(0, $awaiting['seat']);

        $candidates = array_column($awaiting['detail']['candidates'], 'cardId');
        sort($candidates);
        self::assertSame(
            [self::OTHER_EQUIPMENT, self::EQUIPMENT],
            $candidates,
            'rule 821.1.c : les cartes taguées Equipment que ce siège contrôle, et elles seules',
        );

        $this->act($client, $sessionId, sprintf(
            'target:%d:%s',
            $awaiting['detail']['stepIndex'],
            $this->instanceId(self::EQUIPMENT),
        ));

        // 383.3.a — le coût optionnel, et son montant EST le Total Cost de la 821.1.c.2. Il faut
        // un pas de moteur pour l'ouvrir : répondre à une question n'en pose pas la suivante, c'est
        // le navigateur qui donne le rythme (`.agent/routing.md`).
        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Pay->value);
        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame(AwaitingKind::Pay->value, $awaiting['kind'], 'rule 383.3.a');
        self::assertSame(
            // task-172 — `answers` : le pool ne couvre pas encore, seul `decline` est offert (383.3.a.2).
            ['energy' => 1, 'power' => [], 'answers' => ['decline']],
            $awaiting['detail'],
            'rule 821.1.c : l’[Equip] coûte 1 Energy + 1 Power Body, et [A] retire le Power',
        );

        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:2', self::RUNE));
        $this->act($client, $sessionId, 'basecost:pay:'.$this->instanceId(self::UNIT));

        $this->advanceUntilSettled($client, $sessionId);

        $unit = $this->permanent($client, $sessionId, self::UNIT);
        self::assertNotNull($unit, 'rule 359.2.c : l’unité est bien entrée');
        self::assertSame(
            [self::EQUIPMENT],
            array_column($unit['attachments'], 'cardId'),
            'rule 821.1.c : l’Equipment DÉSIGNÉ, et lui seul',
        );
        self::assertSame(
            self::MIGHT_BONUS,
            $unit['attachments'][0]['mightBonus'],
            'rule 137 : le bonus voyage avec l’attaché',
        );
        self::assertSame(
            self::PRINTED_MIGHT + self::MIGHT_BONUS,
            $unit['might'],
            'rule 142.4.b : la Might courante l’a déjà compté',
        );

        self::assertNotNull(
            $this->permanent($client, $sessionId, self::OTHER_EQUIPMENT),
            'rule 821.1.c.5 : l’Equipment qu’on n’a pas désigné n’a pas bougé',
        );
    }

    /**
     * **383.3.a.2 — décliner retire la capacité, et RIEN ne s'attache** (821.1.c.5).
     *
     * C'est la sortie du « *you may* » de la 821, et le ⚖️ n°1 de la task-63 dit pourquoi elle est
     * la seule : il n'y a pas de réponse « aucun » à la désignation — un joueur qui ne veut rien
     * équiper désigne puis décline. Le test le fait dans cet ordre exact.
     *
     * L'unité **reste posée** : ce qui est retiré est la capacité déclenchée, jamais la carte.
     */
    public function test_declining_the_optional_cost_attaches_nothing(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->playTheUnit($client, $sessionId);

        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        $this->act($client, $sessionId, sprintf(
            'target:%d:%s',
            $awaiting['detail']['stepIndex'],
            $this->instanceId(self::EQUIPMENT),
        ));

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Pay->value);
        $this->act($client, $sessionId, 'basecost:decline:'.$this->instanceId(self::UNIT));

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'rule 383.3.a.2 : la capacité est partie');

        $unit = $this->permanent($client, $sessionId, self::UNIT);
        self::assertNotNull($unit, 'rule 359.2.c : la carte, elle, reste posée');
        self::assertSame([], $unit['attachments'], 'rule 821.1.c.5 : rien ne s’est attaché');
        self::assertSame(self::PRINTED_MIGHT, $unit['might'], 'rule 142.4.b : la Might imprimée');
    }

    /**
     * 353 / 445.2.c — poser l'unité et payer son imprimé, les deux runes que le plateau prévoit.
     *
     * Le pas qui suit est celui de la 821 : `card_played` part à la pose (`PlayCard::begin()`) et
     * la déclenchée se place après la finalisation, quand l'unité est sur le Board — c'est ce qui
     * rend « *attach it to **this unit*** » lisible.
     */
    private function playTheUnit(KernelBrowser $client, int $sessionId): void
    {
        $this->act($client, $sessionId, sprintf('play:%s:base', $this->instanceId(self::UNIT)));
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:0', self::RUNE));
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:1', self::RUNE));

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Target->value);
    }

    /** Le moteur fait ses pas jusqu'à ce que ce genre d'attente s'ouvre. */
    private function advanceUntilAwaiting(KernelBrowser $client, int $sessionId, string $kind): void
    {
        for ($i = 0; $i < 40; ++$i) {
            if (($this->projection($client, $sessionId)['awaiting']['kind'] ?? null) === $kind) {
                return;
            }

            if (!$this->advance($client, $sessionId)) {
                break;
            }
        }

        self::fail(sprintf('l’attente "%s" ne s’est jamais ouverte', $kind));
    }

    /** Le moteur fait ses pas jusqu'à n'en avoir plus aucun — la résolution comprise. */
    private function advanceUntilSettled(KernelBrowser $client, int $sessionId): void
    {
        for ($i = 0; $i < 40; ++$i) {
            if (!$this->advance($client, $sessionId)) {
                return;
            }
        }

        self::fail('le moteur n’a jamais fini ses pas');
    }

    /** Un pas de moteur ; `false` quand il n'en reste aucun (`step: null`). */
    private function advance(KernelBrowser $client, int $sessionId): bool
    {
        $projection = $this->projection($client, $sessionId);

        $client->request(
            'POST',
            sprintf('/api/sessions/%d/advance', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode(['seq' => $projection['sequence'] ?? 0], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return ($body['data']['step'] ?? null) !== null;
    }

    /**
     * La carte posée à la Base du siège 0, ou `null`.
     *
     * @return array<string, mixed>|null
     */
    private function permanent(KernelBrowser $client, int $sessionId, string $cardId): ?array
    {
        foreach ($this->projection($client, $sessionId)['seats'][0]['permanents'] ?? [] as $card) {
            if (($card['cardId'] ?? null) === $cardId) {
                /** @var array<string, mixed> $card */
                return $card;
            }
        }

        return null;
    }

    private function instanceId(string $cardId): string
    {
        return sprintf('p0:%s:0', $cardId);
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
                ->setEmail(sprintf('wm-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('wm-%d-%d', $position, random_int(1, 999999999)))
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

    /** Le plateau monté à la main — voir `#pourquoi-a-la-main` et `#deux-equipment`. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-weaponmaster-http', 'Seat zero', 'Seat one', rngSeed: 4243);

        $board->player(0)->hand->add($this->instance(0, self::UNIT, ZoneId::Hand));

        // Les deux Equipment sont DÉJÀ sur le Board : la 821.1.c dit « *a Card you control* », donc
        // une carte de main n'est pas candidate — c'est ce que le filtre de zone de
        // `RiftboundTargetView::collect()` tient déjà, et ce plateau le respecte plutôt que de
        // l'éprouver ici.
        $board->player(0)->base->add($this->instance(0, self::EQUIPMENT, ZoneId::Base));
        $board->player(0)->base->add($this->instance(0, self::OTHER_EQUIPMENT, ZoneId::Base));

        // TROIS runes Body, et le compte se lit : deux paient l'imprimé de l'unité (2 Energy), la
        // troisième paie ce qui reste de l'`[Equip]` une fois [A] retiré (1 Energy). Une de plus et
        // le pool couvrirait sans que la remise se voie.
        for ($copy = 0; $copy < 3; ++$copy) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $copy));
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
        $wanted = [self::UNIT, self::EQUIPMENT, self::OTHER_EQUIPMENT, self::RUNE];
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

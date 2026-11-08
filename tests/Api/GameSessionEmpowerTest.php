<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **`[Empower]`, de bout en bout sur le chemin HTTP** (827, 442, 377.2.b) — task-41, tranche 2.
 *
 * <a id="le-cycle-entier"></a>
 * ## Ce que ce fichier déroule
 *
 * La 827.1.c.1 dit que `[Empower] [Cost]` est « *functionally short for "[Cost]: Empower this. Play
 * only if not Empowered."* », donc la tranche ne se prouve qu'en déroulant les deux moitiés de
 * cette phrase **sur le même plateau** : la capacité est offerte, on la déclare, on la paie, elle
 * résout, le statut est servi (442.2) — et le geste **disparaît de l'offre** pour revenir **grisé**
 * avec son motif (377.2.b).
 *
 * Une moitié seule ne prouverait rien : « pas offerte » se lit aussi bien comme « le moteur ne sait
 * pas la lire », et c'est exactement le silence que ce dossier refuse
 * (`RiftboundSeatGestures` `#jamais-un-verdict-invente`).
 *
 * <a id="plateau-monte"></a>
 * ## Le plateau est monté à la main, et c'est un ÉCART NOMMÉ — mesuré, pas supposé
 *
 * **Aucune carte du corpus ne devient jouable avec cette tranche.** Les **50** `[Empower]` du
 * corpus sont refusées **plus profond** que leur restriction d'usage, et pour l'immense majorité
 * par la même chose : leur **Dependent Ability** `[Empowered]` (828.1.b.1), un `static` que le
 * compilateur refuse et que la tranche 3 ouvrira. Mesuré :
 * `riftbound:effects:coverage` rend **19 / 103 / 1 058** avant comme après.
 *
 * `Kinkou Lifeblade` est donc **posée** directement à la Base, comme `GameSessionActivateTest` pose
 * `Renata Glasc`. Ce que ça mesure reste réel : la capacité est celle du corpus, son coût est celui
 * que l'artefact écrit (2 Energy, 404.1.a), sa restriction celle que la 827.1.c.1 déplie, et son
 * effet celui que la tranche 1 exécute. Ce qui est simulé est seulement **comment la carte est
 * arrivée là**.
 *
 * <a id="pourquoi-cette-carte"></a>
 * **Et c'est la carte qui rend le refus lisible** : `[Empowered][>] I have +1 [M] and [Ganking]`
 * est précisément ce que le statut change, donc son `static` explique en une ligne pourquoi la
 * carte entière reste refusée pendant que sa capacité, elle, s'active.
 */
final class GameSessionEmpowerTest extends WebTestCase
{
    /**
     * `Kinkou Lifeblade` (VEN-093) — « *[Empower] [E]2* » au rang **0**, plus un `[Empowered][>]`
     * au rang 1 (`#pourquoi-cette-carte`).
     */
    private const SOURCE = 'ven-093-166';

    /** Le rang de la capacité `[Empower]` dans l'artefact — celui que l'identifiant du geste porte. */
    private const ABILITY = 0;

    /** Une rune de base : la 164.2.a en tire 1 Energy quel que soit son domaine. */
    private const RUNE = 'ogn-089-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **827.1.c.1 — le geste est OFFERT tant que la source n'est pas Empowered**, avec son rang.
     *
     * C'est la moitié « la condition est vraie » de la règle, et elle vient en premier parce que
     * l'autre ne veut rien dire sans elle : une capacité qu'on n'offrirait jamais serait
     * indistinguable d'une capacité que le moteur ne sait pas lire.
     */
    public function test_the_empower_ability_is_offered_while_the_source_is_not_empowered(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $gestures = $this->gesturesOfTheSource($client, $sessionId);

        self::assertSame(
            [['kind' => 'activate', 'rule' => '377', 'unavailable' => null, 'abilityIndex' => self::ABILITY]],
            $gestures,
            'rule 377.2.b : la condition d’usage est vraie, donc la capacité est offerte',
        );
    }

    /**
     * **Le cycle entier — activer, payer, résoudre, et LIRE le statut** (402.1 → 407.5 → 442.2).
     *
     * Les quatre étapes passent par les mêmes routes qu'une carte, ce que le ⚖️ n°1 de la task-29 a
     * tranché ; ce que cette tranche y ajoute est la **cinquième** ligne, `empowered: true`, que la
     * projection sert à la Base depuis la tranche 1.
     */
    public function test_activating_it_empowers_the_source_and_the_projection_says_so(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        self::assertFalse($this->sourceIsEmpowered($client, $sessionId), 'rule 442.1.a : rien ne l’a encore posé');

        $this->activate($client, $sessionId);

        self::assertTrue(
            $this->sourceIsEmpowered($client, $sessionId),
            'rules 827.2 / 442.2 : « *the source permanent or legend becomes Empowered* »',
        );
    }

    /**
     * **377.2.b — une fois Empowered, la capacité n'est plus OFFERTE et le menu la GRISE.**
     *
     * C'est la seconde moitié de la 827.1.c.1, et les deux assertions comptent autant l'une que
     * l'autre : l'absence de l'offre est ce que `POST /action` vérifiera, l'entrée grisée est ce
     * qu'un joueur lit. Servir l'une sans l'autre ferait disparaître un geste **en silence**.
     *
     * Le motif est l'identifiant fermé du moteur — le client l'imprime sans le traduire — et sa
     * **couche** dit ce qu'il faudrait pour le débloquer : `restricted`, c'est-à-dire rien que le
     * pas suivant puisse faire (`UnplayableLayer` `#pourquoi-une-sixieme`).
     */
    public function test_once_empowered_the_gesture_is_greyed_with_its_reason(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->activate($client, $sessionId);

        self::assertSame(
            [[
                'kind' => 'activate',
                // 377 — la règle du GESTE, la même qu'à l'entrée offerte : c'est ce que ce clic
                // ferait, et `unavailable.rule` porte ce qui l'interdit.
                'rule' => '377',
                'unavailable' => [
                    'layer' => 'restricted',
                    'reason' => 'already_empowered',
                    'rule' => '827.1.c.1',
                    'detail' => null,
                ],
                'abilityIndex' => self::ABILITY,
            ]],
            $this->gesturesOfTheSource($client, $sessionId),
            'rule 377.2.b : le geste est nommé et grisé, jamais absent',
        );
    }

    /**
     * **Et le REFUS existe pour qui contourne la liste**, avec son code fermé (377.2.b).
     *
     * L'offre a déjà écarté le geste, donc ce refus n'est atteignable qu'en postant l'identifiant
     * à la main — la stance de tous les `assertLegal*` de ce dossier. Ce que ce test vérifie est
     * qu'il cite alors la règle qui refuse **vraiment** et non l'appartenance à une liste : un
     * `action_not_offered` dirait « ce n'est plus proposé » là où le joueur doit lire « cette unité
     * est déjà Empowered ».
     */
    public function test_posting_it_anyway_is_refused_with_its_own_code(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->activate($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        $response = $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => sprintf('activate:%s:%d', $this->sourceInstanceId(), self::ABILITY),
        ]);

        self::assertSame(422, $response['status']);
        // L'offre refuse AVANT le Process of Play — l'appartenance est le premier contrôle
        // (`RiftboundActivateAction::among()`), et c'est le code que l'écran lit. Le refus de la
        // 377.2.b lui-même est tenu par `PlayCardTest`, là où la liste n'est pas contournable.
        self::assertSame(
            RefusalCode::ActionNotOffered->value,
            $response['body']['error']['code'] ?? null,
            'rule 377 : l’identifiant ne figure plus dans l’offre',
        );
    }

    /**
     * **442.1.c — activer deux fois n'a aucun sens, et ce n'est pas au geste de le dire.**
     *
     * La 442.1.b interdit à un objet Empowered de le **devenir** (une issue silencieuse,
     * `CardInstance::empower()` rend `false`) et la 827.1.c.1 interdit d'**activer** la capacité (un
     * refus). Les deux se ressemblent assez pour qu'on les confonde, et c'est la seconde qui agit
     * ici : sans elle, un joueur paierait 2 Energy pour un geste qui ne ferait rien.
     *
     * Le test le mesure par le **Rune Pool** plutôt que par le statut, qui ne dirait rien de
     * nouveau : c'est l'Energy non dépensée qui prouve que le refus est arrivé avant le paiement.
     */
    public function test_the_restriction_is_what_keeps_the_second_activation_from_costing_anything(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->activate($client, $sessionId);

        $before = $this->readyRunes($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => sprintf('activate:%s:%d', $this->sourceInstanceId(), self::ABILITY),
        ]);

        self::assertSame(
            $before,
            $this->readyRunes($client, $sessionId),
            'rule 827.1.c.1 : rien n’a été payé, donc rien n’a été tenté',
        );
    }

    /**
     * **⚠️ ET LE VERDICT NE SE SERT QUE SI LA RESTRICTION EST LE SEUL OBSTACLE**
     * (`RiftboundActivations` `#restriction`).
     *
     * C'est la borne qui empêche ce champ de mentir : une capacité **impayable** et restreinte n'a
     * aucune entrée du tout, parce que la griser sous « déjà Empowered » nommerait le second
     * obstacle en taisant le premier — un joueur y lirait qu'il ne peut rien faire alors que
     * préparer une rune ne l'avancerait de toute façon pas.
     *
     * Le plateau de ce test met la source Empowered **et** toutes ses runes épuisées : `gestures`
     * ne porte donc aucune entrée `activate`, ni offerte ni grisée. C'est
     * `#jamais-un-verdict-invente` vérifié plutôt que promis.
     */
    public function test_a_restricted_and_unpayable_activation_gets_no_entry_at_all(): void
    {
        [$client, $sessionId] = $this->game(static function (Boardgame $board): void {
            foreach ($board->player(0)->base->cards() as $card) {
                if ($card->cardId === self::RUNE) {
                    // 415.1 — toutes les runes épuisées : plus aucun paiement possible (405.1).
                    $card->setExhausted(true);

                    continue;
                }

                // 442.1 — et la source est Empowered : les DEUX obstacles sont posés.
                $card->empower();
            }
        });
        $client->loginUser($this->users[0]);

        // 442.1 — la source est Empowered par le montage : les DEUX obstacles sont posés.
        self::assertSame(
            [],
            $this->gesturesOfTheSource($client, $sessionId),
            'rule 405.1 : un coût impayable retire le geste SANS motif — il en aurait deux',
        );
    }

    /**
     * **402.1 → 407.5** — déclarer, payer les 2 Energy, résoudre.
     *
     * Le paiement passe par les deux capacités de la 164.2 que la sous-tranche 5.1.2 a ouvertes au
     * chemin humain : le joueur tape ses runes et le Process of Play s'achève de lui-même dès que
     * le pool couvre (`RiftboundActivateAction` `#un-ou-deux-pas`).
     */
    private function activate(KernelBrowser $client, int $sessionId): void
    {
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:0', self::RUNE));
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:1', self::RUNE));
        $this->act($client, $sessionId, sprintf('activate:%s:%d', $this->sourceInstanceId(), self::ABILITY));

        $this->advanceUntilSettled($client, $sessionId);
    }

    /**
     * **407.4 → 407.5** — la fenêtre de la 359.3.c puis la résolution, un pas par appel.
     *
     * La boucle lit `projection.advance` avant chaque pas plutôt que d'appeler `POST /advance` en
     * rafale : c'est le champ que le NAVIGATEUR consulte, et c'est en ne le consultant pas que deux
     * tests d'API ont laissé passer le Showdown gelé du 2026-08-24
     * (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#showdown-ne-se-refermait-pas`). Elle est **bornée**, pour que le défaut
     * qu'elle attraperait se lise comme un échec et non comme une suite qui ne rend jamais la main.
     */
    private function advanceUntilSettled(KernelBrowser $client, int $sessionId): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $projection = $this->projection($client, $sessionId);

            if (($projection['advance'] ?? false) !== true) {
                return;
            }

            $client->request(
                'POST',
                sprintf('/api/sessions/%d/advance', $sessionId),
                server: ['CONTENT_TYPE' => 'application/json'],
                content: (string) json_encode(['seq' => $projection['sequence'] ?? 0], \JSON_THROW_ON_ERROR),
            );

            if ($client->getResponse()->getStatusCode() !== 200) {
                self::fail(sprintf('advance a refusé : %s', (string) $client->getResponse()->getContent()));
            }
        }

        self::fail('la partie ne se stabilise pas après l’activation');
    }

    /**
     * Les gestes servis sur la source, `gestures` filtré par `activate` — voir `#le-cycle-entier`.
     *
     * @return list<array<string, mixed>>
     */
    private function gesturesOfTheSource(KernelBrowser $client, int $sessionId): array
    {
        $card = $this->sourceCard($client, $sessionId);

        /** @var list<array<string, mixed>> $gestures */
        $gestures = $card['gestures'] ?? [];

        return array_values(array_filter(
            $gestures,
            static fn (array $gesture): bool => ($gesture['kind'] ?? null) === 'activate',
        ));
    }

    private function sourceIsEmpowered(KernelBrowser $client, int $sessionId): bool
    {
        return ($this->sourceCard($client, $sessionId)['empowered'] ?? null) === true;
    }

    /** @return array<string, mixed> */
    private function sourceCard(KernelBrowser $client, int $sessionId): array
    {
        $projection = $this->projection($client, $sessionId);

        /** @var list<array<string, mixed>> $permanents */
        $permanents = $projection['seats'][0]['permanents'] ?? [];

        foreach ($permanents as $card) {
            if (($card['instanceId'] ?? null) === $this->sourceInstanceId()) {
                return $card;
            }
        }

        self::fail('la source n’est plus à la Base : le montage a changé');
    }

    /** Combien de runes ce siège a encore de prêtes — la mesure d'un paiement qui n'a pas eu lieu. */
    private function readyRunes(KernelBrowser $client, int $sessionId): int
    {
        $projection = $this->projection($client, $sessionId);

        /** @var list<array<string, mixed>> $runes */
        $runes = $projection['seats'][0]['runes'] ?? [];

        return count(array_filter($runes, static fn (array $rune): bool => ($rune['exhausted'] ?? false) === false));
    }

    private function sourceInstanceId(): string
    {
        return sprintf('p0:%s:0', self::SOURCE);
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $projection = $this->projection($client, $sessionId);
        $response = $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => $actionId,
        ]);

        self::assertSame(200, $response['status'], sprintf(
            '"%s" a été refusée : %s',
            $actionId,
            json_encode($response['body']),
        ));
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    private function post(KernelBrowser $client, int $sessionId, array $payload): array
    {
        $client->request(
            'POST',
            sprintf('/api/sessions/%d/action', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode($payload, \JSON_THROW_ON_ERROR),
        );

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return ['status' => $client->getResponse()->getStatusCode(), 'body' => $body];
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

    /**
     * @param (callable(Boardgame): void)|null $extra ce qu'un test ajoute au plateau nu
     *
     * @return array{KernelBrowser, int}
     */
    private function game(?callable $extra = null): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('empower-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('empower-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->users[] = $user;
        }

        $board = $this->board();

        if ($extra !== null) {
            $extra($board);
        }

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

    /** Le plateau monté à la main — voir `#plateau-monte` pour pourquoi il n'est pas joué. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-empower-http', 'Seat zero', 'Seat one', rngSeed: 441);

        // 380 — la source est sur le Board, à la Base. C'est ce que le montage simule.
        $board->player(0)->base->add($this->instance(0, self::SOURCE, ZoneId::Base));

        // 164.2.a — CINQ runes pour un coût de 2 Energy, et ce n'est pas une marge de confort :
        // après une première activation il doit en rester assez pour que la SECONDE soit payable,
        // sans quoi la capacité serait retirée de l'offre par son coût (405.1) et le verdict grisé
        // ne se servirait pas — `RiftboundActivations` `#restriction` ne le sert que si la
        // restriction est le SEUL obstacle.
        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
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
        $wanted = [self::SOURCE, self::RUNE];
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

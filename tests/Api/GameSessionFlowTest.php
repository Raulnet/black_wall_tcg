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
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **829 — `[Flow]` de bout en bout sur le chemin HTTP** : le geste servi sur une carte du **Trash**,
 * le coût alternatif payé, et la carte **bannie** au lieu d'aller au Trash.
 *
 * ```
 * 829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
 * 829.1.b.1. … it is banished instead.
 * 829.1.c.1. This is an alternative cost, replacing the base cost of the card …
 * 420.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 108.2.d.   Cards in a player's Trash are Public Information.
 * ```
 *
 * <a id="pourquoi-a-la-main"></a>
 * ## Pourquoi un plateau MONTÉ, comme `[Accelerate]` et `[Weaponmaster]`
 *
 * Arriver à ce geste depuis une partie réelle demanderait que la carte soit d'abord jouée, résolue
 * et mise au Trash, puis que le pool couvre son Flow au tour suivant — une suite que ce test
 * n'éprouve pas. Ce qu'il éprouve est le **geste** : la troisième origine, le prix servi, et la
 * zone d'arrivée.
 *
 * <a id="ce-que-le-navigateur-lit"></a>
 * ## Le bannissement se lit dans `state` et non dans `projection`
 *
 * `RiftboundBaseView` ne sert **aucun** champ de Bannissement — aucune case du plateau ne le
 * dessine, donc rien ne le décrit. Le test le lit dans le snapshot brut que la route sert à côté
 * ([ADR 0012](../../docs/adr/0012-state-reste-servi-tel-quel.md)), ce qui est exactement l'usage
 * pour lequel `state` reste servi. **C'est aussi un écart nommé** : le jour où un écran devra
 * montrer une carte bannie, la projection gagnera son champ.
 */
final class GameSessionFlowTest extends WebTestCase
{
    /**
     * `Dredge Up` (ven-049-166) — un sort à `[Flow]` dont le texte est « *Draw 1* » et rien d'autre.
     *
     * Choisie pour ce qu'elle n'a pas : **aucune cible**, donc ce test décrit une pose depuis le
     * Trash et rien d'autre. Elle est l'une des **4** cartes à `[Flow]` du corpus dont le texte
     * compile en entier, et la seule dont le Flow soit de l'Energy **seule** (`[2]`) — les trois
     * autres demandent un Power d'un domaine nommé, ce qui aurait mêlé un second sujet.
     */
    private const SPELL = 'ven-049-166';

    /** 829.1.c — le Flow vaut `[2]`, là où l'imprimé de la carte vaut `[2]` aussi (voir `#le-prix`). */
    private const FLOW_ENERGY = 2;

    /** Une carte du Trash SANS `[Flow]` : le témoin de « *rien à faire de celle-ci* ». */
    private const PLAIN = 'ogn-083-298';

    /** `Mind Rune` — le Flow de `Dredge Up` ne nomme aucun domaine, donc n'importe laquelle. */
    private const RUNE = 'ogn-089-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **829.1.b — le geste est SERVI sur la carte du Trash, et sur elle seule.**
     *
     * C'est le producteur que `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash` attendait, vu du chemin
     * HTTP : `gestures` porte un `kind: play` sur le sort à `[Flow]`, et `[]` sur la carte voisine —
     * « rien » est une réponse, pas une absence. **Aucune des deux ne porte d'`unplayable`** : il
     * n'existe de verdicts que pour la main, le Chosen Champion et une activation restreinte.
     */
    public function test_a_flow_spell_in_the_trash_carries_its_gesture_and_its_neighbour_does_not(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $trash = $this->projection($client, $sessionId)['seats'][0]['trash'];
        $byCard = [];
        foreach ($trash as $card) {
            $byCard[(string) $card['cardId']] = $card;
        }

        self::assertArrayHasKey(self::SPELL, $byCard);
        self::assertArrayHasKey(self::PLAIN, $byCard);

        self::assertSame(
            ['play'],
            array_column($byCard[self::SPELL]['gestures'], 'kind'),
            'rule 829.1.b — le MÊME geste que depuis la main, c’est l’origine qui change',
        );
        self::assertSame([], $byCard[self::PLAIN]['gestures'], 'rule 420.1.a — et « rien » est une réponse');

        foreach ([self::SPELL, self::PLAIN] as $cardId) {
            self::assertArrayNotHasKey(
                'unplayable',
                $byCard[$cardId],
                'une carte du Trash n’a pas de question, donc pas de verdict',
            );
        }
    }

    /**
     * <a id="le-prix"></a>
     * **829.1.b.1 — jouée pour son Flow, la carte finit au BANNISSEMENT et non au Trash.**
     *
     * Le test paie **d'abord** (`add:exhaust:` × 2), puis pose : c'est le chemin humain de la
     * 445.2.c, et il rend l'assertion sur la zone d'arrivée sans détour. Trois faits sont tenus,
     * et ils ne disent pas la même chose :
     *
     * 1. la carte a bien quitté le **Trash** (354, la troisième origine) ;
     * 2. elle est au **Bannissement** à la fin, et le Trash ne l'a **pas** reprise (829.1.b.1) ;
     * 3. son effet s'est exécuté — la main a gagné une carte (414).
     *
     * Sans le troisième, un bannissement pourrait venir d'un sort qui n'a jamais résolu.
     */
    public function test_a_spell_played_for_its_flow_is_banished_after_it_resolves(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        // 445.2.c — le chemin humain : on tape avant de poser.
        for ($copy = 0; $copy < self::FLOW_ENERGY; ++$copy) {
            $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:%d', self::RUNE, $copy));
        }

        $this->act($client, $sessionId, 'play:'.$this->instanceId(self::SPELL));

        $state = $this->state($client, $sessionId);
        self::assertSame(
            'trash',
            $state['chain']['items'][0]['origin'] ?? null,
            'rule 420.1.a — l’item porte la zone d’où la carte est partie',
        );
        self::assertSame(
            'flow',
            $state['chain']['items'][0]['alternateCost'] ?? null,
            'rule 829.1.c.1 — et POUR QUOI elle a été jouée, schéma 1.32',
        );

        $this->advanceUntilSettled($client, $sessionId);

        $state = $this->state($client, $sessionId);
        $player = $state['players'][0];

        // Une zone se sérialise en `{id, cards}` et jamais en tableau nu (`Zone::jsonSerialize()`) :
        // son identité voyage avec son contenu, ce qui est ce qui rend un snapshot relisable sans
        // que l'ordre des clefs décide de quoi que ce soit.
        self::assertSame(
            [self::SPELL],
            array_column($player['banishment']['cards'], 'cardId'),
            'rule 829.1.b.1 — banni, et pas remis au Trash',
        );
        self::assertSame(
            [self::PLAIN],
            array_column($player['trash']['cards'], 'cardId'),
            'rule 359.3.d est REMPLACÉE : seule la voisine est restée',
        );
        self::assertCount(1, $player['hand']['cards'], 'rule 414 — le sort a bien résolu son « Draw 1 »');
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
        return $this->read($client, $sessionId)['projection'];
    }

    /**
     * Le snapshot BRUT, servi à côté de la projection — voir `#ce-que-le-navigateur-lit`.
     *
     * @return array<string, mixed>
     */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        return $this->read($client, $sessionId)['state'];
    }

    /** @return array{projection: array<string, mixed>, state: array<string, mixed>} */
    private function read(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $projection */
        $projection = $body['data']['projection'];
        $projection['sequence'] = $body['data']['sequence'] ?? 0;

        /** @var array<string, mixed> $state */
        $state = $body['data']['state'];

        return ['projection' => $projection, 'state' => $state];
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
                ->setEmail(sprintf('flow-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('flow-%d-%d', $position, random_int(1, 999999999)))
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

    /** Le plateau monté à la main — voir `#pourquoi-a-la-main`. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-flow-http', 'Seat zero', 'Seat one', rngSeed: 4244);

        // 108.2.d — le Trash, la troisième origine de la 420.1.a, et son témoin sans `[Flow]`.
        $board->player(0)->trash->add($this->instance(0, self::SPELL, ZoneId::Trash));
        $board->player(0)->trash->add($this->instance(0, self::PLAIN, ZoneId::Trash));

        // DEUX runes, le compte exact du Flow : une de plus laisserait le pool couvrir sans que le
        // coût alternatif se voie, une de moins retirerait la carte de l'offre.
        for ($copy = 0; $copy < self::FLOW_ENERGY; ++$copy) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $copy));
        }

        // 414 — le sort pioche, donc il faut quelque chose à piocher.
        $board->player(0)->mainDeck->add($this->instance(0, self::PLAIN, ZoneId::MainDeck, 9));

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
        $wanted = [self::SPELL, self::PLAIN, self::RUNE];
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

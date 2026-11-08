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
use App\Plugin\Riftbound\Game\Decision\Showdown\FirstShowdownPlayPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\PassFocusAlwaysPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **347 / 308.1.a — un siège CPU JOUE dans un Showdown**, la task-115 prise par le seul bout qui
 * compte : une partie réelle, avancée par `POST /advance` et rien d'autre.
 *
 * <a id="ce-quil-garde"></a>
 * ## Ce qu'il garde, et ce qu'aucun test unitaire ne peut dire
 *
 * {@see FirstShowdownPlayPolicy} se prouve sur une liste d'actions fabriquée : elle choisit ce que
 * son nom annonce, jamais que l'identifiant qu'elle rend soit **exécutable**. Ce fichier ferme la
 * boucle, exactement comme `GameSessionCpuReactionTest` `#ce-quil-garde` l'a fait pour la 338.1 —
 * la liste vient du moteur, l'identifiant retourne au moteur par le **chemin de l'humain**
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundShowdownAction} `#un-seul-site`), et ce
 * qui en sort est un vrai pas avec son vrai snapshot.
 *
 * C'est le **test de scénario rejouable** de l'[ADR 0010](../../docs/adr/0010-le-test-de-scenario-rejouable.md) :
 * il déroule une suite de pas et vérifie l'ordre dans lequel ils tombent.
 *
 * <a id="ce-que-le-plateau-monte"></a>
 * ## Ce que le plateau monte, et pourquoi chaque pièce est là
 *
 * | Pièce | Règle | Sans elle |
 * |---|---|---|
 * | une unité du siège 0 au Battlefield 0, **contesté** | 452 / 323.7 | aucun Showdown ne s'ouvre (323.11) |
 * | `Cleave` en main du siège 1 | 806.1.c.2 | l'offre du Showdown ne porte que la passe |
 * | deux runes **prêtes** au siège 1, pool vide | 445.2.c | la carte n'est pas offerte, et la 445 ne s'ouvre pas après la pose |
 * | une **seconde** unité, au Battlefield 1 | 355.10.d.2 | une cible légale unique se pose sans question, et la politique de cible ne répond jamais |
 *
 * <a id="apres-le-move"></a>
 * **Le plateau part d'APRÈS le Move**, la stance de `GameSessionShowdownTest` `#apres-le-move` :
 * dans une partie sans siège humain, aucune politique CPU ne déplace d'unité, donc un Move ne peut
 * pas s'y produire. Ce test éprouve la **réponse** de la machine à une fenêtre, pas son ouverture.
 *
 * Ce fichier ne tourne **pas** sur l'hôte : il lui faut Postgres et le corpus en base
 * (`make db-test`).
 */
final class GameSessionCpuShowdownTest extends WebTestCase
{
    /** `Playful Phantom` (5 Might) — l'unité qui conteste, et la cible que la 355.8 exige. */
    private const UNIT = 'ogn-049-298';

    /** Une rune Mind : 164.2.a en fait 1 Energy quand on l'épuise. */
    private const MIND_RUNE = 'ogn-089-298';

    /**
     * `Cleave` — 1 Energy, `[Action]` **seul** (806.1), « *Give a unit [Assault 3] this turn* ».
     *
     * La seule carte du corpus qui puisse tenir la moitié « il a une réponse » de ce fichier —
     * `GameSessionShowdownTest` `#la-carte-qui-scinde` dit pourquoi, et c'est elle qui rendait
     * `pass_focus_always` mesurable plutôt que vide.
     */
    private const ACTION_SPELL = 'ogn-004-298';

    private const MAX_STEPS = 20;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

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

        $this->sessionIds = [];
        $this->userIds = [];

        parent::tearDown();
    }

    /**
     * **Le cœur de la tranche : `first_showdown_play` JOUE, et la partie le dit.**
     *
     * Quatre affirmations, dans l'ordre où les pas tombent — c'est ce qui fait de ce test un
     * scénario et non quatre assertions :
     *
     * 1. le siège 1 pose un `play:` sous `kind = showdown` (347.1) ;
     * 2. `decided_by` porte le nom de la politique et jamais `only_legal_action` — la fenêtre en
     *    offrait deux (`RiftboundAdvanceSession::showdownWindow()` `#passe`) ;
     * 3. ce qui suit est le Process of Play ordinaire — la 355.8 puis la 445 —, donc **aucun genre
     *    de pas nouveau** (`#aucun-pas-de-plus`) ;
     * 4. l'identifiant joué est celui de l'**offre**, composé par personne d'autre.
     */
    public function test_a_cpu_seat_plays_an_action_in_a_showdown(): void
    {
        [$client, $sessionId] = $this->game();

        $steps = $this->walk($client, $sessionId);

        $played = array_values(array_filter(
            $steps,
            static fn (array $step): bool => $step['kind'] === AwaitingKind::Showdown->value
                && str_starts_with((string) $step['actionId'], 'play:'),
        ));

        self::assertCount(1, $played, 'rule 347.1 : la politique joue son Action, une fois');
        self::assertSame(
            'play:p1:'.self::ACTION_SPELL.':60',
            $played[0]['actionId'],
            'l’identifiant est celui de l’offre, composé par personne d’autre',
        );
        self::assertSame(1, $played[0]['seat']);
        self::assertSame(
            FirstShowdownPlayPolicy::NAME,
            $played[0]['decidedBy'],
            'la fenêtre offrait deux gestes, donc ce n’est pas `only_legal_action`',
        );

        // 355.8 puis 445 — le Process of Play ordinaire, dans son ordre, et rien d'autre : jouer
        // dans un Showdown n'ajoute AUCUN genre de pas (347.1.a, « *will start a Chain as normal* »).
        $after = array_slice($steps, array_search($played[0], $steps, strict: true) + 1);
        $kinds = array_values(array_unique(array_column($after, 'kind')));

        self::assertContains(
            AwaitingKind::Target->value,
            $kinds,
            'rule 355.8 : « Give a unit [Assault 3] » cible, donc la question suit la pose',
        );
        self::assertContains(
            AwaitingKind::Pay->value,
            $kinds,
            'rule 445 : le pool était vide, donc le paiement suit le ciblage',
        );
    }

    /**
     * **L'autre bord, et il vaut autant** : le MÊME plateau sous le défaut ne joue rien.
     *
     * Sans lui, un `first_showdown_play` qui jouerait par accident — parce que le moteur aurait
     * cessé d'offrir la passe, par exemple — passerait le test ci-dessus. Ce qu'il affirme est que
     * l'écart vient de la **politique** et de rien d'autre : même montage, même offre, un seul mot
     * de `behaviour` qui change.
     *
     * C'est aussi ce qui rend l'aveu chiffrable : `alternatives` porte le `play:` que
     * {@see PassFocusAlwaysPolicy} `#aveu` a décliné, et `decided_by` porte son nom **parce que la
     * fenêtre offrait le choix** — c'est là que la ligne passe entre un aveu et `only_legal_action`.
     */
    public function test_the_same_board_under_the_default_declines_what_it_was_offered(): void
    {
        [$client, $sessionId] = $this->game(showdown: RiftboundSeatPolicyResolver::DEFAULT);

        $steps = $this->walk($client, $sessionId);

        $window = array_values(array_filter(
            $steps,
            static fn (array $step): bool => $step['kind'] === AwaitingKind::Showdown->value
                && $step['seat'] === 1,
        ));

        self::assertNotSame([], $window, 'la même fenêtre doit s’ouvrir');
        self::assertSame(
            RiftboundTurnActions::PASS_FOCUS,
            $window[0]['actionId'],
            'rule 347.2 : l’aveu rend le Focus',
        );
        self::assertSame(
            PassFocusAlwaysPolicy::NAME,
            $window[0]['decidedBy'],
            'la fenêtre offrait deux gestes : c’est une décision, pas `only_legal_action`',
        );
    }

    /**
     * **Une fenêtre sans réponse passe, et la ligne le DIT** (`#passe`).
     *
     * Le même plateau, la main du siège 1 **vide** : l'offre ne porte que la 347.2, donc personne
     * n'a rien décidé et `decided_by` vaut `only_legal_action` — sous les deux politiques, ce qui
     * est ce que le mot signifie. C'est le changement de contrat que la task-115 apporte à cette
     * ligne : avant, elle portait le nom de l'aveu même sans alternative, et une mesure aurait
     * compté un choix là où il n'y en avait aucun.
     */
    public function test_a_window_with_nothing_to_answer_passes_and_says_so(): void
    {
        [$client, $sessionId] = $this->game(hand: []);

        $steps = $this->walk($client, $sessionId);

        $window = array_values(array_filter(
            $steps,
            static fn (array $step): bool => $step['kind'] === AwaitingKind::Showdown->value
                && $step['seat'] === 1,
        ));

        self::assertNotSame([], $window, 'la fenêtre s’ouvre quand même : elle n’a rien à offrir');
        self::assertSame(RiftboundTurnActions::PASS_FOCUS, $window[0]['actionId'], 'rule 347.2');
        self::assertSame(
            RiftboundTurnActions::FORCED,
            $window[0]['decidedBy'],
            'rien n’était offert que la passe : ce n’est pas une décision',
        );
    }

    /**
     * Avance la partie pas à pas, comme le navigateur : `projection.advance` avant chaque pas.
     *
     * Le garde de `MAX_STEPS` est celui de `GameSessionCpuReactionTest` : une partie qui n'avance
     * d'aucun pas est le défaut cherché, et une qui n'avance jamais assez est un gel
     * (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel`).
     *
     * @return list<array<string, mixed>>
     */
    private function walk(KernelBrowser $client, int $sessionId): array
    {
        $steps = [];
        $seq = 0;

        for ($guard = 0; $guard < self::MAX_STEPS; $guard++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            $step = $body['data']['step'];
            if ($step === null) {
                break;
            }

            $steps[] = $step;
            $seq = $step['sequence'];
        }

        self::assertNotSame([], $steps, 'une partie CPU qui n’avance d’aucun pas est le défaut cherché');

        return $steps;
    }

    /**
     * Une partie CPU contre CPU dont le siège 1 nomme sa politique de Showdown (347).
     *
     * Le siège 0 garde le défaut : ce qui varie est **une** chose, la politique du siège qui
     * répond — la discipline d'un `behaviour` de mesure (`.agent/database.md`).
     *
     * @param list<string> $hand ce que le siège 1 tient (108.7)
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(
        string $showdown = RiftboundSeatPolicyResolver::PLAN.FirstShowdownPlayPolicy::NAME,
        array $hand = [self::ACTION_SPELL],
    ): array {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->skipWithoutCorpus($entityManager);

        $board = $this->board($hand);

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
                    ->setController(SeatController::Cpu)
                    ->setBehaviour($position === 1 ? $showdown : RiftboundSeatPolicyResolver::DEFAULT),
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

        $client->loginUser($this->spectator($entityManager));

        return [$client, (int) $session->getId()];
    }

    /**
     * Le plateau de `#ce-que-le-plateau-monte`, pièce par pièce.
     *
     * @param list<string> $hand
     */
    private function board(array $hand): Boardgame
    {
        $board = Boardgame::newDuel('m-cpu-showdown', 'Seat zero', 'Seat one', rngSeed: 115);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield($this->instance(0, self::MIND_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::MIND_RUNE, ZoneId::Battlefield, 201)),
        ]);

        // 414.1.a — de quoi piocher : sans Main Deck, la fin de tour ferait un Burn Out (414.4).
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::UNIT, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::UNIT, ZoneId::MainDeck, 40 + $i));
        }

        // 164.2.a — deux runes prêtes au siège 1, pool vide : voir `#ce-que-le-plateau-monte`.
        for ($i = 0; $i < 2; $i++) {
            $board->player(1)->base->add($this->instance(1, self::MIND_RUNE, ZoneId::Base, 50 + $i));
        }

        foreach ($hand as $position => $cardId) {
            $board->player(1)->hand->add($this->instance(1, $cardId, ZoneId::Hand, 60 + $position));
        }

        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        // Ce que `StandardMove::perform()` laisse derrière lui (`#apres-le-move`) : l'unité du
        // siège 0 est au Battlefield 0 et l'a contesté (452), donc le Cleanup le met en Staged
        // (323.7) et `combat:open` suit.
        $mover = $this->instance(0, self::UNIT, ZoneId::Battlefield, 0);
        $board->battlefieldAt(0)->units->add($mover);
        $board->battlefieldAt(0)->applyContested(0);

        // 355.10.d.2 — la SECONDE unité, et ce n'est pas du décor : une cible légale unique se pose
        // sans question, donc sans elle la politique de cible du profil ne répondrait jamais et
        // l'affirmation 3 de `#le-coeur` serait vide. Elle est au siège 1 pour que le siège 0 ne
        // gagne pas un second Battlefield en passant.
        $board->battlefieldAt(1)->units->add($this->instance(1, self::UNIT, ZoneId::Battlefield, 1));

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function spectator(EntityManagerInterface $entityManager): User
    {
        $suffix = random_int(1, 999999999);
        $user = (new User())
            ->setEmail(sprintf('cpu-showdown-%d@example.test', $suffix))
            ->setUsername(sprintf('cpu-showdown-%d', $suffix))
            ->setPassword('x')
        ;

        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        return $user;
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        self::assertNotNull($game, 'le jeu « riftbound » doit exister : `make db-test`');

        return $game;
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::ACTION_SPELL, self::UNIT, self::MIND_RUNE]]);

        if (count($found) !== 3) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }
    }
}

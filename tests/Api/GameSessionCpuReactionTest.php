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
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Decision\Reaction\FirstReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\PassAlwaysPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **338.1 — un siège CPU RÉPOND dans la fenêtre de Reactions**, la task-74 prise par le seul bout
 * qui compte : une partie réelle, avancée par `POST /advance` et rien d'autre.
 *
 * <a id="ce-quil-garde"></a>
 * ## Ce qu'il garde, et ce qu'aucun test unitaire ne peut dire
 *
 * `FirstReactionPolicy` se prouve sur une liste d'actions fabriquée : elle choisit ce que son nom
 * annonce, jamais que l'identifiant qu'elle rend soit **exécutable**. Ce fichier ferme la boucle,
 * exactement comme `GameSessionCpuPlaysTest` `#ce-quil-garde` l'a fait pour la 411.1 — la liste
 * vient du moteur, l'identifiant retourne au moteur, et ce qui en sort est un vrai pas avec son
 * vrai snapshot.
 *
 * C'est le **test de scénario rejouable** de l'[ADR 0010](../../docs/adr/0010-le-test-de-scenario-rejouable.md) :
 * il déroule une suite de pas et vérifie l'ordre dans lequel ils tombent, ce qu'aucune assertion sur
 * un état final ne dirait.
 *
 * <a id="ce-que-le-plateau-monte"></a>
 * ## Ce que le plateau monte, et pourquoi chaque pièce est là
 *
 * | Pièce | Règle | Sans elle |
 * |---|---|---|
 * | un sort du siège 0 **Finalized** sur la Chain | 359.3.c | aucune fenêtre ne s'ouvre (309.1.a) |
 * | Priority au siège **1** | 338.1 | c'est le siège 0 qu'on interroge, et il n'a rien à répondre |
 * | `Discipline` en main du siège 1 | 813.1.c.1 | l'offre ne porte que la passe, et `#seul-legal` s'écrit |
 * | deux runes **prêtes**, pool vide | 445.2.c | l'offre montre la carte (le budget est celui des SOURCES), et la 445 s'ouvre après la pose |
 * | une unité à un Battlefield | 355.8 | le sort n'a aucune cible légale et n'est donc pas offert |
 *
 * <a id="le-pool-est-vide-expres"></a>
 * **Le pool est VIDE et les runes sont PRÊTES, et c'est la mesure d'entrée de la task-74** : un
 * siège CPU sur le tour adverse a vu son pool tomber à l'Expiration Step (317.2.d), donc c'est
 * l'état réel de la fenêtre. L'offre le montre quand même parce qu'elle juge sur le budget des
 * **sources** (`RiftboundPlayableCards::among()`), et le pas suivant est un tap de la 445.2.c.
 */
final class GameSessionCpuReactionTest extends WebTestCase
{
    /** `Discipline` — 2 Energy, `[Reaction]`, « *Give a unit +2 [M] this turn. Draw 1.* » */
    private const REACTION_SPELL = 'ogn-058-298';

    /** `Progress Day` — 6 Energy + 1 Power Mind, aucun mot-clef : le sort du siège 0 qui *lingers*. */
    private const PLAIN_SPELL = 'ogn-114-298';

    /** `Shipyard Skulker` — une unité vanilla, la cible que la 355.8 exige. */
    private const UNIT = 'ogn-175-298';

    /** Une rune Mind : 164.2.a en fait 1 Energy quand on l'épuise. */
    private const MIND_RUNE = 'ogn-089-298';

    private const MAX_STEPS = 40;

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

        parent::tearDown();
    }

    /**
     * **Le cœur de la tranche : `first_reaction` JOUE, et la partie le dit.**
     *
     * Cinq affirmations, dans l'ordre où les pas tombent — c'est ce qui fait de ce test un scénario
     * et non cinq assertions :
     *
     * 1. le premier pas du siège 1 est un `play:` sous `kind = reaction` (338.1.a) ;
     * 2. `decided_by` porte le nom de la politique et jamais `only_legal_action` — la fenêtre en
     *    offrait deux (`RiftboundAdvanceSession::reactionWindow()` `#passe`) ;
     * 3. ce qui suit est le Process of Play ordinaire — la 355.8 puis la 445 —, donc **aucun genre
     *    de pas nouveau** (`RiftboundAdvanceSession::reactionWindow()` `#aucun-pas-de-plus`) ;
     * 4. la Reaction résout **avant** le sort qu'elle a rejoint (340.1, « du plus récent ») — c'est
     *    la conséquence observable de « elle a bien rejoint la MÊME Chain » (330.1), et la seule
     *    qu'un flux de pas puisse porter : le contenu de la Chain vit dans le snapshot, son ORDRE de
     *    résolution vit dans la suite des pas.
     */
    public function test_a_cpu_seat_plays_a_reaction_and_it_resolves_first(): void
    {
        [$client, $sessionId] = $this->game();

        $steps = $this->walk($client, $sessionId);

        $reactions = array_values(array_filter(
            $steps,
            static fn (array $step): bool => $step['kind'] === AwaitingKind::Reaction->value,
        ));

        self::assertNotSame([], $reactions, 'rule 338.1 : la fenêtre doit s’être ouverte');

        $played = array_values(array_filter(
            $reactions,
            static fn (array $step): bool => str_starts_with((string) $step['actionId'], 'play:'),
        ));

        self::assertCount(1, $played, 'rule 338.1.a : la politique joue sa Reaction, une fois');
        self::assertSame(
            'play:p1:'.self::REACTION_SPELL.':0',
            $played[0]['actionId'],
            'l’identifiant est celui de l’offre, composé par personne d’autre',
        );
        self::assertSame(1, $played[0]['seat']);
        self::assertSame(
            FirstReactionPolicy::NAME,
            $played[0]['decidedBy'],
            'la fenêtre offrait deux gestes, donc ce n’est pas `only_legal_action`',
        );

        // 355.8 puis 445 — le Process of Play ordinaire, dans son ordre, et rien d'autre : jouer une
        // Reaction n'ajoute AUCUN genre de pas (338.1.a.4, « *following the steps of playing a
        // card* »).
        $after = array_slice($steps, array_search($played[0], $steps, strict: true) + 1);
        $kinds = array_values(array_unique(array_column($after, 'kind')));

        self::assertContains(
            AwaitingKind::Target->value,
            $kinds,
            'rule 355.8 : « Give a unit +2 [M] » cible, donc la question suit la pose',
        );
        self::assertContains(
            AwaitingKind::Pay->value,
            $kinds,
            'rule 445 : le pool était vide, donc le paiement suit le ciblage',
        );

        // 340.1 — « du plus récent » : la Reaction est entrée après le sort du siège 0, donc elle
        // sort la première. Les deux résolutions sont des pas du MOTEUR (359.3.d) et leur `seat`
        // est celui du contrôleur de l'item qui part, ce qui suffit à les distinguer.
        $resolved = array_values(array_filter(
            $steps,
            static fn (array $step): bool => $step['actionId'] === 'chain:resolve',
        ));

        self::assertGreaterThanOrEqual(2, count($resolved), 'les deux items doivent résoudre');
        self::assertSame(1, $resolved[0]['seat'], 'rule 340.1 : la Reaction résout la première');
        self::assertSame(0, $resolved[1]['seat'], 'rule 340.1 : le sort qu’elle a rejoint résout après');
    }

    /**
     * **L'autre bord, et il vaut autant** : le MÊME plateau sous le défaut ne joue rien.
     *
     * Sans lui, un `first_reaction` qui jouerait par accident — parce que le moteur aurait cessé
     * d'offrir la passe, par exemple — passerait le test ci-dessus. Ce qu'il affirme est que
     * l'écart mesuré vient de la **politique** et de rien d'autre : même montage, même offre, un
     * seul mot de `behaviour` qui change.
     *
     * C'est aussi ce qui rend l'aveu chiffrable : `alternatives` porte le `play:` que
     * {@see PassAlwaysPolicy} `#aveu` a décliné.
     */
    public function test_the_same_board_under_the_default_declines_what_it_was_offered(): void
    {
        [$client, $sessionId] = $this->game(reaction: RiftboundSeatPolicyResolver::DEFAULT);

        $steps = $this->walk($client, $sessionId);

        $reactions = array_values(array_filter(
            $steps,
            static fn (array $step): bool => $step['kind'] === AwaitingKind::Reaction->value
                && $step['seat'] === 1,
        ));

        self::assertNotSame([], $reactions, 'la même fenêtre doit s’ouvrir');
        self::assertSame(
            ChainProcess::PASS_PRIORITY,
            $reactions[0]['actionId'],
            'rule 338.1.b : l’aveu rend la parole',
        );
        self::assertSame(
            PassAlwaysPolicy::NAME,
            $reactions[0]['decidedBy'],
            'la fenêtre offrait deux gestes : c’est une décision, pas `only_legal_action`',
        );
    }

    /**
     * **`detail.scores` porte une entrée par alternative, et SEULEMENT quand la politique note.**
     *
     * C'est le contrat de `.agent/database.md` appliqué au quatrième genre noté : la clef est
     * **absente** sous un aveu — un `scores: {}` se lirait « on a évalué et tout valait zéro », ce
     * qui est une réponse, et une réponse fausse — et présente sous `best_score:*`, avec la passe
     * dedans, puisqu'elle concourt ({@see \App\Plugin\Riftbound\Game\Decision\Reaction\BestScoreReactionPolicy}
     * `#passer`).
     *
     * Les deux moitiés sont **deux méthodes** et non un seul corps : `WebTestCase` refuse un second
     * `createClient()` dans le même test, donc deux parties demandent deux cas.
     */
    public function test_a_scoring_profile_writes_the_scores_of_a_reaction(): void
    {
        [$client, $sessionId] = $this->game(reaction: RiftboundSeatPolicyResolver::SCORED.'uniform');
        $scored = $this->firstReactionOf($this->walk($client, $sessionId));

        self::assertArrayHasKey('scores', $scored['detail']);
        self::assertArrayHasKey(
            ChainProcess::PASS_PRIORITY,
            $scored['detail']['scores'],
            'la passe concourt, donc elle est notée',
        );
    }

    /** L'autre moitié : un aveu ne note pas, donc la clef est ABSENTE et jamais vide. */
    public function test_an_avowal_writes_no_scores_at_all(): void
    {
        [$client, $sessionId] = $this->game();
        $avowed = $this->firstReactionOf($this->walk($client, $sessionId));

        self::assertArrayNotHasKey('scores', $avowed['detail'], 'un aveu ne note pas, donc il n’écrit rien');
    }

    /**
     * Le premier pas de la fenêtre pour le siège 1 — celui qui porte la décision qu'on mesure.
     *
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>
     */
    private function firstReactionOf(array $steps): array
    {
        foreach ($steps as $step) {
            if ($step['kind'] === AwaitingKind::Reaction->value && $step['seat'] === 1) {
                return $step;
            }
        }

        self::fail('rule 338.1 : la fenêtre du siège 1 doit s’être ouverte');
    }

    /**
     * Avance la partie pas à pas, et s'arrête dès que la Reaction a été jouée **et** payée.
     *
     * Le garde de `MAX_STEPS` est celui de `GameSessionCpuPlaysTest` : une partie qui n'avance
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
     * Une partie CPU contre CPU dont le siège 1 nomme sa politique de fenêtre (338.1).
     *
     * Le siège 0 garde le défaut : ce qui varie est **une** chose, la politique du siège qui
     * répond — la discipline d'un `behaviour` de mesure (`.agent/database.md`).
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(string $reaction = RiftboundSeatPolicyResolver::PLAN.FirstReactionPolicy::NAME): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->skipWithoutCorpus($entityManager);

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
                    ->setController(SeatController::Cpu)
                    ->setBehaviour($position === 1 ? $reaction : RiftboundSeatPolicyResolver::DEFAULT),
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

    /** Le plateau de `#ce-que-le-plateau-monte`, pièce par pièce. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-cpu-reaction', 'Seat zero', 'Seat one', rngSeed: 74);

        $board->player(1)->hand->add($this->instance(1, self::REACTION_SPELL, ZoneId::Hand));

        // Deux runes prêtes et un pool vide — voir `#le-pool-est-vide-expres`. Une troisième ferait
        // un tap de plus sans rien mesurer, une seule rendrait la carte impayable donc non offerte.
        for ($copy = 0; $copy < 2; $copy++) {
            $board->player(1)->base->add($this->instance(1, self::MIND_RUNE, ZoneId::Base, $copy));
        }

        $board->setBattlefields([
            new Battlefield($this->instance(0, self::MIND_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::MIND_RUNE, ZoneId::Battlefield, 201)),
        ]);

        // 355.8 — la cible que « *Give a unit +2 [M]* » exige. Sans elle la carte n'est pas offerte,
        // et la fenêtre ne porterait que la passe.
        //
        // **DEUX unités, et la seconde n'est pas du décor** : la 355.10.d.2 tranche seule une cible
        // légale unique, donc avec une seule le moteur n'insère aucun pas et la politique de cible
        // du profil ne répond jamais. C'est la deuxième moitié de ce que la tranche affirme — jouer
        // une Reaction ouvre le Process of Play ordinaire, questions comprises.
        $board->battlefieldAt(0)->units->add($this->instance(1, self::UNIT, ZoneId::Battlefield, 300));
        $board->battlefieldAt(1)->units->add($this->instance(0, self::UNIT, ZoneId::Battlefield, 301));

        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 10; $i++) {
                $board->player($seat)->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
                $board->player($seat)->runeDeck->add(new CardInstance(
                    sprintf('p%d:rune-%d:0', $seat, $i),
                    sprintf('rune-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::RuneDeck,
                ));
            }
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        // 359.3.c — le sort du siège 0, **Finalized**, qui *lingers* : c'est lui qui ouvre la
        // fenêtre. Sa carte est sur la Chain comme `PlayCard::begin()` l'y aurait mise, sans quoi
        // la projection décrirait un item dont la source est introuvable.
        $spell = $this->instance(0, self::PLAIN_SPELL, ZoneId::Chain);
        $board->chain()->zone->add($spell);
        $item = new ChainItem($spell->instanceId, 0, ChainItemKind::Spell, origin: ZoneId::Hand);
        $item->finalize();
        $board->pushChainItem($item);

        // 338.1 / 339.2 — Priority au siège 1, l'état qu'un `chain:pass_priority` du siège 0 aurait
        // produit. Le poser ici plutôt que de le dérouler garde le scénario sur ce qu'il mesure.
        $board->grantPriorityTo(1);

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
            ->setEmail(sprintf('cpu-reaction-%d@example.test', $suffix))
            ->setUsername(sprintf('cpu-reaction-%d', $suffix))
            ->setPassword('x')
        ;

        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        return $user;
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::REACTION_SPELL, self::PLAIN_SPELL, self::UNIT, self::MIND_RUNE]]);

        if (count($found) !== 4) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $game = $entityManager->getRepository(\App\Core\Game\Entity\Game::class)->findOneBy(['slug' => 'riftbound']);
        \assert($game instanceof \App\Core\Game\Entity\Game);

        return $game;
    }
}

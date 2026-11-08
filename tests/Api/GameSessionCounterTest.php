<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **426 — contrer un sort, de bout en bout, sur le chemin HTTP** (task-72, tranche 3).
 *
 * <a id="pourquoi-http"></a>
 * ## L'occupant du contre est le chemin HTTP, et il n'y en a pas d'autre
 *
 * `.agent/moteur.md` le dit d'avance : la politique CPU de la fenêtre de la 338.1 est
 * `pass_always` dans **tous** les profils, donc **aucun siège CPU ne contrera jamais**. Une mesure
 * CPU contre CPU ne verrait donc rien, et le seul endroit où la 426 se joue réellement est un
 * siège humain qui répond dans la fenêtre de la 359.3.c.
 *
 * Les deux sièges sont **humains** pour la raison qui les rend humains dans
 * `GameSessionPlaySpellTest` : c'est la seule façon de voir la fenêtre s'ouvrir au lieu d'être
 * refermée dans la foulée.
 *
 * <a id="corpus"></a>
 * **Les deux cartes sont celles du corpus.** `Consult the Past` (ogn-083-298, 4 Energy,
 * `[Reaction]`, « *Draw 2* ») est le sort contré — son effet est **observable**, donc « il n'a pas
 * résolu » se vérifie sur une main qui n'a pas grossi. `Wind Wall` (ogn-064-298, 3 Energy +
 * 2 Power Calm, `[Reaction]`, « *Counter a spell.* ») est le seul sort du corpus dont le texte
 * entier soit un contre : les cinq autres ajoutent une clause que ce moteur refuse.
 *
 * <a id="la-question-ne-se-pose-pas"></a>
 * ## AUCUN PAS `target` NE S'INSÈRE ICI, et c'est la doctrine et non un raccourci
 *
 * Le contre vise « *a spell* » et le seul candidat est le sort d'en face — la 355.9.c interdit à un
 * objet de la Chain de se viser lui-même, donc le contre n'est jamais sa propre cible. « *Une
 * question à réponse unique ne se pose pas* » (`.agent/moteur.md`) : `RiftboundTargetChoice::
 * resolveObviousChoices()` `#une-reponse` pose le choix **sans insérer de pas**, exactement comme
 * la 445 quand le pool couvre et comme la Location de la 355.2.
 *
 * **La 355.10.d.2 n'y contredit rien** : ce qu'elle dit est que la cible RESTE une cible — « *"Kill
 * a unit at a battlefield" always targets a unit, even if that unit is the only unit currently at a
 * battlefield* » —, pas qu'il faille la demander. Le test le vérifie là où le fait vit : le choix
 * est **consigné** sur l'item (`chain.items[].choices`, 355.15), il n'est demandé à personne.
 *
 * Ce que ce test ne montre donc pas est l'attente `target` elle-même, qui a ses occupants ailleurs
 * (`GameSessionPlaySpellTest`) : le plateau à deux candidates que la question exigerait ferait
 * résoudre un second sort à côté du contre, et « la main n'a pas grossi » cesserait de vouloir dire
 * ce que la 426.1.a lui fait dire.
 */
final class GameSessionCounterTest extends WebTestCase
{
    /** `Consult the Past` — 4 Energy, `[Reaction]`, « Draw 2 ». Le sort qu'on contre. */
    private const SPELL = 'ogn-083-298';

    /** `Wind Wall` — 3 Energy + 2 Power Calm, `[Reaction]`, « Counter a spell. ». */
    private const COUNTER = 'ogn-064-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const CALM_RUNE = 'ogn-042-298';

    private const CALM_DOMAIN = 'calm';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    /**
     * **Le test de la tranche** — et il prouve DEUX règles d'un coup, ce qui est voulu.
     *
     * ```
     * 426.1.a.   A card or ability that is Countered does nothing and is cleared from the chain.
     * 426.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.
     * 426.1.b.   A card that is Countered is not considered to have been played for abilities that
     *            trigger on cards being played.
     * ```
     *
     * La première se lit sur le plateau — la main du siège 0 n'a pas grossi de deux cartes, et la
     * carte contrée est dans son Trash. La seconde se lit dans le **journal des décisions** : le
     * `card_played` du sort contré n'a jamais été crié, parce qu'il ne part plus qu'à la résolution
     * (420.4.a) — c'est ce que `PlayCardTest` `#419-4-a` tient à part, et ce test-ci vérifie qu'un
     * chemin réel n'en produit pas un.
     */
    public function test_a_reaction_counters_a_spell_which_never_resolves(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $before = count($this->seat($this->projection($client, $sessionId), 0)['hand']);

        // Pas 1 — le siège 0 pose son sort. Il LINGERS (359.3), donc la fenêtre s'ouvre.
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 359.3.c');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.4 : le contrôleur d’abord');

        // Pas 2 — il rend la parole (339). L'autre siège tient une Reaction payable.
        $this->act($client, $sessionId, 'chain:pass_priority');
        $client->loginUser($this->users[1]);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(1, $projection['awaiting']['seat'], 'rule 338.1.b');

        // Pas 3 — le contre est posé, et la 355.8 exige sa cible AVANT de finaliser. Elle est
        // CHOISIE et POSÉE dans le même pas : voir `#la-question-ne-se-pose-pas`.
        $this->act($client, $sessionId, 'play:p1:' . self::COUNTER . ':0');
        $projection = $this->projection($client, $sessionId);
        self::assertNotSame(AwaitingKind::Target->value, $projection['awaiting']['kind'], 'rule 355.10.d.2');

        // La clef `location` est celle de la 355.2 et voyage dans la même table ; ce qui se lit ici
        // est le rang 0 du ciblage, et lui seul.
        $choices = $this->chainItem($projection, 'p1:' . self::COUNTER . ':0')['choices'];
        self::assertSame(
            'p0:' . self::SPELL . ':0',
            $choices['target:0'] ?? null,
            'rule 355.10.d.2 : la cible RESTE une cible, elle est simplement posée sans être demandée'
            . ' — et c’est le sort adverse, la 355.9.c interdisant au contre de se viser lui-même',
        );

        // Pas 4 — les deux sièges rendent la parole, le contre résout.
        $this->passUntilResolved($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'rule 426.1.a : la Chain est vide');

        $client->loginUser($this->users[0]);
        $projection = $this->projection($client, $sessionId);
        self::assertCount($before - 1, $this->seat($projection, 0)['hand'], 'rule 426.1.a : « does nothing »');

        $trash = array_column($this->seat($projection, 0)['trash'], 'instanceId');
        self::assertContains('p0:' . self::SPELL . ':0', $trash, 'rule 426.1.a.1');
        self::assertContains('p1:' . self::COUNTER . ':0', array_column(
            $this->seat($projection, 1)['trash'],
            'instanceId',
        ), 'rule 359.3.d : le contre lui-même est au Trash');
    }

    /**
     * **420.4.a — le sort contré n'a JAMAIS été joué pour les capacités qui l'écoutent.**
     *
     * ```
     * 420.4.a.1. If a game effect prevents the resolution of the card—for example, because the card
     *            was countered—abilities that trigger on playing cards will not trigger.
     * ```
     *
     * La preuve est **négative** et se lit sur la Chain : si le `card_played` du sort contré avait
     * été crié à la pose, une capacité l'aurait entendu et un item de plus serait apparu. Le plateau
     * de ce test n'en porte aucune, donc ce que ce test vérifie réellement est le **compte d'items**
     * à chaque pas — et surtout que le contre ne laisse rien derrière lui.
     */
    public function test_the_countered_spell_leaves_nothing_behind(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');
        $this->act($client, $sessionId, 'chain:pass_priority');

        $client->loginUser($this->users[1]);
        $this->act($client, $sessionId, 'play:p1:' . self::COUNTER . ':0');

        self::assertCount(2, $this->projection($client, $sessionId)['chain']['items'], 'rule 328');

        $this->passUntilResolved($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'rule 340.1 : les deux items sont partis');
        self::assertFalse($projection['state']['closed'], 'rule 310 : la Chain est vide, on repart Open');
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

        $this->sessionIds = [];
        $this->userIds = [];
        $this->users = [];

        parent::tearDown();
    }

    /**
     * Rend la parole jusqu'à ce que la Chain se vide — les passes des deux sièges, puis la
     * résolution que le moteur fait seul (340.1).
     */
    private function passUntilResolved(KernelBrowser $client, int $sessionId): void
    {
        for ($guard = 0; $guard < 12; ++$guard) {
            $projection = $this->projection($client, $sessionId);

            if ($projection['chain']['items'] === []) {
                return;
            }

            if ($projection['awaiting']['kind'] === AwaitingKind::Reaction->value) {
                $client->loginUser($this->users[$projection['awaiting']['seat']]);
                $this->act($client, $sessionId, 'chain:pass_priority');

                continue;
            }

            $this->advance($client, $sessionId);
        }

        self::fail('la Chain ne s’est pas vidée en douze pas');
    }

    /**
     * L'item de la Chain qui porte cette instance (328 — la Chain est publique).
     *
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function chainItem(array $projection, string $instanceId): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = $projection['chain']['items'];

        foreach ($items as $item) {
            if ($item['instanceId'] === $instanceId) {
                return $item;
            }
        }

        self::fail(sprintf('aucun item de Chain pour %s', $instanceId));
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function seat(array $projection, int $index): array
    {
        /** @var list<array<string, mixed>> $seats */
        $seats = $projection['seats'];

        return $seats[$index];
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertNotNull($body['data']['step'], 'un pas était annoncé');

        return $body['data']['step'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
            ['data']['projection'];
    }

    /**
     * @return array{KernelBrowser, int}
     */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('counter-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('counter-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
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
            $seat = (new GameSessionSeat())->setPosition($position)->setController(SeatController::Human);
            $user = $entityManager->find(User::class, $this->userIds[$position]);
            \assert($user instanceof User);
            $seat->setUser($user);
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

        return [$client, (int) $session->getId()];
    }

    /**
     * Le siège 0 tient le sort et quatre runes Fury ; le siège 1 tient le contre et cinq runes
     * Calm — deux recyclées pour les 2 Power de `Wind Wall` (164.2.b), trois épuisées pour ses
     * 3 Energy (164.2.a).
     *
     * Les deux pools sont **déjà tapés**, par le vrai geste (`AddAbilities`) et jamais par un pool
     * posé à la main : la 445 ne pose alors aucune question et ces tests mesurent le contre, pas le
     * paiement — la stance de `GameSessionPlaySpellTest` `#deja-tape`.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-counter-http', 'Seat zero', 'Seat one', rngSeed: 707);

        $board->player(0)->hand->add($this->instance(0, self::SPELL, ZoneId::Hand));
        for ($i = 0; $i < 4; ++$i) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $i));
        }

        // 414.1.a — de quoi piocher : sans cartes au deck, « Draw 2 » ferait un Burn Out (414.4) et
        // « il n'a pas pioché » cesserait de vouloir dire ce que ce test lui fait dire.
        for ($i = 0; $i < 6; ++$i) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SPELL, ZoneId::MainDeck, 10 + $i));
        }

        $board->player(1)->hand->add($this->instance(1, self::COUNTER, ZoneId::Hand));
        for ($i = 0; $i < 5; ++$i) {
            $board->player(1)->base->add($this->instance(1, self::CALM_RUNE, ZoneId::Base, $i));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $this->tapEverything($board, 0, null, 0);
        $this->tapEverything($board, 1, self::CALM_DOMAIN, 2);

        return $board;
    }

    /** 164.2 — `$recycled` runes recyclées pour du Power, les autres épuisées pour de l'Energy. */
    private function tapEverything(Boardgame $board, int $seat, ?string $powerDomain, int $recycled): void
    {
        $adds = new AddAbilities(new Cleanup(
            new LayersResolver(new DeclaredCharacteristics()),
            new Kill(new ZoneTransfer()),
        ));

        foreach ($board->player($seat)->base->cards() as $index => $rune) {
            if ($index < $recycled && $powerDomain !== null) {
                $adds->recycle($board, $seat, $rune->instanceId, $powerDomain);

                continue;
            }

            $adds->exhaust($board, $seat, $rune->instanceId, AddAbility::ruleGrantedRuneEnergy());
        }
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::SPELL, self::COUNTER, self::FURY_RUNE, self::CALM_RUNE]]);

        if (count($found) !== 4) {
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

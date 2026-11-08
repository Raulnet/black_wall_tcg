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
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\Repository\SessionDecisionRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Désigner une carte à défausser, sur le chemin HTTP** (423.1.a) — la Decision Request que la
 * tranche 7b ouvre, et la **première dont le `detail` se tait devant un siège**.
 *
 * <a id="ou-dans-la-resolution"></a>
 * ## Elle n'est pas une étape du Process of Play, elle est DANS une résolution
 *
 * ```
 * 340.1.   The item resolves: execute its game effects in their entirety.
 * 420.3.   Game effects may result in cards being played as part of their resolution.
 * 423.1.a. The player who is performing the action chooses which cards to send to their Trash,
 *          and may use Private Information to do so.
 * ```
 *
 * Toutes les autres attentes de ce moteur se posent **avant** qu'un item résolve — la 355.8 à
 * l'étape 2, la 445 à l'étape 4. Celle-ci se pose **pendant**, ce qui a une conséquence que ce
 * fichier vérifie : personne ne reçoit Priority, l'item reste sur la Chain, et l'état est Closed.
 *
 * <a id="pas-de-corpus"></a>
 * ## Le plateau est monté à la main, et c'est un ÉCART nommé
 *
 * Les autres tests d'API de ce dossier montent leur situation en **jouant une carte du corpus** —
 * `Final Spark` pour une cible, `Vengeance` pour un Kill. Celui-ci ne le peut pas : **aucune carte
 * du corpus ne compile une instruction de défausse**, ce que la tranche 7b a mesuré et publié
 * (`docs/tasks/task-19…` §7b). Les quatorze cartes à effet `discard` sont toutes refusées pour une
 * autre raison — `[Assault 2]` pour `Chemtech Enforcer`, un `stat_ref` pour `Get Excited!`, un
 * `source: each_player` pour `Rally the Ranks`.
 *
 * Ce fichier pose donc la résolution suspendue **directement sur le plateau**, comme
 * `GameSessionWithheldMoveTest` pose ses unités, et il couvre ce qu'un plateau suffit à couvrir :
 * la projection, le masquage, la composition de l'identifiant, l'acceptation et les refus. **Ce
 * qu'il ne couvre pas est la REPRISE** — `advance()` recompilerait l'effet depuis le corpus, qui
 * n'en a pas — et elle est tenue au niveau du moteur, où elle est atteignable
 * (`PlayCardTest::test_a_resolution_stops_for_a_discard_then_resumes_where_it_left_off`).
 */
final class GameSessionChoiceTest extends WebTestCase
{
    /** `Shipyard Skulker` — une unité vanilla, ce que la main tient pour être défaussée. */
    private const HAND_CARD = 'ogn-175-298';

    /** `Playful Phantom` — la seconde carte de la main : sans elle, il n'y aurait pas de choix. */
    private const OTHER_HAND_CARD = 'ogn-049-298';

    /** Une rune Mind : les deux cartes de la main sont payables, ce que `#pourquoi-payables` exige. */
    private const RUNE = 'ogn-089-298';

    /** `Progress Day` — la carte dont la résolution est suspendue (l'item de la Chain). */
    private const RESOLVING = 'ogn-114-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **423.1.a — l'attente est servie, avec la question et rien d'autre.**
     *
     * Quatre clefs exactement, et la quatrième est celle que la 355.8 n'a pas : `remaining`.
     * « *Discard X* » (423.5) pose X questions successives, et un écran qui ne le dirait pas ferait
     * croire à la dernière à chaque fois.
     *
     * <a id="detail-verrouille"></a>
     * **Aucune candidate ne porte d'`id`**, comme pour une cible : le navigateur **compose**
     * `choice:{stepIndex}:{instanceId}`, et servir l'identifiant tout fait ramènerait la liste
     * globale que la sous-tranche 5.5 a retirée, sous un autre nom.
     */
    public function test_the_awaiting_serves_the_question_and_nothing_more(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $projection = $this->projection($client, $sessionId);
        $awaiting = $projection['awaiting'];

        self::assertSame(AwaitingKind::Choice->value, $awaiting['kind'], 'rule 423.1.a');
        self::assertSame(0, $awaiting['seat'], 'rule 423.1.a : celui qui exécute l’effet');
        self::assertSame('423.1.a', $awaiting['rule'], 'et jamais la 355.3, qui n’a aucun producteur');
        self::assertTrue($projection['state']['closed'], 'rule 340.1 : rien d’autre ne se produit');

        self::assertSame(
            ['stepIndex', 'remaining', 'source', 'candidates'],
            array_keys($awaiting['detail']),
            'les quatre clefs, exactement',
        );
        self::assertSame(0, $awaiting['detail']['stepIndex']);
        self::assertSame(1, $awaiting['detail']['remaining'], 'rule 423.5');
        self::assertSame(
            ['instanceId', 'cardId', 'name'],
            array_keys($awaiting['detail']['source']),
            'qui demande, décrit et pas redessiné',
        );
        self::assertSame(self::RESOLVING, $awaiting['detail']['source']['cardId']);

        self::assertCount(2, $awaiting['detail']['candidates'], 'les deux cartes de la main');
        foreach ($awaiting['detail']['candidates'] as $candidate) {
            self::assertSame(
                ['instanceId', 'cardId', 'name'],
                array_keys($candidate),
                'trois clefs — et pas de `location`, toutes étant dans la même zone (423.1)',
            );
            self::assertArrayNotHasKey('id', $candidate, '⚖️ n°1 : le front compose');
        }
    }

    /**
     * **⚖️ n°1 (Raulnet, 2026-08-22) — le `detail` est ABSENT pour l'autre siège.**
     *
     * C'est la première fois que la projection cache quelque chose **par siège** à l'intérieur
     * d'`awaiting`, et la 423.1.a le demande mot pour mot : « *may use **Private Information** to do
     * so* ». Les candidates d'une cible sont des objets du Board (107.1.d) ; celles d'une défausse
     * sont une main (108.7, 128).
     *
     * **Absente, et surtout pas `null`** : trois formes, trois sens — le précédent exact de
     * `seats[i].champion.unplayable`. Ce que l'adversaire garde est l'attente elle-même : « il doit
     * défausser » est public, la Chain portant l'item face visible (328).
     */
    public function test_the_detail_is_absent_for_the_seat_that_is_not_asked(): void
    {
        [$client, $sessionId] = $this->game();

        $client->loginUser($this->users[0]);
        $mine = $this->projection($client, $sessionId)['awaiting'];

        $client->loginUser($this->users[1]);
        $theirs = $this->projection($client, $sessionId)['awaiting'];

        self::assertArrayHasKey('detail', $mine, 'le siège attendu voit sa question');
        self::assertArrayNotHasKey(
            'detail',
            $theirs,
            '108.7 / 423.1.a — l’autre siège ne lit pas une main masquée, et l’ABSENCE le dit',
        );

        // Ce qu'il garde, et qui est public (328).
        self::assertSame(AwaitingKind::Choice->value, $theirs['kind']);
        self::assertSame(0, $theirs['seat']);
        self::assertSame('423.1.a', $theirs['rule']);
    }

    /**
     * **Le geste entier : l'identifiant est COMPOSÉ depuis le détail, et la carte part au Trash.**
     *
     * `choice:{stepIndex}:{instanceId}` — la grammaire de `target:` mot pour mot. Le test la
     * compose comme un écran le fera, plutôt que de l'écrire en toutes lettres : c'est ce qui
     * éprouve que ce qu'on sert suffit à répondre.
     */
    public function test_the_chosen_card_goes_to_the_trash_and_the_journal_says_which(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $detail = $this->projection($client, $sessionId)['awaiting']['detail'];
        $chosen = $detail['candidates'][1]['instanceId'];

        $this->act($client, $sessionId, sprintf('choice:%d:%s', $detail['stepIndex'], $chosen));

        $projection = $this->projection($client, $sessionId);

        self::assertSame(1, $projection['seats'][0]['trashCount'], 'rule 423.1 : elle est au Trash');
        self::assertSame(1, $projection['seats'][0]['handCount'], 'et elle a quitté la main');
        self::assertSame(
            AwaitingKind::None->value,
            $projection['awaiting']['kind'],
            'rule 423.5 : plus rien à désigner, le moteur reprend',
        );
        self::assertTrue($projection['advance'], '420.3 — il reste un pas : reprendre la résolution');

        $row = $this->lastDecision($sessionId);
        self::assertSame(AwaitingKind::Choice->value, $row->getKind());
        self::assertSame('423.1.a', $row->getRule());
        self::assertNull($row->getDecidedBy(), 'un humain a répondu lui-même');
        self::assertSame($chosen, $row->getDetail()['discardedInstanceId']);
        self::assertSame(self::OTHER_HAND_CARD, $row->getDetail()['discardedCardId'], 'QUELLE carte');
        self::assertCount(2, $row->getAlternatives(), 'les deux cartes offertes, dont celle gardée');
    }

    /**
     * **423.1.a — l'autre siège ne peut pas répondre à sa place**, et le refus cite la bonne règle.
     *
     * Cinquième règle derrière `not_your_seat`, ce que `RefusalCode` `#codes` prévoit : le code dit
     * *ce qui* n'allait pas, la règle dit *qui* refuse.
     */
    public function test_the_other_seat_cannot_answer_and_the_refusal_names_the_rule(): void
    {
        [$client, $sessionId] = $this->game();

        $client->loginUser($this->users[0]);
        $detail = $this->projection($client, $sessionId)['awaiting']['detail'];
        $actionId = sprintf('choice:%d:%s', $detail['stepIndex'], $detail['candidates'][0]['instanceId']);

        $client->loginUser($this->users[1]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(RefusalCode::NotYourSeat->value, $body['error']['code']);

        $row = $this->lastDecision($sessionId);
        self::assertSame('refused', $row->getOutcome()->value);
        self::assertSame('423.1.a', $row->getRule());
    }

    /**
     * **Une carte que la main ne porte pas est refusée**, et le code est celui de l'offre.
     *
     * L'appartenance est contrôlée sur la liste que la projection a servie, exactement comme pour
     * une cible : rien ne devient « accepté parce que bien formé ».
     */
    public function test_a_card_that_is_not_offered_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'choice:0:p1:'.self::HAND_CARD.':9',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(RefusalCode::ActionNotOffered->value, $body['error']['code']);
    }

    /**
     * **La main du spectateur dit pourquoi rien ne s'y joue** — `awaiting_choice`, et pas
     * `awaiting_target`.
     *
     * Deux motifs distincts pour deux questions distinctes, alors que les deux disent « une
     * question est ouverte » : le client **imprime l'identifiant** (`.agent/routing.md`), et un
     * joueur qui le cherche doit tomber sur la 423.1.a plutôt que sur la 355.8.
     */
    public function test_the_hand_says_it_is_waiting_on_a_choice_and_not_on_a_target(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $hand = $this->projection($client, $sessionId)['seats'][0]['hand'];

        self::assertNotSame([], $hand);
        foreach ($hand as $card) {
            self::assertSame('awaiting_choice', $card['unplayable']['reason']);
            self::assertSame('423.1.a', $card['unplayable']['rule']);
        }
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->users = [];
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId);
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return array_merge($body['data']['projection'], ['seq' => $body['data']['sequence']]);
    }

    private function lastDecision(int $sessionId): \App\Core\Session\Entity\SessionDecision
    {
        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        $rows = $decisions->findBy(['session' => $sessionId], ['id' => 'DESC'], 1);
        self::assertCount(1, $rows, 'une décision consignée');

        return $rows[0];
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

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('choice-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('choice-%d-%d', $position, random_int(1, 999999999)))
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

    /**
     * Le plateau que ce fichier monte à la main — voir `#pas-de-corpus` pour pourquoi il ne le joue
     * pas.
     *
     * L'item est une **capacité** (`ChainItemKind::Ability`), et c'est le cas qui compte : sa source
     * ne quitte pas sa zone (383.3, `ChainItem` `#zone`), donc la projection doit la chercher **sur
     * le plateau** et pas seulement dans la zone de la Chain — ce qu'une attente `target` n'a jamais
     * eu à faire.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-choice-http', 'Seat zero', 'Seat one', rngSeed: 707);

        $board->player(0)->hand->add($this->instance(0, self::HAND_CARD, ZoneId::Hand));
        $board->player(0)->hand->add($this->instance(0, self::OTHER_HAND_CARD, ZoneId::Hand));
        // 383.3 — la source de la capacité qui résout, à la Base et donc sur le plateau.
        $board->player(0)->base->add($this->instance(0, self::RESOLVING, ZoneId::Base));

        // <a id="pourquoi-payables"></a>
        // **Assez de runes pour que les deux cartes de la main soient PAYABLES**, et c'est une
        // condition du test et non un détail : la cascade de `RiftboundPlayableCards` refuse
        // d'abord sur le coût (`cost_not_payable`), donc une main impayable ne dirait jamais ce que
        // le MOMENT lui refuse. C'est le motif de moment qui est mesuré ici (423.1.a).
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $item = new ChainItem(
            sprintf('p0:%s:0', self::RESOLVING),
            0,
            ChainItemKind::Ability,
            sourceAbilityIndex: 0,
        );
        $item->finalize();
        $board->pushChainItem($item);

        // 420.3 / 423.1.a — la résolution s'est arrêtée au rang 0, et il reste une carte à désigner.
        $board->suspendResolution(new SuspendedResolution($item->sourceInstanceId(), 0, 0, 1));

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::HAND_CARD, self::OTHER_HAND_CARD, self::RESOLVING, self::RUNE];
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

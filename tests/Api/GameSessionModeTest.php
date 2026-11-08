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
use App\Repository\SessionDecisionRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Choisir un MODE, de bout en bout, sur le chemin HTTP** (355.3) — la seconde source de l'attente
 * `choice`, et celle qui lui rend sa règle d'ORIGINE.
 *
 * <a id="la-carte"></a>
 * ## Une seule carte du corpus l'atteint, et c'est mesuré
 *
 * `Mesmerize` (ven-052-166) est **l'unique** occupant de la 355.3 : sur les vingt nœuds `choice` du
 * corpus, dix-neuf sont refusés — dix par un mode qui ne compile pas (`choice:mode:{rang}:{motif}`),
 * un par l'aveu d'unicité de la task-58 T1 (`choice:restriction:unrecorded`) — et le vingtième est
 * niché (`Angle Shot`, `choice:nested`). Le test l'emploie donc telle quelle plutôt qu'un plateau
 * fabriqué : la famille des tests d'API de ce dossier mesure ce qu'une partie produit.
 *
 * ```
 * [Reaction]
 * Choose one —
 * Return a friendly unit to its owner's hand.
 * Give an enemy unit -2 [M] this turn.
 * ```
 *
 * **Les deux modes ciblent, et pas le même camp** — c'est ce qui rend le test lisible : le mode 0
 * vise une unité **amie**, le mode 1 une unité **ennemie**, donc la cible qui suit le choix dit à
 * elle seule quelle branche a été retenue.
 *
 * <a id="l-ordre"></a>
 * ## Le mode AVANT la cible, et l'ordre est celui du règlement
 *
 * ```
 * 355.   2. Make relevant choices.
 * 355.3. …make the appropriate choices now.   ← ce test
 * 355.5. …that choice is made now.            ← la cible, ensuite
 * ```
 *
 * Un mode décide **quelles instructions existent**, donc quelles cibles seront demandées. Lu dans
 * l'autre sens, ce moteur ferait désigner la cible d'une branche que personne n'a prise — et la
 * 355.15 la figerait.
 */
final class GameSessionModeTest extends WebTestCase
{
    /** `Mesmerize` — « Choose one — Return a friendly unit… / Give an enemy unit -2 [M]… ». */
    private const SPELL = 'ven-052-166';

    /** `Mountain Drake` — 10 Might, donc elle survit à tout ce que ce test lui fait. */
    private const UNIT = 'ogn-142-298';

    /** Une rune Mind : 1 Energy en s'épuisant (164.2.a), 1 Power Mind en se recyclant (164.2.b). */
    private const RUNE = 'ogn-089-298';

    private const MIND = 'mind';

    /** @var list<User> */
    private array $users = [];

    /**
     * **Le cycle entier** : annoncer, choisir le mode, viser, résoudre — et c'est la CIBLE servie
     * après le choix qui prouve quelle branche a été retenue.
     *
     * Le mode **1** est pris à dessein : « give an ENEMY unit -2 [M] », c'est-à-dire celui qu'un
     * moteur prenant la tête de liste ne choisirait pas. C'est le geste que
     * `test_a_cpu_seat_answers_the_mode_request_and_names_itself` mesure à l'envers.
     */
    public function test_a_seat_chooses_a_mode_then_targets_within_it(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        // Pas 1 — 354 : la carte quitte la main, l'item est **Pending**, l'état est Closed.
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Choice->value, $projection['awaiting']['kind'], 'rule 355.3');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : le contrôleur de l’item');
        self::assertTrue($projection['state']['closed'], 'rule 354.1');

        // Pas 2 — 355.3 : le siège prend le SECOND mode, celui qui vise en face.
        $this->act($client, $sessionId, $this->modeActionId($projection, 1));

        // Pas 3 — 355.5 : la cible, et elle est celle du mode retenu.
        $projection = $this->projection($client, $sessionId);
        self::assertSame(
            AwaitingKind::Target->value,
            $projection['awaiting']['kind'],
            'rule 355.5 : le mode figé, la cible est demandée ensuite',
        );
        self::assertSame(
            ['p1:' . self::UNIT . ':0', 'p1:' . self::UNIT . ':1'],
            array_column($projection['awaiting']['detail']['candidates'], 'instanceId'),
            'rule 355.9.b : le mode 1 vise une unité ENNEMIE, donc l’unité amie n’est pas candidate',
        );
    }

    /**
     * <a id="detail-verrouille"></a>
     * **L'attente sert la QUESTION, et rien qui y réponde** — les trois clefs, et l'absence d'`id`.
     *
     * C'est le pendant exact du test de la 7a : servir l'identifiant d'action ramènerait la liste
     * globale que la sous-tranche 5.5 a retirée, sous un autre nom et pour un seul genre d'attente.
     * Le navigateur COMPOSE `mode:{stepIndex}:{rank}` depuis le `rank` servi.
     */
    public function test_the_mode_awaiting_serves_the_question_and_nothing_that_answers_it(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');
        $detail = $this->projection($client, $sessionId)['awaiting']['detail'];

        self::assertSame(['stepIndex', 'source', 'modes'], array_keys($detail), 'rule 355.3 : trois clefs');
        self::assertSame(0, $detail['stepIndex'], 'le nœud `choice` est à la racine de l’effet');
        self::assertSame(['instanceId', 'cardId', 'name'], array_keys($detail['source']));
        self::assertSame(self::SPELL, $detail['source']['cardId']);

        self::assertCount(2, $detail['modes'], 'rule 355.3 : la carte imprime deux puces');
        foreach ($detail['modes'] as $rank => $mode) {
            self::assertSame(['rank', 'steps'], array_keys($mode), 'aucune clef `id` : le navigateur compose');
            self::assertSame($rank, $mode['rank'], 'le rang est SERVI et jamais compté par l’écran');
        }

        self::assertSame(['return'], $detail['modes'][0]['steps'], 'les identifiants du moteur, jamais une phrase');
        self::assertSame(
            ['modifier:might:decrease:this_turn'],
            $detail['modes'][1]['steps'],
            'les identifiants du moteur, jamais une phrase',
        );
    }

    /**
     * **Servi aux DEUX sièges**, à l'inverse du `detail` de la 423.1.a.
     *
     * Les modes sont **imprimés sur la carte**, que la 328 pose face visible sur la Chain : il n'y a
     * rien à masquer, là où les candidates d'une défausse sont une main (108.7). C'est la seule
     * attente de ce dossier dont le `detail` change de forme **et** de masquage sous un même `kind`.
     */
    public function test_the_mode_detail_is_served_to_the_seat_that_does_not_choose(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $client->loginUser($this->users[1]);
        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        self::assertSame(AwaitingKind::Choice->value, $awaiting['kind']);
        self::assertSame(0, $awaiting['seat'], 'ce n’est pas SON tour de répondre');
        self::assertArrayHasKey('detail', $awaiting, 'rule 328 : les modes sont publics');
        self::assertCount(2, $awaiting['detail']['modes']);
    }

    /**
     * **Un identifiant bien formé n'est pas un identifiant offert** (`RiftboundModeActions`
     * `#mode-et-pas-choice`) — un troisième rang est refusé en `422`, avec le code fermé.
     */
    public function test_a_mode_that_was_never_offered_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'mode:0:2',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('action_not_offered', $body['error']['code']);
    }

    /**
     * **355.3 — un siège CPU répond, et la ligne de journal NOMME l'aveu.**
     *
     * `first_mode` prend le premier mode offert, donc la cible demandée ensuite est celle du mode
     * **0** — « return a friendly unit » — et l'unité AMIE est la seule candidate. C'est le test
     * du premier à l'envers : la même carte, l'autre branche, et la cible le dit.
     *
     * `alternatives` porte les DEUX modes, ce qui est ce qui rend l'aveu mesurable après coup :
     * « il n'en avait qu'un » et « il a pris le premier des deux » se distinguent.
     */
    public function test_a_cpu_seat_answers_the_mode_request_and_names_itself(): void
    {
        [$client, $sessionId] = $this->game(cpuSeatZero: true);
        $client->loginUser($this->users[1]);

        // Le siège CPU joue sa carte, puis répond à sa propre question de mode.
        $played = $this->advance($client, $sessionId);
        self::assertSame('353', $played['rule']);

        $step = $this->advance($client, $sessionId);
        self::assertSame('355.3', $step['rule']);
        self::assertSame('first_mode', $step['decidedBy']);
        self::assertSame('mode:0:0', $step['actionId']);
        self::assertSame(0, $step['detail']['mode']);

        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);
        $recorded = $decisions->findBy(['session' => $sessionId]);
        $modeLine = array_values(array_filter(
            $recorded,
            static fn (object $d): bool => $d->getRule() === '355.3',
        ));

        self::assertCount(1, $modeLine);
        self::assertSame('first_mode', $modeLine[0]->getDecidedBy());
        self::assertCount(2, $modeLine[0]->getAlternatives(), 'les deux modes, pris et décliné');

        // Le mode 0 (« return a friendly unit ») n'a qu'UNE candidate — l'unité amie —, donc la
        // 355.10.d.2 la pose sans demander et le sort est payé et Finalized dans le même pas. Ce
        // que le siège CPU a choisi se lit donc au motif de son pas, jamais à une attente de plus.
        $projection = $this->projection($client, $sessionId);
        self::assertSame(
            AwaitingKind::Reaction->value,
            $projection['awaiting']['kind'],
            'rule 355.10.d.2 : une cible unique n’est pas une question',
        );
    }

    /**
     * `mode:{stepIndex}:{rank}`, **composé depuis ce que l'attente sert** et jamais écrit à la main.
     *
     * @param array<string, mixed> $projection
     */
    private function modeActionId(array $projection, int $rank): string
    {
        $detail = $projection['awaiting']['detail'];

        self::assertContains(
            $rank,
            array_column($detail['modes'], 'rank'),
            'rule 355.3 : on ne compose que parmi ce que l’attente a servi',
        );

        return sprintf('mode:%d:%d', $detail['stepIndex'], $rank);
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
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertNotNull($body['data']['step'], 'un pas était attendu');

        return $body['data']['step'];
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

    /**
     * @return array{KernelBrowser, int}
     */
    private function game(bool $cpuSeatZero = false): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('mode-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('mode-%d-%d', $position, random_int(1, 999999999)))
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
            $seat = (new GameSessionSeat())->setPosition($position);

            if ($position === 0 && $cpuSeatZero) {
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
                $session->addSeat($seat);

                continue;
            }

            $seat->setController(SeatController::Human)->setUser($this->users[$position]);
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

        return [$client, (int) $session->getId()];
    }

    /**
     * Une unité de CHAQUE côté, et c'est ce qui rend les deux modes satisfaisables : le mode 0 vise
     * ami, le mode 1 vise ennemi (355.9.b). Sans les deux, `satisfiable()` `#par-mode` n'offrirait
     * la carte que si l'un d'eux tient, et le test ne mesurerait pas le choix.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-mode-http', 'Seat zero', 'Seat one', rngSeed: 909);

        $board->player(0)->hand->add($this->instance(0, self::SPELL, ZoneId::Hand));

        // 1 Energy + 1 Power Mind : deux runes, l'une épuisée, l'autre recyclée (164.2).
        for ($i = 0; $i < 2; $i++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }

        // UNE unité amie et DEUX ennemies, et le déséquilibre est le test : le mode 0 (« return a
        // friendly unit ») n'a qu'une candidate, donc la 355.10.d.2 la pose sans demander ; le
        // mode 1 (« give an enemy unit -2 ») en a deux, donc il OUVRE la question de la 355.5.
        // C'est ce qui rend les deux branches distinguables par ce qui se passe APRÈS le choix.
        $board->player(0)->base->add($this->instance(0, self::UNIT, ZoneId::Base));
        $board->player(1)->base->add($this->instance(1, self::UNIT, ZoneId::Base, 0));
        $board->player(1)->base->add($this->instance(1, self::UNIT, ZoneId::Base, 1));

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $this->tapEverything($board);

        return $board;
    }

    /**
     * 164.2 / 445.2.c — le siège a DÉJÀ tapé ses runes, comme un joueur le fait avant de poser :
     * ces tests-ci mesurent la 355.3 et non le paiement (`GameSessionTargetTest` `#deja-tape`).
     */
    private function tapEverything(Boardgame $board): void
    {
        $adds = new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));
        $power = 1;

        foreach ($board->player(0)->base->cards() as $card) {
            if ($card->cardId !== self::RUNE) {
                continue;
            }

            if ($power > 0) {
                $adds->recycle($board, 0, $card->instanceId, self::MIND);
                --$power;

                continue;
            }

            $adds->exhaust($board, 0, $card->instanceId, AddAbility::ruleGrantedRuneEnergy());
        }
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::SPELL, self::UNIT, self::RUNE];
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

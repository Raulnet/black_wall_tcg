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
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DeclinesOptionalCostsPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **383.3.a — le « *you may* » d'une capacité déclenchée, de bout en bout sur le chemin HTTP**
 * (task-52, tranche 1).
 *
 * ```
 * 383.3.a.   If a Triggered Ability contains an optional cost within instructions at the beginning
 *            of the effect …, the controller chooses whether to pay that cost.
 * 383.3.a.2. If they decline …, the Triggered Ability is removed from the chain and is considered
 *            to have not triggered.
 * ```
 *
 * <a id="la-question-est-sous-pay"></a>
 * ## Aucun dixième `AwaitingKind`, et c'est le ⚖️ n°1 de la task
 *
 * Ce que le siège voit est l'attente **`pay`** qu'il connaît depuis la 444 : même genre, même
 * `detail` (`{energy, power}`), et les mêmes `add:` pour taper une rune (444.2.c). Ce que la
 * tranche ajoute est **deux actions de plus dans la même offre** — `basecost:pay:{id}` et
 * `basecost:decline:{id}` —, donc un client qui imprime déjà une liste d'actions n'a **rien** à
 * distinguer. C'est le mouvement que la task-39 avait fait pour `choice` et la task-40 pour
 * `target` : une seconde source d'une attente existante, jamais une attente de plus.
 *
 * <a id="la-carte"></a>
 * ## `Icevale Archer` (unl-065-219), et c'est le seul cas atteignable du corpus
 *
 * « *When I attack, you may pay [1] to give a unit here -1 [M] this turn* » — un coût optionnel en
 * **ressources**, la seule forme que cette tranche ouvre (les autres sont refusées **par leur
 * nom**, `RiftboundEffectCompilerTest`). Sa jumelle `Mask Mother` (ven-094-166) entre dans la
 * couverture le même jour et **n'atteint pas ce chemin** : elle écoute sa propre défausse, et
 * `card_discarded` ne fait pas de *look-back* (`GameEvent::looksBack()` ne le concède qu'à
 * `permanent_killed`), donc sa capacité ne part jamais depuis le Trash.
 *
 * <a id="le-cycle"></a>
 * ## Ce que le fichier déroule
 *
 * | # | Ce qui se produit | Règle |
 * |---|---|---|
 * | 1 | le Cleanup pose les désignations et crie `gains_attacker_designation` | 323.2, 464.2.c.3 |
 * | 2 | la capacité part et la 383.3 pose son item **Pending** | 383.3 |
 * | 3 | le contrôleur désigne sa cible — l'étape **2** du Process of Play | 355.5.b, 355.8 |
 * | 4 | le moteur **ouvre** le coût optionnel — l'étape 3/4 | 383.3.a |
 * | 5 | le siège paie (`basecost:pay:`) ou décline (`basecost:decline:`) | 383.3.a, 383.3.a.2 |
 * | 6 | payé, la capacité se finalise, résout, et la Might baisse | 337.1, 340.1, 477.3 |
 *
 * <a id="non-executable"></a>
 * Ce fichier ne tourne **pas** sur l'hôte : il lui faut Postgres et le corpus en base
 * (`make db-test`). Voir le `CLAUDE.md` racine.
 */
final class GameSessionOptionalCostTest extends WebTestCase
{
    /** `Icevale Archer` — « When I attack, you may pay [1] to give a unit here -1 [M] this turn ». */
    private const ARCHER = 'unl-065-219';

    /** `Recruit (DE)` — une unité 1 Might **sans aucune capacité** : elle ne peuple que le plateau. */
    private const RECRUIT = 'ogn-271-298';

    /**
     * `Shipyard Skulker` — 3 Might, **aucun texte**, et c'est ce qui la met ici plutôt qu'un
     * Recruit : un `-1 [M]` sur une unité à 1 Might la fait mourir au Cleanup, donc le test
     * n'aurait plus de Might à lire et mesurerait une mort au lieu d'un modificateur.
     */
    private const TOUGH_ENEMY = 'ogn-175-298';

    /** Une rune de base : c'est elle que la 164.2.a épuise pour la seule Energy que ce coût demande. */
    private const RUNE = 'ogn-007-298';

    private const SMALL_SPELL = 'ogn-083-298';

    /**
     * **L'attente est `pay`, et son offre porte les DEUX réponses** — le ⚖️ n°1 vérifié à l'endroit
     * où un client le lirait.
     *
     * Trois assertions et trois choses distinctes : le genre n'est pas un dixième, le
     * reste-à-payer est celui que la 444 sert déjà, et les deux actions sont **composables** —
     * aucune ne porte de clef que le navigateur n'aurait pas.
     */
    public function test_the_optional_cost_is_asked_under_the_pay_awaiting(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $this->answerTheTarget($client, $sessionId);

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'aucun dixième genre');
        self::assertSame(0, $projection['awaiting']['seat'], '337.1 — le contrôleur de la capacité');
        self::assertSame(
            // task-172 — `answers` : le pool ne couvre pas, donc `pay` n'est pas offert (383.3.a,
            // une offre doit être vraie) et `decline` l'est toujours (383.3.a.2).
            ['energy' => 1, 'power' => [], 'answers' => ['decline']],
            $projection['awaiting']['detail'],
            '163.1 — le reste-à-payer, dans la forme que la 5.1.3 a installée',
        );
    }

    /**
     * **383.3.a.2 — décliner RETIRE la capacité**, donc rien ne résout et la Might ne bouge pas.
     *
     * C'est l'assertion qui distingue cette règle de la 444.2.a : renoncer à payer une **carte** la
     * rend à sa main (358.5), renoncer ici fait que la capacité « *n'a pas déclenché* » — il n'y a
     * rien à rendre, personne ne l'ayant jouée.
     */
    public function test_declining_removes_the_ability_without_resolving_it(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $item = $this->answerTheTarget($client, $sessionId);
        $mightBefore = $this->firstEnemyMight($client, $sessionId);

        $this->act($client, $sessionId, 'basecost:decline:' . $item);

        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], '383.3.a.2 — elle a quitté la Chain');
        self::assertSame(
            $mightBefore,
            $this->firstEnemyMight($client, $sessionId),
            '340.1 — rien n’a résolu, donc aucune Might ne bouge',
        );
    }

    /**
     * **383.3.a — payer finalise la capacité, qui résout et fait BAISSER la Might** (477.3.e.2).
     *
     * Le siège tape sa rune **pendant** l'attente (444.2.c), ce qui est exactement le chemin que la
     * sous-tranche 5.1.2 a ouvert pour la 444 : la question porte un reste-à-payer, jamais une
     * façon de le couvrir.
     */
    public function test_paying_finalises_the_ability_which_then_resolves(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $item = $this->answerTheTarget($client, $sessionId);
        $mightBefore = $this->firstEnemyMight($client, $sessionId);

        // 164.2.a — une rune épuisée donne 1 Energy, et l'offre le propose parce que la 444.2.c
        // laisse taper « *at any time that they are instructed to Pay resources* ».
        $this->act($client, $sessionId, 'add:exhaust:p0:' . self::RUNE . ':0');

        self::assertSame(
            // task-172 — la rune tapée couvre : `pay` entre dans l'offre, donc dans `answers`.
            ['energy' => 0, 'power' => [], 'answers' => ['pay', 'decline']],
            $this->projection($client, $sessionId)['awaiting']['detail'],
            'le reste-à-payer est descendu à zéro',
        );

        $this->act($client, $sessionId, 'basecost:pay:' . $item);

        $finalised = $this->advanceUntil($client, $sessionId, 'chain:finalize_ability');
        self::assertNotNull($finalised, '337.1 — le coût payé, elle se finalise');

        $resolved = $this->advanceUntil($client, $sessionId, 'chain:resolve_ability');
        self::assertNotNull($resolved, '340.1 — et elle résout');

        // La Might se lit **au pas qui suit la résolution** et jamais après un drain complet : le
        // Combat continue derrière, et ses dégâts tueraient l'unité qu'on mesure — le test dirait
        // alors une mort là où il annonce un modificateur.
        self::assertSame(
            $mightBefore - 1,
            $this->firstEnemyMight($client, $sessionId),
            '477.3.e.2 — la baisse de Might que cette capacité applique',
        );
    }

    /**
     * **Le plateau porte l'arrêt, et il dit LEQUEL des quatre** (schéma 1.27).
     *
     * `suspended.stage` est la seule chose qui distingue cet arrêt d'un coût de base (383.3.b) ou
     * d'une résolution suspendue (419.3) : les quatre écrivent le **même** objet — même item, même
     * siège, même compte dû. Une partie reprise ici sans ce champ verrait le moteur finaliser
     * **gratuitement** une capacité dont personne n'a dit s'il la payait.
     */
    public function test_the_snapshot_says_which_of_the_four_stops_is_open(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $this->answerTheTarget($client, $sessionId);

        // Schéma 1.49 — le snapshot porte une PILE, dont la TÊTE est la question ouverte
        // ({@see \App\Plugin\Riftbound\Game\Play\Continuations} `#la-tete`).
        $continuations = $this->state($client, $sessionId)['continuations'];

        self::assertIsArray($continuations);
        self::assertCount(1, $continuations, 'une seule frame : rien n’a empilé');
        $suspended = $continuations[0];
        self::assertIsArray($suspended);
        self::assertSame('resolution', $suspended['kind']);
        self::assertSame(SuspensionStage::OptionalCost->value, $suspended['stage']);
        self::assertSame(0, $suspended['seatIndex']);
    }

    /**
     * **Un siège CPU décline, et le journal NOMME ce qui a répondu** — la moitié « répondeur » du
     * contrat des deux moitiés, livrée dans le même commit que le chemin humain.
     *
     * Deux choses, et la seconde est ce qui rend l'aveu mesurable : `decided_by` porte la politique
     * (et non `only_legal_action`, puisque taper une rune restait offert), et `alternatives` porte
     * **les deux** `basecost:` — donc une mesure distingue après coup « il ne pouvait pas payer » de
     * « il a choisi de ne pas payer », ce que la task-12 a donné à `pass_always`.
     */
    public function test_a_cpu_seat_declines_and_the_journal_names_the_policy(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [1]);

        $step = $this->advanceUntil($client, $sessionId, 'basecost:decline:');

        self::assertNotNull($step, 'le siège CPU a répondu au « you may »');
        self::assertSame('383.3.a.2', $step['rule']);
        self::assertSame(DeclinesOptionalCostsPolicy::NAME, $step['decidedBy']);
        self::assertTrue($step['detail']['withdrawn'], '383.3.a.2 — la capacité a quitté la Chain');

        $alternatives = array_column($this->journalEntryFor($client, $sessionId, $step), 'id');

        self::assertContains('basecost:decline:p0:' . self::ARCHER . ':91', $alternatives);

        // **L'offre est VRAIE des deux côtés**, et c'est ce que ces deux assertions mesurent
        // ensemble : `pay` n'y est PAS — le pool de ce siège est vide et rien ne l'a rempli
        // ({@see \App\Plugin\Riftbound\Service\GameSetup\PendingOptionalCost}
        // `#couvert-nest-pas-paye`) —, mais **taper restait offert** (444.2.c). C'est pour ça que
        // `decided_by` porte la politique et non `only_legal_action` : il restait un geste à faire,
        // et ce siège ne le fait pas parce que sa politique ne paie jamais.
        self::assertNotContains(
            'basecost:pay:p0:' . self::ARCHER . ':91',
            $alternatives,
            '383.3.a — le pool ne couvre pas, donc payer n’est pas offert',
        );
        self::assertContains(
            'add:exhaust:p0:' . self::RUNE . ':0',
            $alternatives,
            '444.2.c — et le tap qu’il a décliné est dans la liste',
        );
    }

    /**
     * Répond à la question de la 355.5.b et rend l'`instanceId` de la source, que les deux actions
     * `basecost:` portent.
     */
    private function answerTheTarget(KernelBrowser $client, int $sessionId): string
    {
        $awaiting = $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Target->value);

        /** @var array{stepIndex: int, source: array{instanceId: string}, candidates: list<array{instanceId: string}>} $detail */
        $detail = $awaiting['detail'];

        // La cible est la PREMIÈRE candidate ennemie : l'archer se vise lui-même sans peine (aucun
        // filtre de contrôleur), et un test qui baisserait SA Might ne dirait rien de la 359.3.f.1.
        $this->act($client, $sessionId, sprintf(
            'target:%d:%s',
            $detail['stepIndex'],
            $this->firstEnemyInstance($client, $sessionId),
        ));

        // 383.3.a — le pas qui OUVRE la question est un pas du moteur, comme celui de la 383.3.b.1 :
        // personne n'a choisi, donc aucune ligne de journal.
        $this->advance($client, $sessionId);

        return $detail['source']['instanceId'];
    }

    private function firstEnemyInstance(KernelBrowser $client, int $sessionId): string
    {
        foreach ($this->projection($client, $sessionId)['battlefields'][0]['units'] as $unit) {
            if ($unit['controller'] === 1) {
                return (string) $unit['instanceId'];
            }
        }

        self::fail('le plateau monté ne porte aucune unité ennemie');
    }

    private function firstEnemyMight(KernelBrowser $client, int $sessionId): int
    {
        foreach ($this->projection($client, $sessionId)['battlefields'][0]['units'] as $unit) {
            if ($unit['controller'] === 1) {
                return (int) $unit['might'];
            }
        }

        self::fail('le plateau monté ne porte aucune unité ennemie');
    }

    /**
     * Les `alternatives` consignées pour ce pas — la liste que `POST /action` aurait vérifiée.
     *
     * @param array<string, mixed> $step
     *
     * @return list<array<string, mixed>>
     */
    private function journalEntryFor(KernelBrowser $client, int $sessionId, array $step): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: list<array<string, mixed>>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        foreach ($payload['data'] as $decision) {
            if (($decision['actionId'] ?? null) === $step['actionId']) {
                /** @var list<array<string, mixed>> $alternatives */
                $alternatives = $decision['alternatives'];

                return $alternatives;
            }
        }

        self::fail('la décision n’a pas été consignée');
    }

    /**
     * @return array<string, mixed>
     */
    private function act(KernelBrowser $client, int $sessionId, string $actionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId);

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload;
    }

    /**
     * UN pas, jamais une rafale — la boucle de `loop.js`.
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
     * Avance jusqu'au pas dont l'identifiant commence par ce préfixe, ou `null`.
     *
     * @return array<string, mixed>|null
     */
    private function advanceUntil(KernelBrowser $client, int $sessionId, string $prefix): ?array
    {
        for ($i = 0; $i < 40; $i++) {
            $step = $this->advance($client, $sessionId);
            if ($step === null) {
                return null;
            }
            if (str_starts_with((string) ($step['actionId'] ?? ''), $prefix)) {
                return $step;
            }
        }

        return null;
    }

    /**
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
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{projection: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['projection'];
    }

    /**
     * Le snapshot BRUT — la seule façon de lire `suspended`, que la projection ne sert pas.
     *
     * @return array<string, mixed>
     */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{state: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['state'];
    }

    /**
     * @return array<string, mixed>
     */
    private function stateAndProjection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array<string, mixed>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data'];
    }

    /**
     * Le plateau du Combat, monté à la main **avant** lui : l'archer conteste un Battlefield que le
     * siège 1 tient avec deux Recruits, donc le Cleanup posera les désignations et criera.
     *
     * Les runes sont à la **Base** du siège 0 : c'est là que la 164.2 les prend, et l'offre de la
     * 444.2.c les propose pendant l'attente.
     */
    private function attackBoard(): Boardgame
    {
        $board = Boardgame::newDuel('m-optional-cost', 'Seat zero', 'Seat one', rngSeed: 4242);

        // 413.1.a — sans Main Deck, la moindre pioche ferait un Burn Out (431) et le fichier
        // mesurerait autre chose que ce qu'il annonce.
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SMALL_SPELL, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::SMALL_SPELL, ZoneId::MainDeck, 40 + $i));
        }

        for ($i = 0; $i < 4; $i++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }

        $contested = new Battlefield($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 90), controllerIndex: 1);
        $contested->units->add($this->instance(0, self::ARCHER, ZoneId::Battlefield, 91));
        $contested->units->add($this->instance(1, self::TOUGH_ENEMY, ZoneId::Battlefield, 100));
        $contested->units->add($this->instance(1, self::TOUGH_ENEMY, ZoneId::Battlefield, 101));
        $contested->applyContested(0);

        $far = new Battlefield($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 93), controllerIndex: 1);

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([$contested, $far]);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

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
            ->setEmail(sprintf('optcost-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('optcost-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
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

        $client->loginUser($user);

        return [$client, (int) $session->getId()];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::ARCHER, self::RECRUIT, self::TOUGH_ENEMY, self::RUNE, self::SMALL_SPELL];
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

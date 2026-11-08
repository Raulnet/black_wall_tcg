<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DeclinesOptionalCostsPolicy;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundReplacementChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **371.2 / 371.2.a — la question d'un Replacement OPTIONNEL, par le vrai chemin de session**
 * (task-160, `The Boss` : « *When a buffed unit you control would die, you may pay [A] and exhaust
 * me to spend its buff and recall it exhausted instead* »).
 *
 * Le plateau : une unité buffée du siège 0 attaque un Battlefield que tient une unité à 3 Might ;
 * elle meurt au Combat. Le pas du Combat rencontre le Replacement, s'ARRÊTE, et la question est
 * posée au siège 0 ; la réponse retenue, le MÊME pas est rejoué
 * (`ReplacementChoices` `#rejouer-le-pas`).
 */
final class GameSessionOptionalReplacementTest extends WebTestCase
{
    private const THE_BOSS = 'ogn-269-298';

    /** `Recruit (DE)` — 1 Might, sans texte. Buffée : 2 Might. */
    private const RECRUIT = 'ogn-271-298';

    /** `Shipyard Skulker` — 3 Might, sans texte. */
    private const TOUGH_ENEMY = 'ogn-175-298';

    private const RUNE = 'ogn-007-298';

    private const SMALL_SPELL = 'ogn-083-298';

    private const DOOMED = 'p0:ogn-271-298:91';

    public function test_the_combat_stops_and_asks_the_bosss_controller(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), [0]);

        $awaiting = $this->advanceUntilReplacement($client, $sessionId);

        self::assertSame('choice', $awaiting['kind']);
        self::assertSame(0, $awaiting['seat'], 'rule 374 : le contrôleur de la source');
        self::assertSame('371.2.a', $awaiting['rule']);
        self::assertSame(self::DOOMED, $awaiting['detail']['replacement']['instanceId']);
        self::assertTrue($awaiting['detail']['replacement']['cost']['exhaustsSource'], 'rule 415');
        self::assertSame(1, $awaiting['detail']['replacement']['cost']['anyPower'], 'rule 135.2.e.5');
        // task-172 — le pool est vide au Combat : `accept` n'est pas offert (une offre doit être vraie),
        // `decline` l'est toujours, et `answers` le dit sans servir aucun identifiant (ADR 0101).
        self::assertSame(['decline'], $awaiting['detail']['answers']);
        self::assertTrue(
            $this->onTheBattlefield($client, $sessionId, self::DOOMED),
            'rule 370.1.c : le pas a été abandonné, rien n’est mort',
        );
    }

    public function test_declining_replays_the_combat_and_the_unit_dies(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), [0]);
        $this->advanceUntilReplacement($client, $sessionId);

        $this->act($client, $sessionId, RiftboundReplacementChoice::declineActionId(self::DOOMED));
        $this->advanceUntilGone($client, $sessionId);

        self::assertContains(self::DOOMED, $this->zone($client, $sessionId, 'trash'), 'rule 371.2 : décliné');
    }

    public function test_accepting_after_a_tap_recalls_the_unit_exhausted_and_exhausts_the_boss(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), [0]);
        $this->advanceUntilReplacement($client, $sessionId);

        // 445.2.c — le pool est vide au Combat : le contrôleur tape une rune pendant l'attente.
        $this->act($client, $sessionId, RiftboundTurnActions::actionId('recycle', 'p0:' . self::RUNE . ':0'));
        self::assertSame(
            ['accept', 'decline'],
            $this->projection($client, $sessionId)['awaiting']['detail']['answers'],
            'task-172 — la rune tapée couvre : `accept` entre dans l’offre, donc dans `answers`',
        );
        $this->act($client, $sessionId, RiftboundReplacementChoice::acceptActionId(self::DOOMED));
        $this->advanceUntilGone($client, $sessionId);

        $state = $this->state($client, $sessionId);
        $base = $this->cardsIn($state['players'][0]['base']);
        self::assertArrayHasKey(self::DOOMED, $base, 'rule 457 : rappelée');
        self::assertTrue($base[self::DOOMED]['exhausted'], 'rule 415');
        self::assertNotContains(self::DOOMED, $this->zone($client, $sessionId, 'trash'));
        $legend = $this->cardsIn($state['players'][0]['legendZone']);
        self::assertTrue($legend['p0:' . self::THE_BOSS . ':0']['exhausted'], 'rule 415 : « and exhaust me »');
    }

    public function test_a_cpu_seat_declines_and_the_journal_names_the_policy(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(), []);

        $asked = false;
        for ($i = 0; $i < 60 && $this->onTheBattlefield($client, $sessionId, self::DOOMED); ++$i) {
            $step = $this->advance($client, $sessionId);
            $asked = $asked || str_starts_with((string) ($step['actionId'] ?? ''), RiftboundReplacementChoice::PREFIX . ':ask:');
        }

        self::assertTrue($asked, 'rule 371.2.a : la question est posée au siège CPU aussi');
        self::assertContains(self::DOOMED, $this->zone($client, $sessionId, 'trash'));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $decision = $entityManager->getRepository(SessionDecision::class)->findOneBy([
            'session' => $sessionId,
            'actionId' => RiftboundReplacementChoice::declineActionId(self::DOOMED),
        ]);
        self::assertNotNull($decision, 'le journal consigne la réponse');
        self::assertSame(DeclinesOptionalCostsPolicy::NAME, $decision->getDecidedBy(), 'ADR 0065 : l’aveu est nommé');
    }

    public function test_an_exhausted_boss_asks_nothing(): void
    {
        $board = $this->combatBoard();
        $board->player(0)->legendZone->find('p0:' . self::THE_BOSS . ':0')?->setExhausted(true);
        [$client, $sessionId] = $this->game($board, [0]);

        for ($i = 0; $i < 60 && $this->onTheBattlefield($client, $sessionId, self::DOOMED); ++$i) {
            self::assertNotSame('371.2.a', $this->projection($client, $sessionId)['awaiting']['rule'] ?? null);
            $this->advance($client, $sessionId);
        }

        self::assertContains(self::DOOMED, $this->zone($client, $sessionId, 'trash'), 'rule 415 : rien ne pourrait payer');
    }

    /**
     * **372 (task-175) — deux Replacements sur la même mort : la question d'ORDRE au contrôleur de
     * l'objet.** `Tactical Retreat` (obligatoire, retardé) et `The Boss` (optionnel) : une candidate
     * par Replacement (`choice:0:{clef}`), l'optionnel servi seulement quand le pool le couvre, et
     * aucun `decline` puisqu'un obligatoire est là.
     */
    public function test_two_replacements_ask_the_controller_of_the_unit_which_applies(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(retreat: true), [0]);
        $awaiting = $this->advanceUntilReplacement($client, $sessionId);

        self::assertSame('372', $awaiting['rule']);
        self::assertSame(0, $awaiting['stepIndex'] ?? $awaiting['detail']['stepIndex']);
        self::assertSame(['d:0'], array_column($awaiting['detail']['candidates'], 'instanceId'), 'le pool est vide : The Boss attend un tap');
        self::assertSame('unl-175-219', $awaiting['detail']['candidates'][0]['cardId'], 'la carte qui a posé l’entrée, rendue en face');
        self::assertArrayNotHasKey('answers', $awaiting['detail'], 'aucun `decline` : un obligatoire est là');

        $this->act($client, $sessionId, RiftboundTurnActions::actionId('recycle', 'p0:' . self::RUNE . ':0'));
        self::assertSame(
            ['d:0', 'p0:' . self::THE_BOSS . ':0'],
            array_column($this->projection($client, $sessionId)['awaiting']['detail']['candidates'], 'instanceId'),
            'la rune tapée couvre : The Boss entre dans l’offre',
        );

        $this->act($client, $sessionId, RiftboundChoiceActions::actionId(0, 'd:0'));
        $this->advanceUntilGone($client, $sessionId);

        $state = $this->state($client, $sessionId);
        self::assertArrayHasKey(self::DOOMED, $this->cardsIn($state['players'][0]['base']), 'rule 457 : la Retraite');
        self::assertFalse($this->cardsIn($state['players'][0]['legendZone'])['p0:' . self::THE_BOSS . ':0']['exhausted'], 'rule 372 : The Boss ne s’est pas appliqué');
    }

    public function test_the_controller_may_choose_the_optional_one(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(retreat: true), [0]);
        $this->advanceUntilReplacement($client, $sessionId);

        $this->act($client, $sessionId, RiftboundTurnActions::actionId('recycle', 'p0:' . self::RUNE . ':0'));
        $this->act($client, $sessionId, RiftboundChoiceActions::actionId(0, 'p0:' . self::THE_BOSS . ':0'));
        $this->advanceUntilGone($client, $sessionId);

        $state = $this->state($client, $sessionId);
        self::assertTrue($this->cardsIn($state['players'][0]['base'])[self::DOOMED]['exhausted'], 'rule 415 : The Boss');
        self::assertTrue($this->cardsIn($state['players'][0]['legendZone'])['p0:' . self::THE_BOSS . ':0']['exhausted']);
        self::assertCount(1, $state['delayedAbilities'] ?? [], 'rule 371.2.b : la Retraite n’a pas servi');
    }

    public function test_a_cpu_seat_applies_the_first_served_replacement(): void
    {
        [$client, $sessionId] = $this->game($this->combatBoard(retreat: true), []);

        for ($i = 0; $i < 60 && $this->onTheBattlefield($client, $sessionId, self::DOOMED); ++$i) {
            $this->advance($client, $sessionId);
        }

        self::assertArrayHasKey(self::DOOMED, $this->cardsIn($this->state($client, $sessionId)['players'][0]['base']));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $decision = $entityManager->getRepository(SessionDecision::class)->findOneBy([
            'session' => $sessionId,
            'actionId' => RiftboundChoiceActions::actionId(0, 'd:0'),
        ]);
        self::assertNotNull($decision, 'le journal consigne la réponse');
        self::assertSame(RiftboundReplacementChoice::ORDER_POLICY, $decision->getDecidedBy(), 'ADR 0065 : l’aveu est nommé');
    }

    /** @return array<string, mixed> */
    private function advanceUntilReplacement(KernelBrowser $client, int $sessionId): array
    {
        for ($i = 0; $i < 60; ++$i) {
            $awaiting = $this->projection($client, $sessionId)['awaiting'];
            if (in_array($awaiting['rule'] ?? null, ['371.2.a', '372'], true)) {
                /** @var array<string, mixed> $awaiting */
                return $awaiting;
            }

            $this->advance($client, $sessionId);
        }

        self::fail('La question du Replacement n’a jamais été posée.');
    }

    private function advanceUntilGone(KernelBrowser $client, int $sessionId): void
    {
        for ($i = 0; $i < 60 && $this->onTheBattlefield($client, $sessionId, self::DOOMED); ++$i) {
            $this->advance($client, $sessionId);
        }
    }

    private function onTheBattlefield(KernelBrowser $client, int $sessionId, string $instanceId): bool
    {
        $state = $this->state($client, $sessionId);

        return array_key_exists($instanceId, $this->cardsIn($state['battlefields'][0]['units']));
    }

    /** @return list<string> */
    private function zone(KernelBrowser $client, int $sessionId, string $zone): array
    {
        return array_keys($this->cardsIn($this->state($client, $sessionId)['players'][0][$zone]));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function cardsIn(mixed $zone): array
    {
        $cards = [];
        foreach ((is_array($zone) ? ($zone['cards'] ?? $zone) : []) as $card) {
            if (is_array($card) && is_string($card['instanceId'] ?? null)) {
                $cards[$card['instanceId']] = $card;
            }
        }

        return $cards;
    }

    /** @return array<string, mixed> */
    private function act(KernelBrowser $client, int $sessionId, string $actionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId . ' ' . $client->getResponse()->getContent());

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload;
    }

    /** @return array<string, mixed>|null */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful((string) $client->getResponse()->getContent());

        /** @var array{data: array{step: array<string, mixed>|null}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['step'];
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{projection: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['projection'];
    }

    /** @return array<string, mixed> */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{state: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['state'];
    }

    /** @return array<string, mixed> */
    private function stateAndProjection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array<string, mixed>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data'];
    }

    /**
     * Le siège 0 conteste un Battlefield que le siège 1 tient avec une unité à 3 Might ; son unité
     * buffée (2 Might) y mourra. `The Boss` est prêt dans sa Legend Zone, quatre runes à sa Base.
     */
    private function combatBoard(bool $retreat = false): Boardgame
    {
        $board = Boardgame::newDuel('m-optional-replacement', 'Seat zero', 'Seat one', rngSeed: 160);

        for ($i = 0; $i < 8; ++$i) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SMALL_SPELL, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::SMALL_SPELL, ZoneId::MainDeck, 40 + $i));
        }

        for ($i = 0; $i < 4; ++$i) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }

        $board->player(0)->legendZone->add($this->instance(0, self::THE_BOSS, ZoneId::LegendZone));

        $doomed = $this->instance(0, self::RECRUIT, ZoneId::Battlefield, 91);
        $doomed->placeBuff();
        $contested = new Battlefield($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 90), controllerIndex: 1);
        $contested->units->add($doomed);
        $contested->units->add($this->instance(1, self::TOUGH_ENEMY, ZoneId::Battlefield, 100));
        $contested->applyContested(0);

        $far = new Battlefield($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 93), controllerIndex: 1);

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([$contested, $far]);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        if ($retreat) {
            // `Tactical Retreat` (unl-175-219) déjà résolu sur l'unité : son entrée retardée, rang 1.
            $board->addDelayedAbility(0, new EffectAddress('unl-175-219', AbilitySection::RulesText), 1, DelayedWindow::ThisTurn, DelayedQuantifier::First, $doomed->instanceId);
        }

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    /**
     * @param list<int> $humanSeats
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
            ->setEmail(sprintf('replace-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('replace-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();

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

        $client->loginUser($user);

        return [$client, (int) $session->getId()];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::THE_BOSS, self::RECRUIT, self::TOUGH_ENEMY, self::RUNE, self::SMALL_SPELL];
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

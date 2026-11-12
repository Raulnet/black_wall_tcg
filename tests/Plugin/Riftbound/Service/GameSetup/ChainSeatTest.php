<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionDraw;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingReport;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainFallbackMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\ChainMainPhaseArbiter;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Plugin\Riftbound\Service\GameSetup\UnseededDraw;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * E3/3.7 — `chain:{profil}` résolu, la chaîne sur le chemin réel d'une partie, son repli nommé, et le défaut qui ne
 * bouge pas (⚖️ E3-1).
 *
 * Azir / Viktor (Utrecht Rq 1 et 2) ont un Playbook v2 et un index : c'est la chaîne en vrai. Lux / Garen n'ont ni
 * l'un ni l'autre : `chain:uniform` s'y replie à la résolution, et c'est le repli nommé en vrai.
 */
final class ChainSeatTest extends KernelTestCase
{
    private const DECKS = '/src/Plugin/Riftbound/Resources/Decks/';

    private const CHAIN = RiftboundSeatPolicyResolver::CHAIN . 'uniform';

    private const FALLBACK = ChainFallbackMainPhasePolicy::PREFIX . 'uniform';

    /** Assez de pas pour que le siège de la chaîne décide plusieurs Main Phases, pas une partie entière. */
    private const REAL_STEPS = 160;

    private const SEED = 21;

    public function test_chain_uniform_is_resolved_and_keeps_the_other_kinds_of_deck_plan(): void
    {
        $game = $this->game();
        $this->entityManager()->beginTransaction();

        try {
            [$azir] = $this->import($game, 'utrecht_rq_1_azir', 'utrecht_rq_2_viktor');
            $chained = $this->resolver()->resolve(self::CHAIN, $azir, 0, true, 7);
            $plan = $this->resolver()->resolve(RiftboundSeatPolicyResolver::DEFAULT, $azir, 0, true);
        } finally {
            $this->entityManager()->rollback();
            $this->entityManager()->clear();
        }

        self::assertInstanceOf(ChainMainPhasePolicy::class, $chained->mainPhase);
        self::assertSame(self::CHAIN, $chained->mainPhase->name());
        self::assertSame('uniform', $chained->chain?->weights->profile);
        self::assertSame(self::FALLBACK, $chained->chain->fallback->name());
        foreach ([AwaitingKind::Mulligan, AwaitingKind::Pay, AwaitingKind::Reaction, AwaitingKind::Showdown,
            AwaitingKind::Target, AwaitingKind::Choice, AwaitingKind::OrderTriggers] as $kind) {
            self::assertSame($plan->policyFor($kind)?->name(), $chained->policyFor($kind)?->name(), $kind->value);
        }
        self::assertSame($plan->lookahead, $chained->lookahead);
        self::assertSame($plan->planDetail(), $chained->planDetail());
        self::assertNull($plan->chain, 'deck_plan ne porte rien de la chaîne');
    }

    public function test_a_deck_without_a_playbook_v2_falls_back_on_a_named_policy(): void
    {
        $game = $this->game();
        $this->entityManager()->beginTransaction();

        try {
            [$lux] = $this->import($game, 'lux_proving_grounds', 'garen_proving_grounds');
            $resolved = $this->resolver()->resolve(self::CHAIN, $lux, 0, true, 7);
        } finally {
            $this->entityManager()->rollback();
            $this->entityManager()->clear();
        }

        self::assertInstanceOf(ChainFallbackMainPhasePolicy::class, $resolved->mainPhase);
        self::assertSame(self::FALLBACK, $resolved->mainPhase->name());
        self::assertSame(ChainFallbackMainPhasePolicy::NO_PLAYBOOK_V2, $resolved->mainPhase->reason());
    }

    /** `RiftboundSeatPolicyResolver` `#le-tirage` — sans graine, la première option, et le recours le dit. */
    public function test_without_a_seed_the_draw_takes_the_first_option_and_says_so(): void
    {
        $draw = new DecisionDraw(new UnseededDraw());

        self::assertSame('opt-a', $draw->pick(['opt-a', 'opt-b', 'opt-c'], 12));
        self::assertSame(DecisionDraw::FIRST_WITHOUT_SEED, $draw->mode(12));
    }

    public function test_an_unknown_profile_behind_the_prefix_is_refused(): void
    {
        $this->expectException(MulliganPolicyViolationException::class);

        $this->resolver()->resolve(RiftboundSeatPolicyResolver::CHAIN . 'inconnu', null, 0, true);
    }

    /** ⚖️ E3-1 — offert, jamais le défaut. */
    public function test_the_chain_is_offered_and_the_default_does_not_change(): void
    {
        $setup = static::getContainer()->get(RiftboundSessionSetup::class);
        \assert($setup instanceof RiftboundSessionSetup);
        $ids = array_map(static fn ($offered): string => $offered->id, $setup->seatBehaviours());

        self::assertContains(self::CHAIN, $ids);
        self::assertNotContains(RiftboundSeatPolicyResolver::CHAIN . 'inconnu', $ids);
        self::assertSame(RiftboundSeatPolicyResolver::DEFAULT, $setup->defaultSeatBehaviour());
    }

    /**
     * Le chemin réel, Azir sous la chaîne contre Viktor sous `deck_plan` : chaque Main Phase décidée par la chaîne
     * porte `detail.chain` et `detail.versions`, aucune décision du siège `deck_plan` n'en porte (⚖️ E3-10) ; et la
     * décision se rejoue sur le snapshot qu'elle a lu, sans que le plateau ait compté de tirage.
     */
    public function test_the_chain_plays_for_real_and_journals_its_trace_and_versions(): void
    {
        ini_set('memory_limit', '1536M');
        $game = $this->game();
        $this->entityManager()->beginTransaction();

        try {
            [$azir, $viktor] = $this->import($game, 'utrecht_rq_1_azir', 'utrecht_rq_2_viktor');
            $session = $this->playForReal($game, $azir, $viktor);
            $decisions = $this->decisions($session);
            $chained = $this->assertTheJournal($decisions);
            $this->assertTheDecisionReplays($session, $chained);
        } finally {
            $this->entityManager()->rollback();
            $this->entityManager()->clear();
        }
    }

    /** Le repli nommé en vrai : Lux n'a pas de Playbook v2, la Main Phase est celle de `deck_plan` sous un nom. */
    public function test_the_named_fallback_plays_for_real_on_lux(): void
    {
        $game = $this->game();
        $this->entityManager()->beginTransaction();

        try {
            [$lux, $garen] = $this->import($game, 'lux_proving_grounds', 'garen_proving_grounds');
            $decisions = $this->decisions($this->playForReal($game, $lux, $garen));
        } finally {
            $this->entityManager()->rollback();
            $this->entityManager()->clear();
        }

        $named = array_filter(
            $decisions,
            static fn (SessionDecision $decision): bool => $decision->getDecidedBy() === self::FALLBACK,
        );
        self::assertNotSame([], $named, 'le siège de la chaîne a décidé au moins une Main Phase');
        foreach ($decisions as $decision) {
            self::assertArrayNotHasKey('versions', $decision->getDetail(), 'rien n\'a été lu');
            self::assertArrayNotHasKey('chain', $decision->getDetail());
            self::assertNotSame(self::CHAIN, $decision->getDecidedBy());
        }
        foreach ($named as $decision) {
            self::assertSame(0, $decision->getSeatIndex());
            self::assertSame(ChainFallbackMainPhasePolicy::NO_PLAYBOOK_V2, $decision->getDetail()['chain_fallback']);
        }
    }

    /**
     * @param list<SessionDecision> $decisions
     */
    private function assertTheJournal(array $decisions): SessionDecision
    {
        $first = null;
        foreach ($decisions as $decision) {
            $detail = $decision->getDetail();
            $mainPhase = $decision->getKind() === AwaitingKind::Discretionary->value
                && \count($decision->getAlternatives()) > 1;
            if ($decision->getSeatIndex() === 1 || !$mainPhase) {
                self::assertArrayNotHasKey('versions', $detail, 'seule la chaîne écrit ses versions');
                self::assertArrayNotHasKey('chain', $detail);
                self::assertArrayNotHasKey('copies', $detail);
                continue;
            }
            // E3/3.7.1 — un tap qui poursuit un paiement, ou le jeu qui le conclut : la décision est engagée, aucune vue.
            if (\array_key_exists('committed_by', $detail)) {
                self::assertArrayNotHasKey('chain', $detail);
                self::assertArrayNotHasKey('versions', $detail);
                self::assertArrayNotHasKey('copies', $detail);
                continue;
            }
            self::assertArrayHasKey('chain', $detail, (string) $decision->getDecidedBy());
            self::assertArrayHasKey('versions', $detail);
            // E3/3.5.1 — le budget de copies de la vue, et la raison seulement quand il est atteint.
            self::assertArrayHasKey('copies', $detail);
            self::assertSame(
                null !== $detail['copies']['exhausted_at'],
                str_contains((string) json_encode($detail['chain']), 'search_budget_exhausted'),
            );
            self::assertSame(['slug' => 'utrecht_rq_1_azir'], array_intersect_key(
                (array) $detail['versions']['playbook'],
                ['slug' => true],
            ));
            if ($decision->getDecidedBy() !== self::CHAIN) {
                continue;
            }
            // E3/2.12.1 (ADR 0175) — la chaîne ne décide jamais un geste de rune, et sa trace compte ceux qu'elle écarte.
            self::assertStringStartsNotWith('add:', $decision->getActionId());
            self::assertArrayHasKey(GroupingReport::RUNE_GESTURES, $detail['chain']['excluded']);
            $first ??= $decision;
        }

        self::assertInstanceOf(SessionDecision::class, $first, 'la chaîne a décidé au moins une Main Phase');

        return $first;
    }

    /** `RiftboundSeatPolicyResolver` `#le-tirage` — la même vue, la même trace, et aucun tirage au plateau. */
    private function assertTheDecisionReplays(GameSession $session, SessionDecision $decision): void
    {
        $written = $decision->getSnapshot();
        self::assertInstanceOf(GameSnapshot::class, $written);
        $read = $this->snapshotAt($session, $written->getSequence() - 1);
        $board = Boardgame::fromArray($read->getState());
        $offers = $this->service(RiftboundSeatOffer::class);
        $offer = $this->service(MainPhaseViewFactory::class)
            ->build(0, $offers->legalActions($offers->of($board, 0)), $board);
        $profile = $this->resolver()->resolve(
            self::CHAIN,
            $session->getSeat(0)?->getDeck(),
            0,
            0 === $board->firstPlayerIndex(),
            $board->rngSeed,
        );
        self::assertInstanceOf(ChainMainPhasePolicy::class, $profile->mainPhase);
        self::assertNotNull($profile->chain);

        $replayed = $this->service(ChainMainPhaseArbiter::class)
            ->decide($session, $read, $offer, $profile->mainPhase, $profile->chain);

        self::assertSame(self::CHAIN, $replayed->decidedBy);
        self::assertSame(self::json($decision->getDetail()['chain']), self::json($replayed->detail['chain']));
        self::assertSame(self::json($decision->getDetail()['versions']), self::json($replayed->detail['versions']));
        $counts = array_keys((array) ($written->getState()['rngOperationCounts'] ?? []));
        self::assertSame([], array_filter($counts, static fn ($k): bool => str_starts_with((string) $k, 'decision_')));
    }

    private static function json(mixed $value): string
    {
        return (string) json_encode(json_decode((string) json_encode($value), true));
    }

    private function snapshotAt(GameSession $session, int $sequence): GameSnapshot
    {
        foreach ($session->getSnapshots() as $snapshot) {
            if ($snapshot->getSequence() === $sequence) {
                return $snapshot;
            }
        }

        self::fail(sprintf('no snapshot %d', $sequence));
    }

    /**
     * @return list<SessionDecision>
     */
    private function decisions(GameSession $session): array
    {
        $this->entityManager()->flush();

        return $this->entityManager()->getRepository(SessionDecision::class)->findBy(
            ['session' => $session],
            ['id' => 'ASC'],
        );
    }

    private function playForReal(Game $game, Deck $chain, Deck $plan): GameSession
    {
        $start = $this->service(RiftboundStartGameSession::class);
        $play = $this->service(GameSessionPlayService::class);
        $session = $start->start($game, [
            0 => SeatRequest::cpu(0, self::CHAIN, $chain, 'Seat zero'),
            1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::DEFAULT, $plan, 'Seat one'),
        ], self::SEED, sprintf('chain-seat:%s', uniqid()))->session;

        for ($steps = 0; $steps < self::REAL_STEPS && $play->advance($session) !== null; ++$steps) {
        }

        return $session;
    }

    /**
     * @return array{Deck, Deck}
     */
    private function import(Game $game, string $deckOne, string $deckTwo): array
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $root = $projectDir . self::DECKS;
        $report = $this->service(RiftboundDeckImporter::class)
            ->import([$root . $deckOne . '.txt', $root . $deckTwo . '.txt'], $game);
        self::assertSame([], $report->failures, 'les deux listes du corpus se lisent');
        $this->entityManager()->flush();

        $decks = [];
        foreach ([$deckOne, $deckTwo] as $slug) {
            $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy([
                'game' => $game,
                'name' => (new RiftboundDeckListParser())->deckNameFromPath($slug . '.txt'),
            ]);
            self::assertInstanceOf(Deck::class, $deck, $slug);
            $decks[] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

    private function resolver(): RiftboundSeatPolicyResolver
    {
        return $this->service(RiftboundSeatPolicyResolver::class);
    }

    private function game(): Game
    {
        $game = $this->service(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu Riftbound en base — lancer `make db-test`.');
        }

        return $game;
    }

    private function entityManager(): EntityManagerInterface
    {
        return $this->service(EntityManagerInterface::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}

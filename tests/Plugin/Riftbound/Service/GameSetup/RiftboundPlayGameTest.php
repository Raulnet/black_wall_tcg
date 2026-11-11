<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Evaluation\PlayGameService;
use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermNature;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayGame;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le contexte de jeu Riftbound contre les fiches 3.2 et E3/3.4 : les termes de `StateEvaluator` sur l'état du
 * snapshot — chaque cas d'`EvaluationTerm` a une clef, les stocks sont `measured` sur la position de départ, les
 * différés et les termes de l'arbitre disent leur raison ; les cases passent par le chemin de partie (`full_state`
 * et un identifiant inconnu refusés) ; les imports de `Game\` sont nommés ; et le conteneur le livre à
 * {@see PlayGameService} pour le jeu `riftbound`.
 *
 * `PLAY_GAME_DUMP=1` imprime le temps d'un `playGame()` complet et le nombre de termes.
 */
final class RiftboundPlayGameTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const LEVEL_TWO = ['own_decklist', 'own_hand', 'public_information', 'opponent_decklist',
        'seen_cards_count', 'draw_probabilities'];

    /** Ce que `RiftboundPlayGame` peut importer de `Game\` (`RiftboundPlayGame#le-mode-et-lhorloge`). */
    private const ALLOWED_GAME_IMPORTS = [
        'App\\Plugin\\Riftbound\\Game\\Decision\\',
        'App\\Plugin\\Riftbound\\Game\\Clock\\ModeClock',
        'App\\Plugin\\Riftbound\\Game\\GameMode',
        'App\\Plugin\\Riftbound\\Game\\ModeParameters',
        'App\\Plugin\\Riftbound\\Game\\OvertimeRule',
    ];

    /**
     * Le test « exactement un terme » de E1 a rougi à la 3.4, comme prévu : la position de départ (le snapshot 0)
     * rend un terme par cas au moins, aux trois jeux de cases — aucun, des listes, le niveau 2 entier.
     */
    public function testEveryTermCaseHasAKeyStocksAreMeasuredAndTheDeferredSayWhy(): void
    {
        $session = $this->playedSession(0);
        $snapshot = $session->getSnapshots()->last();
        \assert($snapshot instanceof GameSnapshot);

        foreach ([[], ['own_decklist', 'opponent_decklist'], self::LEVEL_TWO] as $boxes) {
            $start = hrtime(true);
            $terms = $this->playGame()->playGame($session, $snapshot, 0, $boxes);
            $this->dump($boxes, $terms, hrtime(true) - $start);

            foreach (EvaluationTerm::cases() as $case) {
                $keys = self::keysOf($case, $terms);
                self::assertNotSame([], $keys, $case->value);
                foreach ($keys as $key) {
                    $term = $terms[$key];
                    self::assertSame($key, $term->name);
                    if (TermNature::Stock === $case->nature()) {
                        self::assertSame(TermStatus::Measured, $term->status, $key);
                        self::assertNotNull($term->scale, $key);
                    }
                    if (TermStatus::Measured !== $term->status) {
                        self::assertNotNull($term->reason, $key);
                    }
                }
                if (null !== $case->deferredTo()) {
                    self::assertEquals(
                        Term::unavailable($case->value, StateEvaluator::DEFERRED_TO . ':' . $case->deferredTo()),
                        $terms[$case->value],
                    );
                }
            }
            self::assertSame('requires:decision_space', $terms['flexibility']->reason);
            self::assertSame('requires:decision_space', $terms['alignment']->reason);
            self::assertSame('requires:response_audit', $terms['pressure']->reason);
            self::assertArrayNotHasKey('evaluation', $terms, 'the E1 avowal is gone');
        }
    }

    /** Une partie jouée : le mode et l'horloge viennent de l'état, l'horloge inerte d'une partie non chronométrée. */
    public function testOnAPlayedGameTheClockIsReadFromTheState(): void
    {
        $session = $this->playedSession(20);
        $snapshot = $session->getSnapshots()->last();
        \assert($snapshot instanceof GameSnapshot);

        $terms = $this->playGame()->playGame($session, $snapshot, 1, self::LEVEL_TWO);

        self::assertSame(TermStatus::Measured, $terms['position_phase:mode_clock']->status);
        self::assertSame('inert', $terms['position_phase:mode_clock']->value);
        self::assertSame('not_overtime', $terms['point_tempo:overtime_lead']->reason);
    }

    public function testFullStateIsRefusedInPlay(): void
    {
        $session = $this->session();

        $this->expectException(InformationBoxesException::class);
        $this->playGame()->playGame($session, $this->snapshot($session), 0, ['own_decklist', 'full_state']);
    }

    public function testAnUnknownBoxIdIsRefused(): void
    {
        $session = $this->session();

        $this->expectException(InformationBoxesException::class);
        $this->expectExceptionMessage('no_such_box');
        $this->playGame()->playGame($session, $this->snapshot($session), 0, ['no_such_box']);
    }

    public function testItSupportsOnlyItsOwnGame(): void
    {
        self::assertTrue($this->playGame()->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($this->playGame()->supports((new Game())->setSlug('magic')));
    }

    /** Rien de `Game\` hors de `Decision\`, de l'horloge et du mode ; rien de l'analyse (RFT-IA-001). */
    public function testItsImportsStayOnThePlaySide(): void
    {
        $source = (string) file_get_contents(
            \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayGame.php',
        );
        preg_match_all('/^use (App\\\\[^;]+);$/m', $source, $matches);

        foreach ($matches[1] as $import) {
            self::assertStringNotContainsString('\\Service\\Analysis\\', $import);
            if (!str_starts_with($import, 'App\\Plugin\\Riftbound\\Game\\')) {
                continue;
            }
            $allowed = array_filter(
                self::ALLOWED_GAME_IMPORTS,
                static fn (string $prefix): bool => str_starts_with($import, $prefix),
            );
            self::assertNotSame([], $allowed, $import);
        }
    }

    /** Le test de conteneur : `PlayGameService` trouve ce fournisseur par le tag du contrat. */
    public function testThePlayGameServiceResolvesItForRiftbound(): void
    {
        /** @var PlayGameService $service */
        $service = self::getContainer()->get(PlayGameService::class);
        $session = $this->playedSession(5);
        $snapshot = $session->getSnapshots()->last();
        \assert($snapshot instanceof GameSnapshot);

        self::assertTrue($service->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($service->supports((new Game())->setSlug('magic')));

        // Le câblage du conteneur : la fabrique y reçoit `PublicHistoryFactory` et `BeliefService` (3.9), et
        // l'évaluateur est le service sans dépendance de la 2.10.
        $terms = $service->playGame($session, $snapshot, 1, ['own_decklist', 'public_information']);
        self::assertNotNull($terms);
        self::assertSame(TermStatus::Measured, $terms['points']->status);
        self::assertSame('deferred_to:E5', $terms['plan_damage']->reason);
    }

    private function playGame(): RiftboundPlayGame
    {
        return new RiftboundPlayGame($this->contextFactory(), new StateEvaluator());
    }

    /**
     * @param array<string, Term> $terms
     *
     * @return list<string>
     */
    private static function keysOf(EvaluationTerm $case, array $terms): array
    {
        return array_values(array_filter(
            array_keys($terms),
            static fn (string $name): bool => $name === $case->value
                || str_starts_with($name, $case->value . EvaluationTerm::SUFFIX_SEPARATOR),
        ));
    }

    /**
     * `make test` ne pose pas `PLAY_GAME_DUMP` : la sortie sert la fiche E3/3.4.
     *
     * @param list<string>        $boxes
     * @param array<string, Term> $terms
     */
    private function dump(array $boxes, array $terms, int $nanoseconds): void
    {
        if (false === getenv('PLAY_GAME_DUMP')) {
            return;
        }
        fwrite(\STDERR, sprintf(
            "\nplayGame() [%s] : %d termes, %.1f ms\n",
            implode(',', $boxes),
            \count($terms),
            $nanoseconds / 1e6,
        ));
    }

    private function session(): GameSession
    {
        $session = (new GameSession())->setGame((new Game())->setSlug('riftbound'))->setMode('duel')->setRngSeed(42);
        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour('deck_plan')
                    ->setDeck($this->deck($position)),
            );
        }

        return $session;
    }

    private function snapshot(GameSession $session): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setTurnNumber(1)
            ->setPhase('main')
            ->setSchemaVersion('1.106')
            ->setState(['turn' => 1, 'phase' => 'main'])
        ;
        $session->addSnapshot($snapshot);

        return $snapshot;
    }

    private function deck(int $seat): Deck
    {
        $deck = (new Deck())->setName("Seat {$seat}")->setGame((new Game())->setSlug('riftbound'));
        foreach (['main' => 40, 'rune' => 12, 'legend' => 1, 'champion' => 1, 'battlefield' => 3] as $section => $n) {
            $card = (new CardRiftbound())->setName("s{$seat}-{$section}");
            $card->setOriginId("s{$seat}-{$section}");
            $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($n)->setSection($section));
        }

        return $deck;
    }
}

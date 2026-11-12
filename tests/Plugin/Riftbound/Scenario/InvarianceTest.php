<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\SeedSourceMismatch;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioDecisionJournal;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioRunner;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\ResolvedSeatProfile;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;
use App\Repository\DeckRepository;
use App\Tests\Plugin\Riftbound\Scenario\Invariance\HiddenOrderPermuter;
use App\Tests\Plugin\Riftbound\Scenario\Invariance\InvarianceDecision;
use App\Tests\Plugin\Riftbound\Scenario\Invariance\InvarianceHarness;
use App\Tests\Plugin\Riftbound\Scenario\Invariance\ReadsTheOpponentHandPolicy;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le test d'invariance : mêmes faits publics, mains cachées différentes, même décision** (task 5.2, guideline §2.3,
 * RFT-IA-002 : « *c'est le test qui prouve 2.1 : il se joue en scénario scripté et il est le premier test de toute
 * politique nouvelle* »).
 *
 * Pour chaque fichier de `Resources/Scenarios/` et chacun des profils ({@see self::PROFILES}) : la partie de
 * référence relève ce que le masque du siège sous test a montré de l'adversaire jusqu'à la décision (⚖️ C3,
 * `InvarianceHarness` `#le-masque`), puis le scénario est rejoué {@see self::PERMUTATIONS} fois, les ordres déclarés
 * de l'adversaire permutés sur leurs places cachées (`HiddenOrderPermuter` `#permuter`), tout le reste identique.
 * La décision — l'action consignée ET son `decided_by` — doit être la même à chaque fois ; un écart nomme la
 * permutation et les deux décisions.
 *
 * <a id="le-profil-substitue"></a>
 * **Le profil est substitué sans réécrire le fichier** : le `Scenario` lu est recopié avec un `SeatUnderTest` qui
 * porte un autre `behaviour` (`InvarianceHarness::withBehaviour()`), mêmes cases, même siège.
 *
 * **La Projection (E5) est `none()` des deux côtés** en E1 : « même Projection » est tenu trivialement.
 *
 * <a id="plays-everything"></a>
 * **`plays_everything` est joué comme les deux autres, et son refus possible est NOMMÉ** (limite (1) de la fiche
 * 3.10, mesure 1.4) : son regard plus loin (`RiftboundLookahead`) copie la session sans la source déclarée, donc
 * le jour où une décision le consulte avant celle du scénario, `Boardgame::fromArray()` lève `SeedSourceMismatch`.
 * La ligne le rend alors INCOMPLÈTE avec ce motif exact ({@see self::LOOKAHEAD_REFUSAL}) — un refus nommé, jamais
 * un rouge d'invariance ni un vert. Sur `lux-garen-opening-placement`, aucune décision avant la pose ne le consulte
 * (`decided_by first_play_activate_move+hides_what_it_cannot_play`) : la ligne passe, et ce vert ne dit RIEN de ce
 * que le regard plus loin lit (108.4.e, 108.5.d) — seulement qu'il n'a pas été atteint. Le masquer est une task
 * ultérieure.
 */
final class InvarianceTest extends KernelTestCase
{
    use PlayedSessionFixture;

    /** N : le nombre de permutations jouées par scénario et par profil. */
    public const PERMUTATIONS = 4;

    /** La graine du `Mt19937` qui tire les permutations : les mêmes à chaque passage. */
    public const PERMUTATION_SEED = 20261108;

    /** Les quatre profils d'aujourd'hui, nommés par `RiftboundSessionSetup::seatBehaviours()`. */
    public const PROFILES = [
        RiftboundSeatPolicyResolver::DEFAULT,
        RiftboundSeatPolicyResolver::SCORED . 'uniform',
        RiftboundSeatPolicyResolver::PLAYS_EVERYTHING,
        // E3/3.7 — la chaîne : les scénarios jouent Lux / Garen, sans Playbook v2, donc son repli nommé.
        RiftboundSeatPolicyResolver::CHAIN . 'uniform',
    ];

    /** `#plays-everything` — le motif exact d'une ligne rendue incomplète. */
    public const LOOKAHEAD_REFUSAL = 'plays_everything cannot play a declared position: RiftboundLookahead copies '
        . 'the session without its declared source (fiche 3.10, limite (1)) — ';

    private const DIRECTORY = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Scenarios';

    #[DataProvider('scenariosAndProfiles')]
    public function testTheDecisionIgnoresTheOpponentsHiddenCards(Scenario $scenario, string $behaviour): void
    {
        $this->importedDecks($this->riftboundGame());
        $scenario = InvarianceHarness::withBehaviour($scenario, $behaviour);
        $harness = $this->harness();

        try {
            $reference = $harness->decide($scenario, observe: true);
        } catch (SeedSourceMismatch $refusal) {
            if ($behaviour !== RiftboundSeatPolicyResolver::PLAYS_EVERYTHING) {
                throw $refusal;
            }
            self::markTestIncomplete(self::LOOKAHEAD_REFUSAL . $refusal->getMessage());
        }
        $runner = self::getContainer()->get(ScenarioRunner::class);
        \assert($runner instanceof ScenarioRunner);
        $ran = $runner->run($scenario);
        self::assertTrue(
            $reference->sameAs(new InvarianceDecision($ran->takenAction, $ran->decidedBy)),
            sprintf('the walk decided %s, ScenarioRunner %s', $reference->describe(), $ran->takenAction),
        );

        self::assertSame([], $this->deviations($harness, $scenario, $reference));
    }

    public function testTheProfilesAreOffered(): void
    {
        $setup = self::getContainer()->get(RiftboundSessionSetup::class);
        \assert($setup instanceof RiftboundSessionSetup);
        $offered = array_map(static fn ($behaviour): string => $behaviour->id, $setup->seatBehaviours());

        self::assertSame([], array_values(array_diff(self::PROFILES, $offered)));
    }

    /** Le test du test : une politique qui lit la main adverse fait rougir l'invariance, et l'écart se nomme. */
    public function testAPolicyThatReadsTheOpponentHandIsCaught(): void
    {
        $this->importedDecks($this->riftboundGame());
        $scenario = self::scenarioFiles()[0];
        $harness = $this->harness();
        $cheat = $this->cheatingProfile();

        $reference = $harness->decide($scenario, observe: true, imposed: $cheat);
        $deviations = $this->deviations($harness, $scenario, $reference, $cheat);

        self::assertSame(ReadsTheOpponentHandPolicy::NAME, $reference->decidedBy);
        self::assertNotSame([], $deviations, 'the cheating policy was not caught');
        self::assertStringContainsString('permutation #', $deviations[0]);
        self::assertStringContainsString($reference->describe(), $deviations[0]);
    }

    /** @return iterable<string, array{Scenario, string}> une ligne par fichier et par profil */
    public static function scenariosAndProfiles(): iterable
    {
        foreach (self::scenarioFiles() as $scenario) {
            foreach (self::PROFILES as $behaviour) {
                yield sprintf('%s × %s', $scenario->slug, $behaviour) => [$scenario, $behaviour];
            }
        }
    }

    /**
     * @param (\Closure(GameSession, int): ResolvedSeatProfile)|null $imposed
     *
     * @return list<string>
     */
    private function deviations(
        InvarianceHarness $harness,
        Scenario $scenario,
        InvarianceDecision $reference,
        ?\Closure $imposed = null,
    ): array {
        $permuter = new HiddenOrderPermuter($this->codes($scenario));
        $permutations = $permuter->permutations($scenario, $reference, self::PERMUTATIONS, self::PERMUTATION_SEED);
        self::assertCount(self::PERMUTATIONS, $permutations, 'not enough distinct permutations of the hidden cards');

        $deviations = [];
        foreach ($permutations as $name => $permuted) {
            $decision = $harness->decide($permuted, imposed: $imposed);
            if (!$decision->sameAs($reference)) {
                $deviations[] = sprintf(
                    '%s, %s: the reference decided %s, the permutation %s',
                    $scenario->slug,
                    $name,
                    $reference->describe(),
                    $decision->describe(),
                );
            }
        }

        return $deviations;
    }

    private function harness(): InvarianceHarness
    {
        return new InvarianceHarness(
            self::service(ScenarioPositionMounter::class),
            self::service(DeclaredInputs::class),
            self::service(RiftboundAdvanceSession::class, 'riftbound.scenario.advance_session'),
            self::service(ScenarioDecisionJournal::class),
            self::service(RiftboundSessionProjection::class),
            self::service(RiftboundInMemoryStateWriter::class),
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function service(string $class, ?string $id = null): object
    {
        $service = self::getContainer()->get($id ?? $class);
        \assert($service instanceof $class);

        return $service;
    }

    /**
     * Le profil `deck_plan` du siège, sa politique de phase principale remplacée par la tricheuse.
     *
     * @return \Closure(GameSession, int): ResolvedSeatProfile
     */
    private function cheatingProfile(): \Closure
    {
        $resolver = self::getContainer()->get(RiftboundSeatPolicyResolver::class);
        $writer = self::getContainer()->get(RiftboundInMemoryStateWriter::class);
        \assert($resolver instanceof RiftboundSeatPolicyResolver && $writer instanceof RiftboundInMemoryStateWriter);

        return static function (GameSession $session, int $seat) use ($resolver, $writer): ResolvedSeatProfile {
            // une graine de lecture, jamais tirée : `InvarianceHarness` `#une-graine-pour-lire`
            $board = Boardgame::fromArray(['rngSeed' => 0] + ($writer->latest($session)?->getState() ?? []));
            $honest = $resolver->resolve(
                RiftboundSeatPolicyResolver::DEFAULT,
                $session->getSeat($seat)?->getDeck(),
                $seat,
                $board->turnPlayerIndex() === $seat,
            );

            return new ResolvedSeatProfile(
                mulligan: $honest->mulligan,
                mainPhase: new ReadsTheOpponentHandPolicy($session, $writer, 1 - $seat),
                payment: $honest->payment,
                reaction: $honest->reaction,
                showdown: $honest->showdown,
                target: $honest->target,
                choice: $honest->choice,
                orderTriggers: $honest->orderTriggers,
                optionalCost: $honest->optionalCost,
                mode: $honest->mode,
                predict: $honest->predict,
                location: $honest->location,
                planSlug: $honest->planSlug,
                planVersion: $honest->planVersion,
                split: $honest->split,
                lookahead: $honest->lookahead,
                naming: $honest->naming,
            );
        };
    }

    /**
     * `cardId → code` des deux listes du scénario, la table du monteur (`ScenarioPositionMounter::codes()`).
     *
     * @return array<string, string>
     */
    private function codes(Scenario $scenario): array
    {
        $codes = [];
        $repository = self::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);
        foreach ($scenario->position->decks() as $name) {
            $deck = $repository->findOneBy(['game' => $this->riftboundGame(), 'name' => $name]);
            self::assertNotNull($deck, $name);
            foreach ($deck->getDeckCards() as $deckCard) {
                $card = $deckCard->getCard();
                if ($card instanceof CardRiftbound && $card->getOriginId() !== null && $card->getPublicCode() !== null) {
                    $codes[$card->getOriginId()] = $card->getPublicCode();
                }
            }
        }

        return $codes;
    }

    /**
     * Les scénarios JOUÉS du dossier : un gabarit `draft` gelé par `riftbound:scenario:freeze` (task E3/4.2) se valide
     * et ne se joue pas (`Scenario::isPlayable()`).
     *
     * @return list<Scenario>
     */
    private static function scenarioFiles(): array
    {
        return array_values(array_filter(
            (new ScenarioReader())->readAll(self::DIRECTORY),
            static fn (Scenario $scenario): bool => $scenario->isPlayable(),
        ));
    }
}

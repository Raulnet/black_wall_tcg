<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PreconditionEvaluator;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ServedPlaysState;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`ServedPlaysState` et `PreconditionEvaluator` sur une partie réelle** (task E3/2.8) — `PlayedSessionFixture`
 * (Lux contre Garen, graine 38, 80 pas), au rang 80, l'historique public de chaque siège : ni Lux ni Garen Proving
 * Grounds ne déclarent de Playbook, et même en passant tout le magasin réel (trois `candidate`) comme servable, aucun
 * n'est référencé — l'état est vide `no_play_served` des deux côtés ; puis la valeur de **chaque** variable
 * observée contre les faits publics du rang 80. C'est la matière de la 5.2 et de E4, publiée dans la fiche
 * (`2.8-handqualityreader-et-servedplaysstate.md#partie-reelle-2-8`, sortie sous `PRECONDITION_DUMP`).
 *
 * Seul est figé : l'état vide des deux côtés, et les observées non lues — exactement `battlefield_holders`,
 * `deck_archetype` et un mulligan non servi.
 */
final class PreconditionEvaluatorPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANK = 80;

    private const SLUGS = [0 => 'lux_proving_grounds', 1 => 'garen_proving_grounds'];

    private const NEVER_READ = [PreconditionVariable::BattlefieldHolders, PreconditionVariable::DeckArchetype];

    public function testServedPlaysAreEmptyAndEveryObservedVariableIsReadOrSaidNot(): void
    {
        $session = $this->playedSession(self::STEPS);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);
        $resources = $this->projectDir() . '/src/Plugin/Riftbound/Resources';
        $playbooks = new DeckPlaybookLoader($resources . '/Decks');
        $store = new PlayStore($resources . '/Plays', new PlayReader());
        $evaluator = new PreconditionEvaluator();

        foreach (self::SLUGS as $seat => $slug) {
            $projection = $histories->forSeat($session, $seat, self::RANK)->last()->projection;
            $facts = (new PublicFactsReader())->read($projection);
            $playbook = $playbooks->load($slug);
            self::assertNull($playbook, $slug . ' ne déclare pas de Playbook');
            $state = new ServedPlaysState($playbook, $store->all(), $facts, $seat, []);
            self::assertTrue($state->isEmpty(), $slug);
            self::assertSame(PlanState::NO_PLAY_SERVED, $state->reason());
            foreach ($state->report() as $pin => $verdict) {
                self::assertSame(ServedPlaysState::NOT_REFERENCED, $verdict, $pin);
            }

            foreach (PreconditionVariable::cases() as $variable) {
                if (null !== $variable->term()) {
                    continue;
                }
                $value = $evaluator->valueOf($variable, $facts, $seat, []);
                $this->dump($seat, $variable, $value);
                if (\in_array($variable, self::NEVER_READ, true)) {
                    self::assertNull($value, $variable->value);
                } elseif (null === $value) {
                    self::assertStringEndsWith('_mulliganed', $variable->value, 'seul le mulligan peut manquer');
                }
            }
        }
    }

    private function dump(int $seat, PreconditionVariable $variable, mixed $value): void
    {
        if (false === getenv('PRECONDITION_DUMP')) {
            return;
        }
        $shown = null === $value ? '— (non lue)' : '`' . json_encode($value, \JSON_THROW_ON_ERROR) . '`';
        fwrite(\STDERR, sprintf("| %d | `%s` | %s |\n", $seat, $variable->value, $shown));
    }

    private function projectDir(): string
    {
        $dir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($dir));

        return $dir;
    }

}

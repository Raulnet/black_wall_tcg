<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ServedPlaysState;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStep;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator as Op;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable as Variable;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use PHPUnit\Framework\TestCase;

/**
 * **`ServedPlaysState`** (task E3/2.8, ⚖️ E3-5) — les Plays référencés par le Playbook, servis, dont l'étape courante
 * (la première) tient sur les faits publics ; le rapport de chaque candidat.
 *
 * Les Plays sont ceux du magasin de fixture `Fixtures/PlayStore/served/` (`validated-play` v1 : première étape
 * `turn_number at_most 2`, tours clés 1 et 2 ; `candidate-play` v1), lus par `PlayReader` ; leurs variantes changent
 * la première étape. Jamais un fichier de `Resources/Plays/`.
 */
final class ServedPlaysStateTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/ServedPlaysState.php';

    private const STORE = __DIR__ . '/../../../Fixtures/PlayStore/served';

    public function testAServedPlayWhoseFirstStepHoldsIsViableAndActive(): void
    {
        $state = $this->state([$this->ref('validated-play')], [$this->validated()], turn: 1);

        self::assertFalse($state->isEmpty());
        self::assertNull($state->reason());
        self::assertSame(['validated-play'], $state->servedPlays());
        self::assertSame('validated-play', $state->activePlay());
        self::assertSame([1, 2], $state->keyTurnsOf('validated-play'));
        self::assertSame([], $state->keyTurnsOf('candidate-play'));
        self::assertSame(['validated-play@1' => ServedPlaysState::VIABLE], $state->report());
    }

    public function testAFalsePreconditionMakesItNotViableAndSaysWhich(): void
    {
        $state = $this->state([$this->ref('validated-play')], [$this->validated()], turn: 3);

        self::assertTrue($state->isEmpty());
        self::assertSame(PlanState::NO_PLAY_SERVED, $state->reason());
        self::assertNull($state->activePlay());
        self::assertSame([], $state->keyTurnsOf('validated-play'));
        self::assertSame(['validated-play@1' => 'precondition_false:turn_number'], $state->report());
    }

    /** Le mulligan non servi : inconnu, pas faux — et pas viable. */
    public function testAnUnknownPreconditionIsNotViableAndSaidUnknown(): void
    {
        $play = self::withFirstStep($this->validated(), [new Precondition(Variable::OwnMulliganed, Op::AtMost, 2)]);
        $state = $this->state([$this->ref('validated-play')], [$play], turn: 1);

        self::assertTrue($state->isEmpty());
        self::assertSame(['validated-play@1' => 'precondition_unknown:own_mulliganed'], $state->report());
    }

    public function testAFalsePreconditionPrevailsOverAnUnknownOne(): void
    {
        $play = self::withFirstStep($this->validated(), [
            new Precondition(Variable::OwnMulliganed, Op::AtMost, 2),
            new Precondition(Variable::TurnNumber, Op::AtMost, 2),
        ]);
        $state = $this->state([$this->ref('validated-play')], [$play], turn: 5);

        self::assertSame(['validated-play@1' => 'precondition_false:turn_number'], $state->report());
    }

    public function testADerivedPreconditionIsReadInTheTerms(): void
    {
        $play = self::withFirstStep($this->validated(), [new Precondition(Variable::TurnsToVictory, Op::AtMost, 3)]);
        $refs = [$this->ref('validated-play')];

        $measured = ['turns_to_victory' => Term::measured('turns_to_victory', 2, 'turns')];
        self::assertSame(['validated-play'], $this->state($refs, [$play], 1, $measured)->servedPlays());

        $unavailable = ['turns_to_victory' => Term::unavailable('turns_to_victory', 'no_points_flow')];
        self::assertSame(
            ['validated-play@1' => 'precondition_unknown:turns_to_victory'],
            $this->state($refs, [$play], 1, $unavailable)->report(),
        );
    }

    public function testAServablePlayThePlaybookDoesNotReferenceIsNotReferenced(): void
    {
        $state = $this->state([], [$this->validated()], turn: 1);

        self::assertTrue($state->isEmpty());
        self::assertSame(['validated-play@1' => ServedPlaysState::NOT_REFERENCED], $state->report());

        $none = new ServedPlaysState(null, [$this->validated()], $this->facts(1), 0, []);
        self::assertSame(PlanState::NO_PLAY_SERVED, $none->reason());
        self::assertSame(['validated-play@1' => ServedPlaysState::NOT_REFERENCED], $none->report());
    }

    /** Le `candidate` n'est pas dans la liste servable ; une version épinglée que le magasin n'a pas non plus. */
    public function testAReferencedPlayTheStoreDoesNotServeIsNotServable(): void
    {
        $refs = [$this->ref('validated-play', 2), $this->ref('candidate-play', 1, PlayRole::Variant)];
        $state = $this->state($refs, [$this->validated()], turn: 1);

        self::assertTrue($state->isEmpty());
        self::assertSame([
            'validated-play@2' => ServedPlaysState::NOT_SERVABLE,
            'candidate-play@1' => ServedPlaysState::NOT_SERVABLE,
            'validated-play@1' => ServedPlaysState::NOT_REFERENCED,
        ], $state->report());
    }

    /** L'ordre est celui du Playbook, jamais celui de la liste servable. */
    public function testTheActivePlayIsTheFirstInThePlaybookOrder(): void
    {
        $second = self::withFirstStep($this->validated(), [], 'second-play');
        $refs = [$this->ref('second-play', 1, PlayRole::Variant), $this->ref('validated-play')];
        $state = $this->state($refs, [$this->validated(), $second], turn: 1);

        self::assertSame(['second-play', 'validated-play'], $state->servedPlays());
        self::assertSame('second-play', $state->activePlay());
    }

    public function testAStepWithoutPreconditionHolds(): void
    {
        $play = self::withFirstStep($this->validated(), []);

        self::assertSame(['validated-play'], $this->state([$this->ref('validated-play')], [$play], 9)->servedPlays());
    }

    /** Rien de `Game\` hors `Game\Decision\`, ni de `Service\` : la liste servable est passée (`#servables`). */
    public function testItImportsOnlyTheDecisionAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
    }

    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame([], $literals);
    }

    /**
     * @param list<PlayReference> $refs
     * @param list<Play>          $servable
     * @param array<string, Term> $terms
     */
    private function state(array $refs, array $servable, int $turn, array $terms = []): ServedPlaysState
    {
        $playbook = new DeckPlaybook(
            'Fixture Served',
            null,
            [new PlaybookEntry('any', null, 'at_least_one_playable_card')],
            'sha256:' . str_repeat('cd', 32),
            DeckPlaybook::FORMAT_V2,
            $refs,
        );

        return new ServedPlaysState($playbook, $servable, $this->facts($turn), 0, $terms);
    }

    private function ref(string $id, int $version = 1, PlayRole $role = PlayRole::Main): PlayReference
    {
        return new PlayReference($id, $version, $role);
    }

    private function validated(): Play
    {
        return (new PlayReader())->read(self::STORE . '/validated-play.json');
    }

    /** @param list<Precondition> $preconditions */
    private static function withFirstStep(Play $play, array $preconditions, ?string $id = null): Play
    {
        $steps = $play->steps;
        $first = $steps[0];
        $steps[0] = new PlayStep($first->id, $preconditions, $first->reservation, $first->cards);

        return new Play(
            $id ?? $play->id,
            $play->version,
            $play->scope,
            $play->deck,
            $play->status,
            $play->horizon,
            $steps,
            $play->normalLine,
            $play->responses,
            $play->links,
            $play->abandonWhen,
            $play->discovery,
            $play->revisions,
        );
    }

    private function facts(int $turn): PublicFacts
    {
        $seat = static fn (): SeatPublicFacts => new SeatPublicFacts(
            4,
            30,
            8,
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            null,
            0,
            [],
            [],
            [],
        );

        return new PublicFacts([0 => $seat(), 1 => $seat()], [], [], new PublicTurn($turn, 0, 'main'), []);
    }
}

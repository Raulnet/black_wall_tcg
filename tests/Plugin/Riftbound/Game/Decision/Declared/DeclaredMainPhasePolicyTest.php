<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée de la Main Phase (fiche 2.5, guideline §9.1) : elle rend la réponse déclarée quand le
 * moteur l'offre, refuse en nommant l'offre sinon, laisse remonter l'épuisement, et se nomme par son contenu.
 */
final class DeclaredMainPhasePolicyTest extends TestCase
{
    public function test_an_offered_declared_answer_is_taken_in_declared_order(): void
    {
        $policy = $this->policy(['play:p0:main-2:0', 'activate:p0:board-1:0:0']);
        $view = $this->view();

        self::assertSame('play:p0:main-2:0', $policy->choose($view));
        self::assertSame('activate:p0:board-1:0:0', $policy->choose($view));
    }

    public function test_declaring_the_pass_ends_the_phase_rather_than_returning_its_identifier(): void
    {
        // `MainPhasePolicy::choose()` `#null` — la 305 se rend par `null`, et le genre est lu de l'offre.
        self::assertNull($this->policy(['pass'])->choose($this->view()));
    }

    public function test_an_answer_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            $this->policy(['play:p0:main-9:0'])->choose($this->view());
            self::fail('A declared answer the engine does not offer must refuse, never play a neighbour.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::Discretionary, $refusal->kind);
            self::assertSame('play:p0:main-9:0', $refusal->declared);
            self::assertSame(['play:p0:main-2:0', 'activate:p0:board-1:0:0', 'pass'], $refusal->offered);
            self::assertStringContainsString(
                '[play:p0:main-2:0, activate:p0:board-1:0:0, pass]',
                $refusal->getMessage(),
            );
        }
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy(['pass']);
        $policy->choose($this->view());

        try {
            $policy->choose($this->view());
            self::fail('An exhausted declaration must refuse, never end the phase on its own.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Discretionary, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'discretionary' => ['play:p0:main-2:0', 'pass'],
            'reaction' => ['pass'],
        ]);
        $policy = new DeclaredMainPhasePolicy($answers);

        self::assertSame('declared:play:p0:main-2:0,pass', $policy->name());
        $policy->choose($this->view());
        self::assertSame('declared:play:p0:main-2:0,pass', $policy->name(), 'the name does not move when consumed');
        self::assertSame('declared:none', $this->policy([])->name());
    }

    public function test_the_catalog_resolves_the_name_the_policy_gives_itself(): void
    {
        $catalog = new MainPhasePolicyCatalog();

        foreach (['declared:play:p0:main-2:0,pass', 'declared:none'] as $name) {
            $policy = $catalog->fromName($name);
            self::assertInstanceOf(DeclaredMainPhasePolicy::class, $policy, $name);
            self::assertSame($name, $policy->name());
        }

        self::assertNull($catalog->fromName('declared:play:a,,pass'), 'an empty identifier is refused');
        self::assertNull($catalog->fromName('declared:'), 'an empty declaration is written "none"');
        foreach ($catalog->names() as $offered) {
            self::assertStringStartsNotWith('declared', $offered, 'a form a scenario writes, not a behaviour');
        }
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredMainPhasePolicy
    {
        return new DeclaredMainPhasePolicy(new DeclaredAnswers(['discretionary' => $ids]));
    }

    private function view(): MainPhaseView
    {
        return new MainPhaseView(0, [
            new OfferedAction('play:p0:main-2:0', MainPhaseActionKind::Play, '411.1'),
            new OfferedAction('activate:p0:board-1:0:0', MainPhaseActionKind::Activate, '411.1'),
            new OfferedAction('pass', MainPhaseActionKind::Pass, '305'),
        ]);
    }
}

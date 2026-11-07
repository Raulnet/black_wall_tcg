<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\OfferedReaction;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionActionKind;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée de la fenêtre de Reactions (fiche 2.7, guideline §9.1) : elle rend la réponse déclarée
 * quand le moteur l'offre, rend la parole sur la passe déclarée, refuse en nommant l'offre sinon, laisse remonter
 * l'épuisement, et se nomme par son contenu.
 */
final class DeclaredReactionPolicyTest extends TestCase
{
    private const PASS = 'chain:pass_priority';

    public function test_an_offered_declared_reaction_is_taken_in_declared_order(): void
    {
        $policy = $this->policy(['play:p1:main-3:0', 'activate:p1:board-0:0:0']);
        $view = $this->view();

        self::assertSame('play:p1:main-3:0', $policy->choose($view));
        self::assertSame('activate:p1:board-0:0:0', $policy->choose($view));
    }

    public function test_declaring_the_pass_hands_priority_back_rather_than_returning_its_identifier(): void
    {
        // `ReactionPolicy::choose()` `#null` — la 338.1.b se rend par `null`, et le genre est lu de l'offre.
        self::assertNull($this->policy([self::PASS])->choose($this->view()));
    }

    public function test_an_answer_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            $this->policy(['play:p1:main-9:0'])->choose($this->view());
            self::fail('A declared answer the engine does not offer must refuse, never play a neighbour.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::Reaction, $refusal->kind);
            self::assertSame('play:p1:main-9:0', $refusal->declared);
            self::assertSame([self::PASS, 'play:p1:main-3:0', 'activate:p1:board-0:0:0'], $refusal->offered);
            self::assertStringContainsString(
                '[chain:pass_priority, play:p1:main-3:0, activate:p1:board-0:0:0]',
                $refusal->getMessage(),
            );
        }
    }

    public function test_the_bare_pass_of_the_main_phase_is_not_the_pass_of_this_window(): void
    {
        // `pass` est la 305 de la Main Phase : la fenêtre ne l'offre pas, et l'égalité stricte le refuse.
        $this->expectException(DeclaredAnswerNotOffered::class);
        $this->policy(['pass'])->choose($this->view());
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy([self::PASS]);
        $policy->choose($this->view());

        try {
            $policy->choose($this->view());
            self::fail('An exhausted declaration must refuse, never pass on its own.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Reaction, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'reaction' => ['play:p1:main-3:0', self::PASS],
            'discretionary' => ['pass'],
        ]);
        $policy = new DeclaredReactionPolicy($answers);
        $name = 'declared:play:p1:main-3:0,chain:pass_priority';

        self::assertSame($name, $policy->name());
        $policy->choose($this->view());
        self::assertSame($name, $policy->name(), 'the name does not move when consumed');
        self::assertSame('declared:none', $this->policy([])->name());
    }

    public function test_the_catalog_resolves_the_name_the_policy_gives_itself(): void
    {
        $catalog = new ReactionPolicyCatalog();

        foreach (['declared:play:p1:main-3:0,chain:pass_priority', 'declared:none'] as $name) {
            $policy = $catalog->fromName($name);
            self::assertInstanceOf(DeclaredReactionPolicy::class, $policy, $name);
            self::assertSame($name, $policy->name());
        }

        self::assertNull($catalog->fromName('declared:play:a,,chain:pass_priority'), 'an empty identifier');
        self::assertNull($catalog->fromName('declared:'), 'an empty declaration is written "none"');
        foreach ($catalog->names() as $offered) {
            self::assertStringStartsNotWith('declared', $offered, 'a form a scenario writes, not a behaviour');
        }
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredReactionPolicy
    {
        return new DeclaredReactionPolicy(new DeclaredAnswers(['reaction' => $ids]));
    }

    private function view(): ReactionView
    {
        return new ReactionView(1, [
            new OfferedReaction(self::PASS, ReactionActionKind::Pass, '338.1.b'),
            new OfferedReaction('play:p1:main-3:0', ReactionActionKind::Play, '338.1.a'),
            new OfferedReaction('activate:p1:board-0:0:0', ReactionActionKind::Activate, '338.1.a'),
        ]);
    }
}

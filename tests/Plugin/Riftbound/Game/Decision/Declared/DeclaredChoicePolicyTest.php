<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredChoicePolicy;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée de la défausse (fiche 2.10, guideline §9.1) : elle rend la carte déclarée quand le moteur
 * l'offre, une déclaration par carte demandée, refuse en nommant l'offre sinon, laisse remonter l'épuisement, et
 * se nomme par son contenu.
 */
final class DeclaredChoicePolicyTest extends TestCase
{
    private const FIRST = 'choice:0:p1-h-0';
    private const SECOND = 'choice:0:p1-h-1';

    public function test_an_offered_declared_card_is_taken(): void
    {
        $view = $this->view(0, 1, [self::FIRST, self::SECOND]);

        self::assertSame(self::SECOND, $this->policy([self::SECOND])->choose($view));
    }

    public function test_discard_two_is_declared_one_per_question_in_order(): void
    {
        // 423.5 / `ChoiceView` `#une-a-la-fois` — « Discard 2 » pose deux questions, chacune consomme une entrée.
        $policy = $this->policy([self::SECOND, self::FIRST]);

        self::assertSame(self::SECOND, $policy->choose($this->view(0, 2, [self::FIRST, self::SECOND])));
        self::assertSame(self::FIRST, $policy->choose($this->view(0, 1, [self::FIRST])));
    }

    public function test_an_answer_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            $this->policy(['choice:0:p1-h-9'])->choose($this->view(0, 1, [self::FIRST, self::SECOND]));
            self::fail('A declared card the engine does not offer must refuse, never discard a neighbour.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::Choice, $refusal->kind);
            self::assertSame('choice:0:p1-h-9', $refusal->declared);
            self::assertSame([self::FIRST, self::SECOND], $refusal->offered);
            self::assertStringContainsString('['.self::FIRST.', '.self::SECOND.']', $refusal->getMessage());
        }
    }

    public function test_a_card_declared_for_another_step_is_refused(): void
    {
        // L'égalité est stricte : la même carte sous un autre rang ne répond pas à cette question.
        $this->expectException(DeclaredAnswerNotOffered::class);
        $this->policy(['choice:1:p1-h-0'])->choose($this->view(0, 1, [self::FIRST, self::SECOND]));
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy([self::FIRST]);
        $policy->choose($this->view(0, 2, [self::FIRST, self::SECOND]));

        try {
            $policy->choose($this->view(0, 1, [self::SECOND]));
            self::fail('An exhausted declaration must refuse, never discard the first card on its own.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Choice, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'choice' => [self::FIRST, self::SECOND],
            'target' => ['target:0:p2:ogn-001-298:0'],
        ]);
        $policy = new DeclaredChoicePolicy($answers);
        $name = 'declared:'.self::FIRST.','.self::SECOND;

        self::assertSame($name, $policy->name());
        $policy->choose($this->view(0, 2, [self::FIRST, self::SECOND]));
        self::assertSame($name, $policy->name(), 'the name does not move when consumed');
        self::assertSame('declared:none', $this->policy([])->name());
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredChoicePolicy
    {
        return new DeclaredChoicePolicy(new DeclaredAnswers(['choice' => $ids]));
    }

    /**
     * @param non-empty-list<string> $ids
     */
    private function view(int $stepIndex, int $remaining, array $ids): ChoiceView
    {
        return new ChoiceView(
            1,
            $stepIndex,
            $remaining,
            array_map(static fn (string $id): OfferedDiscard => new OfferedDiscard($id, $stepIndex), $ids),
        );
    }
}

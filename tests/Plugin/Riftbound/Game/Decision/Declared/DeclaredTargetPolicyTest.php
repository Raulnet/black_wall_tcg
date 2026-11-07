<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredTargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\OfferedTarget;
use App\Plugin\Riftbound\Game\Decision\Target\TargetView;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée du ciblage (fiche 2.9, guideline §9.1) : elle rend la cible déclarée quand le moteur
 * l'offre, une déclaration par cible demandée, refuse en nommant l'offre sinon, laisse remonter l'épuisement, et
 * se nomme par son contenu.
 */
final class DeclaredTargetPolicyTest extends TestCase
{
    private const ENEMY = 'target:0:p2:ogn-001-298:0';
    private const FRIEND = 'target:0:p1:ogn-002-298:0';
    private const DONE = 'target:0:done';

    public function test_an_offered_declared_target_is_taken(): void
    {
        $view = $this->view(0, [self::FRIEND, self::ENEMY]);

        self::assertSame(self::ENEMY, $this->policy([self::ENEMY])->choose($view));
    }

    public function test_several_targets_are_declared_one_per_question_in_order(): void
    {
        // `TargetView` `#un-pas` — le moteur demande les cibles une à la fois, chaque vue consomme une entrée.
        $second = 'target:1:p1:ogn-002-298:0';
        $policy = $this->policy([self::ENEMY, $second]);

        self::assertSame(self::ENEMY, $policy->choose($this->view(0, [self::FRIEND, self::ENEMY])));
        self::assertSame($second, $policy->choose($this->view(1, ['target:1:p2:ogn-001-298:0', $second])));
    }

    public function test_declaring_the_offered_stop_returns_its_identifier(): void
    {
        // 355.13 — « up to » : s'arrêter se déclare par le `done` offert, jamais par `null` (`#pas-de-null`).
        $view = $this->view(0, [self::ENEMY, self::DONE]);

        self::assertSame(self::DONE, $this->policy([self::DONE])->choose($view));
    }

    public function test_an_answer_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            $this->policy(['target:0:p2:ogn-009-298:0'])->choose($this->view(0, [self::FRIEND, self::ENEMY]));
            self::fail('A declared target the engine does not offer must refuse, never aim at a neighbour.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::Target, $refusal->kind);
            self::assertSame('target:0:p2:ogn-009-298:0', $refusal->declared);
            self::assertSame([self::FRIEND, self::ENEMY], $refusal->offered);
            self::assertStringContainsString('['.self::FRIEND.', '.self::ENEMY.']', $refusal->getMessage());
        }
    }

    public function test_a_target_declared_for_another_step_is_refused(): void
    {
        // L'égalité est stricte : la même unité sous un autre rang ne répond pas à cette question.
        $this->expectException(DeclaredAnswerNotOffered::class);
        $this->policy(['target:1:p2:ogn-001-298:0'])->choose($this->view(0, [self::FRIEND, self::ENEMY]));
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy([self::ENEMY]);
        $policy->choose($this->view(0, [self::ENEMY]));

        try {
            $policy->choose($this->view(0, [self::ENEMY]));
            self::fail('An exhausted declaration must refuse, never aim at the first unit on its own.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Target, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'target' => [self::ENEMY, self::DONE],
            'showdown' => ['showdown:pass_focus'],
        ]);
        $policy = new DeclaredTargetPolicy($answers);
        $name = 'declared:'.self::ENEMY.','.self::DONE;

        self::assertSame($name, $policy->name());
        $policy->choose($this->view(0, [self::ENEMY]));
        self::assertSame($name, $policy->name(), 'the name does not move when consumed');
        self::assertSame('declared:none', $this->policy([])->name());
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredTargetPolicy
    {
        return new DeclaredTargetPolicy(new DeclaredAnswers(['target' => $ids]));
    }

    /**
     * @param non-empty-list<string> $ids
     */
    private function view(int $stepIndex, array $ids): TargetView
    {
        return new TargetView(
            1,
            $stepIndex,
            array_map(static fn (string $id): OfferedTarget => new OfferedTarget($id, $stepIndex), $ids),
        );
    }
}

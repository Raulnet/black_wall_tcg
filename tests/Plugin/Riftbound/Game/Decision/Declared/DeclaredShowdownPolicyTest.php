<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredShowdownPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\OfferedShowdownAction;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownActionKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée d'un Showdown (fiche 2.8, guideline §9.1) : elle rend la réponse déclarée quand le moteur
 * l'offre, rend le Focus sur la passe déclarée, refuse en nommant l'offre sinon, laisse remonter l'épuisement, et
 * se nomme par son contenu.
 */
final class DeclaredShowdownPolicyTest extends TestCase
{
    private const PASS = 'showdown:pass_focus';

    public function test_an_offered_declared_answer_is_taken_in_declared_order(): void
    {
        $policy = $this->policy(['play:p1:main-3:0', 'activate:p1:board-0:0:0']);
        $view = $this->view();

        self::assertSame('play:p1:main-3:0', $policy->choose($view));
        self::assertSame('activate:p1:board-0:0:0', $policy->choose($view));
    }

    public function test_an_offered_tap_is_returned_as_its_identifier(): void
    {
        // 430.3 — un `add:` offert se déclare et se rend tel quel : seule la passe a une autre forme.
        self::assertSame('add:exhaust:p1:rune-0', $this->policy(['add:exhaust:p1:rune-0'])->choose($this->view()));
    }

    public function test_declaring_the_pass_hands_the_focus_on_rather_than_returning_its_identifier(): void
    {
        // `ShowdownPolicy::choose()` `#null` — la 347.2 se rend par `null`, et le genre est lu de l'offre.
        self::assertNull($this->policy([self::PASS])->choose($this->view()));
    }

    public function test_an_answer_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            $this->policy(['play:p1:main-9:0'])->choose($this->view());
            self::fail('A declared answer the engine does not offer must refuse, never play a neighbour.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::Showdown, $refusal->kind);
            self::assertSame('play:p1:main-9:0', $refusal->declared);
            self::assertSame(
                [self::PASS, 'add:exhaust:p1:rune-0', 'play:p1:main-3:0', 'activate:p1:board-0:0:0'],
                $refusal->offered,
            );
            self::assertStringContainsString(
                '[showdown:pass_focus, add:exhaust:p1:rune-0, play:p1:main-3:0, activate:p1:board-0:0:0]',
                $refusal->getMessage(),
            );
        }
    }

    public function test_the_passes_of_the_other_windows_are_not_the_pass_of_this_one(): void
    {
        // `pass` (305) et `chain:pass_priority` (339) : le Showdown ne les offre pas, l'égalité stricte les refuse.
        foreach (['pass', 'chain:pass_priority'] as $other) {
            try {
                $this->policy([$other])->choose($this->view());
                self::fail(sprintf('"%s" is not the 347.2 and must refuse.', $other));
            } catch (DeclaredAnswerNotOffered $refusal) {
                self::assertSame($other, $refusal->declared);
            }
        }
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy([self::PASS]);
        $policy->choose($this->view());

        try {
            $policy->choose($this->view());
            self::fail('An exhausted declaration must refuse, never pass the Focus on its own.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Showdown, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'showdown' => ['play:p1:main-3:0', self::PASS],
            'reaction' => ['chain:pass_priority'],
        ]);
        $policy = new DeclaredShowdownPolicy($answers);
        $name = 'declared:play:p1:main-3:0,showdown:pass_focus';

        self::assertSame($name, $policy->name());
        $policy->choose($this->view());
        self::assertSame($name, $policy->name(), 'the name does not move when consumed');
        self::assertSame('declared:none', $this->policy([])->name());
    }

    public function test_the_catalog_resolves_the_name_the_policy_gives_itself(): void
    {
        $catalog = new ShowdownPolicyCatalog();

        foreach (['declared:play:p1:main-3:0,showdown:pass_focus', 'declared:none'] as $name) {
            $policy = $catalog->fromName($name);
            self::assertInstanceOf(DeclaredShowdownPolicy::class, $policy, $name);
            self::assertSame($name, $policy->name());
        }

        self::assertNull($catalog->fromName('declared:play:a,,showdown:pass_focus'), 'an empty identifier');
        self::assertNull($catalog->fromName('declared:'), 'an empty declaration is written "none"');
        foreach ($catalog->names() as $offered) {
            self::assertStringStartsNotWith('declared', $offered, 'a form a scenario writes, not a behaviour');
        }
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredShowdownPolicy
    {
        return new DeclaredShowdownPolicy(new DeclaredAnswers(['showdown' => $ids]));
    }

    private function view(): ShowdownView
    {
        return new ShowdownView(1, [
            new OfferedShowdownAction(self::PASS, ShowdownActionKind::Pass, '347.2'),
            new OfferedShowdownAction('add:exhaust:p1:rune-0', ShowdownActionKind::Add, '347.1'),
            new OfferedShowdownAction('play:p1:main-3:0', ShowdownActionKind::Play, '347.1'),
            new OfferedShowdownAction('activate:p1:board-0:0:0', ShowdownActionKind::Activate, '347.1'),
        ], 0, 1, 1);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredPaymentPolicy;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée du paiement (fiche 2.6, guideline §9.1) : elle rend l'option dont le premier tap est celui
 * que la déclaration écrit, refuse en nommant l'offre sinon, laisse remonter l'épuisement, ne consomme rien quand le
 * pool couvre, et se nomme par son contenu.
 */
final class DeclaredPaymentPolicyTest extends TestCase
{
    public function test_an_offered_declared_tap_selects_the_option_it_starts_in_declared_order(): void
    {
        $policy = $this->policy(['add:exhaust:calm-1', 'add:exhaust:fury-1']);
        $options = $this->options();

        self::assertSame($options[1], $policy->choose($options));
        self::assertSame($options[0], $policy->choose($options));
    }

    public function test_a_tap_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            // Une source de la première option, mais pas sa PREMIÈRE : le moteur ne la jouerait pas.
            $this->policy(['add:recycle:fury-2'])->choose($this->options());
            self::fail('A declared tap the engine does not offer must refuse, never tap a neighbour.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::Pay, $refusal->kind);
            self::assertSame('add:recycle:fury-2', $refusal->declared);
            self::assertSame(['add:exhaust:fury-1', 'add:exhaust:calm-1'], $refusal->offered);
            self::assertStringContainsString('[add:exhaust:fury-1, add:exhaust:calm-1]', $refusal->getMessage());
        }
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy(['add:exhaust:fury-1']);
        $policy->choose($this->options());

        try {
            $policy->choose($this->options());
            self::fail('An exhausted declaration must refuse, never pay on its own.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Pay, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_a_pool_that_already_covers_is_not_a_question_and_consumes_nothing(): void
    {
        $answers = new DeclaredAnswers(['pay' => ['add:exhaust:fury-1']]);
        $policy = new DeclaredPaymentPolicy($answers);
        $covered = new PaymentOption();

        self::assertSame($covered, $policy->choose([$covered]));
        self::assertSame(1, $answers->remaining(AwaitingKind::Pay), '`PaymentSolver` `#pool-dabord` — rien à taper');
        self::assertEquals($this->options()[0]->sources, $policy->choose($this->options())->sources);
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'pay' => ['add:exhaust:fury-1', 'add:recycle:calm-1'],
            'discretionary' => ['pass'],
        ]);
        $policy = new DeclaredPaymentPolicy($answers);

        self::assertSame('declared:add:exhaust:fury-1,add:recycle:calm-1', $policy->name());
        $policy->choose($this->options());
        self::assertSame(
            'declared:add:exhaust:fury-1,add:recycle:calm-1',
            $policy->name(),
            'the name does not move when consumed',
        );
        self::assertSame('declared:none', $this->policy([])->name());
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredPaymentPolicy
    {
        return new DeclaredPaymentPolicy(new DeclaredAnswers(['pay' => $ids]));
    }

    /**
     * Deux façons de payer telles que `PaymentSolver` les rend, épuisements d'abord (`PaymentOption` `#ordre`), et une
     * troisième qui commence par le même tap que la première — l'offre ne le répète pas.
     *
     * @return non-empty-list<PaymentOption>
     */
    private function options(): array
    {
        $energy = new AddAbility(AddAbility::ENERGY, null);
        $fury = new AddAbility(AddAbility::POWER, 'fury');

        return [
            new PaymentOption([
                new PaymentSource('fury-1', 'ogn-001', PaymentMode::Exhaust, $energy, 'fury'),
                new PaymentSource('fury-2', 'ogn-001', PaymentMode::Recycle, $fury, 'fury'),
            ]),
            new PaymentOption([new PaymentSource('calm-1', 'ogn-002', PaymentMode::Exhaust, $energy, 'calm')]),
            new PaymentOption([new PaymentSource('fury-1', 'ogn-001', PaymentMode::Exhaust, $energy, 'fury')]),
        ];
    }
}

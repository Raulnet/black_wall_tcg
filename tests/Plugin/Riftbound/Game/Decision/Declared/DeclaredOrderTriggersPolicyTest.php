<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredOrderTriggersPolicy;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OfferedOrder;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OrderTriggersView;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * La politique déclarée de l'ordre des déclenchées (fiche 2.11, guideline §9.1) : elle rend l'ordre déclaré quand
 * le moteur l'offre, une déclaration par lot, refuse en nommant l'offre sinon — dont une permutation qui répète ou
 * omet une déclenchée —, laisse remonter l'épuisement, et se nomme par son contenu.
 */
final class DeclaredOrderTriggersPolicyTest extends TestCase
{
    private const OFFER_OF_TWO = ['order:0,1', 'order:1,0'];
    private const OFFER_OF_THREE = ['order:0,1,2', 'order:0,2,1', 'order:1,0,2', 'order:1,2,0', 'order:2,0,1',
        'order:2,1,0'];

    public function test_an_offered_declared_order_is_taken(): void
    {
        self::assertSame('order:1,0', $this->policy(['order:1,0'])->choose($this->view(self::OFFER_OF_TWO)));
    }

    public function test_one_declaration_per_batch_in_the_order_the_engine_asks(): void
    {
        // `OrderTriggersView` `#une-vue-par-lot` — une question par lot, chacune consomme une entrée.
        $policy = $this->policy(['order:2,0,1', 'order:0,1']);

        self::assertSame('order:2,0,1', $policy->choose($this->view(self::OFFER_OF_THREE)));
        self::assertSame('order:0,1', $policy->choose($this->view(self::OFFER_OF_TWO)));
    }

    public function test_an_order_outside_the_offer_is_refused_naming_the_kind_the_answer_and_the_offer(): void
    {
        try {
            $this->policy(['order:2,1,0'])->choose($this->view(self::OFFER_OF_TWO));
            self::fail('A declared order the engine does not offer must refuse, never play the identity.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame(AwaitingKind::OrderTriggers, $refusal->kind);
            self::assertSame('order:2,1,0', $refusal->declared);
            self::assertSame(self::OFFER_OF_TWO, $refusal->offered);
            self::assertStringContainsString('[order:0,1, order:1,0]', $refusal->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPermutations(): iterable
    {
        yield 'a repeated trigger' => ['order:0,0,1'];
        yield 'an omitted trigger' => ['order:0,1'];
        yield 'the ranks without the prefix' => ['0,1,2'];
    }

    #[DataProvider('invalidPermutations')]
    public function test_a_permutation_that_repeats_or_omits_a_trigger_is_refused(string $declared): void
    {
        try {
            $this->policy([$declared])->choose($this->view(self::OFFER_OF_THREE));
            self::fail('A declared permutation that is not a full order of the batch must refuse.');
        } catch (DeclaredAnswerNotOffered $refusal) {
            self::assertSame($declared, $refusal->declared);
            self::assertSame(self::OFFER_OF_THREE, $refusal->offered);
        }
    }

    public function test_a_full_permutation_the_capped_offer_does_not_carry_is_refused(): void
    {
        // `RiftboundOrderTriggersActions` `#au-dela-du-plafond` — au-delà de quatre, N ordres et non N!.
        $capped = ['order:0,1,2,3,4', 'order:1,0,2,3,4', 'order:2,0,1,3,4', 'order:3,0,1,2,4', 'order:4,0,1,2,3'];

        $this->expectException(DeclaredAnswerNotOffered::class);
        $this->policy(['order:4,3,2,1,0'])->choose($this->view($capped));
    }

    public function test_an_exhausted_declaration_lets_the_named_refusal_through(): void
    {
        $policy = $this->policy(['order:1,0']);
        $policy->choose($this->view(self::OFFER_OF_TWO));

        try {
            $policy->choose($this->view(self::OFFER_OF_TWO));
            self::fail('An exhausted declaration must refuse, never fall back on the identity.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::OrderTriggers, $refusal->kind);
            self::assertSame(1, $refusal->rank);
        }
    }

    public function test_the_name_carries_the_declared_content_for_this_kind_only(): void
    {
        $answers = new DeclaredAnswers([
            'order_triggers' => ['order:1,0', 'order:0,1'],
            'choice' => ['choice:0:p1-h-0'],
        ]);
        $policy = new DeclaredOrderTriggersPolicy($answers);
        $name = 'declared:order:1,0,order:0,1';

        self::assertSame($name, $policy->name());
        $policy->choose($this->view(self::OFFER_OF_TWO));
        self::assertSame($name, $policy->name(), 'the name does not move when consumed');
        self::assertSame('declared:none', $this->policy([])->name());
    }

    /**
     * @param list<string> $ids
     */
    private function policy(array $ids): DeclaredOrderTriggersPolicy
    {
        return new DeclaredOrderTriggersPolicy(new DeclaredAnswers(['order_triggers' => $ids]));
    }

    /**
     * @param non-empty-list<string> $ids
     */
    private function view(array $ids): OrderTriggersView
    {
        return new OrderTriggersView(1, array_map(
            static fn (string $id): OfferedOrder => new OfferedOrder(
                $id,
                array_map('intval', explode(',', substr($id, strlen('order:')))),
            ),
            $ids,
        ));
    }
}

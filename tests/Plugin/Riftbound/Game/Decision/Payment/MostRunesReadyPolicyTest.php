<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Payment;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use PHPUnit\Framework\TestCase;

/**
 * La politique de paiement d'un siège CPU — **le répondeur nommé de la 445**.
 *
 * Ce qu'elle promet est court et il faut qu'il le reste : un Recycle coûte la rune définitivement
 * (417.1.b), un épuisement se rattrape à l'Awaken Phase (315.1.b), donc à coût égal on épuise.
 * Le reste est un départage déterministe et **pas un jugement** : quel domaine il vaut mieux garder
 * prêt est une question de plan de deck, que la task-07 instruit.
 */
final class MostRunesReadyPolicyTest extends TestCase
{
    /** 417.1.b vs 315.1.b — épuiser deux runes vaut mieux que d'en recycler une. */
    public function test_it_prefers_exhausting_over_recycling(): void
    {
        $exhausts = new PaymentOption([$this->exhaust('a'), $this->exhaust('b')]);
        $recycle = new PaymentOption([$this->recycle('c')]);

        self::assertSame($exhausts, (new MostRunesReadyPolicy())->choose([$recycle, $exhausts]));
    }

    /** À nombre égal de Recycle, la moins gourmande — une carte gardée est une carte jouable. */
    public function test_it_then_prefers_spending_fewer_cards(): void
    {
        $two = new PaymentOption([$this->exhaust('a'), $this->exhaust('b')]);
        $one = new PaymentOption([$this->exhaust('c')]);

        self::assertSame($one, (new MostRunesReadyPolicy())->choose([$two, $one]));
    }

    /**
     * **Deux options équivalentes : la première, toujours la même.**
     *
     * C'est ce qui rend une partie CPU rejouable, et c'est aussi l'aveu honnête de cette politique
     * — elle ne prétend pas savoir quel domaine garder.
     */
    public function test_an_arbitrary_tie_is_broken_deterministically(): void
    {
        $first = new PaymentOption([$this->exhaust('a')]);
        $second = new PaymentOption([$this->exhaust('b')]);
        $policy = new MostRunesReadyPolicy();

        self::assertSame($first, $policy->choose([$first, $second]));
        self::assertSame($second, $policy->choose([$second, $first]));
    }

    /** Le nom est ce que `session_decisions.decided_by` consigne : il ne se devine pas. */
    public function test_it_names_itself(): void
    {
        self::assertSame('most_runes_ready', (new MostRunesReadyPolicy())->name());
    }

    private function exhaust(string $id): PaymentSource
    {
        return new PaymentSource($id, 'fury-rune', PaymentMode::Exhaust, AddAbility::ruleGrantedRuneEnergy(), 'fury');
    }

    private function recycle(string $id): PaymentSource
    {
        return new PaymentSource($id, 'fury-rune', PaymentMode::Recycle, AddAbility::recycledRunePower('fury'), 'fury');
    }
}

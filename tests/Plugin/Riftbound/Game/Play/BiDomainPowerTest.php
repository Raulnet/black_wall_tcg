<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use PHPUnit\Framework\TestCase;

/**
 * **135.2.e.6.c — le Power d'une carte BI-DOMAINE se paie dans l'un OU l'autre de ses domaines.**
 *
 * ```
 * 135.2.e.6.c. A [C] shorthand on a card with multiple Domains is processed as any power of that
 *              card's Domains.
 * ```
 *
 * Les trois lecteurs du coût (task-163) : la couverture ({@see CardCost::coveredBy()}), les façons
 * de payer ({@see PaymentSolver}) et le paiement ({@see RunePoolPayment}). Les cartes nommées sont
 * celles du cadrage — `Siphon Power` (Mind / Order, `[2][C]`), `Showstopper` (Body / Order,
 * `[1][C]`), `Stormbringer` (Fury / Body, `[6][C][C]`) et `Guerilla Warfare` (Mind / Chaos,
 * `[2][C]`) — et `Tibbers`, l'exemple d'`[Accelerate]` que la règle cite.
 */
final class BiDomainPowerTest extends TestCase
{
    /** Le coût imprimé d'une carte bi-domaine est représentable, et lu « l'un ou l'autre ». */
    public function test_a_printed_bi_domain_power_is_representable(): void
    {
        $siphon = CardCost::printed(2, 1, ['order', 'mind']);

        self::assertTrue($siphon->isRepresentable(), 'rule 135.2.e.6.c');
        self::assertTrue($siphon->anyOfDomains);
        self::assertSame(['mind', 'order'], $siphon->powerDomains(), 'triés');
        self::assertFalse(CardCost::printed(2, 1, ['mind'])->anyOfDomains, 'une carte mono n’a rien à dire');
    }

    /** Un Power « un de chaque » — deux couleurs additionnées — reste non représentable. */
    public function test_one_of_each_stays_unreadable(): void
    {
        self::assertFalse((new CardCost(0, 2, ['fury', 'calm']))->isRepresentable());
        self::assertFalse(
            CardCost::printed(1, 1, ['fury'])->plus(new CardCost(0, 1, ['calm']))->isRepresentable(),
            '#plus — un coût d’une autre couleur ajouté à une carte mono : un de chaque',
        );
        self::assertFalse(
            CardCost::printed(1, 1, ['mind', 'order'])->plus(new CardCost(0, 1, ['mind']))->isRepresentable(),
            '#plus — un Mind de plus sur un « Mind ou Order » : ni l’un ni l’autre ne se lit plus',
        );
    }

    /** « L'un ou l'autre » survit à une addition sans Power, et à `[Accelerate]` (805.1.b.1). */
    public function test_either_survives_what_adds_no_colour_and_accelerate(): void
    {
        $tibbers = CardCost::printed(8, 2, ['fury', 'chaos']);

        $accelerated = AdditionalCost::Accelerate->appliedTo($tibbers);
        self::assertTrue($accelerated->isRepresentable(), 'rule 805.1.a.1 — « one of the domains »');
        self::assertSame(3, $accelerated->power);
        self::assertTrue($tibbers->plus(new CardCost(1, 0))->isRepresentable());
        self::assertTrue($tibbers->withAnyPower(1)->isRepresentable());
    }

    /** La couverture : un Power de l'un OU de l'autre suffit, un Power d'un troisième domaine non. */
    public function test_the_pool_covers_with_either_domain(): void
    {
        $showstopper = CardCost::printed(1, 1, ['body', 'order']);

        self::assertTrue($showstopper->coveredBy(1, ['body' => 1]));
        self::assertTrue($showstopper->coveredBy(1, ['order' => 1]));
        self::assertTrue($showstopper->coveredBy(1, [AddAbility::UNIVERSAL_POWER => 1]), '163.2.b');
        self::assertFalse($showstopper->coveredBy(1, ['fury' => 1]), 'un domaine que la carte ne porte pas');
    }

    /** `Stormbringer` — deux `[C]`, n'importe quel mélange des deux domaines. */
    public function test_two_points_mix_both_domains(): void
    {
        $stormbringer = CardCost::printed(6, 2, ['fury', 'body']);

        self::assertTrue($stormbringer->coveredBy(6, ['fury' => 1, 'body' => 1]));
        self::assertTrue($stormbringer->coveredBy(6, ['body' => 2]));
        self::assertFalse($stormbringer->coveredBy(6, ['body' => 1, 'calm' => 1]));
        self::assertFalse(
            $stormbringer->withAnyPower(1)->coveredBy(6, ['fury' => 1, 'body' => 1]),
            '809.1.c.1 — le surcoût se compte sur ce qui reste une fois la couleur servie',
        );
        self::assertTrue($stormbringer->withAnyPower(1)->coveredBy(6, ['fury' => 1, 'body' => 1, 'calm' => 1]));
    }

    /**
     * **Le choix de la rune** : une rune Mind et une rune Order conviennent toutes deux, ce qui fait
     * deux façons de payer — le siège tranche. Une seule qui convient n'en fait qu'une.
     */
    public function test_two_fitting_runes_are_two_options_one_is_none_to_ask(): void
    {
        $solver = new PaymentSolver();
        $siphon = CardCost::printed(0, 1, ['mind', 'order']);

        $both = $solver->options($siphon, $this->runes(['mind' => 1, 'order' => 1, 'fury' => 2]));
        self::assertCount(2, $both, 'Mind ou Order : deux options, jamais une rune Fury');
        foreach ($both as $option) {
            self::assertCount(1, $option->sources);
            self::assertSame(PaymentMode::Recycle, $option->sources[0]->mode);
            self::assertContains($option->sources[0]->poolKey(), ['mind', 'order']);
        }

        self::assertCount(1, $solver->options($siphon, $this->runes(['order' => 3, 'fury' => 2])));
        self::assertSame([], $solver->options($siphon, $this->runes(['fury' => 3])));
    }

    /** `#pool-dabord` — un Power déjà au pool dans l'un des domaines paie sans rien taper. */
    public function test_the_pool_pays_first(): void
    {
        $options = (new PaymentSolver())->options(
            CardCost::printed(0, 1, ['mind', 'chaos']),
            $this->runes(['mind' => 2, 'chaos' => 2]),
            0,
            ['chaos' => 1],
        );

        self::assertCount(1, $options);
        self::assertSame([], $options[0]->sources);
    }

    /** `Stormbringer` sur une rune de chaque : il faut les deux, une seule option. */
    public function test_two_points_over_two_runes(): void
    {
        $solver = new PaymentSolver();
        $stormbringer = CardCost::printed(0, 2, ['fury', 'body']);

        $options = $solver->options($stormbringer, $this->runes(['fury' => 1, 'body' => 1]));
        self::assertCount(1, $options);
        self::assertCount(2, $options[0]->sources);

        self::assertCount(3, $solver->options($stormbringer, $this->runes(['fury' => 2, 'body' => 2])), '2F, 1F+1B, 2B');
    }

    /** Le paiement dépense la colonne qui porte le Power, dans l'ordre des domaines triés. */
    public function test_the_payment_spends_whichever_column_holds_it(): void
    {
        $game = Boardgame::newDuel('m-bi-domain', 'Alice', 'Bo', rngSeed: 7);
        $player = $game->player(0);
        $player->setEnergy(2);
        $player->addPower('order', 1);
        $player->addPower('fury', 1);

        (new RunePoolPayment())->spend($player, CardCost::printed(2, 1, ['mind', 'order']));

        self::assertSame(0, $player->powerAvailable('order'), 'la colonne Order a payé');
        self::assertSame(1, $player->powerAvailable('fury'), 'le Fury reste');
        self::assertSame(0, $player->energy());
    }

    /**
     * @param array<string, int> $byDomain
     *
     * @return list<PaymentSource>
     */
    private function runes(array $byDomain): array
    {
        $sources = [];
        foreach ($byDomain as $domain => $count) {
            for ($i = 0; $i < $count; $i++) {
                $id = sprintf('p0:%s-%d:0', $domain, $i);
                $sources[] = new PaymentSource(
                    $id,
                    $domain.'-rune',
                    PaymentMode::Exhaust,
                    AddAbility::ruleGrantedRuneEnergy(),
                    $domain,
                );
                $sources[] = new PaymentSource(
                    $id,
                    $domain.'-rune',
                    PaymentMode::Recycle,
                    AddAbility::recycledRunePower($domain),
                    $domain,
                );
            }
        }

        return $sources;
    }
}

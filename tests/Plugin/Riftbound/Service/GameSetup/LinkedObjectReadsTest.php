<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectHasLethalDamage;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **359.3.e.14 / 359.3.e.13 — deux lectures sur un objet LIÉ** (task-144, T1).
 *
 * ```
 * 321.        A cleanup cannot occur during a Resolution.
 * 323.4.      3b. All Units that have Lethal Damage marked on them are killed …
 * 359.3.e.13. A spell or ability that moves something to a different zone as a cost or effect can
 *             "look back" at its characteristics before it changes zones.
 * ```
 *
 * `Disintegrate` (« *Deal 3 to a unit at a battlefield. If this kills it, draw 1.* ») lit les
 * Lethal Damage de l'objet frappé au rang qui suit — la mort n'a pas encore eu lieu (321).
 * `Get Excited!` (« *Discard 1. Deal its Energy cost as damage to a unit at a battlefield.* ») lit
 * le coût IMPRIMÉ de la carte que la réponse de la 423.1.a a prise et figée au rang de la défausse.
 * Les deux sont joués de bout en bout : jeu, résolution, réponse, reprise.
 */
final class LinkedObjectReadsTest extends KernelTestCase
{
    private const DISINTEGRATE = 'ogn-005-298';
    private const GET_EXCITED = 'ogn-008-298';

    /** `Shipyard Skulker` — 3 Might, 3 Energy, aucun texte. */
    private const THREE_MIGHT = 'ogn-175-298';

    /** `Mountain Drake` — 10 Might, aucun texte : elle encaisse sans mourir. */
    private const TEN_MIGHT = 'ogn-142-298';

    /** **La compilation** : le `conditional` lit le rang 0, sous le prédicat des Lethal Damage. */
    public function test_disintegrate_reads_the_lethal_damage_of_the_rank_it_struck(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::DISINTEGRATE);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);

        $conditional = $compiled->effect?->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertInstanceOf(BoundObjectHasLethalDamage::class, $conditional->condition);
        self::assertSame(0, $conditional->subjectStep, 'rule 359.3.e.14');
        self::assertSame('323.5', $conditional->condition->rule());
    }

    /** **323.4 lue à l'exécution** : 3 dégâts sur 3 Might tuent, donc la carte pioche. */
    public function test_disintegrate_draws_when_the_damage_is_lethal(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWith(self::DISINTEGRATE, self::THREE_MIGHT, energy: 4, power: 0);
        $this->playAndResolve($board);

        self::assertCount(1, $board->player(0)->hand->cards(), 'rule 359.3.e.14 : la pioche a eu lieu');
        self::assertSame(0, $board->player(0)->mainDeck->count(), 'rule 413');
    }

    /** **Et non létal, rien** : 3 dégâts sur 10 Might ne tuent pas, la branche est ignorée. */
    public function test_disintegrate_does_not_draw_when_the_unit_survives(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWith(self::DISINTEGRATE, self::TEN_MIGHT, energy: 4, power: 0);
        $this->playAndResolve($board);

        self::assertSame(3, $board->findCard('p1:target')?->damage(), 'rule 417');
        self::assertCount(0, $board->player(0)->hand->cards(), 'rule 359.3.e : la condition est fausse');
        self::assertSame(1, $board->player(0)->mainDeck->count());
    }

    /** **La compilation** : le montant est le coût de la carte prise au rang de la défausse. */
    public function test_get_excited_reads_the_energy_cost_of_the_discarded_rank(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::GET_EXCITED);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);

        $derived = $compiled->effect?->steps[1]->derivedAmount;
        self::assertEquals(DerivedAmount::ofBoundStat(0, DerivedStat::EnergyCost), $derived);
    }

    /**
     * **359.3.e.13 de bout en bout** : la carte défaussée (3 Energy) est au Trash quand le pas
     * suivant la relit, et c'est son coût IMPRIMÉ qui frappe.
     */
    public function test_get_excited_deals_the_energy_cost_of_the_card_it_discarded(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWith(self::GET_EXCITED, self::TEN_MIGHT, energy: 2, power: 1);
        $board->player(0)->hand->add(new CardInstance('p0:spare', self::THREE_MIGHT, 0, 0, ZoneId::Hand));

        $this->playAndResolve($board);

        self::assertNotNull($board->suspendedResolution(), 'rule 422.1.a : la défausse demande');
        $this->action()->chooseDiscard($board, 0, 'choice:0:p0:spare');
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(0)->trash->contains('p0:spare'), 'rule 422.1');
        self::assertTrue(
            $board->turnLedger()->seatDid(\App\Plugin\Riftbound\Game\Trigger\GameEvent::CardDiscarded, 0),
            '⚖️ n°2 — la défausse d’instruction est au registre, comme celle d’un coût',
        );
        self::assertSame(3, $board->findCard('p1:target')?->damage(), 'rule 359.3.e.13 : son Energy imprimée');
    }

    /** **359.3.f.2.a — une main vide ne défausse rien**, et le montant sans référent est ignoré. */
    public function test_get_excited_with_an_empty_hand_deals_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWith(self::GET_EXCITED, self::TEN_MIGHT, energy: 2, power: 1);
        $this->playAndResolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 422.4 : rien à demander');
        self::assertSame(0, $board->findCard('p1:target')?->damage(), 'rule 359.3.f.2.a');
    }

    private function playAndResolve(Boardgame $board): void
    {
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        $this->action()->play($board, 0, 'p0:spell', $base);

        self::assertCount(1, $board->chain()->items(), 'rule 359.3 : le sort attend sur la Chain');
        $this->action()->resolve($board);
    }

    /** Main Phase, le sort en main, UNE unité ennemie à un Battlefield (355.10.d.2), un deck d'une carte. */
    private function boardWith(string $spell, string $target, int $energy, int $power): Boardgame
    {
        $board = Boardgame::newDuel('m-linked-reads', 'Alice', 'Bo', rngSeed: 144);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->hand->add(new CardInstance('p0:spell', $spell, 0, 0, ZoneId::Hand));
        $board->player(0)->mainDeck->add(new CardInstance('p0:deck:0', self::TEN_MIGHT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->setEnergy($energy);
        if ($power > 0) {
            $board->player(0)->addPower('fury', $power);
        }

        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:target', $target, 1, 1, ZoneId::Battlefield));

        return $board;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::DISINTEGRATE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

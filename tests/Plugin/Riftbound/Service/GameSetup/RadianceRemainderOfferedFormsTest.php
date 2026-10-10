<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-219 T1 — une forme REMISÉE que le joueur déclare** : « *Once each turn, while I'm at a battlefield, you may
 * pay [1][A] less to play a gear* » (`Orianna, Mechanical Marvel`, 356.4.a, 383.3.e, 420.4.b).
 */
final class RadianceRemainderOfferedFormsTest extends KernelTestCase
{
    private const ORIANNA = 'rad-068-167';

    private const ORIANNA_ALT = 'rad-068a-167';

    private const BLADE = 'rad-150-167';

    /** `Mask of Foresight` — un gear à [2], sans Power. */
    private const GEAR = 'ogn-060-298';

    /** `Mountain Drake` — une unité. */
    private const UNIT = 'ogn-142-298';

    /** `Altar to Unity` — un Battlefield qui n'offre rien. */
    private const BATTLEFIELD = 'ogn-275-298';

    public function test_orianna_compiles(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::ORIANNA, self::ORIANNA_ALT] as $card) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($card);
            self::assertTrue($compilation->isExecutable, $card . ' : ' . $compilation->detail);
        }
    }

    public function test_the_discounted_form_is_offered_to_a_gear_while_orianna_is_at_a_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $ids = $this->playIds($this->oriannaBoard(atABattlefield: true), 'p0:gear');
        self::assertContains("play:p0:gear:base", $ids, "la forme imprimée reste");
        self::assertContains('play:p0:gear:base:discount@p0:ori', $ids, 'rule 356.4.a : la forme remisée, provenance Orianna');

        self::assertSame([], $this->discounted($this->playIds($this->oriannaBoard(atABattlefield: false), 'p0:gear')), 'rule 131.4 : « while I’m at a battlefield »');
        self::assertSame([], $this->discounted($this->playIds($this->oriannaBoard(atABattlefield: true), 'p0:unit')), 'rule 356.4.a : « to play a gear »');
    }

    public function test_the_declared_discount_is_paid_and_noted_once_each_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->oriannaBoard(atABattlefield: true);
        $board->player(0)->hand->add(new CardInstance('p0:gear2', self::GEAR, 0, 0, ZoneId::Hand));
        $energy = $board->player(0)->energy();
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $parsed = RiftboundTurnActions::parsePlay('play:p0:gear:base:discount@p0:ori');
        \assert($parsed !== null);

        $this->service(RiftboundPlayCardAction::class)->play(
            $board,
            0,
            $parsed['instanceId'],
            $offer['base'],
            $parsed['destination'],
            $parsed['additionalCost'],
            $parsed['provenances'],
        );

        self::assertNotNull($board->player(0)->base->find('p0:gear'), 'joué à la Base');
        self::assertSame($energy - 1, $board->player(0)->energy(), 'rule 356.4.a / 356.6 : [2] moins [1][A]');
        self::assertSame([], $this->discounted($this->playIds($board, 'p0:gear2')), 'rule 383.3.e : « Once each turn »');
        self::assertContains("play:p0:gear2:base", $this->playIds($board, 'p0:gear2'), 'la forme imprimée reste');
    }

    public function test_the_plain_form_does_not_spend_the_discount(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->oriannaBoard(atABattlefield: true);
        $board->player(0)->hand->add(new CardInstance('p0:gear2', self::GEAR, 0, 0, ZoneId::Hand));
        $energy = $board->player(0)->energy();
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);

        $this->service(RiftboundPlayCardAction::class)->play($board, 0, 'p0:gear', $offer["base"], "base");

        self::assertSame($energy - 2, $board->player(0)->energy(), 'rule 356.4.a : non déclarée, la remise ne s’applique pas');
        self::assertContains('play:p0:gear2:base:discount@p0:ori', $this->playIds($board, 'p0:gear2'), 'rule 383.3.e : l’usage n’est pas noté');
    }

    public function test_blade_of_the_exile_reads_two_forms_of_its_equip_cost(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = $this->service(RiftboundEffectCompiler::class);
        $compilation = $compiler->compile(self::BLADE);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::BLADE);
        self::assertIsArray($artifact);
        $activation = (new \ReflectionMethod($compiler, 'activationOf'))->invoke($compiler, self::BLADE, 'p0:blade', 0, $artifact['abilities'][0], null);
        self::assertInstanceOf(RiftboundActivation::class, $activation);
        self::assertCount(2, $activation->forms, 'rule 818.1.c.3 : « [A] or exhaust a friendly unit »');

        [$rune, $exhaust] = $activation->offeredForms();
        self::assertSame(0, $rune->form);
        self::assertSame(1, $rune->costs->resources->anyPower, 'rule 135.2.e.5 : [A]');
        self::assertNull($rune->costs->exhaust);
        self::assertSame(1, $exhaust->form);
        self::assertSame(0, $exhaust->costs->resources->anyPower);
        self::assertNotNull($exhaust->costs->exhaust, 'rule 415.4 : l’unité à épuiser se désigne');
        self::assertSame(1, $exhaust->costs->questionCount());

        $item = new ChainItem('p0:blade', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        self::assertSame($activation, $activation->forItem($item), 'un item sans forme déclarée');
        $item->choose(ChainItem::COST_FORM, 1);
        self::assertNotNull($activation->forItem($item)->costs->exhaust, 'rule 355.15 : la forme déclarée');
    }

    public function test_the_form_travels_in_the_activate_identifier(): void
    {
        self::assertSame('activate:p0:blade:0@1', RiftboundTurnActions::activateActionId('p0:blade', 0, null, 1));
        self::assertSame('activate:p0:blade:0', RiftboundTurnActions::activateActionId('p0:blade', 0), 'une forme unique n’écrit rien');
        self::assertSame(
            ['instanceId' => 'p0:blade', 'abilityIndex' => 0, 'borrowedCardId' => null, 'form' => 1],
            RiftboundTurnActions::parseActivate('activate:p0:blade:0@1'),
        );
        self::assertNull(RiftboundTurnActions::parseActivate('activate:p0:blade:0@x'));
    }

    public function test_the_equip_of_blade_stays_unoffered_while_its_effect_text_is_not_honoured(): void
    {
        $this->skipWithoutArtifacts();

        // 136.2.c / 718.3 — « *[Ganking]* » accordé au porteur n'est appliqué par aucun lecteur (`#effect-text-honore`).
        self::assertFalse($this->service(RiftboundEffectCompiler::class)->effectTextIsHonoured(self::BLADE));
        self::assertSame([], $this->activateIds($this->bladeBoard(), 'p0:blade'));
    }

    private function bladeBoard(): Boardgame
    {
        $board = $this->oriannaBoard(atABattlefield: false);
        $board->player(0)->base->add(new CardInstance('p0:blade', self::BLADE, 0, 0, ZoneId::Base));
        $unit = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $unit->setExhausted(false);
        $board->player(0)->base->add($unit);
        $board->player(0)->addPower('calm', 1);

        return $board;
    }

    /** @return list<string> */
    private function activateIds(Boardgame $board, string $instanceId): array
    {
        $seatOffer = $this->service(RiftboundSeatOffer::class);
        $ids = array_column($seatOffer->legalActions($seatOffer->of($board, 0)), 'id');

        return array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'activate:' . $instanceId . ':')));
    }

    private function oriannaBoard(bool $atABattlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-219', 'Alice', 'Bo', rngSeed: 219, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([new Battlefield(new CardInstance('bf:a', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone))]);

        if ($atABattlefield) {
            $board->battlefieldAt(0)->units->add(new CardInstance('p0:ori', self::ORIANNA, 0, 0, ZoneId::Battlefield));
        } else {
            $board->player(0)->base->add(new CardInstance('p0:ori', self::ORIANNA, 0, 0, ZoneId::Base));
        }

        $board->player(0)->hand->add(new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('body', 2);

        return $board;
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private function discounted(array $ids): array
    {
        return array_values(array_filter($ids, static fn (string $id): bool => str_contains($id, ':discount@')));
    }

    /** @return list<string> */
    private function playIds(Boardgame $board, string $instanceId): array
    {
        $seatOffer = $this->service(RiftboundSeatOffer::class);
        $ids = array_column($seatOffer->legalActions($seatOffer->of($board, 0)), 'id');

        return array_values(array_filter(
            $ids,
            static fn (string $id): bool => preg_match('/^play:' . preg_quote($instanceId, '/') . '(?=$|[:@])/', $id) === 1,
        ));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::ORIANNA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

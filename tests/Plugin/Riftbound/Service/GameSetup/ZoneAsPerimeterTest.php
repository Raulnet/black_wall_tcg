<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **198 / 355.9.a / 355.10.b — la ZONE comme périmètre** (task-157, T1) : « *at the same
 * battlefield* » (`Facebreaker`), « *Choose a battlefield … units there* » (`Siphon Power`),
 * « *a friendly unit in your base* » (`Showstopper`, `Stormbringer`), « *an enemy unit in a base* »
 * (`Yone, Blademaster`), « *a unit at a battlefield I moved to or from* » (`Akali, Deadly Weapon`).
 */
final class ZoneAsPerimeterTest extends KernelTestCase
{
    private const FACEBREAKER = 'ogn-220-298';

    private const SIPHON_POWER = 'ogn-266-298';

    private const SHOWSTOPPER = 'ogn-270-298';

    private const STORMBRINGER = 'ogn-250-298';

    private const YONE = 'sfd-116-221';

    private const AKALI = 'ven-021-166';

    /** « *Choose a friendly unit and a battlefield. Move all enemy units at that battlefield with less Might than the chosen unit to their base.* » */
    private const STARE_DOWN = 'unl-107-219';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 355.16 — l'unité amie de la Base n'est pas offerte : aucun ennemi ne l'attend au même lieu. */
    public function test_facebreaker_offers_only_a_friendly_unit_sharing_a_battlefield_with_an_enemy(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:fb', self::FACEBREAKER, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:alone', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away2', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $this->action()->play($board, 0, 'p0:fb', $this->base($board));

        $first = $this->targets()->outstanding($board, null);
        self::assertNotNull($first);
        self::assertSame(['p0:there', 'p0:alone'], array_column($first['actions'], 'instanceId'), 'rule 355.16 : pas la Base');
        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p0:there'), $this->base($board));

        // 355.10.d.2 — au même Battlefield, une seule candidate : posée sans question.
        self::assertNull($this->targets()->outstanding($board, null), 'rule 198.2 : au même Battlefield');

        $this->action()->resolve($board);

        self::assertTrue($board->battlefieldAt(0)->units->find('p0:there')?->isStunned(), 'rule 424');
        self::assertTrue($board->battlefieldAt(0)->units->find('p1:there')?->isStunned(), 'rule 424');
        self::assertFalse($board->battlefieldAt(1)->units->find('p1:away')?->isStunned());
    }

    public function test_facebreaker_is_not_offered_when_no_battlefield_holds_both(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:fb', self::FACEBREAKER, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));

        self::assertFalse($this->isOffered($board, 'p0:fb'), 'rule 355.8 / 355.16');
    }

    /**
     * 355.9.a / 199.1 — un Battlefield est désigné, et « *there* » est sa Location. La carte est
     * bi-domaine à Power (`CardCost` `#domaine`), donc jamais offerte : l'effet est exécuté seul.
     */
    public function test_siphon_power_designates_a_battlefield_and_modifies_units_there_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $mine = new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $theirs = new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $away = new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($mine);
        $board->battlefieldAt(0)->units->add($theirs);
        $board->battlefieldAt(1)->units->add($away);
        $before = $this->layers()->of($board, $mine);

        $effect = $this->compiler()->compile(self::SIPHON_POWER)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->targetRequirements()[0];
        self::assertSame(['bf:0', 'bf:1'], array_column($this->view()->legalFor($board, 0, $requirement), 'instanceId'), 'rule 355.9.a');

        $this->executor()->execute($board, 0, $effect, [0 => 'bf:0']);

        self::assertSame($before + 1, $this->layers()->of($board, $mine), 'rule 198.2');
        self::assertSame($before - 1, $this->layers()->of($board, $theirs), 'rule 198.2');
        self::assertSame($before, $this->layers()->of($board, $away), 'un autre Battlefield');
    }

    /** 198.1 — « *in your base* » : la Base du choisisseur, et rien d'autre. */
    public function test_showstopper_designates_only_a_friendly_unit_in_its_own_base(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:home', self::VANILLA, 1, 1, ZoneId::Base));

        $effect = $this->compiler()->compile(self::SHOWSTOPPER)->effect;
        self::assertNotNull($effect);
        $legal = $this->view()->legalFor($board, 0, $effect->targetRequirements()[0]);
        self::assertSame(['p0:home'], array_column($legal, 'instanceId'), 'rule 198.1');
        self::assertTrue($effect->steps[1]->choosesLocation, 'rule 451.1 : « to a battlefield »');
    }

    /** 355.10.b — le Battlefield d'un `each` est une cible, et « *its Might* » est celle de l'unité choisie. */
    public function test_stormbringer_compiles_its_battlefield_as_a_designation(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::STORMBRINGER)->effect;
        self::assertNotNull($effect);
        $steps = $effect->steps;
        self::assertCount(4, $steps);
        self::assertInstanceOf(DesignationInstruction::class, $steps[0]->effect);
        self::assertTrue($steps[0]->requirement?->atBase);
        self::assertSame(TargetController::Friendly, $steps[0]->requirement->baseOwner);
        self::assertSame(['battlefield'], $steps[1]->requirement?->cardTypeIds, 'rule 355.10.b');
        self::assertSame(ExecutableEffect::DealDamage, $steps[2]->effect);
        self::assertSame(1, $steps[2]->eachRequirement?->atLocationOfStep, 'rule 198.2');
        self::assertSame(0, $steps[2]->derivedAmount?->subjectStep, 'rule 359.3.e.14');
        self::assertSame(0, $steps[3]->boundToStep);
        self::assertSame(1, $steps[3]->movesToLocationOfStep, 'rule 448.1');
    }

    public function test_stormbringer_deals_its_might_there_then_moves_the_unit_there(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:target', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $effect = $this->compiler()->compile(self::STORMBRINGER)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:home', 1 => 'bf:1']);

        self::assertNotNull($board->player(1)->trash->find('p1:target'), 'rule 418 : sa Might, 3 dégâts à 3 [M]');
        self::assertSame(0, $board->battlefieldAt(0)->units->find('p1:away')?->damage(), 'un autre Battlefield');
        self::assertSame('battlefield:1', $board->locationOf('p0:home'), 'rule 448.1');
    }

    /** 355.9.a / 198.2 — `Stare Down` (UNL), entrée non annoncée : offerte, puis bornée au Battlefield désigné. */
    public function test_stare_down_is_offered_and_moves_only_the_weaker_enemies_there(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:sd', self::STARE_DOWN, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);
        $board->player(0)->base->add(new CardInstance('p0:big', self::YONE, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:weak', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));

        self::assertTrue($this->isOffered($board, 'p0:sd'), 'rule 355.9.a : un Battlefield est une candidate');

        $effect = $this->compiler()->compile(self::STARE_DOWN)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:big', 1 => 'bf:0']);

        self::assertNotNull($board->player(1)->base->find('p1:weak'), 'rule 198.2 : « at that battlefield »');
        self::assertNotNull($board->battlefieldAt(1)->units->find('p1:away'), 'un autre Battlefield');
    }

    public function test_yone_reads_an_enemy_unit_in_any_base(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->compiler()->compileAbility(self::YONE, 1)->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->atBase, 'rule 198.1');
        self::assertNull($requirement->baseOwner, '« a base » : n’importe laquelle');
    }

    /** 421.1 — « *to or from* » : les deux Locations du Move, lues sur l'item. */
    public function test_akali_is_bounded_to_the_locations_of_the_move(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->compiler()->compileAbility(self::AKALI, 1)->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->atEventLocations);

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:from', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:other', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:home', self::VANILLA, 1, 1, ZoneId::Base));

        $legal = $this->view()->legalFor($board, 0, $requirement, eventLocations: ['battlefield:0', 'base:0']);
        self::assertSame(['p1:from'], array_column($legal, 'instanceId'), 'rule 421.1 : un Battlefield du Move');
        self::assertSame([], $this->view()->legalFor($board, 0, $requirement), 'aucun fait, aucune candidate');

        $bare = new TargetRequirement(['unit'], atBase: true, baseOwner: TargetController::Enemy);
        self::assertSame(['p1:home'], array_column($this->view()->legalFor($board, 0, $bare), 'instanceId'));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-157-t1', 'Alice', 'Bo', rngSeed: 157, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function isOffered(Boardgame $board, string $instanceId): bool
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return true;
            }
        }

        return false;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function layers(): LayersResolver
    {
        $service = static::getContainer()->get(LayersResolver::class);
        \assert($service instanceof LayersResolver);

        return $service;
    }

    private function targets(): RiftboundTargetChoice
    {
        $service = static::getContainer()->get(RiftboundTargetChoice::class);
        \assert($service instanceof RiftboundTargetChoice);

        return $service;
    }

    private function view(): RiftboundTargetView
    {
        $service = static::getContainer()->get(RiftboundTargetView::class);
        \assert($service instanceof RiftboundTargetView);

        return $service;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::FACEBREAKER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

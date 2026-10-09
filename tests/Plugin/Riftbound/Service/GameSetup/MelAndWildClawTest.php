<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-207 — `Mel, Newly Awakened` et `Wild Claw`** : les deux populations sous `[Empowered]` (426.1, 370.1.b),
 * et le Reflexive Trigger posé par un SORT (388.1, 389.1). Aucune liste ne joue les trois impressions au MainDeck :
 * ces parties scénarisées tiennent lieu de mesure (`docs/tasks/task-207-*.md`).
 */
final class MelAndWildClawTest extends KernelTestCase
{
    private const MEL = 'ven-069-166';

    private const MEL_ALT = 'ven-069a-166';

    /** `Frigid Touch` — « *Give a unit -2 [M] this turn.* » */
    private const FRIGID_TOUCH = 'sfd-066-221';

    private const WILD_CLAW = 'ven-089-166';

    /** `Arena Bar` — un gear à 3 Energy, une activée seulement. */
    private const GEAR = 'ogn-124-298';

    /** `Abandon` — un sort quelconque, la carte d'un item contré. */
    private const SPELL = 'unl-131-219';

    /** `Mega-Mech` — une unité sans texte, 8 [M] : assez pour que -4 ne touche pas le plancher. */
    private const VANILLA = 'ogn-088-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    public function test_both_mel_prints_enter(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::MEL, self::MEL_ALT] as $mel) {
            $compiled = $this->compiler()->compile($mel);
            self::assertTrue($compiled->isExecutable, $mel . ' : ' . $compiled->detail);
            self::assertCount(1, $this->service(PrintedCharacteristics::class)->mightReductionAmplifiers($mel));
            $restrictions = $this->service(PrintedCharacteristics::class)->permissionRestrictions($mel);
            self::assertCount(1, $restrictions);
            self::assertSame(PassivePermission::BeCountered, $restrictions[0]->permission);
            self::assertTrue($restrictions[0]->includesAbilities, 'rule 425.1.a : « spells and abilities »');
        }
    }

    /**
     * 426.1 / 359.3.e.6 — sous un Mel Empowered, le contre d'un sort OU d'une capacité de son contrôleur ne fait
     * rien et l'item reste ; un item adverse se contre ; un Mel qui n'est pas Empowered ne protège rien.
     */
    public function test_a_counter_is_ignored_under_an_empowered_mel(): void
    {
        $this->skipWithoutArtifacts();

        /** @var list<array{bool, int, bool}> $cases [Mel Empowered, contrôleur du sort, contré] */
        $cases = [[true, 0, false], [true, 1, true], [false, 0, true]];

        foreach ($cases as [$empowered, $seat, $countered]) {
            $board = $this->board();
            $mel = new CardInstance('p0:mel', self::MEL, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($mel);

            if ($empowered) {
                $mel->empower();
            }

            $spell = $this->finalizedSpell($board, 'p' . $seat . ':spell', $seat);

            self::assertSame($countered, $this->counter()->perform($board, 'p' . $seat . ':spell'));
            self::assertSame(
                $countered ? [] : [$spell],
                $board->chain()->items(),
                sprintf('Empowered %s, siège %d', $empowered ? 'oui' : 'non', $seat),
            );
        }

        // 426.1.a — « *spells AND ABILITIES* » : une capacité du même contrôleur est protégée aussi.
        $board = $this->board();
        $mel = new CardInstance('p0:mel', self::MEL, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($mel);
        $mel->empower();
        $ability = new ChainItem('p0:mel', 0, ChainItemKind::Ability, sourceAbilityIndex: 0, awaitsController: false);
        $ability->finalize();
        $board->pushChainItem($ability);

        self::assertFalse($this->counter()->perform($board, 'p0:mel', includesAbilities: true));
        self::assertSame([$ability], $board->chain()->items());
    }

    /**
     * 370.1.b / 355.9 / 372 — « *give -[M] to a unit it chooses … an additional -1 [M]* » : -2 se lit -3 sous un
     * Mel Empowered, -4 sous deux ; rien sous un Mel qui n'est pas Empowered ; rien pour un item adverse.
     */
    public function test_a_minus_two_reads_minus_three_under_each_empowered_mel(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::FRIGID_TOUCH);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->effect);
        $rank = $this->modifierRank($compiled->effect);

        // [Mel Empowered, Mel non Empowered, contrôleur du sort, baisse attendue]
        foreach ([[1, 0, 0, 3], [2, 0, 0, 4], [0, 1, 0, 2], [1, 0, 1, 2], [1, 1, 0, 3]] as [$on, $off, $seat, $drop]) {
            $board = $this->board();

            for ($i = 0; $i < $on + $off; ++$i) {
                $mel = new CardInstance('p0:mel' . $i, $i % 2 === 0 ? self::MEL : self::MEL_ALT, 0, 0, ZoneId::Base);
                $board->player(0)->base->add($mel);

                if ($i < $on) {
                    $mel->empower();
                }
            }

            $unit = new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
            $board->battlefields()[0]->units->add($unit);
            $might = $this->service(UnitMight::class);
            $before = $might->of($board, $unit);
            self::assertNotNull($before);

            $this->executor()->execute($board, $seat, $compiled->effect, [$rank => 'p1:unit'], sourceInstanceId: 'p' . $seat . ':ft');

            self::assertSame(
                $before - $drop,
                $might->of($board, $unit),
                sprintf('%d Mel Empowered, %d non, siège %d', $on, $off, $seat),
            );
        }
    }

    /**
     * 437.1 / 428 / 420.3 / 388.1 / 389.1 — « *Look at the top 5 … banish a unit or gear … play it, reducing its
     * Energy cost by [5]. Recycle the rest. Then you may do this: Empower it.* » : le gear banni est joué pour rien,
     * le reste recyclé, la question posée ; oui → un item Pending (la branche du SORT) dont l'objet est le gear, qui
     * survit au sort parti au Trash et Empower le gear.
     */
    public function test_wild_claw_empowers_what_it_played_through_a_reflexive_trigger(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::WILD_CLAW);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        $last = $compiled->effect->steps[count($compiled->effect->steps) - 1];
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $last->effect);
        self::assertTrue($last->effect->always, 'rule 387.2 : aucune condition');
        self::assertSame(0, $last->effect->carriesStep, 'rule 359.3.e.14 : « it » est la carte prise au rang 0');
        self::assertTrue($last->isOptional(), 'rule 383.3.a.3 : « you may »');

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:claw', self::WILD_CLAW, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(7);
        $board->player(0)->addPower('body', 1);
        $board->player(0)->mainDeck->add(new CardInstance('p0:under', self::VANILLA, 0, 0, ZoneId::MainDeck));

        foreach (['p0:u1', 'p0:gear', 'p0:u2', 'p0:u3', 'p0:u4'] as $id) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $id === 'p0:gear' ? self::GEAR : self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        $this->action()->play($board, 0, 'p0:claw', $this->base($board));
        $this->action()->resolve($board);
        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()?->stage, 'rule 436.1 : le lot');

        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:gear'));
        $this->action()->resumeResolution($board);

        $gear = $board->player(0)->base->find('p0:gear');
        self::assertNotNull($gear, 'rule 419.3 : le gear banni est joué');
        self::assertSame(0, $board->player(0)->energy(), 'rule 356.4 : [5] de moins — le gear à 3 ne coûte rien');
        $deck = $board->player(0)->mainDeck->cards();
        self::assertSame('p0:under', $deck[count($deck) - 1]->instanceId, 'rule 416 : le reste part SOUS la carte d’en dessous');
        self::assertCount(5, $board->player(0)->mainDeck->cards(), 'rule 416 : le reste recyclé, sous le deck');
        self::assertFalse($gear->isEmpowered(), 'la question n’est pas encore répondue');

        // 383.3.a.3 — « *Then you may do this* » : la question, puis oui.
        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::acceptActionId('p0:claw'));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->trash->find('p0:claw'), 'rule 359.3.d : le sort est au Trash');
        $items = $board->chain()->items();
        self::assertCount(1, $items, 'rule 388.1 : la branche est un item Pending');
        self::assertSame(ChainItemKind::Ability, $items[0]->kind);
        self::assertNull($items[0]->sourceAbilityIndex, 'la branche d’un SORT n’a pas de rang de capacité');
        self::assertSame('p0:gear', $items[0]->identity->instanceId, '« it »');

        // schéma 1.93 — la branche d'un sort se relit telle quelle.
        $read = ChainItem::fromArray($items[0]->jsonSerialize());
        self::assertSame($items[0]->jsonSerialize(), $read->jsonSerialize());
        self::assertSame(0, $read->reflexiveBranch);

        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);

        self::assertTrue($gear->isEmpowered(), 'rule 441.1 : « Empower it »');
        self::assertSame([], $board->chain()->items());
    }

    /** Schéma 1.93 — une branche réflexe reste une CAPACITÉ : un item de sort qui en porterait une lève. */
    public function test_a_reflexive_branch_is_still_an_ability(): void
    {
        $this->expectException(\LogicException::class);

        new ChainItem('p0:claw', 0, ChainItemKind::Spell, reflexiveBranch: 0);
    }

    private function modifierRank(CompiledEffect $effect): int
    {
        foreach ($effect->steps as $rank => $step) {
            if ($step->effect instanceof ModifierInstruction) {
                return $rank;
            }
        }

        self::fail('Frigid Touch donne un -[M]');
    }

    private function finalizedSpell(Boardgame $board, string $instanceId, int $seat): ChainItem
    {
        $board->chain()->zone->add(new CardInstance($instanceId, self::SPELL, $seat, $seat, ZoneId::Chain));
        $item = new ChainItem($instanceId, $seat, ChainItemKind::Spell, origin: ZoneId::Hand);
        $item->finalize();
        $board->pushChainItem($item);

        return $item;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-207', 'Alice', 'Bo', rngSeed: 207, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function counter(): Counter
    {
        return $this->service(Counter::class);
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::MEL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

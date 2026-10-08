<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\LethalDamage;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-193 — le reliquat d'UNL (3/3) : jouer hors du chemin standard, les Replacements et les dégâts.**
 * Chaque texte par la règle qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU
 * (ce que la lecture répond) — des parties scénarisées pour les textes qu'aucune liste ne joue.
 */
final class UnleashedRemainderPlayAndDamageTest extends KernelTestCase
{
    private const CURSED_SARCOPHAGUS = 'unl-148-219';

    private const ELDER_DRAGON = 'unl-118-219';

    private const LOTUS_TRAP = 'unl-013-219';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 427.1 / 427.3 / 108.6 — « *When you play this, banish all units from your trash. [E]: Play a unit
     * banished with this. (You must pay its costs.)* » : le Banish part du Trash du contrôleur, chaque carte
     * porte la marque de la source, et l'activée désigne au Bannissement ce que CETTE source a banni.
     */
    public function test_cursed_sarcophagus_banishes_from_the_trash_and_plays_what_it_banished(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::CURSED_SARCOPHAGUS)->isExecutable);
        $banish = $this->compiler()->compileAt(new EffectAddress(self::CURSED_SARCOPHAGUS, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($banish);
        $each = $banish->steps[0]->eachRequirement;
        self::assertSame(ExecutableEffect::Banish, $banish->steps[0]->effect);
        self::assertSame(TargetZone::Trash, $each?->zone, 'rule 427.1 : « from any other zone »');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:sarco', self::CURSED_SARCOPHAGUS, 0, 0, ZoneId::Base));
        $board->player(0)->trash->add(new CardInstance('p0:dead', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:spent', self::BATTLEFIELD, 0, 0, ZoneId::Trash));
        $board->player(1)->trash->add(new CardInstance('p1:dead', self::VANILLA, 1, 1, ZoneId::Trash));
        $board->player(0)->banishment->add(new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Banishment));

        $this->executor()->execute($board, 0, $banish, sourceInstanceId: 'p0:sarco');
        self::assertSame(ZoneId::Banishment, $board->findCard('p0:dead')?->zone(), 'rule 427.2');
        self::assertSame('p0:sarco', $board->findCard('p0:dead')->banishedBy(), 'rule 427.3');
        self::assertSame(ZoneId::Trash, $board->findCard('p0:spent')?->zone(), '« all UNITS »');
        self::assertSame(ZoneId::Trash, $board->findCard('p1:dead')?->zone(), '« from YOUR trash »');

        $activation = $this->compiler()->activations(self::CURSED_SARCOPHAGUS, 'p0:sarco')[0] ?? null;
        self::assertNotNull($activation?->effect);
        $play = $activation->effect->steps[0];
        self::assertSame(ExecutableEffect::Play, $play->effect);
        self::assertTrue($play->play?->fromBanishment, 'rule 108.6 : la carte part du Bannissement');
        self::assertNull($play->play->cost->waiver, '« You must pay its costs »');
        $requirement = $play->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->banishedBySource);

        $legal = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:sarco'), 'instanceId');
        self::assertSame(['p0:dead'], $legal, 'rule 427.3 : seule la carte bannie par CETTE source');
    }

    /**
     * 142.4.c / 355.13 / 141.1.a.1 — « *Any amount of your damage is enough to kill enemy units. When you play
     * me, choose up to one enemy unit at each location. Deal 1 to them.* » : une désignation par Location, et
     * 1 dégât marqué par le contrôleur du Dragon suffit au létal d'une unité ennemie — tant que le Dragon est
     * sur le Board, et pour les seuls dégâts de son contrôleur.
     */
    public function test_elder_dragon_designates_one_per_location_and_any_damage_of_its_controller_kills(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::ELDER_DRAGON);
        self::assertIsArray($artifact);
        $choose = $artifact['abilities'][1]['effect']['steps'][0]['target'];
        self::assertTrue($choose['perLocation'], 'CardAst 2.171');
        self::assertArrayNotHasKey('unrecordedRestriction', $choose);

        self::assertTrue($this->compiler()->compile(self::ELDER_DRAGON)->isExecutable);
        $play = $this->compiler()->compileAt(new EffectAddress(self::ELDER_DRAGON, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($play);
        $requirement = $play->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->onePerLocation);
        self::assertSame(TargetRequirement::ANY_NUMBER, $requirement->maximum);

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:dragon', self::ELDER_DRAGON, 0, 0, ZoneId::Base));
        $board->battlefields()[0]->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $board->battlefields()[0]->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $board->player(1)->base->add(new CardInstance('p1:home', self::VANILLA, 1, 1, ZoneId::Base));
        $view = $this->service(RiftboundTargetView::class);
        $legal = array_column($view->legalFor($board, 0, $requirement, 'p0:dragon', designated: ['p1:a']), 'instanceId');
        self::assertSame(['p1:home'], $legal, 'rule 355.13 : une désignation par Location');

        $this->executor()->execute($board, 0, $play, [0 => 'p1:a'], sourceInstanceId: 'p0:dragon');
        $might = $this->service(UnitMight::class);
        $hit = $board->findCard('p1:a');
        self::assertNotNull($hit);
        self::assertSame(1, $hit->damage());
        self::assertSame([0], $hit->damagedBy(), 'rule 142.4.c : « damage marked by you »');
        self::assertTrue(LethalDamage::isMarkedOn($might, $board, $hit), 'rule 142.4.c : 1 dégât suffit');

        // Le même dégât marqué par l'autre siège, ou sans Dragon sur le Board : le létal est celui de la 142.4.b.
        $own = new CardInstance('p1:own', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[1]->units->add($own);
        $own->markDamage(1, 1);
        self::assertFalse(LethalDamage::isMarkedOn($might, $board, $own), '« your damage »');
        $board->player(0)->base->remove('p0:dragon');
        self::assertFalse(LethalDamage::isMarkedOn($might, $board, $hit), 'rule 363 : la passive suit sa source');
    }

    /**
     * 369.1 / 370.1.b / 372 / 465.2.c.5 — « *Choose a unit. Double all damage that would be dealt to it this
     * turn.* » : un Replacement suivi sur l'unité pour le tour, jamais consommé, appliqué après le Prevent.
     */
    public function test_lotus_trap_doubles_the_damage_the_unit_takes_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::LOTUS_TRAP);
        self::assertIsArray($artifact);
        self::assertSame('incoming_damage', $artifact['abilities'][2]['effect']['steps'][1]['attribute'], 'CardAst 2.171');

        $effect = $this->compiler()->compile(self::LOTUS_TRAP)->effect;
        self::assertNotNull($effect);
        $double = $effect->steps[1]->effect;
        self::assertInstanceOf(ModifierInstruction::class, $double);
        self::assertSame(ModifierOperation::DoubleDamage, $double->operation);
        self::assertSame(EffectDuration::ThisTurn, $double->duration);

        $board = $this->board();
        $unit = new CardInstance('p1:trapped', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($unit);
        $this->executor()->execute($board, 0, $effect, [0 => 'p1:trapped'], sourceInstanceId: 'p0:lotus');

        $prevention = $this->service(DamagePrevention::class);
        self::assertSame(2, $prevention->doublingFactorOn($board, $unit));
        self::assertSame(4, $prevention->passing($board, $unit, 2, true), 'rule 370.1.b');
        self::assertSame(2, $prevention->passing($board, $unit, 1, true), '« all damage … this turn » : pas consommé');

        // 465.2.c.5 — une Prevent Value de 2 : prévenue d'abord, le dernier point doublé (2, et non 4).
        $board->addActiveEffect(new ActiveEffect('p1:ki', 'p1:trapped', EffectLayer::Ability, ModifierOperation::Prevent, 2, EffectDuration::ThisTurn));
        self::assertSame(2, $prevention->passing($board, $unit, 3, true), 'rule 372 : Prevent puis Double');
    }

    /**
     * **Ce qu'UNL laisse ouvert** (`docs/tasks/task-193-*.md#unl-laisse-ouvert-193`) : chaque texte que les
     * tasks 191 → 193 n'ont pas écrit garde son refus PAR SON NOM — joué approximé, il offrirait plus que la
     * carte, ou une lecture de règle que le document ne tranche pas.
     */
    public function test_what_unleashed_leaves_open_keeps_its_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([
            // 366.2.a — un coût alternatif depuis la main, au choix : une seconde forme du geste de jeu.
            'unl-089-219' => 'static:cost_gated',
            'unl-089a-219' => 'static:cost_gated',
            // 411.1 / 419.3 / 390.5 — l'ADVERSAIRE joue une carte de sa main révélée.
            'unl-139-219' => 'reveal.from:hand:owner:chosen_opponent',
            // 371.1 / 371.2.b — un Replacement optionnel au site de création d'un token.
            'unl-086-219' => 'replacement:card_played',
            // `Death from Below` est sortie de cette liste par la task-203 (lecture A, ADR 0129) :
            // `ReplayOnTheChainLiteralReadingTest`.
            // 359.3.d / 419.1.a — le sort rejoué alors qu'il est encore sur la Chain.
            'unl-020-219' => 'play:source:controller_of_binding',
            'unl-168-219' => 'cost_modifier:condition:unrecorded',
            'unl-182-219' => 'additional_cost:repeat:instances',
            'unl-146-219' => 'grant_keyword:repeat',
            'unl-138-219' => 'name_tag',
            'unl-199-219' => 'optional:discard:suspends',
            'unl-235-219' => 'optional:discard:suspends',
            'unl-235-star-219' => 'optional:discard:suspends',
            'unl-050-219' => 'delayed:applied:suspends:move',
        ] as $card => $detail) {
            $compilation = $this->compiler()->compile($card);
            self::assertFalse($compilation->isExecutable, $card);
            self::assertSame($detail, $compilation->detail, $card);
        }
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-193', 'Alice', 'Bo', rngSeed: 193, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::CURSED_SARCOPHAGUS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

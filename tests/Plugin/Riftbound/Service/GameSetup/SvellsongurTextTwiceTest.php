<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Damage\BonusDamage;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\CopyTextShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-190** — `Svellsongur` (sfd-059-221) : « *As this is attached to a unit, copy that unit's text to this
 * Equipment's effect text for as long as this is attached to it.* » Le porteur a son texte deux fois
 * (136.2.c, 718.3), et un test PAR LECTEUR le montre sur une unité réelle du corpus
 * (`TextCopies` `#les-lecteurs`).
 */
final class SvellsongurTextTwiceTest extends KernelTestCase
{
    private const SVELLSONGUR = 'sfd-059-221';

    /** « *[Deathknell] — Draw 1.* » */
    private const WATCHFUL_SENTRY = 'ogn-096-298';

    /** « *Other friendly units have +1 [M] here.* » */
    private const GAREN_COMMANDER = 'ogs-013-024';

    /** « *[Assault 2]* … » */
    private const CHEMTECH_ENFORCER = 'ogn-003-298';

    /** « *[Hunt 2] (When I conquer or hold, gain 2 XP.)* » */
    private const ARACHNOID_HORROR = 'unl-117-219';

    /** « *[Calm]: [Action] — Choose a unit you control. Move me … Use only once per turn.* » */
    private const AZIR = 'sfd-050-221';

    /** « *Your spells and abilities deal 1 Bonus Damage.* » */
    private const ANNIE = 'ogs-001-024';

    /** Effect Text « *Your spells and abilities deal 3 Bonus Damage* » — appendu en couche 2 (477.2.c). */
    private const RABADON = 'sfd-191-221';

    /** « *While I'm at a battlefield, the Energy costs for spells you play is reduced by [1], to a minimum of [1].* » */
    private const EAGER_APPRENTICE = 'ogn-084-298';

    /** « *If another unit you control here would die, if it has less Might than me, instead heal it, exhaust it, and recall it.* » */
    private const SORAKA = 'sfd-173-221';

    private const HATCHLING = 'sfd-018-221';

    private const APPRENTICE_SMITH = 'sfd-041-221';

    private const UNIT = 'ogn-175-298';

    private const GEAR = 'sfd-169-221';

    private const SPELL = 'ogs-012-024';

    /** « *[2]: Choose one you haven't chosen this turn — …* » */
    private const UDYR = 'ogn-157-298';

    public function test_the_copy_compiles_and_is_read_by_the_same_reader(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SVELLSONGUR)->isExecutable);
        self::assertTrue($this->printed()->copiesTheTopMostText(self::SVELLSONGUR), 'rule 477.1.b');
        self::assertFalse($this->printed()->copiesTheTopMostText(self::GEAR));

        $ability = $this->reader()->read(self::SVELLSONGUR)['abilities'][1] ?? null;
        self::assertIsArray($ability);
        self::assertTrue(CopyTextShape::isCopyText($ability));
        $ability['modifier']['copySource']['reference']['role'] = 'self';
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('copy_text:source');
        CopyTextShape::assertReadable($ability);
    }

    /** « *for as long as this is attached* » — la copie se dérive : 2 attachée, 1 détachée, 3 sous deux copies. */
    public function test_the_text_is_present_once_per_copy_while_attached(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $unit = $this->atBase($board, 'p0:unit', self::UNIT);
        $svell = $this->attach($board, 'p0:svell', $unit);

        self::assertSame(2, TextCopies::of($board, $unit, $this->printed()), 'rule 136.2.c');
        self::assertSame(1, TextCopies::of($board, $svell, $this->printed()), 'la copie n’est pas sur l’Equipment');

        $this->attach($board, 'p0:svell2', $unit);
        self::assertSame(3, TextCopies::of($board, $unit, $this->printed()), 'deux copies, trois exemplaires');

        $svell->attachTo(null);
        self::assertSame(2, TextCopies::of($board, $unit, $this->printed()), 'détaché, l’Effect Text redevient inactif');
    }

    /** `RiftboundTriggerDetector` — une déclenchée part deux fois, même relue après la 719.5 (808.1.d.3, 808.2). */
    public function test_a_deathknell_triggers_once_per_copy(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([1 => false, 2 => true] as $expected => $equipped) {
            $board = $this->board();
            $sentry = $this->atBase($board, 'p0:sentry', self::WATCHFUL_SENTRY);

            if ($equipped) {
                $this->attach($board, 'p0:svell', $sentry);
            }

            $sentry->markDamage(9);
            $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);
            self::assertNull($board->findCard('p0:svell')?->attachedToInstanceId(), 'rule 719.5 : détaché avant la détection');

            // 383.3.d — deux items d'un même siège attendent leur ordre, comme deux départs d'un
            // amplificateur : posés ou en attente, ils sont comptés ensemble.
            $placed = array_filter(
                $this->service(RiftboundTriggerDetector::class)->detect($board),
                static fn (array $trigger): bool => $trigger['instanceId'] === 'p0:sentry',
            );
            $waiting = array_filter(
                $board->pendingTriggers()->triggers,
                static fn ($trigger): bool => $trigger->instanceId === 'p0:sentry',
            );
            self::assertSame($expected, count($placed) + count($waiting), 'rules 808.2 / 136.2.c');
        }
    }

    /** `LayersResolver` — une passive de Might donnée aux autres : deux « *+1 [M]* », deux hausses (477.3). */
    public function test_a_might_passive_applies_once_per_copy(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $garen = $this->atBattlefield($board, 'p0:garen', self::GAREN_COMMANDER);
        $friend = $this->atBattlefield($board, 'p0:friend', self::UNIT);
        $printed = (int) $this->printed()->mightOf($friend);

        self::assertSame($printed + 1, $this->layers()->of($board, $friend));
        $this->attach($board, 'p0:svell', $garen, ZoneId::BattlefieldZone);
        self::assertSame($printed + 2, $this->layers()->of($board, $friend), 'rules 477.3 / 136.2.c');
    }

    /** `LayersResolver` — un mot-clef à valeur se SOMME (807.2) : `[Assault 2]` deux fois vaut 4. */
    public function test_a_valued_keyword_is_summed(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $enforcer = $this->atBase($board, 'p0:enforcer', self::CHEMTECH_ENFORCER);
        self::assertSame(2, $this->layers()->keywordValueOf($board, $enforcer, MightKeyword::Assault));

        $this->attach($board, 'p0:svell', $enforcer);
        self::assertSame(4, $this->layers()->keywordValueOf($board, $enforcer, MightKeyword::Assault), 'rule 807.2');
    }

    /** `RiftboundEffectCompiler` (`[Hunt]`) — la Hunt Value se somme en UNE capacité (823.2). */
    public function test_a_hunt_value_is_summed(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $horror = $this->atBase($board, 'p0:horror', self::ARACHNOID_HORROR);
        $this->attach($board, 'p0:svell', $horror);

        $effect = $this->compiler()->compileKeywordAbility(TriggeredKeyword::Hunt, self::ARACHNOID_HORROR, $board, $horror)->effect;
        self::assertSame(4, $effect?->steps[0]->amount, 'rule 823.2');
        self::assertSame(2, $this->compiler()->compileKeywordAbility(TriggeredKeyword::Hunt, self::ARACHNOID_HORROR)->effect?->steps[0]->amount);
    }

    /** `RiftboundActivations` — « *Use only once per turn* » borne chaque exemplaire : deux usages (377.2.b). */
    public function test_a_once_per_turn_activation_is_usable_once_per_copy(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $azir = $this->atBase($board, 'p0:azir', self::AZIR);
        $this->attach($board, 'p0:svell', $azir);
        $activation = null;

        foreach ($this->compiler()->activations(self::AZIR, 'p0:azir') as $candidate) {
            if ($candidate->restriction === ActivationRestriction::OncePerTurn) {
                $activation = $candidate->withCopies(TextCopies::of($board, $azir, $this->printed()));
            }
        }

        self::assertNotNull($activation);
        self::assertSame(2, $activation->copies);
        $board->turnLedger()->recordAbilityUse('p0:azir', $activation->abilityIndex);
        self::assertTrue($activation->restrictionIsMet($board, $azir), 'le second exemplaire reste utilisable');
        self::assertFalse($activation->withCopies(1)->restrictionIsMet($board, $azir), 'un exemplaire, un usage');
        $board->turnLedger()->recordAbilityUse('p0:azir', $activation->abilityIndex);
        self::assertFalse($activation->restrictionIsMet($board, $azir), 'rule 377.2.b');
    }

    /** `RiftboundTargetChoice` — « *Choose one you haven't chosen this turn* » borne chaque exemplaire (355.3). */
    public function test_a_mode_not_chosen_this_turn_is_open_once_per_copy(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->atBase($board, 'p0:udyr', self::UDYR);
        $question = $this->compiler()->compileAbility(self::UDYR, 0)->mode;
        self::assertNotNull($question);
        $open = fn (): bool => $this->service(RiftboundTargetChoice::class)
            ->abilityModeIsOpen($board, 0, self::UDYR, 0, 'p0:udyr', AbilitySection::RulesText, $question, 2);

        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 2);
        self::assertFalse($open(), 'un exemplaire, un « Ready me » par tour');

        $udyr = $board->findCard('p0:udyr');
        self::assertNotNull($udyr);
        $this->attach($board, 'p0:svell', $udyr);
        self::assertTrue($open(), 'rule 355.3 : le second exemplaire n’a pas encore retenu ce mode');
        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 2);
        self::assertFalse($open());
    }

    /** `CostResolver` — une remise appliquée deux fois, au plancher de la carte. */
    public function test_a_discount_applies_once_per_copy(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $apprentice = $this->atBattlefield($board, 'p0:apprentice', self::EAGER_APPRENTICE);
        $spell = new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($spell);

        self::assertSame(3, $this->costs()->totalFor($board, 0, new CardCost(4, 0), $spell)->energy);
        $this->attach($board, 'p0:svell', $apprentice, ZoneId::BattlefieldZone);
        self::assertSame(2, $this->costs()->totalFor($board, 0, new CardCost(4, 0), $spell)->energy, 'rule 356.4.a');
    }

    /** `BonusDamage` — deux instances se somment (714) ; l'Effect Text d'un AUTRE attaché n'est pas copié (477.1.b.1.b). */
    public function test_a_bonus_damage_is_summed_and_another_attached_text_is_not_copied(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $annie = $this->atBase($board, 'p0:annie', self::ANNIE);
        $target = $this->atBase($board, 'p1:target', self::UNIT, 1);
        $bonus = $this->service(BonusDamage::class);

        $this->attach($board, 'p0:svell', $annie);
        self::assertSame(2, $bonus->forDeal($board, 0, null, $target), 'rule 714');

        $this->attach($board, 'p0:rabadon', $annie, ZoneId::Base, self::RABADON);
        self::assertSame(5, $bonus->forDeal($board, 0, null, $target), 'rule 477.1.b.1.b : le texte IMPRIMÉ, pas l’Effect Text appendu');
    }

    /** `RevealFromDeck` — deux Replacements, deux regards (370.2) ; l'exemplaire copié est marqué par la copie. */
    public function test_a_doubled_look_before_reveal_looks_twice(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $hatchling = $this->atBase($board, 'p0:hatch', self::HATCHLING);
        $this->attach($board, 'p0:svell', $hatchling);
        $this->atBase($board, 'p0:smith', self::APPRENTICE_SMITH);

        foreach (['p0:floor' => self::UNIT, 'p0:gear' => self::GEAR, 'p0:b' => self::UNIT, 'p0:a' => self::UNIT] as $id => $cardId) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $cardId, 0, 0, ZoneId::MainDeck));
        }

        $board->pushChainItem(new ChainItem('p0:smith', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()?->stage, 'le premier regard');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:a'));
        $this->action()->resumeResolution($board);
        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()->stage, 'rule 370.2 : le second, celui de la copie');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:b'));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->hand->find('p0:gear'), 'le gear, devenu la carte du dessus, est révélé');
        self::assertTrue($board->chainIsEmpty());
    }

    /** `DeathReplacements` (`redundant`) — le premier exemplaire remplace la mort, le second n'a plus rien à remplacer. */
    public function test_a_doubled_death_replacement_asks_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $soraka = $this->atBattlefield($board, 'p0:soraka', self::SORAKA);
        $this->attach($board, 'p0:svell', $soraka, ZoneId::BattlefieldZone);
        $weaker = $this->atBattlefield($board, 'p0:weaker', self::UNIT);
        $weaker->markDamage(9);

        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);

        self::assertFalse($board->hasOpenQuestion(), 'rule 370.1.b : aucun ordre à demander');
        self::assertNotNull($board->player(0)->base->find('p0:weaker'), 'rappelée, une fois');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-190-t2', 'Alice', 'Bo', rngSeed: 190, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefields()[0]->setController(0);

        return $board;
    }

    private function atBase(Boardgame $board, string $id, string $cardId, int $seat = 0): CardInstance
    {
        $card = new CardInstance($id, $cardId, $seat, $seat, ZoneId::Base);
        $board->player($seat)->base->add($card);

        return $card;
    }

    private function atBattlefield(Boardgame $board, string $id, string $cardId): CardInstance
    {
        $card = new CardInstance($id, $cardId, 0, 0, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($card);

        return $card;
    }

    private function attach(
        Boardgame $board,
        string $id,
        CardInstance $topMost,
        ZoneId $zone = ZoneId::Base,
        string $cardId = self::SVELLSONGUR,
    ): CardInstance {
        $gear = new CardInstance($id, $cardId, 0, 0, $zone, attachedToInstanceId: $topMost->instanceId);

        if ($zone === ZoneId::Base) {
            $board->player(0)->base->add($gear);
        } else {
            $board->battlefields()[0]->units->add($gear);
        }

        return $gear;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
    }

    private function layers(): LayersResolver
    {
        return new LayersResolver($this->printed());
    }

    private function costs(): CostResolver
    {
        return $this->service(CostResolver::class);
    }

    private function reader(): RiftboundCardAstReader
    {
        return $this->service(RiftboundCardAstReader::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->reader()->read(self::SVELLSONGUR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Decision\Split\LethalInOrderSplitPolicy;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-186 — UNL, rangs 181 à 200** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksHundredEightyOneToTwoHundredTest extends KernelTestCase
{
    private const VIRTUOSO = 'unl-181-219';

    private const WUJU_MASTER = 'unl-191-219';

    private const MIRROR_IMAGE = 'unl-200-219';

    private const DAISY = 'unl-196-219';

    private const ALPHA_STRIKE = 'unl-192-219';

    /** `Soaring Scout` — un Bird. */
    private const BIRD = 'ogn-216-298';

    /** `Stalwart Poro` — un Poro. */
    private const PORO = 'ogn-052-298';

    /** `Draw 4` — un sort de [6]. */
    private const BIG_SPELL = 'ogn-114-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M], coût [3]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 824.1.b.1 / 363 / 824.1.c — « *[Level 6][>] Your units have +1 [M]. [Level 11][>] Your units
     * enter ready.* » : deux passives amies, chacune sous SON seuil, relues sur l'XP du contrôleur.
     */
    public function test_wuju_master_grants_its_units_under_each_level(): void
    {
        $this->skipWithoutArtifacts();
        foreach (['unl-191-219', 'unl-231-219', 'unl-231-star-219'] as $printing) {
            self::assertTrue($this->compiler()->compile($printing)->isExecutable, $printing);
        }

        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:wuju', self::WUJU_MASTER, 0, 0, ZoneId::LegendZone));
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $enemy = new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($enemy);
        $layers = $this->service(LayersResolver::class);
        $entry = $this->service(EntryStateResolver::class);
        $entering = new CardInstance('p0:new', self::VANILLA, 0, 0, ZoneId::Hand);

        self::assertSame(3, $layers->of($board, $unit), 'rule 824.1.c : 0 XP, le Level 6 est inactif');
        self::assertNull($entry->writtenFor($board, 0, $entering, false));

        $board->player(0)->addXp(6);
        self::assertSame(4, $layers->of($board, $unit), 'rule 824.1.b.1 : « Your units have +1 [M] »');
        self::assertSame(3, $layers->of($board, $enemy), 'rule 740.1.a : les unités amies seulement');
        self::assertNull($entry->writtenFor($board, 0, $entering, false), 'rule 824.1.c : le Level 11 est inactif');

        $board->player(0)->addXp(5);
        self::assertTrue($entry->writtenFor($board, 0, $entering, false), 'rule 369.3 / 824.1.b.1 : entrent prêtes');
        self::assertNull($entry->writtenFor($board, 1, new CardInstance('p1:new', self::VANILLA, 1, 1, ZoneId::Hand), false));
    }

    /**
     * 419.4.a / 427.3 / 124 / 430 / 413 — « *When you play a spell, if you spent [4] or more, you may
     * banish it. Then, if there are four spells banished with me, put each in its trash, channel 4
     * runes, and draw 1.* » : la quatrième bannie les range toutes.
     */
    public function test_virtuoso_banishes_four_spells_then_returns_them(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:virtuoso', self::VIRTUOSO, 0, 0, ZoneId::LegendZone));
        $detector = $this->service(RiftboundTriggerDetector::class);

        $this->accept($board, 'p0:cheap', 3, accepts: false);
        self::assertSame(0, $board->player(0)->banishment->count(), 'rule 419.4.a : moins de [4], aucune question');

        foreach ([1, 2, 3] as $n) {
            $this->accept($board, 'p0:spell'.$n, 6);
            self::assertSame('p0:virtuoso', $board->player(0)->banishment->find('p0:spell'.$n)?->banishedBy(), 'rule 427.3');
        }

        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::VANILLA, 0, 0, ZoneId::MainDeck));
        $runes = $board->player(0)->runeDeck->count();
        $hand = $board->player(0)->hand->count();
        $this->accept($board, 'p0:spell4', 6);
        self::assertSame(0, $board->player(0)->banishment->count(), 'rule 124 : « put each in its trash »');
        self::assertSame(5, $board->player(0)->trash->count(), 'les quatre, et le sort à [3]');
        self::assertSame($hand + 1, $board->player(0)->hand->count(), 'rule 413 : draw 1');
        self::assertSame(max(0, $runes - 4), $board->player(0)->runeDeck->count(), 'rule 430 : channel 4');
    }

    /**
     * 187.6 / 477.1.b / 816 — « *Choose a unit. Play a ready Reflection unit token to your base. It
     * becomes a copy of that unit. Give it [Temporary].* » : la copie et le [Temporary] sur le TOKEN,
     * jamais sur l'unité copiée.
     */
    public function test_mirror_image_copies_the_chosen_unit_onto_a_temporary_reflection(): void
    {
        $this->skipWithoutArtifacts();
        $compiled = $this->compiler()->compile(self::MIRROR_IMAGE);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base));
        $this->service(EffectExecutor::class)->execute($board, 0, $compiled->effect, [0 => 'p1:unit'], 0, 'p0:mirror');

        $tokens = $board->player(0)->base->cards();
        self::assertCount(1, $tokens, 'rule 187.6 : un token, dans MA base');
        self::assertSame(self::VANILLA, $tokens[0]->cardId, 'rule 477.1.b : la copie de l’unité choisie');
        self::assertFalse($tokens[0]->isExhausted(), 'rule 187.6 : « ready »');
        $keywords = $this->service(KeywordsResolver::class);
        self::assertTrue($keywords->has($board, $tokens[0], TriggeredKeyword::Temporary), 'rule 816 : sur le token');
        $copied = $board->findCard('p1:unit');
        self::assertNotNull($copied);
        self::assertFalse($keywords->has($board, $copied, TriggeredKeyword::Temporary), 'pas sur l’unité copiée');
        self::assertSame(self::VANILLA, $copied->cardId);
    }

    /**
     * 356.4.b / 150.2 / 383.2.a — « *Reduce my cost by [1] for each of the following tags among your
     * units — Bird, Cat, Dog, and Poro. When I attack while your units have all 4 tags, [Stun] an
     * enemy unit here.* » : chaque tag compte une fois, et le déclencheur exige les quatre.
     */
    public function test_daisy_costs_less_for_each_tag_covered(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::DAISY)->isExecutable);

        $board = $this->board();
        $daisy = new CardInstance('p0:daisy', self::DAISY, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($daisy);
        $costs = $this->service(CostResolver::class);
        self::assertSame(9, $costs->totalFor($board, 0, new CardCost(9, 2), $daisy)->energy, 'aucun tag');

        $board->player(0)->base->add(new CardInstance('p0:bird', self::BIRD, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:bird2', self::BIRD, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:poro', self::PORO, 1, 1, ZoneId::Base));
        self::assertSame(8, $costs->totalFor($board, 0, new CardCost(9, 2), $daisy)->energy, 'rule 150.2 : un Bird compte une fois, le Poro ennemi pas');

        $board->player(0)->base->add(new CardInstance('p0:poro', self::PORO, 0, 0, ZoneId::Base));
        self::assertSame(7, $costs->totalFor($board, 0, new CardCost(9, 2), $daisy)->energy, 'rule 356.4.b : Bird et Poro');
    }

    /**
     * 355.14.c / 355.14.e / 359.3.e.14.b — « *Choose a friendly unit. It deals damage equal to its Might
     * split among enemy units at battlefields. Then for each unit this kills, do this: Gain 1 XP.* » :
     * au plus autant de cibles que la Might du frappeur, la répartition en résolution, un XP par tuée.
     */
    public function test_alpha_strike_splits_its_dealers_might_and_gains_xp_per_kill(): void
    {
        $this->skipWithoutArtifacts();
        $effect = $this->compiler()->compile(self::ALPHA_STRIKE)->effect;
        self::assertNotNull($effect);
        $split = $effect->steps[1];
        self::assertTrue($split->splitsItsAmount, 'rule 355.14');
        self::assertSame(0, $split->requirement?->atMostMightOfStep, 'rule 355.14.c : la Might du frappeur');
        self::assertSame('killed:1:1x', $effect->steps[2]->derivedAmount?->describe(), 'rule 359.3.e.14.b');

        [$board, $item] = $this->alphaStrike(['p1:a', 'p1:b']);
        $this->service(PlayCard::class)->resolveTopItem($board, $effect, [0 => 'p0:dealer', 1 => ['p1:a', 'p1:b']]);
        self::assertSame(3, $board->suspendedResolution()?->remaining, 'rule 355.14.e : la Might du frappeur, 3');

        $view = $this->action()->splitViewFor($board);
        self::assertNotNull($view);
        $this->action()->chooseSplit($board, 0, (new LethalInOrderSplitPolicy())->choose($view));
        self::assertSame(2, $board->findCard('p1:a')?->damage(), 'lethal_in_order : la plus petite part létale à la première');
        self::assertSame(1, $board->findCard('p1:b')?->damage(), 'rule 355.10.d.2 : le reste');
        $this->action()->resumeResolution($board);
        self::assertSame(1, $board->player(0)->xp(), 'rule 359.3.e.14.b : une seule tuée');

        $pending = new ChainItem('p0:alpha2', 0, ChainItemKind::Spell);
        $pending->choose(RiftboundTargetChoice::choiceKey(0), 'p0:dealer');
        $board->pushChainItem($pending);
        $board->chain()->zone->add(new CardInstance('p0:alpha2', self::ALPHA_STRIKE, 0, 0, ZoneId::Chain));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:c', self::PORO, 1, 1, ZoneId::Battlefield));
        self::assertSame(3, $this->service(RiftboundTargetChoice::class)->outstanding($board)['remaining'] ?? null, 'rule 355.14.c : au plus 3 cibles');
        unset($item);
    }

    /**
     * 355.14.h / 355.14.h.1 — la Might du frappeur a baissé : le contrôleur garde autant de cibles que de
     * dégâts, chacune à 1, et les autres cessent d'être des cibles.
     */
    public function test_alpha_strike_drops_targets_when_its_damage_shrank(): void
    {
        $this->skipWithoutArtifacts();
        $effect = $this->compiler()->compile(self::ALPHA_STRIKE)->effect;
        self::assertNotNull($effect);
        [$board] = $this->alphaStrike(['p1:a', 'p1:b', 'p1:c']);
        $board->addActiveEffect(new ActiveEffect(null, 'p0:dealer', EffectLayer::Arithmetic, ModifierOperation::Decrease, 1, EffectDuration::ThisTurn));
        $this->service(PlayCard::class)->resolveTopItem($board, $effect, [0 => 'p0:dealer', 1 => ['p1:a', 'p1:b', 'p1:c']]);

        self::assertSame(2, $board->suspendedResolution()?->remaining, 'rule 355.14.h : 2 dégâts pour 3 cibles');
        self::assertSame([1, 1, 1], array_column($this->action()->pendingSplits($board), 'amount'), 'rule 355.14.h.1 : 1 chacune');
        $this->action()->chooseSplit($board, 0, 'split:1:p1:c:1');
        $this->action()->chooseSplit($board, 0, 'split:1:p1:a:1');
        self::assertSame([1, 0, 1], [$board->findCard('p1:a')?->damage(), $board->findCard('p1:b')?->damage(), $board->findCard('p1:c')?->damage()]);
    }

    /**
     * @param list<string> $enemies
     *
     * @return array{0: Boardgame, 1: ChainItem}
     */
    private function alphaStrike(array $enemies): array
    {
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:dealer', self::VANILLA, 0, 0, ZoneId::Base));

        foreach ($enemies as $enemy) {
            $board->battlefieldAt(0)->units->add(new CardInstance($enemy, self::PORO, 1, 1, ZoneId::Battlefield));
        }

        $item = new ChainItem('p0:alpha', 0, ChainItemKind::Spell, ChainItemStatus::Finalized);
        $item->choose(RiftboundTargetChoice::choiceKey(0), 'p0:dealer');
        foreach ($enemies as $ordinal => $enemy) {
            $item->choose($ordinal === 0 ? RiftboundTargetChoice::choiceKey(1) : RiftboundTargetChoice::ordinalKey(1, $ordinal), $enemy);
        }
        $board->pushChainItem($item);
        $board->chain()->zone->add(new CardInstance('p0:alpha', self::ALPHA_STRIKE, 0, 0, ZoneId::Chain));

        return [$board, $item];
    }

    /** Un sort résolu par le siège 0 (419.4.a), au Trash, et la Virtuoso qui en part. */
    private function accept(Boardgame $board, string $spell, int $energy, bool $accepts = true): void
    {
        $board->player(0)->trash->add(new CardInstance($spell, self::BIG_SPELL, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, $spell, facts: (new EventFacts())->with(EventFact::EnergySpent, $energy)));
        self::assertCount(1, $this->service(RiftboundTriggerDetector::class)->detect($board), 'rule 419.4.a');
        $this->action()->resolve($board);
        $actions = $this->action()->pendingResolutionCosts($board);
        self::assertSame($accepts, $actions !== [], 'rule 383.3.a.3 : « you may » sous la condition');

        if ($accepts) {
            $this->action()->decideResolutionCost($board, 0, $actions[0]['id']);
            $this->action()->resumeResolution($board);
        }
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-186', 'Alice', 'Bo', rngSeed: 186, firstPlayerIndex: 0);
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::WUJU_MASTER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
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

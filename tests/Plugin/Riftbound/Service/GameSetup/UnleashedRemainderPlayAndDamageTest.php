<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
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
        self::assertSame('p0:sarco', $board->findCard('p0:dead')?->banishedBy(), 'rule 427.3');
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

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Effect\NamedCopyInstruction;
use App\Plugin\Riftbound\Game\Effect\NameInstruction;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-204, T3 — `Shady Spectacles`** : « *As this is attached to a unit, choose another friendly unit. The
 * equipped unit becomes a copy of that unit for as long as this is attached to it.* » (718, 477.1.b) — l'attache,
 * le choix, la copie, le détachement, le retour.
 */
final class ChoiceAsAttachedCopyTest extends KernelTestCase
{
    private const SPECTACLES = 'ven-137-166';

    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const THREE = 'ogn-175-298';

    /** `Playful Phantom`, 5 [M], sans texte. */
    private const FIVE = 'ogn-049-298';

    public function test_the_equip_ability_asks_the_choice_after_attaching(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->service(RiftboundEffectCompiler::class)->compile(self::SPECTACLES);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);

        $steps = $this->service(RiftboundEffectCompiler::class)->compileAbility(self::SPECTACLES, 0)->effect->steps ?? [];
        self::assertCount(3, $steps, 'attach, puis le choix et la copie de la passive au rang 1');
        self::assertInstanceOf(NameInstruction::class, $steps[1]->effect);
        self::assertSame('rules_text:1', $steps[1]->effect->forAbility);
        self::assertInstanceOf(NamedCopyInstruction::class, $steps[2]->effect);
    }

    public function test_attach_choose_copy_detach_and_return(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Naming, $board->suspendedResolution()?->stage, 'rule 718 : le choix à l’attache');
        self::assertSame('p0:three', $board->findCard('p0:spectacles')?->attachedToInstanceId(), 'rule 718 : attachée d’abord');
        self::assertSame(
            ['p0:five'],
            array_column($this->action()->pendingNamings($board), 'value'),
            'rule 355.5 : une AUTRE unité amie — ni le porteur, ni une ennemie',
        );
        $view = $this->action()->namingViewFor($board);
        self::assertSame('p0:five', $view?->mostRead()?->value, 'la Might la plus grande');

        $this->action()->chooseName($board, 0, (string) $view->mostRead()->id);
        $this->action()->resumeResolution($board);

        $bearer = $board->findCard('p0:three');
        self::assertSame(self::FIVE, $bearer?->cardId, 'rule 477.1.b : le porteur est une copie de l’unité choisie');
        self::assertSame('p0:spectacles', $bearer->copyOf?->whileAttachedBy);
        self::assertSame(NamingVocabulary::OtherFriendlyUnit, $board->findCard('p0:spectacles')->namedBy('rules_text:1')?->vocabulary);

        $board->findCard('p0:spectacles')->attachTo(null);
        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);

        self::assertSame(self::THREE, $board->findCard('p0:three')?->cardId, 'rule 718.1 : détachée, le porteur redevient lui-même');
        self::assertNull($board->findCard('p0:three')->copyOf);
    }

    public function test_no_other_friendly_unit_attaches_without_a_question(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(withAnother: false);
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 359.3.e.6 : aucune autre unité amie, rien à choisir');
        self::assertSame('p0:three', $board->findCard('p0:spectacles')?->attachedToInstanceId());
        self::assertSame(self::THREE, $board->findCard('p0:three')?->cardId, 'aucune copie');
    }

    private function board(bool $withAnother = true): Boardgame
    {
        $board = Boardgame::newDuel('m-204-t3', 'Alice', 'Bo', rngSeed: 204, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->base->add(new CardInstance('p0:spectacles', self::SPECTACLES, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:three', self::THREE, 0, 0, ZoneId::Base));

        if ($withAnother) {
            $board->player(0)->base->add(new CardInstance('p0:five', self::FIVE, 0, 0, ZoneId::Base));
        }

        $board->player(1)->base->add(new CardInstance('p1:five', self::FIVE, 1, 1, ZoneId::Base));
        $board->pushChainItem(new ChainItem(
            'p0:spectacles',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:three'],
            sourceAbilityIndex: 0,
        ));

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SPECTACLES) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

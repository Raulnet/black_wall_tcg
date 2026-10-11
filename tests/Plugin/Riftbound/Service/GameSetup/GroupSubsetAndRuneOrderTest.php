<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-175, T1** — le sous-ensemble d'un groupe qui ne tient plus sa restriction (355.11.b,
 * `Fox-Fire`) et l'ordre des runes recyclées ensemble (417.5.a, `Divine Judgment`).
 */
final class GroupSubsetAndRuneOrderTest extends KernelTestCase
{
    private const FOX_FIRE = 'ogn-256-298';

    private const DIVINE_JUDGMENT = 'ogn-244-298';

    /** Recrue, 1 [M], sans texte. */
    private const ONE = 'ogn-271-298';

    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const THREE = 'ogn-175-298';

    /** `Playful Phantom`, 5 [M], sans texte. */
    private const FIVE = 'ogn-049-298';

    private const MIND_RUNE = 'ogn-089-298';

    private const FURY_RUNE = 'ogn-007-298';

    public function test_a_group_that_holds_resolves_without_a_question(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->foxFireOnTheChain(pumped: false);
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 355.11 : le groupe tient, rien à demander');
        self::assertTrue($board->player(1)->trash->contains('p1:three'));
        self::assertTrue($board->player(1)->trash->contains('p1:one'));
    }

    public function test_a_group_that_no_longer_fits_asks_its_controller_for_a_subset_of_the_original_targets(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->foxFireOnTheChain(pumped: true);
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Subset, $board->suspendedResolution()?->stage, 'rule 355.11.b');
        self::assertSame(0, $board->suspendedResolution()->seatIndex, 'le contrôleur du sort');
        self::assertSame(
            [
                RiftboundTargetActions::actionId(0, 'p1:one'),
                RiftboundTargetActions::actionId(0, 'p1:three'),
            ],
            array_column($this->action()->pendingTargets($board), 'id'),
            'rule 355.11.b : les cibles d’origine seules, dans l’ordre du Board ; 355.11.b.1 (task-225) : zéro n’est pas maximal',
        );

        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p1:three'), $this->base($board));

        // 3 + 2 = 5 : plus rien ne tient, donc « s'arrêter » serait une réponse unique — pas de question.
        self::assertTrue($this->action()->resumableResolution($board));
        $this->action()->resumeResolution($board);

        self::assertSame([], $board->chain()->items(), 'Fox-Fire a fini de résoudre');
        self::assertTrue($board->player(1)->trash->contains('p1:three'), 'rule 429');
        self::assertSame('battlefield:0', $board->locationOf('p1:one'), 'hors du sous-ensemble');
        self::assertSame('battlefield:0', $board->locationOf('p1:five'), 'jamais une cible d’origine');
    }

    /**
     * **355.11.b.1 (task-225, RUP5)** — « *Any legal subset must include the maximum number of legal targets possible
     * for that subset* » : le sous-ensemble vide était une réponse jusqu'à RUP5 ; il est refusé tant qu'une cible
     * d'origine peut encore le rejoindre.
     */
    public function test_the_empty_subset_is_refused_while_a_target_can_still_join(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->foxFireOnTheChain(pumped: true);
        $this->action()->resolve($board);

        try {
            $this->action()->chooseTarget($board, 0, RiftboundTargetActions::doneId(0), $this->base($board));
            self::fail('rule 355.11.b.1');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::ActionNotOffered->value, $refusal->refusalCode, 'rule 355.11.b.1');
        }

        self::assertSame(SuspensionStage::Subset, $board->suspendedResolution()?->stage, 'la question reste posée');
    }

    public function test_recycled_runes_of_different_domains_are_ordered_by_their_owner(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->judgment();
        $board->player(1)->base->add(new CardInstance('p1:mind-a', self::MIND_RUNE, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:mind-b', self::MIND_RUNE, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:fury-a', self::FURY_RUNE, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:fury-b', self::FURY_RUNE, 1, 1, ZoneId::Base));

        $this->action()->play($board, 0, 'p0:judgment', $this->base($board));
        $this->action()->resolve($board);
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:mind-a'));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:fury-a'));

        self::assertSame(SuspensionStage::RuneOrder, $board->suspendedResolution()?->stage, 'rule 417.5.a');
        self::assertSame(1, $board->suspendedResolution()->seatIndex, 'le PROPRIÉTAIRE');
        self::assertSame(
            [RiftboundChoiceActions::actionId(0, 'p1:mind-b'), RiftboundChoiceActions::actionId(0, 'p1:fury-b')],
            array_column($this->action()->pendingChoices($board), 'id'),
        );

        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:fury-b'));

        self::assertTrue($this->action()->resumableResolution($board), 'une seule rune reste : placée sans question');
        $this->action()->resumeResolution($board);

        self::assertSame(
            ['p1:mind-b', 'p1:fury-b'],
            array_map(static fn (CardInstance $card): string => $card->instanceId, array_slice($board->player(1)->runeDeck->cards(), 0, 2)),
            'rule 417.5.a : la première désignée passe sous le Rune Deck, la suivante sous elle',
        );
    }

    public function test_recycled_runes_of_one_domain_ask_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->judgment();

        foreach (['a', 'b', 'c', 'd'] as $suffix) {
            $board->player(1)->base->add(new CardInstance('p1:mind-' . $suffix, self::MIND_RUNE, 1, 1, ZoneId::Base));
        }

        $this->action()->play($board, 0, 'p0:judgment', $this->base($board));
        $this->action()->resolve($board);
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:mind-a'));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:mind-b'));

        self::assertTrue($this->action()->resumableResolution($board), '⚖️ n°2 (A) : deux runes identiques, aucune différence observable');
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(1)->runeDeck->contains('p1:mind-c'));
        self::assertTrue($board->player(1)->runeDeck->contains('p1:mind-d'));
    }

    /**
     * `Fox-Fire` finalisé sur 3 + 1 [M] au Battlefield 0 ; pompée, la Recrue passe à 2 et le groupe à 5.
     */
    private function foxFireOnTheChain(bool $pumped): Boardgame
    {
        $board = Boardgame::newDuel('m-175-t1', 'Alice', 'Bo', rngSeed: 175, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $zero = new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0);
        $zero->units->add(new CardInstance('p1:one', self::ONE, 1, 1, ZoneId::Battlefield));
        $zero->units->add(new CardInstance('p1:three', self::THREE, 1, 1, ZoneId::Battlefield));
        $zero->units->add(new CardInstance('p1:five', self::FIVE, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$zero, new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone), controllerIndex: 1)]);

        $board->chain()->zone->add(new CardInstance('p0:fox', self::FOX_FIRE, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p0:fox',
            0,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [
                ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p1:three',
                ChainItem::TARGET_CHOICE_PREFIX . ':0:1' => 'p1:one',
                ChainItem::TARGET_CHOICE_PREFIX . ':0:done' => true,
            ],
            origin: ZoneId::Hand,
        ));

        if ($pumped) {
            $board->addActiveEffect(new ActiveEffect(null, 'p1:one', EffectLayer::Arithmetic, ModifierOperation::Increase, 1, EffectDuration::ThisTurn));
        }

        return $board;
    }

    private function judgment(): Boardgame
    {
        $board = Boardgame::newDuel('m-175-t1b', 'Alice', 'Bo', rngSeed: 175, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->hand->add(new CardInstance('p0:judgment', self::DIVINE_JUDGMENT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(7);
        $board->player(0)->addPower('order', 2);

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::FOX_FIRE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

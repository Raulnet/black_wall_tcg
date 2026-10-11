<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\Condition\ShowedOff;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-224 — `[Show Off]`, écrit une fois par la 832** : l'arrêt de l'étape 2 (832.1.c.2, 355.1), UNE question à
 * deux parts de population (la main, les objets amis du Board — 832.1.c), « *pick* » qui n'est pas « *choose* »
 * (355.7), la NOTE prise à l'instant du montré (832.1.d.1), la condition `showed_off` et le fait sur le cri
 * `card_played` (deux lecteurs, un fait), N instances séparées (832.2).
 */
final class RadianceShowOffKeywordTest extends KernelTestCase
{
    /** `Primordial Roar` — `[Show Off] a unit` ; « *If you showed off a unit, deal damage equal to that unit's Might to a unit* ». */
    private const ROAR = 'rad-082-167';

    /** `The Empyrean` — `[Show Off] a card` ; « *When you play me, if you showed off a card, [Predict] equal to its Power cost, then draw 2* ». */
    private const EMPYREAN = 'rad-060-167';

    /** `Rousing Display` — `[Show Off] a card with Energy cost [7] or more` ; « *Play two … If you showed off, play four … instead* ». */
    private const DISPLAY = 'rad-127-167';

    /** `Shipyard Skulker` — 3 [M], 3 Energy, sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Mega-Mech` — 8 [M], sans texte. */
    private const MECH = 'ogn-088-298';

    /** Le Recruit unit token de la 187.1, tel que le corpus le décrit. */
    private const RECRUIT = 'ogn-271-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_three_cards_compile_and_the_keyword_names_its_object(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::ROAR, self::EMPYREAN, self::DISPLAY] as $cardId) {
            $compilation = $this->compiler()->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
            self::assertCount(1, $this->compiler()->showOffsOf($cardId), 'rule 832.2 : une instance');
        }

        self::assertSame(['unit'], $this->compiler()->showOffsOf(self::ROAR)[0]->cardTypeIds, '« a unit »');
        self::assertSame([], $this->compiler()->showOffsOf(self::EMPYREAN)[0]->cardTypeIds, '« a card »');
        self::assertNotNull($this->compiler()->showOffsOf(self::DISPLAY)[0]->costBound, '« with Energy cost [7] or more »');
        self::assertSame([], $this->compiler()->compile(self::ROAR)->effect->steps ?? [], 'rule 832.1.d : rien de montré, rien à viser');

        self::assertSame('832.1.c.2', SuspensionStage::ShowOff->rule());
        self::assertTrue(SuspensionStage::ShowOff->onAPendingItem(), 'rule 832.1.c.2 : « during the process of finalizing it »');
        self::assertFalse(SuspensionStage::ShowOff->asksForACardInHand(), 'sa propre énumération, deux zones');
        self::assertSame('832.1.d.1', EventFact::ShownOff->rule());
    }

    /**
     * **L'exemple de la 832.1.d.1** — l'objet montré à 3 [M], qui QUITTE le Board avant la résolution (832.1.c.4) : le
     * sort inflige 3, la note et non l'objet. Ni clef `target:`, ni cri `chosen` pour l'objet montré (355.7).
     */
    public function test_primordial_roar_deals_the_noted_might_of_the_shown_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:roar', self::ROAR, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:hand-mech', self::MECH, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(4);
        $board->player(0)->addPower('body', 2);

        $this->action()->play($board, 0, 'p0:roar', $this->base($board, 0));

        self::assertSame(SuspensionStage::ShowOff, $board->suspendedResolution()?->stage, 'rule 355.1 : avant les cibles');
        self::assertSame(0, $this->engine()->awaitedSeat($board), 'rule 832.1.c.2 : le contrôleur');
        self::assertSame(
            ['show_off:0:p0:hand-mech', 'show_off:0:p0:skulker', 'show_off:0:decline'],
            array_column($this->action()->pendingShowOffs($board), 'id'),
            'rule 832.1.c : une unité de la main OU une unité amie du Board — jamais l’ennemie ; décliner toujours offert',
        );
        self::assertSame(
            ['p0:skulker'],
            array_column($this->action()->showOffDetail($board, false)['candidates'] ?? [], 'instanceId'),
            'rule 108.7 : la part de la main se tait devant l’autre siège',
        );

        $this->action()->chooseShowOff($board, 0, 'show_off:0:p0:skulker', $this->base($board, 0));

        $item = $board->chain()->oldestPending();
        self::assertNotNull($item);
        self::assertNull($board->suspendedResolution());
        self::assertEquals(new ShownOffNote('p0:skulker', 3, 3, 0, ['unit']), $item->shownOffAt(0), 'rule 832.1.d.1');
        self::assertSame([], $item->chosenTargets(), 'rule 355.7 : « pick » n’est pas « choose »');
        self::assertSame(['shown_off:0' => (new ShownOffNote('p0:skulker', 3, 3, 0, ['unit']))->jsonSerialize()], array_filter(
            $item->choices(),
            static fn (string $key): bool => str_starts_with($key, 'shown_off'),
            ARRAY_FILTER_USE_KEY,
        ), 'schéma 1.102');

        $target = array_values(array_filter(
            $this->action()->pendingTargets($board),
            static fn (array $offer): bool => $offer['instanceId'] === 'p1:mech',
        ));
        self::assertCount(1, $target, 'rule 355.5 : la cible de « to a unit » se choisit après le montré');
        $this->action()->chooseTarget($board, 0, $target[0]['id'], $this->base($board, 0));

        // 832.1.c.4 / 832.1.d.1 — l'objet montré part ; la note reste.
        $skulker = $board->battlefieldAt(1)->units->remove('p0:skulker');
        self::assertNotNull($skulker);
        $skulker->moveTo(ZoneId::Trash);
        $board->player(0)->trash->add($skulker);

        while (!$board->chainIsEmpty()) {
            $this->action()->resolve($board);
        }

        self::assertSame(3, $board->findCard('p1:mech')?->damage(), 'rule 832.1.d.1 : la Might NOTÉE, pas l’objet');
    }

    public function test_declining_plays_primordial_roar_for_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:roar', self::ROAR, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(4);
        $board->player(0)->addPower('body', 2);

        $this->action()->play($board, 0, 'p0:roar', $this->base($board, 0));
        $this->action()->chooseShowOff($board, 0, 'show_off:0:decline', $this->base($board, 0));

        $item = $board->chain()->oldestPending() ?? $board->topChainItem();
        self::assertNotNull($item);
        self::assertTrue($item->hasDecidedShowOff(0));
        self::assertNull($item->shownOffAt(0));
        self::assertFalse($item->playFacts()->showedOff(), 'rule 832.1.c.2 : « il a dit non » est une réponse');

        while (!$board->chainIsEmpty()) {
            $this->action()->resolve($board);
        }

        self::assertSame(0, $board->findCard('p1:mech')?->damage(), 'rien de montré, rien d’infligé');
        self::assertSame(ZoneId::Trash, $board->findCard('p0:roar')?->zone());
    }

    /**
     * **Deux lecteurs, un fait** : le cri `card_played` d'un PERMANENT part à la décision et porte la note ; la
     * déclenchée de pose (relevée, 383.2.a.1) prédit le coût de Power NOTÉ (2), puis pioche 2.
     */
    public function test_the_empyrean_predicts_the_noted_power_cost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->empyreanBoard();
        $this->action()->play($board, 0, 'p0:empyrean', $this->base($board, 0));

        self::assertFalse($board->hasPendingEvents(), 'rule 832.1.c.2 : le cri attend la décision');
        self::assertSame(
            ['show_off:0:p0:roar', 'show_off:0:p0:skulker', 'show_off:0:decline'],
            array_column($this->action()->pendingShowOffs($board), 'id'),
            '« a card » : la main entière, et les permanents amis',
        );

        $this->action()->chooseShowOff($board, 0, 'show_off:0:p0:roar', $this->base($board, 0));

        $played = array_values(array_filter(
            $board->pendingEvents(),
            static fn ($event): bool => $event->event === GameEvent::CardPlayed && $event->sourceInstanceId === 'p0:empyrean',
        ));
        self::assertCount(1, $played);
        self::assertSame(2, $played[0]->facts->shownOffAt(0)?->powerCost, 'rule 832.1.d.1 : le coût de Power noté');

        $this->detector()->detect($board);
        $trigger = $board->topChainItem();
        self::assertNotNull($trigger);
        self::assertSame('p0:empyrean', $trigger->instanceId);
        self::assertSame(ChainItemKind::Ability, $trigger->kind);

        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()?->stage, 'rule 437.1');
        self::assertSame(2, $board->suspendedResolution()->remaining, '« [Predict] equal to its Power cost »');
    }

    /** ⚖️ n°5 — un coût de Power nul prédit 0 : le `[Predict]` ne s'ouvre pas, et « *then draw 2* » s'exécute. */
    public function test_a_zero_power_cost_predicts_nothing_and_still_draws(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->empyreanBoard();
        $this->action()->play($board, 0, 'p0:empyrean', $this->base($board, 0));
        $this->action()->chooseShowOff($board, 0, 'show_off:0:p0:skulker', $this->base($board, 0));
        $this->detector()->detect($board);
        $hand = $board->player(0)->hand->count();

        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 437.1.a : zéro carte regardée, aucune question');
        self::assertSame($hand + 2, $board->player(0)->hand->count(), '« then draw 2 »');
    }

    /** Décliné : la condition relevée ne tient pas (383.2.a.1), la déclenchée ne part pas. */
    public function test_the_empyrean_without_showing_off_does_not_trigger(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->empyreanBoard();
        $this->action()->play($board, 0, 'p0:empyrean', $this->base($board, 0));
        $this->action()->chooseShowOff($board, 0, 'show_off:0:decline', $this->base($board, 0));

        self::assertSame([], $this->detector()->detect($board), 'rule 383.2.a.1 : « if you showed off a card »');
    }

    /** « *If you showed off, play four … instead* » : le montant de la 187.1 suit la décision ; la borne de coût filtre. */
    public function test_rousing_display_plays_four_recruits_when_it_showed_off(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['show_off:0:p0:empyrean' => 4, 'show_off:0:decline' => 2] as $answer => $recruits) {
            $board = $this->board();
            $board->player(0)->hand->add(new CardInstance('p0:display', self::DISPLAY, 0, 0, ZoneId::Hand));
            $board->player(0)->hand->add(new CardInstance('p0:empyrean', self::EMPYREAN, 0, 0, ZoneId::Hand));
            $board->player(0)->setEnergy(5);

            $this->action()->play($board, 0, 'p0:display', $this->base($board, 0));
            self::assertSame(
                ['show_off:0:p0:empyrean', 'show_off:0:decline'],
                array_column($this->action()->pendingShowOffs($board), 'id'),
                '« with Energy cost [7] or more » : ni Shipyard Skulker (3), ni l’ennemi',
            );
            $this->action()->chooseShowOff($board, 0, $answer, $this->base($board, 0));

            while (!$board->chainIsEmpty()) {
                $this->action()->resolve($board);
            }

            self::assertCount($recruits, array_filter(
                $board->player(0)->base->cards(),
                static fn (CardInstance $card): bool => $card->cardId === self::RECRUIT,
            ), $answer . ' — rule 187.1 : le Recruit');
        }
    }

    /** 832.2 — plusieurs instances, séparées : une clef par rang, le fait les porte toutes, la condition lit la sienne. */
    public function test_instances_are_treated_separately(): void
    {
        $item = new ChainItem('p0:x', 0, ChainItemKind::Spell);
        $item->recordShownOff(0, null);
        $item->recordShownOff(1, new ShownOffNote('p0:y', null, 2, 1, ['gear']));

        $restored = ChainItem::fromArray(json_decode((string) json_encode($item), true));
        self::assertNull($restored->shownOffAt(0));
        self::assertSame(1, $restored->shownOffAt(1)?->stat(DerivedStat::PowerCost));

        $facts = $restored->playFacts();
        self::assertTrue($facts->showedOff());
        self::assertNull($facts->shownOffAt(0));
        self::assertFalse((new ShowedOff([], 0))->isSatisfiedBy(Boardgame::newDuel('m', 'a', 'b', rngSeed: 1), 0, null, $facts));
        self::assertTrue((new ShowedOff(['gear'], 1))->isSatisfiedBy(Boardgame::newDuel('m', 'a', 'b', rngSeed: 1), 0, null, $facts));
        self::assertFalse((new ShowedOff(['unit'], 1))->isSatisfiedBy(Boardgame::newDuel('m', 'a', 'b', rngSeed: 1), 0, null, $facts));

        $this->expectException(\UnexpectedValueException::class);
        ChainItem::fromArray(['choices' => ['shown_off:0' => ['instanceId' => 'p0:y']]] + $item->jsonSerialize());
    }

    private function empyreanBoard(): Boardgame
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:empyrean', self::EMPYREAN, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:roar', self::ROAR, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(8);

        foreach ([1, 2, 3, 4] as $copy) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck:' . $copy, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    /** Battlefield 0 : une unité ennemie (8 [M]) ; battlefield 1 : une unité amie (3 [M]). */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-224', 'Alice', 'Bo', rngSeed: 224, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:mech', self::MECH, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->setController(0);
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:skulker', self::VANILLA, 0, 0, ZoneId::Battlefield));

        return $board;
    }

    /**
     * @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(Boardgame $board, int $seat): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, $seat)['base'];

        return $base;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function engine(): RiftboundTurnEngine
    {
        return $this->service(RiftboundTurnEngine::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::ROAR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

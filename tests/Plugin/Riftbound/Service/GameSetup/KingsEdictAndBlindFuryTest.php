<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-161, T2** — `King's Edict` (412.1 / 355.10.e / 303.2.a : « *Starting with the next player,
 * each other player chooses a unit you don't control that hasn't been chosen for this spell. Kill
 * those units.* ») et `Blind Fury` (425.1 / 428.1 / 420.3 / 356.1.b.1 : « *Each opponent reveals the
 * top card of their Main Deck. Choose one and banish it, then play it, ignoring its cost. Then
 * recycle the rest.* »).
 */
final class KingsEdictAndBlindFuryTest extends KernelTestCase
{
    use ServedAnswers;

    private const KINGS_EDICT = 'ogn-237-298';

    private const BLIND_FURY = 'ogn-025-298';

    /** `Shipyard Skulker`, une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    /** `Blast of Power` — « *Kill a unit at a battlefield.* » */
    private const BLAST = 'ogs-012-024';

    public function test_both_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::KINGS_EDICT, self::BLIND_FURY] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }

        $step = $this->compiler()->compile(self::KINGS_EDICT)->effect?->steps[0];
        self::assertNotNull($step?->eachSeatDesignates, 'rule 355.10.e : pas une cible');
        self::assertTrue($step->othersChooseForTheController, 'rule 412.1 : « each OTHER player »');
        self::assertTrue($step->startsWithNextPlayer, 'rule 303.2.a');
    }

    public function test_kings_edict_lets_the_opponent_choose_one_of_its_units_and_kills_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:edict', self::KINGS_EDICT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(6);
        $board->player(0)->addPower('order', 2);
        $board->player(0)->base->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:a', self::UNIT, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:b', self::UNIT, 1, 1, ZoneId::Base));

        $this->action()->play($board, 0, 'p0:edict', $this->base($board));
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::EachSeatChoice, $board->suspendedResolution()?->stage);
        self::assertSame(1, $board->suspendedResolution()->seatIndex, 'rule 412.1 : le lanceur ne choisit rien');
        self::assertSame(
            [RiftboundChoiceActions::actionId(0, 'p1:a'), RiftboundChoiceActions::actionId(0, 'p1:b')],
            array_column($this->action()->pendingChoices($board), 'id'),
            'rule 740.1.a : « a unit YOU don’t control », lu du côté du lanceur',
        );

        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:b'));
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(1)->trash->contains('p1:b'), 'rule 429');
        self::assertSame('base:1', $board->locationOf('p1:a'));
        self::assertSame('base:0', $board->locationOf('p0:mine'));
    }

    public function test_kings_edict_asks_nobody_when_the_opponent_controls_no_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:edict', self::KINGS_EDICT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(6);
        $board->player(0)->addPower('order', 2);
        $board->player(0)->base->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Base));

        $this->action()->play($board, 0, 'p0:edict', $this->base($board));
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 359.3.e.11 : rien à désigner, rien à demander');
        self::assertSame('base:0', $board->locationOf('p0:mine'), 'le lanceur ne perd rien');
    }

    public function test_blind_fury_banishes_the_opponents_top_card_and_plays_it_for_free(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->blindFury(self::UNIT);

        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()?->stage);
        self::assertSame(0, $board->suspendedResolution()->seatIndex, 'rule 355.5 : le lanceur choisit');
        $ids = array_column($this->action()->pendingChoices($board), 'id');
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p1:top'), $ids, 'rule 425.1 : le dessus du deck d’en face');
        self::assertNotContains(RiftboundChoiceActions::keepActionId(0), $ids, 'rule 355.5 : « Choose one » ne se décline pas');
        self::assertSame([], $this->servedAnswers($board, 0), 'task-172 — aucune réponse sans objet : la clef est ABSENTE');

        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p1:top'));

        foreach ($this->action()->pendingLocations($board) as $location) {
            if ($location['locationId'] === 'base') {
                $this->action()->chooseLocation($board, 0, $location['id']);

                break;
            }
        }

        $this->action()->resumeResolution($board);

        $played = $board->player(0)->base->find('p1:top');
        self::assertNotNull($played, 'rule 420.3 : jouée par le lanceur, à SA Base');
        self::assertSame(0, $played->controllerIndex(), 'rule 191.2 : qui joue contrôle');
        self::assertSame(1, $played->ownerIndex(), 'rule 127.1 : la propriété ne change pas');
        self::assertSame(4, $board->player(0)->energy(), 'rule 356.1.b.1 : rien payé pour elle, le sort seul l’a été');
        self::assertNull($board->player(1)->mainDeck->find('p1:top'));
    }

    /**
     * **task-175, T4 — 420.3 / 359.3 : un SORT révélé est JOUÉ** (`PoolCandidates` `#moins-que-la-carte`),
     * banni puis posé Pending par le lanceur, coût ignoré ; la résolution de `Blind Fury` parque
     * jusqu'à sa sortie de Chain (ADR 0070), puis reprend.
     */
    public function test_a_revealed_spell_is_banished_then_played_by_the_caster(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:unit', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board = $this->blindFury(self::BLAST, $board);

        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()?->stage);
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p1:top'), array_column($this->action()->pendingChoices($board), 'id'), 'rule 420.3 : un sort jouable est offert');

        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p1:top'));

        self::assertTrue($this->parked($board), 'rule 359.3 : Blind Fury attend le sort');
        self::assertSame('p1:top', $board->chain()->oldestPending()?->instanceId, 'rule 420.3.b : Pending, au lanceur');
        self::assertSame(0, $board->chain()->oldestPending()->controllerIndex, 'rule 191.2 : qui joue contrôle');

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:unit']['id'], $this->base($board));

        if ($this->stillPending($board)) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        self::assertSame(4, $board->player(0)->energy(), 'rule 356.1.b.1 : rien payé pour le sort révélé');

        $this->action()->resolve($board);
        self::assertTrue($this->action()->resumableResolution($board));
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(1)->trash->contains('p1:unit'), 'rule 429 : le sort a résolu');
        self::assertTrue($board->player(1)->trash->contains('p1:top'), 'rule 359.3.d : au Trash de son PROPRIÉTAIRE');
        self::assertTrue($board->chainIsEmpty());
    }

    public function test_a_revealed_spell_with_no_legal_target_is_recycled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->blindFury(self::BLAST);

        self::assertNull($board->suspendedResolution(), 'rule 420.3.c / 355.8 : un sort sans cible n’est pas jouable — rien à choisir');
        $deck = $board->player(1)->mainDeck->cards();
        self::assertSame('p1:top', $deck[0]->instanceId, 'rule 417.1.c : sous le deck de son propriétaire');
    }

    /** Le siège 0 joue `Blind Fury` sur un adversaire dont le dessus du deck est `$top`. */
    private function blindFury(string $top, ?Boardgame $board = null): Boardgame
    {
        $board ??= $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:fury', self::BLIND_FURY, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(8);
        $board->player(0)->addPower('fury', 2);
        $board->player(1)->mainDeck->add(new CardInstance('p1:under', self::UNIT, 1, 1, ZoneId::MainDeck));
        $board->player(1)->mainDeck->add(new CardInstance('p1:top', $top, 1, 1, ZoneId::MainDeck));

        $this->action()->play($board, 0, 'p0:fury', $this->base($board));
        $this->action()->resolve($board);

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-161-t2', 'Alice', 'Bo', rngSeed: 161, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function stillPending(Boardgame $board): bool
    {
        return $board->chain()->oldestPending() !== null;
    }

    private function parked(Boardgame $board): bool
    {
        return $board->suspendedResolution()?->isParked() === true;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::KINGS_EDICT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

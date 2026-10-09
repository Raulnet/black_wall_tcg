<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\BanishFromDeckTopInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\PoolSelection;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-210, T1 — l'origine Banishment et le dessus du deck** : `Runeblade Anvil` / `Akali, Brash` (428.1 / 420.1.a
 * / 317 : « *banish the top card of your Main Deck. Until your next Ending Phase, you may play that card. (You still
 * pay its costs.)* »), `Drakehound Packmaster` (425.1 / 428.1 / 356.1.b.1 : « *reveal the top card of each
 * opponent's Main Deck. Choose one and banish it, then play it, ignoring its cost. Recycle the rest.* ») et `Ekko,
 * Revolutionary` (428.1 / 356.1.b.1 : « *Banish me, then play me to your base, ignoring my cost.* »).
 */
final class RadianceBanishmentOriginTest extends KernelTestCase
{
    private const ANVIL = 'rad-012-167';

    private const AKALI = 'rad-015-167';

    private const DRAKEHOUND = 'rad-018-167';

    private const EKKO = 'rad-021-167';

    /** `Shipyard Skulker` — une unité sans texte, [3]. */
    private const UNIT = 'ogn-175-298';

    public function test_the_four_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::ANVIL, self::AKALI, 'rad-sp2-005', self::DRAKEHOUND, self::EKKO, 'rad-021a-167'] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_the_anvil_banishes_the_top_card_and_opens_it_until_the_ending_phase(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:anvil', self::ANVIL, 0, 0, ZoneId::Base));
        $board->player(0)->mainDeck->add(new CardInstance('p0:under', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->setEnergy(3);

        $effect = $this->compiler()->compileAt(new EffectAddress(self::ANVIL, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps, '#bannir-le-dessus-du-deck : deux nœuds, un pas');
        self::assertInstanceOf(BanishFromDeckTopInstruction::class, $effect->steps[0]->effect);
        self::assertTrue($effect->steps[0]->effect->permitsPlayUntilEndingPhase);

        $this->service(EffectExecutor::class)->execute($board, 0, $effect, sourceInstanceId: 'p0:anvil');

        $banished = $board->player(0)->banishment->find('p0:top');
        self::assertNotNull($banished, 'rule 427.1 : le dessus du Main Deck');
        self::assertSame(0, $banished->playableFromBanishmentBy(), 'rule 419.1.a : la permission nomme celui qui joue');
        self::assertNotNull($board->player(0)->mainDeck->find('p0:under'), 'une carte, pas deux');
        self::assertSame([], $this->offeredFromBanishment($board, 1), 'la permission nomme UN siège');

        $offered = $this->offeredFromBanishment($board, 0);
        self::assertCount(1, $offered, 'rule 419.1.a : offerte depuis le Bannissement');
        self::assertSame(3, $offered[0]->cost->energy, '« You still pay its costs » : le coût imprimé');

        $this->action()->play($board, 0, 'p0:top', $this->base($board));
        $this->resolveAll($board);

        $played = $board->player(0)->base->find('p0:top');
        self::assertNotNull($played, 'rule 359.2 : jouée depuis le Bannissement');
        self::assertNull($played->playableFromBanishmentBy(), 'rule 124 : un nouvel objet');
        self::assertSame(0, $board->player(0)->energy(), 'rule 356 : le coût imprimé payé');
    }

    public function test_the_window_closes_as_its_seats_ending_phase_begins_and_survives_the_round_trip(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $card = new CardInstance('p0:banished', self::UNIT, 0, 0, ZoneId::Banishment);
        $board->player(0)->banishment->add($card);
        $card->permitPlayFromBanishment(0);

        $reread = Boardgame::fromArray(json_decode((string) json_encode($board), true));
        self::assertSame(0, $reread->player(0)->banishment->find('p0:banished')?->playableFromBanishmentBy(), 'schéma 1.95');

        $other = new CardInstance('p1:banished', self::UNIT, 1, 1, ZoneId::Banishment);
        $board->player(1)->banishment->add($other);
        $other->permitPlayFromBanishment(1);

        $engine = static::getContainer()->get(\App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine::class);
        \assert($engine instanceof \App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine);
        $board->setPhase(Phase::Ending);
        $reflection = new \ReflectionMethod($engine, 'endingEffects');
        $reflection->invoke($engine, $board, 0);

        self::assertNull($card->playableFromBanishmentBy(), 'rule 317 : « until your next Ending Phase »');
        self::assertSame(1, $other->playableFromBanishmentBy(), 'la fenêtre de l’autre siège court encore');
    }

    public function test_akali_banishes_on_her_second_move_only(): void
    {
        $this->skipWithoutArtifacts();

        $first = $this->compiler()->compileAt(new EffectAddress(self::AKALI, AbilitySection::RulesText, 0))->effect;
        $second = $this->compiler()->compileAt(new EffectAddress(self::AKALI, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($first);
        self::assertNotNull($second);
        self::assertNotInstanceOf(BanishFromDeckTopInstruction::class, $first->steps[0]->effect, 'la première : [Add]');
        self::assertInstanceOf(BanishFromDeckTopInstruction::class, $second->steps[0]->effect, '« The second time I move »');
        self::assertSame('banish:deck_top:playable', $second->steps[0]->effect->label());
    }

    /**
     * 425.1 / 428.1 — le lot de `Blind Fury` (`PoolSelection` `#le-lot-dun-autre`, que `KingsEdictAndBlindFuryTest`
     * joue jusqu'au bout) : ici c'est le CONTRÔLEUR qui révèle, et le propriétaire du deck est écrit dans la phrase.
     */
    public function test_drakehound_reads_the_opponents_pool_of_blind_fury(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAt(new EffectAddress(self::DRAKEHOUND, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        $pool = null;

        foreach ($effect->steps as $step) {
            $pool ??= $step->poolSelectionStep()?->fromPool;
        }

        self::assertInstanceOf(PoolSelection::class, $pool);
        self::assertTrue($pool->fromOpponent, 'rule 424.1 : le deck de chaque adversaire');
        self::assertFalse($pool->optional, 'rule 355.5 : « Choose one »');
    }

    public function test_ekko_banishes_himself_then_enters_his_base_for_free(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:ekko', self::EKKO, 0, 0, ZoneId::Battlefield));
        $board->player(0)->hand->add(new CardInstance('p0:fodder', self::UNIT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(1);
        $board->player(0)->addPower('fury', 1);

        $offer = $this->seatOffer()->of($board, 0);
        $abilityIndex = null;

        foreach ($offer['activations'] as $activation) {
            if ($activation->instanceId === 'p0:ekko') {
                $abilityIndex = $activation->abilityIndex;
            }
        }

        self::assertNotNull($abilityIndex, 'rule 377 : l’activée [Action] est offerte en Main Phase');
        $this->activateAction()->activate($board, 0, 'p0:ekko', $abilityIndex, $offer['activations']);

        foreach ($this->action()->pendingChoices($board) as $choice) {
            $this->action()->chooseDiscard($board, 0, (string) $choice['id']);

            break;
        }

        if ($board->suspendedResolution()?->stage === SuspensionStage::ActivationCost) {
            $this->service(RiftboundPaymentAction::class)->completeActivationCost($board);
        }

        $this->resolveAll($board);

        self::assertTrue($board->player(0)->trash->contains('p0:fodder'), 'rule 422 : le coût « Discard 1 »');
        self::assertNotNull($board->player(0)->base->find('p0:ekko'), 'rule 427.1 puis 419.3 : bannie puis jouée à la Base');
        self::assertNull($board->battlefieldAt(0)->units->find('p0:ekko'));
        self::assertSame(0, $board->player(0)->energy(), 'rule 356.1.b.1 : seul le coût de l’activée a été payé');
    }

    /** @return list<\App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard> */
    private function offeredFromBanishment(Boardgame $board, int $seat): array
    {
        return array_values(array_filter(
            $this->seatOffer()->of($board, $seat)['plays'],
            static fn (object $play): bool => $play->fromBanishment,
        ));
    }

    private function resolveAll(Boardgame $board): void
    {
        for ($guard = 0; $guard < 10; ++$guard) {
            if ($board->chainIsEmpty() || $board->suspendedResolution() !== null) {
                return;
            }

            if ($board->chain()->oldestPending() !== null) {
                $this->action()->pay($board, 0, $this->base($board));

                continue;
            }

            $this->action()->resolve($board);
        }
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-210-t1', 'Alice', 'Bo', rngSeed: 210, firstPlayerIndex: 0);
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

    private function seatOffer(): RiftboundSeatOffer
    {
        return $this->service(RiftboundSeatOffer::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function activateAction(): RiftboundActivateAction
    {
        return $this->service(RiftboundActivateAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::ANVIL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

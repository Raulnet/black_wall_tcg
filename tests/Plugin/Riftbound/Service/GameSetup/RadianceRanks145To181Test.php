<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventQualifier;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-214 — RAD, rangs 145 à 181** (numérotation RUP5) : `Ntofo Strikes` (814.2, la valeur d'un mot-clef lue sur
 * une liaison), `Pride of Nazumah` (479.3.b, un X lu sur un autre mot-clef), `Encore` (355.3, deux modes),
 * `Agony's Embrace` (304 / 423.1.a, une défausse gardée par le tour) et `Yone, Blademaster` (170.11.b) ; cinq textes
 * gardent un refus nommé.
 */
final class RadianceRanks145To181Test extends KernelTestCase
{
    private const NTOFO = 'rad-148-167';
    private const PRIDE = 'rad-147-167';
    private const ENCORE = 'rad-152-167';
    private const AGONY = 'rad-153-167';
    private const BATTLEFIELD = 'ogn-278-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const UNIT = 'ogn-175-298';

    private const ENTERED = [
        'rad-147-167', 'rad-172-167', 'rad-148-167', 'rad-152-167', 'rad-153-167', 'rad-175-167', 'rad-181-167',
        // task-219 — `Blade of the Exile` (deux formes) et `Starry-Eyed Songstress` ×2 (la remise qui se paie).
        'rad-150-167', 'rad-151-167', 'rad-174-167',
        // task-220 — `Lady of Clockwork` ×2 : un type posé (`RadianceRemainderPosedTypeTest`).
        'rad-145-167', 'rad-171-167',
    ];

    /** Les textes qui n'entrent pas, chacun sous le refus qui nomme ce qui manque. */
    private const REFUSED = [
        // Refusée PAR DÉCISION (Raulnet, 2026-10-10) : la task-221, cadrée et non planifiée.
        'rad-167-167' => 'static:condition:unresolved',
    ];

    public function test_the_entered_texts_compile_and_the_others_keep_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        foreach (self::ENTERED as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }

        foreach (self::REFUSED as $cardId => $detail) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertFalse($compiled->isExecutable, $cardId);
            self::assertSame($detail, (string) $compiled->detail, $cardId);
        }
    }

    /** 814.1.b.2 / 814.2 — « *deal damage equal to ITS [Shield]* » : la somme, l'accord du pas précédent compris. */
    public function test_ntofo_strikes_deals_the_shield_value_of_the_designated_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:friend', self::UNIT, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:enemy', self::UNIT, 1, 1, ZoneId::Base));
        $board->addActiveEffect(new ActiveEffect(
            null,
            'p0:friend',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            1,
            EffectDuration::ThisTurn,
            MightKeyword::Shield,
        ));

        $effect = $this->compiler()->compile(self::NTOFO)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:friend', 1 => 'p1:enemy'], sourceInstanceId: 'p0:ntofo');

        self::assertSame(3, $board->findCard('p1:enemy')?->damage(), 'rule 814.2 : 1 déjà accordé + 2');
    }

    /** 479.3.b — « *I have [Assault] equal to my [Shield]* » : relu à chaque lecture, et le payload le porte. */
    public function test_pride_of_nazumah_grants_an_assault_read_on_the_shield(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:friend', self::UNIT, 0, 0, ZoneId::Base));
        $effect = $this->compiler()->compileAbility(self::PRIDE, 0)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:friend'], sourceInstanceId: 'p0:pride');

        $friend = $board->findCard('p0:friend');
        self::assertNotNull($friend);
        self::assertSame(0, $this->layers()->keywordValueOf($board, $friend, MightKeyword::Assault), 'sans Shield, 0');

        $board->addActiveEffect(new ActiveEffect(
            null,
            'p0:friend',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            3,
            EffectDuration::ThisTurn,
            MightKeyword::Shield,
        ));
        self::assertSame(3, $this->layers()->keywordValueOf($board, $friend, MightKeyword::Assault), 'rule 814.2 : relu');

        $granted = array_values(array_filter(
            $board->activeEffectsOn('p0:friend'),
            static fn (ActiveEffect $e): bool => $e->valueOf !== null,
        ));
        self::assertCount(1, $granted);
        self::assertEquals($granted[0], ActiveEffect::fromArray($granted[0]->jsonSerialize()), 'schéma 1.97');
    }

    /** 355.3 — « *Choose two* » : une question, six paires, chacune la suite de ses deux modes. */
    public function test_encore_offers_the_six_pairs_of_its_four_modes(): void
    {
        $this->skipWithoutArtifacts();

        $mode = $this->compiler()->compile(self::ENCORE)->mode;
        self::assertNotNull($mode);
        self::assertCount(6, $mode->modes);

        $retained = $this->compiler()->compile(self::ENCORE, ['mode:0' => 0])->effect;
        self::assertNotNull($retained);
        self::assertSame(ExecutableEffect::DealDamage, $retained->steps[0]->effect, 'le premier mode imprimé d’abord');
    }

    /** 304 / 423.1.a — la défausse n'existe que hors de son tour, gardée et non enfermée dans une branche. */
    public function test_agonys_embrace_gates_its_discard_by_the_turn(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::AGONY, 0)->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Discard, $effect->steps[1]->effect);
        self::assertNotNull($effect->steps[1]->activeWhile, 'rule 306 : le Turn Player ne change pas');
        self::assertFalse($effect->steps[1]->isActiveOn($this->board(), 0), 'son propre tour : pas de défausse');
    }

    /** 170.11.b — « *that was uncontrolled* » : le contrôle d'avant, et non l'« open ». */
    public function test_was_uncontrolled_reads_the_prior_control_alone(): void
    {
        $uncontrolled = EventFacts::none()->with(EventFact::WasUncontrolled, true)->with(EventFact::OpenBattlefield, false);

        self::assertTrue(EventQualifier::WasUncontrolled->isSatisfiedBy($uncontrolled), 'occupé mais sans contrôleur');
        self::assertFalse(EventQualifier::OpenBattlefield->isSatisfiedBy($uncontrolled));
        self::assertFalse(EventQualifier::WasUncontrolled->isSatisfiedBy(EventFacts::none()), 'clef absente');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-214', 'Alice', 'Bo', rngSeed: 214, firstPlayerIndex: 0);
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

    private function layers(): LayersResolver
    {
        return $this->service(LayersResolver::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::NTOFO) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

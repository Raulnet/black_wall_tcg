<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-205 — les faits du tour que la grammaire perdait** : « *another* » (`Crumbling Sands`, 355.9.b,
 * 420.4.b), le sujet à deux natures (`Curator of the Sands`, 206, 206.1, 377.2.a) et la condition liée en
 * avant (`Undying Loyalty`, 356.4.b, 355.5).
 */
final class TurnFactsTheGrammarLostTest extends KernelTestCase
{
    private const CRUMBLING_SANDS = 'ven-039-166';

    /** `Hextech Ray` — un sort sans condition. */
    private const SPELL = 'ogn-009-298';

    private const CURATOR = 'ven-145-166';

    /** `Steel Paws` — `[Empower] [7]`, une capacité activée au coût de BASE [7] sur une unité à [1]. */
    private const STEEL_PAWS = 'ven-043-166';

    /** `Rage Amplifier` — `[Empower] [6][Fury]`, une capacité activée au coût de base [6]. */
    private const RAGE_AMPLIFIER = 'ven-018-166';

    /** `Mega-Mech` — une unité imprimée à [7]. */
    private const SEVEN = 'ogn-088-298';

    /** `Cloud Drake` — une unité imprimée à [6]. */
    private const SIX = 'ven-048-166';

    /** « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro.* » — [2] et un Power Order. */
    private const UNDYING_LOYALTY = 'unl-168-219';

    /** `Daring Poro` — une unité Poro à [2]. */
    private const PORO = 'ogn-210-298';

    /** `Shipyard Skulker` — une unité Pirate, Bilgewater. */
    private const PIRATE = 'ogn-175-298';

    public function test_crumbling_sands_designates_its_spell_before_the_condition(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::CRUMBLING_SANDS);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        $steps = $compilation->effect->steps ?? [];
        self::assertCount(2, $steps);
        self::assertInstanceOf(DesignationInstruction::class, $steps[0]->effect, 'rule 355.5 : la cible du counter, hissée');
        self::assertTrue($steps[0]->requirement?->onChain, 'rule 355.9.a.2 : un sort sur la Chain');
        self::assertSame('conditional:event_occurred:card_finalized', $steps[1]->effect->label());
    }

    public function test_crumbling_sands_does_nothing_when_the_countered_spell_is_the_only_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithTheEnemySpell();
        $this->resolveCrumblingSands($board);

        self::assertSame(ZoneId::Chain, $board->findCard('p1:spell')?->zone(), 'rule 355.9.b : « another » — le sort contré ne compte pas');
    }

    public function test_crumbling_sands_counters_when_the_opponent_played_another_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithTheEnemySpell();
        $board->player(1)->trash->add(new CardInstance('p1:earlier', self::SPELL, 1, 1, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:earlier'));
        $this->resolveCrumblingSands($board);

        self::assertSame(ZoneId::Trash, $board->findCard('p1:spell')?->zone(), 'rule 425.1.a : contré');
    }

    public function test_a_spell_of_its_own_controller_does_not_count(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithTheEnemySpell();
        $board->player(0)->trash->add(new CardInstance('p0:earlier', self::SPELL, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:earlier'));
        $this->resolveCrumblingSands($board);

        self::assertSame(ZoneId::Chain, $board->findCard('p1:spell')?->zone(), 'rule 740.1.a : « an opponent »');
    }

    public function test_curator_compiles_its_two_clauses(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::CURATOR, 'ven-192-166', 'ven-192-star-166'] as $card) {
            $compilation = $this->compiler()->compile($card);
            self::assertTrue($compilation->isExecutable, $card . ' : ' . $compilation->detail);
        }
    }

    public function test_curator_hears_an_activated_ability_of_base_cost_seven_even_discounted(): void
    {
        $this->skipWithoutArtifacts();

        $activation = $this->activationOf(self::STEEL_PAWS);
        self::assertSame(7, $activation->baseEnergy(), 'rule 206.1 : le coût de base');
        $discounted = $activation->withCost(new CardCost(5, 0));
        self::assertSame(7, $discounted->baseEnergy(), 'rule 206.1 : « ignoring any alterations to that base cost »');

        $board = $this->curatorBoard();
        $board->player(0)->base->add(new CardInstance('p0:paws', self::STEEL_PAWS, 0, 0, ZoneId::Base));
        $item = $this->playCard()->activate($board, 0, 'p0:paws', $activation->abilityIndex, baseEnergyCost: $discounted->baseEnergy());
        self::assertSame(7, $item->facts->count(EventFact::BaseEnergyCost), 'rule 206.1 : porté par l’item');
        $item->finalize();
        $this->playCard()->resolveTopItem($board, null);

        self::assertSame([self::CURATOR], $this->heard($board), 'rule 377.2.a / 206.1 : une activée à [7] a résolu');
    }

    public function test_curator_does_not_hear_an_activated_ability_of_base_cost_six(): void
    {
        $this->skipWithoutArtifacts();

        $activation = $this->activationOf(self::RAGE_AMPLIFIER);
        self::assertSame(6, $activation->baseEnergy());

        $board = $this->curatorBoard();
        $board->player(0)->base->add(new CardInstance('p0:amp', self::RAGE_AMPLIFIER, 0, 0, ZoneId::Base));
        $item = $this->playCard()->activate($board, 0, 'p0:amp', $activation->abilityIndex, baseEnergyCost: $activation->baseEnergy());
        $item->finalize();
        $this->playCard()->resolveTopItem($board, null);

        self::assertNotContains(self::CURATOR, $this->heard($board), 'rule 206.1 : [6] n’est pas « [7] or more »');
    }

    public function test_curator_hears_a_card_printed_at_seven(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->curatorBoard();
        $board->player(0)->base->add(new CardInstance('p0:mech', self::SEVEN, 0, 0, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:mech', facts: (new EventFacts())->with(EventFact::EnergySpent, 5)));

        self::assertSame([self::CURATOR], $this->heard($board), 'rule 206 : le coût imprimé, même remisé à [5] payés');
    }

    public function test_curator_does_not_hear_a_card_printed_at_six_whatever_was_paid(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->curatorBoard();
        $board->player(0)->base->add(new CardInstance('p0:drake', self::SIX, 0, 0, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake', facts: (new EventFacts())->with(EventFact::EnergySpent, 7)));

        self::assertNotContains(self::CURATOR, $this->heard($board), 'rule 206 / 356.4 : [7] payés pour une carte imprimée à [6] — jamais le total payé');
    }

    public function test_undying_loyalty_is_discounted_by_the_poro_it_chose(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::UNDYING_LOYALTY)->isExecutable);
        [$board, $loyalty] = $this->loyaltyBoard();

        self::assertSame(0, $this->loyaltyCost($board, $loyalty, 'p0:poro')->energy, 'rule 356.4.b : une cible Poro, [2] de moins');
        self::assertSame(1, $this->loyaltyCost($board, $loyalty, 'p0:poro')->power, 'rule 356.4.b : la remise ne touche que l’Energy');
    }

    public function test_undying_loyalty_keeps_its_price_for_another_target_and_without_a_choice(): void
    {
        $this->skipWithoutArtifacts();

        [$board, $loyalty] = $this->loyaltyBoard();

        self::assertSame(2, $this->loyaltyCost($board, $loyalty, 'p0:pirate')->energy, 'rule 356.4.b : une autre cible, aucune remise');
        self::assertSame(2, $this->loyaltyCost($board, $loyalty, null)->energy, 'rule 355.5 : rien de choisi, l’offre chiffre au plus cher');
    }

    /** @return array{Boardgame, CardInstance} */
    private function loyaltyBoard(): array
    {
        $board = $this->freshBoard();
        $loyalty = new CardInstance('p0:loyalty', self::UNDYING_LOYALTY, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($loyalty);
        $board->player(0)->trash->add(new CardInstance('p0:poro', self::PORO, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:pirate', self::PIRATE, 0, 0, ZoneId::Trash));

        return [$board, $loyalty];
    }

    /** Le Total Cost à l'étape 3 (356), l'item portant la désignation de l'étape 2 (355.5) au rang du jeu. */
    private function loyaltyCost(Boardgame $board, CardInstance $loyalty, ?string $chosen): CardCost
    {
        $item = null;

        if ($chosen !== null) {
            $item = new ChainItem('p0:loyalty', 0, ChainItemKind::Spell);
            $item->choose(ChainItem::TARGET_CHOICE_PREFIX . ':0', $chosen);
        }

        $costs = static::getContainer()->get(CostResolver::class);
        \assert($costs instanceof CostResolver);
        $printed = static::getContainer()->get(PrintedCharacteristics::class);
        \assert($printed instanceof PrintedCharacteristics);

        return $costs->totalFor($board, 0, $printed->printedCostOf($loyalty), $loyalty, $item);
    }

    private function curatorBoard(): Boardgame
    {
        $board = $this->freshBoard();
        $board->player(0)->legendZone->add(new CardInstance('p0:curator', self::CURATOR, 0, 0, ZoneId::LegendZone));

        return $board;
    }

    private function activationOf(string $cardId): RiftboundActivation
    {
        $activations = $this->compiler()->activations($cardId, 'p0:x');
        self::assertNotSame([], $activations, $cardId);

        return $activations[0];
    }

    /** @return list<string> */
    private function heard(Boardgame $board): array
    {
        $detector = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($detector instanceof RiftboundTriggerDetector);

        return array_column($detector->detect($board), 'cardId');
    }

    private function freshBoard(): Boardgame
    {
        $board = Boardgame::newDuel('m-205', 'Alice', 'Bo', rngSeed: 205);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /** Le sort adverse est sur la Chain, finalisé (420.4.b) : il est au registre du tour. */
    private function boardWithTheEnemySpell(): Boardgame
    {
        $board = $this->freshBoard();

        $target = new ChainItem('p1:spell', 1, ChainItemKind::Spell);
        $target->finalize();
        $board->pushChainItem($target);
        $board->chain()->zone->add(new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Chain));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:spell'));

        return $board;
    }

    private function resolveCrumblingSands(Boardgame $board): void
    {
        $sands = new ChainItem('p0:sands', 0, ChainItemKind::Spell);
        $sands->finalize();
        $board->pushChainItem($sands);
        $board->chain()->zone->add(new CardInstance('p0:sands', self::CRUMBLING_SANDS, 0, 0, ZoneId::Chain));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:sands'));

        $this->playCard()->resolveTopItem($board, $this->compiler()->compile(self::CRUMBLING_SANDS)->effect, [0 => 'p1:spell']);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::CRUMBLING_SANDS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **356.4.a / 359.3.f.4 / 390.4 — un sort REMISE son propre coût, et une déclenchée taxe le tour**
 * (task-140), éprouvés sur les cartes RÉELLES du corpus.
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 356.6.   Energy and Power costs can't be reduced below 0.
 * 358.2.   … the player must be able to pay the total cost.
 * 390.4.   Delayed Passive Abilities …
 * ```
 *
 * | Carte | Ce qui est éprouvé |
 * |---|---|
 * | `Production Surge` (sfd-076-221) | une EXISTENCE par tag (Mech), token synthétique compris ; le prix REMONTE quand le Mech meurt ; l'offre et le paiement rendent le même nombre |
 * | `Find Your Center` (ogn-047-298) | les POINTS d'en face contre le Victory Score (469.1) |
 * | `Sky Splitter` (ogn-014-298) | la plus HAUTE Might amie, couches comprises (477), plancher de la 356.6 |
 * | `Vaults of Helia` (unl-219-219) | un surcoût « *this turn* » = la passive retardée `each` de la 86 |
 * | `Undying Loyalty` (unl-168-219) | refusée par son nom : la grammaire a perdu sa condition |
 */
final class SpellOwnCostTest extends KernelTestCase
{
    /** « *This costs [2] less if you control a Mech.* » — 4 Energy, 1 Power Mind. */
    private const SURGE = 'sfd-076-221';

    /** « *If an opponent's score is within 3 points of the Victory Score, this costs [2] less.* » — 3 Energy. */
    private const CENTER = 'ogn-047-298';

    /** « *This spell's Energy cost is reduced by the highest Might among units you control.* » — 8 Energy, 1 Power Fury. */
    private const SPLITTER = 'ogn-014-298';

    /** « *When you hold here, your non-token units cost [1] more to play this turn.* » */
    private const VAULTS = 'unl-219-219';

    /** « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro.* » */
    private const LOYALTY = 'unl-168-219';

    /** `Adaptatron` (ogn-056-298) — une unité Mech à 3 Might. */
    private const MECH = 'ogn-056-298';

    /** Une rune Mind — son recyclage donne le Power du domaine de `Production Surge` (164.2.b). */
    private const MIND_RUNE = 'ogn-089-298';

    /** `Breakneck Mech` (sfd-071-221) — une unité à 7 Might. */
    private const SEVEN = 'sfd-071-221';

    /** Le `cardId` SYNTHÉTIQUE du « *3 [M] Mech unit token* » (439.2, task-123). */
    private const MECH_TOKEN = 'token:mech:unit:3';

    // -----------------------------------------------------------------------------------------
    // Production Surge — une existence par TAG (356.4.a, 150.2)
    // -----------------------------------------------------------------------------------------

    public function test_production_surge_costs_two_less_while_you_control_a_mech(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SURGE);
        $board->player(0)->base->add(new CardInstance('p0:mech:0', self::MECH, 0, 0, ZoneId::Base));

        self::assertSame(2, $this->totalOf($board, $spell)->energy, 'rule 356.4.a : 4 − 2');
        self::assertSame(1, $this->totalOf($board, $spell)->power, 'la remise ne porte que sur l’Energy');
    }

    public function test_production_surge_keeps_its_printed_cost_without_a_mech(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SURGE);
        // 740.1.a — un Mech ADVERSE n'est pas « *you control* ».
        $board->player(1)->base->add(new CardInstance('p1:mech:0', self::MECH, 1, 1, ZoneId::Base));

        self::assertSame(4, $this->totalOf($board, $spell)->energy);
    }

    /** **439.2 / 150.2 — le Mech que Production Surge elle-même crée compte**, cardId synthétique compris. */
    public function test_a_synthetic_mech_token_satisfies_the_condition(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SURGE);
        $board->player(0)->base->add(new CardInstance(
            'p0:token:0',
            self::MECH_TOKEN,
            0,
            0,
            ZoneId::Base,
            isToken: true,
            declared: new DeclaredTokenCharacteristics(['unit'], 3, ['mech']),
        ));

        self::assertSame(2, $this->totalOf($board, $spell)->energy);
    }

    /** **131.4 / 358.2 — le prix REMONTE si le Mech meurt entre l'offre et le paiement.** */
    public function test_the_price_rises_again_when_the_mech_dies_between_offer_and_payment(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SURGE);
        $board->player(0)->base->add(new CardInstance('p0:mech:0', self::MECH, 0, 0, ZoneId::Base));
        // Trois runes Mind prêtes et un pool VIDE : la carte est offerte au prix remisé, et
        // l'annoncer laisse un item Pending dont le reste-à-payer est relu à chaque question.
        for ($i = 0; $i < 3; ++$i) {
            $board->player(0)->base->add(new CardInstance('p0:rune:' . $i, self::MIND_RUNE, 0, 0, ZoneId::Base));
        }

        $this->play($board, $spell);

        self::assertSame(
            ['energy' => 2, 'power' => ['mind' => 1]],
            $this->remaining($board),
            'rule 356.4.a : le prix offert, remisé',
        );

        $board->player(0)->base->remove('p0:mech:0');

        self::assertSame(
            ['energy' => 4, 'power' => ['mind' => 1]],
            $this->remaining($board),
            'rules 131.4 / 358.2 : jamais figé — le paiement lit le prix COURANT',
        );
    }

    /** **`#jamais-deux-listes` — l'offre et le paiement rendent le même nombre.** */
    public function test_the_offer_and_the_payment_read_the_same_price(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SURGE);
        $board->player(0)->base->add(new CardInstance('p0:mech:0', self::MECH, 0, 0, ZoneId::Base));
        // 316.3 vide les pools à l'entrée en Main Phase : on remplit APRÈS `board()`.
        $board->player(0)->setEnergy(2);
        $board->player(0)->addPower('mind');

        $offered = $this->playables()->find($board, 0, $this->base($board), $spell->instanceId);
        self::assertNotNull($offered, 'rule 358.2 : 2 Energy + 1 Power couvrent le prix remisé');

        $outcome = $this->play($board, $spell);

        self::assertTrue($outcome->detail['paid'], 'rule 444.1 : le prix payé est le prix offert');
        self::assertSame(0, $board->player(0)->energy(), 'et il ne reste rien');
    }

    // -----------------------------------------------------------------------------------------
    // Find Your Center — les POINTS contre le Victory Score (469.1)
    // -----------------------------------------------------------------------------------------

    public function test_find_your_center_costs_two_less_when_an_opponent_is_within_three_points(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::CENTER);
        $board->player(1)->addPoints($board->victoryScore - 3);

        self::assertSame(1, $this->totalOf($board, $spell)->energy, 'rule 469.1 : 3 − 2');
    }

    public function test_find_your_center_keeps_its_cost_beyond_three_points(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::CENTER);
        $board->player(1)->addPoints($board->victoryScore - 4);
        // Ses propres points ne sont pas la question (« *an opponent's score* »).
        $board->player(0)->addPoints($board->victoryScore - 1);

        self::assertSame(3, $this->totalOf($board, $spell)->energy);
    }

    // -----------------------------------------------------------------------------------------
    // Sky Splitter — la plus HAUTE Might amie (359.3.f.4, 142.4.b)
    // -----------------------------------------------------------------------------------------

    public function test_sky_splitter_is_reduced_by_the_highest_friendly_might(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SPLITTER);
        $board->player(0)->base->add(new CardInstance('p0:mech:0', self::MECH, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:seven:0', self::SEVEN, 0, 0, ZoneId::Base));
        // 740.1.a — une unité ADVERSE plus forte ne remise rien.
        $board->player(1)->base->add(new CardInstance('p1:seven:0', self::SEVEN, 1, 1, ZoneId::Base));

        self::assertSame(1, $this->totalOf($board, $spell)->energy, '8 − 7, la plus haute et non la somme');
        self::assertSame(1, $this->totalOf($board, $spell)->power, 'rule 356.4 : l’Energy seule');
    }

    /** **477 / 704 — la Might COURANTE, couches comprises**, et le plancher de la 356.6. */
    public function test_sky_splitter_reads_the_current_might_and_never_falls_below_zero(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SPLITTER);
        $seven = new CardInstance('p0:seven:0', self::SEVEN, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($seven);
        $seven->placeBuff();

        self::assertSame(0, $this->totalOf($board, $spell)->energy, 'rules 704 / 356.6 : 8 − 8, jamais sous zéro');
    }

    public function test_sky_splitter_keeps_its_cost_without_a_friendly_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SPLITTER);

        self::assertSame(8, $this->totalOf($board, $spell)->energy);
    }

    // -----------------------------------------------------------------------------------------
    // Vaults of Helia — un surcoût « this turn » posé par un déclenchement (390.4)
    // -----------------------------------------------------------------------------------------

    public function test_vaults_of_helia_compiles_to_a_delayed_surcharge_for_the_turn(): void
    {
        $this->skipWithoutArtifacts();

        $instruction = $this->compiler()->delayedAt($this->vaults(), 0);

        self::assertInstanceOf(DelayedInstruction::class, $instruction);
        self::assertSame(DelayedWindow::ThisTurn, $instruction->window, 'rule 390.4 : « this turn »');
        self::assertSame(DelayedQuantifier::Each, $instruction->quantifier, 'chaque unité, pas la première');
        self::assertNotNull($instruction->costModifier);
        self::assertSame(CostDirection::Increase, $instruction->costModifier->direction, 'rule 356.3');
        self::assertSame(1, $instruction->costModifier->energy);
        self::assertTrue($instruction->excludesTokens, 'rule 185.2.a : « non-token »');
        self::assertSame(['unit'], $instruction->applies?->cardTypeIds);
    }

    public function test_after_a_hold_your_non_token_units_cost_one_more_this_turn_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $unit = $this->inHand($board, self::MECH);
        $spell = $this->inHand($board, self::CENTER);
        $token = new CardInstance(
            'p0:token:0',
            self::MECH_TOKEN,
            0,
            0,
            ZoneId::Hand,
            isToken: true,
            declared: new DeclaredTokenCharacteristics(['unit'], 3, ['mech']),
        );
        $theirs = new CardInstance('p1:unit:0', self::MECH, 1, 1, ZoneId::Hand);
        $board->player(1)->hand->add($theirs);

        $printed = $this->totalOf($board, $unit)->energy;
        $board->addDelayedAbility(0, $this->vaults(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::Each);

        self::assertSame($printed + 1, $this->totalOf($board, $unit)->energy, 'rule 356.3 : +1');
        self::assertSame($printed + 1, $this->totalOf($board, $unit)->energy, '`each` : la fenêtre ne se consomme pas');
        self::assertSame(3, $this->totalOf($board, $spell)->energy, 'un sort n’est pas une unité');
        self::assertSame(
            $printed,
            $this->costs()->totalFor($board, 0, new CardCost($printed, 0), $token)->energy,
            'rule 185.2.a : un token est écarté',
        );
        self::assertSame(
            $printed,
            $this->costs()->totalFor($board, 1, $this->printed()->printedCostOf($theirs), $theirs)->energy,
            'rule 740.1.a : « your » — l’adversaire ne paie rien de plus',
        );

        // 317.2.c — la fenêtre tombe à l'Expiration Step ; le tour suivant ne paie plus rien.
        $board->expireDelayedAbilities();

        self::assertSame($printed, $this->totalOf($board, $unit)->energy);
    }

    // -----------------------------------------------------------------------------------------
    // Compilation — entrantes et refus nommé
    // -----------------------------------------------------------------------------------------

    public function test_the_four_entrants_compile_and_the_lost_condition_is_refused_by_name(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::SURGE, self::CENTER, self::SPLITTER, self::VAULTS] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $loyalty = $this->compiler()->compile(self::LOYALTY);

        self::assertFalse($loyalty->isExecutable);
        self::assertSame(EffectCompilationRefusal::UnsupportedNode, $loyalty->refusal);
        self::assertSame('cost_modifier:condition:unrecorded', $loyalty->detail);
    }

    /** **356.4.a — la remise n'est PAS une instruction** : rien d'elle ne résout avec le sort. */
    public function test_the_discount_is_not_a_step_of_the_resolution(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SPLITTER)->effect;
        self::assertNotNull($effect);
        $steps = $effect->steps;

        self::assertCount(1, $steps, 'seul « Deal 5 » résout');
        self::assertSame('deal_damage', $steps[0]->effect->label());
    }

    // -----------------------------------------------------------------------------------------

    private function totalOf(Boardgame $board, CardInstance $card): CardCost
    {
        return $this->costs()->totalFor(
            $board,
            $card->controllerIndex(),
            $this->printed()->printedCostOf($card),
            $card,
        );
    }

    /** @return array{energy: int, power: array<string, int>} */
    private function remaining(Boardgame $board): array
    {
        $remaining = $this->action()->remainingCost($board, 0);
        self::assertNotNull($remaining, 'un item Pending attend son paiement');

        return ['energy' => $remaining['energy'], 'power' => $remaining['power']];
    }

    private function play(Boardgame $board, CardInstance $card): \App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome
    {
        return $this->action()->play($board, 0, $card->instanceId, $this->base($board));
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function inHand(Boardgame $board, string $cardId): CardInstance
    {
        $card = new CardInstance('p0:hand:' . $cardId, $cardId, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($card);

        return $card;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-356-4-a', 'Alice', 'Bo', rngSeed: 140, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function vaults(): EffectAddress
    {
        return new EffectAddress(self::VAULTS, AbilitySection::RulesText, 0);
    }

    private function costs(): CostResolver
    {
        $service = static::getContainer()->get(CostResolver::class);
        \assert($service instanceof CostResolver);

        return $service;
    }

    private function printed(): PrintedCharacteristics
    {
        $service = static::getContainer()->get(PrintedCharacteristics::class);
        \assert($service instanceof PrintedCharacteristics);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function playables(): RiftboundPlayableCards
    {
        $service = static::getContainer()->get(RiftboundPlayableCards::class);
        \assert($service instanceof RiftboundPlayableCards);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est lisible. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SURGE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHideView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-161, T1** — `Fox-Fire` (355.11 / 355.13 / 710 : « *Kill any number of units at a battlefield
 * with total Might 4 or less* ») et `Guerilla Warfare` (422.2.a / 356.1.b : « *You can hide cards
 * ignoring costs this turn* »).
 */
final class FoxFireAndGuerillaWarfareTest extends KernelTestCase
{
    private const FOX_FIRE = 'ogn-256-298';

    private const GUERILLA = 'ogn-264-298';

    private const EMPERORS_DIVIDE = 'sfd-043-221';

    /** Recrue, 1 [M], sans texte. */
    private const ONE = 'ogn-271-298';

    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const THREE = 'ogn-175-298';

    /** `Playful Phantom`, 5 [M], sans texte. */
    private const FIVE = 'ogn-049-298';

    public function test_fox_fire_compiles_an_any_number_group_bounded_by_its_total_might(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->requirementOf(self::FOX_FIRE);

        self::assertSame(TargetRequirement::ANY_NUMBER, $requirement->maximum, 'rule 355.13 : « any number »');
        self::assertTrue($requirement->mayDesignateNone(), 'rule 355.13 : zéro compris');
        self::assertSame(4, $requirement->totalMightAtMost, 'rule 355.11 : la somme du groupe');
        self::assertNull($requirement->mightBound, 'la somme ne borne pas chaque candidate');
        self::assertTrue($requirement->atBattlefield, 'rule 355.10.b');
        self::assertTrue($requirement->sameLocation, 'rule 355.11.b : « at a single battlefield »');
        self::assertTrue($requirement->describe()['anyNumber'] ?? false);
        self::assertNull($requirement->describe()['maximum']);
    }

    public function test_the_offer_never_lets_the_group_exceed_its_total_might(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $requirement = $this->requirementOf(self::FOX_FIRE);

        self::assertSame(
            ['p1:one', 'p1:three', 'p1:one-b'],
            $this->offered($board, $requirement, []),
            'rule 355.10.b : ni la Base, ni la Might 5 qui dépasse seule',
        );

        self::assertSame(
            ['p1:one'],
            $this->offered($board, $requirement, ['p1:three']),
            'rule 355.16 : 3 + 1 = 4, et l’autre Battlefield est écarté (355.11)',
        );

        self::assertSame([], $this->offered($board, $requirement, ['p1:three', 'p1:one']), 'rule 355.11.a : la somme est atteinte');
    }

    public function test_fox_fire_kills_the_whole_group_it_designated(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->execute($board, self::FOX_FIRE, ['p1:three', 'p1:one']);

        self::assertNotNull($board->player(1)->trash->find('p1:three'), 'rule 429');
        self::assertNotNull($board->player(1)->trash->find('p1:one'), 'rule 429');
        self::assertNull($board->player(1)->trash->find('p1:one-b'));
    }

    /**
     * **355.11.b (task-175)** — un groupe qui ne tient plus ARRÊTE la résolution au rang du pas, pour que
     * son contrôleur rechoisisse un sous-ensemble (`GroupSubsetAndRuneOrderTest`) ; rien ne meurt avant.
     */
    public function test_a_group_that_no_longer_fits_stops_the_resolution_rather_than_being_chosen_for_its_controller(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->addActiveEffect(new ActiveEffect(null, 'p1:one', EffectLayer::Arithmetic, ModifierOperation::Increase, 1, EffectDuration::ThisTurn));

        self::assertSame(0, $this->execute($board, self::FOX_FIRE, ['p1:three', 'p1:one']), 'rule 355.11.b : le rang du groupe');

        self::assertNull($board->player(1)->trash->find('p1:three'));
        self::assertNull($board->player(1)->trash->find('p1:one'));
    }

    /**
     * **355.13 — la lecture est GÉNÉRIQUE** : `Emperor's Divide` (sfd-043-221, « *Move any number of
     * friendly units at a battlefield to their base* ») entre par la même porte, sans somme.
     */
    public function test_emperors_divide_moves_every_designated_unit_home(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:a', self::ONE, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:b', self::THREE, 0, 0, ZoneId::Battlefield));

        $requirement = $this->requirementOf(self::EMPERORS_DIVIDE);
        self::assertNull($requirement->totalMightAtMost);
        self::assertSame(['p0:a', 'p0:b'], $this->offered($board, $requirement, []), 'rule 740.1.a : les amies, au Battlefield');

        $this->execute($board, self::EMPERORS_DIVIDE, ['p0:a', 'p0:b']);

        self::assertNotNull($board->player(0)->base->find('p0:a'), 'rule 421.1');
        self::assertNotNull($board->player(0)->base->find('p0:b'), 'rule 421.1');
    }

    public function test_guerilla_warfare_returns_hidden_cards_and_hides_for_free_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::GUERILLA)->isExecutable);

        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:fox-a', self::FOX_FIRE, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:fox-b', self::FOX_FIRE, 0, 0, ZoneId::Trash));

        self::assertSame([], $this->hides()->of($board, 0), 'rule 811.1.b : rien en main');

        $this->execute($board, self::GUERILLA, ['p0:fox-a', 'p0:fox-b']);

        self::assertNotNull($board->player(0)->hand->find('p0:fox-a'), 'rule 355.13 : jusqu’à deux');
        self::assertNotNull($board->player(0)->hand->find('p0:fox-b'));

        $cost = $this->hides()->costOf($board, 0);
        self::assertSame([0, 0, 0], [$cost->energy, $cost->power, $cost->anyPower], 'rule 356.1.b : le coût de base à zéro');
        self::assertNotSame([], $this->hides()->of($board, 0), 'rule 422.2.a : un pool vide couvre un Hide gratuit');
        self::assertSame(1, $this->hides()->costOf($board, 1)->anyPower, 'rule 740.1.a : la permission est à son contrôleur seul');

        $board->expireDelayedAbilities();

        self::assertSame(1, $this->hides()->costOf($board, 0)->anyPower, 'rule 317.2.c : « this turn » expire');
        self::assertSame([], $this->hides()->of($board, 0));
    }

    /**
     * **135.2.e.6.c — `Guerilla Warfare` est offerte depuis la main**, son `[C]` payé dans l'un OU
     * l'autre de ses domaines (Mind, Chaos). C'était un écart nommé jusqu'à la task-163 (`CardCost`
     * `#domaine`) ; un pool qui ne porte que du Chaos suffit, et le moteur n'a rien à demander :
     * une seule façon de payer, l'option vide (`PaymentSolver` `#lun-ou-lautre`).
     */
    public function test_guerilla_warfare_is_offered_its_power_is_paid_by_either_domain(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['mind', 'chaos'] as $domain) {
            $board = $this->board();
            $board->player(0)->hand->add(new CardInstance('p0:guerilla', self::GUERILLA, 0, 0, ZoneId::Hand));
            $board->player(0)->setEnergy(2);
            $board->player(0)->addPower($domain);

            $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
            $verdicts = $this->service(RiftboundPlayableCards::class)->verdicts($board, 0, $offer['base']);

            self::assertCount(1, $verdicts['plays'], 'rule 135.2.e.6.c — ' . $domain);
            self::assertCount(1, $verdicts['plays'][0]->options, 'une seule façon de payer : aucune question');
        }
    }

    /**
     * **Et un Power d'un domaine que la carte ne porte pas ne la paie pas** : un Fury au pool laisse
     * `Guerilla Warfare` impayée, sous `cost_not_payable` et plus sous `cost_not_representable`.
     */
    public function test_guerilla_warfare_is_not_paid_by_a_domain_it_does_not_carry(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:guerilla', self::GUERILLA, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);
        $board->player(0)->addPower('fury');

        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $verdicts = $this->service(RiftboundPlayableCards::class)->verdicts($board, 0, $offer['base']);

        self::assertSame([], $verdicts['plays']);
        self::assertSame('cost_not_payable', $verdicts['unplayable'][0]->reason);
    }

    /**
     * @param list<string> $designated
     */
    private function execute(Boardgame $board, string $cardId, array $designated): ?int
    {
        $compiled = $this->compiler()->compile($cardId);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $effect = $compiled->effect;
        \assert($effect instanceof CompiledEffect);

        $rank = (int) array_key_first(array_filter($effect->steps, static fn ($step): bool => $step->requirement !== null));
        $effect = new CompiledEffect($effect->steps, $effect->address ?? new EffectAddress($cardId), $effect->purpose);

        return $this->service(EffectExecutor::class)->execute($board, 0, $effect, [$rank => $designated], sourceInstanceId: 'p0:spell');
    }

    private function requirementOf(string $cardId): TargetRequirement
    {
        $requirements = $this->compiler()->compile($cardId)->effect?->targetRequirements() ?? [];
        self::assertNotSame([], $requirements);

        return reset($requirements);
    }

    /**
     * @param list<string> $designated
     *
     * @return list<string>
     */
    private function offered(Boardgame $board, TargetRequirement $requirement, array $designated): array
    {
        return array_map(
            static fn (array $card): string => (string) $card['instanceId'],
            $this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, designated: $designated),
        );
    }

    /**
     * Le siège 0 contrôle le Battlefield 0 ; l'adversaire y a 3 + 1 + 5 [M], une Recrue au
     * Battlefield 1 et une à sa Base.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-161-t1', 'Alice', 'Bo', rngSeed: 161, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $zero = new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0);
        $zero->units->add(new CardInstance('p1:one', self::ONE, 1, 1, ZoneId::Battlefield));
        $zero->units->add(new CardInstance('p1:three', self::THREE, 1, 1, ZoneId::Battlefield));
        $zero->units->add(new CardInstance('p1:five', self::FIVE, 1, 1, ZoneId::Battlefield));
        $one = new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone), controllerIndex: 1);
        $one->units->add(new CardInstance('p1:one-b', self::ONE, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$zero, $one]);
        $board->player(1)->base->add(new CardInstance('p1:base', self::ONE, 1, 1, ZoneId::Base));

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function hides(): RiftboundHideView
    {
        return $this->service(RiftboundHideView::class);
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

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\MightComparison;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\TargetClause;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-231 — trois grammaires sur des mécaniques prêtes** (RUP5) :
 *
 * - `Burn Away` (rad-124-167) — « *Banish a unit with 3 [M] or less or a gear. [Burn 2].* » : une disjonction de FILTRES
 *   (355.9.b, `TargetRequirement` `#une-des-clauses`), qui corrige `Fading Memories` (⚖️ n°1 en A) ;
 * - `Remember the Fallen` (rad-135-167) — « *Play up to 3 units and/or gear from your trash, each with Energy cost no
 *   more than [3] and Power cost no more than [A], ignoring their costs.* » : une désignation « jusqu'à 3 » (355.13) puis
 *   chaque jeu à son tour (420.3.b, `PlayCard` `#chaque-carte-designee`, ⚖️ n°2 en A) ;
 * - `Angler Wyrm` (rad-113-167) — « *[Exhaust]: Choose an opponent. They must move a unit they control to my
 *   battlefield.* » : la case de la SOURCE pour un Move qu'un autre siège désigne (`EffectExecutor`
 *   `#un-siege-deplace-le-sien`), ignorée à la Base (359.3.e.6, ⚖️ n°3 en A).
 */
final class RadianceThreeGrammarsTest extends KernelTestCase
{
    private const BURN_AWAY = 'rad-124-167';
    private const FADING_MEMORIES = 'ogn-180-298';
    private const REMEMBER_THE_FALLEN = 'rad-135-167';
    private const ANGLER_WYRM = 'rad-113-167';
    private const FIZZ = 'sfd-140-221';
    private const TRIFARIAN_CAPTAIN = 'rad-129-167';

    /** `Shipyard Skulker` — une unité à 3 [M], [3], sans Power ni texte. */
    private const MIGHT_3 = 'ogn-175-298';

    /** `Vanguard Sergeant` — une unité à 4 [M], [4], sans texte. */
    private const MIGHT_4 = 'ogn-219-298';

    /** `Arena Bar` — un gear à [3]. */
    private const GEAR = 'ogn-124-298';

    /** `Assembly Rig` — un gear à [4]. */
    private const GEAR_4 = 'sfd-019-221';

    /** `Kraken Hunter` — une unité à [3] et deux Power. */
    private const TWO_POWER = 'ogn-150-298';

    /** `Altar to Unity` — un Battlefield. */
    private const BATTLEFIELD = 'ogn-275-298';

    public function test_burn_away_compiles_a_disjunction_of_clauses_then_burns(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::BURN_AWAY);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $effect = $compiled->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Banish, $effect->steps[0]->effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(['unit', 'gear'], $requirement->cardTypeIds);
        self::assertNull($requirement->mightBound, 'la borne ne vaut que pour la première alternative');
        self::assertSame(
            ['unit:might:less_than_or_equal:3', 'gear'],
            array_map(static fn (TargetClause $clause): string => $clause->describe(), $requirement->anyOfClauses),
        );
        self::assertSame(ExecutableEffect::Burn, $effect->steps[1]->effect, 'rule 441.1 : le [Burn 2] suit');
    }

    public function test_burn_away_admits_a_unit_at_3_any_gear_and_never_a_unit_at_4(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->compiler()->compile(self::BURN_AWAY)->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:three', self::MIGHT_3, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:four', self::MIGHT_4, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:rig', self::GEAR_4, 1, 1, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:bar', self::GEAR, 0, 0, ZoneId::Base));

        $legal = array_column($this->view()->legalFor($board, 0, $requirement, 'p0:burn'), 'instanceId');
        sort($legal);
        self::assertSame(['p0:bar', 'p1:rig', 'p1:three'], $legal, 'rule 355.9.b : [unit ∧ might ≤ 3] ∨ [gear]');
    }

    /** 710 / 355.9.b — un « *unit gear* » sorti de la borne de l'unité reste admis par sa clause gear. */
    public function test_a_unit_gear_beyond_the_bound_is_admitted_by_its_gear_clause(): void
    {
        $unit = new TargetClause('unit', new MightBound(MightComparison::AtMost, constant: 3));
        $gear = new TargetClause('gear');

        self::assertFalse($unit->admits(['unit', 'gear'], 4, false));
        self::assertTrue($gear->admits(['unit', 'gear'], 4, false));
        self::assertTrue($unit->admits(['unit'], 3, true));
        self::assertFalse($unit->admits(['gear'], null, false), 'rule 710 : un gear n’a pas de Might');
        self::assertFalse((new TargetClause('unit', atBattlefield: true))->admits(['unit'], 2, false));
    }

    public function test_fading_memories_no_longer_targets_a_unit_at_base(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::FADING_MEMORIES);
        self::assertIsArray($artifact);
        self::assertSame(
            [['cardTypeIds' => ['unit'], 'namedConditions' => ['is_at_battlefield']], ['cardTypeIds' => ['gear']]],
            $artifact['abilities'][0]['effect']['target']['filter']['anyOfFilters'],
            'CardAst 2.193 : la Location n’est plus jetée',
        );

        $requirement = $this->compiler()->compile(self::FADING_MEMORIES)->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', self::MIGHT_4, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:home', self::MIGHT_3, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:rig', self::GEAR_4, 1, 1, ZoneId::Base));

        $legal = array_column($this->view()->legalFor($board, 0, $requirement, 'p0:fading'), 'instanceId');
        sort($legal);
        self::assertSame(['p1:rig', 'p1:there'], $legal, '« a unit at a battlefield or a gear » (⚖️ n°1 en A)');
    }

    public function test_remember_the_fallen_compiles_up_to_three_with_two_ceilings_ignoring_costs(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::REMEMBER_THE_FALLEN);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $step = $compiled->effect?->steps[0];
        self::assertNotNull($step);
        $requirement = $step->requirement;
        self::assertNotNull($requirement);
        self::assertSame(3, $requirement->maximum, 'rule 355.13 : « up to 3 »');
        self::assertTrue($requirement->mayDesignateNone(), 'rule 355.13 : zéro permis');
        self::assertSame(['maxEnergy' => 3, 'maxPower' => 1], $requirement->describe()['costBound'], 'rule 356.1.c');
        self::assertSame(BaseCostWaiver::All, $step->play?->cost->waiver, 'rule 356.1.b.1 : « ignoring their costs »');
        self::assertTrue(PlayCard::playsEachDesignated($step), '`PlayCard` `#chaque-carte-designee`');

        // Fizz et Trifarian Captain gardent leur lecture (une carte, un plafond ; deux plafonds sur un lot).
        self::assertFalse(PlayCard::playsEachDesignated($this->firstPlay(self::FIZZ)));
        self::assertTrue($this->compiler()->compile(self::TRIFARIAN_CAPTAIN)->isExecutable);
    }

    public function test_remember_the_fallen_plays_each_designated_card_in_order_through_a_snapshot(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->fallenBoard();
        $offered = $this->designate($board, ['p0:first', 'p0:bar', 'p0:second']);
        sort($offered);
        self::assertSame(['p0:bar', 'p0:first', 'p0:second'], $offered, 'rule 356.1.c : [4] et [A][A] ne sont pas offerts');
        $this->action()->resolve($board);
        $energy = $board->player(0)->energy();

        // La première unité : deux cases (sa Base, le Battlefield contrôlé) — une question (355.2.a).
        $this->chooseLocation($board, 'battlefield:0');
        self::assertSame('battlefield:0', $board->locationOf('p0:first'));
        self::assertSame('base:0', $board->locationOf('p0:bar'), 'rule 359.2.d : un gear à la Base, sans question');
        self::assertSame(ZoneId::Trash, $board->findCard('p0:second')?->zone(), 'la troisième attend sa case');
        self::assertNotSame([], $this->action()->pendingLocations($board), 'rule 420.3.b : sa case est demandée à SON jeu');

        // Relue après un snapshot pris entre deux jeux : la file vit dans les clefs de `#chaque-carte-bannie`.
        $board = Boardgame::fromArray(json_decode((string) json_encode($board), true));
        $this->chooseLocation($board, 'base');
        $this->action()->resumeResolution($board);

        self::assertSame('base:0', $board->locationOf('p0:second'));
        self::assertSame($energy, $board->player(0)->energy(), 'rule 356.1.b.1 : rien n’est payé');
        self::assertSame(['p0:fallen', 'p0:four', 'p0:hunter'], $this->trashOf($board), 'les deux non désignées restent');
        self::assertSame(4, $board->turnLedger()->countFor(GameEvent::CardPlayed, 0), 'rule 420.3.a : le sort et trois jeux, chacun crié');
    }

    public function test_remember_the_fallen_with_nothing_designated_or_a_single_card(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->fallenBoard();
        $this->designate($board, []);
        $this->action()->resolve($board);
        self::assertSame(['p0:bar', 'p0:fallen', 'p0:first', 'p0:four', 'p0:hunter', 'p0:second'], $this->trashOf($board), 'rule 355.13 : zéro');

        $board = $this->fallenBoard();
        $this->designate($board, ['p0:bar']);
        $this->action()->resolve($board);
        self::assertSame('base:0', $board->locationOf('p0:bar'), 'une seule, une seule case');
        self::assertSame([], $this->action()->pendingLocations($board));
    }

    public function test_angler_wyrm_compiles_a_move_to_its_own_battlefield_designated_by_the_opponent(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::ANGLER_WYRM);
        self::assertIsArray($artifact);
        self::assertSame('deflect', $artifact['abilities'][0]['keywordId'], 'rule 809 : le [Deflect] reste');

        $activation = $this->compiler()->activations(self::ANGLER_WYRM, 'p0:wyrm')[0] ?? null;
        self::assertNotNull($activation?->effect);
        $move = $activation->effect->steps[1];
        self::assertSame(ExecutableEffect::Move, $move->effect);
        self::assertTrue($move->onlyOpponentsDesignate, 'rule 412.1 : l’adversaire accomplit');
        self::assertNotNull($move->eachSeatDesignates, 'rule 355.10.e : pas une cible');
        self::assertTrue($move->derivesLocationFromSource, '« to my battlefield »');
        self::assertNull($move->movesToLocationOfStep);
    }

    public function test_the_opponent_moves_one_of_theirs_to_the_wyrms_battlefield_which_becomes_contested(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->wyrmBoard(atBattlefield: true);
        $this->activateWyrm($board);

        $choices = $this->action()->pendingChoices($board);
        $offered = array_column($choices, 'instanceId');
        sort($offered);
        self::assertSame(['p1:home', 'p1:other'], $offered, 'rule 448.1 : une unité déjà là n’a pas de Move');
        self::assertSame(1, $board->suspendedResolution()?->seatIndex, 'rule 412.1 : l’adversaire désigne');

        foreach ($choices as $choice) {
            if ($choice['instanceId'] === 'p1:home') {
                $this->action()->chooseDiscard($board, 1, $choice['id']);
            }
        }
        $this->action()->resumeResolution($board);

        self::assertSame('battlefield:0', $board->locationOf('p1:home'), 'rule 421.1 : vers la case de la source');
        self::assertSame('battlefield:1', $board->locationOf('p1:other'));
        self::assertTrue($board->battlefieldAt(0)->isContested(), 'rule 452 : le Battlefield n’était pas à lui');
    }

    public function test_at_base_the_ability_is_offered_and_its_move_is_ignored(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->wyrmBoard(atBattlefield: false);
        $this->activateWyrm($board);

        self::assertSame([], $this->action()->pendingChoices($board), 'rule 359.3.e.6 : personne n’est interrogé');
        self::assertTrue($board->findCard('p0:wyrm')?->isExhausted() ?? false, 'le coût est payé (⚖️ n°3 en A)');
        self::assertSame('base:1', $board->locationOf('p1:home'));
    }

    /**
     * @param list<string> $chosen
     *
     * @return list<string>
     */
    private function designate(Boardgame $board, array $chosen): array
    {
        $board->player(0)->hand->add(new CardInstance('p0:fallen', self::REMEMBER_THE_FALLEN, 0, 0, ZoneId::Hand));
        $this->action()->play($board, 0, 'p0:fallen', $this->base($board));
        $offered = [];

        foreach ([...$chosen, null] as $instanceId) {
            $target = $this->targets()->outstanding($board, null);

            if ($target === null) {
                break;
            }

            $step = (int) $target['stepIndex'];
            $offered = $offered === [] ? array_filter(array_column($target['actions'], 'instanceId')) : $offered;
            $this->action()->chooseTarget(
                $board,
                0,
                $instanceId === null ? RiftboundTargetActions::doneId($step) : RiftboundTargetActions::actionId($step, $instanceId),
                $this->base($board),
            );
        }

        return array_values(array_map(strval(...), $offered));
    }

    private function chooseLocation(Boardgame $board, string $locationId): void
    {
        foreach ($this->action()->pendingLocations($board) as $location) {
            if ($location['locationId'] === $locationId) {
                $this->action()->chooseLocation($board, 0, (string) $location['id']);

                return;
            }
        }

        self::fail(sprintf('rule 355.2.a : « %s » n’est pas offert', $locationId));
    }

    /** @return list<string> */
    private function trashOf(Boardgame $board): array
    {
        $ids = array_map(static fn (CardInstance $card): string => $card->instanceId, $board->player(0)->trash->cards());
        sort($ids);

        return $ids;
    }

    private function firstPlay(string $cardId): ?\App\Plugin\Riftbound\Game\Effect\EffectStep
    {
        foreach ($this->compiler()->compile($cardId)->effect->steps ?? [] as $step) {
            if ($step->limitedPlayStep() !== null) {
                return $step->limitedPlayStep();
            }
        }

        return null;
    }

    private function activateWyrm(Boardgame $board): void
    {
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $abilities = array_values(array_filter($offer['activations'], static fn ($a): bool => $a->instanceId === 'p0:wyrm'));
        self::assertCount(1, $abilities, 'l’activée est offerte');
        $this->service(RiftboundActivateAction::class)->activate($board, 0, 'p0:wyrm', $abilities[0]->abilityIndex, $offer['activations']);

        foreach ($this->action()->pendingTargets($board) as $target) {
            $this->action()->chooseTarget($board, 0, (string) $target['id'], $this->base($board));
            break;
        }

        if ($board->chain()->oldestPending() !== null) {
            $this->service(RiftboundPaymentAction::class)->completeActivationCost($board);
        }

        $this->action()->resolve($board);
    }

    private function fallenBoard(): Boardgame
    {
        $board = $this->board();
        $board->battlefields()[0]->setController(0);
        $board->player(0)->setEnergy(8);
        $board->player(0)->addPower('order', 2);

        foreach (['p0:first' => self::MIGHT_3, 'p0:bar' => self::GEAR, 'p0:second' => self::MIGHT_3, 'p0:four' => self::GEAR_4, 'p0:hunter' => self::TWO_POWER] as $id => $card) {
            $board->player(0)->trash->add(new CardInstance($id, $card, 0, 0, ZoneId::Trash));
        }

        return $board;
    }

    private function wyrmBoard(bool $atBattlefield): Boardgame
    {
        $board = $this->board();
        $wyrm = new CardInstance('p0:wyrm', self::ANGLER_WYRM, 0, 0, $atBattlefield ? ZoneId::Battlefield : ZoneId::Base);

        if ($atBattlefield) {
            $board->battlefields()[0]->setController(0);
            $board->battlefieldAt(0)->units->add($wyrm);
        } else {
            $board->player(0)->base->add($wyrm);
        }

        $board->player(1)->base->add(new CardInstance('p1:home', self::MIGHT_3, 1, 1, ZoneId::Base));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:other', self::MIGHT_4, 1, 1, ZoneId::Battlefield));

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-231', 'Alice', 'Bo', rngSeed: 231, firstPlayerIndex: 0);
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

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function view(): RiftboundTargetView
    {
        return $this->service(RiftboundTargetView::class);
    }

    private function targets(): RiftboundTargetChoice
    {
        return $this->service(RiftboundTargetChoice::class);
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BURN_AWAY) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\GainTagInstruction;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundLimitedSpellReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-185 — UNL, rangs 164 à 177** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksHundredSixtyFourToHundredSeventySevenTest extends KernelTestCase
{
    private const SAFETY_INSPECTOR = 'unl-164-219';

    private const SHADOWS_CALL = 'unl-165-219';

    private const STALKING_WOLF = 'unl-166-219';

    private const STARHOUND = 'unl-167-219';

    private const ATAKHAN = 'unl-170-219';

    private const ASHE = 'unl-169-219';

    private const SACRIFICE = 'unl-173-219';

    private const SHARD = 'unl-174-219';

    private const IVERN = 'unl-177-219';

    /** `Soaring Scout` — un Bird. */
    private const BIRD = 'ogn-216-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M], coût [3]. */
    private const VANILLA = 'ogn-175-298';

    /** `Playful Phantom` — une unité sans texte, 5 [M], coût [5]. */
    private const MIGHTY = 'ogn-049-298';

    /** `Stalwart Poro` — un Poro, 2 [M]. */
    private const PORO = 'ogn-052-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 708 / 357.2 — « *As an additional cost to play this, kill a friendly [Mighty] unit* » : la borne
     * de Might de la 708, lue sur la Might COURANTE de chaque candidate amie.
     */
    public function test_sacrifice_kills_only_a_mighty_friendly_unit(): void
    {
        $this->skipWithoutArtifacts();
        $cost = $this->compiler()->cardAdditionalCostOf(self::SACRIFICE);
        self::assertNotNull($cost);
        self::assertFalse($cost->optional, 'rule 356.2.a.1');
        self::assertEquals(MightBound::mighty(), $cost->costs->kill?->requirement->mightBound, 'rule 708');

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:sacrifice', self::SACRIFICE, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:small', self::VANILLA, 0, 0, ZoneId::Base));
        $this->fund($board);
        self::assertFalse($this->isOffered($board, 'p0:sacrifice'), 'rule 708 : aucune unité Mighty');
        self::assertFalse(
            $this->service(RiftboundLimitedSpellReader::class)->playable($board, 0, new CardInstance('p0:pool', self::SACRIFICE, 0, 0, ZoneId::MainDeck)),
            'rule 204.2.a / 420.3.c : joué par un effet, le coût obligatoire impayable le laisse où il est',
        );

        $board->player(0)->base->add(new CardInstance('p0:big', self::MIGHTY, 0, 0, ZoneId::Base));
        self::assertTrue($this->isOffered($board, 'p0:sacrifice'));

        $this->action()->play($board, 0, 'p0:sacrifice', $this->base($board));
        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        self::assertSame(['p0:big'], array_column($outstanding['actions'], 'instanceId'), 'rule 708 : 5+ [M] seulement');
    }

    /**
     * 822.3.a / 355.2.b — « *[Ambush]. As an additional cost to play me, kill a Bird, Cat, Dog, or Poro
     * you control. You may play me to its battlefield (even if you don't have other units there)* » :
     * la Location reste valide par la permission de la carte une fois l'objet tué.
     */
    public function test_stalking_wolf_enters_where_the_killed_poro_was(): void
    {
        $this->skipWithoutArtifacts();
        $cost = $this->compiler()->cardAdditionalCostOf(self::STALKING_WOLF);
        self::assertNotNull($cost);
        self::assertTrue($cost->permitsTheKilledLocation, 'rule 355.2.b');
        self::assertSame(['bird', 'cat', 'dog', 'poro'], $cost->costs->kill?->requirement->anyTags, 'rule 150.2 : l’un des quatre');

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:wolf', self::STALKING_WOLF, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:skulker', self::VANILLA, 0, 0, ZoneId::Base));
        $this->fund($board);
        self::assertFalse($this->isOffered($board, 'p0:wolf'), 'rule 357.2 : aucun Bird, Cat, Dog ni Poro');

        $board->battlefieldAt(0)->units->add(new CardInstance('p0:poro', self::PORO, 0, 0, ZoneId::Battlefield));
        self::assertTrue($this->isOffered($board, 'p0:wolf'));

        $this->action()->play($board, 0, 'p0:wolf', $this->base($board), 'battlefield:0');
        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        self::assertSame(['p0:poro'], array_column($outstanding['actions'], 'instanceId'));
        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        self::assertTrue($board->player(0)->trash->contains('p0:poro'), 'rule 429');

        $this->payment()->completeActivationCost($board);
        self::assertSame('battlefield:0', $board->locationOf('p0:wolf'), 'rule 822.3.a : la permission de la carte');
    }

    /**
     * 129 / 150.2 — « *When you play me, return a Bird, Cat, Dog, or Poro from your trash to your hand* » :
     * la population du Trash porte l'un des quatre tags.
     */
    public function test_starhound_returns_one_of_the_four_tags(): void
    {
        $this->skipWithoutArtifacts();
        $effect = $this->compiler()->compileAbility(self::STARHOUND, 0)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(['bird', 'cat', 'dog', 'poro'], $requirement->anyTags);
        self::assertTrue($requirement->admitsTags(['poro', 'freljord']), 'rule 150.2 : un seul suffit');
        self::assertFalse($requirement->admitsTags(['pirate']));
    }

    /**
     * 356.4.b / 206 — « *If you do, I cost [1] less for each Energy it costs and [Order] less for each
     * Power it costs* » : la remise lue sur le coût IMPRIMÉ de l'unité tuée.
     */
    public function test_atakhan_costs_less_by_the_printed_cost_of_the_killed_unit(): void
    {
        $this->skipWithoutArtifacts();
        $cost = $this->compiler()->cardAdditionalCostOf(self::ATAKHAN);
        self::assertNotNull($cost);
        self::assertTrue($cost->optional, 'rule 356.2.b.1');
        self::assertTrue($cost->reducesByKilledCost, 'rule 206');

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:atakhan', self::ATAKHAN, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:phantom', self::MIGHTY, 0, 0, ZoneId::Base));
        $this->fund($board);
        $board->player(0)->setEnergy(10);

        $this->action()->play($board, 0, 'p0:atakhan', $this->base($board), 'base', 'additional');
        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        $this->payment()->completeActivationCost($board);

        self::assertNotNull($board->chain()->zone->find('p0:atakhan') ?? $board->locationOf('p0:atakhan'));
        self::assertSame(5, $board->player(0)->energy(), 'rule 206 : [10] − [5] imprimés par l’unité tuée');
    }

    /**
     * 412.1 / 303.2.a / 464 — « *When I attack, the defender must kill one of their units here* » :
     * l'adversaire désigne, parmi SES unités au lieu de la source.
     */
    public function test_atakhans_defender_kills_one_of_their_units_here(): void
    {
        $this->skipWithoutArtifacts();
        $step = $this->compiler()->compileAbility(self::ATAKHAN, 2)->effect?->steps[0];
        self::assertNotNull($step);
        self::assertTrue($step->onlyOpponentsDesignate, 'rule 412.1 : le défenseur');
        self::assertTrue($step->eachSeatDesignates?->atSourceLocation, '« here »');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:atakhan', self::ATAKHAN, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:home', self::VANILLA, 1, 1, ZoneId::Base));

        $board->pushChainItem(new ChainItem('p0:atakhan', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 2));
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::EachSeatChoice, $board->suspendedResolution()?->stage);
        self::assertSame(1, $board->suspendedResolution()->seatIndex, 'rule 412.1 : le défenseur, jamais le contrôleur');
        self::assertSame(
            [RiftboundChoiceActions::actionId(0, 'p1:here')],
            array_column($this->action()->pendingChoices($board), 'id'),
            '« one of their units here »',
        );
    }

    /**
     * 479.3.a / 816.3 — « *Choose a friendly unit without [Temporary]. Give it [Temporary]. Draw 2* » :
     * un Temporary ACCORDÉ écarte la candidate comme un imprimé, et le sort l'accorde pour toujours.
     */
    public function test_shadows_call_targets_only_a_unit_without_temporary_and_gives_it(): void
    {
        $this->skipWithoutArtifacts();
        $effect = $this->compiler()->compile(self::SHADOWS_CALL)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertSame(TriggeredKeyword::Temporary, $requirement?->lacksKeyword, 'rule 816.3');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:plain', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:fading', self::VANILLA, 0, 0, ZoneId::Base));
        $board->addActiveEffect(new ActiveEffect(
            null,
            'p0:fading',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            0,
            EffectDuration::Permanent,
            TriggeredKeyword::Temporary,
        ));

        $legal = $this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement);
        self::assertSame(['p0:plain'], array_column($legal, 'instanceId'), 'rule 479.3.a : l’accordé compte');

        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'p0:plain']);
        $plain = $board->findCard('p0:plain');
        self::assertNotNull($plain);
        self::assertTrue($this->service(KeywordsResolver::class)->has($board, $plain, TriggeredKeyword::Temporary), 'rule 816.1.b');
    }

    /**
     * 355.3 / 479.2.a / 473.2 — « *As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. When
     * I conquer or hold, score 1 point if your units have all of the following tags among them* » : le
     * tag choisi devient un trait de la source, et la couverture se lit sur toutes les unités amies.
     */
    public function test_ivern_gains_the_chosen_tag_and_scores_on_full_coverage(): void
    {
        $this->skipWithoutArtifacts();
        $play = $this->compiler()->compileAbility(self::IVERN, 0);
        self::assertTrue($play->isExecutable, (string) $play->detail);
        self::assertSame(
            [['gain_tag'], ['gain_tag'], ['gain_tag'], ['gain_tag']],
            $play->mode?->modes,
            'rule 355.3 : quatre modes, un tag chacun',
        );

        $board = $this->board();
        $ivern = new CardInstance('p0:ivern', self::IVERN, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($ivern);
        $board->player(0)->base->add(new CardInstance('p0:poro', self::PORO, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:wolf', self::STALKING_WOLF, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:bird', self::BIRD, 1, 1, ZoneId::Base));
        $executor = $this->service(EffectExecutor::class);
        $executor->execute($board, 0, new CompiledEffect([new EffectStep(new GainTagInstruction('cat'))]), [], 0, 'p0:ivern');
        self::assertContains('cat', $this->service(PrintedCharacteristics::class)->tagsOf($ivern), 'rule 479.2.a');

        $score = $this->compiler()->compileAbility(self::IVERN, 1)->effect;
        self::assertNotNull($score);
        $executor->execute($board, 0, $score, [], 0, 'p0:ivern');
        self::assertSame(0, $board->player(0)->points(), 'rule 473.2 : l’oiseau est ENNEMI');

        $board->player(0)->base->add(new CardInstance('p0:bird', self::BIRD, 0, 0, ZoneId::Base));
        $executor->execute($board, 0, $score, [], 0, 'p0:ivern');
        self::assertSame(1, $board->player(0)->points(), 'rule 194.1.c : Bird, Cat (gagné), Dog, Poro');

        $replayed = Boardgame::fromArray(json_decode((string) json_encode($board), true));
        self::assertSame(['cat'], $replayed->findCard('p0:ivern')?->gainedTags(), 'schéma 1.82');
    }

    /**
     * 425.3.a / 428 / 391.5 — « *choose an opponent. They reveal their hand. Choose a card revealed this
     * way and banish it. When they hold, return it to their hand (even if I'm no longer on the board)* » :
     * la capacité liée est INSCRITE par la génératrice, part au Hold de l'adversaire seul, et rend la carte.
     */
    public function test_ashe_banishes_a_revealed_card_until_the_opponent_holds(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::ASHE)->isExecutable, (string) $this->compiler()->compile(self::ASHE)->detail);
        self::assertSame(
            [0],
            array_map(static fn ($listener): int => $listener->abilityIndex, $this->compiler()->listeners(self::ASHE)),
            'rule 391.5 : la liée n’écoute rien par elle-même',
        );

        $effect = $this->compiler()->compileAbility(self::ASHE, 0)->effect;
        self::assertNotNull($effect);
        $card = null;

        foreach ($effect->steps as $rank => $step) {
            if ($step->requirement?->zone === TargetZone::Hand) {
                $card = $rank;
            }
        }

        self::assertNotNull($card, 'rule 355.9.a : une carte de n’importe quel type de la main révélée');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:ashe', self::ASHE, 0, 0, ZoneId::Battlefield));
        $board->player(1)->hand->add(new CardInstance('p1:spell', self::SACRIFICE, 1, 1, ZoneId::Hand));
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'player:1', $card => 'p1:spell'], 0, 'p0:ashe');

        self::assertNotNull($board->player(1)->banishment->find('p1:spell'), 'rule 428');
        self::assertCount(1, $board->delayedAbilities(), 'rule 391.5 : la capacité liée est inscrite');
        $detector = $this->service(RiftboundTriggerDetector::class);

        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:0'));
        self::assertSame([], $detector->detect($board), '« When THEY hold » : pas le contrôleur');

        $board->emit(new EmittedEvent(GameEvent::Held, 1, 'bf:1'));
        $triggered = $detector->detect($board);
        self::assertCount(1, $triggered, 'rule 383.4.d.2.b : le Hold de l’adversaire');
        self::assertSame([], $board->delayedAbilities(), 'rule 391.5 : « first »');
        $this->action()->resolve($board);
        self::assertNotNull($board->player(1)->hand->find('p1:spell'), 'rule 391.5.a : « return it to their hand »');
    }

    /**
     * 383.1 / 315 / 412.1 — « *The first time a friendly unit dies during your Beginning Phase each turn,
     * each opponent must kill one of their units* » : le rang ne compte que les morts de cette phase, au
     * tour du contrôleur.
     */
    public function test_shard_of_undoing_counts_only_deaths_during_its_controllers_beginning_phase(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::SHARD)->isExecutable);
        $listener = $this->compiler()->listeners(self::SHARD)[0] ?? null;
        self::assertNotNull($listener);
        self::assertSame(Phase::Beginning, $listener->ordinalPhase, 'rule 315');
        $step = $this->compiler()->compileAbility(self::SHARD, 0)->effect?->steps[0];
        self::assertTrue($step?->onlyOpponentsDesignate, 'rule 412.1 : « each opponent »');

        foreach ([[Phase::Beginning, 0, 1], [Phase::Main, 0, 0], [Phase::Beginning, 1, 0]] as [$phase, $turnPlayer, $expected]) {
            $board = Boardgame::newDuel('m-185-shard', 'Alice', 'Bo', rngSeed: 185, firstPlayerIndex: $turnPlayer);
            $board->setPhase($phase);
            $board->player(0)->base->add(new CardInstance('p0:shard', self::SHARD, 0, 0, ZoneId::Base));

            foreach (['p0:a', 'p0:b'] as $dead) {
                $board->player(0)->trash->add(new CardInstance($dead, self::VANILLA, 0, 0, ZoneId::Trash));
                $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, $dead));
            }

            $fired = array_filter(
                $this->service(RiftboundTriggerDetector::class)->detect($board),
                static fn (array $trigger): bool => $trigger['instanceId'] === 'p0:shard',
            );
            self::assertCount($expected, $fired, sprintf('rule 383.1 / 315 : %s, tour du siège %d', $phase->value, $turnPlayer));
        }
    }

    /**
     * 412.1 / 356.4.f.1 — « *each player must kill one of their units. If you paid my additional cost,
     * you don't kill a unit this way* » : chaque siège désigne, sauf le contrôleur qui a payé.
     */
    public function test_safety_inspector_spares_its_controller_only_when_the_xp_was_paid(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::SAFETY_INSPECTOR)->isExecutable);

        foreach ([false => 0, true => 1] as $paid => $firstSeat) {
            $board = $this->board();
            $board->player(0)->base->add(new CardInstance('p0:inspector', self::SAFETY_INSPECTOR, 0, 0, ZoneId::Base));
            $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
            $board->player(1)->base->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base));
            $board->pushChainItem(new ChainItem(
                'p0:inspector',
                0,
                ChainItemKind::Ability,
                ChainItemStatus::Finalized,
                sourceAbilityIndex: 1,
                facts: (new EventFacts())->with(EventFact::AdditionalCostPaid, (bool) $paid),
            ));
            $this->action()->resolve($board);

            self::assertSame(SuspensionStage::EachSeatChoice, $board->suspendedResolution()?->stage);
            self::assertSame($firstSeat, $board->suspendedResolution()->seatIndex, 'rule 303.2.a / 356.4.f.1');
        }
    }

    /**
     * 357 / 383.3 — une Deathknell partie pendant qu'une CARTE paie son coût (l'unité tuée pour payer
     * `Sacrifice`) attend la finalisation : rien ne se pose ni ne se demande par-dessus un jeu inachevé.
     */
    public function test_a_card_being_played_holds_what_triggers_while_it_pays(): void
    {
        $board = $this->board();
        self::assertFalse($board->aCardIsBeingPlayed());
        $board->pushChainItem(new ChainItem('p0:sacrifice', 0, ChainItemKind::Spell, ChainItemStatus::Pending));
        self::assertTrue($board->aCardIsBeingPlayed(), 'rule 357 : la carte paie encore');

        $ability = $this->board();
        $ability->pushChainItem(new ChainItem('p0:unit', 0, ChainItemKind::Ability, ChainItemStatus::Pending, sourceAbilityIndex: 0));
        self::assertFalse($ability->aCardIsBeingPlayed(), 'une capacité Pending n’est pas une carte jouée');
    }

    private function isOffered(Boardgame $board, string $instanceId): bool
    {
        foreach ($this->service(RiftboundSeatOffer::class)->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return true;
            }
        }

        return false;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function fund(Boardgame $board): void
    {
        $board->player(0)->setEnergy(10);

        foreach (['fury', 'calm', 'mind', 'body', 'chaos', 'order'] as $domain) {
            $board->player(0)->addPower($domain, 3);
        }
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-185', 'Alice', 'Bo', rngSeed: 185, firstPlayerIndex: 0);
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

    private function costChoice(): RiftboundActivationCostChoice
    {
        return $this->service(RiftboundActivationCostChoice::class);
    }

    private function payment(): RiftboundPaymentAction
    {
        return $this->service(RiftboundPaymentAction::class);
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::SACRIFICE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

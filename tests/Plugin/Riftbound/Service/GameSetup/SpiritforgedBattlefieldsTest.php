<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAddAbilityAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-171 — les Battlefields de SFD et la fin du Set** : chaque texte par la forme qu'il ouvre.
 * « *While you control this battlefield* » est la 190.6 (`ControlledBattlefieldShape`), et un carton
 * de Battlefield est une source de son CONTRÔLEUR (`CostResolver` `#le-carton-dun-lieu`).
 */
final class SpiritforgedBattlefieldsTest extends KernelTestCase
{
    private const MARAI_SPIRE = 'sfd-211-221';

    private const ORNNS_FORGE = 'sfd-213-221';

    private const SEAT_OF_POWER = 'sfd-217-221';

    private const FORGE_OF_THE_FLUFT = 'sfd-208-221';

    private const FORGOTTEN_MONUMENT = 'sfd-209-221';

    private const PRIZE_OF_PROGRESS = 'sfd-075-221';

    private const ANCIENT_HENGE = 'sfd-117-221';

    private const CARD_SHARP = 'sfd-081-221';

    /** `Battle Mistress` — un Legend sans capacité activée. */
    private const LEGEND = 'sfd-203-221';

    /** `Rabadon's Deathcrown` — un Equipment. */
    private const EQUIPMENT = 'sfd-191-221';

    /** `Blood Rush` — un sort à `[Repeat] [1]`. */
    private const BLOOD_RUSH = 'sfd-003-221';

    /** `Bellows Breath` — un sort à `[Repeat] [1][Mind]`. */
    private const BELLOWS_BREATH = 'sfd-080-221';

    /** `Scrapheap` — un gear à 2 Energy. */
    private const GEAR = 'ogn-182-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 356.4.c / 820.1.c.1 / 190.6.d — la composante `[Repeat]` du contrôleur, et elle seule. */
    public function test_marai_spire_discounts_the_repeat_component_of_its_controller(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::MARAI_SPIRE)->isExecutable, 'rule 190.6.a : la passive se lit');

        $board = $this->board(self::MARAI_SPIRE);
        $rush = new CardInstance('p0:rush', self::BLOOD_RUSH, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($rush);
        $printed = new CardCost(1, 0);
        $repeated = new ChainItem('p0:rush', 0, ChainItemKind::Spell, ChainItemStatus::Pending, ['repeat' => true]);
        $cost = fn (): CardCost => $this->costs()->totalFor($board, 0, $printed, $rush, $repeated, writtenAdditional: new CardCost(1, 0));

        self::assertSame(2, $cost()->energy, 'rule 190.6.d : sans contrôleur, « you » ne désigne personne');

        $board->battlefieldAt(0)->setController(1);
        self::assertSame(2, $cost()->energy, 'rule 190.6.a : contrôlé par l’adversaire, ses coûts et pas les miens');

        $board->battlefieldAt(0)->setController(0);
        self::assertSame(1, $cost()->energy, 'rule 356.4.c : le [Repeat] [1] remisé de [1]');

        $plain = new ChainItem('p0:rush', 0, ChainItemKind::Spell, ChainItemStatus::Pending);
        self::assertSame(1, $this->costs()->totalFor($board, 0, $printed, $rush, $plain)->energy, 'rule 356.4.f.1 : rien de déclaré, rien de remisé');

        $breath = new CardInstance('p0:breath', self::BELLOWS_BREATH, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($breath);
        $item = new ChainItem('p0:breath', 0, ChainItemKind::Spell, ChainItemStatus::Pending, ['repeat' => true]);
        $total = $this->costs()->totalFor($board, 0, new CardCost(1, 1, ['mind']), $breath, $item, writtenAdditional: new CardCost(1, 1, ['mind']));
        self::assertSame([1, 2], [$total->energy, $total->power], 'rule 356.4.b : « [1] less » retire l’Energy, jamais le Power');
    }

    /** 420.4.b / 185.1 — le premier gear non-jeton FINALISÉ du tour, relu au registre. */
    public function test_ornns_forge_discounts_the_first_non_token_gear_played_each_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::ORNNS_FORGE)->isExecutable, 'rule 190.6.a : la passive se lit');

        $board = $this->board(self::ORNNS_FORGE);
        $board->battlefieldAt(0)->setController(0);
        $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($gear);
        $printed = new CardCost(2, 0);
        $cost = fn (CardInstance $card): int => $this->costs()->totalFor($board, 0, $printed, $card, playedFrom: ZoneId::Hand)->energy;

        self::assertSame(1, $cost($gear), 'rule 356.4.a : le premier gear du tour coûte [1] de moins');

        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:unit'));
        self::assertSame(1, $cost($gear), 'rule 419.4.b : une unité jouée ne consomme pas le rang');

        $token = new CardInstance('p0:token', self::GEAR, 0, 0, ZoneId::Base, isToken: true);
        $board->player(0)->base->add($token);
        self::assertSame(2, $cost($token), 'rule 185.1 : « non-token »');
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:token'));
        self::assertSame(1, $cost($gear), 'rule 185.1 : un jeton finalisé ne consomme pas le rang');

        $first = new CardInstance('p0:first', self::GEAR, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($first);
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 1, 'p0:first'));
        self::assertSame(1, $cost($gear), 'rule 740.1.a : une finalisation de l’adversaire ne compte pas');

        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:first'));
        self::assertSame(2, $cost($gear), 'rule 419.4.b : le second gear du tour paie plein tarif');
    }

    /** 190.2 / 383.4.c — « *draw 1 for each other battlefield you control* », la source exclue. */
    public function test_seat_of_power_draws_for_each_other_battlefield_its_controller_controls(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::SEAT_OF_POWER, 0)->effect;
        self::assertNotNull($effect, 'rule 190.2 : le compte se lit');

        $board = $this->board(self::SEAT_OF_POWER);
        $board->battlefieldAt(0)->setController(0);
        $hand = static fn (): int => count($board->player(0)->hand->cards());

        $this->executor()->execute($board, 0, $effect, sourceInstanceId: 'bf:0');
        self::assertSame(0, $hand(), 'rule 190.2 : « other » — Seat of Power ne se compte pas');

        $board->battlefieldAt(1)->setController(0);
        $this->executor()->execute($board, 0, $effect, sourceInstanceId: 'bf:0');
        self::assertSame(1, $hand(), 'rule 190.2 : l’autre lieu contrôlé');

        $board->battlefieldAt(1)->setController(1);
        $this->executor()->execute($board, 0, $effect, sourceInstanceId: 'bf:0');
        self::assertSame(1, $hand(), 'rule 740.1.a : un lieu adverse ne compte pas');
    }

    /** 479.3.a / 174.8 / 190.6.a — la capacité accordée au Legend du CONTRÔLEUR, empruntée et payée par lui. */
    public function test_forge_of_the_fluft_grants_its_controllers_legend_an_attach_ability(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FORGE_OF_THE_FLUFT)->isExecutable, 'rule 477.2.a : la passive se lit');

        $effect = $this->compiler()->compileAbility(self::FORGE_OF_THE_FLUFT, 0)->effect;
        self::assertNotNull($effect, 'le rang de la passive désigne la capacité accordée');
        self::assertContains(
            ExecutableEffect::Attach,
            array_map(static fn ($step) => $step->effect, $effect->steps),
            'rule 434 : « Attach an Equipment you control to a unit you control »',
        );

        $board = $this->board(self::FORGE_OF_THE_FLUFT);
        $board->player(0)->legendZone->add(new CardInstance('p0:legend', self::LEGEND, 0, 0, ZoneId::LegendZone));
        $board->player(1)->legendZone->add(new CardInstance('p1:legend', self::LEGEND, 1, 1, ZoneId::LegendZone));
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:crown', self::EQUIPMENT, 0, 0, ZoneId::Base));

        self::assertNull($this->granted($board, 0), 'rule 190.6.d : sans contrôleur, « friendly » n’a pas de référent');

        $board->battlefieldAt(0)->setController(1);
        self::assertNull($this->granted($board, 0), 'rule 740.1.a : le Legend ADVERSE du contrôleur');

        $board->battlefieldAt(0)->setController(0);
        $granted = $this->granted($board, 0);
        self::assertNotNull($granted, 'rule 477.2.a : « friendly legends have … »');
        self::assertSame('p0:legend', $granted->instanceId, 'rule 174.8 : le Legend active');
        self::assertSame(self::FORGE_OF_THE_FLUFT, $granted->cardId, 'le texte est celui de la passive');

        $this->activateAction()->activate($board, 0, 'p0:legend', $granted->abilityIndex, [$granted], self::FORGE_OF_THE_FLUFT);
        self::assertTrue($board->findCard('p0:legend')?->isExhausted() ?? false, 'rule 414 : « [E] » — le Legend paie');
        $item = $board->chain()->items()[0] ?? null;
        self::assertNotNull($item);
        self::assertSame(self::FORGE_OF_THE_FLUFT, $item->effectAddress($board)?->cardId, 'l’item adresse le texte accordé');
    }

    /** 472 / 115.1.c — « *Players can't score here until their third turn* », chaque joueur compté à part. */
    public function test_forgotten_monument_forbids_scoring_there_until_each_players_third_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FORGOTTEN_MONUMENT)->isExecutable, 'rule 470 : la passive se lit');

        $board = $this->board(self::FORGOTTEN_MONUMENT);
        $restrictions = $this->service(PermissionRestrictions::class);
        $forbids = static fn (int $seat, ?int $at): bool => $restrictions->forbidsSeat($board, $seat, PassivePermission::ScorePoints, $at);

        self::assertSame([1, 0], [$board->turnsStartedBy(0), $board->turnsStartedBy(1)], 'rule 115.1.c : le premier joueur ouvre');
        self::assertTrue($forbids(0, 0), 'rule 470 : son premier tour, ici');
        self::assertFalse($forbids(0, 1), 'rule 470 : « here » — l’autre lieu marque');
        self::assertFalse($forbids(0, null), 'un Score sans lieu ne lit pas une restriction de lieu');

        for ($turn = 2; $turn <= 5; ++$turn) {
            $board->advanceToNextTurn();
        }

        self::assertSame([3, 2], [$board->turnsStartedBy(0), $board->turnsStartedBy(1)], 'rule 115.1.c : la file des tours');
        self::assertFalse($forbids(0, 0), 'rule 470 : son troisième tour, il marque ici');
        self::assertTrue($forbids(1, 0), 'rule 470 : « their » — l’adversaire n’en est qu’à son deuxième');

        $board->advanceToNextTurn();
        self::assertFalse($forbids(1, 0), 'rule 470 : son troisième tour à lui');
    }

    /** 377.2.a — « *When you use an activated ability of a gear* » : crié à la résolution, d'un gear. */
    public function test_prize_of_progress_hears_the_resolution_of_a_gears_activated_ability(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::PRIZE_OF_PROGRESS)->isExecutable, 'rule 377.2.a : le cri existe');

        $board = $this->board(self::BATTLEFIELD);
        $board->player(0)->base->add(new CardInstance('p0:prize', self::PRIZE_OF_PROGRESS, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
        $heard = fn (): array => array_column($this->detector()->detect($board), 'cardId');

        $board->pushChainItem(new ChainItem('p0:unit', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0, awaitsController: true));
        $this->playCard()->resolveTopItem($board, null);
        self::assertSame([], $heard(), 'rule 377.2.a : « of a gear » — une unité ne compte pas');

        $board->pushChainItem(new ChainItem('p0:gear', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->playCard()->resolveTopItem($board, null);
        self::assertSame([], $heard(), 'rule 383.3 : une déclenchée ne s’« utilise » pas');

        $board->pushChainItem(new ChainItem('p0:gear', 1, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0, awaitsController: true));
        $this->playCard()->resolveTopItem($board, null);
        self::assertSame([], $heard(), 'rule 740.1.a : « you » — l’activation de l’adversaire ne compte pas');

        $board->pushChainItem(new ChainItem('p0:gear', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0, awaitsController: true));
        $this->playCard()->resolveTopItem($board, null);
        self::assertSame([self::PRIZE_OF_PROGRESS], $heard(), 'rule 377.2.a : la capacité du gear a résolu');
    }

    /** 204.3.a / 430.2 — « *Pay any amount of Energy to [Add] that much [A]* » : un geste par montant. */
    public function test_ancient_henge_pays_a_chosen_amount_of_energy_for_as_much_universal_power(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::ANCIENT_HENGE)->isExecutable, 'rule 429.2 : le geste porte le montant');
        self::assertSame([], $this->compiler()->activations(self::ANCIENT_HENGE, 'p0:henge'), 'rule 429.2 : jamais posé sur la Chain');

        $board = $this->board(self::BATTLEFIELD);
        $board->player(0)->base->add(new CardInstance('p0:henge', self::ANCIENT_HENGE, 0, 0, ZoneId::Base));
        $board->player(0)->setEnergy(2);
        $base = $this->service(RiftboundBaseView::class)->of($board, 0);
        $ids = array_column($this->service(RiftboundTurnActions::class)->forMainPhase($base), 'id');

        self::assertContains('add:amount:1:p0:henge', $ids, 'rule 204.3.b : « any amount »');
        self::assertContains('add:amount:2:p0:henge', $ids, 'rule 204.3.b : jusqu’au pool');
        self::assertNotContains('add:amount:3:p0:henge', $ids, 'rule 444 : pas plus que le pool ne paie');
        self::assertSame(['verb' => 'amount:2', 'instanceId' => 'p0:henge'], RiftboundTurnActions::parse('add:amount:2:p0:henge'));

        $this->service(RiftboundAddAbilityAction::class)->perform($board, 0, 'amount:2', 'p0:henge', $base);
        self::assertSame(0, $board->player(0)->energy(), 'rule 204.3.b : les 2 Energy payées');
        self::assertSame(2, $board->player(0)->powerPool()['universal'] ?? 0, 'rule 163.2.b : « that much [A] »');
        self::assertTrue($board->findCard('p0:henge')?->isExhausted() ?? false, 'rule 414 : « [E] »');
    }

    /** 383.3.a.3 / 412.1 / 303.2.a — un oui/non par siège, et un jeton de plus par adversaire qui a dit oui. */
    public function test_card_sharp_asks_each_seat_and_pays_its_controller_for_each_opponent_who_did(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::CARD_SHARP)->isExecutable, 'rule 383.3.a.3 : la question par siège existe');
        $effect = $this->compiler()->compileAbility(self::CARD_SHARP, 0)->effect;
        self::assertNotNull($effect);

        foreach ([[true, true, 2, 1], [true, false, 1, 0], [false, true, 1, 1]] as [$mine, $theirs, $myTokens, $theirTokens]) {
            $board = $this->board(self::BATTLEFIELD);
            $board->player(0)->base->add(new CardInstance('p0:sharp', self::CARD_SHARP, 0, 0, ZoneId::Base));
            $board->pushChainItem(new ChainItem('p0:sharp', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));

            $this->playCard()->resolveTopItem($board, $effect);
            self::assertSame(0, $board->suspendedResolution()?->seatIndex, 'rule 303.2.a : le Turn Player répond d’abord');
            $this->answer($board, 0, $mine, $effect);

            $this->playCard()->resumeResolution($board, $effect);
            self::assertSame(1, $board->suspendedResolution()?->seatIndex, 'rule 411.1 : l’adversaire répond pour lui');
            $this->answer($board, 1, $theirs, $effect);

            $this->playCard()->resumeResolution($board, $effect);
            self::assertNull($board->suspendedResolution(), 'tous les sièges ont répondu');
            self::assertSame(
                [$myTokens, $theirTokens],
                [$this->goldTokens($board, 0), $this->goldTokens($board, 1)],
                'rule 383.3.a.3 : « for each opponent who did, you play a Gold gear token »',
            );
        }
    }

    private function answer(Boardgame $board, int $seat, bool $yes, \App\Plugin\Riftbound\Game\Effect\CompiledEffect $effect): void
    {
        if ($yes) {
            $this->playCard()->acceptResolutionCost($board, $seat, $effect, [], null);

            return;
        }

        $this->playCard()->declineResolutionCost($board, $seat, $effect);
    }

    private function goldTokens(Boardgame $board, int $seat): int
    {
        return count(array_filter(
            $board->player($seat)->base->cards(),
            static fn (CardInstance $card): bool => $card->isToken && $card->isExhausted(),
        ));
    }

    /** @phpstan-impure — l'offre se relit sur le plateau courant, qui change entre deux appels. */
    private function granted(Boardgame $board, int $seatIndex): ?RiftboundActivation
    {
        $activations = $this->service(RiftboundActivations::class);
        $base = $this->service(RiftboundBaseView::class);

        foreach ($activations->of($board, $seatIndex, $base->of($board, $seatIndex)) as $activation) {
            if ($activation->borrowed && $activation->cardId === self::FORGE_OF_THE_FLUFT) {
                return $activation;
            }
        }

        return null;
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
    }

    private function playCard(): PlayCard
    {
        return $this->service(PlayCard::class);
    }

    private function activateAction(): RiftboundActivateAction
    {
        return $this->service(RiftboundActivateAction::class);
    }

    private function board(string $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-171', 'Alice', 'Bo', rngSeed: 171, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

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

    private function costs(): CostResolver
    {
        return $this->service(CostResolver::class);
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
        $reader = $this->service(RiftboundCardAstReader::class);

        if ($reader->read(self::MARAI_SPIRE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

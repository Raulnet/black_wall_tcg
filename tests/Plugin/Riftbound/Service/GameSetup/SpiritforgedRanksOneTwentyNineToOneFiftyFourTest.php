<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-168 — SFD, rangs 129 à 154** : chaque texte par la forme qu'il ouvre, jamais par un cas écrit
 * pour lui.
 */
final class SpiritforgedRanksOneTwentyNineToOneFiftyFourTest extends KernelTestCase
{
    private const BEAST_BELOW = 'sfd-132-221';

    private const STAR_CROSSED = 'unl-128-219';

    private const FIZZ = 'sfd-140-221';

    private const SWITCHEROO = 'sfd-145-221';

    private const GUARDS = 'sfd-154-221';

    private const TEMPTATION = 'sfd-129-221';

    private const WARMONGER = 'sfd-131-221';

    private const REPAIR_SPECIALIST = 'ven-076-166';

    private const HARPOON_SQUAD = 'sfd-137-221';

    private const SIVIR = 'sfd-143-221';

    private const IRELIA = 'sfd-141-221';

    private const EZREAL = 'sfd-149-221';

    /** `Hextech Ray` — 1 Energy, 1 [Fury] : « *Deal 3 to a unit at a battlefield.* » */
    private const RAY = 'ogn-009-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Mega-Mech` — une unité sans texte, 8 [M]. */
    private const MEGA_MECH = 'ogn-088-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 056 / 056.2 — chaque unité retourne dans la main de SON propriétaire (`their owners' hands`). */
    public function test_beast_below_returns_each_unit_to_its_own_owners_hand(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::BEAST_BELOW, self::STAR_CROSSED] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $effect = $this->compiler()->compileAbility(self::BEAST_BELOW, 0)->effect;
        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps, 'rule 355.8 : deux cibles');

        $board = $this->board();
        $friend = new CardInstance('p0:friend', self::VANILLA, 0, 0, ZoneId::Base);
        $enemy = new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(0)->base->add($friend);
        $board->player(1)->base->add($enemy);

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:friend', 1 => 'p1:enemy'], sourceInstanceId: 'p0:beast');

        self::assertTrue($board->player(0)->hand->contains('p0:friend'), 'rule 056.2 : la main de son propriétaire');
        self::assertTrue($board->player(1)->hand->contains('p1:enemy'), 'rule 056.2 : l’unité ennemie revient chez SON propriétaire');
        self::assertFalse($board->player(0)->hand->contains('p1:enemy'));
    }

    /** 433.1.b — la différence va en Increase à la plus basse et en Decrease à la plus haute. */
    public function test_switcheroo_swaps_the_might_of_two_units_at_one_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SWITCHEROO)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->sameLocation, 'rule 355.11 : « at the same battlefield »');
        self::assertSame(2, $requirement->maximum, 'rule 355.14 : deux unités');

        $board = $this->board();
        $small = new CardInstance('p0:small', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $big = new CardInstance('p1:big', self::MEGA_MECH, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($small);
        $board->battlefieldAt(0)->units->add($big);

        $this->executor()->execute($board, 0, $effect, [0 => ['p0:small', 'p1:big']], sourceInstanceId: 'p0:switch');

        self::assertSame(8, $this->might()->of($board, $small), 'rule 433.1.b : +5 à la plus basse');
        self::assertSame(3, $this->might()->of($board, $big), 'rule 433.1.b : −5 à la plus haute');
    }

    /** 433.1.c — deux Might égales : l'échange ne pose rien. */
    public function test_switcheroo_between_equal_mights_has_no_effect(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SWITCHEROO)->effect;
        self::assertNotNull($effect);
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:a', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $before = count($board->activeEffects());

        $this->executor()->execute($board, 0, $effect, [0 => ['p0:a', 'p1:b']], sourceInstanceId: 'p0:switch');

        self::assertCount($before, $board->activeEffects(), 'rule 433.1.c');
    }

    /** 359.3.e.14 / 415 — « *ready it* » désigne le token que CETTE résolution vient de créer. */
    public function test_guards_readies_the_token_it_created_when_the_order_is_paid(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->addPower('order', 1);
        $board->chain()->zone->add(new CardInstance('p0:guards', self::GUARDS, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:guards', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));

        $this->action()->resolve($board);
        $token = $this->onlyToken($board);
        self::assertTrue($token->isExhausted(), 'rule 187.3 : un token unité entre épuisé');

        $accept = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, 'accept'),
        ));
        self::assertNotSame([], $accept, 'rule 383.3.a.3 : « You may pay [Y] »');
        $this->action()->decideResolutionCost($board, 0, $accept[0]);

        self::assertFalse($token->isExhausted(), 'rule 415 : le token créé est redressé');
        self::assertSame(0, $board->player(0)->powerAvailable('order'), 'rule 204.3.b : le [Y] est payé');
    }

    /** 359.3.e.6 — décliner laisse le token épuisé. */
    public function test_guards_leaves_the_token_exhausted_when_declined(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->addPower('order', 1);
        $board->chain()->zone->add(new CardInstance('p0:guards', self::GUARDS, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:guards', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));

        $this->action()->resolve($board);
        $decline = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => !str_contains($id, 'accept'),
        ));
        self::assertNotSame([], $decline);
        $this->action()->decideResolutionCost($board, 0, $decline[0]);

        self::assertTrue($this->onlyToken($board)->isExhausted(), 'rule 359.3.e.6');
    }

    /** 390.3.a / 419.3 — le sort JOUÉ depuis le Trash est recyclé après sa résolution. */
    public function test_fizz_recycles_the_spell_it_played(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FIZZ)->isExecutable, 'rule 390.3.a');

        $board = $this->fizzBoard();
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 0, $this->answer($board, true));

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:unit']['id'], $this->base($board));

        if ($board->chain()->oldestPending() !== null) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        $this->action()->resolve($board);
        while ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertTrue($board->chainIsEmpty());
        self::assertNull($board->player(0)->trash->find('p0:ray'), 'rule 390.3.a : recyclé au lieu de rester au Trash');
        self::assertSame('p0:ray', $board->player(0)->mainDeck->cards()[0]->instanceId, 'rule 416.1.c : sous le deck');
    }

    /** 359.3.e.14.a — décliné, rien n'est joué : « *after you play it* » ne recycle rien. */
    public function test_fizz_recycles_nothing_when_nothing_is_played(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->fizzBoard();
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 0, $this->answer($board, false));

        while ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertTrue($board->chainIsEmpty());
        self::assertNotNull($board->player(0)->trash->find('p0:ray'), 'rule 359.3.e.14.a : le sort reste au Trash');
    }

    /** 449.1 / 198.1 — la destination est une Location où une AUTRE unité du même contrôleur se trouve. */
    public function test_temptation_moves_an_enemy_unit_only_where_its_controller_has_another_unit(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::TEMPTATION)->effect;
        self::assertNotNull($effect);
        self::assertTrue($effect->steps[0]->destinationHoldsAFellow, 'rule 449.1');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:moved', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:mine', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:home', self::VANILLA, 1, 1, ZoneId::Base));

        $where = array_map(
            static fn ($location): string => $location->id(),
            $this->executor()->destinationsForStep($board, $effect, 0, [0 => 'p1:moved'], 'p0:temptation', 0),
        );
        self::assertSame(['base'], $where, 'rule 198.1 : sa Base porte une autre de ses unités ; le Battlefield 1 n’a que les miennes');

        $board->battlefieldAt(1)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $where = array_map(
            static fn ($location): string => $location->id(),
            $this->executor()->destinationsForStep($board, $effect, 0, [0 => 'p1:moved'], 'p0:temptation', 0),
        );
        sort($where);
        self::assertSame(['base', 'battlefield:1'], $where, 'rule 446.1 : l’origine n’en est pas');
    }

    /** 807.1.b / 807.2 — le X d'[Assault] est un compte relu à chaque lecture. */
    public function test_ancient_warmonger_has_assault_equal_to_the_enemy_units_here(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::WARMONGER, self::REPAIR_SPECIALIST] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $board = $this->board();
        $warmonger = new CardInstance('p0:warmonger', self::WARMONGER, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($warmonger);
        self::assertSame(0, $this->layers()->keywordValueOf($board, $warmonger, MightKeyword::Assault), 'rule 807.1.b : aucun ennemi');

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:elsewhere', self::VANILLA, 1, 1, ZoneId::Battlefield));
        self::assertSame(2, $this->layers()->keywordValueOf($board, $warmonger, MightKeyword::Assault), 'rule 807.1.b : « here »');
    }

    /** 447.1 / 456.1 — l'ORIGINE du Move est un Battlefield ; la destination ne compte pas. */
    public function test_harpoon_squad_hears_a_move_from_a_battlefield_only(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::HARPOON_SQUAD)->isExecutable, 'rule 447.1');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:harpoon', self::HARPOON_SQUAD, 0, 0, ZoneId::Base));
        $board->drainEvents();

        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:harpoon', facts: EventFacts::none()->with(EventFact::MovedFrom, 'battlefield:0')));
        self::assertSame([self::HARPOON_SQUAD], array_column($this->detector()->detect($board), 'cardId'), 'rule 447.1');

        $board->player(0)->base->remove('p0:harpoon');
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:harpoon', self::HARPOON_SQUAD, 0, 0, ZoneId::Battlefield));
        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:harpoon', facts: EventFacts::none()->with(EventFact::MovedFrom, 'base:0')));
        self::assertSame([], $this->detector()->detect($board), 'rule 447.1 : parti de la Base');
    }

    /** 444.1 / 364.3.a — deux Power dépensés ce tour, de n'importe quel domaine, et Sivir a +2 [M] et [Ganking]. */
    public function test_sivir_mercenary_reads_the_power_spent_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $sivir = new CardInstance('p0:sivir', self::SIVIR, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($sivir);
        $board->player(0)->addPower('fury', 1);
        $board->player(0)->addPower('order', 1);

        self::assertTrue($board->player(0)->spendPowerFor('fury', 1, null));
        self::assertSame(4, $this->might()->of($board, $sivir), 'rule 364.3.a : un seul Power');
        self::assertFalse($this->keywords()->has($board, $sivir, MoveKeyword::Ganking));

        self::assertTrue($board->player(0)->spendPowerFor('order', 1, null));
        self::assertSame(6, $this->might()->of($board, $sivir), 'rule 444.1 : deux, de deux domaines');
        self::assertTrue($this->keywords()->has($board, $sivir, MoveKeyword::Ganking), 'rule 810');

        $read = Player::fromArray(json_decode((string) json_encode($board->player(0)), true));
        self::assertSame(2, $read->powerSpentThisTurn(), 'schéma 1.72 : relu');
        $board->player(0)->clearExpiringResources();
        self::assertSame(6, $this->might()->of($board, $sivir), 'rule 167 : le pool se vide, le dépensé reste');
    }

    /** 356.4 / 356.4.d / 383.4.b.3 — « *Your spells that choose me cost [1] or [A] less* » : le payeur tranche. */
    public function test_irelia_discounts_a_spell_that_chooses_her_by_one_energy_or_one_power(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::IRELIA, 'sfd-141a-221'] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:irelia', self::IRELIA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $ray = new CardInstance('p0:ray', self::RAY, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($ray);
        $printed = new CardCost(1, 1, ['fury']);

        $other = new ChainItem('p0:ray', 0, ChainItemKind::Spell, ChainItemStatus::Pending, [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p1:unit']);
        self::assertSame(0, $this->costs()->totalFor($board, 0, $printed, $ray, $other)->eitherDiscount, 'rule 383.4.b.3 : elle n’est pas choisie');
        self::assertSame(0, $this->costs()->totalFor($board, 0, $printed, $ray)->eitherDiscount, 'rule 356.4.d : rien n’est encore choisi');

        $item = new ChainItem('p0:ray', 0, ChainItemKind::Spell, ChainItemStatus::Pending, [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:irelia']);
        $total = $this->costs()->totalFor($board, 0, $printed, $ray, $item);
        self::assertSame(1, $total->eitherDiscount, 'rule 356.4 : « that choose me »');
        self::assertTrue($total->coveredBy(0, ['fury' => 1]), 'rule 356.4 : [1] de moins');
        self::assertTrue($total->coveredBy(1, []), 'rule 356.4 : [A] de moins');
        self::assertFalse($total->coveredBy(0, []), 'rule 356.6 : une seule remise');
        $settled = $total->settledBy(1, []);
        self::assertSame([1, 0], [$settled->energy, $settled->power], 'le pool dit laquelle');
    }

    /** 356.4.c / 356.4.f.1 — la remise porte sur le coût OPTIONNEL déclaré, et sur lui seul. */
    public function test_ezreal_discounts_each_optional_additional_cost_paid(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::EZREAL, 'sfd-149a-221', 'ven-sp5-006'] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:ezreal', self::EZREAL, 0, 0, ZoneId::Base));
        $sivir = new CardInstance('p0:sivir', self::SIVIR, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($sivir);
        $printed = new CardCost(3, 1, ['chaos']);

        $plain = new ChainItem('p0:sivir', 0, ChainItemKind::Permanent, ChainItemStatus::Pending);
        $total = $this->costs()->totalFor($board, 0, $printed, $sivir, $plain);
        self::assertSame([3, 1, 0], [$total->energy, $total->power, $total->eitherDiscount], 'rule 356.4.f.1 : rien de déclaré');

        $accelerated = new ChainItem('p0:sivir', 0, ChainItemKind::Permanent, ChainItemStatus::Pending, ['accelerate' => true]);
        $total = $this->costs()->totalFor($board, 0, $printed, $sivir, $accelerated);
        self::assertSame([4, 2, 1], [$total->energy, $total->power, $total->eitherDiscount], 'rule 356.4.c : [1][C] remisé de [1] ou [A]');

        $board->player(1)->base->add(new CardInstance('p1:ezreal', self::EZREAL, 1, 1, ZoneId::Base));
        self::assertSame(1, $this->costs()->totalFor($board, 0, $printed, $sivir, $accelerated)->eitherDiscount, 'rule 356.4.c : « you pay »');
    }

    private function fizzBoard(): Boardgame
    {
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(0)->base->add(new CardInstance('p0:fizz', self::FIZZ, 0, 0, ZoneId::Base));
        $board->player(0)->trash->add(new CardInstance('p0:ray', self::RAY, 0, 0, ZoneId::Trash));
        $board->player(0)->addPower('fury', 1);
        $board->pushChainItem(new ChainItem(
            'p0:fizz',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:ray'],
            sourceAbilityIndex: 0,
        ));

        return $board;
    }

    private function answer(Boardgame $board, bool $accept): string
    {
        $ids = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, 'accept') === $accept,
        ));
        self::assertNotSame([], $ids, 'rule 383.3.a.3 : « you may »');

        return (string) $ids[0];
    }

    private function onlyToken(Boardgame $board): CardInstance
    {
        $tokens = array_values(array_filter($board->player(0)->base->cards(), static fn (CardInstance $card): bool => $card->isToken));
        self::assertCount(1, $tokens, 'rule 439.2 : un token créé');

        return $tokens[0];
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-168', 'Alice', 'Bo', rngSeed: 168, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function might(): UnitMight
    {
        return $this->service(UnitMight::class);
    }

    private function costs(): CostResolver
    {
        return $this->service(CostResolver::class);
    }

    private function layers(): LayersResolver
    {
        return $this->service(LayersResolver::class);
    }

    private function keywords(): KeywordsResolver
    {
        return $this->service(KeywordsResolver::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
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
        $reader = $this->service(RiftboundCardAstReader::class);

        if ($reader->read(self::FIZZ) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

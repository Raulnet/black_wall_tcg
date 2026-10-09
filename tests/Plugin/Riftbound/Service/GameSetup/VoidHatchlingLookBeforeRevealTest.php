<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\LookBeforeRevealShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-189** — `Void Hatchling` (369.1 / 370.1.b / 370.2 / 372 : « *If you would reveal cards from a deck,
 * look at the top card first. You may recycle it. Then reveal those cards.* »). Un test PAR SITE du passage
 * obligé (`RevealFromDeck` `#le-passage-oblige`), chacun montrant que le recyclage change la carte révélée.
 */
final class VoidHatchlingLookBeforeRevealTest extends KernelTestCase
{
    private const HATCHLING = 'sfd-018-221';

    /** « *When I move, reveal the top card of your Main Deck. If it's a gear, draw it. Otherwise, recycle it.* » */
    private const APPRENTICE_SMITH = 'sfd-041-221';

    /** « *Reveal the top 2 cards of your Main Deck. You may play one … Draw any you did not play this way.* » */
    private const VOID_RUSH = 'sfd-188-221';

    /** « *At the end of your turn, reveal cards … until you reveal a unit. Play it, ignoring its cost …* » */
    private const DAZZLING_AURORA = 'ogn-160-298';

    /** « *… look at the top 4 cards … You may reveal a gear from among them and draw it. Then recycle the rest.* » */
    private const ORNN = 'sfd-058-221';

    /** « *Each opponent reveals the top card of their Main Deck. Choose one and banish it, then play it …* » */
    private const BLIND_FURY = 'ogn-025-298';

    private const TWISTED_FATE = 'ogn-200-298';

    private const UNIT = 'ogn-175-298';

    private const GEAR = 'sfd-169-221';

    private const SPELL = 'ogs-012-024';

    private const MIND_RUNE = 'ogn-089-298';

    private const CALM_RUNE = 'ogn-042-298';

    public function test_the_replacement_compiles_and_is_read_by_the_same_reader(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::HATCHLING)->isExecutable);
        self::assertTrue($this->printed()->looksBeforeRevealing(self::HATCHLING), 'rule 369.1');
        self::assertFalse($this->printed()->looksBeforeRevealing(self::UNIT));

        $ability = $this->reader()->read(self::HATCHLING)['abilities'][0] ?? null;
        self::assertIsArray($ability);
        self::assertTrue(LookBeforeRevealShape::isLookBeforeReveal($ability));
        $ability['replacement']['steps'][2]['effectId'] = 'draw';
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('replacement:reveal:then');
        LookBeforeRevealShape::assertReadable($ability);
    }

    /** Site 1 — `EffectExecutor::reveal()` : le gear du dessus est recyclé, la carte révélée est l'unité. */
    public function test_a_recycled_top_card_is_not_the_one_revealed(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->smithBoard(['p0:deep' => self::UNIT, 'p0:unit' => self::UNIT, 'p0:gear' => self::GEAR]);
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Predict, $board->suspendedResolution()?->stage, 'rule 370.1.c : avant de révéler');
        self::assertSame(['p0:gear', null], $this->offered($board), 'rule 370.1.b : la carte du dessus, et la garder');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:gear'));
        $this->action()->resumeResolution($board);

        self::assertNull($board->player(0)->hand->find('p0:gear'), 'le gear recyclé n’a pas été révélé');
        self::assertSame(['p0:gear', 'p0:unit'], $this->bottom($board->player(0)->mainDeck, 2), 'rule 416 : l’unité révélée, recyclée');
        self::assertTrue($board->chainIsEmpty());
    }

    public function test_a_kept_top_card_is_revealed_as_it_was(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->smithBoard(['p0:unit' => self::UNIT, 'p0:gear' => self::GEAR]);
        $this->action()->resolve($board);
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::keepActionId(0));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->hand->find('p0:gear'), 'rule 413 : le gear gardé est révélé puis pioché');
    }

    /** ⚖️ n°1 en A — deux Hatchlings, deux regards successifs, le second sur la carte devenue celle du dessus. */
    public function test_two_hatchlings_look_twice_in_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->smithBoard(['p0:gear' => self::GEAR, 'p0:b' => self::UNIT, 'p0:a' => self::UNIT]);
        $board->player(0)->base->add(new CardInstance('p0:hatch2', self::HATCHLING, 0, 0, ZoneId::Base));
        $this->action()->resolve($board);

        self::assertSame(['p0:a', null], $this->offered($board), 'le premier regard');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:a'));
        $this->action()->resumeResolution($board);
        self::assertSame(['p0:b', null], $this->offered($board), 'rule 370.2 : le second, sur la nouvelle carte du dessus');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:b'));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->hand->find('p0:gear'), 'le gear, devenu la carte du dessus, est révélé');
        self::assertTrue($board->chainIsEmpty());
    }

    /** La partie scénarisée de T3 : le siège JOUE `Void Hatchling` depuis sa main, puis révèle. */
    public function test_a_seat_plays_void_hatchling_then_reveals(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->setEnergy(2);
        $board->player(0)->hand->add(new CardInstance('p0:played', self::HATCHLING, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:smith', self::APPRENTICE_SMITH, 0, 0, ZoneId::Base));
        $board->player(0)->mainDeck->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->mainDeck->add(new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::MainDeck));

        $this->action()->play($board, 0, 'p0:played', $this->base($board));
        self::assertNotNull($board->player(0)->base->find('p0:played'), 'rule 337.2 : l’unité est entrée');

        $board->pushChainItem(new ChainItem('p0:smith', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);
        self::assertSame(['p0:gear', null], $this->offered($board), 'rule 363 : la passive du Hatchling joué s’applique');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:gear'));
        $this->action()->resumeResolution($board);

        self::assertSame([], $board->player(0)->hand->cards(), 'l’unité révélée à la place du gear est recyclée');
    }

    /** « *If YOU would reveal* » — la source d'un adversaire ne fait rien regarder. */
    public function test_an_opponents_hatchling_does_not_replace_my_reveal(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->smithBoard(['p0:unit' => self::UNIT, 'p0:gear' => self::GEAR], hatchlingSeat: 1);
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution());
        self::assertNotNull($board->player(0)->hand->find('p0:gear'));
    }

    /** Site 2 — `PlayCard::revealThePool()` : le lot montré se lit sur le deck tel que le regard l'a laissé. */
    public function test_a_shown_pool_is_read_after_the_look(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->hatchling($board, 0);
        foreach (['p0:filler' => self::UNIT, 'p0:unit' => self::UNIT, 'p0:spell' => self::SPELL] as $id => $cardId) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $cardId, 0, 0, ZoneId::MainDeck));
        }
        $board->chain()->zone->add(new CardInstance('p0:rush', self::VOID_RUSH, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:rush', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));
        $this->action()->resolve($board);

        self::assertSame(['p0:spell', null], $this->offered($board));
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:spell'));
        $this->action()->resumeResolution($board);

        self::assertNotContains('p0:spell', $this->offered($board), 'rule 424.1 : le sort recyclé n’est pas dans le lot');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::keepActionId(0));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->hand->find('p0:unit'), '« Draw any you did not play »');
        self::assertNotNull($board->player(0)->hand->find('p0:filler'));
        self::assertNull($board->player(0)->hand->find('p0:spell'));
    }

    /**
     * « *Each opponent reveals the top card of their Main Deck* » (`Blind Fury`) : c'est l'ADVERSAIRE qui
     * révèle (412.1), donc c'est SA source qui s'applique et la question lui est posée, sur son deck.
     */
    public function test_the_seat_that_reveals_is_the_one_that_looks(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->hatchling($board, 1);
        $board->player(1)->mainDeck->add(new CardInstance('p1:under', self::UNIT, 1, 1, ZoneId::MainDeck));
        $board->player(1)->mainDeck->add(new CardInstance('p1:top', self::SPELL, 1, 1, ZoneId::MainDeck));
        $board->chain()->zone->add(new CardInstance('p0:fury', self::BLIND_FURY, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:fury', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));
        $this->action()->resolve($board);

        self::assertSame(1, $board->suspendedResolution()?->seatIndex, 'rule 411.1 : le siège qui révèle');
        self::assertSame(['p1:top', null], $this->offered($board));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:top'));
        $this->action()->resumeResolution($board);

        self::assertNotContains('p1:top', $this->offered($board), 'la carte recyclée n’est pas celle que l’adversaire révèle');
    }

    /** Site 3 — `revealUntil()` : « *until you reveal a unit* » part de la nouvelle carte du dessus. */
    public function test_reveal_until_starts_below_a_recycled_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->hatchling($board, 0);
        $board->player(0)->base->add(new CardInstance('p0:aurora', self::DAZZLING_AURORA, 0, 0, ZoneId::Base));
        foreach (['p0:deep' => self::UNIT, 'p0:spell' => self::SPELL, 'p0:first' => self::UNIT] as $id => $cardId) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $cardId, 0, 0, ZoneId::MainDeck));
        }
        $board->pushChainItem(new ChainItem('p0:aurora', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);

        self::assertSame(['p0:first', null], $this->offered($board));
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:first'));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->locationOf('p0:deep'), 'rule 419.3 : l’unité révélée sous le sort est jouée');
        self::assertNotNull($board->player(0)->mainDeck->find('p0:first'), 'l’unité recyclée n’a pas été révélée');
    }

    /**
     * Site 4 — `takeRevealed()` : la carte révélée « *from among them* » l'est depuis le Main Deck (425.1.a.2),
     * donc le regard précède ; la carte recyclée reste du lot, et « *the rest* » la reprend sans toucher la
     * carte qu'aucun regard n'a vue (`LookBeforeReveal` `#le-lot-regarde`).
     */
    public function test_a_card_recycled_from_a_looked_lot_stays_among_them(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->hatchling($board, 0);
        $board->player(0)->base->add(new CardInstance('p0:ornn', self::ORNN, 0, 0, ZoneId::Base));
        foreach (['p0:under' => self::UNIT, 'p0:gear' => self::GEAR, 'p0:b' => self::UNIT, 'p0:a' => self::UNIT, 'p0:top' => self::GEAR] as $id => $cardId) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $cardId, 0, 0, ZoneId::MainDeck));
        }
        $board->pushChainItem(new ChainItem('p0:ornn', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);
        $accept = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, ':accept:'),
        ));
        $this->action()->decideResolutionCost($board, 0, $accept[0]);

        self::assertSame(['p0:top', null], $this->offered($board), 'rule 370.1.c : le regard, avant la désignation');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:top'));
        $this->action()->resumeResolution($board);

        self::assertSame(['p0:gear', 'p0:top'], $this->offered($board), 'rule 424.4.a : le gear recyclé reste parmi eux');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:top'));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->hand->find('p0:top'), 'rule 413.1 : révélée du fond du deck, piochée');
        $deck = $board->player(0)->mainDeck->cards();
        self::assertSame('p0:under', $deck[count($deck) - 1]->instanceId, 'aucun regard ne l’a vue : elle reste au dessus');
        self::assertCount(4, $deck);
    }

    /** Site 5 — la rune d'un Reflexive Trigger : le regard porte sur le Rune Deck. */
    public function test_a_recycled_rune_is_not_the_one_revealed(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $this->hatchling($board, 0);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:tf', self::TWISTED_FATE, 0, 0, ZoneId::Battlefield));
        $board->player(0)->runeDeck->add(new CardInstance('p0:under', self::CALM_RUNE, 0, 0, ZoneId::RuneDeck));
        $board->player(0)->runeDeck->add(new CardInstance('p0:rune', self::MIND_RUNE, 0, 0, ZoneId::RuneDeck));
        $board->pushChainItem(new ChainItem('p0:tf', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);

        self::assertSame(['p0:rune', null], $this->offered($board), 'rule 370.1.b : le dessus du Rune Deck');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:rune'));
        $this->action()->resumeResolution($board);

        self::assertTrue($board->chainIsEmpty(), 'la rune révélée est la Calm : aucune branche (359.3.e.11)');
    }

    public function test_the_marks_round_trip_and_a_malformed_one_raises(): void
    {
        $item = new ChainItem('p0:x', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $item->choose(LookBeforeReveal::key(0, 'p0:hatch'), 'recycled:p0:gear');
        $item->choose(LookBeforeReveal::revealedKey(0), LookBeforeReveal::REVEALED);
        $payload = json_decode((string) json_encode($item), true);
        \assert(is_array($payload));

        self::assertSame(['p0:gear'], LookBeforeReveal::recycledFromTheLot(ChainItem::fromArray($payload), 0, 4), 'schéma 1.78');

        $payload['choices'][LookBeforeReveal::key(1, 'p0:hatch')] = 3;
        $this->expectException(\UnexpectedValueException::class);
        ChainItem::fromArray($payload);
    }

    /** @param array<string, string> $deck de bas en haut */
    private function smithBoard(array $deck, int $hatchlingSeat = 0): Boardgame
    {
        $board = $this->board();
        $this->hatchling($board, $hatchlingSeat);
        $board->player(0)->base->add(new CardInstance('p0:smith', self::APPRENTICE_SMITH, 0, 0, ZoneId::Base));
        $board->player(0)->mainDeck->add(new CardInstance('p0:floor', self::UNIT, 0, 0, ZoneId::MainDeck));

        foreach ($deck as $id => $cardId) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $cardId, 0, 0, ZoneId::MainDeck));
        }

        $board->pushChainItem(new ChainItem('p0:smith', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));

        return $board;
    }

    private function hatchling(Boardgame $board, int $seat): void
    {
        $board->player($seat)->base->add(new CardInstance("p{$seat}:hatch", self::HATCHLING, $seat, $seat, ZoneId::Base));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-189-t2', 'Alice', 'Bo', rngSeed: 189, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /** @return list<string|null> les cartes offertes, `null` pour l'entrée qui n'en nomme aucune */
    private function offered(Boardgame $board): array
    {
        return array_map(
            static fn (array $action): ?string => $action['instanceId'] !== '' ? $action['instanceId'] : null,
            $this->action()->pendingChoices($board),
        );
    }

    /** @return list<string> les `$n` cartes du fond, triées par nom (417 : l'ordre du fond n'est pas l'objet) */
    private function bottom(Zone $deck, int $n): array
    {
        $ids = array_slice(array_map(static fn (CardInstance $card): string => $card->instanceId, $deck->cards()), 0, $n);
        sort($ids);

        return $ids;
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

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
    }

    private function reader(): RiftboundCardAstReader
    {
        return $this->service(RiftboundCardAstReader::class);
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
        if ($this->reader()->read(self::HATCHLING) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

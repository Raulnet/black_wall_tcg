<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\CardDiscardedThisTurn;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableReason;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **812.1.c et 383.1.b — deux conditions que le REGISTRE du tour tranche** (task-144, T2).
 *
 * ```
 * 812.1.c. As long as a card different than the one with the Legion ability has been Finalized by
 *          you on the same turn then the Dependent Ability is Active on the card with Legion.
 * 423.1.b. [Discarding] is an event that can be referenced by other Game Effects.
 * ```
 *
 * Un prédicat `[Legion]` — celui de l'oreille de la task-111 — gagne deux lecteurs : un
 * modificateur de coût (`Noxus Hopeful`) et une condition d'usage d'activée (`Sun Disc`,
 * `Hand of Noxus`). Une passive de SOI (`Raging Soul`) lit l'existence d'une défausse ce tour-ci,
 * et `KeywordsResolver::has()` relit enfin l'accord qu'elle se fait (`[Ganking]`).
 */
final class LegionAndTurnHistoryTest extends KernelTestCase
{
    /** « *[Legion] — I cost [2] less.* » — 4 Energy imprimées. */
    private const NOXUS_HOPEFUL = 'ogn-012-298';

    /** « *[Exhaust]: [Legion] — The next unit you play this turn enters ready.* » */
    private const SUN_DISC = 'ogn-021-298';

    /** Legend — « *[Exhaust]: [Reaction], [Legion] — [Add] [1].* » */
    private const HAND_OF_NOXUS = 'ogn-253-298';

    /** « *If you've discarded a card this turn, I have [Assault] and [Ganking].* » */
    private const RAGING_SOUL = 'ogn-019-298';

    /** `Shipyard Skulker` — 3 Energy, aucun texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Brazen Buccaneer` — « *you may discard 1 as an additional cost* » (356.2, task-143). */
    private const DISCARD_AS_COST = 'ogn-002-298';

    /** **812.1.c sur un COÛT** : 2 Energy ne suffisent qu'une fois une AUTRE carte finalisée. */
    public function test_noxus_hopeful_costs_two_less_once_another_card_was_finalized(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:hopeful', self::NOXUS_HOPEFUL, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);

        self::assertNotContains('p0:hopeful', $this->playable($board), 'rule 812.1.c : rien de finalisé');

        // 812.1.c — « *by you* » : la carte d'en face ne compte pas.
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:other'));
        self::assertNotContains('p0:hopeful', $this->playable($board), 'rule 812.1.c : « by you »');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:other'));
        self::assertContains('p0:hopeful', $this->playable($board), 'rule 356.4.a : [4] − [2]');
    }

    /**
     * **377.2.b / 812.1.c — une activée `[Legion]` est ÉCARTÉE, puis offerte**, et son verdict
     * grisé nomme la condition.
     */
    public function test_sun_disc_is_restricted_until_another_card_was_finalized(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->base->add(new CardInstance('p0:disc', self::SUN_DISC, 0, 0, ZoneId::Base));

        $offer = $this->seatOffer()->of($board, 0);
        self::assertSame([], $this->ids($offer['activations']), 'rule 812.1.c');
        self::assertSame(['p0:disc'], $this->ids($offer['restricted']), 'rule 377.2.b : le seul obstacle');
        self::assertSame(ActivationRestriction::Legion, $offer['restricted'][0]->restriction);
        self::assertSame(
            UnplayableReason::NoOtherCardPlayed,
            UnplayableReason::forRestriction(ActivationRestriction::Legion),
        );
        self::assertSame('812.1.c', UnplayableReason::NoOtherCardPlayed->rule());

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:other'));

        $offer = $this->seatOffer()->of($board, 0);
        self::assertSame(['p0:disc'], $this->ids($offer['activations']), 'rule 812.1.c : active');
    }

    /**
     * **391.4 — une ACTIVÉE écrit une passive retardée** (le troisième écrivain de
     * `delayedAbilities`, après un sort et une déclenchée), et l'unité suivante entre prête.
     */
    public function test_sun_disc_makes_the_next_unit_enter_ready(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->base->add(new CardInstance('p0:disc', self::SUN_DISC, 0, 0, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:other'));

        $offer = $this->seatOffer()->of($board, 0);
        $this->activate()->activate($board, 0, 'p0:disc', 0, $offer['activations']);

        if ($board->chain()->items() !== []) {
            $this->action()->resolve($board);
        }

        self::assertCount(1, $board->delayedAbilities(), 'rule 391.4');

        $board->player(0)->setEnergy(3);
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        $this->action()->play($board, 0, 'p0:unit', $base, 'base');

        self::assertFalse($board->findCard('p0:unit')?->isExhausted(), 'rule 391.4 : elle entre prête');
    }

    /** **Une Legend `[Legion]`** : l'`[Add]` de `Hand of Noxus` suit la même condition. */
    public function test_hand_of_noxus_is_offered_only_under_its_legion_condition(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->legendZone->add(new CardInstance('p0:legend', self::HAND_OF_NOXUS, 0, 0, ZoneId::LegendZone));

        $offer = $this->seatOffer()->of($board, 0);
        self::assertNotContains('p0:legend', $this->ids($offer['activations']), 'rule 812.1.c');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:other'));

        $offer = $this->seatOffer()->of($board, 0);
        self::assertContains('p0:legend', $this->ids($offer['activations']), 'rule 812.1.c : active');
    }

    /**
     * **363 — `Raging Soul` s'accorde `[Ganking]` sous la condition**, et `has()` le lit
     * (`KeywordsResolver` `#une-passive-de-soi`).
     */
    public function test_raging_soul_has_ganking_once_its_controller_discarded(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $soul = new CardInstance('p0:soul', self::RAGING_SOUL, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($soul);

        $grants = $this->printed()->friendlyGrants($soul);
        self::assertCount(2, $grants, '[Assault] et [Ganking]');
        foreach ($grants as $grant) {
            self::assertTrue($grant->sourceOnly, 'rule 363 : « I have »');
            self::assertInstanceOf(CardDiscardedThisTurn::class, $grant->condition);
        }

        self::assertFalse($this->keywords()->has($board, $soul, MoveKeyword::Ganking), 'rien de défaussé');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardDiscarded, 1, 'p1:card'));
        self::assertFalse($this->keywords()->has($board, $soul, MoveKeyword::Ganking), '« you » : la défausse d’en face ne compte pas');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardDiscarded, 0, 'p0:card'));
        self::assertTrue($this->keywords()->has($board, $soul, MoveKeyword::Ganking), 'rule 810');
    }

    /**
     * **L'entrante que le cadrage n'annonçait pas** : `Bilgewater Bully` (ogn-125-298, « *While I'm
     * buffed, I have [Ganking]* ») butait sur `static:grant_keyword:ganking:no_continuous_reader`,
     * c'est-à-dire sur la boucle que `Raging Soul` a fait écrire — la même passive de SOI, sous un
     * état (704) au lieu du registre.
     */
    public function test_bilgewater_bully_has_ganking_while_buffed(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $bully = new CardInstance('p0:bully', 'ogn-125-298', 0, 0, ZoneId::Base);
        $board->player(0)->base->add($bully);

        self::assertFalse($this->keywords()->has($board, $bully, MoveKeyword::Ganking), 'rule 704');
        $bully->placeBuff();
        self::assertTrue($this->keywords()->has($board, $bully, MoveKeyword::Ganking), 'rule 810');

        // 363 — une passive n'est active que sur le Board.
        $inHand = new CardInstance('p0:bully:hand', 'ogn-125-298', 0, 0, ZoneId::Hand);
        $inHand->placeBuff();
        $board->player(0)->hand->add($inHand);
        self::assertFalse($this->keywords()->has($board, $inHand, MoveKeyword::Ganking), 'rule 363');
    }

    /**
     * **⚖️ n°2 (option A) — une défausse de COÛT est une défausse** : le coût additionnel de la
     * 356.2 passe par `Discard::fromHand()`, qui crie le fait, donc `Raging Soul` le voit.
     * La défausse d'INSTRUCTION est tenue par {@see LinkedObjectReadsTest} (`Get Excited!`).
     */
    public function test_a_discard_paid_as_a_cost_is_on_the_ledger(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:brazen', self::DISCARD_AS_COST, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:spare', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(6);

        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        $this->action()->play($board, 0, 'p0:brazen', $base, 'base', 'additional');
        $this->action()->chooseDiscard($board, 0, 'choice:0:p0:spare');

        self::assertTrue($board->turnLedger()->seatDid(GameEvent::CardDiscarded, 0), 'rule 423.1.b');
        self::assertTrue((new CardDiscardedThisTurn())->isSatisfiedBy($board, 0, null));
    }

    /**
     * **Et la défausse d'INSTRUCTION aussi** — le même geste (`Discard::fromHand()`), donc le même
     * cri ; `Get Excited!` la tient de bout en bout ({@see LinkedObjectReadsTest}).
     */
    public function test_a_discard_by_instruction_is_on_the_ledger(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:spare', self::VANILLA, 0, 0, ZoneId::Hand));

        (new \App\Plugin\Riftbound\Game\Action\Discard(new \App\Plugin\Riftbound\Game\Action\ZoneTransfer()))->fromHand($board, 0, 'p0:spare');

        self::assertTrue((new CardDiscardedThisTurn())->isSatisfiedBy($board, 0, null), 'rule 423.1.b');
        self::assertFalse((new CardDiscardedThisTurn())->isSatisfiedBy($board, 1, null), '« you »');
    }

    /** @return list<string> */
    private function playable(Boardgame $board): array
    {
        return array_map(
            static fn (RiftboundPlayableCard $card): string => $card->instanceId,
            $this->seatOffer()->of($board, 0)['plays'],
        );
    }

    /**
     * @param list<RiftboundActivation> $activations
     *
     * @return list<string>
     */
    private function ids(array $activations): array
    {
        return array_values(array_unique(array_map(
            static fn (RiftboundActivation $a): string => $a->instanceId,
            $activations,
        )));
    }

    private function mainPhase(): Boardgame
    {
        $board = Boardgame::newDuel('m-legion', 'Alice', 'Bo', rngSeed: 144);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function activate(): RiftboundActivateAction
    {
        $service = static::getContainer()->get(RiftboundActivateAction::class);
        \assert($service instanceof RiftboundActivateAction);

        return $service;
    }

    private function keywords(): KeywordsResolver
    {
        $service = static::getContainer()->get(KeywordsResolver::class);
        \assert($service instanceof KeywordsResolver);

        return $service;
    }

    private function printed(): PrintedCharacteristics
    {
        $service = static::getContainer()->get(PrintedCharacteristics::class);
        \assert($service instanceof PrintedCharacteristics);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SUN_DISC) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **La reprise et ses runes** (445.2.a → 358.5, sous-tranche 5.1.5 de la task-19), éprouvée au
 * SEUIL — là où `GameSessionUnplayTest` la déroule sur une vraie partie.
 *
 * `PlayCardTest` tient ce que défait `PlayCard::withdraw()` : la carte, l'item, les choix. Ce
 * fichier-ci tient l'autre moitié, celle qui ne peut pas vivre sous `Game/` parce qu'elle demande le
 * corpus — **quelles runes reviennent** (`RiftboundPaymentAction` `#runes`).
 *
 * <a id="option-a"></a>
 * ## L'option A, et les quatre cas qui la bornent
 *
 * ⚖️ tranché (Raulnet, 2026-08-19) : reviennent les runes dont le produit est **encore dans le
 * pool**, jamais « celles tapées depuis la pose ». Rien n'est daté sur l'item, le schéma reste 1.14,
 * et la garde est la ressource. Les quatre cas ci-dessous sont exactement ce que cette règle décide,
 * et deux d'entre eux sont le prix qu'elle coûte plutôt que ce qu'elle promet.
 *
 * | Cas | Ce qui revient | Pourquoi |
 * |---|---|---|
 * | une rune épuisée, son Energy au pool | elle | le produit est là (164.2.a annulée) |
 * | deux runes épuisées, **une** Energy au pool | la première de la Base | déterministe et arbitraire, dit plutôt que subi |
 * | une rune recyclée encore flottante | elle | le Power est là (164.2.b annulée) |
 * | une rune épuisée dont l'Energy a été dépensée | rien | le geste a eu des conséquences ailleurs |
 *
 * <a id="pool-vide"></a>
 * **Le plateau est monté par le VRAI chemin** — poser la carte, taper — et jamais en écrivant un
 * pool à la main : ce que le test doit constater est que la reprise retrouve un état, et un état
 * fabriqué ne prouverait rien de la séquence qui y mène.
 */
final class RiftboundPaymentActionTest extends KernelTestCase
{
    /** `Shipyard Skulker` — une unité sans capacité, 3 Energy. */
    private const UNIT = 'ogn-175-298';

    /** Une rune de base Mind : 1 Energy en l'épuisant, 1 Power Mind en la recyclant. */
    private const MIND_RUNE = 'ogn-089-298';

    /**
     * **Le cas nominal : on pose, on tape, on se ravise — et tout revient.**
     *
     * La carte est de nouveau en main (358.5), la rune est **prête** (164.2.a annulée), et le pool
     * est vide : ce que la rune avait ajouté est repris avec elle, sans quoi la reprise créerait de
     * l'Energy que personne n'a payée.
     */
    public function test_a_withdrawal_returns_the_card_and_the_rune_that_paid_for_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(runes: 3);
        $this->pose($board);
        $this->act($board, 'add:exhaust:p0:rune:0');

        $outcome = $this->act($board, 'unplay:p0:'.self::UNIT.':0');

        self::assertSame('445.2.a', $outcome->rule);
        self::assertNotNull($board->player(0)->hand->find('p0:'.self::UNIT.':0'), 'rule 358.5');
        self::assertFalse($this->rune($board, 'p0:rune:0')->isExhausted(), 'rule 416.1 : de nouveau prête');
        self::assertSame(0, $board->player(0)->energy(), 'rule 430.1 : ce qu’elle avait ajouté repart avec elle');

        self::assertSame(['p0:rune:0'], $outcome->detail['returned']['readied']);
        self::assertSame([], $outcome->detail['returned']['takenBack']);
        self::assertSame('hand', $outcome->detail['origin'], 'rule 420.1.a');
        self::assertSame(self::UNIT, $outcome->detail['cardId']);
        self::assertSame([], $outcome->detail['undone'], 'rien n’était posé au-dessus');
    }

    /**
     * **Deux runes épuisées et une seule Energy restante : la PREMIÈRE de la Base revient.**
     *
     * C'est le prix de l'option A, et il est dit plutôt que subi (`#option-a`) : la garde est la
     * ressource, donc dès que le pool ne porte plus qu'une Energy une seule annulation est possible,
     * et le choix entre les deux runes est celui de l'ordre du plateau. Arbitraire et déterministe :
     * un joueur qui recommence obtient le même résultat.
     */
    public function test_only_as_many_runes_come_back_as_the_pool_still_holds(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(runes: 3);
        $this->pose($board);
        $this->act($board, 'add:exhaust:p0:rune:0');
        $this->act($board, 'add:exhaust:p0:rune:1');
        // Une Energy part ailleurs — n'importe quel coût de la 445.1 aurait le même effet, et c'est
        // le seul fait qui compte : ce que la rune avait produit n'est plus au pool.
        $board->player(0)->spendEnergy(1);

        $outcome = $this->act($board, 'unplay:p0:'.self::UNIT.':0');

        self::assertSame(['p0:rune:0'], $outcome->detail['returned']['readied'], 'l’ordre de la Base');
        self::assertFalse($this->rune($board, 'p0:rune:0')->isExhausted());
        self::assertTrue($this->rune($board, 'p0:rune:1')->isExhausted(), 'son Energy a servi');
        self::assertSame(0, $board->player(0)->energy());
    }

    /**
     * **Une rune RECYCLÉE revient aussi**, tant que son Power flotte encore (164.2.b annulée).
     *
     * C'est la seconde des deux capacités de la 164.2, et elle a sa propre annulation
     * (`AddAbilities` `#undo`) : la rune remonte du fond du Rune Deck sur la Base, et le Power Mind
     * repart avec elle.
     */
    public function test_a_recycled_rune_is_taken_back_when_its_power_still_floats(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(runes: 3);
        $this->pose($board);
        $this->act($board, 'add:recycle:p0:rune:0');

        self::assertSame(['mind' => 1], $board->player(0)->powerPool(), 'rule 164.2.b.1');

        $outcome = $this->act($board, 'unplay:p0:'.self::UNIT.':0');

        self::assertSame(['p0:rune:0'], $outcome->detail['returned']['takenBack']);
        self::assertNotNull($board->player(0)->base->find('p0:rune:0'), 'rule 417.1 : revenue sur la Base');
        // `['mind' => 0]` et non `[]` : le pool garde la clef qu'un Power y a laissée, ce que la
        // 166.3 rend indifférent — il n'a aucun marqueur physique, seul le compte est un fait.
        self::assertSame(['mind' => 0], $board->player(0)->powerPool(), 'et son Power repart avec elle');
    }

    /**
     * **Une rune dont le produit a été DÉPENSÉ ne revient pas**, et c'est la borne de l'option A.
     *
     * Le geste a eu des conséquences ailleurs : rendre la rune sans rendre l'Energy en fabriquerait
     * une seconde fois. `AddAbilities` refuserait (`AddedResourcesSpent`) et la garde est posée
     * **avant** plutôt qu'en attrapant ce refus — un `try` qui avale une règle est ce que ce dépôt
     * refuse partout.
     */
    public function test_a_rune_whose_energy_was_spent_stays_exhausted(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(runes: 3);
        $this->pose($board);
        $this->act($board, 'add:exhaust:p0:rune:0');
        $board->player(0)->spendEnergy(1);

        $outcome = $this->act($board, 'unplay:p0:'.self::UNIT.':0');

        self::assertSame([], $outcome->detail['returned']['readied']);
        self::assertTrue($this->rune($board, 'p0:rune:0')->isExhausted(), 'rule 430.1');
        // La CARTE revient quand même : renoncer à payer se fait toujours, seule la rune est perdue.
        self::assertNotNull($board->player(0)->hand->find('p0:'.self::UNIT.':0'), 'rule 358.5');
    }

    /**
     * 353 / 445 — la carte est posée et l'item reste **Pending**, faute d'un pool qui couvre.
     *
     * Le vrai chemin (`#pool-vide`) : c'est ce que fait un joueur qui pose avant de taper, et c'est
     * l'unique état dans lequel la reprise a un sens.
     */
    private function pose(Boardgame $board): void
    {
        $offer = $this->seatOffer()->of($board, 0);
        $play = $offer['plays'][0] ?? null;
        self::assertNotNull($play, 'la carte doit être offerte, sinon ce test mesure autre chose');

        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);
        $service->play($board, 0, $play->instanceId, $offer['base'], 'base');

        self::assertNotNull($board->chain()->oldestPending(), 'rule 354.2 : l’item attend son coût');
    }

    private function act(Boardgame $board, string $actionId): TurnTaskOutcome
    {
        $offer = $this->seatOffer()->of($board, 0);
        // L'appartenance est le seul garde du chemin réel : la traverser ici est ce qui rend le test
        // représentatif de `RiftboundApplySessionAction::payment()`.
        $this->seatOffer()->assertLegalPayment($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->payment()->perform($board, 0, $actionId, $base);
    }

    private function rune(Boardgame $board, string $instanceId): CardInstance
    {
        $rune = $board->player(0)->base->find($instanceId);
        self::assertNotNull($rune, sprintf('la rune "%s" doit être sur la Base', $instanceId));

        return $rune;
    }

    /** Un plateau en Main Phase ouverte, l'unité en main, N runes Mind prêtes, Rune Pool vide. */
    private function board(int $runes): Boardgame
    {
        $board = Boardgame::newDuel('m-unplay', 'Alice', 'Bo', rngSeed: 11);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        // 316.3 — le pool part vide, ce qui est ce qui fait de la 445 une vraie question.
        $board->openMainPhase();

        $board->player(0)->hand->add(
            new CardInstance('p0:'.self::UNIT.':0', self::UNIT, 0, 0, ZoneId::Hand),
        );
        for ($i = 0; $i < $runes; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), self::MIND_RUNE, 0, 0, ZoneId::Base),
            );
        }

        return $board;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function payment(): RiftboundPaymentAction
    {
        $service = static::getContainer()->get(RiftboundPaymentAction::class);
        \assert($service instanceof RiftboundPaymentAction);

        return $service;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est jouable. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::UNIT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

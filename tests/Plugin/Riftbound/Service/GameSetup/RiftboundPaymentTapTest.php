<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundDiscretionaryAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **La rune qu'un siège tape avant de poser sa carte** (`RiftboundDiscretionaryAction::tapBefore()`,
 * sous-tranche 5.1.1 de la task-19), éprouvée au SEUIL plutôt que dans une partie.
 *
 * `GameSessionCpuPlaysTest` déroule la séquence entière sur une vraie partie et c'est ce qui fait
 * foi ; ce fichier-ci répond aux deux questions qu'une partie ne pose pas commodément — **quel
 * verbe** de la 164.2 sort, et **dans quel ordre** — parce qu'aucune carte exécutable du corpus ne
 * coûte du Power sans coûter d'Energy d'abord.
 *
 * <a id="premonition"></a>
 * ## Pourquoi `Premonition` et pas une unité
 *
 * `Premonition` (`sfd-087-221`) coûte **2 Energy + 3 Power Mind**, ce qui est le seul coût du corpus
 * exécutable qui demande les DEUX capacités de la 164.2 : épuiser une rune donne de l'Energy
 * (164.2.a), la recycler donne 1 Power de son domaine (164.2.b), et une même rune peut faire les
 * deux à la suite (`PaymentSource` `#deux-par-rune`). Trois runes Mind suffisent donc à payer les
 * cinq ressources, et l'ordre dans lequel les taps sortent devient observable.
 *
 * Toutes les autres cartes jouables du corpus ont un coût en Energy pur : elles ne feraient jamais
 * sortir un `add:recycle:`, et cette branche du verbe resterait sans épreuve.
 */
final class RiftboundPaymentTapTest extends KernelTestCase
{
    /** 2 Energy + 3 Power Mind, « Draw 3 » — voir `#premonition`. */
    private const SPELL = 'sfd-087-221';

    /** Une rune de base Mind : 1 Energy en l'épuisant, 1 Power Mind en la recyclant. */
    private const MIND_RUNE = 'ogn-089-298';

    /**
     * **Les épuisements d'abord** (`PaymentOption` `#ordre`), et ce n'est pas une préférence.
     *
     * Recycler une rune la retire du plateau (417.1.b) : la recycler avant de l'épuiser ne serait
     * pas « un autre ordre », ce serait impossible. Le premier tap d'un coût mixte est donc toujours
     * un `add:exhaust:`, et `tapBefore()` le rend tel quel plutôt que de retrier ce que le solveur a
     * déjà ordonné.
     */
    public function test_the_first_tap_of_a_mixed_cost_exhausts_before_it_recycles(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $tap = $this->tapFor($board);

        self::assertNotNull($tap, 'rule 445.2.c : le pool est vide, il faut bien taper quelque chose');
        self::assertStringStartsWith('add:exhaust:', $tap, 'rule 164.2.a avant 164.2.b');
    }

    /**
     * **Le verbe suit ce qui RESTE à payer**, et c'est ce qui rend la reprise à chaque pas honnête.
     *
     * Deux Energy déjà en pool : `PaymentSolver` les déduit avant d'énumérer (`#pool-dabord`), donc
     * il ne reste que les 3 Power Mind, que seule la 164.2.b produit. Le tap sort en `add:recycle:`
     * sans qu'aucun état n'ait été mémorisé entre les deux appels — c'est exactement ce que fait le
     * pas suivant d'une vraie partie, une fois les deux épuisements faits.
     */
    public function test_the_tap_becomes_a_recycle_once_the_energy_is_in_the_pool(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->setEnergy(2);

        $tap = $this->tapFor($board);

        self::assertNotNull($tap);
        self::assertStringStartsWith('add:recycle:', $tap, 'rule 164.2.b : le Power d’une rune recyclée');
    }

    /**
     * **Rien à taper quand le pool couvre tout**, et le pas suivant est la carte elle-même.
     *
     * `null` est la réponse et pas un manque : c'est ce qui distingue « prépare une rune » de
     * « pose ta carte », et le seul cas où le play est un pas unique (337.2).
     */
    public function test_nothing_is_tapped_when_the_pool_covers_the_whole_cost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->setEnergy(2);
        $board->player(0)->addPower('mind', 3);

        self::assertNull($this->tapFor($board), 'rule 445.1 : tout est déjà dans le Rune Pool');
    }

    /**
     * **Ce qui n'est pas un `play:` ne paie rien**, et la méthode le dit en rendant `null`.
     *
     * La 305 (finir la phase) et la 144 (le Standard Move) n'ont aucun Total Cost — la 144.2 ne
     * coûte que l'épuisement de l'unité, jamais une ressource — donc les faire passer par un tap
     * dépenserait une rune pour rien.
     */
    public function test_a_pass_or_a_move_never_taps_anything(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $offer = $this->seatOffer()->of($board, 0);

        self::assertNull($this->action()->tapBefore($offer, RiftboundTurnEngine::PASS, new MostRunesReadyPolicy()));
        self::assertNull($this->action()->tapBefore($offer, 'move:p0:whatever:0:base', new MostRunesReadyPolicy()));
    }

    private function tapFor(Boardgame $board): ?string
    {
        $offer = $this->seatOffer()->of($board, 0);
        $play = $offer['plays'][0] ?? null;

        self::assertNotNull($play, 'le sort doit être offert, sinon ce test mesure autre chose');

        return $this->action()->tapBefore(
            $offer,
            sprintf('play:%s', $play->instanceId),
            new MostRunesReadyPolicy(),
        );
    }

    /** Un plateau en Main Phase ouverte, le sort en main et trois runes Mind prêtes. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-payment-tap', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        // 316.3 vide les Rune Pools : les cas qui en remplissent un le font APRÈS cet appel.
        $board->openMainPhase();

        $board->player(0)->hand->add(
            new CardInstance(sprintf('p0:%s:0', self::SPELL), self::SPELL, 0, 0, ZoneId::Hand),
        );

        for ($i = 0; $i < 3; $i++) {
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

    private function action(): RiftboundDiscretionaryAction
    {
        $service = static::getContainer()->get(RiftboundDiscretionaryAction::class);
        \assert($service instanceof RiftboundDiscretionaryAction);

        return $service;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est jouable. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SPELL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Le GRAIN des deux cris de la task-87 — 417 par ACTE, 414 par CARTE.**
 *
 * Les deux mécaniques sont voisines et leur grain est **opposé**, ce qui est exactement le genre de
 * chose qu'un test doit tenir plutôt qu'un docblock :
 *
 * | Ce qui crie | Règle | Grain | Ce qui le décide |
 * |---|---|---|---|
 * | `recycle` | 417.1 | un cri par **acte**, les cartes en participants | « *one or more cards* », et la 417.5 les traite comme simultanées |
 * | `draw` | 414.1 | un cri par **carte** | « *a single card* », et `Frigid Jewel` compte « *your second card each turn* » |
 *
 * Les deux se lisent sur le **registre du tour** (383.1, schéma 1.35), qui est ce qu'un `ordinal`
 * interroge : c'est là que le grain se voit, et pas dans la file transitoire.
 */
final class RecycleAndDrawShoutTest extends TestCase
{
    /**
     * **417.1 — trois cartes recyclées font UN fait, et pas trois** (⚖️ n°2 de la task-87).
     *
     * Un cri par carte ferait partir « *When you recycle one or more cards* » (`Karma, Channeler`)
     * trois fois, c'est-à-dire plus que la carte.
     */
    public function test_recycling_three_cards_shouts_once_with_three_participants(): void
    {
        $game = $this->board();
        $cards = [
            $this->card('p0:a'),
            $this->card('p0:b'),
            $this->card('p0:c'),
        ];

        (new Recycle(new ZoneTransfer()))->toMainDeck($game, $game->player(0), $cards, 'test');

        $shouted = $this->shouts($game, GameEvent::Recycle);

        self::assertCount(1, $shouted, 'rule 416.1 : UNE action qui déplace X cartes');
        self::assertNull($shouted[0]->sourceInstanceId, 'la forme du Burn : aucune source');
        self::assertSame(0, $shouted[0]->seatIndex, 'rule 416.1.c : le propriétaire');
        // 417.5 les remet dans un ORDRE ALÉATOIRE, donc le cri porte l'ensemble et pas une suite.
        self::assertEqualsCanonicalizing(
            ['p0:a', 'p0:b', 'p0:c'],
            $shouted[0]->participantInstanceIds,
        );
    }

    /** **417.1 — recycler RIEN ne crie rien** : il n'y a pas eu d'acte. */
    public function test_recycling_nothing_shouts_nothing(): void
    {
        $game = $this->board();

        (new Recycle(new ZoneTransfer()))->toMainDeck($game, $game->player(0), [], 'test');

        self::assertSame([], $this->shouts($game, GameEvent::Recycle));
    }

    /**
     * **414.1 — trois cartes piochées font TROIS faits** (⚖️ n°3 de la task-87).
     *
     * C'est ce qui rend « *your second card each turn* » (`Frigid Jewel`, unl-074-219) comptable :
     * le registre du tour compte des FAITS, donc un cri par acte ne saurait pas dire laquelle est
     * la seconde. Chaque cri porte **sa** carte, dans l'ordre du tirage.
     */
    public function test_drawing_three_cards_shouts_three_times_in_order(): void
    {
        $game = $this->board();
        foreach (['p0:1', 'p0:2', 'p0:3'] as $id) {
            $game->player(0)->mainDeck->add($this->card($id, ZoneId::MainDeck));
        }

        (new Draw())->fromMainDeck($game, $game->player(0), 3);

        $shouted = $this->shouts($game, GameEvent::Draw);

        self::assertCount(3, $shouted, 'rule 413.1 : « a single card »');
        self::assertSame(
            [['p0:3'], ['p0:2'], ['p0:1']],
            array_map(static fn (EmittedEvent $f): array => $f->participantInstanceIds, $shouted),
            '108.2.a : le dessus est la DERNIÈRE carte posée',
        );
        self::assertNull($shouted[0]->sourceInstanceId);
    }

    /** **414.1 — un deck vide ne crie rien** : la carte n'a pas été prise. */
    public function test_drawing_from_an_empty_deck_shouts_nothing(): void
    {
        $game = $this->board();

        (new Draw())->fromMainDeck($game, $game->player(0), 2);

        self::assertSame([], $this->shouts($game, GameEvent::Draw));
    }

    /**
     * **Le Mulligan crie les DEUX, pendant le Setup** (117.2 puis 117.3).
     *
     * Aucun détecteur ne tourne à ce moment-là, et ce n'est pas une raison de se taire : un fait
     * sans écoutante reste un fait, et le taire ferait de la 117.3 un recyclage d'une autre nature
     * que les trois autres. L'ORDRE est celui du règlement — on repioche, **puis** on recycle.
     */
    public function test_a_mulligan_shouts_the_redraw_then_the_recycle(): void
    {
        $game = $this->board();
        foreach (['p0:h0', 'p0:h1'] as $id) {
            $game->player(0)->hand->add($this->card($id, ZoneId::Hand));
        }
        $game->player(0)->mainDeck->add($this->card('p0:top', ZoneId::MainDeck));

        $mulligan = new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer()));
        $mulligan->apply($game, 0, new MulliganDecision('test', [0]));

        self::assertSame(
            [GameEvent::Draw, GameEvent::Recycle],
            array_map(
                static fn (EmittedEvent $f): GameEvent => $f->event,
                array_values(array_filter(
                    $game->turnLedger()->entries(),
                    static fn (EmittedEvent $f): bool => in_array(
                        $f->event,
                        [GameEvent::Draw, GameEvent::Recycle],
                        true,
                    ),
                )),
            ),
            'rule 117.2 puis 117.3',
        );
    }

    /**
     * **432.2.b — le Burn Out recycle le Trash ENTIER en un seul acte**, donc un seul cri quel que
     * soit le nombre de cartes. C'est le troisième des trois sites que `toMainDeck()` sert.
     */
    public function test_a_burn_out_shouts_one_recycle_for_the_whole_trash(): void
    {
        $game = $this->board();
        foreach (['p0:t0', 'p0:t1', 'p0:t2'] as $id) {
            $game->player(0)->trash->add($this->card($id, ZoneId::Trash));
        }

        (new BurnOut(new Recycle(new ZoneTransfer())))->forPlayer($game, 0);

        $shouted = $this->shouts($game, GameEvent::Recycle);

        self::assertCount(1, $shouted, 'rule 431.2.b : un acte pour tout le Trash');
        self::assertCount(3, $shouted[0]->participantInstanceIds);
    }

    /** @return list<EmittedEvent> */
    private function shouts(Boardgame $game, GameEvent $event): array
    {
        return array_values(array_filter(
            $game->turnLedger()->entries(),
            static fn (EmittedEvent $fact): bool => $fact->event === $event,
        ));
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-shout', 'Alice', 'Bo', rngSeed: 416);
    }

    private function card(string $instanceId, ZoneId $zone = ZoneId::Trash): CardInstance
    {
        return new CardInstance($instanceId, 'ogn-175-298', 0, 0, $zone);
    }
}

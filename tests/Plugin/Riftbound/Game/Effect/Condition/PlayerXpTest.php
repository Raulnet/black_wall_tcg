<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\PlayerXpAtLeast;
use App\Plugin\Riftbound\Game\Effect\Condition\PlayerXpBelow;
use PHPUnit\Framework\TestCase;

/**
 * **824.1.c / 824.1.d — les deux bords d'un niveau**, et la conjonction qui en fait une bande.
 *
 * Ce sont les premiers prédicats de ce moteur qui lisent une ressource du **joueur** (729) et non
 * un objet du plateau (731). Ce qui vaut d'être tenu est donc exactement ça : le siège interrogé
 * est celui qu'on leur passe, et le sujet d'une liaison ne les concerne pas.
 */
final class PlayerXpTest extends TestCase
{
    public function test_the_threshold_is_reached_at_the_value_and_not_after(): void
    {
        $game = $this->board();
        $game->player(0)->addXp(3);

        self::assertTrue((new PlayerXpAtLeast(3))->isSatisfiedBy($game, 0, null));
        self::assertFalse((new PlayerXpAtLeast(4))->isSatisfiedBy($game, 0, null));
    }

    /** 824.1.d — « *as soon as the controlling player has less than [N] XP* ». */
    public function test_the_upper_bound_excludes_its_own_value(): void
    {
        $game = $this->board();
        $game->player(0)->addXp(6);

        self::assertFalse((new PlayerXpBelow(6))->isSatisfiedBy($game, 0, null));
        self::assertTrue((new PlayerXpBelow(7))->isSatisfiedBy($game, 0, null));
    }

    /**
     * **824.1.b.1 — « *while **you** have* »** : le siège reçu est le contrôleur, et l'XP d'en face
     * n'est pas la question. C'est la seule façon dont ces prédicats puissent se tromper.
     */
    public function test_the_other_seat_xp_is_not_the_question(): void
    {
        $game = $this->board();
        $game->player(1)->addXp(11);

        self::assertFalse((new PlayerXpAtLeast(3))->isSatisfiedBy($game, 0, null));
        self::assertTrue((new PlayerXpAtLeast(3))->isSatisfiedBy($game, 1, null));
    }

    /** `BoardPredicate` `#le-sujet` — une condition qui ne parle d'aucun objet n'en réclame pas. */
    public function test_they_ignore_the_subject_they_have_no_use_for(): void
    {
        $game = $this->board();
        $game->player(0)->addXp(3);

        self::assertTrue((new PlayerXpAtLeast(3))->isSatisfiedBy($game, 0, 'p0:whatever'));
    }

    /**
     * La bande de `Concentrate` — « *xp >= 3 et xp < 6* ». Les trois valeurs qui comptent sont
     * juste avant, dedans, et juste après.
     */
    public function test_a_band_is_true_only_inside_itself(): void
    {
        $band = new AllOf([new PlayerXpAtLeast(3), new PlayerXpBelow(6)]);
        $game = $this->board();

        $game->player(0)->addXp(2);
        self::assertFalse($band->isSatisfiedBy($game, 0, null));

        $game->player(0)->addXp(1);
        self::assertTrue($band->isSatisfiedBy($game, 0, null));

        $game->player(0)->addXp(3);
        self::assertFalse($band->isSatisfiedBy($game, 0, null));
    }

    /**
     * `AllOf` `#la-regle-est-celle-du-premier` — la conjonction cite la règle de son premier membre
     * et porte **tous** les libellés, parce que c'est le libellé que la couverture lit.
     */
    public function test_they_name_themselves_by_the_rule_that_defines_each_bound(): void
    {
        self::assertSame('xp>=3', (new PlayerXpAtLeast(3))->label());
        self::assertSame('824.1.c', (new PlayerXpAtLeast(3))->rule());
        self::assertSame('xp<6', (new PlayerXpBelow(6))->label());
        self::assertSame('824.1.d', (new PlayerXpBelow(6))->rule());

        $band = new AllOf([new PlayerXpAtLeast(3), new PlayerXpBelow(6)]);

        self::assertSame('xp>=3&xp<6', $band->label());
        self::assertSame('824.1.c', $band->rule());
    }

    /** Une conjonction vide serait `true` pour toujours, c'est-à-dire une condition qui n'en est pas une. */
    public function test_an_empty_conjunction_is_refused(): void
    {
        $this->expectException(\LogicException::class);

        new AllOf([]);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-xp', 'Alice', 'Bo', rngSeed: 9, firstPlayerIndex: 0);
    }
}

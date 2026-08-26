<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\ChampionZoneIsEmpty;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **108.3 — « *your Champion Zone is empty* »**, le second prédicat de plateau de ce moteur.
 *
 * Il est court parce que la question l'est : une zone contient une carte, ou non. Ce qui vaut d'être
 * tenu est ce qu'il ne regarde PAS — l'autre siège, et le sujet d'une liaison.
 */
final class ChampionZoneIsEmptyTest extends TestCase
{
    public function test_an_empty_champion_zone_satisfies_it(): void
    {
        self::assertTrue((new ChampionZoneIsEmpty())->isSatisfiedBy($this->board(), 0, null));
    }

    public function test_a_champion_in_the_zone_breaks_it(): void
    {
        $game = $this->board();
        $game->player(0)->championZone->add($this->champion('p0:champ'));

        self::assertFalse((new ChampionZoneIsEmpty())->isSatisfiedBy($game, 0, null));
    }

    /**
     * **108.3.d — « *your* »** : la zone du contrôleur de l'item, jamais celle d'en face.
     *
     * C'est la seule façon dont ce prédicat puisse se tromper, et le compilateur refuse déjà la
     * forme qui la produirait (`owner.role` autre que `controller`).
     */
    public function test_the_other_seat_champion_zone_is_not_the_question(): void
    {
        $game = $this->board();
        $game->player(1)->championZone->add($this->champion('p1:champ'));

        self::assertTrue((new ChampionZoneIsEmpty())->isSatisfiedBy($game, 0, null));
    }

    /**
     * `BoardPredicate` `#le-sujet` vaut dans les deux sens : une condition qui ne parle d'aucun
     * objet visé n'en réclame pas un, et un sujet qu'on lui passerait quand même ne change rien.
     */
    public function test_it_ignores_the_subject_it_has_no_use_for(): void
    {
        $game = $this->board();

        self::assertTrue((new ChampionZoneIsEmpty())->isSatisfiedBy($game, 0, 'p0:whatever'));
    }

    public function test_it_names_itself_by_the_rule_that_defines_the_zone(): void
    {
        self::assertSame('champion_zone_empty', (new ChampionZoneIsEmpty())->label());
        self::assertSame('108.3', (new ChampionZoneIsEmpty())->rule());
    }

    private function champion(string $instanceId): CardInstance
    {
        return new CardInstance($instanceId, 'a-champion', 0, 0, ZoneId::ChampionZone);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-zone', 'Alice', 'Bo', rngSeed: 9, firstPlayerIndex: 0);
    }
}

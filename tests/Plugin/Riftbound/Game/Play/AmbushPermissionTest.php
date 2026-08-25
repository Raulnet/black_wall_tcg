<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **822.1.b — « *un battlefield où VOUS CONTRÔLEZ des unités* »**, et tout ce que cette phrase ne
 * dit pas.
 *
 * Le lecteur est petit et ses erreurs possibles sont toutes des confusions de mots : contrôler un
 * Battlefield contre y avoir des unités, ses unités contre celles d'en face, un Battlefield contre
 * la Base. Chacune a son test.
 */
final class AmbushPermissionTest extends TestCase
{
    /** **822.1.b** — une unité à soi suffit, et le Battlefield n'a pas à être contrôlé. */
    public function test_a_battlefield_where_the_seat_has_a_unit_is_granted(): void
    {
        $game = $this->board();
        $this->unitAt($game, 0, seat: 0);

        self::assertTrue($this->permission()->grants($game, 0, PlayLocation::battlefield(0)));
        self::assertSame(
            [PlayLocation::battlefield(0)->id()],
            array_map(
                static fn (PlayLocation $l): string => $l->id(),
                $this->permission()->locationsFor($game, 0),
            ),
        );
    }

    /**
     * **« où VOUS contrôlez » — les unités d'en face ne comptent pas.**
     *
     * C'est la confusion la plus facile à écrire (`occupyingSeats()` répond « qui est là », pas
     * « qui est à moi »), et elle aurait donné une Location d'Ambush sur un Battlefield tenu par
     * l'adversaire seul — exactement ce que la règle refuse.
     */
    public function test_enemy_units_do_not_grant_the_location(): void
    {
        $game = $this->board();
        $this->unitAt($game, 0, seat: 1);

        self::assertFalse($this->permission()->grants($game, 0, PlayLocation::battlefield(0)));
        self::assertSame([], $this->permission()->locationsFor($game, 0));
    }

    /**
     * **« *contrôler des unités* » n'est PAS « *contrôler le Battlefield* » (355.2.a)**, et les deux
     * ensembles ne s'incluent pas.
     *
     * Un Battlefield conquis mais vidé se contrôle encore (190.4 le retire au Cleanup suivant) et
     * n'ouvre aucune Location d'Ambush ; c'est ce que ce test pose, et le contraire — une unité sur
     * un Battlefield qu'on ne contrôle pas — est le cas du test précédent lu à l'envers.
     */
    public function test_controlling_the_battlefield_alone_grants_nothing(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(0);

        self::assertFalse($this->permission()->grants($game, 0, PlayLocation::battlefield(0)));
    }

    /**
     * **La Base n'est jamais une Location d'Ambush** — la 822.1.b dit « *a battlefield* », et la
     * 355.2.a offre déjà la Base sans condition.
     *
     * Répondre `true` ici donnerait un `[Reaction]` à une unité posée chez soi, c'est-à-dire une
     * permission de timing que la règle conditionne à un lieu.
     */
    public function test_the_base_is_never_an_ambush_location(): void
    {
        $game = $this->board();
        $this->unitAt($game, 0, seat: 0);

        self::assertFalse($this->permission()->grants($game, 0, PlayLocation::base()));
    }

    /** Un index qui ne nomme aucun Battlefield ne grante rien — même stance que partout. */
    public function test_an_unknown_battlefield_grants_nothing(): void
    {
        self::assertFalse($this->permission()->grants($this->board(), 0, PlayLocation::battlefield(9)));
    }

    private function permission(): AmbushPermission
    {
        return new AmbushPermission();
    }

    private function unitAt(Boardgame $game, int $battlefield, int $seat): void
    {
        $game->battlefieldAt($battlefield)->units->add(
            new CardInstance(sprintf('p%d:unit', $seat), 'a-unit', $seat, $seat, ZoneId::Battlefield),
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-ambush', 'Alice', 'Bo', rngSeed: 5);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);

        return $game;
    }
}

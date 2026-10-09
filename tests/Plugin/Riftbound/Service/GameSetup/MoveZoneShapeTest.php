<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\MoveZoneShape;
use PHPUnit\Framework\TestCase;

/**
 * **449 — les deux zones d'un déplacement, et ce que chacune décide** (task-73 T2).
 *
 * Le contrat de l'objet que `assertZoneShape()` rend : trois booléens qui n'atterrissent pas au
 * même endroit — la destination sur le PAS (451.1), l'origine sur la CIBLE (355.10.b, 359.3.f.1).
 * Les confondre ferait s'arrêter une résolution pour une restriction, ou offrir une unité qui n'est
 * pas où la carte l'exige.
 */
final class MoveZoneShapeTest extends TestCase
{
    /** **Un nœud sans zone ne décide de rien**, ce qui est le cas de tout le corpus hors des `move`. */
    public function test_a_node_with_no_zone_clause_restricts_nothing(): void
    {
        $shape = new MoveZoneShape();

        self::assertFalse($shape->choosesLocation);
        self::assertFalse($shape->restrictsOrigin(), '449 : ni origine, ni destination');
    }

    /**
     * **Les deux axes sont ORTHOGONAUX** : « *Move a unit from a battlefield* » restreint l'origine
     * **et** laisse la destination à choisir, et c'est une seule carte qui les porte tous deux.
     */
    public function test_the_two_axes_are_independent(): void
    {
        $chosen = new MoveZoneShape(choosesLocation: true);
        self::assertFalse($chosen->restrictsOrigin(), '451.1 seule');

        $restricted = new MoveZoneShape(fromBattlefield: true);
        self::assertFalse($restricted->choosesLocation, '355.10.b seule');

        $both = new MoveZoneShape(true, true);
        self::assertTrue($both->choosesLocation);
        self::assertTrue($both->restrictsOrigin());
    }

    /**
     * **Les deux restrictions d'origine se CUMULENT** plutôt que de s'exclure — deux restrictions
     * lues sur une même cible s'additionnent (355.10.b et 359.3.f.1 ne parlent pas de la même
     * chose). Aucun nœud du corpus n'en porte deux, et le cas est exprimable parce que
     * l'additionner est la lecture juste, pas parce qu'il a un occupant.
     */
    public function test_both_origin_restrictions_are_expressible_together(): void
    {
        self::assertTrue((new MoveZoneShape(fromSourceLocation: true))->restrictsOrigin(), '359.3.f.1');
        self::assertTrue((new MoveZoneShape(false, true, true))->restrictsOrigin());
    }
}

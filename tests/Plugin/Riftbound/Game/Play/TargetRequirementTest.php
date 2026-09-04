<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetTag;
use PHPUnit\Framework\TestCase;

/**
 * **150.2 / 821.1.c — le cinquième champ d'une contrainte de cible, et ce que son absence dit.**
 *
 * Le tag est le seul des cinq à porter un vocabulaire FERMÉ à une valeur, et c'est ce qui le
 * distingue du refus `choose:filter:tags` de la task-58 : ce n'est pas « le moteur sait lire les
 * tags » mais « le règlement nomme celui-ci, et lui seul » ({@see TargetTag}
 * `#pourquoi-une-seule-valeur`).
 */
final class TargetRequirementTest extends TestCase
{
    /**
     * **Une clause sans tag n'écarte personne**, la stance de `controller` et des deux booléens de
     * Location : `null` veut dire « la clause ne dit rien du tag », jamais « aucun tag ».
     */
    public function test_a_requirement_without_a_tag_admits_every_card(): void
    {
        $requirement = new TargetRequirement(['unit'], TargetController::Friendly);

        self::assertTrue($requirement->admitsTags([]), '355.9 : rien n’est demandé, rien n’est refusé');
        self::assertTrue($requirement->admitsTags(['noxus']));
    }

    /**
     * **821.1.c — « *a Card you control with the Equipment tag* »**, et la comparaison porte sur
     * l'`originId` du corpus (`equipment`), jamais sur l'étiquette imprimée.
     */
    public function test_the_equipment_tag_admits_only_a_card_that_carries_it(): void
    {
        $requirement = new TargetRequirement(['gear'], TargetController::Friendly, tag: TargetTag::Equipment);

        self::assertTrue($requirement->admitsTags(['equipment']));
        self::assertTrue($requirement->admitsTags(['noxus', 'equipment']), 'un tag parmi d’autres');
        self::assertFalse($requirement->admitsTags(['noxus']), '821.1.c : ce n’est pas un Equipment');
        self::assertFalse($requirement->admitsTags([]), 'une carte sans tag connu n’est pas admise');
    }

    /**
     * **Le tag voyage dans `describe()`**, parce que c'est le seul endroit qui dise ce qu'une
     * contrainte demande — et une clef absente y aurait fait lire « aucun tag n'est demandé » sur
     * une contrainte qui en demande un.
     */
    public function test_the_description_names_the_tag_or_says_none(): void
    {
        self::assertNull((new TargetRequirement(['unit']))->describe()['tag']);
        self::assertSame(
            'equipment',
            (new TargetRequirement(['gear'], tag: TargetTag::Equipment))->describe()['tag'],
        );
    }

    /**
     * **821.1.c cite la règle qui fait de ce tag un critère** : un vocabulaire fermé de ce dépôt
     * nomme toujours la règle qui l'ouvre, sans quoi une seconde valeur entrerait sans fondement.
     *
     * **Le « un mot, et un seul » n'est PAS asserté ici** : PHPStan connaît les cas d'un enum
     * statiquement, donc l'assertion serait toujours vraie et il le refuse (`alreadyNarrowedType`).
     * C'est le TYPE qui tient la fermeture, et l'écrire deux fois n'ajouterait rien.
     */
    public function test_the_only_tag_of_the_vocabulary_cites_its_rule(): void
    {
        self::assertSame('821.1.c', TargetTag::Equipment->rule());
    }
}

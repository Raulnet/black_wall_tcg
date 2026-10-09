<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **420.3 — la SOMME CLOSE des vingt-deux cartes qui portent un nœud `play`**, entrantes et
 * refusées.
 *
 * Ce fichier est **daté** au sens de `RiftboundPlayableCardsTest` : il publie une mesure du
 * 2026-09-07 (task-88, complétée par la task-94) et rougira le jour où un Set ou un correctif de
 * grammaire la déplace. C'est son rôle — la conclusion de la tranche repose entièrement dessus, et
 * le ⚖️ n°1 de la 88 (les permanents seuls) se relit dans la colonne des refus.
 *
 * **Et la task-126 en fait entrer une ONZIÈME** : `Immortal Phoenix` (ogn-037-298), la carte que la
 * 383.2.c.1 cite en exemple, dont le dernier obstacle était le coût COMPOSITE de son « you may »
 * (`[1][Fury]`, deux composantes) et non son nœud `play`. Elle a changé de camp **quatre fois** sans
 * jamais devenir jouable avant ce jour — sujet de déclenchement, qualificatif d'événement, charge
 * utile, coût composé —, et c'est la démonstration que le grain d'un refus est l'ACTION.
 *
 * **La task-94 y ajoute QUATRE entrantes et déplace TROIS refus** : « *Banish X, then play it* »
 * (428 + 420.3) donne au `play` une quatrième origine, et deux refus changent de NOM sans changer
 * de chantier — `play:pool_selection` devient `play:binding:unrecorded` (la liaison n'est pas
 * connue sous un `optional`, donc le pas lié n'est pas lisible) et `play.source` devient
 * `play:source:controller_of_binding` (le champ est désormais LU, et c'est le rôle qui refuse).
 */
final class PlayEffectShapeTest extends KernelTestCase
{
    /**
     * **Les ONZE cartes qui entrent** — six par la task-88, quatre par la task-94, une par la
     * task-126.
     *
     * Deux sorts (leur texte EST le `play`) et quatre unités, dont le `play` vit dans une capacité
     * déclenchée ou une porte de coût. Toutes jouent un **permanent** — c'est le ⚖️ n°1 lu depuis
     * la colonne qui entre.
     *
     * @return iterable<string, array{string}>
     */
    public static function playsAPermanent(): iterable
    {
        // 356.7 / 357.2 (task-126) — « *When you kill a unit with a spell, you may pay [1][Fury] to
        // play me from your trash* ». Le `play` était lisible depuis la task-88 et l'ORIGINE depuis
        // la task-65 ; ce qui manquait était la somme de deux composantes de coût.
        yield 'Immortal Phoenix' => ['ogn-037-298'];

        // 356.1.b.2 — « *ignoring its Energy cost. (You must still pay its Power cost.)* »
        yield 'The Harrowing' => ['ogn-198-298'];
        yield 'Soulgorger' => ['ogn-196-298'];
        // 355.9 — un plafond de coût IMPRIMÉ sur la carte désignée (`TargetCostBound`).
        yield 'Spectral Matron' => ['ogn-226-298'];
        yield 'Glasc Mixologist' => ['sfd-165-221'];
        // 420.1.a — « *play me* » : la zone se lit sur l'instance, pas dans l'artefact.
        yield 'Flame Chompers' => ['ogn-006-298'];
        // 356.4.a — « *reducing its cost by [3]* », et une destination bornée (355.2.a).
        yield 'Here to Help' => ['sfd-111-221'];

        // 428 + 420.3 (task-94) — « *Banish X, then play it, ignoring its cost* » : la QUATRIÈME
        // origine, ouverte par le pas lié. Les quatre destinations que le corpus écrit y sont, une
        // par carte, et c'est ce qui rend `LimitedPlayDestination` mesuré plutôt que prévu.
        yield 'Portal Rescue' => ['ogn-102-298'];       // `toZone: base` — dérivée
        yield 'Temporal Breach' => ['ven-066-166'];     // `location_of_binding` — dérivée
        yield 'Thrill of the Hunt' => ['unl-184-219'];  // « *any battlefield* » — une question
        yield 'Arcane Shift' => ['sfd-200-221'];        // `toZone: null` — la 355.2 entière

        // 359.3.f.1 / 811.5 (task-149) — « *play a card with [Hidden] from your hand HERE, ignoring
        // its cost* » : la case de la SOURCE, hors d'un lot (`PlayEffectShape` `#ici-hors-dun-lot`),
        // et une population de main filtrée par un mot-clef IMPRIMÉ.
        yield 'Ava Achiever' => ['ogn-107-298'];
    }

    #[DataProvider('playsAPermanent')]
    public function test_the_eleven_cards_that_play_a_permanent_compile(string $cardId): void
    {
        $compilation = $this->compiler()->compile($cardId);

        self::assertTrue(
            $compilation->isExecutable,
            sprintf('%s : %s', $cardId, (string) $compilation->detail),
        );
    }

    /**
     * **Les DEUX sorts qui s'ordonnent de se jouer pendant qu'ils résolvent** — sortis des refus par la
     * task-203 (lecture A, ADR 0129). Le refus de `Dancing Grenade` (`play:source:controller_of_binding`, le
     * dernier nœud `play` refusé du corpus) et celui de `Death from Below` (le look-back de sa Might) sont
     * levés : la carte est sur la Chain quand l'instruction s'exécute (359.3.d), rien n'est éligible (420.3.c),
     * et le `play` est compilé en instruction INERTE (`ReplayOnTheChainShape` `#la-zone-exigee`).
     *
     * @return iterable<string, array{string, string}>
     */
    public static function spellsThatPlayThemselves(): iterable
    {
        yield 'Dancing Grenade' => ['unl-020-219', 'play:self:by:controller_of_binding'];
        yield 'Death from Below' => ['unl-186-219', 'play:self:from:trash'];
    }

    #[DataProvider('spellsThatPlayThemselves')]
    public function test_a_spell_that_plays_itself_compiles_its_play_as_inert(string $cardId, string $inert): void
    {
        $compilation = $this->compiler()->compile($cardId);

        self::assertTrue($compilation->isExecutable, sprintf('%s : %s', $cardId, (string) $compilation->detail));
        self::assertSame([$inert], $compilation->effect?->inertInstructions(), $cardId);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        self::assertInstanceOf(RiftboundEffectCompiler::class, $compiler);

        return $compiler;
    }
}

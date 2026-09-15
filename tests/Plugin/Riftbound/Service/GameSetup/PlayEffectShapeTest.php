<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **419.3 — la SOMME CLOSE des vingt-deux cartes qui portent un nœud `play`**, entrantes et
 * refusées.
 *
 * Ce fichier est **daté** au sens de `RiftboundPlayableCardsTest` : il publie une mesure du
 * 2026-09-07 (task-88, complétée par la task-94) et rougira le jour où un Set ou un correctif de
 * grammaire la déplace. C'est son rôle — la conclusion de la tranche repose entièrement dessus, et
 * le ⚖️ n°1 de la 88 (les permanents seuls) se relit dans la colonne des refus.
 *
 * **La task-94 y ajoute QUATRE entrantes et déplace TROIS refus** : « *Banish X, then play it* »
 * (427 + 419.3) donne au `play` une quatrième origine, et deux refus changent de NOM sans changer
 * de chantier — `play:pool_selection` devient `play:binding:unrecorded` (la liaison n'est pas
 * connue sous un `optional`, donc le pas lié n'est pas lisible) et `play.source` devient
 * `play:source:controller_of_binding` (le champ est désormais LU, et c'est le rôle qui refuse).
 */
final class PlayEffectShapeTest extends KernelTestCase
{
    /**
     * **Les DOUZE cartes que le compilateur refuse sur un nœud `play`, et le chantier de chacune.**
     *
     * Le détail est celui que `riftbound:effects:coverage` compte, enveloppe comprise : un « *you
     * may* » **préfixe** le refus intérieur au lieu de le remplacer
     * ({@see RiftboundEffectCompiler} `#le-detail-de-linterieur`).
     *
     * @return iterable<string, array{string, string}>
     */
    public static function refusedOnThePlayNode(): iterable
    {
        // 359.3 — un sort *lingers* et rendrait la parole au milieu d'un pas : le ⚖️ n°1 le laisse
        // dehors, et ce qui le débloquerait est la pile de continuations de la task-04.
        yield 'Fizz, Trickster' => ['sfd-140-221', 'optional:play:spell'];
        yield 'Kai\'Sa, Evolutionary' => ['ogn-112-298', 'optional:play:spell'];
        yield 'Kai\'Sa, Evolutionary (alt)' => ['ogn-112a-298', 'optional:play:spell'];

        // 424 — la carte se choisit parmi un lot qu'une révélation vient de montrer : aucun
        // énumérateur, le régime de `#predire-au-navigateur`.
        yield 'Rek\'Sai, Swarm Queen' => ['sfd-170-221', 'optional:play:pool_selection'];
        yield 'Rek\'Sai, Swarm Queen (alt)' => ['sfd-170a-221', 'optional:play:pool_selection'];
        yield 'Void Burrower (sfd-187)' => ['sfd-187-221', 'optional:play:pool_selection'];
        yield 'Void Rush' => ['sfd-188-221', 'optional:play:pool_selection'];
        // 427.4.a (task-94) — leur `banish` est lui-même un `pool_selection`, et il est niché sous
        // un `optional` : la table des liaisons n'y porte aucun rang, donc le pas lié n'est pas
        // lisible et le refus le DIT au lieu de supposer une zone d'origine.
        yield 'Reinforce' => ['ogn-062-298', 'play:binding:unrecorded'];
        yield 'Void Burrower (sfd-243)' => ['sfd-243-221', 'play:binding:unrecorded'];

        // 355.2.a — « *play it HERE* » dérive sa case d'une source, ce que la règle d'entrée ne
        // décrit pas. Le refus tombe une question AVANT `[Hidden]`, qui n'est plus un motif
        // d'exclusion depuis l'ADR 0006.
        yield 'Ava Achiever' => ['ogn-107-298', 'play:to:battlefield:self'];

        // 419.1.a — la grammaire n'a enregistré aucune zone et la clause décrit un FILTRE : rien
        // ne dit où chercher, donc rien ne peut ouvrir la zone.
        yield 'Rell, Magnetic' => ['sfd-024-221', 'optional:play:from:unrecorded'];

        // 411.1 — « *its controller may play this spell again* » : le champ `source` est LU depuis
        // la task-94, et c'est le RÔLE qui refuse — `controller_of_binding` désigne un siège que ce
        // moteur ne résout pas, là où `owner_of_binding` est celui de la carte jouée.
        yield 'Dancing Grenade' => ['unl-020-219', 'play:source:controller_of_binding'];
    }

    #[DataProvider('refusedOnThePlayNode')]
    public function test_the_twelve_cards_refused_on_a_play_node_name_what_they_need(
        string $cardId,
        string $expected,
    ): void {
        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertSame($expected, $compilation->detail, $cardId);
    }

    /**
     * **Les DIX cartes qui entrent** — six par la task-88, quatre par la task-94.
     *
     * Deux sorts (leur texte EST le `play`) et quatre unités, dont le `play` vit dans une capacité
     * déclenchée ou une porte de coût. Toutes jouent un **permanent** — c'est le ⚖️ n°1 lu depuis
     * la colonne qui entre.
     *
     * @return iterable<string, array{string}>
     */
    public static function playsAPermanent(): iterable
    {
        // 356.1.b.2 — « *ignoring its Energy cost. (You must still pay its Power cost.)* »
        yield 'The Harrowing' => ['ogn-198-298'];
        yield 'Soulgorger' => ['ogn-196-298'];
        // 355.9 — un plafond de coût IMPRIMÉ sur la carte désignée (`TargetCostBound`).
        yield 'Spectral Matron' => ['ogn-226-298'];
        yield 'Glasc Mixologist' => ['sfd-165-221'];
        // 419.1.a — « *play me* » : la zone se lit sur l'instance, pas dans l'artefact.
        yield 'Flame Chompers' => ['ogn-006-298'];
        // 356.4.a — « *reducing its cost by [3]* », et une destination bornée (355.2.a).
        yield 'Here to Help' => ['sfd-111-221'];

        // 427 + 419.3 (task-94) — « *Banish X, then play it, ignoring its cost* » : la QUATRIÈME
        // origine, ouverte par le pas lié. Les quatre destinations que le corpus écrit y sont, une
        // par carte, et c'est ce qui rend `LimitedPlayDestination` mesuré plutôt que prévu.
        yield 'Portal Rescue' => ['ogn-102-298'];       // `toZone: base` — dérivée
        yield 'Temporal Breach' => ['ven-066-166'];     // `location_of_binding` — dérivée
        yield 'Thrill of the Hunt' => ['unl-184-219'];  // « *any battlefield* » — une question
        yield 'Arcane Shift' => ['sfd-200-221'];        // `toZone: null` — la 355.2 entière
    }

    #[DataProvider('playsAPermanent')]
    public function test_the_ten_cards_that_play_a_permanent_compile(string $cardId): void
    {
        $compilation = $this->compiler()->compile($cardId);

        self::assertTrue(
            $compilation->isExecutable,
            sprintf('%s : %s', $cardId, (string) $compilation->detail),
        );
    }

    /**
     * **Les TROIS cartes dont l'effet joue `self` depuis le Trash, et ce qui les retient.**
     *
     * C'est l'autre moitié de `#zero-occupant`, et la plus utile : elle nomme, carte par carte, le
     * travail qui débloquerait la tranche. Aucune n'est refusée pour un **rang** — le bornage « la
     * dernière instruction » du ⚖️ n°2 n'a donc jamais eu l'occasion de mordre.
     *
     * `ogn-037-298` est `Immortal Phoenix`, celle que la 383.2.c.1 cite en exemple et que le ⚖️ n°4
     * (« le Trash ÉCOUTE ») visait : elle est retenue par le **sujet** de son déclenchement, un trou
     * de grammaire et non un trou de zone. Ouvrir le Trash aux écoutes n'aurait donc fait écouter
     * personne.
     *
     * **Et depuis la task-71 son refus NOMME ce qui manque** : « *When you kill a unit WITH A
     * SPELL* » n'est plus un `trigger_subject_unknown: unrecorded/any` — la grammaire lit son objet
     * (« *a unit* ») et range « *with a spell* » en `event_qualifier`, donc le motif disait le
     * travail : une charge utile d'événement qui porte ce qui a causé le kill.
     *
     * **La task-98 l'a écrite, et le refus a REDESCENDU d'un cran** : `permanent_killed` porte
     * maintenant `cause_kind` (355.9.a.2), donc son déclenchement compile — ce qui reste est son
     * EFFET, un « you may » dont le coût est **composite** (`[1][Fury]`, deux composantes que le
     * ⚖️ n°1 de la task-81 laisse dehors). La carte n'a toujours pas bougé, et c'est la troisième
     * fois que son motif change de camp sans qu'elle devienne jouable.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function selfPlaysFromTrash(): iterable
    {
        yield 'Immortal Phoenix' => ['ogn-037-298', 'cost_gated:optional:composite'];
        // **Task-122** : le refus a cessé d'être un mot de FORME et nomme son chantier — un coût
        // ALTERNATIF sous `[Legion]` (829.1.c.1, 812.1.c). La carte n'a pas bougé.
        yield 'une passive de rejeu' => ['unl-025-219', 'static:optional:alternate_cost:legion'];
        // Task-84 : son refus DIT désormais ce qui manque. « *if it **had** 3 [M] or less* » lit la
        // Might d'un objet **lié** — un *look-back* —, et `lastObservedMight` (schéma 1.19) ne peut
        // pas y répondre : `CardInstance::moveTo()` le remet à `null` au changement de zone
        // (124.1 / 709), c'est-à-dire sur la transition même que le `kill` provoque. Ce qui
        // débloquerait la carte est un INSTANTANÉ pris au moment du fait
        // (`ComparisonConditionShape` `#le-look-back-na-pas-de-memoire`).
        yield 'Death from Below' => ['unl-186-219', 'conditional:comparison:stat:might:target_binding'];
    }

    #[DataProvider('selfPlaysFromTrash')]
    public function test_a_self_replay_is_held_by_something_other_than_its_play_node(
        string $cardId,
        string $expected,
    ): void {
        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertSame($expected, $compilation->detail, $cardId);
        self::assertStringStartsNotWith('play', (string) $compilation->detail, 'le nœud `play` n’est pas atteint');
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        self::assertInstanceOf(RiftboundEffectCompiler::class, $compiler);

        return $compiler;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\AnyOf;
use App\Plugin\Riftbound\Game\Effect\Condition\PlayerXpAtLeast;
use App\Plugin\Riftbound\Game\Effect\Condition\PlayerXpBelow;
use App\Plugin\Riftbound\Game\Effect\Condition\ResourceSpentThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\LevelGrant;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Les couches, sans base de données** — le résolveur est une fonction pure de `(un plateau, une
 * carte, une source d'imprimés)`, donc son test l'est aussi.
 *
 * Le `Boardgame` est entré ici avec la tranche 2 : un effet à durée est un fait de la **partie**
 * (`UnitMight` `#le-plateau-entre`), donc il ne peut pas venir d'ailleurs. Il reste construit à la
 * main et sans corpus — `Boardgame::newDuel()` suffit, les effets actifs n'ayant besoin d'aucune
 * zone.
 *
 * `DeclaredCharacteristics` est la source ici, comme dans les scénarios rejouables : ce qui est
 * éprouvé est l'**arithmétique** de la 479.4 et sa condition (la désignation de la 323.2), jamais
 * la lecture du corpus — celle-là est tenue par `RiftboundPlayableCardsTest`, qui a une base.
 *
 * <a id="pourquoi-pas-le-cleanup"></a>
 * ## Pourquoi ce test ne pose aucune désignation par le Cleanup
 *
 * Parce que le résolveur ne sait pas d'où vient un marqueur : il lit `statusMarkers()`, et le
 * Cleanup en est le **seul écrivain** (323.2, 466.2.c.3.a) — ce qui est tenu ailleurs
 * (`CleanupTest`, `CombatProcessTest`). Refaire ici le trajet complet mesurerait deux choses à la
 * fois et ne dirait plus laquelle a bougé quand l'une des deux casse.
 */
final class LayersResolverTest extends TestCase
{
    private const ASSAULT_2 = 'assaulting-unit';

    private const SHIELD_1 = 'shielded-unit';

    private const PLAIN = 'plain-unit';

    /** 150.2 — un Equipment : un Might Bonus de +3, et aucune Might à lui (150.4). */
    private const GEAR_3 = 'a-plus-three-gear';

    /** 137.2 — « *A card's Might Bonus can be +0.* » Un bonus RÉEL qui vaut zéro. */
    private const GEAR_0 = 'a-plus-zero-gear';

    /** 137.1 — « *an operator plus an integer* » : l'opérateur peut être une soustraction. */
    private const GEAR_MINUS_2 = 'a-minus-two-gear';

    /** 828.1.b.1 — « *[Empowered] > I have +2 [M]* », la forme la plus fréquente du corpus (15). */
    private const EMPOWERED_PLUS_TWO = 'empowered-plus-two';

    /** 828.1.b.1 / 479.3 — « *[Empowered] > I have [Assault 3]* », sur une carte qui en imprime 2. */
    private const EMPOWERED_ASSAULT_3 = 'empowered-assault-three';

    /** 828.1.b.1 — « *[Empowered] > I have +1 [M] and [Ganking]* » : les DEUX couches (`Kinkou Lifeblade`). */
    private const EMPOWERED_MIGHT_AND_GANKING = 'empowered-might-and-ganking';

    /** 150.2 — « *Your Mechs have [Shield]* » (`Mechanized Menace`, sfd-181-221), task-113. */
    private const MECH_LORD = 'mech-lord';

    /** 150.2 — une unité amie TAGUÉE `mech`, que la passive ci-dessus vise. */
    private const A_MECH = 'a-mech';

    /** 719 / 137.3 — « *Your Equipment each give [Assault]* » (`Purifier`, sfd-183-221). */
    private const EQUIPMENT_LORD = 'equipment-lord';

    /** 150.2 / 821.1.c — un gear TAGUÉ `equipment`, dont le Might Bonus vaut `+0` (137.2). */
    private const AN_EQUIPMENT = 'an-equipment';

    /** 824.1.b.1 — « *[Level 11] I have +3 [M]* » (`Targonian Visionary`, unl-098-219). */
    private const LEVEL_11_PLUS_THREE = 'level-eleven-plus-three';

    /** 824.1.b.1 — deux niveaux sur une même carte, en BANDES disjointes (`Master Yi, Tempered`). */
    private const LEVEL_BANDS = 'level-bands';

    /** 363 / 740.1.a — « *Other friendly units have +1 [M] **here*** » (`Garen, Commander`). */
    /**
     * **479.4 (task-101)** — « *I have +1 [M] for each friendly gear* » (`Ornn, Forge God`) : une
     * passive dont le montant est un COMPTE, visant sa PROPRE source.
     */
    private const SMITH_PER_GEAR = 'smith-per-gear';

    /** Un Gear ami, la population que la passive ci-dessus compte. */
    private const A_GEAR = 'a-gear';

    /**
     * **`Wielder of Water` (ogn-055-298)** — « *While I'm attacking or defending alone, I have
     * +2 [M]* », l'exemple que la 364.3.a cite mot pour mot (task-131).
     *
     * Une passive de portée `self` sous un `and` dont le premier membre est un `or` : les deux
     * opérateurs de la 131 sur une seule carte.
     */
    private const ALONE_FIGHTER = 'alone-fighter';

    /**
     * **`Prepared Neophyte` (unl-004-219)** — « *If you've spent [4] or more to play a spell this
     * turn, I have +4 [M]* » (445.1, task-131).
     */
    private const SPENT_FOUR = 'spent-four';

    /**
     * **`Wuju Bladesman` (ogs-019-024)** — « *While a friendly unit defends alone, **it** gets
     * +2 [M]* » (task-131).
     *
     * La condition porte sur l'objet VISÉ et non sur la source ({@see FriendlyGrant}
     * `#la-condition-porte-sur-le-visite`), et la source est une Legend qui n'a aucune Might
     * (107.4.d) — elle n'apparaît donc pas dans la carte des Might.
     */
    private const DEFENDER_LORD = 'defender-lord';

    private const COMMANDER_HERE = 'commander-here';

    /** 363 — « *Other friendly units have +2 [M]* », sans Location (`Baron Nashor`). */
    private const COMMANDER_GLOBAL = 'commander-global';

    /** 141.1 — la même passive sans le filtre `units`, pour éprouver le prédicat isolément. */
    private const COMMANDER_ANY_CARD = 'commander-any-card';

    /** Un compteur d'unicité pour `place()` — deux cartes identiques cohabitent dans ces tests. */
    private static int $placed = 0;

    /** 142.4.b — sans désignation, la Might courante est l'imprimée. */
    public function test_an_undesignated_unit_reads_its_printed_might(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);

        self::assertSame(2, $this->resolver()->of($game, $unit));
    }

    /**
     * **807.1.b — « *While I am an attacker, I have +X [M]* ».**
     *
     * C'est la première fois de ce dépôt qu'une caractéristique dépend d'un fait du plateau plutôt
     * que du corpus : la même carte vaut 2 ou 4 selon la désignation que le Cleanup lui a posée.
     */
    public function test_an_attacker_with_assault_gains_its_printed_value(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(4, $this->resolver()->of($game, $unit));
    }

    /**
     * **807.1.d.1 — le bonus tient tant que la désignation tient**, donc il tombe avec elle.
     *
     * Pas de garde à écrire pour ça : le résolveur ne stocke rien, donc retirer le marqueur suffit.
     * C'est l'argument entier du principe « une caractéristique se dérive, un effet se stocke ».
     */
    public function test_the_bonus_falls_with_the_designation(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $unit->removeStatusMarker(Showdown::ATTACKER);

        self::assertSame(2, $this->resolver()->of($game, $unit));
    }

    /** 807 — Assault ne dit rien d'un DÉFENSEUR, et le miroir est vrai (814). */
    public function test_assault_does_not_apply_to_a_defender(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(2, $this->resolver()->of($game, $unit), 'un attaquant renforcé ne défend pas mieux');

        $shielded = $this->unit(self::SHIELD_1, ZoneId::Battlefield);
        $shielded->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(3, $this->resolver()->of($game, $shielded), 'et réciproquement');
    }

    /** **814.1.b** — le miroir, avec un X **omis** qui vaut 1 (814.1.b.3). */
    public function test_a_defender_with_a_bare_shield_gains_one(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::SHIELD_1, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(4, $this->resolver()->of($game, $unit));
    }

    /** Une unité qui ne porte aucun mot-clef n'est pas modifiée par une désignation. */
    public function test_a_designation_alone_changes_nothing(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **711 — hors du Board, on lit l'imprimée**, quelle que soit la désignation portée.
     *
     * Le cas ne peut pas se produire aujourd'hui (323.2.c nettoie les désignations partout ailleurs
     * qu'au Battlefield du Combat), et la garde est écrite quand même : elle répond à la règle et
     * non à ce que le seul écrivain du moment fait. La tranche 2 en aura besoin pour de bon.
     */
    public function test_off_board_the_printed_might_is_read(): void
    {
        $game = $this->board();
        foreach ([ZoneId::Trash, ZoneId::Hand, ZoneId::ChampionZone] as $zone) {
            $unit = $this->unit(self::ASSAULT_2, $zone);
            $unit->addStatusMarker(Showdown::ATTACKER);

            self::assertSame(2, $this->resolver()->of($game, $unit), $zone->value);
        }
    }

    /**
     * `null` reste « ce n'est pas une Unit » (`UnitMight` `#null`) et court-circuite les couches.
     *
     * Sans ce court-circuit, un Gear portant `[Shield 2]` sortirait d'ici avec une Might de 2 et
     * deviendrait tuable par la 323.4 — une statistique fabriquée à partir de rien.
     */
    public function test_a_card_without_a_printed_might_stays_null(): void
    {
        $game = $this->board();
        $gear = $this->unit('a-gear', ZoneId::Battlefield);
        $gear->addStatusMarker(Showdown::DEFENDER);

        $resolver = new LayersResolver(new DeclaredCharacteristics([], [
            'a-gear' => [MightKeyword::Shield->value => 2],
        ]));

        self::assertNull($resolver->of($game, $gear));
    }

    /**
     * **807.2 — « *If an object has multiple instances of Assault, the values are summed* »**, et
     * la même somme vaut entre les deux mots-clefs.
     *
     * Un objet à la fois Attacker et Defender est impossible avec le seul écrivain d'aujourd'hui
     * (323.2 pose une désignation et retire l'autre) ; le test le monte à la main parce que ce qui
     * est éprouvé est l'arithmétique, pas la capacité du Cleanup à produire l'état.
     */
    public function test_both_keywords_are_summed_when_both_designations_are_held(): void
    {
        $game = $this->board();
        $unit = $this->unit('both', ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $unit->addStatusMarker(Showdown::DEFENDER);

        $resolver = new LayersResolver(new DeclaredCharacteristics(['both' => 1], [
            'both' => [MightKeyword::Assault->value => 2, MightKeyword::Shield->value => 3],
        ]));

        self::assertSame(6, $resolver->of($game, $unit));
    }

    /**
     * **Aucun cache** (`#pure`) : la même instance, lue deux fois de part et d'autre d'un
     * changement de plateau, rend deux valeurs.
     *
     * C'est ce qui rend le résolveur sûr **pendant** un Cleanup, que la 322 rejoue jusqu'au point
     * fixe : une valeur mémorisée y serait celle d'avant la mort d'une unité, sans erreur et sans
     * trace.
     */
    public function test_the_same_instance_read_twice_follows_the_board(): void
    {
        $game = $this->board();
        $resolver = $this->resolver();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);

        self::assertSame(2, $resolver->of($game, $unit));
        $unit->addStatusMarker(Showdown::ATTACKER);
        self::assertSame(4, $resolver->of($game, $unit));
    }

    /**
     * **479.4 / 710** — un effet actif s'ajoute à la Might courante, et l'exemple est celui de la
     * règle : « *A unit with a base Might of 3 is targeted by a spell that reads "A unit gets +3
     * [M] this turn." As that spell resolves, its Might changes from 3 to 6, and it becomes
     * Mighty.* »
     */
    public function test_an_active_increase_raises_the_current_might(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);

        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 3));

        self::assertSame(6, $this->resolver()->of($game, $unit));
    }

    /**
     * **479.4.e** — les deux sous-couches se composent, et les mots-clefs sont dans la première.
     *
     * `[Assault 2]` (807) est une hausse au même titre qu'un `modifier`, donc un attaquant à 2
     * imprimés sous `+3` en vaut 7 : c'est la lecture que la 433.1.a donne de son propre côté
     * (« *Since Shield applies, its current Might is 5* … *the +5 Might from Last Stand does* »).
     */
    public function test_a_keyword_and_an_active_effect_are_summed(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 3));

        self::assertSame(7, $this->resolver()->of($game, $unit));
    }

    /** **479.4.e.2** — une baisse s'applique aussi, et elle n'est jamais rangée comme une hausse. */
    public function test_an_active_decrease_lowers_the_current_might(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);

        $game->addActiveEffect($this->effect($unit, ModifierOperation::Decrease, 2));

        self::assertSame(1, $this->resolver()->of($game, $unit));
    }

    /**
     * **143.2.c / 143.2.c.1** — la valeur rendue est bornée à 0, le calcul ne l'est pas.
     *
     * Une unité à 3 imprimés sous `-5` rend **0** et non `-2` : c'est ce que ses deux lecteurs
     * demandent (la 142.4.b qui compare aux dégâts, la 467.2 qui somme). Et le `+2` posé ensuite la
     * ramène à **0** et non à 2 — le bornage est à la sortie, jamais entre deux effets, sans quoi
     * `-5` puis `+2` rendraient 2 là où la règle rend 0.
     */
    public function test_the_answer_is_never_negative_and_the_calculation_is(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);

        $game->addActiveEffect($this->effect($unit, ModifierOperation::Decrease, 5));
        self::assertSame(0, $this->resolver()->of($game, $unit), '143.2.b — traité comme 0');

        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 2));
        self::assertSame(0, $this->resolver()->of($game, $unit), '143.2.b.1 — la valeur réelle est -3, +2 = -1');
    }

    /**
     * **711 / 124.1** — hors du Board, l'imprimée, quoi que la liste porte encore.
     *
     * « *It doesn't matter if there were effects raising or lowering its might while it was on the
     * board* » (711). La lecture est juste **avant** que le ménage n'ait retiré l'effet, ce qui est
     * la moitié de la règle que le résolveur tient tout seul (`#hors-board`).
     */
    public function test_an_active_effect_does_not_follow_a_unit_off_the_board(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);

        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 3));
        self::assertSame(6, $this->resolver()->of($game, $unit));

        $unit->moveTo(ZoneId::Trash);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /** Un effet qui vise quelqu'un d'autre ne change rien ici — la clef est la CIBLE. */
    public function test_an_effect_on_another_unit_is_not_read(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);
        $other = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);

        $game->addActiveEffect($this->effect($other, ModifierOperation::Increase, 4));

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **703 — « *Each Buff individually contributes +1 Might to a Unit.* »**
     *
     * La troisième source d'Arithmetic (`LayersResolver` `#buff`), et la seule qui ne vienne ni du
     * corpus ni de la liste des effets actifs : elle est posée **sur l'objet** (704).
     */
    public function test_a_buff_counter_adds_one(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $unit->placeBuff();

        self::assertSame(4, $this->resolver()->of($game, $unit));
    }

    /**
     * **702.3 / 427.1.b.1 — un SECOND Buff ne s'ajoute pas**, donc la Might ne monte pas deux fois.
     *
     * C'est la moitié « couche » de la règle ; l'autre moitié — le déclenchement qui ne part pas —
     * est tenue par `BuffTest`. Les deux ensemble sont ce que la 427.1.c décrit.
     */
    public function test_a_second_buff_does_not_add_a_second_point(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);

        self::assertTrue($unit->placeBuff());
        self::assertFalse($unit->placeBuff());
        self::assertSame(4, $this->resolver()->of($game, $unit));
    }

    /**
     * **703 + 807.2 + 479.4** — les TROIS sources d'Arithmetic sur une même unité, sommées.
     *
     * 2 imprimés, `[Assault 2]` sous désignation d'attaquant, un compteur de Buff, et un
     * `+3 [M] this turn` : 2 + 2 + 1 + 3 = 8. Le test existe parce que trois sources qui marchent
     * séparément peuvent s'écraser l'une l'autre — et parce qu'aucune carte du corpus ne les réunit
     * aujourd'hui, donc rien d'autre ne le dirait.
     */
    public function test_the_three_arithmetic_sources_are_summed(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $unit->placeBuff();
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 3));

        self::assertSame(8, $this->resolver()->of($game, $unit));
    }

    /**
     * **705 — « *If a Unit leaves play, remove all Buffs from it.* »**
     *
     * La 711 rendrait déjà l'imprimée hors du Board, donc ce test dit **plus** que la valeur : il
     * affirme que le compteur est parti pour de bon, en relisant l'objet une fois revenu. Sans le
     * retrait de `CardInstance::moveTo()` (`#705-ici`), un `instanceId` qui traverse le Trash
     * ressusciterait son Buff.
     */
    public function test_a_buff_does_not_survive_a_trip_off_the_board(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $unit->placeBuff();

        $unit->moveTo(ZoneId::Trash);
        self::assertFalse($unit->isBuffed());
        self::assertSame(3, $this->resolver()->of($game, $unit));

        // 705.1 — et il ne revient pas si l'objet revient : le compteur n'est plus là.
        $unit->moveTo(ZoneId::Base);
        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **Board → Board le GARDE**, et c'est la même condition que pour les dégâts (124.1).
     *
     * Une unité qui marche de sa Base à un Battlefield (144) est le **même** objet, donc son
     * compteur la suit — sans quoi tout Standard Move dissiperait un Buff en silence.
     */
    public function test_a_buff_survives_a_move_between_two_board_zones(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $unit->placeBuff();

        $unit->moveTo(ZoneId::Battlefield);

        self::assertTrue($unit->isBuffed());
        self::assertSame(4, $this->resolver()->of($game, $unit));
    }

    /**
     * **479.4.c** — un montant porte une magnitude, jamais un signe.
     *
     * `ActiveEffect` refuse un négatif bruyamment plutôt que de le ranger sous `increase`, où il
     * serait une baisse appliquée dans la mauvaise sous-couche de la 479.4.e.
     */
    public function test_an_effect_refuses_a_negative_magnitude(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/477\.3\.c/');

        new ActiveEffect(null, 'i-x', EffectLayer::Arithmetic, ModifierOperation::Increase, -2, EffectDuration::ThisTurn);
    }

    /**
     * **479.3 — « *give a unit [Assault 2] this turn* »**, et le mot-clef accordé se comporte
     * comme un imprimé : il ne vaut rien sans la désignation.
     *
     * C'est ce qui distingue la couche Ability d'un `+2` arithmétique et ce qu'aucun autre test ne
     * peut dire : les deux rendraient 4 sur un attaquant, et un seul rend 2 sur une unité au repos.
     */
    public function test_a_granted_keyword_only_applies_under_its_designation(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);

        $game->addActiveEffect($this->granted($unit, MightKeyword::Assault, 2));

        self::assertSame(3, $this->resolver()->of($game, $unit), 'sans désignation, la 807 ne dit rien');

        $unit->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(5, $this->resolver()->of($game, $unit));
    }

    /**
     * **⚖️ n°1 de la task-28 (option B) VÉRIFIÉ : un mot-clef d'une AUTRE famille ne touche pas la
     * Might**, même posé sur la même liste, même sous la même couche, même sur la même unité.
     *
     * ```
     * 810.1.c. It is a passive ability that adds permissions to the Unit's Standard Move.
     * ```
     *
     * Un `[Ganking]` accordé (810) est un `ActiveEffect` de couche **Ability** comme un `[Assault]`
     * accordé — même `operation`, même `duration`, même cible, même liste, même ordre. Ce qui les
     * sépare est leur **type**, et c'est toute la décision : `abilityLayer()` boucle sur
     * `MightKeyword::cases()` et compare par `===`, donc aucune garde n'est écrite nulle part et
     * l'effet ne peut pas entrer dans une somme.
     *
     * **Le test est posé avec la désignation d'attaquant**, ce qui est le seul montage où une
     * confusion produirait un chiffre : sans elle, la 807.1.d.1 rendrait 3 dans les deux cas et le
     * test serait vert pour la mauvaise raison.
     *
     * Il rougirait si le résolveur se mettait à lire `GrantableKeyword` au lieu de `MightKeyword` —
     * c'est-à-dire au moment précis où l'option A reviendrait par la fenêtre.
     */
    public function test_a_granted_move_keyword_never_reaches_the_might(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        $game->addActiveEffect(new ActiveEffect(
            'i-source',
            $unit->instanceId,
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            0,
            EffectDuration::ThisTurn,
            MoveKeyword::Ganking,
        ));

        self::assertSame(3, $this->resolver()->of($game, $unit), '810.1.c — une permission, pas un Might');
    }

    /**
     * **810.2 — un mot-clef redondant refuse de porter un X**, et le refus est une `LogicException`.
     *
     * `ActiveEffect` `#coherence` compare la **famille** au montant : un `MoveKeyword` à 2 serait
     * une valeur qu'un lecteur pourrait sommer, c'est-à-dire la 807.2 appliquée à une règle qui dit
     * l'inverse. C'est du code moteur qui s'est trompé et jamais un joueur qui a mal cliqué, d'où
     * la distinction que ce dépôt tient partout.
     */
    public function test_a_redundant_keyword_cannot_carry_a_value(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 810');

        new ActiveEffect(
            null,
            'i-x',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            2,
            EffectDuration::ThisTurn,
            MoveKeyword::Ganking,
        );
    }

    /**
     * **807.2 / 814.2 — « *If an object has multiple instances … the values are summed* »**, et la
     * règle ne distingue PAS l'imprimé de l'accordé.
     *
     * Une unité à `[Assault 2]` imprimé qui reçoit `[Assault 2]` attaque à +4. C'est la décision de
     * la couche Ability (`LayersResolver` `#ability`) : prendre le plus grand, ou laisser l'accordé
     * écraser l'imprimé, serait un choix que rien ne fonde.
     */
    public function test_a_granted_keyword_sums_with_the_printed_one(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        $game->addActiveEffect($this->granted($unit, MightKeyword::Assault, 2));

        self::assertSame(6, $this->resolver()->of($game, $unit), '2 imprimés + 2 + 2 accordés');
    }

    /**
     * **479.3 puis 479.4, dans cet ordre** — un mot-clef accordé et une hausse arithmétique ne se
     * confondent pas, et la couche Ability n'est jamais sommée deux fois.
     *
     * Sans le filtre par couche des deux boucles (`#ability`, `#arithmetique`), le `2` d'un
     * `grant_keyword` serait ajouté une seconde fois comme une hausse — donc appliqué **sans**
     * désignation, ce qui rendrait 7 ici et 5 sur l'unité au repos du test précédent.
     */
    public function test_a_granted_keyword_is_never_counted_as_arithmetic(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::DEFENDER);

        $game->addActiveEffect($this->granted($unit, MightKeyword::Shield, 2));
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 1));

        self::assertSame(6, $this->resolver()->of($game, $unit), '3 imprimés + 2 de Shield + 1');
    }

    /**
     * **711** — un mot-clef accordé ne suit pas plus une unité hors du Board qu'un `+2`.
     *
     * La garde est unique et couvre les deux couches, ce qui est l'intérêt de les avoir mises dans
     * la même liste (`ActiveEffect` `#deux-couches`) : il n'y a pas deux endroits où l'oublier.
     */
    public function test_a_granted_keyword_does_not_follow_a_unit_off_the_board(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $game->addActiveEffect($this->granted($unit, MightKeyword::Assault, 4));

        self::assertSame(7, $this->resolver()->of($game, $unit));

        $unit->moveTo(ZoneId::Trash);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **478 — le point fixe se referme au SECOND passage, et ce test le COMPTE.**
     *
     * ```
     * 478.   Effects are applied repeatedly until all effects have been applied at least once and
     *        no changes to the characteristics of Game Objects occur.
     * 478.4. Example: Fiora, Victorious reads "While I'm Mighty, I have Deflect, Ganking, and
     *        Shield."
     * ```
     *
     * La boucle est bornée et rien ne prouve « un second passage ne change rien » sans **observer**
     * les passages : une source d'imprimés qui compte ses appels le fait, un `assertSame` sur la
     * valeur ne le ferait pas. Deux passages veut dire « le premier a calculé, le second a confirmé
     * et n'a rien déplacé » — un troisième dirait que la couche Ability a bougé entre les deux.
     *
     * **Ce test est DATÉ (2026-08-25) et il rougira le jour où la 478.4 aura un producteur** :
     * `while_condition` est refusé par le compilateur (`modifier:duration:while_condition`) et
     * `ActiveEffect` ne porte aucune condition, donc la couche Ability est aujourd'hui une fonction
     * de la seule liste des effets actifs. Le jour où un « *while I'm Mighty* » entrera, le nombre
     * de passages montera ici avant que quoi que ce soit d'autre ne le dise.
     */
    public function test_a_second_pass_changes_nothing_today(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $unit->placeBuff();
        $game->addActiveEffect($this->granted($unit, MightKeyword::Assault, 3));
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 4));

        $recording = new RecordingCharacteristics($this->printed());

        self::assertSame(12, (new LayersResolver($recording))->of($game, $unit), '2 + (2+3) + 1 + 4');
        self::assertSame(2, $recording->passes(), '476 — un passage qui calcule, un qui confirme');
    }

    /** Une unité que rien ne modifie sort au PREMIER passage — le point fixe ne coûte rien. */
    public function test_an_unmodified_unit_settles_on_the_first_pass(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);

        $recording = new RecordingCharacteristics($this->printed());

        self::assertSame(3, (new LayersResolver($recording))->of($game, $unit));
        self::assertSame(1, $recording->passes());
    }

    /**
     * **479 — les trois champs de couche ne peuvent pas se contredire** (`ActiveEffect`
     * `#coherence`), et la garde vaut aussi à la relecture d'un snapshot.
     */
    public function test_an_effect_refuses_a_layer_its_operation_does_not_belong_to(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/477/');

        new ActiveEffect(
            null,
            'i-x',
            EffectLayer::Arithmetic,
            ModifierOperation::GrantKeyword,
            1,
            EffectDuration::ThisTurn,
            MightKeyword::Assault,
        );
    }

    /** Et le mot-clef ne peut pas manquer sous `grant_keyword`, ni figurer sans lui. */
    public function test_an_effect_refuses_a_granted_keyword_without_its_keyword(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/477\.2/');

        new ActiveEffect(null, 'i-x', EffectLayer::Ability, ModifierOperation::GrantKeyword, 1, EffectDuration::ThisTurn);
    }

    /**
     * **479.3** — accorder un mot-clef n'est pas une arithmétique, et le demander LÈVE.
     *
     * `signedAmount()` n'est appelée que par la boucle d'Arithmetic, qui filtre déjà par la couche ;
     * ce test tient l'autre moitié de la garde, celle qui rendrait un code moteur égaré bruyant.
     */
    public function test_a_granted_keyword_has_no_signed_amount(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/477\.2/');

        (new ActiveEffect(
            null,
            'i-x',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            2,
            EffectDuration::ThisTurn,
            MightKeyword::Shield,
        ))->signedAmount();
    }

    private function granted(CardInstance $target, MightKeyword $keyword, int $value): ActiveEffect
    {
        return new ActiveEffect(
            'i-source',
            $target->instanceId,
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            $value,
            EffectDuration::ThisTurn,
            $keyword,
        );
    }

    /**
     * **137.3 / 718.4 / 435.1.d — le Might Bonus d'un attaché monte la Might du porteur.**
     *
     * ```
     * 718.4.   While in this state, the card's Might Bonus modulates the Top-Most Card's Might by
     *          the value listed.
     * 435.1.d. The Top-Most Card has its Might modulated by the Might Bonus of all cards Attached.
     * ```
     *
     * La quatrième source d'Arithmetic (`LayersResolver` `#quatre-sources`), et la seule qui ne se
     * lise pas sur l'objet dont on calcule la Might : 3 imprimés + 3 de bonus = 6.
     */
    public function test_an_attached_might_bonus_raises_the_top_most_might(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $this->attach($game, self::GEAR_3, $unit);

        self::assertSame(6, $this->resolver()->of($game, $unit));
    }

    /**
     * **⚖️ n°1 de la task-30 — le résolveur lit une SOURCE et jamais un effet.**
     *
     * C'est l'assertion qui distingue les deux options de l'arbitrage, et elle ne peut pas se
     * déduire de la valeur : un `ActiveEffect` posé à l'attache rendrait **exactement le même 6**.
     * Ce qu'elle affirme est que la liste de la 475-482 est restée **vide** — donc que rien n'a été
     * stocké, donc qu'il n'y a rien à retirer au détachement, donc que la 137.3.a (« *stops
     * applying as soon as …* ») est tenue par construction et non par un nettoyeur.
     *
     * C'est le même geste que `CardInstanceTest` `#jamais-lue-par-le-resolveur` : on affirme une
     * ABSENCE, parce que c'est elle qui porte la décision.
     */
    public function test_the_might_bonus_stores_no_active_effect(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $this->attach($game, self::GEAR_3, $unit);

        self::assertSame(6, $this->resolver()->of($game, $unit));
        self::assertSame([], $game->activeEffects());
    }

    /**
     * **137.3.a — « *stops applying as soon as the card … is no longer Attached* ».**
     *
     * Le gear ne bouge pas d'un pouce : il reste dans la même zone, avec le même `cardId` et le
     * même Might Bonus imprimé. Seul le **lien** est coupé, et la Might retombe à l'imprimée dans
     * la lecture suivante — ce qu'un effet stocké n'aurait pas fait sans qu'on pense à le retirer.
     */
    public function test_a_detached_gear_stops_applying_immediately(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $gear = $this->attach($game, self::GEAR_3, $unit);

        self::assertSame(6, $this->resolver()->of($game, $unit));

        $gear->attachTo(null);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **435.1.d — « *the Might Bonus of ALL cards Attached to it* »**, donc une somme.
     *
     * La 435.1.b.1 prévoit explicitement plusieurs cartes attachées et ajoute que « *the order of
     * the Attached cards has no bearing on the application of effects* » : une somme est la seule
     * lecture qui ne dépende pas de l'ordre, là où « le premier trouvé » en dépendrait.
     */
    public function test_two_attached_gears_are_summed(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $this->attach($game, self::GEAR_3, $unit);
        $this->attach($game, self::GEAR_0, $unit);

        // 3 + 3 + 0 — et le `+0` traverse sans rien faire, ce qui est exact (137.2).
        self::assertSame(6, $this->resolver()->of($game, $unit));
    }

    /**
     * **137.1 / 479.4.e — un Might Bonus NÉGATIF est une baisse et passe par la seconde
     * sous-couche.**
     *
     * Aucun Might Bonus négatif n'existe au corpus (les 40 Equipment vont de `+0` à `+4`), et le
     * rangement par signe est écrit quand même : la 137.1 dit « *an operator plus an integer* »,
     * donc la forme est représentable, et la 479.4.e veut les hausses avant les baisses. Le total
     * serait le même aujourd'hui — c'est l'**ordre** que ce test verrouille, pour le jour où une
     * limitation lira la valeur entre les deux (479.4.b).
     */
    public function test_a_negative_might_bonus_lowers_the_might(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Base);
        $this->attach($game, self::GEAR_MINUS_2, $unit);

        self::assertSame(1, $this->resolver()->of($game, $unit));
    }

    /**
     * **137.3.b — « *If the card … has no Might value, the Might Bonus is ignored.* »**
     *
     * Le porteur est ici un GEAR, donc `mightOf()` rend `null` et `of()` court-circuite avant
     * d'atteindre la quatrième source. La règle est tenue par la **structure** et non par une
     * garde (`LayersResolver` `#137-3-b`) — ce test est ce qui l'affirme, puisqu'un `null` rendu
     * pour une autre raison se lirait pareil.
     */
    public function test_a_bonus_attached_to_something_without_might_is_ignored(): void
    {
        $game = $this->board();
        $carrier = $this->unit(self::GEAR_0, ZoneId::Base);
        $this->attach($game, self::GEAR_3, $carrier);

        self::assertNull($this->resolver()->of($game, $carrier));
    }

    /**
     * **719 / 718.5.d — le bonus va au porteur NOMMÉ et à personne d'autre.**
     *
     * Le pendant exact de `test_an_effect_on_another_unit_is_not_read()` pour la quatrième source :
     * deux unités sur le même plateau, un seul gear, et la voisine reste à son imprimée. Sans lui,
     * une lecture qui sommerait tous les gears de la zone passerait tous les autres tests.
     */
    public function test_a_bonus_does_not_reach_a_neighbouring_unit(): void
    {
        $game = $this->board();
        $carrier = $this->unit(self::PLAIN, ZoneId::Base);
        $bystander = new CardInstance('i-bystander', self::PLAIN, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($bystander);
        $this->attach($game, self::GEAR_3, $carrier);

        self::assertSame(6, $this->resolver()->of($game, $carrier));
        self::assertSame(3, $this->resolver()->of($game, $bystander));
    }

    /**
     * **711 / 359.3.e.12 — hors du Board, on lit l'imprimée**, gear attaché ou non.
     *
     * La garde existait déjà pour les trois autres sources ; celle-ci vérifie qu'elle couvre aussi
     * la quatrième. Un porteur au Trash dont le gear serait encore lié — l'état exact qu'un Cleanup
     * n'a pas encore constaté (`Cleanup` `#detaches`) — ne doit pas porter son bonus.
     */
    public function test_off_board_the_bonus_is_not_applied(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN, ZoneId::Trash);
        $this->attach($game, self::GEAR_3, $unit);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * <a id="le-niveau-monte-et-redescend"></a>
     * **824.1.c / 824.1.d — la Might monte quand l'XP franchit le seuil, et REDESCEND quand il est
     * dépensé.**
     *
     * ```
     * 824.1.c. As long as the controlling player has [N] XP, then the Dependent Ability will be Active.
     * 824.1.d. … Inactive as soon as the controlling player has less than [N] XP.
     * 730.2.   To Spend XP, reduce the value of XP marked on the Player.
     * ```
     *
     * Les deux sens sont tenus dans le **même** test, et c'est ce qui justifie qu'aucun
     * `ActiveEffect` ne soit posé : la descente n'a demandé aucun chemin de retrait — c'est la
     * RELECTURE qui est le mécanisme (`LevelGrant` `#derive-jamais-stocke`).
     */
    public function test_a_level_ability_follows_the_controllers_xp_in_both_directions(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::LEVEL_11_PLUS_THREE, ZoneId::Battlefield);
        $resolver = $this->resolver();

        self::assertSame(3, $resolver->of($game, $unit));

        $game->player(0)->addXp(11);
        self::assertSame(6, $resolver->of($game, $unit));

        // 730.2 — un seul XP dépensé, et la 824.1.d s'applique au calcul suivant.
        $game->player(0)->addXp(-1);
        self::assertSame(3, $resolver->of($game, $unit));
    }

    /**
     * **824.1.c.1 — l'XP lue est celle du contrôleur COURANT.**
     *
     * L'adversaire a l'XP, pas le contrôleur : c'est la seule façon de distinguer « le joueur du
     * tour » de « le contrôleur de la carte » (740.1.a), et le résolveur ne connaît que le second.
     */
    public function test_a_level_ability_reads_the_current_controller_and_no_one_else(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::LEVEL_11_PLUS_THREE, ZoneId::Battlefield);
        $game->player(1)->addXp(20);

        self::assertSame(3, $this->resolver()->of($game, $unit));

        $unit->setController(1);

        self::assertSame(6, $this->resolver()->of($game, $unit));
    }

    /**
     * **Deux niveaux d'une même carte sont deux nœuds INDÉPENDANTS, jamais « le plus haut ».**
     *
     * `Master Yi, Tempered` porte 6 et 11, et la grammaire désucre les niveaux qui se **remplacent**
     * en bandes disjointes (`xp >= 6 et xp < 11`). C'est elle qui décide s'ils s'empilent, pas le
     * résolveur : celui-ci évalue chaque condition seule et additionne ce qui est vrai
     * (`LevelAbility` `#deux-niveaux-sont-deux-noeuds`).
     */
    public function test_two_levels_on_one_card_are_two_independent_nodes(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::LEVEL_BANDS, ZoneId::Battlefield);
        $resolver = $this->resolver();

        self::assertSame(3, $resolver->of($game, $unit));

        // La bande basse seule : 3 + 1.
        $game->player(0)->addXp(6);
        self::assertSame(4, $resolver->of($game, $unit));

        // La bande basse se ferme et la haute s'ouvre : 3 + 3, et jamais 3 + 1 + 3.
        $game->player(0)->addXp(5);
        self::assertSame(6, $resolver->of($game, $unit));
    }

    /**
     * **711 / 359.3.e.12 — hors du Board, un niveau n'accorde rien**, XP ou pas.
     *
     * La garde du résolveur couvre la septième source comme les six autres, et il fallait le
     * constater : la condition, elle, est vraie — c'est la ZONE qui refuse, pas l'XP.
     */
    public function test_a_level_ability_grants_nothing_outside_the_board(): void
    {
        $game = $this->board();
        $game->player(0)->addXp(11);

        self::assertSame(3, $this->resolver()->of($game, $this->unit(self::LEVEL_11_PLUS_THREE, ZoneId::Hand)));
    }

    /**
     * **828.1.c — la Dependent Ability est INACTIVE tant que le statut n'est pas là**, et c'est la
     * moitié qui compte : elle est écrite sur la carte depuis toujours et ne s'applique pas.
     */
    public function test_an_empowered_ability_grants_nothing_before_the_status(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_PLUS_TWO, ZoneId::Battlefield);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /** **828.1.b.1 / 479.4 — « *[Empowered] > I have +2 [M]* », une fois le statut posé.** */
    public function test_an_empowered_ability_adds_its_might_once_the_status_is_there(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_PLUS_TWO, ZoneId::Battlefield);
        $unit->empower();

        self::assertSame(5, $this->resolver()->of($game, $unit));
    }

    /**
     * **479.3 / 807.2 — un mot-clef accordé en continu se SOMME à l'imprimé.**
     *
     * L'unité imprime `[Assault 2]` et son `[Empowered] >` lui en accorde 3 : la 807.2 dit
     * « *multiple instances … the values are summed* » sans distinguer l'origine, donc un attaquant
     * Empowered vaut 2 + 2 + 3. Prendre le plus grand, ou laisser l'accordé écraser l'imprimé,
     * serait un choix que rien ne fonde (`LayersResolver` `#ability`).
     */
    public function test_a_continuously_granted_keyword_sums_with_the_printed_one(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_ASSAULT_3, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        // 807.1.d.1 — sans le statut, seul l'imprimé compte : 2 + 2.
        self::assertSame(4, $this->resolver()->of($game, $unit));

        $unit->empower();

        // 828.1.c — l'accord devient actif : 2 + (2 + 3).
        self::assertSame(7, $this->resolver()->of($game, $unit));
    }

    /**
     * **807.1.d.1 — un mot-clef accordé n'agit toujours QUE sous sa désignation.**
     *
     * Le statut Empowered accorde le mot-clef, il ne le fait pas s'appliquer : sans désignation
     * d'attaquant, un `[Assault 3]` accordé en continu ne vaut rien. Les deux conditions sont
     * indépendantes et c'est ce qui distingue la couche 479.3 de la 479.4 — l'une accorde, l'autre
     * compte.
     */
    public function test_a_continuously_granted_keyword_still_needs_its_designation(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_ASSAULT_3, ZoneId::Battlefield);
        $unit->empower();

        self::assertSame(2, $this->resolver()->of($game, $unit));
    }

    /**
     * **Les DEUX couches d'un même `[Empowered] >`** — « *I have +1 [M] and [Ganking]* »
     * (`Kinkou Lifeblade`, ven-093-166), la forme que sept cartes du corpus portent.
     *
     * C'est la première source du résolveur à traverser les deux couches à la fois
     * (`#cinq-sources`), et le contrôle qui compte est **négatif** : la permission de Move ne doit
     * pas entrer dans la somme de Might. C'est le type qui l'interdit (⚖️ n°1 de la task-28), et ce
     * test le constate — la Might monte de 1 et pas de 2.
     */
    public function test_a_move_permission_granted_alongside_a_might_bonus_never_enters_the_sum(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_MIGHT_AND_GANKING, ZoneId::Battlefield);
        $unit->empower();

        self::assertSame(4, $this->resolver()->of($game, $unit));
    }

    /**
     * **711 / 359.3.e.12 — hors du Board, on lit l'imprimée**, statut ou pas.
     *
     * La garde couvre la cinquième source comme les quatre autres, et elle est **doublée** ici :
     * `CardInstance::moveTo()` fait tomber le statut au franchissement (442.2, task-41 tranche 1),
     * donc une unité qui quitte le Board perd son accord deux fois plutôt qu'une. Le test pose le
     * statut sur une carte **déjà** au Trash, c'est-à-dire l'état qu'aucun chemin ne produit, pour
     * que ce soit bien la garde de lecture qui réponde.
     */
    public function test_off_board_a_continuous_grant_is_not_applied(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_PLUS_TWO, ZoneId::Trash);
        $unit->empower();

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **478 — une source continue ne relance PAS le point fixe**, et c'est ce qui la distingue de
     * la couche Ability.
     *
     * Un accord continu ne dépend d'aucune valeur calculée : sa condition est un booléen de l'objet
     * (442.1.a), pas une Might. Le nombre de passages ne bouge donc pas d'une tranche à l'autre —
     * deux, comme pour une unité sans rien (`#point-fixe`) — et ce test le mesure par l'espion
     * plutôt que par la valeur, la stance de `RecordingCharacteristics`.
     */
    public function test_a_continuous_grant_does_not_add_a_pass(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_MIGHT_AND_GANKING, ZoneId::Battlefield);
        $unit->empower();

        $spy = new RecordingCharacteristics($this->printed());
        self::assertSame(4, (new LayersResolver($spy))->of($game, $unit));
        self::assertSame(2, $spy->passes(), '476 : la lecture du corpus n’est pas ce que la 476 relance');
    }

    /**
     * **828.1.b.1 — « *this card gains* » : l'accord ne franchit AUCUNE frontière d'objet.**
     *
     * Le pendant de `test_a_bonus_does_not_reach_a_neighbouring_unit()` pour la cinquième source, et
     * il est plus fort : les deux unités portent la **même** carte, donc la même Dependent Ability
     * — seul le statut les sépare. Une lecture qui balaierait le plateau au lieu de lire l'objet
     * passerait tous les autres tests.
     */
    public function test_a_continuous_grant_never_reaches_a_neighbour_of_the_same_card(): void
    {
        $game = $this->board();
        $empowered = $this->unit(self::EMPOWERED_PLUS_TWO, ZoneId::Base);
        $empowered->empower();
        $bystander = new CardInstance('i-bystander', self::EMPOWERED_PLUS_TWO, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($bystander);

        self::assertSame(5, $this->resolver()->of($game, $empowered));
        self::assertSame(3, $this->resolver()->of($game, $bystander));
    }

    /**
     * **363 / 740.1.a — « *Other friendly units have +1 [M] here* », la SIXIÈME source.**
     *
     * C'est la première du résolveur qui ne se lise pas sur l'objet dont on demande la Might : le
     * commandant est une AUTRE carte, et c'est le plateau qui les rapproche (`#chaque-ami`).
     */
    public function test_a_friendly_passive_raises_a_unit_at_the_same_location(): void
    {
        $game = $this->board();
        $commander = $this->place($game, self::COMMANDER_HERE, ZoneId::Battlefield, 0);
        $ally = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        self::assertSame(4, $this->resolver()->of($game, $ally));
        // « *Other* » — la source est hors de sa propre passive (`FriendlyGrant`).
        self::assertSame(5, $this->resolver()->of($game, $commander), '« Other » exclut la source');
    }

    /**
     * **359.3.f.1 / 141.1.a.1 — « *here* » est la MÊME Location, et rien d'autre.**
     *
     * Le contrôle qui compte est négatif : une unité amie posée au Battlefield **1** ne reçoit rien
     * d'un commandant du Battlefield **0**. Une lecture qui oublierait le prédicat passerait le test
     * précédent et échouerait ici — c'est exactement le sens NON SÛR que la tranche 1 a réparé dans
     * la grammaire (`.agent/mesures.md#le-here-est-rendu`).
     */
    public function test_here_stops_at_the_location_boundary(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_HERE, ZoneId::Battlefield, 0);
        $elsewhere = $this->place($game, self::PLAIN, ZoneId::Battlefield, 1);

        self::assertSame(3, $this->resolver()->of($game, $elsewhere));
    }

    /**
     * **141.1.a.1 — une Location est « *a Battlefield **or their Base*** »**, et le « here » d'une
     * source posée à sa Base y désigne donc la Base.
     *
     * C'est la lecture que la task-40 tranche 3 a tranchée pour le ciblage
     * (`.agent/mesures.md#ici-lit-une-location`), reprise telle quelle : le nom du prédicat dit
     * « battlefield », la règle dit Location, et la règle gagne.
     */
    public function test_here_reads_a_location_and_not_only_a_battlefield(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_HERE, ZoneId::Base, 0);
        $ally = $this->place($game, self::PLAIN, ZoneId::Base, 0);

        self::assertSame(4, $this->resolver()->of($game, $ally));
    }

    /**
     * **740.1.a — « *friendly* » est le contrôleur, et une unité d'en face ne reçoit rien.**
     *
     * Les deux unités partagent la Location — la 141.1.a.1 met les deux garnisons au même endroit —
     * donc seul le contrôleur les sépare. C'est ce que la collecte tient par construction plutôt que
     * par un prédicat (`LayersResolver` `#chaque-ami`).
     */
    public function test_a_friendly_passive_never_reaches_the_other_seat(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_HERE, ZoneId::Battlefield, 0);
        $enemy = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0, seatIndex: 1);

        self::assertSame(3, $this->resolver()->of($game, $enemy));
    }

    /**
     * **363 — la passive s'applique tant que sa source est SUR LE BOARD**, donc elle tombe avec
     * elle et sans qu'aucun chemin n'ait à la retirer.
     *
     * C'est le régime du Might Bonus (⚖️ n°1 de la task-30) vérifié sur la sixième source : rien
     * n'est posé, donc rien n'a à être nettoyé — retirer le commandant de sa zone suffit.
     */
    public function test_the_passive_falls_when_its_source_leaves_the_board(): void
    {
        $game = $this->board();
        $commander = $this->place($game, self::COMMANDER_HERE, ZoneId::Battlefield, 0);
        $ally = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        self::assertSame(4, $this->resolver()->of($game, $ally));

        $game->battlefieldAt(0)->units->remove($commander->instanceId);
        $commander->moveTo(ZoneId::Trash);
        $game->player(0)->trash->add($commander);

        self::assertSame(3, $this->resolver()->of($game, $ally), '363 : la source a quitté le Board');
        self::assertSame([], $game->activeEffects(), 'aucun effet n’a été posé, donc rien à retirer');
    }

    /**
     * **Sans « *here* », l'accord est GLOBAL** — « *Other friendly units have +2 [M]* » — et c'est
     * ce que la carte dit : `Baron Nashor` ne borne rien.
     */
    public function test_a_passive_without_here_reaches_every_friendly_location(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_GLOBAL, ZoneId::Base, 0);
        $atBattlefield = $this->place($game, self::PLAIN, ZoneId::Battlefield, 1);

        self::assertSame(5, $this->resolver()->of($game, $atBattlefield));
    }

    /**
     * **141.1 — « *units* » se lit à la COUCHE 0**, jamais par une Might résolue.
     *
     * Le contrôle est structurel autant que sémantique : un gear n'a pas de Might imprimée (150.4),
     * donc `of()` le court-circuite avant tout — et la passive à filtre `units` ne le viserait pas
     * davantage. Ce que ce test ajoute est l'autre bord : une passive **sans** filtre de type
     * n'atteint pas non plus un gear, parce que `of()` rend `null` en premier.
     */
    public function test_a_gear_is_never_raised_by_a_friendly_passive(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_ANY_CARD, ZoneId::Base, 0);
        $gear = new CardInstance('i-gear', self::GEAR_3, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($gear);

        self::assertNull($this->resolver()->of($game, $gear));
    }

    /**
     * **359.3.f.2.a — une source SANS Location ne vise personne**, et c'est un aveu et non un repli.
     *
     * Un Champion Legend est sur le Board (107.4) et n'est à aucune des deux Locations de la
     * 141.1.a.1, donc son « *here* » ne trouve rien — le référent rend `null` et l'instruction est
     * ignorée. Rendre le plateau entier ferait viser partout une capacité qui dit « ici », ce que
     * `RiftboundTargetView` `#source-introuvable` refuse déjà pour un ciblage.
     */
    public function test_a_source_without_a_location_grants_nothing_under_here(): void
    {
        $game = $this->board();
        $legend = new CardInstance('i-legend', self::COMMANDER_HERE, 0, 0, ZoneId::LegendZone);
        $game->player(0)->legendZone->add($legend);
        $ally = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        self::assertSame(3, $this->resolver()->of($game, $ally));
    }

    /**
     * **478 — la sixième source ne relance PAS le point fixe non plus.**
     *
     * Ses trois prédicats sont une Location (141.1.a.1), un contrôleur (740.1.a) et une lecture de
     * la couche 0 — aucun n'est une Might, donc rien ne peut dépendre du résultat. Mesuré par
     * l'espion et non par la valeur, la stance de `RecordingCharacteristics`.
     */
    public function test_a_friendly_passive_does_not_add_a_pass(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_HERE, ZoneId::Battlefield, 0);
        $ally = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        $spy = new RecordingCharacteristics($this->printed());
        self::assertSame(4, (new LayersResolver($spy))->of($game, $ally));
        self::assertSame(2, $spy->passes(), '476 : le balayage du plateau n’est pas un passage');
    }

    /**
     * **Deux commandants se SOMMENT**, et l'ordre du balayage ne décide de rien (482.3).
     *
     * Une somme d'entiers ne dépend pas de son ordre, et c'est pourquoi celui du plateau est suivi
     * sans être affirmé : ce que le test tient est le total, pas la séquence.
     */
    public function test_two_friendly_passives_are_summed(): void
    {
        $game = $this->board();
        $this->place($game, self::COMMANDER_HERE, ZoneId::Battlefield, 0);
        $this->place($game, self::COMMANDER_GLOBAL, ZoneId::Battlefield, 0);
        $ally = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        self::assertSame(6, $this->resolver()->of($game, $ally));
    }

    /**
     * **445.1 / 356.7 (task-131) — « *If you've spent [4] or more to play a spell this turn, I have
     * +4 [M]* »** : 3, puis 7, puis 3 au tour suivant.
     *
     * La troisième valeur est celle qui compte : le registre du tour se vide à la 383.1.b, donc la
     * passive retombe **sans qu'aucun chemin n'ait à la retirer** — c'est le régime de la 363
     * appliqué à une condition qui ne lit pas le Board du tout.
     *
     * Les deux sorts payés 3 et 1 tiennent l'autre moitié : c'est une SOMME, jamais un maximum.
     */
    public function test_a_turn_ledger_condition_raises_and_falls_with_the_turn(): void
    {
        $game = $this->board();
        $neophyte = $this->place($game, self::SPENT_FOUR, ZoneId::Base, 0);

        self::assertSame(3, $this->resolver()->of($game, $neophyte), 'aucun sort joué');

        $this->spell($game, 3);
        self::assertSame(3, $this->resolver()->of($game, $neophyte), '3 ne suffit pas');

        $this->spell($game, 1);
        self::assertSame(7, $this->resolver()->of($game, $neophyte), '444.1 : 3 + 1 = 4');

        $game->advanceToNextTurn();
        self::assertSame(3, $this->resolver()->of($game, $neophyte), '383.1.b : le registre est vidé');
        self::assertSame([], $game->activeEffects(), 'rien n’a été posé, donc rien à retirer');
    }

    /** 420.4.a — le cri d'un SORT, avec l'Energy que l'étape 4 a retirée du pool. */
    private function spell(Boardgame $game, int $energy): void
    {
        $game->emit(new EmittedEvent(
            GameEvent::CardPlayed,
            0,
            'i-spell-'.$energy,
            facts: EventFacts::none()->with(EventFact::EnergySpent, $energy),
        ));
    }

    /**
     * **364.3.a / 740.2.a (task-131) — « *While I'm attacking **or** defending alone, I have +2
     * [M]* »**, l'exemple que le règlement cite lui-même.
     *
     * Trois plateaux et un seul `and` : la désignation SEULE ne suffit pas, la solitude SEULE non
     * plus, et c'est la conjonction qui décide. Le `or` est éprouvé des deux côtés — la 323.2 pose
     * les deux marqueurs au même pas, et {@see TargetState::Defender} est le septième état.
     */
    public function test_a_conjunction_of_predicates_raises_a_unit_that_defends_alone(): void
    {
        $game = $this->board();
        $fighter = $this->place($game, self::ALONE_FIGHTER, ZoneId::Battlefield, 0);

        // Ni désigné, ni accompagné : la conjonction est fausse par son premier membre.
        self::assertSame(3, $this->resolver()->of($game, $fighter), 'hors combat, rien ne s’applique');

        $fighter->addStatusMarker(Showdown::DEFENDER);
        self::assertSame(5, $this->resolver()->of($game, $fighter), '740.2.a : seul et défenseur');

        // 323.2 — l'autre moitié du `or`, posée par le même pas.
        $fighter->removeStatusMarker(Showdown::DEFENDER);
        $fighter->addStatusMarker(Showdown::ATTACKER);
        self::assertSame(5, $this->resolver()->of($game, $fighter), '740.2.a : seul et attaquant');
    }

    /**
     * **740.2.a — « *no other friendly units at the same location* »** : une amie de plus au même
     * Battlefield referme la conjonction.
     *
     * C'est le contrôle négatif du test ci-dessus, et le seul qui distingue un `and` réellement
     * composé d'une lecture qui n'aurait gardé que son premier membre.
     */
    public function test_a_friendly_neighbour_closes_the_alone_clause(): void
    {
        $game = $this->board();
        $fighter = $this->place($game, self::ALONE_FIGHTER, ZoneId::Battlefield, 0);
        $fighter->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(5, $this->resolver()->of($game, $fighter));

        $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        self::assertSame(3, $this->resolver()->of($game, $fighter), '740.2.a : elle n’est plus seule');
    }

    /**
     * **363 (task-131) — « *While a friendly unit defends alone, **it** gets +2 [M]* »** : la
     * condition est posée sur CHAQUE destinataire ({@see FriendlyGrant}
     * `#la-condition-porte-sur-le-visite`).
     *
     * Ce qui compte est l'asymétrie : deux unités amies au MÊME Battlefield, une seule désignée,
     * et aucune des deux ne reçoit — la seconde parce qu'elle ne défend pas, la première parce que
     * la présence de la seconde la rend non seule. Une lecture qui aurait posé la question sur la
     * SOURCE (la Legend, qui ne défend jamais) n'aurait rien accordé à personne et passerait le
     * test à l'envers, d'où le premier plateau à une unité.
     */
    public function test_a_condition_on_the_target_reaches_only_the_units_that_answer_it(): void
    {
        $game = $this->board();
        $this->legend($game, self::DEFENDER_LORD);
        $defender = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);

        self::assertSame(3, $this->resolver()->of($game, $defender), 'elle ne défend pas encore');

        $defender->addStatusMarker(Showdown::DEFENDER);
        self::assertSame(5, $this->resolver()->of($game, $defender), '363 : elle défend seule');

        $companion = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);
        self::assertSame(3, $this->resolver()->of($game, $defender), '740.2.a : elle n’est plus seule');
        self::assertSame(3, $this->resolver()->of($game, $companion), 'et sa voisine ne défend pas');

        self::assertSame([], $game->activeEffects(), '363 : rien n’est posé, tout est relu');
    }

    /**
     * **740.1.a — une unité d'EN FACE ne reçoit rien**, même quand elle défend seule.
     *
     * La collecte ne balaie que les sources du contrôleur de l'objet visité (`#chaque-ami`), donc
     * la Legend du siège 0 n'atteint jamais le siège 1 — c'est ce qui fait que `Forbidding Waste`
     * (un LIEU qui vise les deux camps) reste refusée par son nom.
     */
    public function test_a_condition_on_the_target_never_crosses_to_the_other_seat(): void
    {
        $game = $this->board();
        $this->legend($game, self::DEFENDER_LORD);
        $enemy = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0, seatIndex: 1);
        $enemy->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(3, $this->resolver()->of($game, $enemy));
    }

    private function effect(CardInstance $target, ModifierOperation $operation, int $amount): ActiveEffect
    {
        return new ActiveEffect(
            'i-source',
            $target->instanceId,
            EffectLayer::Arithmetic,
            $operation,
            $amount,
            EffectDuration::ThisTurn,
        );
    }

    /**
     * Un plateau de Duel, **avec ses deux Battlefields** (487.4).
     *
     * Ils sont posés ici plutôt que dans un helper à part parce qu'une passive amie se lit sur le
     * PLATEAU (`LayersResolver` `#chaque-ami`) : un test qui en pose une à un lieu inexistant
     * lèverait, et un test qui n'en poserait aucune ne dirait rien du prédicat `here`. Les onze
     * tests qui ne s'en servent pas ne les voient pas — une garnison vide ne change aucune Might.
     */
    /**
     * <a id="le-lecteur-de-la-740-2-a"></a>
     * **La couche 0 qu'{@see UnitIsAlone} interroge depuis une PASSIVE** — « est-ce une Unit ? »,
     * et rien d'autre ({@see UnitIsAlone} `#deux-lecteurs-dune-meme-question`).
     *
     * C'est une SECONDE instance de la même carte de Might, et pas le `printed()` du test : la
     * condition est construite **dans** l'argument du constructeur de celui-ci, donc s'y référer
     * refermerait le cycle. Elle ne porte que la carte des Might parce que le prédicat ne lit que
     * `mightOf()` — lui donner les autres cartes affirmerait qu'il les consulte.
     */
    private static function aloneReader(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics([
            self::PLAIN => 3,
            self::ALONE_FIGHTER => 3,
            self::A_MECH => 3,
            self::COMMANDER_HERE => 5,
        ]);
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-layers', 'Alice', 'Bo', rngSeed: 4242, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $game;
    }

    private function resolver(): LayersResolver
    {
        return new LayersResolver($this->printed());
    }

    private function printed(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(
            [
                self::ASSAULT_2 => 2, self::SHIELD_1 => 3, self::PLAIN => 3,
                self::EMPOWERED_PLUS_TWO => 3, self::EMPOWERED_ASSAULT_3 => 2,
                self::EMPOWERED_MIGHT_AND_GANKING => 3,
                self::LEVEL_11_PLUS_THREE => 3, self::LEVEL_BANDS => 3,
                // 363 — les deux commandants sont des UNITÉS : leur passive vise les autres, et
                // leur propre Might reste la leur (`FriendlyGrant`, « *Other* »).
                // 740.2.a (task-131) — `Wielder of Water` : sa passive vise SA source, donc sa
                // Might imprimée est celle qu'on observe monter.
                self::ALONE_FIGHTER => 3, self::SPENT_FOUR => 3,
                self::COMMANDER_HERE => 5, self::COMMANDER_GLOBAL => 5,
                self::COMMANDER_ANY_CARD => 5,
                self::SMITH_PER_GEAR => 2,
                // 150.2 (task-113) — le Mech est une UNITÉ ; les deux Legends qui l'accordent
                // n'ont aucune Might (107.4.d) et n'apparaissent donc pas dans cette map.
                self::A_MECH => 3,
            ],
            [
                self::ASSAULT_2 => [MightKeyword::Assault->value => 2],
                // 814.1.b.3 — X omis vaut 1, et c'est la source qui l'a déjà résolu : le résolveur
                // ne connaît que des entiers, jamais « le mot-clef est là sans valeur ».
                self::SHIELD_1 => [MightKeyword::Shield->value => MightKeyword::IMPLICIT_VALUE],
                // 807.2 — un imprimé qu'un accord continu viendra SOMMER, jamais écraser.
                self::EMPOWERED_ASSAULT_3 => [MightKeyword::Assault->value => 2],
            ],
            // 137 — les Might Bonus imprimés. Les trois gears n'ont AUCUNE Might dans la première
            // map, et c'est la 150.4 : un Equipment reste un Gear, donc `mightOf()` rend `null` et
            // le résolveur le court-circuite (`LayersResolver` `#137-3-b`).
            [self::GEAR_3 => 3, self::GEAR_0 => 0, self::GEAR_MINUS_2 => -2, self::AN_EQUIPMENT => 0],
            // 828.1.b.1 — ce que le `[Empowered] >` de chaque carte accorde. Le STATUT n'est pas
            // déclaré ici : il vit sur l'objet (442.1.a), et c'est le résolveur qui le lit.
            [
                self::EMPOWERED_PLUS_TWO => [
                    new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2),
                ],
                self::EMPOWERED_ASSAULT_3 => [
                    new ContinuousGrant(
                        EffectLayer::Ability,
                        ModifierOperation::GrantKeyword,
                        MightKeyword::Assault,
                        3,
                    ),
                ],
                self::EMPOWERED_MIGHT_AND_GANKING => [
                    new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
                    // 810.2 — une famille redondante n'a pas de X, donc son montant est 0.
                    new ContinuousGrant(
                        EffectLayer::Ability,
                        ModifierOperation::GrantKeyword,
                        MoveKeyword::Ganking,
                        0,
                    ),
                ],
            ],
            // 363 / 740.1.a — ce que la passive de chaque carte accorde aux AUTRES objets amis. À
            // QUI n'est pas déclaré ici : les trois prédicats sont évalués sur le plateau par le
            // résolveur (`FriendlyGrant` `#trois-predicats-et-pas-un-filtre`).
            [
                // 445.1 (task-131) — le registre du tour décide, et rien n'est stocké sur la carte.
                self::SPENT_FOUR => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 4),
                        unitsOnly: false,
                        excludesSource: false,
                        atSourceLocation: false,
                        condition: new ResourceSpentThisTurn(StatComparison::GreaterThanOrEqual, 4),
                        sourceOnly: true,
                    ),
                ],
                // 364.3.a / 740.2.a (task-131) — « *While I'm attacking **or** defending alone* » :
                // un `and` dont le premier membre est un `or`, composé de prédicats qui existaient
                // déjà. La condition parle de la SOURCE, donc `conditionOnTarget` reste faux.
                self::ALONE_FIGHTER => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2),
                        unitsOnly: false,
                        excludesSource: false,
                        atSourceLocation: false,
                        condition: new AllOf([
                            new AnyOf([
                                new SubjectHasState(TargetState::Attacker),
                                new SubjectHasState(TargetState::Defender),
                            ]),
                            new UnitIsAlone(self::aloneReader()),
                        ]),
                        sourceOnly: true,
                    ),
                ],
                // 363 (task-131) — « *While a friendly unit defends alone, **it** gets +2 [M]* » :
                // la MÊME condition, posée sur chaque destinataire.
                self::DEFENDER_LORD => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2),
                        unitsOnly: true,
                        excludesSource: false,
                        atSourceLocation: false,
                        condition: new AllOf([
                            new SubjectHasState(TargetState::Defender),
                            new UnitIsAlone(self::aloneReader()),
                        ]),
                        conditionOnTarget: true,
                    ),
                ],
                self::COMMANDER_HERE => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
                        unitsOnly: true,
                        excludesSource: true,
                        atSourceLocation: true,
                    ),
                ],
                self::COMMANDER_GLOBAL => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2),
                        unitsOnly: true,
                        excludesSource: true,
                        atSourceLocation: false,
                    ),
                ],
                self::COMMANDER_ANY_CARD => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
                        unitsOnly: false,
                        excludesSource: true,
                        atSourceLocation: false,
                    ),
                ],
                // 479.4 (task-101) — le montant est un COMPTE : le facteur reste sur l'accord et la
                // population part avec lui, le résolveur faisant le produit à chaque passe.
                self::SMITH_PER_GEAR => [
                    new FriendlyGrant(
                        new ContinuousGrant(
                            EffectLayer::Arithmetic,
                            ModifierOperation::Increase,
                            null,
                            1,
                            new TargetRequirement(['gear'], TargetController::Friendly),
                        ),
                        unitsOnly: false,
                        excludesSource: false,
                        atSourceLocation: false,
                        sourceOnly: true,
                    ),
                ],
                // 150.2 (task-113) — « *Your Mechs have [Shield]* » : la population est bornée par
                // un TAG et par rien d'autre, donc `unitsOnly` reste faux (la carte ne dit pas
                // « units ») et la source se vise elle-même si elle porte le tag.
                self::MECH_LORD => [
                    new FriendlyGrant(
                        new ContinuousGrant(
                            EffectLayer::Ability,
                            ModifierOperation::GrantKeyword,
                            MightKeyword::Shield,
                            MightKeyword::IMPLICIT_VALUE,
                        ),
                        unitsOnly: false,
                        excludesSource: false,
                        atSourceLocation: false,
                        tags: ['mech'],
                    ),
                ],
                // 719 / 137.3 — « *Your Equipment each give [Assault]* » : la population est le
                // GEAR, l'accord arrive à l'unité qu'il équipe (`FriendlyGrant` `#each-give`).
                self::EQUIPMENT_LORD => [
                    new FriendlyGrant(
                        new ContinuousGrant(
                            EffectLayer::Ability,
                            ModifierOperation::GrantKeyword,
                            MightKeyword::Assault,
                            MightKeyword::IMPLICIT_VALUE,
                        ),
                        unitsOnly: false,
                        excludesSource: false,
                        atSourceLocation: false,
                        tags: ['equipment'],
                        givenByAttachment: true,
                    ),
                ],
            ],
            // 824.1.b.1 — ce que le `[Level N]` accorde, et SON seuil. L'XP n'est PAS déclaré ici :
            // il vit sur le joueur (729.1), et c'est le résolveur qui le lit sur le contrôleur
            // courant de la carte (824.1.c.1).
            [
                self::LEVEL_11_PLUS_THREE => [
                    new LevelGrant(
                        new PlayerXpAtLeast(11),
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 3),
                    ),
                ],
                // Les BANDES que la grammaire produit quand deux niveaux se remplacent : la borne
                // haute est la 824.1.d, et `AllOf` compose sans lire aucun plateau.
                self::LEVEL_BANDS => [
                    new LevelGrant(
                        new AllOf([new PlayerXpAtLeast(6), new PlayerXpBelow(11)]),
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
                    ),
                    new LevelGrant(
                        new PlayerXpAtLeast(11),
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 3),
                    ),
                ],
            ],
            // 479.4 (task-101) — la couche 0 que le balayage d'un montant COMPTÉ interroge : seule
            // la population d'`Ornn` en a besoin, donc seules ses deux cartes sont déclarées.
            typesByCardId: [
                self::SMITH_PER_GEAR => ['unit'],
                self::A_GEAR => ['gear'],
            ],
            // 150.2 (task-113) — les TAGS imprimés, en `originId` du corpus : c'est ce que
            // `PrintedCharacteristics::tagsOf()` rend, et ce contre quoi `FriendlyGrant::$tags`
            // est comparé. `PLAIN` n'en déclare aucun, et c'est ce qui rend les tests négatifs
            // possibles.
            tagsByCardId: [
                self::A_MECH => ['mech', 'yordle'],
                self::AN_EQUIPMENT => ['equipment'],
            ],
        );
    }

    /**
     * <a id="le-compte-monte-et-redescend"></a>
     * **479.4 / 478 — « *I have +1 [M] for each friendly gear* » se RELIT à chaque lecture**, donc
     * il monte quand un gear arrive et redescend quand il meurt.
     *
     * C'est la propriété que le montant compté partage avec la condition d'une passive (363) et
     * avec un accord de niveau (824.1.c) : rien n'est posé en `ActiveEffect`, donc aucun chemin
     * n'a à retirer quoi que ce soit quand la population change. Le test le tient dans les DEUX
     * sens — un test qui ne verrait que la montée resterait vert sur un montant figé au premier
     * calcul.
     */
    public function test_a_counted_passive_amount_follows_the_population_up_and_down(): void
    {
        $game = $this->board();
        $smith = $this->unit(self::SMITH_PER_GEAR, ZoneId::Base);
        $game->player(0)->base->add($smith);

        self::assertSame(2, $this->resolver()->of($game, $smith), '477.3 — aucun gear, aucun bonus');

        $gear = new CardInstance('i-gear-0', self::A_GEAR, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($gear);
        $game->player(0)->base->add(new CardInstance('i-gear-1', self::A_GEAR, 0, 0, ZoneId::Base));

        self::assertSame(4, $this->resolver()->of($game, $smith), '2 imprimés plus 1 par gear');

        $game->player(0)->base->remove($gear->instanceId);

        self::assertSame(3, $this->resolver()->of($game, $smith), '363 — le compte se RELIT');
    }

    /**
     * **740.1.a — le compte est celui du contrôleur de la SOURCE**, jamais des deux Boards : un
     * gear d'en face ne renforce personne ici.
     */
    public function test_a_counted_passive_amount_ignores_the_enemy_board(): void
    {
        $game = $this->board();
        $smith = $this->unit(self::SMITH_PER_GEAR, ZoneId::Base);
        $game->player(0)->base->add($smith);
        $game->player(1)->base->add(new CardInstance('i-gear-enemy', self::A_GEAR, 1, 1, ZoneId::Base));

        self::assertSame(2, $this->resolver()->of($game, $smith), '740.1.a — « *friendly* »');
    }

    private function unit(string $cardId, ZoneId $zone): CardInstance
    {
        return new CardInstance('i-' . $cardId, $cardId, 0, 0, $zone);
    }

    /**
     * Une carte posée **dans une zone du Board**, à une Location de la 141.1.a.1.
     *
     * La sixième source balaie le plateau (`LayersResolver` `#chaque-ami`), donc à la différence
     * d'`unit()` — qui suffit aux cinq autres, `of()` lisant l'objet qu'on lui passe — une carte
     * qui n'est dans aucune zone y serait invisible. L'`instanceId` est unique par appel : deux
     * unités de la même carte cohabitent dans ces tests, et c'est justement ce qu'ils mesurent.
     */
    /**
     * <a id="le-tag-peuple"></a>
     * **150.2 / 363 — « *Your Mechs have [Shield]* » : le TAG borne la population** (task-113).
     *
     * ```
     * 150.2. Tags are classifications that carry no rule of their own …
     * ```
     *
     * Le contrôle qui compte est le **négatif** : une unité amie au même endroit, sous la même
     * désignation, et qui ne porte pas le tag reste à son imprimée. Une lecture qui oublierait le
     * quatrième prédicat passerait la première assertion et échouerait ici — exactement le sens NON
     * SÛR que `PassiveAbility` `#le-filtre` refuse (un champ non lu accorde à qui la carte ne vise
     * pas).
     */
    public function test_a_tag_bounds_the_population_of_a_friendly_passive(): void
    {
        $game = $this->board();
        $this->legend($game, self::MECH_LORD);

        $mech = $this->place($game, self::A_MECH, ZoneId::Battlefield, 0);
        $mech->addStatusMarker(Showdown::DEFENDER);

        $other = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);
        $other->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(4, $this->resolver()->of($game, $mech), '814 — le Mech gagne son Shield');
        self::assertSame(3, $this->resolver()->of($game, $other), '150.2 — pas un Mech, rien');
    }

    /**
     * **740.1.a — « *YOUR Mechs* » : un Mech d'en face n'obtient rien.**
     *
     * La 740.1.a est tenue par la **collecte** et non par un prédicat (`FriendlyGrant`
     * `#trois-predicats-et-pas-un-filtre`) ; ce test vérifie que le tag ne la contourne pas — un
     * quatrième prédicat lu sur la mauvaise population serait un accord offert aux deux camps.
     */
    public function test_an_enemy_mech_is_not_reached(): void
    {
        $game = $this->board();
        $this->legend($game, self::MECH_LORD);

        $enemy = $this->place($game, self::A_MECH, ZoneId::Battlefield, 1, 1);
        $enemy->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(3, $this->resolver()->of($game, $enemy));
    }

    /**
     * **363 — la source quitte le Board, l'accord tombe, et rien n'a été retiré.**
     *
     * C'est le régime de toute cette famille : une passive se RELIT à chaque calcul et n'est jamais
     * posée en `ActiveEffect`, donc la descente ne demande aucun chemin de retrait. Le test le tient
     * dans les deux sens, sans quoi un accord figé au premier calcul resterait vert.
     */
    public function test_the_tagged_grant_falls_with_its_source(): void
    {
        $game = $this->board();
        $lord = $this->legend($game, self::MECH_LORD);

        $mech = $this->place($game, self::A_MECH, ZoneId::Battlefield, 0);
        $mech->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(4, $this->resolver()->of($game, $mech));

        $game->player(0)->legendZone->remove($lord->instanceId);

        self::assertSame(3, $this->resolver()->of($game, $mech), '363 — plus de source, plus rien');
    }

    /**
     * <a id="lequipement-donne"></a>
     * **719 / 137.3 — « *Your Equipment each give [Assault]* » : c'est l'unité ÉQUIPÉE qui
     * reçoit** (task-113, ⚖️ n°2).
     *
     * ```
     * 719.3. An Attached card is placed under the card it is Attached to.
     * 807.2. If a Unit has multiple instances of Assault, the values are summed.
     * ```
     *
     * Les trois assertions tiennent les trois moitiés de la règle d'un coup : sans gear rien
     * n'arrive (137.3.a), un gear donne une fois, et DEUX gears donnent deux fois — « *each* » est
     * un compte, pas un booléen (`LayersResolver` `#combien-de-fois`).
     */
    public function test_each_attached_equipment_gives_its_grant_to_the_unit_it_equips(): void
    {
        $game = $this->board();
        $this->legend($game, self::EQUIPMENT_LORD);

        $unit = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);
        $unit->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(3, $this->resolver()->of($game, $unit), '137.3.a — aucun gear attaché');

        $gear = $this->equip($game, 'i-equipment-1', $unit);
        self::assertSame(4, $this->resolver()->of($game, $unit), '719 — le gear donne à son porteur');

        $this->equip($game, 'i-equipment-2', $unit);
        self::assertSame(5, $this->resolver()->of($game, $unit), '807.2 — « *each* » est un compte');

        // 137.3.a — « *stops applying as soon as the card … is no longer Attached* ».
        $gear->attachTo(null);
        self::assertSame(4, $this->resolver()->of($game, $unit), 'un gear détaché ne donne plus');
    }

    /**
     * **718.5.f — un Equipment garde SON contrôleur, donc « *YOUR Equipment* » se lit sur lui.**
     *
     * Un gear adverse posé sur une unité amie ne donne rien : la 740.1.a s'évalue relativement à la
     * source de la passive, et la carte qu'on interroge n'est pas celle qui décide du camp. Sans ce
     * contrôle, un accord franchirait la ligne par la seule attache.
     */
    public function test_an_enemy_equipment_gives_nothing(): void
    {
        $game = $this->board();
        $this->legend($game, self::EQUIPMENT_LORD);

        $unit = $this->place($game, self::PLAIN, ZoneId::Battlefield, 0);
        $unit->addStatusMarker(Showdown::ATTACKER);

        $gear = new CardInstance('i-enemy-gear', self::AN_EQUIPMENT, 1, 1, ZoneId::Base);
        $gear->attachTo($unit->instanceId);
        $game->player(1)->base->add($gear);

        self::assertSame(3, $this->resolver()->of($game, $unit));
    }

    /**
     * **478 — le quatrième prédicat ne relance PAS le point fixe : un tag n'est pas une Might.**
     *
     * `tagsOf()` est une caractéristique IMPRIMÉE (couche 0) et l'attache est un lien du plateau,
     * donc ni l'un ni l'autre ne dépend du résultat des couches. Mesuré par l'espion et non par la
     * valeur, la stance de `test_a_friendly_passive_does_not_add_a_pass()`.
     */
    public function test_a_tagged_passive_does_not_add_a_pass(): void
    {
        $game = $this->board();
        $this->legend($game, self::MECH_LORD);

        $mech = $this->place($game, self::A_MECH, ZoneId::Battlefield, 0);
        $mech->addStatusMarker(Showdown::DEFENDER);

        $spy = new RecordingCharacteristics($this->printed());
        self::assertSame(4, (new LayersResolver($spy))->of($game, $mech));
        self::assertSame(2, $spy->passes(), '476 : lire un tag n’est pas un passage de plus');
    }

    /**
     * 435.1.b.1 — plusieurs cartes peuvent être attachées au même porteur, donc chaque gear posé
     * ici reçoit son PROPRE `instanceId` : deux attachés qui partageraient le leur ne seraient
     * qu'une carte lue deux fois, et le compte de « *each* » ne prouverait rien.
     */
    private function equip(Boardgame $game, string $instanceId, CardInstance $topMost): CardInstance
    {
        $gear = new CardInstance($instanceId, self::AN_EQUIPMENT, 0, 0, ZoneId::Base);
        $gear->attachTo($topMost->instanceId);
        $game->player(0)->base->add($gear);

        return $gear;
    }

    /** 107.4 — une Legend est sur le Board (107.4.c), donc sa passive s'applique (363). */
    private function legend(Boardgame $game, string $cardId): CardInstance
    {
        $legend = new CardInstance('i-' . $cardId, $cardId, 0, 0, ZoneId::LegendZone);
        $game->player(0)->legendZone->add($legend);

        return $legend;
    }

    private function place(
        Boardgame $game,
        string $cardId,
        ZoneId $zone,
        int $index,
        int $seatIndex = 0,
    ): CardInstance {
        $card = new CardInstance(
            sprintf('i-%s-%s-%d-%d-%d', $cardId, $zone->value, $index, $seatIndex, ++self::$placed),
            $cardId,
            $seatIndex,
            $seatIndex,
            $zone,
        );

        if ($zone === ZoneId::Base) {
            $game->player($index)->base->add($card);

            return $card;
        }

        $game->battlefieldAt($index)->units->add($card);

        return $card;
    }

    /**
     * Un gear posé **dans une zone** du plateau et attaché à cette unité.
     *
     * Il est ajouté à la Base pour une raison de mécanique et non de règle : `attachedTo()` balaie
     * les zones (`Boardgame` `#attaches`), donc un gear qui ne serait dans aucune ne serait jamais
     * trouvé — à la différence de l'unité porteuse des autres tests, que `of()` lit directement.
     */
    private function attach(Boardgame $game, string $gearCardId, CardInstance $topMost): CardInstance
    {
        $gear = new CardInstance('i-' . $gearCardId, $gearCardId, 0, 0, ZoneId::Base);
        $gear->attachTo($topMost->instanceId);
        $game->player(0)->base->add($gear);

        return $gear;
    }
}

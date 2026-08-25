<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Les couches, sans base et sans plateau** — le résolveur est une fonction pure de `(une carte,
 * une source d'imprimés)`, donc son test l'est aussi.
 *
 * `DeclaredCharacteristics` est la source ici, comme dans les scénarios rejouables : ce qui est
 * éprouvé est l'**arithmétique** de la 477.3 et sa condition (la désignation de la 323.2), jamais
 * la lecture du corpus — celle-là est tenue par `RiftboundPlayableCardsTest`, qui a une base.
 *
 * <a id="pourquoi-pas-le-cleanup"></a>
 * ## Pourquoi ce test ne pose aucune désignation par le Cleanup
 *
 * Parce que le résolveur ne sait pas d'où vient un marqueur : il lit `statusMarkers()`, et le
 * Cleanup en est le **seul écrivain** (323.2, 464.2.c.3.a) — ce qui est tenu ailleurs
 * (`CleanupTest`, `CombatProcessTest`). Refaire ici le trajet complet mesurerait deux choses à la
 * fois et ne dirait plus laquelle a bougé quand l'une des deux casse.
 */
final class LayersResolverTest extends TestCase
{
    private const ASSAULT_2 = 'assaulting-unit';

    private const SHIELD_1 = 'shielded-unit';

    private const PLAIN = 'plain-unit';

    /** 142.4.b — sans désignation, la Might courante est l'imprimée. */
    public function test_an_undesignated_unit_reads_its_printed_might(): void
    {
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);

        self::assertSame(2, $this->resolver()->of($unit));
    }

    /**
     * **807.1.b — « *While I am an attacker, I have +X [M]* ».**
     *
     * C'est la première fois de ce dépôt qu'une caractéristique dépend d'un fait du plateau plutôt
     * que du corpus : la même carte vaut 2 ou 4 selon la désignation que le Cleanup lui a posée.
     */
    public function test_an_attacker_with_assault_gains_its_printed_value(): void
    {
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(4, $this->resolver()->of($unit));
    }

    /**
     * **807.1.d.1 — le bonus tient tant que la désignation tient**, donc il tombe avec elle.
     *
     * Pas de garde à écrire pour ça : le résolveur ne stocke rien, donc retirer le marqueur suffit.
     * C'est l'argument entier du principe « une caractéristique se dérive, un effet se stocke ».
     */
    public function test_the_bonus_falls_with_the_designation(): void
    {
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $unit->removeStatusMarker(Showdown::ATTACKER);

        self::assertSame(2, $this->resolver()->of($unit));
    }

    /** 807 — Assault ne dit rien d'un DÉFENSEUR, et le miroir est vrai (814). */
    public function test_assault_does_not_apply_to_a_defender(): void
    {
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(2, $this->resolver()->of($unit), 'un attaquant renforcé ne défend pas mieux');

        $shielded = $this->unit(self::SHIELD_1, ZoneId::Battlefield);
        $shielded->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(3, $this->resolver()->of($shielded), 'et réciproquement');
    }

    /** **814.1.b** — le miroir, avec un X **omis** qui vaut 1 (814.1.b.3). */
    public function test_a_defender_with_a_bare_shield_gains_one(): void
    {
        $unit = $this->unit(self::SHIELD_1, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::DEFENDER);

        self::assertSame(4, $this->resolver()->of($unit));
    }

    /** Une unité qui ne porte aucun mot-clef n'est pas modifiée par une désignation. */
    public function test_a_designation_alone_changes_nothing(): void
    {
        $unit = $this->unit(self::PLAIN, ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);

        self::assertSame(3, $this->resolver()->of($unit));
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
        foreach ([ZoneId::Trash, ZoneId::Hand, ZoneId::ChampionZone] as $zone) {
            $unit = $this->unit(self::ASSAULT_2, $zone);
            $unit->addStatusMarker(Showdown::ATTACKER);

            self::assertSame(2, $this->resolver()->of($unit), $zone->value);
        }
    }

    /**
     * `null` reste « ce n'est pas une Unit » (`UnitMight` `#null`) et court-circuite les couches.
     *
     * Sans ce court-circuit, un Gear portant `[Shield 2]` sortirait d'ici avec une Might de 2 et
     * deviendrait tuable par la 323.5 — une statistique fabriquée à partir de rien.
     */
    public function test_a_card_without_a_printed_might_stays_null(): void
    {
        $gear = $this->unit('a-gear', ZoneId::Battlefield);
        $gear->addStatusMarker(Showdown::DEFENDER);

        $resolver = new LayersResolver(new DeclaredCharacteristics([], [
            'a-gear' => [MightKeyword::Shield->value => 2],
        ]));

        self::assertNull($resolver->of($gear));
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
        $unit = $this->unit('both', ZoneId::Battlefield);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $unit->addStatusMarker(Showdown::DEFENDER);

        $resolver = new LayersResolver(new DeclaredCharacteristics(['both' => 1], [
            'both' => [MightKeyword::Assault->value => 2, MightKeyword::Shield->value => 3],
        ]));

        self::assertSame(6, $resolver->of($unit));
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
        $resolver = $this->resolver();
        $unit = $this->unit(self::ASSAULT_2, ZoneId::Battlefield);

        self::assertSame(2, $resolver->of($unit));
        $unit->addStatusMarker(Showdown::ATTACKER);
        self::assertSame(4, $resolver->of($unit));
    }

    private function resolver(): LayersResolver
    {
        return new LayersResolver(new DeclaredCharacteristics(
            [self::ASSAULT_2 => 2, self::SHIELD_1 => 3, self::PLAIN => 3],
            [
                self::ASSAULT_2 => [MightKeyword::Assault->value => 2],
                // 814.1.b.3 — X omis vaut 1, et c'est la source qui l'a déjà résolu : le résolveur
                // ne connaît que des entiers, jamais « le mot-clef est là sans valeur ».
                self::SHIELD_1 => [MightKeyword::Shield->value => MightKeyword::IMPLICIT_VALUE],
            ],
        ));
    }

    private function unit(string $cardId, ZoneId $zone): CardInstance
    {
        return new CardInstance('i-' . $cardId, $cardId, 0, 0, $zone);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use PHPUnit\Framework\TestCase;

/**
 * **359.3.f.1 / 466.2.c — ce qu'une destination DÉRIVÉE suppose du corpus, tenu SUR LES
 * ARTEFACTS** (task-125 T1, ⚖️ n°2 option A).
 *
 * Le compilateur lit trois formes de destination sur un `move` vers un `battlefield`
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
 * `#trois-destinations-de-plus`), et deux d'entre elles sont des **lectures du plateau** que rien
 * dans le nœud ne justifie à lui seul : ce qui les rend exactes est le DÉCLENCHEUR sous lequel
 * elles pendent, que `assertZoneShape()` n'a pas sous la main.
 *
 * <a id="le-sujet-est-la-source"></a>
 * ## Le garde vit donc ICI, et c'est le dispositif d'`UnemittedEventTest`
 *
 * Une table tenue fermée **sur le corpus** plutôt qu'une promesse en docblock : le jour où une
 * carte écrira l'une de ces formes sous un autre déclencheur, ce test rougit et la lecture se
 * rouvre — au lieu de rendre un lieu que personne n'a nommé, sans erreur et sans trace.
 *
 * **Ce qu'il ne dit PAS** : que ces formes sont les seules lisibles. `location_of_event_param`
 * (`Vex, Mocking`) est refusée par son nom et ne figure pas ici — un refus se compte dans
 * `riftbound:effects:coverage`, pas dans un garde d'hypothèse.
 */
final class DerivedMoveDestinationTest extends TestCase
{
    private const ARRIVAL = 'to_location';

    private const DEFENCE = 'battlefield';

    /**
     * **`event_param: to_location` n'est lu comme « *here* » que sous un sujet `self`.**
     *
     * « Le lieu où la source vient d'arriver » et « la Location de la source » (359.3.f.1) sont le
     * même lieu **parce que** l'objet qui a bougé EST la source. Un sujet filtré ferait parler la
     * clause d'un AUTRE objet, dont le nœud ne porte rien.
     */
    public function testEveryArrivalDestinationSitsUnderASelfMoveTrigger(): void
    {
        $found = 0;

        foreach ($this->derivedDestinations() as [$cardId, $param, $clause]) {
            if ($param !== self::ARRIVAL) {
                continue;
            }

            ++$found;

            self::assertSame(
                ['move_completed'],
                $clause['events'] ?? null,
                sprintf('%s : « *that battlefield* » nomme le lieu d’un MOVE', $cardId),
            );
            self::assertSame(
                'self',
                $clause['subject']['object'] ?? null,
                sprintf('%s : c’est la SOURCE qui a bougé, donc son lieu est « *here* »', $cardId),
            );
        }

        self::assertGreaterThan(0, $found, 'le corpus porte au moins un occupant mesuré');
    }

    /**
     * **`event_param: battlefield` n'est lu comme le Showdown courant que sous une DÉSIGNATION.**
     *
     * « *there* » est le Battlefield où l'on défend (466.2.c), et ce qui le rend relisable sur le
     * plateau est que le Showdown soit encore ouvert quand la déclenchée résout. Un autre fait
     * n'aurait pas cette propriété.
     */
    public function testEveryDefenceDestinationSitsUnderADesignationTrigger(): void
    {
        $found = 0;

        foreach ($this->derivedDestinations() as [$cardId, $param, $clause]) {
            if ($param !== self::DEFENCE) {
                continue;
            }

            ++$found;

            self::assertSame(
                ['gains_defender_designation'],
                $clause['events'] ?? null,
                sprintf('%s : « *there* » est le lieu d’une DÉFENSE', $cardId),
            );
        }

        self::assertGreaterThan(0, $found, 'le corpus porte au moins un occupant mesuré');
    }

    /**
     * Chaque `move` dont la destination est un `reference.role: event_param`, avec la CLAUSE de
     * déclenchement sous laquelle il pend.
     *
     * @return list<array{0: string, 1: string, 2: array<string, mixed>}>
     */
    private function derivedDestinations(): array
    {
        $files = glob(\dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst/*.json') ?: [];

        if ($files === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        $rows = [];

        foreach ($files as $file) {
            $cardId = basename($file, '.json');
            $artifact = json_decode((string) file_get_contents($file), true);

            if (!is_array($artifact)) {
                continue;
            }

            foreach ($artifact as $section) {
                if (!is_array($section)) {
                    continue;
                }

                foreach ($section as $ability) {
                    if (!is_array($ability) || ($ability['kind'] ?? null) !== 'triggered') {
                        continue;
                    }

                    $trigger = is_array($ability['trigger'] ?? null) ? $ability['trigger'] : [];

                    foreach ($this->arrivalParams($ability['effect'] ?? null) as $param) {
                        $rows[] = [$cardId, $param, $trigger];
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Les `eventParam` que les destinations d'un sous-arbre nomment — le balayage est récursif
     * parce que la grammaire enveloppe ces `move` dans un `optional` ou un `cost_gated`.
     *
     * @return list<string>
     */
    private function arrivalParams(mixed $node): array
    {
        if (!is_array($node)) {
            return [];
        }

        $params = [];

        if (($node['effectId'] ?? null) === 'move') {
            $location = $node['toZone']['location'] ?? null;
            $reference = is_array($location) ? ($location['reference'] ?? null) : null;

            if (is_array($reference)
                && ($reference['role'] ?? null) === 'event_param'
                && is_string($reference['eventParam'] ?? null)
            ) {
                $params[] = $reference['eventParam'];
            }
        }

        foreach ($node as $child) {
            $params = [...$params, ...$this->arrivalParams($child)];
        }

        return $params;
    }
}

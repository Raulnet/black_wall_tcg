<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Ast\Grammar\TriggerSubject;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Trigger\EventQualifier;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Service\GameSetup\TriggerListener;
use PHPUnit\Framework\TestCase;

/**
 * **383.2.a — un constructeur DÉRIVÉ recopie TOUT ce que le constructeur porte**
 * ({@see TriggerListener} `#recopie`).
 *
 * <a id="pourquoi-par-reflexion"></a>
 * ## Pourquoi ce test lit les champs plutôt que de les nommer
 *
 * Les quatre `with*()`/`under*()` de cette classe repassent les champs **un par un** à
 * `new self()`. C'est lisible et c'est fragile de la seule façon qui compte : un champ ajouté au
 * constructeur et oublié dans l'un d'eux retombe sur son DÉFAUT, sans une erreur. La task-98 l'a
 * fait — `qualifiers` a été ajouté et deux des `with` d'alors ne l'ont pas repris —, et l'effet
 * aurait été qu'une capacité écoute **sans** sa circonstance, c'est-à-dire PLUS que la carte.
 *
 * **Zéro occupant au corpus le jour de la correction** (task-119) : aucun artefact ne porte à la
 * fois une restriction `event_qualifier` et une seconde clause de Condition (383.2.a) ou un
 * `[Empowered]`, donc aucune partie n'était fausse. Ce test existe pour la carte **suivante**.
 *
 * Il énumère donc les propriétés **promues** du constructeur par réflexion : un champ ajouté demain
 * entre dans le test sans qu'on y pense, ce qui est exactement ce qui a manqué.
 */
final class TriggerListenerCopyTest extends TestCase
{
    /**
     * Chaque constructeur dérivé, et le SEUL champ qu'il a le droit de changer.
     *
     * @return iterable<string, array{0: \Closure(TriggerListener): TriggerListener, 1: string}>
     */
    public static function derivedConstructors(): iterable
    {
        $alternative = new TriggerListener(
            7,
            [GameEvent::Held],
            'controller',
            TriggerSubject::OBJECT_SELF,
            TriggerSubject::LOCATION_ANY,
        );

        yield 'withAlternatives' => [
            static fn (TriggerListener $l): TriggerListener => $l->withAlternatives([$alternative]),
            'alternatives',
        ];
        yield 'withCondition' => [
            static fn (TriggerListener $l): TriggerListener => $l->withCondition(new SourceIsAtABattlefield()),
            'condition',
        ];
        yield 'underEmpoweredStatus' => [
            static fn (TriggerListener $l): TriggerListener => $l->underEmpoweredStatus(),
            'requiresEmpowered',
        ];
        yield 'underLegionCondition' => [
            static fn (TriggerListener $l): TriggerListener => $l->underLegionCondition(),
            'requiresLegion',
        ];
        yield 'withPerTurn' => [
            static fn (TriggerListener $l): TriggerListener => $l->withPerTurn(2),
            'perTurn',
        ];
        yield 'controlledByThePlayerOfEvent' => [
            static fn (TriggerListener $l): TriggerListener => $l->controlledByThePlayerOfEvent(),
            'controlledByPlayerOfEvent',
        ];
    }

    /**
     * @param \Closure(TriggerListener): TriggerListener $derive
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('derivedConstructors')]
    public function test_a_derived_constructor_carries_every_other_field(\Closure $derive, string $changes): void
    {
        $listener = self::everyFieldSet();
        $derived = $derive($listener);

        $carried = 0;

        foreach (self::promotedProperties() as $name) {
            if ($name === $changes) {
                continue;
            }

            self::assertEquals(
                $listener->{$name},
                $derived->{$name},
                sprintf('383.2.a — « %s » a été perdu par ce constructeur dérivé', $name),
            );
            ++$carried;
        }

        // La garde de la garde : si la réflexion ne rendait plus rien, la boucle ci-dessus
        // passerait en ne vérifiant rien du tout.
        self::assertGreaterThan(10, $carried, 'le test doit confronter tous les champs promus');
    }

    /** Le champ que chaque constructeur dérivé CHANGE est bien changé — l'autre moitié. */
    public function test_each_derived_constructor_changes_its_own_field(): void
    {
        $listener = self::everyFieldSet();

        self::assertTrue($listener->underEmpoweredStatus()->requiresEmpowered);
        self::assertTrue($listener->underLegionCondition()->requiresLegion);
        self::assertInstanceOf(
            SourceIsAtABattlefield::class,
            $listener->withCondition(new SourceIsAtABattlefield())->condition,
        );
        self::assertSame([], $listener->withAlternatives([])->alternatives);
        self::assertSame(2, $listener->withPerTurn(2)->perTurn);
        self::assertTrue($listener->controlledByThePlayerOfEvent()->controlledByPlayerOfEvent, 'rule 190.6.c');
    }

    /**
     * Un écouteur dont **aucun** champ ne vaut son défaut : c'est la seule forme qui rende une
     * perte observable — un champ oublié retombe sur son défaut, donc un défaut recopié est
     * indistinguable d'un défaut oublié.
     */
    private static function everyFieldSet(): TriggerListener
    {
        return new TriggerListener(
            abilityIndex: 3,
            events: [GameEvent::CardPlayed, GameEvent::Held],
            role: 'controller',
            object: TriggerSubject::OBJECT_FILTERED,
            location: TriggerSubject::LOCATION_BATTLEFIELD,
            cardTypeIds: ['unit'],
            statFloors: ['energy' => 2],
            requiresEmpowered: false,
            requiresLegion: false,
            turnOwner: 'self',
            window: 'showdown',
            ordinal: 2,
            controller: TargetController::Friendly,
            conditions: [SubjectCondition::Exhausted],
            excludesSelf: true,
            alternatives: [],
            qualifiers: [EventQualifier::AfterAttack],
            condition: null,
            perTurn: 1,
            lacksConditions: [SubjectCondition::Token],
        );
    }

    /**
     * @return list<string>
     */
    private static function promotedProperties(): array
    {
        $constructor = (new \ReflectionClass(TriggerListener::class))->getConstructor();
        self::assertNotNull($constructor);

        return array_values(array_map(
            static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
            array_filter(
                $constructor->getParameters(),
                static fn (\ReflectionParameter $parameter): bool => $parameter->isPromoted(),
            ),
        ));
    }
}

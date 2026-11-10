<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.13 — `DecisionSpace`, `D(S)` (guideline §7.2, §6.2 ; `07-5-1` §8 ; ⚖️ E3-2). Aucun filtrage ici : ce test
 * tient ce que la construction refuse, l'aveu de `θ` qui ne filtre rien et le dit, critique et forcé, et la trace
 * stable. La frontière du dossier et l'absence de littéral numérique sont tenues par `OptionTest`, qui couvre chaque
 * fichier de `Chain/`, celui-ci compris.
 */
final class DecisionSpaceTest extends TestCase
{
    private const BOUNDS = ['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8];

    public function testAMeasuredThetaCarriesWhatTheBuilderRetained(): void
    {
        [$pass, $attack, $control] = self::options();
        $space = new DecisionSpace([$pass, $attack, $control], [$attack, $control], self::theta(), self::rate(
            [$pass, $attack, $control],
        ));

        self::assertTrue($space->thetaApplied());
        self::assertSame(2, $space->flexibility());
        self::assertFalse($space->isCritical());
        self::assertFalse($space->isForced());
        self::assertSame(['band' => 'relevant', 'level' => 5], $space->toArray()['theta']);
        self::assertTrue($space->toArray()['theta_applied']);
    }

    /** ⚖️ E3-2 — `θ` en aveu : `D(S) = A(S)`, et la trace porte la raison. */
    public function testAnAvowedThetaFiltersNothingAndSaysSo(): void
    {
        $all = self::options();
        $space = new DecisionSpace($all, $all, Theta::unavailable(DeckValues::NOT_DERIVED), self::rate($all));

        self::assertFalse($space->thetaApplied());
        self::assertSame($all, $space->retained);
        self::assertSame(3, $space->flexibility());
        self::assertSame(['unavailable' => DeckValues::NOT_DERIVED], $space->toArray()['theta']);
        self::assertFalse($space->toArray()['theta_applied']);
    }

    public function testAnAvowedThetaThatWouldFilterIsRefused(): void
    {
        $all = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Theta is unavailable (not_derived): D(S) is A(S), nothing is filtered.');

        new DecisionSpace($all, [$all[1], $all[2]], Theta::unavailable(DeckValues::NOT_DERIVED), self::rate($all));
    }

    public function testAnAvowedThetaRefusesAReorderedRetainedList(): void
    {
        $all = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('nothing is filtered');

        new DecisionSpace($all, array_reverse($all), Theta::unavailable(DeckValues::NOT_DERIVED), self::rate($all));
    }

    /** `07-5-1` §8 — vide est critique, un est forcé. */
    public function testCriticalAndForced(): void
    {
        $all = self::options();
        $empty = new DecisionSpace($all, [], self::theta(), self::rate($all));
        $one = new DecisionSpace($all, [$all[2]], self::theta(), self::rate($all));

        self::assertSame(0, $empty->flexibility());
        self::assertTrue($empty->isCritical());
        self::assertFalse($empty->isForced());
        self::assertSame(1, $one->flexibility());
        self::assertFalse($one->isCritical());
        self::assertTrue($one->isForced());

        $nothingOffered = new DecisionSpace([], [], Theta::unavailable(DeckValues::NOT_DERIVED), []);
        self::assertTrue($nothingOffered->isCritical());
    }

    /** `#trace` — deux constructions dans des ordres différents donnent le même tableau. */
    public function testTheTraceIsStable(): void
    {
        [$pass, $attack, $control] = self::options();
        $one = new DecisionSpace([$pass, $attack, $control], [$attack, $control], self::theta(), self::rate(
            [$pass, $attack, $control],
        ));
        $other = new DecisionSpace([$control, $pass, $attack], [$control, $attack], self::theta(), array_reverse(
            self::rate([$pass, $attack, $control]),
        ));

        self::assertSame($one->toArray(), $other->toArray());
        $trace = $one->toArray();
        self::assertSame(
            '["all","flexibility","pertinence","retained","retained_unrated","theta","theta_applied"]',
            json_encode(array_keys($trace)),
            'the keys of the trace are sorted',
        );
        $sorted = $trace['all'];
        sort($sorted, \SORT_STRING);
        self::assertSame($sorted, $trace['all']);
        self::assertSame(array_keys($trace['pertinence']), $sorted);
        self::assertSame(
            Term::unavailable('pertinence', 'importance_classes_not_derived')->toArray(),
            $trace['pertinence'][$pass->group->id()],
        );
        self::assertSame(Term::measured('pertinence', 6, PertinenceScale::PROVISIONAL)->toArray(), $trace['pertinence'][
            $attack->group->id()
        ]);
    }

    /** @return iterable<string, array{\Closure(): DecisionSpace, string}> */
    public static function refusals(): iterable
    {
        [$pass, $attack, $control] = self::options();
        $all = [$pass, $attack];
        yield 'retained not in all' => [
            static fn (): DecisionSpace => new DecisionSpace($all, [$control], self::theta(), self::rate($all)),
            'D(S) is a subset of A(S)',
        ];
        yield 'option twice in all' => [
            static fn (): DecisionSpace => new DecisionSpace([$pass, $attack, $pass], [], self::theta(), self::rate(
                $all,
            )),
            'An option appears once in A(S)',
        ];
        yield 'same group under two options' => [
            static fn (): DecisionSpace => new DecisionSpace(
                [$attack, new Option($attack->group, ['play:other'])],
                [],
                self::theta(),
                self::rate([$attack]),
            ),
            'is repeated',
        ];
        yield 'option twice in retained' => [
            static fn (): DecisionSpace => new DecisionSpace($all, [$attack, $attack], self::theta(), self::rate($all)),
            'An option appears once in D(S)',
        ];
        yield 'pertinence missing' => [
            static fn (): DecisionSpace => new DecisionSpace($all, [], self::theta(), self::rate([$attack])),
            'never omitted',
        ];
        yield 'pertinence of an option not offered' => [
            static fn (): DecisionSpace => new DecisionSpace($all, [], self::theta(), self::rate(self::options())),
            'is not offered',
        ];
    }

    #[DataProvider('refusals')]
    public function testRefusals(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }

    /** @return list<Option> passer, puis deux « jouer Charm » qui servent deux étapes (`Option.php#deux-etapes`) */
    private static function options(): array
    {
        return [
            new Option(OptionGroup::pass(), ['pass']),
            new Option(OptionGroup::playStep('attack', 'force_combat'), ['play:charm:1:a', 'play:charm:2:a']),
            new Option(OptionGroup::playStep('control', 'clear_battlefield'), ['play:charm:1:b']),
        ];
    }

    /**
     * Une pertinence par option : `pass` en aveu (2.11 ne sait pas), les autres mesurées.
     *
     * @param list<Option> $options
     *
     * @return array<string, Term>
     */
    private static function rate(array $options): array
    {
        $rated = [];
        foreach ($options as $option) {
            $rated[$option->group->id()] = $option->group->equals(OptionGroup::pass())
                ? Term::unavailable('pertinence', 'importance_classes_not_derived')
                : Term::measured('pertinence', 6, PertinenceScale::PROVISIONAL);
        }

        return $rated;
    }

    /** Un `θ` déclaré en fixture (⚖️ E3-2 : les valeurs déclarées n'existent qu'en test). */
    private static function theta(): Theta
    {
        $scale = PertinenceScale::provisional()->withBounds(self::BOUNDS);

        return Theta::fromTerm(Term::measured('theta', 5, PertinenceScale::PROVISIONAL), $scale);
    }
}

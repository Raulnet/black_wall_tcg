<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableType;
use App\Plugin\Riftbound\Service\Playbook\BoxCheck;
use App\Plugin\Riftbound\Service\Playbook\BoxRefusal;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Une précondition contre des cases d'information (task E2/2.5). Chaque cas du vocabulaire passe aux niveaux 1 et 2,
 * avec la case qu'il requiert ; les deux refus se testent sur la case requise ({@see PreconditionBoxChecker::checkBox()}),
 * et `hidden_at_level` sur une précondition RÉELLE depuis la task E3/1.10 : `flexibility`, une dérivée qui requiert
 * `own_hand` (`PreconditionVariable.php#derivees`), lue d'un Play v2 de fixture. Qu'aucune ne mène à `full_state` est
 * déjà tenu par `PreconditionVariableTest`, pas ici.
 */
final class PreconditionBoxCheckerTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../../Fixtures/Plays/v2/flexibility-gate.json';

    /** @return iterable<string, array{PreconditionVariable, InformationLevel}> */
    public static function variablesAtPlayLevels(): iterable
    {
        foreach (PreconditionVariable::cases() as $variable) {
            foreach ([InformationLevel::One, InformationLevel::Two] as $level) {
                yield $variable->value . ' @ ' . $level->value => [$variable, $level];
            }
        }
    }

    #[DataProvider('variablesAtPlayLevels')]
    public function test_every_variable_is_readable_at_levels_one_and_two(
        PreconditionVariable $variable,
        InformationLevel $level,
    ): void {
        $check = (new PreconditionBoxChecker())->check(
            self::precondition($variable),
            InformationBoxes::fromLevel($level, forPlay: true),
        );

        self::assertTrue($check->isReadable());
        self::assertSame($variable->box(), $check->box());
        self::assertNull($check->reason());
    }

    /**
     * Le test que les fiches E2/2.5 et E2/2.8 n'ont pas pu écrire : une précondition d'un Play v2 qui nomme
     * `flexibility`, sous des cases sans `own_hand`, est `hidden_at_level` ; au niveau 1 (qui coche `own_hand`), elle
     * se lit avec elle.
     */
    public function test_a_derived_variable_of_a_v2_play_is_hidden_without_own_hand_and_read_at_level_one(): void
    {
        $checker = new PreconditionBoxChecker();
        $flexibility = (new PlayReader())->read(self::FIXTURE)->steps[1]->preconditions[0];
        self::assertSame(PreconditionVariable::Flexibility, $flexibility->variable);

        $hidden = $checker->check(
            $flexibility,
            InformationBoxes::forPlay(InformationBox::OwnDecklist, InformationBox::PublicInformation),
        );
        $read = $checker->check($flexibility, InformationBoxes::fromLevel(InformationLevel::One, forPlay: true));

        self::assertEquals(BoxCheck::refused(BoxRefusal::HiddenAtLevel, InformationBox::OwnHand), $hidden);
        self::assertEquals(BoxCheck::readable(InformationBox::OwnHand), $read);
    }

    public function test_a_required_box_left_unchecked_is_hidden_at_level_and_named(): void
    {
        $check = (new PreconditionBoxChecker())->checkBox(
            InformationBox::OwnHand,
            InformationBoxes::forPlay(InformationBox::PublicInformation),
        );

        self::assertFalse($check->isReadable());
        self::assertSame(BoxRefusal::HiddenAtLevel, $check->reason());
        self::assertSame(InformationBox::OwnHand, $check->box());
    }

    public function test_a_level_two_box_is_refused_at_level_one_and_read_at_level_two(): void
    {
        $checker = new PreconditionBoxChecker();
        $one = $checker->checkBox(
            InformationBox::OpponentDecklist,
            InformationBoxes::fromLevel(InformationLevel::One, forPlay: true),
        );
        $two = $checker->checkBox(
            InformationBox::OpponentDecklist,
            InformationBoxes::fromLevel(InformationLevel::Two, forPlay: true),
        );

        self::assertEquals(BoxCheck::refused(BoxRefusal::HiddenAtLevel, InformationBox::OpponentDecklist), $one);
        self::assertEquals(BoxCheck::readable(InformationBox::OpponentDecklist), $two);
    }

    public function test_full_state_is_never_readable_even_when_an_analysis_set_checks_it(): void
    {
        $check = (new PreconditionBoxChecker())->checkBox(
            InformationBox::FullState,
            InformationBoxes::fromLevel(InformationLevel::Three, forPlay: false),
        );

        self::assertFalse($check->isReadable());
        self::assertSame(BoxRefusal::NeverReadable, $check->reason());
        self::assertSame(InformationBox::FullState, $check->box());
    }

    public function test_the_checker_is_pure(): void
    {
        $checker = new PreconditionBoxChecker();
        $precondition = self::precondition(PreconditionVariable::OpponentHandSize);
        $boxes = InformationBoxes::fromLevel(InformationLevel::One, forPlay: true);

        self::assertEquals($checker->check($precondition, $boxes), $checker->check($precondition, $boxes));
        self::assertEquals(
            (new PreconditionBoxChecker())->checkBox(InformationBox::OwnHand, InformationBoxes::forPlay()),
            $checker->checkBox(InformationBox::OwnHand, InformationBoxes::forPlay()),
        );
    }

    private static function precondition(PreconditionVariable $variable): Precondition
    {
        return VariableType::Integer === $variable->type()
            ? new Precondition($variable, PreconditionOperator::AtLeast, 1)
            : new Precondition($variable, PreconditionOperator::Equals, 'x');
    }
}

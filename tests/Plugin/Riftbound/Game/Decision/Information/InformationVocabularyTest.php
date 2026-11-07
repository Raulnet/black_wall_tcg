<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Information;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationFamily;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use PHPUnit\Framework\TestCase;

/**
 * Le vocabulaire des cases et ses préréglages, contre la table de la guideline §2.2 et de la fiche 1.4.
 */
final class InformationVocabularyTest extends TestCase
{
    /** Un enum qui grandit en silence est un vocabulaire qui change sans décision. */
    public function testThereAreExactlySevenBoxes(): void
    {
        // Par réflexion : `cases()` est connu de PHPStan au cas près, donc un compte dessus serait « toujours vrai ».
        self::assertCount(7, (new \ReflectionEnum(InformationBox::class))->getCases());
    }

    public function testEachBoxCarriesItsFamilyAndWhatItRequires(): void
    {
        $table = [
            'own_decklist' => ['information', []],
            'own_hand' => ['information', []],
            'public_information' => ['information', []],
            'opponent_decklist' => ['information', []],
            'seen_cards_count' => ['calcul', ['public_information']],
            'draw_probabilities' => ['calcul', ['own_decklist', 'seen_cards_count']],
            'full_state' => ['information', []],
        ];

        foreach (InformationBox::cases() as $box) {
            self::assertArrayHasKey($box->value, $table);
            [$family, $requires] = $table[$box->value];
            self::assertSame($family, $box->family()->value, $box->value);
            self::assertSame($requires, array_map(static fn (InformationBox $b): string => $b->value, $box->requires()));
        }
    }

    /** Seules les cases de calcul requièrent : une case d'information se lit telle quelle. */
    public function testOnlyCalculBoxesRequire(): void
    {
        foreach (InformationBox::cases() as $box) {
            self::assertSame($box->family() === InformationFamily::Calcul, $box->requires() !== [], $box->value);
        }
    }

    public function testPresetsHoldExactlyTheBoxesOfTheTable(): void
    {
        self::assertSame(
            ['own_decklist', 'own_hand', 'public_information'],
            self::values(InformationLevel::One),
        );
        self::assertSame(
            [
                'own_decklist', 'own_hand', 'public_information',
                'opponent_decklist', 'seen_cards_count', 'draw_probabilities',
            ],
            self::values(InformationLevel::Two),
        );
        self::assertSame(
            [
                'own_decklist', 'own_hand', 'public_information',
                'opponent_decklist', 'seen_cards_count', 'draw_probabilities', 'full_state',
            ],
            self::values(InformationLevel::Three),
        );
    }

    public function testEachLevelIncludesThePreviousOne(): void
    {
        $levels = [InformationLevel::One, InformationLevel::Two, InformationLevel::Three];

        for ($i = 1, $n = count($levels); $i < $n; ++$i) {
            $previous = $levels[$i - 1]->boxes();
            $current = $levels[$i]->boxes();
            self::assertSame([], array_values(array_diff(self::names($previous), self::names($current))));
            self::assertGreaterThan(count($previous), count($current));
        }
    }

    /** Toute case requise par une case d'un préréglage est dans ce préréglage. */
    public function testEveryPresetIsClosedUnderRequirement(): void
    {
        foreach (InformationLevel::cases() as $level) {
            $boxes = $level->boxes();
            foreach ($boxes as $box) {
                foreach ($box->requires() as $required) {
                    self::assertContains($required, $boxes, $level->name . ' / ' . $box->value);
                }
            }
        }
    }

    /** `full_state` n'appartient qu'au niveau 3. */
    public function testFullStateBelongsToLevelThreeOnly(): void
    {
        self::assertNotContains(InformationBox::FullState, InformationLevel::One->boxes());
        self::assertNotContains(InformationBox::FullState, InformationLevel::Two->boxes());
        self::assertContains(InformationBox::FullState, InformationLevel::Three->boxes());
    }

    /**
     * @return list<string>
     */
    private static function values(InformationLevel $level): array
    {
        return self::names($level->boxes());
    }

    /**
     * @param list<InformationBox> $boxes
     *
     * @return list<string>
     */
    private static function names(array $boxes): array
    {
        return array_map(static fn (InformationBox $b): string => $b->value, $boxes);
    }
}

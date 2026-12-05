<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckRamLimits;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRam;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamFit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The RAM Limits of a deck — cyberpunk E4/2.2, rules 3.20.3 to 3.20.5.2. The cards come from the tracked corpus, the
 * worked example from the rulebook itself, and every rule a verdict cites is read in the document.
 */
final class CyberpunkRamLimitsTest extends TestCase
{
    public function testTheReferenceDeckHasGreenFourAndYellowTwo(): void
    {
        $corpus = new TrackedCorpus();
        $list = (new CyberpunkDeckListParser())->parse($corpus->referenceDeck());
        $legends = [];
        foreach ($list->lines as $line) {
            if (CyberpunkDeckSection::Legends === $line->section) {
                $legends[] = $this->ram($corpus->card($line->displayName()));
            }
        }

        $limits = $this->service()->limits($legends);

        self::assertSame(['Red' => 0, 'Green' => 4, 'Blue' => 0, 'Yellow' => 2], $limits->toArray());
        self::assertSame(CyberpunkRamLimits::RULE_SUM, $limits->rule);
    }

    public function testEveryMainDeckCardOfTheReferenceDeckFits(): void
    {
        $corpus = new TrackedCorpus();
        $list = (new CyberpunkDeckListParser())->parse($corpus->referenceDeck());
        $limits = new CyberpunkDeckRamLimits(['Red' => 0, 'Green' => 4, 'Blue' => 0, 'Yellow' => 2]);

        $highest = 0;
        foreach ($list->lines as $line) {
            if (CyberpunkDeckSection::Main !== $line->section) {
                continue;
            }
            $card = $corpus->card($line->displayName());
            $verdict = $this->service()->check($limits, CyberpunkColor::from($card['color']), $card['ram']);
            self::assertSame(CyberpunkRamFit::Within, $verdict->fit, $line->displayName());
            $highest = max($highest, (int) $verdict->ram);
        }
        self::assertSame(3, $highest);
    }

    /**
     * The EXAMPLE printed under 3.20.5.1, read in the document: its three Legends with their RAM, and the limits it
     * announces — the service must find the same.
     */
    public function testTheRulebookExampleUnder32051(): void
    {
        $example = (new TrackedCorpus())->ruleFollowing('3.20.5.1');
        $ram = '/\((\d+) (Red|Green|Blue|Yellow) RAM\)/';
        self::assertSame(3, preg_match_all($ram, $example, $legends, PREG_SET_ORDER));
        $limit = '/RAM Limit of \((\d+) Red, (\d+) Green, (\d+) Blue, and (\d+) Yellow\)/';
        self::assertSame(1, preg_match($limit, $example, $announced));

        $limits = $this->service()->limits(array_map(
            static fn (array $legend): CyberpunkRam
                => new CyberpunkRam(CyberpunkColor::from($legend[2]), (int) $legend[1]),
            $legends,
        ));

        self::assertSame(
            array_combine(['Red', 'Green', 'Blue', 'Yellow'], array_map('intval', array_slice($announced, 1))),
            $limits->toArray(),
        );
    }

    /**
     * @return iterable<string, array{list<string>, array<string, int>}>
     */
    public static function trios(): iterable
    {
        yield 'no Legend: 0 in all four colors (3.20.4)' => [
            [],
            ['Red' => 0, 'Green' => 0, 'Blue' => 0, 'Yellow' => 0],
        ];
        yield 'one Legend' => [['Padre: Man of the Cross'], ['Red' => 0, 'Green' => 2, 'Blue' => 0, 'Yellow' => 0]];
        yield 'two Legends of two colors' => [
            ['Padre: Man of the Cross', 'V: Streetkid'],
            ['Red' => 2, 'Green' => 2, 'Blue' => 0, 'Yellow' => 0],
        ];
        yield 'a Legend without RAM adds nothing' => [
            ['Rebecca: Having a Moment', 'V: Streetkid'],
            ['Red' => 2, 'Green' => 0, 'Blue' => 0, 'Yellow' => 0],
        ];
        yield 'the two Legends without RAM' => [
            ['Rebecca: Having a Moment', 'David Martinez: Built Different'],
            ['Red' => 0, 'Green' => 0, 'Blue' => 0, 'Yellow' => 0],
        ];
        yield 'three of one color' => [
            [
                'Padre: Man of the Cross',
                'Hanako Arasaka: Daughter of the Emperor',
                'Saburo Arasaka: Stubborn Patriarch',
            ],
            ['Red' => 0, 'Green' => 6, 'Blue' => 0, 'Yellow' => 0],
        ];
    }

    /**
     * @param list<string>       $names
     * @param array<string, int> $expected
     */
    #[DataProvider('trios')]
    public function testLimitsOfZeroToThreeLegends(array $names, array $expected): void
    {
        $corpus = new TrackedCorpus();
        $rams = array_map(fn (string $name): ?CyberpunkRam => $this->ram($corpus->card($name)), $names);

        self::assertSame($expected, $this->service()->limits($rams)->toArray());
    }

    public function testTheTwoLegendsWithoutRamAreTheOnesTheCorpusHas(): void
    {
        $names = array_column(array_filter(
            (new TrackedCorpus())->all(),
            static fn (array $card): bool => 'Legend' === $card['card_type'] && null === $card['ram'],
        ), 'display_name');

        self::assertSame(['David Martinez: Built Different', 'Rebecca: Having a Moment'], $names);
    }

    public function testACardAtItsLimitFitsAndOneAboveDoesNot(): void
    {
        $limits = $this->service()->limits([new CyberpunkRam(CyberpunkColor::Green, 2)]);

        $at = $this->service()->check($limits, CyberpunkColor::Green, 2);
        $above = $this->service()->check($limits, CyberpunkColor::Green, 3);
        $otherColor = $this->service()->check($limits, CyberpunkColor::Red, 1);

        self::assertSame([CyberpunkRamFit::Within, 2, 2, true], [$at->fit, $at->ram, $at->limit, $at->admitted()]);
        self::assertSame(
            [CyberpunkRamFit::Over, 3, 2, false],
            [$above->fit, $above->ram, $above->limit, $above->admitted()],
        );
        self::assertSame([CyberpunkRamFit::Over, 0], [$otherColor->fit, $otherColor->limit]);
        self::assertSame(CyberpunkRamLimits::RULE_FIT, $above->rule);
    }

    /**
     * Guts prints no RAM: said as such, and admitted under the delivered reading of the E4/2.2 ⚖️.
     */
    public function testACardWithoutRamIsSaidSoAndAdmitted(): void
    {
        $guts = (new TrackedCorpus())->card("Guts: Rebecca's Carnage");
        self::assertNull($guts['ram']);

        $verdict = $this->service()->check(
            $this->service()->limits([]),
            CyberpunkColor::from($guts['color']),
            $guts['ram'],
        );

        self::assertSame(
            [CyberpunkRamFit::NoRam, null, 0, true],
            [$verdict->fit, $verdict->ram, $verdict->limit, $verdict->admitted()],
        );
    }

    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();

        self::assertStringContainsString('0 in all colors', (string) $corpus->rule(CyberpunkRamLimits::RULE_DEFAULT));
        self::assertStringContainsString('sum of its Legends', (string) $corpus->rule(CyberpunkRamLimits::RULE_SUM));
        self::assertStringContainsString('less than or equal', (string) $corpus->rule(CyberpunkRamLimits::RULE_FIT));
    }

    public function testEveryCorpusColorIsOneOfTheFour(): void
    {
        $unknown = array_filter(
            array_unique(array_column((new TrackedCorpus())->all(), 'color')),
            static fn (string $c): bool => null === CyberpunkColor::tryFrom($c),
        );

        self::assertSame([], $unknown);
    }

    public function testARamValueIsNeverNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CyberpunkRam(CyberpunkColor::Red, -1);
    }

    /**
     * @param array{color: string, ram: ?int} $card
     */
    private function ram(array $card): ?CyberpunkRam
    {
        return null === $card['ram'] ? null : new CyberpunkRam(CyberpunkColor::from($card['color']), $card['ram']);
    }

    private function service(): CyberpunkRamLimits
    {
        return new CyberpunkRamLimits();
    }
}

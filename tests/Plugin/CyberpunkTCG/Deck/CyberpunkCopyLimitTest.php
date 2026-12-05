<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyEntry;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyLimit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyViolation;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection as Section;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The copy rules — cyberpunk E4/2.3: three copies by name and subtitle (7.3.3), no two Legends of the same name
 * (7.3.1, 3.9.4, 3.9.3), and the survey of 7.3.5. The cards come from the tracked corpus; every rule cited is read in
 * the rulebook.
 */
final class CyberpunkCopyLimitTest extends TestCase
{
    public function testTheReferenceDeckBreaksNoCopyRule(): void
    {
        $list = (new CyberpunkDeckListParser())->parse((new TrackedCorpus())->referenceDeck());
        $entries = array_map(
            static fn ($line): CyberpunkCopyEntry
                => new CyberpunkCopyEntry($line->section, $line->name, $line->subtitle, $line->quantity),
            $list->lines,
        );

        self::assertSame([], (new CyberpunkCopyLimit())->check($entries));
    }

    public function testThreeCopiesAreAllowedAndFourAreNot(): void
    {
        $three = $this->check([$this->entry(Section::Main, 'Corpo Security', 3)]);
        $four = $this->check([$this->entry(Section::Main, 'Corpo Security', 4)]);

        self::assertSame([], $three);
        self::assertSame([['7.3.3', 'Corpo Security', 4, 3]], $this->summary($four));
    }

    /**
     * Two printings of the same card (its retail and beta numbers in the corpus) are two lines with the same name and
     * subtitle: the service never sees a number, so they are counted together.
     */
    public function testTwoPrintingsOfTheSameCardAreCountedTogether(): void
    {
        $card = (new TrackedCorpus())->card('Sandayu Oda: Hanako\'s Guardian');
        self::assertGreaterThan(1, count($card['printings']));

        $violations = $this->check([
            new CyberpunkCopyEntry(Section::Main, $card['name'], $card['subname'], 2),
            new CyberpunkCopyEntry(Section::Main, $card['name'], $card['subname'], 2),
        ]);

        self::assertSame([['7.3.3', 'Sandayu Oda: Hanako\'s Guardian', 4, 3]], $this->summary($violations));
    }

    public function testTheSameNameWithAnotherSubtitleIsAnotherCard(): void
    {
        // 3.10.2 — Goro Takemura: Losing His Way (a Unit) and the Legends of that name are different cards.
        $violations = $this->check([
            $this->entry(Section::Main, 'Goro Takemura: Losing His Way', 3),
            $this->entry(Section::Main, 'Goro Takemura: Hands Unclean', 1),
        ]);

        self::assertSame([], $violations);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function homonymLegends(): iterable
    {
        yield 'Goro Takemura' => [['Goro Takemura: Hands Unclean', 'Goro Takemura: Vengeful Bodyguard']];
        yield 'Jackie Welles' => [['Jackie Welles: Mama\'s Favorite', 'Jackie Welles: Pour One Out For Me']];
        yield 'V' => [['V: Corporate Exile', 'V: Streetkid']];
    }

    /**
     * @param list<string> $displayNames
     */
    #[DataProvider('homonymLegends')]
    public function testTwoLegendsOfTheSameNameAreRefused(array $displayNames): void
    {
        $corpus = new TrackedCorpus();
        $entries = [];
        foreach ($displayNames as $displayName) {
            $card = $corpus->card($displayName);
            self::assertSame('Legend', $card['card_type']);
            $entries[] = new CyberpunkCopyEntry(Section::Legends, $card['name'], $card['subname'], 1);
        }
        $entries[] = $this->entry(Section::Legends, 'Padre: Man of the Cross', 1);

        $violations = $this->check($entries);

        $name = $corpus->card($displayNames[0])['name'];
        self::assertSame([['7.3.1', $name, 2, 1]], $this->summary($violations));
        self::assertSame($displayNames, $violations[0]->cards);
        self::assertStringContainsString('rule 7.3.1', $violations[0]->message());
    }

    public function testTheSameLegendTwiceSharesItsName(): void
    {
        $violations = $this->check([$this->entry(Section::Legends, 'Padre: Man of the Cross', 2)]);

        self::assertSame([['7.3.1', 'Padre', 2, 1]], $this->summary($violations));
    }

    public function testALegendAndAUnitOfTheSameNameAreAllowed(): void
    {
        // 7.3.1 speaks of Legends only: V: Roamer of the Badlands is a Unit.
        $violations = $this->check([
            $this->entry(Section::Legends, 'V: Streetkid', 1),
            $this->entry(Section::Main, 'V: Roamer of the Badlands', 3),
        ]);

        self::assertSame([], $violations);
    }

    public function testANameWithAnAmpersandCarriesThreeNames(): void
    {
        // 3.9.3's own example: « Pilar & Rebecca » is named « Pilar », « Rebecca » and « Pilar & Rebecca ».
        $violations = $this->check([
            $this->entry(Section::Legends, 'Pilar & Rebecca: Runs in the Family', 1),
            $this->entry(Section::Legends, 'Rebecca: Having a Moment', 1),
        ]);

        self::assertSame([['7.3.1', 'Rebecca', 2, 1]], $this->summary($violations));
    }

    /**
     * Reading A of the E4/2.3 ⚖️, delivered: the sideboard's copies add to the main deck's, three in all.
     */
    public function testTheSideboardCountsWithTheMainDeck(): void
    {
        $violations = $this->check([
            $this->entry(Section::Main, 'Corpo Security', 2),
            $this->entry(Section::Sideboard, 'Corpo Security', 2),
        ]);

        self::assertSame([['7.3.3', 'Corpo Security', 4, 3]], $this->summary($violations));
    }

    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();

        self::assertStringContainsString('three (3) copies', (string) $corpus->rule(CyberpunkCopyLimit::RULE_COPIES));
        self::assertStringContainsString('same name', (string) $corpus->rule(CyberpunkCopyLimit::RULE_LEGEND_NAMES));
        self::assertStringContainsString('not part of its name', (string) $corpus->rule('3.9.4'));
        self::assertStringContainsString('ampersand', (string) $corpus->rule('3.9.3'));
    }

    /**
     * The survey of 7.3.5: no card of the tracked corpus prints a restriction or an exception to the deck
     * requirements. A Set that adds one turns this red, and the card then goes into a tracked list of the plugin.
     */
    public function testNoCardOfTheCorpusPrintsADeckRequirementException(): void
    {
        $pattern = '/copies of|your (?:main )?deck (?:may|can|must) (?:include|contain)|RAM Limit|deck requirement/i';
        $cards = (new TrackedCorpus())->all();
        $found = array_column(array_filter(
            $cards,
            static fn (array $card): bool => 1 === preg_match($pattern, (string) $card['official_rules_text_en']),
        ), 'display_name');

        self::assertSame([], $found);
        // The pattern reads real text: 151 of the 154 cards print some.
        self::assertCount(151, array_filter($cards, static fn (array $card): bool
            => '' !== (string) $card['official_rules_text_en']));
    }

    /**
     * @param list<CyberpunkCopyEntry> $entries
     *
     * @return list<CyberpunkCopyViolation>
     */
    private function check(array $entries): array
    {
        return (new CyberpunkCopyLimit())->check($entries);
    }

    private function entry(Section $section, string $displayName, int $quantity): CyberpunkCopyEntry
    {
        $parts = explode(': ', $displayName, 2);

        return new CyberpunkCopyEntry($section, $parts[0], $parts[1] ?? null, $quantity);
    }

    /**
     * @param list<CyberpunkCopyViolation> $violations
     *
     * @return list<array{string, string, int, int}>
     */
    private function summary(array $violations): array
    {
        return array_map(
            static fn (CyberpunkCopyViolation $v): array => [$v->rule, $v->key, $v->count, $v->limit],
            $violations,
        );
    }
}

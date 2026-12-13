<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Ability\UnreadableAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Tests\Plugin\CyberpunkTCG\Game\Ability\HandAbilities;
use PHPUnit\Framework\TestCase;

/**
 * What the text prints, read from the CardAst since cyberpunk E8/1.6 — and EXACTLY what the palier B read from the
 * English text (E8/2.5 to 2.9), card by card on the whole corpus: the patterns of those fiches are kept here as the
 * oracle, and nowhere else.
 */
final class AbilityCharacteristicsTest extends TestCase
{
    /** The readings of the palier B, word for word (`CorpusCharacteristics`, `Trigger::printedIn()` until E8/1.6). */
    private const array ORACLE = [
        'call' => '/\{call\}/i',
        'play' => '/\{play\}/i',
        'attack' => '/\{attack\}/i',
        'defeated' => '/\{defeated\}/i',
        'fight_won' => '/this unit wins a fight/i',
        'fight_lost' => '/this unit loses a fight/i',
        'steals' => '/this unit steals (?!a gig)/i',
        'steals_a_gig' => '/this unit steals a gig/i',
    ];

    /**
     * What the oracle reads that the card does not print as a trigger: Wired Reaver's « (This Unit steals a Gig…) » is
     * the reminder of `[BREACH]`, a term the rulebook does not define yet (ADR 0805), on a line the CardAst leaves
     * unread (cyberpunk E1/1.7).
     */
    private const array ORACLE_MISREADS = ['wired-reaver' => ['steals_a_gig']];

    /**
     * The eight cards whose text is only reminders or ambiance (`equip_reminder`, `flavour`…): no line of ability, so
     * no text to skip — `effectText` false since E8/2.13 (`mantis-blades`, whose equip reminder was counted `equip`).
     */
    public const array WITHOUT_ABILITY = [
        'animals-wrecker', 'david-martinez-built-different', 'emergency-atlus', 'guts-rebecca-s-carnage',
        'mantis-blades', 'psycho-squad', 'rebecca-having-a-moment', 'rockn-rockerboy',
    ];

    public function test_the_cardast_reads_on_every_card_what_the_text_read(): void
    {
        $cards = Corpus::cards();
        $decoded = json_decode((string) file_get_contents(Corpus::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        foreach ((array) $decoded['cards'] as $entry) {
            $entry = (array) $entry;
            $text = (string) ($entry['official_rules_text_en'] ?? '');
            $read = $cards->characteristics((string) $entry['slug']);
            $oracle = array_map(static fn (string $pattern): bool => 1 === preg_match($pattern, $text), self::ORACLE);
            $triggers = array_map(static fn (Trigger $one): string => $one->value, $read->triggers);
            $printed = array_values(array_diff(
                array_keys(array_filter(array_slice($oracle, 2))),
                self::ORACLE_MISREADS[$entry['slug']] ?? [],
            ));
            self::assertSame(
                ['' !== trim($text) && !\in_array($entry['slug'], self::WITHOUT_ABILITY, true), $oracle['call'], $oracle['play'], $printed],
                [$read->effectText, $read->call, $read->play, $triggers],
                (string) $entry['slug'],
            );
        }
    }

    public function test_a_hand_written_reader_serves_the_text_of_a_card(): void
    {
        $corpus = TrackedPrintedCorpus::fromArray(['cards' => [
            ['slug' => 'hand-unit', 'name' => 'Hand Unit', 'card_type' => 'Unit', 'cost' => 2, 'power' => 3],
        ]]);
        $abilities = new HandAbilities(['hand-unit' => HandAbilities::card('hand-unit', [
            HandAbilities::line(0, LineGenre::Triggered, ['play']),
            HandAbilities::line(1, LineGenre::Triggered, ['attack', 'defeated']),
            HandAbilities::line(2, LineGenre::Flavour),
        ])]);
        $read = (new AbilityCharacteristics($corpus, $abilities))->characteristics('hand-unit');

        self::assertSame([true, false, true, [Trigger::Attack, Trigger::Defeated], 3], [
            $read->effectText, $read->call, $read->play, $read->triggers, $read->power,
        ]);
    }

    public function test_a_card_without_artifact_throws_naming_it(): void
    {
        $corpus = TrackedPrintedCorpus::fromArray(['cards' => [
            ['slug' => 'hand-unit', 'name' => 'Hand Unit', 'card_type' => 'Unit', 'cost' => 2, 'power' => 3],
        ]]);

        $this->expectException(UnreadableAbilities::class);
        $this->expectExceptionMessage('hand-unit');
        (new AbilityCharacteristics($corpus, new HandAbilities([])))->characteristics('hand-unit');
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Values;

use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\Command\CyberpunkValuesCardsCommand;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Values\CardConversions;
use App\Plugin\CyberpunkTCG\Values\StepFacts;
use PHPUnit\Framework\TestCase;

/**
 * **The cards tied to a rule default, and their conversions** (cyberpunk E16/2.2), derived from the tracked export: the
 * table and the artifact hold to their schemas, three cards are read move by move, and what is not read is named.
 */
final class CardConversionsTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../..';

    /** @var array<string, mixed>|null */
    private static ?array $artifact = null;

    public function testTheSchemasUseOnlyTheKeywordsTheirValidatorChecks(): void
    {
        foreach (['ValueMarks', 'CardConversions'] as $schema) {
            self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema($schema)), $schema);
        }
    }

    public function testTheMarksValidateTheirSchemaAndPointToDeclaredValues(): void
    {
        $marks = self::json(CyberpunkValuesCardsCommand::MARKS);
        $schema = self::schema('ValueMarks');
        self::assertSame([], CyberpunkJsonSchema::validate($marks, $schema));
        self::assertSame(StepFacts::NAMES, array_keys($schema['$defs']['Facts']['properties']));

        $ids = array_column($marks['marks'], 'id');
        self::assertSame($ids, array_values(array_unique($ids)));
        $declared = self::json(CyberpunkValuesCardsCommand::VALUES);
        $moves = array_merge(...array_column($marks['marks'], 'moves'));
        self::assertSame([], array_diff(array_column($marks['marks'], 'default'), array_column($declared['defaults'], 'id')));
        self::assertSame([], array_diff(array_column($moves, 'value'), array_column($declared['values'], 'id')));
        self::assertSame([], array_diff(array_column($moves, 'rate'), array_column($declared['rates'], 'id')));
        foreach ($marks['marks'] as $mark) {
            self::assertSame(isset($mark['default']), isset($mark['how']), $mark['id']);
            self::assertTrue(isset($mark['default']) || isset($mark['moves']), $mark['id'].' says nothing');
        }

        $marks['marks'][0]['when']['colour'] = ['red'];
        self::assertNotSame([], CyberpunkJsonSchema::validate($marks, $schema), 'an unknown fact');
    }

    public function testEveryCardPassesAndTheArtifactValidatesItsSchema(): void
    {
        $artifact = self::artifact();
        $cards = array_column(self::json(NativeCards::EXPORT)['cards'], 'printed');

        self::assertSame([], CyberpunkJsonSchema::validate($artifact, self::schema('CardConversions')));
        self::assertSame(array_column($cards, 'slug'), array_column($artifact['cards'], 'card'));
        self::assertCount(156, $artifact['cards']);
        self::assertSame([], $artifact['idleMarks'], 'a mark no card meets');
        $counts = $artifact['counts'];
        self::assertSame($counts['cards'], $counts['filed'] + $counts['unfiled'] + $counts['withoutText']);
        self::assertSame(
            array_column(self::json(CyberpunkValuesCardsCommand::VALUES)['defaults'], 'id'),
            array_column($artifact['defaults'], 'default'),
            'a default no card modulates is there all the same',
        );
    }

    public function testTheTwoLinesTheCompilerDoesNotReadAreNamed(): void
    {
        $unread = [];
        foreach (self::artifact()['cards'] as $card) {
            foreach ($card['unread'] ?? [] as $line) {
                $unread[$card['card']] = strtok($line['text'], ']').']';
            }
        }

        self::assertSame(['wired-reaver' => '[BREACH]', 'zhuo-maine-s-answer' => '[CHROME 2]'], $unread);
    }

    public function testBootlegBlackSapphireShowSellsFromTheDeckThenDrawsUnderACondition(): void
    {
        $card = self::card('bootleg-black-sapphire-show');
        $condition = 'you control a Gig with an even value and a Gig with an odd value';

        self::assertSame(['sell_for_turn', 'empty_deck_loses', 'draw_for_turn'], self::defaultsOf($card));
        self::assertSame([
            'played: you lose 5 eddies once',
            'played: you lose 1 hand once',
            'sold: you lose 1 hand once @card_to_eddie',
            'sold: you gain 1 eddies each_turn @card_to_eddie',
            '0: you lose 1 deck once',
            '0: you gain 1 eddies each_turn value_resource @card_to_eddie',
            '1: you lose 2 deck once ?condition',
            '1: you gain 2 hand once value_card ?condition',
        ], self::moves($card));
        self::assertSame($condition, $card['conversions'][3]['moves'][1]['contingent'][0]['text']);
        self::assertSame([
            ['value' => 'value_resource', 'who' => 'you', 'direction' => 'up', 'lines' => [0], 'contingent' => false],
            ['value' => 'value_card', 'who' => 'you', 'direction' => 'up', 'lines' => [1], 'contingent' => true],
        ], $card['values']);
    }

    public function testDexterDeshawnChoosesBetweenPowerAndACard(): void
    {
        $card = self::card('dexter-deshawn-off-the-grid');
        $moves = self::moves($card);

        self::assertContains('0: you gain 2 power this_turn value_power ?choice', $moves);
        self::assertContains('0: you gain 1 hand once value_card ?choice', $moves);
        self::assertContains('0: you lose 1 deck once ?choice', $moves);
        self::assertCount(1, preg_grep('/^\d+: you lose 1 eddies once value_resource @spent_card_to_eddies$/', $moves) ?: []);
        self::assertEqualsCanonicalizing(['unit_power', 'draw_for_turn', 'empty_deck_loses', 'gig_value'], self::defaultsOf($card));
    }

    public function testWakakoOkadaLowersARivalOrDraws(): void
    {
        $card = self::card('wakako-okada-peace-and-harmony');
        $moves = self::moves($card);

        self::assertCount(1, preg_grep('/^0: rival lose 2 power this_turn value_power \?choice/', $moves) ?: []);
        self::assertContains('0: you gain 1 hand once value_card ?choice', $moves);
        self::assertCount(1, preg_grep('/^\d+: you lose 1 eddies once value_resource @spent_card_to_eddies$/', $moves) ?: []);
        self::assertEqualsCanonicalizing(['unit_power', 'draw_for_turn', 'empty_deck_loses', 'gig_value'], self::defaultsOf($card));
    }

    public function testAFloorIsNotReadAsANumber(): void
    {
        $readied = array_values(array_filter(
            self::card('panam-palmer-nomad-cavalry')['conversions'],
            static fn (array $conversion): bool => 1 === ($conversion['line'] ?? null),
        ))[0]['moves'][0];

        self::assertNull($readied['amount'], '« 5 or more » is no amount');
        self::assertStringContainsString('5 or more', $readied['of']);
    }

    public function testAVerbNoMarkKnowsIsPublishedAndTiesTheCardToNothing(): void
    {
        $export = self::json(NativeCards::EXPORT);
        $export['cards'] = array_values(array_filter(
            $export['cards'],
            static fn (array $card): bool => 'kiroshi-optics' === $card['printed']['slug'],
        ));
        $artifact = self::derive($export);

        self::assertSame(['kiroshi-optics'], $artifact['unfiled']);
        self::assertSame('look_at', $artifact['cards'][0]['unmatched'][0]['verb']);
        self::assertNotSame([], $artifact['idleMarks']);
    }

    /**
     * Each move in one line: what makes it happen, who, how much, how long, the value, `@` the rate, `?` what it hangs on.
     *
     * @param array<string, mixed> $card
     *
     * @return list<string>
     */
    private static function moves(array $card): array
    {
        $moves = [];
        foreach ($card['conversions'] as $conversion) {
            foreach ($conversion['moves'] as $move) {
                $moves[] = ($conversion['line'] ?? $conversion['on']['kind']).': '.implode(' ', array_filter([
                    $move['who'], $move['direction'], (string) $move['amount'], $move['resource'], $move['lasts'],
                    $move['value'] ?? '',
                    isset($move['rate']) ? '@'.$move['rate'] : '',
                    isset($move['contingent']) ? '?'.implode('+', array_column($move['contingent'], 'kind')) : '',
                ]));
            }
        }

        return $moves;
    }

    /**
     * @param array<string, mixed> $card
     *
     * @return list<string>
     */
    private static function defaultsOf(array $card): array
    {
        return array_values(array_unique(array_column($card['defaults'], 'default')));
    }

    /** @return array<string, mixed> */
    private static function card(string $slug): array
    {
        return array_column(self::artifact()['cards'], null, 'card')[$slug];
    }

    /** @return array<string, mixed> */
    private static function artifact(): array
    {
        return self::$artifact ??= self::derive(self::json(NativeCards::EXPORT));
    }

    /**
     * @param array<string, mixed> $export
     *
     * @return array<string, mixed>
     */
    private static function derive(array $export): array
    {
        $marks = self::json(CyberpunkValuesCardsCommand::MARKS);

        return (new CardConversions($marks, self::json(CyberpunkValuesCardsCommand::VALUES)))->derive($export);
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json(CyberpunkValuesCardsCommand::SCHEMAS.$name.'.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        return json_decode((string) file_get_contents(self::ROOT.'/'.$path), true, 512, \JSON_THROW_ON_ERROR);
    }
}

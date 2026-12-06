<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceDescriptionPhrase;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A composed description read back in English — one-piece E8/3.1: the remark of 2.3 (« type:Elbaph type ») answered.
 */
final class OnePieceDescriptionPhraseTest extends TestCase
{
    private OnePieceDescriptionPhrase $phrase;

    protected function setUp(): void
    {
        $this->phrase = new OnePieceDescriptionPhrase(new OnePieceKeywordDictionary(
            __DIR__ . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json',
        ));
    }

    /** @return array<string, array{string, string}> */
    public static function descriptions(): array
    {
        return [
            'type card' => ['card|type:Elbaph', '{Elbaph} type card'],
            'bound' => ['character|cost:or_less:3', 'Character with a cost of 3 or less'],
            'type, bound, other than' => [
                'character_card|cost:or_less:5&other_than:Kuzan&type:Blackbeard Pirates',
                '{Blackbeard Pirates} type Character card with a cost of 5 or less other than [Kuzan]',
            ],
            'colour in English' => ['card|color:noir', 'black card'],
            'attribute in English, keyword negated' => [
                'character|!has_keyword:blocker&attribute:sagesse',
                '<Wisdom> attribute Character without [Blocker]',
            ],
            'two « with » joined' => [
                'character_card|has_keyword:trigger&power:or_less:6000',
                'Character card with [Trigger] and 6000 power or less',
            ],
            'base power, equal' => ['character|base_power:equal:4000', 'Character with 4000 base power'],
            'a name alone has no noun' => ['|name:King|Queen|Jack', '[King] or [Queen] or [Jack]'],
            'an alternative' => [
                'character|any(name:Monkey.D.Luffy|type_including:Whitebeard Pirates)&power:or_more:8000',
                'Character ([Monkey.D.Luffy] or a type including "Whitebeard Pirates") with 8000 power or more',
            ],
            'an unknown filter is kept' => ['card|counter_symbol:x', 'card (counter_symbol: x)'],
        ];
    }

    #[DataProvider('descriptions')]
    public function test_a_description_reads_as_a_card_prints_it(string $description, string $expected): void
    {
        self::assertSame($expected, $this->phrase->description($description));
    }

    public function test_a_leader_leaf_alone(): void
    {
        self::assertSame('{Kid Pirates} type', $this->phrase->token('type:Kid Pirates'));
        self::assertSame('multicolored', $this->phrase->token('multicolored'));
        self::assertSame('[Nico Robin]', $this->phrase->token('name:Nico Robin'));
    }
}

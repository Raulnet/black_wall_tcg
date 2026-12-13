<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Ability;

use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Ability\UnreadableAbilities;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * The reader of the engine on the CardAst artifacts (cyberpunk E8/1.6): what it serves of a card, and how it refuses
 * an artifact it cannot read — never by compiling it.
 */
final class KnowledgeAbilitiesTest extends TestCase
{
    private const string ARTIFACTS = Corpus::ROOT . '/src/Plugin/CyberpunkTCG/Resources/Knowledge/CardAst';

    public function test_a_gear_line_is_served_with_its_genre_bearer_trigger_and_effects(): void
    {
        $card = KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG')->abilities('gorilla-arms');

        self::assertSame(['gorilla-arms', 'Gear'], [$card->card, $card->type]);
        self::assertContains('welcometonightcityretail', $card->sets);
        self::assertSame([LineGenre::EquipReminder, LineGenre::Triggered], array_map(
            static fn ($line): LineGenre => $line->genre,
            $card->lines,
        ));
        self::assertCount(1, $card->abilityLines());
        $line = $card->lines[1];
        self::assertSame(['equipped_card', '4.11.3', 'this_unit'], [
            $line->bearer?->by, $line->bearer?->rule, $line->bearer?->because,
        ]);
        $trigger = $line->ability?->triggers[0];
        self::assertSame(['first_time_each_turn', ['steal'], true], [
            $trigger?->timing, $trigger?->eventVerbs(), $trigger?->byItself(),
        ]);
        $effect = $line->ability?->effects[0];
        self::assertSame([EffectKind::Instruction, 'steal'], [$effect?->kind, $effect?->verb]);
        self::assertSame(
            ['event:steal', 'genre:triggered', 'trigger:first_time_each_turn', 'verb:steal'],
            self::names($line->carries),
        );
        self::assertFalse($line->unparsed);
    }

    public function test_a_choice_and_its_options_are_walked(): void
    {
        $card = KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG')->abilities('pyramid-song');
        $effects = $card->lines[0]->ability->effects ?? [];

        self::assertSame([EffectKind::Choice, EffectKind::Choice], [$effects[0]->kind, $effects[1]->kind]);
        self::assertSame(['give', 'bottom_deck'], [$effects[0]->options[0][0]->verb, $effects[0]->options[1][0]->verb]);
        self::assertSame('instead', $effects[1]->link);
        self::assertContains('node:choice', self::names($card->lines[0]->carries));
        self::assertContains('duration:this_turn', self::names($card->lines[0]->carries));
    }

    public function test_an_absent_artifact_throws_naming_the_card_and_the_command(): void
    {
        $reader = new KnowledgeAbilities(sys_get_temp_dir() . '/no-cardast-' . bin2hex(random_bytes(4)));

        $this->expectException(UnreadableAbilities::class);
        $this->expectExceptionMessageMatches('/card gorilla-arms .*no artifact at .*cyberpunk:ast:generate/');
        $reader->abilities('gorilla-arms');
    }

    public function test_an_artifact_of_an_unknown_schema_throws_naming_it(): void
    {
        $artifact = self::artifact('gorilla-arms');
        $artifact['schemaVersion'] = '1.5';

        $this->expectException(UnreadableAbilities::class);
        $this->expectExceptionMessage('gorilla-arms cannot be read: its schema is 1.5, the engine reads 1.6');
        new ArtifactAbilities(['gorilla-arms' => $artifact]);
    }

    public function test_an_artifact_of_another_card_or_with_an_unknown_genre_throws(): void
    {
        $artifact = self::artifact('gorilla-arms');
        $artifact['lines'][1]['genre'] = 'static';
        try {
            new ArtifactAbilities(['gorilla-arms' => $artifact]);
            self::fail('an unknown genre is read');
        } catch (UnreadableAbilities $refused) {
            self::assertStringContainsString('« static » is not a genre of a line', $refused->getMessage());
        }

        $this->expectExceptionMessage('its artifact is not this card\'s');
        new ArtifactAbilities(['satori-sword-of-saburo' => self::artifact('gorilla-arms')]);
    }

    public function test_every_card_of_the_corpus_reads_and_counts_its_lines(): void
    {
        $reader = KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
        $decoded = json_decode((string) file_get_contents(Corpus::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $lines = 0;
        $abilities = 0;
        foreach ((array) $decoded['cards'] as $entry) {
            $card = $reader->abilities((string) ((array) $entry)['slug']);
            $lines += \count($card->lines);
            $abilities += \count($card->abilityLines());
        }

        self::assertSame([156, 233, 203], [\count((array) $decoded['cards']), $lines, $abilities]);
    }

    /** @return array<string, mixed> */
    private static function artifact(string $slug): array
    {
        $artifact = json_decode((string) file_get_contents(self::ARTIFACTS . '/' . $slug . '.json'), true);
        self::assertIsArray($artifact);

        /** @var array<string, mixed> */
        return $artifact;
    }

    /**
     * @param list<\App\Plugin\CyberpunkTCG\Game\Ability\Capability> $capabilities
     *
     * @return list<string>
     */
    private static function names(array $capabilities): array
    {
        return array_map(static fn ($one): string => $one->name(), $capabilities);
    }
}

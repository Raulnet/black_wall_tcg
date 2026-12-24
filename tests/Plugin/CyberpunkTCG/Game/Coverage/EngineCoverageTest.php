<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Coverage;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Bearer;
use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Coverage\LineVerdict;
use App\Plugin\CyberpunkTCG\Game\Coverage\SkipCause;
use App\Tests\Plugin\CyberpunkTCG\Game\Ability\HandAbilities;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/** The register of the engine (cyberpunk E8/1.6): derived from what a line carries and what the code executes. */
final class EngineCoverageTest extends TestCase
{
    public function test_a_line_is_executed_only_when_everything_it_carries_is(): void
    {
        $line = HandAbilities::line(0, LineGenre::Triggered, ['play'], ['verb:draw']);
        $some = new EngineCoverage(new EngineCapabilities(['genre' => ['triggered'], 'trigger' => ['play']]));
        $all = new EngineCoverage(new EngineCapabilities([
            'genre' => ['triggered'], 'trigger' => ['play'], 'verb' => ['draw'],
        ]));

        self::assertSame(
            ['index' => 0, 'genre' => 'triggered', 'state' => 'skipped', 'cause' => 'verb', 'missing' => ['verb:draw']],
            $some->verdict($line)->toArray(),
        );
        self::assertSame(['index' => 0, 'genre' => 'triggered', 'state' => 'executed'], $all->verdict($line)->toArray());
    }

    /** The Rust engine computes the same verdict of every printed line (cyberpunk E12/3.6), as long as both exist. */
    public function test_the_verdicts_the_rust_engine_writes_are_these(): void
    {
        $data = __DIR__ . '/../../../../../native/cyberpunk/data/';
        $read = static fn (string $file): array => (array) json_decode(
            (string) file_get_contents($data . $file),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        $cards = $read('cards.json')['cards'];
        $slugs = array_column(array_column($cards, 'printed'), 'slug');
        $abilities = new ArtifactAbilities(array_combine($slugs, array_column($cards, 'ast')));
        $coverage = new EngineCoverage(EngineCapabilities::declared());
        $verdicts = array_map(static fn (string $slug): array => ['card' => $slug, 'lines' => array_map(
            static fn (AbilityLine $line): array => $coverage->verdict($line)->toArray(),
            $abilities->abilities($slug)->lines,
        )], $slugs);

        self::assertSame($verdicts, $read('coverage.json')['cards']);
    }

    /** The Rust engine writes the tracked register (cyberpunk E12/3.5): this one is its witness, as long as both exist. */
    public function test_the_register_the_rust_engine_writes_is_this_one(): void
    {
        $cards = json_decode(
            (string) file_get_contents(Corpus::ROOT . '/' . NativeCards::EXPORT),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        )['cards'];
        $artifacts = array_combine(array_column(array_column($cards, 'printed'), 'slug'), array_column($cards, 'ast'));
        $register = (new EngineCoverage(EngineCapabilities::declared()))
            ->register((new ArtifactAbilities($artifacts))->all());

        self::assertStringEqualsFile(Corpus::ROOT . '/' . EngineCoverage::PATH, CyberpunkAstRun::encode($register));
    }

    public function test_the_cause_is_the_first_of_its_order_and_everything_missing_is_listed(): void
    {
        $line = HandAbilities::line(0, LineGenre::Activated, ['call'], ['verb:draw', 'condition:control']);
        $verdict = (new EngineCoverage(new EngineCapabilities([])))->verdict($line);

        self::assertSame(SkipCause::Genre, $verdict->cause);
        self::assertSame(['genre:activated', 'trigger:call', 'verb:draw', 'condition:control'], $verdict->missing);
    }

    public function test_an_unparsed_node_or_an_unsaid_bearer_skips_whatever_is_declared(): void
    {
        $everything = new EngineCoverage(new EngineCapabilities(['genre' => ['triggered']]));
        $unparsed = new AbilityLine(
            0,
            'x',
            LineGenre::Triggered,
            '10.16',
            carries: [Capability::of('genre:triggered')],
            unparsed: true,
        );
        $unsaid = new AbilityLine(
            1,
            'y',
            LineGenre::Triggered,
            '10.16',
            bearer: new Bearer('unsaid', null),
            carries: [Capability::of('genre:triggered')],
        );

        self::assertSame(SkipCause::Unparsed, $everything->verdict($unparsed)->cause);
        self::assertSame(SkipCause::BearerUnsaid, $everything->verdict($unsaid)->cause);
    }

    public function test_a_line_that_is_not_an_ability_is_said_and_not_counted(): void
    {
        $card = HandAbilities::card('hand', [
            HandAbilities::line(0, LineGenre::EquipReminder),
            HandAbilities::line(1, LineGenre::Keyword, carries: ['keyword:blocker']),
        ], 'Gear', 'set-b');
        $register = (new EngineCoverage(new EngineCapabilities([])))->register([$card]);

        self::assertSame(['index' => 0, 'genre' => 'equip_reminder', 'state' => 'not_ability'], $register['cards'][0]['lines'][0]);
        self::assertSame([1, 0, 1, 0, 1, 1], [
            $register['total']['cards'], $register['total']['cardsExecuted'], $register['total']['lines'],
            $register['total']['executed'], $register['total']['skipped'], $register['total']['notAbility'],
        ]);
        self::assertSame(['set-b'], array_keys($register['sets']));
        self::assertSame(1, $register['sets']['set-b']['byCause']['genre']);
    }

    public function test_a_cause_or_a_state_outside_the_vocabulary_throws(): void
    {
        try {
            LineVerdict::fromArray(['index' => 0, 'genre' => 'triggered', 'state' => 'skipped', 'cause' => 'hard']);
            self::fail('a cause outside the vocabulary is read');
        } catch (\InvalidArgumentException $refused) {
            self::assertStringContainsString('« hard » is not a cause of the register', $refused->getMessage());
        }
        $this->expectExceptionMessage('« partial » is not a state of the register');
        EngineCoverage::verify(['cards' => [['lines' => [['index' => 0, 'genre' => 'x', 'state' => 'partial']]]]]);
    }

    public function test_a_declaration_outside_the_dimensions_or_the_genres_throws(): void
    {
        try {
            new EngineCapabilities(['verbs' => ['draw']]);
            self::fail('an unknown dimension is declared');
        } catch (\InvalidArgumentException $refused) {
            self::assertStringContainsString('« verbs:draw »', $refused->getMessage());
        }
        $this->expectExceptionMessage('« static » is not a genre of a line');
        new EngineCapabilities(['genre' => ['static']]);
    }

    public function test_the_tracked_register_covers_the_corpus_and_executes_what_the_handlers_do(): void
    {
        $register = json_decode(
            (string) file_get_contents(Corpus::ROOT . '/' . EngineCoverage::PATH),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        self::assertIsArray($register);
        EngineCoverage::verify($register);
        $total = $register['total'];

        // 8 cards without a line of ability: 3 print no text, 5 only an ambiance line or a reminder (mantis-blades)
        // E8/2.12: two lines executed, a Unit's {PLAY} that draws (delamain-rideshare-ai, field-operator); E8/2.13: a
        // third, swordwise-huscle's {ATTACK}, and two lines skipped by a form no handler reads (cause `form`); E8/2.14:
        // seventeen, the verbs of the hand and the deck, one form left (dexter-deshawn's `difference`); E8/2.15:
        // twenty-eight, the power, the durations and the verbs of the field, four forms (heywood-ripperdoc's « its
        // cost », pacifica-netrunner's « can't ready », sandayu-oda's « for each value-pair »); E8/2.17: forty-six, the
        // Programs' text, the choices and their options, the created triggers and a Program's cost (carnage), fourteen
        // forms (bonnie's « up to 2 », three-mouths' « where to », the « cannot » of memory-relapse and muamar…);
        // E8/2.18: sixty-five, the triggers written in words, twenty forms (wraith-marauders' « power equal to … »);
        // E8/2.19: seventy, five activated lines, one form more (padre-man-of-the-cross#2, « a player's Gig »); E8/2.20:
        // 103, the persistent lines, their conditions and the costs they modify; E8/2.21: 106, the three replacement
        // lines, one form more (el-sombrero's `pay` read, its « gain_power » amount still not); E8/2.22: 137, the
        // effect
        // keywords — {Adrenaline}, {Blocker}, {Go Solo}, {Quick} — and « uses {Blocker} », four forms more (dum-dum's
        // « its », overwatch's cost, safety-override's moment, take-control's « Gig »); E8/2.23: 143, play and call by
        // an effect and heywood's « its cost », six forms more (a play that pays, its target, « another », « instead »,
        // « after », a persistent play) and heywood's one less; E8/2.23.1: 159, the forms of the written verbs, fifteen
        // forms fewer and misty's verb choose (wraith-marauders' « power equal to the Gig's value » left: its CardAst);
        // E8/2.23.2: 176, the attack by an effect, the prohibitions with a duration, « have », a cost changed by an
        // activated line and « this turn » looked back on, six forms fewer; E8/2.23.3: 188, the events and conditions
        // left — fight, roll, roll_in, « the next time … wins / loses a fight », has, named, empty, becomes — and the
        // verbs ignore and use, two forms fewer; E8/2.23.4: 193, the persistent forms of a gesture — a fight won, a
        // block forbidden, a call for free, the first Gear of a kind each turn cheaper — and « your next Program », two
        // forms fewer; E8/2.23.5: 201, every line — a play that pays, « after », « another » of a Gear's line,
        // « instead » of the instruction that chooses its card, `equip`, `sell`, and the two CardAst forms retouched
        // (« a player's Gig », « the Gig's value »); cyberpunk E1/1.7: 156 cards, 203 lines, Burn Bright's two skipped
        // `unparsed` — `[BREACH]` and `[CHROME X]` wait for their rules (ADR 0805) — and Zhuo's equip reminder
        self::assertSame([156, 203, 201, 2, 30, 8, 0], [
            $total['cards'], $total['lines'], $total['executed'], $total['skipped'], $total['notAbility'],
            $total['cardsWithoutAbility'], $total['byCause']['form'],
        ]);
        self::assertSame(
            [
                'condition:all', 'condition:any', 'condition:becomes', 'condition:compare', 'condition:control',
                'condition:control_more', 'condition:empty', 'condition:event', 'condition:has', 'condition:is',
                'condition:named', 'duration:next_turn', 'duration:this_turn', 'duration:turn_played',
                'duration:until_your_next_turn', 'duration:while_attacking', 'duration:while_fighting', 'event:adjust',
                'event:attack', 'event:defeat', 'event:fight', 'event:lose_fight', 'event:play', 'event:roll',
                'event:roll_in', 'event:spend', 'event:steal', 'event:swap', 'event:trash', 'event:use',
                'event:win_fight', 'genre:activated', 'genre:choice_options',
                'genre:keyword', 'genre:persistent', 'genre:program_effect', 'genre:replacement', 'genre:triggered',
                'keyword:adrenaline', 'keyword:blocker', 'keyword:go_solo', 'keyword:quick', 'node:choice',
                'node:delayed', 'trigger:attack', 'trigger:call', 'trigger:defeated', 'trigger:end_of_your_turn',
                'trigger:first_time_each_turn', 'trigger:play', 'trigger:start_of_your_turn', 'trigger:when',
                'verb:add', 'verb:adjust', 'verb:attack', 'verb:bottom_deck', 'verb:call', 'verb:choose', 'verb:cost',
                'verb:decrease', 'verb:defeat', 'verb:discard', 'verb:draw', 'verb:equip', 'verb:gain_power',
                'verb:give', 'verb:have', 'verb:ignore', 'verb:increase', 'verb:look_at', 'verb:lose_power',
                'verb:move', 'verb:pay', 'verb:play', 'verb:ready', 'verb:reroll', 'verb:return', 'verb:reveal',
                'verb:search', 'verb:sell', 'verb:set', 'verb:spend', 'verb:steal', 'verb:swap', 'verb:trash',
                'verb:use',
            ],
            EngineCapabilities::declared()->names(),
            'what the handlers of E8/2.15 execute',
        );
        self::assertArrayHasKey('welcometonightcityretail', $register['sets']);
    }
}

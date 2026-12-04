<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\AstCard;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The forms the answers to the two doubts of the review open** (cyberpunk E2/2.4): « the next time X this turn »
 * followed by a permission for X itself is a permission bounded to that occurrence (ADR 0543) ; an instruction said
 * at a moment of the turn is a delayed trigger, and an event its condition awaits counts only after the effect that
 * poses it has resolved (ADR 0544) ; « these effects » gives the options of the `//` line. One case per form on a
 * text written here, then the two cards that asked, read in the corpus.
 */
final class CardAstAnsweredDoubtsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const E = 'lines.0.ability.effects.';

    private ?CyberpunkCardAstCompiler $compiler = null;

    /** @param array<string, mixed> $expected dotted path → value */
    #[DataProvider('forms')]
    public function testTheFormIsRead(string $type, string $text, array $expected): void
    {
        $artifact = $this->compiler()->compile(new AstCard('test-card', '000', 'Test', $type, ['test'], $text));

        self::assertSame([], CyberpunkJsonSchema::validate($artifact, self::schema()));
        foreach ($expected as $path => $value) {
            self::assertSame($value, self::at($artifact, $path), $path.' — '.$text);
        }
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    public static function forms(): iterable
    {
        yield 'the next time X attacks, it may attack Y: a permission bounded to that attack' => [
            'Program',
            'The next time a friendly Unit attacks this turn, it may attack ready Units.',
            [
                'lines.0.status' => 'read',
                self::E.'0.kind' => 'instruction', self::E.'0.verb' => 'attack', self::E.'0.modality' => 'can',
                self::E.'0.target.states' => ['ready'], self::E.'0.bound.timing' => 'next_time_this_turn',
                self::E.'0.bound.event.verbs' => ['attack'],
                self::E.'0.bound.event.actor' => [
                    'quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['unit'],
                ],
                self::E.'0.trigger' => '∅ trigger',
            ],
        ];
        yield 'the next time X, another action: still a delayed trigger' => [
            'Program',
            'The next time a friendly Unit loses a fight this turn, defeat the opposing rival Unit.',
            [
                self::E.'0.kind' => 'delayed', self::E.'0.trigger.timing' => 'next_time_this_turn',
                self::E.'0.effects.0.verb' => 'defeat', self::E.'0.bound' => '∅ bound',
            ],
        ];
        yield 'an instruction at the end of this turn: a delayed trigger, never a duration' => [
            'Program',
            'Draw 1. Discard 1 at the end of this turn.',
            [
                self::E.'1.kind' => 'delayed',
                self::E.'1.trigger' => ['kind' => 'text', 'timing' => 'end_of_this_turn'],
                self::E.'1.effects.0.verb' => 'discard', self::E.'1.effects.0.duration' => '∅ duration',
            ],
        ];
        yield 'an instruction at the end of your turn: the same form, its own moment' => [
            'Program',
            'Draw 1 at the end of your turn.',
            [self::E.'0.kind' => 'delayed', self::E.'0.trigger.timing' => 'end_of_your_turn'],
        ];
        yield 'an event awaited by the condition of a delayed trigger: only after the resolution' => [
            'Program',
            'If a friendly Unit fights, draw 1 at the end of this turn.',
            [
                self::E.'0.kind' => 'delayed', self::E.'0.condition.test' => 'event',
                self::E.'0.condition.event.verbs' => ['fight'], self::E.'0.condition.since' => 'resolution',
            ],
        ];
        yield 'an event whose window is printed: the window, not the resolution' => [
            'Program',
            'If a friendly Unit stole a Gig this turn, draw 1 at the end of this turn.',
            [self::E.'0.condition.event.duration' => 'this_turn', self::E.'0.condition.since' => '∅ since'],
        ];
        yield 'the card after a discard: the discarded card' => [
            'Program',
            'Discard 1. If the card\'s cost equals the value of a friendly Gig, draw 1.',
            [self::E.'1.condition.left.of' => ['quantifier' => 'the', 'verb' => 'discard', 'types' => ['card']]],
        ];
        yield 'the card after a reveal: left as printed' => [
            'Program',
            'Reveal the top card of your deck. If the card\'s cost equals the value of a friendly Gig, draw 1.',
            [self::E.'1.condition.left.of' => ['quantifier' => 'the', 'types' => ['card']]],
        ];
        yield 'these effects: the options of the // line' => [
            'Program',
            "Give a friendly Unit these effects. If you have less ☆ (Street Cred) than a Rival, they instead"
                ." choose one effect for you.\nDraw 1. // Give this Unit +3 power this turn.",
            [
                'lines.1.status' => 'read', 'lines.1.ofLine' => 0,
                self::E.'0.verb' => 'give', self::E.'0.options.0.effects.0.verb' => 'draw',
                self::E.'0.options.1.effects.0.verb' => 'give', self::E.'1.kind' => 'choice',
            ],
        ];
    }

    public function testTheGivenEffectsAreTheOptionsOfTheChoice(): void
    {
        $text = "Give a friendly Unit these effects. If you have less ☆ (Street Cred) than a Rival, they instead"
            ." choose one effect for you.\nDraw 1. // Give this Unit +3 power this turn.";
        $artifact = $this->compiler()->compile(new AstCard('test-card', '000', 'Test', 'Program', ['test'], $text));
        $effects = $artifact['lines'][0]['ability']['effects'];

        self::assertSame($effects[1]['options'], $effects[0]['options']);
    }

    public function testAMomentOfTheTurnInAPersistentLineStaysUnread(): void
    {
        $text = 'This Unit can\'t attack. Draw 1 at the end of your turn.';
        $artifact = $this->compiler()->compile(new AstCard('test-card', '000', 'Test', 'Unit', ['test'], $text));

        self::assertSame(
            ['kind' => 'unparsed', 'text' => 'Draw 1 at the end of your turn'],
            $artifact['lines'][0]['ability']['effects'][1],
        );
    }

    public function testTheTwoCardsThatAskedAreReadInTheCorpus(): void
    {
        $lines = [];
        foreach (['gunpoint-diplomacy', 'cyberpsychosis'] as $slug) {
            $compiled = (new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile(null, $slug);
            self::assertCount(1, $compiled, $slug);
            self::assertSame([], $compiled[0]['errors'], $slug);
            self::assertSame('complete', $compiled[0]['artifact']['status'], $slug);
            $lines[$slug] = $compiled[0]['artifact']['lines'];
        }

        $gunpoint = $lines['gunpoint-diplomacy'];
        self::assertSame(['read', 'read'], array_column($gunpoint, 'status'));
        [$give, $choice] = $gunpoint[0]['ability']['effects'];
        self::assertSame($choice['options'], $give['options']);
        $permission = $choice['options'][0]['effects'][0];
        self::assertSame(['attack', 'can'], [$permission['verb'], $permission['modality']]);
        self::assertSame(['ready'], $permission['target']['states']);
        self::assertSame('next_time_this_turn', $permission['bound']['timing']);
        self::assertSame(['attack'], $permission['bound']['event']['verbs']);
        self::assertSame('this', $permission['bound']['event']['actor']['ref']);

        $cyberpsychosis = $lines['cyberpsychosis'][0]['ability']['effects'];
        self::assertSame(['instruction', 'delayed'], array_column($cyberpsychosis, 'kind'));
        $delayed = $cyberpsychosis[1];
        self::assertSame('end_of_this_turn', $delayed['trigger']['timing']);
        self::assertSame(['defeat', 'it'], [$delayed['effects'][0]['verb'], $delayed['effects'][0]['target']['ref']]);
        self::assertSame(['steal', 'fight'], $delayed['condition']['event']['verbs']);
        self::assertSame('resolution', $delayed['condition']['since']);
    }

    /** « the card » on Caliber and « the discarded card » on Overwatch say the same card the same way (ADR 0545). */
    public function testCaliberAndOverwatchSayTheDiscardedCardTheSameWay(): void
    {
        $cards = [];
        foreach (['caliber-totentanz-s-top-dog', 'overwatch-panam-s-gift'] as $slug) {
            $compiled = (new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile(null, $slug);
            self::assertSame([], $compiled[0]['errors'], $slug);
            $cards[$slug] = $compiled[0]['artifact']['lines'][1]['ability']['effects'];
        }

        $caliber = $cards['caliber-totentanz-s-top-dog'];
        $overwatch = $cards['overwatch-panam-s-gift'];
        self::assertSame(['discard', 'discard'], [$caliber[0]['verb'], $overwatch[0]['verb']]);
        $said = $caliber[1]['condition']['left']['of'];
        $printed = $overwatch[1]['target']['filters'][0]['reference']['of'];
        self::assertSame(['the card', 'the discarded card'], [$said['text'], $printed['text']]);
        unset($said['text'], $printed['text']);
        self::assertSame(['quantifier' => 'the', 'verb' => 'discard', 'types' => ['card']], $said);
        self::assertSame($printed, $said);
    }

    private static function at(mixed $node, string $path): mixed
    {
        foreach (explode('.', rtrim($path, '.')) as $key) {
            if (!\is_array($node) || !\array_key_exists(ctype_digit($key) ? (int) $key : $key, $node)) {
                return '∅ '.$key;
            }
            $node = $node[ctype_digit($key) ? (int) $key : $key];
        }
        if (\is_array($node)) {
            unset($node['text']);
        }

        return $node;
    }

    private function compiler(): CyberpunkCardAstCompiler
    {
        return $this->compiler ??= new CyberpunkCardAstCompiler(
            CyberpunkAstVocabulary::fromDirectory(self::ROOT.'/'.CyberpunkAstVocabulary::DIRECTORY),
            'NOV 17, 2026',
        );
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        $path = self::ROOT.'/src/Plugin/CyberpunkTCG/Resources/Schema/CardAst.schema.json';

        return json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
    }
}

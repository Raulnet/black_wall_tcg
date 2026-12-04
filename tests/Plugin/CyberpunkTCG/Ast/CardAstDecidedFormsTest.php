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
 * **The forms Raulnet's decisions open** (cyberpunk E2/2.2): a `trash N` after a `search` in the same sentence bears
 * on the searched cards (ADR 0536, ADR 0537), « the total number of X » counts every player's (ADR 0538), and a
 * trigger in plain text after a trigger keyword in the same paragraph is a trigger the effect creates (ADR 0539).
 * One case per form on a text written here, then the three cards that asked the questions, read in the corpus.
 */
final class CardAstDecidedFormsTest extends TestCase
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
        yield 'trash n after a search, same sentence: n of the searched cards' => [
            'Program',
            'Search the top 3 cards of your deck and trash 2.',
            [
                self::E.'1.verb' => 'trash', self::E.'1.target' => ['count' => 2],
                self::E.'1.amount' => '∅ amount', self::E.'1.source.count' => 3,
                self::E.'1.source.position' => 'top', self::E.'1.source.zone' => 'deck',
            ],
        ];
        yield 'trash n alone: the Trash action n times' => [
            'Program',
            'Trash 2. Draw 1.',
            [
                self::E.'0.amount' => ['value' => 2],
                self::E.'0.target' => '∅ target',
                self::E.'0.source' => '∅ source',
            ],
        ];
        yield 'trash n in the sentence after a search: still the Trash action' => [
            'Program',
            'Search the top 3 cards of your deck. Trash 2.',
            [self::E.'1.amount' => ['value' => 2], self::E.'1.target' => '∅ target'],
        ];
        yield 'a search with nothing after it: no placement written' => [
            'Program',
            'Search the top 2 cards of your deck.',
            [self::E.'0.verb' => 'search', self::E.'1' => '∅ 1'],
        ];
        yield 'the total number of a participle: every player\'s' => [
            'Program',
            'If the total number of discarded cards equals the value of a friendly Gig, draw 1.',
            [
                self::E.'0.condition.left.property' => 'count',
                self::E.'0.condition.left.of' => ['quantifier' => 'all', 'verb' => 'discard', 'types' => ['card']],
            ],
        ];
        yield 'a plain trigger after a trigger keyword: a delayed trigger of the effect' => [
            'Gear',
            '{Attack} Draw 1. At the end of your turn, ready 1 Eddie.',
            [
                'lines.0.genre' => 'triggered', 'lines.0.status' => 'read',
                self::E.'1.kind' => 'delayed', self::E.'1.trigger.timing' => 'end_of_your_turn',
                self::E.'1.effects.0.verb' => 'ready',
            ],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string}> */
    public static function unread(): iterable
    {
        yield 'after a trigger in plain text' => [
            'Unit',
            'When this Unit attacks, draw 1. At the end of your turn, draw 1.',
        ];
        yield 'in a persistent line' => ['Unit', 'This Unit can\'t attack. At the end of your turn, draw 1.'];
    }

    #[DataProvider('unread')]
    public function testAPlainTriggerInsideAnEffectStaysUnreadWithoutATriggerKeyword(string $type, string $text): void
    {
        $artifact = $this->compiler()->compile(new AstCard('test-card', '000', 'Test', $type, ['test'], $text));
        $effects = $artifact['lines'][0]['ability']['effects'];

        self::assertSame(
            ['kind' => 'unparsed', 'text' => 'At the end of your turn, draw 1'],
            $effects[\count($effects) - 1],
        );
    }

    public function testTheThreeCardsThatAskedAreReadInTheCorpus(): void
    {
        $lines = [];
        foreach (['river-ward-detective-on-the-hunt', 'shattered-memories', 'dying-night-v-s-pistol'] as $slug) {
            $compiled = (new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile(null, $slug);
            self::assertCount(1, $compiled, $slug);
            self::assertSame([], $compiled[0]['errors'], $slug);
            self::assertSame('complete', $compiled[0]['artifact']['status'], $slug);
            $lines[$slug] = $compiled[0]['artifact']['lines'];
        }

        $riverWard = $lines['river-ward-detective-on-the-hunt'][1]['ability']['effects'];
        self::assertSame(['search', 'trash'], array_column($riverWard, 'verb'));
        self::assertSame(['count' => 1, 'text' => '1'], $riverWard[1]['target']);
        self::assertSame($riverWard[0]['target'], $riverWard[1]['source']);

        $shattered = $lines['shattered-memories'][1]['ability']['effects'][0];
        self::assertSame('draw', $shattered['verb']);
        self::assertSame('all', $shattered['condition']['left']['of']['quantifier']);
        self::assertSame('discard', $shattered['condition']['left']['of']['verb']);

        $dyingNight = array_values(array_filter(
            $lines['dying-night-v-s-pistol'],
            static fn (array $line): bool => str_starts_with($line['text'], '{Attack}'),
        ))[0]['ability'];
        self::assertSame([['kind' => 'keyword', 'keyword' => 'attack']], $dyingNight['triggers']);
        self::assertSame(['instruction', 'delayed'], array_column($dyingNight['effects'], 'kind'));
        self::assertSame('end_of_your_turn', $dyingNight['effects'][1]['trigger']['timing']);
        self::assertSame('named', $dyingNight['effects'][1]['effects'][0]['condition']['test']);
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

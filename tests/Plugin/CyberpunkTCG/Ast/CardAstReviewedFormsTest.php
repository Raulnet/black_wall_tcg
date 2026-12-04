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
 * **The forms the independent review found misread** (cyberpunk E2/2.3, the review of 3.1): one case per corrected
 * form on a text written here, then the witness cards of the review, read in the corpus.
 */
final class CardAstReviewedFormsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const A = 'lines.0.ability.';
    private const E = 'lines.0.ability.effects.';

    private ?CyberpunkCardAstCompiler $compiler = null;

    /** @var array<string, array<string, mixed>> */
    private static array $corpus = [];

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
        yield from self::costs();
        yield from self::links();
    }

    /**
     * F1 — a modified cost is a cost, never a resolved instruction.
     *
     * @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    private static function costs(): iterable
    {
        yield 'an activation cost reduced, after the effects' => [
            'Legend',
            '1 €$, {Spend} Draw 1. This effect costs -1 €$ for each friendly Unit.',
            [
                'lines.0.genre' => 'activated', self::A.'cost.eddies' => 1,
                self::A.'costChanges.0.verb' => 'cost', self::A.'costChanges.0.costChange' => ['value' => -1],
                self::E.'0.verb' => 'draw', self::E.'1' => '∅ 1',
            ],
        ];
        yield 'an alternative cost sharing its paragraph with the effect' => [
            'Program',
            'If your trash is empty, play this Program for 2 €$. Draw 1.',
            [
                'lines.0.genre' => 'program_effect', self::A.'costChanges.0.verb' => 'play',
                self::A.'costChanges.0.amount' => ['value' => 2],
                self::A.'costChanges.0.condition.test' => 'empty',
                self::E.'0.verb' => 'draw', self::E.'1' => '∅ 1',
            ],
        ];
        yield 'an alternative cost alone on its line: the same node, no effect' => [
            'Program',
            'If your trash is empty, play this Program for 2 €$.',
            [
                'lines.0.genre' => 'persistent', self::A.'costChanges.0.verb' => 'play',
                self::A.'costChanges.0.amount' => ['value' => 2], self::A.'effects' => [],
            ],
        ];
        yield 'playing another card for a cost stays an effect' => [
            'Program',
            'Play a Unit from your trash for free.',
            [self::A.'costChanges' => '∅ costChanges', self::E.'0.verb' => 'play'],
        ];
    }

    /**
     * F2, F3, P1 — what a « may », an « instead », a « N+ » bear on.
     *
     * @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    private static function links(): iterable
    {
        yield 'a may over two coordinated verbs: the second only if the first' => [
            'Unit',
            'When this Unit attacks, you may discard 1 and draw 2.',
            [
                self::E.'0.verb' => 'discard', self::E.'0.modality' => 'may',
                self::E.'1.verb' => 'draw', self::E.'1.link' => 'if_you_do', self::E.'1.modality' => '∅ modality',
            ],
        ];
        yield 'two coordinated verbs with no may: no link' => [
            'Unit',
            'When this Unit attacks, discard 1 and draw 2.',
            [self::E.'1.verb' => 'draw', self::E.'1.link' => '∅ link'],
        ];
        yield 'pay to … instead: the payment allows it, the awaited action is replaced' => [
            'Legend',
            'If a friendly Unit would be defeated, you may pay 2 €$ to defeat this Legend instead.',
            [
                'lines.0.genre' => 'replacement', self::E.'0.verb' => 'pay', self::E.'0.modality' => 'may',
                self::E.'1.verb' => 'defeat', self::E.'1.link' => 'if_you_do', self::E.'1.insteadOf' => 'event',
            ],
        ];
        yield 'differs by N+: the gap, N or more' => [
            'Unit',
            '{Defeated} If your ☆ (Street Cred) differs from a Rival\'s by 5+, draw 1.',
            [
                self::A.'condition.test' => 'compare', self::A.'condition.difference' => true,
                self::A.'condition.comparison' => 'ge', self::A.'condition.value' => 5,
            ],
        ];
    }

    public function testTheWitnessesOfTheMisreadFormsAreReadInTheCorpus(): void
    {
        $johnny = self::ability('johnny-silverhand-rocking-renegade', 0);
        self::assertSame(2, $johnny['cost']['eddies']);
        self::assertSame(['cost'], array_column($johnny['costChanges'], 'verb'));
        self::assertSame(['attack', 'give'], array_column($johnny['effects'], 'verb'));

        $nocturne = self::ability('nocturne-op55-n1', 0);
        $together = self::ability('we-gotta-live-together', 0);
        self::assertSame(['play'], array_column($nocturne['costChanges'], 'verb'));
        self::assertSame(['choice'], array_column($nocturne['effects'], 'kind'));
        self::assertSame(['play'], array_column($together['costChanges'], 'verb'));
        self::assertSame([], $together['effects']);

        $kerry = self::ability('kerry-eurodyne-axe-attitude-audience', 0)['effects'];
        self::assertSame(['ignore', 'reroll'], array_column($kerry, 'verb'));
        self::assertSame('may', $kerry[0]['modality']);
        self::assertSame('if_you_do', $kerry[1]['link']);

        $jackie = self::ability('jackie-welles-mama-s-favorite', 0)['effects'];
        self::assertSame(['pay', 'defeat'], array_column($jackie, 'verb'));
        self::assertSame(['if_you_do', 'event'], [$jackie[1]['link'], $jackie[1]['insteadOf']]);

        $dexter = self::ability('dexter-deshawn-one-last-chance', 1)['condition'];
        self::assertSame([true, 'ge', 10], [$dexter['difference'], $dexter['comparison'], $dexter['value']]);
    }

    /** The schema lets `effects` be empty; the compiler leaves it so only when `costChanges` carries the line. */
    public function testAnAbilityWithoutEffectsSaysACostInTheCorpus(): void
    {
        $empty = 0;
        foreach ((new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile() as ['artifact' => $artifact]) {
            foreach (array_filter(array_column($artifact['lines'], 'ability')) as $ability) {
                if ($ability['effects'] === []) {
                    ++$empty;
                    self::assertNotSame([], $ability['costChanges'] ?? [], $artifact['card']['slug']);
                }
            }
        }
        self::assertGreaterThan(0, $empty);
    }

    /** @return array<string, mixed> the ability of the n-th line of a card that carries one */
    private static function ability(string $slug, int $n): array
    {
        if (!isset(self::$corpus[$slug])) {
            $compiled = (new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile(null, $slug);
            self::assertCount(1, $compiled, $slug);
            self::assertSame([], $compiled[0]['errors'], $slug);
            self::$corpus[$slug] = $compiled[0]['artifact'];
        }
        $abilities = array_values(array_filter(array_column(self::$corpus[$slug]['lines'], 'ability')));

        return $abilities[$n];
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

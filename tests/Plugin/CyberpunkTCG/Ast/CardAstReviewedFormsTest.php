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
        yield from self::shapes();
    }

    /**
     * D1 to D5 — one thing, one way of saying it.
     *
     * @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    private static function shapes(): iterable
    {
        yield 'a described card after a search: chosen among the searched cards' => [
            'Program',
            'Search the top 4 cards of your deck. Reveal a Unit and add it to your hand. Add 1 to your hand.',
            [
                self::E.'1.verb' => 'reveal', self::E.'1.source.count' => 4, self::E.'1.source.position' => 'top',
                self::E.'2.verb' => 'add', self::E.'2.source' => '∅ source',
                self::E.'3.verb' => 'add', self::E.'3.source.count' => 4,
            ],
        ];
        yield 'no search before: no source' => [
            'Program',
            'Reveal the top card of your deck. Add a Unit from your trash to your hand.',
            [self::E.'0.source' => '∅ source', self::E.'1.source' => '∅ source', self::E.'1.from' => ['trash']],
        ];
        yield 'n more chosen cards: the target counts them' => [
            'Unit',
            '{Defeated} A Rival discards 1. That Rival discards 2 more.',
            [
                self::E.'0.target' => ['count' => 1], self::E.'1.target' => ['count' => 2],
                self::E.'1.amount' => ['more' => true],
            ],
        ];
        yield 'two coordinated targets: the same verb twice' => [
            'Unit',
            '{Play} Ready this Unit and a friendly Gear.',
            [
                self::E.'0.verb' => 'ready', self::E.'0.target.ref' => 'this', self::E.'0.object' => '∅ object',
                self::E.'1.verb' => 'ready', self::E.'1.target.types' => ['gear'],
            ],
        ];
        yield 'trash the top card of your deck: the Trash action' => [
            'Legend',
            '{Spend} Trash the top 2 cards of your deck.',
            [self::E.'0.verb' => 'trash', self::E.'0.amount' => ['value' => 2], self::E.'0.target' => '∅ target'],
        ];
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

    public function testTheWitnessesOfTheShapesAreReadInTheCorpus(): void
    {
        foreach (['viktor-vektor-sit-down-and-relax', 'hanako-arasaka-in-a-gilded-cage', 'sketchy-ripper'] as $slug) {
            $effects = self::ability($slug, 0)['effects'];
            self::assertSame(['search', 'reveal'], [$effects[0]['verb'], $effects[1]['verb']], $slug);
            self::assertSame($effects[0]['target'], $effects[1]['source'], $slug);
        }
        $mouths = self::ability('three-mouths-one-desire', 0)['effects'];
        self::assertSame($mouths[0]['target'], $mouths[1]['source']);
        self::assertSame($mouths[0]['target'], $mouths[2]['source']);
        self::assertSame([1, 1], [$mouths[1]['target']['count'], $mouths[2]['target']['count']]);
        self::assertSame(['more' => true], $mouths[2]['amount']);

        $caliber = self::ability('caliber-totentanz-s-top-dog', 1)['effects'];
        self::assertSame([1, 1], [$caliber[0]['target']['count'], $caliber[1]['target']['count']]);

        $malfini = self::ability('offduty-malfini', 0)['effects'];
        self::assertSame(['spend', 'spend'], array_column($malfini, 'verb'));
        self::assertSame(['this', 'rival'], [$malfini[0]['target']['ref'], $malfini[1]['target']['allegiance']]);

        foreach (['pyramid-song', 'towerfall'] as $slug) {
            $choices = self::ability($slug, 0)['effects'];
            self::assertSame(['one', 'both'], array_column($choices, 'mode'), $slug);
            self::assertCount(2, $choices[1]['options'], $slug);
            self::assertSame($choices[0]['options'], $choices[1]['options'], $slug);
        }

        $judy = self::ability('judy-a-lvarez-braindance-maestro', 1)['effects'][0];
        self::assertSame(['trash', ['value' => 1], false], [$judy['verb'], $judy['amount'], isset($judy['target'])]);
    }

    /** The two doubts of the review stay unread, each naming its question, until an ADR settles it. */
    public function testTheTwoDoubtsOfTheReviewStayUnread(): void
    {
        $gunpoint = self::ability('gunpoint-diplomacy', 0)['effects'][1]['options'][0]['effects'];
        self::assertSame('unparsed', $gunpoint[0]['kind']);
        self::assertSame('q4', $gunpoint[0]['question']);

        $cyberpsychosis = self::ability('cyberpsychosis', 0)['effects'];
        self::assertSame(['instruction', 'unparsed'], array_column($cyberpsychosis, 'kind'));
        self::assertSame('q5', $cyberpsychosis[1]['question']);
    }

    /**
     * One meaning per entry, and a card that prints it: every comparison of the vocabulary is read on at least one
     * card of the corpus (`le_ref` was `le` ; `fewer`, `up_to`, `minimum`, `differs` were said by other fields).
     */
    public function testEveryComparisonOfTheVocabularyIsReadOnACard(): void
    {
        $path = self::ROOT.'/'.CyberpunkAstVocabulary::DIRECTORY.'/comparisons.json';
        $declared = array_column(json_decode((string) file_get_contents($path), true)['entries'], 'id');
        $read = [];
        foreach ((new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile() as ['artifact' => $artifact]) {
            array_walk_recursive($artifact, static function (mixed $value, int|string $key) use (&$read): void {
                if ($key === 'comparison' && \is_string($value)) {
                    $read[$value] = true;
                }
            });
        }

        self::assertSame([], array_values(array_diff($declared, array_keys($read))));
        self::assertSame([], array_values(array_diff(array_keys($read), $declared)));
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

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
 * **The compiler follows the official FAQ** (cyberpunk E2/2.6, ADR 0562). One case per form on a text written here —
 * the form and what stays outside it —, then the ledger: for every entry of the FAQ the compiled reading carries, the
 * witness card and the field that says it, read in the corpus; the two questions the FAQ leaves open, both ways; and
 * no card outside the forms carries their fields.
 */
final class CardAstFaqFormsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const FAQ = '/src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN.md';
    private const INDEX = '/src/Plugin/CyberpunkTCG/document/FAQ_INDEX.md';
    private const A = 'lines.0.ability.';
    private const E = 'lines.0.ability.effects.';

    /** The fields the FAQ's forms add, and the cards that carry them (cyberpunk E2/2.6). */
    private const CARRIERS = [
        'countedAt' => [
            'alt-cunningham-soulkiller-architect', 'cyberpsychosis', 'dum-dum-maelstrom-triggerman',
            'el-sombrero-n-la-venganza-lenta', 'hanako-arasaka-daughter-of-the-emperor',
            'jackie-welles-ride-or-die-choom',
            'panam-palmer-strength-through-family', 'rogue-amendiares-queen-of-the-afterlife',
            'sandayu-oda-hanako-s-guardian', 'sasha-yakovleva-won-t-let-you-down', 'synapse-burnout',
            'three-mouths-one-desire',
        ],
        'chosenAt' => ['appetite-for-destruction', 'reboot-optics', 'safety-override'],
        'checkedAt' => ['dying-night-v-s-pistol'],
        'whenNone' => ['goro-takemura-losing-his-way'],
    ];

    private ?CyberpunkCardAstCompiler $compiler = null;

    /** @var list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}>|null */
    private ?array $corpus = null;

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
        yield 'Q250: a described card among the searched ones may stay hidden, the rest in a random order' => [
            'Unit', '{Attack} Search the top 3 cards of your deck. Reveal a Gear and add it to your hand. '
                .'Bottom-deck the rest.',
            [self::E.'1.modality' => 'may', self::E.'2.link' => 'if_you_do', self::E.'3.order' => 'random'],
        ];
        yield 'Q267: « Add 1 » of the searched cards is no reveal, it stays mandatory' => [
            'Program', 'Search the top 3 cards of your deck. Add 1 to your hand. Bottom-deck the rest.',
            [self::E.'1.verb' => 'add', self::E.'1.modality' => '∅ modality', self::E.'2.order' => 'random'],
        ];
        yield 'a reveal of the top card, without a search: unchanged' => [
            'Unit', '{Attack} Reveal the top card of your deck and add it to your hand.',
            [self::E.'0.modality' => '∅ modality', self::E.'1.link' => '∅ link'],
        ];
        yield 'Q217: « must pay +N €$ to use » is a surcharge, never an obligation' => [
            'Gear', 'Rivals must pay +2 €$ to use {Go Solo}.',
            [
                self::E.'0.verb' => 'use', self::E.'0.costChange' => ['value' => 2],
                self::E.'0.modality' => '∅ modality',
            ],
        ];
        yield 'Q130: « for each » of a triggered effect is counted at resolution' => [
            'Unit', '{Attack} Give this Unit +2 power this turn for each friendly Gig with an even value.',
            [self::E.'0.countedAt' => 'resolution'],
        ];
        yield 'Q90: « equal to » of a triggered effect is counted at resolution' => [
            'Unit', '{Attack} This Unit gains power equal to a friendly max Gig this turn.',
            [self::E.'0.countedAt' => 'resolution'],
        ];
        yield 'a modified cost is paid, never resolved: no moment' => [
            'Unit', 'Play this Unit for -1 €$ for each friendly face-up Legend, to a minimum of 1 €$.',
            [self::A.'costChanges.0.countedAt' => '∅ countedAt'],
        ];
        yield 'a persistent bonus is no resolved effect: no moment' => [
            'Legend', 'During your turn, this Legend has +2 power for each of its equipped Gear.',
            [self::E.'0.countedAt' => '∅ countedAt'],
        ];
        yield 'ADR 0574: a bonus « while fighting » is counted at resolution too' => [
            'Program',
            'A friendly Unit has +1 power for each friendly face-up Legend while fighting rival Units this turn.',
            [self::E.'0.countedAt' => 'resolution'],
        ];
        yield 'Q106: « all X are Y » is false when there is no X' => [
            'Unit', '{Attack} If all friendly Legends are face-up, this Unit has +5 power this turn.',
            [self::A.'condition.whenNone' => false],
        ];
        yield 'Q237: « The next time a friendly Unit … » of a Program waits for a Unit chosen at resolution' => [
            'Program', 'The next time a friendly Unit loses a fight this turn, defeat the opposing rival Unit.',
            [self::E.'0.trigger.event.actor.chosenAt' => 'resolution'],
        ];
        yield 'ADR 0573: « The next time a rival Unit … » of a Program waits for a Unit chosen at resolution' => [
            'Program', 'The next time a rival Unit fights this turn, it doesn\'t defeat the opposing friendly Unit.',
            [self::E.'0.trigger.event.actor.chosenAt' => 'resolution'],
        ];
        yield 'Q87: the condition of a created trigger is checked when the effect resolves' => [
            'Unit', '{Attack} Decrease a Gig by up to 2. At the end of your turn, if this Unit is named "V", ready 2 '
                .'Eddies.',
            [self::E.'1.effects.0.condition.checkedAt' => 'resolution'],
        ];
        yield 'an awaited event can only happen later: it keeps since, never checkedAt' => [
            'Program', 'Give an equipped Unit +3 power this turn. If that Unit steals or fights, defeat it at the end '
                .'of this turn.',
            [self::E.'1.condition.since' => 'resolution', self::E.'1.condition.checkedAt' => '∅ checkedAt'],
        ];
    }

    /**
     * The ledger of the FAQ against the compiled reading (cyberpunk E2/2.6, `faq-contre-cardast.md`): each entry the
     * compiler carries, its witness card, and the field that says it.
     *
     * @param mixed $value the value at that path; a string `∅ key` says the field is absent
     */
    #[DataProvider('ledger')]
    public function testTheEntryOfTheFaqIsCarriedByItsCard(
        string $number,
        string $slug,
        string $path,
        mixed $value,
    ): void {
        $faq = (string) file_get_contents(self::ROOT.self::FAQ);
        self::assertMatchesRegularExpression('/^'.$number.' \S/m', $faq, $number);
        self::assertContains($number, self::sectionOf($slug), $number.' is not in the section of '.$slug);
        self::assertSame($value, self::at($this->lines($slug), $path), $number.' — '.$slug.' '.$path);
    }

    /** @return iterable<string, array{0: string, 1: string, 2: string, 3: mixed}> */
    public static function ledger(): iterable
    {
        foreach (FaqLedger::ENTRIES as [$number, $slug, $path, $value]) {
            yield $number.' '.$slug.' '.$path => [$number, $slug, $path, $value];
        }
    }

    public function testOnlyTheCardsOfTheFormsCarryTheirFields(): void
    {
        $found = array_fill_keys(array_keys(self::CARRIERS), []);
        foreach ($this->corpus() as ['card' => $card, 'artifact' => $artifact]) {
            $json = (string) json_encode($artifact['lines']);
            foreach (array_keys(self::CARRIERS) as $field) {
                if (str_contains($json, '"'.$field.'"')) {
                    $found[$field][] = $card->slug;
                }
            }
        }
        $expected = self::CARRIERS;
        foreach ($expected as $field => $slugs) {
            sort($slugs);
            sort($found[$field]);
            self::assertSame($slugs, $found[$field], $field);
        }
    }

    /**
     * The two doubts on WHEN part of a sentence reads (q7, q8) are settled by Raulnet (ADR 0573, ADR 0574): no
     * question `about: resolution` remains, and both sentences carry their moment.
     */
    public function testTheTwoQuestionsTheFaqLeftOpenAreSettledAtResolution(): void
    {
        $path = self::ROOT.'/src/Plugin/CyberpunkTCG/Resources/Dictionary/questions.json';
        $questions = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR)['questions'];
        $open = array_column(array_filter(
            $questions,
            static fn (array $q): bool => ($q['about'] ?? null) === 'resolution',
        ), 'card', 'id');
        self::assertSame([], $open);

        $reboot = $this->lines('reboot-optics')[0];
        self::assertSame('read', $reboot['status']);
        self::assertSame('rival', self::at($reboot, 'ability.effects.0.trigger.event.actor.allegiance'));
        self::assertSame('resolution', self::at($reboot, 'ability.effects.0.trigger.event.actor.chosenAt'));
        $synapse = $this->lines('synapse-burnout')[0];
        self::assertSame('read', $synapse['status']);
        self::assertSame('resolution', self::at($synapse, 'ability.effects.0.countedAt'));
        self::assertNotSame('∅ while', self::at($synapse, 'ability.effects.0.while'));
    }

    /** @return list<string> the question numbers of the card's section of the FAQ, read in the generated index */
    private static function sectionOf(string $slug): array
    {
        $index = (string) file_get_contents(self::ROOT.self::INDEX);
        if (preg_match('/\| `'.preg_quote($slug, '/').'` \| \w+ \| ([^|]+) \|/', $index, $m) !== 1) {
            return [];
        }
        $numbers = [];
        foreach (explode(',', $m[1]) as $range) {
            $bounds = array_map(static fn (string $q): int => (int) substr(trim($q), 1), explode('–', $range));
            foreach (range($bounds[0], $bounds[\count($bounds) - 1]) as $n) {
                $numbers[] = 'Q'.$n;
            }
        }

        return $numbers;
    }

    /** @return list<array<string, mixed>> */
    private function lines(string $slug): array
    {
        foreach ($this->corpus() as ['card' => $card, 'artifact' => $artifact]) {
            if ($card->slug === $slug) {
                return $artifact['lines'];
            }
        }
        self::fail($slug.' is not in the corpus');
    }

    /** @return list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> */
    private function corpus(): array
    {
        return $this->corpus ??= (new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile();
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

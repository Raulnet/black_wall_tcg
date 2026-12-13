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
 * **Who bears each line of a Gear** (cyberpunk E2/2.5): the Gear (« this Gear », ADR 0555), the equipped card
 * (« this Unit », ADR 0556 ; a keyword at the head, ADR 0558, 0559 ; a passive effect, ADR 0572), or no one said (the
 * recorded question). One case per rank on a text written here, then the 19 Gears read in the corpus, The Relic,
 * Overwatch, Kiroshi Optics, Riot Shield and Zetatech Berserk in detail, and no other card touched.
 */
final class CardAstGearBearerTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const L = 'lines.0.';
    private const A = 'lines.0.ability.';

    private ?CyberpunkCardAstCompiler $compiler = null;

    /** @var list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}>|null */
    private ?array $corpus = null;

    /** @param array<string, mixed> $expected dotted path → value */
    #[DataProvider('ranks')]
    public function testTheRankOfTheLineIsSaid(string $type, string $text, array $expected): void
    {
        $artifact = $this->compiler()->compile(new AstCard('test-card', '000', 'Test', $type, ['test'], $text));

        self::assertSame([], CyberpunkJsonSchema::validate($artifact, self::schema()));
        foreach ($expected as $path => $value) {
            self::assertSame($value, self::at($artifact, $path), $path.' — '.$text);
        }
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    public static function ranks(): iterable
    {
        yield 'an equip reminder: ignored, borne by no one' => [
            'Gear', '(Equip to a friendly Unit or face-up Legend.)',
            [self::L.'genre' => 'equip_reminder', self::L.'status' => 'not_ability', self::L.'bearer' => '∅ bearer'],
        ];
        yield 'a decoration: ignored, borne by no one' => [
            'Gear', '"One cut, one kill."',
            [self::L.'genre' => 'flavour', self::L.'bearer' => '∅ bearer'],
        ];
        yield '« this Unit » in a trigger: inherited, and this Unit is the equipped card' => [
            'Gear', 'When this Unit wins a fight against a rival Unit, draw 1.',
            [
                self::L.'bearer' => ['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'this_unit'],
                self::A.'triggers.0.event.actor.designates' => 'equipped_card',
                self::A.'triggers.0.event.target.designates' => '∅ designates',
            ],
        ];
        yield '« this Unit or Legend »: inherited, the Unit or the Legend equipped' => [
            'Gear', 'At the end of your turn, ready this Unit or Legend.',
            [
                self::L.'bearer.by' => 'equipped_card',
                self::A.'effects.0.target' => [
                    'ref' => 'this', 'types' => ['unit', 'legend'], 'designates' => 'equipped_card',
                ],
            ],
        ];
        yield 'a {Defeated} that bottom-decks « this Unit »: the equipped card alone' => [
            'Gear', '{Defeated} Draw 1. Then, bottom-deck this Unit.',
            [
                self::L.'bearer.because' => 'this_unit',
                self::A.'effects.1.verb' => 'bottom_deck',
                self::A.'effects.1.target' => ['ref' => 'this', 'types' => ['unit'], 'designates' => 'equipped_card'],
            ],
        ];
        yield 'a trigger keyword at the head: inherited, the equipped card acts' => [
            'Gear', '{Attack} Look at a friendly face-down Legend.',
            [self::L.'bearer' => ['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'head_keyword']],
        ];
        yield 'a lone effect keyword, its reminder saying « this Unit »: inherited by its head keyword' => [
            'Gear', "{Blocker} (You may spend this Unit to redirect a rival Unit's attack to it instead.)",
            [self::L.'genre' => 'keyword', self::L.'bearer.because' => 'head_keyword'],
        ];
        yield '{Quick} and {Spend}: the equipped card is spent, with its Gear' => [
            'Gear', '{Quick} 1 €$, {Spend} Draw 1.',
            [
                self::L.'bearer.because' => 'head_keyword',
                self::A.'cost' => ['eddies' => 1, 'spend' => true, 'spends' => 'equipped_card_and_gear'],
            ],
        ];
        yield '« this Gear »: borne by the Gear, a condition of its cost' => [
            'Gear', 'Play this Gear for -1 €$ for each friendly face-up Legend, to a minimum of 1 €$.',
            [
                self::L.'bearer' => ['by' => 'gear', 'rule' => '4.11.2', 'because' => 'this_gear'],
                self::A.'costChanges.0.target' => ['ref' => 'this', 'types' => ['gear']],
                self::A.'effects' => [],
            ],
        ];
        yield 'a passive effect: inherited, the equipped Unit bears it (ADR 0572)' => [
            'Gear', 'Rivals must pay +2 €$ to use {Go Solo}.',
            [
                self::L.'genre' => 'persistent',
                self::L.'status' => 'read',
                self::L.'bearer' => ['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'passive'],
                self::A.'effects.0.verb' => 'use',
            ],
        ];
        yield 'none of the four: unsaid, the line still read' => [
            'Gear', 'When a rival Unit attacks, draw 1.',
            [
                self::L.'genre' => 'triggered',
                self::L.'status' => 'read',
                self::L.'bearer' => ['by' => 'unsaid', 'rule' => null],
            ],
        ];
        yield 'a reminder saying « this Unit » does not make a line inherited' => [
            'Gear', 'When a rival Unit attacks, draw 1. (This Unit can attack the turn it\'s played.)',
            [self::L.'bearer' => ['by' => 'unsaid', 'rule' => null]],
        ];
        yield 'on a Unit, nothing is borne and « this Unit » is that Unit' => [
            'Unit', '{Defeated} Draw 1. Then, bottom-deck this Unit.',
            [
                self::L.'bearer' => '∅ bearer',
                self::A.'effects.1.target' => ['ref' => 'this', 'types' => ['unit']],
            ],
        ];
    }

    public function testEachLineOfTheNineteenGearsHasItsRank(): void
    {
        $expected = [
            'adrenaline-converter' => [null, 'equipped_card'],
            'arasaka-emergency-radioport' => [null, 'equipped_card'],
            'deadman-transmitter' => [null, 'equipped_card'],
            'dying-night-v-s-pistol' => [null, 'equipped_card'],
            'gorilla-arms' => [null, 'equipped_card'],
            'guts-rebecca-s-carnage' => [],
            'kiroshi-optics' => [null, 'equipped_card'],
            'mandibular-upgrade' => [null, 'equipped_card'],
            'mantis-blades' => [null, null],
            'netwatch-netdriver' => [null, 'equipped_card'],
            'overwatch-panam-s-gift' => [null, 'equipped_card'],
            'riot-shield' => [null, 'equipped_card', 'equipped_card'],
            'sandevistan' => [null, 'equipped_card'],
            'satori-sword-of-saburo' => [null, 'equipped_card'],
            'tetratronic-rippler' => [null, 'equipped_card'],
            'the-relic-experimental-biochip' => ['equipped_card'],
            'zetatech-berserk' => ['gear'],
            'zetatech-faceplate' => [null, 'equipped_card'],
            // Burn Bright (cyberpunk E1/1.7): its second line is unread, `[CHROME 2]` undefined (ADR 0805), and is
            // still borne by the equipped card, « this Unit » being read before the ability is.
            'zhuo-maine-s-answer' => [null, 'equipped_card'],
        ];
        $found = [];
        foreach ($this->corpus() as ['card' => $card, 'artifact' => $artifact, 'errors' => $errors]) {
            if ($card->type === 'Gear') {
                self::assertSame([], $errors, $card->slug);
                $found[$card->slug] = array_map(
                    static fn (array $line): ?string => $line['bearer']['by'] ?? null,
                    $artifact['lines'],
                );
            }
        }
        ksort($found);

        self::assertSame($expected, $found);
    }

    public function testTheRelicOverwatchKiroshiRiotShieldAndZetatechBerserk(): void
    {
        $relic = $this->lines('the-relic-experimental-biochip')[0];
        self::assertSame(['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'this_unit'], $relic['bearer']);
        self::assertSame('defeated', $relic['ability']['triggers'][0]['keyword']);
        $bottomDeck = $relic['ability']['effects'][1];
        self::assertSame(['bottom_deck', 'then'], [$bottomDeck['verb'], $bottomDeck['link']]);
        self::assertSame(['unit'], $bottomDeck['target']['types'], 'the Unit alone, never the Relic (ADR 0561)');
        self::assertSame('equipped_card', $bottomDeck['target']['designates']);

        $overwatch = $this->lines('overwatch-panam-s-gift')[1];
        self::assertSame('head_keyword', $overwatch['bearer']['because']);
        self::assertTrue($overwatch['ability']['quick']);
        self::assertSame('equipped_card_and_gear', $overwatch['ability']['cost']['spends']);

        self::assertSame('head_keyword', $this->lines('kiroshi-optics')[1]['bearer']['because']);

        $riot = $this->lines('riot-shield');
        self::assertSame('head_keyword', $riot[1]['bearer']['because']);
        self::assertSame(['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'passive'], $riot[2]['bearer']);
        self::assertSame('read', $riot[2]['status']);

        $berserk = $this->lines('zetatech-berserk')[0];
        self::assertSame(['by' => 'gear', 'rule' => '4.11.2', 'because' => 'this_gear'], $berserk['bearer']);
        self::assertSame([], $berserk['ability']['effects']);
        self::assertSame('play', $berserk['ability']['costChanges'][0]['verb']);
    }

    /** A recorded doubt on a bearer and an unsaid bearer that carries it go together, both ways. */
    public function testEveryBearerQuestionIsTheUnsaidLineOfItsCard(): void
    {
        $path = self::ROOT.'/'.CyberpunkAstVocabulary::DIRECTORY.'/questions.json';
        $questions = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        $recorded = [];
        foreach ($questions['questions'] as $question) {
            if (($question['about'] ?? null) === 'bearer') {
                $recorded[$question['id']] = $question['card'];
            }
        }
        $found = [];
        foreach ($this->corpus() as ['card' => $card, 'artifact' => $artifact]) {
            foreach ($artifact['lines'] as $line) {
                if (($line['bearer']['by'] ?? null) === 'unsaid') {
                    self::assertArrayHasKey('question', $line['bearer'], $card->slug.' — an unsaid bearer is asked');
                    $found[$line['bearer']['question']] = $card->slug;
                }
            }
        }

        self::assertSame($recorded, $found);
    }

    public function testNoOtherCardCarriesABearerOrTheEquippedCard(): void
    {
        foreach ($this->corpus() as ['card' => $card, 'artifact' => $artifact]) {
            if ($card->type === 'Gear') {
                continue;
            }
            $encoded = (string) json_encode($artifact['lines']);
            self::assertStringNotContainsString('"bearer"', $encoded, $card->slug);
            self::assertStringNotContainsString('equipped_card', $encoded, $card->slug);
        }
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

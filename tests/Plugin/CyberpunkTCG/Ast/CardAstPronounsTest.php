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
 * **The compiler learns what a pronoun designates, and the side of what a Unit attacks or fights** (cyberpunk E2/2.8,
 * ADR 0603). One case per rule of the form on a text written here — the closest phrase, its number, what the sentence
 * reads of the pronoun, what never is an antecedent —, then the corpus: every pronoun of the 154 cards has its
 * antecedent, the cards the analysis named read the one they should, and « all other » keeps its « all ».
 */
final class CardAstPronounsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const E = 'lines.0.ability.effects.';

    private const PRONOUNS = ['it', 'its', 'that', 'them', 'they', 'their'];

    private ?CyberpunkCardAstCompiler $compiler = null;

    /** @var list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}>|null */
    private ?array $corpus = null;

    /** @param array<string, mixed> $expected dotted path → the antecedent's `text` and `at`, or a field's value */
    #[DataProvider('forms')]
    public function testTheFormIsRead(string $type, string $text, array $expected): void
    {
        $artifact = $this->compiler()->compile(new AstCard('test-card', '000', 'Test', $type, ['test'], $text));

        self::assertSame([], CyberpunkJsonSchema::validate($artifact, self::schema()));
        foreach ($expected as $path => $value) {
            self::assertSame($value, self::at($artifact, $path), $path.' — '.$text);
        }
    }

    /** @return iterable<string, array{string, string, array<string, mixed>}> */
    public static function forms(): iterable
    {
        yield 'the closest phrase that fits' => ['Program', 'A rival Unit steals 1 fewer Gig this turn. If that Unit is an AI, draw 1.', [
            self::E.'1.condition.subject.antecedent.at' => 'effects.0.actor',
            self::E.'1.condition.subject.antecedent.allegiance' => 'rival',
            self::E.'1.condition.subject.antecedent.verbs' => ['steal'],
        ]];
        yield 'a plural is never « it »' => ['Legend', 'A friendly Unit can attack spent rival Units this turn. If it\'s a ROCKER Unit, also give it +2 power this turn.', [
            self::E.'1.condition.subject.antecedent.text' => 'A friendly Unit',
            self::E.'1.target.antecedent.text' => 'A friendly Unit',
        ]];
        yield 'the value read is a Gig\'s' => ['Legend', 'When a friendly Legend steals a Gig, if its value is even, draw 1.', [
            'lines.0.ability.condition.left.of.antecedent.at' => 'triggers.0.event.target',
            'lines.0.ability.condition.left.of.antecedent.types' => ['gig'],
        ]];
        yield 'equipped is a Unit or a Legend' => ['Unit', 'When this Unit steals a Gig, if it\'s equipped, a Rival discards 1.', [
            'lines.0.ability.condition.subject.antecedent.ref' => 'this',
            'lines.0.ability.condition.subject.antecedent.at' => 'triggers.0.event.actor',
        ]];
        yield 'a result is not a thing' => ['Legend', 'When you roll in a Gig from your fixer area, you may ignore the result and reroll it once.', [
            self::E.'1.target.antecedent.text' => 'a Gig',
        ]];
        yield 'that is never this' => ['Legend', '{Attack} Reveal the top card of your deck and add it to your hand. This Unit gains power equal to that card\'s cost this turn.', [
            self::E.'2.amount.equalTo.of.antecedent.at' => 'effects.0.target',
        ]];
        yield 'a played card, not the Gig of a condition' => ['Program', 'Trash 4. Add a Gear from among them to your hand. If that Gear\'s cost equals the value of a friendly Gig, you may play it for free instead.', [
            self::E.'2.target.antecedent.text' => 'a Gear',
        ]];
        yield 'Trash N designates its cards' => ['Legend', '{Spend} Trash the top card of your deck. If it\'s a Program, you may add it to your hand.', [
            self::E.'1.condition.subject.antecedent.role' => 'amount',
            self::E.'1.target.antecedent.role' => 'amount',
        ]];
        yield 'them are cards, not a player' => ['Program', 'Reveal the top 2 cards of your deck. A Rival chooses whether you add them to your hand or trash them.', [
            self::E.'1.options.0.effects.0.target.antecedent.count' => 2,
        ]];
        yield 'they is a player' => ['Program', 'Give a friendly Unit +1 power this turn. If you have less ☆ (Street Cred) than a Rival, they instead choose one effect for you.', [
            self::E.'1.chooser.antecedent.players' => ['rival'],
        ]];
        yield 'nothing fits: no antecedent' => ['Program', 'Draw 1. Ready it.', [
            self::E.'1.target.antecedent' => '∅ antecedent',
        ]];
        yield 'an attack target is a rival Unit' => ['Unit', 'This Unit can attack ready Units with {Blocker}.', [
            self::E.'0.target.allegianceByRule' => ['allegiance' => 'rival', 'rule' => '9.3.2.1', 'faq' => 'Q277'],
            self::E.'0.target.allegiance' => '∅ allegiance',
        ]];
        yield 'a fight opposes the defending Unit' => ['Unit', 'This Unit wins all fights against CORPO Units.', [
            self::E.'0.target.allegianceByRule' => ['allegiance' => 'rival', 'rule' => '9.16', 'faq' => 'Q133'],
        ]];
        yield 'a printed side stays' => ['Legend', '2 €$, {Spend} A friendly Unit can attack spent rival Units this turn.', [
            self::E.'0.target.allegianceByRule' => '∅ allegianceByRule',
        ]];
        yield 'the Gig is the one the trigger names' => ['Unit', 'When this Unit steals a Gig, ready another friendly Unit with power equal to the Gig\'s value.', [
            self::E.'0.target.filters.0.reference.of.antecedent.at' => 'triggers.0.event.target',
            self::E.'0.target.filters.0.reference.of.quantifier' => 'the',
        ]];
        yield 'the card is left as printed' => ['Legend', '{Spend} Reveal the top card of your deck. Draw 1 if the card is a Unit.', [
            self::E.'1.condition.subject.text' => 'the card',
            self::E.'1.condition.subject.antecedent' => '∅ antecedent',
        ]];
        yield 'a player\'s Gig is one Gig' => ['Legend', '{Spend} Set a player\'s Gig to the same value as another player\'s Gig.', [
            self::E.'0.target.quantifier' => 'a',
            self::E.'0.target.owner' => 'player',
            self::E.'0.object.quantifier' => 'a',
            self::E.'0.object.owner' => 'another_player',
        ]];
        yield 'all other keeps its all' => ['Unit', '{Play} Defeat all other Units.', [
            self::E.'0.target.quantifier' => 'all',
            self::E.'0.target.other' => true,
        ]];
        yield 'other alone is a bare plural' => ['Unit', 'Other friendly Units have +2 power while attacking.', [
            self::E.'0.actor.quantifier' => '∅ quantifier',
            self::E.'0.actor.other' => true,
        ]];
    }

    /**
     * Every pronoun of the corpus has its antecedent: none is left for a reader to guess (ADR 0602) — but one, named:
     * Wired Reaver's « that Rival » points into the node `[BREACH] If you do, a Rival discards 1`, left unread while
     * `[BREACH]` waits for its rule (ADR 0805, cyberpunk E1/1.7).
     */
    public function testEveryPronounOfTheCorpusHasItsAntecedent(): void
    {
        $missing = [];
        foreach ($this->corpus() as ['card' => $card, 'artifact' => $artifact]) {
            foreach (self::pronouns($artifact['lines']) as $pronoun) {
                if (!isset($pronoun['antecedent'])) {
                    $missing[] = $card->slug.': '.$pronoun['text'];
                }
            }
        }

        self::assertSame(['wired-reaver: that Rival'], $missing);
    }

    /** The cards the analysis and the interaction index named (E5/2.8, E5/2.9) read the phrase they should. */
    public function testTheNamedCardsReadTheirAntecedent(): void
    {
        $cases = [
            ['take-control', self::E.'1.condition.subject.antecedent.text', 'A rival Unit'],
            ['arasaka-emergency-radioport', 'lines.1.ability.effects.1.target.antecedent.text', 'a friendly face-down Legend'],
            ['johnny-silverhand-rocking-renegade', self::E.'1.condition.subject.antecedent.text', 'A friendly Unit'],
            ['maelstrom-goons', 'lines.0.ability.condition.subject.antecedent.text', 'this Unit'],
            ['cyberpsychosis', self::E.'0.forEach.antecedent.text', 'an equipped Unit'],
            ['cyberpsychosis', self::E.'1.condition.event.actor.antecedent.text', 'an equipped Unit'],
            ['dum-dum-maelstrom-triggerman', 'lines.1.ability.effects.0.forEach.antecedent.text', 'a friendly Unit'],
            ['royce-psycho-on-the-edge', 'lines.1.ability.effects.0.forEach.antecedent.text', 'this Legend'],
            ['jackie-welles-pour-one-out-for-me', self::E.'1.condition.subject.antecedent.verbs', ['decrease']],
            ['kerry-eurodyne-axe-attitude-audience', 'lines.1.ability.effects.1.condition.subject.antecedent.verbs', ['roll']],
            ['rogue-amendiares-preem-solo', 'lines.1.ability.effects.1.condition.left.of.antecedent.verbs', ['steal']],
            ['valentino-guerrera', self::E.'0.target.allegianceByRule.allegiance', 'rival'],
            ['johnny-silverhand-never-stop-fighting', 'lines.1.ability.effects.0.target.allegianceByRule.allegiance', 'rival'],
        ];
        foreach ($cases as [$slug, $path, $expected]) {
            self::assertSame($expected, self::at(['lines' => $this->lines($slug)], $path), $slug.' '.$path);
        }
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<array<mixed>>
     */
    private static function pronouns(array $node): array
    {
        $found = [];
        if (\in_array($node['ref'] ?? null, self::PRONOUNS, true)) {
            $found[] = $node;
        }
        foreach ($node as $key => $child) {
            if (\is_array($child) && 'antecedent' !== $key) {
                array_push($found, ...self::pronouns($child));
            }
        }

        return $found;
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
        foreach (explode('.', $path) as $key) {
            if (!\is_array($node) || !\array_key_exists(ctype_digit($key) ? (int) $key : $key, $node)) {
                return '∅ '.$key;
            }
            $node = $node[ctype_digit($key) ? (int) $key : $key];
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

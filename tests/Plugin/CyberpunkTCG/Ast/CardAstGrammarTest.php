<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\AstCard;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **One case per form of the grammar, on a text written here** (cyberpunk E2/2.1). Each text is an invented line in
 * the game's words — never a card of the corpus —, compiled as a one-line card ; the case names the paths of the
 * artifact it checks, and the artifact must validate the schema.
 */
final class CardAstGrammarTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const A = 'lines.0.ability.';
    private const E = 'lines.0.ability.effects.0.';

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
        yield from self::lines();
        yield from self::linesMore();
        yield from self::headers();
        yield from self::headersMore();
        yield from self::conditions();
        yield from self::conditionsMore();
        yield from self::modifiers();
        yield from self::modifiersMore();
        yield from self::imperatives();
        yield from self::imperativesMore();
        yield from self::statements();
        yield from self::statementsMore();
        yield from self::choices();
    }

    public function testTwoPassesGiveTheSameBytes(): void
    {
        $card = new AstCard('test-card', '000', 'Test', 'Unit', ['test'], "{Play} Draw 1.\nThis Unit can't attack.");

        self::assertSame(
            json_encode($this->compiler()->compile($card), \JSON_THROW_ON_ERROR),
            json_encode($this->compiler()->compile($card), \JSON_THROW_ON_ERROR),
        );
    }

    public function testWhatNoTemplateReadsStaysUnparsedWithItsExactText(): void
    {
        $card = new AstCard('t', '0', 'T', 'Unit', ['test'], '{Play} Juggle three Gigs.');
        $artifact = $this->compiler()->compile($card);

        self::assertSame('unparsed', $artifact['status']);
        self::assertSame(
            ['kind' => 'unparsed', 'text' => 'Juggle three Gigs'],
            $artifact['lines'][0]['ability']['effects'][0],
        );
    }

    public function testAnEmptyCardIsEmpty(): void
    {
        $artifact = $this->compiler()->compile(new AstCard('t', '0', 'T', 'Legend', ['test'], null));

        self::assertSame(['empty', []], [$artifact['status'], $artifact['lines']]);
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function lines(): iterable
    {
        yield 'flavour' => [
            'Unit',
            '[Flavour] Chrome dreams.',
            ['lines.0.genre' => 'flavour', 'lines.0.status' => 'not_ability'],
        ];
        yield 'quoted flavour' => ['Unit', '"No future."', ['lines.0.genre' => 'flavour']];
        yield 'equip reminder' => [
            'Gear',
            '(Equip to a friendly Unit or face-up Legend.)',
            ['lines.0.genre' => 'equip_reminder', 'lines.0.rule' => '4.10'],
        ];
        yield 'rules reminder' => [
            'Unit',
            '(Units with power 0 don\'t steal Gigs.)',
            ['lines.0.genre' => 'rules_reminder', 'lines.0.rule' => null],
        ];
        yield 'keyword and its reminder' => [
            'Unit',
            '{Blocker} (You may spend this Unit to redirect a rival Unit\'s attack to it instead.)',
            [
                'lines.0.genre' => 'keyword',
                'lines.0.keywords' => ['blocker'],
                'lines.0.reminders.0' => 'You may spend this Unit to redirect a rival Unit\'s attack to it instead.',
            ],
        ];
        yield 'inline reminder kept' => [
            'Program',
            'Draw 1. (Don\'t reveal it.)',
            ['lines.0.reminders' => ['Don\'t reveal it.'], self::E.'verb' => 'draw'],
        ];
        yield 'program effect' => [
            'Program',
            'Draw 2.',
            ['lines.0.genre' => 'program_effect', 'lines.0.rule' => '4.14'],
        ];
        yield 'persistent' => [
            'Unit',
            'This Unit can\'t attack.',
            ['lines.0.genre' => 'persistent', 'lines.0.rule' => '10.22'],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function linesMore(): iterable
    {
        yield 'replacement' => [
            'Gear',
            'If this Unit would be defeated, defeat this Gear instead.',
            ['lines.0.genre' => 'replacement', self::E.'link' => 'instead', self::E.'condition.event.would' => true,],
        ];
        yield 'self cost of a program is persistent' => [
            'Program',
            'Play this Program for -1 €$ for each friendly Unit, to a minimum of 1 €$.',
            [
                'lines.0.genre' => 'persistent', self::A.'costChanges.0.costChange.value' => -1,
                self::A.'costChanges.0.minimum' => 1, self::A.'effects' => [],
            ],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function headers(): iterable
    {
        yield 'keyword trigger' => [
            'Unit',
            '{Play} Draw 1.',
            ['lines.0.genre' => 'triggered', self::A.'triggers.0.keyword' => 'play'],
        ];
        yield 'two keyword triggers' => [
            'Unit',
            '{Play} {Attack} Draw 1.',
            [self::A.'triggers.1.keyword' => 'attack'],
        ];
        yield 'call with a colon' => ['Legend', '{Call}: Draw 1.', [self::A.'triggers.0.keyword' => 'call']];
        yield 'when' => [
            'Unit',
            'When this Unit steals a Gig, draw 1.',
            [self::A.'triggers.0.timing' => 'when', self::A.'triggers.0.event.verbs' => ['steal'],],
        ];
        yield 'first time each turn' => [
            'Unit',
            'The first time this Unit is spent each turn, draw 1.',
            [self::A.'triggers.0.timing' => 'first_time_each_turn', self::A.'triggers.0.event.passive' => true,],
        ];
        yield 'end of your turn' => [
            'Unit',
            'At the end of your turn, ready this Unit.',
            [self::A.'triggers.0.timing' => 'end_of_your_turn'],
        ];
        yield 'start of your turn' => [
            'Legend',
            'At the start of your turn, draw 1.',
            [self::A.'triggers.0.timing' => 'start_of_your_turn'],
        ];
        yield 'wins a fight by a margin' => [
            'Unit',
            'When this Unit wins a fight by 4+ power, draw 1.',
            [self::A.'triggers.0.event.margin.value' => 4,],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function headersMore(): iterable
    {
        yield 'adjusts or swaps' => [
            'Unit',
            'When a Rival adjusts or swaps a friendly Gig, draw 1.',
            [self::A.'triggers.0.event.verbs' => ['adjust', 'swap'],],
        ];
        yield 'uses a keyword' => [
            'Unit',
            'When this Unit uses {Blocker}, draw 1.',
            [self::A.'triggers.0.event.keyword' => 'blocker'],
        ];
        yield 'spend cost' => [
            'Legend',
            '{Spend} Draw 1.',
            ['lines.0.genre' => 'activated', self::A.'cost.spend' => true],
        ];
        yield 'spend cost with a colon' => ['Legend', '{Spend}: Draw 1.', [self::A.'cost.spend' => true]];
        yield 'eddies and spend' => [
            'Legend',
            '{Quick} 2 €$, {Spend} Draw 1.',
            [self::A.'quick' => true, self::A.'cost.eddies' => 2, self::A.'cost.text' => '2 €$, {Spend}',],
        ];
        yield 'intervening if' => [
            'Unit',
            '{Attack} If this Unit has power 6+, draw 1.',
            [self::A.'condition.comparison' => 'ge', self::A.'condition.value' => 6,],
        ];
        yield 'delayed trigger of a program' => [
            'Program',
            'The next time a friendly Unit attacks this turn, draw 1.',
            [
                'lines.0.genre' => 'program_effect',
                self::E.'kind' => 'delayed',
                self::E.'trigger.timing' => 'next_time_this_turn',
            ],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function conditions(): iterable
    {
        $c = self::E.'condition.';
        yield 'control' => [
            'Program',
            'If you control a Gig with 6+ value, draw 1.',
            [$c.'test' => 'control', $c.'object.filters.0.value' => 6],
        ];
        yield 'control more' => [
            'Program',
            'If a Rival controls at least 3 more Gigs than you, draw 1.',
            [$c.'test' => 'control_more', $c.'margin' => 3],
        ];
        yield 'street cred than' => [
            'Program',
            'If you have more ☆ (Street Cred) than a Rival, draw 1.',
            [$c.'left.property' => 'street_cred', $c.'comparison' => 'gt',],
        ];
        yield 'street cred parity' => [
            'Program',
            'If your ☆ (Street Cred) is an odd number, draw 1.',
            [$c.'comparison' => 'odd'],
        ];
        yield 'quantities equal' => [
            'Program',
            'If its cost equals the value of a friendly Gig, draw 1.',
            [$c.'left.property' => 'cost', $c.'right.property' => 'value',],
        ];
        yield 'is' => ['Program', 'If it\'s a Gear, draw 1.', [$c.'test' => 'is', $c.'object.types' => ['gear']]];
        yield 'any' => [
            'Program',
            'If that Legend is CORPO or has {Blocker}, draw 1.',
            [$c.'test' => 'any', $c.'conditions.1.keyword' => 'blocker'],
        ];
        yield 'all' => [
            'Program',
            'If you control a Gig with an even value and a Gig with an odd value, draw 1.',
            [$c.'test' => 'all'],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function conditionsMore(): iterable
    {
        $c = self::E.'condition.';
        yield 'named' => [
            'Gear',
            'At the end of your turn, if this Unit is named "JOHNNY", draw 1.',
            [self::A.'condition.name' => 'JOHNNY'],
        ];
        yield 'empty zone' => [
            'Program',
            'If your fixer area is empty, draw 1.',
            [$c.'test' => 'empty', $c.'zone' => 'fixer_area'],
        ];
        yield 'becomes' => ['Program', 'If it becomes a max Gig, draw 1.', [$c.'test' => 'becomes']];
        yield 'past event' => [
            'Unit',
            'At the end of your turn, if this Unit stole a Gig this turn, draw 1.',
            [self::A.'condition.event.verbs' => ['steal'], self::A.'condition.event.duration' => 'this_turn',],
        ];
        yield 'unless' => [
            'Unit',
            'This Unit can\'t attack unless you played a Gear this turn.',
            [$c.'negated' => true],
        ];
        yield 'tail if' => [
            'Program',
            'Draw 2 if a Rival controls more Gigs than you.',
            [$c.'test' => 'control_more'],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function modifiers(): iterable
    {
        yield 'this turn' => [
            'Program',
            'Give a friendly Unit +2 power this turn.',
            [self::E.'duration' => 'this_turn', self::E.'power.value' => 2],
        ];
        yield 'until your next turn' => [
            'Program',
            'A rival Unit can\'t ready until your next turn.',
            [self::E.'duration' => 'until_your_next_turn'],
        ];
        yield 'for each' => ['Program', 'Draw 1 for each friendly min Gig.', [self::E.'forEach.states' => ['min']]];
        yield 'for free from zones' => [
            'Program',
            'Play a Unit with cost 2 or less from your hand or trash for free.',
            [self::E.'free' => true, self::E.'from' => ['hand', 'trash'],],
        ];
        yield 'random order' => ['Program', 'Bottom-deck the rest in a random order.', [self::E.'order' => 'random']];
        yield 'once' => ['Program', 'Reroll it once.', [self::E.'verb' => 'reroll', self::E.'frequency' => 'once']];
        yield 'while fighting' => [
            'Unit',
            'This Unit has +3 power while fighting a Legend.',
            [self::E.'while' => 'while_fighting', self::E.'object.types' => ['legend'],],
        ];
        yield 'while attacking' => [
            'Unit',
            'Other friendly Units have +1 power while attacking.',
            [self::E.'while' => 'while_attacking'],
        ];
        yield 'links' => [
            'Program',
            'You may discard 1. If you do, draw 2. Otherwise, draw 1.',
            ['lines.0.ability.effects.1.link' => 'if_you_do', 'lines.0.ability.effects.2.link' => 'otherwise',],
        ];
        yield 'instead with an ellipsis' => [
            'Program',
            'Spend a rival Unit with cost 3 or less. You may spend 2 instead.',
            ['lines.0.ability.effects.1.target.count' => 2, 'lines.0.ability.effects.1.target.types' => ['unit'],],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function modifiersMore(): iterable
    {
        yield 'then compound' => [
            'Unit',
            'At the end of your turn, draw 1, then discard 1.',
            ['lines.0.ability.effects.1.link' => 'then'],
        ];
        yield 'and compound borrows the actor' => [
            'Program',
            'Each player discards their hand and may draw 3.',
            ['lines.0.ability.effects.1.actor.players' => ['player'], 'lines.0.ability.effects.1.modality' => 'may',],
        ];
        yield 'pay to' => [
            'Legend',
            'If a friendly Unit would be defeated, you may pay 2 €$ to defeat this Legend instead.',
            [self::E.'verb' => 'pay', 'lines.0.ability.effects.1.verb' => 'defeat',],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function imperatives(): iterable
    {
        yield 'discard by a rival' => [
            'Program',
            'A Rival discards 2.',
            [self::E.'actor.players' => ['rival'], self::E.'target.count' => 2],
        ];
        yield 'defeat' => [
            'Program',
            'Defeat a rival Gear with power 1 or less.',
            [self::E.'target.filters.0.comparison' => 'le'],
        ];
        yield 'spend two targets' => [
            'Unit',
            '{Play} Spend this Unit and a rival Unit.',
            [self::E.'object' => '∅ object', 'lines.0.ability.effects.1.target.allegiance' => 'rival'],
        ];
        yield 'ready eddies' => ['Unit', '{Play} Ready 2 Eddies.', [self::E.'target.types' => ['eddie']]];
        yield 'give a keyword' => [
            'Program',
            'Give a friendly Unit {Adrenaline} this turn.',
            [self::E.'keyword' => 'adrenaline'],
        ];
        yield 'increase up to' => ['Program', 'Increase a Gig by up to 3.', [self::E.'amount.upTo' => true]];
        yield 'adjust by' => ['Program', 'Adjust a Gig by 2.', [self::E.'amount' => ['value' => 2]]];
        yield 'set' => [
            'Program',
            'Set a Gig to the same value as another Gig.',
            [self::E.'object.quantifier' => 'another'],
        ];
        yield 'swap' => ['Program', 'Swap a friendly Gig with a rival Gig.', [self::E.'verb' => 'swap']];
        yield 'steal' => ['Program', 'Steal a rival Gig.', [self::E.'verb' => 'steal']];
        yield 'trash n' => ['Program', 'Trash 2.', [self::E.'verb' => 'trash', self::E.'amount.value' => 2]];
        yield 'search the top' => [
            'Program',
            'Search the top 3 cards of your deck.',
            [self::E.'target.position' => 'top', self::E.'target.count' => 3],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function imperativesMore(): iterable
    {
        yield 'reveal and add' => [
            'Program',
            'Reveal a Unit and add it to your hand.',
            ['lines.0.ability.effects.1.to' => 'hand'],
        ];
        yield 'add from among them' => [
            'Program',
            'Add a Gear from among them to your hand.',
            [self::E.'source.ref' => 'among_them'],
        ];
        yield 'look at' => ['Unit', '{Attack} Look at a friendly face-down Legend.', [self::E.'verb' => 'look_at']];
        yield 'call for free' => [
            'Unit',
            '{Play} You may Call a Legend for free.',
            [self::E.'verb' => 'call', self::E.'free' => true],
        ];
        yield 'equip only' => ['Unit', 'Equip it only to another friendly Unit.', [self::E.'modality' => 'only']];
        yield 'move' => [
            'Legend',
            '{Spend} Move a Gear from this Legend to a friendly Unit.',
            [self::E.'source.ref' => 'this'],
        ];
        yield 'return' => [
            'Unit',
            'At the end of your turn, return this Unit to its owner\'s hand.',
            [self::E.'zoneOwner' => 'owner'],
        ];
        yield 'sell' => ['Program', 'Sell the top card of your deck.', [self::E.'verb' => 'sell']];
        yield 'ignore' => [
            'Legend',
            'When you roll in a Gig from your fixer area, you may ignore the result.',
            [self::E.'target.types' => ['result']],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function statements(): iterable
    {
        yield 'can only attack' => ['Unit', 'This Unit can only attack rival Units.', [self::E.'modality' => 'only']];
        yield 'can attack the turn it is played' => [
            'Unit',
            'This Unit can attack rival Units the turn it\'s played.',
            [self::E.'duration' => 'turn_played'],
        ];
        yield 'must attack' => [
            'Unit',
            '{Play} A rival Unit must attack next turn if it can.',
            [self::E.'modality' => 'must'],
        ];
        yield 'cannot steal' => [
            'Unit',
            'Rival Units can\'t steal friendly Gigs with value higher than their power.',
            [self::E.'modality' => 'cannot'],
        ];
        yield 'cannot be defeated in a fight' => [
            'Program',
            'A friendly Unit can\'t be defeated in a fight this turn.',
            [self::E.'inFight' => true],
        ];
        yield 'cannot be blocked' => [
            'Unit',
            'This Unit can\'t be blocked.',
            [self::E.'verb' => 'block', self::E.'passive' => true],
        ];
        yield 'has a keyword' => [
            'Unit',
            'This Unit has {Blocker}.',
            [self::E.'verb' => 'have', self::E.'keyword' => 'blocker'],
        ];
        yield 'gains power equal to' => [
            'Unit',
            '{Attack} This Unit gains power equal to a friendly max Gig this turn.',
            [self::E.'amount.equalTo.property' => 'value',],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function statementsMore(): iterable
    {
        yield 'steals fewer' => [
            'Program',
            'A rival Unit steals 1 fewer Gig this turn.',
            [self::E.'amount.fewer' => true],
        ];
        yield 'wins all fights' => [
            'Unit',
            'This Unit wins all fights against MERC Units.',
            [self::E.'target.tags' => ['MERC']],
        ];
        yield 'must pay to use' => [
            'Gear',
            'Rivals must pay +1 €$ to use {Go Solo}.',
            // A surcharge, not an obligation to use (FAQ Q217): no modality.
            [self::E.'costChange.value' => 1, self::E.'modality' => '∅ modality'],
        ];
        yield 'costs' => [
            'Legend',
            '{Spend} Draw 1. This effect costs -1 €$ for each friendly Gig.',
            [self::A.'costChanges.0.verb' => 'cost', self::A.'effects.1' => '∅ 1'],
        ];
    }

    /** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    private static function choices(): iterable
    {
        yield 'choose one, options on the next line' => [
            'Legend',
            "{Call} Choose one effect.\nDraw 1. // Ready 1 Eddie.",
            [
                self::E.'kind' => 'choice',
                self::E.'options.1.effects.0.verb' => 'ready',
                'lines.1.genre' => 'choice_options',
                'lines.1.ofLine' => 0,
            ],
        ];
        yield 'choose both instead' => [
            'Program',
            'Choose both instead.',
            [self::E.'mode' => 'both', self::E.'link' => 'instead'],
        ];
        yield 'chooses whether' => [
            'Program',
            'A Rival chooses whether you add them to your hand or trash them.',
            [self::E.'mode' => 'whether', self::E.'options.1.effects.0.verb' => 'trash',],
        ];
        yield 'choose a card type' => [
            'Unit',
            'At the end of your turn, choose a card type.',
            [self::E.'target.types' => ['card_type']],
        ];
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

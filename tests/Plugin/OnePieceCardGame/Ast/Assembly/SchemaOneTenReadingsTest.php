<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The schema 1.10, its five fields** (one-piece E4/5.1.31, ADR 0352, ADR 0353), on cards that print each form,
 * against their English text:
 *
 * - one GOLDEN test per family — the new goldens of the task (`producedBy` 5.1.31: a zone alternative, EB01-060; a
 *   Leader or a Character each with its own filter, P-136; the card a Character battled, ST08-013; the DON!! cards
 *   given to the Leader, P-159) and, for the two actors, the golden of OP05-058 refreshed with the reading (`covers`);
 * - the limits of each reading, on the cards that print the neighbouring form.
 */
final class SchemaOneTenReadingsTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden';

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function goldens(): iterable
    {
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.31') {
                yield $fixture['card'] => [$fixture];
            }
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('goldens')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = $this->corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testEveryFamilyHasItsGoldenCard(): void
    {
        $covers = [];
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            array_push($covers, ...(array) (json_decode((string) file_get_contents($file), true)['covers'] ?? []));
        }

        self::assertCount(4, iterator_to_array(self::goldens()));
        foreach (['zone_any_origin', 'zone_any_destination', 'zone_any_in_option', 'selector_one_of_recipient',
            'selector_one_of_target', 'battle_window_event', 'battle_battled_card', 'battle_attacking_card',
            'each_actor', 'given_to'] as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** 3.1, FAQ of ST13-003: an origin of two zones is one selection over both; a destination, a branch per card. */
    public function testAZoneAlternative(): void
    {
        $from = $this->artifact('ST13-003')['text'][1]['instructions'][0]['from'];
        self::assertSame([null, null, null], [$from['zone'], $from['owner'], $from['position']]);
        self::assertSame([['hand_zone', 'your'], ['trash_zone', 'your']], array_map(
            static fn (array $branch): array => [$branch['zone'], $branch['owner']],
            $from['any'],
        ));

        $to = $this->artifact('OP04-043')['text'][0]['instructions'][0]['to'];
        self::assertSame([['hand_zone', 'owners', null], ['deck_zone', 'their', 'bottom']], array_map(
            static fn (array $branch): array => [$branch['zone'], $branch['owner'], $branch['position']],
            $to['any'],
        ));

        // « from your deck or trash » (OP18-117), and inside an option of a cost (OP06-033 « from your hand or field »).
        $deck = $this->artifact('OP18-117')['text'][0]['instructions'][1]['from']['any'];
        self::assertSame(['deck_zone', 'trash_zone'], array_column($deck, 'zone'));
        $option = $this->artifact('OP06-033')['text'][0]['cost']['actions'][0]['instruction']['choices'][1][0];
        self::assertSame(['hand_zone', 'field'], array_column($option['from']['any'], 'zone'));
    }

    /** The limit: two descriptions each with its quantity before the zones stay the family `alternative`. */
    public function testTwoQuantitiesBeforeTheZonesStayUnread(): void
    {
        $instruction = $this->artifact('EB03-042')['text'][1]['instructions'][0];

        self::assertFalse($instruction['resolved']);
        self::assertStringStartsWith('or up to 1 [Nico Robin]', $instruction['_unparsed'][0]['text']);
    }

    /** 8.4.4: one of two groups, each with its own quantity and filters — the Leader's type does not bound the other. */
    public function testOneOfTwoRecipients(): void
    {
        $recipient = $this->artifact('OP13-044')['text'][0]['instructions'][0]['recipient'];
        self::assertSame([null, null, [], []], [$recipient['quantity'], $recipient['owner'], $recipient['categories'],
            $recipient['filters']]);
        [$leader, $character] = $recipient['oneOf'];
        self::assertSame([['leader'], 'your', null], [$leader['categories'], $leader['owner'], $leader['quantity']]);
        self::assertSame([['character'], 'exactly_n'], [$character['categories'],
            $character['quantity']['quantity']]);

        $this_ = $this->artifact('ST01-001')['text'][0]['instructions'][0]['recipient']['oneOf'];
        self::assertSame(['this', 'your'], array_column($this_, 'owner'));
    }

    /**
     * The limits: « Select your Leader or 1 of your … Characters » stays the two options of an `Alternative`; « to your
     * Leader or 1 of their Characters » names someone else and stays unread; one group of the composed category stays
     * that group.
     */
    public function testWhatIsNotOneOfTwoGroups(): void
    {
        $select = $this->artifact('OP14-060')['text'][0]['instructions'][0];
        self::assertCount(2, $select['choices']);

        $their = $this->assembled('OP15-010', 'Give up to 1 rested DON!! card to your Leader or 1 of their Characters.');
        self::assertFalse($their['text'][0]['instructions'][0]['resolved']);

        $composed = $this->artifact('EB01-002')['text'][0]['instructions'][0]['recipient'];
        self::assertSame(['leader_or_character'], $composed['categories']);
        self::assertArrayNotHasKey('oneOf', $composed);
    }

    /** 7.1.5.2, 7.1.1.1: the card of a battle — the object of the window's event, or the attacking card. */
    public function testTheCardOfABattle(): void
    {
        $effect = $this->artifact('OP04-047')['text'][0];
        $event = $effect['windows'][0]['event'];
        self::assertSame(['at_end_of_battle', 'battles', ['character']], [$effect['windows'][0]['window'],
            $event['predicate'], $event['object']['categories']]);
        $target = $effect['instructions'][0]['target'];
        self::assertSame(['opponents', ['character'], 'battled_card', $event['id']], [$target['owner'],
            $target['categories'], $target['battle']['card'], $target['battle']['event']]);

        $of = $this->artifact('OP04-069')['text'][0]['instructions'][0]['value']['value']['of'];
        self::assertSame([['leader', 'character'], 'attacking_card', null], [$of['categories'], $of['battle']['card'],
            $of['battle']['event']]);
    }

    /** 1.2: two players act, each on their own cards; « you each » is the stop condition's subject, `each`. */
    public function testTwoActors(): void
    {
        $instruction = $this->artifact('OP05-058')['text'][0]['instructions'][1];

        self::assertSame([true, true, ['self_player', 'opponent_player'], 'trash'], [$instruction['resolved'],
            $instruction['eachActor'], $instruction['actor']['categories'], $instruction['verb']]);
        self::assertSame(['each', ['self_player'], 5], [$instruction['until']['subject']['quantity']['quantity'],
            $instruction['until']['subject']['categories'], $instruction['until']['object']['quantity']['value']]);
        // The guard: « if you and your opponent have a total of … » is a condition, never two actors (the family
        // `coordinated_subject`, still named on the ledger).
        self::assertArrayNotHasKey('eachActor', $this->artifact('OP04-116')['text'][0]['instructions'][1]);
    }

    /** 6.5.5.1: the DON!! cards given to a card the group names; before the DON!!, « to » is the verb's recipient. */
    public function testTheDonGivenToACard(): void
    {
        $object = $this->artifact('P-159')['text'][0]['instructions'][0]['condition']['object'];
        self::assertSame([['don_card'], ['leader'], 'your', 't0.i0.c.object.holder'], [$object['categories'],
            $object['givenTo']['categories'], $object['givenTo']['owner'], $object['givenTo']['id']]);

        $give = $this->artifact('OP07-001')['text'][0]['instructions'][0];
        self::assertArrayNotHasKey('givenTo', $give['target']);
        self::assertSame(['character'], $give['recipient']['categories']);
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        self::assertNotNull($face, $number);

        return self::validated($number, $this->assemble($number, $face), $face);
    }

    /** @return array<string, mixed> the card's artifact compiled from another text */
    private function assembled(string $number, string $text): array
    {
        $other = new CardFace('en', $text, null);

        return self::validated($number, $this->assemble($number, $other), $other);
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return array<string, mixed>
     */
    private static function validated(string $number, array $artifact, CardFace $face): array
    {
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face->text, $face->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    /** @return array<string, mixed> */
    private function assemble(string $number, CardFace $face): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        if ($this->assembler === null) {
            $lexicon = new OnePieceLexicon($dictionary);
            $selectors = new OnePieceSelectorParser($lexicon, $dictionary);
            $this->assembler = new OnePieceAstAssembler(
                $lexicon,
                new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
                new OnePieceEffectSegmenter($lexicon, $dictionary),
                new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
                new OnePieceCostParser($lexicon, $selectors, $dictionary),
                $this->corpus(),
                $dictionary,
            );
        }

        return $this->assembler->assemble($number, $face);
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function canonical(array $node): array
    {
        if (!array_is_list($node)) {
            ksort($node);
        }

        return array_map(
            static fn (mixed $value): mixed => \is_array($value) ? self::canonical($value) : $value,
            $node,
        );
    }

    private function corpus(): TrackedCardCorpus
    {
        return $this->corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}

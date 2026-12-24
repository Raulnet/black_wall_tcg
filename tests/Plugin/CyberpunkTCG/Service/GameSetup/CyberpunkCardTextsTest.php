<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCardInfo;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRefusalText;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustReader;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * What PHP writes of the cards beside the view the engine serves — cyberpunk E9/4.2, E9/4.4: the refusal named for the
 * seat (ADR 0741), the « Info » of each card it sees, each keyword with its definition and rule (ADR 0788) — at the
 * recorded points of `cyberpunk-board`. No table is read.
 */
final class CyberpunkCardTextsTest extends KernelTestCase
{
    use RequiresTheEngine;

    private const string FIXTURE = __DIR__ . '/../../../../js/e2e/fixtures/cyberpunk-board.json';

    /** The recorded game has no seed: an answer is judged with a declaration, which nothing here draws from. */
    private const array DECLARED = ['rolls' => [[14, 9]]];

    private const string REFUSAL = 'Missing 3 €$: Augmented Negotiators costs 3, Player 1 has 0 €$ payable.'
        . ' A cost is paid in full.';

    /** ADR 0741: the card the seat holds is named by its name; the code and the rule do not change. */
    public function test_a_refusal_names_the_card_the_seat_sees_by_its_name(): void
    {
        $state = self::point('refused');
        $refused = self::service(CyberpunkRustEngine::class)->answer($state, 0, 'play_unit:s0-m04', self::DECLARED);

        self::assertSame('11.1.2', $refused->rule);
        self::assertStringContainsString('s0-m04', (string) $refused->reason, 'the engine keeps its words');
        self::assertSame(self::REFUSAL, self::readable((string) $refused->reason, $state, 0));
    }

    /** ADR 0741: a card the seat does not see is never named — its area and its seat. */
    public function test_a_refusal_never_names_a_card_hidden_to_the_seat(): void
    {
        $state = self::point('refused');
        $rival = $state->payload['seats'][1]['zones']['hand'][0];
        $reason = (string) self::service(CyberpunkRustEngine::class)
            ->answer($state, 0, 'play_unit:' . $rival['id'], self::DECLARED)->reason;
        self::assertStringContainsString($rival['id'], $reason);

        $read = self::readable($reason, $state, 0);
        self::assertStringStartsWith('a hidden card in Player 2\'s hand is not in the hand of Player 1', $read);
        self::assertStringNotContainsString('s1-hand-00', $read, 'E9/5.42: its area and its seat, never its rank');
        self::assertStringNotContainsString($rival['id'], $read);
        self::assertStringNotContainsString((new CyberpunkPrintedCards())->name($rival['card']), $read);
        self::assertStringNotContainsString($rival['card'], $read);

        self::assertSame(
            'play_unit:a hidden card in Player 1\'s hand by a hidden card',
            self::readable('play_unit:s0-m04 by augmented-negotiators', $state, 1),
            'the other seat\'s hand',
        );
        self::assertSame(
            'Player 1\'s d6, Player 2\'s Gig area, Player 2, e4',
            self::readable('s0-d6, s1-gig, seat 1, e4', $state, 0),
            'E9/5.42: a die, a Gig area and a seat by the name of the seat; an effect stays as written',
        );
    }

    /** What « Info » shows of each card the seat sees — and nothing of a card it does not. */
    public function test_info_serves_the_text_keywords_and_ram_of_each_card_seen(): void
    {
        $state = self::point('play-gear');
        $view = self::service(CyberpunkRustReader::class)->view($state, 0);
        $cards = CyberpunkCardInfo::of($view['state'], new CyberpunkPrintedCards());

        self::assertSame(['name', 'text', 'keywords', 'keywordDefinitions', 'ram'], array_keys($cards['riot-shield']));
        self::assertContains('blocker', $cards['riot-shield']['keywords']);
        self::assertNotEmpty($cards['riot-shield']['text']);
        self::assertEquals(['color' => 'Green', 'amount' => 2], $cards['riot-shield']['ram']);
        $seen = [];
        foreach ($view['state']['seats'] as $seat) {
            foreach ($seat['zones'] as $pieces) {
                $seen = [...$seen, ...array_filter(array_column($pieces, 'card'))];
            }
        }
        self::assertEqualsCanonicalizing(array_values(array_unique($seen)), array_keys($cards));
        foreach ($state->payload['seats'][1]['zones']['hand'] as $hidden) {
            if (!\in_array($hidden['card'], $seen, true)) {
                self::assertArrayNotHasKey($hidden['card'], $cards, 'a card of the rival hand only');
            }
        }
    }

    /** ADR 0788: each keyword beside the list the screen reads, its definition the rulebook's `{rule}.1`. */
    public function test_each_keyword_is_served_with_its_name_definition_and_rule(): void
    {
        $view = self::service(CyberpunkRustReader::class)->view(self::point('play-gear'), 0);
        $card = CyberpunkCardInfo::of($view['state'], new CyberpunkPrintedCards())['riot-shield'];

        self::assertSame($card['keywords'], array_column($card['keywordDefinitions'], 'id'));
        self::assertSame([
            'id' => 'blocker',
            'name' => 'Blocker',
            'definition' => 'The {BLOCKER} keyword is shorthand for “When a rival Unit attacks, you may spend this Unit'
                . ' to redirect the attack to it instead.“',
            'rule' => '11.28',
        ], $card['keywordDefinitions'][array_search('blocker', $card['keywords'], true)]);
    }

    /**
     * ADR 0788: every keyword of the dictionary has its definition; an undeclared one serves `null`, and so does one
     * the rulebook does not define yet (`[BREACH]`, `[CHROME X]`, ADR 0805): no definition is invented.
     */
    public function test_every_declared_keyword_has_a_definition(): void
    {
        $keywords = (new CyberpunkPrintedCards())->keywords();
        $dictionary = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/Resources/Dictionary/keywords.json'),
            true,
        );
        foreach ($dictionary['keywords'] as $entry) {
            $read = $keywords->of($entry['id']);
            self::assertSame($entry['rule'], $read['rule'], $entry['id']);
            if ($entry['defined'] === false) {
                self::assertNull($read['definition'], $entry['id']);
                continue;
            }
            self::assertNotNull($read['definition'], $entry['id']);
        }
        self::assertSame('Go Solo', $keywords->of('go_solo')['name']);
        self::assertSame('Street Cred', $keywords->of('street_cred')['name']);
        self::assertSame('€$', $keywords->of('eddies')['name']);
        self::assertSame(
            ['id' => 'nothing', 'name' => 'nothing', 'definition' => null, 'rule' => null],
            $keywords->of('nothing'),
        );
    }

    private static function readable(string $reason, CyberpunkStatePayload $state, int $viewer): string
    {
        $view = self::service(CyberpunkRustReader::class)->view($state, $viewer);

        return CyberpunkRefusalText::readable(
            $reason,
            CyberpunkRefusalText::known($state, $view['state']),
            new CyberpunkPrintedCards(),
        );
    }

    private static function point(string $name): CyberpunkStatePayload
    {
        foreach (E2eFixtureFile::read(self::FIXTURE)->record()['points'] as $point) {
            if ($name === $point['name']) {
                return new CyberpunkStatePayload($point['schemaVersion'], $point['state']);
            }
        }

        self::fail('No point ' . $name);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}

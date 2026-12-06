<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceBuildInteractions;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceDescriptionPhrase;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceInteractionsView;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceKeyLabel;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefusal;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefused;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Tests\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionChainsAgreementTest;
use App\Tests\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceTrackedDecks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * `OnePieceBuildInteractions` on the six lists of `Resources/Decks/` — one-piece E8/3.1.
 *
 * Held: what the screen shows is resolved by the server — each card's name, illustration, page and preview, each key's
 * English label COMPOSED (never the raw value of the index), each rule's number, label and page, each aside's reason
 * in plain English; the families in the dictionary's order; the graph follows the deck's current list; « not
 * measured » without artifacts, distinct from an empty graph; a deck without a Leader refused with its reason.
 */
final class OnePieceBuildInteractionsTest extends TestCase
{
    private OnePieceTrackedDecks $decks;

    protected function setUp(): void
    {
        self::assertTrue(OnePieceTrackedDecks::artifactsOnDisk(), 'make onepiece-ast-generate, onepiece-index-build');
        $this->decks = new OnePieceTrackedDecks();
    }

    /** @return array<string, array{string}> */
    public static function lists(): array
    {
        return OnePieceInteractionChainsAgreementTest::lists();
    }

    #[DataProvider('lists')]
    public function test_everything_the_screen_shows_is_resolved_by_the_server(string $file): void
    {
        $deck = $this->decks->deck($file);
        $ids = $this->numberCards($deck);
        $view = $this->service()->of($deck);

        self::assertSame('measured', $view['status']);
        self::assertNull($view['reason']);
        self::assertSame(['id' => null, 'name' => $deck->getName(), 'revision' => 1], $view['deck']);
        self::assertNotSame([], $view['keys']);
        foreach ($view['cards'] as $card) {
            self::assertNotNull($card['name'], $card['number']);
            self::assertNotNull($card['image'], $card['number']);
            self::assertSame('/cards/' . $ids[$card['number']], $card['path']);
            self::assertSame('/cards/' . $ids[$card['number']] . '/preview', $card['preview']);
        }
        foreach ($view['keys'] as $key) {
            self::assertDoesNotMatchRegularExpression('/[a-z_]+:\S/', $key['label'], $key['id']);
            self::assertStringNotContainsString('{value}', $key['label'], $key['id']);
        }
        foreach ($view['rules'] as $rule) {
            self::assertSame('/rules/' . $rule['number'] . '?game=7', $rule['path']);
            self::assertNotSame('', $rule['label']);
        }
        foreach ($view['aside'] as $aside) {
            self::assertDoesNotMatchRegularExpression('/^[a-z_]+$/', $aside['reasonLabel'], $aside['reason']);
        }
        $families = array_column($view['families'], 'id');
        self::assertSame(array_values(array_intersect($this->familyOrder(), $families)), $families);
        self::assertSame(\count($view['keys']), array_sum(array_column($view['families'], 'keys')));
    }

    public function test_the_labels_are_composed_for_the_screen(): void
    {
        $koala = $this->labels('koala_hand_cream_11_10_2026.txt');
        self::assertSame('{Elbaph} type card', $koala['type:type:card|type:Elbaph@own']);
        self::assertSame(
            'Character with a cost of 12 or more',
            $koala['bound:bound:character|cost:or_more:12@unsided'],
        );
        self::assertSame('2 Life cards or less', $koala['life_low:life_low:2@own']);
        self::assertSame(
            "Your opponent's Character with a cost of 6 or less",
            $koala['opponent_bound:opponent_bound:character|cost:or_less:6@opponent'],
        );
        $teach = $this->labels('black_teach_sabotee_yp_11_08_2026.txt');
        $leader = 'leader_condition:leader_condition:type:Blackbeard Pirates@own';
        self::assertSame('Leader: {Blackbeard Pirates} type', $teach[$leader]);
        self::assertSame('DON!! on your field', $teach['don_field:don_field@own']);
        self::assertSame('Black card', $teach['color:color:card|color:noir@own']);
    }

    public function test_an_unsided_key_keeps_its_mark_and_the_aside_says_its_reason(): void
    {
        $view = $this->service()->of($this->decks->deck('demonstration-ace-rouge.txt'));
        $aside = [];
        foreach ($view['aside'] as $entry) {
            $aside[$entry['number']] = [$entry['reasonLabel'], $entry['label']];
        }

        self::assertSame(['Only the card itself provides it', '{Alabasta} type Character'], $aside['OP18-014']);
        self::assertSame(['No card of the deck and no rule provides it', '[Monkey.D.Luffy]'], $aside['OP16-118']);
        self::assertSame(
            ['The Leader does not meet this condition', 'Leader: [Edward.Newgate]'],
            $aside['OP17-013'],
        );
        $teach = $this->service()->of($this->decks->deck('black_teach_sabotee_yp_11_08_2026.txt'));
        $marks = array_column($teach['keys'], 'mark', 'id');
        self::assertSame('Your opponent can also fill it', $marks['bound:character|cost:or_less:3@unsided']);
        self::assertNull($marks['trash@own']);
    }

    public function test_the_graph_follows_the_current_list(): void
    {
        $deck = $this->decks->deck('demonstration-ace-rouge.txt');
        $service = $this->service();
        self::assertContains('OP18-014', array_column($service->of($deck)['aside'], 'number'));

        foreach ($deck->getDeckCards()->toArray() as $row) {
            if ('OP18-014' === ($row->getCard() instanceof CardOnePiece
                ? $row->getCard()->getCardNumber() : null)) {
                $deck->removeDeckCard($row);
            }
        }
        $view = $service->of($deck);

        self::assertNotContains('OP18-014', array_column($view['aside'], 'number'));
        self::assertNotContains('OP18-014', array_column($view['cards'], 'number'));
    }

    public function test_without_artifacts_the_graph_is_not_measured_never_empty(): void
    {
        $view = $this->service('/nonexistent')->of($this->decks->deck('koala_hand_cream_11_10_2026.txt'));

        self::assertSame('not_measured', $view['status']);
        self::assertStringContainsString('onepiece-ast-generate', (string) $view['reason']);
        self::assertSame([], $view['keys']);
        self::assertSame([], $view['families']);
    }

    public function test_a_deck_without_a_leader_is_refused_with_its_reason(): void
    {
        $deck = $this->decks->deck('koala_hand_cream_11_10_2026.txt');
        foreach ($deck->getDeckCards()->toArray() as $row) {
            if ($row->getCard() instanceof CardOnePiece
                && OnePieceCardCategory::Leader === $row->getCard()->getCategory()) {
                $deck->removeDeckCard($row);
            }
        }

        try {
            $this->service()->of($deck);
            self::fail('A deck without a Leader is refused.');
        } catch (OnePiecePopulationRefused $refused) {
            self::assertSame(OnePiecePopulationRefusal::NoLeader, $refused->reason);
            self::assertNotSame('', $refused->getMessage());
        }
    }

    private function service(?string $compiled = null): OnePieceBuildInteractions
    {
        $project = OnePieceTrackedDecks::PROJECT;
        $routes = new RouteCollection();
        $routes->add('app_card_show', new Route('/cards/{id}'));
        $routes->add('app_card_preview', new Route('/cards/{id}/preview'));
        $routes->add('app_rule_show', new Route('/rules/{index}'));
        $vocabulary = new OnePieceInteractionVocabulary($project);
        $phrase = new OnePieceDescriptionPhrase(new OnePieceKeywordDictionary(
            $project . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json',
        ));
        $view = new OnePieceInteractionsView(
            new UrlGenerator($routes, new RequestContext()),
            new OnePieceKeyLabel($vocabulary, $phrase),
            $vocabulary,
        );

        return new OnePieceBuildInteractions(
            new OnePieceDeckPopulation(),
            new OnePieceCompiledKnowledge($compiled ?? $project),
            $view,
            $project,
        );
    }

    /**
     * Gives each printing of the deck an id, as the database would, and the deck's game the id 7.
     *
     * @return array<string, int> card number => the id of its printing
     */
    private function numberCards(Deck $deck): array
    {
        $ids = [];
        $id = new \ReflectionProperty(Card::class, 'id');
        foreach ($deck->getDeckCards() as $row) {
            $card = $row->getCard();
            if ($card instanceof CardOnePiece) {
                $ids[(string) $card->getCardNumber()] ??= 1000 + \count($ids);
                $id->setValue($card, $ids[(string) $card->getCardNumber()]);
            }
        }
        $game = $deck->getGame();
        self::assertNotNull($game);
        (new \ReflectionProperty($game, 'id'))->setValue($game, 7);

        return $ids;
    }

    /** @return array<string, string> `form:key@side` => its label */
    private function labels(string $file): array
    {
        $labels = [];
        foreach ($this->service()->of($this->decks->deck($file))['keys'] as $key) {
            $labels[$key['form'] . ':' . $key['id']] = $key['label'];
        }

        return $labels;
    }

    /** @return list<string> */
    private function familyOrder(): array
    {
        return array_column((new OnePieceInteractionVocabulary(OnePieceTrackedDecks::PROJECT))->families(), 'id');
    }
}

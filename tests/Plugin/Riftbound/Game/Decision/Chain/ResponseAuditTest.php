<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCard;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCards;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAudit;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\TestCase;

/**
 * **`ResponseAudit`, la porte 4** (E3/2.13) — les quatre classes de `ResponseAudit.php#la-regle`, sur le siège 1 lu
 * par le siège 0. Les cartes de la fixture : une réaction gratuite, une réaction à 2, une action à 0, une unité qui
 * porte une activation (`repeatable`), une unité vanille.
 */
final class ResponseAuditTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Chain/ResponseAudit.php';

    private const ALLOWED = [
        'App\\Plugin\\Riftbound\\Game\\Decision\\',
        'App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\',
        'App\\Core\\Evaluation\\',
    ];

    private const FREE_REACTION = 'ogn-001-298';
    private const REACTION_TWO = 'ogn-002-298';
    private const ACTION_ZERO = 'ogn-003-298';
    private const ACTIVATOR = 'ogn-004-298';
    private const VANILLA = 'ogn-005-298';
    private const ACTIVATOR_TWO = 'ogn-006-298';

    public function testNoReadyRuneNoActivationEmptyRangeIsNone(): void
    {
        $result = $this->audit($this->seat(hand: 3, runes: ['exhausted']), $this->checked([self::REACTION_TWO => 1]));

        self::assertSame(ResponseClass::None, $result->class);
        self::assertSame([
            'hand_size:3', 'ready_runes:0', 'public_activations:0', 'unclassified_permanents:0',
            'zero_cost_reactions_in_range:0', 'min_reaction_cost:2', 'range_cards_not_in_classification:0',
        ], $result->reasons);
        self::assertFalse($result->blocks());
    }

    public function testWithoutTheBoxAndANonEmptyHandItIsUncertainNeverNone(): void
    {
        $result = $this->audit($this->seat(hand: 3, runes: ['exhausted']), $this->unchecked());

        self::assertSame(ResponseClass::Uncertain, $result->class);
        self::assertContains('opponent_decklist_not_checked', $result->reasons);
        self::assertNotContains('min_reaction_cost:none', $result->reasons);
        self::assertFalse($result->blocks());
    }

    public function testAnEmptyHandIsNoneWithoutTheBox(): void
    {
        $result = $this->audit($this->seat(hand: 0, runes: ['exhausted']), $this->unchecked());

        self::assertSame(ResponseClass::None, $result->class);
        self::assertNotContains('opponent_decklist_not_checked', $result->reasons);
        self::assertContains('min_reaction_cost:none', $result->reasons);
    }

    public function testAFreeReactionInRangeWithoutRunesIsUncertain(): void
    {
        $result = $this->audit($this->seat(hand: 3, runes: ['exhausted']), $this->checked([self::FREE_REACTION => 2]));

        self::assertSame(ResponseClass::Uncertain, $result->class);
        self::assertContains('zero_cost_reactions_in_range:1', $result->reasons);
        self::assertContains('min_reaction_cost:0', $result->reasons);
        self::assertFalse($result->blocks());
    }

    /** Une réaction à coût nul vue autant de fois que la liste en déclare a quitté la plage. */
    public function testSeenCardsShrinkTheRange(): void
    {
        $seen = new SeenCards([1 => [new SeenCard(self::FREE_REACTION, 2, ZoneId::Trash)]]);
        $result = $this->audit(
            $this->seat(hand: 3, runes: ['exhausted']),
            $this->checked([self::FREE_REACTION => 2, self::ACTION_ZERO => 3], $seen),
        );

        self::assertSame(ResponseClass::None, $result->class);
        self::assertContains('zero_cost_reactions_in_range:0', $result->reasons);
        self::assertContains('min_reaction_cost:none', $result->reasons);
    }

    /** Une réaction gratuite et des runes prêtes : la réponse est ouverte, pas incertaine. */
    public function testAFreeReactionWithReadyRunesIsOpen(): void
    {
        $result = $this->audit($this->seat(hand: 3, runes: ['ready']), $this->checked([self::FREE_REACTION => 1]));

        self::assertSame(ResponseClass::Open, $result->class);
    }

    /** Une carte de la liste que la section ne porte pas : comptée, et la plage n'est pas lue — jamais `none`. */
    public function testARangeCardOutsideTheClassificationIsCounted(): void
    {
        $result = $this->audit(
            $this->seat(hand: 3, runes: ['exhausted']),
            $this->checked(['ogn-999-298' => 3, self::REACTION_TWO => 1]),
        );

        self::assertSame(ResponseClass::Uncertain, $result->class);
        self::assertContains('range_cards_not_in_classification:1', $result->reasons);
    }

    public function testFewerReadyRunesThanTheCheapestReactionIsLimited(): void
    {
        $result = $this->audit(
            $this->seat(hand: 3, runes: ['ready', 'exhausted']),
            $this->checked([self::REACTION_TWO => 3]),
        );

        self::assertSame(ResponseClass::Limited, $result->class);
        self::assertContains('ready_runes:1', $result->reasons);
        self::assertContains('min_reaction_cost:2', $result->reasons);
    }

    public function testEnoughReadyRunesForTheCheapestReactionIsOpen(): void
    {
        $result = $this->audit(
            $this->seat(hand: 3, runes: ['ready', 'ready']),
            $this->checked([self::REACTION_TWO => 3]),
        );

        self::assertSame(ResponseClass::Open, $result->class);
        self::assertFalse($result->blocks());
    }

    public function testOneActivationAndNoRuneIsLimited(): void
    {
        $result = $this->audit(
            $this->seat(hand: 3, runes: ['exhausted'], units: [self::ACTIVATOR, self::VANILLA]),
            $this->checked([self::REACTION_TWO => 1]),
        );

        self::assertSame(ResponseClass::Limited, $result->class);
        self::assertContains('public_activations:1', $result->reasons);
    }

    public function testSeveralActivationsAreOpenEvenWithoutTheBox(): void
    {
        $result = $this->audit(
            $this->seat(hand: 3, runes: ['exhausted'], units: [self::ACTIVATOR, self::ACTIVATOR_TWO]),
            $this->unchecked(),
        );

        self::assertSame(ResponseClass::Open, $result->class);
        self::assertContains('public_activations:2', $result->reasons);
    }

    public function testATriggeredPublicEffectIsUncertainAndSaid(): void
    {
        $result = $this->audit(
            $this->seat(hand: 0, runes: ['exhausted']),
            $this->unchecked(),
            ['ogn-004-298:recurring'],
        );

        self::assertSame(ResponseClass::Uncertain, $result->class);
        self::assertSame(['triggered:ogn-004-298:recurring'], \array_slice($result->reasons, -1));
        self::assertFalse($result->blocks());
    }

    public function testAMissingClassificationWithPublicCardsIsUncertain(): void
    {
        $result = $this->audit(
            $this->seat(hand: 0, runes: ['exhausted'], units: [self::VANILLA]),
            $this->unchecked(classification: false),
        );

        self::assertSame(ResponseClass::Uncertain, $result->class);
        self::assertSame(['hand_size:0', 'ready_runes:0', 'classification_not_read', 'zero_cost_reactions_in_range:0',
            'min_reaction_cost:none'], $result->reasons);
    }

    public function testAMissingClassificationWithNothingPublicAndAnEmptyHandIsNone(): void
    {
        $result = $this->audit($this->seat(hand: 0, runes: []), $this->unchecked(classification: false));

        self::assertSame(ResponseClass::None, $result->class);
    }

    public function testUnservedRuneStatesAreUncertain(): void
    {
        $result = $this->audit($this->seat(hand: 0, runes: [null]), $this->unchecked());

        self::assertSame(ResponseClass::Uncertain, $result->class);
        self::assertContains('rune_states_not_served', $result->reasons);
    }

    /** La Champion Zone est publique : sa réaction se lit sans la case. */
    public function testTheChampionZoneIsReadWithoutTheBox(): void
    {
        $result = $this->audit(
            $this->seat(hand: 0, runes: ['ready', 'ready'], champion: [self::REACTION_TWO]),
            $this->unchecked(),
        );

        self::assertSame(ResponseClass::Open, $result->class);
        self::assertContains('min_reaction_cost:2', $result->reasons);
    }

    public function testItRefusesToAuditItsOwnSeatAndARepeatedTrigger(): void
    {
        try {
            (new ResponseAudit())->audit($this->facts($this->seat(hand: 0, runes: [])), 0, $this->unchecked(), []);
            self::fail('Seat 0 audited itself.');
        } catch (\InvalidArgumentException) {
        }
        $this->expectException(\InvalidArgumentException::class);
        $this->audit($this->seat(hand: 0, runes: []), $this->unchecked(), ['x', 'x']);
    }

    /** La frontière : rien de `Game\` hors `Game\Decision\`, `Ast\Index\Classification\`, `Core\Evaluation\`. */
    public function testTheBoundary(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use\s+([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            $inside = array_filter(self::ALLOWED, static fn (string $prefix): bool => str_starts_with($use, $prefix));
            self::assertNotSame([], $inside, $use);
        }
        self::assertStringNotContainsString('Boardgame', $source);
        self::assertStringNotContainsString('function __construct', $source);
    }

    /** Aucun littéral numérique hors `declare(strict_types=1)` (`ResponseAudit.php#la-regle`). */
    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame([], $literals);
    }

    /** @param list<string> $triggered */
    private function audit(SeatPublicFacts $seat, PlayGameContext $context, array $triggered = []): ResponseAuditResult
    {
        return (new ResponseAudit())->audit($this->facts($seat), 1, $context, $triggered);
    }

    private function facts(SeatPublicFacts $opponent): PublicFacts
    {
        $own = new SeatPublicFacts(4, 30, 10, [], [], [], [], [], [], [], [], [], 0, 0, [], [], []);

        return new PublicFacts([0 => $own, 1 => $opponent], [], [], new PublicTurn(1, 0, 'main'), []);
    }

    /**
     * @param list<'ready'|'exhausted'|null> $runes
     * @param list<string>                   $units  en Base
     * @param list<string>                   $champion
     */
    private function seat(int $hand, array $runes, array $units = [], array $champion = []): SeatPublicFacts
    {
        $runeIds = [];
        $states = [];
        foreach ($runes as $i => $state) {
            $runeIds[] = 'rune-' . $i;
            $states['rune-' . $i] = $state;
        }

        return new SeatPublicFacts(
            $hand,
            30,
            10,
            [],
            [],
            $units,
            $runeIds,
            $champion,
            [],
            [],
            [],
            [],
            0,
            0,
            [],
            $states,
            [],
        );
    }

    /** @param array<string, int> $list */
    private function checked(array $list, ?SeenCards $seen = null): PlayGameContext
    {
        $boxes = InformationBoxes::forPlay(
            InformationBox::PublicInformation,
            InformationBox::OpponentDecklist,
            InformationBox::SeenCardsCount,
        );
        $main = [];
        foreach ($list as $cardId => $quantity) {
            $main[$cardId] = ['card' => new CardRiftbound(), 'quantity' => $quantity];
        }
        $opponent = new RiftboundDeckComposition($main, 39, ['fury' => 12], 12);
        $knowledge = new Knowledge(
            $boxes,
            publicFacts: $this->facts($this->seat(hand: 0, runes: [])),
            seenCards: $seen ?? new SeenCards([1 => []]),
            opponentDecklist: $opponent,
        );

        return new PlayGameContext(
            0,
            $boxes,
            $this->own(),
            $knowledge,
            Projection::none(),
            $opponent,
            null,
            null,
            $this->classification(),
        );
    }

    private function unchecked(bool $classification = true): PlayGameContext
    {
        return new PlayGameContext(
            0,
            InformationBoxes::forPlay(),
            $this->own(),
            Knowledge::empty(),
            Projection::none(),
            null,
            null,
            null,
            $classification ? $this->classification() : null,
        );
    }

    private function own(): RiftboundDeckComposition
    {
        return new RiftboundDeckComposition([], 39, ['fury' => 12], 12);
    }

    private function classification(): ClassificationSection
    {
        $effect = static fn (string $cadence, string $speed): array => [
            'family' => 'removal', 'cadence' => $cadence, 'side' => 'opponent', 'speed' => $speed,
        ];
        $cards = [
            self::FREE_REACTION => [0, [$effect('one_shot', 'reaction')]],
            self::REACTION_TWO => [2, [$effect('one_shot', 'reaction')]],
            self::ACTION_ZERO => [0, [$effect('one_shot', 'action')]],
            self::ACTIVATOR => [3, [$effect('repeatable', 'neutral_open')]],
            self::VANILLA => [2, []],
            self::ACTIVATOR_TWO => [3, [$effect('repeatable', 'neutral_open')]],
        ];
        $entries = [];
        $unclassified = [];
        foreach ($cards as $cardId => [$energy, $effects]) {
            $entries[$cardId] = [
                'cardId' => $cardId, 'publicCode' => strtoupper($cardId), 'energy' => $energy, 'power' => null,
                'might' => null, 'effects' => $effects, 'resources' => [], 'replaceablePower' => 'none',
                'championTag' => null,
            ];
            if ([] === $effects) {
                $unclassified[] = $cardId;
            }
        }
        $content = ['cards' => $entries, 'unclassified' => $unclassified];
        $section = ['version' => (string) ClassificationVersion::fromSection('1.3', $content)] + $content;

        return ClassificationSection::fromArray($section, '1.3');
    }
}

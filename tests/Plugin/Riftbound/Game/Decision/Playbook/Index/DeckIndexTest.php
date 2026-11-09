<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexVersion;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusedUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\ResolvedPrecondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\UnservablePlay;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **L'index d'un deck en objets** (task E2/1.14) : construction, « aucun usage » est une réponse, la cascade des
 * versions dans les deux sens, et chaque refus d'{@see InvalidDeckIndex}.
 */
final class DeckIndexTest extends TestCase
{
    private const PLAYBOOK = 'sha256:bfc0a9f7bd4b73c81a175c5ff77d60fab9e2d197375bdfaa139449f14ffe40c3';
    private const OTHER_PLAYBOOK = 'sha256:0000000000000000000000000000000000000000000000000000000000000000';

    public function testItCarriesWhatTheSchemaDescribes(): void
    {
        $index = self::index();

        self::assertSame('lux_proving_grounds', $index->deck);
        self::assertSame(['ogn-001-298', 'ogn-002-298', 'ogn-004-298'], array_keys($index->cards));
        self::assertCount(1, $index->refused);
        self::assertSame(['ogn-003-298'], $index->unclassified);
        self::assertSame([], $index->unservable);
        self::assertCount(1, self::index(unservable: [self::unservable('candidate-play')])->unservable);

        $usage = $index->usagesOf('ogn-001-298')[0];
        self::assertSame('early-pressure', $usage->play->id);
        self::assertSame(1, $usage->play->version);
        self::assertSame('develop', $usage->step);
        self::assertSame(PreconditionVariable::TurnNumber, $usage->preconditions[0]->variable);
        self::assertSame(PreconditionOperator::AtMost, $usage->preconditions[0]->operator);
        self::assertSame(3, $usage->preconditions[0]->value);
        self::assertSame(InformationBox::PublicInformation, $usage->preconditions[0]->box);
        self::assertSame(1, $usage->reservation->of(CostDimension::Energy));
    }

    public function testACardWithoutUsageAndAnAbsentCardBothAnswerAnEmptyList(): void
    {
        $index = self::index();

        self::assertSame([], $index->usagesOf('ogn-002-298'));
        self::assertSame([], $index->usagesOf('ogn-999-298'));
        self::assertSame([], $index->usagesOf('not a card id'));
    }

    public function testServesStepListsTheCardsInCardIdOrder(): void
    {
        $index = self::index();

        self::assertSame(['ogn-001-298', 'ogn-004-298'], $index->servesStep('early-pressure', 'develop'));
        self::assertSame(['ogn-004-298'], $index->servesStep('early-pressure', 'push'));
        self::assertSame([], $index->servesStep('early-pressure', 'absent'));
        self::assertSame([], $index->servesStep('absent', 'develop'));
    }

    public function testTheVersionIsStaleWhenEitherHalfMoves(): void
    {
        $classification = self::classification('ab');
        $version = new DeckIndexVersion(self::PLAYBOOK, $classification);

        self::assertFalse($version->isStaleAgainst(self::PLAYBOOK, self::classification('ab')));
        self::assertTrue($version->isStaleAgainst(self::OTHER_PLAYBOOK, $classification));
        self::assertTrue($version->isStaleAgainst(self::PLAYBOOK, self::classification('cd')));
        $otherSchema = new ClassificationVersion('1.4', $classification->fingerprint);
        self::assertTrue($version->isStaleAgainst(self::PLAYBOOK, $otherSchema));
        self::assertTrue($version->isStaleAgainst(self::OTHER_PLAYBOOK, self::classification('cd')));
    }

    public function testEqualsComparesBothHalves(): void
    {
        $version = new DeckIndexVersion(self::PLAYBOOK, self::classification('ab'));

        self::assertTrue($version->equals(new DeckIndexVersion(self::PLAYBOOK, self::classification('ab'))));
        self::assertFalse($version->equals(new DeckIndexVersion(self::OTHER_PLAYBOOK, self::classification('ab'))));
        self::assertFalse($version->equals(new DeckIndexVersion(self::PLAYBOOK, self::classification('cd'))));
    }

    /** @param \Closure(): mixed $build */
    #[DataProvider('refusals')]
    public function testEachRefusalIsNamed(\Closure $build, string $refusal): void
    {
        try {
            $build();
            self::fail("Le refus {$refusal} n'a pas été levé.");
        } catch (InvalidDeckIndex $error) {
            self::assertSame($refusal, $error->refusal, $error->getMessage());
        }
    }

    /** @return iterable<string, array{\Closure(): mixed, string}> */
    public static function refusals(): iterable
    {
        yield 'slug de deck' => [
            static fn (): DeckIndex => self::index(deck: 'Lux Proving Grounds'),
            InvalidDeckIndex::PATTERN,
        ];
        yield 'identifiant de carte' => [
            static fn (): DeckIndex => self::index(cards: ['OGN 001' => []]),
            InvalidDeckIndex::PATTERN,
        ];
        yield 'identifiant non classé' => [
            static fn (): DeckIndex => self::index(unclassified: ['ogn_003']),
            InvalidDeckIndex::PATTERN,
        ];
        yield 'étape' => [
            static fn (): CardUsage => self::usage('early-pressure', 'Develop'),
            InvalidDeckIndex::PATTERN,
        ];
        yield 'play d\'un refus' => [
            static fn (): RefusedUsage => self::refusal(
                'ogn-001-298',
                'Early',
                null,
                null,
                RefusalReason::CardUnclassified,
            ),
            InvalidDeckIndex::PATTERN,
        ];
        yield 'version de Playbook' => [
            static fn (): DeckIndexVersion => new DeckIndexVersion('sha256:abc', self::classification('ab')),
            InvalidDeckIndex::INVALID_VERSION,
        ];
        yield 'non classée deux fois' => [
            static fn (): DeckIndex => self::index(unclassified: ['ogn-003-298', 'ogn-003-298']),
            InvalidDeckIndex::DUPLICATE_UNCLASSIFIED,
        ];
        yield 'usage en double' => [
            static fn (): DeckIndex => self::index(cards: [
                'ogn-001-298' => [self::usage('early-pressure', 'develop'), self::usage('early-pressure', 'develop')],
            ]),
            InvalidDeckIndex::DUPLICATE_USAGE,
        ];
        yield 'refusé et servi' => [
            static fn (): DeckIndex => self::index(refused: [self::hidden('ogn-001-298', 'develop')]),
            InvalidDeckIndex::REFUSED_AND_SERVED,
        ];
        yield 'non classée avec un usage' => [
            static fn (): DeckIndex => self::index(unclassified: ['ogn-001-298']),
            InvalidDeckIndex::UNCLASSIFIED_WITH_USAGE,
        ];
        yield 'refus card_unclassified non listé' => [
            static fn (): DeckIndex => self::index(refused: [
                self::refusal('ogn-002-298', 'early-pressure', null, null, RefusalReason::CardUnclassified),
            ]),
            InvalidDeckIndex::UNCLASSIFIED_REFUSAL_UNLISTED,
        ];
        yield 'hidden_at_level sans case' => [
            static fn (): RefusedUsage => new RefusedUsage(
                'ogn-002-298',
                'early-pressure',
                'develop',
                PreconditionVariable::OpponentHandSize,
                null,
                RefusalReason::HiddenAtLevel,
            ),
            InvalidDeckIndex::REFUSAL_SHAPE,
        ];
        yield 'card_unclassified avec une variable' => [
            static fn (): RefusedUsage => new RefusedUsage(
                'ogn-002-298',
                'early-pressure',
                'develop',
                PreconditionVariable::TurnNumber,
                null,
                RefusalReason::CardUnclassified,
            ),
            InvalidDeckIndex::REFUSAL_SHAPE,
        ];
        yield 'Play non servi deux fois' => [
            static fn (): DeckIndex => self::index(
                unservable: [self::unservable('candidate-play'), self::unservable('candidate-play')],
            ),
            InvalidDeckIndex::DUPLICATE_UNSERVABLE,
        ];
        yield 'Play servi et non servi' => [
            static fn (): DeckIndex => self::index(unservable: [self::unservable('early-pressure')]),
            InvalidDeckIndex::SERVED_AND_UNSERVABLE,
        ];
        yield 'Play non servi à un statut qui sert' => [
            static fn (): UnservablePlay => new UnservablePlay(
                new PlayReference('validated-play', 1, PlayRole::Main),
                PlayStatus::Integrated,
            ),
            InvalidDeckIndex::SERVING_STATUS,
        ];
        yield 'précondition résolue contre full_state' => [
            static fn (): ResolvedPrecondition => new ResolvedPrecondition(
                PreconditionVariable::OpponentHandSize,
                PreconditionOperator::AtLeast,
                2,
                InformationBox::FullState,
            ),
            InvalidDeckIndex::FULL_STATE_BOX,
        ];
    }

    public function testEachReasonSaysWhatItCarries(): void
    {
        $hand = PreconditionVariable::OpponentHandSize;
        $refusals = [
            self::refusal('ogn-002-298', 'p', $hand, InformationBox::OpponentDecklist, RefusalReason::HiddenAtLevel),
            self::refusal('ogn-003-298', 'p', null, null, RefusalReason::CardUnclassified),
        ];

        self::assertCount(2, self::index(refused: $refusals)->refused);
    }

    public function testAResolvedPreconditionKeepsThePlayTypeRefusals(): void
    {
        $this->expectException(InvalidPlay::class);

        new ResolvedPrecondition(
            PreconditionVariable::TurnNumber,
            PreconditionOperator::Contains,
            3,
            InformationBox::PublicInformation,
        );
    }

    /**
     * @param array<string, list<CardUsage>>|null $cards
     * @param list<RefusedUsage>|null             $refused
     * @param list<string>                        $unclassified
     * @param list<UnservablePlay>                $unservable
     */
    private static function index(
        string $deck = 'lux_proving_grounds',
        ?array $cards = null,
        ?array $refused = null,
        array $unclassified = ['ogn-003-298'],
        array $unservable = [],
    ): DeckIndex {
        return new DeckIndex(
            $deck,
            new DeckIndexVersion(self::PLAYBOOK, self::classification('ab')),
            $cards ?? [
                'ogn-001-298' => [self::usage('early-pressure', 'develop')],
                'ogn-002-298' => [],
                'ogn-004-298' => [self::usage('early-pressure', 'push'), self::usage('early-pressure', 'develop')],
            ],
            $refused ?? [self::hidden('ogn-002-298', 'develop')],
            $unclassified,
            $unservable,
        );
    }

    private static function unservable(string $play): UnservablePlay
    {
        return new UnservablePlay(new PlayReference($play, 1, PlayRole::Variant), PlayStatus::Candidate);
    }

    private static function usage(string $play, string $step): CardUsage
    {
        return new CardUsage(
            new PlayReference($play, 1, PlayRole::Main),
            $step,
            [ResolvedPrecondition::of(
                new Precondition(PreconditionVariable::TurnNumber, PreconditionOperator::AtMost, 3),
                InformationBox::PublicInformation,
            )],
            Reservation::fromArray(['energy' => 1]),
        );
    }

    private static function hidden(string $cardId, string $step): RefusedUsage
    {
        return new RefusedUsage(
            $cardId,
            'early-pressure',
            $step,
            PreconditionVariable::OpponentHandSize,
            InformationBox::OpponentDecklist,
            RefusalReason::HiddenAtLevel,
        );
    }

    private static function refusal(
        string $cardId,
        string $play,
        ?PreconditionVariable $variable,
        ?InformationBox $box,
        RefusalReason $reason,
    ): RefusedUsage {
        return new RefusedUsage($cardId, $play, 'develop', $variable, $box, $reason);
    }

    private static function classification(string $hex): ClassificationVersion
    {
        return new ClassificationVersion('1.3', 'sha256:' . str_repeat($hex, 32));
    }
}

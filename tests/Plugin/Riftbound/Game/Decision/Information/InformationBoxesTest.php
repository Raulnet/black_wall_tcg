<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Information;

use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use PHPUnit\Framework\TestCase;

/**
 * L'ensemble coché validé, contre la fiche 1.5 et la guideline §2.2.
 */
final class InformationBoxesTest extends TestCase
{
    public function testDrawProbabilitiesAloneIsRefusedNamingTheMissingDependency(): void
    {
        try {
            InformationBoxes::forPlay(InformationBox::DrawProbabilities);
            self::fail('draw_probabilities without its dependencies must be refused');
        } catch (InformationBoxesException $e) {
            self::assertSame(InformationBox::DrawProbabilities, $e->box);
            self::assertSame(InformationBox::OwnDecklist, $e->dependency);
            self::assertStringContainsString('draw_probabilities', $e->getMessage());
            self::assertStringContainsString('own_decklist', $e->getMessage());
        }
    }

    /** Une dépendance de second rang manque aussi : `seen_cards_count` sans `public_information`. */
    public function testATransitiveDependencyIsRefusedToo(): void
    {
        try {
            InformationBoxes::forAnalysis(
                InformationBox::OwnDecklist,
                InformationBox::SeenCardsCount,
                InformationBox::DrawProbabilities,
            );
            self::fail('seen_cards_count without public_information must be refused');
        } catch (InformationBoxesException $e) {
            self::assertSame(InformationBox::SeenCardsCount, $e->box);
            self::assertSame(InformationBox::PublicInformation, $e->dependency);
        }
    }

    public function testFullStateIsRefusedInPlay(): void
    {
        try {
            InformationBoxes::forPlay(InformationBox::FullState);
            self::fail('full_state must never be checkable in play');
        } catch (InformationBoxesException $e) {
            self::assertSame(InformationBox::FullState, $e->box);
            self::assertNull($e->dependency);
        }
    }

    public function testFullStateIsAcceptedInAnalysis(): void
    {
        self::assertTrue(InformationBoxes::forAnalysis(InformationBox::FullState)->has(InformationBox::FullState));
    }

    public function testLevelThreeIsRefusedInPlayAndAcceptedInAnalysis(): void
    {
        self::assertTrue(InformationBoxes::fromLevel(InformationLevel::Three, false)->has(InformationBox::FullState));

        $this->expectException(InformationBoxesException::class);
        InformationBoxes::fromLevel(InformationLevel::Three, true);
    }

    /** `fromLevel` → `ids` → `fromIds` est l'identité, pour les trois niveaux, en analyse et (1, 2) en jeu. */
    public function testLevelIdsRoundTripIsTheIdentity(): void
    {
        foreach (InformationLevel::cases() as $level) {
            $expected = array_map(static fn (InformationBox $b): string => $b->value, $level->boxes());
            $modes = $level === InformationLevel::Three ? [false] : [true, false];
            foreach ($modes as $forPlay) {
                $ids = InformationBoxes::fromLevel($level, $forPlay)->ids();
                self::assertSame($expected, $ids, $level->name);
                self::assertSame($ids, InformationBoxes::fromIds($ids, $forPlay)->ids(), $level->name);
            }
        }
    }

    public function testAnUnknownIdIsRefusedByName(): void
    {
        try {
            InformationBoxes::fromIds(['own_hand', 'opponent_hand'], true);
            self::fail('an unknown id must be refused');
        } catch (InformationBoxesException $e) {
            self::assertSame('opponent_hand', $e->id);
            self::assertStringContainsString('opponent_hand', $e->getMessage());
        }
    }

    public function testDuplicatesAreMergedAndOrderIsTheVocabularys(): void
    {
        $boxes = InformationBoxes::forPlay(
            InformationBox::PublicInformation,
            InformationBox::OwnHand,
            InformationBox::OwnHand,
            InformationBox::PublicInformation,
        );

        self::assertSame(['own_hand', 'public_information'], $boxes->ids());
        self::assertSame(['own_hand', 'public_information'], InformationBoxes::fromIds(
            ['public_information', 'own_hand', 'own_hand'],
            true,
        )->ids());
    }

    public function testHasAnswersForEveryBox(): void
    {
        $boxes = InformationBoxes::fromLevel(InformationLevel::One, true);

        foreach (InformationBox::cases() as $box) {
            self::assertSame(in_array($box, InformationLevel::One->boxes(), true), $boxes->has($box), $box->value);
        }
    }

    /** La dépendance n'est jamais ajoutée en silence (`#dependances`). */
    public function testNoDependencyIsAddedSilently(): void
    {
        $boxes = InformationBoxes::forPlay(InformationBox::PublicInformation, InformationBox::SeenCardsCount);

        self::assertSame(['public_information', 'seen_cards_count'], $boxes->ids());
        self::assertFalse($boxes->has(InformationBox::OwnDecklist));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Task E2/3.2 — le magasin des Plays, sur `Resources/Plays/` réel et sur `Fixtures/PlayStore/`. Les trois réponses
 * vides de `ServablePlays` (`#trois-vides`) ont chacune leur test : magasin vide, aucune référence, références qui ne
 * servent pas.
 */
final class PlayStoreTest extends TestCase
{
    private const RESOURCES = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Plays';

    private const FIXTURES = __DIR__ . '/../../Fixtures/PlayStore';

    public function testTheRealStoreHoldsTheThreeCandidatesSortedById(): void
    {
        $store = new PlayStore(self::RESOURCES, new PlayReader());

        self::assertSame(
            ['early-pressure@1', 'first-entrant-punish@1', 'score-lead-hold-retake@1'],
            array_map(static fn (Play $play): string => $play->id . '@' . $play->version, $store->all()),
        );
        foreach ($store->all() as $play) {
            self::assertSame(PlayStatus::Candidate, $play->status);
        }
        self::assertSame('early-pressure', $store->find('early-pressure', 1)?->id);
        self::assertNull($store->find('early-pressure', 2));
        self::assertNull($store->find('unknown-play', 1));
        self::assertSame(1, $store->latest('first-entrant-punish')?->version);
        self::assertNull($store->latest('unknown-play'));
    }

    public function testCandidatesReferencedByAPlaybookAreNotServed(): void
    {
        $store = new PlayStore(self::RESOURCES, new PlayReader());
        $served = $store->servableFor(self::v2([
            new PlayReference('early-pressure', 1, PlayRole::Main),
            new PlayReference('first-entrant-punish', 1, PlayRole::Defense),
            new PlayReference('score-lead-hold-retake', 1, PlayRole::Variant),
        ]));

        self::assertFalse($served->emptyStore);
        self::assertFalse($served->noneReferenced);
        self::assertSame([], $served->plays);
        self::assertTrue($served->isEmpty());
        self::assertSame(
            [
                ['early-pressure', PlayStatus::Candidate],
                ['first-entrant-punish', PlayStatus::Candidate],
                ['score-lead-hold-retake', PlayStatus::Candidate],
            ],
            array_map(
                static fn (array $entry): array => [$entry['reference']->id, $entry['status']],
                $served->notServable,
            ),
        );
    }

    public function testValidatedAndIntegratedPlaysAreServedInReferenceOrder(): void
    {
        $store = new PlayStore(self::FIXTURES . '/served', new PlayReader());
        $served = $store->servableFor(self::v2([
            new PlayReference('integrated-play', 2, PlayRole::Main),
            new PlayReference('validated-play', 1, PlayRole::Variant),
            new PlayReference('candidate-play', 1, PlayRole::Fallback),
        ]));

        self::assertSame(
            ['integrated-play', 'validated-play'],
            array_map(static fn (Play $play): string => $play->id, $served->plays),
        );
        self::assertSame(PlayStatus::Integrated, $served->plays[0]->status);
        self::assertSame(PlayStatus::Validated, $served->plays[1]->status);
        self::assertCount(1, $served->notServable);
        self::assertSame('candidate-play', $served->notServable[0]['reference']->id);
        self::assertSame(PlayStatus::Candidate, $served->notServable[0]['status']);
        self::assertFalse($served->emptyStore);
        self::assertFalse($served->noneReferenced);
    }

    public function testThePinnedVersionIsReadAndNeverReplacedByTheLatest(): void
    {
        $store = new PlayStore(self::FIXTURES . '/served', new PlayReader());

        self::assertSame(
            ['candidate-play@1', 'integrated-play@1', 'integrated-play@2', 'validated-play@1'],
            array_map(static fn (Play $play): string => $play->id . '@' . $play->version, $store->all()),
        );
        self::assertSame(2, $store->latest('integrated-play')?->version);
        self::assertSame(PlayStatus::Candidate, $store->find('integrated-play', 1)?->status);

        $served = $store->servableFor(self::v2([new PlayReference('integrated-play', 1, PlayRole::Main)]));
        self::assertSame([], $served->plays);
        self::assertSame(PlayStatus::Candidate, $served->notServable[0]['status']);
    }

    public function testAReferenceToAnAbsentVersionIsNotServableWithANullStatus(): void
    {
        $store = new PlayStore(self::FIXTURES . '/served', new PlayReader());
        $served = $store->servableFor(self::v2([
            new PlayReference('validated-play', 3, PlayRole::Main),
            new PlayReference('never-written', 1, PlayRole::Defense),
        ]));

        self::assertSame([], $served->plays);
        self::assertSame(
            [['validated-play', 3, null], ['never-written', 1, null]],
            array_map(
                static fn (array $entry): array => [
                    $entry['reference']->id,
                    $entry['reference']->version,
                    $entry['status'],
                ],
                $served->notServable,
            ),
        );
        self::assertFalse($served->emptyStore);
        self::assertFalse($served->noneReferenced);
    }

    public function testAV1PlaybookReferencesNoPlay(): void
    {
        $store = new PlayStore(self::FIXTURES . '/served', new PlayReader());
        $served = $store->servableFor(self::v1());

        self::assertTrue($served->noneReferenced);
        self::assertFalse($served->emptyStore);
        self::assertSame([], $served->notServable);
        self::assertSame([], $served->plays);
    }

    public function testAFolderWithoutPlayFilesIsAnEmptyStoreAndTheTwoFlagsAreIndependent(): void
    {
        $store = new PlayStore(self::FIXTURES . '/empty', new PlayReader());
        self::assertSame([], $store->all());
        self::assertNull($store->latest('validated-play'));

        $referenced = $store->servableFor(self::v2([new PlayReference('validated-play', 1, PlayRole::Main)]));
        self::assertTrue($referenced->emptyStore);
        self::assertFalse($referenced->noneReferenced);
        self::assertSame('validated-play', $referenced->notServable[0]['reference']->id);
        self::assertNull($referenced->notServable[0]['status']);

        $v1 = $store->servableFor(self::v1());
        self::assertTrue($v1->emptyStore);
        self::assertTrue($v1->noneReferenced);
        self::assertSame([], $v1->notServable);
    }

    public function testTwoFilesWithTheSameIdAndVersionAreRefusedWithBothPaths(): void
    {
        $dir = self::FIXTURES . '/duplicate';
        try {
            new PlayStore($dir, new PlayReader());
            self::fail('A duplicate id@version must be refused.');
        } catch (InvalidPlay $refusal) {
            self::assertSame(InvalidPlay::DUPLICATE_PLAY, $refusal->refusal);
            self::assertSame($dir . '/second/twin-play.json', $refusal->playFile);
            self::assertStringContainsString($dir . '/first/twin-play.json', $refusal->getMessage());
            self::assertStringContainsString($dir . '/second/twin-play.json', $refusal->getMessage());
        }
    }

    public function testAnAbsentFolderIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PlayStore(self::FIXTURES . '/absent', new PlayReader());
    }

    /** @param list<PlayReference> $plays */
    private static function v2(array $plays): DeckPlaybook
    {
        return new DeckPlaybook(
            'Fixture Store',
            null,
            [new PlaybookEntry('any', null, 'at_least_one_playable_card')],
            formatVersion: DeckPlaybook::FORMAT_V2,
            plays: $plays,
        );
    }

    private static function v1(): DeckPlaybook
    {
        return new DeckPlaybook('Fixture Store', null, [new PlaybookEntry('any', null, 'at_least_one_playable_card')]);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Context;

use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Exception\OfflineReadingAbsent;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexVersion;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.4 — le contexte de jeu porte l'index du deck, le Playbook et la classification, **lus**, optionnels et
 * dits (`PlayGameContext.php#precalcule`, `#optionnel`) ; guideline §4, ⚖️ E3-6 : jamais l'AST en partie.
 */
final class PlayGameContextOfflineTest extends TestCase
{
    private const CONTEXT_DIR = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Context';

    private const PLAYBOOK_FINGERPRINT = 'sha256:bfc0a9f7bd4b73c81a175c5ff77d60fab9e2d197375bdfaa139449f14ffe40c3';

    /** @return iterable<string, array{string}> */
    public static function readings(): iterable
    {
        yield 'deck index' => [OfflineReadingAbsent::DECK_INDEX];
        yield 'playbook' => [OfflineReadingAbsent::PLAYBOOK];
        yield 'classification' => [OfflineReadingAbsent::CLASSIFICATION];
    }

    /** Un contexte sans lecture précalculée — la forme de chaque appelant de E1 — dit l'absence et refuse la lecture. */
    #[DataProvider('readings')]
    public function testAnAbsentReadingSaysSoAndIsRefusedNamingIt(string $reading): void
    {
        $context = $this->context();

        self::assertFalse($this->hasReading($context, $reading));

        try {
            $this->read($context, $reading);
            self::fail(sprintf('"%s" is not carried: reading it must be refused', $reading));
        } catch (OfflineReadingAbsent $e) {
            self::assertSame($reading, $e->reading);
            self::assertStringContainsString($reading, $e->getMessage());
        }
    }

    /** Portées, les trois se rendent telles quelles, et chacune expose sa version (pour la 1.17). */
    public function testCarriedReadingsAreGivenWithTheirVersions(): void
    {
        $index = $this->deckIndex();
        $playbook = $this->playbook();
        $classification = $this->classification();
        $context = $this->context($index, $playbook, $classification);

        foreach (self::readings() as [$reading]) {
            self::assertTrue($this->hasReading($context, $reading), $reading);
        }
        self::assertSame($index, $context->deckIndex());
        self::assertSame($playbook, $context->playbook());
        self::assertSame($classification, $context->classification());

        self::assertSame(self::PLAYBOOK_FINGERPRINT, $context->deckIndex()->version->playbook);
        self::assertSame(self::PLAYBOOK_FINGERPRINT, $context->playbook()->version);
        self::assertInstanceOf(ClassificationVersion::class, $context->classification()->version);
        self::assertSame('1.3', $context->classification()->version->schemaVersion);
        self::assertNotNull($context->classification()->cardOf('fixture-vanilla'));
    }

    /** Une lecture n'entraîne pas les autres : chacune est optionnelle pour son compte. */
    public function testEachReadingIsOptionalOnItsOwn(): void
    {
        $context = $this->context(playbook: $this->playbook());

        self::assertTrue($context->hasPlaybook());
        self::assertFalse($context->hasDeckIndex());
        self::assertFalse($context->hasClassification());
    }

    /** Une section d'index 1.2 (sans version) n'est pas une classification : elle est tenue pour absente. */
    public function testAnAbsentClassificationSectionIsNotCarried(): void
    {
        $context = $this->context(classification: ClassificationSection::absent());

        self::assertFalse($context->hasClassification());
        $this->expectException(OfflineReadingAbsent::class);
        $context->classification();
    }

    /** §4 : rien d'`Ast\` n'est importé par `Game/Decision/Context/`, hors `Ast\Index\Classification\`. */
    public function testTheContextImportsNothingFromAstButTheClassification(): void
    {
        $files = glob(self::CONTEXT_DIR . '/*.php');
        self::assertNotFalse($files);
        self::assertNotSame([], $files);

        $seen = 0;
        foreach ($files as $path) {
            $code = (string) file_get_contents($path);
            preg_match_all('/^use\s+([^;]+);/m', $code, $matches);
            foreach ($matches[1] as $import) {
                if (!str_starts_with($import, 'App\\Plugin\\Riftbound\\Ast\\')) {
                    continue;
                }
                ++$seen;
                self::assertStringStartsWith('App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\', $import, sprintf(
                    '%s imports %s: the play context never reads the AST (guideline §4)',
                    basename($path),
                    $import,
                ));
            }
            // Le docblock NOMME le dossier pour dire qu'il n'est pas lu ; c'est le code qui ne doit pas le citer.
            self::assertFalse(str_contains($this->withoutComments($code), 'Resources/Knowledge'), basename($path));
        }
        self::assertGreaterThan(0, $seen, 'the classification import is seen, so the scan reads the uses');
    }

    private function withoutComments(string $code): string
    {
        $kept = '';
        foreach (token_get_all($code) as $token) {
            if (\is_array($token) && \in_array($token[0], [\T_COMMENT, \T_DOC_COMMENT], true)) {
                continue;
            }
            $kept .= \is_array($token) ? $token[1] : $token;
        }

        return $kept;
    }

    private function hasReading(PlayGameContext $context, string $reading): bool
    {
        return match ($reading) {
            OfflineReadingAbsent::DECK_INDEX => $context->hasDeckIndex(),
            OfflineReadingAbsent::PLAYBOOK => $context->hasPlaybook(),
            default => $context->hasClassification(),
        };
    }

    private function read(PlayGameContext $context, string $reading): object
    {
        return match ($reading) {
            OfflineReadingAbsent::DECK_INDEX => $context->deckIndex(),
            OfflineReadingAbsent::PLAYBOOK => $context->playbook(),
            default => $context->classification(),
        };
    }

    private function context(
        ?DeckIndex $index = null,
        ?DeckPlaybook $playbook = null,
        ?ClassificationSection $classification = null,
    ): PlayGameContext {
        return new PlayGameContext(
            1,
            InformationBoxes::fromLevel(InformationLevel::One, true),
            new RiftboundDeckComposition([], 39, ['fury' => 12], 12),
            Knowledge::empty(),
            Projection::none(),
            deckIndex: $index,
            playbook: $playbook,
            classification: $classification,
        );
    }

    private function classification(): ClassificationSection
    {
        $card = new CardClassification(
            'fixture-vanilla',
            'FIX-001/001',
            2,
            null,
            3,
            [],
            [],
            ReplaceablePower::CheapBody,
            null,
        );
        $content = [
            'cards' => ['fixture-vanilla' => $card->jsonSerialize()],
            'unclassified' => ['fixture-vanilla'],
        ];
        $section = ['version' => (string) ClassificationVersion::fromSection('1.3', $content)] + $content;

        return ClassificationSection::fromArray($section, '1.3');
    }

    private function deckIndex(): DeckIndex
    {
        return new DeckIndex(
            'lux_proving_grounds',
            new DeckIndexVersion(
                self::PLAYBOOK_FINGERPRINT,
                new ClassificationVersion('1.3', 'sha256:' . str_repeat('ab', 32)),
            ),
            ['ogn-001-298' => []],
            [],
            [],
            [],
        );
    }

    private function playbook(): DeckPlaybook
    {
        return new DeckPlaybook(
            'Lux Proving Grounds',
            null,
            [new PlaybookEntry('any', null, 'at_least_one_playable_card')],
            self::PLAYBOOK_FINGERPRINT,
        );
    }
}

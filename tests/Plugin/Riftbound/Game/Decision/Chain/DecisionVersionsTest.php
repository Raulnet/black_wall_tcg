<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionVersions;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluatorVersion;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.17 — `DecisionVersions`, ce que la guideline §10 enregistre dans `detail.versions` (⚖️ E3-10) : huit
 * clefs triées, `null` écrit tel quel, les cases rangées dans l'ordre du vocabulaire, les refus. La frontière et
 * l'absence de littéral numérique du dossier sont dans {@see OptionTest} ; le garde ⚖️ E2-2 (aucun fichier de
 * `Game/` ne nomme la classe de version de la classification) dans `ClassificationVersionTest`.
 */
final class DecisionVersionsTest extends TestCase
{
    private const CLASSIFICATION = '1.3:sha256:9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';

    private const DECK_INDEX = 'sha256:2c26b46b68ffc68ff99b453c1d30413413422d706483bfa0f98a5e886266e7ae';

    public function testTheFormOfDetailVersions(): void
    {
        self::assertSame(
            [
                'belief' => '1',
                'boxes' => ['own_decklist', 'own_hand', 'public_information'],
                'classification' => self::CLASSIFICATION,
                'deckIndex' => self::DECK_INDEX,
                'evaluator' => '1',
                'playbook' => ['slug' => 'lux-proving-grounds', 'version' => '3'],
                'plays' => [['id' => 'lux-tempo', 'version' => 2], ['id' => 'lux-defense', 'version' => 1]],
                'seed' => 17,
            ],
            self::full()->toArray(),
        );
    }

    public function testExactlyEightSortedKeys(): void
    {
        $encoded = json_encode(self::full()->toArray(), \JSON_THROW_ON_ERROR);
        $written = json_decode($encoded, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($written);
        $keys = array_keys($written);
        $sorted = $keys;
        sort($sorted, \SORT_STRING);

        self::assertCount(8, $keys);
        self::assertSame($sorted, $keys);
        self::assertSame(
            ['belief', 'boxes', 'classification', 'deckIndex', 'evaluator', 'playbook', 'plays', 'seed'],
            $keys,
        );
    }

    public function testToArrayIsStable(): void
    {
        $encoded = json_encode(self::full()->toArray(), \JSON_THROW_ON_ERROR);

        self::assertSame($encoded, json_encode(self::full()->toArray(), \JSON_THROW_ON_ERROR));
        self::assertSame(self::full()->toArray(), json_decode($encoded, true, 512, \JSON_THROW_ON_ERROR));
    }

    /** `#null` — une version absente est une réponse : sa clef reste, sa valeur est `null`. */
    public function testAnAbsentVersionIsWrittenNull(): void
    {
        $versions = new DecisionVersions('1', '1', null, [], null, null, null, []);

        self::assertSame(
            [
                'belief' => '1',
                'boxes' => [],
                'classification' => null,
                'deckIndex' => null,
                'evaluator' => '1',
                'playbook' => null,
                'plays' => [],
                'seed' => null,
            ],
            $versions->toArray(),
        );
        self::assertStringContainsString('"playbook":null', json_encode($versions->toArray(), \JSON_THROW_ON_ERROR));
    }

    /** `#boxes` — l'ordre du vocabulaire, quel que soit l'ordre de saisie ; les doublons fusionnent. */
    public function testBoxesAreSortedInTheOrderOfTheVocabulary(): void
    {
        $all = array_map(static fn (InformationBox $box): string => $box->value, InformationBox::cases());
        $versions = new DecisionVersions('1', '1', null, [], null, null, null, array_reverse($all));

        self::assertSame($all, $versions->boxes);
        $twice = new DecisionVersions('1', '1', null, [], null, null, null, ['own_hand', 'own_decklist', 'own_hand']);
        self::assertSame(['own_decklist', 'own_hand'], $twice->boxes);
        foreach ($versions->boxes as $box) {
            self::assertSame($box, InformationBox::from($box)->value);
        }
    }

    public function testTheBeliefServiceAndTheEvaluatorHaveAVersion(): void
    {
        $belief = (new \ReflectionClassConstant(BeliefService::class, 'VERSION'))->getValue();
        self::assertIsString($belief);
        self::assertNotSame('', trim($belief));
        $versions = new DecisionVersions(
            EvaluatorVersion::CURRENT,
            BeliefService::VERSION,
            null,
            [],
            null,
            null,
            7,
            [],
        );
        self::assertSame(BeliefService::VERSION, $versions->toArray()['belief']);
        self::assertSame(EvaluatorVersion::CURRENT, $versions->toArray()['evaluator']);
    }

    /** @return iterable<string, array{\Closure(): DecisionVersions, string}> */
    public static function refusals(): iterable
    {
        yield 'évaluateur vide' => [
            static fn (): DecisionVersions => new DecisionVersions('', '1', null, [], null, null, null, []),
            'The "evaluator" version is empty.',
        ];
        yield 'croyance vide' => [
            static fn (): DecisionVersions => new DecisionVersions('1', ' ', null, [], null, null, null, []),
            'The "belief" version is empty.',
        ];
        yield 'classification vide' => [
            static fn (): DecisionVersions => new DecisionVersions('1', '1', null, [], '', null, null, []),
            'The "classification" version is empty.',
        ];
        yield 'index vide' => [
            static fn (): DecisionVersions => new DecisionVersions('1', '1', null, [], null, '', null, []),
            'The "deckIndex" version is empty.',
        ];
        yield 'case hors vocabulaire' => [
            static fn (): DecisionVersions => new DecisionVersions('1', '1', null, [], null, null, null, ['hunch']),
            'Unknown information box "hunch".',
        ];
        yield 'case sans sa dépendance' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                null,
                [],
                null,
                null,
                null,
                ['draw_probabilities'],
            ),
            'draw_probabilities',
        ];
        yield 'Playbook sans version' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                self::bad(['slug' => 'x']),
                [],
                null,
                null,
                null,
                [],
            ),
            'The playbook version must be exactly {slug: string, version: string}.',
        ];
        yield 'Playbook à clef de trop' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                self::bad(['slug' => 'x', 'version' => '1', 'role' => 'main']),
                [],
                null,
                null,
                null,
                [],
            ),
            'The playbook version must be exactly {slug: string, version: string}.',
        ];
        yield 'Play sans version' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                null,
                self::bad([['id' => 'lux']]),
                null,
                null,
                null,
                [],
            ),
            'A pinned play must be exactly {id: string, version: int}.',
        ];
        yield 'Play à version texte' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                null,
                self::bad([['id' => 'lux', 'version' => '2']]),
                null,
                null,
                null,
                [],
            ),
            'A pinned play must be exactly {id: string, version: int}.',
        ];
        yield 'Play à version nulle' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                null,
                [['id' => 'lux', 'version' => 0]],
                null,
                null,
                null,
                [],
            ),
            'a Play version starts at 1',
        ];
        yield 'Play hors slug' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                null,
                [['id' => 'Lux Tempo', 'version' => 1]],
                null,
                null,
                null,
                [],
            ),
            'is not a Play id (slug)',
        ];
        yield 'Plays hors liste' => [
            static fn (): DecisionVersions => new DecisionVersions(
                '1',
                '1',
                null,
                self::bad(['a' => ['id' => 'lux', 'version' => 1]]),
                null,
                null,
                null,
                [],
            ),
            'The pinned plays must be a list.',
        ];
    }

    /** @param \Closure(): DecisionVersions $build */
    #[DataProvider('refusals')]
    public function testRefusals(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        $build();
    }

    private static function full(): DecisionVersions
    {
        return new DecisionVersions(
            EvaluatorVersion::CURRENT,
            BeliefService::VERSION,
            ['slug' => 'lux-proving-grounds', 'version' => '3'],
            [['id' => 'lux-tempo', 'version' => 2], ['id' => 'lux-defense', 'version' => 1]],
            self::CLASSIFICATION,
            self::DECK_INDEX,
            17,
            ['public_information', 'own_hand', 'own_decklist'],
        );
    }

    /**
     * Une valeur mal formée passée au constructeur, hors de son type déclaré — ce que la relecture d'un payload peut
     * présenter.
     *
     * @return mixed
     */
    private static function bad(mixed $value): mixed
    {
        return $value;
    }
}

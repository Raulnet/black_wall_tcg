<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CardFilter;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryContext;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\NormalLine;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayLink;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayLinkKind;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayOutcome;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayRevision;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayScope;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStep;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Responses;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **Les trois Plays des familles de `08-6-4` tiennent, avant leur lecteur** (task E2/1.10).
 *
 * `Resources/Plays/` porte trois Plays écrits à la main, `common`, `candidate`. Rien de `src/` ne les lit encore —
 * le lecteur est la task 2.4, le magasin la 3.2 — : ce test garde les fichiers d'ici là. Il les décode, vérifie ce
 * que la fiche 1.10 nomme (l'`id` est le nom du fichier, le statut, la portée sans deck, chaque variable un cas de
 * `PreconditionVariable`, chaque opérateur admis par le type de sa variable, chaque lien vers l'un des deux autres),
 * puis **construit** chacun en `Play` par les objets valeur de la 1.9 : un fichier qui passe ici passe donc leurs
 * refus nommés. L'assembleur est privé à ce test, délibérément — ce n'est pas un lecteur, il ne nomme pas un chemin
 * fautif et ne refuse pas une clef inconnue ; c'est la 2.4.
 */
final class PlayFilesTest extends TestCase
{
    private const DIR = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Plays';

    /** Les trois familles de `08-6-4` §1, dans leur ordre. */
    private const IDS = ['early-pressure', 'first-entrant-punish', 'score-lead-hold-retake'];

    public function testTheStoreHoldsExactlyTheThreeFamilies(): void
    {
        $ids = array_map(
            static fn (string $path): string => basename($path, '.json'),
            glob(self::DIR . '/*.json') ?: [],
        );
        sort($ids);

        self::assertSame(self::IDS, $ids);
    }

    /** @return iterable<string, array{string}> */
    public static function plays(): iterable
    {
        foreach (self::IDS as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('plays')]
    public function testTheFileNamesItsIdAndIsACommonCandidate(string $id): void
    {
        $data = self::decode($id);

        self::assertSame(1, $data['formatVersion']);
        self::assertSame($id, $data['id']);
        self::assertSame(1, $data['version']);
        self::assertSame('common', $data['scope']);
        self::assertArrayNotHasKey('deck', $data);
        self::assertSame('candidate', $data['status']);
        self::assertCount(1, $data['revisions']);
        self::assertSame('2026-11-08', $data['revisions'][0]['date']);
        self::assertStringContainsString('jamais confronté', $data['revisions'][0]['cause']);
    }

    #[DataProvider('plays')]
    public function testEveryPreconditionIsInTheVocabularyAndTyped(string $id): void
    {
        $data = self::decode($id);
        $preconditions = $data['abandonWhen'];
        foreach ($data['steps'] as $step) {
            array_push($preconditions, ...$step['preconditions']);
        }

        self::assertNotEmpty($preconditions);
        foreach ($preconditions as $precondition) {
            $variable = PreconditionVariable::tryFrom($precondition['variable']);
            self::assertNotNull($variable, "{$id} : « {$precondition['variable']} » n'est pas un cas de 1.6.");
            $operator = PreconditionOperator::from($precondition['operator']);
            self::assertTrue($operator->admits($variable->type()), "{$id} : {$operator->value} sur {$variable->value}.");
        }
    }

    #[DataProvider('plays')]
    public function testEveryLinkNamesOneOfTheOtherTwo(string $id): void
    {
        $others = array_values(array_diff(self::IDS, [$id]));

        foreach (self::decode($id)['links'] as $link) {
            self::assertContains($link['to'], $others, "{$id} : lien vers « {$link['to']} ».");
        }
    }

    public function testTheTwoContestPosturesExcludeEachOther(): void
    {
        self::assertContains(
            ['to' => 'first-entrant-punish', 'kind' => 'excludes'],
            self::decode('early-pressure')['links'],
        );
        self::assertContains(
            ['to' => 'early-pressure', 'kind' => 'excludes'],
            self::decode('first-entrant-punish')['links'],
        );
    }

    #[DataProvider('plays')]
    public function testTheFileBuildsIntoAPlay(string $id): void
    {
        $data = self::decode($id);
        $play = self::assemble($data);

        self::assertSame($id, $play->id);
        self::assertSame(PlayScope::Common, $play->scope);
        self::assertSame(PlayStatus::Candidate, $play->status);
        self::assertNull($play->deck);
        self::assertSame(array_column($data['steps'], 'id'), $play->stepIds());
        self::assertLessThanOrEqual($play->horizon, $play->normalLine->span());
    }

    /** @return array<string, mixed> */
    private static function decode(string $id): array
    {
        $json = file_get_contents(self::DIR . "/{$id}.json");
        self::assertIsString($json);
        $data = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /** @param array<string, mixed> $data */
    private static function assemble(array $data): Play
    {
        return new Play(
            $data['id'],
            $data['version'],
            PlayScope::from($data['scope']),
            $data['deck'] ?? null,
            PlayStatus::from($data['status']),
            $data['horizon'],
            array_values(array_map(self::step(...), $data['steps'])),
            new NormalLine($data['normalLine']['keyTurns']),
            new Responses(...array_map(
                static fn (array $o): PlayOutcome => new PlayOutcome($o['text'], $o['condition']),
                $data['responses'],
            )),
            array_values(array_map(
                static fn (array $l): PlayLink => new PlayLink($l['to'], PlayLinkKind::from($l['kind'])),
                $data['links'],
            )),
            array_values(array_map(self::precondition(...), $data['abandonWhen'])),
            isset($data['discovery']) ? self::discovery($data['discovery']) : null,
            array_values(array_map(
                static fn (array $r): PlayRevision => PlayRevision::fromIso(
                    $r['number'],
                    $r['date'],
                    $r['cause'],
                    $r['change'],
                ),
                $data['revisions'],
            )),
        );
    }

    /** @param array<string, mixed> $step */
    private static function step(array $step): PlayStep
    {
        $cards = $step['cards'];

        return new PlayStep(
            $step['id'],
            array_values(array_map(self::precondition(...), $step['preconditions'])),
            Reservation::fromArray($step['reservation']),
            new CardFilter(
                families: self::cases(EffectFamily::class, $cards['families'] ?? null),
                cadence: self::cases(Cadence::class, $cards['cadence'] ?? null),
                side: self::cases(Side::class, $cards['side'] ?? null),
                speed: self::cases(Speed::class, $cards['speed'] ?? null),
                maxEnergy: $cards['maxEnergy'] ?? null,
                maxPower: $cards['maxPower'] ?? null,
                hasResourceSource: $cards['hasResourceSource'] ?? null,
                replaceablePower: self::cases(ReplaceablePower::class, $cards['replaceablePower'] ?? null),
                championTag: $cards['championTag'] ?? null,
            ),
        );
    }

    /** @param array{variable: string, operator: string, value: int|bool|string} $precondition */
    private static function precondition(array $precondition): Precondition
    {
        return new Precondition(
            PreconditionVariable::from($precondition['variable']),
            PreconditionOperator::from($precondition['operator']),
            $precondition['value'],
        );
    }

    /** @param array<string, mixed> $discovery */
    private static function discovery(array $discovery): DiscoveryContext
    {
        return new DiscoveryContext(
            DiscoveryOrigin::from($discovery['origin']),
            $discovery['deck'] ?? null,
            $discovery['matchup'] ?? null,
            array_values(array_map(InformationBox::from(...), $discovery['boxes'] ?? [])),
            $discovery['versions']['evaluator'] ?? null,
            $discovery['versions']['belief'] ?? null,
            $discovery['versions']['playbook'] ?? null,
            $discovery['versions']['classification'] ?? null,
            $discovery['discardReason'] ?? null,
        );
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     * @param ?list<string>   $values
     *
     * @return ?list<T>
     */
    private static function cases(string $enum, ?array $values): ?array
    {
        return $values === null ? null : array_map(static fn (string $v): \BackedEnum => $enum::from($v), $values);
    }
}

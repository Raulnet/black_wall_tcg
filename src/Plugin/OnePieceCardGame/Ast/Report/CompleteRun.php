<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;

/**
 * **Whether the artifacts on disk are ONE complete output of the pipeline** (one-piece E4/4.3, shared with E4/5.2):
 * a run log, a full scope, not a dry-run. What is written from the artifacts for the whole corpus — the tracked
 * coverage, the effect index — is refused otherwise: a partial run or a dry-run leaves artifacts of another run beside
 * its own.
 *
 * **Artifacts of another schema version are not one run of THIS compiler** (one-piece E4/4.3.2): a directory a former
 * compiler wrote is named stale — « régénérer » — before any report reads it, never refused on a validation error nor
 * compared as if it were current. One complete run writes every artifact, so after one the versions agree.
 */
final class CompleteRun
{
    /** @throws \InvalidArgumentException naming why the artifacts are not one complete run */
    public static function assert(ArtifactShelf $shelf): void
    {
        $log = $shelf->runLog();
        $scope = (array) ($log['scope'] ?? []);
        $reason = match (true) {
            $log === null => 'aucun journal de run (_run.json) à côté des artefacts',
            ($scope['full'] ?? false) !== true => 'le dernier onepiece:ast:generate a une portée partielle',
            ($scope['dryRun'] ?? false) === true => 'le dernier onepiece:ast:generate est un dry-run',
            default => null,
        };
        $reason ??= self::foreignVersions($shelf);
        if ($reason !== null) {
            throw new \InvalidArgumentException("{$reason} : lancer onepiece:ast:generate sur tout le corpus"
                . ' (make onepiece-ast-generate) d\'abord.');
        }
    }

    private static function foreignVersions(ArtifactShelf $shelf): ?string
    {
        $versions = $shelf->schemaVersions();
        unset($versions[OnePieceAstAssembler::SCHEMA_VERSION]);
        if ($versions === []) {
            return null;
        }

        return \sprintf(
            'artefacts d\'une autre version du schéma (%s ; le compilateur écrit %s) : régénérer',
            implode(', ', array_map(
                static fn (string $v, int $n): string => "{$v} : {$n} artefact(s)",
                array_keys($versions),
                $versions,
            )),
            OnePieceAstAssembler::SCHEMA_VERSION,
        );
    }
}

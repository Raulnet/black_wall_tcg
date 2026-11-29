<?php

declare(strict_types=1);

namespace App\Tests\Support\PhpUnit;

use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Le relevé de la mémoire que les tests RETIENNENT, classe par classe — task-240, tranche T1.
 *
 * **Inerte par défaut** : sans la variable d'environnement `TEST_MEMORY_REPORT`, `bootstrap()` rend la main sans
 * inscrire aucun abonné, et `make test` reste exactement ce qu'il était. La variable porte le chemin du relevé
 * (`make test-memory` la pose sous `var/test-memory/`).
 *
 * Trois instants, choisis d'après l'ordre de `PHPUnit\TextUI\Application` (12.5) : les extensions s'amorcent
 * AVANT que la suite soit construite, donc avant que les data providers soient matérialisés ; `ExecutionStarted`
 * arrive après. L'écart entre les deux lignes `bootstrap` et `execution_started` est ce que coûte la construction
 * de la suite — data providers compris — avant le premier test. Puis une ligne à la fin de chaque classe
 * (`TestSuite\Finished` d'une suite `isForTestClass()`), après `gc_collect_cycles()`.
 *
 * Ce qu'il ne mesure pas : ce qu'une classe ALLOUE en passant. Une classe qui monte à 400 Mo et rend tout a un
 * écart nul ; c'est la colonne `peak` qui la trahit, pas `delta`.
 */
final class MemoryRecorderExtension implements Extension
{
    public const ENV = 'TEST_MEMORY_REPORT';

    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $path = getenv(self::ENV);

        if ($path === false || $path === '') {
            return;
        }

        $recorder = new MemoryRecorder($path);
        $recorder->record('bootstrap', '-', 0);

        $facade->registerSubscribers(
            new MemoryExecutionStartedSubscriber($recorder),
            new MemoryTestClassFinishedSubscriber($recorder),
            new MemoryTestFinishedSubscriber($recorder),
            new MemoryBeforeFirstTestMethodFinishedSubscriber($recorder),
        );
    }
}

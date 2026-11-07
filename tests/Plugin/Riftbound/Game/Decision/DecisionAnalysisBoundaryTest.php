<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Zone;
use PHPUnit\Framework\TestCase;

/**
 * **Le chemin de décision n'atteint pas le contexte d'analyse** — RFT-IA-001 (`docs/guideline-ia-coach.md` §12) :
 * « *Aucune classe de `Game/Decision/` ne lit l'état complet ; `AnalyseGame` est inaccessible depuis le chemin de
 * décision.* » C'est l'extension de l'ADR 0065 que la guideline §2.1 annonce, tenue par un test plutôt que promise.
 *
 * <a id="deux-assertions"></a>
 * ## Deux assertions, deux portées
 *
 * | Assertion | Portée | Comment |
 * |---|---|---|
 * | aucun fichier ne nomme `Service\Analysis\`, `AnalyseGameInterface` ni `AnalyseGameService` | **tout** `Game/Decision/` | lu dans la source |
 * | aucune classe n'accepte `Boardgame`, `Player` ni `Zone` (constructeur ou méthode publique) | `Context/`, `Belief/`, `Projection/`, `Information/` | par réflexion |
 *
 * La seconde complète `PolicyViewIsolationTest` (RFT-GAME-023), qui ne balaie que les **politiques** et laisse
 * dehors, explicitement, « *ce que les politiques reçoivent* » : depuis la task 1.6 ce sont aussi le contexte de
 * partie, la Connaissance, la Projection et les cases. Elle regarde le constructeur **quelle que soit sa
 * visibilité** — un constructeur privé derrière une fabrique publique est aussi une porte d'entrée de l'état.
 *
 * <a id="absence"></a>
 * ## Une absence affirmée avant que la chose existe
 *
 * `Service\Analysis\` n'existe pas encore (task 3.3) : l'assertion (a) affirme une absence, et c'est voulu — la
 * frontière est posée avant qu'on puisse la franchir. Les noms se cherchent donc comme **texte**, pas comme
 * classes chargées : un `use` d'une classe qui n'existe pas compile et doit déjà rougir.
 *
 * <a id="docblocks"></a>
 * ## Ce qui est lu : tout le fichier sauf ses docblocks
 *
 * Le texte balayé est la source entière moins les jetons `T_DOC_COMMENT` : les `use`, les FQCN en ligne, les
 * chaînes, les `::class` **et** les commentaires `//` ou `/* *\/`. Un docblock est exclu parce qu'il est le seul
 * endroit où une classe de décision doit pouvoir **nommer** la frontière (« ne lit jamais `AnalyseGameService` »)
 * sans la franchir ; un commentaire ordinaire ne documente rien qu'un docblock ne dise, et le laisser passer
 * ouvrirait un `// use App\…\Analysis\X;` commenté, prêt à être décommenté.
 */
final class DecisionAnalysisBoundaryTest extends TestCase
{
    private const DECISIONS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Game/Decision';

    /** Les noms du contexte d'analyse — son namespace (3.3), son contrat Core (1.3), son résolveur (2.2). */
    private const ANALYSIS_NAMES = [
        'Riftbound\\Service\\Analysis',
        'AnalyseGameInterface',
        'AnalyseGameService',
    ];

    /** Les dossiers de ce que les politiques reçoivent à côté de leur vue (tasks 1.4 à 1.6). */
    private const RECEIVED = ['Context', 'Belief', 'Projection', 'Information'];

    /** Les types par lesquels la partie entière est atteignable — ceux de `PolicyViewIsolationTest`. */
    private const FORBIDDEN = [Boardgame::class, Player::class, Zone::class];

    public function test_no_decision_file_names_the_analysis_context(): void
    {
        $files = $this->phpFilesUnder(self::DECISIONS);

        self::assertGreaterThanOrEqual(100, count($files), 'tout Game/Decision/ est balayé');

        foreach ($files as $path) {
            $code = $this->codeWithoutDocblocks($path);

            foreach (self::ANALYSIS_NAMES as $name) {
                // assertFalse plutôt qu'assertStringNotContainsString : le rouge nomme le fichier, sans le recopier.
                self::assertFalse(str_contains($code, $name), sprintf(
                    '%s nomme %s : le chemin de décision n\'atteint pas le contexte d\'analyse (RFT-IA-001)',
                    $this->relative($path),
                    $name,
                ));
            }
        }
    }

    public function test_what_policies_receive_accepts_neither_the_board_a_player_nor_a_zone(): void
    {
        foreach (self::RECEIVED as $directory) {
            $classes = $this->classesUnder(self::DECISIONS . '/' . $directory);

            self::assertNotEmpty($classes, sprintf('Game/Decision/%s/ porte au moins une classe', $directory));

            foreach ($classes as $class) {
                foreach ($this->entryPoints(new \ReflectionClass($class)) as $method) {
                    foreach ($method->getParameters() as $parameter) {
                        foreach ($this->typeNames($parameter->getType()) as $name) {
                            self::assertNotContains($name, self::FORBIDDEN, sprintf(
                                '%s::%s() reçoit un %s : ce qu\'une politique reçoit ne porte pas la partie '
                                . '(RFT-IA-001)',
                                $class,
                                $method->getName(),
                                $name,
                            ));
                        }
                    }
                }
            }
        }
    }

    /**
     * Le constructeur quelle que soit sa visibilité, puis toute méthode publique.
     *
     * @param \ReflectionClass<object> $class
     *
     * @return list<\ReflectionMethod>
     */
    private function entryPoints(\ReflectionClass $class): array
    {
        $methods = $class->getMethods(\ReflectionMethod::IS_PUBLIC);
        $constructor = $class->getConstructor();
        if ($constructor !== null && !$constructor->isPublic()) {
            $methods[] = $constructor;
        }

        return $methods;
    }

    /**
     * Les noms d'un type, unions et intersections dépliées : `?Zone` et `Zone|Player` comptent.
     *
     * @return list<string>
     */
    private function typeNames(?\ReflectionType $type): array
    {
        if ($type instanceof \ReflectionNamedType) {
            return [$type->getName()];
        }

        if ($type instanceof \ReflectionUnionType || $type instanceof \ReflectionIntersectionType) {
            $names = [];
            foreach ($type->getTypes() as $member) {
                $names = [...$names, ...$this->typeNames($member)];
            }

            return $names;
        }

        return [];
    }

    /** La source d'un fichier, docblocks retirés et tout le reste gardé (voir `#docblocks`). */
    private function codeWithoutDocblocks(string $path): string
    {
        $code = '';
        foreach (token_get_all((string) file_get_contents($path)) as $token) {
            if (is_array($token) && $token[0] === T_DOC_COMMENT) {
                continue;
            }

            $code .= is_array($token) ? $token[1] : $token;
        }

        return $code;
    }

    /**
     * @return list<class-string>
     */
    private function classesUnder(string $directory): array
    {
        $found = [];
        foreach ($this->phpFilesUnder($directory) as $path) {
            $class = $this->classIn($path);
            if ($class !== null) {
                $found[] = $class;
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private function phpFilesUnder(string $directory): array
    {
        $found = [];

        /** @var iterable<\SplFileInfo> $files */
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));
        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $found[] = (string) $file->getRealPath();
            }
        }

        sort($found);

        return $found;
    }

    /**
     * Le FQCN déclaré par un fichier, lu dans sa source — la lecture de `PolicyViewIsolationTest::classIn()`,
     * recopiée plutôt que partagée pour que ce test-là ne bouge pas, et élargie aux `enum` : les cases
     * (`InformationBox`, `InformationLevel`, `InformationFamily`) en sont.
     *
     * @return class-string|null
     */
    private function classIn(string $path): ?string
    {
        $source = (string) file_get_contents($path);

        if (
            preg_match('/^namespace\s+([^;]+);/m', $source, $namespace) !== 1
            || preg_match(
                '/^(?:final\s+)?(?:readonly\s+)?(?:abstract\s+)?(?:class|interface|enum)\s+(\w+)/m',
                $source,
                $name,
            ) !== 1
        ) {
            return null;
        }

        /** @var class-string $class */
        $class = $namespace[1] . '\\' . $name[1];

        return class_exists($class) || interface_exists($class) ? $class : null;
    }

    private function relative(string $path): string
    {
        return substr($path, strpos($path, 'src/') ?: 0);
    }
}

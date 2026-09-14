<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use PHPUnit\Framework\TestCase;

/**
 * **La MÉCANIQUE DE JEU et la PRISE DE DÉCISION de l'IA sont deux choses, et la frontière se lit
 * sur les `use`** — [ADR 0065](../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-l-ia-sont-decouplees-et-balisees.md),
 * décision Raulnet du 2026-09-14. La forme est celle de `CoreKnowsNoPluginTest` : on ne vérifie pas
 * une intention, on lit le fichier.
 *
 * Deux questions, et elles ne sont pas symétriques :
 *
 * - **aucun fichier de `Game/` hors `Game/Decision/` n'importe `Game\Decision\`** — une règle du
 *   jeu ne demande jamais à une politique ce qu'elle doit faire. Une liste blanche NOMMÉE et
 *   mesurée porte l'unique exception ;
 * - **aucun fichier de `Game/Decision/` n'importe l'ÉTAT** (`Boardgame`, `Player`, `Zone`,
 *   `Battlefield`, `CardInstance`). Une politique décide sur une **vue** qu'un service du plugin
 *   lui a construite (`MulliganView`, `MainPhaseView`, `TargetView`, `ReactionView`,
 *   `ChoiceView`, `LocationView`), jamais sur le plateau : c'est ce qui fait que l'IA ne peut pas
 *   tricher, et le masquage tient alors par la **structure** plutôt que par une garde
 *   (`.agent/moteur.md`, « *une politique lit une `MulliganView`, pas le plateau* »).
 *
 * <a id="une-valeur-nest-pas-une-politique"></a>
 * **L'UNIQUE exception est une VALEUR de décision et non une politique** : `PerformMulligan` (117)
 * reçoit un `MulliganDecision` — quelles cartes le contrôleur écarte —, ce qu'un siège humain
 * produit autant qu'un siège CPU. Ce qui est interdit est de demander à une **politique** ; ce qui
 * est permis est de recevoir la **réponse**, et une réponse doit bien avoir un type. Elle est
 * listée nommément plutôt que couverte par un motif : une liste d'un élément est une MESURE, un
 * motif serait une porte. Un `use` de plus échoue ici et se discute, ce qui est tout ce qu'on
 * demande à ce garde.
 *
 * Une mention en **docblock** n'est pas un import et n'est pas lue : plusieurs vues de `Decision/`
 * citent `Boardgame` pour dire **qui** les construit, ce qui est une explication et pas une
 * dépendance.
 */
final class MechanicsAndDecisionAreDecoupledTest extends TestCase
{
    /**
     * Le seul `use` de `Game\Decision\` qu'un fichier de mécanique porte — chemin relatif à
     * `src/Plugin/Riftbound/Game/`, et la classe importée. Voir `#une-valeur-nest-pas-une-politique`.
     *
     * @var array<string, string>
     */
    private const DECISION_VALUES = [
        'Action/PerformMulligan.php' => 'App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision',
    ];

    /**
     * Les classes d'ÉTAT qu'une politique ne lit jamais — celles que `.agent/architecture.md`
     * nomme comme le modèle de plateau du plugin.
     *
     * @var list<string>
     */
    private const STATE_CLASSES = ['Boardgame', 'Player', 'Zone', 'Battlefield', 'CardInstance'];

    public function test_no_mechanic_of_the_game_imports_a_decision_policy(): void
    {
        $offenders = [];

        foreach ($this->gameFiles() as $relative => $contents) {
            if (str_starts_with($relative, 'Decision/') || isset(self::DECISION_VALUES[$relative])) {
                continue;
            }

            if (preg_match_all('/^use\s+(App\\\\Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\[^;]+);/m', $contents, $matches) > 0) {
                $offenders[$relative] = $matches[1];
            }
        }

        self::assertSame([], $offenders, 'un fichier de mécanique de jeu importe une classe de Game/Decision/ (ADR 0065)');
    }

    /**
     * L'exception reste une exception : elle est vérifiée dans les DEUX sens, sans quoi une ligne
     * d'allowlist survivrait au jour où le mulligan cesserait d'en avoir besoin.
     */
    public function test_the_allowed_imports_are_decision_values_and_nothing_else(): void
    {
        $files = $this->gameFiles();

        foreach (self::DECISION_VALUES as $relative => $class) {
            $contents = $files[$relative] ?? null;

            self::assertIsString($contents, sprintf('%s a bougé : relire cette exception', $relative));
            self::assertSame(
                [$class],
                preg_match_all('/^use\s+(App\\\\Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\[^;]+);/m', $contents, $matches) > 0
                    ? $matches[1]
                    : [],
                sprintf('%s n’a droit qu’à la VALEUR de décision que la liste blanche nomme', $relative),
            );
        }
    }

    public function test_no_decision_policy_imports_the_game_state(): void
    {
        $pattern = sprintf(
            '/^use\s+(App\\\\Plugin\\\\Riftbound\\\\Game\\\\(?:%s));/m',
            implode('|', self::STATE_CLASSES),
        );

        $offenders = [];

        foreach ($this->gameFiles() as $relative => $contents) {
            if (!str_starts_with($relative, 'Decision/')) {
                continue;
            }

            if (preg_match_all($pattern, $contents, $matches) > 0) {
                $offenders[$relative] = $matches[1];
            }
        }

        self::assertSame([], $offenders, 'une politique de Game/Decision/ importe l’état de la partie (ADR 0065)');
    }

    /**
     * Les deux côtés de la frontière sont réellement peuplés — sans quoi les trois assertions
     * ci-dessus passeraient sur un répertoire déplacé.
     */
    public function test_both_sides_of_the_frontier_are_populated(): void
    {
        $decision = 0;
        $mechanics = 0;

        foreach (array_keys($this->gameFiles()) as $relative) {
            if (str_starts_with($relative, 'Decision/')) {
                ++$decision;

                continue;
            }

            ++$mechanics;
        }

        self::assertGreaterThan(50, $decision, 'Game/Decision/ a bougé : relire ce garde');
        self::assertGreaterThan(100, $mechanics, 'Game/ a bougé : relire ce garde');
    }

    /**
     * Tout le PHP de `src/Plugin/Riftbound/Game/`, clefé par son chemin relatif à ce répertoire.
     *
     * @return array<string, string>
     */
    private function gameFiles(): array
    {
        $root = \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Game';
        $files = [];

        /** @var iterable<\SplFileInfo> $found */
        $found = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($found as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $relative = substr($file->getPathname(), strlen($root) + 1);
                $files[strtr($relative, '\\', '/')] = (string) file_get_contents($file->getPathname());
            }
        }

        self::assertNotEmpty($files, 'aucun fichier lu : le chemin de src/Plugin/Riftbound/Game/ a changé');
        ksort($files);

        return $files;
    }
}

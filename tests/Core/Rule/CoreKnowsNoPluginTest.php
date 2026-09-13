<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule;

use App\Core\Rule\Import\RulebookParserInterface;
use PHPUnit\Framework\TestCase;

/**
 * **Le Core ne connaît aucun plugin, et la frontière se lit sur les `use`** — la forme du garde
 * qui tient `EffectExecutor` à l'écart de `Cleanup` : on ne vérifie pas une intention, on lit le
 * fichier.
 *
 * Il naît de l'ADR 0064 (« *les outils de Riftbound ne devraient pas être compatibles [avec un
 * autre plugin], uniquement au niveau du Core via les interfaces* ») et de la dérive qu'il a
 * nommée : `NumberedMarkdownRulebookParser` était le parseur du règlement **de Riftbound**, posé
 * dans `src/Core/Rule/Import/` sous un nom de FORMAT pour qu'un second jeu le réemploie. Rien ne
 * plantait — un plugin injectait la classe d'un autre par la porte du Core —, et c'est
 * exactement pourquoi un test le dit plutôt qu'une phrase.
 *
 * Deux questions, la seconde étant la générale :
 *
 * - **aucune classe de `src/Core/` n'implémente `RulebookParserInterface`** : le Core porte le
 *   contrat, jamais une grammaire. Trois documents, trois formats, trois parseurs, un par
 *   plugin ;
 * - **aucun fichier de `src/Core/` n'importe `App\Plugin\`**, à une exception mesurée et nommée
 *   ci-dessous.
 *
 * **UNE exception, et elle est STRUCTURELLE** : `Card`, racine CTI, doit énumérer ses enfants
 * dans son `DiscriminatorMap` — c'est Doctrine qui l'exige, pas une commodité, et la stratégie
 * CTI est celle de `.agent/database.md`. Elle est listée nommément plutôt que couverte par un
 * motif : une liste d'un élément est une MESURE, un motif serait une porte. Un `use` de plus
 * dans `src/Core/` échoue ici et se discute, ce qui est tout ce qu'on demande à ce garde.
 *
 * Une mention en **docblock** n'est pas un import et n'est pas lue : `GameSnapshot` cite
 * `App\Plugin\Riftbound\Game\Boardgame::fromArray()` pour dire qui sait relire son payload, ce
 * qui est une explication et pas une dépendance.
 */
final class CoreKnowsNoPluginTest extends TestCase
{
    /**
     * Le `use` que la carte-mère CTI est obligée de porter — chemin relatif à `src/`.
     *
     * @var list<string>
     */
    private const CTI_DISCRIMINATOR_MAP = ['Core/Card/Entity/Card.php'];

    public function test_no_class_of_the_core_implements_the_rulebook_parser_contract(): void
    {
        $implementors = [];

        foreach ($this->coreFiles() as $relative => $contents) {
            if (preg_match('/implements[^{;]*\bRulebookParserInterface\b/', $contents) === 1) {
                $implementors[] = $relative;
            }
        }

        self::assertSame([], $implementors, sprintf(
            'Le Core porte %s, jamais une implémentation : un parseur vit dans le plugin de son '
            . 'jeu (ADR 0064).',
            RulebookParserInterface::class,
        ));
    }

    public function test_no_file_of_the_core_imports_a_plugin(): void
    {
        $offenders = [];

        foreach ($this->coreFiles() as $relative => $contents) {
            if (in_array($relative, self::CTI_DISCRIMINATOR_MAP, true)) {
                continue;
            }

            if (preg_match_all('/^use\s+(App\\\\Plugin\\\\[^;]+);/m', $contents, $matches) > 0) {
                $offenders[$relative] = $matches[1];
            }
        }

        self::assertSame([], $offenders, 'un fichier de src/Core/ importe une classe de plugin');
    }

    /**
     * L'exception reste une exception : elle est vérifiée dans les DEUX sens, sans quoi une
     * ligne d'allowlist survivrait au jour où Doctrine cesserait de l'exiger.
     */
    public function test_the_one_allowed_import_is_the_doctrine_discriminator_map(): void
    {
        $card = $this->coreFiles()['Core/Card/Entity/Card.php'] ?? null;

        self::assertIsString($card, 'la racine CTI a bougé : relire cette exception');
        self::assertStringContainsString('use App\Plugin\Riftbound\Entity\CardRiftbound;', $card);
        self::assertStringContainsString('ORM\DiscriminatorMap', $card);
    }

    /**
     * Tout le PHP de `src/Core/`, clefé par son chemin relatif à `src/`.
     *
     * @return array<string, string>
     */
    private function coreFiles(): array
    {
        $root = \dirname(__DIR__, 3) . '/src';
        $files = [];

        /** @var iterable<\SplFileInfo> $found */
        $found = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/Core', \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($found as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $relative = substr($file->getPathname(), strlen($root) + 1);
                $files[strtr($relative, '\\', '/')] = (string) file_get_contents($file->getPathname());
            }
        }

        self::assertNotEmpty($files, 'aucun fichier lu : le chemin de src/Core/ a changé');
        ksort($files);

        return $files;
    }
}

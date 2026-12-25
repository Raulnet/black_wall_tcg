<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/**
 * `native_config.json`, les réglages que le service des moteurs natifs lit **à son démarrage** : une section par jeu,
 * sous son slug (`native/core/src/config.rs`). Le Core y remplace une section sans la lire ; ce qu'elle peut porter
 * est au plugin ({@see \App\Core\Contract\SimulationCampaignInterface::settingsViolations()}).
 *
 * **C'est ce qui est ÉCRIT, jamais ce qui est appliqué** : une campagne recopie les réglages que le service dit avoir
 * lus, jamais ce fichier.
 */
final readonly class NativeConfigFile
{
    public function __construct(private string $path)
    {
    }

    /**
     * La section d'un jeu, telle qu'elle est écrite ; `null` sans fichier ou sans section : le service prend ses
     * défauts.
     *
     * @throws NativeConfigUnreadable
     */
    public function section(string $slug): ?\stdClass
    {
        $section = $this->read()->{$slug} ?? null;
        if (null !== $section && !$section instanceof \stdClass) {
            throw new NativeConfigUnreadable(
                sprintf('%s : la section « %s » n\'est pas un objet.', $this->name(), $slug),
            );
        }

        return $section;
    }

    /**
     * Remplace la section d'un jeu ; les autres restent ce qu'elles étaient.
     *
     * @param non-empty-array<string, mixed> $section
     *
     * @throws NativeConfigUnreadable le fichier présent ne se lit pas : il n'est pas écrasé
     */
    public function write(string $slug, array $section): void
    {
        $sections = $this->read();
        $sections->{$slug} = $section;
        $folder = \dirname($this->path);
        $written = $this->path . '.tmp';
        $text = json_encode(
            $sections,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION | \JSON_THROW_ON_ERROR,
        );
        if (false === @file_put_contents($written, $text . "\n")) {
            throw new \RuntimeException(sprintf('%s ne s\'écrit pas.', $this->name()));
        }
        // Le conteneur écrit en root dans un dossier monté : sans cela, l'hôte ne pourrait plus éditer le fichier.
        if (fileowner($written) !== fileowner($folder)) {
            chown($written, (int) fileowner($folder));
            chgrp($written, (int) filegroup($folder));
        }
        chmod($written, 0664);
        rename($written, $this->path);
    }

    /** @throws NativeConfigUnreadable */
    private function read(): \stdClass
    {
        if (!is_file($this->path)) {
            return new \stdClass();
        }
        $sections = json_decode((string) file_get_contents($this->path));
        if (!$sections instanceof \stdClass) {
            throw new NativeConfigUnreadable(sprintf('%s ne porte pas un objet JSON.', $this->name()));
        }

        return $sections;
    }

    private function name(): string
    {
        return basename($this->path);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Simulation\Native\NativeConfigFile;
use App\Core\Simulation\Native\NativeConfigUnreadable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Une section remplacée dans `native_config.json`, les autres intactes — sans qu'aucun jeu du dépôt soit nommé. */
final class NativeConfigFileTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/native-config-' . bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->folder . '/*') ?: []);
        rmdir($this->folder);
    }

    public function test_a_missing_file_has_no_section_and_is_created_by_a_write(): void
    {
        $file = new NativeConfigFile($this->path());

        self::assertNull($file->section('un-jeu'));
        $file->write('un-jeu', ['fils' => 3]);
        self::assertEquals((object) ['fils' => 3], $file->section('un-jeu'));
        self::assertNull($file->section('un-autre'));
        self::assertSame([$this->path()], glob($this->folder . '/*'));
    }

    public function test_a_write_replaces_one_section_and_leaves_the_others(): void
    {
        file_put_contents($this->path(), '{"un-autre":{"vide":{},"é":1.0},"un-jeu":{"fils":12,"reste":1}}');

        (new NativeConfigFile($this->path()))->write('un-jeu', ['fils' => 3, 'budget' => null]);

        $written = (string) file_get_contents($this->path());
        self::assertSame(
            '{"un-autre":{"vide":{},"é":1.0},"un-jeu":{"fils":3,"budget":null}}',
            preg_replace('/\s/', '', $written),
        );
        self::assertSame(fileowner($this->folder), fileowner($this->path()));
    }

    #[DataProvider('unreadable')]
    public function test_a_file_that_does_not_read_is_told_and_never_overwritten(string $text): void
    {
        file_put_contents($this->path(), $text);
        $file = new NativeConfigFile($this->path());
        foreach ([
            static fn () => $file->section('un-jeu'),
            static fn () => $file->write('un-jeu', ['fils' => 3]),
        ] as $use) {
            try {
                $use();
                self::fail('Illisible.');
            } catch (NativeConfigUnreadable) {
            }
        }

        self::assertStringEqualsFile($this->path(), $text);
    }

    /** @return iterable<string, array{string}> */
    public static function unreadable(): iterable
    {
        yield 'malformé' => ['{"un-jeu":'];
        yield 'vide' => [''];
        yield 'une liste' => ['[]'];
    }

    private function path(): string
    {
        return $this->folder . '/native_config.json';
    }
}

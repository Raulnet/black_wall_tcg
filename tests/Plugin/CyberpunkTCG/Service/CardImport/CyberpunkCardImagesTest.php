<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImages;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImageUnwritable;
use PHPUnit\Framework\TestCase;

/**
 * The mirrored image folder: a file is written whole or not at all, an empty one is not an image, and a disk that
 * refuses says so by its own exception.
 */
final class CyberpunkCardImagesTest extends TestCase
{
    private const FOLDER = '/public/images/game/cyberpunk_tcg/cards';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/cyberpunk-images-' . bin2hex(random_bytes(4));
        mkdir($this->directory, 0o775, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->directory));
    }

    public function test_an_image_is_written_under_its_name_and_leaves_no_part_behind(): void
    {
        $images = new CyberpunkCardImages($this->directory);
        $images->write('a-1.webp', 'first');
        $images->write('a-1.webp', 'second');

        self::assertTrue($images->has('a-1.webp'));
        self::assertStringEqualsFile($this->directory . self::FOLDER . '/a-1.webp', 'second');
        $files = array_diff((array) scandir($this->directory . self::FOLDER), ['.', '..']);
        self::assertSame(['a-1.webp'], array_values($files));
    }

    public function test_an_empty_file_is_not_an_image(): void
    {
        $images = new CyberpunkCardImages($this->directory);
        mkdir($this->directory . self::FOLDER, 0o775, true);
        touch($this->directory . self::FOLDER . '/a-1.webp');

        self::assertFalse($images->has('a-1.webp'), 'the next import asks for it again');
    }

    public function test_a_folder_that_cannot_be_created_is_its_own_exception(): void
    {
        touch($this->directory . '/public');

        $this->expectException(CyberpunkCardImageUnwritable::class);
        (new CyberpunkCardImages($this->directory))->write('a-1.webp', 'bytes');
    }

    public function test_a_file_that_cannot_take_its_name_keeps_what_was_there_and_no_part(): void
    {
        $images = new CyberpunkCardImages($this->directory);
        mkdir($this->directory . self::FOLDER . '/a-1.webp', 0o775, true);

        try {
            $images->write('a-1.webp', 'bytes');
            self::fail('a directory holds the name: the write is refused');
        } catch (CyberpunkCardImageUnwritable) {
            self::assertFileDoesNotExist($this->directory . self::FOLDER . '/a-1.webp.part');
            self::assertFalse($images->has('a-1.webp'));
        }
    }
}

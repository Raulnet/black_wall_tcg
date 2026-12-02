<?php

declare(strict_types=1);

namespace App\Tests\Core\Session\Fixture;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureRefused;
use PHPUnit\Framework\TestCase;

/**
 * Le fichier d'une partie de fixture (task 242, `E2eFixtureFile#fichier`) : sa définition exigée, son enregistrement
 * scellé par une empreinte, et le refus qui nomme la commande de régénération.
 */
final class E2eFixtureFileTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/e2e-fixture-file-test.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
    }

    public function test_a_recorded_fixture_reads_back_its_record(): void
    {
        $file = $this->write(self::definition())->recorded(['points' => [['name' => 'p', 'state' => ['turn' => 3]]]]);
        file_put_contents($this->path, $file->encoded());

        self::assertSame(3, E2eFixtureFile::read($this->path)->record()['points'][0]['state']['turn']);
    }

    public function test_a_record_changed_by_hand_is_refused_and_names_its_regeneration(): void
    {
        $data = $this->write(self::definition())->recorded(['points' => [['state' => ['turn' => 3]]]])->data;
        $data['record']['points'][0]['state']['turn'] = 4;
        file_put_contents($this->path, json_encode($data, JSON_THROW_ON_ERROR));

        $this->expectException(E2eFixtureRefused::class);
        $this->expectExceptionMessage('make e2e-fixtures SLUG=e2e-fixture-file-test');
        E2eFixtureFile::read($this->path)->record();
    }

    public function test_a_fixture_never_recorded_is_refused(): void
    {
        $this->expectException(E2eFixtureRefused::class);
        $this->expectExceptionMessage('jamais été enregistrée');
        $this->write(self::definition())->record();
    }

    public function test_a_definition_without_its_points_is_refused(): void
    {
        $definition = self::definition();
        unset($definition['points']);

        $this->expectException(E2eFixtureRefused::class);
        $this->expectExceptionMessage('« points »');
        $this->write($definition);
    }

    /** @param array<string, mixed> $data */
    private function write(array $data): E2eFixtureFile
    {
        file_put_contents($this->path, json_encode($data, JSON_THROW_ON_ERROR));

        return E2eFixtureFile::read($this->path);
    }

    /** @return array<string, mixed> */
    private static function definition(): array
    {
        return ['game' => 'g', 'decks' => [], 'seats' => [], 'declaration' => [], 'acts' => [], 'points' => []];
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Cyberpunk E14/4.1 — the settings of the machine over HTTP: what is written and what the service applies, side by
 * side. The file is the one of the `test` environment (`config/services.yaml`), never the machine's.
 */
final class SimulationSettingsCyberpunkTest extends WebTestCase
{
    use SimulationRoutes {
        setUp as private open;
        tearDown as private close;
    }

    private const string PATH = '/api/cyberpunk_tcg/simulation-settings';

    private const array APPLIED = ['serviceThreads' => 1, 'maxThreads' => 12, 'search' => self::NO_BUDGET];

    private const array NO_BUDGET = ['campaignPlayouts' => null, 'exploration' => \M_SQRT2, 'playouts' => null];

    /** The volume of the measure of the budget (cyberpunk E15/4.1), which the schema asks for whole. */
    private const array MEASURE = [
        'againstBaseline' => ['playouts50' => 720, 'playouts200' => 360, 'playouts1000' => 90, 'playouts5000' => 0],
        'againstBudgetBelow' => ['playouts200' => 180, 'playouts1000' => 90, 'playouts5000' => 36],
    ];

    /** The volume of the study of the search (cyberpunk E15/5.1), asked for whole too. */
    private const array STUDY = ['gamesPerPair' => 64];

    /** What a campaign keeps of its combos (cyberpunk E17/2.3), asked for whole too. */
    private const array COMBOS = ['countersLimit' => 50, 'limit' => 200];

    private string $file;

    protected function setUp(): void
    {
        $this->open();
        $file = static::getContainer()->getParameter('app.native_config');
        \assert(\is_string($file));
        $this->file = $file;
        is_dir(\dirname($file)) || mkdir(\dirname($file), recursive: true);
        is_file($file) && unlink($file);
        $this->engine->setResponseFactory(static fn (): MockResponse => new MockResponse(
            '{"contract":"1.4","games":{"cyberpunk_tcg":"3.4"},"threads":1,'
            . '"settings":{"cyberpunk_tcg":{"maxThreads":12,"search":{"campaignPlayouts":null,"exploration":1.4142135623730951,"playouts":null}}}}',
        ));
    }

    protected function tearDown(): void
    {
        isset($this->file) && is_file($this->file) && unlink($this->file);
        $this->close();
    }

    public function test_what_is_written_and_what_is_applied_are_read_side_by_side(): void
    {
        self::assertSame([
            'written' => null,
            'applied' => self::APPLIED,
            'appliedError' => null,
            'applyWith' => 'docker compose restart engine',
        ], $this->call(200, 'GET', self::PATH));

        file_put_contents($this->file, '{"cyberpunk_tcg":{"search":{}}}');

        $this->call(200, 'GET', self::PATH);
        self::assertStringContainsString('"written":{"search":{}}', (string) $this->client->getResponse()->getContent());
    }

    public function test_a_write_changes_the_file_and_not_what_the_service_applies(): void
    {
        file_put_contents($this->file, '{"un-autre":{"maxThreads":2},"cyberpunk_tcg":{"maxThreads":12}}');
        $settings = ['maxThreads' => 4, 'search' => ['playouts' => 500] + self::NO_BUDGET, 'budgetMeasure' => self::MEASURE];
        $settings['searchStudy'] = self::STUDY;
        $settings['combos'] = self::COMBOS;

        $answer = $this->call(200, 'PUT', self::PATH, ['settings' => $settings]);

        self::assertSame([$settings, self::APPLIED], [$answer['written'], $answer['applied']]);
        self::assertSame(
            ['un-autre' => ['maxThreads' => 2], 'cyberpunk_tcg' => $settings],
            json_decode((string) file_get_contents($this->file), true),
        );
    }

    public function test_refused_settings_say_their_lines_and_write_nothing(): void
    {
        foreach ([
            [['maxThreads' => 0, 'search' => self::NO_BUDGET], '$.maxThreads'],
            [['maxThreads' => 4, 'search' => ['playouts' => 0] + self::NO_BUDGET], '$.search.playouts'],
            [['maxThreads' => 4, 'search' => ['campaignPlayouts' => 0] + self::NO_BUDGET], '$.search.campaignPlayouts'],
            [['maxThreads' => 4, 'search' => ['exploration' => -1] + self::NO_BUDGET], '$.search.exploration'],
            [
                ['maxThreads' => 4, 'search' => self::NO_BUDGET, 'budgetMeasure' => [
                    'againstBaseline' => ['playouts50' => -1] + self::MEASURE['againstBaseline'],
                ] + self::MEASURE],
                '$.budgetMeasure.againstBaseline.playouts50',
            ],
            [
                ['maxThreads' => 4, 'search' => self::NO_BUDGET, 'searchStudy' => ['gamesPerPair' => 12]],
                '$.searchStudy.gamesPerPair',
            ],
            [
                ['maxThreads' => 4, 'search' => self::NO_BUDGET, 'combos' => ['limit' => 201] + self::COMBOS],
                '$.combos.limit',
            ],
            [
                ['maxThreads' => 4, 'search' => self::NO_BUDGET, 'combos' => ['countersLimit' => 201] + self::COMBOS],
                '$.combos.countersLimit',
            ],
        ] as [$settings, $path]) {
            $settings += ['budgetMeasure' => self::MEASURE, 'searchStudy' => self::STUDY, 'combos' => self::COMBOS];
            $error = $this->call(422, 'PUT', self::PATH, ['settings' => $settings]);
            self::assertSame('INVALID_SETTINGS', $error['code']);
            self::assertSame([$path], array_column($error['violations'], 'path'));
        }
        $error = $this->call(422, 'PUT', self::PATH, '{"settings":{}}');
        self::assertNotSame([], $error['violations'] ?? []);
        foreach (['{', '[]', '{"settings":4}', '{"settings":{},"more":1}'] as $body) {
            self::assertSame('MALFORMED_BODY', $this->call(400, 'PUT', self::PATH, $body)['code']);
        }

        self::assertFileDoesNotExist($this->file);
    }

    public function test_a_service_that_does_not_answer_hides_nothing_of_what_is_written(): void
    {
        $asked = [];
        $this->engine->setResponseFactory(static function (string $method, string $url, array $options) use (&$asked) {
            $asked[] = $options['timeout'];
            throw new TransportException('Connection refused');
        });
        $settings = ['maxThreads' => 4, 'search' => self::NO_BUDGET, 'budgetMeasure' => self::MEASURE];
        $settings['searchStudy'] = self::STUDY;
        $settings['combos'] = self::COMBOS;

        $answer = $this->call(200, 'PUT', self::PATH, ['settings' => $settings]);

        self::assertSame([$settings, null], [$answer['written'], $answer['applied']]);
        self::assertStringContainsString('Connection refused', $answer['appliedError']);
        self::assertEquals([2], $asked);
    }

    public function test_a_file_that_does_not_read_is_told_and_kept(): void
    {
        file_put_contents($this->file, '{');
        $settings = ['maxThreads' => 4, 'search' => self::NO_BUDGET, 'budgetMeasure' => self::MEASURE];
        $settings['searchStudy'] = self::STUDY;
        $settings['combos'] = self::COMBOS;

        self::assertSame('UNREADABLE_SETTINGS', $this->call(409, 'GET', self::PATH)['code']);
        self::assertSame('UNREADABLE_SETTINGS', $this->call(409, 'PUT', self::PATH, ['settings' => $settings])['code']);
        self::assertStringEqualsFile($this->file, '{');
    }
}

<?php
declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\Json\JsonDecoder;
use App\Core\Llm\LlmClientInterface;
use App\Core\Validation\NoopJsonSchemaValidator;
use App\Plugin\Riftbound\Analyzer\CardAstConsistencyChecker;
use App\Plugin\Riftbound\Analyzer\CardAstGenerator;
use App\Plugin\Riftbound\Command\RiftboundParseCardsCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class RiftboundParseCardsCommandTest extends TestCase
{
    public function testDryRunParsesOneSelectedCard(): void
    {
        $root = __DIR__ . '/../../../..' . '/src/Plugin/Riftbound/Resources';

        // Build dependencies
        $llm = new class implements LlmClientInterface {
            public string $lastCardId = '';
            public function completeJson(array $messages): string {
                $userPayload = $messages[3]['content'] ?? '{}';
                $decoded = json_decode($userPayload, true);
                $id = $decoded['card']['id'] ?? 'unknown';
                $this->lastCardId = $id;
                return json_encode([
                    'cardId' => $id,
                    'abilities' => [],
                    'root' => new \stdClass(),
                ], JSON_UNESCAPED_UNICODE);
            }
        };
        $json = new JsonDecoder();
        $schema = new NoopJsonSchemaValidator();
        $checker = new CardAstConsistencyChecker();
        $generator = new CardAstGenerator($llm, $json, $schema, $checker);

        $command = new RiftboundParseCardsCommand($generator, $json);
        $app = new Application();
        $app->add($command);

        $tester = new CommandTester($command);
        $exit = $tester->execute([
            '--card' => 'ogn-231-298',
            '--dry-run' => true,
            '--limit' => 1,
        ]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exit, $display);
        $this->assertStringContainsString('VALIDATED | ogn-231-298', $display);
        $this->assertStringContainsString('Summary: selected=1, generated=1, skipped=0, failed=0', $display);
    }
}

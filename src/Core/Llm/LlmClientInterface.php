<?php
declare(strict_types=1);

namespace App\Core\Llm;

/**
 * Generic LLM client interface used by orchestration services.
 * Real implementations must be provided by infrastructure and can be mocked in tests.
 */
interface LlmClientInterface
{
    public function generateCardAst(
        string $systemPrompt,
        string $parsePrompt,
        string $examples,
        array $card,
        array $schema,
    ): array;
}

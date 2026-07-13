<?php
declare(strict_types=1);

namespace App\Plugin\Riftbound\Analyzer;

use App\Core\Json\JsonDecoder;
use App\Core\Llm\LlmClientInterface;
use App\Core\Validation\JsonSchemaValidatorInterface;

final class CardAstGenerator
{
    public function __construct(
        private readonly LlmClientInterface $llm,
        private readonly JsonDecoder $json,
        private readonly JsonSchemaValidatorInterface $schemaValidator,
        private readonly CardAstConsistencyChecker $consistencyChecker,
    ) {
    }

    /**
     * @param array<mixed> $card Normalized card entry
     * @param array{system:string,parse:string,examples:string,knowledge:array<string,string>} $materials
     * @param array<mixed> $schema
     * @return array{status:string, ast?:array<mixed>, errors?:list<array<string,string>>}
     */
    public function generate(array $card, array $materials, array $schema): array
    {
        try {
            // Enrich card payload with knowledge so the client can include it in the request context
            $enrichedCard = $card;
            $enrichedCard['_knowledge'] = $this->loadKnowledgePayload($materials['knowledge']);

            // Use the updated LlmClientInterface that returns the parsed AST array
            $ast = $this->llm->generateCardAst(
                $materials['system'],
                $materials['parse'],
                $materials['examples'],
                $enrichedCard,
                $schema,
            );
        } catch (\Throwable $e) {
            return [
                'status' => 'LLM_ERROR',
                'errors' => [[
                    'stage' => 'llm',
                    'message' => $e->getMessage(),
                ]],
            ];
        }

        // Ensure type safety if an unexpected value is returned
        if (!is_array($ast)) {
            return [
                'status' => 'INVALID_JSON',
                'errors' => [[ 'stage' => 'decode', 'message' => 'Model response is not a JSON object/array' ]],
            ];
        }

        // Schema validation
        $violations = $this->schemaValidator->validate($ast, $schema);
        if (!empty($violations)) {
            return [
                'status' => 'SCHEMA_ERROR',
                'errors' => array_map(static fn(array $v) => [
                    'stage' => 'schema',
                    'message' => $v['message'] ?? 'Schema violation',
                    'path' => $v['path'] ?? '',
                    'schema' => $v['schema'] ?? '',
                ], $violations),
            ];
        }

        // Consistency checks
        $cViol = $this->consistencyChecker->check($ast, $card);
        if (!empty($cViol)) {
            return [
                'status' => 'CONSISTENCY_ERROR',
                'errors' => array_map(static fn(array $v) => [
                    'stage' => 'consistency',
                    'message' => $v['message'] ?? 'Consistency violation',
                    'code' => $v['code'] ?? 'CONSISTENCY',
                    'path' => $v['path'] ?? '',
                ], $cViol),
            ];
        }

        return [
            'status' => 'VALIDATED',
            'ast' => $ast,
        ];
    }

    /**
     * @param array<string,string> $paths
     * @return array<string,mixed>
     */
    private function loadKnowledgePayload(array $paths): array
    {
        $payload = [];
        foreach ($paths as $key => $file) {
            $payload[$key] = json_decode(file_get_contents($file) ?: 'null', true) ?? null;
        }
        return $payload;
    }
}

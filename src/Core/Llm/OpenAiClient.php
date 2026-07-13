<?php

declare(strict_types=1);

namespace App\Core\Llm;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class OpenAiClient implements LlmClientInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string              $apiKey,
        private string              $model,
    )
    {
    }

    /**
     * @param array<string, mixed> $card
     * @param array<string, mixed> $schema
     *
     * @return array<string, mixed>
     */
    public function generateCardAst(
        string $systemPrompt,
        string $parsePrompt,
        string $examples,
        array  $card,
        array  $schema,
    ): array {
        // Extract optional knowledge materials injected upstream by the generator
        /** @var array<string,mixed> $knowledge */
        $knowledge = (array)($card['_knowledge'] ?? []);

        /** @var array<string,mixed> $gameStructure */
        $gameStructure = is_array($knowledge['GameStructure'] ?? null) ? $knowledge['GameStructure'] : [];
        /** @var array<string,mixed> $lexicon */
        $lexicon = is_array($knowledge['Lexicon'] ?? null) ? $knowledge['Lexicon'] : [];
        /** @var array<string,mixed> $eventDictionary */
        $eventDictionary = is_array($knowledge['EventDictionary'] ?? null) ? $knowledge['EventDictionary'] : [];
        /** @var array<string,mixed> $keywordDictionary */
        $keywordDictionary = is_array($knowledge['KeywordDictionary'] ?? null) ? $knowledge['KeywordDictionary'] : [];
        /** @var array<string,mixed> $effectDictionary */
        $effectDictionary = is_array($knowledge['EffectDictionary'] ?? null) ? $knowledge['EffectDictionary'] : [];
        /** @var array<string,mixed> $grammarDefinition */
        $grammarDefinition = is_array($knowledge['GrammarDefinition'] ?? null) ? $knowledge['GrammarDefinition'] : [];
        /** @var array<string,mixed> $symbolDictionary */
        $symbolDictionary = is_array($knowledge['SymbolDictionary'] ?? null) ? $knowledge['SymbolDictionary'] : [];

        $body = $this->buildRequestBody(
            model: $this->model,
            reasoningEffort: 'medium',
            systemPrompt: $systemPrompt,
            parsePrompt: $parsePrompt,
            parseExamples: $examples,
            card: $card,
            cardAstSchema: $schema,
            gameStructure: $gameStructure,
            lexicon: $lexicon,
            eventDictionary: $eventDictionary,
            keywordDictionary: $keywordDictionary,
            effectDictionary: $effectDictionary,
            grammarDefinition: $grammarDefinition,
            symbolDictionary: $symbolDictionary,
        );

        $response = $this->httpClient->request(
            'POST',
            'https://api.openai.com/v1/responses',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $body,
                'timeout' => 300,
                'max_duration' => 600,
            ],
        );

        $payload = $response->toArray();

        $json = $this->extractOutputText($payload);

        /** @var array<string, mixed> $ast */
        $ast = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $ast;
    }

    /**
     * @param array<string, mixed> $response
     */
    private function extractOutputText(array $response): string
    {
        foreach ($response['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'output_text') {
                    return (string)$content['text'];
                }
            }
        }

        throw new \RuntimeException('OpenAI response contains no output text.');
    }

    /**
     * @param array<string, mixed> $card
     * @param array<string, mixed> $cardAstSchema
     * @param array<string, mixed> $gameStructure
     * @param array<string, mixed> $lexicon
     * @param array<string, mixed> $eventDictionary
     * @param array<string, mixed> $keywordDictionary
     * @param array<string, mixed> $effectDictionary
     * @param array<string, mixed> $grammarDefinition
     * @param array<string, mixed> $symbolDictionary
     *
     * @return array<string, mixed>
     */
    private function buildRequestBody(
        string $model,
        string $reasoningEffort,
        string $systemPrompt,
        string $parsePrompt,
        string $parseExamples,
        array  $card,
        array  $cardAstSchema,
        array  $gameStructure,
        array  $lexicon,
        array  $eventDictionary,
        array  $keywordDictionary,
        array  $effectDictionary,
        array  $grammarDefinition,
        array  $symbolDictionary,
    ): array
    {
        return [
            'model' => $model,

            'reasoning' => [
                'effort' => $reasoningEffort,
            ],

            /*
             * system.md
             *
             * Rôle permanent du CardAnalyzer :
             * - parser Riftbound ;
             * - ne pas évaluer la carte ;
             * - ne pas produire de modèle sémantique ;
             * - respecter le schéma.
             */
            'instructions' => $systemPrompt,

            'input' => [
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'input_text',
                            'text' => $this->formatPromptSection(
                                title: 'PARSING INSTRUCTIONS',
                                content: $parsePrompt,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatPromptSection(
                                title: 'NORMATIVE PARSING EXAMPLES',
                                content: $parseExamples,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'NORMALIZED CARD TO PARSE',
                                payload: $card,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND SYMBOL DICTIONARY',
                                payload: $symbolDictionary,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND GRAMMAR DEFINITION',
                                payload: $grammarDefinition,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND LEXICON',
                                payload: $lexicon,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND KEYWORD DICTIONARY',
                                payload: $keywordDictionary,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND EVENT DICTIONARY',
                                payload: $eventDictionary,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND EFFECT DICTIONARY',
                                payload: $effectDictionary,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'RIFTBOUND GAME STRUCTURE',
                                payload: $gameStructure,
                            ),
                        ],
                        [
                            'type' => 'input_text',
                            'text' => <<<'PROMPT'
Generate the Card AST for the normalized card supplied above.

Required behavior:

1. Parse the card itself. Do not describe a parser implementation.
2. Use SymbolDictionary as the authoritative source for every `:rb_...:` token.
3. Use KeywordDictionary to recognize bracketed keywords such as `[Reaction]`, `[Action]` and `[Predict]`.
4. Distinguish a standalone keyword ability from a keyword attached to another ability.
5. Do not segment abilities by line alone.
6. Reminder text belongs to the immediately preceding keyword when the grammar indicates that relationship.
7. Preserve all actions, costs, selections, references, symbols, quantities, durations, conditions and replacement expressions.
8. Use unresolved nodes only for genuine textual or grammatical ambiguity.
9. Never use implementation-related reasons such as “parser not implemented”.
10. Return only the Card AST JSON required by the response schema.
PROMPT,
                        ],
                    ],
                ],
            ],

            /*
             * Structured Output.
             *
             * Le schéma doit déjà être compatible avec le sous-ensemble
             * JSON Schema accepté par OpenAI.
             */
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'riftbound_card_ast',
                    'description' => sprintf(
                        'Syntax-oriented Riftbound Card AST for card %s.',
                        (string)($card['id'] ?? 'unknown'),
                    ),
                    'strict' => true,
                    'schema' => $cardAstSchema,
                ],
            ],

            /*
             * Évite de conserver automatiquement les réponses côté API
             * si tu n'as pas besoin de cette fonctionnalité.
             */
            'store' => false,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function formatJsonSection(
        string $title,
        array  $payload,
    ): string
    {
        return sprintf(
            "=== %s ===\n%s",
            $title,
            json_encode(
                $payload,
                JSON_THROW_ON_ERROR
                | JSON_PRETTY_PRINT
                | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE,
            ),
        );
    }

    private function formatPromptSection(
        string $title,
        string $content,
    ): string
    {
        return sprintf(
            "=== %s ===\n%s",
            $title,
            trim($content),
        );
    }
}

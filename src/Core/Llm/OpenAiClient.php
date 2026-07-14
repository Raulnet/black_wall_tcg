<?php

declare(strict_types=1);

namespace App\Core\Llm;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class OpenAiClient implements LlmClientInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string              $apiKey,
        private string              $model,
        private string $projectDir,
        private ?LoggerInterface $logger = null,
    ) {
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
            reasoningEffort: 'low',
            systemPrompt: $systemPrompt,
            parsePrompt: $parsePrompt,
            parseExamples: $examples,
            card: $card,
            cardAstSchema: $schema,
            symbolDictionary: $symbolDictionary,
            grammarDefinition: $grammarDefinition,
            lexicon: $lexicon,
            keywordDictionary: $keywordDictionary,
            eventDictionary: $eventDictionary,
            effectDictionary: $effectDictionary,
            gameStructure: $gameStructure,
        );

        file_put_contents(
            sprintf(
                '%s/var/openai-request-%s.json',
                $this->projectDir,
                $card['id'],
            ),
            json_encode(
                $body,
                JSON_THROW_ON_ERROR
                | JSON_PRETTY_PRINT
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_PRESERVE_ZERO_FRACTION,
            ),
        );

        // Contexte pour le logging
        /** @var string|null $promptCacheKey */
        $promptCacheKey = is_array($body) ? ($body['prompt_cache_key'] ?? null) : null;
        $staticContentHash = null;
        if (is_string($promptCacheKey)) {
            $lastColon = strrpos($promptCacheKey, ':');
            if ($lastColon !== false) {
                $staticContentHash = substr($promptCacheKey, $lastColon + 1);
            }
        }

        /** @var string|int|null $cardId */
        $cardId = $card['id'] ?? ($card['cardId'] ?? null);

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

        $this->logUsage($payload, [
            'promptCacheKey' => $promptCacheKey,
            'model' => $this->model,
            'staticContentHash' => $staticContentHash,
            'cardId' => $cardId,
        ]);

        return $ast;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function logUsage(array $payload, array $context = []): void
    {
        $usage = $payload['usage'] ?? [];
        $inputDetails = $usage['input_tokens_details'] ?? [];

        $this->logger->info('OpenAI CardAnalyzer usage', [
            'inputTokens' => $usage['input_tokens'] ?? null,
            'cachedTokens' => $inputDetails['cached_tokens'] ?? 0,
            'cacheWriteTokens' => $inputDetails['cache_write_tokens'] ?? 0,
            'outputTokens' => $usage['output_tokens'] ?? null,
            // Contexte additionnel demandé
            'promptCacheKey' => $context['promptCacheKey'] ?? null,
            'model' => $context['model'] ?? null,
            'staticContentHash' => $context['staticContentHash'] ?? null,
            'cardId' => $context['cardId'] ?? null,
        ]);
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
     * @param array<string, mixed> $symbolDictionary
     * @param array<string, mixed> $grammarDefinition
     * @param array<string, mixed> $lexicon
     * @param array<string, mixed> $keywordDictionary
     * @param array<string, mixed> $eventDictionary
     * @param array<string, mixed> $effectDictionary
     * @param array<string, mixed> $gameStructure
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
        array  $symbolDictionary,
        array  $grammarDefinition,
        array  $lexicon,
        array  $keywordDictionary,
        array  $eventDictionary,
        array  $effectDictionary,
        array  $gameStructure,
    ): array {
        unset($card['_knowledge']);

        $staticInstruction = <<<'PROMPT'
Generate the Card AST for the normalized card supplied at the end of this request.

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
10. Return only the Card AST JSON required by the supplied Structured Output schema.
PROMPT;

        /*
         * Cette empreinte change automatiquement quand une ressource statique
         * ou le schéma change.
         *
         * Elle reste identique pour toutes les cartes analysées avec exactement
         * les mêmes ressources.
         */
        $staticContentHash = $this->buildStaticContentHash(
            model: $model,
            systemPrompt: $systemPrompt,
            parsePrompt: $parsePrompt,
            parseExamples: $parseExamples,
            staticInstruction: $staticInstruction,
            cardAstSchema: $cardAstSchema,
            symbolDictionary: $symbolDictionary,
            grammarDefinition: $grammarDefinition,
            lexicon: $lexicon,
            keywordDictionary: $keywordDictionary,
            eventDictionary: $eventDictionary,
            effectDictionary: $effectDictionary,
            gameStructure: $gameStructure,
        );

        return [
            'model' => $model,

            /*
             * Même clé pour toutes les cartes utilisant exactement le même
             * préfixe statique.
             */
            'prompt_cache_key' => sprintf(
                'riftbound:card-parser:%s',
                $staticContentHash,
            ),

            'reasoning' => [
                'effort' => $reasoningEffort,
            ],

            /*
             * Doit rester strictement identique entre les cartes.
             */
            'instructions' => $systemPrompt,

            'input' => [
                [
                    'role' => 'user',
                    'content' => [
                        /*
                         * ──────────────────────────────────────────────
                         * PRÉFIXE STATIQUE CACHEABLE
                         * Ne pas insérer de données propres à la carte
                         * avant la fin de cette section.
                         * ──────────────────────────────────────────────
                         */

                        [
                            'type' => 'input_text',
                            'text' => $this->formatPromptSection(
                                title: 'PARSING INSTRUCTIONS',
                                content: $parsePrompt,
                            ),
                        ],
//                        [
//                            'type' => 'input_text',
//                            'text' => $this->formatPromptSection(
//                                title: 'NORMATIVE PARSING EXAMPLES',
//                                content: $parseExamples,
//                            ),
//                        ],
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
                            'text' => $this->formatPromptSection(
                                title: 'FINAL PARSING REQUIREMENTS',
                                content: $staticInstruction,
                            ),
                        ],

                        /*
                         * ──────────────────────────────────────────────
                         * CONTENU DYNAMIQUE
                         * La carte doit toujours être le dernier bloc.
                         * ──────────────────────────────────────────────
                         */
                        [
                            'type' => 'input_text',
                            'text' => $this->formatJsonSection(
                                title: 'NORMALIZED CARD TO PARSE',
                                payload: $card,
                            ),
                        ],
                    ],
                ],
            ],

            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'riftbound_card_ast',

                    /*
                     * IMPORTANT :
                     * ne pas inclure le cardId ici.
                     *
                     * Le schéma Structured Output participe au préfixe
                     * cacheable. Une description variable casserait le cache.
                     */
                    'description' =>
                        'Syntax-oriented Card AST generated from one normalized Riftbound card.',

                    'strict' => true,
                    'schema' => $cardAstSchema,
                ],
            ],

            'store' => false,
        ];
    }

    /**
     * @param array<string, mixed> $cardAstSchema
     * @param array<string, mixed> $symbolDictionary
     * @param array<string, mixed> $grammarDefinition
     * @param array<string, mixed> $lexicon
     * @param array<string, mixed> $keywordDictionary
     * @param array<string, mixed> $eventDictionary
     * @param array<string, mixed> $effectDictionary
     * @param array<string, mixed> $gameStructure
     */
    private function buildStaticContentHash(
        string $model,
        string $systemPrompt,
        string $parsePrompt,
        string $parseExamples,
        string $staticInstruction,
        array $cardAstSchema,
        array $symbolDictionary,
        array $grammarDefinition,
        array $lexicon,
        array $keywordDictionary,
        array $eventDictionary,
        array $effectDictionary,
        array $gameStructure,
    ): string {
        $staticContent = [
            'model' => $model,
            'systemPrompt' => $systemPrompt,
            'parsePrompt' => $parsePrompt,
            'parseExamples' => $parseExamples,
            'staticInstruction' => $staticInstruction,
            'cardAstSchema' => $cardAstSchema,
            'symbolDictionary' => $symbolDictionary,
            'grammarDefinition' => $grammarDefinition,
            'lexicon' => $lexicon,
            'keywordDictionary' => $keywordDictionary,
            'eventDictionary' => $eventDictionary,
            'effectDictionary' => $effectDictionary,
            'gameStructure' => $gameStructure,
        ];

        $json = json_encode(
            $staticContent,
            JSON_THROW_ON_ERROR
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES,
        );

        /*
         * 16 caractères suffisent pour une clé lisible tout en différenciant
         * les versions de ressources.
         */
        return substr(hash('sha256', $json), 0, 16);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function formatJsonSection(
        string $title,
        array $payload,
    ): string {
        return sprintf(
            "=== %s ===\n%s",
            $title,
            json_encode(
                $payload,
                JSON_THROW_ON_ERROR
                | JSON_PRETTY_PRINT
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_PRESERVE_ZERO_FRACTION,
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

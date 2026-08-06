<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use JsonException;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(
    name: 'app:riftbound:symbols:discover',
    description: 'Discovers every Riftbound rendering token used by normalized cards.',
)]
final class RiftboundDiscoverSymbolsCommand extends Command
{
    /**
     * Chaque occurrence est extraite séparément.
     *
     * Exemple :
     * :rb_rune_rainbow::rb_rune_rainbow:
     *
     * devient :
     * [
     *   ":rb_rune_rainbow:",
     *   ":rb_rune_rainbow:"
     * ]
     */
    private const TOKEN_PATTERN = '/:rb_[a-z0-9_]+:/i';

    private const DEFAULT_CARDS_PATH =
        '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    private const DEFAULT_OUTPUT_DIRECTORY =
        '/src/Plugin/Riftbound/Resources/Generated/Symbols';

    private const DEFAULT_DICTIONARY_PATH =
        '/src/Plugin/Riftbound/Resources/Knowledge/SymbolDictionary.json';

    public function __construct(
        private readonly string $projectDir,
        private readonly Filesystem $filesystem,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'cards',
                null,
                InputOption::VALUE_REQUIRED,
                'Path to cards.normalized.json, relative to the project root.',
                ltrim(self::DEFAULT_CARDS_PATH, '/'),
            )
            ->addOption(
                'output-dir',
                null,
                InputOption::VALUE_REQUIRED,
                'Output directory, relative to the project root.',
                ltrim(self::DEFAULT_OUTPUT_DIRECTORY, '/'),
            )
            ->addOption(
                'dictionary',
                null,
                InputOption::VALUE_REQUIRED,
                'Optional existing SymbolDictionary.json used to detect known symbols.',
                ltrim(self::DEFAULT_DICTIONARY_PATH, '/'),
            )
            ->addOption(
                'context-length',
                null,
                InputOption::VALUE_REQUIRED,
                'Number of characters preserved around each token.',
                '60',
            )
            ->addOption(
                'dry-run',
                null,
                InputOption::VALUE_NONE,
                'Analyze the corpus without writing output files.',
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        try {
            $cardsPath = $this->resolvePath(
                (string) $input->getOption('cards'),
            );

            $outputDirectory = $this->resolvePath(
                (string) $input->getOption('output-dir'),
            );

            $dictionaryPath = $this->resolvePath(
                (string) $input->getOption('dictionary'),
            );

            $contextLength = $this->parseContextLength(
                $input->getOption('context-length'),
            );

            $cards = $this->loadCards($cardsPath);
            $knownSymbols = $this->loadKnownTokens($dictionaryPath);

            $result = $this->discover(
                cards: $cards,
                knownTokens: $knownSymbols['tokens'],
                knownPatterns: $knownSymbols['patterns'],
                contextLength: $contextLength,
            );

            $io->section('Riftbound symbol discovery');
            $io->definitionList(
                ['Cards scanned' => $result['summary']['cardsScanned']],
                ['Cards with tokens' => $result['summary']['cardsWithTokens']],
                ['Total occurrences' => $result['summary']['totalOccurrences']],
                ['Unique tokens' => $result['summary']['uniqueTokens']],
                ['Known tokens' => $result['summary']['knownTokens']],
                ['Unknown tokens' => $result['summary']['unknownTokens']],
            );

            if ((bool) $input->getOption('dry-run')) {
                $io->note('Dry run: no artifact was written.');

                return Command::SUCCESS;
            }

            $this->writeArtifacts($outputDirectory, $result);

            $io->success(sprintf(
                'Symbol discovery artifacts generated in %s',
                $this->relativeToProject($outputDirectory),
            ));

            return Command::SUCCESS;
        } catch (
            JsonException
            | RuntimeException
            | IOExceptionInterface $exception
        ) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws JsonException
     */
    private function loadCards(string $path): array
    {
        if (!$this->filesystem->exists($path)) {
            throw new RuntimeException(sprintf(
                'Normalized cards file not found: %s',
                $path,
            ));
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf(
                'Unable to read normalized cards file: %s',
                $path,
            ));
        }

        $decoded = json_decode(
            $contents,
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new RuntimeException(sprintf(
                'Expected a JSON list of normalized cards in %s.',
                $path,
            ));
        }

        /** @var list<array<string, mixed>> $decoded */
        return $decoded;
    }

    /**
     * Charge les symboles exacts et les familles de tokens connues.
     *
     * L'absence du dictionnaire est normale lors de la première découverte.
     *
     * Formats attendus :
     *
     * {
     *   "symbols": [
     *     {
     *       "token": ":rb_might:"
     *     }
     *   ],
     *   "patterns": [
     *     {
     *       "patternId": "energy_badge",
     *       "regularExpression": "^:rb_energy_([0-9]+):$"
     *     }
     *   ]
     * }
     *
     * @return array{
     *     tokens: array<string, true>,
     *     patterns: list<array{
     *         id: string,
     *         expression: string
     *     }>
     * }
     *
     * @throws JsonException
     */
    private function loadKnownTokens(string $path): array
    {
        $emptyResult = [
            'tokens' => [],
            'patterns' => [],
        ];

        if (!$this->filesystem->exists($path)) {
            return $emptyResult;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf(
                'Unable to read SymbolDictionary: %s',
                $path,
            ));
        }

        $dictionary = json_decode(
            $contents,
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        if (!is_array($dictionary)) {
            throw new RuntimeException(sprintf(
                'Invalid SymbolDictionary root in %s: expected an object.',
                $path,
            ));
        }

        $tokens = $this->loadExactTokens(
            dictionary: $dictionary,
            path: $path,
        );

        $patterns = $this->loadTokenPatterns(
            dictionary: $dictionary,
            path: $path,
        );

        return [
            'tokens' => $tokens,
            'patterns' => $patterns,
        ];
    }

    /**
     * @param array<string, mixed> $dictionary
     *
     * @return array<string, true>
     */
    private function loadExactTokens(
        array $dictionary,
        string $path,
    ): array {
        $symbols = $dictionary['symbols'] ?? [];

        if ($symbols === null) {
            return [];
        }

        if (!is_array($symbols)) {
            throw new RuntimeException(sprintf(
                'Invalid "symbols" value in %s: expected an array or object.',
                $path,
            ));
        }

        $tokens = [];

        /*
         * Format liste :
         *
         * "symbols": [
         *   {"token": ":rb_might:"}
         * ]
         */
        if (array_is_list($symbols)) {
            foreach ($symbols as $index => $symbol) {
                if (!is_array($symbol)) {
                    throw new RuntimeException(sprintf(
                        'Invalid symbol at symbols[%d] in %s: expected an object.',
                        $index,
                        $path,
                    ));
                }

                $token = $symbol['token'] ?? null;

                if (!is_string($token) || $token === '') {
                    throw new RuntimeException(sprintf(
                        'Missing or invalid token at symbols[%d] in %s.',
                        $index,
                        $path,
                    ));
                }

                $this->assertValidRiftboundToken(
                    token: $token,
                    context: sprintf('symbols[%d].token', $index),
                    path: $path,
                );

                if (isset($tokens[$token])) {
                    throw new RuntimeException(sprintf(
                        'Duplicate exact token "%s" in %s.',
                        $token,
                        $path,
                    ));
                }

                $tokens[$token] = true;
            }

            ksort($tokens, SORT_STRING);

            return $tokens;
        }

        /*
         * Format objet indexé par token :
         *
         * "symbols": {
         *   ":rb_might:": {...}
         * }
         */
        foreach ($symbols as $token => $definition) {
            if (!is_string($token) || $token === '') {
                throw new RuntimeException(sprintf(
                    'Invalid token key in "symbols" in %s.',
                    $path,
                ));
            }

            if (!is_array($definition)) {
                throw new RuntimeException(sprintf(
                    'Invalid definition for token "%s" in %s: expected an object.',
                    $token,
                    $path,
                ));
            }

            $this->assertValidRiftboundToken(
                token: $token,
                context: sprintf('symbols["%s"]', $token),
                path: $path,
            );

            $tokens[$token] = true;
        }

        ksort($tokens, SORT_STRING);

        return $tokens;
    }

    /**
     * @param array<string, mixed> $dictionary
     *
     * @return list<array{
     *     id: string,
     *     expression: string
     * }>
     */
    private function loadTokenPatterns(
        array $dictionary,
        string $path,
    ): array {
        $rawPatterns = $dictionary['patterns'] ?? [];

        if ($rawPatterns === null) {
            return [];
        }

        if (!is_array($rawPatterns) || !array_is_list($rawPatterns)) {
            throw new RuntimeException(sprintf(
                'Invalid "patterns" value in %s: expected a JSON list.',
                $path,
            ));
        }

        $patterns = [];
        $patternIds = [];

        foreach ($rawPatterns as $index => $rawPattern) {
            if (!is_array($rawPattern)) {
                throw new RuntimeException(sprintf(
                    'Invalid pattern at patterns[%d] in %s: expected an object.',
                    $index,
                    $path,
                ));
            }

            $patternId = $rawPattern['patternId'] ?? null;
            $regularExpression = $rawPattern['regularExpression'] ?? null;

            if (!is_string($patternId) || $patternId === '') {
                throw new RuntimeException(sprintf(
                    'Missing or invalid patternId at patterns[%d] in %s.',
                    $index,
                    $path,
                ));
            }

            if (!is_string($regularExpression) || $regularExpression === '') {
                throw new RuntimeException(sprintf(
                    'Missing or invalid regularExpression at patterns[%d] in %s.',
                    $index,
                    $path,
                ));
            }

            if (isset($patternIds[$patternId])) {
                throw new RuntimeException(sprintf(
                    'Duplicate patternId "%s" in %s.',
                    $patternId,
                    $path,
                ));
            }

            $compiledExpression = $this->compileDictionaryRegex(
                expression: $regularExpression,
                patternId: $patternId,
                path: $path,
            );

            $patternIds[$patternId] = true;

            $patterns[] = [
                'id' => $patternId,
                'expression' => $compiledExpression,
            ];
        }

        usort(
            $patterns,
            static fn (array $left, array $right): int =>
                $left['id'] <=> $right['id'],
        );

        return $patterns;
    }

    private function assertValidRiftboundToken(
        string $token,
        string $context,
        string $path,
    ): void {
        if (preg_match('/^:rb_[a-z0-9_]+:$/i', $token) !== 1) {
            throw new RuntimeException(sprintf(
                'Invalid Riftbound token "%s" at %s in %s.',
                $token,
                $context,
                $path,
            ));
        }
    }

    /**
     * Convertit une expression stockée sans délimiteurs JSON en regex PHP.
     *
     * Exemple dictionnaire :
     *
     * ^:rb_energy_([0-9]+):$
     *
     * Devient :
     *
     * ~^:rb_energy_([0-9]+):$~D
     */
    private function compileDictionaryRegex(
        string $expression,
        string $patternId,
        string $path,
    ): string {
        $delimiter = '~';

        $escapedExpression = str_replace(
            $delimiter,
            '\\'.$delimiter,
            $expression,
        );

        $compiledExpression = sprintf(
            '%s%s%sD',
            $delimiter,
            $escapedExpression,
            $delimiter,
        );

        set_error_handler(
            static fn (): bool => true,
        );

        try {
            $result = preg_match(
                $compiledExpression,
                '',
            );
        } finally {
            restore_error_handler();
        }

        if ($result === false) {
            throw new RuntimeException(sprintf(
                'Invalid regular expression for pattern "%s" in %s: %s',
                $patternId,
                $path,
                $expression,
            ));
        }

        return $compiledExpression;
    }

    /**
     * @param list<array<string, mixed>> $cards
     * @param array<string, true>        $knownTokens
     *
     * @return array{
     *     inventory: array<string, mixed>,
     *     usage: array<string, mixed>,
     *     unknown: array<string, mixed>,
     *     summary: array{
     *         cardsScanned: int,
     *         cardsWithTokens: int,
     *         totalOccurrences: int,
     *         uniqueTokens: int,
     *         knownTokens: int,
     *         unknownTokens: int
     *     }
     * }
     */
    private function discover(
        array $cards,
        array $knownTokens,
        array $knownPatterns,
        int $contextLength,
    ): array {
        /**
         * @var array<string, array{
         *     count: int,
         *     cards: array<string, true>,
         *     examples: list<array<string, mixed>>
         * }>
         */
        $inventory = [];

        /**
         * @var array<string, list<array<string, mixed>>>
         */
        $usage = [];

        $cardsWithTokens = 0;
        $totalOccurrences = 0;

        foreach ($cards as $cardIndex => $card) {
            $cardId = $this->readRequiredString(
                $card,
                'id',
                sprintf('card at index %d', $cardIndex),
            );

            $cardName = $this->readRequiredString(
                $card,
                'name',
                sprintf('card "%s"', $cardId),
            );

            $rulesText = $this->readRulesText($card, $cardId);

            $matches = [];
            $matchCount = preg_match_all(
                self::TOKEN_PATTERN,
                $rulesText,
                $matches,
                PREG_OFFSET_CAPTURE,
            );

            if ($matchCount === false) {
                throw new RuntimeException(sprintf(
                    'Token extraction failed for card "%s".',
                    $cardId,
                ));
            }

            if ($matchCount === 0) {
                continue;
            }

            ++$cardsWithTokens;

            /**
             * @var list<array{0: string, 1: int}> $tokenMatches
             */
            $tokenMatches = $matches[0];

            foreach ($tokenMatches as $occurrenceIndex => [$token, $offset]) {
                ++$totalOccurrences;

                $length = strlen($token);
                $context = $this->extractContext(
                    text: $rulesText,
                    offset: $offset,
                    tokenLength: $length,
                    contextLength: $contextLength,
                );

                $usageEntry = [
                    'cardId' => $cardId,
                    'cardName' => $cardName,
                    'occurrenceIndex' => $occurrenceIndex,
                    'startOffset' => $offset,
                    'endOffset' => $offset + $length,
                    'context' => $context,
                ];

                $usage[$token] ??= [];
                $usage[$token][] = $usageEntry;

                $inventory[$token] ??= [
                    'count' => 0,
                    'cards' => [],
                    'examples' => [],
                ];

                ++$inventory[$token]['count'];
                $inventory[$token]['cards'][$cardId] = true;

                if (count($inventory[$token]['examples']) < 5) {
                    $inventory[$token]['examples'][] = $usageEntry;
                }
            }
        }

        ksort($inventory, SORT_STRING);
        ksort($usage, SORT_STRING);

        $inventoryEntries = [];
        $unknownEntries = [];
        $knownCount = 0;

        foreach ($inventory as $token => $data) {
            $known = $this->isKnownToken(
                token: $token,
                knownTokens: $knownTokens,
                knownPatterns: $knownPatterns,
            );
            if ($known) {
                ++$knownCount;
            }

            $family = $this->detectTokenFamily($token);

            $entry = [
                'token' => $token,
                'occurrences' => $data['count'],
                'cardCount' => count($data['cards']),
                'known' => $known,
                'detectedFamily' => $family['family'],
                'encodedValue' => $family['encodedValue'],
                'examples' => $data['examples'],
            ];

            $inventoryEntries[] = $entry;

            if (!$known) {
                $unknownEntries[] = [
                    'token' => $token,
                    'occurrences' => $data['count'],
                    'cardCount' => count($data['cards']),
                    'detectedFamily' => $family['family'],
                    'encodedValue' => $family['encodedValue'],
                    'examples' => $data['examples'],
                    'reason' => 'Token is used by normalized cards but is absent from the current SymbolDictionary.',
                ];
            }
        }

        $generatedAt = (new \DateTimeImmutable())
            ->format(DATE_ATOM);

        $summary = [
            'cardsScanned' => count($cards),
            'cardsWithTokens' => $cardsWithTokens,
            'totalOccurrences' => $totalOccurrences,
            'uniqueTokens' => count($inventoryEntries),
            'knownTokens' => $knownCount,
            'unknownTokens' => count($unknownEntries),
        ];

        return [
            'inventory' => [
                'schemaVersion' => '1.0',
                'gameId' => 'riftbound',
                'generatedAt' => $generatedAt,
                'tokenPattern' => self::TOKEN_PATTERN,
                'summary' => $summary,
                'tokens' => $inventoryEntries,
            ],
            'usage' => [
                'schemaVersion' => '1.0',
                'gameId' => 'riftbound',
                'generatedAt' => $generatedAt,
                'tokens' => $usage,
            ],
            'unknown' => [
                'schemaVersion' => '1.0',
                'gameId' => 'riftbound',
                'generatedAt' => $generatedAt,
                'count' => count($unknownEntries),
                'tokens' => $unknownEntries,
            ],
            'summary' => $summary,
        ];
    }

    /**
     * @param array<string, true> $knownTokens
     * @param list<array{id: string, expression: string}> $knownPatterns
     */
    private function isKnownToken(
        string $token,
        array $knownTokens,
        array $knownPatterns,
    ): bool {
        if (isset($knownTokens[$token])) {
            return true;
        }

        foreach ($knownPatterns as $pattern) {
            if (preg_match($pattern['expression'], $token) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Détection purement structurelle.
     *
     * Elle ne prétend pas déterminer la sémantique complète du token.
     *
     * @return array{
     *     family: string|null,
     *     encodedValue: int|string|null
     * }
     */
    private function detectTokenFamily(string $token): array
    {
        if (
            preg_match(
                '/^:rb_energy_([0-9]+):$/',
                $token,
                $matches,
            ) === 1
        ) {
            return [
                'family' => 'energy',
                'encodedValue' => (int) $matches[1],
            ];
        }

        if (
            preg_match(
                '/^:rb_rune_([a-z0-9_]+):$/',
                $token,
                $matches,
            ) === 1
        ) {
            return [
                'family' => 'rune',
                'encodedValue' => $matches[1],
            ];
        }

        if ($token === ':rb_might:') {
            return [
                'family' => 'might',
                'encodedValue' => null,
            ];
        }

        if ($token === ':rb_exhaust:') {
            return [
                'family' => 'exhaust',
                'encodedValue' => null,
            ];
        }

        return [
            'family' => null,
            'encodedValue' => null,
        ];
    }

    private function extractContext(
        string $text,
        int $offset,
        int $tokenLength,
        int $contextLength,
    ): string {
        $start = max(0, $offset - $contextLength);
        $end = min(
            strlen($text),
            $offset + $tokenLength + $contextLength,
        );

        return mb_substr($text, $start, $end - $start);
    }

    /**
     * @param array<string, mixed> $card
     */
    private function readRulesText(array $card, string $cardId): string
    {
        $rules = $card['rules'] ?? null;

        if (!is_array($rules)) {
            throw new RuntimeException(sprintf(
                'Card "%s" has no valid rules object.',
                $cardId,
            ));
        }

        $text = $rules['text'] ?? null;

        if (!is_string($text)) {
            throw new RuntimeException(sprintf(
                'Card "%s" has no valid rules.text string.',
                $cardId,
            ));
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readRequiredString(
        array $data,
        string $key,
        string $context,
    ): string {
        $value = $data[$key] ?? null;

        if (!is_string($value) || $value === '') {
            throw new RuntimeException(sprintf(
                'Missing or invalid "%s" in %s.',
                $key,
                $context,
            ));
        }

        return $value;
    }

    private function parseContextLength(mixed $value): int
    {
        if (
            !is_string($value)
            || filter_var($value, FILTER_VALIDATE_INT) === false
        ) {
            throw new RuntimeException(
                '--context-length must be an integer.',
            );
        }

        $contextLength = (int) $value;

        if ($contextLength < 0 || $contextLength > 500) {
            throw new RuntimeException(
                '--context-length must be between 0 and 500.',
            );
        }

        return $contextLength;
    }

    /**
     * @param array{
     *     inventory: array<string, mixed>,
     *     usage: array<string, mixed>,
     *     unknown: array<string, mixed>
     * } $result
     *
     * @throws JsonException
     */
    private function writeArtifacts(
        string $outputDirectory,
        array $result,
    ): void {
        $this->filesystem->mkdir($outputDirectory);

        $files = [
            'SymbolInventory.json' => $result['inventory'],
            'SymbolUsage.json' => $result['usage'],
            'UnknownSymbols.json' => $result['unknown'],
        ];

        foreach ($files as $filename => $payload) {
            $json = json_encode(
                $payload,
                JSON_THROW_ON_ERROR
                | JSON_PRETTY_PRINT
                | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE,
            );

            $this->filesystem->dumpFile(
                $outputDirectory.'/'.$filename,
                $json.PHP_EOL,
            );
        }
    }

    private function resolvePath(string $path): string
    {
        if ($path === '') {
            throw new RuntimeException('A path option cannot be empty.');
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        return rtrim($this->projectDir, '/').'/'.$path;
    }

    private function relativeToProject(string $path): string
    {
        $prefix = rtrim($this->projectDir, '/').'/';

        return str_starts_with($path, $prefix)
            ? mb_substr($path, strlen($prefix))
            : $path;
    }
}

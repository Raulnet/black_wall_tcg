<?php
declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Json\JsonDecoder;
use App\Core\Validation\JsonSchemaValidatorInterface;
use App\Plugin\Riftbound\Analyzer\CardAstGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:riftbound:cards:parse', description: 'Generate or validate Riftbound Card AST artifacts from normalized cards')]
final class RiftboundParseCardsCommand extends Command
{
    private string $root;

    public function __construct(
        private readonly CardAstGenerator $generator,
        private readonly JsonDecoder $json
    ) {
        parent::__construct();
        $this->root = \dirname(__DIR__, 3);
    }

    protected function configure(): void
    {
        $this
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'Parse only one card ID')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Limit the number of processed cards')
            ->addOption('offset', null, InputOption::VALUE_REQUIRED, 'Skip N cards before processing')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Regenerate existing artifacts')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Do not write files')
            ->addOption('stop-on-error', null, InputOption::VALUE_NONE, 'Stop after the first failed card');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $normalizedPath = $this->root . '/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
        $schemaPath = $this->root . '/Plugin/Riftbound/Resources/Schema/CardAst.schema.json';
        $outDir = $this->root . '/Plugin/Riftbound/Resources/Generated/CardAst';

        $materials = [
            'system' => file_get_contents($this->root . '/Plugin/Riftbound/Resources/Prompt/CardAnalyzer/system.md') ?: '',
            'parse' => file_get_contents($this->root . '/Plugin/Riftbound/Resources/Prompt/CardAnalyzer/parse.md') ?: '',
            'examples' => file_get_contents($this->root . '/Plugin/Riftbound/Resources/Prompt/CardAnalyzer/parse.examples.md') ?: '',
            'knowledge' => [
                'GameStructure' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/GameStructure.json',
                'Lexicon' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/Lexicon.json',
                'EventDictionary' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json',
                'KeywordDictionary' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json',
                'EffectDictionary' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json',
                'GrammarDefinition' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/GrammarDefinition.json',
                'SymbolDictionary' => $this->root . '/Plugin/Riftbound/Resources/Knowledge/SymbolDictionary.json',
            ],
        ];

        // Load inputs
        try {
            $cards = $this->json->decode((string) file_get_contents($normalizedPath));
            if (!is_array($cards)) { throw new \RuntimeException('Invalid cards file'); }
            // Support either a root array of cards or an object with a "cards" array
            $cardsList = $cards['cards'] ?? $cards;
            if (!is_array($cardsList)) { throw new \RuntimeException('Invalid cards list'); }
            $schema = $this->json->decode((string) file_get_contents($schemaPath));
            if (!is_array($schema)) { throw new \RuntimeException('Invalid schema file'); }
        } catch (\Throwable $e) {
            $output->writeln('<error>Fatal: cannot load inputs - ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        $onlyCard = $input->getOption('card');
        $limit = $input->getOption('limit') !== null ? (int)$input->getOption('limit') : null;
        $offset = $input->getOption('offset') !== null ? (int)$input->getOption('offset') : 0;
        $force = (bool)$input->getOption('force');
        $dryRun = (bool)$input->getOption('dry-run');
        $stopOnError = (bool)$input->getOption('stop-on-error');

        if (!is_dir($outDir) && !$dryRun) {
            if (!@mkdir($outDir, 0775, true) && !is_dir($outDir)) {
                $output->writeln('<error>WRITE_ERROR: cannot create output directory: ' . $outDir . '</error>');
                return Command::FAILURE;
            }
        }

        $selected = [];
        foreach ($cardsList as $card) {
            if (!is_array($card)) { continue; }
            // Ignore Token cards: when the first super type is 'token'
            $firstSuperTypeId = strtolower((string)($card['classification']['superTypes'][0]['id'] ?? ''));
            if ($firstSuperTypeId === 'token') { continue; }
            // Also ignore Rune cards: when the first card type is 'rune'
            $firstCardTypeId = strtolower((string)($card['classification']['cardTypes'][0]['id'] ?? ''));
            if ($firstCardTypeId === 'rune') { continue; }
            // Skip cards whose id starts with 'ven'
            $idLower = strtolower((string)($card['id'] ?? ''));
            if ($idLower !== '' && str_starts_with($idLower, 'ven')) { continue; }
            if ($onlyCard && (($card['id'] ?? '') !== $onlyCard)) { continue; }
            $selected[] = $card;
        }

        if ($offset > 0) { $selected = array_slice($selected, $offset); }
        if ($limit !== null) { $selected = array_slice($selected, 0, $limit); }

        $stats = [
            'selected' => count($selected),
            'generated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'warnings' => 0,
        ];

        foreach ($selected as $card) {
            $cardId = (string)($card['id'] ?? '');
            $cardName = (string)($card['name'] ?? '');
            $outPath = $outDir . '/' . $cardId . '.json';

            if (!$force && !$dryRun && is_file($outPath)) {
                $stats['skipped']++;
                $output->writeln(sprintf('SKIPPED | %s | %s | %s', $cardId, $cardName, $outPath));
                continue;
            }

            $result = $this->generator->generate($card, $materials, $schema);
            $status = $result['status'];

            if ($status === 'VALIDATED' && isset($result['ast']) && is_array($result['ast'])) {
                $payload = $this->json->encodeReadable($result['ast']);
                if ($dryRun) {
                    $stats['generated']++;
                    $output->writeln(sprintf('VALIDATED | %s | %s | %s', $cardId, $cardName, $outPath));
                } else {
                    $tmp = $outPath . '.tmp';
                    $ok = @file_put_contents($tmp, $payload) !== false;
                    if ($ok) {
                        $ok = @rename($tmp, $outPath);
                    }
                    if ($ok) {
                        $stats['generated']++;
                        $output->writeln(sprintf('GENERATED | %s | %s | %s', $cardId, $cardName, $outPath));
                    } else {
                        @unlink($tmp);
                        $stats['failed']++;
                        $output->writeln(sprintf('<error>WRITE_ERROR | %s | %s | %s</error>', $cardId, $cardName, $outPath));
                        if ($stopOnError) { break; }
                    }
                }
            } else {
                $stats['failed']++;
                $msg = $result['errors'][0]['message'] ?? 'Unknown error';
                $output->writeln(sprintf('<error>%s | %s | %s | %s | %s</error>', $status, $cardId, $cardName, $msg, $outPath));
                if ($stopOnError) { break; }
            }
        }

        $output->writeln(sprintf('Summary: selected=%d, generated=%d, skipped=%d, failed=%d, warnings=%d',
            $stats['selected'], $stats['generated'], $stats['skipped'], $stats['failed'], $stats['warnings']));

        return $stats['failed'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}

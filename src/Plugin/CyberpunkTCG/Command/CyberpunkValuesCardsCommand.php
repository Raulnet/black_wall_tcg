<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Values\CardConversions;
use App\Plugin\CyberpunkTCG\Values\CardConversionsPage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:values:cards` — **the derived part of the values** (cyberpunk E16/2.2): which cards modulate
 * each default of `Resources/Values/values.json`, and what each card consumes and brings ({@see CardConversions}).
 *
 * ```bash
 * php bin/console cyberpunk:values:cards                 # rewrites the artifact and its page
 * php bin/console cyberpunk:values:cards --check         # the guard: writes nothing, fails when one differs
 * php bin/console cyberpunk:values:cards --card=bootleg-black-sapphire-show   # prints one card, writes nothing
 * ```
 *
 * It reads three tracked files and nothing else: no database, no network. The export of the CardAst has its own guard
 * (`make cyberpunk-cards-native-check`): after a change of the corpus or of the compiler, rewrite the export first.
 */
#[AsCommand(
    name: 'cyberpunk:values:cards',
    description: 'Writes (or checks) the Cyberpunk cards that modulate each rule default, and the conversions of each card',
)]
final class CyberpunkValuesCardsCommand extends Command
{
    public const string MARKS = 'src/Plugin/CyberpunkTCG/Resources/Values/marks.json';
    public const string VALUES = 'src/Plugin/CyberpunkTCG/Resources/Values/values.json';
    public const string SCHEMAS = 'src/Plugin/CyberpunkTCG/Resources/Schema/';

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when a tracked file differs')
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'Print the entry of this card (its slug) and write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $marks = $this->json(self::MARKS);
        $declared = $this->json(self::VALUES);
        $errors = CyberpunkJsonSchema::validate($marks, $this->json(self::SCHEMAS.'ValueMarks.schema.json'));
        if ([] !== $errors) {
            return $this->refused($io, self::MARKS, $errors);
        }
        $artifact = (new CardConversions($marks, $declared))->derive($this->json(NativeCards::EXPORT));
        $errors = CyberpunkJsonSchema::validate($artifact, $this->json(self::SCHEMAS.'CardConversions.schema.json'));
        if ([] !== $errors) {
            return $this->refused($io, CardConversions::TRACKED, $errors);
        }
        $card = $input->getOption('card');
        if (\is_string($card)) {
            return $this->show($io, $artifact, $card);
        }
        $files = [
            CardConversions::TRACKED => CardConversions::encode($artifact),
            CardConversionsPage::TRACKED => CardConversionsPage::of($artifact, $declared),
        ];

        return true === $input->getOption('check') ? $this->check($io, $files) : $this->write($io, $files, $artifact['counts']);
    }

    /** @param array<string, string> $files */
    private function check(SymfonyStyle $io, array $files): int
    {
        $stale = array_filter(
            array_keys($files),
            fn (string $path): bool => !is_file($this->projectDir.'/'.$path)
                || file_get_contents($this->projectDir.'/'.$path) !== $files[$path],
        );
        if ([] !== $stale) {
            $io->error("La dérivation ne donne plus le fichier suivi :\n".implode("\n", $stale)
                ."\nRégénérer par `make cyberpunk-values-cards`, relire le diff et le commiter avec ce qui l'a produit.");

            return Command::FAILURE;
        }
        $io->success('Les cartes rattachées aux défauts et leurs conversions sont celles de la dérivation.');

        return Command::SUCCESS;
    }

    /**
     * @param array<string, string> $files
     * @param array<string, int>    $counts
     */
    private function write(SymfonyStyle $io, array $files, array $counts): int
    {
        foreach ($files as $path => $content) {
            $file = $this->projectDir.'/'.$path;
            is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
            file_put_contents($file, $content);
            $io->writeln('Écrit : '.$path);
        }
        $io->table(array_keys($counts), [array_values($counts)]);

        return Command::SUCCESS;
    }

    /** @param array<string, mixed> $artifact */
    private function show(SymfonyStyle $io, array $artifact, string $slug): int
    {
        $entry = array_column($artifact['cards'], null, 'card')[$slug] ?? null;
        if (null === $entry) {
            $io->error(\sprintf('Aucune carte ne porte le slug « %s ».', $slug));

            return Command::FAILURE;
        }
        $io->writeln(json_encode(
            $entry,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR,
        ));

        return Command::SUCCESS;
    }

    /** @param list<string> $errors */
    private function refused(SymfonyStyle $io, string $path, array $errors): int
    {
        $io->error("Le schéma refuse {$path} :\n".implode("\n", \array_slice($errors, 0, 10)));

        return Command::FAILURE;
    }

    /** @return array<string, mixed> */
    private function json(string $path): array
    {
        return (array) json_decode((string) file_get_contents($this->projectDir.'/'.$path), true, 512, \JSON_THROW_ON_ERROR);
    }
}

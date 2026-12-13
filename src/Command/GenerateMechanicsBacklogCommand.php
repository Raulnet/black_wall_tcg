<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Mechanics\MechanicsBacklogService;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console app:mechanics:backlog --game=riftbound` — **ce que le moteur d'un jeu ne sait
 * pas encore faire, ordonné par ce que chaque chantier débloquerait**.
 *
 * <a id="la-question"></a>
 * ## La question, et pourquoi rien n'y répondait
 *
 * Trois listes fermées disent déjà ce qu'un moteur refuse — le vocabulaire des effets et ses
 * handlers, les motifs de refus du compilateur, les événements que le corpus écoute et que rien
 * ne crie. Toutes trois comptent le **premier** refus de chaque carte, donc une carte à trois
 * obstacles n'apparaît que sous le premier : écrire une mécanique fait entrer moins de cartes que
 * son compte, et le reste tombe sur la colonne suivante. « Si j'écris X, combien de cartes
 * deviennent jouables, et lesquelles ? » ne se répondait que par une sonde jetable — un
 * compilateur patché à la main, une couverture relue, la sonde retirée. C'est exact et ça ne se
 * rejoue pas.
 *
 * ```bash
 * php bin/console app:mechanics:backlog --game=riftbound
 * php bin/console app:mechanics:backlog --game=riftbound --format=json
 * php bin/console app:mechanics:backlog --game=riftbound --format=markdown --output=/tmp/backlog.md
 * ```
 *
 * <a id="un-plafond"></a>
 * ## `soleObstacle` est un PLAFOND, et le rapport le dit sur chaque passage
 *
 * Un compilateur s'arrête au premier refus **de chaque capacité**, donc « cette mécanique est le
 * seul obstacle de cette carte » veut dire « toutes ses capacités refusées le sont sur elle » et
 * une capacité peut cacher un second refus derrière le premier. La colonne **ordonne des
 * chantiers, elle ne promet aucun compte** — la stance de `{jeu}:mulligan:oracle`, qui avertit à
 * chaque run que son plafond n'est pas une stratégie. La colonne `première` reste, elle, la seule
 * comparable à une mesure de couverture.
 *
 * <a id="aucun-jeu-nomme"></a>
 * ## Aucun jeu n'est nommé ici
 *
 * Comme `app:deck:baseline` et `app:deck:position`, cette commande résout un slug et demande à
 * `MechanicsBacklogService` le plugin qui sait répondre. Un jeu **sans** implémentation
 * (`magic` — « règlement seul ») obtient un message et un **code de sortie non nul**, jamais un
 * rapport vide ; `cyberpunk_tcg` en a une, et son backlog vide sort 0 : « ce jeu ne dérive rien » et « ce jeu n'a rien à dériver »
 * disent le contraire l'un de l'autre, et un fichier de zéro ligne les confondrait.
 *
 * <a id="ou-vivent-les-sorties"></a>
 * ## Deux fichiers dans `var/`, régénérés — jamais suivis
 *
 * ⚖️ n°3 de la task-77 (option A) : c'est une **mesure**, donc elle vit où vivent les mesures
 * régénérées (`var/cardast-gaps.md`, `var/effects-coverage-run.json`). Suivre le rapport dans git
 * ferait bouger un fichier à chaque task de moteur sans qu'aucun test ne le lise ; les mesures qui
 * comptent se recopient dans le dossier de la task qui les a produites.
 *
 * - `var/mechanics-backlog-{slug}.md` — le rapport, **une section par source**, chaque section
 *   ordonnée par plafond décroissant puis premier refus, avec les cartes de chaque ligne ;
 * - `var/mechanics-backlog-{slug}-run.json` — le journal : des **comptes**, jamais la liste des
 *   cartes. C'est le contrat de `var/effects-coverage-run.json` mot pour mot — mille identifiants
 *   dans un fichier que personne ne lit ligne à ligne ne sont pas une mesure mais un dump.
 *
 * `--output=` reste au choix de l'appelant et redirige ce que `--format` rend ; les deux fichiers
 * ci-dessus sont écrits à chaque passage, comme le journal de la couverture.
 */
#[AsCommand(
    name: 'app:mechanics:backlog',
    description: 'What a game engine cannot do yet, ordered by what each piece of work would unblock',
)]
final class GenerateMechanicsBacklogCommand extends Command
{
    /**
     * L'avertissement de `#un-plafond`, écrit en tête du rapport ET du terminal.
     *
     * Une constante et non deux phrases : un plafond annoncé dans un rendu et tu dans l'autre
     * serait exactement l'erreur de lecture que cette commande existe pour empêcher.
     */
    private const CEILING_WARNING = '`soleObstacle` est un PLAFOND : une capacité peut cacher un '
        . 'second refus derrière le premier. Ce rapport ordonne des chantiers, il ne promet aucun '
        . 'compte. Seule la colonne « première » est comparable à une mesure de couverture.';

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly MechanicsBacklogService $backlog,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('game', 'g', InputOption::VALUE_REQUIRED, 'Game slug whose engine is measured')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the rendered report to a file')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $slug = $input->getOption('game');
        if (!is_string($slug) || $slug === '') {
            $io->error('--game est obligatoire : un backlog porte sur le moteur d’un jeu.');

            return Command::FAILURE;
        }

        $game = $this->gameRepository->findOneBy(['slug' => $slug]);
        if ($game === null) {
            $io->error(sprintf('Aucun jeu de slug « %s ».', $slug));

            return Command::FAILURE;
        }

        $rows = $this->backlog->backlog($game);
        if ($rows === null) {
            // `#aucun-jeu-nomme` : jamais un rapport vide, qui se lirait « ce moteur ne refuse
            // plus rien » sur un jeu qui n'a même pas de moteur.
            $io->error(sprintf('Ce jeu n’a pas de backlog de mécaniques : « %s » n’en dérive pas.', $slug));

            return Command::FAILURE;
        }

        if ($rows === []) {
            $io->warning('Aucune ligne. Le corpus ou les artefacts sont-ils générés ?');
        }

        $report = $this->render($io, $input->getOption('format'), $rows);
        $this->write($io, $input->getOption('output'), $report);
        $this->publish($slug, $rows);

        return Command::SUCCESS;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function render(SymfonyStyle $io, mixed $format, array $rows): string
    {
        if ($format === 'json') {
            return (string) json_encode($rows, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE);
        }

        if ($format === 'markdown') {
            return $this->markdown($rows);
        }

        $io->title('Backlog des mécaniques');
        $io->warning(self::CEILING_WARNING);
        $io->table(
            ['mécanique', 'famille', 'détail', 'règle', 'première', 'seul obstacle', 'partagé'],
            array_map(static fn (array $row): array => [
                $row['mechanic'],
                $row['family'],
                $row['detail'],
                $row['rule'] ?? '—',
                $row['cards']['first'],
                $row['cards']['soleObstacle'],
                $row['cards']['shared'],
            ], $rows),
        );

        return $io->getFormatter()->format('') ?? '';
    }

    /**
     * Le rapport écrit — **une section par source**, parce que les trois lectures se recouvrent
     * volontairement et qu'un lecteur qui sommerait les trois compterait des cartes deux fois.
     *
     * Les cartes ne sont listées que sur les lignes dont le plafond n'est pas nul : c'est la
     * liste qu'un chantier ferait entrer, donc la seule qui serve à décider. Une ligne à plafond
     * zéro garde ses trois comptes et n'a pas de liste — ce serait un dump sans question.
     *
     * @param list<array<string, mixed>> $rows
     */
    private function markdown(array $rows): string
    {
        $lines = [
            '# Backlog des mécaniques',
            '',
            '> ' . self::CEILING_WARNING,
            '',
        ];

        $named = array_merge(...array_values($this->sections()));

        foreach ($this->sections() as $title => $families) {
            // La section fourre-tout (`[]`) prend ce qu'aucune autre ne nomme, jamais tout : sans
            // ça une famille figurerait deux fois et les trois sections cesseraient d'être des
            // lectures distinctes du même corpus.
            $section = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $families === []
                    ? !in_array($row['family'], $named, true)
                    : in_array($row['family'], $families, true),
            ));

            $lines[] = '## ' . $title;
            $lines[] = '';
            $lines[] = '| mécanique | détail | règle | première | seul obstacle | partagé |';
            $lines[] = '|---|---|---|---|---|---|';

            foreach ($section as $row) {
                $lines[] = sprintf(
                    '| `%s` | %s | %s | %d | %d | %d |',
                    $row['mechanic'],
                    $row['detail'],
                    $row['rule'] ?? '—',
                    $row['cards']['first'],
                    $row['cards']['soleObstacle'],
                    $row['cards']['shared'],
                );
            }

            $lines[] = '';

            foreach ($section as $row) {
                if ($row['cards']['soleObstacle'] === 0) {
                    continue;
                }

                $lines[] = sprintf('### `%s` — %d cartes au plafond', $row['mechanic'], $row['cards']['soleObstacle']);
                $lines[] = '';
                foreach ($row['soleObstacleCards'] as $card) {
                    $lines[] = sprintf('- `%s` — %s', $card['id'], $card['name']);
                }
                $lines[] = '';
            }
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Les trois sections du rapport. La première prend **tout le reste** (`[]`), parce que les
     * familles de refus sont un vocabulaire ouvert à l'ajout : une famille nouvelle doit y tomber
     * d'elle-même plutôt que de disparaître d'un rapport que personne ne relirait.
     *
     * @return array<string, list<string>>
     */
    private function sections(): array
    {
        return [
            'Les événements sans émetteur' => ['unemitted_event_producer'],
            'Les effets sans handler' => ['effect_without_handler'],
            'Les refus du compilateur, famille par détail' => [],
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function publish(string $slug, array $rows): void
    {
        file_put_contents(
            sprintf('%s/var/mechanics-backlog-%s.md', $this->projectDir, $slug),
            $this->markdown($rows),
        );

        file_put_contents(
            sprintf('%s/var/mechanics-backlog-%s-run.json', $this->projectDir, $slug),
            (string) json_encode([
                'measuredAt' => date(\DATE_ATOM),
                'game' => $slug,
                'ceiling' => self::CEILING_WARNING,
                'mechanics' => array_map(static fn (array $row): array => [
                    'mechanic' => $row['mechanic'],
                    'family' => $row['family'],
                    'detail' => $row['detail'],
                    'rule' => $row['rule'],
                    'cards' => $row['cards'],
                ], $rows),
            ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE),
        );
    }

    private function write(SymfonyStyle $io, mixed $path, string $report): void
    {
        if (!is_string($path)) {
            if ($report !== '') {
                $io->writeln($report);
            }

            return;
        }

        file_put_contents($path, $report);
        $io->success(sprintf('Rapport écrit dans %s', $path));
    }
}

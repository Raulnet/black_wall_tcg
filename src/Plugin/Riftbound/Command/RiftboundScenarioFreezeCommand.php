<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Scenario\ScenarioFreezer;
use App\Plugin\Riftbound\Scenario\ScenarioGuard;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Repository\GameSessionRepository;
use App\Repository\GameSnapshotRepository;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:scenario:freeze` — **d'un snapshot d'une session à une position `from_state` suivie**
 * (task E3/4.2, ⚖️ E3-9, ADR 0172) : `Resources/Scenarios/{slug}.json`, `Scenario.schema.json` 2, un gabarit
 * `draft: true` que `ScenarioFreezer` construit (`#le-gabarit`).
 *
 * ```bash
 * php bin/console riftbound:scenario:freeze --session=12 --rank=545 --seat=1 --name=chain-budget-seed-24-rank-545
 * php bin/console riftbound:scenario:freeze --session=12 --rank=545 --seat=1 --name=… --band=relevant --reader=Raulnet
 * php bin/console riftbound:scenario:freeze --session=12 --rank=545 --seat=1 --name=… --dry-run   # n'écrit rien
 * php bin/console riftbound:scenario:freeze … --force                                              # écrase
 * php bin/console riftbound:scenario:freeze … --frozen-at=2026-11-12T10:00:00+01:00                 # l'instant dit
 * ```
 *
 * <a id="validee-avant-d-etre-laissee"></a>
 * **Le fichier est validé avant d'être laissé** : écrit d'abord dans un répertoire temporaire, relu par
 * `ScenarioReader` — la validation réelle du schéma, le validateur JSON du Core n'en faisant aucune —, puis seulement
 * copié à sa place. Un état sous une autre `schemaVersion` que celle du moteur est ainsi refusé
 * (`state_schema_version`) sans qu'aucun fichier ne reste ; `--dry-run` fait la même validation et ne copie rien.
 *
 * <a id="jamais-ecrase"></a>
 * **Une position suivie n'est jamais écrasée sans `--force`** : elle porte peut-être une bande lue par un humain.
 *
 * <a id="lheure"></a>
 * **L'heure est lue ICI, et c'est permis** : `frozen_at` est l'instant du gel, une provenance. Le serveur ne lit
 * jamais l'heure sur le chemin d'une partie (task 3.3, le temps atteint est déclaré) ; cette commande n'est pas sur ce
 * chemin — elle lit un snapshot écrit et n'en écrit aucun. `--frozen-at` la rend déterministe (les tests).
 *
 * <a id="le-rang"></a>
 * **Le rang est `game_snapshots.sequence`**, celui que `GET /api/sessions/{id}/state` sert et que `?sequence=N`
 * relit ; une décision de `session_decisions` se classe sur le rang DEPUIS lequel elle a été prise, donc geler ce
 * rang gèle la position de la décision.
 */
#[AsCommand(
    name: 'riftbound:scenario:freeze',
    description: 'Freezes one snapshot of a session into a tracked from_state scenario (draft) under Resources/Scenarios',
)]
final class RiftboundScenarioFreezeCommand extends Command
{
    public const DIRECTORY = '/src/Plugin/Riftbound/Resources/Scenarios';

    public function __construct(
        private readonly GameSessionRepository $sessions,
        private readonly GameSnapshotRepository $snapshots,
        private readonly ScenarioFreezer $freezer,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('session', null, InputOption::VALUE_REQUIRED, 'The GameSession id')
            ->addOption('rank', null, InputOption::VALUE_REQUIRED, 'The snapshot rank (game_snapshots.sequence)')
            ->addOption('seat', null, InputOption::VALUE_REQUIRED, 'The seat whose position is frozen, 0 or 1')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'The scenario slug, its file name')
            ->addOption('band', null, InputOption::VALUE_REQUIRED, 'A reference band (PertinenceBand), with --reader')
            ->addOption('reader', null, InputOption::VALUE_REQUIRED, 'Who classed the position, with --band')
            ->addOption('frozen-at', null, InputOption::VALUE_REQUIRED, 'The instant of the freeze, ISO 8601')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite an existing scenario file')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Validate and print the path, write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $request = $this->request($input);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::INVALID;
        }
        $target = $this->projectDir . self::DIRECTORY . '/' . $request['slug'] . '.json';
        if (is_file($target) && !$input->getOption('force')) {
            $io->error(sprintf('%s exists: a tracked position is never overwritten without --force.', $target));

            return Command::FAILURE;
        }
        $session = $this->sessions->find($request['session']);
        $snapshot = $session instanceof GameSession
            ? $this->snapshots->findOneBySequence($session, $request['rank'])
            : null;
        if ($session === null || $snapshot === null) {
            $io->error(sprintf('No snapshot %d in session %d.', $request['rank'], $request['session']));

            return Command::FAILURE;
        }
        $payload = $this->freezer->freeze(
            $session,
            $snapshot,
            $request['seat'],
            $request['slug'],
            $request['frozenAt'],
            $request['band'],
            $request['reader'],
        );

        return $this->validateAndWrite($io, $payload, $target, (bool) $input->getOption('dry-run'));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function validateAndWrite(SymfonyStyle $io, array $payload, string $target, bool $dryRun): int
    {
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR) . "\n";
        $scratch = sys_get_temp_dir() . '/scenario-freeze-' . bin2hex(random_bytes(6));
        mkdir($scratch);
        $draft = $scratch . '/' . basename($target);
        file_put_contents($draft, $json);
        try {
            $scenario = (new ScenarioReader())->read($draft);
            if (!$dryRun) {
                copy($draft, $target);
            }
        } catch (InvalidScenario $refusal) {
            $io->error(sprintf('The frozen file does not validate, nothing written: %s', $refusal->getMessage()));

            return Command::FAILURE;
        } finally {
            unlink($draft);
            rmdir($scratch);
        }
        $io->success(sprintf(
            '%s %s — rang %d, siège %d, points %s, draft.',
            $dryRun ? 'Would write' : 'Wrote',
            $target,
            $scenario->position->frozenFrom()->rank,
            $scenario->position->seat(),
            implode('-', ScenarioFreezer::points($scenario->position->state())),
        ));

        return Command::SUCCESS;
    }

    /**
     * @return array{session: int, rank: int, seat: int, slug: string, frozenAt: DateTimeImmutable,
     *               band: ?PertinenceBand, reader: ?string}
     */
    private function request(InputInterface $input): array
    {
        $band = self::text($input, 'band');
        $reader = self::text($input, 'reader');
        if (($band === null) !== ($reader === null)) {
            throw new \InvalidArgumentException('--band and --reader go together: a reading names its reader.');
        }
        $seat = self::integer($input, 'seat', 0);
        if ($seat > 1) {
            throw new \InvalidArgumentException('--seat is 0 or 1 in a Duel.');
        }
        $slug = self::text($input, 'name') ?? throw new \InvalidArgumentException('--name is required.');
        $frozenAt = self::text($input, 'frozen-at');

        return [
            'session' => self::integer($input, 'session', 1),
            'rank' => self::integer($input, 'rank', 0),
            'seat' => $seat,
            'slug' => self::slug($slug),
            'frozenAt' => $frozenAt === null ? new DateTimeImmutable() : self::instant($frozenAt),
            'band' => $band === null ? null : (PertinenceBand::tryFrom($band) ?? throw new \InvalidArgumentException(
                sprintf('--band "%s" is not a PertinenceBand.', $band),
            )),
            'reader' => $reader,
        ];
    }

    private static function slug(string $slug): string
    {
        try {
            return ScenarioGuard::matches($slug, ScenarioGuard::NAME_PATTERN, 'slug');
        } catch (InvalidScenario $e) {
            throw new \InvalidArgumentException('--name: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function instant(string $value): DateTimeImmutable
    {
        try {
            return ScenarioGuard::isoDateTime($value, 'frozen-at');
        } catch (InvalidScenario $e) {
            throw new \InvalidArgumentException('--frozen-at: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function text(InputInterface $input, string $option): ?string
    {
        $value = $input->getOption($option);

        return \is_string($value) && trim($value) !== '' ? $value : null;
    }

    private static function integer(InputInterface $input, string $option, int $minimum): int
    {
        $value = self::text($input, $option);
        if ($value === null || preg_match('/^\d+$/', $value) !== 1 || (int) $value < $minimum) {
            throw new \InvalidArgumentException(sprintf('--%s is an integer, %d at least.', $option, $minimum));
        }

        return (int) $value;
    }
}

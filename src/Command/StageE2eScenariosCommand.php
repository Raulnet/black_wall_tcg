<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Session\Stage\ScenarioStager;
use App\Core\Session\Stage\StagedScenario;
use App\Core\Session\Stage\StageManifest;
use App\Core\Session\Stage\StagingRefusedException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console app:e2e:stage` — joue **une fois** les parties que les parcours Playwright
 * reprendront, et écrit le manifeste qui les nomme.
 *
 * ```bash
 * php bin/console app:e2e:stage                              # tous les scénarios
 * php bin/console app:e2e:stage --scenario=main-phase-runes  # un seul, pour itérer
 * make e2e-stage                                             # la même chose, base de l'e2e
 * ```
 *
 * <a id="pourquoi"></a>
 * ## Le fait qui la décide
 *
 * Les tranches restantes de la task-19 demandent toutes un **milieu de partie** — des unités à des
 * battlefields, un Showdown ouvrable, une Chain qui porte un item. Aujourd'hui un parcours qui veut
 * cet état doit le **jouer** : 28 à 36 s pour atteindre une Main Phase avec des runes, ~8 min pour
 * une partie entière. Or le moteur possède déjà tout ce qu'il faut pour ne payer ce chemin
 * qu'**une** fois : chaque pas écrit son snapshot, un snapshot est complet par contrat,
 * `?sequence=N` lit n'importe quel état antérieur et `POST /rollback` reprend depuis n'importe
 * lequel — en **ajoutant** un état copié, avec un hasard qui reprend à l'identique
 * (`GameSessionRollback` `#determinisme`).
 *
 * <a id="pas-un-etat-fabrique"></a>
 * ## Elle ne fabrique aucun état
 *
 * Elle monte par `GameSessionService` et déroule par `GameSessionPlayService`, les mêmes services
 * que les contrôleurs : voir `ScenarioStager` `#appelant-de-plus`, qui porte l'argument en entier.
 * Ce qui change est **quand** la partie se joue, jamais **comment**.
 *
 * <a id="idempotence"></a>
 * ## Elle saute, elle refuse, elle ne rejoue jamais par-dessus
 *
 * Trois issues par scénario, et chacune répond à une question différente :
 *
 * | En base | Au manifeste | Issue |
 * |---|---|---|
 * | rien | rien, ou une entrée périmée d'avant `db-e2e` | **produit** |
 * | la partie | la même empreinte | **saute** — c'est l'idempotence, contrat de `decks:import` |
 * | la partie | une autre empreinte, ou rien | **refuse**, et le message dit `make db-e2e` |
 *
 * La dernière ligne est la seule qui demande une explication : une partie déjà jouée ne se rejoue
 * pas par-dessus, donc changer un scénario n'écrase pas la partie qu'il avait produite — il faut
 * reconstruire la base, ce qui est un geste explicite. Et une partie étiquetée que le manifeste ne
 * connaît pas est traitée comme la même chose : produire à côté d'elle laisserait **deux** parties
 * portant la même étiquette, dont le manifeste ne nommerait qu'une.
 *
 * **Aucun `DELETE` nulle part** : ni ici, ni dans le stager. La task-08 (« ne rien élaguer ») vaut
 * pour les plateaux pré-montés comme pour le reste, et un plateau qui a servi cent passages garde
 * ses cent reprises en base — c'est de l'historique dans une base dédiée.
 *
 * <a id="generique"></a>
 * ## Elle ne nomme aucun jeu
 *
 * Comme `app:deck:baseline` : les decks se résolvent par la table, le jeu s'en déduit, les actions
 * d'un déroulé sont des identifiants opaques que le plugin valide. Un second jeu aurait ses
 * plateaux pré-montés sans qu'une ligne d'ici ne bouge.
 */
#[AsCommand(
    name: 'app:e2e:stage',
    description: 'Plays the end-to-end scenarios once and writes the named-state manifest',
)]
final class StageE2eScenariosCommand extends Command
{
    /** Les scénarios vivent à côté de leurs lecteurs, et ils sont suivis dans git. */
    private const SCENARIOS = 'tests/js/e2e/scenarios';

    /** Le manifeste vit dans `var/`, comme les autres journaux de production. */
    private const MANIFEST = 'var/e2e-stage.json';

    public function __construct(
        private readonly ScenarioStager $stager,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    /**
     * `--scenarios` et `--manifest` existent pour la raison qui met un `--output` ailleurs : sans
     * eux, rien de cette commande ne serait éprouvable sans écrire dans les fichiers du dépôt. Les
     * défauts sont les chemins réels, donc l'usage normal n'a aucune option à taper.
     */
    protected function configure(): void
    {
        $this
            ->addOption('scenario', null, InputOption::VALUE_REQUIRED, 'Stage only this scenario slug')
            ->addOption('scenarios', null, InputOption::VALUE_REQUIRED, 'Directory holding the scenario files')
            ->addOption('manifest', null, InputOption::VALUE_REQUIRED, 'Where the named-state manifest is written')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $directory = $this->pathOption($input, 'scenarios', self::SCENARIOS);
        $files = glob(rtrim($directory, '/') . '/*.json') ?: [];
        $only = $input->getOption('scenario');
        if (\is_string($only) && $only !== '') {
            $files = array_values(array_filter($files, static fn (string $f): bool => basename($f, '.json') === $only));
            if ($files === []) {
                $io->error(sprintf('Aucun scénario « %s » dans %s.', $only, $directory));

                return Command::FAILURE;
            }
        }

        if ($files === []) {
            $io->note(sprintf('Aucun scénario dans %s — rien à monter.', $directory));

            return Command::SUCCESS;
        }

        $manifest = StageManifest::at($this->pathOption($input, 'manifest', self::MANIFEST));

        try {
            $rows = $this->stageAll($io, $files, $manifest);
        } catch (StagingRefusedException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->table(['Scénario', 'Issue', 'Session', 'Pas', 'États'], $rows);
        $io->success(sprintf('Manifeste écrit dans %s', $manifest->save()));

        return Command::SUCCESS;
    }

    /**
     * Chaque scénario, dans l'ordre du disque, et le tableau qui rend compte.
     *
     * Le premier refus arrête tout : un manifeste écrit à moitié désignerait des états qu'un
     * parcours croirait produits.
     *
     * @param list<string> $files
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: string}>
     *
     * @throws StagingRefusedException
     */
    private function stageAll(SymfonyStyle $io, array $files, StageManifest $manifest): array
    {
        $rows = [];
        $seen = [];

        foreach ($files as $file) {
            $scenario = StagedScenario::fromFile($file);
            $this->assertNamesAreUnique($scenario, $seen);

            $skipped = $this->skipReason($scenario, $manifest);
            if ($skipped !== null) {
                $rows[] = [$scenario->slug, 'sauté', (string) $skipped, '—', '—'];
                continue;
            }

            $io->text(sprintf('Montage de « %s » (graine %d)…', $scenario->slug, $scenario->seed));
            $run = $this->stager->stage($scenario);
            $manifest->record($scenario, $run->sessionId, $run->states);

            $rows[] = [
                $scenario->slug,
                'monté',
                (string) $run->sessionId,
                (string) $run->steps,
                implode(', ', array_column($run->states, 'name')),
            ];
        }

        return $rows;
    }

    /**
     * La session déjà montée quand il faut sauter, `null` quand il faut produire — et le refus
     * entre les deux (voir « [idempotence](#idempotence) »).
     *
     * @throws StagingRefusedException
     */
    private function skipReason(StagedScenario $scenario, StageManifest $manifest): ?int
    {
        $existing = $this->stager->existing($scenario);
        if ($existing === null) {
            // Le manifeste peut porter une entrée d'avant un `make db-e2e` : la base a été
            // reconstruite, la partie n'existe plus, et l'entrée sera remplacée en produisant.
            return null;
        }

        $recorded = $manifest->fingerprintOf($scenario->slug);
        if ($recorded === $scenario->fingerprint) {
            return (int) $existing->getId();
        }

        throw new StagingRefusedException(sprintf(
            'Scénario « %s » : la partie %d porte déjà cette étiquette%s. Une partie jouée ne se '
            . 'rejoue pas par-dessus — `make db-e2e` pour repartir d’une base neuve.',
            $scenario->slug,
            (int) $existing->getId(),
            $recorded === null ? ', et le manifeste ne la connaît pas' : ' sous une autre empreinte',
        ));
    }

    /**
     * Deux scénarios ne peuvent pas nommer le même état.
     *
     * Ils s'écraseraient l'un l'autre dans le manifeste, et le parcours qui lit ce nom reprendrait
     * une partie qui n'est pas la sienne — silencieusement, ce qui est le pire des deux.
     *
     * @param array<string, string> $seen
     *
     * @throws StagingRefusedException
     */
    private function assertNamesAreUnique(StagedScenario $scenario, array &$seen): void
    {
        foreach ($scenario->stateNames() as $name) {
            if (isset($seen[$name])) {
                throw new StagingRefusedException(sprintf(
                    'L’état « %s » est nommé par « %s » et par « %s ».',
                    $name,
                    $seen[$name],
                    $scenario->slug,
                ));
            }

            $seen[$name] = $scenario->slug;
        }
    }

    private function pathOption(InputInterface $input, string $name, string $default): string
    {
        $value = $input->getOption($name);

        return \is_string($value) && $value !== '' ? $value : rtrim($this->projectDir, '/') . '/' . $default;
    }
}

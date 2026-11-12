<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:game:measure` — **la remesure CPU contre CPU**, reproductible
 * (`.agent/mesures.md#duree-cpu-16`).
 *
 * <a id="pourquoi-une-commande"></a>
 * ## Pourquoi c'est une COMMANDE, et pas un script à la racine
 *
 * La mesure des tasks 07, 16 et 19 a été prise par un script qui vivait hors du dépôt
 * (`.local/measure/`, gitignoré) — donc réécrit à chaque fois, et chaque tranche qui devait
 * « reproduire à l'identique » commençait par reconstruire son outil. C'est exactement le motif que
 * ce dépôt reproche partout ailleurs : « un fichier hors dépôt ne survit à rien »
 * (`.agent/roadmap.md`). La task-23 en a besoin à **chacune** de ses cinq tranches, et une mesure
 * dont l'outil change entre deux points n'en est pas une.
 *
 * La tranche 0 l'a donc suivi, sous `scripts/measure-cpu-vs-cpu.php`, en laissant la forme à
 * confirmer. **Elle l'est (Fable, tranche 1) : ce sera une commande**, pour trois raisons dont
 * seule la première était prévisible.
 *
 * 1. **`make stan` et `make cs` la couvrent.** Leurs `paths` sont `src` et `tests` : un script à la
 *    racine est du PHP que rien ne relit, et l'instrument d'une mesure est précisément ce qu'on ne
 *    veut pas voir dériver en silence ;
 * 2. **le piège du cache compilé disparaît en mode debug.** Un script qui boote le kernel à la main
 *    en `debug: false` lit le conteneur **compilé** de `var/cache/{env}` : ajouter une dépendance à
 *    un service du moteur le rend périmé, et le script meurt en `ArgumentCountError` là où PHPUnit,
 *    qui reconstruit son cache, passe (task-19, 5.1.1 — le défaut est daté). `bin/console` boote en
 *    debug par défaut et reconstruit donc tout seul. **Le piège revient tel quel sous `APP_DEBUG=0`,
 *    que `#memoire` impose** : il faut alors un `cache:clear` avec *les mêmes* `APP_ENV`/`APP_DEBUG`,
 *    sans quoi la commande n'est même pas « définie » ;
 * 3. **`riftbound:mulligan:measure` est le précédent**, et deux mesures du même chantier n'ont
 *    aucune raison de s'invoquer de deux façons.
 *
 * <a id="memoire"></a>
 * ## `APP_DEBUG=0` est OBLIGATOIRE, et c'est une découverte de la tranche 1
 *
 * Trente parties déroulées en debug épuisent les 512 Mo du conteneur avant la dixième : le
 * `DebugStack` de Doctrine et les gestionnaires Monolog gardent chaque requête et chaque ligne de
 * journal de la session en mémoire, et un `EntityManager::clear()` ne les touche pas — ils ne sont
 * pas dans l'identity map. Le script de la tranche 0 n'y tombait pas parce qu'il bootait
 * `new Kernel('test', false)`, c'est-à-dire debug **éteint**, sans que ce soit écrit nulle part.
 * C'est donc la même contrainte qu'avant, simplement nommée :
 *
 * ```sh
 * docker compose exec -T -e APP_ENV=test -e APP_DEBUG=0 -e "DATABASE_URL=$MDB" php \
 *     php bin/console cache:clear
 * docker compose exec -T -e APP_ENV=test -e APP_DEBUG=0 -e "DATABASE_URL=$MDB" php \
 *     php bin/console riftbound:game:measure
 * ```
 *
 * <a id="ce-quelle-mesure"></a>
 * ## Ce qu'elle mesure, et par quel chemin
 *
 * Le **vrai** chemin, celui qu'un navigateur emprunte : `RiftboundStartGameSession` monte la
 * manche, puis `GameSessionPlayService::advance()` en boucle jusqu'à ce qu'aucun pas ne revienne.
 * Chaque pas écrit son snapshot, la conclusion passe par le workflow — rien n'est simulé à côté.
 * C'est ce qui rend les chiffres comparables à ceux qu'une partie jouée produit, et c'est pour ça
 * qu'elle n'appelle **pas** `RiftboundGameSetup` seul (le chemin dry-run du simulateur, qui n'écrit
 * rien et ne joue aucun tour — celui de `riftbound:mulligan:measure`).
 *
 * <a id="base-jetable"></a>
 * ## Elle écrit BEAUCOUP, donc jamais dans une base qu'on garde
 *
 * Trente parties écrivent ~24 000 snapshots et ~8 000 décisions. La base se passe par
 * l'environnement, et le nom employé depuis la task-19 est `black_wall_tcg_measure`, qu'`APP_ENV=test`
 * suffixe en `_test` (`config/packages/doctrine.yaml`). Elle se monte comme la base de test **plus**
 * `riftbound:decks:import` : la mesure résout ses decks par leur **nom**, et `db-test` ne les
 * importe pas.
 *
 * **Et depuis la task-31, `riftbound:ai:profiles:import` en plus** : un `--behaviour` `best_score:…`
 * n'est offert que si la base porte ses poids (`heuristic_weights`), donc sans cette ligne la
 * comparaison de deux profils échoue avant la première partie — bruyamment, ce qui est le bon
 * moment pour l'apprendre.
 *
 * ```sh
 * MDB='postgresql://black_wall_tcg:black_wall_tcg@database:5432/black_wall_tcg_measure?serverVersion=16&charset=utf8'
 * for c in "doctrine:database:drop --force --if-exists" "doctrine:database:create --if-not-exists" \
 *          "doctrine:migrations:migrate" "hautelook:fixtures:load" "riftbound:game:create" \
 *          "riftbound:decks:import" "riftbound:ai:profiles:import"; do
 *     docker compose exec -T -e APP_ENV=test -e "DATABASE_URL=$MDB" php php bin/console $c --no-interaction
 * done
 * ```
 *
 * Puis `#memoire` pour les deux lignes qui mesurent, et la même base **se supprime à la main** —
 * `doctrine:database:drop --force` avec ce `DATABASE_URL`.
 *
 * **Elle ne monte pas cette base elle-même, et ne la supprime pas non plus.** Le geste est
 * explicite comme `make db-test` et `make db-e2e` : une commande qui déciderait seule d'effacer une
 * base est une commande qu'un `DATABASE_URL` mal placé transforme en accident.
 *
 * <a id="le-budget-de-copies"></a>
 * ## Deux lignes de plus : le budget de copies de la chaîne (E3/3.5.1, ADR 0174 point 4)
 *
 * Chaque pas dont `detail.copies` est présent porte UNE vue de la chaîne construite (`ChainMainPhaseArbiter#detail`).
 * La commande en compte deux choses, après « Par graine » : **combien de décisions ont atteint leur budget**, et **la
 * distribution des copies jouées par décision** (min, médiane, max). Sous le défaut `deck_plan`, aucune vue n'est
 * construite et les deux lignes le disent (« aucune vue construite ») ; elles sont écrites APRÈS le tableau, jamais
 * dedans, pour que le reste de la sortie reste identique à l'octet — une ligne de plus dans `definitionList` élargirait
 * ses colonnes.
 *
 * <a id="ce-quelle-ne-juge-pas"></a>
 * ## Ce que ces chiffres ne disent PAS
 *
 * Rien ici ne juge une politique. `first_legal_target` vise la première unité de la liste, y compris
 * une amie ; les kills comptés mesurent qu'il s'en produit, jamais qu'ils soient bons. Et une mesure
 * CPU contre CPU reste d'abord une mesure de **ce que le corpus laisse jouer**
 * (`.agent/mesures.md#duree-cpu-16`) : changer de paire change la question.
 */
#[AsCommand(
    name: 'riftbound:game:measure',
    description: 'Runs N CPU vs CPU matches on the real path and reports what happened in them',
)]
final class RiftboundMeasureGameCommand extends Command
{
    private const GAME_SLUG = 'riftbound';

    /** La paire de `#duree-cpu-16` — les deux camps agissent, et un seul porte du retrait. */
    private const DEFAULT_DECK_ONE = 'Lux Proving Grounds';

    private const DEFAULT_DECK_TWO = 'Garen Proving Grounds';

    private const DEFAULT_RUNS = 30;

    /**
     * Un tour est huit positions et n'en demande qu'une : au-delà, c'est un moteur qui tourne en
     * rond et non une partie longue. Le plafond **lève** plutôt que de rendre un chiffre — même
     * discipline que le point fixe de la 322.
     */
    private const MAX_STEPS = 20000;

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly RiftboundStartGameSession $start,
        private readonly GameSessionPlayService $play,
        // La liste fermée des `behaviour` que ce plugin offre — la MÊME que celle de l'écran de
        // création (`#deux-profils`), pour qu'une mesure ne puisse pas jouer un profil qu'une partie
        // réelle refuserait.
        private readonly RiftboundSessionSetup $setup,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Seat 0\'s deck, by name', self::DEFAULT_DECK_ONE);
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Seat 1\'s deck, by name', self::DEFAULT_DECK_TWO);
        // Les graines 1..N, dans cet ordre : c'est ce qui rend deux relevés comparables tête pour
        // tête, et c'est pourquoi il n'y a pas d'option pour la première — `--seed` n'en est pas
        // une : il rejoue UNE partie d'un relevé, jamais une tranche décalée (`#une-graine`).
        $this->addOption('runs', null, InputOption::VALUE_REQUIRED, 'How many matches — seeds 1..N', (string) self::DEFAULT_RUNS);
        // <a id="une-graine"></a>
        // **UNE graine, et elle seule** (task-147, ⚖️ n°3) : la partie N d'un relevé est la MÊME
        // que la seule partie de `--seed=N` — la graine décide de tout (`Boardgame::randomizerFor()`),
        // le numéro d'ordre de rien. C'est ce qui rend une bissection lisible : rejouer la graine 17
        // coûte une partie, là où `--runs=17` en coûtait dix-sept. Quand elle est donnée, `--runs`
        // est ignoré — deux options qui disent combien seraient deux réponses à tenir d'accord.
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'Replay ONE seed instead of seeds 1..N (overrides --runs)');
        // <a id="deux-profils"></a>
        // **Le `behaviour` de CHAQUE siège, séparément** (task-31, tranche 3) — c'est ce qui fait de
        // cette commande une comparaison plutôt qu'un relevé. Le défaut reste le profil par défaut
        // du plugin des deux côtés, donc une ligne de commande sans ces options mesure exactement ce
        // qu'elle mesurait avant, ce que les huit remesures publiées exigent pour rester comparables.
        //
        // **Un par siège et non un pour la paire** : opposer deux profils demande que les deux
        // colonnes diffèrent, et c'est le seul montage où un écart soit imputable — la même
        // discipline que `riftbound:mulligan:measure`, dont les quatre blocs font varier une chose à
        // la fois.
        $this->addOption('behaviour1', null, InputOption::VALUE_REQUIRED, "Seat 0's profile", RiftboundSeatPolicyResolver::DEFAULT);
        $this->addOption('behaviour2', null, InputOption::VALUE_REQUIRED, "Seat 1's profile", RiftboundSeatPolicyResolver::DEFAULT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]);
        if (!$game instanceof Game) {
            $io->error(sprintf('Aucun jeu « %s » en base — voir `#base-jetable`.', self::GAME_SLUG));

            return Command::FAILURE;
        }

        $deckOneName = (string) $input->getOption('deck1');
        $deckTwoName = (string) $input->getOption('deck2');
        $seedOption = $input->getOption('seed');
        $seeds = $seedOption !== null
            ? [max(1, (int) $seedOption)]
            : range(1, max(1, (int) $input->getOption('runs')));
        $behaviours = [(string) $input->getOption('behaviour1'), (string) $input->getOption('behaviour2')];

        // Un profil inconnu échoue AVANT la première partie, pas au premier pas de la trentième :
        // c'est la stance de `GameSessionController::assertBehavioursExist()`, transposée à une
        // ligne de commande — « pendant que le client est encore devant son formulaire ».
        //
        // **Avant la résolution des decks**, et l'ordre est celui du coût : un profil se vérifie
        // contre une liste fermée en mémoire, un deck demande deux requêtes. Une ligne de commande
        // qui porte les deux fautes doit se plaindre de la moins chère à trouver.
        $known = array_map(static fn ($offered): string => $offered->id, $this->setup->seatBehaviours());
        foreach ($behaviours as $seat => $behaviour) {
            if (!in_array($behaviour, $known, true)) {
                $io->error(sprintf(
                    'Siège %d : comportement « %s » inconnu. Disponibles : %s.',
                    $seat,
                    $behaviour,
                    implode(', ', $known),
                ));

                return Command::FAILURE;
            }
        }

        if ($this->deck($game, $deckOneName) === null || $this->deck($game, $deckTwoName) === null) {
            $io->error(sprintf('Deck introuvable : « %s » ou « %s ».', $deckOneName, $deckTwoName));

            return Command::FAILURE;
        }

        $tally = $this->runMatches($io, $game, $deckOneName, $deckTwoName, $seeds, $behaviours);
        if ($tally === null) {
            return Command::FAILURE;
        }

        $this->report($io, $deckOneName, $deckTwoName, $seeds, $tally, $behaviours);

        return Command::SUCCESS;
    }

    /**
     * @param non-empty-list<int>         $seeds      les graines à jouer, dans cet ordre (`#une-graine`)
     * @param array{0: string, 1: string} $behaviours le profil de chaque siège (`#deux-profils`)
     *
     * @return array<string, mixed>|null `null` quand une partie a buté sur le plafond (`MAX_STEPS`)
     */
    private function runMatches(
        SymfonyStyle $io,
        Game $game,
        string $deckOneName,
        string $deckTwoName,
        array $seeds,
        array $behaviours,
    ): ?array {
        $startedAt = microtime(true);
        $turns = [];
        $wins = [0, 0, 'none' => 0];
        $counts = ['finished' => 0, 'steps' => 0, 'plays' => 0, 'taps' => 0, 'targets' => 0,
            'choices' => 0, 'resolutions' => 0, 'burnOuts' => 0];
        $byEffect = [];
        $unfinished = [];
        $copies = ['views' => [], 'exhausted' => 0];

        foreach ($seeds as $seed) {
            $deckOne = $this->deck($game, $deckOneName);
            $deckTwo = $this->deck($game, $deckTwoName);
            if ($deckOne === null || $deckTwo === null) {
                $io->error('Un deck a disparu entre deux parties.');

                return null;
            }

            $session = $this->start->start(
                $game,
                [
                    0 => SeatRequest::cpu(0, $behaviours[0], $deckOne, 'Seat zero'),
                    1 => SeatRequest::cpu(1, $behaviours[1], $deckTwo, 'Seat one'),
                ],
                $seed,
                sprintf('measure:%d:%d', (int) $startedAt, $seed),
            )->session;

            // La boucle du navigateur, sans le navigateur : un pas, puis on redemande.
            $guard = 0;
            try {
                while (($step = $this->play->advance($session)) !== null) {
                    ++$counts['steps'];
                    if (++$guard > self::MAX_STEPS) {
                        $io->error(sprintf('Graine %d : %d pas sans fin de partie.', $seed, self::MAX_STEPS));

                        return null;
                    }

                    $this->tallyStep($step->actionId, $step->detail, $counts, $byEffect);
                    self::tallyCopies($step->detail, $copies);
                }
            } catch (\Throwable $exception) {
                // <a id="un-plantage-nomme-sa-graine"></a>
                // Le plantage REMONTE — un relevé qui l'avalerait publierait une partie de moins
                // sans le dire. Il nomme d'abord sa graine, qui est tout ce qu'il faut pour le
                // rejouer seul (`#une-graine`).
                $io->error(sprintf('Graine %d : %s — rejouer avec --seed=%d.', $seed, $exception->getMessage(), $seed));

                throw $exception;
            }

            $this->entityManager->refresh($session);
            $snapshots = $session->getSnapshots();
            $last = $snapshots[count($snapshots) - 1] ?? null;
            $turns[] = $last?->getTurnNumber() ?? 0;

            if ($session->getStatus()->value === 'finished') {
                ++$counts['finished'];
            } else {
                $unfinished[] = sprintf(
                    'graine %d (tour %d) : %s',
                    $seed,
                    $last?->getTurnNumber() ?? 0,
                    self::whyItStopped($last?->getState() ?? []),
                );
            }

            $winner = $session->getWinnerIndex();
            if ($winner === null) {
                ++$wins['none'];
            } else {
                ++$wins[$winner];
            }

            // Trente parties tiennent ~24 000 snapshots en mémoire si on ne détache rien, et la
            // mesure finit par mesurer le ramasse-miettes. Les decks sont donc relus à chaque tour
            // de boucle, en tête.
            $this->entityManager->clear();
            $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]) ?? $game;
        }

        ksort($byEffect);

        return [
            'seconds' => microtime(true) - $startedAt,
            'turns' => $turns,
            'wins' => $wins,
            'counts' => $counts,
            'byEffect' => $byEffect,
            'unfinished' => $unfinished,
            'copies' => $copies,
        ];
    }

    /**
     * `#le-budget-de-copies` — une vue de la chaîne de plus, ses copies, et si elle a atteint son budget.
     *
     * @param array<string, mixed>                                $detail
     * @param array{views: list<int>, exhausted: int}             $copies
     */
    private static function tallyCopies(array $detail, array &$copies): void
    {
        $view = $detail['copies'] ?? null;
        if (!is_array($view) || !is_int($view['played'] ?? null)) {
            return;
        }
        $copies['views'][] = $view['played'];
        if (($view['exhausted_at'] ?? null) !== null) {
            ++$copies['exhausted'];
        }
    }

    /**
     * `#le-budget-de-copies` — les deux lignes, « aucune vue construite » quand aucun siège n'est sous la chaîne.
     *
     * @param array{views: list<int>, exhausted: int} $copies
     *
     * @return array{string, string}
     */
    private static function copyLines(array $copies): array
    {
        $views = $copies['views'];
        if ($views === []) {
            return [
                'Décisions au budget de copies : aucune vue construite',
                'Copies par décision : aucune vue construite',
            ];
        }
        sort($views);
        $count = count($views);
        $middle = intdiv($count, 2);
        $median = $count % 2 === 1 ? (float) $views[$middle] : ($views[$middle - 1] + $views[$middle]) / 2;

        return [
            sprintf('Décisions au budget de copies : %d sur %d vues construites', $copies['exhausted'], $count),
            sprintf('Copies par décision : min %d / médiane %s / max %d', $views[0], $median, $views[$count - 1]),
        ];
    }

    /**
     * <a id="pourquoi-elle-sarrete"></a>
     * **Ce que le dernier snapshot d'une partie NON FINIE dit de son arrêt** (task-147, ⚖️ n°3).
     *
     * `advance()` a rendu `null` sans que la partie se conclue : personne n'est attendu et le
     * moteur n'a rien à faire, c'est-à-dire un GEL. La ligne dit ce que le plateau porte au point
     * où il s'est figé — lu dans le payload que la commande a sous la main, jamais recalculé —, et
     * c'est un point de départ pour une bissection, pas un diagnostic. Quatre lectures, dans
     * l'ordre où `advance()` pose ses questions (`#un-seul-lecteur`) : une résolution suspendue,
     * un lot qui attend son ordre, une Chain que personne ne tient, et le reste.
     *
     * @param array<string, mixed> $state
     */
    private static function whyItStopped(array $state): string
    {
        $chain = is_array($state['chain'] ?? null) && is_array($state['chain']['items'] ?? null)
            ? $state['chain']['items']
            : [];
        $priority = is_array($state['priority'] ?? null) ? ($state['priority']['priority'] ?? null) : null;

        return match (true) {
            is_array($state['continuations'] ?? null) && $state['continuations'] !== []
                => 'une résolution suspendue attend (420.3)',
            is_array($state['pendingTriggers'] ?? null) && $state['pendingTriggers'] !== []
                => 'un lot de déclenchements attend son ordre (383.3.d)',
            $chain !== [] && $priority === null
                => sprintf('Chain non vide (%d item(s)), personne n’a Priority', count($chain)),
            default => 'personne n’est attendu et le moteur n’a rien à faire',
        };
    }

    /**
     * Un pas, rangé sous ce qu'il a fait. Les préfixes sont ceux des identifiants d'action que le
     * moteur offre — `play:`, `add:`, `target:`, `choice:` — et jamais une relecture du plateau.
     *
     * @param array<string, mixed> $detail
     * @param array<string, int>   $counts
     * @param array<string, int>   $byEffect
     */
    private function tallyStep(string $actionId, array $detail, array &$counts, array &$byEffect): void
    {
        if (str_starts_with($actionId, 'play:')) {
            ++$counts['plays'];
        } elseif (str_starts_with($actionId, 'add:')) {
            ++$counts['taps'];
        } elseif (str_starts_with($actionId, 'target:')) {
            ++$counts['targets'];
        } elseif (str_starts_with($actionId, 'choice:')) {
            ++$counts['choices'];
        } elseif ($actionId === 'chain:resolve' || $actionId === 'chain:resolve_ability') {
            ++$counts['resolutions'];
            // `detail.steps` porte les identifiants d'effet que cette résolution a exécutés
            // (`RiftboundPlayCardAction::resolve()`), donc « combien de résolutions tuent » se
            // compte ici et nulle part ailleurs.
            $steps = is_array($detail['steps'] ?? null) ? $detail['steps'] : [];
            foreach ($steps as $effect) {
                $key = is_string($effect) ? $effect : 'malformed';
                $byEffect[$key] = ($byEffect[$key] ?? 0) + 1;
            }
        }

        // 432.2 — les Burn Out d'une pioche, comptés là où `TurnDraw` les rend : une liste
        // `burnOuts`, une entrée par recyclage forcé. Un pas de pioche peut en porter plusieurs.
        $burnOuts = is_array($detail['burnOuts'] ?? null) ? $detail['burnOuts'] : [];
        $counts['burnOuts'] += count($burnOuts);
    }

    /**
     * @param non-empty-list<int>         $seeds
     * @param array<string, mixed>        $tally
     * @param array{0: string, 1: string} $behaviours
     */
    private function report(
        SymfonyStyle $io,
        string $deckOne,
        string $deckTwo,
        array $seeds,
        array $tally,
        array $behaviours,
    ): void {
        $runs = count($seeds);
        /** @var list<int> $turns */
        $turns = $tally['turns'];
        if ($turns === []) {
            // `--runs` est borné à 1 en entrée, donc c'est inatteignable — et ça LÈVE plutôt que
            // de rendre une moyenne sur zéro partie, qui serait un chiffre inventé.
            throw new \LogicException('Aucune partie mesurée.');
        }
        /** @var array<string, int> $counts */
        $counts = $tally['counts'];
        /** @var array<int|string, int> $wins */
        $wins = $tally['wins'];
        /** @var array<string, int> $byEffect */
        $byEffect = $tally['byEffect'];

        $mean = array_sum($turns) / count($turns);
        $variance = array_sum(array_map(static fn (int $t): float => ($t - $mean) ** 2, $turns)) / count($turns);

        $io->title('Remesure CPU contre CPU');
        $io->definitionList(
            ['Paire' => sprintf('%s / %s', $deckOne, $deckTwo)],
            // Toujours affichés, même identiques : un relevé qui tairait les profils quand ils se
            // ressemblent serait illisible à côté d'un relevé qui les nomme, et c'est justement les
            // deux qu'une comparaison rapproche.
            ['Profils' => sprintf('%s / %s', $behaviours[0], $behaviours[1])],
            ['Parties' => sprintf(
                '%d (%s), %.1f s',
                $runs,
                $runs === 1 ? sprintf('graine %d', $seeds[0]) : sprintf('graines %d..%d', min($seeds), max($seeds)),
                $tally['seconds'],
            )],
            ['Demi-tours' => sprintf('%d / %d / %.1f / σ %.1f', min($turns), max($turns), $mean, sqrt($variance))],
            ['Terminées' => sprintf('%d/%d', $counts['finished'], $runs)],
            ['Victoires' => sprintf('%d / %d (sans gagnant : %d)', $wins[0], $wins[1], $wins['none'])],
            ['Pas au total' => (string) $counts['steps']],
            ['Cartes jouées' => (string) $counts['plays']],
            ['Taps (add:)' => (string) $counts['taps']],
            ['Choix de cible' => (string) $counts['targets']],
            ['Choix (423.1.a)' => (string) $counts['choices']],
            ['Résolutions' => (string) $counts['resolutions']],
            ['Burn Out' => (string) $counts['burnOuts']],
        );

        $rows = [];
        foreach ($byEffect as $effect => $count) {
            $rows[] = [$effect, $count];
        }
        if ($rows !== []) {
            $io->table(['effet résolu', 'fois'], $rows);
        }

        // La suite brute, graine par graine : c'est elle et non la moyenne qui dit si DEUX relevés
        // décrivent la même partie — une moyenne inchangée peut cacher deux graines qui se sont
        // échangé leur longueur.
        $io->writeln('Par graine : '.implode(',', $turns));

        /** @var array{views: list<int>, exhausted: int} $copies */
        $copies = $tally['copies'];
        $io->writeln(self::copyLines($copies));

        // `#pourquoi-elle-sarrete` — une partie non finie NOMME sa graine : « sans gagnant : 1 »
        // seul obligeait à retrouver la partie en base à la main.
        /** @var list<string> $unfinished */
        $unfinished = $tally['unfinished'];
        if ($unfinished !== []) {
            $io->warning(array_merge(['Parties non finies — rejouer une graine avec --seed=N :'], $unfinished));
        }
    }

    private function deck(Game $game, string $name): ?Deck
    {
        return $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
    }
}

<?php

declare(strict_types=1);

/*
 * LA REMESURE CPU CONTRE CPU — `.agent/moteur.md#duree-cpu-16`, reproductible.
 *
 * <a id="pourquoi-dans-le-depot"></a>
 * ## Pourquoi ce fichier est SUIVI, alors que son ancêtre ne l'était pas
 *
 * La mesure des tasks 07, 16 et 19 a été prise par un script qui vivait hors du dépôt
 * (`.local/measure/`, gitignoré) — donc réécrit à chaque fois, et chaque tranche qui devait
 * « reproduire à l'identique » commençait par reconstruire son outil. C'est exactement le motif
 * que ce dépôt reproche partout ailleurs : « un fichier hors dépôt ne survit à rien »
 * (`.agent/roadmap.md`). La task-23 en a besoin à CHACUNE de ses cinq tranches, et une mesure
 * dont l'outil change entre deux points n'en est pas une.
 *
 * **Il est hors de `src/` et de `tests/` délibérément**, donc hors de `make stan` et de `make cs` :
 * ce n'est ni du code applicatif ni un test, c'est un instrument. Il n'est appelé par rien, aucune
 * cible du `Makefile` ne le nomme, et le supprimer ne casserait aucune recette — seulement la
 * capacité à refaire le même relevé.
 *
 * <a id="ce-quil-mesure"></a>
 * ## Ce qu'il mesure, et par quel chemin
 *
 * Le **vrai** chemin, celui qu'un navigateur emprunte : `RiftboundStartGameSession` monte la
 * manche, puis `GameSessionPlayService::advance()` en boucle jusqu'à ce qu'aucun pas ne revienne.
 * Chaque pas écrit son snapshot, la conclusion passe par le workflow — rien n'est simulé à côté.
 * C'est ce qui rend les chiffres comparables à ceux qu'une partie jouée produit, et c'est pour ça
 * qu'il n'appelle PAS `RiftboundGameSetup` seul (le chemin dry-run du simulateur, qui n'écrit
 * rien et ne joue aucun tour).
 *
 * <a id="base-jetable"></a>
 * ## Il écrit BEAUCOUP, donc jamais dans une base qu'on garde
 *
 * Trente parties écrivent ~24 000 snapshots et ~8 000 décisions. La base se passe par
 * l'environnement, et le nom attendu est celui que la task-19 employait déjà —
 * `black_wall_tcg_measure`, que `APP_ENV=test` suffixe en `_test` (`config/packages/doctrine.yaml`).
 * Elle se monte comme la base de test PLUS `riftbound:decks:import` : la mesure résout ses decks
 * par leur NOM, et `db-test` ne les importe pas.
 *
 * ```sh
 * MDB='postgresql://black_wall_tcg:black_wall_tcg@database:5432/black_wall_tcg_measure?serverVersion=16&charset=utf8'
 * for c in "doctrine:database:drop --force --if-exists" "doctrine:database:create --if-not-exists" \
 *          "doctrine:migrations:migrate" "hautelook:fixtures:load" "riftbound:game:create" \
 *          "riftbound:decks:import"; do
 *     docker compose exec -T -e APP_ENV=test -e "DATABASE_URL=$MDB" php php bin/console $c --no-interaction
 * done
 * docker compose exec -T -e APP_ENV=test -e "DATABASE_URL=$MDB" php php scripts/measure-cpu-vs-cpu.php
 * ```
 *
 * <a id="le-piege-du-cache"></a>
 * ## Le piège qui coûte une mesure entière, et il est daté
 *
 * Un script qui boote le kernel à la main lit le conteneur **compilé** de `var/cache/test`.
 * Ajouter une dépendance à un service du moteur le rend périmé, et le script meurt en
 * `ArgumentCountError` là où PHPUnit, qui reconstruit son cache, passe (task-19, 5.1.1).
 * `php bin/console cache:clear --env=test` avant de mesurer.
 *
 * <a id="ce-quil-ne-juge-pas"></a>
 * ## Ce que ces chiffres ne disent PAS
 *
 * Rien ici ne juge une politique. `first_legal_target` vise la première unité de la liste, y
 * compris une amie ; les kills comptés mesurent qu'il s'en produit, jamais qu'ils soient bons.
 * Et une mesure CPU contre CPU reste d'abord une mesure de **ce que le corpus laisse jouer**
 * (`#duree-cpu-16`) : changer de paire change la question.
 */

use App\Core\Session\Entity\GameSession;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Kernel;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;

require __DIR__.'/../vendor/autoload.php';

/** La paire de `#duree-cpu-16` — les deux camps agissent, et un seul porte du retrait. */
$deckOneName = getenv('DECK_ONE') ?: 'Lux Proving Grounds';
$deckTwoName = getenv('DECK_TWO') ?: 'Garen Proving Grounds';
/** Les graines 1..N, dans cet ordre : c'est ce qui rend deux relevés comparables tête pour tête. */
$runs = (int) (getenv('RUNS') ?: 30);

$kernel = new Kernel('test', false);
$kernel->boot();
$container = $kernel->getContainer()->get('test.service_container');

$entityManager = $container->get(EntityManagerInterface::class);
$games = $container->get(GameRepository::class);
$start = $container->get(RiftboundStartGameSession::class);
$play = $container->get(GameSessionPlayService::class);

$game = $games->findOneBy(['slug' => 'riftbound']);
if ($game === null) {
    fwrite(\STDERR, "Aucun jeu `riftbound` en base — voir `#base-jetable`.\n");

    exit(1);
}

$decks = $entityManager->getRepository(\App\Core\Deck\Entity\Deck::class);
$deckOne = $decks->findOneBy(['game' => $game, 'name' => $deckOneName]);
$deckTwo = $decks->findOneBy(['game' => $game, 'name' => $deckTwoName]);
if ($deckOne === null || $deckTwo === null) {
    fwrite(\STDERR, sprintf("Deck introuvable : « %s » ou « %s ».\n", $deckOneName, $deckTwoName));

    exit(1);
}

$behaviour = RiftboundSeatPolicyResolver::DEFAULT;
$turns = [];
$wins = [0, 0, 'none' => 0];
$finished = 0;
$steps = 0;
$plays = 0;
$taps = 0;
$targets = 0;
$choices = 0;
$resolutions = 0;
$byEffect = [];
$burnOuts = 0;
$startedAt = microtime(true);

for ($seed = 1; $seed <= $runs; $seed++) {
    $started = $start->start(
        $game,
        [
            0 => SeatRequest::cpu(0, $behaviour, $deckOne, 'Seat zero'),
            1 => SeatRequest::cpu(1, $behaviour, $deckTwo, 'Seat one'),
        ],
        $seed,
        sprintf('measure:%d:%d', $startedAt, $seed),
    );

    $session = $started->session;

    // La boucle du navigateur, sans le navigateur : un pas, puis on redemande. Le plafond n'est
    // pas un réglage — c'est le garde-fou qui distingue « la partie est longue » de « le moteur
    // tourne en rond », et il LÈVE plutôt que de rendre un chiffre.
    $guard = 0;
    while (($step = $play->advance($session)) !== null) {
        ++$steps;
        ++$guard;
        if ($guard > 20000) {
            fwrite(\STDERR, sprintf("Graine %d : 20 000 pas sans fin de partie.\n", $seed));

            exit(1);
        }

        $actionId = $step->actionId;
        if (str_starts_with($actionId, 'play:')) {
            ++$plays;
        } elseif (str_starts_with($actionId, 'add:')) {
            ++$taps;
        } elseif (str_starts_with($actionId, 'target:')) {
            ++$targets;
        } elseif (str_starts_with($actionId, 'choice:')) {
            ++$choices;
        } elseif ($actionId === 'chain:resolve' || $actionId === 'chain:resolve_ability') {
            ++$resolutions;
            // `detail.steps` porte les identifiants d'effet que cette résolution a exécutés
            // (`RiftboundPlayCardAction::resolve()`), donc « combien de résolutions tuent » se
            // compte ici et nulle part ailleurs.
            foreach ($step->detail['steps'] ?? [] as $effect) {
                $byEffect[(string) $effect] = ($byEffect[(string) $effect] ?? 0) + 1;
            }
        }

        // 431.2 — les Burn Out d'une pioche, comptés là où `TurnDraw` les rend : une liste
        // `burnOuts`, une entrée par recyclage forcé. Un pas de pioche peut en porter plusieurs.
        $burnOuts += count($step->detail['burnOuts'] ?? []);
    }

    $entityManager->refresh($session);
    $snapshots = $session->getSnapshots();
    $last = $snapshots[count($snapshots) - 1] ?? null;
    $turns[] = $last?->getTurnNumber() ?? 0;

    if ($session->getStatus()->value === 'finished') {
        ++$finished;
    }

    $winner = $session->getWinnerIndex();
    if ($winner === null) {
        ++$wins['none'];
    } else {
        ++$wins[$winner];
    }

    $entityManager->clear();
    $game = $games->findOneBy(['slug' => 'riftbound']);
    $deckOne = $decks->findOneBy(['game' => $game, 'name' => $deckOneName]);
    $deckTwo = $decks->findOneBy(['game' => $game, 'name' => $deckTwoName]);
}

$mean = array_sum($turns) / count($turns);
$variance = array_sum(array_map(static fn (int $t): float => ($t - $mean) ** 2, $turns)) / count($turns);

printf("Paire            : %s / %s\n", $deckOneName, $deckTwoName);
printf("Parties          : %d (graines 1..%d), %.1f s\n", $runs, $runs, microtime(true) - $startedAt);
printf("Demi-tours       : %d / %d / %.1f / σ %.1f\n", min($turns), max($turns), $mean, sqrt($variance));
printf("Terminées        : %d/%d\n", $finished, $runs);
printf("Victoires        : %d / %d (sans gagnant : %d)\n", $wins[0], $wins[1], $wins['none']);
printf("Pas au total     : %d\n", $steps);
printf("Cartes jouées    : %d\n", $plays);
printf("Taps (add:)      : %d\n", $taps);
printf("Choix de cible   : %d\n", $targets);
printf("Choix (422.1.a)  : %d\n", $choices);
printf("Résolutions      : %d\n", $resolutions);
printf("Burn Out         : %d\n", $burnOuts);
ksort($byEffect);
foreach ($byEffect as $effect => $count) {
    printf("  effet %-14s : %d\n", $effect, $count);
}
printf("Par graine       : %s\n", implode(',', $turns));

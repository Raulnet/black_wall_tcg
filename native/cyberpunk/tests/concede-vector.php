<?php

/*
 * Le vecteur PHP de la route `concede` (cyberpunk E12/3.4) : à CHAQUE rang des parties du harnais de parité — l'origine,
 * puis l'état que chaque pas imposé et chaque réponse laissent —, un siège concède par `Engine\Concession::of()` : le
 * siège 0 aux rangs pairs, le siège 1 aux rangs impairs, qui que soit le siège demandé. Relu par `native/cyberpunk/tests/concede_vector.rs`. Il se rejoue dans le conteneur php, les
 * CardAst sur le disque (`make cyberpunk-ast-generate`) :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/concede-vector.php \
 *       > native/cyberpunk/tests/concede-vector.json
 *
 * Une concession n'entre pas dans la partie : elle continue d'où elle était.
 *
 * - `games` : par partie, `ranks` les états où la partie n'est pas finie, `sha256` l'empreinte des `result` de la route
 *   mis bout à bout dans l'ordre des rangs, et `refused` ce que le PHP répond aux deux sièges sur
 *   l'état final — la règle de la fin et le message de l'exception —, `null` pour une partie déclarée qui s'arrête avant ;
 * - `moments` : où ces états en sont — la phase, la demande ouverte, le pas d'une attaque, un effet en attente, en cours ou
 *   suspendu, l'overtime —, le nombre de rangs où le siège 0, puis le siège 1, y
 *   concède.
 *
 * Les parties posées depuis un état n'ont pas de liste, donc pas d'origine que le Rust rebâtisse : le harnais, lui, les
 * envoie. Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;

$root = dirname(__DIR__, 3);
$lists = [];
foreach (glob($root . '/src/Plugin/CyberpunkTCG/' . SetupCampaign::DECKS . '/*.txt') ?: [] as $file) {
    $lists[basename($file, '.txt')] = (string) file_get_contents($file);
}
ksort($lists);

/** Où une partie en est, d'après son état écrit. */
$moments = static function (array $state): array {
    $effects = $state['effects'];

    return array_keys(array_filter([
        'phase:' . ($state['phase'] ?? 'setup') => true,
        'request:' . ($state['request']['kind'] ?? 'none') => true,
        'attack:' . ($state['attack']['step'] ?? '') => null !== $state['attack'],
        'effect:pending' => [] !== $effects['pending'],
        'effect:resolving' => null !== $effects['resolving'],
        'effect:suspended' => null !== $effects['suspended'],
        'overtime' => $state['overtime'],
    ]));
};

/** Le refus d'une partie finie, ou `null` si la concession passe. */
$refusal = static function (GameState $state, int $seat): ?array {
    try {
        Concession::of($state, $seat);

        return null;
    } catch (LogicException $refused) {
        return ['rule' => $state->result?->cause->rule(), 'message' => $refused->getMessage()];
    }
};

/** La partie rejouée par le PHP, `$visit` appelé à chacun de ses états ; rend le dernier. */
$replayed = static function (ParityGame $game, Closure $visit): GameState {
    $state = $game->origin;
    $log = new FactLog($state);
    while (null === $state->result) {
        $visit($state);
        $step = $game->referee->advance($state);
        if (null !== $step) {
            $state = $step->state;
            continue;
        }
        $offer = $game->referee->offer($state) ?? throw new LogicException($game->name . ' : rien n\'est demandé.');
        $decision = ($game->answerer)($state, $offer, $log);
        if (null === $decision) {
            break; // la déclaration n'a plus de réponse
        }
        $answer = $game->referee->answer($state, $offer->request->seat, $decision[0]);
        $log = $log->append($answer->fact ?? throw new LogicException($game->name . ' : ' . $answer->verdict->reason));
        $state = $answer->state;
    }

    return $state;
};

$parity = new ParityGames($root);
$games = [];
$met = [];
foreach ([$parity->measured(), $parity->fixtures(), $parity->declarations()] as $group) {
    foreach ($group as $game) {
        if (null === $game->decks) {
            continue; // une partie posée depuis un état
        }
        $ranks = 0;
        $hash = hash_init('sha256');
        $end = $replayed($game, static function (GameState $state) use (&$ranks, &$met, $hash, $moments): void {
            $seat = $ranks++ % 2;
            foreach ($moments($state->toArray()) as $moment) {
                $met[$moment] ??= [0, 0];
                ++$met[$moment][$seat];
            }
            hash_update($hash, ParityBodies::conceded(Concession::of($state, $seat)));
        });
        $games[] = [
            'name' => $game->name,
            'decks' => array_map(
                static fn (array $deck): string => (string) array_search($deck['list'], $lists, true),
                $game->decks,
            ),
            'seed' => $game->origin->seed,
            'declared' => $game->declaration?->toArray(),
            'ranks' => $ranks,
            'sha256' => hash_final($hash),
            'refused' => null === $end->result ? null : [$refusal($end, 0), $refusal($end, 1)],
        ];
    }
}
ksort($met);

echo json_encode(
    ['lists' => $lists, 'games' => $games, 'moments' => $met],
    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
), "\n";

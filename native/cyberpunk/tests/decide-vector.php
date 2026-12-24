<?php

/*
 * Le vecteur PHP de la décision d'un siège CPU (cyberpunk E12/2.2) : ce que `CyberpunkSessionAdvance::choose()` choisit à
 * chaque demande d'une partie — `CpuBehaviour::fromName()->answer($state, $offer)` pour une partie à graine,
 * `DeclaredAnswers::at()` pour une partie déclarée —, écrit comme la route `decide` le rend. Relu par
 * `native/cyberpunk/tests/decide_vector.rs`. Il se rejoue dans le conteneur php, les CardAst sur le disque
 * (`make cyberpunk-ast-generate`) :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/decide-vector.php \
 *       > native/cyberpunk/tests/decide-vector.json
 *
 * Les parties sont celles du harnais de parité (`ParityGames`), rejouées par le moteur PHP. Le vecteur n'en garde que le
 * compte des décisions, ce qui a répondu, et le SHA-256 de leurs `result` mis bout à bout dans l'ordre de la partie :
 *
 * - `measured` : les 81 parties mesurées, `baseline` aux deux sièges ;
 * - `random` : les dix parties de `random` contre lui-même (cyberpunk E12/2.3), avec ce que chacune a demandé et joué par
 *   genre, son dernier tour, le rang de sa fin et l'empreinte de sa trace, celle de `GameMeasure` ;
 * - `declared` : les parties de fixture et les parties déclarées, chaque siège répondu par la déclaration, jusqu'au `null`
 *   d'une déclaration épuisée ; et, sous leurs clefs `baseline` et `random`, ce que ce comportement répondrait à chacune de ces demandes, l'état
 *   recevant la graine 7 (une offre ne tire rien : seule la source de la réponse change) — des demandes que `baseline`
 *   contre lui-même ne rencontre pas ;
 * - `written` : les décisions de la partie 1 entières, pour lire un écart ; `writtenRandom`, celles de la partie de
 *   `random` de graine 0 ;
 * - `refused` : les refus, avec le message du PHP.
 *
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\UnknownCpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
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

/** Des décisions : leur compte, ce qui a répondu, et l'empreinte de leurs `result` dans l'ordre. */
$told = static function (array $decisions): array {
    $by = array_count_values(array_map(static fn (?array $decision): string => $decision[1] ?? 'none', $decisions));
    ksort($by);

    return [
        'decisions' => count($decisions),
        'decidedBy' => $by,
        'sha256' => hash('sha256', implode('', array_map(ParityBodies::decided(...), $decisions))),
    ];
};

/** Ce qu'un comportement répond à une offre faite dans cet état. */
$by = static function (string $behaviour, GameState $state, Offer $offer): array {
    $answer = CpuBehaviour::fromName($behaviour)->answer($state, $offer);

    return [$answer->actionId, $answer->decidedBy];
};

/** Le même état sous la graine 7 : ce qu'une partie déclarée n'a pas. */
$seeded = static fn (GameState $state): GameState => GameState::fromArray(['seed' => 7] + $state->toArray());

/**
 * La partie rejouée par le PHP : ce que chaque siège demandé répond, ce que `baseline` et `random` répondraient aux mêmes
 * demandes d'une partie déclarée, et comment la partie s'est jouée.
 */
$replayed = static function (ParityGame $game) use ($by, $seeded): array {
    $state = $game->origin;
    $ranks = [0, 0];
    [$given, $baseline, $random] = [[], [], []];
    $played = ['requests' => [], 'actions' => [], 'ranks' => 0];
    $hash = hash_init('sha256');
    hash_update($hash, ParityBodies::json($state->toArray()));
    while (null === $state->result) {
        $step = $game->referee->advance($state);
        if (null !== $step) {
            $state = $step->state;
            ++$played['ranks'];
            hash_update($hash, ParityBodies::json(['step' => $step->toArray(), 'state' => $state->toArray()]));
            continue;
        }
        $offer = $game->referee->offer($state) ?? throw new LogicException($game->name . ' : rien n\'est demandé.');
        $seat = $offer->request->seat;
        $kind = $offer->request->kind->value;
        $played['requests'][$kind] = ($played['requests'][$kind] ?? 0) + 1;
        if (null === $game->declaration) {
            $decision = $by((string) $game->behaviour, $state, $offer);
        } else {
            $baseline[] = $by('baseline', $seeded($state), $offer);
            $random[] = $by('random', $seeded($state), $offer);
            $actionId = (new DeclaredAnswers($game->declaration))->at($seat, $ranks[$seat]);
            $decision = null === $actionId ? null : [$actionId, DeclaredAnswers::DECIDED_BY];
        }
        $given[] = $decision;
        if (null === $decision) {
            break;
        }
        $answer = $game->referee->answer($state, $seat, $decision[0]);
        $fact = $answer->fact ?? throw new LogicException($game->name . ' : ' . $answer->verdict->reason);
        $state = $answer->state;
        $action = $fact->action->kind->value;
        $played['actions'][$action] = ($played['actions'][$action] ?? 0) + 1;
        ++$played['ranks'];
        hash_update($hash, ParityBodies::json(['fact' => $fact->toArray(), 'state' => $state->toArray()]));
        ++$ranks[$seat];
    }

    ksort($played['requests']);
    ksort($played['actions']);
    $played += ['turn' => $state->turn, 'result' => $state->result?->toArray(), 'fingerprint' => hash_final($hash)];

    return [$given, $baseline, $random, $played];
};

$games = new ParityGames($root);
$slugs = static fn (ParityGame $game): array => array_map(
    static fn (array $deck): string => (string) array_search($deck['list'], $lists, true),
    $game->decks ?? [],
);

$measured = [];
$written = [];
foreach ($games->measured() as $game) {
    [$given] = $replayed($game);
    $measured[] = ['decks' => $slugs($game), 'seed' => $game->origin->seed] + $told($given);
    if (1 === $game->origin->seed) {
        $written = ['decks' => $slugs($game), 'seed' => 1, 'decisions' => $given];
    }
}

$random = [];
$writtenRandom = [];
foreach ($games->random() as $game) {
    [$given, , , $played] = $replayed($game);
    $random[] = ['decks' => $slugs($game), 'seed' => $game->origin->seed] + $told($given) + $played;
    if (0 === $game->origin->seed) {
        $writtenRandom = ['decks' => $slugs($game), 'seed' => 0, 'decisions' => $given];
    }
}

$declared = [];
foreach ([$games->fixtures(), $games->declarations()] as $group) {
    foreach ($group as $game) {
        if (null === $game->declaration) {
            continue; // une partie posée depuis un état : aucun siège n'y répond
        }
        [$given, $byBaseline, $byRandom] = $replayed($game);
        $declared[] = ['name' => $game->name, 'decks' => $slugs($game), 'declared' => $game->declaration->toArray()]
            + $told($given) + ['baseline' => $told($byBaseline), 'random' => $told($byRandom)];
    }
}

// ─── Les refus ─────────────────────────────────────────────────────────────────────────────────────────────────────

$game = $games->fixture('cyberpunk-setup');
$origin = $game->origin;
$asking = $game->referee->settle($origin)->state;
$chooser = $asking->request->seat ?? throw new LogicException('La mise en place demande qui commence.');
$other = $game->referee->answer($asking, 1 - $chooser, 'go_first')->verdict;
$nobody = $game->referee->answer($origin, 0, 'go_first')->verdict;
$resting = GameState::fromArray(json_decode(
    (string) file_get_contents(__DIR__ . '/states/steal-chosen.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
));
$nobodyInATurn = Referee::for($resting)->answer($resting, 0, 'go_first')->verdict;
try {
    CpuBehaviour::fromName('aggro');
    throw new LogicException('`aggro` est accepté.');
} catch (UnknownCpuBehaviour $unknown) {
    $refused = [
        'unknownBehaviour' => $unknown->getMessage(),
        'anotherSeat' => ['asked' => $chooser, 'rule' => $other->rule, 'message' => $other->reason],
        'nobodyAsked' => ['rule' => $nobody->rule, 'ruleInATurn' => $nobodyInATurn->rule],
    ];
}

echo json_encode(
    [
        'lists' => $lists,
        'measured' => $measured,
        'random' => $random,
        'declared' => $declared,
        'written' => $written,
        'writtenRandom' => $writtenRandom,
        'refused' => $refused,
    ],
    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
), "\n";

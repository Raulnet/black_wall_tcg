<?php

/*
 * Le vecteur PHP de la décision d'un siège CPU (cyberpunk E12/2.2) : ce que `CyberpunkSessionAdvance::choose()` choisit à
 * chaque demande d'une partie — `CpuBehaviour::fromName()->profile()->answer($offer)` pour une partie à graine,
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
 * - `declared` : les parties de fixture et les parties déclarées, chaque siège répondu par la déclaration, jusqu'au `null`
 *   d'une déclaration épuisée ; et, sous leur clef `baseline`, ce que ce comportement répondrait à chacune de ces demandes, l'état
 *   recevant la graine 7 (une offre ne tire rien : seule la source de la réponse change) — des demandes que `baseline`
 *   contre lui-même ne rencontre pas ;
 * - `written` : les décisions de la partie 1 entières, pour lire un écart ;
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

/** Ce que `baseline` répond à une offre. */
$baseline = static function ($offer): array {
    $answer = CpuBehaviour::fromName('baseline')->profile()->answer($offer);

    return [$answer->actionId, $answer->decidedBy];
};

/**
 * La partie rejouée par le PHP : ce que chaque siège demandé répond, et ce que `baseline` répondrait aux mêmes demandes.
 */
$replayed = static function (ParityGame $game) use ($baseline): array {
    $state = $game->origin;
    $ranks = [0, 0];
    [$given, $asked] = [[], []];
    while (null === $state->result) {
        $step = $game->referee->advance($state);
        if (null !== $step) {
            $state = $step->state;
            continue;
        }
        $offer = $game->referee->offer($state) ?? throw new LogicException($game->name . ' : rien n\'est demandé.');
        $seat = $offer->request->seat;
        $asked[] = $baseline($offer);
        if (null === $game->declaration) {
            $decision = $asked[count($asked) - 1];
        } else {
            $actionId = (new DeclaredAnswers($game->declaration))->at($seat, $ranks[$seat]);
            $decision = null === $actionId ? null : [$actionId, DeclaredAnswers::DECIDED_BY];
        }
        $given[] = $decision;
        if (null === $decision) {
            break;
        }
        $answer = $game->referee->answer($state, $seat, $decision[0]);
        null !== $answer->fact || throw new LogicException($game->name . ' : ' . $answer->verdict->reason);
        $state = $answer->state;
        ++$ranks[$seat];
    }

    return [$given, $asked];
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

$declared = [];
foreach ([$games->fixtures(), $games->declarations()] as $group) {
    foreach ($group as $game) {
        if (null === $game->declaration) {
            continue; // une partie posée depuis un état : aucun siège n'y répond
        }
        [$given, $asked] = $replayed($game);
        $declared[] = ['name' => $game->name, 'decks' => $slugs($game), 'declared' => $game->declaration->toArray()]
            + $told($given) + ['baseline' => $told($asked)];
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
        'declared' => $declared,
        'written' => $written,
        'refused' => $refused,
    ],
    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
), "\n";

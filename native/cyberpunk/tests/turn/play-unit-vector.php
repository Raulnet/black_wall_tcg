<?php

/*
 * Le vecteur PHP de `play_unit` (cyberpunk E11/3.7) : les verdicts de réponses refusées et le résultat de réponses
 * acceptées à la demande `main_phase`, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le
 * harnais de parité compose une partie mesurée) sur deux états écrits à la main, relu par
 * `native/cyberpunk/tests/play_unit.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/play-unit-vector.php \
 *       > native/cyberpunk/tests/turn/play-unit-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, la Main Phase
 * ouverte : `main` a deux Eddies prêtes (`s0-m02`, `s0-m03`) et la Legend face cachée `s0-l3` prête, soit 3 €$
 * payables ; `broke` n'a que `s0-l3` ; `octant` est `main` dont la première carte de la main est Octant, qui
 * imprime « Play this Unit for -1 €$ for each … » — son coût changée est lu par `ProgramCost::of()`, servi
 * depuis la fiche 3.25. Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(__DIR__ . '/../../../../src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$base = json_decode((string) file_get_contents(__DIR__ . '/../states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$base['seed'] = 7;
$base['turn'] = 3;
$base['phase'] = 'main';
$base['phaseStep'] = null;
$base['request'] = ['seat' => 0, 'kind' => 'main_phase'];
$broke = $base;
$main = $base;
$deck = $main['seats'][0]['zones']['deck'];
$eddies = array_map(static fn (array $card): array => ['state' => 'ready'] + $card, array_splice($deck, 0, 2));
$main['seats'][0]['zones']['deck'] = $deck;
$main['seats'][0]['zones']['eddies'] = array_map(
    static fn (array $card): array => array_merge($card, ['state' => 'ready']),
    $eddies,
);
// Octant en tête de main : « Play this Unit for -1 €$ for each … », le coût changé lu par `ProgramCost::of()`
// (fiche 3.25) — servi depuis elle, rendu par le PHP et comparé à l'octet.
$octant = $main;
$octant['seats'][0]['zones']['hand'][0]['card'] = 'octant';

$cases = [
    'main' => [$main, [
        [1, 'play_unit:s0-m01'],
        [0, 'play_unit'],
        [0, 'play_unit:s0-m01,s0-m04'],
        [0, 'play_unit:s0-m05'],
        [0, 'play_unit:s1-m01'],
        [0, 'play_unit:s0-m19'],
        [0, 'play_unit:s0-m34'],
        [0, 'play_unit:s0-m09'],
        [0, 'play_unit:s0-m01'],
        [0, 'play_unit:s0-m04'],
    ]],
    'broke' => [$broke, [
        [0, 'play_unit:s0-m01'],
    ]],
    'octant' => [$octant, [
        [0, 'play_unit:s0-m01'],
    ]],
];

$out = [];
foreach ($cases as $name => [$payload, $answers]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = ['state' => $json, 'answers' => []];
    foreach ($answers as [$seat, $action]) {
        $answer = $referee->answer($state, $seat, $action);
        $case['answers'][] = null === $answer->fact
            ? ['seat' => $seat, 'action' => $action, 'refusal' => [
                'rule' => $answer->verdict->rule,
                'message' => $answer->verdict->reason,
            ]]
            : ['seat' => $seat, 'action' => $action, 'result' => ParityBodies::answered(
                $answer,
                ParityBodies::json($answer->state->toArray()),
            )];
    }
    $out[$name] = $case;
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

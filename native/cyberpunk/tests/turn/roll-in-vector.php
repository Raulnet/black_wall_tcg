<?php

/*
 * Le vecteur PHP de la Roll In (cyberpunk E11/3.4) : l'offre de `roll_in`, les verdicts de réponses refusées et le
 * résultat d'une réponse acceptée, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais
 * de parité compose une partie mesurée) sur deux états écrits à la main, relu par `native/cyberpunk/tests/roll_in.rs`.
 * Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/roll-in-vector.php \
 *       > native/cyberpunk/tests/turn/roll-in-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), une graine donnée, la pioche faite et la
 * demande `roll_in` ouverte au siège 0. Aucun fichier de `Game/` n'est modifié.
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
$base['randomDraws'] = 11;
$base['phaseStep'] = 'draw';
$base['request'] = ['seat' => 0, 'kind' => 'roll_in'];
$alone = $base;
$alone['seats'][0]['zones']['fixer'] = [['owner' => 0, 'shape' => 'd20', 'value' => 20]];
$alone['seats'][0]['zones']['gig'] = [
    ['owner' => 0, 'shape' => 'd4', 'value' => 3],
    ['owner' => 0, 'shape' => 'd6', 'value' => 5],
];

$cases = [
    'six-dice' => [$base, [
        [1, 'roll_gig:s1-d4'],
        [0, 'roll_gig:s0-d20'],
        [0, 'roll_gig:s1-d4'],
        [0, 'roll_gig:s0-d7'],
        [0, 'roll_gig'],
        [0, 'roll_gig:s0-d4,s0-d6'],
        [0, 'pass_turn'],
        [0, 'nope'],
        [0, 'roll_gig:s0-d12'],
    ]],
    'the-d20-alone' => [$alone, [
        [0, 'roll_gig:s0-d4'],
        [0, 'roll_gig:s0-d20'],
    ]],
];

$out = [];
foreach ($cases as $name => [$payload, $answers]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $offer = $referee->offer($state) ?? throw new \LogicException($name . ' : aucune offre.');
    $case = ['state' => $json, 'offer' => ParityBodies::offer($offer), 'answers' => []];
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

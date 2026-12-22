<?php

/*
 * Le vecteur PHP déclaré des effets persistants (cyberpunk E11/3.25) : les branches que le harnais de parité ne
 * rencontre pas — occurrence nulle, aveu nommé — rendues par le moteur PHP tel qu'il est (`Engine\Referee`, composé
 * comme le harnais compose une partie mesurée) sur des états écrits à la main, relues par
 * `native/cyberpunk/tests/persistent_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/persistent-vector.php \
 *       > native/cyberpunk/tests/persistent-vector.json
 *
 * Chaque cas DISCRIMINE : casser la lecture portée fait changer le rendu. Les états partent du tour 1 suivi
 * (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0. Sept cas :
 *
 * - `johnny-corpo` / `johnny-defender` : `Gestures::winsFight()` (johnny-silverhand-never-stop-fighting, « This Unit
 *   wins all fights against CORPO Units ») contre sandayu-oda-hanako-s-guardian (classifications Arasaka/Corpo) —
 *   l'attaquant puis le défenseur ; powers égales (8 contre 8), le vainqueur ne doit son salut qu'à la lecture ;
 * - `royce-gears` : `PersistentPower::modifiers()` et son « for each » (royce-psycho-on-the-edge, +2 par Gear
 *   équipé) — deux Gears équipés (kiroshi-optics, tetratronic-rippler, 1 de power imprimée chacun) : sans le « for
 *   each », 8 contre 8 font perdre les deux, avec lui royce gagne ;
 * - `riot-toll` : `Persistents::useCost()` et son péage (riot-shield équipé à une Unit du rival, « Rivals must pay
 *   +2 €$ to use {Go Solo} ») — go_solo d'Adam Smasher (9 $€ imprimés) payé 11 ;
 * - `nocturne-minimum` : la branche `minimum` de `useCost()` sur un effet à durée (nocturne-op55-n1, « A friendly
 *   Legend may use {Go Solo} for -2 €, to a minimum of 1$€ », nœud `effects.0.options.2.effects.0` nommant royce) —
 *   go_solo de royce (6 $€ imprimés) payé 4, payable de 5 ;
 * - `adrenaline-held` : `Persistents::had()` (adrenaline-converter, « this Unit has {Adrenaline} ») dont la
 *   condition est TENUE (le rival contrôle 2 Gigs de plus) — l'attaque de l'Unit à Lag est acceptée ;
 * - `we-gotta-live` : la branche « coût fixé » de `ProgramCost::of()` (we-gotta-live-together, « play this Program
 *   for 3$€ », condition « a Rival controls at least 2 more Gigs than you » tenue) — le Program payé 3, payable
 *   de 3.
 *
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(__DIR__ . '/../../../src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$base = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$base['seed'] = 7;
$base['turn'] = 3;
$base['phase'] = 'main';
$base['phaseStep'] = null;

/** Une carte d'un état écrit à la main. */
$card = static fn (string $id, string $slug, int $owner, bool $faceUp, ?string $state, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
/** Un dé d'un état écrit à la main. */
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];
/** Des Eddies prêtes prises dans le deck du siège 0. */
$eddies = static function (array $state, int $count): array {
    $taken = array_splice($state['seats'][0]['zones']['deck'], 0, $count);
    foreach ($taken as &$eddie) {
        $eddie['state'] = 'ready';
        $eddie['faceUp'] = true;
    }
    unset($eddie);
    $state['seats'][0]['zones']['eddies'] = $taken;

    return $state;
};

// ---- Les cas du pas `fight` (avancés par `advance`) ----

$fight = $base;
$fight['request'] = null;
$fight['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'fight', 'chosen' => []];
$fight['seats'][0]['zones']['hand'] = [];
$fight['seats'][1]['zones']['hand'] = [];

// johnny (8) attaquant contre sandayu (8, Arasaka/Corpo) : winsFight() le fait gagner à powers égales.
$johnnyCorpo = $fight;
$johnnyCorpo['seats'][0]['zones']['field'] = [$card('s0-m90', 'johnny-silverhand-never-stop-fighting', 0, true, 'spent')];
$johnnyCorpo['seats'][1]['zones']['field'] = [$card('s1-m90', 'sandayu-oda-hanako-s-guardian', 1, true, 'spent')];

// sandayu (8) attaquant contre johnny (8, défenseur) : winsFight() lu pour le défenseur (le `loses` de Fight::lost()).
$johnnyDefender = $fight;
$johnnyDefender['seats'][0]['zones']['field'] = [$card('s0-m90', 'sandayu-oda-hanako-s-guardian', 0, true, 'spent')];
$johnnyDefender['seats'][1]['zones']['field'] = [$card('s1-m90', 'johnny-silverhand-never-stop-fighting', 1, true, 'spent')];

// royce (6) portant deux Gears d'1 de power : le « for each » ajoute 2 par Gear — 12 contre 8, sans lui 8 contre 8.
$royceGears = $fight;
$royceGears['seats'][0]['zones']['field'] = [
    $card('s0-m90', 'royce-psycho-on-the-edge', 0, true, 'spent'),
    $card('s0-m93', 'kiroshi-optics', 0, true, null, false, 's0-m90'),
    $card('s0-m94', 'tetratronic-rippler', 0, true, null, false, 's0-m90'),
];
$royceGears['seats'][1]['zones']['field'] = [$card('s1-m90', 'rockn-rockerboy', 1, true, 'spent')];

// ---- Les cas de réponses (demande `main_phase` du siège 0) ----

$main = $base;
$main['request'] = ['seat' => 0, 'kind' => 'main_phase'];
$main['seats'][0]['zones']['hand'] = [];
$main['seats'][1]['zones']['hand'] = [];
$main['seats'][0]['zones']['field'] = [];
$main['seats'][1]['zones']['field'] = [];
$main['seats'][0]['zones']['legends'] = [];
$main['seats'][1]['zones']['legends'] = [];
$main['seats'][0]['zones']['gig'] = [];
$main['seats'][1]['zones']['gig'] = [];

// Riot Shield équipé à une Unit du rival : le péage +2 s'applique au go_solo d'Adam Smasher (9 $+2 = 11, payable 11).
$riotToll = $eddies($main, 10);
$riotToll['seats'][0]['zones']['legends'] = [$card('s0-l5', 'adam-smasher-ender-of-legends', 0, true, 'ready')];
$riotToll['seats'][1]['zones']['field'] = [
    $card('s1-m90', 'psycho-squad', 1, true, 'ready'),
    $card('s1-m91', 'riot-shield', 1, true, null, false, 's1-m90'),
];

// L'effet à durée de nocturne-op55-n1 nommant royce : « use {Go Solo} for -2€, to a minimum of 1€ » — 6 $-2 = 4.
$nocturneMinimum = $eddies($main, 4);
$nocturneMinimum['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
$nocturneMinimum['effects']['lasting'][] = [
    'source' => ['id' => 's0-m95', 'card' => 'nocturne-op55-n1', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0.options.2.effects.0', 'cards' => ['s0-l2'], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];

// Adrenaline Converter équipé à Emergency Atlus (Lag), condition TENUE (2 Gigs rivaux contre 0) : {Adrenaline} eu,
// le Lag est levé, l'attaque est acceptée.
$adrenalineHeld = $main;
$adrenalineHeld['seats'][0]['zones']['field'] = [
    $card('s0-m90', 'animals-wrecker', 0, true, 'ready'),
    $card('s0-m91', 'emergency-atlus', 0, true, 'ready', true),
    $card('s0-m92', 'adrenaline-converter', 0, true, null, false, 's0-m91'),
];
$adrenalineHeld['seats'][1]['zones']['field'] = [
    $card('s1-m90', 'rockn-rockerboy', 1, true, 'spent'),
    $card('s1-m91', 'psycho-squad', 1, true, 'ready'),
];
$adrenalineHeld['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3), $die(1, 'd6', 5)];

// we-gotta-live-together en main, condition TENUE (2 Gigs rivaux contre 0) : le coût est FIXÉ à 3, payable de 3.
$weGottaLive = $eddies($main, 3);
$weGottaLive['seats'][0]['zones']['hand'] = [$card('s0-m60', 'we-gotta-live-together', 0, false, null)];
$weGottaLive['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3), $die(1, 'd6', 5)];

$advances = [
    'johnny-corpo' => $johnnyCorpo,
    'johnny-defender' => $johnnyDefender,
    'royce-gears' => $royceGears,
];
$answers = [
    'riot-toll' => [$riotToll, [[0, 'go_solo:s0-l5']]],
    'nocturne-minimum' => [$nocturneMinimum, [[0, 'go_solo:s0-l2']]],
    'adrenaline-held' => [$adrenalineHeld, [[0, 'attack:s0-m91,s1-gig']]],
    'we-gotta-live' => [$weGottaLive, [[0, 'play_program:s0-m60']]],
];

$out = [];
foreach ($advances as $name => $payload) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $out[$name] = [
        'state' => $json,
        'advance' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
}
foreach ($answers as $name => [$payload, $asks]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = ['state' => $json, 'answers' => []];
    foreach ($asks as [$seat, $action]) {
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

<?php

/*
 * Le vecteur PHP du pas `fight` (cyberpunk E11/3.14) : le pas rendu par le moteur PHP tel qu'il est
 * (`Engine\Referee`, composé comme le harnais de parité compose une partie mesurée) sur des états écrits à la main,
 * une attaque au pas `fight` contre une Unit ; relu par `native/cyberpunk/tests/fight.rs`. Il se rejoue dans le
 * conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/fight-vector.php \
 *       > native/cyberpunk/tests/turn/fight-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, phase
 * `main`, personne de demandé, une attaque de `s0-m90` contre `s1-m90` au pas `fight`. `main` : Animals Wrecker
 * `s0-m90` dépensé (12 de power, Mantis Blades `s0-m93` équipé) contre Rockn Rockerboy `s1-m90` dépensé (10, Guts
 * `s1-m92` équipé) — le défenseur perd et est vaincu, ses Gears le suivent. `equal` : deux Psycho Squad (6 contre
 * 6) — les deux perdent et sont vaincus. `zero` : deux Secondhand Bombus (0 contre 0) — les deux perdent et ne sont
 * PAS vaincus (11.4.2.3.2). `legend` : une Legend (Hanako Arasaka, power nulle) défend avec un Gear — vaincue, elle
 * est RETIRÉE DU JEU, son Gear va au trash. `while-fighting` / `while-attacking` : un effet à durée modifie la power
 * de l'attaquant. `floor` : un modificateur négatif plancher la power à zéro — l'attaquant perd et est vaincu.
 * `fought` : un effet borné `next_time_this_turn` nommant l'attaquant finit au combat (`Lasting::fought()`), un non
 * borné reste. `yorinobu-known` : la marque `first_time_each_turn` de yorinobu-arasaka-steel-dragon est DéJÀ connue
 * du tour — la seule branche de la garde `defeat` de partout qui SERT, comparée à l'octet. Les cas marqués
 * `notPorted` sont rendus « non porté » par le Rust, la fiche nommée et le fragment du message épinglé : un perdant
 * qui entend sa défaite (maelstrom-zealots, 3.29), un {DEFEATED} imprimé (screw-lovelorn-fool, 3.29), un lecteur
 * persistant (johnny-silverhand 3.25, meredith-stout contre une Legend 3.25, saburo-arasaka 3.25 — attaquant
 * Arasaka adam-smasher, et saburo-arasaka LUI-MÊME combattant au terrain, review 3.14 —, royce-psycho pendant son
 * tour 3.25), un remplacement (jackie-welles-mama-s-favorite 3.26, deadman-transmitter 3.26, une marque en attente
 * 3.26), un événement `defeat` entendu (yorinobu-arasaka-steel-dragon 3.29, river-ward-detective-on-the-hunt 3.29),
 * un déclencheur créé (reboot-optics 3.29), une interdiction de défaite (muamar-reyes-el-capita-n 3.27), un Gear
 * hérité qui entend la victoire de son porteur (satori-sword-of-saburo 3.29). Seul `PersistentPower::covers()`
 * (comparaison des tags sans casse, correction sabouro tranchée en review 3.14) touche `Game/` sur cette branche,
 * dans son commit dédié.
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
$base['request'] = null;
$base['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'fight', 'chosen' => []];
$card = static fn (int $owner, string $id, string $slug, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$base['seats'][0]['zones']['hand'] = [];
$base['seats'][1]['zones']['hand'] = [];
$base['seats'][0]['zones']['field'] = [
    $card(0, 's0-m90', 'animals-wrecker', 'spent'),
    $card(0, 's0-m93', 'mantis-blades', null, true, false, 's0-m90'),
];
$base['seats'][1]['zones']['field'] = [
    $card(1, 's1-m90', 'rockn-rockerboy', 'spent'),
    $card(1, 's1-m92', 'guts-rebecca-s-carnage', null, true, false, 's1-m90'),
];

$lasting = static fn (string $id, string $slug, int $owner, int $seat, string $zone, array $cards, ?int $amount, string $at, string $duration, ?string $while): array => [
    'source' => ['id' => $id, 'card' => $slug, 'owner' => $owner, 'seat' => $seat, 'zone' => $zone,
        'faceUp' => true, 'power' => null],
    'controller' => $seat, 'line' => 0, 'at' => $at, 'cards' => $cards, 'amount' => $amount,
    'duration' => $duration, 'while' => $while, 'turn' => 3,
];

$main = $base;

$equal = $base;
$equal['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'psycho-squad', 'spent')];
$equal['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'psycho-squad', 'spent')];

$zero = $base;
$zero['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'secondhand-bombus', 'spent')];
$zero['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'secondhand-bombus', 'spent')];

$legend = $base;
$legend['seats'][1]['zones']['field'] = [
    $card(1, 's1-m90', 'hanako-arasaka-daughter-of-the-emperor', 'spent'),
    $card(1, 's1-m93', 'mantis-blades', null, true, false, 's1-m90'),
];

$whileFighting = $base;
$whileFighting['effects']['lasting'][] = $lasting('s0-m95', 'synapse-burnout', 0, 0, 'trash', ['s0-m90'], 2, 'effects.0', 'this_turn', 'while_fighting');

$whileAttacking = $base;
$whileAttacking['effects']['lasting'][] = $lasting('s0-m95', 'synapse-burnout', 0, 0, 'trash', ['s0-m90'], 3, 'effects.0', 'this_turn', 'while_attacking');

$floor = $base;
$floor['effects']['lasting'][] = $lasting('s1-m95', 'floor-it', 1, 1, 'trash', ['s0-m90'], -20, 'effects.0', 'this_turn', null);

$fought = $base;
$fought['effects']['lasting'][] = $lasting('s0-m95', 'emergency-atlus', 0, 0, 'trash', ['s0-m90'], null, 'effects.0.effects.0', 'next_time_this_turn', null);
$fought['effects']['lasting'][] = $lasting('s0-m96', 'emergency-atlus', 0, 0, 'trash', ['s0-m90'], null, 'effects.0', 'next_time_this_turn', null);

$maelstrom = $base;
$maelstrom['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'maelstrom-zealots', 'spent')];

$defeatedTrigger = $base;
$defeatedTrigger['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'screw-lovelorn-fool', 'spent')];

$johnny = $base;
$johnny['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'johnny-silverhand-never-stop-fighting', 'spent')];
$johnny['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'rockn-rockerboy', 'spent')];

$meredithLegend = $base;
$meredithLegend['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'fight', 'chosen' => []];
$meredithLegend['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'v-streetkid', 'spent')];
$meredithLegend['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'meredith-stout-stone-cold-corpo', 'spent')];

$jackie = $base;
$jackie['seats'][1]['zones']['field'][] = $card(1, 's1-m91', 'jackie-welles-mama-s-favorite', 'spent');

$deadman = $base;
$deadman['seats'][1]['zones']['field'][] = $card(1, 's1-m93', 'deadman-transmitter', null, true, false, 's1-m90');

$marks = $base;
$marks['seats'][1]['zones']['legends'][0] = $card(1, 's1-l1', 'jackie-welles-mama-s-favorite', 'ready');
$marks['effects']['replaced'][] = [
    'card' => 's1-l1', 'line' => 1, 'verb' => 'defeat', 'cards' => ['s1-m90'], 'dice' => [], 'applied' => null,
];

$yorinobu = $base;
$yorinobu['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'hanako-arasaka-daughter-of-the-emperor', 'spent')];
$yorinobu['seats'][1]['zones']['deck'][] = $card(1, 's1-m95', 'yorinobu-arasaka-steel-dragon', null, false);

// Review 3.14 : la marque de yorinobu DéJÀ connue du tour — `TurnMark::key()` « carte#ligne@siège:- », le siège lu
// comme `Hearing::listener()` (contrôleur, sinon siège de la zone — la deck n'est pas contrôlée, siège 1). La garde
// ne bloque plus : le pas est SERVU et comparé à l'octet.
$yorinobuKnown = $yorinobu;
$yorinobuKnown['effects']['oncePerTurn'][] = [
    'card' => 'yorinobu-arasaka-steel-dragon', 'line' => 1, 'seat' => 1, 'about' => null, 'turn' => 3,
];

$riverWard = $base;
$riverWard['seats'][1]['zones']['field'][] = $card(1, 's1-m91', 'river-ward-detective-on-the-hunt', 'spent');

$delayed = $base;
$delayed['effects']['delayed'][] = [
    'source' => ['id' => 's1-m95', 'card' => 'reboot-optics', 'owner' => 1, 'seat' => 1, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'timing' => 'next_time_this_turn', 'turn' => 3, 'bound' => [],
];

$muamar = $base;
$muamar['effects']['lasting'][] = $lasting('s1-l1', 'muamar-reyes-el-capita-n', 1, 1, 'legends', ['s1-m90'], null, 'effects.0.options.0.effects.0', 'this_turn', null);

$satori = $base;
$satori['seats'][0]['zones']['field'][] = $card(0, 's0-m94', 'satori-sword-of-saburo', null, true, false, 's0-m90');

$saburo = $base;
// Review 3.14 : un attaquant ARASAKA (adam-smasher, classifications Arasaka/Merc) — la classe de saburo le couvre
// vraiment, contrairement à animals-wrecker (Animal/Ganger) qui ne recevrait pas le +1 dans tous les cas.
$saburo['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'adam-smasher-ender-of-legends', 'spent')];
$saburo['seats'][0]['zones']['legends'][] = $card(0, 's0-l4', 'saburo-arasaka-stubborn-patriarch', 'ready');

// Review 3.14 : saburo LUI-MÊME combattant au terrain, face visible — le trou de la garde `power_class` (le test de
// la classe précédait le filtre des combattants) : « Friendly ARASAKA Units » le couvre lui-même (une Legend du
// terrain est une Unit, 4.2.1).
$saburoFighter = $base;
$saburoFighter['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'saburo-arasaka-stubborn-patriarch', 'spent')];

// Review 3.14 : royce-psycho-on-the-edge combattant face visible pendant le tour de son contrôleur (siège 0, actif)
// — la garde `during_your_turn` sans cas jusqu'ici.
$royce = $base;
$royce['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'royce-psycho-on-the-edge', 'spent')];

// Review 3.14 : chaque cas `notPorted` épingle AUSSI un fragment du message de l'arbitre (le slug de la carte en
// cause), pas seulement le numéro de fiche — six messages distincts nomment la 3.29, trois la 3.26.
$cases = [
    'main' => [$main, null],
    'equal' => [$equal, null],
    'zero' => [$zero, null],
    'legend' => [$legend, null],
    'while-fighting' => [$whileFighting, null],
    'while-attacking' => [$whileAttacking, null],
    'floor' => [$floor, null],
    'fought' => [$fought, null],
    'yorinobu-known' => [$yorinobuKnown, null],
    'maelstrom' => [$maelstrom, '3.29', 'maelstrom-zealots'],
    'defeated-trigger' => [$defeatedTrigger, '3.29', 'screw-lovelorn-fool'],
    'johnny' => [$johnny, '3.25', 'johnny-silverhand-never-stop-fighting'],
    'meredith-legend' => [$meredithLegend, '3.25', 'meredith-stout-stone-cold-corpo'],
    'jackie' => [$jackie, '3.26', 'jackie-welles-mama-s-favorite'],
    'deadman' => [$deadman, '3.26', 'deadman-transmitter'],
    'marks' => [$marks, '3.26', 'Fight::resumed()'],
    'yorinobu' => [$yorinobu, '3.29', 'yorinobu-arasaka-steel-dragon'],
    'river-ward' => [$riverWard, '3.29', 'river-ward-detective-on-the-hunt'],
    'delayed' => [$delayed, '3.29', 'reboot-optics'],
    'muamar' => [$muamar, '3.27', 'muamar-reyes-el-capita-n'],
    'satori' => [$satori, '3.29', 'satori-sword-of-saburo'],
    'saburo' => [$saburo, '3.25', 'saburo-arasaka-stubborn-patriarch'],
    'saburo-fighter' => [$saburoFighter, '3.25', 'saburo-arasaka-stubborn-patriarch'],
    'royce' => [$royce, '3.25', 'royce-psycho-on-the-edge'],
];

$out = [];
foreach ($cases as $name => $parts) {
    [$payload, $notPorted] = $parts;
    $fragment = $parts[2] ?? null;
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $case = [
        'state' => $json,
        'advance' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
    if (null !== $notPorted) {
        $case['notPorted'] = $notPorted;
        $case['fragment'] = $fragment;
    }
    $out[$name] = $case;
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

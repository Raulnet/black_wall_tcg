<?php

/*
 * Le vecteur PHP des événements entendus (cyberpunk E11/3.29) : ce que le moteur PHP rend (`Engine\Referee`, composé
 * comme le harnais de parité) sur des états écrits à la main pour les chemins que les 90 parties rejouées ne
 * rencontrent pas — occurrence nulle au harnais, aveu nommé que ce vecteur couvre. Relu par
 * `native/cyberpunk/tests/events_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/events-vector.php \
 *       > native/cyberpunk/tests/events-vector.json
 *
 * Les pas de fin et de début de tour : `end_of_turn_effects` sans rien dû, `end_of_turn_triggers` par un moment
 * (« At the end of your turn », maxtac-squadron) ou un déclencheur créé dû (reboot-optics, `fired`), le déclencheur
 * du Rival non dû, `expired` et `lapsed` à `end_of_turn_effects`, `start_of_turn_effects` par un moment
 * (hanako-arasaka) et un effet « until your next turn » qui finit (`expired`), et le tour 1 sans rien dû aux pas de
 * début (`start-first-turn-nothing-due`) comme de fin (`end-first-turn-nothing-due`,
 * `end-first-turn-triggers-passed`).
 *
 * Les réponses : l'attaque dont le {ATTACK} se pend (pepe-najarro), celui d'un Gear hérité (kiroshi-optics), la
 * dépense entendue avec sa marque `first_time_each_turn` (rita-wheeler), la marque déjà connue, « When a friendly
 * ARASAKA Unit attacks » rencontrée (yorinobu-arasaka-embracing-destruction, attaquant Arasaka) et non rencontrée
 * (Rival), le Gear equipped à l'attaquant qui entend sa dépense (zetatech-faceplate), le {Play} de MaxTac AV, le
 * {Play} d'une Unit bleue entendu par Jackie Welles de la main (marque seule), du terrain (marque et pendant) et
 * face cachée au Legends area du siège qui joue (marque seule), un Gear bleu équipé entendu par elle, la Legend
 * dépensée entendue par un Gear equipped (zetatech-faceplate), le jet entendu par Kerry Eurodyne (`roll_in` puis
 * `roll`) et le jet du Rival qu'elle n'entend pas, l'usage de {Blocker} entendu par
 * goro-takemura-vengeful-bodyguard (même siège, sa ligne se pend) et non entendu (Rival). Un refus y est épinglé
 * pour la forme.
 *
 * Le cas `attack-pepe-saburo` épingle ce que le PHP sert et que le Rust rend « non porté » en nommant la fiche 3.25 :
 * saburo-arasaka en jeu, la Power de la source de l'effet pendant que pepe-najarro fait pendant la lirait modifiée.
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(dirname(__DIR__, 3) . '/src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$referee = static fn (GameState $state): Referee => Referee::for($state, null, $cards, $cards->abilities());

/** L'état d'un cas d'un vecteur suivi, pour réutiliser ses bases sans les réécrire. */
$base = static function (string $vector, string $case): array {
    $doc = json_decode((string) file_get_contents(__DIR__ . "/turn/$vector.json"), true, 512, JSON_THROW_ON_ERROR);

    return json_decode($doc[$case]['state'], true, 512, JSON_THROW_ON_ERROR);
};

$card = static fn (string $id, string $slug, int $owner, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];

$out = ['advance' => [], 'answer' => []];

$advance = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $step = $referee($state)->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $out['advance'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};

$answer = static function (string $name, array $payload, int $seat, string $action, ?string $notPorted = null) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $answer = $referee($state)->answer($state, $seat, $action);
    $entry = ['state' => ParityBodies::json($state->toArray()), 'seat' => $seat, 'action' => $action];
    if (null !== $answer->fact) {
        $entry['result'] = ParityBodies::answered($answer, ParityBodies::json($answer->state->toArray()));
    } else {
        $entry['refusal'] = ['rule' => $answer->verdict->rule, 'reason' => $answer->verdict->reason];
    }
    if (null !== $notPorted) {
        $entry['notPorted'] = $notPorted;
    }
    $out['answer'][$name] = $entry;
};

// — Les pas de fin et de début de tour —

$setup = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$end = $setup;
$end['seed'] = 7;
$end['turn'] = 3;
$end['activeSeat'] = 0;
$end['phase'] = 'end';
$end['phaseStep'] = null;
$end['request'] = null;
$end['attack'] = null;
foreach ($end['seats'] as &$seat) {
    $seat['zones']['field'] = [];
    $seat['zones']['legends'] = [];
}
unset($seat);

// Rien dû : le pas va droit à `end_of_turn_effects`, `revealed` vide.
$advance('end-nothing-due', $end);

// Un moment « At the end of your turn » (maxtac-squadron L0, exécutée) : le pas `end_of_turn_triggers` est pris.
$moment = $end;
$moment['seats'][0]['zones']['field'] = [$card('s0-m90', 'maxtac-squadron', 0, 'ready')];
$advance('end-moment', $moment);

// Un déclencheur créé dû « at the end of this tour » (reboot-optics) : `revealed.fired`.
$fired = $end;
$fired['effects']['delayed'] = [[
    'source' => ['id' => 's0-m95', 'card' => 'reboot-optics', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'timing' => 'end_of_this_turn', 'turn' => 3, 'bound' => [],
]];
$advance('end-fired', $fired);

// Le même déclencheurcontrolled par le Rival : pas dû à la fin du tour du siège 0 — droit à `end_of_turn_effects`.
$rival = $fired;
$rival['effects']['delayed'][0]['timing'] = 'end_of_your_turn';
$rival['effects']['delayed'][0]['controller'] = 1;
$advance('end-fired-rival', $rival);

// `end_of_turn_effects` : un effet « this turn » qui finit (`expired`) et un déclencheur « the next time … this
// turn » créé ce tour, dont le moment ne peut plus venir (`lapsed`).
$effects = $end;
$effects['phaseStep'] = 'end_of_turn_triggers';
$effects['effects']['lasting'] = [[
    'source' => ['id' => 's0-m95', 'card' => 'el-sombrero-n-la-venganza-lenta', 'owner' => 0, 'seat' => 0,
        'zone' => 'trash', 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-m90'], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
]];
$effects['effects']['delayed'] = [[
    'source' => ['id' => 's0-m96', 'card' => 'cyberpsychosis', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'timing' => 'next_time_this_turn', 'turn' => 3, 'bound' => [],
]];
$advance('end-expired-lapsed', $effects);

// Le début de tour : un moment « At the start of your turn » (hanako-arasaka L1, exécutée) pend.
$start = $setup;
$start['seed'] = 7;
$start['turn'] = 3;
$start['activeSeat'] = 0;
$start['phase'] = 'start';
$start['phaseStep'] = 'check_seven_gigs';
$start['request'] = null;
$start['attack'] = null;
foreach ($start['seats'] as &$seat) {
    $seat['zones']['field'] = [];
    $seat['zones']['legends'] = [];
}
unset($seat);
$startMoment = $start;
$startMoment['seats'][0]['zones']['field'] = [$card('s0-m90', 'hanako-arasaka-daughter-of-the-emperor', 0, 'ready')];
$advance('start-moment', $startMoment);

// Un effet « until your next turn » créé au tour précédent finit au début du tour de son contrôleur (`expired`).
$startExpired = $start;
$startExpired['seats'][0]['zones']['field'] = [$card('s0-m90', 'animals-wrecker', 0, 'ready')];
$startExpired['effects']['lasting'] = [[
    'source' => ['id' => 's0-m95', 'card' => 'el-sombrero-n-la-venganza-lenta', 'owner' => 0, 'seat' => 0,
        'zone' => 'trash', 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-m90'], 'amount' => 1,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 2,
]];
$advance('start-expired', $startExpired);

// Le tour 1 qui commence, `check_seven_gigs` pris, rien dû au pas d'effets : `start_of_turn_effects` n'y change
// que `phaseStep` (les Legends sont face cachée, elles n'entendent rien — FAQ A178).
$firstStart = $setup;
$firstStart['seed'] = 7;
$firstStart['phaseStep'] = 'check_seven_gigs';
$advance('start-first-turn-nothing-due', $firstStart);

// La phase `end` du tour 1 sans rien dû : le pas va droit à `end_of_turn_effects`, `revealed` vide.
$firstEnd = $setup;
$firstEnd['seed'] = 7;
$firstEnd['phase'] = 'end';
$advance('end-first-turn-nothing-due', $firstEnd);

// Le pas `end_of_turn_triggers` déjà pris, rien dû non plus : c'est `end_of_turn_effects` qui suit.
$triggersPassed = $firstEnd;
$triggersPassed['phaseStep'] = 'end_of_turn_triggers';
$advance('end-first-turn-triggers-passed', $triggersPassed);

// — Les réponses : l'attaque et ce qu'elle entend —

$attackMain = $base('attack-vector', 'main');

$pepe = $attackMain;
$pepe['seats'][0]['zones']['field'][0]['card'] = 'pepe-najarro-working-doubles';
$answer('attack-pepe', $pepe, 0, 'attack:s0-m90,s1-gig');
// Un refus, pour la forme.
$answer('attack-refused', $pepe, 0, 'attack:s0-m99,s1-gig');

$kiroshi = $attackMain;
$kiroshi['seats'][0]['zones']['field'][1]['card'] = 'kiroshi-optics';
$answer('attack-kiroshi', $kiroshi, 0, 'attack:s0-m90,s1-gig');

$rita = $attackMain;
$rita['seats'][0]['zones']['field'][0]['card'] = 'rita-wheeler-no-stupid-questions';
$answer('attack-rita', $rita, 0, 'attack:s0-m90,s1-gig');

$yorinobuFriendly = $attackMain;
$yorinobuFriendly['seats'][0]['zones']['field'][0]['card'] = 'augmented-negotiators';
$yorinobuFriendly['seats'][0]['zones']['field'][] = $card('s0-m96', 'yorinobu-arasaka-embracing-destruction', 0, 'ready');
$answer('attack-yorinobu-friendly', $yorinobuFriendly, 0, 'attack:s0-m90,s1-gig');

$yorinobuRival = $attackMain;
$yorinobuRival['seats'][1]['zones']['field'][] = $card('s1-m96', 'yorinobu-arasaka-embracing-destruction', 1, 'ready');
$answer('attack-yorinobu-rival', $yorinobuRival, 0, 'attack:s0-m90,s1-gig');

// saburo-arasaka en jeu : le PHP sert (il lit la Power modifiée) ; le Rust rend « non porté » (fiche 3.25).
$saburo = $pepe;
$saburo['seats'][1]['zones']['legends'][] = $card('s1-l9', 'saburo-arasaka-stubborn-patriarch', 1, 'ready');
$answer('attack-pepe-saburo', $saburo, 0, 'attack:s0-m90,s1-gig', '3.25');

// — Les réponses : jouer une Unit et ce qu'on entend —

$playMain = $base('play-unit-vector', 'main');

// Jackie Welles dans la main : la marque s'écrit de partout, rien ne pend (elle n'est pas en jeu).
$jackieHand = $playMain;
$jackieHand['seats'][0]['zones']['hand'][0] = $card('s0-m01', 'jacked-in-voodoo-boy', 0, null, false);
$jackieHand['seats'][0]['zones']['hand'][] = $card('s0-m60', 'jackie-welles-pour-one-out-for-me', 0, null, false);
$answer('play-jackie-hand', $jackieHand, 0, 'play_unit:s0-m01');

// Jackie Welles au terrain, face visible : la marque ET la ligne pend. Une seule copie d'elle, au terrain.
$jackieField = $jackieHand;
$jackieField['seats'][0]['zones']['hand'] = array_values(array_filter(
    $jackieField['seats'][0]['zones']['hand'],
    static fn (array $one): bool => 's0-m60' !== $one['id'],
));
$jackieField['seats'][0]['zones']['field'] = [$card('s0-m60', 'jackie-welles-pour-one-out-for-me', 0, 'ready')];
$answer('play-jackie-field', $jackieField, 0, 'play_unit:s0-m01');

// Un Gear equipped à une Legend qui paie entend qu'elle est dépensée (zetatech-faceplate, ligne héritée).
$geared = $playMain;
$geared['seats'][0]['zones']['legends'][] = $card('s0-m90', 'zetatech-faceplate', 0, null, true, false, 's0-l3');
$answer('play-gear-heard-spent', $geared, 0, 'play_unit:s0-m04');

// — Les réponses : le jet et ce qu'on entend —

$rollMain = $base('roll-in-vector', 'six-dice');

$kerry = $rollMain;
foreach ($kerry['seats'][0]['zones']['legends'] as &$legend) {
    if ($legend['card'] === 'kerry-eurodyne-axe-attitude-audience') {
        $legend['faceUp'] = true;
    }
}
unset($legend);
$answer('roll-kerry', $kerry, 0, 'roll_gig:s0-d4');

// Kerry au siège Rival : « When you roll in » n'entend que les jets de son siège.
$kerryRival = $rollMain;
$kerryCard = null;
foreach ($kerryRival['seats'][0]['zones']['legends'] as $index => $legend) {
    if ($legend['card'] === 'kerry-eurodyne-axe-attitude-audience') {
        $kerryCard = $legend;
        unset($kerryRival['seats'][0]['zones']['legends'][$index]);
    }
}
$kerryRival['seats'][0]['zones']['legends'] = array_values($kerryRival['seats'][0]['zones']['legends']);
$kerryCard['faceUp'] = true;
$kerryCard['id'] = 's1-l9';
$kerryCard['owner'] = 1;
$kerryRival['seats'][1]['zones']['legends'][] = $kerryCard;
$answer('roll-kerry-rival', $kerryRival, 0, 'roll_gig:s0-d4');

// — Les réponses : bloquer et ce qu'on entend —

$reactMain = $base('react-vector', 'main');

$goro = $reactMain;
$goro['seats'][1]['zones']['field'][] = $card('s1-m98', 'goro-takemura-vengeful-bodyguard', 1, 'ready');
$answer('block-goro', $goro, 1, 'block:s1-m95');

$goroRival = $reactMain;
$goroRival['seats'][0]['zones']['field'][] = $card('s0-m96', 'goro-takemura-vengeful-bodyguard', 0, 'ready');
$answer('block-goro-rival', $goroRival, 1, 'block:s1-m95');

// — Les réponses : ce que d'autres gestes entendent —

// Un Gear equipped à l'attaquant entend « this Unit or Legend is spent » (zetatech-faceplate, ligne héritée) :
// la dépense de l'attaquant pour déclarer l'attaque est entendue.
$gearAttacker = $attackMain;
$gearAttacker['seats'][0]['zones']['field'][1]['card'] = 'zetatech-faceplate';
$answer('attack-gear-heard-spent', $gearAttacker, 0, 'attack:s0-m90,s1-gig');

// Le {Play} de MaxTac AV, payable en entier avec trois Eddies de plus.
$maxtac = $playMain;
foreach (['s0-m90', 's0-m91', 's0-m92'] as $index => $id) {
    array_splice($maxtac['seats'][0]['zones']['eddies'], $index, 0, [$card($id, 'corpo-security', 0, 'ready', false)]);
}
$answer('play-maxtac-av', $maxtac, 0, 'play_unit:s0-m09');

// Jackie Welles face cachée au Legends area du siège 1 : « The first time you play a Blue Unit or Blue Gear each
// turn » y lit le jeu d'une Unit bleue (Jacked-In Voodoo Boy) — la marque s'écrit de partout, rien ne pend (elle
// n'est pas en jeu, FAQ A178).
$jackieDown = $playMain;
$jackieDown['activeSeat'] = 1;
$jackieDown['request'] = ['seat' => 1, 'kind' => 'main_phase'];
$jackieDown['seats'][1]['zones']['eddies'] = [$card('s1-m90', 'corpo-security', 1, 'ready', false)];
$answer('play-jackie-face-down', $jackieDown, 1, 'play_unit:s1-m01');

// Un Gear bleu équipé (Tetratronic Rippler) entendu par la même Jackie face cachée : la marque s'écrit, rien ne
// pend. Le porteur `s1-l1` est redressé face visible pour que l'équipement soit legal.
$gearJackie = $base('play-gear-vector', 'main');
$gearJackie['activeSeat'] = 1;
$gearJackie['request'] = ['seat' => 1, 'kind' => 'main_phase'];
$gearJackie['seats'][1]['zones']['legends'][0]['faceUp'] = true;
$gearJackie['seats'][1]['zones']['eddies'] = [$card('s1-m90', 'corpo-security', 1, 'ready', false)];
$gearJackie['seats'][1]['zones']['hand'][0]['card'] = 'tetratronic-rippler';
$answer('play-gear-jackie', $gearJackie, 1, 'play_gear:s1-m01,s1-l1');

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

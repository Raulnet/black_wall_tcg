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
 * dépensée pour payer entendue par un Gear equipped (zetatech-faceplate), une Unit jouée (`play-unit-heard-spent`)
 * comme un Gear (`play-gear-heard-spent`), le jet entendu par Kerry Eurodyne (`roll_in` puis `roll`) et le jet du
 * Rival qu'elle n'entend pas, l'usage de {Blocker} entendu par
 * goro-takemura-vengeful-bodyguard (même siège, sa ligne se pend) et non entendu (Rival). Un refus y est épinglé
 * pour la forme.
 *
 * Le cas `attack-pepe-saburo` épingle ce que le PHP sert et que le Rust rend « non porté » en nommant la fiche 3.25 :
 * saburo-arasaka en jeu, la Power de la source de l'effet pendant que pepe-najarro fait pendant la lirait modifiée.
 * Le cas `play-gear-inherited-skipped` épingle le canal `skipped` non vide : le PHP sert le jeu de Zhuo: Maine's
 * Answer (seul Gear à ligne héritée non exécutée) et nomme la ligne sautée (`genre: equip`, 11.9.4) ; le Rust rend
 * « non porté » en nommant la fiche 3.25 (la garde de la 3.8 sur ce seul jeu).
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

// — Les déclencheurs créés entendus (Awaited::heard) —

$fightMain = $base('fight-vector', 'main');
$bound = static fn (string $at, array $cards): array => [
    'at' => $at, 'cards' => $cards, 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null,
];
$delayedSource = static fn (string $id, string $slug, int $owner, int $seat): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'seat' => $seat, 'zone' => 'trash',
    'faceUp' => true, 'power' => null,
];

// Un déclencheur créé dont l'acteur attendu est LIÉ rencontre l'événement `fight` qu'il attend (reboot-optics,
// « The next time a rival Unit fights this turn ») : il pend (Awaited::met), lie la cible au nœud et quitte
// effects.delayed — il ne tire qu'une fois.
$awaitedMet = $fightMain;
$awaitedMet['effects']['delayed'] = [[
    'source' => $delayedSource('s1-m95', 'reboot-optics', 1, 1),
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'timing' => 'next_time_this_turn', 'turn' => 3,
    'bound' => [$bound('effects.0.trigger.event.actor', ['s0-m90'])],
]];
$advance('fight-awaited-met', $awaitedMet);

// La marge « wins a fight by 3+ power » (appetite-for-destruction) ATTEINTE : 12 contre 6, l'écart 6 >= 3 — le
// déclencheur créé pend et part.
$marginMet = $fightMain;
$marginMet['seats'][1]['zones']['field'] = [
    ['id' => 's1-m90', 'card' => 'psycho-squad', 'owner' => 1, 'faceUp' => true, 'state' => 'spent',
        'lag' => false, 'equippedTo' => null],
];
$marginMet['effects']['delayed'] = [[
    'source' => $delayedSource('s0-m95', 'appetite-for-destruction', 0, 0),
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'timing' => 'next_time_this_turn', 'turn' => 3,
    'bound' => [$bound('effects.0.trigger.event.actor', ['s0-m90'])],
]];
$advance('fight-awaited-margin-met', $marginMet);

// La même marge NON atteinte : 12 contre 10, l'écart 2 < 3 — rien ne pend, le déclencheur créé reste.
$marginMissed = $fightMain;
$marginMissed['effects']['delayed'] = [[
    'source' => $delayedSource('s0-m95', 'appetite-for-destruction', 0, 0),
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'timing' => 'next_time_this_turn', 'turn' => 3,
    'bound' => [$bound('effects.0.trigger.event.actor', ['s0-m90'])],
]];
$advance('fight-awaited-margin-missed', $marginMissed);

// La marque « since: resolution » (cyberpsychosis, « that Unit steals or fights » depuis la résolution) :
// l'événement `fight` fait par la pièce liée à effects.0.target écrit la marque que la condition lira au tir.
$awaitedMark = $fightMain;
$awaitedMark['effects']['delayed'] = [[
    'source' => $delayedSource('s0-m97', 'cyberpsychosis', 0, 0),
    'controller' => 0, 'line' => 0, 'at' => 'effects.1', 'timing' => 'end_of_this_turn', 'turn' => 3,
    'bound' => [$bound('effects.0.target', ['s0-m90'])],
]];
$advance('fight-awaited-mark', $awaitedMark);

// Un Gear à {DEFEATED} equipped à l'Unit vaincue (the-relic-experimental-biochip) : vaincu avec son porteur, il
// pend avec la liaison `equippedTo` au déclencheur (E8/2.23.5, 11.6.3), contrôleur et power lus d'avant.
$defeatedEquipped = $fightMain;
$defeatedEquipped['seats'][1]['zones']['field'] = [
    ['id' => 's1-m90', 'card' => 'psycho-squad', 'owner' => 1, 'faceUp' => true, 'state' => 'spent',
        'lag' => false, 'equippedTo' => null],
    ['id' => 's1-m93', 'card' => 'the-relic-experimental-biochip', 'owner' => 1, 'faceUp' => true, 'state' => null,
        'lag' => false, 'equippedTo' => 's1-m90'],
];
$advance('fight-defeated-equipped', $defeatedEquipped);

// Le quantifieur `another` s'exclut lui-même : rogue-amendiares-queen-of-the-afterlife VOLLE (seule copie en
// jeu, acteur de l'événement `steal`) — « The first time another friendly Unit steals… » ne l'entend pas,
// bien que le filtre de power soit tenu (valeur 3 < sa power 4) : rien ne s'écrit, rien ne pend.
$rogueSelf = $base('steal-vector', 'rogue-filter-met');
$rogueSelf['seats'][0]['zones']['field'] = [[
    'id' => 's0-m90', 'card' => 'rogue-amendiares-queen-of-the-afterlife', 'owner' => 0, 'faceUp' => true,
    'state' => 'spent', 'lag' => false, 'equippedTo' => null,
]];
$rogueSelf['seats'][1]['zones']['gig'][0]['value'] = 3;
$advance('steal-rogue-self-served', $rogueSelf);

// — Les échéances des déclencheurs créés (Delayed) et des effets à durée (Lasting::ended) —

// « At the end of your turn » DÛ au sien (dying-night-v-s-pistol, contrôleur le siège actif) : le pas
// `end_of_turn_triggers` le tire (`revealed.fired`).
$yourTurnFired = $end;
$yourTurnFired['effects']['delayed'] = [[
    'source' => $delayedSource('s0-m95', 'dying-night-v-s-pistol', 0, 0),
    'controller' => 0, 'line' => 1, 'at' => 'effects.1', 'timing' => 'end_of_your_turn', 'turn' => 3, 'bound' => [],
]];
$advance('end-your-turn-fired', $yourTurnFired);

// « At the end of this turn » créé un AUTRE tour (turn 2, nous sommes au tour 3) : pas dû, le pas va droit à
// `end_of_turn_effects` qui le lapse (`revealed.lapsed`).
$thisTurnPassed = $end;
$thisTurnPassed['effects']['delayed'] = [[
    'source' => $delayedSource('s0-m95', 'reboot-optics', 0, 0),
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'timing' => 'end_of_this_turn', 'turn' => 2, 'bound' => [],
]];
$advance('end-this-turn-passed', $thisTurnPassed);

// « At the end of your turn » du Rival qui EXPIRE : créé au tour 3 pour le siège 1, nous sommes au tour 5 —
// son moment est passé deux tours, `end_of_turn_effects` le lapse.
$yourTurnLapsed = $end;
$yourTurnLapsed['turn'] = 5;
$yourTurnLapsed['phaseStep'] = 'end_of_turn_triggers';
$yourTurnLapsed['effects']['delayed'] = [[
    'source' => $delayedSource('s1-m95', 'dying-night-v-s-pistol', 1, 1),
    'controller' => 1, 'line' => 1, 'at' => 'effects.1', 'timing' => 'end_of_your_turn', 'turn' => 3, 'bound' => [],
]];
$advance('end-your-turn-lapsed', $yourTurnLapsed);

// Une liste MÊLÉE d'effets à durée à `end_of_turn_effects` : `this_turn`, `turn_played`, `next_time_this_turn`
// et un `next_turn` commencé avant finissent (`revealed.expired`, dans l'ordre) ; un `next_turn` commencé ce
// tour et un « until your next turn » restent. La carte nommée (`s0-m90`) est au terrain : sans elle,
// `Lasting::kept()` purgerait les effets qui la nomment après le pas.
$lastingMelee = $end;
$lastingMelee['phaseStep'] = 'end_of_turn_triggers';
$lastingMelee['seats'][0]['zones']['field'] = [$card('s0-m90', 'animals-wrecker', 0, 'ready')];
$lasting = static fn (string $id, string $slug, string $duration, int $turn, int $controller = 0): array => [
    'source' => ['id' => $id, 'card' => $slug, 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => $controller, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-m90'], 'amount' => null,
    'duration' => $duration, 'while' => null, 'turn' => $turn,
];
$lastingMelee['effects']['lasting'] = [
    $lasting('s0-m91', 'synapse-burnout', 'this_turn', 3),
    $lasting('s0-m92', 'synapse-burnout', 'turn_played', 3),
    $lasting('s0-m93', 'emergency-atlus', 'next_time_this_turn', 3),
    $lasting('s0-m94', 'emergency-atlus', 'next_turn', 2),
    $lasting('s0-m95', 'emergency-atlus', 'next_turn', 3),
    $lasting('s0-m96', 'el-sombrero-n-la-venganza-lenta', 'until_your_next_turn', 2),
];
$advance('end-lasting-melee', $lastingMelee);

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

// Le même Kiroshi Optics equipped à `s0-m90`, mais c'est Psycho Squad `s0-m92` qui attaque : le {ATTACK} d'un Gear
// equipped n'entend que l'attaque de son porteur — rien n'est entendu, rien ne pend.
$kiroshiOther = $kiroshi;
$kiroshiOther['seats'][0]['zones']['field'][3]['state'] = 'ready';
$answer('attack-kiroshi-other', $kiroshiOther, 0, 'attack:s0-m92,s1-gig');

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

// Une Legend au terrain est une Unit (4.2.1, 4.5) : saburo-arasaka ATTAQUANT est entendu par
// yorinobu-arasaka-embracing-destruction (« The first time a friendly ARASAKA Unit attacks each turn », types
// `unit`, tag ARASAKA) — la marque `first_time_each_turn` s'écrit et la ligne pend.
$legendAttack = $base('attack-vector', 'main');
$legendAttack['seats'][0]['zones']['field'][0] = [
    'id' => 's0-m90', 'card' => 'saburo-arasaka-stubborn-patriarch', 'owner' => 0, 'faceUp' => true,
    'state' => 'ready', 'lag' => false, 'equippedTo' => null,
];
$legendAttack['seats'][0]['zones']['field'][] = $card('s0-m96', 'yorinobu-arasaka-embracing-destruction', 0, 'ready');
$answer('attack-legend-heard', $legendAttack, 0, 'attack:s0-m90,s1-gig');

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

// Un Gear equipped à une Legend qui paie entend qu'elle est dépensée (zetatech-faceplate, ligne héritée) —
// une Unit jouée (play_unit), la Legend `s0-l3` dépensée pour payer entendue.
$geared = $playMain;
$geared['seats'][0]['zones']['legends'][] = $card('s0-m90', 'zetatech-faceplate', 0, null, true, false, 's0-l3');
$answer('play-unit-heard-spent', $geared, 0, 'play_unit:s0-m04');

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

// La même Zetatech Faceplate equipped à `s0-m90`, mais c'est Psycho Squad `s0-m92` qui attaque : « this Unit or
// Legend is spent » ne désigne que le porteur — rien n'est entendu, rien ne pend.
$gearOther = $gearAttacker;
$gearOther['seats'][0]['zones']['field'][3]['state'] = 'ready';
$answer('attack-gear-other', $gearOther, 0, 'attack:s0-m92,s1-gig');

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

// Le même état avec un Gear ROUGE en main (Mantis Blades, `s1-m02`) : Jackie n'entend que les Units et Gears
// BLEUS — rien ne s'écrit, rien ne pend.
$gearJackieRed = $gearJackie;
$gearJackieRed['seats'][1]['zones']['hand'][1]['card'] = 'mantis-blades';
$answer('play-gear-jackie-red', $gearJackieRed, 1, 'play_gear:s1-m02,s1-l1');

// Le même Gear equipped à une Legend qui paie, mais un Gear joué (play_gear) : Deadman Transmitter (3 €$), la
// Legend `s0-l3` dépensée pour payer entendue par la zetatech-faceplate qui lui est equipped.
$gearSpent = $base('play-gear-vector', 'main');
$gearSpent['seats'][0]['zones']['legends'][] = $card('s0-m80', 'zetatech-faceplate', 0, null, true, false, 's0-l3');
$answer('play-gear-heard-spent', $gearSpent, 0, 'play_gear:s0-m92,s0-m90');

// Le canal `skipped` non vide, rendu par le PHP : Zhuo: Maine's Answer, le seul Gear de l'export dont une ligne
// héritée (`persistent`, `bearer.by: equipped_card`) n'est pas exécutée (unparsed). Le PHP sert le jeu, paie et
// équipe, et nomme la ligne sautée — `skipped: [{card, printed, genre: equip, rule: 11.9.4}]` (`PlayACard::skipped()`,
// `Persistents::inheritsUnexecuted()`). Le Rust rend « non porté » en nommant la fiche 3.25 (la garde de la 3.8
// sur ce seul jeu) : le cas épingle ce que le PHP sert et que le Rust refuse, refus compris. Un Eddie prêt de
// plus (`s0-m96`) rend les 4 €$ du Gear payables.
$gearZhuo = $base('play-gear-vector', 'main');
$gearZhuo['seats'][0]['zones']['hand'][0]['id'] = 's0-m95';
$gearZhuo['seats'][0]['zones']['hand'][0]['card'] = 'zhuo-maine-s-answer';
$gearZhuo['seats'][0]['zones']['eddies'][] = $card('s0-m96', 'corpo-security', 0, 'ready', false);
$answer('play-gear-inherited-skipped', $gearZhuo, 0, 'play_gear:s0-m95,s0-m90', '3.25');

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

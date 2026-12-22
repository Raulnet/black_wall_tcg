<?php

/*
 * Le vecteur PHP des verbes de choix et de permission (cyberpunk E11/3.24) : les quatre gestionnaires de
 * la fiche — `ChooseHandler` (`choose`), `UseHandler` (`use`), `IgnoreHandler` (`ignore`) et
 * `RestrictionHandler` (le gestionnaire que la modalité choisit, qui ÉCRIT la restriction) — rendus par le
 * moteur PHP tel qu'il est sur des états écrits à la main, relus par
 * `native/cyberpunk/tests/choice_verbs_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/choice-verbs-vector.php \
 *       > native/cyberpunk/tests/choice-verbs-vector.json
 *
 * Les cas servis comparent les octets du pas `resolve_instruction` (l'état moved, le revealed dans
 * l'ordre des clefs du PHP). Ils couvrent les branches que le harnais de parité ne rencontre JAMAIS —
 * zéro occurrence, l'aveu nommé que ce vecteur couvre : le verbe `choose` entier (le harnais n'a aucune
 * occurrence, ses demandes et réponses sont prouvées par le vecteur `effects`), le verbe `use` entier,
 * la forme « classe » de la restriction (« rival Units can't steal… », aucune carte nommée), la
 * permission bornée au prochain attack (`bound`, ADR 0543), la défaite épargnée (`spares`, ADR 0702),
 * la restriction passive (« can't be defeated », son rôle est la cible), la durée `turn_played`, et les
 * branches vides (aucune pièce désignée, aucun dé entendu, aucune option lisible).
 *
 * Les branches que le harnais rencontre y sont épinglées aussi, pour que chaque cas DISCRIMINE : la
 * restriction désignée (« a rival Unit can't attack… »), reprise (« It can't ready… ») et le filtre
 * d'`ignore` (même propriétaire et même forme). Les liaisons (`done`) sont écrites à la main, comme les
 * états. Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$plugin = dirname(__DIR__, 3) . '/src/Plugin/CyberpunkTCG';
$cards = AbilityCharacteristics::inPlugin($plugin, SetupCampaign::CORPUS);
$referee = static fn (GameState $state): Referee => Referee::for($state, null, $cards, $cards->abilities());

$base = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);

// Une Main Phase au tour 3, sans demande ni attaque, sous la graine 7.
$main = $base;
$main['seed'] = 7;
$main['randomDraws'] = 0;
$main['turn'] = 3;
$main['phase'] = 'main';
$main['phaseStep'] = null;
$main['request'] = null;
$main['attack'] = null;

// Une carte du terrain ou du Legends area : orientation, face, porteur.
$instance = static fn (string $id, string $slug, int $owner, ?string $state = 'ready', bool $faceUp = true, ?string $equippedTo = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => false, 'equippedTo' => $equippedTo,
];
// Une carte cachée qui n'a pas d'orientation : main, deck, trash.
$hidden = static fn (string $id, string $slug, int $owner): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null,
];
$source = static fn (string $id, string $slug, int $seat = 0, ?string $zone = 'field', ?int $power = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $seat, 'seat' => $seat, 'zone' => $zone, 'faceUp' => true, 'power' => $power,
];
// Un Program tenu par ses effets : sa source est dans aucune zone (4.14.2, Held) — seat et zone null.
$held = static fn (string $id, string $slug): array => [
    'id' => $id, 'card' => $slug, 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null,
];
// Un effet : sa source, sa ligne, son déclencheur éventuel et ce que son événement a lié.
$effect = static fn (int $id, array $source, int $line = 0, ?int $trigger = null, array $bound = []): array => [
    'id' => $id, 'controller' => 0, 'source' => $source, 'line' => $line,
    'trigger' => $trigger, 'node' => null, 'bound' => $bound,
];
$with = static fn (array $state, array $patch): array => array_merge($state, ['effects' => array_merge($state['effects'], $patch)]);
$resolving = static fn (array $state, array $effect, string $next, array $done = [], int $sequence = 1): array => $with($state, [
    'sequence' => $sequence,
    'resolving' => ['effect' => $effect, 'next' => $next, 'done' => $done],
    'resolver' => $effect['controller'],
]);
// Une liaison écrite à la main, sur le patron des réponses du siège.
$binding = static fn (string $at, array $cards = [], array $dice = [], ?int $amount = null, ?int $option = null): array => [
    'at' => $at, 'cards' => $cards, 'dice' => $dice, 'seats' => [], 'amount' => $amount, 'option' => $option,
];
// Un dé désigné : propriétaire et forme, sans sa valeur.
$die = static fn (int $owner, string $shape): array => ['owner' => $owner, 'shape' => $shape];
// Les zones qui peuvent entendre un évènement vidées des deux côtés, les marques du tour remises à null.
$blank = static function (array $state): array {
    foreach ([0, 1] as $seat) {
        foreach (['field', 'legends', 'eddies', 'gig', 'trash'] as $zone) {
            $state['seats'][$seat]['zones'][$zone] = [];
        }
        $state['seats'][$seat]['soldThisTurn'] = null;
        $state['seats'][$seat]['calledThisTurn'] = null;
    }

    return $state;
};

$out = ['advance' => []];

$advance = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $step = $referee($state)->advance($state);
    $out['advance'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};
$offer = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $offer = $referee($state)->offer($state);
    $out['offer'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => null === $offer ? null : ParityBodies::offer($offer),
    ];
};
$answer = static function (string $name, array $payload, int $seat, string $action) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $answer = $referee($state)->answer($state, $seat, $action);
    $entry = ['state' => ParityBodies::json($state->toArray()), 'seat' => $seat, 'action' => $action];
    if (null !== $answer->fact) {
        $entry['result'] = ParityBodies::answered($answer, ParityBodies::json($answer->state->toArray()));
    } else {
        $entry['refusal'] = ['rule' => $answer->verdict->rule, 'reason' => $answer->verdict->reason];
    }
    $out['answer'][$name] = $entry;
};

/*
 * `choose` — « At the end of your turn, choose a card type » (misty-olszewski L1, effects.0) : le type
 * choisi est lu dans la liaison à `effects.0.target` — son `option`, le RANG dans `CardType::cases()` du
 * PHP (Legend, Unit, Gear, Program) —, répété à `effects.0` et montré sous `chosen`. Zéro occurrence au
 * harnais : le verbe entier est l'aveu nommé que ces cas couvrent (ses demandes et réponses sont prouvées
 * par le vecteur `effects` : `advance-ask-choice-card-type`, `offer-choose-option-card-type`,
 * `answer-choose-option-card-type`).
 */
$misty = $source('s0-l1', 'misty-olszewski-mender-of-broken-spirits', 0, 'legends');

// Le rang 1 est Unit dans l'ordre du PHP — pas Legend, premier de la déclaration Rust : le cas
// discrimine l'ordre de la liaison.
$choose = $blank($main);
$choose['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'misty-olszewski-mender-of-broken-spirits', 0)];
$advance('verb-choose-unit', $resolving($choose, $effect(1, $misty, 1), 'effects.0', [
    $binding('effects.0.target', [], [], null, 1),
]));

// Le rang 0 est Legend.
$advance('verb-choose-legend', $resolving($choose, $effect(1, $misty, 1), 'effects.0', [
    $binding('effects.0.target', [], [], null, 0),
]));

// Une liaison sans option : le PHP lit `CardType::cases()[null] ?? null` — rien n'est lié, `chosen` est
// nul. Discrimine une lecture qui prendrait l'option nulle pour le rang 0.
$advance('verb-choose-none', $resolving($choose, $effect(1, $misty, 1), 'effects.0', [
    $binding('effects.0.target'),
]));

// Un rang hors des quatre types : `CardType::cases()[7] ?? null` — rien n'est lié, `chosen` nul.
$advance('verb-choose-out-of-range', $resolving($choose, $effect(1, $misty, 1), 'effects.0', [
    $binding('effects.0.target', [], [], null, 7),
]));

/*
 * `use` — « A friendly Legend may use {Go Solo} for -2 €$ this turn, to a minimum of 1 €$ » (nocturne-op55-n1
 * L0, effects.0.options.2.effects.0, le choix pris et le « may » appliqué) : la Legend choisie (le rôle
 * `actor`) est nommée par un effet à durée `this_turn`, son `amount` nul, liée à sa place et montrée sous
 * `used`. Zéro occurrence au harnais : le verbe entier est l'aveu nommé que ces cas couvrent.
 */
$nocturne = $held('s0-m90', 'nocturne-op55-n1');
$useAt = 'effects.0.options.2.effects.0';

$use = $blank($main);
$use['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0)];
$advance('verb-use-go-solo', $resolving($use, $effect(1, $nocturne), $useAt, [
    $binding('effects.0', [], [], null, 2),
    $binding($useAt . '.modality'),
    $binding($useAt . '.actor', ['s0-l1']),
]));

// La même instruction dont le rôle `actor` a été répondu VIDE (`choose_no_target`) : aucune Legend, rien
// n'est écrit ni lié (10.6.1) — `done` faux, pas de clef `used`.
$advance('verb-use-no-legend', $resolving($use, $effect(1, $nocturne), $useAt, [
    $binding('effects.0', [], [], null, 2),
    $binding($useAt . '.modality'),
    $binding($useAt . '.actor'),
]));

/*
 * `ignore` — « When you roll in a Gig from your fixer area, you may ignore the result and reroll it once »
 * (kerry-eurodyne-axe-attitude-audience L0, effects.0, le « may » appliqué) : les effets que le jet heard
 * a rendus en attente en sont retirés — ceux dont le déclencheur attend un `roll` (la L1 de kerry,
 * « When you roll a min or max value on a Gig ») et ont lié un dé de MÊME propriétaire et MÊME forme.
 */
$kerry = $source('s0-m90', 'kerry-eurodyne-axe-attitude-audience');
$kerryHeard = $effect(1, $kerry, 0, 0, [$binding('triggers.0.event.target', [], [$die(0, 'd6')])]);

// Le jet entendu (d6 du siège 0) avait rendu pending la L1 de kerry, qui a lié ce même dé : elle est
// retirée (`ignored` 1) ; une seconde L1 ayant lié un d20 est gardée — le cas discrimine la forme lue.
$ignore = $blank($main);
$ignore['seats'][0]['zones']['field'] = [$instance('s0-m90', 'kerry-eurodyne-axe-attitude-audience', 0)];
$ignore['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 1]];
$advance('verb-ignore-reroll', $resolving(
    $with($ignore, ['pending' => [
        $effect(2, $kerry, 1, 0, [$binding('triggers.0.event.target', [], [$die(0, 'd6')])]),
        $effect(3, $kerry, 1, 0, [$binding('triggers.0.event.target', [], [$die(0, 'd20')])]),
    ]]),
    $kerryHeard,
    'effects.0',
    [$binding('effects.0.modality')],
    10,
));

// Aucun dé entendu à `triggers.0.event.target` : rien n'est fait (10.6.1) — `done` faux, pas de clef
// `ignored`, l'attente inchangée.
$advance('verb-ignore-nothing', $resolving(
    $with($ignore, ['pending' => [$effect(2, $kerry, 1, 0, [$binding('triggers.0.event.target', [], [$die(0, 'd6')])])]]),
    $effect(1, $kerry, 0, 0),
    'effects.0',
    [$binding('effects.0.modality')],
    10,
));

// Des dés entendus, mais aucun effet retiré : un effet SANS déclencheur n'est jamais retiré, un dé de
// même forme mais d'AUTRE propriétaire ne correspond pas, le déclencheur de la L0 de kerry attend un
// `roll_in` pas un `roll`, et un effet qui lie le MÊME dé à une AUTRE place que `triggers.N.event.target`
// (ici `triggers.0.event.actor`) n'est pas retiré non plus — le filtre `$binding->at === $place` d'`IgnoreHandler::rolled()`.
// `ignored` 0, la liaison des dés écrite quand même (`done` vrai). Le cas discrimine le propriétaire lu,
// le garde du déclencheur nul, le verbe du déclencheur lu et le filtre de place.
$advance('verb-ignore-kept', $resolving(
    $with($ignore, ['pending' => [
        $effect(4, $kerry, 1),
        $effect(5, $kerry, 1, 0, [$binding('triggers.0.event.target', [], [$die(1, 'd6')])]),
        $effect(6, $kerry, 0, 0, [$binding('triggers.0.event.target', [], [$die(0, 'd6')])]),
        $effect(7, $kerry, 1, 0, [$binding('triggers.0.event.actor', [], [$die(0, 'd6')])]),
    ]]),
    $kerryHeard,
    'effects.0',
    [$binding('effects.0.modality')],
    10,
));

/*
 * `RestrictionHandler` — le gestionnaire que la modalité choisit. Ces cas épinglent ses formes, chacune
 * discriminante ; celles que le harnais rencontre y sont aussi, pour que chaque cas discrimine.
 */

// La forme « classe » — « Until your next turn, rival Units can't steal friendly Gigs… » (chrome-fang L0,
// effects.0) : ni span ni `ref` sur le rôle, aucune carte n'est nommée, l'effet à durée est écrit avec
// `cards` vide et une liaison VIDE (done vrai). Zéro occurrence au harnais.
$chromeFang = $source('s0-m90', 'chrome-fang');
$class = $blank($main);
$class['seats'][0]['zones']['field'] = [$instance('s0-m90', 'chrome-fang', 0)];
$class['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('verb-restrict-class', $resolving($class, $effect(1, $chromeFang), 'effects.0'));

// La forme reprise — « It can't ready until your next turn » (memory-relapse L0, effects.1, le `spend`
// déjà fait) : l'acteur `ref: it` est lu à son antécédent `effects.0.target`. Rencontrée au harnais
// (15 occurrences) ; le cas la discrimine.
$memoryRelapse = $held('s0-m93', 'memory-relapse');
$ref = $blank($main);
$ref['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1, 'spent')];
$advance('verb-restrict-ref', $resolving($ref, $effect(1, $memoryRelapse), 'effects.1', [
    $binding('effects.0', ['s1-u1']),
    $binding('effects.0.target', ['s1-u1']),
]));

// La forme désignée réponse VIDE — « a rival Unit can't ready until your next turn » (pacifica-netrunner
// L0, effects.0) : le rôle a un span, la réponse est vide, rien n'est écrit ni lié (FAQ A184) — `done`
// faux. Zéro occurrence au harnais sous cette forme.
$pacifica = $source('s0-m90', 'pacifica-netrunner');
$empty = $blank($main);
$empty['seats'][0]['zones']['field'] = [$instance('s0-m90', 'pacifica-netrunner', 0)];
$empty['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('verb-restrict-empty', $resolving($empty, $effect(1, $pacifica), 'effects.0', [
    $binding('effects.0.actor'),
]));

// La forme désignée — « A rival Unit can't attack until your next turn » (chrome-reverie L0, effects.0,
// le choix fait) : une carte nommée, `cannot` `until_your_next_turn`. Rencontrée au harnais (12
// occurrences) ; le cas la discrimine.
$chromeReverie = $held('s0-m90', 'chrome-reverie');
$designated = $blank($main);
$designated['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('verb-restrict-designated', $resolving($designated, $effect(1, $chromeReverie), 'effects.0', [
    $binding('effects.0.actor', ['s1-u1']),
]));

// La permission bornée au prochain attack — « The next time this Unit attacks this turn, it may attack
// ready Units » (gunpoint-diplomacy L0, effects.0.options.0.effects.0, le `give` de « these effects »
// déjà résolu) : `bound` `next_time_this_turn`, la durée écrite est `next_time_this_turn` (ADR 0543) et
// l'acteur lu est celui de l'événement borné (« this Unit »), repris par le `give` — sans la synthèse de
// `piece()`, l'antécédent ne lirait rien. Zéro occurrence au harnais.
$gunpoint = $held('s0-m94', 'gunpoint-diplomacy');
$nextAttack = $blank($main);
$nextAttack['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$advance('verb-restrict-next-attack', $resolving($nextAttack, $effect(1, $gunpoint), 'effects.0.options.0.effects.0', [
    $binding('effects.0', ['s0-u1']),
    $binding('effects.0.target', ['s0-u1']),
]));

// La défaite épargnée — « The next time a rival Unit fights this turn, it doesn't defeat the opposing
// friendly Unit » (reboot-optics L0, effects.0.effects.0, DANS le déclencheur créé) : `spares` (ADR 0702),
// la durée écrite est `next_time_this_turn` et l'acteur `ref: it` est lu à `effects.0.trigger.event.actor`.
// Zéro occurrence au harnais (le nœud `delayed` lui-même reste non porté, 3.25/3.27).
$reboot = $held('s0-m90', 'reboot-optics');
$spares = $blank($main);
$spares['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('verb-restrict-spares', $resolving($spares, $effect(1, $reboot), 'effects.0.effects.0', [
    $binding('effects.0.trigger.event.actor', ['s1-u1']),
]));

// La restriction passive — « A friendly Unit can't be defeated in a fight this turn » (muamar-reyes-el
//-capita-n L0, effects.0.options.0.effects.0, le choix pris) : `passive` fait du rôle la CIBLE, choisie.
// Zéro occurrence au harnais.
$muamar = $source('s0-m90', 'muamar-reyes-el-capita-n');
$passive = $blank($main);
$passive['seats'][0]['zones']['field'] = [
    $instance('s0-m90', 'muamar-reyes-el-capita-n', 0),
    $instance('s0-u1', 'corpo-security', 0),
];
$advance('verb-restrict-passive', $resolving($passive, $effect(1, $muamar), 'effects.0.options.0.effects.0', [
    $binding('effects.0', [], [], null, 0),
    $binding('effects.0.options.0.effects.0.target', ['s0-u1']),
]));

// La durée `turn_played` — « A friendly Unit can attack spent rival Units the turn it's played »
// (johnny-silverhand-rocking-renegade L0, effects.0, le choix fait) : aucune occurrence du harnais ne
// porte cette durée, le cas la discrimine.
$johnny = $source('s0-l1', 'johnny-silverhand-rocking-renegade', 0, 'legends');
$turnPlayed = $blank($main);
$turnPlayed['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'johnny-silverhand-rocking-renegade', 0, 'spent')];
$turnPlayed['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$advance('verb-restrict-turn-played', $resolving($turnPlayed, $effect(1, $johnny), 'effects.0', [
    $binding('effects.0.actor', ['s0-u1']),
]));

/*
 * Review 3.24 — la garde `restriction_applies` de l'exécuteur reste AVANT le match des verbes : une
 * instruction `steal` + `cannot` est une restriction ÉCRITE, pas un vol. « Until your next turn, rival
 * Legends can't steal Gigs with value lower than their power » (westbrook-netrunner L0, effects.0) :
 * forme « classe » (aucun span ni `ref` sur le rôle), l'effet à durée est écrit avec `cards` vide et une
 * liaison VIDE (`done` vrai). Zéro occurrence au harnais. Si la garde passait après le match, le `steal`
 * partirait au gestionnaire des Gigs (3.23) et le cas échouerait.
 */
$westbrook = $source('s0-m90', 'westbrook-netrunner');
$stealCannot = $blank($main);
$stealCannot['seats'][0]['zones']['field'] = [$instance('s0-m90', 'westbrook-netrunner', 0)];
$advance('verb-restrict-steal-cannot', $resolving($stealCannot, $effect(1, $westbrook), 'effects.0'));

// Le second bloc de gunpoint-diplomacy — « The next time this Unit attacks this turn, it may attack ready
// Units » sous le choix `instead` (effects.1.options.0.effects.0) : l'Unit à qui les effets ont été donnés
// est lue par la seconde branche de `GivenEffects::given()` — le parent est le choix `instead`, le `give`
// qui le PRECède (effects.0) donne la place, et `GivenEffects::holder()` lit la liaison à `effects.0.target`.
// Zéro occurrence au harnais ; le cas discrimine la seconde branche (sans elle, « this Unit » ne lirait
// rien et rien ne serait écrit).
$advance('verb-restrict-next-attack-instead', $resolving($nextAttack, $effect(1, $gunpoint), 'effects.1.options.0.effects.0', [
    $binding('effects.0', ['s0-u1']),
    $binding('effects.0.target', ['s0-u1']),
    $binding('effects.1', [], [], null, 0),
]));

/*
 * Review 3.24 — les demandes en amont de `use` et de la restriction passive : advance-ask, offre et
 * réponse, comme `advance-ask-choice-card-type` pour `choose`.
 *
 * (i) `use` — nocturne-op55-n1 L0, effects.0.options.2.effects.0 : le choix pris (option 2), le « may »
 * demande l'`optional_effect`, puis le rôle `actor` demande le `choose_targets` de la Legend.
 */
$useAsked = $resolving($use, $effect(1, $nocturne), $useAt, [
    $binding('effects.0', [], [], null, 2),
]);
$advance('advance-ask-use-modality', $useAsked);
$offerUseModality = $useAsked;
$offerUseModality['request'] = ['seat' => 0, 'kind' => 'optional_effect'];
$offer('offer-use-modality', $offerUseModality);
$answer('answer-use-modality-apply', $offerUseModality, 0, 'apply_effect');

$useActorAsked = $resolving($use, $effect(1, $nocturne), $useAt, [
    $binding('effects.0', [], [], null, 2),
    $binding($useAt . '.modality'),
]);
$advance('advance-ask-use-actor', $useActorAsked);
$offerUseActor = $useActorAsked;
$offerUseActor['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$offer('offer-use-actor', $offerUseActor);
$answer('answer-use-actor', $offerUseActor, 0, 'choose_targets:s0-l1');

// (ii) la restriction passive — muamar-reyes-el-capita-n L0, effects.0.options.0.effects.0 : le choix pris
// (option 0), le rôle `target` (« A friendly Unit ») demande le `choose_targets`, l'offre NON nulle (deux
// Units amies au terrain).
$passiveAsked = $resolving($passive, $effect(1, $muamar), 'effects.0.options.0.effects.0', [
    $binding('effects.0', [], [], null, 0),
]);
$advance('advance-ask-restrict-passive-target', $passiveAsked);
$offerPassiveTarget = $passiveAsked;
$offerPassiveTarget['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$offer('offer-restrict-passive-target', $offerPassiveTarget);
$answer('answer-restrict-passive-target', $offerPassiveTarget, 0, 'choose_targets:s0-u1');

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

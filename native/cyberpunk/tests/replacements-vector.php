<?php

/*
 * Le vecteur PHP des remplacements (cyberpunk E11/3.26) : ce que `Game/Effect/Replacement/` porte — la
 * rencontre (`Replacements::met()`), le passage (`pass()`), l'ouverture (`open()`), l'ordre entre plusieurs
 * remplacements d'une même action (`ReplacementOrder::ordered()` / `asks()` / `asked()` / `chosen()`), ce
 * qui empêche (`Executor::prevented()`, E8/2.21, ADR 0528) et ce qui finit (`Replacements::finished()`) —
 * rendu par le moteur PHP tel qu'il est sur des états écrits à la main, relu par
 * `native/cyberpunk/tests/replacements_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/replacements-vector.php \
 *       > native/cyberpunk/tests/replacements-vector.json
 *
 * Les cas servis comparent les octets du pas rendu (l'état moved, le revealed dans l'ordre des clefs du
 * PHP), de l'offre `legal-actions` et de chaque réponse `answer`. Ils couvrent d'abord la branche que le
 * harnais de parité ne rencontre JAMAIS — zéro occurrence, l'aveu nommé que ce vecteur couvre : le pas
 * `ask_replacement_order` (registre `effect_step/ask_replacement_order`, 0 occurrence), qu'une action
 * rencontrant DEUX remplacements non décidés de même sorte prend au lieu d'en ouvrir un (10.28.1,
 * E8/2.23.4) — par l'exécuteur (une instruction `steal`) et par le pas de vol (`Steal::protected()`).
 * Le harnais ne meet que la DEMANDE `order_replacements` (1 occurrence, enveloppé dans le pas `fight` de
 * la fixture `cyberpunk-replacements`), jamais le pas.
 *
 * La chaîne `open-one` → `optional-asked` → `discard-asked` → `discard-done` → `prevents-cannot` →
 * `finished-applied` dérive chaque état du pas ou de la réponse précédente rendu par le PHP : l'ouverture
 * d'un remplacement unique, son « may » demandé puis appliqué, le `discard` qui choisit sa cible puis se
 * résout, « the Gig isn't stolen » qui EMPÊCHE l'action de l'événement (`revealed.prevented`), et la fin de
 * la ligne qui décide sa marque appliquée (`revealed.replacement`). Le jumeau `finished-declined` refuse le
 * « may » : la marque est décidée refusée. Chaque pas est comparé à l'octet depuis son propre état d'entrée :
 * une lecture fausse de l'une de ces branches change les octets.
 *
 * Les réponses épinglent le jugement des offres : `apply_replacement:r0` et `r1` acceptées gardent des
 * marques DIFFÉRENTES (`ReplacementOrder::chosen()` — le cas discrimine), `r5` hors offre et le mauvais
 * siège reçoivent le refus générique de la demande, jamais une acceptation ; le `choose_targets` du
 * `discard` offre la carte dont le coût égale la valeur du Gig et refuse l'autre.
 *
 * Ajoutés par la review : la chaîne DEADMAN Transmitter jusqu'au bout (`deadman-open` →
 * `deadman-defeat-gear` → `deadman-finished` appliquée SANS « may » → `deadman-resumed`, l'effet suspendu
 * repris et sa défaite remplacée) ; l'ordre demandé pour une DÉFAITE, par l'exécuteur
 * (`deadman-order-asked`) et au premier passage du combat (`deadman-order-fight`, enveloppé dans le pas
 * `fight`) avec son offre, ses réponses et la reprise du combat (`deadman-order-fight-open` sans `at`,
 * `deadman-order-fight-resumed` toutes marques décidées) ; l'ouverture du remplacement CHOISI après
 * `apply_replacement:r1` (`order-chosen-open`) ; et les désignations non canoniques (`r00`, `r01`, `r2`,
 * nue, à deux désignations, deux-points vide) refusées avec le message exact du PHP. Aucun fichier de
 * `Game/` n'est modifié.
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
$effect = static fn (int $id, array $source, int $line = 0, array $bound = []): array => [
    'id' => $id, 'controller' => 0, 'source' => $source, 'line' => $line,
    'trigger' => null, 'node' => null, 'bound' => $bound,
];
$with = static fn (array $state, array $patch): array => array_merge($state, ['effects' => array_merge($state['effects'], $patch)]);
$resolving = static fn (array $state, array $effect, string $next, array $done = []): array => $with($state, [
    'sequence' => $effect['id'],
    'resolving' => ['effect' => $effect, 'next' => $next, 'done' => $done],
    'resolver' => $effect['controller'],
]);
// Une liaison écrite à la main, sur le patron des réponses du siège.
$binding = static fn (string $at, array $cards = [], array $dice = [], ?int $amount = null, ?int $option = null): array => [
    'at' => $at, 'cards' => $cards, 'dice' => $dice, 'seats' => [], 'amount' => $amount, 'option' => $option,
];
// Un dé d'une zone de Gig, et son identité dans une liaison ou une marque.
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];
$identity = static fn (int $owner, string $shape): array => ['owner' => $owner, 'shape' => $shape];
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

$out = ['advance' => [], 'offer' => []];

// Le pas `advance` rendu par le PHP sur l'état déclaré ; rend l'état d'après pour chaîner le cas suivant.
$advance = static function (string $name, array $payload) use (&$out, $referee): GameState {
    $state = GameState::fromArray($payload);
    $step = $referee($state)->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $out['advance'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];

    return $step->state;
};

// L'offre `legal-actions` d'un état et chaque réponse `answer`, avec son résultat ou son refus PHP.
$offer = static function (string $name, array $payload, array $answers) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $ref = $referee($state);
    $case = [
        'state' => ParityBodies::json($state->toArray()),
        'offer' => ParityBodies::offer($ref->offer($state)),
        'answers' => [],
    ];
    foreach ($answers as [$seat, $action]) {
        $answer = $ref->answer($state, $seat, $action);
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
    $out['offer'][$name] = $case;
};

// L'état après une réponse acceptée, pour dériver le cas suivant sans écrire ses compteurs à la main.
$answerState = static function (array $payload, int $seat, string $action) use ($referee): GameState {
    $state = GameState::fromArray($payload);
    $answer = $referee($state)->answer($state, $seat, $action);
    if (null === $answer->fact) {
        throw new LogicException("$action refusé : " . $answer->verdict->reason);
    }

    return $answer->state;
};

/*
 * Le pas `ask_replacement_order` par l'EXÉCUTEUR — « When a rival Unit would steal a Gig » (alt-cunningham-
 * mother-of-daemons L1, replacement) en DEUX exemplaires face visibles chez le rival, et le `steal` de
 * gorilla-arms équipé à wraith (Unit du siège 0, rivale) qui nomme le dé d6 du siège 1 : `Replacements::met()`
 * rencontre les deux lignes, `pass()` marque les deux, `open()` n'en ouvre aucun — `ReplacementOrder::asks()`
 * les compte, `asked()` demande `order_replacements` au joueur affecté (le siège dont la zone de Gig tient le
 * dé), le pas est `ask_replacement_order`. Zéro occurrence au harnais : l'aveu nommé que ce vecteur couvre.
 */
$gorillaHeld = $source('s0-g90', 'gorilla-arms');
$altTwo = $blank($main);
$altTwo['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'wraith-marauders', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$altTwo['seats'][1]['zones']['field'] = [
    $instance('s1-m90', 'alt-cunningham-mother-of-daemons', 1),
    $instance('s1-m91', 'alt-cunningham-mother-of-daemons', 1),
];
$altTwo['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$askedExecutor = $advance('order-asked-executor', $resolving($altTwo, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * Le même ordre demandé par le PAS DE VOL (`Steal::protected()`) : l'attaque au pas `steal`, le choix clos
 * (le dé d4 choisi), deux alt-cunningham face visibles chez le défenseur — les deux remplacements
 * rencontrent la même action, le pas est `ask_replacement_order` au lieu d'`open_replacement`. Zéro
 * occurrence au harnais.
 */
$stealBase = $main;
$stealBase['attack'] = ['attacker' => 's0-m90', 'target' => null, 'step' => 'steal', 'chosen' => []];
$stealBase['seats'][0]['zones']['field'] = [$instance('s0-m90', 'psycho-squad', 0, 'spent')];
$stealBase['seats'][1]['zones']['field'] = [
    $instance('s1-m90', 'alt-cunningham-mother-of-daemons', 1),
    $instance('s1-m91', 'alt-cunningham-mother-of-daemons', 1),
];
$stealBase['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3)];
$stealBase['attack']['chosen'] = [$identity(1, 'd4')];
$advance('order-asked-steal-step', $stealBase);

/*
 * L'offre de la demande `order_replacements` et le jugement de ses réponses, sur l'état où l'exécuteur
 * l'a demandée : l'offre liste `apply_replacement:r0` et `r1` (10.28.1) ; `r0` gardée et `r1` gardée sont
 * deux états DIFFÉRENTS (`ReplacementOrder::chosen()` retire les autres non décidées de même action — le
 * cas discrimine) ; `r5`, hors offre, et la réponse du mauvais siège reçoivent le refus générique de la
 * demande, jamais une acceptation.
 */
$offer('order-asked-offer', $askedExecutor->toArray(), [
    [1, 'apply_replacement:r0'],
    [1, 'apply_replacement:r1'],
    [1, 'apply_replacement:r5'],
    [0, 'apply_replacement:r0'],
]);

/*
 * La chaîne d'UN remplacement unique — « When a rival Unit would steal a Gig, you may discard 1 with cost
 * equal to that Gig's value. If you do, the Gig isn't stolen » (alt-cunningham L1) — chaque état dérivé du
 * pas ou de la réponse précédente rendu par le PHP. Le Gig volé vaut 2 (un d6), la main du siège 1 tient
 * une corpo-security (coût 2, le filtre la retient) et une swordwise-huscle (coût 3, il la refuse).
 * D'abord l'ouverture (`open-one`) : `open()` ouvre le remplacement comme l'effet qui se résout, l'effet du
 * vol suspendu (10.25), le pas `open_replacement` montre `revealed.replacement`.
 */
$altOne = $blank($main);
$altOne['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'wraith-marauders', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$altOne['seats'][1]['zones']['field'] = [$instance('s1-m90', 'alt-cunningham-mother-of-daemons', 1)];
$altOne['seats'][1]['zones']['gig'] = [$die(1, 'd6', 2)];
$altOne['seats'][1]['zones']['hand'] = [
    $hidden('s1-h1', 'corpo-security', 1),
    $hidden('s1-h2', 'swordwise-huscle', 1),
];
$opened = $advance('open-one', $resolving($altOne, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * Puis le « may » de la première instruction (`optional-asked`) : le pas `ask_choice` demande
 * `optional_effect` au contrôleur du remplacement. L'offre et ses réponses (`optional-offer`) épinglent le
 * jugement : appliqué, refusé, et le refus du mauvais siège.
 */
$optionalAsked = $advance('optional-asked', $opened->toArray());
$offer('optional-offer', $optionalAsked->toArray(), [
    [1, 'apply_effect'],
    [1, 'decline_effect'],
    [0, 'apply_effect'],
]);
$applied = $answerState($optionalAsked->toArray(), 1, 'apply_effect');
$declined = $answerState($optionalAsked->toArray(), 1, 'decline_effect');

/*
 * Appliqué : le `discard` de l'instruction choisit sa cible (`discard-asked`, le pas `choose_targets`) ;
 * son offre (`discard-offer`) retient la carte dont le coût égale la valeur du Gig et refuse l'autre — le
 * filtre du nœud, pas une valeur silencieuse.
 */
$discardAsked = $advance('discard-asked', $applied->toArray());
$offer('discard-offer', $discardAsked->toArray(), [
    [1, 'choose_targets:s1-h1'],
    [1, 'choose_targets:s1-h2'],
]);
$discarded = $answerState($discardAsked->toArray(), 1, 'choose_targets:s1-h1');

/*
 * Puis le verbe `discard` résolu (`discard-done`) : la carte choisie va à la défausse, l'instruction est
 * faite — la cause `if_you_do` de la suivante est tenue.
 */
$discardDone = $advance('discard-done', $discarded->toArray());

/*
 * Puis « the Gig isn't stolen » (`prevents-cannot`) : l'exécuteur lit la modalité `cannot` passive du verbe
 * de l'événement et EMPÊCHE l'action — `Executor::prevented()` lie le dé de l'événement à l'instruction, le
 * pas montre `revealed.prevented`, le vol n'a pas lieu. Une lecture qui laisserait passer le `steal`
 * changerait les octets : le cas discrimine.
 */
$prevented = $advance('prevents-cannot', $discardDone->toArray());

/*
 * Puis la fin de la ligne (`finished-applied`) : plus d'instruction, `Replacements::finished()` décide la
 * marque de son remplacement — appliquée, la liaison de l'instruction qui remplace étant écrite —, rend la
 * main à l'effet suspendu et montre `revealed.replacement`.
 */
$advance('finished-applied', $prevented->toArray());

/*
 * Le jumeau refusé : le « may » écrit DECLINED à sa modalité, l'instruction liée `if_you_do` est passée
 * (`passed-declined`), puis la ligne finit (`finished-declined`) sa marque décidée REFUSÉE — le vol
 * reprendra.
 */
$passedDeclined = $advance('passed-declined', $declined->toArray());
$advance('finished-declined', $passedDeclined->toArray());

/*
 * La chaîne DEADMAN TRANSMITTER jusqu'au bout — « If this Unit would be defeated, defeat its DEADMAN
 * TRANSMITTER instead » (deadman-transmitter L1, replacement OBLIGATOIRE, sans « may ») rencontrée par le
 * `defeat` de caliber-totentanz-s-top-dog L0 (« Defeat a rival Unit with cost 2 or less ») sur la Unit
 * équipée. `deadman-open` : le remplacement s'ouvre, l'effet de la défaite suspendu. `deadman-defeat-gear` :
 * l'instruction « defeat its DEADMAN TRANSMITTER instead » résout, le Gear part au trash. `deadman-finished` :
 * plus d'instruction, `Replacements::finished()` décide la marque APPLICÉE — la liaison de l'instruction qui
 * remplace est écrite, sans « may » nulle part. `deadman-resumed` : l'effet suspendu reprend, sa défaite est
 * REMPLACÉE (`revealed.replaced`, `defeated` vide) — la Unit n'est pas vaincue.
 */
$caliber = $source('s0-m90', 'caliber-totentanz-s-top-dog');
$deadmanOne = $blank($main);
$deadmanOne['seats'][0]['zones']['field'] = [$instance('s0-m90', 'caliber-totentanz-s-top-dog', 0)];
$deadmanOne['seats'][1]['zones']['field'] = [
    $instance('s1-u1', 'corpo-security', 1),
    $instance('s1-g1', 'deadman-transmitter', 1, 'ready', true, 's1-u1'),
];
$deadmanOpened = $advance('deadman-open', $resolving($deadmanOne, $effect(1, $caliber), 'effects.0', [
    $binding('effects.0.target', ['s1-u1']),
]));
$deadmanGearDefeated = $advance('deadman-defeat-gear', $deadmanOpened->toArray());
$deadmanFinished = $advance('deadman-finished', $deadmanGearDefeated->toArray());
$advance('deadman-resumed', $deadmanFinished->toArray());

/*
 * L'ordre demandé pour une DÉFAITE par l'EXÉCUTEUR (`deadman-order-asked`) : deux DEADMAN TRANSMITTER
 * équipés à la même cible, le `defeat` de caliber les rencontre tous les deux — `ask_replacement_order`
 * plutôt qu'une ouverture. Son offre (`deadman-order-offer`) épingle le jugement : `r0` et `r1` acceptées
 * (marques différentes), et les désignations NON CANONIQUES — `r00`, `r01`, `r2` hors offre, l'action nue,
 * le deux-points vide, deux désignations — refusées avec le message exact du PHP, jamais acceptées.
 */
$deadmanTwo = $blank($main);
$deadmanTwo['seats'][0]['zones']['field'] = [$instance('s0-m90', 'caliber-totentanz-s-top-dog', 0)];
$deadmanTwo['seats'][1]['zones']['field'] = [
    $instance('s1-u1', 'corpo-security', 1),
    $instance('s1-g1', 'deadman-transmitter', 1, 'ready', true, 's1-u1'),
    $instance('s1-g2', 'deadman-transmitter', 1, 'ready', true, 's1-u1'),
];
$deadmanOrderAsked = $advance('deadman-order-asked', $resolving($deadmanTwo, $effect(1, $caliber), 'effects.0', [
    $binding('effects.0.target', ['s1-u1']),
]));
$offer('deadman-order-offer', $deadmanOrderAsked->toArray(), [
    [1, 'apply_replacement:r0'],
    [1, 'apply_replacement:r1'],
    [1, 'apply_replacement:r00'],
    [1, 'apply_replacement:r01'],
    [1, 'apply_replacement:r2'],
    [1, 'apply_replacement'],
    [1, 'apply_replacement:'],
    [1, 'apply_replacement:r0,r1'],
    [0, 'apply_replacement:r0'],
]);

/*
 * Le même ordre demandé au PREMIER PASSAGE du combat (`deadman-order-fight`) : l'attaque au pas `fight`,
 * le perdant porteur de deux DEADMAN — le pas `fight` enveloppe la demande (`revealed.replacement` porte
 * `request: order_replacements`, les marques gardent le combat perdu dans `fight`), comme la fixture
 * `cyberpunk-replacements` au harnais. Son offre (`deadman-order-fight-offer`) et la réponse `r0`, dont
 * l'état après enchaîne : `deadman-order-fight-open` ouvre le remplacement choisi SANS `at` (chemin de la
 * reprise du combat, rien à suspendre), `deadman-order-fight-gear` résout la défaite du Gear,
 * `deadman-order-fight-finished` décide la marque appliquée, et `deadman-order-fight-resumed` reprend le
 * combat toutes marques décidées (`Fight::resumed()` : `revealed.replaced`, `defeated` vide).
 */
$deadmanFight = $blank($main);
$deadmanFight['seats'][0]['zones']['field'] = [$instance('s0-m90', 'caliber-totentanz-s-top-dog', 0)];
$deadmanFight['seats'][1]['zones']['field'] = [
    $instance('s1-u1', 'corpo-security', 1),
    $instance('s1-g1', 'deadman-transmitter', 1, 'ready', true, 's1-u1'),
    $instance('s1-g2', 'deadman-transmitter', 1, 'ready', true, 's1-u1'),
];
$deadmanFight['attack'] = ['attacker' => 's0-m90', 'target' => 's1-u1', 'step' => 'fight', 'chosen' => []];
$deadmanFightAsked = $advance('deadman-order-fight', $deadmanFight);
$offer('deadman-order-fight-offer', $deadmanFightAsked->toArray(), [
    [1, 'apply_replacement:r0'],
    [1, 'apply_replacement:r1'],
]);
$deadmanChosen = $answerState($deadmanFightAsked->toArray(), 1, 'apply_replacement:r0');
$deadmanFightOpen = $advance('deadman-order-fight-open', $deadmanChosen->toArray());
$deadmanFightGear = $advance('deadman-order-fight-gear', $deadmanFightOpen->toArray());
$deadmanFightFinished = $advance('deadman-order-fight-finished', $deadmanFightGear->toArray());
$advance('deadman-order-fight-resumed', $deadmanFightFinished->toArray());

/*
 * Après `apply_replacement:r1` sur l'ordre d'un VOL (`order-chosen-open`) : la marque choisie est gardée,
 * les autres retirées (`ReplacementOrder::chosen()`), et le pas suivant OUVRE le remplacement choisi —
 * l'effet du vol reprend, `pass()` ne rencontre plus que la marque gardée, `open()` l'ouvre.
 */
$stealChosen = $answerState($askedExecutor->toArray(), 1, 'apply_replacement:r1');
$advance('order-chosen-open', $stealChosen->toArray());

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

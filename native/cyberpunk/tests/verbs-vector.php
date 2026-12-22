<?php

/*
 * Le vecteur PHP des verbes du terrain (cyberpunk E11/3.22) : les neuf verbes de la fiche — `ready`, `spend`,
 * `defeat`, `gain_power`, `lose_power`, `give`, `have`, `equip`, `play`, `call` — rendus par le moteur PHP tel
 * qu'il est sur des états écrits à la main, relus par `native/cyberpunk/tests/verbs_vector.rs`. Il se rejoue dans
 * le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/verbs-vector.php \
 *       > native/cyberpunk/tests/verbs-vector.json
 *
 * Les cas servis comparent les octets du pas `resolve_instruction` (l'état moved, le revealed dans l'ordre des
 * clefs du PHP) et, depuis la review 3.25, ceux de l'offre `choose_targets` d'un `play` payant (section `offer`).
 * Ils couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
 * l'aveu nommé que ce vecteur couvre : le verbe `equip` entier (une seule carte du corpus l'imprime), les deux
 * formes de `gain_power` (valeur d'un Gig mesuré, coût de la carte nommée — zéro occurrence du verbe entier),
 * le repli de `power` sur la power mémorisée de la source partie, le `give` de mot-clef, le don vide
 * (`PowerGift` sans corps), le `have` sans `while` ni `forEach`, le `call` qui retourne une Legend (et ses deux
 * sauts : face visible, hors du Legends area), le `spend` entendu avec un effet en attente, le `ready` exclu par
 * une interdiction qui nomme ses cartes, la défaite d'une pièce déjà partie avec son porteur, le `play` payé
 * (toutes les occurrences du harnais sont gratuites) — dont, depuis la review 3.25 (A5), son offre filtrée par le
 * COÛT CHANGÉ (`offer-play-payable-changed` : `PayableTargets` ne garde que les Programs payables au coût que
 * les effets donnent, pas au coût imprimée) et son paiement RÉDUIT (`verb-play-paid-reduced` : une Eddie
 * dépensée pour un Program de 2 €$ sous « your next Program » −1) —, le `play` d'une Legend ou d'une carte hors
 * main/trash/deck ou impayable (non jouée), et le `give` de « these effects » avec le choix `instead` qui suit,
 * tenu ou non.
 *
 * Les cas que ce port ne sert pas épinglent ce que le PHP rend, et le test Rust assert le « non porté » qui
 * nomme la fiche : le `ready` sous une interdiction portée par une ligne persistante (3.27). La défaite
 * rencontrant le remplacement du DEADMAN TRANSMITTER, autrefois refusée en nommant la fiche 3.26, y est SERVIE
 * depuis elle et comparée à l'octet. La marque « your first … each turn » à écrire et la dépense des effets
 * « your next Program », autrefois refusés en nommant la fiche 3.25, y sont SERVIS depuis elle
 * (`Gestures::played()` puis `Gestures::next()`) et comparés à l'octet. Le `ready` sous une interdiction lue
 * par une classe y est servi depuis la 3.27 et comparé à l'octet, comme le texte d'un Program joué, rattaché à
 * la 3.21 (proposition de la review 3.22).
 *
 * Les liaisons (`done`) sont écrites à la main, comme les états : une liaison qui nomme une carte que le nœud ne
 * désignerait pas (le `play` payé d'une Unit sur un nœud « a Program », la défaite de « all other Units » liant
 * un Gear) épingle la branche du gestionnaire, que le PHP lit sans re-valider le type. Aucun fichier de `Game/`
 * n'est modifié.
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

// Une carte du terrain ou du Legends area / Eddies area : orientation, face, porteur.
$instance = static fn (string $id, string $slug, int $owner, ?string $state = 'ready', bool $faceUp = true, ?string $equippedTo = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => false, 'equippedTo' => $equippedTo,
];
// Une carte cachée qui n'a pas d'orientation : main, deck, trash.
$hidden = static fn (string $id, string $slug, int $owner): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null,
];
// Une carte de l'Eddies area : orientation, face cachée.
$eddie = static fn (string $id, string $slug, int $owner, string $state = 'ready'): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => false, 'state' => $state, 'lag' => false, 'equippedTo' => null,
];
$source = static fn (string $id, string $slug, int $seat = 0, ?string $zone = 'field', ?int $power = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $seat, 'seat' => $seat, 'zone' => $zone, 'faceUp' => true, 'power' => $power,
];
// Un Program tenu par ses effets : sa source est dans aucune zone (4.14.2, Held) — seat et zone null.
$held = static fn (string $id, string $slug): array => [
    'id' => $id, 'card' => $slug, 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null,
];
$effect = static fn (int $id, array $source, int $line = 0): array => [
    'id' => $id, 'controller' => 0, 'source' => $source, 'line' => $line,
    'trigger' => null, 'node' => null, 'bound' => [],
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

/*
 * `equip` — « Equip it only to another friendly Unit » (viktor-vektor-you-might-feel-a-little-pinch L0,
 * effects.1) : le Gear que le `play` lié a joué (la liaison à `effects.0`) est maintenant équipé ;
 * l'instruction lie le Gear équipé, elle n'équipe pas une seconde fois. Zéro occurrence au harnais : le verbe
 * entier n'y apparaît pas, c'est l'aveu nommé que ce cas couvre.
 */
$viktor = $source('s0-m90', 'viktor-vektor-you-might-feel-a-little-pinch');
$equip = $blank($main);
$equip['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u1'),
    $instance('s0-m90', 'viktor-vektor-you-might-feel-a-little-pinch', 0),
];
$advance('verb-equip', $resolving($equip, $effect(1, $viktor), 'effects.1', [
    $binding('effects.0', ['s0-g1']),
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.0.holder', ['s0-u1']),
]));

/*
 * `gain_power` d'un montant `value` — « this Unit gains power equal to a friendly max Gig this turn »
 * (el-sombrero L0, effects.1, le « If you do » du pay lié déjà fait) : le Gig mesuré choisi (lie à
 * `effects.1.measured`), sa valeur lue maintenant et gelée. Zéro occurrence au harnais.
 */
$sombrero = $source('s0-m90', 'el-sombrero-n-la-venganza-lenta');
$measured = $blank($main);
$measured['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 5]];
$measured['seats'][0]['zones']['field'] = [$instance('s0-m90', 'el-sombrero-n-la-venganza-lenta', 0)];
$advance('verb-gain-power-measured', $resolving($measured, $effect(1, $sombrero), 'effects.1', [
    $binding('effects.0', [], [], 2),
    $binding('effects.1.measured', [], [['owner' => 0, 'shape' => 'd6']]),
]));

/*
 * `gain_power` d'un montant `cost` — « This Unit gains power equal to that card's cost this turn » (sasha L1,
 * effects.2) : le coût imprimé de la carte que le `ref` nomme, lue dans sa zone (la main, où le reveal puis
 * l'add l'ont mise). Zéro occurrence au harnais.
 */
$sasha = $source('s0-l1', 'sasha-yakovleva-won-t-let-you-down', 0, 'legends');
$costed = $blank($main);
$costed['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'sasha-yakovleva-won-t-let-you-down', 0)];
$costed['seats'][0]['zones']['hand'][] = $hidden('s0-c1', 'corpo-security', 0);
$advance('verb-gain-power-cost', $resolving($costed, $effect(1, $sasha, 1), 'effects.2', [
    $binding('effects.0.target', ['s0-c1']),
]));

/*
 * Review 4.1 (P3) — le contre-cas du paiement : le `gain_power` d'el-sombrero (effects.1) est lié
 * `if_you_do` au « You may pay 2 €$ » d'effects.0. Le pay REFUSÉ (la modalité liée `declined`, option 0 —
 * `EffectAnswers::DECLINED`) : le gain est PASSÉ, `revealed.passed` dit `if_you_do`, aucune power ne bouge.
 * Le cas `verb-gain-power-measured` ci-dessus lie le pay FAIT (amount 2) et gagne.
 */
$refused = $blank($main);
$refused['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 5]];
$refused['seats'][0]['zones']['field'] = [$instance('s0-m90', 'el-sombrero-n-la-venganza-lenta', 0)];
$advance('verb-gain-power-pay-refused', $resolving($refused, $effect(1, $sombrero, 0), 'effects.1', [
    $binding('effects.0.modality', [], [], null, 0), // declined
    $binding('effects.1.measured', [], [['owner' => 0, 'shape' => 'd6']]),
]));

/*
 * Review 4.1 (P3) — le contre-cas de sasha-yakovleva : le `gain_power` d'effects.2 lit le coût de « that
 * card », l'antécédent `effects.0.target`. Sans la liaison, le PHP résout l'instruction avec `done: false`
 * (rien à lire, rien gagné) — il ne lève pas, il ne passe pas non plus.
 * (La review nommait ici un « paiement de 2 €$ refusé » : ce paiement est celui d'EL SOMBRERÓN, pas de
 * sasha — cas `verb-gain-power-pay-refused` ci-dessus ; rapporté dans la fiche.)
 */
$unbound = $blank($main);
$unbound['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'sasha-yakovleva-won-t-let-you-down', 0)];
$advance('verb-gain-power-cost-sans-liaison', $resolving($unbound, $effect(1, $sasha, 1), 'effects.2'));

/*
 * `lose_power` dont la source a quitté le terrain — « A rival Unit loses power equal to this Unit's power this
 * turn » (rogue L1, effects.0) : la source gît au trash, la power lue est celle qu'elle mémorise en partant
 * (10.10.1) — 7, autre que sa power imprimée (4), pour discriminer la lecture —, pas une power courante.
 * Zéro occurrence au harnais (toutes y lisent la power courante d'une source au terrain).
 */
$rogue = ['id' => 's0-m90', 'card' => 'rogue-amendiares-queen-of-the-afterlife', 'owner' => 0, 'seat' => 0, 'zone' => 'trash', 'faceUp' => true, 'power' => 7];
$fallback = $blank($main);
$fallback['seats'][0]['zones']['trash'] = [$hidden('s0-m90', 'rogue-amendiares-queen-of-the-afterlife', 0)];
$fallback['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('verb-lose-power-fallback', $resolving($fallback, $effect(1, $rogue, 1), 'effects.0', [
    $binding('effects.0.actor', ['s1-u1']),
]));

/*
 * `give` d'un mot-clef — « Give a friendly Unit with cost 4 or less {Blocker} this turn »
 * (goro-takemura-vengeful-bodyguard L0, effects.0) : l'effet à durée écrit son `amount` nul, le revealed sert
 * `given` avec `keyword` à la place d'`amount`. Zéro occurrence au harnais.
 */
$goroVengeful = $source('s0-l1', 'goro-takemura-vengeful-bodyguard', 0, 'legends');
$keyword = $blank($main);
$keyword['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'goro-takemura-vengeful-bodyguard', 0)];
$keyword['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$advance('verb-give-keyword', $resolving($keyword, $effect(1, $goroVengeful), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

// Le même `give` dont la cible n'a pas de power à modifier (un Gear du terrain) : `PowerGift` ne lie rien et
// ne montre rien (10.6.1). Zéro occurrence au harnais.
$nothing = $blank($main);
$nothing['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'goro-takemura-vengeful-bodyguard', 0)];
$nothing['seats'][0]['zones']['field'] = [$instance('s0-g1', 'kiroshi-optics', 0)];
$advance('verb-give-nothing', $resolving($nothing, $effect(1, $goroVengeful), 'effects.0', [
    $binding('effects.0.target', ['s0-g1']),
]));

/*
 * `have` sans `while` ni `forEach` — « this Unit has +5 power this turn » (goro-takemura-losing-his-way L0,
 * effects.0) : l'acteur `ref: this` se résout en la source, sans liaison choisie. Zéro occurrence au harnais
 * (toutes y portent un `while` ou un `forEach`).
 */
$goroLosing = $source('s0-m90', 'goro-takemura-losing-his-way');
$plain = $blank($main);
$plain['seats'][0]['zones']['field'] = [$instance('s0-m90', 'goro-takemura-losing-his-way', 0)];
$advance('verb-have-plain', $resolving($plain, $effect(1, $goroLosing), 'effects.0'));

/*
 * `call` qui retourne une Legend — « you may Call a Legend for free » (t-bug L0, effects.1, le « may » appliqué) :
 * la Legend face cachée du Legends area est retournée, gardée comme l'appel du tour (`calledThisTurn`), son
 * {Call} atteint — ici celui de viktor-vektor-sit-down-and-relax, dont la ligne se pend. Zéro occurrence au
 * harnais (tous y sont sautés, l'appel du tour déjà pris).
 */
$tbug = $source('s0-m90', 't-bug-amateur-philosopher');
$flips = $blank($main);
$flips['seats'][0]['zones']['field'] = [$instance('s0-m90', 't-bug-amateur-philosopher', 0)];
$flips['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0, 'ready', false)];
$advance('verb-call-flips', $resolving($flips, $effect(1, $tbug), 'effects.1', [
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-l1']),
]));

// Le même `call` sauté parce que la Legend est déjà face visible (11.14.1.1) : rien n'est lié. Zéro occurrence.
$faceup = $blank($main);
$faceup['seats'][0]['zones']['field'] = [$instance('s0-m90', 't-bug-amateur-philosopher', 0)];
$faceup['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0, 'ready', true)];
$advance('verb-call-skipped-faceup', $resolving($faceup, $effect(1, $tbug), 'effects.1', [
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-l1']),
]));

// Le même `call` sauté parce que la carte nommée n'est pas au Legends area : rien n'est lié. Zéro occurrence.
$away = $blank($main);
$away['seats'][0]['zones']['field'] = [$instance('s0-m90', 't-bug-amateur-philosopher', 0)];
$away['seats'][0]['zones']['hand'][] = $hidden('s0-c1', 'viktor-vektor-sit-down-and-relax', 0);
$advance('verb-call-not-in-legends', $resolving($away, $effect(1, $tbug), 'effects.1', [
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-c1']),
]));

/*
 * `spend` entendu avec un effet en attente — « Spend this Unit and a rival Unit » (offduty-malfini L0,
 * effects.1) : l'Unit rivale dépensée est rita-wheeler, dont le déclencheur « The first time this Unit is spent
 * each turn » entend l'évènement et pend sa ligne. Zéro occurrence au harnais (tous y ont un compte nul).
 */
$offduty = $source('s0-m90', 'offduty-malfini');
$heard = $blank($main);
$heard['seats'][0]['zones']['field'] = [$instance('s0-m90', 'offduty-malfini', 0)];
$heard['seats'][1]['zones']['field'] = [$instance('s1-u1', 'rita-wheeler-no-stupid-questions', 1)];
$advance('verb-spend-heard', $resolving($heard, $effect(1, $offduty), 'effects.1', [
    $binding('effects.1.target', ['s1-u1']),
]));

/*
 * `ready` exclu par une interdiction qui NOMME ses cartes — « ready up to 3 friendly Units » (saul-bright L1,
 * effects.0) sous l'effet à durée de memory-relapse (« It can't ready until your next turn », lu à `effects.1`
 * de sa ligne 0) qui nomme l'Unit : elle n'est pas redressée, rien n'est lié. Zéro occurrence au harnais.
 */
$saul = $source('s0-m90', 'saul-bright-stormrider');
$forbidden = $blank($main);
$forbidden['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0, 'spent'),
    $instance('s0-m90', 'saul-bright-stormrider', 0),
];
$forbidden['effects']['lasting'] = [[
    'source' => ['id' => 's0-m93', 'card' => 'memory-relapse', 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.1', 'cards' => ['s0-u1'], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 3,
]];
$advance('verb-ready-forbidden', $resolving($forbidden, $effect(1, $saul, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

/*
 * Le même `ready` sous la même interdiction SANS carte nommée : le PHP lit la classe du rôle (`ofClass()`,
 * fiche 3.27) — ici un `ref` sans types, qui ne couvre personne, l'Unit est redressée. Servi depuis la 3.27
 * et comparé à l'octet ; ce que le PHP rend est épinglé.
 */
$unread = $blank($main);
$unread['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0, 'spent'),
    $instance('s0-m90', 'saul-bright-stormrider', 0),
];
$unread['effects']['lasting'] = [[
    'source' => ['id' => 's0-m93', 'card' => 'memory-relapse', 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.1', 'cards' => [], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 3,
]];
$advance('verb-ready-forbidden-class', $resolving($unread, $effect(1, $saul, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

/*
 * Review 3.27 (C4) : le même `ready` sous l'interdiction de pacifica-netrunner (« a rival Unit can't ready
 * until your next turn », L0, `effects.0`) SANS carte nommée — la classe « rival Units » est lue
 * (`ofClass()`, fiche 3.27), elle couvre vraiment. `verb-ready-forbidden-class-rival` : pacifica controlled
 * par le Rival (siège 1), l'Unit du siège 0 est rivale de son contrôleur — couverte, elle reste dépensée.
 * `verb-ready-forbidden-class-friendly` : pacifica controlled par le siège 0, l'Unit du siège 0 est amie de
 * son contrôleur — non couverte, elle est redressée. `verb-ready-forbidden-class-seat` : pacifica controlled
 * par le siège 1 et la liaison nomme une Unit du siège 1 (écrite à la main, le PHP la lit sans re-valider,
 * comme les autres liaisons de ce vecteur) — `OrientHandler::turnable()` passe le siège de la CARTE à
 * `forbids`, pas celui de l'effet : amie du contrôleur, elle est redressée ; passer le siège de l'effet la
 * laisserait dépensée.
 */
$pacifica = static fn (int $controller): array => [[
    'source' => ['id' => "s$controller-m93", 'card' => 'pacifica-netrunner', 'owner' => $controller, 'seat' => $controller,
        'zone' => 'field', 'faceUp' => true, 'power' => 3],
    'controller' => $controller, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 3,
]];
$classRival = $blank($main);
$classRival['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0, 'spent'),
    $instance('s0-m90', 'saul-bright-stormrider', 0),
];
$classRival['effects']['lasting'] = $pacifica(1);
$advance('verb-ready-forbidden-class-rival', $resolving($classRival, $effect(1, $saul, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));
$classFriendly = $classRival;
$classFriendly['effects']['lasting'] = $pacifica(0);
$advance('verb-ready-forbidden-class-friendly', $resolving($classFriendly, $effect(1, $saul, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));
$classSeat = $blank($main);
$classSeat['seats'][0]['zones']['field'] = [$instance('s0-m90', 'saul-bright-stormrider', 0)];
$classSeat['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1, 'spent')];
$classSeat['effects']['lasting'] = $pacifica(1);
$advance('verb-ready-forbidden-class-seat', $resolving($classSeat, $effect(1, $saul, 1), 'effects.0', [
    $binding('effects.0.target', ['s1-u1']),
]));

/*
 * `defeat` d'une pièce déjà partie — « Defeat all other Units » (adam-smasher-metal-over-meat L0, effects.0) :
 * la liaison nomme une Unit rivale ET le Gear équipé à elle ; la défaite de l'Unit emporte son Gear au trash,
 * la seconde action ne trouve plus la pièce en jeu et ne fait rien (10.6.2). Zéro occurrence au harnais.
 */
$adam = $source('s0-m90', 'adam-smasher-metal-over-meat');
$gone = $blank($main);
$gone['seats'][0]['zones']['field'] = [$instance('s0-m90', 'adam-smasher-metal-over-meat', 0)];
$gone['seats'][1]['zones']['field'] = [
    $instance('s1-u1', 'corpo-security', 1),
    $instance('s1-g1', 'kiroshi-optics', 1, 'ready', true, 's1-u1'),
];
$advance('verb-defeat-already-gone', $resolving($gone, $effect(1, $adam), 'effects.0', [
    $binding('effects.0.target', ['s1-u1', 's1-g1']),
]));

/*
 * `defeat` rencontrant le remplacement du DEADMAN TRANSMITTER — « Defeat a rival Unit with cost 2 or less »
 * (caliber-totentanz-s-top-dog L0, effects.0) : le Gear équipé à la cible imprime « If this Unit would be
 * defeated, defeat its DEADMAN TRANSMITTER instead » — le remplacement se rencontre (`Replacements::met()`),
 * le PHP ouvre le pas `open_replacement`, servi depuis la fiche 3.26 et comparé à l'octet. Zéro occurrence au
 * harnais.
 */
$caliber = $source('s0-m90', 'caliber-totentanz-s-top-dog');
$deadman = $blank($main);
$deadman['seats'][0]['zones']['field'] = [$instance('s0-m90', 'caliber-totentanz-s-top-dog', 0)];
$deadman['seats'][1]['zones']['field'] = [
    $instance('s1-u1', 'corpo-security', 1),
    $instance('s1-g1', 'deadman-transmitter', 1, 'ready', true, 's1-u1'),
];
$advance('verb-defeat-deadman-open', $resolving($deadman, $effect(1, $caliber), 'effects.0', [
    $binding('effects.0.target', ['s1-u1']),
]));

/*
 * `play` d'un Program en payant — « Play a Program from your trash » (alt-cunningham-soulkiller-architect L1,
 * effects.0, pas « for free ») : le coût est payé comme de la main, puis le texte du Program se pend
 * (`EffectEngine::program()`), servi depuis la fiche 3.21 (proposition de la review 3.22) : le pas servi et le
 * texte en attente sont comparés à l'octet. Zéro occurrence au harnais.
 */
$altSkin = $source('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'legends');
// La Legend source est dépensée (le {Spend} du coût de son ability) : une Legend dépensée ne paie pas.
$program = $blank($main);
$program['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'spent')];
$program['seats'][0]['zones']['trash'] = [$hidden('s0-p1', 'synapse-burnout', 0)];
$program['seats'][0]['zones']['eddies'] = [$eddie('s0-e1', 'corpo-security', 0)];
$advance('verb-play-program-text', $resolving($program, $effect(1, $altSkin, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-p1']),
]));

/*
 * `play` d'un Gear qui écrit la marque « your first … each turn » — « Play a Gear with cost 2 or less from
 * your hand for free » (river-ward L0, effects.0, le porteur choisi) : viktor-vektor-drop-your-illusions est au
 * terrain et le Gear joué est CYBERWARE — `Gestures::played()` écrit la marque (`effects.oncePerTurn`), servi
 * depuis la fiche 3.25 : le pas rendu est comparé à l'octet. Zéro occurrence au harnais.
 */
$river = $source('s0-l1', 'river-ward-detective-on-the-hunt', 0, 'legends');
$gesture = $blank($main);
$gesture['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'river-ward-detective-on-the-hunt', 0)];
$gesture['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-m95', 'viktor-vektor-drop-your-illusions', 0),
];
$gesture['seats'][0]['zones']['hand'][] = $hidden('s0-g1', 'kiroshi-optics', 0);
$advance('verb-play-gestures-guard', $resolving($gesture, $effect(1, $river), 'effects.0', [
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.0.holder', ['s0-u1']),
]));

/*
 * `play` payé d'une Unit du trash — le même nœud « Play a Program from your trash » (alt-cunningham L1,
 * effects.0) avec une liaison écrite à la main qui nomme une Unit : le PHP lit le type de la CARTE, paie son
 * coût (2 €$, deux Eddies dépensées) et l'entre au terrain prête avec Lag. Toutes les occurrences du harnais
 * sont des `play` gratuits : la branche payée est l'aveu nommé que ce cas couvre.
 */
$paid = $blank($main);
$paid['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'spent')];
$paid['seats'][0]['zones']['trash'] = [$hidden('s0-u9', 'corpo-security', 0)];
$paid['seats'][0]['zones']['eddies'] = [
    $eddie('s0-e1', 'corpo-security', 0),
    $eddie('s0-e2', 'corpo-security', 0),
    $eddie('s0-e3', 'corpo-security', 0),
];
$advance('verb-play-paid-unit', $resolving($paid, $effect(1, $altSkin, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-u9']),
]));

/*
 * `play` d'une Legend — « You may play it for free » (judy-a-lvarez-nothing-to-doubt L0, effects.1, le « may »
 * appliqué) sur la carte du dessus du deck, une Legend : une Legend ne se joue pas par un effet (11.7.1.1),
 * rien n'est joué, le revealed sert `played` vide. Zéro occurrence au harnais.
 */
$judyNothing = $source('s0-m90', 'judy-a-lvarez-nothing-to-doubt');
$legend = $blank($main);
$legend['seats'][0]['zones']['field'] = [$instance('s0-m90', 'judy-a-lvarez-nothing-to-doubt', 0)];
$legend['seats'][0]['zones']['deck'] = array_merge(
    [$hidden('s0-c1', 'viktor-vektor-sit-down-and-relax', 0)],
    $legend['seats'][0]['zones']['deck'],
);
$advance('verb-play-legend-skipped', $resolving($legend, $effect(1, $judyNothing), 'effects.1', [
    $binding('effects.0.target', ['s0-c1']),
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-c1']),
]));

// Le même `play` sur une carte du terrain : hors main, trash et deck, elle n'est pas jouée (11.7.2). Zéro occurrence.
$onfield = $blank($main);
$onfield['seats'][0]['zones']['field'] = [
    $instance('s0-m90', 'judy-a-lvarez-nothing-to-doubt', 0),
    $instance('s0-u5', 'corpo-security', 0),
];
$advance('verb-play-from-field-refused', $resolving($onfield, $effect(1, $judyNothing), 'effects.1', [
    $binding('effects.0.target', ['s0-u5']),
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-u5']),
]));

// Le même `play` sur une carte qui n'est dans aucune zone : elle n'est pas jouée. Zéro occurrence.
$nowhere = $blank($main);
$nowhere['seats'][0]['zones']['field'] = [$instance('s0-m90', 'judy-a-lvarez-nothing-to-doubt', 0)];
$advance('verb-play-no-zone', $resolving($nowhere, $effect(1, $judyNothing), 'effects.1', [
    $binding('effects.0.target', ['s0-x9']),
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-x9']),
]));

// `play` impayable — « Play a Program from your trash » (alt-cunningham L1, effects.0) sans rien de prêt qui
// paie (l'Eddies area vide, la Legend source dépensée) : le coût ne peut pas être payé, la carte n'est pas jouée
// (11.7.1.1, 11.7.1.2). Zéro occurrence au harnais.
$unpayable = $blank($main);
$unpayable['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'spent')];
$unpayable['seats'][0]['zones']['trash'] = [$hidden('s0-p1', 'synapse-burnout', 0)];
$advance('verb-play-unpayable', $resolving($unpayable, $effect(1, $altSkin, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-p1']),
]));

/*
 * `give` de « these effects » — « Give a friendly Unit these effects » (gunpoint-diplomacy L0, effects.0) : l'Unit
 * choisie est liée, puis le choix `instead` qui suit est lu — ici sa condition (moins de Street Cred qu'un
 * Rival) est FAUSSE (5 contre 3), la lecture reprend aux options du `give`. Zéro occurrence au harnais.
 */
$gunpoint = $held('s0-m94', 'gunpoint-diplomacy');
$giveEffects = $blank($main);
$giveEffects['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$giveEffects['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 5]];
$giveEffects['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd8', 'value' => 3]];
$advance('verb-give-these-effects', $resolving($giveEffects, $effect(1, $gunpoint), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

// Le même `give` avec la condition du choix `instead` VRAIE (3 contre 5) : la lecture reprend au choix, le
// revealed sert `passed: instead`. Zéro occurrence au harnais.
$giveInstead = $blank($main);
$giveInstead['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$giveInstead['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 3]];
$giveInstead['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd8', 'value' => 5]];
$advance('verb-give-these-effects-instead', $resolving($giveInstead, $effect(1, $gunpoint), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

/*
 * Review 3.22, section 2.1 — `Counted::times()` branche `ref` : « Give a friendly Unit +1 power this turn for
 * each of its equipped Gear » (dum-dum-maelstrom-triggerman L1, effects.0). Les Gears ÉQUIPÉS à l'Unit choisie
 * comptent (2 ici), celui qui ne l'est pas ne compte pas : montant 1 × 2 = +2. Les 27 `give.foreach` du harnais
 * sont tous de la branche `PrintedTargets` (jackie-welles-ride-or-die-choom) : cette branche `ref` n'y a aucune
 * occurrence, ce cas la prouve.
 */
$dumdum = $source('s0-l1', 'dum-dum-maelstrom-triggerman', 0, 'legends');
$foreachRef = $blank($main);
$foreachRef['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'dum-dum-maelstrom-triggerman', 0)];
$foreachRef['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u1'),
    $instance('s0-g2', 'mandibular-upgrade', 0, 'ready', true, 's0-u1'),
    $instance('s0-g3', 'riot-shield', 0), // non équipé : ne compte pas
];
$advance('verb-give-foreach-ref', $resolving($foreachRef, $effect(1, $dumdum, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

/*
 * Review 3.22, section 2.2 — la power COURANTE de la source d'un `lose_power` : « A rival Unit loses power equal
 * to this Unit's power this turn » (rogue-amendiares-queen-of-the-afterlife L1, effects.0), la source AU TERRAIN
 * avec un Gear équipé (kiroshi-optics, power 1) : `CurrentPower::of()` vaut 4 + 1 = 5, pas la power imprimée 4.
 * Les 8 occurrences du harnais donnent −4 (power imprimée) : une lecture « imprimée » passerait, ce cas
 * discrimine.
 */
$rogueThere = $source('s0-m90', 'rogue-amendiares-queen-of-the-afterlife');
$current = $blank($main);
$current['seats'][0]['zones']['field'] = [
    $instance('s0-m90', 'rogue-amendiares-queen-of-the-afterlife', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-m90'),
];
$current['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('verb-lose-power-current', $resolving($current, $effect(1, $rogueThere, 1), 'effects.0', [
    $binding('effects.0.actor', ['s1-u1']),
]));

/*
 * Review 3.22, section 2.3 — un Gear joué par effet qui saute une ligne héritée : « Reveal the top card of your
 * deck. You may play it for free » (judy-a-lvarez-nothing-to-doubt L0, effects.1, le « may » appliqué) sur
 * zhuo-maine-s-answer, dont la ligne héritée `[CHROME 2]` est `unparsed`. Le PHP SERT le jeu et rapporte
 * `skipped` du genre `equip` (`PlayACard::skipped()`, lu par `enter()` sur les deux chemins) ; le chemin de la
 * main Rust refuse le même Gear (refus de trop livré en 3.8, hors de cette fiche). Ce cas prouve le canal
 * `skipped` du chemin effet.
 */
$judyZhuo = $source('s0-m90', 'judy-a-lvarez-nothing-to-doubt');
$zhuo = $blank($main);
$zhuo['seats'][0]['zones']['field'] = [
    $instance('s0-m90', 'judy-a-lvarez-nothing-to-doubt', 0),
    $instance('s0-u1', 'corpo-security', 0),
];
$zhuo['seats'][0]['zones']['deck'] = array_merge(
    [$hidden('s0-g1', 'zhuo-maine-s-answer', 0)],
    $zhuo['seats'][0]['zones']['deck'],
);
$advance('verb-play-gear-skipped-equip', $resolving($zhuo, $effect(1, $judyZhuo), 'effects.1', [
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-g1']),
    $binding('effects.1.holder', ['s0-u1']),
]));

/*
 * Review 3.22, section 1 — la dépense des effets « your next Program » qu'un `play` de Program GRATUIT fait :
 * « You may play it for free » (judy-a-lvarez-nothing-to-doubt L0, effects.1) sur synapse-burnout, avec l'effet à
 * durée d'alt-cunningham-soulkiller-architect L0 (« Your next Program this turn plays for -1 €$ … ») en vigueur.
 * Le PHP dépense cet effet dans `Gestures::played()` AVANT de pendre le texte (`EffectEngine::program()`) — servi
 * depuis la fiche 3.25 (`Gestures::played()` puis `Gestures::next()`), dans l'ordre de lecture du PHP : le pas
 * rendu (l'effet dépensé, le texte pendu) est comparé à l'octet.
 */
$judyNext = $source('s0-m90', 'judy-a-lvarez-nothing-to-doubt');
$nextProgram = $blank($main);
$nextProgram['seats'][0]['zones']['field'] = [$instance('s0-m90', 'judy-a-lvarez-nothing-to-doubt', 0)];
$nextProgram['seats'][0]['zones']['legends'] = [$instance('s0-l2', 'alt-cunningham-soulkiller-architect', 0, 'spent')];
$nextProgram['seats'][0]['zones']['deck'] = array_merge(
    [$hidden('s0-p1', 'synapse-burnout', 0)],
    $nextProgram['seats'][0]['zones']['deck'],
);
$nextProgram['effects']['lasting'] = [[
    'source' => ['id' => 's0-l2', 'card' => 'alt-cunningham-soulkiller-architect', 'owner' => 0, 'seat' => 0, 'zone' => 'legends', 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => -1,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
]];
$advance('verb-play-program-next-program', $resolving($nextProgram, $effect(1, $judyNext), 'effects.1', [
    $binding('effects.0.target', ['s0-p1']),
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-p1']),
]));

/*
 * Review 3.25, A5.1 — l'offre `choose_targets` d'un `play` PAYANT filtrée par le COÛT CHANGÉ
 * (`PayableTargets::cost()` → `ProgramCost::of()` puis `Gestures::playCost()`, E8/2.23.6, 11.7.1.1) : le même nœud
 * « Play a Program from your trash » (alt-cunningham L1, effects.0) sous l'effet « your next Program » de sa L0 en
 * vigueur (entrée `lasting` écrite à la main, `amount` −1). Le trash tient take-control (2 €$) et
 * appetite-for-destruction (3 €$), le siège a 2 €$ payables : au coût CHANGÉ (−1, plancher 1) take-control coûte 1
 * et appetite-for-destruction 2 — les DEUX sont offerts ; au coût imprimée appetite (3 > 2) ne le serait pas.
 * Zéro occurrence au harnais (toutes ses occurrences de `play` sont gratuites, sans filtre de payable).
 */
$altSkin = $source('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'legends');
$nextProgramLasting = [[
    'source' => ['id' => 's0-l1', 'card' => 'alt-cunningham-soulkiller-architect', 'owner' => 0, 'seat' => 0, 'zone' => 'legends', 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => -1,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
]];
$payableOffer = $blank($main);
$payableOffer['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'spent')];
$payableOffer['seats'][0]['zones']['trash'] = [
    $hidden('s0-p1', 'take-control', 0),
    $hidden('s0-p2', 'appetite-for-destruction', 0),
];
$payableOffer['seats'][0]['zones']['eddies'] = [
    $eddie('s0-e1', 'corpo-security', 0),
    $eddie('s0-e2', 'corpo-security', 0),
];
$payableOffer['effects']['lasting'] = $nextProgramLasting;
$payableOffer['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$offer('offer-play-payable-changed', $resolving($payableOffer, $effect(1, $altSkin, 1), 'effects.0'));

/*
 * Review 3.25, A5.2 — le paiement RÉDUIT d'un `play` payant sous le même effet : take-control (2 €$ imprimés)
 * joué depuis le trash sous « your next Program » (−1, plancher 1) coûte 1 — le pas rendu montre UNE Eddie
 * dépensée (pas deux) et l'effet à durée DÉPESÉ par le Program joué (`Gestures::played()`). Sans la lecture du
 * coût changé, deux Eddies seraient dépensées. Zéro occurrence au harnais.
 */
$reducedPayment = $blank($main);
$reducedPayment['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'spent')];
$reducedPayment['seats'][0]['zones']['trash'] = [$hidden('s0-p1', 'take-control', 0)];
$reducedPayment['seats'][0]['zones']['eddies'] = [
    $eddie('s0-e1', 'corpo-security', 0),
    $eddie('s0-e2', 'corpo-security', 0),
];
$reducedPayment['effects']['lasting'] = $nextProgramLasting;
$advance('verb-play-paid-reduced', $resolving($reducedPayment, $effect(1, $altSkin, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-p1']),
]));

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

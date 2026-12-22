<?php

/*
 * Le vecteur PHP des verbes des Gigs et des Eddies (cyberpunk E11/3.23) : les verbes de la fiche — `steal`,
 * `set`, `swap`, `reroll`, `adjust`, `increase`, `decrease`, `add`, `sell`, `pay` — rendus par le moteur PHP
 * tel qu'il est sur des états écrits à la main, relus par `native/cyberpunk/tests/gigs_vector.rs`. Il se
 * rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/gigs-vector.php \
 *       > native/cyberpunk/tests/gigs-vector.json
 *
 * Les cas servis comparent les octets du pas `resolve_instruction` (l'état moved, le revealed dans l'ordre
 * des clefs du PHP). Ils couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro
 * occurrence, l'aveu nommé que ce vecteur couvre : le `steal` par un joueur (sans acteur), le `steal` dont
 * l'acteur est le porteur d'un Gear, le `steal` entendu qui pend des lignes, le `steal` sans dé adverse, le
 * `steal` rencontrant une marque de remplacement DÉCIDÉE (appliquée ou refusée, ou ne nommant qu'un des
 * deux dés choisis — le corps à trois clefs `gigs` + `pending` + `replaced`), le `steal` qui fait gagner en
 * overtime et son jumeau hors overtime (1.11, 1.13, lus par l'exécuteur après l'instruction), la forme
 * « fewer » sans corps, le `steal` réduit par « steals 1 fewer Gig » et le `swap` entendu par meredith-stout
 * (servis depuis la fiche 3.25), le `swap` des deux dés d'un même côté (FAQ A113), l'ajustement qui sortirait des
 * faces, la direction « decrease » lue dans l'option de la liaison, le montant imprime sans liaison, la
 * cible `ref` d'un Gig, le `reroll` entendu (min ou max), l'`add` vide, l'`add` d'une Legend (retirée du
 * jeu) et d'une Unit avec ses Gears, le `sell` vide, et le verbe `pay` entier (payé, à découvert,
 * entendu) — les 7 occurrences du harnais, refusées jadis par la garde de genre, sont servies depuis la
 * 3.26 et comparées à l'octet.
 *
 * Ajoutés par la review : le `reroll` sous hasard DÉCLARÉ — valeur valide servie, valeur hors des faces et
 * rien de déclaré épinglés dans `error` (classe et message de l'exception du PHP, que le test Rust assert
 * à l'identique : aucune valeur silencieuse là où le PHP lève).
 *
 * Les cas que ce port ne sert pas épinglent ce que le PHP rend, et le test Rust assert le « non porté » qui
 * nomme la fiche : aucun cas ne rend « non porté » depuis les fiches 3.25 et 3.26 — le `steal` d'un acteur
 * que « steals 1 fewer Gig » réduit (lecture `StealsFewer`, servie depuis la 3.25), le `swap` entendu par
 * meredith-stout (lecture de power persistante, servie depuis la 3.25) et le `steal` rencontrant le
 * remplacement d'Alt Cunningham, nouveau ou en attente (servi depuis la 3.26), sont tous comparés à l'octet.
 *
 * Les liaisons (`done`, `bound`) et les marques sont écrites à la main, comme les états : une liaison qui
 * nomme un dé que le nœud ne désignerait pas (un `swap` des deux dés du même côté, un `add` liant une
 * Legend sur un nœud « 1 BRAINDANCE Program ») épingle la branche du gestionnaire, que le PHP lit sans
 * re-valider. Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Chance\RefusedDraw;
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredTops;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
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

$out = ['advance' => []];

$advance = static function (string $name, array $payload, ?array $declared = null) use (&$out, $referee, $cards): void {
    $state = GameState::fromArray($payload);
    $case = ['state' => ParityBodies::json($state->toArray())];
    if (null !== $declared) {
        $case['declared'] = $declared;
    }
    try {
        if (null === $declared) {
            $ref = $referee($state);
        } else {
            // Une partie déclarée, composée comme `DeclaredGame::of()` le fait : le referee sur les
            // tirages traduits de la déclaration (`DeclaredSetupDraws`), le hasard lu dedans.
            $declaration = Declaration::fromArray($declared);
            $draws = new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $state));
            $ref = Referee::for($state, $draws, $cards, $cards->abilities());
        }
        $step = $ref->advance($state);
        $case['result'] = null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray()));
    } catch (RefusedDraw | UndeclaredDraw $e) {
        // Le PHP lève : le cas épingle l'exception (sa classe et son message), le test Rust assert le
        // même refus du même message — aucune valeur silencieuse là où le PHP lève.
        $case['result'] = null;
        $case['error'] = ['class' => (new \ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()];
    }
    $out['advance'][$name] = $case;
};

/*
 * `steal` par un JOUEUR — « The first time this Unit steals 1 or more Gigs each turn » (gorilla-arms L1,
 * effects.0) dont la source gît au trash : aucun acteur (ni rôle `actor`, ni source au terrain ou au
 * Legends area), le joueur vole — l'occurrence n'a pas d'acteur, son siège est le contrôleur. Zéro
 * occurrence au harnais (le seul `steal` avec dés déplacés y a un acteur).
 */
$gorillaAway = $source('s0-g90', 'gorilla-arms', 0, 'trash');
$player = $blank($main);
$player['seats'][0]['zones']['trash'] = [$hidden('s0-g90', 'gorilla-arms', 0)];
$player['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$advance('gig-steal-player', $resolving($player, $effect(1, $gorillaAway, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * `steal` dont l'acteur est le PORTEUR du Gear source — le même nœud (gorilla-arms L1, effects.0) avec la
 * source au terrain, équipée à une Unit : `StealHandler::actor()` rend le porteur. Le déclencheur
 * « first time each turn » de la ligne entend le vol et se pend (sa marque du tour s'écrit). Zéro
 * occurrence au harnais sous cette forme.
 */
$gorillaHeld = $source('s0-g90', 'gorilla-arms');
$holder = $blank($main);
$holder['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$holder['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$advance('gig-steal-gear-holder', $resolving($holder, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * `steal` ENTENDU qui pend des lignes — le même nœud équipé à wraith-marauders, dont le déclencheur
 * « When this Unit steals a Gig » (L0, exécuté) rencontre l'occurrence : deux effets en attente, le corps
 * sert `pending`. Zéro occurrence au harnais.
 */
$wraith = $blank($main);
$wraith['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'wraith-marauders', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$wraith['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$advance('gig-steal-heard', $resolving($wraith, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * `steal` sans dé adverse — le même nœud (source au trash) dont la liaison nomme un dé DU contrôleur :
 * aucune action (`$located[0] === 1 - $controller` échoue), rien ne bouge, rien n'est lié (10.6.1). Zéro
 * occurrence au harnais.
 */
$own = $blank($main);
$own['seats'][0]['zones']['trash'] = [$hidden('s0-g90', 'gorilla-arms', 0)];
$own['seats'][0]['zones']['gig'] = [$die(0, 'd6', 4)];
$advance('gig-steal-nothing', $resolving($own, $effect(1, $gorillaAway, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(0, 'd6')]),
]));

/*
 * `steal` rencontrant une marque de remplacement DÉCIDÉE appliquée — `Replaced::of()` : l'action est
 * remplacée, le dé reste à sa place, le corps sert `replaced` (`Action::toArray()`) et la marque est
 * effacée (`Replacements::cleared()`). Zéro occurrence au harnais.
 */
$replaced = $blank($main);
$replaced['seats'][0]['zones']['trash'] = [$hidden('s0-g90', 'gorilla-arms', 0)];
$replaced['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$replaced['effects']['replaced'] = [[
    'card' => 's1-m90', 'line' => 1, 'verb' => 'steal', 'cards' => [],
    'dice' => [$identity(1, 'd6')], 'applied' => true,
]];
$advance('gig-steal-replaced', $resolving($replaced, $effect(1, $gorillaAway, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

// La même marque DÉCIDÉE refusée (`applied: false`) : `Replacements::pass()` appelle quand même `met()`
// (aucun Alt Cunningham en jeu, rien ne rencontre), le dé part et la marque est effacée. Zéro occurrence.
$declined = $replaced;
$declined['effects']['replaced'][0]['applied'] = false;
$advance('gig-steal-mark-false', $resolving($declined, $effect(1, $gorillaAway, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * La forme « fewer » SANS corps — « A rival Unit steals 1 fewer Gig this turn » (take-control L0,
 * effects.0) dont l'acteur lié est un Gear du terrain : `PowerGift::body()` ne le retient pas, rien
 * n'est écrit ni lié (10.6.1) — la durée est lue AVANT, elle existe (`this_turn`). Zéro occurrence au
 * harnais (les 11 y ont un corps).
 */
$takeControl = $held('s0-m94', 'take-control');
$fewerNothing = $blank($main);
$fewerNothing['seats'][0]['zones']['field'] = [$instance('s0-g1', 'kiroshi-optics', 0)];
$fewerNothing['seats'][1]['zones']['field'] = [$instance('s1-u1', 'corpo-security', 1)];
$advance('gig-steal-fewer-nobody', $resolving($fewerNothing, $effect(1, $takeControl), 'effects.0', [
    $binding('effects.0.actor', ['s0-g1']),
]));

/*
 * `swap` des deux dés d'UN MÊME côté — « You may swap a friendly Gig with a rival Gig » (maxtac-av L0,
 * effects.0, le « may » appliqué) dont les deux dés liés gisent dans la zone du même siège (le d8 adverse
 * y a été volé plus tôt) : FAQ A113, rien ne bouge, rien n'est lié. Zéro occurrence au harnais.
 */
$maxtac = $source('s0-u2', 'maxtac-av');
$sameSide = $blank($main);
$sameSide['seats'][0]['zones']['field'] = [$instance('s0-u2', 'maxtac-av', 0)];
$sameSide['seats'][0]['zones']['gig'] = [$die(0, 'd6', 3), $die(1, 'd8', 5)];
$advance('gig-swap-same-seat', $resolving($sameSide, $effect(1, $maxtac), 'effects.0', [
    $binding('effects.0.modality'),
    $binding('effects.0.target', [], [$identity(0, 'd6')]),
    $binding('effects.0.object', [], [$identity(1, 'd8')]),
]));

/*
 * `adjust` qui sortirait des faces — « {Spend} Adjust a Gig by 1 » (muamar-reyes-el-capita-n L2, effects.0) sur
 * un d4 montrant 4, dont la liaison écrite à la main au montant nomme 1 dans la direction « increase »
 * (`option` absente) : 5 n'est pas une face du d4, 6.3.3, l'effet échoue, rien n'est lié. L'offre ne servirait
 * jamais ce nombre (`Adjustment::numbers()` borne par les faces) — la liaison est écrite à la main, comme les
 * états, et le gestionnaire la lit sans re-valider. Zéro occurrence au harnais (aucun ajustement n'y sort des
 * faces).
 */
$muamar = $source('s0-l1', 'muamar-reyes-el-capita-n', 0, 'legends');
$faces = $blank($main);
$faces['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'muamar-reyes-el-capita-n', 0)];
$faces['seats'][0]['zones']['gig'] = [$die(0, 'd4', 4)];
$advance('gig-adjust-faces', $resolving($faces, $effect(1, $muamar, 2), 'effects.0', [
    $binding('effects.0.target', [], [$identity(0, 'd4')]),
    $binding('effects.0.amount', [], [], 1),
]));

/*
 * `adjust` dans la direction « decrease » lue dans l'OPTION de la liaison — « Adjust a Gig by up to 1 »
 * (afterparty-at-lizzie-s L0, effects.0, Program tenu) répondu `n-1` : la liaison lie `amount: 1,
 * option: 1` (`Adjustment::DECREASE`), le delta vaut −1, le d6 passe de 3 à 2. Zéro occurrence au
 * harnais sous cette direction épinglée.
 */
$afterparty = $held('s0-m95', 'afterparty-at-lizzie-s');
$direction = $blank($main);
$direction['seats'][0]['zones']['gig'] = [$die(0, 'd6', 3)];
$advance('gig-adjust-direction', $resolving($direction, $effect(1, $afterparty), 'effects.0', [
    $binding('effects.0.target', [], [$identity(0, 'd6')]),
    $binding('effects.0.amount', [], [], 1, 1),
]));

/*
 * `increase` d'une cible `ref` — « increase it by up to 5 » (v-roamer-of-the-badlands L0, effects.0) :
 * le dé que la liaison de l'antécédent nomme (`triggers.0.event.target`, liée à la main) est celui qui
 * change, du montant choisi (liaison `amount: 3`). Zéro occurrence au harnais sous cette forme épinglée.
 */
$roamer = $source('s0-u3', 'v-roamer-of-the-badlands');
$ref = $blank($main);
$ref['seats'][0]['zones']['field'] = [$instance('s0-u3', 'v-roamer-of-the-badlands', 0)];
$ref['seats'][1]['zones']['gig'] = [$die(1, 'd8', 4)];
$advance('gig-increase-ref', $resolving($ref, $effect(1, $roamer, 0, [
    $binding('triggers.0.event.target', [], [$identity(1, 'd8')]),
]), 'effects.0', [
    $binding('effects.0.amount', [], [], 3),
]));

/*
 * `reroll` ENTENDU — « you may ignore the result and reroll it once » (kerry-eurodyne L0) : le `reroll` est
 * effects.1, lié `if_you_do` à l'`ignore` d'effects.0 — la liaison de celui-ci, écrite à la main au chemin
 * `effects.0`, est ce que le lien lit (`Executor::passed()`) ; la cible `ref` lit la liaison de l'antécédent
 * (`triggers.0.event.target`). Le jet tombe sur le 6 — le rang 0 de la graine 7 donne le max du d6 —, le
 * déclencheur « When you roll a min or max value on a Gig » (kerry L1, exécuté) rencontre l'occurrence `roll`
 * et se pend : le corps sert `pending`. Zéro occurrence au harnais sous ce compte épinglé.
 */
$kerry = $source('s0-l2', 'kerry-eurodyne-axe-attitude-audience', 0, 'legends');
$rerollHeard = $blank($main);
$rerollHeard['seats'][0]['zones']['legends'] = [$instance('s0-l2', 'kerry-eurodyne-axe-attitude-audience', 0)];
$rerollHeard['seats'][0]['zones']['gig'] = [$die(0, 'd6', 3)];
$advance('gig-reroll-heard', $resolving($rerollHeard, $effect(1, $kerry, 0, [
    $binding('triggers.0.event.target', [], [$identity(0, 'd6')]),
    $binding('effects.0', [], [$identity(0, 'd6')]),
]), 'effects.1'));

/*
 * `add` VIDE — « add 1 BRAINDANCE Program from your trash to your hand » (v-streetkid L0, effects.1) dont
 * la liaison liée est VIDE (« rien trouvé », 11.17.4.1) : aucune carte, `Moves::move` ne déplace rien,
 * le corps sert `moved: []` et rien n'est lié. Zéro occurrence au harnais.
 */
$streetkid = $source('s0-l3', 'v-streetkid', 0, 'legends');
$addEmpty = $blank($main);
$addEmpty['seats'][0]['zones']['legends'] = [$instance('s0-l3', 'v-streetkid', 0)];
$advance('gig-add-empty', $resolving($addEmpty, $effect(1, $streetkid), 'effects.1', [
    $binding('effects.1.target', []),
]));

/*
 * `add` d'une LEGEND — le même nœud (v-streetkid L0, effects.1) dont la liaison écrite à la main nomme
 * une Legend de la main : `Moves::move` la retire du JEU à la place (4.4.1) — face visible, dernière de
 * la pile `removed`, le `moved` sert `to: removed`. Le PHP lit la liaison sans re-valider le type. Zéro
 * occurrence au harnais.
 */
$addLegend = $blank($main);
$addLegend['seats'][0]['zones']['legends'] = [$instance('s0-l3', 'v-streetkid', 0)];
$addLegend['seats'][0]['zones']['hand'][] = $hidden('s0-l9', 'viktor-vektor-sit-down-and-relax', 0);
$advance('gig-add-legend', $resolving($addLegend, $effect(1, $streetkid), 'effects.1', [
    $binding('effects.1.target', ['s0-l9']),
]));

/*
 * `add` d'une Unit AVEC ses Gears — « Add another Unit from your trash to your hand » (screw-lovelorn-fool
 * L0, effects.0) dont la liaison nomme une Unit du terrain portant un Gear équipé : `Moves::take()` emporte
 * la carte PUIS ses Gears, déséquipés, sans orientation ni Lag (4.12, 5.3.2.2), le `moved` les liste dans
 * cet ordre. Zéro occurrence au harnais.
 */
$screw = $source('s0-u4', 'screw-lovelorn-fool');
$gears = $blank($main);
$gears['seats'][0]['zones']['field'] = [
    $instance('s0-u4', 'screw-lovelorn-fool', 0),
    $instance('s0-u5', 'corpo-security', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u5'),
];
$advance('gig-add-gears', $resolving($gears, $effect(1, $screw), 'effects.0', [
    $binding('effects.0.target', ['s0-u5']),
]));

/*
 * `sell` VIDE — « Sell the top card of your deck » (bootleg-black-sapphire-show L0, effects.0, Program
 * tenu) dont la liaison liée est vide : rien n'est vendu, le corps sert `moved: []`. Zéro occurrence au
 * harnais.
 */
$bootleg = $held('s0-m96', 'bootleg-black-sapphire-show');
$sellEmpty = $blank($main);
$sellEmpty['seats'][0]['zones']['deck'] = [$hidden('s0-c1', 'corpo-security', 0)];
$advance('gig-sell-empty', $resolving($sellEmpty, $effect(1, $bootleg), 'effects.0', [
    $binding('effects.0.target', []),
]));

/*
 * `pay` PAYÉ — « You may pay 2 €$. If you do, … » (el-sombrero L0, effects.0, le « may » appliqué) :
 * deux Eddies prêtes paient, chacune dépensée, le corps sert `paid`, `spent` et `pending` (nul : une
 * Eddie n'entend pas). Zéro occurrence au harnais sous cette forme — les 7 y sont servies depuis la 3.26
 * (la garde de genre levée) et comparées à l'octet ; ce vecteur prouve le verbe entier.
 */
$sombrero = $source('s0-u6', 'el-sombrero-n-la-venganza-lenta');
$paid = $blank($main);
$paid['seats'][0]['zones']['field'] = [$instance('s0-u6', 'el-sombrero-n-la-venganza-lenta', 0)];
$paid['seats'][0]['zones']['eddies'] = [
    $eddie('s0-e1', 'corpo-security', 0),
    $eddie('s0-e2', 'corpo-security', 0),
];
$advance('gig-pay-served', $resolving($paid, $effect(1, $sombrero), 'effects.0', [
    $binding('effects.0.modality'),
]));

// Le même `pay` À DÉCOUVERT — une seule Eddie prête : 11.1.2, en entier ou pas du tout, le corps vaut
// `['paid' => 0]`, rien n'est lié, l'état reste tel quel. Zéro occurrence au harnais.
$short = $paid;
$short['seats'][0]['zones']['eddies'] = [
    $eddie('s0-e1', 'corpo-security', 0),
    $eddie('s0-e2', 'corpo-security', 0, 'spent'),
];
$advance('gig-pay-shortfall', $resolving($short, $effect(1, $sombrero), 'effects.0', [
    $binding('effects.0.modality'),
]));

/*
 * `pay` ENTENDU — le même nœud payé par une Eddie et une Legend prête face cachée du Legends area, à qui
 * zetatech-faceplate est équipé : la Legend dépensée est un évènement `spend` que la ligne héritée du Gear
 * (« this Unit or Legend is spent », L1 exécuté) entend et pend — le corps sert `pending`. Zéro occurrence
 * au harnais.
 */
$payHeard = $blank($main);
$payHeard['seats'][0]['zones']['field'] = [$instance('s0-u6', 'el-sombrero-n-la-venganza-lenta', 0)];
$payHeard['seats'][0]['zones']['eddies'] = [$eddie('s0-e1', 'corpo-security', 0)];
$payHeard['seats'][0]['zones']['legends'] = [
    $instance('s0-l4', 'viktor-vektor-sit-down-and-relax', 0, 'ready', false),
    $instance('s0-g2', 'zetatech-faceplate', 0, 'ready', true, 's0-l4'),
];
$advance('gig-pay-heard', $resolving($payHeard, $effect(1, $sombrero), 'effects.0', [
    $binding('effects.0.modality'),
]));

/*
 * A2 (review) — `steal` qui fait GAGNER en overtime — 1.11, 1.13 : sept dés ou plus dans la zone de Gig
 * amie, en overtime, font gagner aussitôt, même au milieu de la résolution d'un effet
 * (`OvertimeWin::checked()` lu par l'exécuteur après chaque instruction). Le siège 0 tient six dés, le
 * `steal` de gorilla-arms équipé à corps-security y importe un septième : le pas sert le corps du vol ET
 * l'état porte `result {winner, cause: overtime}`, `request: null`. Zéro occurrence au harnais.
 */
$sixGigs = [
    $die(0, 'd4', 2), $die(0, 'd6', 3), $die(0, 'd8', 5),
    $die(0, 'd10', 7), $die(0, 'd12', 9), $die(0, 'd20', 11),
];
$overtimeWin = $blank($main);
$overtimeWin['overtime'] = true;
$overtimeWin['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$overtimeWin['seats'][0]['zones']['gig'] = $sixGigs;
$overtimeWin['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$advance('gig-steal-overtime-win', $resolving($overtimeWin, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * A2 (review), jumeau — le MÊME `steal` hors overtime : le septième dé entre dans la zone, aucun
 * résultat n'est écrit (1.10 attend la Start Phase). Le cas discrimine la lecture du drapeau
 * `overtime` : un moteur qui vérifierait toujours écrirait un résultat ici.
 */
$overtimeTwin = $overtimeWin;
$overtimeTwin['overtime'] = false;
$advance('gig-steal-overtime-twin', $resolving($overtimeTwin, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

/*
 * A3a (review) — `steal` dont les deux dés choisis ont des sorts DIFFÉRENTS : une marque décidée
 * appliquée ne nomme que le d8, le d6 part. Le corps sert les TROIS clefs — `gigs` (le d6 déplacé),
 * `pending`, `replaced` (l'action du d8, `Action::toArray()`) —, la liaison ne lie que le d6 et la
 * marque est effacée. Zéro occurrence au harnais.
 */
$splitFate = $blank($main);
$splitFate['seats'][0]['zones']['trash'] = [$hidden('s0-g90', 'gorilla-arms', 0)];
$splitFate['seats'][1]['zones']['gig'] = [$die(1, 'd6', 2), $die(1, 'd8', 5)];
$splitFate['effects']['replaced'] = [[
    'card' => 's1-m90', 'line' => 1, 'verb' => 'steal', 'cards' => [],
    'dice' => [$identity(1, 'd8')], 'applied' => true,
]];
$advance('gig-steal-split-fate', $resolving($splitFate, $effect(1, $gorillaAway, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6'), $identity(1, 'd8')]),
]));

/*
 * A4 (review) — `reroll` sous hasard DÉCLARÉ — la même instruction que `gig-reroll-heard` (kerry
 * L0.effects.1, lien `if_you_do` tenu par la liaison de l'`ignore` au chemin `effects.0`), mais la
 * partie n'a pas de graine : le referee est composé sur la déclaration, comme `DeclaredGame::of()`.
 * Au tour commencé, `DeclaredSetupDraws::at()` lit les `gigs` du siège actif à l'état
 * (`DeclaredGigRolls::at()`) : six dés moins ceux encore en Fixer area, soit l'index 0 ici.
 */
$declaredMain = $main;
$declaredMain['seed'] = null;
$rerollDeclared = $blank($declaredMain);
$rerollDeclared['seats'][0]['zones']['legends'] = [$instance('s0-l2', 'kerry-eurodyne-axe-attitude-audience', 0)];
$rerollDeclared['seats'][0]['zones']['gig'] = [$die(0, 'd6', 3)];
$kerryDeclared = $effect(1, $kerry, 0, [
    $binding('triggers.0.event.target', [], [$identity(0, 'd6')]),
    $binding('effects.0', [], [$identity(0, 'd6')]),
]);

// Valeur valide : la déclaration donne 5 au premier jet du siège actif, dans [1, 6] — le d6 passe de
// 3 à 5, un tirage de plus, le jet entendu (5 n'est ni min ni max : rien ne pend).
$advance('gig-reroll-declared-valid', $resolving($rerollDeclared, $kerryDeclared, 'effects.1'), [
    'rolls' => [[7, 3]], 'gigs' => [[5], []],
]);

// Valeur hors des faces : la déclaration donne 9, le d6 tire dans [1, 6] — le PHP lève `RefusedDraw`
// (« Draw 0: the declaration gives 9; the game draws an integer in [1, 6]. »), épinglé dans `error`.
$advance('gig-reroll-declared-refused', $resolving($rerollDeclared, $kerryDeclared, 'effects.1'), [
    'rolls' => [[7, 3]], 'gigs' => [[9], []],
]);

// Rien de déclaré : les `gigs` du siège actif sont vides — le PHP lève `UndeclaredDraw`
// (« Draw 0: the declaration of the game declares no draw at this rank. »), épinglé dans `error`.
$advance('gig-reroll-declared-undeclared', $resolving($rerollDeclared, $kerryDeclared, 'effects.1'), [
    'rolls' => [[7, 3]], 'gigs' => [[], []],
]);

/*
 * `steal` d'un acteur que « steals 1 fewer Gig » réduit — l'effet à durée de take-control (L0, effects.0,
 * `amount` nul) nomme wraith-marauders, et le `steal` de gorilla-arms équipé à wraith choisit DEUX dés :
 * le PHP lit `StealsFewer::of()` et n'en déplace qu'un. Servi depuis la fiche 3.25 (lecture persistante
 * `StealsFewer`), comparé à l'octet.
 */
$fewerActor = $blank($main);
$fewerActor['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'wraith-marauders', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$fewerActor['seats'][1]['zones']['gig'] = [$die(1, 'd6', 2), $die(1, 'd8', 5)];
$fewerActor['effects']['lasting'] = [[
    'source' => ['id' => 's0-m94', 'card' => 'take-control', 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-u1'], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
]];
$advance('gig-steal-fewer', $resolving($fewerActor, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6'), $identity(1, 'd8')]),
]));

/*
 * `swap` ENTENDU par meredith-stout — « When a Rival adjusts or swaps 1 or more friendly Gigs »
 * (meredith-stout L2, exécuté) en jeu face visible chez le rival, et le `swap` de maxtac-av qui échange
 * un de ses Gigs : le PHP pend la ligne (sa power se lit, sa ligne persistante comprise). Servi depuis la
 * fiche 3.25 (lecture de power persistante), comparé à l'octet.
 */
$swapHeard = $blank($main);
$swapHeard['seats'][0]['zones']['field'] = [$instance('s0-u2', 'maxtac-av', 0)];
$swapHeard['seats'][0]['zones']['gig'] = [$die(0, 'd6', 3)];
$swapHeard['seats'][1]['zones']['field'] = [$instance('s1-u7', 'meredith-stout-stone-cold-corpo', 1)];
$swapHeard['seats'][1]['zones']['gig'] = [$die(1, 'd8', 5)];
$advance('gig-swap-heard', $resolving($swapHeard, $effect(1, $maxtac), 'effects.0', [
    $binding('effects.0.modality'),
    $binding('effects.0.target', [], [$identity(0, 'd6')]),
    $binding('effects.0.object', [], [$identity(1, 'd8')]),
]));

/*
 * Remplacements d'un `steal` — servis depuis la fiche 3.26 et comparés à l'octet (aucun cas ne rend
 * « non porté » depuis les fiches 3.25 et 3.26).
 */

/*
 * `steal` rencontrant le remplacement d'Alt Cunningham, NOUVEAU — « When a rival Unit would steal a Gig »
 * (alt-cunningham-mother-of-daemons L1, replacement) en jeu face visible chez le rival, et le `steal` de
 * gorilla-arms équipé à wraith (Unit du siège 0, rivale d'Alt) : `Replacements::met()` rencontre, le PHP
 * ouvre le pas `open_replacement`, servi depuis la fiche 3.26 et comparé à l'octet. Zéro occurrence au
 * harnais sur ce chemin.
 */
$altMet = $blank($main);
$altMet['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'wraith-marauders', 0),
    $instance('s0-g90', 'gorilla-arms', 0, 'ready', true, 's0-u1'),
];
$altMet['seats'][1]['zones']['field'] = [$instance('s1-m90', 'alt-cunningham-mother-of-daemons', 1)];
$altMet['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];
$advance('gig-steal-replacement-met-open', $resolving($altMet, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

// Le même `steal` rencontrant une marque EN ATTENTE (`applied: null`) qui nomme le dé : `Replacements::pass()`
// l'ouvre (`open()`), le PHP sert le pas `open_replacement`, servi depuis la fiche 3.26 et comparé à l'octet.
$altWaiting = $altMet;
$altWaiting['effects']['replaced'] = [[
    'card' => 's1-m90', 'line' => 1, 'verb' => 'steal', 'cards' => [],
    'dice' => [$identity(1, 'd6')], 'applied' => null,
]];
$advance('gig-steal-replacement-waiting-open', $resolving($altWaiting, $effect(1, $gorillaHeld, 1), 'effects.0', [
    $binding('effects.0.target', [], [$identity(1, 'd6')]),
]));

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

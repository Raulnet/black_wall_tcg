<?php

/*
 * Le vecteur PHP des verbes de zone (cyberpunk E11/3.21) : les neuf verbes de la fiche — `draw`, `discard`,
 * `trash`, `bottom_deck`, `return`, `move`, `search`, `look_at`, `reveal` — et le résidu « Bottom-deck it after
 * you play it » que `Held::finished` lit, rendus par le moteur PHP tel qu'il est sur des états écrits à la main,
 * relus par `native/cyberpunk/tests/zone_verbs_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/zone-verbs-vector.php \
 *       > native/cyberpunk/tests/zone-verbs-vector.json
 *
 * Les cas servis comparent les octets du pas rendu (l'état moved, le revealed dans l'ordre des clefs du PHP).
 * Ils couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence, l'aveu nommé que ce
 * vecteur couvre : le verbe `move` entier (une seule carte du corpus l'imprime, aucune occurrence au harnais) et
 * son corps `equipped`, les trois issues de « Bottom-deck it after you play it » (Programme tenu nommé pour plus
 * tard, Programme déjà au trash déplacé maintenant, rien joué) et le résidu que `Held::finished` sert quand le
 * Programme tenu finit (sa carte sous le deck au lieu du trash), une Legend déplacée retirée du jeu à la place
 * (`removed`), les Gears qui suivent leur porteur et perdent leur équipement, le bas de deck mélangé au hasard
 * quand deux cartes ou plus d'un même propriétaire y vont ensemble, le tirage qui fait perdre sur deck vide
 * (cartes déjà piochées comprises) là où `trash` n'en fait pas perdre, le siège qui refuse son « may » d'un
 * « each player » et ne pioche rien, les lectures « each player » (main entière, tirage), le filtre du `return`
 * qui lit la zone chez le contrôleur, les sauts du `move` (Gear plus équipé à la source, Unit absente), les
 * corps `shown` des verbes qui ne déplacent rien, carte absente comprise.
 *
 * Deux observations du PHP, reproduites telles quelles et épinglées ici : le `move` dont l'Unit liée gît hors du
 * terrain (sa main, par exemple) déplace le Gear DANS CETTE ZONE — le code de `MoveHandler::where()` cherche
 * toutes les zones, que son docblock dise « a Unit no longer in play does nothing » ; et le branchements
 * `{at}.amount` du `draw` (« up to ») n'a aucune forme imprimée au corpus, la garde du gestionnaire reste
 * défensive. Deux cas d'ERREUR sous hasard déclaré (clefs `declared` + `error`, seconde review 3.21) : le
 * mélange du bas de deck en cours de tour lit les jets de Gig à l'état et refuse avec l'exception exacte du
 * PHP — `RefusedDraw` si un jet y est déclaré, `UndeclaredDraw` sinon. Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Chance\RefusedDraw;
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredTops;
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
// Une carte cachée qui n'a pas d'orientation : main, deck.
$hidden = static fn (string $id, string $slug, int $owner): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null,
];
// Une carte du trash : face visible, sans orientation.
$trashed = static fn (string $id, string $slug, int $owner): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => true, 'state' => null, 'lag' => false, 'equippedTo' => null,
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
// Les zones qui peuvent entendre un évènement vidées des deux côtés.
$blank = static function (array $state): array {
    foreach ([0, 1] as $seat) {
        foreach (['field', 'legends', 'eddies', 'gig', 'trash'] as $zone) {
            $state['seats'][$seat]['zones'][$zone] = [];
        }
    }

    return $state;
};
// Un dé de Gig.
$gig = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];

$out = ['advance' => []];

$advance = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $step = $referee($state)->advance($state);
    $out['advance'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};

// Un cas d'ERREUR sous hasard DÉCLARÉ : la déclaration est composée comme le harnais compose une partie déclarée
// (`Declaration::fromArray()` puis `DeclaredSetupDraws`), et l'exception du moteur est rendue — clefs `declared`
// (la déclaration) et `error` (classe + message), que le test Rust affirme.
$advanceDeclared = static function (string $name, array $payload, array $declared) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $declaration = Declaration::fromArray($declared);
    $referee = Referee::for(
        $state,
        new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $state)),
        $cards,
        $cards->abilities(),
    );
    try {
        $step = $referee->advance($state);
        $out['advance'][$name] = [
            'state' => ParityBodies::json($state->toArray()),
            'declared' => $declared,
            'result' => null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
        ];
    } catch (RefusedDraw | UndeclaredDraw $e) {
        $out['advance'][$name] = [
            'state' => ParityBodies::json($state->toArray()),
            'declared' => $declared,
            'error' => ['class' => (new \ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()],
        ];
    }
};

/*
 * `draw` compté « for each friendly value-pair of Gigs » — « At the start of your turn, draw 1 for each friendly
 * value-pair of Gigs » (hanako-arasaka-daughter-of-the-emperor L1, effects.0) : cinq Gigs amis de valeurs
 * 3, 3, 5, 5, 2 font DEUX paires (3+3 et 5+5, le 2 seul n'en fait pas), soit 2 cartes piochées. Les occurrences
 * du harnais lisent toutes des comptes simples : ce cas discrimine le compte des paires.
 */
$hanako = $source('s0-l1', 'hanako-arasaka-daughter-of-the-emperor', 0, 'legends');
$pairs = $blank($main);
$pairs['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'hanako-arasaka-daughter-of-the-emperor', 0)];
$pairs['seats'][0]['zones']['gig'] = [
    $gig(0, 'd6', 3), $gig(0, 'd6', 3), $gig(0, 'd8', 5), $gig(0, 'd8', 5), $gig(0, 'd20', 2),
];
$advance('verb-draw-foreach-value-pairs', $resolving($pairs, $effect(1, $hanako, 1), 'effects.0'));

/*
 * `draw` compté « for each friendly Gig with an odd value » — « Draw 1 for each friendly Gig with an odd value »
 * (jackie-welles-ride-or-die-choom L1, effects.0) : les Gigs amis de valeurs 3, 4, 5 en comptent deux (3 et 5),
 * soit 2 cartes piochées.
 */
$jackie = $source('s0-m90', 'jackie-welles-ride-or-die-choom');
$odds = $blank($main);
$odds['seats'][0]['zones']['field'] = [$instance('s0-m90', 'jackie-welles-ride-or-die-choom', 0)];
$odds['seats'][0]['zones']['gig'] = [$gig(0, 'd6', 3), $gig(0, 'd8', 4), $gig(0, 'd10', 5)];
$advance('verb-draw-foreach-odd-gig', $resolving($odds, $effect(1, $jackie, 1), 'effects.0'));

/*
 * `draw` « each player » dont un siège REFUSE son « may » — « Each player may draw 5 » (shattered-memories L0,
 * effects.1) : le joueur du tour refuse (sa liaison à `effects.1.modality.by.0` porte l'option DECLINED, 0), le
 * rival accepte (liaison vide à `.by.1`) : seul le rival pioche, 5 cartes. Un siège qui a refusé ne pioche rien
 * (10.2.2) — le cas discrimine le refus lu par le gestionnaire.
 */
$shattered = $held('s0-m94', 'shattered-memories');
$mayDraw = $blank($main);
$advance('verb-draw-each-may-declined', $resolving($mayDraw, $effect(1, $shattered, 0), 'effects.1', [
    $binding('effects.1.modality.by.0', [], [], null, 0),
    $binding('effects.1.modality.by.1'),
]));

/*
 * `draw` sur deck VIDE — « draw 1 » (field-operator L0, effects.0), le deck du contrôleur vide : la partie est
 * perdue aussitôt (11.8.2.3, 1.14), le rival gagne par `empty_deck`, aucune carte piochée, aucune liaison.
 */
$operator = $source('s0-m91', 'field-operator');
$emptyDeck = $blank($main);
$emptyDeck['seats'][0]['zones']['field'] = [$instance('s0-m91', 'field-operator', 0)];
$emptyDeck['seats'][0]['zones']['deck'] = [];
$advance('verb-draw-empty-deck', $resolving($emptyDeck, $effect(1, $operator), 'effects.0'));

/*
 * Le même deck vide APRES une carte piochée — « Draw 2 » (delamain-rideshare-ai L0, effects.0) avec une seule
 * carte au deck : elle est piochée (elle reste à la main, sa liaison la liste), puis le deck vide fait perdre
 * aussitôt (11.8.2.3). Discriminant contre une lecture qui perdrait avant de piocher ou ne perdrait pas.
 */
$delamain = $source('s0-m92', 'delamain-rideshare-ai');
$oneCard = $blank($main);
$oneCard['seats'][0]['zones']['field'] = [$instance('s0-m92', 'delamain-rideshare-ai', 0)];
$oneCard['seats'][0]['zones']['deck'] = [$hidden('s0-c1', 'corpo-security', 0)];
$advance('verb-draw-empty-deck-partial', $resolving($oneCard, $effect(1, $delamain), 'effects.0'));

/*
 * `discard` « Each player discards their hand » — (shattered-memories L0, effects.0) : la main ENTIÈRE de chaque
 * joueur qui agit, le joueur du tour d'abord (10.33), vers le trash de son PROPRIÉTAIRE, face visible au sommet.
 * La Legend que la main du rival tient est retirée du jeu à la place (`removed`, face visible) — une Legend ne
 * va ni au trash ni à la main (E8/2.22, 4.4).
 */
$discardEach = $blank($main);
$discardEach['seats'][1]['zones']['hand'][] = $hidden('s1-l9', 'viktor-vektor-sit-down-and-relax', 1);
$advance('verb-discard-each-hand', $resolving($discardEach, $effect(2, $held('s0-m93', 'shattered-memories'), 0), 'effects.0'));

/*
 * `discard` d'un Rival — « a Rival discards 1 » (augmented-negotiators L1, effects.0) : c'est le rival qui choisit,
 * sa liaison à `effects.0.target` nomme la carte de SA main, déplacée vers le trash de son propriétaire.
 */
$negotiators = $source('s0-u1', 'augmented-negotiators');
$rivalDiscards = $blank($main);
$rivalDiscards['seats'][0]['zones']['field'] = [$instance('s0-u1', 'augmented-negotiators', 0)];
$advance('verb-discard-rival', $resolving($rivalDiscards, $effect(1, $negotiators, 1), 'effects.0', [
    $binding('effects.0.target', ['s1-m01']),
]));

/*
 * `trash` à montant dont le dessus du deck est une Legend — « Trash 3 » (all-is-lost L0, effects.0) : les trois
 * cartes du dessus du deck du contrôleur sont révélées et déplacées ; la Legend est retirée du jeu (`removed`)
 * à la place du trash, les autres vont au trash face visible, chacune AU-DESSUS de la précédente (5.9.3, 5.9.4).
 */
$allIsLost = $held('s0-m95', 'all-is-lost');
$legendTop = $blank($main);
$legendTop['seats'][0]['zones']['deck'] = array_merge(
    [
        $hidden('s0-l9', 'viktor-vektor-sit-down-and-relax', 0),
        $hidden('s0-c1', 'corpo-security', 0),
        $hidden('s0-c2', 'corpo-security', 0),
    ],
    $legendTop['seats'][0]['zones']['deck'],
);
$advance('verb-trash-amount-legend', $resolving($legendTop, $effect(1, $allIsLost), 'effects.0'));

/*
 * Le même « Trash 3 » sur un deck de DEUX cartes : autant que possible (10.2.1), deux cartes mises au trash,
 * et AUCUNE partie perdue — `trash` n'est pas piocher (1.14 ne lit que le tirage). Discriminant contre la
 * perte sur deck vide du `draw`.
 */
$shortDeck = $blank($main);
$shortDeck['seats'][0]['zones']['deck'] = [
    $hidden('s0-c1', 'corpo-security', 0),
    $hidden('s0-c2', 'corpo-security', 0),
];
$advance('verb-trash-amount-short-deck', $resolving($shortDeck, $effect(2, $allIsLost), 'effects.0'));

/*
 * `trash` d'une carte que la ligne a cherchée — « trash 1 » (river-ward-detective-on-the-hunt L1, effects.1,
 * sa source est les deux cartes du dessus cherchées à `effects.0`) : la liaison choisie à `effects.1.target`
 * nomme la SECONDE carte cherchée, pas celle du dessus — c'est le choix qui est lu, pas le sommet du deck.
 */
$river = $source('s0-l1', 'river-ward-detective-on-the-hunt', 0, 'legends');
$searched = $blank($main);
$searched['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'river-ward-detective-on-the-hunt', 0)];
$searched['seats'][0]['zones']['deck'] = array_merge(
    [$hidden('s0-c1', 'corpo-security', 0), $hidden('s0-c2', 'corpo-security', 0)],
    $searched['seats'][0]['zones']['deck'],
);
$advance('verb-trash-target-searched', $resolving($searched, $effect(1, $river, 1), 'effects.1', [
    $binding('effects.0', ['s0-c1', 's0-c2']),
    $binding('effects.1.target', ['s0-c2']),
]));

/*
 * `bottom_deck` « the rest in a random order » — (viktor-vektor-sit-down-and-relax L0, effects.3) : la recherche
 * à `effects.0` a lié cinq cartes, deux ont été ajoutées à la main (elles n'y sont plus), les trois restantes
 * gisent encore dans le deck — « the rest » les lit (FAQ A250, A283) et les met sous le deck de leur propriétaire
 * dans un ordre TIRÉ AU HASARD (11.15.1.3) : trois cartes d'un même propriétaire, le hasard de la partie est
 * composé (graine 7, `randomDraws` 0 puis 1). Zéro occurrence au harnais d'un mélange de plus de deux cartes.
 */
$viktor = $source('s0-l1', 'viktor-vektor-sit-down-and-relax', 0, 'legends');
$rest = $blank($main);
$rest['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0)];
$rest['seats'][0]['zones']['deck'] = array_merge(
    [
        $hidden('s0-c1', 'corpo-security', 0),
        $hidden('s0-c2', 'corpo-security', 0),
        $hidden('s0-c3', 'corpo-security', 0),
    ],
    $rest['seats'][0]['zones']['deck'],
);
$rest['seats'][0]['zones']['hand'][] = $hidden('s0-c4', 'corpo-security', 0);
$rest['seats'][0]['zones']['hand'][] = $hidden('s0-c5', 'corpo-security', 0);
$advance('verb-bottom-deck-rest-random', $resolving($rest, $effect(1, $viktor, 0), 'effects.3', [
    $binding('effects.0', ['s0-c1', 's0-c2', 's0-c3', 's0-c4', 's0-c5']),
]));

/*
 * `bottom_deck` d'une Unit du terrain choisie — « Bottom-deck a ready friendly Unit » (unlikely-bond L0,
 * effects.0) : l'Unit liée est mise sous le deck de son PROPRIÉTAIRE (11.15.1.2) avec le Gear équipé à elle, qui
 * la suit (4.12) et perd son équipement en partant ; deux cartes d'un même propriétaire y vont ensemble, dans un
 * ordre tiré au hasard (11.15.1.3). L'Unit gît au terrain du contrôleur mais appartient au rival (une Unit
 * volée) : c'est le deck du PROPRIÉTAIRE qui la reçoit, pas celui du contrôleur — le cas discrimine la lecture.
 * Sa liaison liste l'Unit, le Gear à part.
 */
$bond = $held('s0-m97', 'unlikely-bond');
$rivalUnit = $blank($main);
$rivalUnit['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 1),
    $instance('s0-g1', 'kiroshi-optics', 1, 'ready', true, 's0-u1'),
];
$advance('verb-bottom-deck-rival-unit', $resolving($rivalUnit, $effect(1, $bond), 'effects.0', [
    $binding('effects.0.target', ['s0-u1']),
]));

/*
 * « Bottom-deck it after you play it » dont le Programme joué est TENU par ses effets — (alt-cunningham-soulkiller-architect
 * L1, effects.1, le `play` à `effects.0` a lié `s0-p1`) : le Programme en cours de jeu est tenu par aucune zone
 * (4.14.2) — l'instruction écrit un effet à durée qui le nomme (`effects.lasting`, sa place à elle), le corps sert
 * `afterPlayed`, et la carte n'ira sous le deck qu'au `Held::finished` de son dernier effet (FAQ A160 : elle
 * n'entre jamais au trash).
 */
$alt = $source('s0-l1', 'alt-cunningham-soulkiller-architect', 0, 'legends');
$afterHeld = $blank($main);
$afterHeld['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0)];
$afterHeld['effects']['pending'] = [$effect(2, $held('s0-p1', 'synapse-burnout'), 0)];
$advance('verb-bottom-deck-after-held', $resolving($afterHeld, $effect(1, $alt, 1), 'effects.1', [
    $binding('effects.0', ['s0-p1']),
]));

/*
 * Le même « Bottom-deck it after you play it » dont le Programme joué gît DÉJÀ au trash — aucune de ses lignes ne
 * s'est résolue : il y va sous le deck MAINTENANT (11.15.3), face cachée, sans effet à durée écrit.
 */
$afterTrash = $blank($main);
$afterTrash['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0)];
$afterTrash['seats'][0]['zones']['trash'] = [$trashed('s0-p1', 'synapse-burnout', 0)];
$advance('verb-bottom-deck-after-trash', $resolving($afterTrash, $effect(1, $alt, 1), 'effects.1', [
    $binding('effects.0', ['s0-p1']),
]));

/*
 * Le même « Bottom-deck it after you play it » dont rien n'a été joué — la liaison du `play` est absente :
 * rien ne se passe (10.6.1), aucune liaison, le corps sert `moved` vide.
 */
$afterNone = $blank($main);
$afterNone['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0)];
$advance('verb-bottom-deck-after-none', $resolving($afterNone, $effect(1, $alt, 1), 'effects.1'));

/*
 * Le résidu que `Held::finished` sert — le dernier effet du Programme tenu `s0-p1` finit (plus d'instruction à sa
 * place) et l'effet à durée que « Bottom-deck it after you play it » a écrit le nomme : sa carte va sous le deck
 * de son propriétaire AU LIEU du trash (FAQ A160), l'effet à durée est consommé, le pas `finish_effect` sert
 * `program.to: bottom`. Zéro occurrence au harnais.
 */
$finishHeld = $blank($main);
$finishHeld['effects']['lasting'] = [[
    'source' => $alt,
    'controller' => 0, 'line' => 1, 'at' => 'effects.1', 'cards' => ['s0-p1'], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
]];
$advance('verb-bottom-deck-finish-held', $resolving($finishHeld, $effect(3, $held('s0-p1', 'synapse-burnout'), 0), 'effects.1'));

/*
 * `return` de la source tant qu'elle gît au terrain — « return this Unit to its owner's hand » (modded-kusanagi
 * L1, effects.0) : l'Unit source est déplacée vers la main de son propriétaire avec le Gear équipé à elle, qui
 * la suit et n'y est plus équipé (4.12, 4.12.1), face cachée.
 */
$kusanagi = $source('s0-u1', 'modded-kusanagi');
$returnThere = $blank($main);
$returnThere['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'modded-kusanagi', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u1'),
];
$advance('verb-return-source', $resolving($returnThere, $effect(1, $kusanagi, 1), 'effects.0'));

/*
 * Le même `return` dont la source a QUITTÉ le terrain — elle gît au trash : le filtre lit sa zone chez son
 * CONTRÔLEUR (`controllerOf`, 1.7.2 — le trash n'est pas une zone contrôlée, `(int) null` vaut 0), elle n'y est
 * pas au terrain, rien n'est rendu (10.6.1).
 */
$returnGone = $blank($main);
$returnGone['seats'][0]['zones']['trash'] = [$trashed('s0-u1', 'modded-kusanagi', 0)];
$advance('verb-return-gone', $resolving($returnGone, $effect(1, $source('s0-u1', 'modded-kusanagi', 0, 'trash'), 1), 'effects.0'));

/*
 * `move` — « Move a Gear from this Legend to an unequipped friendly Unit » (panam-palmer-nomad-cavalry L0,
 * effects.0) : le Gear équipé à la Legend source (il gît dans son Legends area) est choisi à `effects.0.target`,
 * l'Unit à `effects.0.object`, et le Gear est équipé à elle — DERNIER de la zone de l'Unit (11.9.1.3), son
 * `equippedTo` l'Unit (4.10), orientation et face conservées. Zéro occurrence au harnais : le verbe entier est
 * l'aveu nommé que ce cas couvre, et son corps `equipped` avec.
 */
$panam = $source('s0-l1', 'panam-palmer-nomad-cavalry', 0, 'legends');
$moveThere = $blank($main);
$moveThere['seats'][0]['zones']['legends'] = [
    $instance('s0-l1', 'panam-palmer-nomad-cavalry', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-l1'),
];
$moveThere['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$advance('verb-move-gear', $resolving($moveThere, $effect(1, $panam, 0), 'effects.0', [
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.0.object', ['s0-u1']),
]));

/*
 * Le même `move` dont le Gear n'est PLUS équipé à la source — il l'est à une autre Unit : rien ne se passe
 * (10.6.1), aucune liaison, aucun corps.
 */
$moveNotEquipped = $blank($main);
$moveNotEquipped['seats'][0]['zones']['legends'] = [
    $instance('s0-l1', 'panam-palmer-nomad-cavalry', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u2'),
];
$moveNotEquipped['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-u2', 'corpo-security', 0),
];
$advance('verb-move-not-equipped', $resolving($moveNotEquipped, $effect(1, $panam, 0), 'effects.0', [
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.0.object', ['s0-u1']),
]));

/*
 * Le même `move` dont l'Unit liée n'est dans AUCUNE zone : `MoveHandler::where()` ne la trouve pas, rien ne se
 * passe.
 */
$moveNowhere = $blank($main);
$moveNowhere['seats'][0]['zones']['legends'] = [
    $instance('s0-l1', 'panam-palmer-nomad-cavalry', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-l1'),
];
$moveNowhere['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$advance('verb-move-unit-nowhere', $resolving($moveNowhere, $effect(1, $panam, 0), 'effects.0', [
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.0.object', ['s0-x9']),
]));

/*
 * Le même `move` dont l'Unit liée gît hors du terrain — dans la main : le code de `MoveHandler::where()` cherche
 * TOUTES les zones, que son docblock dise « a Unit no longer in play does nothing » — le Gear est déplacé DANS
 * LA MAIN, équipé à la carte qui y gît. Le PHP fait foi : l'écart est reproduit tel quel et rapporté dans la
 * fiche. Zéro occurrence au harnais.
 */
$moveInHand = $blank($main);
$moveInHand['seats'][0]['zones']['legends'] = [
    $instance('s0-l1', 'panam-palmer-nomad-cavalry', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-l1'),
];
$moveInHand['seats'][0]['zones']['hand'][] = $hidden('s0-c9', 'corpo-security', 0);
$advance('verb-move-unit-in-hand', $resolving($moveInHand, $effect(1, $panam, 0), 'effects.0', [
    $binding('effects.0.target', ['s0-g1']),
    $binding('effects.0.object', ['s0-c9']),
]));

/*
 * `search` du dessus du deck — « search the top 2 cards of your deck » (river-ward-detective-on-the-hunt L1,
 * effects.0) : les deux cartes du dessus sont liées, le corps sert `shown` — les cartes et le siège qui les voit,
 * le contrôleur seul pour une recherche (11.17.3). Rien n'est déplacé.
 */
$searchTop = $blank($main);
$searchTop['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'river-ward-detective-on-the-hunt', 0)];
$advance('verb-search-top', $resolving($searchTop, $effect(1, $river, 1), 'effects.0'));

/*
 * Le même `search` sur un deck VIDE : aucune carte, rien n'est lié ni montré (10.6.1) — aucune liaison, aucun
 * corps.
 */
$searchEmpty = $blank($main);
$searchEmpty['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'river-ward-detective-on-the-hunt', 0)];
$searchEmpty['seats'][0]['zones']['deck'] = [];
$advance('verb-search-empty', $resolving($searchEmpty, $effect(2, $river, 1), 'effects.0'));

/*
 * `look_at` de toutes les Legends amies face cachée — « Look at all friendly face-down Legends » (t-bug-amateur-philosopher
 * L0, effects.0) : la lecture imprimée (`PrintedTargets`) ne retient que la Legend face cachée, pas celle face
 * visible ; le corps sert `shown` au contrôleur seul.
 */
$tbug = $source('s0-m90', 't-bug-amateur-philosopher');
$lookAll = $blank($main);
$lookAll['seats'][0]['zones']['field'] = [$instance('s0-m90', 't-bug-amateur-philosopher', 0)];
$lookAll['seats'][0]['zones']['legends'] = [
    $instance('s0-l1', 'kerry-eurodyne-axe-attitude-audience', 0, 'ready', false),
    $instance('s0-l2', 'padre-man-of-the-cross', 0, 'ready', true),
];
$advance('verb-look-at-all-legends', $resolving($lookAll, $effect(1, $tbug), 'effects.0'));

/*
 * `look_at` d'une Legend choisie — « Look at a friendly face-down Legend » (kiroshi-optics L1, effects.0, le Gear
 * équipé à une Unit amies) : la liaison choisie à `effects.0.target` nomme la Legend regardée.
 */
$kiroshi = $source('s0-g1', 'kiroshi-optics');
$lookChosen = $blank($main);
$lookChosen['seats'][0]['zones']['field'] = [
    $instance('s0-u1', 'corpo-security', 0),
    $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u1'),
];
$lookChosen['seats'][0]['zones']['legends'] = [
    $instance('s0-l1', 'kerry-eurodyne-axe-attitude-audience', 0, 'ready', false),
];
$advance('verb-look-at-chosen', $resolving($lookChosen, $effect(1, $kiroshi, 1), 'effects.0', [
    $binding('effects.0.target', ['s0-l1']),
]));

/*
 * `reveal` du dessus du deck — « Reveal the top card of your deck » (judy-a-lvarez-nothing-to-doubt L0,
 * effects.0) : la carte du dessus est liée, le corps sert `shown` aux DEUX sièges (FAQ A98) — une révélation se
 * voit des deux côtés, contrairement à une recherche.
 */
$judy = $source('s0-m90', 'judy-a-lvarez-nothing-to-doubt');
$revealTop = $blank($main);
$revealTop['seats'][0]['zones']['field'] = [$instance('s0-m90', 'judy-a-lvarez-nothing-to-doubt', 0)];
$advance('verb-reveal-top', $resolving($revealTop, $effect(1, $judy), 'effects.0'));

/*
 * `reveal` « up to 2 » de cartes choisies parmi celles cherchées — « Reveal up to 2 Gears with cost 2 or less »
 * (viktor-vektor-sit-down-and-relax L0, effects.1, le « may » appliqué, la recherche à `effects.0` a lié cinq
 * cartes) : les deux Gears liés à `effects.1.target` sont révélés aux deux sièges.
 */
$revealUpTo = $blank($main);
$revealUpTo['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0)];
$revealUpTo['seats'][0]['zones']['deck'] = array_merge(
    [
        $hidden('s0-g1', 'kiroshi-optics', 0),
        $hidden('s0-g2', 'mandibular-upgrade', 0),
        $hidden('s0-c3', 'corpo-security', 0),
        $hidden('s0-c4', 'corpo-security', 0),
        $hidden('s0-c5', 'corpo-security', 0),
    ],
    $revealUpTo['seats'][0]['zones']['deck'],
);
$advance('verb-reveal-up-to', $resolving($revealUpTo, $effect(1, $viktor, 0), 'effects.1', [
    $binding('effects.0', ['s0-g1', 's0-g2', 's0-c3', 's0-c4', 's0-c5']),
    $binding('effects.1.modality'),
    $binding('effects.1.target', ['s0-g1', 's0-g2']),
]));

/*
 * La liaison `amount` d'un `draw` — « Draw 2 » (delamain-rideshare-ai L0, effects.0) dont `done` porte la
 * liaison `effects.0.amount` à 1 : le nombre choisi est lu (`DrawHandler::resolve()`, `$context->bound($at .
 * '.amount')->amount ?? value`), pas la valeur imprimée — une carte piochée, pas deux. Aucune carte du corpus
 * n'imprime un `draw` « up to » : la liaison est écrite à la main, comme les liaisons des vecteurs voisins,
 * que le PHP lit sans la re-valider. Discriminant : ignorer la liaison pioche 2.
 */
$delamainBound = $source('s0-m92', 'delamain-rideshare-ai');
$drawBound = $blank($main);
$drawBound['seats'][0]['zones']['field'] = [$instance('s0-m92', 'delamain-rideshare-ai', 0)];
$advance('verb-draw-amount-bound', $resolving($drawBound, $effect(1, $delamainBound), 'effects.0', [
    $binding('effects.0.amount', [], [], 1),
]));

/*
 * La liaison `amount` d'un `trash` — « Trash 3 » (all-is-lost L0, effects.0) dont `done` porte la liaison
 * `effects.0.amount` à 1 : `TrashHandler::top()` lit le nombre choisi (`$context->bound($at . '.amount')->amount
 * ?? value`), pas la valeur imprimée — une carte mise au trash, pas trois. Aucune carte du corpus n'imprime un
 * `trash` « up to » : liaison écrite à la main. Discriminant : ignorer la liaison trash 3.
 */
$trashBound = $blank($main);
$advance('verb-trash-amount-bound', $resolving($trashBound, $effect(3, $allIsLost), 'effects.0', [
    $binding('effects.0.amount', [], [], 1),
]));

/*
 * `draw` « each player » dont le PREMIER siège perd en piochant — « Each player may draw 5 »
 * (shattered-memories L0, effects.1), les deux sièges acceptent (liaisons vides à `.modality.by.0` et `.by.1`),
 * le deck du joueur du tour ne tient que 2 cartes : il pioche ces 2 cartes puis perd aussitôt par `empty_deck`
 * (11.8.2.3), et le rival ne pioche RIEN (`null === $state->result` dans la boucle de `DrawHandler::resolve()`).
 * Discriminant : retirer le contrôle du résultat fait piocher 5 cartes au rival.
 */
$firstLoses = $blank($main);
$firstLoses['seats'][0]['zones']['deck'] = [
    $hidden('s0-k1', 'corpo-security', 0),
    $hidden('s0-k2', 'corpo-security', 0),
];
$advance('verb-draw-each-first-loses', $resolving($firstLoses, $effect(4, $held('s0-m94', 'shattered-memories'), 0), 'effects.1', [
    $binding('effects.1.modality.by.0'),
    $binding('effects.1.modality.by.1'),
]));

/*
 * `Moves::bottom` avec DEUX propriétaires ayant chacun 2 cartes — « Bottom-deck the rest in a random order »
 * (viktor-vektor-sit-down-and-relax L0, effects.3) : la recherche à `effects.0` a lié 4 cartes, 2 du siège 0
 * encore dans son deck, 2 du siège 1 encore dans le sien (liaison écrite à la main, que le PHP lit sans
 * re-valider) ; « the rest » les lit toutes, et `Moves::bottom()` mélange CHAQUE groupe de son propriétaire
 * (`Moves.php:135-152` : la boucle `foreach ([0, 1] as $owner)`) — deux tirages du hasard, rangs `randomDraws`
 * 0 puis 1, sièges 0 puis 1, `randomDraws` passant de 0 à 2. Discriminant : ne traiter que le premier
 * propriétaire perd les cartes du second ; ne pas incrémenter le rang change l'état rendu.
 */
$twoOwners = $blank($main);
$twoOwners['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0)];
$twoOwners['seats'][0]['zones']['deck'] = array_merge(
    [$hidden('s0-k1', 'corpo-security', 0), $hidden('s0-k2', 'corpo-security', 0)],
    $twoOwners['seats'][0]['zones']['deck'],
);
$twoOwners['seats'][1]['zones']['deck'] = array_merge(
    [$hidden('s1-k1', 'corpo-security', 1), $hidden('s1-k2', 'corpo-security', 1)],
    $twoOwners['seats'][1]['zones']['deck'],
);
$advance('verb-bottom-deck-two-owners', $resolving($twoOwners, $effect(5, $viktor, 0), 'effects.3', [
    $binding('effects.0', ['s0-k1', 's0-k2', 's1-k1', 's1-k2']),
]));

/*
 * `Held::finished` dont un effet à durée NOMME le Program tenu sans être la forme `after` — le dernier effet
 * du Programme tenu `s0-p1` finit, et l'effet à durée de memory-relapse (sa ligne 0, son `effects.1`, une
 * instruction `ready`) le nomme sans être « Bottom-deck it after you play it » : `Held::afterPlayed()` rend
 * null et le PHP envoie la carte au trash de son propriétaire (`Held.php:54-94` : le trash est inconditionnel
 * quand aucun `afterPlay` ne la nomme), l'effet à durée n'étant PAS consommé. Aucune carte du corpus ne
 * produit cette configuration (les effets à durée qui nomment une carte sont les restrictions sur des Units et
 * le `after` lui-même) : l'état est écrit à la main, comme les liaisons des vecteurs voisins. Discriminant :
 * consommer l'effet à durée ou envoyer la carte sous le deck change le pas rendu.
 */
$finishNamed = $blank($main);
$finishNamed['effects']['lasting'] = [[
    'source' => ['id' => 's0-m93', 'card' => 'memory-relapse', 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.1', 'cards' => ['s0-p1'], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 3,
]];
$advance('verb-finish-named-not-after', $resolving($finishNamed, $effect(6, $held('s0-p1', 'synapse-burnout'), 0), 'effects.1'));

/*
 * « Bottom-deck it after you play it » dont la carte liée n'est NI tenue NI au trash — (alt-cunningham-soulkiller-architect
 * L1, effects.1) : la liaison du `play` nomme une carte de la main ; ni tenue ni au trash, rien ne se passe
 * (`BottomDeckHandler::after()` : le contrôle `ZoneKind::Trash === $card`). Discriminant : élargir le
 * contrôle à toute zone déplacé la carte de la main sous le deck.
 */
$afterHand = $blank($main);
$afterHand['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'alt-cunningham-soulkiller-architect', 0)];
$afterHand['seats'][0]['zones']['hand'][] = $hidden('s0-c9', 'corpo-security', 0);
$advance('verb-bottom-deck-after-hand', $resolving($afterHand, $effect(7, $alt, 1), 'effects.1', [
    $binding('effects.0', ['s0-c9']),
]));

/*
 * `move` dont le Gear lié est INTROUVABLE — (panam-palmer-nomad-cavalry L0, effects.0) : la liaison
 * `effects.0.target` nomme une carte dans aucune zone ; `MoveHandler::where()` ne la trouve pas, rien ne se
 * passe (10.6.1). Discriminant : franchir le garde `else` fait paniker le test.
 */
$moveGearNowhere = $blank($main);
$moveGearNowhere['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'panam-palmer-nomad-cavalry', 0)];
$moveGearNowhere['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
$advance('verb-move-gear-nowhere', $resolving($moveGearNowhere, $effect(8, $panam, 0), 'effects.0', [
    $binding('effects.0.target', ['s0-x9']),
    $binding('effects.0.object', ['s0-u1']),
]));

/*
 * Le mélange du bas de deck sous hasard DÉCLARÉ en cours de tour (doute 5, fermé par la review) :
 * `DeclaredSetupDraws::at()` au tour 1 ou plus ne lit QUE les jets de Gig, À L'ÉTAT — `DeclaredChance::shuffle()`
 * lève `RefusedDraw` (« the declaration gives the integer X; the game shuffles a list. ») quand un jet y est
 * déclaré, `UndeclaredDraw::rank()` sinon. Deux cas d'erreur (clefs `declared` + `error`), affirmés par le test
 * Rust ; discriminants : ignorer le jet déclaré fait lever `UndeclaredDraw` au premier cas, donner un jet absent
 * fait lever `RefusedDraw` au second, et retirer la lecture à l'état du `bottom` fait lever `UndeclaredDraw` au
 * premier. L'état : sans graine, tour 3, siège actif 0 aux six dés en Fixer area (aucun Gig roulé : c'est
 * `gigs[0][0]` que `DeclaredGigRolls::at()` lit), rang `randomDraws` 0, deux cartes d'un même propriétaire sous
 * le deck (« Bottom-deck the rest in a random order », viktor-vektor L0 effects.3).
 */
$declaredShuffle = $blank($main);
$declaredShuffle['seed'] = null;
$declaredShuffle['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'viktor-vektor-sit-down-and-relax', 0)];
$declaredShuffle['seats'][0]['zones']['deck'] = array_merge(
    [$hidden('s0-k1', 'corpo-security', 0), $hidden('s0-k2', 'corpo-security', 0)],
    $declaredShuffle['seats'][0]['zones']['deck'],
);
$declaredState = $resolving($declaredShuffle, $effect(9, $viktor, 0), 'effects.3', [
    $binding('effects.0', ['s0-k1', 's0-k2']),
]);
$advanceDeclared('verb-bottom-deck-declared-gig', $declaredState, [
    'rolls' => [[14, 9]], 'decks' => [[], []], 'legends' => [[], []], 'mulligans' => [[], []],
    'answers' => [[], []], 'gigs' => [[17], []],
]);
$advanceDeclared('verb-bottom-deck-declared-none', $declaredState, [
    'rolls' => [[14, 9]], 'decks' => [[], []], 'legends' => [[], []], 'mulligans' => [[], []],
    'answers' => [[], []], 'gigs' => [[], []],
]);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

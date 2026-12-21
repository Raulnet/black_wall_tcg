<?php

/*
 * Le vecteur PHP des conditions (cyberpunk E11/3.19) : le verdict de chaque gestionnaire de
 * `Game/Effect/Handler/*Condition.php` rendu par le moteur PHP tel qu'il est, sur des états écrits à la main
 * et des nœuds de condition lus dans les CardAst suivis. Relu par `native/cyberpunk/tests/conditions_vector.rs`.
 * Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/conditions-vector.php \
 *       > native/cyberpunk/tests/conditions-vector.json
 *
 * Les cas servis comparent le verdict à l'octet ; les cas que la 3.19 ne porte pas — les formes qui demandent
 * `Counting`, `Designated` ou `GigValues`, livrable de la 3.20 — épinglent ce que le PHP rend, et le test Rust
 * assert le « non porté » qui nomme la fiche 3.20, refus compris. Les formes portées que le harnais de parité ne
 * rencontre jamais y sont produites : `empty`, le `control_more` par `comparison: gt`, le `becomes` `max`, la
 * power de `this` (courante et gardée), le coût du `discard` précédent, le compte des `discard` (mémoire d'un
 * Program comprise), le Street Cred `odd`, le type choisi, l'événement « within this effect », l'événement de ce
 * tour `negated`, `has` et `named` sur `this`, les jointures `all`/`any` (court-circuit compris) — et le cas
 * `advance` de l'`otherwise` dont la précédente porte une condition (misty), que nulle partie ne rencontre.
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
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

$source = static fn (string $id, string $card): array => [
    'id' => $id, 'card' => $card, 'owner' => 0, 'seat' => 0, 'zone' => 'field', 'faceUp' => true, 'power' => null,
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
$binding = static fn (string $at, array $cards = [], array $dice = [], ?int $option = null): array => [
    'at' => $at, 'cards' => $cards, 'dice' => $dice, 'seats' => [], 'amount' => null, 'option' => $option,
];
$patch = static fn (array $state, array $patch): array => array_merge($state, $patch);
$instance = static fn (string $id, string $card, string $state = 'ready'): array => [
    'id' => $id, 'card' => $card, 'owner' => 0, 'faceUp' => true, 'state' => $state, 'lag' => false, 'equippedTo' => null,
];
$die = static fn (string $shape, int $value, int $owner = 0): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];

// Une condition lue dans le CardAst suivi, par son texte imprimé, et la ligne qui la porte.
$node = static function (string $slug, string $text) use ($plugin): array {
    $artifact = json_decode((string) file_get_contents($plugin . "/Resources/Knowledge/CardAst/$slug.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach ($artifact['lines'] as $line) {
        $found = null;
        $walk = static function (mixed $node) use (&$walk, &$found, $text): void {
            if (!is_array($node) || null !== $found) {
                return;
            }
            if (($node['kind'] ?? null) === 'condition' && ($node['text'] ?? null) === $text) {
                $found = $node;

                return;
            }
            foreach ($node as $value) {
                $walk($value);
            }
        };
        $walk($line['ability'] ?? null);
        if (null !== $found) {
            return ['line' => $line['index'], 'condition' => $found];
        }
    }
    throw new LogicException("aucune condition « $text » dans $slug");
};

$out = ['holds' => [], 'advance' => []];

// Le verdict d'une condition, rendu par les gestionnaires du moteur PHP sur l'état déclaré.
$holds = static function (string $name, array $payload, array $condition) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $context = Resolving::of($state, $cards->abilities(), $cards);
    $verdict = Handlers::standard()->condition((string) ($condition['test'] ?? ''))->holds($context, $condition);
    $out['holds'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'condition' => $condition,
        'verdict' => $verdict,
    ];
};

$advance = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $step = $referee($state)->advance($state);
    $out['advance'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};

$sombrero = $source('s0-m90', 'el-sombrero-n-la-venganza-lenta');
$delamain = $source('s0-m92', 'delamain-cab');
$memories = $source('s0-m93', 'shattered-memories');
$corpo = $source('s0-f1', 'corpo-security');
$misty = $source('s0-f2', 'misty-olszewski-mender-of-broken-spirits');
$adam = $source('s0-f3', 'adam-smasher-ender-of-legends');
$hacked = $source('s0-f4', 'hacked-corpo');

// Le contexte de résolution commun : l'effet 1 de la carte donnée, à sa première instruction.
$ctx = static fn (array $source, int $line = 0, string $next = 'effects.0', array $done = [], array $bound = []): array => $resolving(
    $main,
    array_merge($effect(1, $source, $line), ['bound' => $bound]),
    $next,
    $done,
);

/*
 * Les formes portées que le harnais ne rencontre jamais — l'aveu nommé que ce vecteur couvre.
 */

// `empty` — aucune occurrence aux sites de la 3.19 (seul le persistant de la 3.25 le lit).
$emptyNode = ['kind' => 'condition', 'test' => 'empty', 'zone' => 'fixer_area', 'text' => 'your fixer area is empty'];
$fixerVide = $main;
$fixerVide['seats'][0]['zones']['fixer'] = [];
$holds('empty-vide', $patch($fixerVide, ['effects' => $ctx($sombrero)['effects']]), $emptyNode);
$holds('empty-occupe', $ctx($sombrero), $emptyNode);

// `control_more` par `comparison: gt` — le corpus n'imprime que des `margin`.
$controlMoreGt = [
    'kind' => 'condition', 'test' => 'control_more',
    'subject' => ['players' => ['rival'], 'text' => 'a Rival'],
    'than' => ['ref' => 'you', 'text' => 'you'],
    'object' => ['types' => ['gig'], 'text' => 'Gigs'],
    'comparison' => 'gt', 'text' => 'a Rival controls more Gigs than you',
];
$rivalDevant = $main;
$rivalDevant['seats'][1]['zones']['gig'] = [$die('d6', 3, 1), $die('d4', 2, 1)];
$rivalDevant['seats'][0]['zones']['gig'] = [$die('d8', 5)];
$holds('control-more-gt-vrai', $patch($ctx($sombrero), ['seats' => $rivalDevant['seats']]), $controlMoreGt);
$egaux = $main;
$egaux['seats'][1]['zones']['gig'] = [$die('d6', 3, 1)];
$egaux['seats'][0]['zones']['gig'] = [$die('d8', 5)];
$holds('control-more-gt-faux', $patch($ctx($sombrero), ['seats' => $egaux['seats']]), $controlMoreGt);

// `becomes` au `max` — le corpus n'imprime que des `min`.
$becomesMax = [
    'kind' => 'condition', 'test' => 'becomes',
    'subject' => ['ref' => 'it', 'antecedent' => ['at' => 'effects.0.target', 'role' => 'target', 'text' => 'it'], 'text' => 'it'],
    'object' => ['types' => ['gig'], 'states' => ['max'], 'text' => 'a max Gig'],
    'text' => 'it becomes a max Gig',
];
$maxAtteint = $main;
$maxAtteint['seats'][0]['zones']['gig'] = [$die('d6', 6)];
$holds('becomes-max-vrai', $patch($ctx($sombrero, 0, 'effects.1', [$binding('effects.0', [], [['owner' => 0, 'shape' => 'd6']])]), ['seats' => $maxAtteint['seats']]), $becomesMax);
$maxManque = $main;
$maxManque['seats'][0]['zones']['gig'] = [$die('d6', 5)];
$holds('becomes-max-faux', $patch($ctx($sombrero, 0, 'effects.1', [$binding('effects.0', [], [['owner' => 0, 'shape' => 'd6']])]), ['seats' => $maxManque['seats']]), $becomesMax);

// `compare` sur la power de `this` — courante sur le terrain, gardée hors de lui.
$powerThis = static fn (string $comparison, int $value): array => [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'power', 'of' => ['ref' => 'this', 'text' => 'this'], 'text' => 'this power'],
    'comparison' => $comparison, 'value' => $value, 'text' => 'this power is ' . $comparison . ' ' . $value,
];
$surTerrain = $main;
$surTerrain['seats'][0]['zones']['field'] = [$instance('s0-f1', 'corpo-security')];
$holds('compare-this-power-courante', $patch($ctx($corpo), ['seats' => $surTerrain['seats']]), $powerThis('ge', 2));
$holds('compare-this-power-courante-fausse', $patch($ctx($corpo), ['seats' => $surTerrain['seats']]), $powerThis('gt', 2));
$gardee = $source('s0-m94', 'the-heist');
$gardee['seat'] = null;
$gardee['zone'] = null;
$gardee['power'] = 5;
$holds('compare-this-power-gardee', $ctx($gardee), $powerThis('ge', 5));

// `compare` sur le coût du `discard` précédent et le compte des `discard` (mémoire d'un Program comprise).
$coutDiscard = [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'cost', 'of' => ['verb' => 'discard', 'quantifier' => 'the', 'text' => 'the card'], 'text' => "the card's cost"],
    'comparison' => 'eq', 'value' => 2, 'text' => "the card's cost equals 2",
];
$auTrash = $main;
$auTrash['seats'][0]['zones']['trash'] = [$instance('s0-t1', 'corpo-security')];
$holds('compare-discarded-cout', $patch($ctx($memories, 0, 'effects.2', [$binding('effects.0', ['s0-t1'])]), ['seats' => $auTrash['seats']]), $coutDiscard);
$holds('compare-discarded-sans-liaison', $ctx($memories, 0, 'effects.2'), $coutDiscard);
$compteDiscards = [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'count', 'of' => ['verb' => 'discard', 'quantifier' => 'all', 'text' => 'all'], 'text' => 'the total number of discarded cards'],
    'comparison' => 'eq', 'value' => 2, 'text' => 'the total number of discarded cards equals 2',
];
$memorie = $ctx($memories, 1, 'effects.1', [$binding('effects.0', ['s0-m01', 's0-m02', 's0-m03'])], [$binding('lines.0.effects.0', ['s0-m04', 's0-m05'])]);
$holds('compare-discards-memoire', $memorie, $compteDiscards);
$holds('compare-discards-memoire-fausse', $memorie, array_merge($compteDiscards, ['value' => 3, 'text' => 'the total number of discarded cards equals 3']));

// `compare` sur un Street Cred `odd` — le corpus ne l'imprime que sur la valeur d'un dé.
$streetCredOdd = [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'street_cred', 'of' => ['ref' => 'you', 'text' => 'you'], 'text' => 'your ☆'],
    'comparison' => 'odd', 'text' => 'your ☆ is an odd number',
];
$impair = $main;
$impair['seats'][0]['zones']['gig'] = [$die('d6', 3)];
$holds('compare-street-cred-impair', $patch($ctx($sombrero), ['seats' => $impair['seats']]), $streetCredOdd);
$pairs = $main;
$pairs['seats'][0]['zones']['gig'] = [$die('d6', 2), $die('d4', 2)];
$holds('compare-street-cred-impair-faux', $patch($ctx($sombrero), ['seats' => $pairs['seats']]), $streetCredOdd);

// `is` sur le type choisi — le corpus ne le porte que sur un sujet à antécédent (3.20).
$chosenType = [
    'kind' => 'condition', 'test' => 'is',
    'subject' => ['ref' => 'this', 'text' => 'this'],
    'object' => ['ref' => 'chosen', 'types' => ['card_type'], 'text' => 'the chosen type'],
    'text' => "it's the chosen type",
];
$mistyTerrain = $main;
$mistyTerrain['seats'][0]['zones']['field'] = [$instance('s0-f2', 'misty-olszewski-mender-of-broken-spirits')];
$holds('is-chosen-type-vrai', $patch($ctx($misty, 1, 'effects.2', [$binding('effects.0.target', [], [], 1)]), ['seats' => $mistyTerrain['seats']]), $chosenType);
$holds('is-chosen-type-faux', $patch($ctx($misty, 1, 'effects.2', [$binding('effects.0.target', [], [], 2)]), ['seats' => $mistyTerrain['seats']]), $chosenType);
$holds('is-chosen-type-sans-choix', $patch($ctx($misty, 1, 'effects.2'), ['seats' => $mistyTerrain['seats']]), $chosenType);

// `event` « within this effect » — aucune occurrence au harnais.
$withinNode = [
    'kind' => 'condition', 'test' => 'event',
    'event' => [
        'kind' => 'event', 'verbs' => ['trash'],
        'actor' => ['ref' => 'you', 'text' => 'you'],
        'target' => ['antecedent' => ['at' => 'effects.0.target', 'role' => 'target', 'text' => 'them'], 'text' => 'them'],
        'text' => 'you trash them',
    ],
    'text' => 'If you trash them',
];
$holds('event-within-vrai', $ctx($hacked, 0, 'effects.1', [$binding('effects.0', ['s0-m01'])]), $withinNode);
$holds('event-within-faux', $ctx($hacked, 0, 'effects.1'), $withinNode);

// `event` de ce tour `negated` — aucune occurrence au harnais (le cas non nié est le vecteur 3.18).
$thisTurnNegated = [
    'kind' => 'condition', 'test' => 'event', 'negated' => true,
    'event' => [
        'kind' => 'event', 'verbs' => ['steal'], 'duration' => 'this_turn',
        'actor' => ['ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit'],
        'target' => ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'],
        'text' => 'this Unit stole a Gig this turn',
    ],
    'text' => "this Unit can't attack unless it stole a Gig this turn",
];
$marque = $ctx($delamain);
$marque['effects']['oncePerTurn'] = [['card' => 'delamain-cab', 'line' => 0, 'seat' => 0, 'about' => 's0-m92', 'turn' => 3]];
$holds('event-this-turn-negated-marque', $marque, $thisTurnNegated);
$holds('event-this-turn-negated-sans-marque', $ctx($delamain), $thisTurnNegated);

// `has` et `named` sur `this` — le corpus ne les imprime que sur des antécédents ou des `designates` (3.20).
$adamLegendes = $main;
$adamLegendes['seats'][0]['zones']['legends'][] = $instance('s0-f3', 'adam-smasher-ender-of-legends');
$holds('has-this-vrai', $patch($ctx($adam, 1), ['seats' => $adamLegendes['seats']]), ['kind' => 'condition', 'test' => 'has', 'subject' => ['ref' => 'this', 'text' => 'this'], 'keyword' => 'go_solo', 'text' => 'this has {Go Solo}']);
$holds('has-this-faux', $patch($ctx($adam, 1), ['seats' => $adamLegendes['seats']]), ['kind' => 'condition', 'test' => 'has', 'subject' => ['ref' => 'this', 'text' => 'this'], 'keyword' => 'quick', 'text' => 'this has {Quick}']);
$nom = $cards->characteristics('el-sombrero-n-la-venganza-lenta')->name;
$sombreroTerrain = $main;
$sombreroTerrain['seats'][0]['zones']['field'][] = $instance('s0-m90', 'el-sombrero-n-la-venganza-lenta');
$holds('named-this-vrai', $patch($ctx($sombrero), ['seats' => $sombreroTerrain['seats']]), ['kind' => 'condition', 'test' => 'named', 'subject' => ['ref' => 'this', 'text' => 'this Unit'], 'name' => mb_strtoupper($nom), 'text' => 'this Unit is named']);
$holds('named-this-faux', $patch($ctx($sombrero), ['seats' => $sombreroTerrain['seats']]), ['kind' => 'condition', 'test' => 'named', 'subject' => ['ref' => 'this', 'text' => 'this Unit'], 'name' => 'Personne', 'text' => 'this Unit is named']);

// Les jointures `all`/`any` — le court-circuit du PHP compris.
$valuePair = $node('pepe-najarro-working-doubles', 'you control a value-pair of Gigs');
$combinedVrai = $rivalDevant;
$combinedVrai['seats'][0]['zones']['fixer'] = [];
$holds('combined-all-vrai', $patch($combinedVrai, ['effects' => $ctx($sombrero)['effects']]), [
    'kind' => 'condition', 'test' => 'all',
    'conditions' => [$emptyNode, $controlMoreGt],
    'text' => 'all',
]);
$holds('combined-all-faux', $patch($ctx($sombrero), ['seats' => $rivalDevant['seats']]), [
    'kind' => 'condition', 'test' => 'all',
    'conditions' => [$emptyNode, $controlMoreGt],
    'text' => 'all',
]);
// Le premier membre tient : le second — non portable — n'est jamais évalué (`any` court-circuite).
$holds('combined-any-court-circuit', $patch($fixerVide, ['effects' => $ctx($sombrero)['effects']]), [
    'kind' => 'condition', 'test' => 'any',
    'conditions' => [$emptyNode, $valuePair['condition']],
    'text' => 'any',
]);

/*
 * Les formes que la 3.19 ne porte pas : la mécanique des cibles et des comptes est la fiche 3.20. Le PHP rend
 * son verdict, épinglé ici pour que la 3.20 le compare ; le test Rust assert le « non porté » qui nomme 3.20.
 */
$refus = static function (string $name, string $slug, string $text) use (&$holds, $node, $source, $ctx): void {
    ['line' => $line, 'condition' => $condition] = $node($slug, $text);
    $holds($name, $ctx($source('s0-r1', $slug), $line), $condition);
};
$refus('refus-control-value-pair', 'pepe-najarro-working-doubles', 'you control a value-pair of Gigs');
$refus('refus-control-compte', 'industrial-assembly', 'you control a Gig with 8+ value');
$refus('refus-is-decrit', 'pyramid-song', 'a friendly d4 is a min Gig');
$refus('refus-is-antecedent', 'arasaka-emergency-radioport', 'that Legend is ARASAKA');
$refus('refus-has-antecedent', 'arasaka-emergency-radioport', 'that Legend has {Go Solo}');
$refus('refus-named-designates', 'dying-night-v-s-pistol', 'this Unit is named "V"');
$refus('refus-compare-referred', 'the-heist', "that Gear's cost equals the value of a friendly Gig");
$refus('refus-compare-gig', 'rogue-amendiares-preem-solo', 'its value is even');
// La jointure propage le « non porté » de son membre évalué.
$holds('refus-combined-propage', $patch($fixerVide, ['effects' => $ctx($sombrero)['effects']]), [
    'kind' => 'condition', 'test' => 'all',
    'conditions' => [$emptyNode, $valuePair['condition']],
    'text' => 'all',
]);

/*
 * Le pas `advance` de l'`otherwise` dont la précédente porte une condition — nulle partie ne le rencontre :
 * misty est la seule carte du corpus dont un `otherwise` suit une instruction conditionnée. Le PHP rend son
 * pas ; le Rust rend « non porté » en nommant la fiche 3.20 (la condition est un `is` à antécédent).
 */
$mistyOtherwise = $ctx($misty, 1, 'effects.4', [$binding('effects.0.target', [], [], 1)]);
$advance('advance-otherwise-condition', $mistyOtherwise);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

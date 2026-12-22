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
 * `Counting`, `Designated` ou `GigValues`, livrable de la 3.20, et depuis la review les lectures que
 * `CurrentPower::of()` fait sans nous — lecteurs persistants de power servis depuis la 3.25, combat retenu sur
 * une marque de défaite servi depuis la 3.26, tous deux comparés à l'octet ; le test Rust assert le refus qui
 * nomme la fiche, refus compris.
 * portée dans le cas (`fiche`), refus compris. Les formes portées que le harnais de parité ne
 * rencontre jamais y sont produites : `empty`, le `control_more` par `comparison: gt` et par `margin`, le
 * `becomes` `min` et `max` (liaison vide, dé absent, dernière valeur gardée compris), la power de `this`
 * (courante, gardée, hors du terrain), le coût du `discard` précédent, le compte des `discard` (mémoire d'un
 * Program comprise), le Street Cred `odd`, `even` et nul, la `difference` et le côté droit `rival`, le type
 * choisi, `is` sur `this` en états, types, tags et forme `dice`, le `control` « different », l'événement
 * « within this effect » (option d'un choix comprise), `since: resolution` (création et marque), l'événement de
 * ce tour nié et non nié, `has` et `named` sur `this`, les jointures `all`/`any` (court-circuits compris) — et le
 * cas `advance` de l'`otherwise` dont la précédente porte une condition (misty), que nulle partie ne rencontre.
 * Depuis la 3.20 s'y ajoutent les formes qui demandaient `Counting`, `Designated` ou `GigValues` (lus dans les
 * CardAst suivis) et les quatre formes que NULLE carte du corpus ne porte — `compare` en `holder`, `is` à
 * `designates: equipped_card`, `named` sur antécédent, `event` `this_turn` sur une ligne à porteur où `this`
 * nomme la cible —, prouvées par des nœuds écrits à la main sur l'état déclaré de dying-night équipé (review
 * 3.19 : une branche que rien ne prouve n'est pas servie). Aucun fichier de `Game/` n'est modifié.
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

// Le verdict d'une condition, rendu par les gestionnaires du moteur PHP sur l'état déclaré. `fiche` épingle,
// pour un cas refusé, la fiche que le « non porté » du Rust doit nommer.
$holds = static function (string $name, array $payload, array $condition, ?string $fiche = null) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $context = Resolving::of($state, $cards->abilities(), $cards);
    $verdict = Handlers::standard()->condition((string) ($condition['test'] ?? ''))->holds($context, $condition);
    $case = [
        'state' => ParityBodies::json($state->toArray()),
        'condition' => $condition,
        'verdict' => $verdict,
    ];
    if (null !== $fiche) {
        $case['fiche'] = $fiche;
    }
    $out['holds'][$name] = $case;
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
 * Les branches servies que le harnais ne rencontre pas, prouvées ici (review 3.19, remarque 2) : chaque cas est
 * rendu par le moteur PHP, le test Rust compare le verdict à l'octet.
 */

// `is` sur `this` avec états, types et tags — maxtac-squadron imprime « this Unit is spent » en tête de ligne.
['line' => $maxtacLine, 'condition' => $maxtacSpent] = $node('maxtac-squadron', 'this Unit is spent');
$maxtac = $source('s0-f5', 'maxtac-squadron');
$maxtacDepense = $main;
$maxtacDepense['seats'][0]['zones']['field'] = [$instance('s0-f5', 'maxtac-squadron', 'spent')];
$holds('is-this-etat-vrai', $patch($ctx($maxtac, $maxtacLine), ['seats' => $maxtacDepense['seats']]), $maxtacSpent);
$maxtacPret = $main;
$maxtacPret['seats'][0]['zones']['field'] = [$instance('s0-f5', 'maxtac-squadron')];
$holds('is-this-etat-faux', $patch($ctx($maxtac, $maxtacLine), ['seats' => $maxtacPret['seats']]), $maxtacSpent);
// Types : « unit » lit `isUnitIn` (4.2.1) — une Legend au terrain est une Unit, dans le Legends area non.
$isUnit = [
    'kind' => 'condition', 'test' => 'is',
    'subject' => ['ref' => 'this', 'text' => 'this'],
    'object' => ['types' => ['unit'], 'text' => 'a Unit'],
    'text' => 'this is a Unit',
];
$holds('is-this-type-vrai', $patch($ctx($maxtac, $maxtacLine), ['seats' => $maxtacPret['seats']]), $isUnit);
$adamTerrain = $main;
$adamTerrain['seats'][0]['zones']['field'] = [$instance('s0-f3', 'adam-smasher-ender-of-legends')];
$holds('is-this-type-legende-terrain', $patch($ctx($adam, 1), ['seats' => $adamTerrain['seats']]), $isUnit);
$holds('is-this-type-faux', $patch($ctx($adam, 1), ['seats' => $adamLegendes['seats']]), $isUnit);
// Tags : l'un d'eux nommé, la casse à part (E8/2.23.1, 3.13) — corpo-security imprime le tag « Corpo ».
$corpoTag = $source('s0-f9', 'corpo-security');
$corpoTerrain = $main;
$corpoTerrain['seats'][0]['zones']['field'] = [$instance('s0-f9', 'corpo-security')];
$isTag = static fn (string $tag): array => [
    'kind' => 'condition', 'test' => 'is',
    'subject' => ['ref' => 'this', 'text' => 'this'],
    'object' => ['tags' => [$tag], 'text' => $tag],
    'text' => 'this is ' . $tag,
];
$holds('is-this-tag-vrai', $patch($ctx($corpoTag), ['seats' => $corpoTerrain['seats']]), $isTag('corpo'));
$holds('is-this-tag-faux', $patch($ctx($corpoTag), ['seats' => $corpoTerrain['seats']]), $isTag('arasaka'));

// `is` forme `dice` — kerry-eurodyne imprime « it's a d20 » sur le dé que son déclencheur a lié.
['line' => $kerryLine, 'condition' => $kerryD20] = $node('kerry-eurodyne-axe-attitude-audience', "it's a d20");
$kerry = $source('s0-l9', 'kerry-eurodyne-axe-attitude-audience');
$kerryD20Lie = $ctx($kerry, $kerryLine, 'effects.1', [], [$binding('triggers.0.event.target', [], [['owner' => 0, 'shape' => 'd20']])]);
$holds('is-dice-vrai', $kerryD20Lie, $kerryD20);
$kerryD6Lie = $ctx($kerry, $kerryLine, 'effects.1', [], [$binding('triggers.0.event.target', [], [['owner' => 0, 'shape' => 'd6']])]);
$holds('is-dice-faux', $kerryD6Lie, $kerryD20);

// `control` au filtre « different » — afterparty imprime « 2 or more Gigs with different values ».
['line' => $afterpartyLine, 'condition' => $differentValues] = $node('afterparty-at-lizzie-s', 'you control 2 or more Gigs with different values');
$afterparty = $source('s0-m95', 'afterparty-at-lizzie-s');
$memesValeurs = $main;
$memesValeurs['seats'][0]['zones']['gig'] = [$die('d6', 3), $die('d4', 3)];
$holds('control-different-faux', $patch($ctx($afterparty, $afterpartyLine, 'effects.1'), ['seats' => $memesValeurs['seats']]), $differentValues);
$valeursDistinctes = $main;
$valeursDistinctes['seats'][0]['zones']['gig'] = [$die('d6', 3), $die('d6', 5)];
$holds('control-different-vrai', $patch($ctx($afterparty, $afterpartyLine, 'effects.1'), ['seats' => $valeursDistinctes['seats']]), $differentValues);

// `event` `since: resolution` — cyberpsychosis : vrai à la création du déclencheur (`node` null), puis la marque
// de la pièce que l'antécédent nomme.
['line' => $cyberLine, 'condition' => $sinceNode] = $node('cyberpsychosis', 'that Unit steals or fights');
$cyber = $source('s0-m96', 'cyberpsychosis');
$holds('event-since-creation', $ctx($cyber, $cyberLine, 'effects.1'), $sinceNode);
$cyberApporte = $ctx($cyber, $cyberLine, 'effects.1', [], [$binding('effects.0.target', ['s0-u1'])]);
$cyberApporte['effects']['resolving']['effect']['node'] = 'effects.1';
$cyberMarque = $cyberApporte;
$cyberMarque['effects']['oncePerTurn'] = [['card' => 'cyberpsychosis', 'line' => $cyberLine, 'seat' => 0, 'about' => 's0-u1', 'turn' => 3]];
$holds('event-since-marque', $cyberMarque, $sinceNode);
$holds('event-since-sans-marque', $cyberApporte, $sinceNode);

// `event` de ce tour non nié — la forme niée est couverte plus haut.
$thisTurn = $thisTurnNegated;
unset($thisTurn['negated']);
$thisTurn['text'] = 'this Unit stole a Gig this turn';
$holds('event-this-turn-vrai', $marque, $thisTurn);
$holds('event-this-turn-faux', $ctx($delamain), $thisTurn);

// `event` « within this effect » dans une option d'un choix — fool-on-the-hill : « A Rival chooses whether you add
// them to your hand or trash them ».
['line' => $foolLine, 'condition' => $withinFool] = $node('fool-on-the-hill', 'you trash them');
$fool = $source('s0-m97', 'fool-on-the-hill');
$foolTrashe = $ctx($fool, $foolLine, 'effects.2', [$binding('effects.1.options.1.effects.0', ['s0-m01', 's0-m02'])]);
$holds('event-within-option-vrai', $foolTrashe, $withinFool);
$holds('event-within-option-faux', $ctx($fool, $foolLine, 'effects.2'), $withinFool);

// `compare` : `difference` (dexter-deshawn), côté droit `rival` (royce), `even` (memory-relapse), Street Cred nul.
['line' => $dexterLine, 'condition' => $differenceNode] = $node('dexter-deshawn-one-last-chance', 'your ☆ (Street Cred) differs from a Rival\'s by 10+');
$dexter = $source('s0-f8', 'dexter-deshawn-one-last-chance');
$ecartVrai = $main;
$ecartVrai['seats'][0]['zones']['gig'] = [$die('d6', 6), $die('d6', 6), $die('d4', 3)];
$ecartVrai['seats'][1]['zones']['gig'] = [$die('d4', 3, 1)];
$holds('compare-difference-vrai', $patch($ctx($dexter, $dexterLine), ['seats' => $ecartVrai['seats']]), $differenceNode);
$ecartFaux = $main;
$ecartFaux['seats'][0]['zones']['gig'] = [$die('d6', 6), $die('d6', 6)];
$ecartFaux['seats'][1]['zones']['gig'] = [$die('d6', 5, 1)];
$holds('compare-difference-faux', $patch($ctx($dexter, $dexterLine), ['seats' => $ecartFaux['seats']]), $differenceNode);
['line' => $royceLine, 'condition' => $plusQueRival] = $node('royce-don-t-call-me-simon', 'you have more ☆ (Street Cred) than a Rival');
$royceDon = $source('s0-f10', 'royce-don-t-call-me-simon');
$plusQueRivalVrai = $main;
$plusQueRivalVrai['seats'][0]['zones']['gig'] = [$die('d6', 5), $die('d6', 5)];
$plusQueRivalVrai['seats'][1]['zones']['gig'] = [$die('d6', 5, 1)];
$holds('compare-rival-vrai', $patch($ctx($royceDon, $royceLine, 'effects.1'), ['seats' => $plusQueRivalVrai['seats']]), $plusQueRival);
$plusQueRivalFaux = $main;
$plusQueRivalFaux['seats'][0]['zones']['gig'] = [$die('d6', 5)];
$plusQueRivalFaux['seats'][1]['zones']['gig'] = [$die('d6', 5, 1), $die('d6', 5, 1)];
$holds('compare-rival-faux', $patch($ctx($royceDon, $royceLine, 'effects.1'), ['seats' => $plusQueRivalFaux['seats']]), $plusQueRival);
['line' => $relapseLine, 'condition' => $evenNode] = $node('memory-relapse', 'your ☆ (Street Cred) is an even number');
$relapse = $source('s0-m98', 'memory-relapse');
$pairCred = $main;
$pairCred['seats'][0]['zones']['gig'] = [$die('d6', 2), $die('d4', 2)];
$holds('compare-even-vrai', $patch($ctx($relapse, $relapseLine, 'effects.2'), ['seats' => $pairCred['seats']]), $evenNode);
$impairCred = $main;
$impairCred['seats'][0]['zones']['gig'] = [$die('d6', 3)];
$holds('compare-even-faux', $patch($ctx($relapse, $relapseLine, 'effects.2'), ['seats' => $impairCred['seats']]), $evenNode);
// 11.2.3, 2.10.2 : Null is no number — ni pair ni impair.
$holds('compare-street-cred-nul', $ctx($relapse, $relapseLine, 'effects.2'), $evenNode);

// `control_more` avec `margin` — bonnie-and-clyde imprime « at least 2 Gigs more ».
['line' => $bonnieLine, 'condition' => $marginNode] = $node('bonnie-and-clyde', 'a Rival controls at least 2 Gigs more than you');
$bonnie = $source('s0-m99', 'bonnie-and-clyde');
$margeVraie = $main;
$margeVraie['seats'][1]['zones']['gig'] = [$die('d6', 1, 1), $die('d6', 1, 1), $die('d6', 1, 1)];
$margeVraie['seats'][0]['zones']['gig'] = [$die('d6', 1)];
$holds('control-more-margin-vrai', $patch($ctx($bonnie, $bonnieLine, 'effects.1'), ['seats' => $margeVraie['seats']]), $marginNode);
$margeFausse = $main;
$margeFausse['seats'][1]['zones']['gig'] = [$die('d6', 1, 1), $die('d6', 1, 1)];
$margeFausse['seats'][0]['zones']['gig'] = [$die('d6', 1)];
$holds('control-more-margin-faux', $patch($ctx($bonnie, $bonnieLine, 'effects.1'), ['seats' => $margeFausse['seats']]), $marginNode);

// `compare` power de `this` au terrain mais parti (10.10.1, 11.23.3) : la power gardée fait foi.
$horsTerrain = $source('s0-f9', 'corpo-security');
$horsTerrain['power'] = 5;
$auTrashTerrain = $main;
$auTrashTerrain['seats'][0]['zones']['trash'] = [$instance('s0-f9', 'corpo-security')];
$holds('compare-this-power-hors-terrain', $patch($ctx($horsTerrain), ['seats' => $auTrashTerrain['seats']]), $powerThis('ge', 5));

// `becomes` au `min` (jackie-welles), liaison vide, dé absent, et le doute de la dernière valeur gardée.
['line' => $jackieLine, 'condition' => $becomesMin] = $node('jackie-welles-pour-one-out-for-me', 'it becomes a min Gig');
$jackiePour = $source('s0-l8', 'jackie-welles-pour-one-out-for-me');
$becomesLie = static fn (array $state, array $dice): array => $patch(
    $ctx($jackiePour, $jackieLine, 'effects.1', [$binding('effects.0', [], $dice)]),
    ['seats' => $state['seats']],
);
$minAtteint = $main;
$minAtteint['seats'][0]['zones']['gig'] = [$die('d6', 1)];
$holds('becomes-min-vrai', $becomesLie($minAtteint, [['owner' => 0, 'shape' => 'd6']]), $becomesMin);
$minManque = $main;
$minManque['seats'][0]['zones']['gig'] = [$die('d6', 3)];
$holds('becomes-min-faux', $becomesLie($minManque, [['owner' => 0, 'shape' => 'd6']]), $becomesMin);
$holds('becomes-liaison-vide', $becomesLie($minAtteint, []), $becomesMin);
$sansD6 = $main;
$sansD6['seats'][0]['zones']['gig'] = [$die('d4', 1)];
$holds('becomes-de-absent', $becomesLie($sansD6, [['owner' => 0, 'shape' => 'd6']]), $becomesMin);
// Le PHP parcourt les deux sièges et garde la DERNIÈRE valeur trouvée à identité égale : l'ordre de la zone fait
// le verdict — le doute est épinglé tel quel, non tranché.
$derniereDabord = $main;
$derniereDabord['seats'][0]['zones']['gig'] = [$die('d6', 6), $die('d6', 1)];
$holds('becomes-derniere-valeur-vrai', $becomesLie($derniereDabord, [['owner' => 0, 'shape' => 'd6']]), $becomesMin);
$derniereEnsuite = $main;
$derniereEnsuite['seats'][0]['zones']['gig'] = [$die('d6', 1), $die('d6', 6)];
$holds('becomes-derniere-valeur-faux', $becomesLie($derniereEnsuite, [['owner' => 0, 'shape' => 'd6']]), $becomesMin);

// Les jointures : court-circuit d'`all` sur un premier faux (le second, non portable, n'est pas évalué), `any`
// tout faux, `any` vrai au second membre.
$holds('combined-all-court-circuit', $ctx($sombrero), [
    'kind' => 'condition', 'test' => 'all',
    'conditions' => [$emptyNode, $valuePair['condition']],
    'text' => 'all',
]);
$holds('combined-any-tout-faux', $patch($ctx($sombrero), ['seats' => $egaux['seats']]), [
    'kind' => 'condition', 'test' => 'any',
    'conditions' => [$emptyNode, $controlMoreGt],
    'text' => 'any',
]);
$holds('combined-any-vrai-au-second', $patch($ctx($sombrero), ['seats' => $rivalDevant['seats']]), [
    'kind' => 'condition', 'test' => 'any',
    'conditions' => [$emptyNode, $controlMoreGt],
    'text' => 'any',
]);

/*
 * Les formes que la 3.19 ne portait pas : la mécanique des cibles et des comptes est la fiche 3.20, servie
 * depuis — le PHP rend son verdict, comparé ici. Restent épinglés en « non porté » les lecteurs que
 * `CurrentPower::of()` fait sans nous (review 3.19, remarque 1) plus bas.
 */
$cibler = static function (string $name, string $slug, string $text) use (&$holds, $node, $source, $ctx): void {
    ['line' => $line, 'condition' => $condition] = $node($slug, $text);
    $holds($name, $ctx($source('s0-r1', $slug), $line), $condition);
};
$cibler('control-value-pair', 'pepe-najarro-working-doubles', 'you control a value-pair of Gigs');
$cibler('control-compte', 'industrial-assembly', 'you control a Gig with 8+ value');
$cibler('is-decrit', 'pyramid-song', 'a friendly d4 is a min Gig');
$cibler('is-antecedent', 'arasaka-emergency-radioport', 'that Legend is ARASAKA');
$cibler('has-antecedent', 'arasaka-emergency-radioport', 'that Legend has {Go Solo}');
$cibler('named-designates', 'dying-night-v-s-pistol', 'this Unit is named "V"');
$cibler('compare-referred', 'the-heist', "that Gear's cost equals the value of a friendly Gig");
$cibler('compare-gig', 'rogue-amendiares-preem-solo', 'its value is even');
// La jointure évalue son second membre — servi depuis la 3.20.
$holds('combined-all-second-membre', $patch($fixerVide, ['effects' => $ctx($sombrero)['effects']]), [
    'kind' => 'condition', 'test' => 'all',
    'conditions' => [$emptyNode, $valuePair['condition']],
    'text' => 'all',
]);

/*
 * Les formes que NULLE carte du corpus ne porte — le recensement mesure zéro appel à leur site et le harnais ne
 * les rencontre jamais. Des nœuds écrits à la main sur des états déclarés, rendus par le moteur PHP, prouvent
 * que le Rust les lit comme lui (review 3.19 : une branche que rien ne prouve n'est pas servie). Le contexte est
 * dying-night-v-s-pistol à sa ligne à porteur (4.11.3), le Gear équipé à une Unit — le porteur existe.
 */
$dn = $source('s0-r2', 'dying-night-v-s-pistol');
$dnEquipe = $main;
$dnEquipe['seats'][0]['zones']['field'] = [
    ['id' => 's0-f1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-r2', 'card' => 'dying-night-v-s-pistol', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-f1'],
];
$dnCtx = static fn (array $done = []): array => $patch($dnEquipe, ['effects' => $ctx($dn, 1, 'effects.0', $done)['effects']]);

// `compare` en `holder` — la power du porteur lue par `designates: equipped_card` dans le `of` (CompareCondition).
// Seuil ge 4 (review, section 2) : vrai pour le porteur AVEC son Gear (2 imprimés + 2 du Gear équipé), faux pour
// le Gear lu comme `this` (2) et pour le porteur sans son Gear (2) — le cas discrimine la lecture.
$holds('compare-holder', $dnCtx(), [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'power', 'of' => ['ref' => 'this', 'designates' => 'equipped_card', 'text' => 'this Unit'], 'text' => "this Unit's power"],
    'comparison' => 'ge', 'value' => 4,
    'text' => "this Unit's power is ge 4",
]);

// `is` sur `this` à `designates: equipped_card` — le porteur, pas la source (IsCondition::ids). Objet `types:
// [unit]` (review, section 2) : vrai pour le porteur Unit, faux pour le Gear source lu comme `this` (un Gear
// équipé n'est pas une Unit) et pour un porteur nul — le cas discrimine la lecture.
$holds('is-designates', $dnCtx(), [
    'kind' => 'condition', 'test' => 'is',
    'subject' => ['ref' => 'this', 'types' => ['unit'], 'designates' => 'equipped_card', 'text' => 'this Unit'],
    'object' => ['types' => ['unit'], 'text' => 'a Unit'],
    'text' => 'this Unit is a Unit',
]);

// `named` sur un antécédent — le sujet pronominal dont l'antécédent est une instruction de la ligne.
$dnAdam = $dnEquipe;
$dnAdam['seats'][0]['zones']['field'][] = ['id' => 's0-f3', 'card' => 'adam-smasher-ender-of-legends', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null];
$holds('named-antecedent', $patch($dnAdam, ['effects' => $ctx($dn, 1, 'effects.0', [$binding('effects.0.target', ['s0-f3'])])['effects']]), [
    'kind' => 'condition', 'test' => 'named',
    'subject' => ['ref' => 'that', 'types' => ['unit'], 'antecedent' => ['at' => 'effects.0.target', 'role' => 'target', 'verbs' => ['look_at'], 'quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['unit'], 'text' => 'a friendly Unit'], 'text' => 'that Unit'],
    'name' => 'Adam Smasher', 'checkedAt' => 'resolution',
    'text' => 'that Unit is named "Adam Smasher"',
]);

// `event` `this_turn` sur une ligne à porteur où `this` nomme la cible — le porteur lu pour `about`.
// Sans marque, faux quel que soit `about` ; les deux cas à marque (review, section 2) discriminent la lecture :
// une marque sur le porteur (vrai) et une sur une autre carte (faux) — lu comme la source, les verdicts
// s'inversent.
$holds('event-holder', $dnCtx(), [
    'kind' => 'condition', 'test' => 'event',
    'event' => ['kind' => 'event', 'verbs' => ['defeat'], 'duration' => 'this_turn',
        'target' => ['ref' => 'this', 'types' => ['unit'], 'designates' => 'equipped_card', 'text' => 'this Unit'],
        'text' => 'this Unit was defeated this turn'],
    'text' => 'this Unit was defeated this turn',
]);
$eventHolder = [
    'kind' => 'condition', 'test' => 'event',
    'event' => ['kind' => 'event', 'verbs' => ['defeat'], 'duration' => 'this_turn',
        'target' => ['ref' => 'this', 'types' => ['unit'], 'designates' => 'equipped_card', 'text' => 'this Unit'],
        'text' => 'this Unit was defeated this turn'],
    'text' => 'this Unit was defeated this turn',
];
$marquePorteur = $dnCtx();
$marquePorteur['effects']['oncePerTurn'] = [['card' => 'dying-night-v-s-pistol', 'line' => 1, 'seat' => 0, 'about' => 's0-f1', 'turn' => 3]];
$holds('event-holder-marque-porteur', $marquePorteur, $eventHolder);
$marqueAutre = $dnCtx();
$marqueAutre['effects']['oncePerTurn'] = [['card' => 'dying-night-v-s-pistol', 'line' => 1, 'seat' => 0, 'about' => 's0-r2', 'turn' => 3]];
$holds('event-holder-marque-autre', $marqueAutre, $eventHolder);

/*
 * Review, section 2 : les neuf formes reprises de la 3.19 n'avaient que des cas FAUX (état sans Gig ni
 * liaison) — un cas vrai par forme, pour que chaque cas discrimine la lecture.
 */
// `control` value-pair : deux dés de même valeur dans la zone de Gig du contrôleur — une paire.
$avecPaire = $main;
$avecPaire['seats'][0]['zones']['gig'] = [$die('d6', 3), $die('d8', 3)];
$holds('control-value-pair-vrai', $patch($avecPaire, ['effects' => $ctx($source('s0-r3', 'pepe-najarro-working-doubles'), $valuePair['line'])['effects']]), $valuePair['condition']);

// `control` objet compté : un Gig de valeur 8+ chez le contrôleur.
['line' => $iaLine, 'condition' => $iaCond] = $node('industrial-assembly', 'you control a Gig with 8+ value');
$avecHuit = $main;
$avecHuit['seats'][0]['zones']['gig'] = [$die('d10', 9)];
$holds('control-compte-vrai', $patch($avecHuit, ['effects' => $ctx($source('s0-r4', 'industrial-assembly'), $iaLine)['effects']]), $iaCond);

// `is` sujet décrit : un d4 ami montrant sa face minimale (1) est un Gig min.
['line' => $psLine, 'condition' => $psCond] = $node('pyramid-song', 'a friendly d4 is a min Gig');
$avecD4Min = $main;
$avecD4Min['seats'][0]['zones']['gig'] = [$die('d4', 1)];
$holds('is-decrit-vrai', $patch($avecD4Min, ['effects' => $ctx($source('s0-r5', 'pyramid-song'), $psLine)['effects']]), $psCond);

// `is` antécédent : la Legend liée est ARASAKA (classification lue en tag).
['line' => $aerLine, 'condition' => $aerIsCond] = $node('arasaka-emergency-radioport', 'that Legend is ARASAKA');
$avecSaburo = $main;
$avecSaburo['seats'][0]['zones']['legends'] = [['id' => 's0-l1', 'card' => 'saburo-arasaka-stubborn-patriarch', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null]];
$holds('is-antecedent-vrai', $patch($avecSaburo, ['effects' => $ctx($source('s0-r6', 'arasaka-emergency-radioport'), $aerLine, 'effects.0', [$binding('effects.0.target', ['s0-l1'])])['effects']]), $aerIsCond);

// `has` antécédent : la Legend liée imprime {Go Solo}.
['line' => $aerLine2, 'condition' => $aerHasCond] = $node('arasaka-emergency-radioport', 'that Legend has {Go Solo}');
$avecAdam = $main;
$avecAdam['seats'][0]['zones']['legends'] = [['id' => 's0-l2', 'card' => 'adam-smasher-ender-of-legends', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null]];
$holds('has-antecedent-vrai', $patch($avecAdam, ['effects' => $ctx($source('s0-r7', 'arasaka-emergency-radioport'), $aerLine2, 'effects.0', [$binding('effects.0.target', ['s0-l2'])])['effects']]), $aerHasCond);

// `named` this + designates : le porteur s'appelle vraiment « V » (v-roamer-of-the-badlands, Unit).
['line' => $dnLine, 'condition' => $dnNamedCond] = $node('dying-night-v-s-pistol', 'this Unit is named "V"');
$dnV = $main;
$dnV['seats'][0]['zones']['field'] = [
    ['id' => 's0-u9', 'card' => 'v-roamer-of-the-badlands', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-r2', 'card' => 'dying-night-v-s-pistol', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-u9'],
];
$holds('named-designates-vrai', $patch($dnV, ['effects' => $ctx($source('s0-r2', 'dying-night-v-s-pistol'), $dnLine)['effects']]), $dnNamedCond);

// `compare` referred : le coût du Gear lié (1) égale la valeur d'un Gig ami (1).
['line' => $heistLine, 'condition' => $heistCond] = $node('the-heist', "that Gear's cost equals the value of a friendly Gig");
$avecCout = $main;
$avecCout['seats'][0]['zones']['field'] = [['id' => 's0-g1', 'card' => 'mandibular-upgrade', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null]];
$avecCout['seats'][0]['zones']['gig'] = [$die('d4', 1)];
$holds('compare-referred-vrai', $patch($avecCout, ['effects' => $ctx($source('s0-r8', 'the-heist'), $heistLine, 'effects.0', [$binding('effects.1.target', ['s0-g1'])])['effects']]), $heistCond);

// `compare` gig : la valeur du dé lié (4) est paire.
['line' => $raLine, 'condition' => $raCond] = $node('rogue-amendiares-preem-solo', 'its value is even');
$avecDeQuatre = $main;
$avecDeQuatre['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 4]];
$holds('compare-gig-vrai', $patch($avecDeQuatre, ['effects' => $ctx($source('s0-r9', 'rogue-amendiares-preem-solo'), $raLine, 'effects.0', [$binding('triggers.0.event.target', [], [['owner' => 0, 'shape' => 'd6']])])['effects']]), $raCond);

// La jointure `all` évalue son second membre : fixer vide (vrai) ET paire de valeur (vrai) — les deux membres
// tenus, le verdict est vrai (le cas faux de la 3.19 avait le second membre faux).
$avecPaireVide = $avecPaire;
$avecPaireVide['seats'][0]['zones']['fixer'] = [];
$holds('combined-all-second-membre-vrai', $patch($avecPaireVide, ['effects' => $ctx($sombrero)['effects']]), [
    'kind' => 'condition', 'test' => 'all',
    'conditions' => [$emptyNode, $valuePair['condition']],
    'text' => 'all',
]);

/*
 * Review 3.19, remarque 1 : `CurrentPower::of()` lit les lecteurs persistants de power (servis depuis la 3.25)
 * et le combat retenu sur une marque de défaite (servi depuis la 3.26) — le PHP rend son verdict épinglé ici et
 * le Rust le compare à l'octet.
 */
// Un lecteur persistant de power couvre la source : swordwise-huscle (power imprimée 3) au terrain, saul-bright-
// stormrider face visible du même côté (« Other friendly Units have +2 power while attacking »), l'attaque en
// cours la portant — le PHP lit 5, la condition « power 5+ » est vraie ; servie depuis la fiche 3.25
// (`PersistentPower::modifiers()`), le verdict est comparé à l'octet.
['line' => $swordLine, 'condition' => $swordPower] = $node('swordwise-huscle', 'this Unit has power 5+');
$swordwise = $source('s0-f6', 'swordwise-huscle');
$saul = $source('s0-f7', 'saul-bright-stormrider');
$avecSaul = $main;
$avecSaul['seats'][0]['zones']['field'] = [
    $instance('s0-f6', 'swordwise-huscle'),
    $instance('s0-f7', 'saul-bright-stormrider'),
];
$avecSaul['attack'] = ['attacker' => 's0-f6', 'target' => null, 'step' => 'declare', 'chosen' => []];
$holds(
    'compare-this-power-persistent',
    $patch($ctx($swordwise, $swordLine), ['seats' => $avecSaul['seats'], 'attack' => $avecSaul['attack']]),
    $swordPower,
);
// Un combat retenu sur la marque de défaite de la source : plus d'attaque dans l'état, un modificateur
// `while_attacking` de +2 la nomme, la marque de sa défaite garde le combat qu'elle a perdu — `Attack::fought()`
// le lit, le PHP compte le +2 et la condition est vraie. La marque est réaliste (review 3.26) : son `card`
// est l'identifiant d'INSTANCE du Gear porteur du remplacement (pas son slug), sa ligne est la ligne de
// remplacement (1), et le Gear comme l'adversaire du combat perdu sont en jeu.
$retenu = $ctx($swordwise, $swordLine);
$retenu['seats'][0]['zones']['field'] = [
    $instance('s0-f6', 'swordwise-huscle'),
    // Le Gear porteur du remplacement, équipé à la source (owner 0, face visible).
    ['id' => 's0-g1', 'card' => 'deadman-transmitter', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-f6'],
];
// L'adversaire du combat perdu (owner 1).
$retenu['seats'][1]['zones']['field'] = [
    ['id' => 's1-u1', 'card' => 'corpo-security', 'owner' => 1, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$retenu['effects']['lasting'] = [[
    'source' => ['id' => 's0-x1', 'card' => 'memory-relapse', 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null],
    'controller' => 0,
    'line' => 0,
    'at' => 'effects.0',
    'cards' => ['s0-f6'],
    'amount' => 2,
    'duration' => 'until_your_next_turn',
    'while' => 'while_attacking',
    'turn' => 3,
]];
$retenu['effects']['replaced'] = [[
    'card' => 's0-g1',
    'line' => 1,
    'verb' => 'defeat',
    'cards' => ['s0-f6'],
    'dice' => [],
    'applied' => null,
    'fight' => ['attacker' => 's0-f6', 'target' => 's1-u1'],
]];
$holds('compare-this-power-fight-retenu', $retenu, $swordPower);

/*
 * Review du rebase sur la 3.25 : le CROISEMENT des deux fiches, servi sans cas dédié jusqu'ici — un lecteur
 * persistant de power dont le `while` est lu par la branche des marques d'`Attack::fought()`
 * (`effect/persistent/power.rs`, `applies()`). Le harnais ne le rencontre jamais (diagnostic jetable sur les
 * 90 parties : les requêtes à marque retenue et attaque nulle n'ont aucun lecteur persistant en jeu, et
 * celles qui en ont gardent l'attaque vivante — la branche des marques n'y est lue nulle part avec un
 * lecteur en jeu) ; ces trois cas l'y produisent, chacun discriminant par casse temporaire : la branche des
 * marques ignorée par `persistent::power` rougit `conditions_vector`.
 */
// Meredith-stout `this` (5 imprimés, + 1 du DEADMAN équipé) et sa PROPRE ligne « This Unit has +2 power while
// fighting a Legend » : attaque nulle, la marque de sa défaite retient le combat perdu — elle était la
// défenseure, l'attaquant est une Legend (adam-smasher) — `Attack::fought()` lit la marque, le +2 compte :
// 8 ≥ 8 vrai ; la branche des marques ignorée, 6 < 8 faux. Nœud écrit à la main : nulle carte du corpus ne
// porte de condition de power sur meredith-stout (précédent `compare-holder`, formes que nulle carte ne
// porte), marques réalistes (review 3.26 : `card` est l'instance du Gear porteur, `line` sa ligne de
// remplacement).
$meredithRetenu = $ctx($source('s0-f6', 'meredith-stout-stone-cold-corpo'), 1);
$meredithRetenu['seats'][0]['zones']['field'] = [
    $instance('s0-f6', 'meredith-stout-stone-cold-corpo'),
    ['id' => 's0-g1', 'card' => 'deadman-transmitter', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-f6'],
];
$meredithRetenu['seats'][0]['zones']['legends'] = [];
$meredithRetenu['seats'][1]['zones']['field'] = [
    ['id' => 's1-l9', 'card' => 'adam-smasher-ender-of-legends', 'owner' => 1, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$meredithRetenu['seats'][1]['zones']['legends'] = [];
$meredithRetenu['effects']['replaced'] = [[
    'card' => 's0-g1', 'line' => 1, 'verb' => 'defeat', 'cards' => ['s0-f6'], 'dice' => [], 'applied' => null,
    'fight' => ['attacker' => 's1-l9', 'target' => 's0-f6'],
]];
$holds('compare-this-power-retenu-meredith', $meredithRetenu, [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'power', 'of' => ['ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit'], 'text' => 'this Unit'],
    'comparison' => 'ge', 'value' => 8, 'text' => 'this Unit has power 8+',
]);
// Swordwise-huscle `this` (3 imprimés, + 1 du DEADMAN équipé, sa condition « power 5+ » lue dans le CardAst
// suivi) sous la ligne de saul-bright-stormrider (« Other friendly Units have +2 power while attacking », face
// visible du même côté) : attaque nulle, la marque retient le combat perdu — swordwise était l'ATTAQUANT — le
// +2 de saul compte par la branche des marques : 6 ≥ 5 vrai ; ignorée, 4 < 5 faux.
$saulRetenu = $ctx($swordwise, $swordLine);
$saulRetenu['seats'][0]['zones']['field'] = [
    $instance('s0-f6', 'swordwise-huscle'),
    $instance('s0-f7', 'saul-bright-stormrider'),
    ['id' => 's0-g1', 'card' => 'deadman-transmitter', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-f6'],
];
$saulRetenu['seats'][0]['zones']['legends'] = [];
$saulRetenu['seats'][1]['zones']['field'] = [
    ['id' => 's1-u1', 'card' => 'corpo-security', 'owner' => 1, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$saulRetenu['seats'][1]['zones']['legends'] = [];
$saulRetenu['effects']['replaced'] = [[
    'card' => 's0-g1', 'line' => 1, 'verb' => 'defeat', 'cards' => ['s0-f6'], 'dice' => [], 'applied' => null,
    'fight' => ['attacker' => 's0-f6', 'target' => 's1-u1'],
]];
$holds('compare-this-power-retenu-saul', $saulRetenu, $swordPower);
// Minotaur `this` (9 imprimés, + 1 du DEADMAN équipé, Arasaka) sous la ligne de
// saburo-arasaka-stubborn-patriarch (« Friendly ARASAKA Units have +1 power while attacking », face visible du
// Legends area) : même croisement par `while_attacking` — 11 ≥ 11 vrai ; la branche ignorée, 10 < 11 faux.
// Nœud écrit à la main : nulle carte Arasaka du corpus ne porte de condition de power.
$minotaurRetenu = $ctx($source('s0-f9', 'minotaur'), 0);
$minotaurRetenu['seats'][0]['zones']['field'] = [
    $instance('s0-f9', 'minotaur'),
    ['id' => 's0-g1', 'card' => 'deadman-transmitter', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-f9'],
];
$minotaurRetenu['seats'][0]['zones']['legends'] = [
    ['id' => 's0-l4', 'card' => 'saburo-arasaka-stubborn-patriarch', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$minotaurRetenu['seats'][1]['zones']['field'] = [
    ['id' => 's1-u1', 'card' => 'corpo-security', 'owner' => 1, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$minotaurRetenu['seats'][1]['zones']['legends'] = [];
$minotaurRetenu['effects']['replaced'] = [[
    'card' => 's0-g1', 'line' => 1, 'verb' => 'defeat', 'cards' => ['s0-f9'], 'dice' => [], 'applied' => null,
    'fight' => ['attacker' => 's0-f9', 'target' => 's1-u1'],
]];
$holds('compare-this-power-retenu-saburo', $minotaurRetenu, [
    'kind' => 'condition', 'test' => 'compare',
    'left' => ['property' => 'power', 'of' => ['ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit'], 'text' => 'this Unit'],
    'comparison' => 'ge', 'value' => 11, 'text' => 'this Unit has power 11+',
]);

/*
 * Le pas `advance` de l'`otherwise` dont la précédente porte une condition — nulle partie ne le rencontre :
 * misty est la seule carte du corpus dont un `otherwise` suit une instruction conditionnée. Le PHP rend son
 * pas ; la condition est lue depuis la 3.20, le verbe `trash` est servi depuis la 3.21 : le pas est comparé à
 * l'octet.
 */
$mistyOtherwise = $ctx($misty, 1, 'effects.4', [$binding('effects.0.target', [], [], 1)]);
$advance('advance-otherwise-condition', $mistyOtherwise);

// Review, section 2 : le cas ci-dessus n'a pas de liaison effects.3 — `did` est faux avec ou sans relecture de
// la condition. Ici la carte révélée EST du type choisi (Gear choisi, mandibular-upgrade révélé) : la condition
// de la précédente TIENT, `did` est vrai et l'instruction « Otherwise » est passée `otherwise` — le pas
// `resolve_instruction` est comparé à l'octet, pas seulement le « non porté » au verbe.
$mistyRevealed = $main;
$mistyRevealed['seats'][0]['zones']['field'] = [['id' => 's0-g1', 'card' => 'mandibular-upgrade', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null]];
$mistyTenante = $ctx($misty, 1, 'effects.4', [
    $binding('effects.0.target', [], [], 2),
    $binding('effects.1.target', ['s0-g1']),
]);
$mistyTenante['seats'][0]['zones']['field'] = $mistyRevealed['seats'][0]['zones']['field'];
$advance('advance-otherwise-condition-tenante', $mistyTenante);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

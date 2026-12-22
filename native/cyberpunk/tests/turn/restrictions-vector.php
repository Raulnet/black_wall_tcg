<?php

/*
 * Le vecteur PHP des restrictions (cyberpunk E11/3.27) : le pas `ready` de la Start Phase (8.6.3) rendu par le
 * moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais de parité) sur des états écrits à la main,
 * sous une interdiction de redresser portée par un effet à durée. Relu par `native/cyberpunk/tests/restrictions_vector.rs`.
 * Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/restrictions-vector.php \
 *       > native/cyberpunk/tests/turn/restrictions-vector.json
 *
 * Les branches servies que le harnais de parité n'atteint pas y sont épinglées à l'octet : la classe lue des
 * caractéristiques (`ofClass()` — `ready-class-kept`, `ready-class-legends-only`, `ready-class-friendly`), la forme
 * qui nomme ses cartes (`ready-named-kept`), la durée `next_turn` pas encore en vigueur puis en vigueur
 * (`ready-next-turn-unstarted`, `ready-next-turn-started` — `started()`), et la durée `during_your_turn`,
 * en vigueur aussitôt et jamais finie (`ready-during-your-turn`).
 *
 * **Review 3.27 (B1)** — la lecture de place (`Paths::node()` / `AbilityNode::at()`) y est prouvée dans les
 * deux sens. Le PHP ne rend `null` que dans trois cas, servis ici (`ready-null-overflow` : l'indice final
 * déborde, `?? null` ; `ready-nested-null` : l'option est absente, `?? []` ; `ready-null-delayed` : les
 * `effects` d'un nœud non `delayed` sont vides) — l'effet est sauté, le pas servi. Partout ailleurs le PHP
 * LÈVE une `LogicException` : chaque forme y épingle l'exception (clef `error`, classe et message) que le
 * test Rust assert rendue « non porté » (501) portant le même texte — `ready-error-shape` (la place
 * n'indexe pas une liste d'effets), `ready-error-index` et `ready-error-choice` (un intermédiaire hors de
 * sa liste, branche simple et branche `options`), `ready-error-key` (une clef inconnue),
 * `ready-error-deep` (les `effects` d'un nœud non `delayed` indexés en intermédiaire).
 * Aucun fichier de `Game/` n'est modifié.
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
$base['phaseStep'] = 'start_of_turn_effects';

/** Une interdiction de redresser de Pacifica Netrunner (« a rival Unit can't ready until your next turn »). */
$restriction = static fn (int $controller, array $cards, string $at, string $duration, int $born): array => [[
    'source' => ['id' => 's1-m01', 'card' => 'pacifica-netrunner', 'owner' => $controller, 'seat' => $controller,
        'zone' => 'field', 'faceUp' => true, 'power' => 3],
    'controller' => $controller, 'line' => 0, 'at' => $at, 'cards' => $cards, 'amount' => null,
    'duration' => $duration, 'while' => null, 'turn' => $born,
]];
/** Une Unit dépensée au terrain du siège 0, prise de sa main. */
$withUnit = static function (array $state): array {
    $unit = $state['seats'][0]['zones']['hand'][0];
    $unit['state'] = 'spent';
    $state['seats'][0]['zones']['field'] = [$unit];
    $state['seats'][0]['zones']['hand'] = array_slice($state['seats'][0]['zones']['hand'], 1);

    return $state;
};

/** L'état sous une interdiction : sa `effects.lasting` réécrite. */
$under = static function (array $state, array $lasting): array {
    $state['effects']['lasting'] = $lasting;

    return $state;
};

$out = [];
$advance = static function (string $name, array $payload) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $case = ['state' => ParityBodies::json($state->toArray())];
    try {
        $referee = Referee::for($state, null, $cards, $cards->abilities());
        $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
        $case['advance'] = ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray()));
    } catch (LogicException $e) {
        // Le PHP lève : le cas épingle l'exception (sa classe et son message), le test Rust assert le
        // même refus (501) portant le même texte — aucune valeur silencieuse là où le PHP lève.
        $case['advance'] = null;
        $case['error'] = ['class' => (new \ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()];
    }
    $out[$name] = $case;
};

$unitId = $base['seats'][0]['zones']['hand'][0]['id'];

// La classe « a rival Unit » lue des caractéristiques couvre l'Unit dépensée du terrain : elle reste dépensée et
// `revealed.kept` la nomme, pendant que les Legends se redressent.
$advance('ready-class-kept', $withUnit($under($base, $restriction(1, [], 'effects.0', 'until_your_next_turn', 2))));

// Sans Unit au terrain, la classe ne couvre aucune Legend du Legends area (une Legend n'y est pas une Unit, 4.2.1) :
// rien n'est gardé.
$advance('ready-class-legends-only', $under($base, $restriction(1, [], 'effects.0', 'until_your_next_turn', 2)));

// Controlled par le siège 0, la classe « rival » ne couvre pas son propre terrain : l'Unit est redressée.
$advance('ready-class-friendly', $withUnit($under($base, $restriction(0, [], 'effects.0', 'until_your_next_turn', 2))));

// La forme qui NOMME ses cartes interdit l'Unit nommée.
$advance('ready-named-kept', $withUnit($under($base, $restriction(1, [$unitId], 'effects.0', 'until_your_next_turn', 2))));

// `next_turn` né ce tour-ci : pas encore en vigueur (`started()`), l'Unit est redressée.
$advance('ready-next-turn-unstarted', $withUnit($under($base, $restriction(1, [], 'effects.0', 'next_turn', 3))));

// `next_turn` né au tour précédent : en vigueur, l'Unit reste dépensée.
$advance('ready-next-turn-started', $withUnit($under($base, $restriction(1, [], 'effects.0', 'next_turn', 2))));

// Review 3.27 (B1) — les trois cas où le PHP rend `null` à la lecture de la place : l'effet est sauté,
// le pas servi. `ready-null-overflow` : l'indice final déborde la liste des `effects` de la ligne
// (`?? null` de `Paths::node()`) ; `ready-nested-null` : l'option est absente du nœud (`?? []` de
// `Paths::siblings()`, la cible n'a pas d'`options`) ; `ready-null-delayed` : les `effects` d'un nœud
// non `delayed` sont vides (`Effect::$effects`).
$advance('ready-null-overflow', $withUnit($under($base, $restriction(1, [], 'effects.9', 'until_your_next_turn', 2))));
$advance('ready-nested-null', $under($base, $restriction(1, ['s0-l1'], 'effects.0.options.0.effects.0', 'until_your_next_turn', 2)));
$advance('ready-null-delayed', $withUnit($under($base, $restriction(1, [], 'effects.0.effects.0', 'until_your_next_turn', 2))));

// Review 3.27 (B1) — partout ailleurs le PHP LÈVE une `LogicException` à la lecture de la place : chaque
// forme épingle l'exception (clef `error`), que le Rust rend « non porté » (501) portant le même texte.
// `ready-error-shape` : la place n'indexe pas une liste d'effets (l'avant-dernier segment n'est pas
// `effects`) ; `ready-error-index` : un intermédiaire hors de sa liste, branche simple ;
// `ready-error-choice` : le nœud du choix est hors de sa liste, branche `options` ; `ready-error-key` :
// une clef inconnue dans la marche ; `ready-error-deep` : les `effects` d'un nœud non `delayed` indexés
// en intermédiaire (à distinguer de `ready-null-delayed`, où ils sont la liste FINALE, vide donc `null`).
$advance('ready-error-shape', $withUnit($under($base, $restriction(1, [], 'effects.0.options.0', 'until_your_next_turn', 2))));
$advance('ready-error-index', $withUnit($under($base, $restriction(1, [], 'effects.9.effects.0', 'until_your_next_turn', 2))));
$advance('ready-error-choice', $withUnit($under($base, $restriction(1, [], 'effects.9.options.0.effects.0', 'until_your_next_turn', 2))));
$advance('ready-error-key', $withUnit($under($base, $restriction(1, [], 'effects.0.actor.effects.0', 'until_your_next_turn', 2))));
$advance('ready-error-deep', $withUnit($under($base, $restriction(1, [], 'effects.0.effects.0.effects.0', 'until_your_next_turn', 2))));

// `during_your_turn` : en vigueur aussitôt (`started()` ne diffère que `next_turn`) et jamais finie
// (`Lasting::ENDED` ne la déclare pas) — l'Unit reste dépensée.
$advance('ready-during-your-turn', $withUnit($under($base, $restriction(1, [], 'effects.0', 'during_your_turn', 2))));

/*
 * Review 4.1 (B1) — les lectures de place de l'EXÉCUTEUR et d'`Asked::of()`, et le pas React de l'attaque :
 * le PHP LÈVE, chaque cas épingle l'exception (clef `error`, classe et message, clef `route` pour les routes
 * autres que `advance`). `executor-error-parent` : `Paths::node()` sur `next` dont le parent ne nomme pas de
 * nœud lève en nommant le SOUS-CHEMIN parent (`Paths::siblings()` → `AbilityNode::at()`), pas la place entière ;
 * `executor-error-shape` : l'avant-dernier segment n'est pas `effects` — « is not an instruction of a list of
 * effects » (Paths.php:97), le cas voisin que le Rust servait en 200 (`finish_effect`) avant la review ;
 * `attack-error-react` : un `advance` sur une attaque au pas React sans `activeSeat` (sinon `EffectEngine::next()`
 * servirait `resume_react_step` avant) tombe sur la `LogicException` d'`AttackSteps.php:62` ;
 * `asked-error-offer` et `asked-error-answer` : `Asked::of()` lit `AbilityNode::at()` sur la place ENTIÈRE de
 * `next` — l'offre de la demande d'effet ouverte, puis la réponse (qui calcule l'offre d'abord, comme le PHP).
 */

/** Une route autre que `advance` : `legal-actions` (l'offre) ou `answer`, l'exception épinglée pareil. */
$route = static function (string $name, string $routeName, array $payload, ?string $action = null) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $case = ['state' => ParityBodies::json($state->toArray()), 'route' => $routeName];
    try {
        $referee = Referee::for($state, null, $cards, $cards->abilities());
        $rendered = match ($routeName) {
            'legal-actions' => $referee->offer($state),
            'answer' => $referee->answer($state, 0, $action ?? 'choose_option:unit'),
            default => throw new LogicException("route inconnue : $routeName"),
        };
        $case[$routeName] = match ($routeName) {
            'legal-actions' => null === $rendered ? null : ParityBodies::offer($rendered),
            'answer' => ParityBodies::answered($rendered, ParityBodies::json($rendered->state->toArray())),
        };
    } catch (LogicException $e) {
        $case[$routeName] = null;
        $case['error'] = ['class' => (new \ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()];
    }
    $out[$name] = $case;
};

$delayed = json_decode((string) file_get_contents(__DIR__ . '/../states/delayed-trigger.json'), true, 512, JSON_THROW_ON_ERROR);

// L'exécuteur lit `Paths::node()` sur `next` : cyberpsychosis L0 a deux effets, `effects.9` ne nomme rien —
// le parent de la place en option, pas la place entière.
$parent = $delayed;
$parent['effects']['resolving']['next'] = 'effects.9.options.0.effects.0';
$advance('executor-error-parent', $parent);

// L'avant-dernier segment n'est pas `effects` : Paths.php:97, la place entière dans le message.
$shape = $delayed;
$shape['effects']['resolving']['next'] = 'effects.0.target';
$advance('executor-error-shape', $shape);

// Le pas React sans `activeSeat` : `EffectEngine::next()` rend null (ligne 145), `AttackSteps::next()` lève.
$react = json_decode((string) file_get_contents(__DIR__ . '/../states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$react['seed'] = 7;
$react['turn'] = 3;
$react['activeSeat'] = null;
$react['phase'] = 'main';
$react['phaseStep'] = null;
$react['request'] = null;
$attacker = $react['seats'][0]['zones']['hand'][0];
$react['seats'][0]['zones']['field'] = [$attacker];
$react['seats'][0]['zones']['hand'] = array_slice($react['seats'][0]['zones']['hand'], 1);
$react['attack'] = ['attacker' => $attacker['id'], 'target' => null, 'step' => 'react', 'chosen' => []];
$advance('attack-error-react', $react);

// `Asked::of()` sur la place entière : la demande `choose_option` de misty-olszewski L1 ouverte, `next`
// réécrit hors de sa liste (un seul effet).
$asked = $base;
$asked['phase'] = 'main';
$asked['phaseStep'] = null;
$asked['activeSeat'] = 0;
$asked['seats'][0]['zones']['legends'] = [[
    'id' => 's0-l1', 'card' => 'misty-olszewski-mender-of-broken-spirits', 'owner' => 0,
    'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null,
]];
$asked['effects']['sequence'] = 1;
$asked['effects']['resolving'] = [
    'effect' => [
        'id' => 1, 'controller' => 0,
        'source' => ['id' => 's0-l1', 'card' => 'misty-olszewski-mender-of-broken-spirits', 'owner' => 0,
            'seat' => 0, 'zone' => 'legends', 'faceUp' => true, 'power' => null],
        'line' => 1, 'trigger' => null, 'node' => null, 'bound' => [],
    ],
    'next' => 'effects.9',
    'done' => [],
];
$asked['effects']['resolver'] = 0;
$asked['request'] = ['seat' => 0, 'kind' => 'choose_option'];
$route('asked-error-offer', 'legal-actions', $asked);
$route('asked-error-answer', 'answer', $asked);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

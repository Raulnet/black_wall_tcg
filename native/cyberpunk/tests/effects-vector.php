<?php

/*
 * Le vecteur PHP du socle des effets (cyberpunk E11/3.18) : les pas, offres et réponses de `EffectQueue`,
 * `Executor`, `EffectOffer` et `EffectAnswers` rendus par le moteur PHP tel qu'il est sur des états écrits à la main.
 * Relu par `native/cyberpunk/tests/effects_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/effects-vector.php \
 *       > native/cyberpunk/tests/effects-vector.json
 *
 * Les cas servis comparent les octets : la file (`ask_effect_order`, `open_effect`), l'exécuteur (`ask_choice`,
 * `resolve_instruction` passée over — causes `if_you_do`, `otherwise` et `declined` —, `finish_effect` dont la
 * mémoire d'un Program (`Held::remembered`), `resume_main_phase`, `resume_react_step`), les offres
 * (`order_effects`, `optional_effect` dont le « each player … may » et sa place `.by.{seat}`) et les réponses
 * (`resolve_effect`, `apply_effect`, `decline_effect` — simple, d'un « may … instead » demandé avant, d'un
 * « each player … may » ; `decline_effect` n'a ZERO occurrence comparée au harnais : c'est l'aveu nommé que ce
 * vecteur couvre), refus compris. Les cas que le socle ne porte pas encore épinglent ce que le PHP rend, et le
 * test Rust assert le « non porté » qui nomme la fiche (3.20 — dont l'instruction suivie d'un « instead » dont
 * la condition `control` se lit depuis la 3.19 mais se compte en 3.20). Depuis la 3.21, `verb-draw` et
 * `passed-instead-condition` y sont servis et comparés à l'octet. Les treize genres d'effet sauté
 * et `Reached::closed()` y sont aussi. Depuis le rebase de la 3.27 (B2), le nœud `delayed` y est servi :
 * `advance-delayed-bounded` (reboot-optics, la forme bornée ADR 0702 — le harnais ne l'atteint que par les
 * parties ideal_blue_mono) et `advance-delayed-created` (safety-override, la création simple d'un
 * DelayedTrigger), chacun rendu par le PHP et discriminant par casse.
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\Reached;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedGenre;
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

$sombrero = $source('s0-m90', 'el-sombrero-n-la-venganza-lenta');
$dumdum = $source('s0-m91', 'dum-dum-maelstrom-triggerman');
$delamain = $source('s0-m92', 'delamain-cab');
// Un Program tenu par ses effets : sa source est dans aucune zone (4.14.2, Held) — seat et zone null.
$held = static fn (string $id, string $card): array => [
    'id' => $id, 'card' => $card, 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null,
];
$heist = $held('s0-m94', 'the-heist');
$memories = $held('s0-m93', 'shattered-memories');
$lucyna = $source('s0-m95', 'lucyna-kushinada-fresh-beginnings');

// Deux effets en attente du siège 0, puis l'ordre demandé.
$two = $with($main, ['sequence' => 2, 'pending' => [$effect(1, $sombrero), $effect(2, $sombrero)]]);
$order = $two;
$order['request'] = ['seat' => 0, 'kind' => 'order_effects'];

// Un effet qui se résout à sa première instruction — « You may pay 2 €$ ».
$paying = $resolving($main, $effect(1, $sombrero), 'effects.0');
// Le siège 0 peut payer : deux cartes prêtes dans son Eddies area.
$payable = $paying;
$payable['seats'][0]['zones']['eddies'] = [
    ['id' => 's0-e1', 'card' => $main['seats'][0]['zones']['hand'][0]['card'], 'owner' => 0, 'faceUp' => false, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-e2', 'card' => $main['seats'][0]['zones']['hand'][1]['card'], 'owner' => 0, 'faceUp' => false, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$asked = $payable;
$asked['request'] = ['seat' => 0, 'kind' => 'optional_effect'];

// Le « may … instead » de the-heist (« you may play it for free instead », effects.2) demandé AVANT
// l'instruction qu'il remplace (Executor::ahead) : next sur le nœud « instead », la demande optional_effect
// ouverte — l'état que le PHP produit, que l'exécuteur Rust ne produit pas (sa branche ahead est 3.19/3.20).
$heistAsked = $resolving($main, $effect(1, $heist), 'effects.2');
$heistAsked['request'] = ['seat' => 0, 'kind' => 'optional_effect'];
// Le « each player … may » de shattered-memories (« may draw 5 », effects.1, acteur each/player) : la demande
// optional_effect ouverte, dont la place de réponse porte le .by.{seat} (Asked::placeOf, E8/2.23.1).
$memoriesAsked = $resolving($main, $effect(1, $memories), 'effects.1');
$memoriesAsked['request'] = ['seat' => 0, 'kind' => 'optional_effect'];
// Une instruction passée `declined` : le « may … instead » de the-heist refusé — sa liaison DECLINED à
// effects.2.modality (EffectAnswers::DECLINED) —, l'instruction remplacée (effects.1) déjà faite ; next est
// revenu sur le nœud « instead », que l'exécuteur passe over de la cause `declined`.
$passedDeclined = $resolving($main, $effect(1, $heist), 'effects.2', [
    ['at' => 'effects.1', 'cards' => ['s0-m19'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
    ['at' => 'effects.2.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => 0],
]);
// L'instruction suivie d'un « instead » dont la condition se lit (lucyna, « draw 2 instead ») : le PHP la
// lit — un `control` que `Counting` compte, servi depuis la 3.20 —, et le verbe `draw` est servi depuis la 3.21 :
// le pas est comparé à l'octet.
$passedInstead = $resolving($main, $effect(1, $lucyna), 'effects.0');
// La mémoire d'un Program (Held::remembered) : la ligne 0 de shattered-memories finit (next après sa
// dernière instruction), ce qu'elle a lié (le discard à effects.0) est donné à la ligne 1 en attente de la
// MÊME carte tenue, chaque place préfixée par sa ligne (`lines.0.effects.0`) ; le Program reste tenu par
// l'effet en attente — aucun `program` rendu.
$remembered = $with($main, [
    'sequence' => 2,
    'pending' => [$effect(2, $memories, 1)],
    'resolving' => [
        'effect' => $effect(1, $memories),
        'next' => 'effects.2',
        'done' => [
            ['at' => 'effects.0', 'cards' => ['s0-m01', 's0-m04', 's0-m09', 's0-m19', 's0-m34', 's0-m37'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
        ],
    ],
    'resolver' => 0,
]);

$out = ['advance' => [], 'offer' => [], 'answer' => [], 'skipped' => [], 'reached' => []];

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
    $entry = ['state' => ParityBodies::json($state->toArray())];
    try {
        $offer = $referee($state)->offer($state);
        $entry['result'] = null === $offer ? null : ParityBodies::offer($offer);
    } catch (LogicException $e) {
        // Le PHP lève (review 4.1, P3) : l'exception est épinglée, classe et message.
        $entry['result'] = null;
        $entry['error'] = ['class' => (new \ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()];
    }
    $out['offer'][$name] = $entry;
};
$answer = static function (string $name, array $payload, int $seat, string $action) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $entry = ['state' => ParityBodies::json($state->toArray()), 'seat' => $seat, 'action' => $action];
    try {
        $answer = $referee($state)->answer($state, $seat, $action);
        if (null !== $answer->fact) {
            $entry['result'] = ParityBodies::answered($answer, ParityBodies::json($answer->state->toArray()));
        } else {
            $entry['refusal'] = ['rule' => $answer->verdict->rule, 'reason' => $answer->verdict->reason];
        }
    } catch (LogicException $e) {
        // Le PHP lève (review 4.1, P3) : l'exception est épinglée, classe et message.
        $entry['error'] = ['class' => (new \ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()];
    }
    $out['answer'][$name] = $entry;
};

// La file.
$advance('ask-effect-order', $two);
$advance('open-effect', $with($main, ['sequence' => 1, 'pending' => [$effect(1, $sombrero)]]));
$advance('open-effect-head-condition', $with($main, ['sequence' => 1, 'pending' => [$effect(1, $delamain)]]));
// L'exécuteur.
$advance('ask-choice-optional', $payable);
$advance('ask-choice-no-choice', $paying);
$advance('ask-choice-targets', $resolving($main, $effect(1, $dumdum), 'effects.0'));
$advance('passed-if-you-do', $resolving($main, $effect(1, $dumdum), 'effects.1'));
$advance('passed-otherwise', $resolving($main, $effect(1, $dumdum), 'effects.2', [
    ['at' => 'effects.1', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]));
$advance('verb-draw', $resolving($main, $effect(1, $dumdum), 'effects.1', [
    ['at' => 'effects.0', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]));
$advance('finish-effect', $resolving($main, $effect(1, $sombrero), 'effects.2'));
$advance('finish-program-held', json_decode((string) file_get_contents(__DIR__ . '/states/delayed-trigger.json'), true, 512, JSON_THROW_ON_ERROR));
$advance('finish-program-remembered', $remembered);
$advance('passed-declined', $passedDeclined);
$advance('passed-instead-condition', $passedInstead);
$advance('resume-main-phase', $main);
$react = $main;
$react['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'react', 'chosen' => []];
$advance('resume-react-step', $react);

// Les offres.
$offer('offer-order-effects', $order);
$offer('offer-optional', $asked);
$offer('offer-optional-each-player', $memoriesAsked);

// Les réponses.
$answer('answer-resolve-effect', $order, 0, 'resolve_effect:e2');
$answer('answer-resolve-effect-refused', $order, 0, 'resolve_effect:e99');
$answer('answer-apply-effect', $asked, 0, 'apply_effect');
$answer('answer-decline-effect', $asked, 0, 'decline_effect');
$answer('answer-decline-effect-instead', $heistAsked, 0, 'decline_effect');
$answer('answer-decline-effect-each-player', $memoriesAsked, 0, 'decline_effect');
$answer('answer-decline-effect-refused-seat', $asked, 1, 'decline_effect');
$answer('answer-apply-effect-refused-action', $asked, 0, 'decline_effect:x');

/*
 * Les choix (fiche 3.20) : les offres `choose_targets` (dont `choose_no_target`, que le harnais ne rencontre
 * JAMAIS — zéro occurrence, l'aveu nommé que ces cas couvrent), `choose_option` (d'un choix, d'un type de
 * carte) et `choose_number` (d'un « up to », signé d'un `adjust`), leurs réponses acceptées et refusées à
 * leur règle et leur raison, et les pas de l'exécuteur qui les demandent ou les prennent (un choix « both »,
 * une option liée, le « choose a card type » et l'offre nulle d'un siège d'un « each player » — deux chemins
 * que le harnais ne rencontre jamais non plus, zéro occurrence, les aveux nommés que les deux derniers cas
 * `advance` couvrent).
 */
$gear = static fn (string $id, string $card): array => [
    'id' => $id, 'card' => $card, 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null,
];
$die = static fn (string $shape, int $value): array => ['owner' => 0, 'shape' => $shape, 'value' => $value];
$saul = $source('s0-m96', 'saul-bright-stormrider');
$pyramid = $held('s0-m97', 'pyramid-song');
$misty = $source('s0-m98', 'misty-olszewski-mender-of-broken-spirits');
$jackie = $source('s0-m99', 'jackie-welles-pour-one-out-for-me');
$afterparty = $held('s0-m100', 'afterparty-at-lizzie-s');

// `choose_targets` de dum-dum (« You may defeat a friendly Gear », le « may » déjà appliqué) : un Gear ami.
$withGear = $main;
$withGear['seats'][0]['zones']['field'] = [$gear('s0-g1', 'mandibular-upgrade')];
$chooseTargets = $resolving($withGear, $effect(1, $dumdum), 'effects.0', [
    ['at' => 'effects.0.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$chooseTargets['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

// `choose_targets` de saul-bright-stormrider (« ready up to 3 friendly Units ») : le span autorise 0,
// `choose_no_target` est offert en dernier. Des Units DÉPENSÉES — une cible de `ready` est une carte qui
// peut tourner, une déjà prête n'en est pas une (PieceFilter::turnable, 10.5).
$withUnits = $main;
$withUnits['seats'][0]['zones']['field'] = [
    ['id' => 's0-u1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-u2', 'card' => 'augmented-negotiators', 'owner' => 0, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
];
$chooseNoTarget = $resolving($withUnits, $effect(1, $saul, 1), 'effects.0');
$chooseNoTarget['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

// `choose_option` du choix de pyramid-song (« Choose one effect »), et le type de carte de misty.
$chooseOption = $resolving($main, $effect(1, $pyramid), 'effects.0');
$chooseOption['request'] = ['seat' => 0, 'kind' => 'choose_option'];
$chooseCardType = $resolving($main, $effect(1, $misty, 1), 'effects.0');
$chooseCardType['request'] = ['seat' => 0, 'kind' => 'choose_option'];

// `choose_number` de jackie-welles (« decrease a friendly Gig by up to 2 », le « may » et le dé liés), et
// l'`adjust` signé d'afterparty (« Adjust a Gig by up to 1 », le dé lié).
$withDie = $main;
$withDie['seats'][0]['zones']['gig'] = [$die('d6', 3)];
$chooseNumber = $resolving($withDie, $effect(1, $jackie), 'effects.0', [
    ['at' => 'effects.0.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
    ['at' => 'effects.0.target', 'cards' => [], 'dice' => [['owner' => 0, 'shape' => 'd6']], 'seats' => [], 'amount' => null, 'option' => null],
]);
$chooseNumber['request'] = ['seat' => 0, 'kind' => 'choose_number'];
$chooseSigned = $resolving($withDie, $effect(1, $afterparty), 'effects.0', [
    ['at' => 'effects.0.target', 'cards' => [], 'dice' => [['owner' => 0, 'shape' => 'd6']], 'seats' => [], 'amount' => null, 'option' => null],
]);
$chooseSigned['request'] = ['seat' => 0, 'kind' => 'choose_number'];

// `another_player` sur une liaison de CARTE (review, section 1) : padre-man-of-the-cross L2 (« Set a player's
// Gig to the same value as another player's Gig ») est la seule carte du corpus à porter `another_player`, et
// son objet vise un Gig — la branche carte de `PieceFilter::seatOf()` n'est atteinte par nulle partie. Deux
// états écrits à la main l'épinglent, où le propriétaire et le contrôleur de zone divergent : la carte liée
// en main (controllerOf null, le PHP garde tous les dés — l'ancien `card.owner` n'en gardait que ceux du
// rival) et sur le terrain adverse (controllerOf = le siège du terrain, pas le propriétaire).
$padre = $source('s0-m102', 'padre-man-of-the-cross');
$anotherDice = static function (array $state): array {
    $state['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 3]];
    $state['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd8', 'value' => 5]];

    return $state;
};
$anotherBinding = [['at' => 'effects.0.target', 'cards' => ['s0-x1'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null]];
// La carte liée en main du siège 0 (propriétaire 0) : controllerOf null — tous les dés sont offerts.
$anotherHand = $anotherDice($main);
$anotherHand['seats'][0]['zones']['hand'][] = ['id' => 's0-x1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null];
$offerAnotherHand = $resolving($anotherHand, $effect(1, $padre, 2), 'effects.0', $anotherBinding);
$offerAnotherHand['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
// La carte liée sur le terrain du siège 1, propriétaire 0 : controllerOf = 1 — seuls les dés du siège 0.
$anotherField = $anotherDice($main);
$anotherField['seats'][1]['zones']['field'] = [['id' => 's0-x1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null]];
$offerAnotherField = $resolving($anotherField, $effect(1, $padre, 2), 'effects.0', $anotherBinding);
$offerAnotherField['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

$offer('offer-choose-targets', $chooseTargets);
$offer('offer-choose-no-target', $chooseNoTarget);
$offer('offer-choose-option', $chooseOption);
$offer('offer-choose-option-card-type', $chooseCardType);
$offer('offer-choose-number', $chooseNumber);
$offer('offer-choose-number-signed', $chooseSigned);
$offer('offer-another-player-card-hand', $offerAnotherHand);
$offer('offer-another-player-card-field', $offerAnotherField);

/*
 * Review, section 3 : les branches de `targets.rs` / `target_rules.rs` que nulle partie des neuf listes
 * n'atteint — chacune son cas rendu par le PHP.
 */
// `equipped_to_source` — « a Gear from this Legend » (panam-palmer-nomad-cavalry L0) : les Gears équipés à la
// source de l'effet, là où ils gisent ; le Gear non équipé n'est pas candidat.
$panam = $source('s0-l9', 'panam-palmer-nomad-cavalry');
$withPanamGears = $main;
$withPanamGears['seats'][0]['zones']['field'] = [
    ['id' => 's0-g1', 'card' => 'kiroshi-optics', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-l9'],
    ['id' => 's0-g2', 'card' => 'riot-shield', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-l9'],
    ['id' => 's0-g3', 'card' => 'mandibular-upgrade', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$offerEquippedSource = $resolving($withPanamGears, $effect(1, $panam, 0), 'effects.0');
$offerEquippedSource['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

// Rôle implicite `measured` — « power equal to a friendly max Gig » (el-sombrero L0, effects.1) : le `of` du
// montant est lu comme une cible ; seul le dé à sa face maximale est candidat.
$withMaxGig = $main;
$withMaxGig['seats'][0]['zones']['gig'] = [$die('d6', 6), $die('d8', 3)];
$offerMeasured = $resolving($withMaxGig, $effect(1, $sombrero, 0), 'effects.1', [
    ['at' => 'effects.0.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$offerMeasured['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

// Porteur étroit par « Equip it only to … » (viktor-vektor L0) : le `play` lié, l'offre lit le rôle `holder`
// étroit par l'`object` de l'`equip` qui suit — les Units amies, pas le Gear joué. Viktor lui-même est sur le
// terrain pour discriminer : l'`object` est quantifié `another` (la source est exclue, `PieceFilter::same`),
// le porteur large de 4.10.1 est quantifié `a` et l'offrirait.
$viktor = $source('s0-m103', 'viktor-vektor-you-might-feel-a-little-pinch');
$withViktorUnits = $main;
$withViktorUnits['seats'][0]['zones']['field'] = [
    ['id' => 's0-f1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-f4', 'card' => 'augmented-negotiators', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-g9', 'card' => 'kiroshi-optics', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-m103', 'card' => 'viktor-vektor-you-might-feel-a-little-pinch', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$offerHolderNarrow = $resolving($withViktorUnits, $effect(1, $viktor, 0), 'effects.0', [
    ['at' => 'effects.0.target', 'cards' => ['s0-g9'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$offerHolderNarrow['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

// Filtre `eq` sur « the Gig's value » (wraith-marauders L0) : la valeur du Gig lié à `triggers.0.event.target`
// (4) — seules les Units amies de power 4 sont candidates. Le verbe est `ready` : une Unit déjà prête n'est pas
// une cible (`PieceFilter::turnable`), les Units du terrain sont donc dépensées ; corpo-security porte
// dying-night (+2) et vaut 4, v-roamer vaut 6.
$wraith = $source('s0-m104', 'wraith-marauders');
$withStolenGig = $main;
$withStolenGig['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 4]];
$withStolenGig['seats'][0]['zones']['field'] = [
    ['id' => 's0-f1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-r2', 'card' => 'dying-night-v-s-pistol', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-f1'],
    ['id' => 's0-u9', 'card' => 'v-roamer-of-the-badlands', 'owner' => 0, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
];
$offerGigValue = $resolving($withStolenGig, $effect(1, $wraith, 0), 'effects.0', [
    ['at' => 'triggers.0.event.target', 'cards' => [], 'dice' => [['owner' => 0, 'shape' => 'd6']], 'seats' => [], 'amount' => null, 'option' => null],
]);
$offerGigValue['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

// `reference_discarded` (overwatch-panam-s-gift L1) : le coût de la carte écartée par le `discard` précédent
// (corpo-security, 2) borne les cibles — l'Unit rivale dépensée de coût 2 est candidate, celle de coût 3 non.
$overwatch = $source('s0-m105', 'overwatch-panam-s-gift');
$withDiscarded = $main;
$withDiscarded['seats'][0]['zones']['trash'] = [['id' => 's0-m01', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null]];
$withDiscarded['seats'][1]['zones']['field'] = [
    ['id' => 's1-u1', 'card' => 'corpo-security', 'owner' => 1, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
    ['id' => 's1-u2', 'card' => 'augmented-negotiators', 'owner' => 1, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
];
$offerDiscarded = $resolving($withDiscarded, $effect(1, $overwatch, 1), 'effects.1', [
    ['at' => 'effects.0', 'cards' => ['s0-m01'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$offerDiscarded['request'] = ['seat' => 0, 'kind' => 'choose_targets'];

$offer('offer-equipped-to-source', $offerEquippedSource);
$offer('offer-measured', $offerMeasured);
$offer('offer-holder-narrow', $offerHolderNarrow);
$offer('offer-filter-gig-value', $offerGigValue);
$offer('offer-reference-discarded', $offerDiscarded);

$answer('answer-choose-targets', $chooseTargets, 0, 'choose_targets:s0-g1');
$answer('answer-choose-targets-refused-piece', $chooseTargets, 0, 'choose_targets:s0-m99');
$answer('answer-choose-no-target', $chooseNoTarget, 0, 'choose_no_target');
$answer('answer-choose-no-target-refused', $chooseTargets, 0, 'choose_no_target');
$answer('answer-choose-option', $chooseOption, 0, 'choose_option:o1');
$answer('answer-choose-option-refused', $chooseOption, 0, 'choose_option:o9');
$answer('answer-choose-option-card-type', $chooseCardType, 0, 'choose_option:gear');
$answer('answer-choose-number', $chooseNumber, 0, 'choose_number:n2');
$answer('answer-choose-number-decrease', $chooseSigned, 0, 'choose_number:n-1');

// Review, section 3 : les deux refus de `TargetRules` que le vecteur n'épinglait pas — pièces nommées dans
// le désordre, et compte hors du span (deux Gears candidats, span 1..1 de dum-dum).
$twoGears = $main;
$twoGears['seats'][0]['zones']['field'] = [
    ['id' => 's0-g1', 'card' => 'kiroshi-optics', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-g2', 'card' => 'riot-shield', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$chooseTwoGears = $resolving($twoGears, $effect(1, $dumdum), 'effects.0', [
    ['at' => 'effects.0.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$chooseTwoGears['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$answer('answer-choose-targets-refused-ordre', $chooseTwoGears, 0, 'choose_targets:s0-g2,s0-g1');
$answer('answer-choose-targets-refused-count', $chooseTwoGears, 0, 'choose_targets:s0-g1,s0-g2');

// Les pas de l'exécuteur autour des choix : la demande `choose_option` d'un choix, la demande
// `choose_number` d'un montant, le choix « both » pris (sa condition `is` à sujet décrit lue, 3.20), une
// option liée reprise.
$advance('advance-ask-choice-option', $resolving($main, $effect(1, $pyramid), 'effects.0'));
// Le « choose a card type » de misty demandé par l'exécuteur lui-même (unanswered → asksOption) : le harnais ne
// rencontre jamais ce chemin (zéro occurrence), ce cas le prouve.
$advance('advance-ask-choice-card-type', $resolving($main, $effect(1, $misty, 1), 'effects.0'));
// « Each player defeats one of their Units » (live-with-the-aftermath) : le siège 0 n'a aucune Unit, son offre
// est nulle — sa réponse est « rien », liée à `.by.0` (ADR 0765) — et la lecture reprend au siège 1, qui a une
// Unit. Le harnais ne rencontre jamais ce chemin (zéro occurrence), ce cas le prouve.
$livewire = $source('s0-m101', 'live-with-the-aftermath');
$noUnit0 = $main;
$noUnit0['seats'][0]['zones']['field'] = [];
$noUnit0['seats'][1]['zones']['field'] = [
    ['id' => 's1-u1', 'card' => 'corpo-security', 'owner' => 1, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$advance('advance-ask-choice-each-player-no-candidate', $resolving($noUnit0, $effect(1, $livewire), 'effects.0'));
$advance('advance-ask-choice-number', $resolving($withDie, $effect(1, $jackie), 'effects.0', [
    ['at' => 'effects.0.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
    ['at' => 'effects.0.target', 'cards' => [], 'dice' => [['owner' => 0, 'shape' => 'd6']], 'seats' => [], 'amount' => null, 'option' => null],
]));
$withMinD4 = $main;
$withMinD4['seats'][0]['zones']['gig'] = [$die('d4', 1)];
$advance('advance-choice-both', $resolving($withMinD4, $effect(1, $pyramid), 'effects.1'));
$advance('advance-choice-taken', $resolving($main, $effect(1, $pyramid), 'effects.0', [
    ['at' => 'effects.0', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => 1],
]));

// Le nœud `delayed` (rebase 3.27, B2) — le harnais le rencontre (16 occurrences devenues comparées) mais la
// forme BORNÉE n'y est atteinte que par les parties ideal_blue_mono : ces deux cas écrits à la main la
// prouvent, rendus par le PHP. `advance-delayed-bounded` : reboot-optics en résolution à effects.0, l'acteur
// attendu (« a rival Unit », chosenAt resolution) DÉJÀ LIÉ — la forme bornée (bounding(), ADR 0702 : tous
// les effets sont une interdiction) résout le defeat/cannot par RestrictionHandler::resolve() à
// effects.0.effects.0 et montre `restricted` (durée next_time_this_turn, forme `spares` : acteur `it`
// repris à l'attendu, cible `opposing`). `advance-delayed-created` : safety-override en résolution à
// effects.0, acteur attendu lié — la création simple (l'effet defeat sans modalité n'est pas une
// restriction) pousse un DelayedTrigger dans effects.delayed (timing next_time_this_turn, liaisons de
// l'effet) et montre `created`.
$rebootBound = $main;
$rebootBound['seats'][1]['zones']['field'] = [
    ['id' => 's1-u1', 'card' => 'psycho-squad', 'owner' => 1, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
];
$rebootEffect = $effect(1, $held('s0-m96', 'reboot-optics'));
$rebootEffect['bound'] = [
    ['at' => 'effects.0.trigger.event.actor', 'cards' => ['s1-u1'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
];
$advance('advance-delayed-bounded', $resolving($rebootBound, $rebootEffect, 'effects.0'));

$safetyBound = $main;
$safetyBound['seats'][0]['zones']['field'] = [
    ['id' => 's0-u1', 'card' => 'psycho-squad', 'owner' => 0, 'faceUp' => true, 'state' => 'spent', 'lag' => false, 'equippedTo' => null],
];
$safetyEffect = $effect(1, $held('s0-m97', 'safety-override'));
$safetyEffect['bound'] = [
    ['at' => 'effects.0.trigger.event.actor', 'cards' => ['s0-u1'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
];
$advance('advance-delayed-created', $resolving($safetyBound, $safetyEffect, 'effects.0'));

// Review du rebase 3.27 (point 4) : la création simple sur des cartes réelles qui portent les morceaux que
// `advance-delayed-created` (safety-override) ne prouvait pas. `advance-delayed-created-holder` : dying-night-v-s-pistol
// (Gear, L1 `effects.1`, échéance end_of_your_turn) équipée à Psycho Squad `s0-u1` — la liaison `{at}.holder` du
// porteur (10.10.1, FAQ A87) entre dans `bound` du déclencheur créé. `advance-delayed-created-done` : cyberpsychosis
// (L0 `effects.1`, échéance end_of_this_turn) en résolution APRÈS son `give` (effects.0) — le `resolution.done` non
// vide (la liaison `effects.0.target`) est fusionné dans `bound`. Les deux échéances `end_of_*` du corpus sont
// ainsi prouvées (cyberpsychosis end_of_this_turn, dying-night end_of_your_turn).
$nightBound = $main;
$nightBound['seats'][0]['zones']['field'] = [
    ['id' => 's0-u1', 'card' => 'psycho-squad', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-m98', 'card' => 'dying-night-v-s-pistol', 'owner' => 0, 'faceUp' => true, 'state' => null, 'lag' => false, 'equippedTo' => 's0-u1'],
];
$nightEffect = $effect(1, $source('s0-m98', 'dying-night-v-s-pistol'), 1);
$advance('advance-delayed-created-holder', $resolving($nightBound, $nightEffect, 'effects.1'));

$psyBound = $main;
$psyBound['seats'][0]['zones']['field'] = [
    ['id' => 's0-u1', 'card' => 'psycho-squad', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$psyEffect = $effect(1, $held('s0-m99', 'cyberpsychosis'));
$advance('advance-delayed-created-done', $resolving($psyBound, $psyEffect, 'effects.1', [
    ['at' => 'effects.0.target', 'cards' => ['s0-u1'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]));

/*
 * Review 4.1 (P3) — les contre-cas des parties posées, rendus par le PHP sur les mêmes cartes.
 * `offer-measured-rival-max` : le rôle `measured` d'el-sombrero (« a friendly max Gig ») avec un max Gig
 * RIVAL et un Gig ami hors de sa face max — le max du rival ne compte pas, aucune pièce n'est candidate,
 * et le PHP LÈVE (LegalActions.php:76) au lieu de rendre une offre vide.
 * `offer-move-target-autre-legend` : le rôle `target` du `move` de panam-palmer-nomad-cavalry (« a Gear from
 * this Legend ») — le Gear équipé à la source est candidat, celui d'une AUTRE Legend ne l'est pas.
 * `offer-move-object-deja-equipee` : le rôle `object` (« an unequipped friendly Unit »), le `target` déjà
 * lié — l'Unit nue est candidate, celle déjà équipée ne l'est pas.
 */
$sombreroRival = $main;
$sombreroRival['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd6', 'value' => 6]];
$sombreroRival['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd8', 'value' => 3]];
$sombreroRival['seats'][0]['zones']['field'] = [$gear('s0-m90', 'el-sombrero-n-la-venganza-lenta')];
$offerMeasuredRival = $resolving($sombreroRival, $effect(1, $sombrero, 0), 'effects.1', [
    ['at' => 'effects.0.modality', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$offerMeasuredRival['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$offer('offer-measured-rival-max', $offerMeasuredRival);
$answer('answer-measured-rival-max', $offerMeasuredRival, 0, 'choose_targets:s0-x1');

$panamReview = $source('s0-l9', 'panam-palmer-nomad-cavalry');
$moveReview = $main;
$moveReview['seats'][0]['zones']['legends'] = [
    ['id' => 's0-l9', 'card' => 'panam-palmer-nomad-cavalry', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-l8', 'card' => 'kerry-eurodyne-axe-attitude-audience', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-g1', 'card' => 'kiroshi-optics', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-l9'],
    ['id' => 's0-g2', 'card' => 'riot-shield', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-l8'],
];
$moveReview['seats'][0]['zones']['field'] = [
    ['id' => 's0-u1', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-g9'],
    ['id' => 's0-u2', 'card' => 'corpo-security', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-g9', 'card' => 'mandibular-upgrade', 'owner' => 0, 'faceUp' => true, 'state' => 'ready', 'lag' => false, 'equippedTo' => 's0-u1'],
];
$offerMoveTarget = $resolving($moveReview, $effect(1, $panamReview, 0), 'effects.0');
$offerMoveTarget['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$offer('offer-move-target-autre-legend', $offerMoveTarget);

$offerMoveObject = $resolving($moveReview, $effect(1, $panamReview, 0), 'effects.0', [
    ['at' => 'effects.0.target', 'cards' => ['s0-g1'], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]);
$offerMoveObject['request'] = ['seat' => 0, 'kind' => 'choose_targets'];
$offer('offer-move-object-deja-equipee', $offerMoveObject);

// Les treize genres d'effet sauté, et ce que `Reached::closed()` ferme.
foreach (SkippedGenre::cases() as $genre) {
    $out['skipped'][$genre->value] = ParityBodies::json((new SkippedEffect('s0-m05', 'gorilla-arms', $genre))->toArray());
}
$closed = GameState::fromArray($order);
$out['reached']['closed'] = ParityBodies::json((new Reached($closed, 1, []))->closed()->toArray());
$out['reached']['kept'] = ParityBodies::json((new Reached($closed, 0, []))->closed()->toArray());

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

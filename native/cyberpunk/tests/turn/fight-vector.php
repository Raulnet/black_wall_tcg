<?php

/*
 * Le vecteur PHP du pas `fight` (cyberpunk E11/3.14) : le pas rendu par le moteur PHP tel qu'il est
 * (`Engine\Referee`, composé comme le harnais de parité compose une partie mesurée) sur des états écrits à la main,
 * une attaque au pas `fight` contre une Unit ; relu par `native/cyberpunk/tests/fight.rs`. Il se rejoue dans le
 * conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/fight-vector.php \
 *       > native/cyberpunk/tests/turn/fight-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, phase
 * `main`, personne de demandé, une attaque de `s0-m90` contre `s1-m90` au pas `fight`. `main` : Animals Wrecker
 * `s0-m90` dépensé (12 de power, Mantis Blades `s0-m93` équipé) contre Rockn Rockerboy `s1-m90` dépensé (10, Guts
 * `s1-m92` équipé) — le défenseur perd et est vaincu, ses Gears le suivent. `equal` : deux Psycho Squad (6 contre
 * 6) — les deux perdent et sont vaincus. `zero` : deux Secondhand Bombus (0 contre 0) — les deux perdent et ne sont
 * PAS vaincus (11.4.2.3.2). `legend` : une Legend (Hanako Arasaka, power nulle) défend avec un Gear — vaincue, elle
 * est RETIRÉE DU JEU, son Gear va au trash. `while-fighting` / `while-attacking` : un effet à durée modifie la power
 * de l'attaquant. `floor` : un modificateur négatif plancher la power à zéro — l'attaquant perd et est vaincu.
 * `fought` : un effet borné `next_time_this_turn` nommant l'attaquant finit au combat (`Lasting::fought()`), un non
 * borné reste. `yorinobu-known` : la marque `first_time_each_turn` de yorinobu-arasaka-steel-dragon est DéJÀ connue
 * du tour — la seule branche de la garde `defeat` de partout qui SERT, comparée à l'octet. Les cas marqués
 * `notPorted` sont rendus « non porté » par le Rust, la fiche nommée et le fragment du message épinglé.
 * **Depuis la fiche 3.25**, les lecteurs persistants sont SERVUS et comparés à l'octet : johnny-silverhand
 * (winsFight), meredith-stout contre une Legend, saburo-arasaka (attaquant Arasaka adam-smasher, et LUI-MÊME
 * combattant au terrain, review 3.14), royce-psycho pendant son tour. **Depuis la fiche 3.26**, les
 * remplacements le sont aussi (jackie-welles-mama-s-favorite, deadman-transmitter, une marque en attente).
 * **Depuis la fiche 3.27**, l'interdiction de défaite d'un effet à durée est LUE et servie : `muamar`
 * (le perdant couvert par la passive reste au terrain), `muamar-winner` (le gagnant nommé, la passive ne le
 * couvre pas : le perdant est vaincu), `muamar-class-friendly` et `muamar-class-rival` (review 3.27, C2 : la
 * classe « A friendly Unit » du rôle `target` d'une passive, lue sans carte nommée, couvre le perdant ami du
 * contrôleur et pas le rival), `reboot` (la forme active « doesn't defeat », ADR 0702) et `reboot-loser`
 * (review 3.27, C3 : powers égales, double défaite — le filtre `passive` discrimine : `Some(true)` écarte le
 * nœud non passif nommant un perdant, `Some(false)` le retient ; l'attaquant nommé est vaincu, le défenseur
 * épargné), `muamar-deadman` (croisement du rebase : défaite interdite par muamar ET remplacement
 * deadman-transmitter rencontré — l'interdiction lue AVANT le remplacement, ordre du PHP ; sa ligne
 * persistante est lue depuis le rebase de la 3.27, B1). **Depuis la fiche 3.29**, ce que les gardes
 * reconnaissaient sans l'exécuter est SERVU et comparé à l'octet : un perdant qui entend sa défaite
 * (maelstrom-zealots), un {DEFEATED} imprimé (screw-lovelorn-fool), un événement `defeat` entendu
 * (yorinobu-arasaka-steel-dragon, river-ward-detective-on-the-hunt), un déclencheur créé (reboot-optics), un Gear
 * hérité qui entend la victoire de son porteur (satori-sword-of-saburo). Seul `PersistentPower::covers()`
 * (comparaison des tags sans casse, correction sabouro tranchée en review 3.14) touche `Game/` sur cette branche,
 * dans son commit dédié. **Review 3.25, lot 3** : huit cas de plus, servis et comparés à l'octet —
 * `saul-himself` et `saul-other` (B2.1 : le `other: true` de saul-bright-stormrider exclut la source — saul
 * lui-même (14) perd contre un défenseur de 15, une autre Unit amie (14 + son +2 = 16) gagne contre le même) ;
 * `royce-your-turn` et `royce-rival-turn` (B2.2 : le `during_your_turn` de royce-psycho-on-the-edge avec 2 Gears
 * équipés — 12 contre 9 au tour de son contrôleur, 8 contre 9 au tour du rival où il défend) ; `nadia-held` /
 * `nadia-not-held` et `valentino-held` / `valentino-not-held` (B5 : la CONDITION des lignes persistantes `attack`
 * de nadia-fighting-through-grief et valentino-guerrera, évaluée à chaque lecture servie — la permission
 * d'attaquer elle-même reste le portfolio de la 3.27 ; la vérité de la condition ne change pas le rendu du
 * combat, ces lignes ne modifiant ni power ni mot-clef).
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
$base['phase'] = 'main';
$base['phaseStep'] = null;
$base['request'] = null;
$base['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'fight', 'chosen' => []];
$card = static fn (int $owner, string $id, string $slug, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$base['seats'][0]['zones']['hand'] = [];
$base['seats'][1]['zones']['hand'] = [];
$base['seats'][0]['zones']['field'] = [
    $card(0, 's0-m90', 'animals-wrecker', 'spent'),
    $card(0, 's0-m93', 'mantis-blades', null, true, false, 's0-m90'),
];
$base['seats'][1]['zones']['field'] = [
    $card(1, 's1-m90', 'rockn-rockerboy', 'spent'),
    $card(1, 's1-m92', 'guts-rebecca-s-carnage', null, true, false, 's1-m90'),
];

$lasting = static fn (string $id, string $slug, int $owner, int $seat, string $zone, array $cards, ?int $amount, string $at, string $duration, ?string $while): array => [
    'source' => ['id' => $id, 'card' => $slug, 'owner' => $owner, 'seat' => $seat, 'zone' => $zone,
        'faceUp' => true, 'power' => null],
    'controller' => $seat, 'line' => 0, 'at' => $at, 'cards' => $cards, 'amount' => $amount,
    'duration' => $duration, 'while' => $while, 'turn' => 3,
];

$main = $base;

$equal = $base;
$equal['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'psycho-squad', 'spent')];
$equal['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'psycho-squad', 'spent')];

$zero = $base;
$zero['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'secondhand-bombus', 'spent')];
$zero['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'secondhand-bombus', 'spent')];

$legend = $base;
$legend['seats'][1]['zones']['field'] = [
    $card(1, 's1-m90', 'hanako-arasaka-daughter-of-the-emperor', 'spent'),
    $card(1, 's1-m93', 'mantis-blades', null, true, false, 's1-m90'),
];

$whileFighting = $base;
$whileFighting['effects']['lasting'][] = $lasting('s0-m95', 'synapse-burnout', 0, 0, 'trash', ['s0-m90'], 2, 'effects.0', 'this_turn', 'while_fighting');

$whileAttacking = $base;
$whileAttacking['effects']['lasting'][] = $lasting('s0-m95', 'synapse-burnout', 0, 0, 'trash', ['s0-m90'], 3, 'effects.0', 'this_turn', 'while_attacking');

$floor = $base;
$floor['effects']['lasting'][] = $lasting('s1-m95', 'floor-it', 1, 1, 'trash', ['s0-m90'], -20, 'effects.0', 'this_turn', null);

$fought = $base;
$fought['effects']['lasting'][] = $lasting('s0-m95', 'emergency-atlus', 0, 0, 'trash', ['s0-m90'], null, 'effects.0.effects.0', 'next_time_this_turn', null);
$fought['effects']['lasting'][] = $lasting('s0-m96', 'emergency-atlus', 0, 0, 'trash', ['s0-m90'], null, 'effects.0', 'next_time_this_turn', null);

$maelstrom = $base;
$maelstrom['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'maelstrom-zealots', 'spent')];

$defeatedTrigger = $base;
$defeatedTrigger['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'screw-lovelorn-fool', 'spent')];

$johnny = $base;
$johnny['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'johnny-silverhand-never-stop-fighting', 'spent')];
$johnny['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'rockn-rockerboy', 'spent')];

$meredithLegend = $base;
$meredithLegend['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'fight', 'chosen' => []];
$meredithLegend['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'v-streetkid', 'spent')];
$meredithLegend['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'meredith-stout-stone-cold-corpo', 'spent')];

$jackie = $base;
$jackie['seats'][1]['zones']['field'][] = $card(1, 's1-m91', 'jackie-welles-mama-s-favorite', 'spent');

$deadman = $base;
$deadman['seats'][1]['zones']['field'][] = $card(1, 's1-m93', 'deadman-transmitter', null, true, false, 's1-m90');

$marks = $base;
$marks['seats'][1]['zones']['legends'][0] = $card(1, 's1-l1', 'jackie-welles-mama-s-favorite', 'ready');
$marks['effects']['replaced'][] = [
    'card' => 's1-l1', 'line' => 1, 'verb' => 'defeat', 'cards' => ['s1-m90'], 'dice' => [], 'applied' => null,
];

// Review du rebase 3.26 × 3.25 : le croisement dans le pas de combat — `Fight::remainder()` puis `resumed()`
// (turn/fight.rs) avec un lecteur persistant en jeu, servi sans cas dédié jusqu'ici. L'attaque a fini (la
// cible est partie du terrain), la marque de jackie — refusée — retient le combat que screw-lovelorn-fool a
// perdu EN ATTAQUANT ; le perdant, qui imprime {Defeated}, est vaincu maintenant et la power lue par
// `defeated()` doit compter le +2 de saul (« Other friendly Units have +2 power while attacking », lu par la
// branche des marques d'`Attack::fought()`) : l'effet {Defeated} mis en attente porte `source.power` 9
// (7 imprimés + 2) dans les octets de l'état — la branche des marques ignorée par `persistent::power`, 7, et
// le cas rougit. Le harnais ne rencontre pas ce croisement (diagnostic jetable : aucune requête à marque
// retenue et attaque nulle n'a de lecteur persistant en jeu).
$remainderSaul = $base;
$remainderSaul['attack'] = null;
$remainderSaul['seats'][0]['zones']['field'] = [
    $card(0, 's0-f7', 'saul-bright-stormrider', 'ready'),
    $card(0, 's0-f6', 'screw-lovelorn-fool', 'spent'),
    $card(0, 's0-l9', 'jackie-welles-mama-s-favorite', 'ready'),
];
$remainderSaul['seats'][0]['zones']['legends'] = [];
$remainderSaul['seats'][1]['zones']['field'] = [];
$remainderSaul['seats'][1]['zones']['legends'] = [];
$remainderSaul['effects']['replaced'] = [[
    'card' => 's0-l9', 'line' => 1, 'verb' => 'defeat', 'cards' => ['s0-f6'], 'dice' => [], 'applied' => false,
    'fight' => ['attacker' => 's0-f6', 'target' => 's1-u1'],
]];

$yorinobu = $base;
$yorinobu['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'hanako-arasaka-daughter-of-the-emperor', 'spent')];
$yorinobu['seats'][1]['zones']['deck'][] = $card(1, 's1-m95', 'yorinobu-arasaka-steel-dragon', null, false);

// Review 3.14 : la marque de yorinobu DéJÀ connue du tour — `TurnMark::key()` « carte#ligne@siège:- », le siège lu
// comme `Hearing::listener()` (contrôleur, sinon siège de la zone — la deck n'est pas contrôlée, siège 1). La garde
// ne bloque plus : le pas est SERVU et comparé à l'octet.
$yorinobuKnown = $yorinobu;
$yorinobuKnown['effects']['oncePerTurn'][] = [
    'card' => 'yorinobu-arasaka-steel-dragon', 'line' => 1, 'seat' => 1, 'about' => null, 'turn' => 3,
];

$riverWard = $base;
$riverWard['seats'][1]['zones']['field'][] = $card(1, 's1-m91', 'river-ward-detective-on-the-hunt', 'spent');

$delayed = $base;
$delayed['effects']['delayed'][] = [
    'source' => ['id' => 's1-m95', 'card' => 'reboot-optics', 'owner' => 1, 'seat' => 1, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'timing' => 'next_time_this_turn', 'turn' => 3, 'bound' => [],
];

$muamar = $base;
$muamar['effects']['lasting'][] = $lasting('s1-l1', 'muamar-reyes-el-capita-n', 1, 1, 'legends', ['s1-m90'], null, 'effects.0.options.0.effects.0', 'this_turn', null);

// Depuis la fiche 3.27, l'interdiction de défaite d'un effet à durée est LUE : `muamar` ci-dessus couvre le
// perdant (passive, « can't be defeated in a fight ») — il reste au terrain ; `muamar-winner` nomme le GAGNANT,
// que la passive ne couvre pas — le perdant est vaincu ; `reboot` est la forme active (« it doesn't defeat the
// opposing friendly Unit », ADR 0702) qui nomme l'attaquant — le perdant n'est pas vaincu par lui.
$muamarWinner = $base;
$muamarWinner['effects']['lasting'][] = $lasting('s1-l1', 'muamar-reyes-el-capita-n', 1, 1, 'legends', ['s0-m90'], null, 'effects.0.options.0.effects.0', 'this_turn', null);

$reboot = $base;
$reboot['effects']['lasting'][] = $lasting('s0-m95', 'reboot-optics', 0, 0, 'trash', ['s0-m90'], null, 'effects.0.effects.0', 'next_time_this_turn', null);

// Review 3.27 (C2) : la classe lue SANS carte nommée — `muamar-class-friendly` : muamar controlled par le
// siège 1, le rôle `target` de sa passive (« A friendly Unit ») couvre le perdant du siège 1, ami de son
// contrôleur — il reste au terrain ; `muamar-class-rival` : controlled par le siège 0, la même classe ne
// couvre pas le perdant du siège 1 — il est vaincu. Review 3.27 (C3) : `reboot-loser` — powers égales
// (double défaite), reboot-optics nommant l'ATTAQUANT, un perdant : le filtre `passive` écarte le nœud non
// passif pour `Some(true)` (l'attaquant nommé est vaincu) et le retient pour `Some(false)` (le défenseur
// est épargné) — « le PHP vainc l'attaquant nommé et épargne le défenseur ».
$muamarClassFriendly = $base;
$muamarClassFriendly['effects']['lasting'][] = $lasting('s1-l1', 'muamar-reyes-el-capita-n', 1, 1, 'legends', [], null, 'effects.0.options.0.effects.0', 'this_turn', null);
$muamarClassRival = $base;
$muamarClassRival['effects']['lasting'][] = $lasting('s0-l1', 'muamar-reyes-el-capita-n', 0, 0, 'legends', [], null, 'effects.0.options.0.effects.0', 'this_turn', null);
$rebootLoser = $equal;
$rebootLoser['effects']['lasting'][] = $lasting('s0-m95', 'reboot-optics', 0, 0, 'trash', ['s0-m90'], null, 'effects.0.effects.0', 'next_time_this_turn', null);

// Croisement né du rebase (fiche 3.27, exigence C) : défaite INTERDITE (muamar-reyes, sa passive couvre le
// défenseur s1-m90) ET remplacement rencontré (deadman-transmitter équipé au défenseur, fiche 3.26) —
// l'interdiction est lue AVANT le remplacement (ordre du PHP, Fight.php) : le défenseur est épargné, aucun
// remplacement ne s'ouvre. Lu dans l'ordre inverse, le remplacement de `deadman` s'ouvrirait comme dans le
// cas `deadman` ; l'interdiction ignorée, le défenseur partirait au trash comme dans `main`.

$muamarDeadman = $deadman;
$muamarDeadman['effects']['lasting'][] = $lasting('s1-l1', 'muamar-reyes-el-capita-n', 1, 1, 'legends', ['s1-m90'], null, 'effects.0.options.0.effects.0', 'this_turn', null);

$satori = $base;
$satori['seats'][0]['zones']['field'][] = $card(0, 's0-m94', 'satori-sword-of-saburo', null, true, false, 's0-m90');

$saburo = $base;
// Review 3.14 : un attaquant ARASAKA (adam-smasher, classifications Arasaka/Merc) — la classe de saburo le couvre
// vraiment, contrairement à animals-wrecker (Animal/Ganger) qui ne recevrait pas le +1 dans tous les cas.
$saburo['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'adam-smasher-ender-of-legends', 'spent')];
$saburo['seats'][0]['zones']['legends'][] = $card(0, 's0-l4', 'saburo-arasaka-stubborn-patriarch', 'ready');

// Review 3.14 : saburo LUI-MÊME combattant au terrain, face visible — le trou de la garde `power_class` (le test de
// la classe précédait le filtre des combattants) : « Friendly ARASAKA Units » le couvre lui-même (une Legend du
// terrain est une Unit, 4.2.1).
$saburoFighter = $base;
$saburoFighter['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'saburo-arasaka-stubborn-patriarch', 'spent')];

// Review 3.14 : royce-psycho-on-the-edge combattant face visible pendant le tour de son contrôleur (siège 0, actif)
// — la garde `during_your_turn` sans cas jusqu'ici.
$royce = $base;
$royce['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'royce-psycho-on-the-edge', 'spent')];

// Review 3.25, lot 3 (B2.1) : saul-bright-stormrider LUI-MÊME attaquant — « Other friendly Units have +2 power
// while attacking » (`other: true` exclut la source, power.rs `covers()`). Saul imprime 14 (sa power, pas son coût),
// le défenseur adam-smasher-metal-over-meat 15 : SANS son +2 il perd (14 < 15) ; si le `other` était mal lu
// (appliqué à lui-même), il gagnerait 16 contre 15. Le rendu PHP doit montrer sa défaite.
$saulHimself = $base;
$saulHimself['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'saul-bright-stormrider', 'spent')];
$saulHimself['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'adam-smasher-metal-over-meat', 'spent')];

// Review 3.25, lot 3 (B2.1) : une AUTRE Unit amie attaquant le même défenseur de 15 sous la ligne de saul —
// Animals Wrecker 10 + Mantis Blades 2 + Guts 2 = 14, +2 de saul = 16 contre 15 : elle gagne ; sans la ligne,
// 14 < 15 elle perdrait. Les deux cas ensemble prouvent l'exclusion de la source.
$saulOther = $base;
$saulOther['seats'][0]['zones']['field'] = [
    $card(0, 's0-m90', 'animals-wrecker', 'spent'),
    $card(0, 's0-m91', 'mantis-blades', null, true, false, 's0-m90'),
    $card(0, 's0-m92', 'guts-rebecca-s-carnage', null, true, false, 's0-m90'),
    $card(0, 's0-m93', 'saul-bright-stormrider', 'ready'),
];
$saulOther['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'adam-smasher-metal-over-meat', 'spent')];

// Review 3.25, lot 3 (B2.2) : royce-psycho-on-the-edge avec 2 Gears équipés (Kiroshi Optics 1, Tetratronic
// Rippler 1) au tour de son contrôleur (siège actif 0 = siège de royce) — « During your turn, this Legend has +2
// power for each of its equipped Gear » : 6 + 1 + 1 (la power des Gears) + 2×2 = 12 contre un défenseur de 9
// (Minotaur) : il gagne. Si le `during_your_turn` était mal lu (jamais appliqué), il aurait 8 et perdrait.
$royceYourTurn = $base;
$royceYourTurn['seats'][0]['zones']['field'] = [
    $card(0, 's0-m90', 'royce-psycho-on-the-edge', 'spent'),
    $card(0, 's0-m91', 'kiroshi-optics', null, true, false, 's0-m90'),
    $card(0, 's0-m92', 'tetratronic-rippler', null, true, false, 's0-m90'),
];
$royceYourTurn['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'minotaur', 'spent')];

// Review 3.25, lot 3 (B2.2) : le même royce DÉFENDANT au tour du RIVAL (tour 4, siège actif 1 ; c'est un Minotaur
// de 9 du siège 1 qui attaque) — pas de +2 (`during_your_turn` faux, power.rs `applies()`) : 6 + 1 + 1 = 8 contre
// 9, royce perd (une Legend vaincue est retirée du jeu). Si la durée était mal lue (toujours appliquée), il aurait
// 12 et gagnerait.
$royceRivalTurn = $base;
$royceRivalTurn['turn'] = 4;
$royceRivalTurn['activeSeat'] = 1;
$royceRivalTurn['attack'] = ['attacker' => 's1-m90', 'target' => 's0-m90', 'step' => 'fight', 'chosen' => []];
$royceRivalTurn['seats'][0]['zones']['field'] = [
    $card(0, 's0-m90', 'royce-psycho-on-the-edge', 'spent'),
    $card(0, 's0-m91', 'kiroshi-optics', null, true, false, 's0-m90'),
    $card(0, 's0-m92', 'tetratronic-rippler', null, true, false, 's0-m90'),
];
$royceRivalTurn['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'minotaur', 'spent')];

// Review 3.25, lot 3 (B5) : nadia-fighting-through-grief en combat — sa ligne persistante `attack` porte une
// CONDITION (« If a Rival controls more Gigs than you ») évaluée à chaque lecture (`Persistents::active()` →
// `Standing::holds()`, port `reader.rs::applying`/`standing_holds`). La PERMISSION d'attaquer elle-même est le
// portfolio de la fiche 3.27 : ici est prouvée l'ÉVALUATION de la condition pendant une lecture servie (la power
// du combat). Condition TENUE : le rival (siège 1) contrôle 2 Gigs contre 0. La vérité de la condition ne change
// pas le rendu du combat (cette ligne ne modifie ni power ni mot-clef) : le cas prouve que la lecture est SERVIE
// et identique au PHP à l'octet — la casse temporaire de l'évaluation de la condition fait échouer le cas.
$nadiaHeld = $base;
$nadiaHeld['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'nadia-fighting-through-grief', 'spent')];
$nadiaHeld['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'minotaur', 'spent')];
$nadiaHeld['seats'][0]['zones']['gig'] = [];
$nadiaHeld['seats'][1]['zones']['gig'] = [
    ['owner' => 1, 'shape' => 'd6', 'value' => 4],
    ['owner' => 1, 'shape' => 'd4', 'value' => 2],
];

// Review 3.25, lot 3 (B5) : la même nadia, condition NON TENUE — le siège 0 contrôle 2 Gigs contre 0 au rival.
$nadiaNotHeld = $nadiaHeld;
$nadiaNotHeld['seats'][0]['zones']['gig'] = [
    ['owner' => 0, 'shape' => 'd6', 'value' => 4],
    ['owner' => 0, 'shape' => 'd4', 'value' => 2],
];
$nadiaNotHeld['seats'][1]['zones']['gig'] = [];

// Review 3.25, lot 3 (B5) : valentino-guerrera en combat — sa ligne persistante `attack` conditionnée (« If you
// have more ☆ (Street Cred) than a Rival »), évaluée à chaque lecture comme celle de nadia. Condition TENUE :
// 5 ☆ (un d6 de valeur 5) contre 2 ☆ (un d4 de valeur 2).
$valentinoHeld = $base;
$valentinoHeld['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'valentino-guerrera', 'spent')];
$valentinoHeld['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'minotaur', 'spent')];
$valentinoHeld['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 5]];
$valentinoHeld['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd4', 'value' => 2]];

// Review 3.25, lot 3 (B5) : le même valentino, condition NON TENUE — aucun Gig au siège 0 : « Null is no number »
// (11.2.3, 2.10.2), la comparaison est fausse.
$valentinoNotHeld = $valentinoHeld;
$valentinoNotHeld['seats'][0]['zones']['gig'] = [];
$valentinoNotHeld['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd6', 'value' => 5]];

// Review 3.14 : chaque cas `notPorted` épingle AUSSI un fragment du message de l'arbitre (le slug de la carte en
// cause), pas seulement le numéro de fiche — trois messages distincts nomment la 3.26.
$cases = [
    'main' => [$main, null],
    'equal' => [$equal, null],
    'zero' => [$zero, null],
    'legend' => [$legend, null],
    'while-fighting' => [$whileFighting, null],
    'while-attacking' => [$whileAttacking, null],
    'floor' => [$floor, null],
    'fought' => [$fought, null],
    'yorinobu-known' => [$yorinobuKnown, null],
    'maelstrom' => [$maelstrom, null],
    'defeated-trigger' => [$defeatedTrigger, null],
    'johnny' => [$johnny, null],
    'meredith-legend' => [$meredithLegend, null],
    'jackie' => [$jackie, null],
    'deadman' => [$deadman, null],
    'marks' => [$marks, null],
    'remainder-saul' => [$remainderSaul, null],
    'yorinobu' => [$yorinobu, null],
    'river-ward' => [$riverWard, null],
    'delayed' => [$delayed, null],
    'muamar' => [$muamar, null],
    'muamar-winner' => [$muamarWinner, null],
    'muamar-class-friendly' => [$muamarClassFriendly, null],
    'muamar-class-rival' => [$muamarClassRival, null],
    'reboot' => [$reboot, null],
    'reboot-loser' => [$rebootLoser, null],
    'muamar-deadman' => [$muamarDeadman, null],
    'satori' => [$satori, null],
    'saburo' => [$saburo, null],
    'saburo-fighter' => [$saburoFighter, null],
    'royce' => [$royce, null],
    'saul-himself' => [$saulHimself, null],
    'saul-other' => [$saulOther, null],
    'royce-your-turn' => [$royceYourTurn, null],
    'royce-rival-turn' => [$royceRivalTurn, null],
    'nadia-held' => [$nadiaHeld, null],
    'nadia-not-held' => [$nadiaNotHeld, null],
    'valentino-held' => [$valentinoHeld, null],
    'valentino-not-held' => [$valentinoNotHeld, null],
];

$out = [];
foreach ($cases as $name => $parts) {
    [$payload, $notPorted] = $parts;
    $fragment = $parts[2] ?? null;
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $case = [
        'state' => $json,
        'advance' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
    if (null !== $notPorted) {
        $case['notPorted'] = $notPorted;
        $case['fragment'] = $fragment;
    }
    $out[$name] = $case;
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

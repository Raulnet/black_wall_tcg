<?php

/*
 * Le vecteur PHP des politiques CPU `baseline` (cyberpunk E11/3.17) : `CpuBehaviour::Baseline->profile()->answer()`
 * rendu par le moteur PHP tel qu'il est sur des offres écrites à la main. Relu par
 * `native/cyberpunk/tests/policy_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/policy-vector.php \
 *       > native/cyberpunk/tests/policy-vector.json
 *
 * Chaque cas écrit une offre à la main (le siège, le genre de demande, les identifiants d'actions dans l'ordre où
 * l'offre les sert), puis la réponse du profil `baseline` : l'identifiant de l'action choisie et le nom de CE QUI a
 * répondu (`decided_by`), ou le message du refus. Les cas couvrent les douze genres de demande et les deux formes
 * d'aveu : ceux qui rendent toujours la même réponse (`GivesAnswer`) et ceux qui suivent un ordre écrit (`FirstServed`,
 * `FirstDie`, `HighestNumber`, `SellCallPlayActivateAttackPass`). Les cas « reversed » rejouent la même offre dans
 * l'ordre inverse de construction : le constructeur `Offer` TRIE par identifiant toute offre qui n'est pas une offre
 * d'effet, donc sur une demande triée les deux ordres arrivent identiques à la politique (c'est le tri qui est prouvé,
 * pas elle) ; seules les offres servies (d'effet, non triées) l'exercent dans deux ordres réellement différents. Ce
 * qui prouve l'ordre propre des politiques, ce sont les cas où il contredit l'ordre des octets (`d4` avant `d10`,
 * `l2` avant `l10`). La route `play` sert ce profil (fiche 4.2) ; ce vecteur-ci couvre les
 * demandes qu'une partie ne pose pas. Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/** Ajoute un cas : le siège, le genre de demande, les identifiants dans l'ordre servi, puis la réponse du PHP. */
$case = static function (array &$out, string $name, int $seat, RequestKind $kind, array $ids): void {
    $actions = array_map(
        static fn (string $id): LegalAction => LegalAction::parse($id) ?? throw new LogicException($id),
        $ids,
    );
    $offer = new Offer(new PendingRequest($seat, $kind), $actions);
    $entry = ['seat' => $seat, 'kind' => $kind->value, 'ids' => $ids];
    try {
        $answer = CpuBehaviour::Baseline->profile()->answer($offer);
        $entry['actionId'] = $answer->actionId;
        $entry['decidedBy'] = $answer->decidedBy;
    } catch (LogicException $refused) {
        $entry['error'] = $refused->getMessage();
    }
    $out[$name] = $entry;
};

$out = [];

// ─── Les aveux qui rendent toujours la même réponse (GivesAnswer) ──────────────────────────────────────────────────

// `go_first` (7.5.2) : choisit par le genre, jamais par la place — les deux ordres de construction.
$case($out, 'go-first', 1, RequestKind::FirstOrSecond, ['go_first', 'go_second']);
$case($out, 'go-first-reversed', 1, RequestKind::FirstOrSecond, ['go_second', 'go_first']);
// `keep_hand` (7.9.2) : idem, aux deux sièges.
$case($out, 'keep-hand', 0, RequestKind::Mulligan, ['keep_hand', 'use_mulligan']);
$case($out, 'keep-hand-rival', 1, RequestKind::Mulligan, ['use_mulligan', 'keep_hand']);
// `end_react_step` (9.12) : `baseline` ne réagit jamais.
$case($out, 'end-react-step', 0, RequestKind::React, ['end_react_step', 'block:s0-m1', 'react_call_legend:s0-l1']);
// `apply_effect` (2.1.1) : applique tout effet optionnel, dans les deux ordres.
$case($out, 'apply-effect', 0, RequestKind::OptionalEffect, ['apply_effect', 'decline_effect']);
$case($out, 'apply-effect-reversed', 0, RequestKind::OptionalEffect, ['decline_effect', 'apply_effect']);

// ─── Une offre d'une seule action n'est pas une décision (only_legal_action) ──────────────────────────────────────

$case($out, 'only-legal-action', 1, RequestKind::FirstOrSecond, ['go_second']);
$case($out, 'only-legal-action-steal', 0, RequestKind::Steal, ['steal_gig:s0-d6']);

// ─── FirstDie : le premier dé dans l'ordre des dés (moins de faces d'abord, puis le siège) ────────────────────────

// `roll_smallest_gig` (8.6.5.1) : le d4 avant le d10, quel que soit l'ordre de construction.
$case($out, 'roll-smallest-gig', 0, RequestKind::RollIn, ['roll_gig:s0-d10', 'roll_gig:s0-d4', 'roll_gig:s0-d12']);
$case($out, 'roll-smallest-gig-reversed', 0, RequestKind::RollIn, ['roll_gig:s0-d12', 'roll_gig:s0-d4', 'roll_gig:s0-d10']);
// `steal_first_gig` (11.5.1.4.2) : le d4 du siège 0 avant le d4 du siège 1, puis le d10.
$case($out, 'steal-first-gig', 0, RequestKind::Steal, ['steal_gig:s1-d10', 'steal_gig:s1-d4', 'steal_gig:s0-d4', 'steal_gig:s0-d20']);
$case($out, 'steal-first-gig-reversed', 0, RequestKind::Steal, ['steal_gig:s0-d20', 'steal_gig:s0-d4', 'steal_gig:s1-d4', 'steal_gig:s1-d10']);

// ─── SellCallPlayActivateAttackPass : l'ordre écrit de la Main Phase (8.10) ──────────────────────────────────────

// sell avant tout le reste.
$case($out, 'sell-before-play', 0, RequestKind::MainPhase, ['play_unit:s0-m1', 'sell_for_turn:s0-m9', 'sell_for_turn:s0-m4', 'pass_turn']);
$case($out, 'sell-before-play-reversed', 0, RequestKind::MainPhase, ['pass_turn', 'sell_for_turn:s0-m4', 'sell_for_turn:s0-m9', 'play_unit:s0-m1']);
// call avant play.
$case($out, 'call-before-play', 0, RequestKind::MainPhase, ['play_unit:s0-m1', 'call_legend:s0-l2', 'call_legend:s0-l1', 'pass_turn']);
// play : la première carte par identité, puis pour un Gear le premier porteur.
$case($out, 'play-first-card', 0, RequestKind::MainPhase, ['play_unit:s0-m2', 'play_gear:s0-m3,s0-m2', 'play_legend:s0-l3', 'attack:s0-m2,s1-gig', 'pass_turn']);
$case($out, 'gear-first-holder', 0, RequestKind::MainPhase, ['play_gear:s0-m3,s0-m5', 'play_gear:s0-m3,s0-l2', 'pass_turn']);
// activate après play, avant attack ; la première ligne par index (l2 avant l10).
$case($out, 'activate-after-play', 0, RequestKind::MainPhase, ['activate:s0-m2,l0', 'play_program:s0-m7', 'pass_turn']);
$case($out, 'activate-before-attack', 0, RequestKind::MainPhase, ['attack:s0-m2,s1-gig', 'activate:s0-m4,l1', 'pass_turn']);
$case($out, 'activate-first-line-by-index', 0, RequestKind::MainPhase, ['activate:s0-m4,l10', 'activate:s0-m4,l2', 'activate:s0-m5,l0', 'pass_turn']);
// attack : la zone de Gig d'abord (9.3.2.2), puis une Unit adverse dépensée (9.3.2.1).
$case($out, 'attack-gig-area-first', 0, RequestKind::MainPhase, ['attack:s0-m2,s1-m1', 'attack:s0-m5,s1-gig', 'attack:s0-m2,s1-gig', 'pass_turn']);
$case($out, 'attack-spent-unit-else', 0, RequestKind::MainPhase, ['attack:s0-m5,s1-m1', 'attack:s0-m2,s1-m4', 'pass_turn']);
// pass_turn toujours offert, en dernier.
$case($out, 'pass-turn-last', 0, RequestKind::MainPhase, ['go_solo:s0-l1', 'pass_turn']);

// ─── FirstServed : la première action dans l'ordre que le moteur sert (ADR 0698) ──────────────────────────────────

// `first_targets` (10.31.2) : la place dans l'offre EST l'ordre, pas l'identifiant.
$case($out, 'first-targets', 0, RequestKind::ChooseTargets, ['choose_targets:s1-m9', 'choose_targets:s1-m1', 'choose_no_target']);
// `first_option` (10.31) : l'option servie en premier.
$case($out, 'first-option', 0, RequestKind::ChooseOption, ['choose_option:o1', 'choose_option:o0']);
// `first_arrived_effect` (10.12) : l'effet arrivé en premier.
$case($out, 'first-arrived-effect', 0, RequestKind::OrderEffects, ['resolve_effect:e7', 'resolve_effect:e2']);
// `first_met_replacement` (10.28.1, E8/2.23.4) : le remplacement rencontré en premier.
$case($out, 'first-met-replacement', 0, RequestKind::OrderReplacements, ['apply_replacement:r1', 'apply_replacement:r0']);

// ─── HighestNumber : le plus grand nombre offert, lu de sa désignation (10.31.3) ─────────────────────────────────

// Le nombre est lu, jamais sa place : n3 gagne quel que soit l'ordre servi.
$case($out, 'highest-number', 0, RequestKind::ChooseNumber, ['choose_number:n0', 'choose_number:n-3', 'choose_number:n2', 'choose_number:n3', 'choose_number:n1']);
$case($out, 'highest-number-reversed', 0, RequestKind::ChooseNumber, ['choose_number:n1', 'choose_number:n3', 'choose_number:n2', 'choose_number:n-3', 'choose_number:n0']);
// Un ajustement signé : « by up to 1 » se choisit à +1 (n1), le plus grand.
$case($out, 'highest-number-signed', 0, RequestKind::ChooseNumber, ['choose_number:n-1', 'choose_number:n0', 'choose_number:n1']);

// ─── Les refus du profil, épinglés au message du PHP ─────────────────────────────────────────────────────────────

// `GivesAnswer` (end_react_step) ne trouve pas son action dans une offre `react` qui ne l'offre pas.
$case($out, 'refused-no-end-react-step', 0, RequestKind::React, ['block:s0-m1', 'react_call_legend:s0-l1']);
// `SellCallPlayActivateAttackPass` ne trouve aucune action de son ordre : `go_solo` n'a pas de rang.
$case($out, 'refused-no-ordered-action', 0, RequestKind::MainPhase, ['go_solo:s0-l1', 'go_solo:s0-l2']);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

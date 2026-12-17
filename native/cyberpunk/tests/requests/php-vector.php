<?php

/*
 * Le vecteur PHP de la forme des demandes (cyberpunk E11/2.3) : ce que `Game/Request/` lève et rend sur des cas
 * écrits à la main, relu par `native/cyberpunk/tests/request_contract.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/requests/php-vector.php \
 *       > native/cyberpunk/tests/requests/php-vector.json
 *
 * Aucun fichier de `Game/` n'est modifié : le script appelle les classes telles qu'elles sont.
 */

declare(strict_types=1);

require __DIR__ . '/../../../../vendor/autoload.php';
use App\Plugin\CyberpunkTCG\Game\Request\{ActionKind, LegalAction, Offer, PendingRequest, RequestKind, Designation};
use App\Plugin\CyberpunkTCG\Game\State\{DieIdentity, DieShape};
$out = [];
$try = function (callable $f) { try { $r = $f(); return ['ok' => $r]; } catch (\Throwable $e) { return ['raised' => get_class($e), 'message' => $e->getMessage()]; } };
$out['empty'] = $try(fn () => new Offer(new PendingRequest(0, RequestKind::Mulligan), []));
$out['twice'] = $try(fn () => new Offer(new PendingRequest(0, RequestKind::Mulligan), [new LegalAction(ActionKind::KeepHand), new LegalAction(ActionKind::KeepHand)]));
$out['other'] = $try(fn () => new Offer(new PendingRequest(0, RequestKind::Mulligan), [new LegalAction(ActionKind::GoFirst)]));
$out['identity'] = $try(fn () => new LegalAction(ActionKind::GoFirst, ['s0-m1,s0-m2']));
$out['identity_empty'] = $try(fn () => new LegalAction(ActionKind::Attack, ['s0-m1', '']));
$out['seat'] = $try(fn () => new PendingRequest(2, RequestKind::Mulligan));
$out['from_keys'] = $try(fn () => PendingRequest::fromArray(['seat' => 0]));
$out['from_kind'] = $try(fn () => PendingRequest::fromArray(['seat' => 0, 'kind' => 'pass']));
$out['from_seat'] = $try(fn () => PendingRequest::fromArray(['seat' => '0', 'kind' => 'react']));
$out['from_seat3'] = $try(fn () => PendingRequest::fromArray(['seat' => 3, 'kind' => 'react']));
$out['pending'] = json_encode((new PendingRequest(1, RequestKind::OrderEffects))->toArray());
$parse = [];
foreach (['go_first', 'attack:s0-m12,s1-gig', 'nope', 'attack:', 'attack:a b', 'attack:s0-m1:x', "pass_turn\n", 'keep_hand:s0-m1', 'activate:s0-m05,l2', ':x'] as $id) {
    $a = LegalAction::parse($id);
    $parse[$id] = null === $a ? null : $a->toArray();
}
$out['parse'] = $parse;
$d = [];
foreach (['s0-d6', 's1-d20', "s1-d4\n", 's0-d7', 's2-d6', 's0-d06', 's0-d', 'xs0-d6', "s0-d6\n\n"] as $x) { $r = Designation::dieOf($x); $d['die'][$x] = null === $r ? null : [$r->owner, $r->shape->value]; }
foreach (['s0-gig', 's1-gig', "s1-gig\n", 's2-gig', 's1-gigs'] as $x) { $d['gig'][$x] = Designation::gigAreaOf($x); }
foreach ([['n', 'n3'], ['n', 'n-1'], ['e', 'e-1'], ['e', 'e4'], ['o', 'o12'], ['l', "l2\n"], ['n', 'n99999999999999999999'], ['n', 'n-99999999999999999999'], ['r', 'r'], ['o', 'o1a']] as [$l, $x]) { $d['index'][$l . '|' . $x] = Designation::indexOf($l, $x); }
$d['write'] = [Designation::die(new DieIdentity(1, DieShape::D12)), Designation::gigArea(0), Designation::effect(4), Designation::option(1), Designation::number(-1), Designation::replacement(2), Designation::line(3)];
$out['designation'] = $d;
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

<?php

/*
 * Le vecteur PHP des formes de repos (cyberpunk E11/4.1, review P4) : ce que le moteur PHP rend sur des états
 * AU REPOS — `Referee::advance()` y rend `null`, `LegalActions::offer()` y rend `null` —, relu par
 * `native/cyberpunk/tests/rest_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/rest-vector.php \
 *       > native/cyberpunk/tests/turn/rest-vector.json
 *
 * Aucune encodeur PHP n'écrit la forme `{"step":null,"skipped":[],"state":…}` : le script épingle ce que le
 * PHP rend VRAIMENT (le `null` de `advance()`, les octets de l'état relu par `ParityBodies::json()`), et le
 * test Rust dérive la forme depuis `http.md` — la décision documentée de la fiche 4.1. Le contre-cas
 * `rest-active-seat-posed` épingle un pas SERVİ (`resume_main_phase`) comparé à l'octet. Aucun fichier de
 * `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Chance\DrawList;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(__DIR__ . '/../../../../src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$out = [];

/** Un état au repos : ce que `advance()` rend (null) et les octets de l'état relu. */
$rest = static function (string $name, array $payload) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    // ADR 0665 : une graine posée ne prend aucune déclaration, une graine nulle en exige une (vide ici,
    // l'offre et le repos ne tirent jamais).
    $referee = Referee::for($state, null === $state->seed ? new DrawList([]) : null, $cards, $cards->abilities());
    $step = $referee->advance($state);
    $out[$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'advance' => null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};

/** Un état sans demande : ce que `offer()` rend (null) et les octets de l'état relu. */
$noOffer = static function (string $name, array $payload) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $referee = Referee::for($state, null === $state->seed ? new DrawList([]) : null, $cards, $cards->abilities());
    $offer = $referee->offer($state);
    $out[$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'offer' => null === $offer ? null : ParityBodies::offer($offer),
    ];
};

$file = static fn (string $name): array => json_decode(
    (string) file_get_contents(__DIR__ . '/../states/' . $name . '.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

// Une demande ouverte : `advance()` rend null (le repos), l'état reçu réécrit. Graine posée (7), comme
// tout vecteur — l'état suivi l'a nulle, le hasard ne tire jamais ici.
$open = $file('setup-first-or-second');
$open['seed'] = 7;
$rest('rest-request-open', $open);

// Une partie FINIE (result non nul) est au repos aussi — graine posée pour que le hasard se compose sans
// déclaration (une partie finie ne tire jamais, la graine est inerte).
$finished = $file('overtime-won');
$finished['seed'] = 15;
$rest('rest-finished', $finished);

// `activeSeat` NUL : Main Phase sans attaque ni remplacement ni demande, rien en attente — le repos
// (`TurnSteps.php:65`). L'état part de `delayed-trigger`, dont la résolution est retirée.
$noSeat = $file('delayed-trigger');
$noSeat['effects']['resolving'] = null;
$noSeat['effects']['resolver'] = null;
$noSeat['effects']['pending'] = [];
$noSeat['effects']['delayed'] = [];
$noSeat['activeSeat'] = null;
$rest('rest-active-seat-null', $noSeat);

// Contre-cas : le MÊME état avec `activeSeat` posé — `EffectEngine::next()` sert `resume_main_phase` AVANT
// les pas de la phase, le pas comparé à l'octet.
$withSeat = $noSeat;
$withSeat['activeSeat'] = 1;
$rest('rest-active-seat-posed', $withSeat);

// Sans demande ouverte : `offer()` rend null — la route rend `{"offer":null}`.
$noOffer('offer-null', $file('steal-chosen'));

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

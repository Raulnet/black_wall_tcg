<?php

/*
 * Le vecteur PHP de la concession (cyberpunk E11/3.16) : `Engine\Concession::of()` rendu par le moteur PHP tel qu'il
 * est sur des états écrits à la main. Relu par `native/cyberpunk/tests/concession.rs`. Il se rejoue dans le conteneur
 * php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/concession-vector.php \
 *       > native/cyberpunk/tests/concession-vector.json
 *
 * Les cas servis comparent les octets : la Main Phase (chaque siège peut concéder, qui que soit le siège demandé), la
 * React Step d'une attaque en cours, la mise en place (le mulligan) et l'overtime — l'état gelé où il en est, `result`
 * écrit (le Rival gagnant, cause `concession`) et la demande fermée. Les cas refus épinglent le message du PHP : un
 * siège qui n'est pas 0 ou 1, une partie déjà finie (sept Gigs, concession). Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

/** Ajoute un cas : l'état canonique, le siège qui concède, puis l'état rendu ou le message du refus PHP. */
$case = static function (array &$out, string $name, array $payload, int $seat): void {
    $state = GameState::fromArray($payload);
    $entry = ['state' => ParityBodies::json($state->toArray()), 'seat' => $seat];
    try {
        $entry['result'] = ParityBodies::json(Concession::of($state, $seat)->toArray());
    } catch (InvalidArgumentException|LogicException $refused) {
        $entry['error'] = $refused->getMessage();
    }
    $out[$name] = $entry;
};

$base = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);

// Une Main Phase au tour 3, la demande `main_phase` ouverte au joueur actif.
$main = $base;
$main['turn'] = 3;
$main['phase'] = 'main';
$main['phaseStep'] = null;
$main['request'] = ['seat' => 0, 'kind' => 'main_phase'];

// Une attaque en cours, au pas `react`, le siège qui défend demandé.
$react = $main;
$react['seats'][0]['zones']['field'] = [[
    'id' => 's0-m90', 'card' => 'psycho-squad', 'owner' => 0, 'faceUp' => true,
    'state' => 'spent', 'lag' => false, 'equippedTo' => null,
]];
$react['attack'] = ['attacker' => 's0-m90', 'target' => null, 'step' => 'react', 'chosen' => []];
$react['request'] = ['seat' => 1, 'kind' => 'react'];

// L'overtime, après deux tours commencés les deux Fixer areas vides.
$overtime = $main;
$overtime['overtime'] = true;
$overtime['emptyFixerTurns'] = 2;

// Une partie déjà finie, par sept Gigs puis par concession.
$ended = $main;
$ended['request'] = null;
$ended['result'] = ['winner' => 0, 'cause' => 'seven_gigs'];
$endedByConcession = $main;
$endedByConcession['request'] = null;
$endedByConcession['result'] = ['winner' => 1, 'cause' => 'concession'];

// La mise en place, le mulligan ouvert au siège 0.
$mulligan = json_decode((string) file_get_contents(__DIR__ . '/states/setup-mulligan.json'), true, 512, JSON_THROW_ON_ERROR);

$out = [];
$case($out, 'main-phase', $main, 0);
$case($out, 'main-phase-rival', $main, 1);
$case($out, 'react-step', $react, 1);
$case($out, 'mulligan', $mulligan, 1);
$case($out, 'overtime', $overtime, 0);
$case($out, 'already-ended-seven-gigs', $ended, 1);
$case($out, 'already-ended-concession', $endedByConcession, 0);
$case($out, 'bad-seat', $main, 2);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

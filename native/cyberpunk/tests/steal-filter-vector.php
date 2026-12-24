<?php

/*
 * Le vecteur PHP des filtres de vol (cyberpunk E12/3.3) : `StealFilter::matches()` du moteur PHP tel qu'il est, pour
 * chaque comparaison qu'un « can't steal » peut porter, l'absence de comparaison, deux filtres ensemble et aucun. Le
 * corpus n'imprime que `gt` et `lt`. Relu par le test du module `native/cyberpunk/src/turn/restrictions.rs` ; il se
 * rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/steal-filter-vector.php \
 *       > native/cyberpunk/tests/steal-filter-vector.json
 *
 * Un cas : la cible du nœud, puis ses verdicts `[valeur du dé, power de l'acteur, interdit]`.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\StealFilter;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;

$filter = static fn (?string $comparison): array => [
    'text' => 'with value',
    'property' => 'value',
    ...(null === $comparison ? [] : ['comparison' => $comparison]),
    'reference' => ['property' => 'power', 'of' => ['ref' => 'their', 'text' => 'their'], 'text' => 'their power'],
];
$forms = [
    [$filter('gt')],
    [$filter('ge')],
    [$filter('lt')],
    [$filter('le')],
    [$filter('eq')],
    [$filter(null)],
    [$filter('ge'), $filter('le')],
    null,
];

$lines = [];
foreach ($forms as $filters) {
    $target = ['text' => 'friendly Gigs', 'allegiance' => 'friendly', 'types' => ['gig']];
    $target += null === $filters ? [] : ['filters' => $filters];
    $node = new Effect(EffectKind::Instruction, 'can\'t steal', 'steal', 'cannot', fields: ['target' => $target]);
    $verdicts = [];
    foreach ([1, 6, 7, 8, 20] as $value) {
        foreach ([0, 6, 7, 8, 25] as $power) {
            $verdicts[] = [$value, $power, StealFilter::matches($node, new GigDie(0, DieShape::D20, $value), $power)];
        }
    }
    $lines[] = '  ' . json_encode(['target' => $target, 'verdicts' => $verdicts], JSON_THROW_ON_ERROR);
}

echo "[\n", implode(",\n", $lines), "\n]\n";

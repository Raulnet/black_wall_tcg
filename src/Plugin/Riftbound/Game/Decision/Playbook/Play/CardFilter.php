<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Exception\InvalidPlay;

/**
 * **Les cartes qui servent une étape** — `$defs.CardFilter` de `Play.schema.json` (task 1.8), ses neuf champs et
 * rien d'autre, chacun typé par l'enum de classification qu'il nomme (task 1.1) ou par le champ de
 * `CardClassification` qu'il compare (task 1.3). Il NOMME un filtre ; le résoudre en usages est la task 2.8.
 *
 * `null` dit qu'un champ est absent du fichier. **Un champ au moins est présent** (`minProperties: 1`,
 * {@see InvalidPlay::EMPTY_CARD_FILTER}) : un filtre vide admettrait toute carte, ce qu'une étape ne veut jamais
 * dire. Une liste présente n'est jamais vide et ne répète rien (`minItems: 1`, `uniqueItems`) ; les bornes de coût
 * sont ≥ 0 ; le tag de champion est un texte non vide.
 */
final readonly class CardFilter
{
    /**
     * @param ?list<EffectFamily>     $families
     * @param ?list<Cadence>          $cadence
     * @param ?list<Side>             $side
     * @param ?list<Speed>            $speed
     * @param ?list<ReplaceablePower> $replaceablePower
     */
    public function __construct(
        public ?array $families = null,
        public ?array $cadence = null,
        public ?array $side = null,
        public ?array $speed = null,
        public ?int $maxEnergy = null,
        public ?int $maxPower = null,
        public ?bool $hasResourceSource = null,
        public ?array $replaceablePower = null,
        public ?string $championTag = null,
        string $path = 'steps[*].cards',
    ) {
        $lists = [
            'families' => $families,
            'cadence' => $cadence,
            'side' => $side,
            'speed' => $speed,
            'replaceablePower' => $replaceablePower,
        ];
        foreach ($lists as $field => $values) {
            self::checkList($values, $path . '.' . $field);
        }
        if ($maxEnergy !== null) {
            PlayGuard::atLeast($maxEnergy, 0, $path . '.maxEnergy');
        }
        if ($maxPower !== null) {
            PlayGuard::atLeast($maxPower, 0, $path . '.maxPower');
        }
        if ($championTag !== null) {
            PlayGuard::text($championTag, $path . '.championTag');
        }
        $fields = [...array_values($lists), $maxEnergy, $maxPower, $hasResourceSource, $championTag];
        if (array_filter($fields, static fn (mixed $field): bool => $field !== null) === []) {
            throw InvalidPlay::emptyCardFilter($path);
        }
    }

    /**
     * @param ?array<mixed> $values
     */
    private static function checkList(?array $values, string $path): void
    {
        if ($values === null) {
            return;
        }
        if ($values === []) {
            throw InvalidPlay::empty($path);
        }
        PlayGuard::list($values, $path, true);
    }
}

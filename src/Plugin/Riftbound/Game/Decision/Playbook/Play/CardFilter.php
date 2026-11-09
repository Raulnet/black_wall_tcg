<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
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
 *
 * <a id="semantique"></a>
 * ## Ce qu'une carte doit satisfaire — {@see self::matches()} (task E2/2.8)
 *
 * La description de `$defs.CardFilter` (task 1.8, objet 1.9) : « *plusieurs clefs se conjuguent, et les valeurs
 * d'une même liste s'alternent* ». Chaque champ présent est une condition sur la carte, et toutes doivent tenir :
 *
 * - `families` — au moins un effet de la carte (`ClassifiedEffect::$family`) a une famille de la liste ; le cas
 *   `unclassified` désigne une carte non classée (`CardClassification::isUnclassified()`), qui n'a aucun effet ;
 * - `cadence`, `side`, `speed` — au moins un effet a une valeur de la liste, **chaque champ lu sur tous les effets
 *   indépendamment** : la conjonction est sur la carte, pas sur un même effet (le schéma lit chaque champ sur
 *   `ClassifiedEffect` sans les lier) ;
 * - `maxEnergy` — `energy` ≤ la borne ; une carte sans coût imprimé (`null`) ne le passe pas ;
 * - `maxPower` — `power` ≤ la borne ; `null` (aucune puissance demandée) le passe ;
 * - `hasResourceSource` — vrai : `resources` non vide ; faux : vide ;
 * - `replaceablePower` — la puissance remplaçable de la carte est dans la liste ;
 * - `championTag` — égal au tag de la carte, texte exact (une légende se cherche par son tag, guideline §4).
 *
 * Le filtre ne sait pas qu'une carte non classée ne sert rien : il répond sur ses champs, et c'est le compilateur
 * qui l'écarte (`UsageCompiler#non-classee`).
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

    /** Vrai ssi la carte satisfait chaque champ présent (`#semantique`). */
    public function matches(CardClassification $card): bool
    {
        return $this->matchesEffects($card)
            && ($this->maxEnergy === null || ($card->energy !== null && $card->energy <= $this->maxEnergy))
            && ($this->maxPower === null || $card->power === null || $card->power <= $this->maxPower)
            && ($this->hasResourceSource === null || $this->hasResourceSource === ($card->resources !== []))
            && ($this->replaceablePower === null || \in_array($card->replaceablePower, $this->replaceablePower, true))
            && ($this->championTag === null || $this->championTag === $card->championTag);
    }

    private function matchesEffects(CardClassification $card): bool
    {
        if ($this->families !== null && !$this->familiesMatch($card)) {
            return false;
        }
        $read = [
            [$this->cadence, static fn (ClassifiedEffect $effect): Cadence => $effect->cadence],
            [$this->side, static fn (ClassifiedEffect $effect): Side => $effect->side],
            [$this->speed, static fn (ClassifiedEffect $effect): Speed => $effect->speed],
        ];
        foreach ($read as [$admitted, $value]) {
            if ($admitted !== null && !self::anyEffect($card, $admitted, $value)) {
                return false;
            }
        }

        return true;
    }

    private function familiesMatch(CardClassification $card): bool
    {
        if ($card->isUnclassified() && \in_array(EffectFamily::Unclassified, (array) $this->families, true)) {
            return true;
        }

        return self::anyEffect(
            $card,
            (array) $this->families,
            static fn (ClassifiedEffect $effect): EffectFamily => $effect->family,
        );
    }

    /**
     * @param array<\UnitEnum>                    $admitted
     * @param callable(ClassifiedEffect): \UnitEnum $value
     */
    private static function anyEffect(CardClassification $card, array $admitted, callable $value): bool
    {
        foreach ($card->effects as $effect) {
            if (\in_array($value($effect), $admitted, true)) {
                return true;
            }
        }

        return false;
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

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If you control fewer runes than an opponent* »** — DEUX populations confrontées l'une à
 * l'autre, et non un compte confronté à un nombre (355.9, 740.1.a).
 *
 * <a id="deux-populations"></a>
 * ## Ce qui la sépare de {@see CountMatches}, et c'est le côté DROIT
 *
 * `CountMatches` compare un compte à une **constante** que la carte imprime (« *two or more
 * gear* ») ; celle-ci compare deux **descriptions de plateau** (« *fewer runes than an
 * opponent* »). Rien d'autre ne change : les deux décrivent leur population par un
 * {@see TargetRequirement} et la balaient par le **même** {@see BoardPopulation}, donc un champ
 * ajouté à la contrainte profite aux deux — c'est `#jamais-deux-listes` posé sur un balayage.
 *
 * <a id="un-seul-siege"></a>
 * ## Les DEUX côtés sont lus relativement au MÊME siège, et c'est la 740.1.a
 *
 * « *you* » et « *an opponent* » ne sont pas deux sujets mais un camp et son contraire, lus
 * relativement au contrôleur de la source : `TargetController::Friendly` d'un côté, `Enemy` de
 * l'autre, le même `$seatIndex` pour les deux. Passer deux sièges aurait demandé de dire LEQUEL
 * des adversaires en Team mode, ce qu'aucune carte du corpus n'écrit et que la 487 ne pose pas en
 * Duel.
 *
 * <a id="les-runes"></a>
 * ## Les RUNES se comptent par ce balayage-là
 *
 * Une rune channelée vit **à la Base** (431.1), donc `cardTypeIds: ['rune']` la trouve comme le
 * balayage trouve une unité — la mesure d'{@see ExistenceConditionShape} `#les-runes-passent-par-le-board`
 * vaut ici mot pour mot, et aucun `RuneCount` n'est écrit à côté.
 *
 * <a id="sans-sujet"></a>
 * ## Un « *here* » sans référent rend `false`, jamais un compte à zéro
 *
 * `BoardPopulation::matching()` rend `null` quand la source n'est à aucune Location (359.3.f.2.a),
 * et un `null` d'un seul côté suffit : comparer un compte à une absence de réponse fabriquerait un
 * verdict. Aucune des deux porteuses du corpus ne dit « *here* », et la branche est écrite parce
 * que la contrainte le permet.
 */
final readonly class CountsCompare implements BoardPredicate
{
    public function __construct(
        private TargetRequirement $left,
        private TargetRequirement $right,
        private StatComparison $comparison,
        private BoardPopulation $population,
    ) {
    }

    public function rule(): string
    {
        return '355.9';
    }

    public function label(): string
    {
        return 'counts:'.$this->comparison->value;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $left = $this->population->matching($game, $seatIndex, $subject, $this->left);
        $right = $this->population->matching($game, $seatIndex, $subject, $this->right);

        if ($left === null || $right === null) {
            // 359.3.f.2.a — voir `#sans-sujet`.
            return false;
        }

        return $this->comparison->satisfiedBy(count($left), count($right));
    }
}

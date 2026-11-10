<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;

/**
 * **La qualité de main et l'état de chaque carte en main** (task E3/2.8) — guideline §6.2 : « *Qualité de main : part
 * des cartes en main qui servent une étape d'un Play viable dans l'horizon, en classes (`04-2-1`)* » ; « *Carte active
 * / latente / morte : selon les Plays viables (`05-3-1`)* ». Le Play viable est celui de {@see PlanState} (⚖️ E3-5) ;
 * l'usage d'une carte est celui de l'index du deck du siège ({@see DeckIndex::usagesOf()}).
 *
 * Pur et sans dépendance : il reçoit la main (des identifiants de cartes), l'état des plans, l'index, et si la case
 * `own_hand` est cochée. Il ne lit ni le plateau, ni le Playbook, ni l'AST.
 *
 * <a id="etat-d-une-carte"></a>
 * ## L'état d'une carte : `card_status:{cardId}`, échelle `card_status_class`
 *
 * - `active` : un de ses usages sert une étape d'un Play **viable** ({@see PlanState::servedPlays()}) ;
 * - `latent` : elle a des usages, mais aucun vers un Play viable — l'index ne compile d'usages que vers des Plays
 *   référencés et servis, donc ce Play est référencé et non viable maintenant ;
 * - `dead` : aucun usage.
 *
 * <a id="les-tiers"></a>
 * ## La qualité de main : `hand_quality`, échelle `hand_quality_class`, par tiers exacts
 *
 * La part `p = actives / cartes` (chaque exemplaire en main compte) se classe dans **le tiers** où elle tombe :
 * `low` sur `[0, 1/3[`, `medium` sur `[1/3, 2/3[`, `high` sur `[2/3, 1]`. Sans division ni flottant : `low` si
 * `3 × actives < cartes`, `medium` si `3 × actives < 2 × cartes`, `high` sinon. **Le `3` et le `2` ne sont pas des
 * seuils** : ce sont la définition d'un tiers ({@see self::THIRDS}) et de deux tiers ({@see self::TWO_THIRDS}), les
 * deux seuls littéraux du lecteur, admis nommément par son test. Aucune borne n'est choisie.
 *
 * <a id="aveux"></a>
 * ## Trois aveux, dans cet ordre
 *
 * 1. **`hand_not_visible`** — la case `own_hand` n'est pas cochée : `hand_quality` et chaque `card_status:*` donné ;
 * 2. **`no_play_served`** — {@see PlanState} est vide : `hand_quality` et chaque `card_status:*`, **y compris** ceux
 *    qu'on aurait pu dire `dead` ou `latent` sur l'index seul. La fiche le tranche : sans Play viable, une main n'a
 *    pas de qualité au sens de §6.2, et sur les 34 decks réels l'index n'a aucun usage, donc rien ne serait lu de
 *    toute façon. E4 (le portefeuille) dira si une carte latente se lit sans Play viable ;
 * 3. **`empty_hand`** — une main vide : `hand_quality` seul (aucune carte n'a d'état).
 */
final class HandQualityReader
{
    public const LOW = 'low';
    public const MEDIUM = 'medium';
    public const HIGH = 'high';

    public const ACTIVE = 'active';
    public const LATENT = 'latent';
    public const DEAD = 'dead';

    public const HAND_NOT_VISIBLE = 'hand_not_visible';
    public const EMPTY_HAND = 'empty_hand';

    /** La définition d'un tiers (`#les-tiers`) : un des deux littéraux, pas un seuil. */
    public const THIRDS = 3;

    /** La définition de deux tiers (`#les-tiers`) : l'autre littéral, pas un seuil. */
    public const TWO_THIRDS = 2;

    /**
     * `hand_quality` et un `card_status:{cardId}` par carte distincte de la main (`#aveux` pour les absences).
     *
     * @param list<string> $handCardIds la main du siège, un identifiant par carte (les exemplaires se répètent)
     *
     * @return array<string, Term>
     */
    public function read(array $handCardIds, PlanState $plans, DeckIndex $index, bool $handVisible): array
    {
        $quality = EvaluationTerm::HandQuality->value;
        $reason = match (true) {
            !$handVisible => self::HAND_NOT_VISIBLE,
            $plans->isEmpty() => $plans->reason() ?? PlanState::NO_PLAY_SERVED,
            default => null,
        };
        if (null !== $reason) {
            $out = [$quality => Term::unavailable($quality, $reason)];
            foreach (array_unique($handCardIds) as $cardId) {
                $out[self::statusName($cardId)] = Term::unavailable(self::statusName($cardId), $reason);
            }

            return $out;
        }
        if ([] === $handCardIds) {
            return [$quality => Term::unavailable($quality, self::EMPTY_HAND)];
        }

        $served = $plans->servedPlays();
        $statuses = [];
        foreach ($handCardIds as $cardId) {
            $statuses[$cardId] ??= self::status($cardId, $index, $served);
        }
        $active = \count(array_filter(
            $handCardIds,
            static fn (string $cardId): bool => self::ACTIVE === $statuses[$cardId],
        ));

        $out = [$quality => Term::measured(
            $quality,
            self::third($active, \count($handCardIds)),
            EvaluationTerm::HandQuality->scale(),
        )];
        foreach ($statuses as $cardId => $status) {
            $name = self::statusName((string) $cardId);
            $out[$name] = Term::measured($name, $status, EvaluationTerm::CardStatus->scale());
        }

        return $out;
    }

    /** @param list<string> $served */
    private static function status(string $cardId, DeckIndex $index, array $served): string
    {
        $usages = $index->usagesOf($cardId);
        foreach ($usages as $usage) {
            if (\in_array($usage->play->id, $served, true)) {
                return self::ACTIVE;
            }
        }

        return [] === $usages ? self::DEAD : self::LATENT;
    }

    /** Le tiers où tombe `active / cards` (`#les-tiers`). */
    private static function third(int $active, int $cards): string
    {
        return match (true) {
            self::THIRDS * $active < $cards => self::LOW,
            self::THIRDS * $active < self::TWO_THIRDS * $cards => self::MEDIUM,
            default => self::HIGH,
        };
    }

    private static function statusName(string $cardId): string
    {
        return EvaluationTerm::CardStatus->value . EvaluationTerm::SUFFIX_SEPARATOR . $cardId;
    }
}

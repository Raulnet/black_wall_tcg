<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Les réponses SANS OBJET qu'une attente peut entendre** — le vocabulaire fermé du champ
 * `awaiting.detail.answers` (task-172,
 * [ADR 0101](../../../../../docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md)).
 *
 * <a id="le-contrat"></a>
 * ## Un verbe offert, jamais un identifiant
 *
 * Plusieurs réponses ne désignent aucun objet — garder, s'arrêter, payer, accepter, décliner, un
 * montant — et plusieurs ne sont offertes que **parfois** : `predict:{rang}:keep` sur un « *You may
 * play one* » et pas sur un « *Put 1 into your hand* », `replace:accept:` seulement si le pool
 * couvre. L'écran ne peut ni les dessiner en dur ni les deviner, donc l'attente les **nomme** :
 *
 * - **l'ADR 0003 tient** — aucun identifiant n'est servi, le navigateur compose toujours
 *   (`replace:accept:{instance}`) depuis le verbe et ce que le `detail` porte déjà ;
 * - **une offre doit être vraie** — {@see self::project()} lit la liste que `POST /action` valide
 *   (`RiftboundApplySessionAction::answers()`), jamais une seconde énumération ;
 * - **un verbe absent n'est pas dessiné**, et une clef `answers` ABSENTE dit « cette attente n'a
 *   aucune réponse sans objet » — jamais `[]` ;
 * - **un montant n'est pas une liste** — `rescost:amount:{X}:{source}` (204.3.a) donne UN verbe
 *   `amount` et une borne `amount: {min, max}`, pas N verbes.
 *
 * | Verbe | Identifiant composé | Règle |
 * |---|---|---|
 * | `keep` | `predict:{rang}:keep` | 437.1.a (prédiction, lot regardé), 412.1 (« *each player may* »), 355.13 (« *kill any number* » d'un coût) |
 * | `keep` | `target:{rang}:keep` | 753 (les nouveaux choix) |
 * | `done` | `target:{rang}:done` | 355.13 (« *up to N* », « *any number* ») |
 * | `pay` / `decline` | `basecost:pay:` / `basecost:decline:` | 383.3.a, 383.3.a.2 |
 * | `accept` / `decline` | `rescost:accept:` / `rescost:decline:` | 383.3.a.3, 359.3.e.6, 702.2.b |
 * | `amount` / `decline` | `rescost:amount:{X}:` / `rescost:decline:` | 204.3.a, 445.2 |
 * | `accept` / `decline` | `replace:accept:` / `replace:decline:` | 371.2.a |
 *
 * **Les modes (355.3), les cases (451.1), les joueurs (355.9.a) et la répartition (355.14.e) n'y
 * sont pas** : leur `detail` les énumère déjà (`modes`, `locations`, `players`, `candidates[].min`
 * / `max`), et un verbe de plus les dirait deux fois.
 */
enum AnswerVerb: string
{
    case Keep = 'keep';
    case Done = 'done';
    case Pay = 'pay';
    case Accept = 'accept';
    case Decline = 'decline';
    case Amount = 'amount';

    /** 204.3.a — `rescost:amount:{X}:{source}` : le montant est le troisième segment. */
    private const AMOUNT_PATTERN = '/^' . RiftboundResolutionCost::RESOLUTION_COST . ':amount:(\d+):./';

    /**
     * Le verbe que cet identifiant d'offre porte, ou `null` quand il désigne un objet (ou n'est pas
     * une réponse de cette famille — un `add:`, un `choice:`, un `mode:`).
     */
    public static function of(string $actionId): ?self
    {
        return self::keepOrDone($actionId)
            ?? self::baseCost($actionId)
            ?? self::yesOrNo($actionId, RiftboundResolutionCost::RESOLUTION_COST)
            ?? self::yesOrNo($actionId, RiftboundReplacementChoice::PREFIX)
            ?? (preg_match(self::AMOUNT_PATTERN, $actionId) === 1 ? self::Amount : null);
    }

    /**
     * **Ce que l'attente sert** : `answers` dans l'ordre de l'offre, sans doublon, plus `amount`
     * quand un montant est offert — ou `[]` quand l'offre ne porte aucune réponse sans objet, ce
     * que l'appelant traduit par une clef ABSENTE.
     *
     * @param list<array<string, mixed>> $actions l'offre que `POST /action` valide
     *
     * @return array{}|array{answers: non-empty-list<string>, amount?: array{min: int, max: int}}
     */
    public static function project(array $actions): array
    {
        $answers = [];
        $amounts = [];

        foreach ($actions as $action) {
            $id = (string) ($action['id'] ?? '');
            $verb = self::of($id);

            if ($verb === null) {
                continue;
            }

            if (!in_array($verb->value, $answers, true)) {
                $answers[] = $verb->value;
            }

            if ($verb === self::Amount && preg_match(self::AMOUNT_PATTERN, $id, $match) === 1) {
                $amounts[] = (int) $match[1];
            }
        }

        if ($answers === []) {
            return [];
        }

        return ['answers' => $answers]
            + ($amounts === [] ? [] : ['amount' => ['min' => min($amounts), 'max' => max($amounts)]]);
    }

    private static function keepOrDone(string $actionId): ?self
    {
        $keep = ':' . RiftboundChoiceActions::KEEP_SUFFIX;
        $target = '/^' . RiftboundTargetActions::TARGET . ':\d+';

        return match (true) {
            preg_match('/^' . RiftboundChoiceActions::KEEP . ':\d+' . $keep . '$/', $actionId) === 1,
            preg_match($target . $keep . '$/', $actionId) === 1 => self::Keep,
            preg_match($target . ':' . RiftboundTargetActions::DONE . '$/', $actionId) === 1 => self::Done,
            default => null,
        };
    }

    private static function baseCost(string $actionId): ?self
    {
        $parsed = RiftboundTurnActions::parseBaseCost($actionId);

        return match ($parsed['verb'] ?? null) {
            'pay' => self::Pay,
            'decline' => self::Decline,
            default => null,
        };
    }

    /** `{préfixe}:accept:{instance}` / `{préfixe}:decline:{instance}` — `rescost:` et `replace:`. */
    private static function yesOrNo(string $actionId, string $prefix): ?self
    {
        foreach ([self::Accept, self::Decline] as $verb) {
            $head = $prefix . ':' . $verb->value . ':';

            if (str_starts_with($actionId, $head) && $actionId !== $head) {
                return $verb;
            }
        }

        return null;
    }
}

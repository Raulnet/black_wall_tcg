<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * Les façons de payer un coût, offertes au siège qui doit le payer — le pendant de
 * `RiftboundMulliganActions` pour la seule autre attente qui pose une vraie question aujourd'hui,
 * la 444.
 *
 * ```
 * 357.1.   In total, pay the combined Energy cost (if any) and Power cost (if any).
 * 444.1.   Paying a resource is the act of removing that resource from your Rune Pool.
 * ```
 *
 * <a id="rang"></a>
 * **Une option se rejoue par son RANG et non par son contenu**, `pay:0`, `pay:1` — même forme que
 * les onze décisions de 117.1, et pour la même raison : le serveur a énuméré, le front rejoue.
 * Encoder les cartes dans l'identifiant obligerait le navigateur à composer un paiement, donc à
 * savoir ce qu'une rune produit — la seconde définition de la carte que `docs/getdesign.md` §12.12
 * interdit. Le rang est stable parce que `PaymentSolver` est une fonction pure du plateau et du
 * coût : le même état rend la même liste dans le même ordre, et un état périmé est déjà refusé en
 * amont par le `seq` (`.agent/routing.md`).
 *
 * **Chaque entrée porte ce qu'elle consomme**, parce qu'un rang seul serait illisible : l'écran
 * doit pouvoir écrire « épuiser deux runes Fury » sans reconstituer le paiement lui-même.
 */
final readonly class RiftboundPaymentActions
{
    public const TYPE = AwaitingKind::Pay->value;

    /**
     * @param list<PaymentOption> $options telles que `PaymentSolver` les a énumérées
     *
     * @return list<array{id: string, type: string, rule: string, index: int, spends: list<array{instanceId: string, cardId: string, mode: string}>}>
     */
    public function forOptions(array $options): array
    {
        $actions = [];

        foreach ($options as $index => $option) {
            $actions[] = [
                'id' => self::actionId($index),
                'type' => self::TYPE,
                'rule' => (string) AwaitingKind::Pay->rule(),
                'index' => $index,
                'spends' => array_map(
                    static fn (PaymentSource $source): array => [
                        'instanceId' => $source->instanceId,
                        'cardId' => $source->cardId,
                        // Le geste, pas la ressource : `RiftboundTurnActions` emploie les mêmes
                        // verbes pour les mêmes règles, et un journal ne doit pas avoir deux mots.
                        'mode' => $source->mode->value,
                    ],
                    $option->sources,
                ),
            ];
        }

        return $actions;
    }

    public static function actionId(int $index): string
    {
        return sprintf('pay:%d', $index);
    }

    /** Le rang qu'un identifiant désigne, ou `null` si ce n'en est pas un. */
    public static function parse(string $actionId): ?int
    {
        $parts = explode(':', $actionId, 2);

        return count($parts) === 2 && $parts[0] === 'pay' && ctype_digit($parts[1]) ? (int) $parts[1] : null;
    }

    /**
     * L'option que cet identifiant désigne — **appartenance, pas revalidation**.
     *
     * Même stance que `RiftboundTurnActions::assertLegal()` : la légalité a été établie une fois en
     * énumérant, et `PlayCard` revérifie derrière qu'elle couvre bien le coût (358.2), ce qui est
     * une autre question.
     *
     * @param list<PaymentOption> $options
     *
     * @throws SessionActionRefusedException
     */
    public function optionFor(string $actionId, array $options): PaymentOption
    {
        $index = self::parse($actionId);

        return $index === null || !isset($options[$index])
            ? throw new SessionActionRefusedException(
                sprintf('"%s" is not one of the ways this cost can be paid.', $actionId),
                (string) AwaitingKind::Pay->rule(),
                RefusalCode::ActionNotOffered->value,
            )
            : $options[$index];
    }

    /**
     * Ce qu'une option consomme, en une ligne — pour le journal, pas pour l'écran.
     *
     * @return array{exhausted: list<string>, recycled: list<string>}
     */
    public function spent(PaymentOption $option): array
    {
        $spent = ['exhausted' => [], 'recycled' => []];

        foreach ($option->sources as $source) {
            $key = $source->mode === PaymentMode::Recycle ? 'recycled' : 'exhausted';
            $spent[$key][] = $source->cardId;
        }

        return $spent;
    }
}

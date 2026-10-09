<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **369.1 / 370.1.b / 437.1 — « *If you would reveal cards from a deck, look at the top card first. You
 * may recycle it. Then reveal those cards.* »** (`Void Hatchling`, sfd-018-221, task-189).
 *
 * ```
 * 369.1.     A Replacement Effect can usually be identified by the presence of the terms "as," "would,"
 *            or "instead."
 * 370.1.b.   When a Replacement Effect applies, it replaces the qualifying event with one or more Game
 *            Actions or events …
 * 425.1.a.2. Cards remain in the zone they are being Revealed from.
 * ```
 *
 * <a id="la-forme"></a>
 * ## Une forme, lue au nœud près
 *
 * La grammaire écrit l'événement regardé (`reveal`, du point de vue du `controller`) et le remplace par
 * une séquence de TROIS pas : regarder une carte (`predict`, 437.1 — le même geste sans en porter le
 * nom), la recycler sous un « *you may* » (`optional` → `recycle` de la carte regardée), puis révéler.
 * Toute autre forme garde le refus `replacement:reveal` qu'elle avait, sous un détail qui nomme ce qui
 * diffère.
 *
 * <a id="ce-que-lartefact-ne-dit-pas"></a>
 * **Deux choses que l'artefact ne porte pas, et que la règle tranche** — écarts nommés de la task-189 :
 *
 * - « *from a deck* » n'est pas écrit sur l'événement (le sujet est `any`) : la branche de grammaire qui
 *   produit cette séquence est un squelette LITTÉRAL de cette seule phrase
 *   (`ReplacementAbilityParser`), donc la forme reconnue ici EST le texte — et le moteur ne l'applique
 *   qu'au passage obligé des révélations depuis un deck ({@see \App\Plugin\Riftbound\Game\Action\RevealFromDeck}),
 *   jamais à une main (425.3.a) ;
 * - la zone du regard est écrite `main_deck` du `controller`, une valeur par défaut du squelette :
 *   « *the top card* » se lit sur le deck d'où l'on révèle (le Rune Deck d'un Reflexive Trigger), et ce
 *   champ n'est pas lu ({@see \App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal::deckOf()}).
 */
final class LookBeforeRevealShape
{
    private const PREFIX = 'replacement:reveal';

    /**
     * Ce Replacement regarde-t-il l'événement « révéler » de son contrôleur ?
     *
     * @param array<string, mixed> $ability
     */
    public static function isLookBeforeReveal(array $ability): bool
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];

        return ($ability['kind'] ?? null) === 'replacement'
            && ($watched['events'] ?? null) === ['reveal']
            && ($watched['reference']['role'] ?? null) === 'controller';
    }

    /**
     * **La séquence de la 370.1.b, au nœud près**, ou un refus qui nomme ce qui diffère.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertReadable(array $ability): void
    {
        $replacement = is_array($ability['replacement'] ?? null) ? $ability['replacement'] : [];
        $steps = ($replacement['kind'] ?? null) === 'sequence' && is_array($replacement['steps'] ?? null)
            ? array_values($replacement['steps'])
            : [];

        if (count($steps) !== 3 || ($ability['useRestriction'] ?? null) !== null) {
            throw self::refuse('shape');
        }

        [$look, $may, $reveal] = $steps;
        $looked = is_array($look) && ($look['kind'] ?? null) === 'action' && ($look['effectId'] ?? null) === 'predict'
            && in_array($look['amount'] ?? null, [null, ['kind' => 'constant', 'amount' => 1]], true)
            ? ($look['target']['bindingId'] ?? null)
            : null;

        if (!is_string($looked)) {
            throw self::refuse('look');
        }

        $recycle = is_array($may) && ($may['kind'] ?? null) === 'optional' && is_array($may['effect'] ?? null)
            ? $may['effect']
            : [];

        if (($recycle['effectId'] ?? null) !== 'recycle' || !self::names($recycle, $looked)) {
            throw self::refuse('recycle');
        }

        if (!is_array($reveal) || ($reveal['effectId'] ?? null) !== 'reveal' || !self::names($reveal, $looked)) {
            throw self::refuse('then');
        }
    }

    /** @param array<string, mixed> $node « *it* » / « *those cards* » — la liaison du regard. */
    private static function names(array $node, string $binding): bool
    {
        $reference = $node['target']['reference'] ?? null;

        return is_array($reference) && ($reference['role'] ?? null) === 'target_binding'
            && ($reference['targetBindingId'] ?? null) === $binding;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}

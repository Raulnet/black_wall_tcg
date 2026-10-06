<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **477.1.b / 718.3 — « *As this is attached to a unit, copy that unit's text to this Equipment's effect
 * text for as long as this is attached to it* »** (`Svellsongur`, sfd-059-221, task-190) : la forme lue,
 * au nœud près, et le seul endroit qui la dise.
 *
 * ```
 * 136.2.c.     The abilities in the Effect Text section of a card are appended to the Rules Text of
 *              the card to which the card with the Effect Text is Attached.
 * 477.1.b.2.   Some Game Effects may specify copying certain traits of a card. Only the traits
 *              specified by the Game Effect will be copied.
 * 477.1.b.1.a. Copyable traits are: Name Super Type Type Tags Cost Domain Rules Text
 * ```
 *
 * <a id="la-forme"></a>
 * ## Ce qui est lu
 *
 * Une passive (`static`) conditionnée par l'attache (`is_attached` sur soi), dont le modificateur
 * `become_copy_of` limite la copie au TEXTE (`copyScope: text_only`, 477.1.b.2) et la prend sur le
 * PORTEUR (`copySource` : `attached_to`), pour la durée de l'attache (`while_attached`). Le reste
 * des traits n'est pas copié — la carte reste un Equipment, nommé `Svellsongur`.
 *
 * <a id="dans-le-rules-text"></a>
 * **La phrase est imprimée dans le Rules Text, que la 718.2 rend inactif sous attachement** : elle n'est
 * pas une capacité qui agit depuis l'Equipment attaché, elle DÉFINIT ce que son Effect Text contient
 * pendant l'attache (« *to this Equipment's effect text for as long as this is attached* »). Ce moteur
 * la lit donc comme la définition de l'Effect Text de la carte (119), jamais comme une passive à
 * appliquer — c'est {@see \App\Plugin\Riftbound\Game\Layers\TextCopies} qui en tire le nombre.
 */
final class CopyTextShape
{
    private const PREFIX = 'copy_text:';

    /** @param array<string, mixed> $ability */
    public static function isCopyText(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($ability['kind'] ?? null) === 'static'
            && ($modifier['operation'] ?? null) === 'become_copy_of'
            && ($modifier['copyScope'] ?? null) === 'text_only';
    }

    /**
     * **La forme de `#la-forme`, au nœud près**, ou un refus qui nomme ce qui diffère.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertReadable(array $ability): void
    {
        $condition = is_array($ability['condition'] ?? null) ? $ability['condition'] : [];

        if (($condition['conditionId'] ?? null) !== 'is_attached'
            || (($condition['of'] ?? [])['determiner'] ?? null) !== 'self'
        ) {
            throw self::refuse('condition');
        }

        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        if ((($modifier['target'] ?? [])['determiner'] ?? null) !== 'self') {
            throw self::refuse('target');
        }

        $source = is_array($modifier['copySource'] ?? null) ? $modifier['copySource'] : [];

        if ((($source['reference'] ?? [])['role'] ?? null) !== 'attached_to') {
            throw self::refuse('source');
        }

        if ((($modifier['duration'] ?? [])['kind'] ?? null) !== 'while_attached') {
            throw self::refuse('duration');
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}

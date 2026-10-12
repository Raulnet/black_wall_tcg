<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\NameInstruction;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;

/**
 * **762 / 763 — le nœud `name_tag` de la grammaire, lu en instruction de nommage** (task-204).
 *
 * ```
 * 762. When instructed to name a card, a player must name a card that is legal in the Format being played.
 * 763. When instructed to name a tag, a player cannot choose to name a tag that does not exist on cards or
 *      tokens in Riftbound.
 * ```
 *
 * <a id="deux-vocabulaires"></a>
 * La grammaire écrit le même nœud pour « *name a tag* » (`The List`, sans `names`) et pour « *name a
 * spell* » (`Fallen Feline`, `names: card_name`) — la VALEUR est inconnue à la compilation, seul le
 * vocabulaire l'est. Le premier se lit sur la 763.1, le second sur les noms des SORTS du corpus (762 :
 * le texte dit « *a spell* », donc le nom d'une carte de sort). Toute autre valeur de `names` garde un
 * refus par son nom (`name_tag:names:{x}`).
 */
final class NameShape
{
    public const KIND = 'name_tag';

    /**
     * @param array<mixed> $node
     *
     * @throws EffectNotCompilable
     */
    public static function instructionOf(array $node): NameInstruction
    {
        $names = $node['names'] ?? null;

        return new NameInstruction(match ($names) {
            null => NamingVocabulary::Tag,
            'card_name' => NamingVocabulary::SpellName,
            // 760 (task-228) — « *They guess a card type* » (`Scrutinizing Scope`).
            'card_type' => NamingVocabulary::CardType,
            default => throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                self::KIND . ':names:' . (is_string($names) ? $names : 'malformed'),
            ),
        });
    }
}

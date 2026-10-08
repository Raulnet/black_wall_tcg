<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;

/**
 * **809.1.c / 356.2.a.2 / 190.6 — « *Players ignore [Deflect] while paying for spells and abilities choosing
 * something here* »** (`Heisho, Shell of the World`, task-201).
 *
 * ```
 * 809.1.c.   … "Spells and abilities an opponent controls that target [me/this] cost an amount of Power equal
 *            to [Deflect Value] more to play as an additional cost for each time they choose [me/this]."
 * 356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
 * 190.6.b.   While a Battlefield is Uncontrolled, its Abilities are also Uncontrolled …
 * ```
 *
 * <a id="ignorer-ici"></a>
 * Une passive de lieu (363) qui ne pose AUCUN effet : pour TOUT joueur (« *Players* », sans « *you* », donc
 * contrôlé ou non), une désignation d'un objet À ce lieu ne coûte pas sa Deflect Value. Le compilateur la lit
 * pour la laisser passer, {@see RiftboundDeflectCost} pour la relire au seul site qui chiffre le surcoût — le
 * MÊME lecteur, donc une forme qui compile est une forme appliquée. C'est la forme de
 * {@see IgnoreAssignmentKeywordShape} (« *ignore [Tank] … here* ») sur l'autre famille de mot-clef, et le
 * pendant de lieu du « *Ignore [Deflect] while paying this spell's cost* » d'un sort (`Decree of Insight`,
 * {@see RiftboundDeflectCost} `#ignorer-en-payant`).
 *
 * « *while paying for spells and abilities choosing something here* » n'est pas écrit par la grammaire : c'est
 * la règle qui le rend superflu — `[Deflect]` n'agit QUE sur le paiement d'un item qui choisit son porteur
 * (809.1.d) — et `locationScope: here` dit où. Un autre sujet, une condition, une durée ou une portée refusent
 * par leur nom (`static:ignore_keyword:…`).
 */
final class IgnoreDeflectHereShape
{
    private const PREFIX = 'static:ignore_keyword';

    /** @param array<string, mixed> $ability */
    public static function isIgnoredDeflect(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($ability['kind'] ?? null) === 'static'
            && ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'ignore_keyword'
            && ($modifier['grantedKeywordId'] ?? null) === AdditionalCostKeyword::Deflect->value;
    }

    /**
     * Lit la forme, ou refuse par son nom.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertReadable(array $ability): void
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        // « *Players* » — chaque joueur, le seul sujet lu (190.6.b : il ne nomme pas « *you* »).
        if ((($modifier['target'] ?? [])['reference']['role'] ?? null) !== 'each_player') {
            throw self::refuse('subject');
        }

        if ((($modifier['duration'] ?? [])['kind'] ?? null) !== 'permanent') {
            throw self::refuse('duration');
        }

        if (($modifier['locationScope'] ?? null) !== 'here') {
            throw self::refuse('scope');
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.':deflect:'.$detail);
    }
}

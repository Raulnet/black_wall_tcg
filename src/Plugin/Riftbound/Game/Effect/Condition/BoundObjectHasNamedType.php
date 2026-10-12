<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **760 — « *If it has THAT TYPE* » : l'objet porte-t-il le type qu'un joueur a DEVINÉ ?** (task-228,
 * `Scrutinizing Scope`).
 *
 * ```
 * 760. Some Game Effects may instruct a player to name or guess a card, type, or tag.
 * ```
 *
 * Le jumeau de « *a unit with the named tag* » (`TargetRequirement` `#du-tag-nomme`) pour une CONDITION : la valeur
 * n'est connue qu'à la résolution, écrite sur la SOURCE de l'item par l'arrêt `naming` (`CardInstance`
 * `#ce-qui-a-ete-nomme`). La source se lit sur la Chain — l'item qui résout est celui du dessus (340.1), la stance
 * de `Kill::byInstruction()` `#avec-un-sort` —, car un prédicat ne reçoit que son sujet. Le type est lu à la couche 0
 * (141.1, `PrintedCharacteristics::cardTypesOf()`), sur la carte révélée encore au dessus du deck.
 *
 * **Rien de nommé ne satisfait rien** : un sujet absent, une source introuvable ou aucune devinette répondent non
 * (359.3.e.14.a), et la branche `otherwise` s'exécute.
 */
final readonly class BoundObjectHasNamedType implements BoardPredicate
{
    public function __construct(
        private PrintedCharacteristics $printed,
    ) {
    }

    public function rule(): string
    {
        return '760';
    }

    public function label(): string
    {
        return 'matches_filter:named_type';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        $card = $subject === null ? null : $game->findCard($subject);
        $source = $game->topChainItem()?->instanceId;
        $named = $source === null ? null : $game->findCard($source)?->namedValue(NamingVocabulary::CardType);

        return $card !== null && $named !== null && in_array($named, $this->printed->cardTypesOf($card), true);
    }
}

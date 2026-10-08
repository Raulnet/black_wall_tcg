<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\TrashReplacement;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **369.1 / 370.1.b — lire « *If a card would go to your trash …, banish it instead* », ou refuser par son nom**
 * (task-202, {@see TrashReplacement} `#le-trash-remplace`).
 *
 * La forme que la grammaire écrit : un `replacement` sur `entered_trash` d'une carte AMIE (« *your trash* »),
 * dont les `lacksNamedConditions` nomment les origines écartées (`is_coming_from_main_deck` : « *from anywhere
 * other than your Main Deck* »), remplacé par un `banish` de la carte de l'événement. Tout autre filtre (un
 * type, un tag, un mot-clef) est une population que ce lecteur ne sait pas restreindre : il refuse sous
 * `replacement:entered_trash:{détail}` plutôt que de bannir plus que la carte ne dit.
 *
 * Le lecteur est PARTAGÉ par le compilateur (qui accepte la carte) et par
 * `RiftboundPrintedCharacteristics::trashReplacements()` (qui la rend au point de passage) : une forme qui
 * compile est une forme que `ZoneTransfer` applique.
 */
final class TrashReplacementShape
{
    private const WATCHED = 'entered_trash';

    /** Les conditions nommées d'ORIGINE que la grammaire écrit, et la zone que chacune écarte. */
    private const ORIGINS = ['is_coming_from_main_deck' => ZoneId::MainDeck];

    /** @param array<string, mixed> $ability */
    public static function reads(array $ability): bool
    {
        if (($ability['kind'] ?? null) !== 'replacement') {
            return false;
        }

        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];

        return ($watched['events'] ?? null) === [self::WATCHED];
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability): TrashReplacement
    {
        $replacement = is_array($ability['replacement'] ?? null) ? $ability['replacement'] : [];
        $target = is_array($replacement['target'] ?? null) ? $replacement['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        // 370.1.b / 427 — « *banish IT instead* » : la carte de l'événement, et rien d'autre.
        if (($replacement['kind'] ?? null) !== 'action' || ($replacement['effectId'] ?? null) !== 'banish'
            || ($reference['eventParam'] ?? null) !== 'card'
        ) {
            throw self::refuse('replacement');
        }

        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $subject = is_array($watched['subject'] ?? null) ? $watched['subject'] : [];
        $described = is_array($subject['filter'] ?? null) ? $subject['filter'] : [];
        $filter = is_array($described['filter'] ?? null) ? $described['filter'] : [];

        // 127.1 — « *your trash* » : la carte est à toi, la grammaire l'écrit `friendly`.
        if (($filter['controller'] ?? null) !== 'friendly') {
            throw self::refuse('owner');
        }

        foreach (['cardTypeIds', 'tags', 'lacksTags', 'namedConditions', 'hasKeywordIds', 'statComparisons'] as $key) {
            if (($filter[$key] ?? []) !== []) {
                throw self::refuse('filter:'.$key);
            }
        }

        $except = [];

        foreach (is_array($filter['lacksNamedConditions'] ?? null) ? $filter['lacksNamedConditions'] : [] as $name) {
            $name = is_string($name) ? $name : '?';
            $except[] = self::ORIGINS[$name] ?? throw self::refuse('origin:'.$name);
        }

        return new TrashReplacement($except);
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'replacement:entered_trash:'.$detail);
    }
}

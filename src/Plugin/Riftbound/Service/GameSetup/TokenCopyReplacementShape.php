<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Replacement\TokenCopyReplacement;

/**
 * **370.1.b / 371 — lire « *Once each turn, if you would play a token unit while I'm at a battlefield, you may
 * play that token and an additional copy of it instead* », ou refuser par son nom** (task-209,
 * {@see TokenCopyReplacement} `#le-jeton-et-sa-copie`).
 *
 * La forme que la grammaire écrit : un `replacement` sur `card_played` dont le sujet est un jeton UNIT
 * (`matches_filter` sur `event_param` : `cardTypeIds: [unit]`, `namedConditions: [is_token]`), éventuellement
 * conditionné par `is_at_battlefield` sur la source, remplacé (`optional`, 371.2) par la séquence « *play that
 * token* » puis « *create_token, copie de l'event_param* ». « *Jouer un jeton* » est, dans ce corpus, la
 * création de la 440.2.c (« *Play a 1 [M] Recruit token* ») : le site est `CreateToken`, pas `PlayCard`.
 *
 * <a id="ce-qui-est-refuse"></a>
 * Tout autre écart garde un refus sous `replacement:card_played:{détail}` — un Replacement OBLIGATOIRE, un
 * sujet qui n'est pas un jeton unit, une autre limite que « *once each turn* », une autre condition sur la
 * source. Le lecteur est PARTAGÉ par le compilateur et `RiftboundPrintedCharacteristics::tokenCopyReplacements()` :
 * une forme qui compile est une forme que `CreateToken` applique.
 */
final class TokenCopyReplacementShape
{
    private const WATCHED = 'card_played';

    private const AT_A_BATTLEFIELD = 'is_at_battlefield';

    /** 371.1 — les fréquences que la grammaire écrit, et le nombre d'applications par tour. */
    private const FREQUENCIES = ['once_per_turn' => 1];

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
    public static function read(array $ability, int $abilityIndex): TokenCopyReplacement
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $isToken = false;
        $atABattlefield = false;

        foreach (is_array($watched['filters'] ?? null) ? $watched['filters'] : [] as $filter) {
            $filter = is_array($filter) ? $filter : [];

            if (($filter['kind'] ?? null) === 'matches_filter') {
                $isToken = self::namesATokenUnit($filter) || throw self::refuse('subject');

                continue;
            }

            if (($filter['kind'] ?? null) === 'named' && ($filter['conditionId'] ?? null) === self::AT_A_BATTLEFIELD
                && self::isSelf($filter['of'] ?? null)
            ) {
                $atABattlefield = true;

                continue;
            }

            throw self::refuse('filter:' . (is_string($filter['conditionId'] ?? null) ? $filter['conditionId'] : ($filter['kind'] ?? '?')));
        }

        if (!$isToken) {
            throw self::refuse('subject');
        }

        $replacement = is_array($ability['replacement'] ?? null) ? $ability['replacement'] : [];

        // 371.2 — « *you MAY* » : le seul que ce lecteur sait demander. Un Replacement obligatoire au site de
        // création n'a aucun occupant au corpus.
        if (($replacement['kind'] ?? null) !== 'optional') {
            throw self::refuse('mandatory');
        }

        $use = is_array($ability['useRestriction'] ?? null) ? $ability['useRestriction'] : [];
        $frequency = is_string($use['frequency'] ?? null) ? $use['frequency'] : 'none';

        $effect = is_array($replacement['effect'] ?? null) ? $replacement['effect'] : [];
        // 371.1 — sans limite écrite, le Replacement s'applique à chaque création qualifiante.
        $uses = $frequency === 'none' && ($ability['useRestriction'] ?? null) === null
            ? TokenCopyReplacement::UNLIMITED
            : (self::FREQUENCIES[$frequency] ?? throw self::refuse('frequency:' . $frequency));

        // `TokenCopyReplacement` `#un-autre-jeton` (task-213) — « *you may play a 3 [M] Mech unit token to that same
        // location instead* » : un AUTRE jeton, à la case de l'événement remplacé.
        if (($effect['kind'] ?? null) === 'create_token') {
            [$name, $might] = self::insteadToken($effect);

            return new TokenCopyReplacement($abilityIndex, 0, $uses, $atABattlefield, $name, $might);
        }

        return new TokenCopyReplacement($abilityIndex, self::additionalCopies($effect), $uses, $atABattlefield);
    }

    /**
     * `TokenCopyReplacement` `#un-autre-jeton` — le nom et la Might d'un jeton UNIT imprimé, posé à la Location de
     * l'événement (`location_of_event_param`) ; toute autre forme refuse.
     *
     * @param array<string, mixed> $effect
     *
     * @return array{0: string, 1: int}
     *
     * @throws EffectNotCompilable
     */
    private static function insteadToken(array $effect): array
    {
        $token = is_array($effect['token'] ?? null) ? $effect['token'] : [];
        $name = is_array($token['tags'] ?? null) && is_string($token['tags'][0] ?? null) ? $token['tags'][0] : null;
        $location = $effect['destination']['location']['reference']['role'] ?? null;

        if ($name === null || !is_int($token['might'] ?? null) || ($token['cardTypeIds'] ?? null) !== ['unit']
            || ($effect['copySource'] ?? null) !== null || $location !== 'location_of_event_param'
            || ($token['grantedKeywordIds'] ?? []) !== [] || ($token['entersReady'] ?? false) !== false
        ) {
            throw self::refuse('instead:token');
        }

        return [$name, $token['might']];
    }

    /**
     * 370.1.b — « *play THAT token and an additional copy of it* » : le jeu du jeton de l'événement, puis N
     * créations copiant l'`event_param`. Rien d'autre.
     *
     * @param array<string, mixed> $effect
     *
     * @throws EffectNotCompilable
     */
    private static function additionalCopies(array $effect): int
    {
        $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null) ? $effect['steps'] : [];
        $first = is_array($steps[0] ?? null) ? $steps[0] : [];

        if (($first['effectId'] ?? null) !== 'play' || !self::namesTheEventObject($first['target'] ?? null)) {
            throw self::refuse('effect');
        }

        $copies = 0;

        foreach (array_slice($steps, 1) as $step) {
            if (!is_array($step) || ($step['kind'] ?? null) !== 'create_token'
                || !self::namesTheEventObject($step['copySource'] ?? null)
            ) {
                throw self::refuse('effect');
            }

            ++$copies;
        }

        return $copies > 0 ? $copies : throw self::refuse('effect');
    }

    /** @param array<string, mixed> $filter */
    private static function namesATokenUnit(array $filter): bool
    {
        $of = is_array($filter['of'] ?? null) ? $filter['of'] : [];
        $described = is_array($filter['filter'] ?? null) ? $filter['filter'] : [];

        return ($of['role'] ?? null) === 'event_param'
            && ($described['cardTypeIds'] ?? null) === ['unit']
            && ($described['namedConditions'] ?? null) === ['is_token']
            && ($described['controller'] ?? null) === null
            && ($described['tags'] ?? []) === []
            && ($described['hasKeywordIds'] ?? []) === []
            && ($described['statComparisons'] ?? []) === [];
    }

    private static function namesTheEventObject(mixed $node): bool
    {
        $reference = is_array($node) && is_array($node['reference'] ?? null) ? $node['reference'] : [];

        return ($reference['role'] ?? null) === 'event_param';
    }

    private static function isSelf(mixed $node): bool
    {
        $reference = is_array($node) && is_array($node['reference'] ?? null) ? $node['reference'] : [];

        return ($reference['role'] ?? null) === 'self';
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'replacement:card_played:' . $detail);
    }
}

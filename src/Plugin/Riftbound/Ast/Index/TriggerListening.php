<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * **Ce qu'un déclencheur ÉCOUTE — ses événements ET ceux de ses alternatives**, la seule lecture que l'index, le
 * rendement et le lien partagent (task-233, T1).
 *
 * <a id="alternatives"></a>
 * Un « *when X **or when** Y* » est un `TriggerNode` dont `events` porte X et dont `alternatives[]` porte Y, chaque
 * alternative avec son propre `subject` (« *when you play this **or when this leaves the board*** » : `Runeblade
 * Anvil`). L'index 1.0 ne lisait que `events` : **32 impressions** du corpus n'avaient que la moitié de leurs
 * `requires` — Teemo Strategist n'écoutait pas `card_played`, Runeblade Anvil pas `left_board`, Sett et Illaoi pas
 * `conquered` (relevé `docs/tasks/task-233-…md#releve-dentree-233`).
 *
 * **Une seule lecture, trois lecteurs.** L'index dit qui écoute, `ChainYield` compte ce que l'écoute rend,
 * `ChainLink` confronte son sujet : les trois lisaient `trigger.events` chacun de son côté, et corriger l'un sans les
 * deux autres aurait déclaré des consommateurs que le rendement ne voit pas — l'invariant
 * `InteractionIndexTest::test_every_event_consumer_is_visible_to_the_yield` l'aurait dit tout de suite.
 */
final class TriggerListening
{
    /**
     * Tous les événements que ce déclencheur écoute, dans l'ordre (principal d'abord), sans doublon.
     *
     * @return list<string>
     */
    public static function events(mixed $trigger): array
    {
        $events = [];
        foreach (self::clauses($trigger) as $clause) {
            foreach ($clause['events'] as $eventId) {
                $events[$eventId] = true;
            }
        }

        return array_keys($events);
    }

    /**
     * Les sujets qui restreignent l'écoute de CET événement — un par clause (principale ou alternative) qui l'écoute.
     *
     * @return list<array<string, mixed>>
     */
    public static function subjectsFor(mixed $trigger, string $eventId): array
    {
        $subjects = [];
        foreach (self::clauses($trigger) as $clause) {
            if (\in_array($eventId, $clause['events'], true) && \is_array($clause['subject'])) {
                $subjects[] = $clause['subject'];
            }
        }

        return $subjects;
    }

    /**
     * La clause principale puis chaque alternative, réduites à leurs événements et à leur sujet.
     *
     * @return list<array{events: list<string>, subject: mixed}>
     */
    private static function clauses(mixed $trigger): array
    {
        if (!\is_array($trigger)) {
            return [];
        }

        $clauses = [];
        foreach ([$trigger, ...(\is_array($trigger['alternatives'] ?? null) ? $trigger['alternatives'] : [])] as $clause) {
            if (!\is_array($clause) || !\is_array($clause['events'] ?? null)) {
                continue;
            }

            $clauses[] = [
                'events' => array_values(array_filter($clause['events'], is_string(...))),
                'subject' => $clause['subject'] ?? null,
            ];
        }

        return $clauses;
    }
}

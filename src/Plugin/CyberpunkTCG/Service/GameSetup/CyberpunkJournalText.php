<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * <a id="phrases"></a>
 * **The sentence of a line of the journal**, served by the plugin so that the screen composes none (ADR 0730,
 * ADR 0732) — cyberpunk E9/4.3. In French, as the labels it stands next to (`ActionKind::label()`), in the form of
 * the journal of the design target (`cp-anim-kit.html`: « Vend X (Sell for Turn) · +1 €$ », « Garde sa main »), the
 * seat left to its own key (`seat`): the sentence says what was done, never who reads it.
 *
 * A card is named by its printed name, or « une carte cachée de la main de Player 2 » when the seat reading does not
 * see it ([its words](CyberpunkJournalSight.php#une-ligne)), and nothing else is written as the engine designates it
 * (cyberpunk E9/5.42, [the names](CyberpunkDesignationNames.php#les-noms)). A refused line reads « Refusé : » and the
 * reason served (the engine's English sentence, each card named
 * for the seat refused; served to no other seat, ADR 0822).
 *
 * The answer is read from the identifier of the action, its kind before the `:`, and the words are given: no class of an
 * engine is read (E12/4.3). [`CyberpunkServedWords`](CyberpunkServedWords.php) says them of what the Rust service returns,
 * [`CyberpunkJournalSight`](CyberpunkJournalSight.php) of two states of the PHP engine.
 */
final class CyberpunkJournalText
{
    /** The `kind` of the line of a concession (1.16), which answers no request. */
    private const string CONCESSION = 'concede';

    /**
     * The sentence, its pieces already in words.
     *
     * @param array<string, mixed> $row    the line as the Core describes it
     * @param string|null          $reason the refusal as this seat reads it
     * @param list<string>         $words  the words of each designation, in their order
     * @param string|null          $source the words of the card whose effect asked, `null` when none did
     * @param int                  $hand   the cards in the hand of the line's seat, before it
     */
    public static function say(array $row, ?string $reason, array $words, ?string $source, int $hand): string
    {
        if ('accepted' !== $row['outcome']) {
            return 'Refusé : ' . $reason;
        }
        if (self::CONCESSION === $row['kind']) {
            return 'Concède la partie';
        }
        $actionId = (string) $row['actionId'];

        return self::sentence(explode(':', $actionId, 2)[0], $words, $source ?? 'un effet', $hand) ?? $actionId;
    }

    /** @param list<string> $words the words of each designation */
    private static function sentence(string $kind, array $words, string $source, int $hand): ?string
    {
        $first = $words[0] ?? '';

        return match ($kind) {
            'go_first' => 'Joue premier',
            'go_second' => 'Joue second',
            'keep_hand' => 'Garde sa main',
            'use_mulligan' => sprintf('Mulligan : %d cartes rendues', $hand),
            'roll_gig' => 'Roll in : lance le ' . $first,
            'sell_for_turn' => sprintf('Vend %s (Sell for Turn) · +1 €$', $first),
            'call_legend' => 'Call a Legend : ' . $first,
            'react_call_legend' => sprintf('Call a Legend en réaction : %s', $first),
            'play_unit', 'play_program' => 'Joue ' . $first,
            'play_legend' => sprintf('Joue %s au field', $first),
            'play_gear' => sprintf('Équipe %s sur %s', $first, $words[1] ?? ''),
            'attack' => sprintf('%s attaque %s', $first, $words[1] ?? ''),
            'pass_turn' => 'Passe le tour',
            'activate' => sprintf('Active %s (%s)', $first, $words[1] ?? ''),
            'react_activate' => sprintf('Active %s en réaction (%s)', $first, $words[1] ?? ''),
            'go_solo' => 'Go Solo : ' . $first,
            'end_react_step' => 'Clôt le React Step',
            'block' => 'Bloque avec ' . $first,
            'react_play_program' => sprintf('Joue %s en réaction', $first),
            'steal_gig' => 'Vole le ' . $first,
            default => self::effect($kind, $words, $source),
        };
    }

    /**
     * The answers of an effect, each said of the card whose effect asked (`detail.effect.source`).
     *
     * @param list<string> $words
     */
    private static function effect(string $kind, array $words, string $of): ?string
    {
        return match ($kind) {
            'apply_effect' => sprintf('Applique l\'effet de %s', $of),
            'decline_effect' => sprintf('N\'applique pas l\'effet de %s', $of),
            'choose_targets' => sprintf('%s : choisit %s', $of, implode(', ', $words)),
            'choose_no_target' => sprintf('%s : ne choisit aucune cible', $of),
            'choose_option' => sprintf('%s : choisit %s', $of, $words[0] ?? ''),
            'choose_number' => sprintf('%s : choisit %s', $of, $words[0] ?? ''),
            'resolve_effect' => sprintf('Résout l\'effet en attente de %s', $words[0] ?? ''),
            'apply_replacement' => sprintf('Applique le remplacement de %s', $words[0] ?? ''),
            default => null,
        };
    }
}

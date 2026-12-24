<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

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
 */
final class CyberpunkJournalText
{
    /**
     * @param array<string, mixed> $row    the line as the Core describes it
     * @param array<string, mixed> $served the line as this seat is served it
     */
    public static function of(array $row, CyberpunkJournalSight $sight, array $served): string
    {
        $accepted = 'accepted' === $row['outcome'];
        $actor = (int) $row['seat'];
        $words = [];
        $pieces = $accepted ? (LegalAction::parse((string) $row['actionId'])->designates ?? []) : [];
        foreach ($pieces as $index => $piece) {
            $words[] = $sight->words($piece, $actor, null, $pieces[$index - 1] ?? null);
        }
        $effect = $row['detail']['effect'] ?? null;
        $source = $accepted && \is_string($effect['source'] ?? null)
            ? $sight->words($effect['source'], $actor, \is_string($effect['card'] ?? null) ? $effect['card'] : null)
            : null;
        $hand = \count($sight->before->seat($actor)->cards(ZoneKind::Hand));

        return self::say($row, $served['refusedReason'], $words, $source, $hand);
    }

    /**
     * The sentence, its pieces already in words — by the states of the PHP engine (`of()`), or by what the Rust service
     * returns of them ([`CyberpunkServedWords`](CyberpunkServedWords.php), cyberpunk E12/4.2).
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
        if (CyberpunkDecisionRow::CONCESSION === $row['kind']) {
            return 'Concède la partie';
        }
        $kind = LegalAction::parse((string) $row['actionId'])?->kind;

        return null === $kind
            ? (string) $row['actionId']
            : self::sentence($kind, $words, $source ?? 'un effet', $hand) ?? (string) $row['actionId'];
    }

    /** @param array<string, mixed> $row the rule that makes an accepted line public */
    public static function publicBy(array $row): ?string
    {
        if (CyberpunkDecisionRow::CONCESSION === $row['kind']) {
            return (string) $row['rule'];
        }

        return LegalAction::parse((string) $row['actionId'])?->kind->rule();
    }

    /** @param list<string> $words the words of each designation */
    private static function sentence(ActionKind $kind, array $words, string $source, int $hand): ?string
    {
        $first = $words[0] ?? '';

        return match ($kind) {
            ActionKind::GoFirst => 'Joue premier',
            ActionKind::GoSecond => 'Joue second',
            ActionKind::KeepHand => 'Garde sa main',
            ActionKind::UseMulligan => sprintf('Mulligan : %d cartes rendues', $hand),
            ActionKind::RollGig => 'Roll in : lance le ' . $first,
            ActionKind::SellForTurn => sprintf('Vend %s (Sell for Turn) · +1 €$', $first),
            ActionKind::CallLegend => 'Call a Legend : ' . $first,
            ActionKind::ReactCallLegend => sprintf('Call a Legend en réaction : %s', $first),
            ActionKind::PlayUnit, ActionKind::PlayProgram => 'Joue ' . $first,
            ActionKind::PlayLegend => sprintf('Joue %s au field', $first),
            ActionKind::PlayGear => sprintf('Équipe %s sur %s', $first, $words[1] ?? ''),
            ActionKind::Attack => sprintf('%s attaque %s', $first, $words[1] ?? ''),
            ActionKind::PassTurn => 'Passe le tour',
            ActionKind::Activate => sprintf('Active %s (%s)', $first, $words[1] ?? ''),
            ActionKind::ReactActivate => sprintf('Active %s en réaction (%s)', $first, $words[1] ?? ''),
            ActionKind::GoSolo => 'Go Solo : ' . $first,
            ActionKind::EndReactStep => 'Clôt le React Step',
            ActionKind::Block => 'Bloque avec ' . $first,
            ActionKind::ReactPlayProgram => sprintf('Joue %s en réaction', $first),
            ActionKind::StealGig => 'Vole le ' . $first,
            default => self::effect($kind, $words, $source),
        };
    }

    /**
     * The answers of an effect, each said of the card whose effect asked (`detail.effect.source`).
     *
     * @param list<string> $words
     */
    private static function effect(ActionKind $kind, array $words, string $of): ?string
    {
        return match ($kind) {
            ActionKind::ApplyEffect => sprintf('Applique l\'effet de %s', $of),
            ActionKind::DeclineEffect => sprintf('N\'applique pas l\'effet de %s', $of),
            ActionKind::ChooseTargets => sprintf('%s : choisit %s', $of, implode(', ', $words)),
            ActionKind::ChooseNoTarget => sprintf('%s : ne choisit aucune cible', $of),
            ActionKind::ChooseOption => sprintf('%s : choisit %s', $of, $words[0] ?? ''),
            ActionKind::ChooseNumber => sprintf('%s : choisit %s', $of, $words[0] ?? ''),
            ActionKind::ResolveEffect => sprintf('Résout l\'effet en attente de %s', $words[0] ?? ''),
            ActionKind::ApplyReplacement => sprintf('Applique le remplacement de %s', $words[0] ?? ''),
            default => null,
        };
    }
}

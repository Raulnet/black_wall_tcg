<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="phrases"></a>
 * **The sentence of a line of the journal**, served by the plugin so that the screen composes none (ADR 0730,
 * ADR 0732) — cyberpunk E9/4.3. In French, as the labels it stands next to (`ActionKind::label()`), in the form of
 * the journal of the design target (`cp-anim-kit.html`: « Vend X (Sell for Turn) · +1 €$ », « Garde sa main »), the
 * seat left to its own key (`seat`): the sentence says what was done, never who reads it.
 *
 * A card is named by its printed name, or « une carte cachée (s1-hand-03) » when the seat reading does not see it
 * ([its words](CyberpunkJournalSight.php#une-ligne)) — the name by place of `CyberpunkRefusalText`, in this sentence's
 * language. A refused line reads « Refusé : » and the reason served to that seat (the engine's English sentence, each
 * card named for the seat refused), or « Action refusée (règle 11.1.2) » for the other seat.
 */
final class CyberpunkJournalText
{
    /**
     * @param array<string, mixed> $row    the line as the Core describes it
     * @param array<string, mixed> $served the line as this seat is served it
     */
    public static function of(array $row, CyberpunkJournalSight $sight, array $served): string
    {
        if ('accepted' !== $row['outcome']) {
            return null === $served['refusedReason']
                ? sprintf('Action refusée (règle %s)', (string) $row['rule'])
                : 'Refusé : ' . (string) $served['refusedReason'];
        }
        if (CyberpunkDecisionRow::CONCESSION === $row['kind']) {
            return 'Concède la partie';
        }
        $action = LegalAction::parse((string) $row['actionId']);
        if (null === $action) {
            return (string) $row['actionId'];
        }
        $actor = (int) $row['seat'];
        $words = array_map(static fn (string $piece): string => $sight->words($piece, $actor), $action->designates);

        return self::sentence($action->kind, $words, $action->designates, $row, $sight);
    }

    /** @param array<string, mixed> $row the rule that makes an accepted line public */
    public static function publicBy(array $row): ?string
    {
        if (CyberpunkDecisionRow::CONCESSION === $row['kind']) {
            return (string) $row['rule'];
        }

        return LegalAction::parse((string) $row['actionId'])?->kind->rule();
    }

    /**
     * @param list<string>         $words  the words of each designation
     * @param list<string>         $pieces the designations
     * @param array<string, mixed> $row
     */
    private static function sentence(
        ActionKind $kind,
        array $words,
        array $pieces,
        array $row,
        CyberpunkJournalSight $sight,
    ): string {
        $first = $words[0] ?? '';

        return match ($kind) {
            ActionKind::GoFirst => 'Joue premier',
            ActionKind::GoSecond => 'Joue second',
            ActionKind::KeepHand => 'Garde sa main',
            ActionKind::UseMulligan => sprintf('Mulligan : %d cartes rendues', \count(
                $sight->before->seat((int) $row['seat'])->cards(ZoneKind::Hand),
            )),
            ActionKind::RollGig => 'Roll in : lance son ' . $first,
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
            default => self::effect($kind, $words, $pieces, $row, $sight),
        };
    }

    /**
     * The answers of an effect, each said of the card whose effect asked (`detail.effect.source`).
     *
     * @param list<string>         $words
     * @param list<string>         $pieces
     * @param array<string, mixed> $row
     */
    private static function effect(
        ActionKind $kind,
        array $words,
        array $pieces,
        array $row,
        CyberpunkJournalSight $sight,
    ): string {
        $effect = $row['detail']['effect'] ?? null;
        $slug = \is_string($effect['card'] ?? null) ? $effect['card'] : null;
        $of = \is_string($effect['source'] ?? null)
            ? $sight->words($effect['source'], (int) $row['seat'], $slug)
            : 'un effet';
        $number = Designation::indexOf('n', $pieces[0] ?? '');

        return match ($kind) {
            ActionKind::ApplyEffect => sprintf('Applique l\'effet de %s', $of),
            ActionKind::DeclineEffect => sprintf('N\'applique pas l\'effet de %s', $of),
            ActionKind::ChooseTargets => sprintf('%s : choisit %s', $of, implode(', ', $words)),
            ActionKind::ChooseNoTarget => sprintf('%s : ne choisit aucune cible', $of),
            ActionKind::ChooseOption => sprintf('%s : choisit %s', $of, $words[0] ?? ''),
            ActionKind::ChooseNumber => sprintf('%s : choisit %d', $of, $number ?? 0),
            ActionKind::ResolveEffect => sprintf('Résout l\'effet en attente %s', $words[0] ?? ''),
            ActionKind::ApplyReplacement => sprintf('Applique le remplacement %s', $words[0] ?? ''),
            default => (string) $row['actionId'],
        };
    }
}

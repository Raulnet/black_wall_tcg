<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What ONE game reached of the cards, read on the PHP side (cyberpunk E12/5.2): each entry once per game, so that a
 * lot counts games.
 *
 * <a id="ce-qui-est-lu"></a>
 * - `entered` — a card that was more than a card of a deck: on the field, a Legend face up, a Program played, or the
 *   source of an effect finished;
 * - `finished` — `card#line`, an effect of that line resolved to its end, a replacement included. **A persistent line
 *   has no end**: it is never here, whether it applied or not;
 * - `stolen` — `card#line`, an effect that moved a Gig to the other seat by the verb `steal`;
 * - `moved` — `verb card#line`, any instruction that moved a Gig to the other seat, `steal` included.
 */
final class SeedsReach
{
    private const array PROGRAMS = [ActionKind::PlayProgram, ActionKind::ReactPlayProgram];

    /** @var array<string, array<string, true>> */
    public array $seen = ['entered' => [], 'finished' => [], 'stolen' => [], 'moved' => []];

    public function answered(GameState $before, Fact $fact, GameState $after): void
    {
        if (\in_array($fact->action->kind, self::PROGRAMS, true)) {
            foreach ($before->seat($fact->seat)->allCards() as $card) {
                if ($card->id === ($fact->action->designates[0] ?? null)) {
                    $this->seen['entered'][$card->card] = true;
                }
            }
        }
        $this->table($after);
    }

    public function stepped(GameState $before, StepTaken $step): void
    {
        $this->table($step->state);
        $effect = $before->effects->resolving?->effect;
        if (null === $effect) {
            return;
        }
        $line = $effect->source->card . '#' . $effect->line;
        if (EffectStep::FinishEffect === $step->step) {
            $this->seen['entered'][$effect->source->card] = true;
            $this->seen['finished'][$line] = true;
        }
        if (EffectStep::ResolveInstruction !== $step->step) {
            return;
        }
        $verb = (string) ($step->revealed['verb'] ?? '');
        foreach ((array) ($step->revealed['gigs'] ?? []) as $gig) {
            if ($gig['from'] !== $gig['to']) {
                $this->seen['moved'][$verb . ' ' . $line] = true;
                if ('steal' === $verb) {
                    $this->seen['stolen'][$line] = true;
                }
            }
        }
    }

    private function table(GameState $state): void
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->cards(ZoneKind::Field) as $card) {
                $this->seen['entered'][$card->card] = true;
            }
            foreach ($seat->cards(ZoneKind::Legends) as $card) {
                if ($card->faceUp) {
                    $this->seen['entered'][$card->card] = true;
                }
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Rule 164.2 — the two abilities **every** Basic Rune has, and the undo of each.
 *
 * ```
 * 164.2.a. [E]: [Reaction] — Add [1].
 * 164.2.b. Recycle this: [Reaction] — Add [C].
 * ```
 *
 * They are written together because they are one card's two abilities, and because the ORDER in
 * which they are used is what decides whether anything can be taken back.
 *
 * **A rune can give both.** Exhausting it pays 164.2.a's cost and adds Energy; Recycling it
 * afterwards pays 164.2.b's own cost — the card itself — and adds Power. Nothing forbids the
 * sequence, and a docblock claiming "Energy *or* Power" would be a claim the code disproves in
 * two clicks. What the sequence costs is the undo: a rune that was exhausted first has already
 * given something no undo can take back cleanly, so Recycling it is final (see `$floatingRunes`
 * on `Boardgame`).
 *
 * <a id="chain"></a>
 * **The missing Chain costs nothing here, and that is a RULE and not a coincidence.** Both are
 * `[Add]` abilities — 429.1 defines Adding as putting resources into a Rune Pool — and the
 * rulebook singles that shape out four times over:
 *
 * ```
 * 429.2.   Triggered and activated abilities that Add resources resolve as soon as they are
 *          finalized.
 * 429.2.a. Priority and Focus will NOT pass from Add abilities being finalized or resolving,
 *          and will resolve before any other outstanding items on the chain are finalized.
 * 400.2.   When an Ability with the [Add] action is finalized it resolves immediately.
 * 337.2.   ...an ability that Adds resources, it resolves immediately — Move to Step 4.
 * ```
 *
 * So nothing can be played in response to exhausting a rune or Recycling one, ever — not
 * because this engine has no Chain, but because the rules never open a window. The corpus says
 * it on the cards themselves: `Seal of Discord` (Gear) reads
 * `[E]: [Reaction] — [Add] [Chaos]. (Abilities that add resources can't be reacted to.)`
 *
 * Two consequences worth keeping:
 *
 * - **resolving where the ability is activated is correct**, and stays correct when the Chain
 *   arrives. Of everything a Chain-less engine does, this is the one thing it does exactly
 *   right, so the day `LayersResolver` is written, this class does not move.
 * - **the shape is not about runes.** 429.2 talks about `[Add]` abilities, and a Seal is a
 *   *Gear* doing the same thing from another zone. When Gear can be played, its `[E]: Add`
 *   joins this path rather than growing one of its own — what is rune-specific here is the
 *   *cost* (a card on the board, its own Recycle), never the resolution.
 *
 * 429.2.b marks the boundary not to cross: **spells** that Add resources do linger on the
 * Chain like anything else. The exemption belongs to abilities.
 *
 * **What it skips second: the domain.** A `CardInstance` carries a `cardId` and a zone, never a
 * type or a Domain — this whole layer is a pure function of a board and knows no corpus. The
 * Domain of the Power a Recycle adds (164.2.b.1) is therefore an ARGUMENT, resolved by the
 * caller that can read the card. Same shape as `Boardgame::recordRecycledRunes()`.
 *
 * <a id="undo"></a>
 * **The two undos are NOT game actions, and the distinction is load-bearing.** No rule readies a
 * rune on demand — 315.1.b readies at the Awaken Phase — and no rule un-Recycles anything. They
 * exist because a screen has clicks and a click can be a mistake, and they are bounded by the
 * one thing that makes a mistake reversible: **what the rune produced must still be unspent**.
 * Once its Energy or its Power has paid for something, the gesture has consequences elsewhere
 * and stops being defaisable — the refusal is the same shape as a rule violation so the caller
 * has one thing to catch, but the `rule` it cites is the ability being undone, never a rule
 * that would authorise the undo.
 */
final class RuneAbilities
{
    /** 164.2.a — one Energy per rune exhausted, and Energy has no Domain (163.1.a). */
    private const ENERGY_PER_RUNE = 1;

    /** 164.2.b — one Power, of the Domain of the rune being Recycled (164.2.b.1). */
    private const POWER_PER_RUNE = 1;

    /**
     * Rule 164.2.a — exhaust a readied rune on the board, add 1 Energy to its controller's
     * Rune Pool (166.1).
     *
     * @throws TurnRuleViolationException
     */
    public function exhaust(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $rune = $this->runeOnBoard($game, $seatIndex, $instanceId);

        if ($rune->isExhausted()) {
            throw new TurnRuleViolationException(
                'Rule 164.2.a: this rune is already exhausted, so its cost cannot be paid again.',
                '164.2.a',
            );
        }

        $rune->setExhausted(true);
        $player = $game->player($seatIndex);
        $player->setEnergy($player->energy() + self::ENERGY_PER_RUNE);

        return $rune;
    }

    /**
     * The undo of 164.2.a — see the class docblock: this is not a rule.
     *
     * The guard is the Energy itself. Spending is what makes a gesture irreversible, so the
     * Energy this rune produced has to still be in the pool — and it is taken back out, which is
     * also what stops an undo from minting Energy out of an exhausted rune nobody paid for.
     *
     * @throws TurnRuleViolationException
     */
    public function readyBack(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $rune = $this->runeOnBoard($game, $seatIndex, $instanceId);

        if (!$rune->isExhausted()) {
            throw new TurnRuleViolationException('This rune is already readied.', '164.2.a');
        }

        $player = $game->player($seatIndex);
        if (!$player->spendEnergy(self::ENERGY_PER_RUNE)) {
            throw new TurnRuleViolationException(
                'Rule 164.2.a: the Energy this rune produced has been spent, so exhausting it cannot be undone.',
                '164.2.a',
            );
        }

        $rune->setExhausted(false);

        return $rune;
    }

    /**
     * Rules 164.2.b and 416.1.b — Recycle a rune from the board to the **bottom of its owner's
     * Rune Deck**, and add 1 Power of its Domain.
     *
     * **416.5.a does not apply here and that is why this can exist at all.** Two or more runes
     * Recycled *simultaneously* go back in the order of their owner's choosing, which is a
     * player decision this engine cannot take — it is why `Recycle::toRuneDeck()` is absent. One
     * rune has no order to choose, so 164.2.b is implementable today while `Recycle` stays
     * honest about the plural case.
     *
     * A rune Recycled while still READIED is remembered as floating: it can be taken back, and
     * it still counts. One already exhausted gave its Energy and is gone for good.
     *
     * @throws TurnRuleViolationException
     */
    public function recycle(Boardgame $game, int $seatIndex, string $instanceId, string $domain): CardInstance
    {
        $rune = $this->runeOnBoard($game, $seatIndex, $instanceId);
        $player = $game->player($seatIndex);
        $wasUsed = $rune->isExhausted();

        $player->base->remove($instanceId);
        $rune->moveTo(ZoneId::RuneDeck);
        // 416.1: on the BOTTOM. The top of an ordered zone is the END of its list — the
        // convention `Zone::add()` documents and `Draw::fromMainDeck()` reads — so the bottom is
        // position 0, exactly as `Recycle::toMainDeck()` places its cards.
        $player->runeDeck->insertAt(0, $rune);
        // A rune in a deck has no exhausted state; leaving one behind would come back readied or
        // not depending on how it left, which is the kind of thing nothing would notice for weeks.
        $rune->setExhausted(false);

        $player->addPower($domain, self::POWER_PER_RUNE);
        $game->recordRecycledRunes($seatIndex, $domain);

        if (!$wasUsed) {
            $game->markRuneFloating($seatIndex, $instanceId);
        }

        return $rune;
    }

    /**
     * The undo of 164.2.b — see the class docblock: this is not a rule either.
     *
     * Two guards, and they say different things. The rune must be **floating** — an exhausted
     * rune spent its stay and its recycle is final — and the Power it produced must still be
     * unspent, for the same reason the Energy must be.
     *
     * @throws TurnRuleViolationException
     */
    public function takeBack(Boardgame $game, int $seatIndex, string $instanceId, string $domain): CardInstance
    {
        if (!$game->isFloatingRune($seatIndex, $instanceId)) {
            throw new TurnRuleViolationException(
                'Rule 416.1: only a rune Recycled unused this Main Phase can be taken back.',
                '416.1',
            );
        }

        $player = $game->player($seatIndex);
        $rune = $player->runeDeck->find($instanceId);

        if ($rune === null) {
            // The list said it was there. Something else moved it — a shuffle, a draw, an effect
            // — and putting a card back from a state we no longer recognise would invent one.
            $game->forgetFloatingRune($seatIndex, $instanceId);

            throw new TurnRuleViolationException(
                'This rune is no longer where it was Recycled to.',
                '416.1.b',
            );
        }

        if (!$player->spendPower($domain, self::POWER_PER_RUNE)) {
            throw new TurnRuleViolationException(
                'Rule 164.2.b: the Power this rune produced has been spent, so recycling it cannot be undone.',
                '164.2.b',
            );
        }

        $player->runeDeck->remove($instanceId);
        $rune->moveTo(ZoneId::Base);
        // It was readied when it left — that is what made it floating — so it comes back readied.
        $rune->setExhausted(false);
        $player->base->add($rune);

        $game->forgetFloatingRune($seatIndex, $instanceId);
        $game->forgetRecycledRune($seatIndex, $domain);

        return $rune;
    }

    /**
     * The rune this seat controls, on the board.
     *
     * It checks the ZONE and not the card: 107.1.c puts runes and permanents in the same Base,
     * and this layer cannot tell them apart. What it can guarantee is that the instance is
     * where the ability says it is — the caller resolved the card and knows it is a rune, and
     * the two checks together are the whole of it.
     *
     * @throws TurnRuleViolationException
     */
    private function runeOnBoard(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $rune = $game->player($seatIndex)->base->find($instanceId);

        if ($rune === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 107.1.c: seat %d controls no rune "%s" on the board.', $seatIndex, $instanceId),
                '107.1.c',
            );
        }

        return $rune;
    }
}

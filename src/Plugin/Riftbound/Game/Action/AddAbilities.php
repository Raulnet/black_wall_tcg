<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Rule 430 — the abilities that **Add** resources to a Rune Pool, and the undo of each.
 *
 * **Two costs, one action.** What differs between the abilities this class performs is what they
 * cost, never what they do — and the cost is what decides whether the gesture can be taken back:
 *
 * | Cost | Who has it | Rule |
 * |---|---|---|
 * | exhaust this | every Basic Rune, and every Gear whose text says so | 164.2.a, and the card's own text |
 * | Recycle this | every Basic Rune, and nothing else here | 164.2.b |
 *
 * **It was called `AddAbilities` and the name was already wrong when it was written.** 430.2
 * talks about `[Add]` abilities, not about runes: `Seal of Discord` is a **Gear** reading
 * `[E]: [Reaction] — [Add] [Chaos]`, and 27 cards of the corpus carry that same shape. What is
 * rune-specific is the *rule-granted* half — 164.2 gives its two abilities to every Basic Rune
 * without printing them, which is why a rune's CardAst artifact is **empty** while a Seal's
 * carries its ability in full.
 *
 * **A rune can give both, and that sequence is the one players actually play.** Exhausting it
 * pays 164.2.a's cost and adds Energy; Recycling it afterwards pays 164.2.b's own cost — the card
 * itself — and adds Power. Nothing forbids the sequence, and a docblock claiming "Energy *or*
 * Power" would be a claim the code disproves in two clicks.
 *
 * **It costs nothing in undo either**, which is a correction of what this paragraph used to say.
 * It claimed such a Recycle was final, "because the rune has already given something no undo can
 * take back cleanly" — and that was one gesture read as two. Each undo reclaims what ITS OWN
 * ability produced: `takeBack()` the Power, `readyBack()` the Energy, each guarded on that
 * resource alone. The rune comes back in the state it left in, so the two compose in any order
 * and neither can hand anything back twice. See `takeBack()` `#exhausted` and `$floatingRunes` on
 * `Boardgame`.
 *
 * <a id="chain"></a>
 * **The missing Chain costs nothing here, and that is a RULE and not a coincidence.** Both are
 * `[Add]` abilities — 430.1 defines Adding as putting resources into a Rune Pool — and the
 * rulebook singles that shape out four times over:
 *
 * ```
 * 430.2.   Triggered and activated abilities that Add resources resolve as soon as they are
 *          finalized.
 * 430.2.a. Priority and Focus will NOT pass from Add abilities being finalized or resolving,
 *          and will resolve before any other outstanding items on the chain are finalized.
 * 401.2.   When an Ability with the [Add] action is finalized it resolves immediately.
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
 * - **the shape is not about runes.** 430.2 talks about `[Add]` abilities, and a Seal is a
 *   *Gear* doing the same thing from another zone. When Gear can be played, its `[E]: Add`
 *   joins this path rather than growing one of its own — what is rune-specific here is the
 *   *cost* (a card on the board, its own Recycle), never the resolution.
 *
 * 430.2.b marks the boundary not to cross: **spells** that Add resources do linger on the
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
final class AddAbilities
{
    /**
     * <a id="menage"></a>
     * ## Rules 319.6 and 319.7 — every one of these four gestures owes a Cleanup
     *
     * ```
     * 319.6. After any number of Game Objects enter or leave the Board
     * 319.7. After the status of any number of Game Objects changes for any reason
     * ```
     *
     * Both apply here and neither used to be posted. Exhausting a rune changes its status (416);
     * Recycling one takes it **off the Board** to the bottom of a Rune Deck (417.1.b). The two
     * undos are the same two facts read backwards, so they post the same two triggers.
     *
     * **The site is here because this class is the shared one**, and that is the whole point of
     * moving it (task-19, slice 5.1.1). `PlayCard::pay()` used to post `StatusChanged` after each
     * source it activated, and the session path — `RiftboundAddAbilityAction`, the `add:` a player
     * clicks — posted nothing at all: the same gesture owed a Cleanup down one road and not down
     * the other. Since 5.1.1 a CPU seat takes the player's road, so the defect stopped being
     * someone else's. Posting it in the action both roads cross makes the rule hold **by
     * construction** rather than by two callers remembering.
     *
     * **Recycling posts 319.6 and not 319.7**, and that is a reading rather than a preference: the
     * rune leaves the Board, which is what 319.6 names. It also clears its exhausted flag on the
     * way out, but a card in a deck has no status to speak of — describing that as a status change
     * would name the smaller of the two facts.
     *
     * **A Cleanup posted during a Cleanup is absorbed** (322.1, `Cleanup::perform()` returning
     * `iterations: 0`), and posting one twice in a row is harmless — the second finds a board
     * nothing has changed and stops after one pass. That is why the redundant site in
     * `PlayCard::pay()` was *removed* rather than merely tolerated: harmless is not the same as
     * having one writer.
     */
    public function __construct(
        private readonly Cleanup $cleanup,
    ) {
    }

    /**
     * Exhaust a readied card on the board and Add what its ability says (166.1).
     *
     * **What it adds is an argument, not a constant.** A Basic Rune adds 1 Energy because 164.2.a
     * says so; `Seal of Discord` adds 1 Chaos Power because its text says so; `ogs-014-024` adds
     * 2 Energy. The caller resolved the ability — from the rule for a rune, from the compiled
     * corpus for anything else — and this layer performs it without knowing which.
     *
     * @throws TurnRuleViolationException
     */
    public function exhaust(Boardgame $game, int $seatIndex, string $instanceId, AddAbility $adds): CardInstance
    {
        $card = $this->onBoard($game, $seatIndex, $instanceId);

        if ($card->isExhausted()) {
            throw new TurnRuleViolationException(
                'Rule 416.1: this card is already exhausted, so an exhaust cost cannot be paid with it.',
                '416.1',
                RefusalCode::CardAlreadyExhausted,
            );
        }

        // 415.3.a / 445.2.a (task-211) — le coût d'un `[Add]` est un Exhaust, et il ne CRIE PAS : le paiement qu'il sert
        // peut être défait (`#undo`), et un fait que la règle reprend ne doit rien faire partir — la stance de
        // `GameEvent::AbilityActivated` `#pas-un-add` ({@see Exhaust} `#pas-un-add`).
        $card->setExhausted(true);
        $this->add($game, $seatIndex, $adds);
        // 319.7 — the status of a Game Object just changed (416). See `#menage`.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);

        return $card;
    }

    /**
     * <a id="payer-pour-ajouter"></a>
     * **204.3.a / 430.2 — « *[E]: Pay any amount of Energy to [Add] that much [A]* »** (`Ancient
     * Henge`, task-171) : épuiser la carte, retirer `$amount` Energy du pool LIBRE (une poche fléchée
     * n'a pas été écrite pour payer ce coût, 377.2.b), puis ajouter `$amount` fois ce que `$unit`
     * décrit. Aucune annulation n'existe : ce qui a été payé n'est pas un produit d'`[Add]` à reprendre
     * (`#undo`), donc l'offre ne propose jamais de défaire ce geste.
     *
     * @throws TurnRuleViolationException
     */
    public function exhaustPaying(Boardgame $game, int $seatIndex, string $instanceId, int $amount, AddAbility $unit): CardInstance
    {
        $card = $this->onBoard($game, $seatIndex, $instanceId);
        $player = $game->player($seatIndex);

        if ($card->isExhausted()) {
            throw new TurnRuleViolationException(
                'Rule 416.1: this card is already exhausted, so an exhaust cost cannot be paid with it.',
                '416.1',
                RefusalCode::CardAlreadyExhausted,
            );
        }

        if ($amount < 1 || $player->energy() < $amount) {
            throw new TurnRuleViolationException(
                sprintf('Rule 204.3.a: %d Energy cannot be paid from a pool of %d.', $amount, $player->energy()),
                '204.3.a',
                RefusalCode::CostNotPayable,
            );
        }

        // `Exhaust` `#pas-un-add` — même geste, même silence.
        $card->setExhausted(true);
        $player->setEnergy($player->energy() - $amount);
        $this->add($game, $seatIndex, new AddAbility($unit->resource, $unit->domain, $amount));
        // 319.7 — the status of a Game Object just changed (416). See `#menage`.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);

        return $card;
    }

    /**
     * The undo of an exhaust — see the class docblock: this is not a rule.
     *
     * The guard is the resource itself. Spending is what makes a gesture irreversible, so what
     * the card produced has to still be in the pool — and it is taken back out, which is also
     * what stops an undo from minting resources out of a card nobody paid for.
     *
     * @throws TurnRuleViolationException
     */
    public function readyBack(Boardgame $game, int $seatIndex, string $instanceId, AddAbility $adds): CardInstance
    {
        $rune = $this->onBoard($game, $seatIndex, $instanceId);

        if (!$rune->isExhausted()) {
            throw new TurnRuleViolationException(
                'This card is already readied.',
                '416.1',
                RefusalCode::CardAlreadyReadied,
            );
        }

        if (!$this->takeBackResources($game, $seatIndex, $adds)) {
            throw new TurnRuleViolationException(
                'Rule 430.1: what this card added has been spent, so exhausting it cannot be undone.',
                '430.1',
                RefusalCode::AddedResourcesSpent,
            );
        }

        $rune->setExhausted(false);
        // 319.7 — a status change is a status change whichever way it goes (`#menage`).
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);

        return $rune;
    }

    /**
     * Rules 164.2.b and 417.1.b — Recycle a rune from the board to the **bottom of its owner's
     * Rune Deck**, and add 1 Power of its Domain.
     *
     * **417.5.a does not apply here and that is why this can exist at all.** Two or more runes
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
        $rune = $this->onBoard($game, $seatIndex, $instanceId);
        $player = $game->player($seatIndex);
        $wasUsed = $rune->isExhausted();

        $player->base->remove($instanceId);
        $rune->moveTo(ZoneId::RuneDeck);
        // 417.1: on the BOTTOM. The top of an ordered zone is the END of its list — the
        // convention `Zone::add()` documents and `Draw::fromMainDeck()` reads — so the bottom is
        // position 0, exactly as `Recycle::toMainDeck()` places its cards.
        $player->runeDeck->insertAt(0, $rune);
        // A rune in a deck has no exhausted state; leaving one behind would come back readied or
        // not depending on how it left, which is the kind of thing nothing would notice for weeks.
        // What it left in is remembered on the board instead — `Boardgame::$floatingRunes`.
        $rune->setExhausted(false);

        $this->add($game, $seatIndex, AddAbility::recycledRunePower($domain));
        $game->recordRecycledRunes($seatIndex, $domain);
        $game->markRuneFloating($seatIndex, $instanceId, $wasUsed);
        // 417.1.b — le QUATRIÈME site du cri de la 417, et le seul qui ne passe pas par
        // `Recycle::toMainDeck()` : la destination est le Rune Deck. Un acte, une carte
        // ({@see GameEvent::Recycle} `#un-cri-par-acte`) — la 417.5.a interdit d'en recycler
        // plusieurs ici, donc le participant est toujours seul.
        $game->emit(new EmittedEvent(GameEvent::Recycle, $seatIndex, null, [$instanceId]));
        // 319.6 — the rune just LEFT the Board (417.1.b), which is the larger of the two facts
        // this gesture produces. See `#menage`.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        return $rune;
    }

    /**
     * The undo of 164.2.b — see the class docblock: this is not a rule either.
     *
     * Two guards, and they say different things. The rune must be **floating** — Recycled this
     * Main Phase, so still recorded — and the Power it produced must still be unspent, which is
     * what makes an undo an undo.
     *
     * <a id="exhausted"></a>
     * **It takes back the Power and NOTHING else**, which is why a rune Recycled while already
     * exhausted can come back too. It returns in the state it left in (`Boardgame` `#exhausted`),
     * so the Energy that 164.2.a's exhaust produced stays produced, and undoing THAT stays the
     * job of `readyBack()`, with its own guard on its own resource. The two undos compose; they
     * do not overlap. Excluding an exhausted rune here — the first version did — made the
     * commonest sequence in play the one thing no click could take back.
     *
     * @throws TurnRuleViolationException
     */
    public function takeBack(Boardgame $game, int $seatIndex, string $instanceId, string $domain): CardInstance
    {
        if (!$game->isFloatingRune($seatIndex, $instanceId)) {
            throw new TurnRuleViolationException(
                'Rule 417.1: only a rune Recycled this Main Phase can be taken back.',
                '417.1',
                RefusalCode::RuneNotFloating,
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
                '417.1.b',
                RefusalCode::RecycledRuneMoved,
            );
        }

        if (!$this->takeBackResources($game, $seatIndex, AddAbility::recycledRunePower($domain))) {
            throw new TurnRuleViolationException(
                'Rule 164.2.b: the Power this rune produced has been spent, so recycling it cannot be undone.',
                '164.2.b',
                RefusalCode::AddedResourcesSpent,
            );
        }

        $player->runeDeck->remove($instanceId);
        $rune->moveTo(ZoneId::Base);
        // In the state it left in, and that is the whole of `#exhausted`: a rune that had already
        // paid 164.2.a's cost comes back exhausted, so this undo hands back the Power and never
        // the Energy. Reading the instance would answer `false` every time — `recycle()` clears
        // the flag on purpose, because a rune sitting in a deck has no exhausted state.
        $rune->setExhausted($game->floatingRuneWasExhausted($seatIndex, $instanceId));
        $player->base->add($rune);

        $game->forgetFloatingRune($seatIndex, $instanceId);
        $game->forgetRecycledRune($seatIndex, $domain);
        // 319.6 — and it just came back ON the Board, which is the same rule read the other way.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        return $rune;
    }

    /**
     * 430.1 — put the resources in, wherever they came from.
     *
     * <a id="pourquoi-public"></a>
     * **Public since task-51**, and for the reason `ExecutableEffect::AddResource` `#pas-runes`
     * names: the general pipeline's `[Add]` handler (`EffectExecutor`) credits through this exact
     * method rather than reposing a second write to the pool — the one thing `.agent/moteur.md`
     * (activées-fenetres) pointed at as the family this class already covered.
     */
    public function add(Boardgame $game, int $seatIndex, AddAbility $adds): void
    {
        $player = $game->player($seatIndex);

        // 377.2.b — **une ressource FLÉCHÉE n'entre pas dans le pool libre** (task-104) : « *[Add]
        // 2. Use only to play spells* » met son Energy dans une POCHE, dont la borne décide ce
        // qu'elle peut payer ({@see \App\Plugin\Riftbound\Game\RunePocket} `#une-poche`). Le
        // pool reste UN pool — la 316.3 les vide ensemble —, et un `[Add]` sans borne écrit
        // exactement où il écrivait.
        if ($adds->purpose !== null) {
            $pocket = $player->pocketFor($adds->purpose);

            if ($adds->isEnergy()) {
                $pocket->addEnergy($adds->amount);

                return;
            }

            $pocket->addPower($adds->poolKey(), $adds->amount);

            return;
        }

        if ($adds->isEnergy()) {
            $player->setEnergy($player->energy() + $adds->amount);

            return;
        }

        $player->addPower($adds->poolKey(), $adds->amount);
        // 430.5 (task-180) — l'Energy qu'un même geste ajoute à côté (`AddAbility` `#deux-ressources`).
        $player->setEnergy($player->energy() + $adds->energyAlongside);
    }

    /**
     * The same amount, back out — the whole of what makes an undo an undo.
     *
     * <a id="une-seule-lecture"></a>
     * **The question is asked by `AddAbility::stillInPool()` and nowhere else** (task-33,
     * 2026-08-26). It used to be asked here, by a `spend*()` call that checks and subtracts in one
     * breath — fine for an executor, useless to an **offer**, which needs the answer without the
     * subtraction. Two readings of the pool would have had to agree to the byte, so there is one:
     * this method asks, then spends unconditionally. The `spend*()` return value is therefore
     * redundant and deliberately ignored.
     */
    private function takeBackResources(Boardgame $game, int $seatIndex, AddAbility $adds): bool
    {
        $player = $game->player($seatIndex);

        if (!$adds->stillInPool($player)) {
            return false;
        }

        // `#lannulation-suit-la-ressource` — ce qu'une poche a reçu en repart, jamais du pool libre :
        // `stillInPool()` vient de répondre sur cette poche-là.
        if ($adds->purpose !== null) {
            $pocket = $player->pocketFor($adds->purpose);

            if ($adds->isEnergy()) {
                $pocket->takeEnergy($adds->amount);

                return true;
            }

            $pocket->takePower($adds->poolKey(), $adds->amount);

            return true;
        }

        if ($adds->isEnergy()) {
            $player->setEnergy($player->energy() - $adds->amount);

            return true;
        }

        $player->spendPower($adds->poolKey(), $adds->amount);
        $player->setEnergy($player->energy() - $adds->energyAlongside);

        return true;
    }

    /**
     * The card this seat controls, on the board.
     *
     * It checks the ZONE and not the card: 107.1.c puts runes and permanents in the same Base,
     * and this layer cannot tell them apart. What it can guarantee is that the instance is
     * where the ability says it is — the caller resolved the card and knows what its ability
     * adds, and the two checks together are the whole of it.
     *
     * @throws TurnRuleViolationException
     */
    private function onBoard(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $card = $game->player($seatIndex)->base->find($instanceId);

        if ($card === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 107.1.c: seat %d controls no card "%s" on the board.', $seatIndex, $instanceId),
                '107.1.c',
                RefusalCode::CardNotOnBoard,
            );
        }

        return $card;
    }
}

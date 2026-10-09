<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **Une instruction INERTE à la résolution** — imprimée, compilée, et sans rien à faire quand elle
 * s'exécute, parce que la zone qu'elle exige de son objet n'est jamais celle où il est (task-203,
 * [ADR 0129](../../../../../docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md)).
 *
 * ```
 * 359.3.d.   Otherwise, execute the game effect of the spell, from top to bottom of the rules text of the
 *            card and then place the card in the Trash of the owning player.
 * 359.3.e.6. Instructions that can't be followed, either because of illegal targets or other circumstances,
 *            are ignored.
 * 420.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 420.3.c.   If there are no eligible cards to Play when instructed to Play in this manner, then nothing
 *            happens and resolution continues.
 * ```
 *
 * <a id="la-lecture-litterale"></a>
 * ## La lecture A, et le seul occupant de cette sorte
 *
 * « *you may play THIS from your trash* » (`Death from Below`) et « *Its controller may play THIS spell
 * again* » (`Dancing Grenade`) s'exécutent pendant que le sort résout : la carte est l'item qui résout,
 * sur la Chain, et elle n'est placée au Trash qu'APRÈS son texte (359.3.d). L'instruction est vérifiée à
 * son exécution (359.3.f.2) : il n'y a rien à jouer depuis le Trash, ni depuis la main (420.1.a), donc
 * rien ne se passe et la résolution continue (420.3.c, 359.3.e.6). **Rien ne s'offre, rien ne se
 * mémorise, rien ne se rejoue** — l'instruction reste dans l'effet pour que la mesure et le journal la
 * voient (`RiftboundPlayCardAction::resolve()`, `detail.inert_instruction`), au lieu de disparaître en
 * silence.
 *
 * **Ce n'est PAS un refus** : la carte est jouable, sa première phrase s'exécute ; c'est la sœur du
 * déclencheur inerte (`EventProducer` `#grain`) à l'échelle d'une instruction. La lecture B (un rejeu
 * différé une fois la carte au Trash) est nommée dans l'ADR et n'est pas écrite.
 */
final readonly class InertInstruction implements CompiledInstruction
{
    /**
     * @param string $instruction ce que la carte imprime, au vocabulaire du compilateur
     *                            (`play:self:from:trash`, `play:self:by:controller_of_binding`)
     * @param string $rule        la règle qui la rend inerte
     */
    public function __construct(
        public string $instruction,
        public string $rule = '419.3.c',
    ) {
    }

    public function rule(): string
    {
        return $this->rule;
    }

    public function label(): string
    {
        return 'inert:' . $this->instruction;
    }

    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}

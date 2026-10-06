<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **424 — révéler des cartes D'UN DECK : le passage obligé** (task-189).
 *
 * ```
 * 424.1.     Revealing is the act of presenting a card to all players from a zone that one or more
 *            players do not have access to the information of.
 * 424.1.a.2. Cards remain in the zone they are being Revealed from.
 * 369.1.     A Replacement Effect can usually be identified by the presence of the terms "as,"
 *            "would," or "instead."
 * ```
 *
 * <a id="le-passage-oblige"></a>
 * ## Toute révélation depuis un deck traverse CETTE fonction
 *
 * Le moteur révèle depuis un deck en quatre fonctions (relevé de la task-189, refait au `grep` de
 * tout ce qui crie `GameEvent::Reveal`) : l'instruction `reveal` d'un lot du dessus
 * (`EffectExecutor::reveal()` — `Apprentice Smith`, `Pakaa Protector`, `Ravenbloom Conservatory`, le
 * lot compté de `Teemo, Strategist`), le lot montré d'une sélection (`PlayCard::revealThePool()`,
 * qui sert aussi la révélation « *until* » — `Rek'Sai, Swarm Queen`, `Void Rush`, `Void Burrower`,
 * `Blind Fury`, `Dazzling Aurora`), la carte révélée parmi celles qu'un regard a ouvertes
 * (`PlayCard::takeRevealed()` — `Ornn, Blacksmith`, `Double Trouble`, `Rift Herald`) et la rune du
 * dessus d'un Reflexive Trigger (`EffectExecutor::createReflexiveBranch()` — `Twisted Fate, Gambler`).
 * Les quatre autres cris `Reveal` du moteur ne sont pas des révélations DEPUIS UN DECK : une main
 * (424.3.a) et trois cartes face cachée qui changent de zone (421.4). Ils n'y passent pas.
 *
 * **Un passage et non cinq appels ajoutés à la main** : un Replacement de l'événement « révéler
 * depuis un deck » (369.1, `Void Hatchling`) se lit ICI, donc le site qui s'écrira demain est couvert
 * sans qu'on y pense — et un site qui l'éviterait se verrait au `grep`, puisque le cri n'est plus
 * posé ailleurs.
 *
 * <a id="une-fois-pour-n-cartes"></a>
 * **UN événement pour les N cartes**, source `null`, les instances en participants — la forme que
 * `GameEvent::Reveal` `#une-fois-pour-n-cartes` fixe : la 424.3 décrit UNE action. **Un deck vide ne
 * crie pas** : un événement sans participant dirait qu'une révélation a eu lieu là où rien n'a été
 * présenté. Le siège est celui qui RÉVÈLE (411.1), qui est ici toujours le propriétaire du deck :
 * aucun site de ce moteur ne fait révéler le deck d'un autre (`Blind Fury` fait révéler CHAQUE
 * adversaire, depuis le sien).
 */
final readonly class RevealFromDeck
{
    public function __construct(
        // 363 — de quoi dire si une source porte « *If you would reveal cards from a deck, look at the
        // top card first* » ({@see PrintedCharacteristics} `#ce-quelle-regarde-avant-de-reveler`).
        // `null` est le régime d'un plateau monté à la main : rien n'y remplace une révélation.
        private ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * <a id="regarder-dabord"></a>
     * **370.1.c — la source dont le regard doit précéder cette révélation, ou `null`** : la première
     * source du siège qui révèle ({@see LookBeforeReveal} `#les-sources`) qui porte le Replacement et ne
     * l'a pas encore appliqué à cet événement (370.2, `#les-marques`). Le site s'arrête AVANT de lire les
     * cartes qu'il présentera, pose la question, et reprend une fois répondue.
     *
     * Les marques vivent sur l'item qui résout — celui du dessus de la Chain (340.1) ; sans item, aucune
     * marque ne pourrait tenir la 370.2, et aucun site de ce moteur ne révèle hors d'une résolution.
     */
    public function lookFirst(Boardgame $game, int $revealer, int $rank): ?string
    {
        $item = $game->topChainItem();

        if ($this->printed === null || $item === null || $item->choice(LookBeforeReveal::revealedKey($rank)) !== null) {
            return null;
        }

        foreach (LookBeforeReveal::sources($game, $revealer) as $source) {
            if (!$this->printed->looksBeforeRevealing($source->cardId)) {
                continue;
            }

            // <a id="un-regard-par-exemplaire"></a>
            // 370.2 / 136.2.c (task-190) — un porteur qui a son texte N fois a N Replacements, et chacun
            // s'applique une fois à l'événement : N regards. L'exemplaire copié est porté par la carte
            // qui le copie (`TextCopies::copiersOf()`), donc c'est ELLE qui marque le sien.
            $holders = [$source, ...TextCopies::copiersOf($game, $source, $this->printed)];

            foreach ($holders as $holder) {
                if ($item->choice(LookBeforeReveal::key($rank, $holder->instanceId)) === null) {
                    return $holder->instanceId;
                }
            }
        }

        return null;
    }

    /**
     * **424.1 — présenter ces cartes à tous**, en un cri.
     *
     * **Un site qui arriverait ici avec un regard dû LÈVE** : il aurait révélé sans laisser le
     * Replacement s'appliquer (370.1.c), c'est-à-dire moins que la carte sous un verdict jouable — le
     * silence que ce passage existe pour rendre impossible.
     *
     * @param list<CardInstance> $cards dans l'ordre du regard — la carte du dessus d'abord
     * @param int                $rank  le rang du pas qui révèle (`LookBeforeReveal` `#les-marques`)
     */
    public function reveal(Boardgame $game, int $revealer, array $cards, int $rank): void
    {
        if ($cards === []) {
            return;
        }

        if ($this->lookFirst($game, $revealer, $rank) !== null) {
            throw new \LogicException(sprintf(
                'Rule 370.1.c: rank %d reveals from a deck before the look a replacement puts first.',
                $rank,
            ));
        }

        LookBeforeReveal::revealed($game->topChainItem(), $rank);

        $game->emit(new EmittedEvent(
            GameEvent::Reveal,
            $revealer,
            null,
            array_map(static fn (CardInstance $card): string => $card->instanceId, $cards),
        ));
    }
}

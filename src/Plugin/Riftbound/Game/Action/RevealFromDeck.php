<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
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
 * Les cinq autres cris `Reveal` du moteur ne sont pas des révélations DEPUIS UN DECK : une main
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
    /**
     * **424.1 — présenter ces cartes à tous**, en un cri.
     *
     * @param list<CardInstance> $cards dans l'ordre du regard — la carte du dessus d'abord
     */
    public function reveal(Boardgame $game, int $revealer, array $cards): void
    {
        if ($cards === []) {
            return;
        }

        $game->emit(new EmittedEvent(
            GameEvent::Reveal,
            $revealer,
            null,
            array_map(static fn (CardInstance $card): string => $card->instanceId, $cards),
        ));
    }
}

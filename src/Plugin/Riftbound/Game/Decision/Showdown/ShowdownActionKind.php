<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * Les **genres** de geste que la fenêtre d'un Showdown ouvre (347) — le vocabulaire dans lequel une
 * politique de Showdown raisonne, et le seul.
 *
 * Le pendant exact de {@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionActionKind} pour
 * l'autre fenêtre, et il existe pour la raison que ce dernier écrit sous `#trois-et-pas-six` :
 * `Game/` ne connaît pas `Service/`, donc une politique ne découpe jamais un identifiant d'action.
 * {@see \App\Plugin\Riftbound\Service\GameSetup\ShowdownViewFactory} est l'unique traducteur.
 *
 * <a id="trois-comme-la-338-1"></a>
 * ## Trois gestes, parce que la 347 n'en écrit que trois — et les taps qui les préparent
 *
 * ```
 * 347.   During a Showdown, the player with Focus may do one of the following:
 * 347.1. Play a Card or Activated Ability that is legally timed.
 * 347.2. Pass.
 * ```
 *
 * C'est la **même** phrase que la 338.1 à deux mots près, donc le même découpage — et c'est ce qui
 * rend les deux vues jumelles sans les rendre interchangeables : ce qui les sépare n'est pas le
 * genre des gestes mais ce qu'on rend en passant (Priority là-bas, le **Focus** ici) et ce que la
 * fenêtre a autour d'elle ({@see ShowdownView} `#la-fenetre-est-un-lieu`).
 *
 * **Une quatrième valeur qui n'est pas un geste de la 347 : `Add`.** Les deux capacités d'une rune
 * sont `[Reaction]` (164.2.a, 164.2.b), donc la 347.1 les ouvre au Focus, et la 430.3 permet de les
 * activer avant d'annoncer une carte ; mais la 430.2 les résout hors de la Chain et la 430.2.a ne
 * fait pas passer le Focus. Le genre existe pour que la vue CLASSE ce que l'offre porte — une
 * politique ne le choisit jamais ({@see ShowdownView::firstAnswer()}), et les annulations `ready` /
 * `takeback` y tombent avec les deux activations, puisqu'elles partagent le préfixe.
 *
 * Ni `Move` (144.3 le réserve à la Main Phase) : cette absence est un fait de règle et non un
 * périmètre.
 */
enum ShowdownActionKind: string
{
    /**
     * 347.2 — passer le **Focus**, la seconde moitié de la fenêtre.
     *
     * La seule qui ne touche aucun objet, et la seule des trois passes du moteur que la 347.2.a
     * compte pour **fermer** la fenêtre — `pass` (305) finit une phase, `chain:pass_priority` (339)
     * rend la parole sur la Chain, et les confondre est une faute de règle.
     */
    case Pass = 'pass';

    /**
     * 164.2 / 430.3 — un `[Add]` du plateau, tapé avant d'annoncer une carte. **Ce n'est pas une
     * réponse** (430.2.a : le Focus ne passe pas), donc {@see ShowdownView::firstAnswer()} ne le
     * rend jamais : une politique de Showdown ne tape pas d'avance, elle paie sous l'attente `pay`.
     */
    case Add = 'add';

    /** 347.1 / 806.1.c.2 — jouer une carte que le Showdown State autorise, par le Process of Play (349). */
    case Play = 'play';

    /** 347.1 / 347.1.a — activer une capacité légalement timée, qui « *start a Chain as normal* ». */
    case Activate = 'activate';
}

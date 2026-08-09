<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

/**
 * La **forme** d'un deck, à côté de son plan — le second axe de l'étape 4.
 *
 * `DeckArchetype` répond « **comment je gagne** » ; celui-ci répond « **quelle forme a mon
 * plateau** ». Les deux ne se mélangent pas, et c'est pour ça qu'ils sont deux énumérations : un
 * `DeckPlan` qui composerait `swarm` et `voltron` ne voudrait rien dire, alors que composer `aggro`
 * et `control` décrit exactement un midrange.
 *
 * <a id="refutable"></a>
 * **Un modificateur mord avant un archétype, et c'est sa raison d'être.** « Ce deck est aggro » est
 * difficile à démentir ; « ce deck met six corps en jeu au tour 3 » se compte dans une partie, sans
 * interprétation. Dans la boucle de validation du projet — analyse, puis simulation, puis parties
 * réelles — ce sont donc les modificateurs que le temps 2 pourra contredire en premier.
 *
 * **Le vocabulaire est fermé**, comme celui des archétypes, et il vient des notes de conception du
 * projet : Swarm/Zoo (aller large), Voltron (aller haut), Ramp (accélérer les ressources), Engine
 * (une boucle de valeur répétable). Un cinquième se déclare ici, jamais dans une chaîne libre.
 */
enum DeckModifier: string
{
    /** Beaucoup de corps plutôt qu'un gros — le « go wide ». */
    case Swarm = 'swarm';

    /** Peu de corps, mais chargés — le « go tall ». */
    case Voltron = 'voltron';

    /** Des ressources en avance sur le tour : jouer au tour N ce qui appartient au tour N+2. */
    case Ramp = 'ramp';

    /**
     * Une boucle de valeur répétable, distincte d'une combo : le payoff n'est pas ponctuel et
     * énorme, il est cumulatif. **Aucun axe ne le signe aujourd'hui** — voir `ModifierSignature`.
     */
    case Engine = 'engine';
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Information;

/**
 * **Ce qu'un siège a le droit de savoir, case par case** — le vocabulaire fermé de la guideline §2.2
 * (`docs/guideline-ia-coach.md#22-les-cases`). Il nomme ; il ne coche rien, ne valide aucun ensemble
 * (c'est `InformationBoxes`, task 1.5) et ne calcule aucune case de niveau 2 (étape E1, task D).
 *
 * Sept cases en deux familles ({@see InformationFamily}), et chaque case de calcul nomme ce qu'elle
 * **requiert** : un comptage des cartes vues n'a de matière que l'information publique, une probabilité de
 * pioche demande à la fois sa propre decklist et ce qui en a déjà été vu. Les niveaux 1 à 3 ne sont que des
 * préréglages de ces cases ({@see InformationLevel}).
 *
 * <a id="publics"></a>
 * ## Publics, vérifiés au règlement
 *
 * Ce que `public_information` ouvre, chaque numéro relu dans `document/RiftboundCoreRules_en_EN.md` :
 *
 * - la **taille de la main** (108.7.e) et du **Main Deck** (108.4.d) ;
 * - le **Trash** (108.2.d), la **Banishment** (108.6.e), les **Bases** et leurs runes (107.1.d), les
 *   **Battlefields** et ce qui s'y trouve (107.2.c), le contenu de la **Chain** (108.1.b), la **Champion
 *   Zone** (108.3.e), la **Legend Zone** (355.10.a la dit publique) et l'état de tout objet du Play Area
 *   (109, 109.2) ;
 * - la **zone du deck de runes** (108.5) : elle existe et se compte sur la table, son ordre ne se lit pas
 *   (108.5.d, `#prives`) ;
 * - **l'existence d'une carte cachée** (811) : la 811.1.b la pose face cachée à un Battlefield, dans une
 *   Facedown Zone qui est publique alors que la carte y est privée (107.3.f, 129.4) — on sait QU'il y en a
 *   une, jamais LAQUELLE ;
 * - **un équipement déployé** (830) : la 830.1.b.1 permet de jouer un Gear à un Battlefield, où il est
 *   public comme tout Gear du Board (148.1.a.2) ;
 * - **le mulligan, et le nombre de cartes changées** (117) : 117.1 à 117.3 mettent de côté jusqu'à deux
 *   cartes, en piochent autant et les recyclent, sous les yeux de l'adversaire. La 117 ne qualifie pas ce
 *   nombre ; il se lit parce que le geste se fait sur la table et que la taille de la main est publique
 *   (108.7.e).
 *
 * <a id="prives"></a>
 * ## Privés
 *
 * **La main** (108.7.c), **l'ordre du Main Deck** (108.4.e) et **l'ordre du Rune Deck** (108.5.d) — ces
 * deux derniers sont même *Secret* (128.3) : personne, pas même leur propriétaire, ne les lit. Aucune case
 * ne les ouvre en partie ; seule `full_state`, du niveau 3, les contient.
 *
 * <a id="decklist"></a>
 * ## La decklist est celle de la 103, et celle d'en face n'est pas publique
 *
 * Une decklist est ce que la 103 appelle le *deck* d'un joueur : une Champion Legend (103.2), un Main Deck
 * d'au moins 40 cartes dont le Chosen Champion (103.3), douze runes (103.4.a), les Battlefields du mode
 * (103.5). Le règlement ne la rend publique nulle part : **la decklist adverse n'est jamais une information
 * publique : c'est une case du niveau 2** (`opponent_decklist`).
 *
 * <a id="memoire-limitee"></a>
 * ## Point d'extension : la mémoire limitée
 *
 * La guideline nomme une variante du niveau 1 où le siège ne se souvient que des **N dernières cartes du
 * Trash**. Elle n'est pas ici : une case à paramètre n'entre pas dans un enum, et la porter demanderait une
 * case paramétrée à côté de ce vocabulaire, pas un huitième cas.
 */
enum InformationBox: string
{
    /** 103 — la decklist du siège : il connaît la composition de ses piles, jamais leur ordre. */
    case OwnDecklist = 'own_decklist';

    /** 108.7.c — sa propre main, privée pour les autres et lisible par lui. */
    case OwnHand = 'own_hand';

    /** 107, 108, 109 — tout ce que le règlement dit public, `#publics`. */
    case PublicInformation = 'public_information';

    /** 103 — la decklist d'en face, que rien ne rend publique (`#decklist`) : une case du niveau 2. */
    case OpponentDecklist = 'opponent_decklist';

    /** Combien de cartes adverses ont été vues — un compte sur ce que l'information publique a montré. */
    case SeenCardsCount = 'seen_cards_count';

    /** Les probabilités de pioche — sa propre composition, moins ce qui en a déjà été vu. */
    case DrawProbabilities = 'draw_probabilities';

    /** L'état complet, ordres des decks et mains comprises — l'analyse seulement, jamais cochable en partie. */
    case FullState = 'full_state';

    public function family(): InformationFamily
    {
        return match ($this) {
            self::SeenCardsCount, self::DrawProbabilities => InformationFamily::Calcul,
            default => InformationFamily::Information,
        };
    }

    /**
     * Les cases sans lesquelles celle-ci n'a pas de matière — vide pour une case d'information.
     *
     * @return list<self>
     */
    public function requires(): array
    {
        return match ($this) {
            self::SeenCardsCount => [self::PublicInformation],
            self::DrawProbabilities => [self::OwnDecklist, self::SeenCardsCount],
            default => [],
        };
    }
}

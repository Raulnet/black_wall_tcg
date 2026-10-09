<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Ce qu'une politique a le droit de LIRE d'une action** — le vocabulaire fermé des features, et
 * le seul endroit du dépôt où une lecture de plateau devient un nombre destiné à être pondéré.
 *
 * <a id="lecture-jamais-opinion"></a>
 * ## Une feature est une LECTURE, un poids est une OPINION
 *
 * C'est la frontière que toute cette task tient, et elle décide de ce qui a le droit d'entrer ici.
 * `might` est une lecture : la 142.4.b définit la Might courante, le `LayersResolver` la calcule,
 * le Cleanup la compare aux dégâts. « Une grosse unité vaut mieux qu'une petite » est une opinion,
 * elle n'est écrite nulle part dans ce fichier — elle est le **poids** que
 * {@see SeatWeights} porte, et `uniform` refuse d'en choisir un.
 *
 * Le test d'entrée est donc : *le moteur fait-il déjà cette lecture pour une raison de règle ?* Les
 * **neuf** ci-dessous répondent oui, chacune avec son numéro et son lecteur existant. Une dixième
 * qui ne le pourrait pas — « cette carte est-elle bonne », « ce plateau est-il en danger » — serait
 * une heuristique déguisée en donnée, et c'est ce que `docs/PROJECT_GUIDELINES.md` refuse.
 *
 * **Le compte a bougé TROIS fois, et jamais pour améliorer une mesure** : `on_board` (106) est
 * entrée avec la task-36 pour qu'un vecteur puisse **exprimer** l'aveu `ORDER = [Play, Move]`,
 * `might_bonus` (137) avec la task-44 pour qu'une **activation** cesse d'être indiscernable d'une
 * autre (`#pourquoi-une-huitieme`), et `answers_opponent` (338.1.b) avec la task-74 pour qu'un
 * vecteur puisse dire quelque chose de la FENÊTRE et pas seulement de l'objet
 * (`#pourquoi-une-neuvieme`). Les trois fois, la lecture existait déjà dans le moteur.
 *
 * <a id="pourquoi-des-flottants"></a>
 * ## Deux natures dans un seul type
 *
 * Six de ces lectures sont des **booléens** (`0.0` / `1.0`), trois sont des **grandeurs**. Elles
 * partagent le type `float` parce que le contrat du Core n'en connaît qu'un
 * ({@see \App\Core\Contract\FeatureScorerInterface}), et la conséquence est à connaître avant de
 * lire une mesure : sous des poids **uniformes**, une grandeur écrase un booléen — une unité à
 * Might 7 pèse sept fois « elle est ennemie ». Ce n'est pas un défaut à corriger par une
 * normalisation, qui serait un seuil choisi ; c'est ce que `uniform` **est**, et c'est ce que la
 * mesure de la tranche 3 chiffre.
 *
 * <a id="absente"></a>
 * **Une feature qu'une action ne porte pas est ABSENTE, jamais à zéro.** Les deux se comportent
 * pareil dans la somme, et ils ne disent pas la même chose : « cette unité n'est pas épuisée » est
 * une lecture faite, « cette action ne touche aucune unité » est une lecture qui n'avait pas lieu
 * d'être. C'est la discipline de `session_decisions.detail` (`.agent/database.md`) appliquée à un
 * vecteur — et elle se lit dans le journal, où le détail d'un `pass` ne porte aucune feature.
 */
enum ActionFeature: string
{
    /**
     * 142.4.b — la **Might courante** de l'objet que cette action touche, servie par le
     * `LayersResolver` et jamais relue du corpus.
     *
     * C'est la valeur que le Cleanup compare aux dégâts marqués (323.4) et que le Combat additionne
     * (468.3), donc la seule qu'un jugement puisse honnêtement regarder : l'imprimée mentirait dès
     * qu'un `+2 [M] this turn` (479.4), un compteur de Buff (703) ou un Might Bonus (137) est en
     * jeu.
     *
     * Absente pour tout ce qui n'est pas une Unit — la 142.4.b ne parle que d'elles, et
     * `UnitMight::of()` rend `null` ailleurs.
     */
    case Might = 'might';

    /**
     * 355.9.b / 141.1.a.1 — l'objet est-il contrôlé par un **autre siège** que celui qui décide.
     *
     * <a id="l-amie-au-repos"></a>
     * **C'est la lecture qui manquait le plus, et elle est datée.** `FirstLegalTargetPolicy` `#aveu`
     * écrit qu'« *elle vise volontiers une unité amie* » parce que la 355.9.b ne restreint le
     * contrôleur que quand la carte l'écrit, et la 141.1.a.1 met les unités des deux camps au même
     * endroit — donc la tête d'une liste de plateau est aussi souvent amie qu'ennemie.
     * `.agent/mesures.md#duree-cpu-23-2` et `#duree-cpu-23-4` finissent tous deux sur ce constat :
     * un `+2 [M]` et un `[Assault 3]` gaspillés sur une amie au repos.
     *
     * **Ce n'est toujours pas une opinion** : le champ dit *à qui c'est*, jamais s'il faut viser
     * l'un ou l'autre. Un sort qui soigne et un sort qui tue lisent la même valeur et devraient la
     * pondérer en sens opposés — c'est précisément ce qu'un profil mesuré aura à trancher, et ce
     * qu'`uniform` ne tranche pas.
     */
    case EnemyControlled = 'enemy_controlled';

    /**
     * 190.3.a.1 — l'objet est-il **à un Battlefield contesté** (ou l'action y envoie-t-elle
     * quelqu'un).
     *
     * La 190.3.a.1 fait du statut Contested la conséquence d'une unité qui arrive chez quelqu'un
     * d'autre, la 323.12 en fait s'ouvrir un Showdown, et la 466.2.c.1 en fait l'Attacker d'un
     * Combat. C'est donc l'endroit où une Might va réellement servir — la distinction que
     * `#duree-cpu-23-4` nomme sans pouvoir la mesurer (« *un bonus d'attaquant y est presque
     * toujours perdu* » sur une unité au repos ailleurs).
     */
    case ContestedBattlefield = 'contested_battlefield';

    /**
     * 415.1 — l'objet est-il **épuisé**, c'est-à-dire marqué « *spent* ».
     *
     * Une lecture directe de `CardInstance::isExhausted()`, que la 416.3.a redresse à chaque
     * Awakening. Elle dit ce qu'un objet ne peut plus faire ce tour-ci, et c'est ce qui distingue
     * une unité qui va se battre d'une unité qui attend.
     */
    case Exhausted = 'exhausted';

    /**
     * 466.2.c — l'objet porte-t-il une **désignation** d'Attacker ou de Defender, donc participe-t-il
     * au Combat en cours.
     *
     * La 466.2.c.3.a fait du Cleanup (323.2) le seul écrivain de ces désignations, donc la lecture
     * est celle d'un fait posé par le moteur et non d'une dérivation. C'est aussi ce qui rend un
     * `[Assault X]` actif (807.1.d.1) : une Might accordée ne vaut que là.
     */
    case InCombat = 'in_combat';

    /**
     * 163.1 — l'**Energy imprimée** que cette action demande.
     *
     * La seule feature qui ne lise pas le Board mais le coût de la carte, et la seule qui
     * s'applique à une carte de **main** — donc la seule que la 423.1.a puisse regarder
     * ({@see \App\Plugin\Riftbound\Game\Decision\Choice\ChoicePolicy}).
     *
     * <a id="pas-le-reste-a-payer"></a>
     * **Ce n'est PAS « le coût restant après le coup »**, que le cadrage de la task-31 nommait, et
     * l'écart est mesuré plutôt que choisi : le reste-à-payer se dérive du `PaymentSolver`, dont la
     * combinaison de runes est choisie par la politique de **paiement** — et celle-ci répond
     * **après** la politique de Main Phase (`RiftboundAdvanceSession::mainPhase()` appelle
     * `choose()` puis `tapBefore()`). La lecture serait donc périmée à l'instant où elle sert.
     * L'Energy imprimée, elle, est un fait de la carte et vraie aux deux instants.
     */
    case EnergyCost = 'energy_cost';

    /**
     * 106 — l'objet que cette action touche est-il **sur le Board** (107), ou dans une zone hors
     * Board (108) d'où la 420.1.a le fait jouer.
     *
     * <a id="l-ordre-des-genres"></a>
     * ## C'est la connaissance que `ORDER = [Play, Move]` portait, rendue à un POIDS
     *
     * `FirstPlayThenFirstMovePolicy` déclare son ordre de genres et l'explique par une règle : un
     * Move suppose une unité déjà posée (141.1.a.1, 359.2.c) et peut **couper** la phase (452 →
     * 323.8 → 335), là où jouer une carte ne le peut jamais.
     * {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\BestScoreMainPhasePolicy}
     * `#l-ordre-des-genres-disparait` retire cet ordre — et la task-31 a mesuré ce que ça coûte :
     * `best_score:uniform` perd 13-17 contre 20-10 pour l'aveu, « *le siège bouge au lieu de
     * poser* ».
     *
     * Sans cette lecture, **aucun vecteur ne peut exprimer l'aveu**, donc un optimiseur passerait
     * ses générations à le retrouver au lieu de chercher mieux. Avec elle, un poids négatif sur
     * `on_board` dit « poser avant bouger » — et un poids positif dit le contraire, ce qu'aucune
     * politique n'a jamais pu dire.
     *
     * <a id="pourquoi-pas-le-genre"></a>
     * ## Elle lit une ZONE et jamais le verbe de l'action
     *
     * « Cette action est-elle un `play:` ? » se lirait sur l'identifiant, et ce serait une seconde
     * définition du format d'action — ce que `MainPhaseViewFactory` `#prefixe` interdit déjà.
     * `ZoneId::isOnBoard()` est en revanche une lecture que le moteur fait pour une raison de
     * règle : la 124.1 en fait un objet **neuf** quand il franchit la ligne, et la 359.3.e.2 en
     * fait une cible illégale. C'est le test d'entrée de `#lecture-jamais-opinion`, et le verbe ne
     * le passe pas.
     *
     * La conséquence est qu'elle vaut pour les **trois** fenêtres notées : une candidate de la
     * 355.9 est un objet du Board (`1.0`), une candidate de la 423.1.a est une carte de main
     * (`0.0`), et la Champion Zone d'un `play:` (420.1.a, 108.3) tombe du bon côté sans un cas
     * particulier.
     *
     * Absente pour un `pass` (305), qui ne touche aucun objet.
     */
    case OnBoard = 'on_board';

    /**
     * 137 — le **Might Bonus imprimé** de l'objet que cette action touche, c'est-à-dire ce qu'il
     * donnerait à un porteur en lui étant Attaché (137.3).
     *
     * <a id="pourquoi-une-huitieme"></a>
     * ## Pourquoi il en fallait une huitième, et pourquoi c'est celle-là
     *
     * ⚖️ n°1 de la task-44 (option A, Raulnet 2026-08-26). La task fait entrer les **activations**
     * dans ce qu'une politique note, et les sept lectures d'avant ne savaient pas les distinguer :
     * un `[Equip]` (818) et un « *exhaust : draw 1* » portés par la même carte se lisent avec le
     * MÊME vecteur — même Might, même contrôleur, même épuisement, même Location, même coût. Un
     * profil pouvait donc préférer l'un à l'autre, jamais **pour ce qu'il fait**.
     *
     * **C'est une LECTURE et pas une opinion**, et c'est le test d'entrée de
     * `#lecture-jamais-opinion` : le `LayersResolver` la fait déjà pour de bon — `mightBonus()`
     * somme les Might Bonus des cartes attachées dans la couche Arithmetic (479.4) depuis la
     * task-30 —, et la 137.2 en fait une caractéristique imprimée comme la Might. « Un gros bonus
     * vaut mieux qu'un petit » reste une **opinion**, elle vit dans le poids et `uniform` refuse
     * d'en choisir un.
     *
     * <a id="imprimee-et-non-courante"></a>
     * **Elle lit l'IMPRIMÉ là où `might` lit le COURANT, et l'asymétrie est celle de la règle** :
     * la 142.4.b définit une Might courante que quatre sources modulent, alors que la 137.2 ne
     * connaît qu'un nombre écrit sur le carton — rien au règlement ne module un Might Bonus. Lire
     * une valeur « courante » ici demanderait donc un résolveur qui n'a rien à résoudre.
     *
     * **Absente pour tout ce qui n'en porte pas** (`#absente`), c'est-à-dire pour l'immense
     * majorité du corpus : un Might Bonus est imprimé sur un Equipment (150.2), et la 137.2
     * autorise `+0`, qui est un fait et se pose donc à `0.0` — le `null` d'une carte qui n'en a
     * pas est ce qui reste sans clef.
     */
    case MightBonus = 'might_bonus';

    /**
     * 338.1.b — ce geste **répond-il à l'adversaire** : `1.0` quand l'item du dessus de la Chain est
     * contrôlé par un autre siège, `0.0` quand il est à soi.
     *
     * <a id="pourquoi-une-neuvieme"></a>
     * ## La seule lecture que la FENÊTRE ajoute, et le site où le moteur la fait déjà
     *
     * Les huit au-dessus décrivent l'**objet** qu'une action touche, donc `Discipline` note
     * exactement pareil en Main Phase et en réponse à un sort adverse — le vecteur ne savait rien
     * dire de la fenêtre elle-même. Celle-ci est la seule candidate qui passe le test d'entrée
     * (`#lecture-jamais-opinion`, « *le moteur fait-il déjà cette lecture pour une raison de
     * règle ?* »), et le site est nommable : `ChainProcess::finalize()` lit
     * `topChainItem()?->controllerIndex` pour accorder Priority (337.4 / 312.2.c), en écrivant que
     * c'est « *celui dont le contrôleur a quelque chose à défendre* ». Elle n'invente donc aucune
     * lecture ; elle **rend notable** celle que la règle fait déjà.
     *
     * **Ce n'est toujours pas une opinion** : le champ dit *à qui est l'item du dessus*, jamais s'il
     * faut lui répondre. « Ce sort est-il dangereux » serait l'opinion, et le ⚖️ n°3 de la task-74
     * la refuse nommément.
     *
     * <a id="elle-ne-classe-pas-entre-elles"></a>
     * **Elle ne départage AUCUNE réponse entre elles, et c'est voulu** : toutes les réponses d'une
     * même fenêtre portent la même valeur, puisqu'il n'y a qu'un item au dessus de la Chain. Ce
     * qu'elle déplace est le rang de la **passe**, qui ne porte aucune lecture et vaut donc zéro
     * ({@see \App\Plugin\Riftbound\Game\Decision\Reaction\BestScoreReactionPolicy} `#passer`) — donc
     * elle exprime « répondre à l'adversaire vaut mieux que rendre la parole », ou son contraire
     * sous un poids négatif. C'est exactement ce qu'`on_board` a fait pour `ORDER = [Play, Move]`.
     *
     * **Elle est ABSENTE hors de la fenêtre de Reactions** : la Main Phase exige une Chain vide
     * (411.1), donc la question n'y a pas de référent — et `RiftboundActionFeatures::forOffers()`
     * ne la pose jamais, seul `forReactionWindow()` le fait (`#absente`).
     */
    case AnswersOpponent = 'answers_opponent';

    /** La règle qui fonde cette lecture — comme partout ici, chaque valeur cite la sienne. */
    public function rule(): string
    {
        return match ($this) {
            self::Might => '142.4.b',
            self::EnemyControlled => '355.9.b',
            self::ContestedBattlefield => '190.3.a.1',
            self::Exhausted => '415.1',
            self::InCombat => '466.2.c',
            self::EnergyCost => '163.1',
            self::OnBoard => '106',
            self::MightBonus => '137',
            self::AnswersOpponent => '338.1.b',
        };
    }

    /**
     * Le vecteur de poids **uniforme** : chaque lecture à 1, aucune à 0, aucune absente.
     *
     * <a id="uniform"></a>
     * C'est le seul jeu de poids que ce chantier ait le droit d'écrire sans mesure, et il n'est pas
     * un défaut mais une **absence de choix** : mettre toutes les lectures au même rang est la
     * seule façon de n'en préférer aucune. Il est exhaustif à dessein — une feature laissée en
     * dehors serait une opinion (« celle-ci ne compte pas »), et le Core ne pondère que ce qu'on lui
     * donne ({@see \App\Core\Contract\FeatureScorerInterface::score()} `#absente`).
     *
     * @return array<string, float>
     */
    public static function uniform(): array
    {
        $weights = [];
        foreach (self::cases() as $feature) {
            $weights[$feature->value] = 1.0;
        }

        return $weights;
    }
}

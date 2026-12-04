# Cyberpunk TCG — liste des actions du plateau à animer

Liste destinée au designer : chaque ligne est un geste du jeu qui doit se voir sur le plateau.

**D'où elle est tirée.** Du règlement officiel (Comprehensive Rules, révision « NOV 17, 2026 ») et du texte anglais
des 154 cartes du corpus, lu ligne par ligne : chaque ligne imprimée a été lue en instructions dans l'ordre (230 lignes
sur 230), et cette lecture a été relue par un relecteur indépendant. **Il n'y a pas de moteur pour ce jeu** : rien ici
ne vient d'une partie jouée, tout vient d'une règle ou d'une carte qui l'imprime. Les termes anglais sont ceux du
règlement et des cartes.

**Comment la lire.** Les sections 1 à 8 sont les **gestes simples**, un par ligne numérotée. La section 9 donne les
**effets composés, carte par carte** : chaque capacité qui enchaîne plusieurs gestes, pas à pas, chaque pas renvoyant
à la ligne qui l'anime. L'**index « carte → animations »**, à la fin, dit pour chacune des 151 cartes à texte les
lignes qu'elle demande.

**Source** — la dernière colonne de chaque table : un numéro de règle (`9.20.1`), ou une forme du texte des cartes
entre accents graves suivie d'une carte qui l'imprime (`draw` · 004a Lucyna Kushinada). Une ligne sans source n'entre
pas.

**Priorité** — `P1` : la boucle de base, sans elle une partie ne se lit pas. `P2` : les effets de cartes courants.
`P3` : rare, peut partager l'animation d'une ligne voisine.

**Visibilité** — `tous` : les deux joueurs voient la carte. `caché` : le mouvement se voit, la face non.
`privé` : seul le joueur concerné voit la face. `—` : rien à montrer.

**Ce qui a été tranché** — là où le règlement se tait ou se contredit, les lignes suivent les décisions listées à la
fin, dans « Ce qui a été tranché ». **`[N3]`** marque ce qu'aucune règle, aucune carte ni aucune décision ne tranche
encore : la question est posée avec ses deux lectures, la ligne ne choisit pas.

La note « Cyberpunk TCG — les zones du plateau » détaille les zones ; elles sont rappelées ici comme points de départ
et d'arrivée.

## Les zones du plateau (points de départ et d'arrivée)

Par joueur : **Hand** (cachée, son nombre est connu) · **Deck** (une pile face cachée) · **Field** (les Units, les
Legends jouées comme Units, leurs Gears) · **Legends area** (3 Legends, face cachée au départ, dans un ordre de gauche à
droite qui compte ; une Legend face visible peut y porter des Gears) · **Eddies area** (les cartes vendues, face
cachée) · **Trash** (une pile face visible) · **Fixer area** (les dés pas encore lancés, empilés d4 en bas, d20 en
haut) · **Gig area** (les dés lancés, avec leur valeur ; « friendly » de son côté, « rival » de l'autre) · **Removed
from game** (une pile face visible, hors des zones de jeu). Règles 5.4 à 5.13, et 4.10.2.

Une carte en cours de jeu passe aussi par un **centre de table** : un Program révélé y reste le temps de se résoudre
(4.14.1, 4.14.2), une carte révélée y est montrée (11.18).

**États d'une carte** : **ready** (droite) · **spent** (couchée, 3.5 à 3.8) · **face visible** · **face cachée**
(3.3, 3.4) · **Lag** (une Unit ou une Legend qui vient d'arriver sur le field, 11.3, 5.6.4) · **équipée** (un Gear
glissé sous une Unit ou une Legend face visible, seul son texte du bas dépassant ; le Gear est dans la même zone que
sa carte, 11.9.1.1, 11.9.1.3) · **Legend connue** (face cachée, mais regardée par son joueur : un marqueur ou un écart
la distingue, 5.7.4.2).

**États d'un dé** : dans le fixer area (sans valeur qui compte, 5.10.3) · dans un Gig area avec sa **valeur** (la face
du dessus, 6.3) · **min Gig** (à 1) · **max Gig** (à son maximum : 4, 6, 8, 10, 12 ou 20) (6.3.1, 6.3.2) · pris dans
une **value-pair** (deux dés de même valeur du même côté, 6.6).

**Valeurs à suivre en permanence** : le **Street Cred** (☆) de chaque joueur, somme de ses Gigs, **Null** s'il n'en a
aucun (11.2, 5.11.4) · le **power** courant d'une Unit (3.17.2) · le nombre d'Eddies ready (5.8.1.3).

---

## 1. Mise en place

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 1.1 | Poser les pièces de chaque joueur : deck, 3 Legends, 6 dés | apparition | tous | P1 | 7.1, 7.2 |
| 1.2 | Tirer au sort le joueur qui choisit (un d20 chacun, relancer en cas d'égalité) | lancer de dé, comparaison | tous | P1 | 7.5.1 |
| 1.3 | Choisir de jouer premier ou second | — (annonce) | tous | P1 | 7.5.2 |
| 1.4 | Mélanger son deck | sur place | — | P1 | 7.6.1 |
| 1.5 | L'adversaire coupe ou mélange le deck (facultatif) | coupe ou mélange sur place | caché | P3 | 7.6.2 |
| 1.6 | Poser le deck dans sa zone | → zone Deck | caché | P1 | 7.6.3 |
| 1.7 | Mélanger les 3 Legends, l'adversaire peut les couper ou les mélanger | mélange, coupe | caché | P1 | 7.7.1, 7.7.2 |
| 1.8 | Poser les 3 Legends face cachée, de gauche à droite | → Legends area | caché | P1 | 7.7.3, 5.7.1 |
| 1.9 | Le premier joueur dépense ses 2 Legends les plus à gauche | ready → spent | caché | P1 | 7.7.4 |
| 1.10 | Empiler les 6 dés dans le fixer area, d4 en bas, d20 en haut | apparition en pile | tous | P1 | 7.8.1 |
| 1.11 | Piocher la main de départ (6 cartes) | deck → main | privé | P1 | 7.9.1 |
| 1.12 | Mulligan, le premier joueur d'abord : rendre toute la main, mélanger, repiocher 6 | main → deck, mélange, deck → main | privé | P1 | 7.9.2, 7.9.3 |
| 1.13 | Garder sa main | — (annonce) | tous | P1 | 7.9.2 |
| 1.14 | Début de partie : le premier joueur commence | — (bannière) | tous | P1 | 7.4, 8.2.1 |

## 2. Le tour : phases et étapes

Un tour a deux phases, **Start Phase** puis **Main Phase**, et se clôt par un contrôle **End of Turn** (8.1, 8.1.1).
Toutes les actions de la Start Phase sont obligatoires et se font dans l'ordre (8.4.1, 8.6).

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 2.1 | Début du tour d'un joueur (numéro du tour, à qui) | — (bannière) | tous | P1 | 8.2, 8.6 |
| 2.2 | Contrôle de victoire : 7 Gigs ou plus dans son Gig area (si oui → 7.1) | les dés comptés mis en avant | tous | P1 | 8.6.1, 1.10, 1.10.1 |
| 2.3 | Retirer les effets qui durent « until your next turn » | le badge de l'effet disparaît | tous | P2 | 8.6.2.1 ; `until your next turn` · 008 Chrome Fang |
| 2.4 | Résoudre les effets « at the start of your turn » | la carte s'illumine, puis son effet | tous | P2 | 8.6.2.2 ; `at the start of your turn` · 072 Hanako Arasaka |
| 2.5 | Ready Step : redresser tout ce qui est spent — Legends area, field, Eddies area | spent → ready, en lot | tous | P1 | 8.6.3, 1.10.1 |
| 2.6 | Premier tour du premier joueur : ses 2 Legends dépensées à la mise en place restent spent | — (elles ne bougent pas) | tous | P3 | 7.7.4 |
| 2.7 | Piocher 1 carte | deck → main | privé | P1 | 8.6.4 |
| 2.8 | Roll in, dans la Start Phase : choisir un dé du fixer area (le d20 seulement s'il est le dernier) | dés éligibles surlignés | tous | P1 | 8.6.5.1, 8.6.5.1.1 |
| 2.9 | Roll in : lancer le dé | lancer, puis la face du dessus s'affiche | tous | P1 | 8.6.5.2, 6.2 |
| 2.10 | Roll in : poser le Gig dans son Gig area, valeur gardée | fixer area → Gig area ; le Street Cred change | tous | P1 | 8.6.5.3, 6.2.6 |
| 2.11 | Entrée en Main Phase | — (indicateur de phase) | tous | P1 | 8.8 |
| 2.12 | Passer son tour (hors de toute action) | — (bouton) | tous | P1 | 8.9 |
| 2.13 | End of Turn : résoudre les effets « at the end of your turn » | la carte s'illumine, puis son effet | tous | P1 | 8.16.1 ; `at the end of your turn` · 095 Sandevistan |
| 2.14 | End of Turn : retirer les effets qui durent « this turn » | les bonus affichés disparaissent | tous | P1 | 8.16.2 ; `this turn` · 010 Japantown Jonin |
| 2.15 | Fin de tour : toutes les Units perdent le Lag | marqueurs Lag retirés, en lot | tous | P1 | 11.3.2 |
| 2.16 | Entrée en overtime, si ses conditions sont remplies (→ 7.2) | — (bannière) | tous | P2 | 8.17, 1.11.1 |
| 2.17 | Passage du tour à l'adversaire | — (bannière) | tous | P1 | 8.18 |

## 3. Main Phase : les gestes du joueur

Dans la Main Phase, tout est facultatif et se fait dans n'importe quel ordre (8.4.2, 8.10).

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 3.1 | Payer un coût : dépenser N Eddies et/ou Legends du Legends area, 1 €$ chacun | ready → spent, N à la fois | tous | P1 | 11.11.1, 5.8.1.3, 5.7.2 |
| 3.2 | Une Legend face visible sans Sell Tag ne paie pas | — (carte grisée) | privé | P2 | 5.7.2.2, 3.12.2 |
| 3.3 | Paiement impossible : le coût ne se paie qu'en entier | — (secousse, message) | privé | P1 | 11.1.2 |
| 3.4 | Jeu invalide : la tentative est défaite | la carte revient à sa place | privé | P2 | 11.7.1.1, 11.7.1.2 |
| 3.5 | Jouer une Unit : la révéler, payer, la poser ready avec Lag | main → montrée → field, ready ; marqueur Lag | tous | P1 | 8.13, 4.6, 4.7, 5.6.2 |
| 3.6 | Jouer un Gear : le révéler, payer, l'équiper à une Unit amie ou une Legend amie face visible | main → montré → glissé sous la carte | tous | P1 | 4.10, 4.10.1, 11.9.1 |
| 3.7 | Jouer un Program : le révéler sur la table, payer, le résoudre, puis le mettre au trash | main → centre → effet → trash | tous | P1 | 4.14, 4.14.1, 4.14.2 |
| 3.8 | Jouer une Legend du Legends area comme Unit, en payant son coût : elle arrive ready, avec Lag | Legends area → field, ready même si elle était spent ; marqueur Lag | tous | P1 | 4.5, 4.5.2, 5.6.2, 5.7.5 |
| 3.9 | Legend à coût Null : ne peut pas être jouée | — (carte grisée) | privé | P3 | 4.5.3, 3.11.2.1 |
| 3.10 | Sell for Turn (une fois par tour) : révéler une carte à Sell Tag, la poser face cachée et ready dans l'Eddies area | main → montrée → Eddies area, se retourne ; compteur d'Eddies +1 | tous puis caché | P1 | 8.11, 8.11.1, 5.8.2.2, 11.12.1, 11.12.1.1 |
| 3.11 | Call a Legend (une fois par tour) : payer 1 €$, retourner une Legend face cachée | paiement (3.1), puis la Legend se retourne sur place, orientation gardée | tous | P1 | 8.12, 11.14.1, 11.14.1.3, 11.13.1 |
| 3.12 | Activer un effet : le choisir, révéler la carte si elle est cachée, choisir ses cibles, payer, l'annoncer, le résoudre | la carte s'illumine ; coût puis effet | tous | P1 | 8.14, 10.20 |
| 3.13 | Coût {Spend} (écrit aussi `{Spend}:`) : dépenser la carte elle-même | ready → spent | tous | P1 | 11.19.1, 11.19.2 ; `{Spend} · tête` · 012 Kerry Eurodyne |
| 3.14 | Coût « N €$, {Spend} » : payer N, puis dépenser la carte | 3.1 puis 3.13 | tous | P1 | 11.20.1.1, 10.19.3 ; `N €$, {…}` · 036 Dum Dum |
| 3.15 | Activation impossible : effet {Spend} d'une Unit avec Lag, coût impayable, aucune cible | — (secousse, message) | privé | P2 | 8.14.1, 11.3.1.2, 10.8, 10.19.2 |
| 3.16 | Sell for Turn ou Call a Legend déjà utilisé ce tour ; une vente par effet ne compte pas | — (bouton grisé) | privé | P2 | 8.11.1, 8.12.1, 11.12.2.2, 5.8.2.3 |
| 3.17 | Déclarer une attaque | voir section 4 | tous | P1 | 8.15 |
| 3.18 | Concéder | — (confirmation, puis 7.5) | tous | P2 | 1.16 |
| 3.19 | Activer l'effet {Spend} d'une Legend face visible restée dans le Legends area | la Legend se couche sur place ; puis son effet | tous | P2 | 5.7.6, 11.19.1 |

## 4. Attaque, combat et vol

Une attaque passe par quatre temps : **déclaration**, **React Step**, puis **Fight Step** (la cible est une Unit) ou
**Steal Step** (la cible est un Gig area), et enfin sa **fin** (9.3, 9.7, 9.15, 9.18, 9.21). Le combat lui-même est
décrit par **FIGHT** (11.4), le vol par **STEAL** (11.5).

### 4.1 Déclarer l'attaque

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 4.1.1 | Choisir une Unit amie ready, sans Lag — sauf {Adrenaline}, ou une Legend jouée par {Go Solo} | Units éligibles surlignées | privé | P1 | 9.3.1, 9.3.1.1, 11.27.2, 11.29.1 |
| 4.1.2 | Choisir la cible : une Unit adverse spent, ou le Gig area adverse s'il contient un dé | flèche attaquant → cible | tous | P1 | 9.3.2.1, 9.3.2.2 |
| 4.1.3 | Aucune cible valide : pas d'attaque | — (message) | privé | P2 | 9.3.2.4 |
| 4.1.4 | Dépenser l'attaquant | ready → spent | tous | P1 | 9.3.3 |
| 4.1.5 | Annoncer l'attaque et sa cible | la flèche se fixe ; bannière d'attaque | tous | P1 | 9.3.4, 9.4 |
| 4.1.6 | Les effets « while attacking » s'appliquent | le power affiché change | tous | P2 | 9.5 ; `while attacking` · 089 Saul Bright |
| 4.1.7 | Les effets {Attack} (des déclencheurs), et ceux qui suivent la dépense de l'attaquant, se résolvent avant la réaction | l'attaquant s'illumine, puis chaque effet | tous | P1 | 9.5, 11.25.2, 11.25.2.1, 11.25.2.2 ; `{Attack} · tête` · 019 Swordwise Huscle |
| 4.1.8 | L'attaquant ou l'Unit visée a quitté le field : l'attaque s'arrête | la flèche s'efface | tous | P2 | 9.6, 9.21.1, 9.21.2 |

### 4.2 React Step

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 4.2.1 | Ouverture du React Step : au défenseur de répondre | — (indicateur « réaction adverse ») | tous | P1 | 9.7, 9.7.1 |
| 4.2.2 | Réaction : Call a Legend | comme 3.11, côté défenseur | tous | P1 | 9.8, 8.12.2, 11.14.2.2 |
| 4.2.3 | Réaction : {Blocker} — une Unit ready se dépense et devient la cible | ready → spent ; la flèche se redirige sur elle | tous | P1 | 9.9, 9.9.1, 11.28 ; `{Blocker} · tête` · 013 La Llorona ; `use · conjugué` · 043 Augmented Negotiators |
| 4.2.4 | Réaction : un effet {Quick} d'une carte en jeu | la carte s'illumine ; coût puis effet | tous | P1 | 9.10, 11.30.1.2 ; `{Quick} · tête` · 071 Goro Takemura |
| 4.2.5 | Réaction : jouer un Program {Quick} de sa main | comme 3.7, côté défenseur | tous | P1 | 9.10.1, 11.30.1.1 ; `{Quick} · tête` · 031 Detonate |
| 4.2.6 | Les effets déclenchés par une réaction se résolvent avant la suivante | file d'effets (5.8.5) | tous | P2 | 9.11 |
| 4.2.7 | Le défenseur clôt le React Step | — (bouton) | tous | P1 | 9.12 |
| 4.2.8 | Une Unit qui ne peut pas être bloquée : le défenseur ne peut pas utiliser {Blocker} contre elle | {Blocker} grisé chez le défenseur, pas de redirection | tous | P3 | `can't` · 015 MT0D12 Flathead |
| 4.2.9 | {Blocker} refusé : l'Unit est déjà la cible de l'attaque | — (pas de redirection) | privé | P3 | 11.28.3.1 |

### 4.3 Fight Step : le combat

Le combat suit l'ordre de FIGHT (11.4.2) : les effets « while fighting », la comparaison, la défaite des perdants, la
fin du combat, puis les effets en attente.

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 4.3.1 | Les effets « while fighting » s'appliquent, avant le calcul | le power affiché change | tous | P2 | 9.16, 11.4.2.1 ; `while fighting` · 014 Meredith Stout |
| 4.3.2 | Comparer les power de l'attaquant et du défenseur | les deux valeurs s'affrontent | tous | P1 | 11.4.1, 11.4.2.2 ; `fight · conjugué` · 136 Reboot Optics |
| 4.3.3 | Un gagnant, un perdant ; à égalité, deux perdants | le résultat s'affiche | tous | P1 | 11.4.1.1, 11.4.1.1.1, 11.4.1.2, 11.4.1.3 |
| 4.3.4 | Un effet impose le résultat (« wins all fights against … ») | le résultat s'affiche avec la carte en cause | tous | P3 | 11.4.1.4 ; `win a fight` · 011 Johnny Silverhand |
| 4.3.5 | Les effets déclenchés par le combat (« wins a fight », « loses a fight ») passent en attente au résultat ; ils se résolvent après la fin du combat | marque « en attente » sur la carte, puis 4.3.12 | tous | P2 | 11.4.2.2.1 ; `win a fight` · 026 Satori ; `lose a fight` · 079 Maelstrom Zealots |
| 4.3.6 | Le perdant est defeated par l'Unit adverse : il part au trash de son propriétaire, ses Gears avec lui | field → trash du propriétaire (destruction) | tous | P1 | 11.4.2.3, 11.6.1, 11.6.3, 4.12 |
| 4.3.7 | {Defeated} passe en attente une fois la Unit au trash, et se résout après le combat | la carte au trash reçoit la marque « en attente », puis s'illumine (4.3.12) | tous | P1 | 11.4.2.3, 11.23.2, 11.6.2 ; `{Defeated} · tête` · 018 Screw |
| 4.3.8 | Une Unit à 0 power ne défait rien | le coup ne porte pas | tous | P3 | 11.4.2.3.2 |
| 4.3.9 | Une Unit protégée perd le combat sans être defeated | le coup rebondit sur un bouclier | tous | P2 | 11.4.2.3.4 ; `can't` · 038 Muamar Reyes |
| 4.3.10 | Le perdant est defeated même si l'Unit adverse a déjà quitté le field (deux perdants) | les deux destructions, l'une après l'autre | tous | P3 | 11.4.2.3.1 |
| 4.3.11 | Fin du combat : les effets « while fighting » tombent | les bonus de combat disparaissent | tous | P2 | 11.4.2.4 |
| 4.3.12 | Après le combat, les effets en attente se résolvent, puis le Fight Step et l'attaque finissent | file d'effets (5.8.5), puis 4.5.1 | tous | P1 | 11.4.3, 9.17 |
| 4.3.13 | Un effet « defeated in a fight » ne réagit qu'à la défaite infligée par l'Unit adverse | la carte ne s'illumine pas pour une autre défaite | tous | P3 | 11.4.2.3.3 |

### 4.4 Steal Step : le vol

Le vol suit l'ordre de STEAL (11.5.1) : **tous** les Gigs sont choisis avant qu'un seul ne bouge.

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 4.4.1 | Les effets « while stealing », et ceux qui changent le vol, s'appliquent avant le choix | le power ou le nombre à voler change | tous | P2 | 11.5.1.3 |
| 4.4.2 | Nombre de Gigs à voler selon le power : 1 à 9 → 1, 10 à 19 → 2, etc. ; 0 power → aucun | le nombre s'affiche sur l'attaquant | tous | P1 | 9.20.1, 9.20.1.1, 9.20.1.2 ; `(Units with power 0 don't steal Gigs.)` · 010 Japantown Jonin |
| 4.4.3 | L'attaquant choisit tous les Gigs à voler, un à la fois, quelle que soit leur valeur ; aucun ne bouge encore | dés adverses surlignés, sélection qui s'accumule | tous | P1 | 11.5.1.4, 11.5.1.4.1, 11.5.1.4.2 |
| 4.4.4 | Un Gig choisi est protégé (« would steal … isn't stolen ») : au moment où son dé bougerait, le défenseur peut défausser une carte de coût égal à sa valeur et annuler ce déplacement | le dé part puis revient à sa place (déplacement annulé) | tous | P2 | 11.5.1.5 ; `would` · 042 Alt Cunningham |
| 4.4.5 | Le vol : les Gigs choisis passent ensemble dans le Gig area de l'attaquant, valeurs gardées | Gig area adverse → Gig area ami ; les deux Street Cred changent | tous | P1 | 11.5.1.6, 11.5.1.6.1, 11.5.1.2 |
| 4.4.6 | Les effets « when … steals a Gig », une fois par Gig volé, après son déplacement | la carte s'illumine, puis son effet | tous | P1 | 11.5.1.7, 11.5.1.6.2, 10.16.3 ; `steal · conjugué` · 020 V |
| 4.4.7 | Le Gig area visé est vide au Steal Step : rien n'est volé | — | tous | P3 | 9.19, 5.12.4.1 |
| 4.4.8 | Plus de Gigs à voler que de dés présents : on en choisit autant que possible | tous les dés surlignés | tous | P3 | 9.20.1.3 |
| 4.4.9 | Après le vol, les effets en attente se résolvent, puis le Steal Step et l'attaque finissent | file d'effets (5.8.5), puis 4.5.1 | tous | P1 | 9.20.2 |

### 4.5 Fin de l'attaque

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 4.5.1 | Fin de l'attaque : les effets « while attacking / fighting / stealing » tombent, la Main Phase reprend | la flèche et les bonus disparaissent | tous | P1 | 9.23, 9.24 |
| 4.5.2 | Un effet met fin à l'attaque, ou la cible n'est plus valide | la flèche s'efface | tous | P3 | 9.21.3, 9.21.4, 9.22, 9.22.1 |

## 5. Les effets de cartes

### 5.1 Cartes : main, deck, trash, hors du jeu

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.1.1 | Draw N : piocher, une carte à la fois | deck → main, une par une | privé | P1 | 11.8.2, 11.8.2.1 ; `draw · impératif` · 004a Lucyna Kushinada |
| 5.1.2 | Draw up to N : choisir le nombre, puis piocher | sélecteur, puis 5.1.1 | privé | P2 | 11.8.2.2 |
| 5.1.3 | Discard N : défausser des cartes de sa main, au trash | main → trash | tous | P1 | `discard · impératif` · 085 Panam Palmer |
| 5.1.4 | Un Rival discards N | main adverse → trash | tous | P2 | `discard · conjugué` · 043 Augmented Negotiators |
| 5.1.5 | Chaque joueur défausse sa main, puis peut piocher 5 (le joueur du tour d'abord) | main → trash en lot, des deux côtés ; deck → main | tous | P3 | 2.9 ; `discard · conjugué` · 035 Shattered Memories |
| 5.1.6 | Trash N : révéler la carte du dessus du deck et la mettre au trash, une à la fois | deck → montrée → trash | tous | P1 | 11.10.2, 11.10.2.1, 11.10.2.1.1 ; `trash · impératif` · 027 All is Lost |
| 5.1.7 | Ajouter une carte « from among them » à sa main | trash → main | tous | P2 | `add · impératif` · 027 All is Lost |
| 5.1.8 | Reprendre une carte du trash en main | trash → main | tous | P2 | `from your trash` · 018 Screw |
| 5.1.9 | Search N : regarder les N cartes du dessus (elles restent dans le deck) ; la carte dit ensuite où elles vont (trash, main, dessous du deck), sinon elles reviennent dessus (5.1.12) | deck → fenêtre de consultation | privé | P1 | 11.17.1.1, 11.17.3 ; `search · impératif` · 054 Sketchy Ripper, 039 River Ward |
| 5.1.10 | Révéler une carte trouvée et l'ajouter à sa main | fenêtre → montrée → main | tous | P1 | 11.18.1 ; `reveal · impératif` · 054 Sketchy Ripper |
| 5.1.11 | Ne rien trouver, même volontairement : rien n'est montré | fenêtre fermée | privé | P3 | 11.17.4, 11.17.4.1 |
| 5.1.12 | Remettre ce qui n'est pas pris, dans le même ordre | fenêtre → dessus du deck | caché | P2 | 11.17.2, 5.3.2.6 ; `search · impératif` · 130 Tetratronic Rippler, 039 River Ward |
| 5.1.13 | Bottom-deck : sous le deck de son propriétaire, dans un ordre au hasard | → dessous du deck, mélangées entre elles | caché | P1 | 11.15.1, 11.15.1.2, 11.15.1.3 ; `in a random order` · 001 Viktor Vektor |
| 5.1.14 | Bottom-deck « in any order » : le joueur choisit l'ordre | → dessous du deck, dans l'ordre choisi | caché | P3 | 11.15.2 |
| 5.1.15 | Reveal : montrer une carte (le dessus du deck), puis elle reste ou part | montrée au centre | tous | P1 | 11.18.1, 11.18.2 ; `reveal · impératif` · 109 Sasha Yakovleva |
| 5.1.16 | Un Rival choisit si les cartes révélées vont en main ou au trash | invite chez l'adversaire, puis → main ou → trash | tous | P3 | `chooses whether` · 099 Fool on the Hill |
| 5.1.17 | Nommer un type de carte, révéler le dessus : en main s'il correspond, sinon au trash | annonce, révélation, puis mouvement | tous | P3 | `choose a card type` · 119 Misty Olszewski |
| 5.1.18 | Remove from the game : une carte quitte le jeu | → pile « removed », face visible | tous | P2 | 5.13.2.1 ; `(Remove it from the game.)` · 073 Jackie Welles |
| 5.1.19 | Une carte entre dans une zone cachée : ses modificateurs tombent | badges retirés en route | — | P2 | 5.3.2.2 |
| 5.1.20 | Top-deck : sur le deck de son propriétaire, dans un ordre au hasard | → dessus du deck, mélangées entre elles | caché | P3 | 11.16.1, 11.16.1.1, 11.16.1.2, 11.16.1.3 |
| 5.1.21 | Top-deck « in any order » : le joueur choisit l'ordre | → dessus du deck, dans l'ordre choisi | caché | P3 | 11.16.2 |
| 5.1.22 | Mettre au trash une carte choisie parmi les cartes cherchées ; les autres restent sur le deck | fenêtre → trash | tous | P2 | 11.17.1, 5.9.2 ; `trash · après search` · 039 River Ward, 130 Tetratronic Rippler |
| 5.1.23 | Ajouter à sa main une carte cherchée, sans la révéler | fenêtre → main | privé | P3 | 5.3.2.5 ; `add · après search` · 137 Three Mouths, One Desire |
| 5.1.24 | Bottom-deck une carte qui est au trash `[N3]` | trash → dessous du deck | tous puis caché | P3 | 11.15.1 ; `bottom-deck · après then` · 063 The Relic |

### 5.2 Units et Legends sur le field

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.2.1 | Defeat une Unit par un effet : elle part au trash de son propriétaire, ses Gears avec elle | field → trash du propriétaire (destruction) | tous | P1 | 11.6.1, 11.6.3 ; `defeat · impératif` · 016 Royce |
| 5.2.2 | Defeat toutes les autres Units | destruction en lot, chaque carte vers le trash de son propriétaire | tous | P2 | 11.6.1 ; `defeat · impératif` · 041 Adam Smasher |
| 5.2.3 | Chaque joueur défait une de ses Units (le joueur du tour choisit d'abord) | choix des deux côtés, puis destruction | tous | P3 | 10.33, 11.6.1 ; `defeat · conjugué` · 068 Live with the Aftermath |
| 5.2.4 | Spend une Unit par un effet (adverse, ou la sienne) | ready → spent | tous | P1 | `spend · impératif` · 097 Corporate Surveillance, 051 Offduty Malfini |
| 5.2.5 | Spend toutes les Units adverses | ready → spent, en lot | tous | P2 | `spend · impératif` · 098 (Don't Fear) The Reaper |
| 5.2.6 | Effets « when … is spent » | la carte s'illumine, puis son effet | tous | P2 | `spend · passif` · 129 NetWatch Netdriver |
| 5.2.7 | Ready une Unit | spent → ready | tous | P1 | `ready · impératif` · 089 Saul Bright |
| 5.2.8 | « can't ready until your next turn » | badge de verrou | tous | P2 | `until your next turn` · 100 Memory Relapse |
| 5.2.9 | Bottom-deck une Unit, ses Gears avec elle, au hasard ; chez son propriétaire | field → dessous du deck | caché | P1 | 4.12.3, 11.15.1.2 ; `bottom-deck · impératif` · 133 Les Élémens |
| 5.2.10 | Renvoyer une Unit à la main de son propriétaire, ses Gears avec elle | field → main | tous | P2 | 4.12, 4.12.1 ; `return · impératif` · 120 Modded Kusanagi |
| 5.2.11 | Jouer une Unit depuis le trash, for free | trash → field | tous | P2 | 11.7.2, 11.11.4 ; `play · impératif` · 104 We Gotta Live Together |
| 5.2.12 | Jouer la carte révélée du dessus du deck, for free, quel que soit son type | deck → montrée → field (Unit), sous une carte (Gear) ou au centre puis au trash (Program) | tous | P3 | 11.11.4 ; `play · après modal` · 116 Judy Álvarez |
| 5.2.13 | Power +N / −N ce tour | la valeur change sur la carte | tous | P1 | `+N power` · 010 Japantown Jonin ; `-N power` · 132 Floor It |
| 5.2.14 | Un power négatif compte pour 0 | la valeur affichée s'arrête à 0 | tous | P3 | 2.10, 2.10.1 |
| 5.2.15 | Power changé d'une valeur lue ailleurs (« gains power equal to » la valeur d'un Gig ou le coût d'une carte, « loses power equal to » le power d'une autre Unit) `[N5]` | la valeur change sur la carte, la valeur lue mise en avant | tous | P2 | 3.17.2 ; `power equal to` · 009 El Sombrerón ; `lose power` · 126 Rogue Amendiares |
| 5.2.16 | Power qui suit un compte (« +2 power for each of its equipped Gear ») | la valeur suit le compte | tous | P2 | 3.17.2 ; `have · conjugué` · 004 Royce |
| 5.2.17 | Gagner un mot-clef ce tour ({Blocker}, {Adrenaline}) | badge qui apparaît | tous | P2 | `give · impératif` · 091 Valentino Street Racer, 071 Goro Takemura |
| 5.2.18 | Interdiction : « can't attack », « can only attack rival Units » | badge de verrou | tous | P2 | 2.6 ; `can't` · 050 MaxTac Suppression Team ; `only` · 017 Ruthless Lowlife |
| 5.2.19 | Permission : « can attack ready Units », « can attack the turn it's played », « can attack their Gig area » | badge | tous | P2 | 2.5, 9.3.2.3, 9.3.2.3.1 ; `can` · 021 Valentino Guerrera ; `the turn it's played` · 003 Johnny Silverhand ; 083 Nadia |
| 5.2.20 | Obligation : « must attack next turn if it can » | badge | tous | P3 | `must` · 122 Mox Inciters |
| 5.2.21 | Protection en combat : « can't be defeated in a fight », « doesn't defeat » | bouclier | tous | P2 | 11.4.2.3.4 ; 038 Muamar Reyes ; `doesn't` · 136 Reboot Optics |
| 5.2.22 | Remplacement : « would be defeated … defeat … instead » | le premier geste s'interrompt, le second se joue | tous | P2 | 10.24, 10.25 ; `instead` · 024 Deadman Transmitter |
| 5.2.23 | Défaite retardée : « If that Unit steals or fights, defeat it at the end of this turn » ; seuls un vol ou un combat qui suivent la résolution de la carte comptent | marque posée sur l'Unit, qui s'arme au premier vol ou combat suivant ; à la fin du tour, destruction (5.2.1) si elle est armée, sinon elle s'efface | tous | P3 | 8.16.1 ; `at the end of this turn` · 067 Cyberpsychosis |
| 5.2.24 | Une Unit vaincue garde, le temps de résoudre son {Defeated}, l'état qu'elle avait sur le field (power, Gears) | la carte au trash affiche encore son dernier power et ses Gears | tous | P3 | 11.23.3, 11.6.2 ; `{Defeated} · tête` · 018 Screw |
| 5.2.25 | Permission bornée à la prochaine attaque de ce tour (« The next time this Unit attacks this turn, it may attack ready Units ») : elle élargit le choix de la cible, puis tombe | badge sur l'Unit, consommé à la déclaration de sa prochaine attaque | tous | P3 | 9.3.2.3 ; `the next time … this turn` · 032 Gunpoint Diplomacy |

### 5.3 Legends

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.3.1 | {Go Solo} : payer le coût d'une Legend pour la jouer comme Unit ready, qui peut attaquer ce tour malgré le Lag | Legends area → field, ready ; marqueur Lag et badge « peut attaquer » | tous | P1 | 11.29.1, 4.5.2 ; `{Go Solo} · tête` · 001 Adam Smasher |
| 5.3.2 | {Call} se déclenche quand la Legend appelée est révélée | la Legend s'illumine en se retournant, puis son effet | tous | P1 | 11.22.1, 11.22.2, 11.14.1.4 ; `{Call} · tête` · 001 Viktor Vektor |
| 5.3.3 | Call a Legend par un effet, for free (compte comme celui du tour) | la Legend se retourne, sans paiement | tous | P2 | 5.7.3 ; `call · après modal` · 090 Tyger's Whisper |
| 5.3.4 | Regarder une Legend amie face cachée, sans la révéler | carte soulevée pour son seul joueur | privé | P2 | 5.7.4.3 ; `look at · impératif` · 061 Kiroshi Optics |
| 5.3.5 | La Legend regardée devient « connue » | marqueur, ou écart avec les autres | tous (la face reste cachée) | P2 | 5.7.4.2 |
| 5.3.6 | Regarder toutes ses Legends face cachée | 5.3.4 en lot | privé | P3 | `look at · impératif` · 055 T-Bug |
| 5.3.7 | Ready des Legends du Legends area | spent → ready | tous | P3 | `ready · impératif` · 086 Pepe Najarro, 082 MaxTac Squadron |
| 5.3.8 | Une Legend qui part dans une zone interdite (main, deck, trash) est retirée du jeu ; ses Gears restent là | → pile « removed » | tous | P2 | 4.4, 4.4.1, 4.4.2, 4.12.2 |
| 5.3.9 | Une Legend jouée par {Go Solo} qui quitte le field, vaincue comprise, ne va pas au trash : elle est retirée du jeu | field → pile « removed » | tous | P2 | 11.29.1, 4.4.1 ; `{Go Solo}` · 012 V |
| 5.3.10 | Remplacement par la défaite d'une Legend (« pay 1 €$ to defeat this Legend instead ») | paiement, puis la Legend part hors du jeu | tous | P3 | 10.24, 11.6.1, 4.4.1 ; `instead` · 073 Jackie Welles |
| 5.3.11 | Coût de {Go Solo} changé (−2 €$, +2 €$) | coût affiché sur la Legend | tous | P3 | `-N €$` · 134 Nocturne OP55 N1 ; `+N €$` · 094 Riot Shield |
| 5.3.12 | Defeat une Legend, sur le field ou dans le Legends area : elle passe au trash et en est retirée aussitôt ; ses Gears restent au trash | field ou Legends area → trash → pile « removed » ; les Gears restent au trash | tous | P2 | 11.6.1, 11.6.3, 11.6.3.1, 4.4.1, 4.4.2 |
| 5.3.13 | Pendant son tour, Call a Legend sans payer (toujours une fois par tour) | coût de l'action affiché à 0 | tous | P3 | 5.7.3 ; `call · modal` · 085 Panam Palmer |

### 5.4 Gears

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.4.1 | Equip : glisser un Gear sous une Unit ou une Legend face visible, seul son texte du bas dépasse | → sous la carte | tous | P1 | 11.9.1, 11.9.1.1, 4.10.2 ; `equip · impératif` · 058 Viktor Vektor |
| 5.4.2 | La carte équipée prend le power et le texte du bas du Gear | power et texte hérité affichés | tous | P1 | 3.17.3.1, 4.11.3, 11.9.4, 11.9.5 |
| 5.4.3 | Move : faire passer un Gear d'une carte à une autre | sous une carte → sous l'autre | tous | P2 | 11.9.6 ; `move · impératif` · 075 Panam Palmer |
| 5.4.4 | Defeat un Gear | sous la carte → trash ; le power de la carte baisse | tous | P2 | 11.6.1 ; `defeat · impératif` · 031 Detonate ; `defeat · après modal` · 036 Dum Dum |
| 5.4.5 | Les Gears suivent leur carte hors du field, puis cessent d'être équipés | mouvement en groupe, puis séparation à l'arrivée | tous | P1 | 4.12, 4.12.1, 11.6.3, 11.6.3.1 |
| 5.4.6 | Jouer un Gear for free, depuis la main ou le trash | main ou trash → montré → sous une Unit ou une Legend face visible | tous | P2 | 4.10, 11.11.4 ; `play · impératif` · 039 River Ward, 058 Viktor Vektor |

### 5.5 Programs

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.5.1 | Jouer un Program depuis le trash, puis le bottom-deck au lieu du trash | trash → centre → effet → dessous du deck | tous | P3 | 11.15.3 ; `play · impératif` · 106 Alt Cunningham ; 117 Lizzy Wizzy |
| 5.5.2 | Coût alternatif d'un Program sous condition (« play this Program for N €$ ») | coût affiché sur la carte en main | tous | P3 | `N €$` · 134 Nocturne OP55 N1, 104 We Gotta Live Together |
| 5.5.3 | Top-deck un Program après l'avoir joué, au lieu du trash | centre → effet → dessus du deck | caché | P3 | 11.16.3 |

### 5.6 Eddies et coûts

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.6.1 | Sell par un effet (la carte du dessus du deck), sans limite et sans consommer le Sell for Turn | deck → Eddies area, face cachée et ready | caché | P2 | 11.12.1, 11.12.2.1, 11.12.2.2, 5.8.2.3 ; `sell · impératif` · 066 Bootleg Black Sapphire Show |
| 5.6.2 | Ready N Eddies | spent → ready | tous | P2 | `N eddie` · 112 Delamain Cab ; `N eddies` · 126 Rogue Amendiares |
| 5.6.3 | Réduction : « −N €$ for each …, to a minimum of 1 €$ » | coût affiché sur la carte en main | tous | P2 | 11.11.2, 11.11.3 ; `-N €$` · 015 Octant ; `cost · conjugué` · 003 Johnny Silverhand |
| 5.6.4 | Hausse : « must pay +N €$ » | coût affiché | tous | P3 | 11.11.2 ; `+N €$` · 094 Riot Shield |
| 5.6.5 | Jouer for free : le paiement est sauté, réductions et hausses ignorées | — (aucune carte ne se dépense) | tous | P2 | 11.11.4, 11.11.4.2 ; `for free` · 022 Yorinobu Arasaka |
| 5.6.6 | Réduction armée pour une prochaine carte (« Your next Program this turn plays for -1 €$ … », « your first CYBERWARE Gear each turn for -3 €$ ») : elle s'affiche jusqu'à la carte qu'elle vise, puis tombe | badge sur la source ; coût réduit sur les cartes visées en main | tous (le coût en main : privé) | P3 | 11.11.2, 11.11.3 ; `play · impératif` · 106 Alt Cunningham ; 057 Viktor Vektor |

### 5.7 Gigs

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.7.1 | Increase un Gig (by up to N) | la valeur monte, le dé tourne ; le Street Cred change | tous | P1 | 6.4.1 ; `increase · impératif` · 013 La Llorona |
| 5.7.2 | Decrease un Gig (by up to N) | la valeur descend | tous | P1 | 6.4.2 ; `decrease · impératif` · 139 Trust No One |
| 5.7.3 | Adjust un Gig, dans un sens ou l'autre | la valeur change | tous | P1 | 6.4 ; `adjust · impératif` · 065 Afterparty at Lizzie's |
| 5.7.4 | Set un Gig à la valeur d'un autre | la valeur est remplacée | tous | P2 | 6.5 ; `set · impératif` · 074 Padre ; `set · après modal` · 101 Peace Offering |
| 5.7.5 | Ajustement impossible (valeur absente du dé, ou déjà atteinte) : rien ne se passe | — (rebond discret) | tous | P3 | 6.4.3, 6.5.1, 10.6.2 |
| 5.7.6 | Swap : un Gig ami et un Gig adverse changent de côté en même temps, valeurs gardées (ce n'est pas un vol) | les deux dés se croisent ; les deux Street Cred changent | tous | P2 | 6.7, 6.7.1, 6.7.2 ; `swap · impératif` · 072 Hanako Arasaka |
| 5.7.7 | Voler un Gig par un effet, hors attaque | Gig area adverse → Gig area ami | tous | P2 | 6.8, 11.5.1.1.2, 11.5.1.6 ; `steal · impératif` · 060 Gorilla Arms |
| 5.7.8 | Vol modifié : « also steals a Gig », « steals 1 fewer Gig », « can't steal Gigs with value higher than … » | badge sur l'Unit, nombre à voler qui change | tous | P3 | 11.5.1.3 ; `steal · conjugué` · 028 Appetite for Destruction, 103 Take Control ; `steal · après modal` · 008 Chrome Fang |
| 5.7.9 | Un Gig devient min Gig ou max Gig | marque sur le dé | tous | P1 | 6.3.1, 6.3.2 ; `become · conjugué` · 011 Jackie Welles ; `a friendly max gig` · 009 El Sombrerón |
| 5.7.10 | Une value-pair se forme ou se défait | lien entre deux dés de même valeur | tous | P2 | 6.6, 6.6.1 ; `a value-pair` · 101 Peace Offering |
| 5.7.11 | Un lancer donne un min ou un max : déclencheur | le dé s'illumine | tous | P3 | `roll · conjugué` · 037 Kerry Eurodyne |
| 5.7.12 | Relancer le dé d'un roll in (« ignore the result and reroll it once ») : le premier résultat est annulé et ne déclenche rien | le premier jet s'efface, second lancer | tous | P3 | `reroll · impératif` · 037 Kerry Eurodyne |
| 5.7.13 | Le fixer area se vide | indicateur « empty » | tous | P2 | 5.10.5 ; `your fixer area` · 134 Nocturne OP55 N1 |

### 5.8 Le moment d'un effet : déclencheurs, attente, durées

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.8.1 | {Play} : un déclencheur, l'effet passe en attente quand la carte est jouée | la carte s'illumine en arrivant, puis son effet | tous | P1 | 11.24.1, 11.24.2 ; `{Play} · tête` · 016 Royce |
| 5.8.2 | Déclencheur écrit en clair « When … » | la source s'illumine, puis son effet | tous | P1 | 10.16, 10.17 ; `when` · 013 La Llorona |
| 5.8.3 | « The first time … each turn » : utilisé une fois, marqué jusqu'à la fin du tour | badge « utilisé » | tous | P2 | `the first time` · 011 Johnny Silverhand ; `each turn` · 001 Yorinobu Arasaka |
| 5.8.4 | « The next time … this turn » : un effet armé, consommé au prochain événement | badge armé, puis consommé | tous | P2 | `the next time` · 069 Safety Override |
| 5.8.5 | La file des effets en attente : le joueur du tour résout tous les siens d'abord, dans l'ordre qu'il choisit | file visible, un effet à la fois | tous | P1 | 10.11, 10.12, 10.13, 10.14 |
| 5.8.6 | Un effet invalide est ignoré, ou résolu en partie | la partie impossible s'éteint | tous | P3 | 10.6.1, 10.6.2, 2.4 |
| 5.8.7 | Un effet persistant s'applique, puis cesse quand sa source quitte sa zone | badge ou valeur qui apparaît, puis disparaît | tous | P2 | 10.22, 10.22.3 ; `while attacking` · 013 Saburo Arasaka |
| 5.8.8 | Une durée longue : « until your next turn », « next turn » | badge avec sa durée | tous | P2 | `until your next turn` · 127 Westbrook Netrunner ; `next turn` · 107 Evelyn Parker |
| 5.8.9 | Effets de l'adversaire qui se déclenchent dans mon tour (« When a Rival adjusts or swaps … ») | la carte adverse s'illumine | tous | P2 | 10.13 ; `adjust · conjugué` · 014 Meredith Stout |
| 5.8.10 | Plusieurs déclencheurs en tête ({Play} {Attack}) : l'effet se déclenche à chacun | la carte s'illumine à son arrivée, puis à chaque attaque | tous | P2 | 10.17.1 ; `{Play} · tête` · 002 Dexter DeShawn |
| 5.8.11 | La condition d'un déclencheur se vérifie à la résolution, pas au déclenchement | la carte s'illumine ; l'effet s'éteint si la condition manque à la résolution | tous | P3 | 10.16.1.1 |
| 5.8.12 | Un effet différé créé par un autre effet (« At the end of your turn, … » écrit après {Attack} dans le même paragraphe ; « defeat it at the end of this turn ») : il n'existe que si l'effet qui le crée s'est résolu, reste visible jusqu'à son moment, puis se résout | marque d'effet différé sur la carte jusqu'à la fin du tour, puis 2.13 | tous | P2 | 10.1.3, 8.16.1 ; `at the end of your turn` · 128 Dying Night ; `at the end of this turn` · 067 Cyberpsychosis |
| 5.8.13 | Une instruction remplacée par une autre quand une condition est remplie (« Draw 1. If …, draw 2 instead ») : seul le second geste se joue | la condition mise en avant, puis le seul geste retenu | tous | P2 | 10.24, 10.25 ; `instead` · 004a Lucyna Kushinada, 016 Royce |

## 6. Les demandes faites au joueur

Ce ne sont pas des mouvements mais des moments où le plateau attend une réponse : chacun demande un état visuel.

| # | Demande | Ce qui doit se voir | Prio | Source |
|---|---|---|---|---|
| 6.1 | Premier ou second | deux boutons | P1 | 7.5.2 |
| 6.2 | Mulligan ou garder | invite sur la main | P1 | 7.9.2 |
| 6.3 | Choisir une ou plusieurs cibles ; « up to N » permet zéro | cartes éligibles surlignées, sélection, validation | P1 | 2.8, 10.31.2 ; `up to N units` · 104 We Gotta Live Together |
| 6.4 | Choisir un Gig (ami, adverse, min, max…) | dés éligibles surlignés | P1 | `a gig` · 006 6th Street Recruits |
| 6.5 | Choisir de combien ajuster un Gig (« by up to N ») | sélecteur de valeur sur le dé | P1 | `adjust · impératif` · 002 Dexter DeShawn |
| 6.6 | Effet facultatif « you may » : oui ou non | invite sur la carte | P1 | 2.1.1 ; `you may` · 022 Yorinobu Arasaka |
| 6.7 | Payer ou non un coût d'effet (« You may pay 2 €$. If you do … ») | invite avec le coût | P1 | 2.7 ; `if you do` · 009 El Sombrerón |
| 6.8 | Choose one effect (options séparées par `//`), ou les deux si la condition est remplie | options côte à côte | P2 | `choose one effect` · 002 Dexter DeShawn ; `choose both` · 138 Towerfall |
| 6.9 | L'adversaire choisit pour vous (un effet, une destination) | invite côté adverse, attente de l'autre côté | P3 | `choose one effect` · 032 Gunpoint Diplomacy ; `chooses whether` · 099 Fool on the Hill |
| 6.10 | Choisir un nombre (« draw up to X ») | sélecteur | P2 | 10.31.3, 11.8.2.2 |
| 6.11 | Choisir un type de carte | trois options : Unit, Gear, Program | P3 | `choose a card type` · 119 Misty Olszewski |
| 6.12 | Ordonner ses effets en attente | file à ordonner | P2 | 10.12 |
| 6.13 | Appliquer ou non un remplacement facultatif ; choisir entre plusieurs | invite sur la carte | P2 | 10.26, 10.28 ; `instead` · 073 Jackie Welles |
| 6.14 | Ordonner les cartes qui entrent ensemble dans son trash | cartes à ranger par glisser | P3 | 5.9.4.1 |
| 6.15 | Dans une zone cachée, pouvoir ne rien trouver | bouton « ne rien trouver » | P3 | 5.3.2.4.1, 11.17.4.1 |
| 6.16 | React Step : à l'adversaire de répondre | indicateur « en attente de l'adversaire » | P1 | 9.7 |
| 6.17 | Action impossible | secousse, message de la règle | P1 | 11.7.1.1, 10.7 |
| 6.18 | Garder le jet d'un roll in, ou l'annuler et relancer (une fois) | deux boutons sur le dé | P3 | `reroll · impératif` · 037 Kerry Eurodyne |
| 6.19 | Choisir parmi les cartes cherchées : celle qui part au trash, celles qu'on garde, celles qu'on révèle | fenêtre privée des cartes, sélection, validation | P2 | 11.17.1, 5.3.2.5 ; `search · impératif` · 039 River Ward |

## 7. Fin de partie, overtime et hors du commun

| # | Action | Ce qui doit se voir | Prio | Source |
|---|---|---|---|---|
| 7.1 | Victoire : 7 Gigs ou plus dans son Gig area au début de son tour | les 7 dés mis en avant | P1 | 1.10, 8.6.1 |
| 7.2 | Overtime commence : deux tours de suite où les deux joueurs commencent avec un fixer area vide | bannière d'overtime | P2 | 1.11.1, 8.17 |
| 7.3 | En overtime, 7 Gigs à tout moment, ou déjà à l'entrée en overtime : victoire immédiate | les 7 dés, au milieu du geste en cours | P2 | 1.11, 1.11.2, 1.13 |
| 7.4 | Défaite : piocher dans un deck vide (même au milieu d'un « Draw 2 ») | deck vide mis en évidence | P1 | 1.14, 1.14.1, 8.6.4.1 |
| 7.5 | Concession | — | P2 | 1.16, 1.16.1 |
| 7.6 | Égalité : les deux joueurs gagnent, ou perdent, en même temps | bannière d'égalité | P3 | 1.13.1, 1.17.1 |
| 7.7 | Victoire ou défaite par la condition d'une carte | la carte en cause mise en avant | P3 | 1.12, 1.15 |
| 7.8 | Écran de victoire ou de défaite ; chaque pièce rendue à son propriétaire (les Gigs volés rentrent) | bannière finale | P1 | 1.5, 1.6, 1.7.3.2 |
| 7.9 | Une pièce change de contrôleur (un Gig volé) : contrôleur et propriétaire diffèrent | indication du propriétaire sur le dé | P3 | 1.7.3, 11.5.1.6 |

## 8. Gestes d'interface sans effet de jeu

| # | Geste | Prio | Source |
|---|---|---|---|
| 8.1 | Survol ou agrandissement d'une carte face visible (texte lisible) | P1 | 5.3.1.1 |
| 8.2 | Carte jouable, activable, ou Unit qui peut attaquer, mise en évidence | P1 | 8.10, 8.14, 9.3.1 |
| 8.3 | Compteurs : main, deck, cartes en jeu, Legends, Eddies (ready / spent), trash | P1 | 5.4.4, 5.5.5, 5.6.3, 5.7.4, 5.8.3 |
| 8.4 | Street Cred des deux joueurs, toujours visible, Null distinct de 0 | P1 | 11.2.1, 11.2.3, 5.11.4 ; `☆` · 078 Field Operator |
| 8.5 | Écart de Street Cred, quand une carte le compare | P2 | `differ · conjugué` · 002 Dexter DeShawn ; `than` · 003 Minotaur |
| 8.6 | Valeur de chaque dé lisible d'un coup d'œil par les deux joueurs | P1 | 7.2.3 |
| 8.7 | Power courant affiché quand il diffère du power imprimé (Gears, bonus) | P1 | 3.17.2, 3.17.4 |
| 8.8 | Marqueur Lag sur une Unit qui vient d'arriver | P1 | 11.3.1 |
| 8.9 | Texte du bas d'un Gear lisible sous la carte équipée | P1 | 11.9.1.1 |
| 8.10 | Consulter un trash (le sien ou l'adverse) ou la pile « removed » | P1 | 5.9.3, 5.13.1 |
| 8.11 | Réordonner sa main, réordonner son trash | P3 | 5.4.2, 5.9.4.2 |
| 8.12 | Annonce de chaque effet et de ses cibles à l'adversaire ; journal de la partie, une ligne par geste | P2 | 10.20.5, 9.3.4 |
| 8.13 | Geste de l'adversaire rejoué à vitesse lisible | P1 | 9.3.4 |
| 8.14 | Un compte qu'un effet lit en se résolvant (« for each friendly value-pair », « the total number of discarded cards »), affiché le temps de la résolution | P2 | `for each` · 072 Hanako Arasaka ; `the total number of` · 035 Shattered Memories |

## 9. Les effets composés, carte par carte

Chaque entrée est une capacité qui enchaîne plusieurs gestes : plusieurs instructions, un choix d'effets, un effet
différé ou un remplacement. Les cartes qui font exactement le même enchaînement partagent une entrée ; ce qui les
distingue (une condition, un nombre) est dit au pas concerné.

Comment lire une entrée : le **texte imprimé**, puis la séquence. Le pas `0` est ce qui lance l'effet. La colonne
**Ligne** renvoie au geste simple qui anime le pas (sections 1 à 8). La dernière colonne dit ce que le joueur décide
avant le pas suivant, et ce qui arrive si le pas est refusé ou impossible. Un effet se résout toujours le plus loin
possible : un pas impossible s'éteint et la suite continue, sauf quand elle en dépend (« If you do ») (10.2.1, 10.6.2,
ligne 5.8.6). Un effet déclenché passe d'abord dans la file des effets en attente (5.8.5) ; ce n'est rappelé que là où
il compte.

**Les liaisons imprimées**, et ce qu'elles font voir :

- « **Then,** » : le pas suivant attend que le précédent soit fini (10.2).
- « **If you do,** » : le pas suivant n'a lieu que si le précédent a eu lieu ; refusé ou impossible, la suite s'éteint.
- « **Otherwise,** » : l'autre branche, quand le pas précédent n'a pas eu lieu.
- « **… instead** » : un geste remplace l'autre ; un seul des deux se joue (5.8.13, 5.2.22).

### 9.1 — Piocher, puis défausser · 001 Yorinobu Arasaka, 113 Evelyn Parker, 125 Rita Wheeler

- 001 Yorinobu Arasaka (Legend) : « The first time a friendly ARASAKA Unit attacks each turn, draw 1. Then, if you have
  less than 20 ☆ (Street Cred), discard 1. »
- 113 Evelyn Parker (Unit) : « {Attack} Draw 1. Then, if you have more ☆ (Street Cred) than a Rival, discard 1. »
- 125 Rita Wheeler (Unit) : « The first time this Unit is spent each turn, draw 1, then discard 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | 001 : la première attaque d'une Unit ARASAKA amie ce tour ; 113 : son attaque ; 125 : la première fois qu'elle se dépense ce tour | 4.1.7, 5.2.6, 5.8.3 | tous | 001 et 125 : badge « utilisé ce tour » |
| 1 | Piocher 1 | 5.1.1 | privé | deck vide : défaite (7.4) |
| 2 | La condition se lit : 001 moins de 20 ☆ ; 113 plus de ☆ que l'adversaire ; 125 aucune | 8.4, 8.5 | tous | fausse : le pas 3 ne se joue pas |
| 3 | Choisir une carte de sa main et la défausser | 5.1.3 | tous | main vide : rien |

### 9.2 — Chercher, révéler, prendre, bottom-deck le reste · 001 Viktor Vektor, 046 Hanako Arasaka, 054 Sketchy Ripper

- 001 Viktor Vektor (Legend) : « {Call} Search the top 5 cards of your deck. Reveal up to 2 Gears with cost 2 or less
  and add them to your hand. Bottom-deck the rest in a random order. »
- 046 Hanako Arasaka (Unit) : « {Play} Search the top 4 cards of your deck. Reveal any number of cards with cost equal
  to any friendly Gig values and add them to your hand. Bottom-deck the rest. »
- 054 Sketchy Ripper (Unit) : « {Attack} Search the top 3 cards of your deck. Reveal a Gear and add it to your hand.
  Bottom-deck the rest. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | 001 : la Legend se retourne ; 046 : l'Unit arrive ; 054 : l'Unit attaque | 5.3.2, 5.8.1, 4.1.7 | tous | — |
| 1 | Les N cartes du dessus (5, 4 ou 3) s'ouvrent dans une fenêtre que seul le joueur voit ; elles restent dans le deck | 5.1.9 | privé | deck plus court : les cartes qu'il y a |
| 2 | Choisir les cartes qui répondent au critère : 001 jusqu'à 2 Gears de coût 2 ou moins ; 046 autant qu'on veut, de coût égal à la valeur d'un de ses Gigs ; 054 un Gear | 6.19 | privé | on peut ne rien trouver, même volontairement : rien n'est montré (5.1.11, 6.15) |
| 3 | Chaque carte choisie est révélée à l'adversaire, puis va en main | 5.1.10 | tous, puis privé | — |
| 4 | Le reste part sous le deck, dans un ordre au hasard | 5.1.13 | caché | — |

### 9.3 — À l'appel, un bonus ou un malus de power, ou piocher · 002 Dexter DeShawn, 110 Wakako Okada

- 002 Dexter DeShawn (Legend) : « {Call} Choose one effect. » puis « Give a friendly Unit +2 power this turn. // Draw 1. »
- 110 Wakako Okada (Legend) : « {Call} Choose one effect. » puis « Give a rival Unit -2 power this turn. // Draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La Legend se retourne (Call a Legend) et s'illumine | 3.11, 5.3.2 | tous | — |
| 1 | Choisir une des deux options, montrées côte à côte | 6.8 | tous | le choix est obligatoire |
| 2a | Option 1 : choisir une Unit (002 : amie ; 110 : adverse) ; son power change de +2 (002) ou −2 (110) jusqu'à la fin du tour | 6.3, 5.2.13, 2.14 | tous | aucune Unit : l'option ne fait rien |
| 2b | Option 2 : piocher 1 | 5.1.1 | privé | — |

### 9.4 — Une permission d'attaque, et un bonus pour un ROCKER · 003 Johnny Silverhand

003 Johnny Silverhand (Legend) : « 2 €$, {Spend} A friendly Unit can attack spent rival Units the turn it's played. If
it's a ROCKER Unit, also give it +2 power this turn. This effect costs -1 €$ for each friendly Gig with 8+ value. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le coût affiché de l'effet baisse de 1 €$ par Gig ami de valeur 8 ou plus `[N4]` | 5.6.3 | tous | — |
| 1 | Payer le coût, puis dépenser Johnny | 3.14, 3.19 | tous | coût impayable : pas d'activation (3.15) |
| 2 | Choisir une Unit amie : badge « peut attaquer les Units adverses spent le tour où elle est jouée » | 6.3, 5.2.19 | tous | — |
| 3 | Si c'est une Unit ROCKER : +2 power jusqu'à la fin du tour | 5.2.13 | tous | sinon le pas s'éteint |

### 9.5 — Piocher, ou davantage à la place · 004a Lucyna Kushinada, 037 Kerry Eurodyne

- 004a Lucyna Kushinada (Legend) : « {Call}: Draw 1. If you control 2 or more min Gigs, draw 2 instead. »
- 037 Kerry Eurodyne (Legend), seconde ligne : « When you roll a min or max value on a Gig, draw 1. If it's a d20, draw
  3 instead. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | 004a : la Legend se retourne ; 037 : un lancer de Gig s'arrête sur son min ou son max | 5.3.2, 5.7.11 | tous | 037 : un jet ignoré par la relance ne déclenche rien (5.7.12) |
| 1 | La condition se lit : 004a deux min Gigs amis ou plus ; 037 le dé est un d20 | 5.7.9 | tous | — |
| 2 | Piocher 1 si la condition est fausse ; sinon piocher 2 (004a) ou 3 (037) à la place — un seul des deux gestes | 5.8.13, 5.1.1 | privé | — |

### 9.6 — Trash 3, puis reprendre un Program BRAINDANCE · 005a V

005a V (Legend) : « {Call} Trash 3. Then, add 1 BRAINDANCE Program from your trash to your hand. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La Legend se retourne et s'illumine | 5.3.2 | tous | — |
| 1 | Trash 3 : la carte du dessus est révélée et posée au trash, trois fois, une à la fois | 5.1.6 | tous | deck vide : le geste s'arrête là |
| 2 | Choisir un Program BRAINDANCE dans tout son trash (pas seulement les trois cartes) et le prendre en main | 6.3, 5.1.8 | tous | aucun : rien |

### 9.7 — Payer pour gagner du power · 009 El Sombrerón

009 El Sombrerón (Unit) : « {Attack} You may pay 2 €$. If you do, this Unit gains power equal to a friendly max Gig this
turn. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit attaque | 4.1.7 | tous | — |
| 1 | « Payer 2 €$ ? » | 6.7 | tous | refus, ou paiement impossible (3.3) : fin |
| 2 | Dépenser 2 Eddies ou Legends | 3.1 | tous | — |
| 3 | Choisir un max Gig ami ; le power de l'Unit change de sa valeur jusqu'à la fin du tour `[N5]` | 6.4, 5.2.15 | tous | aucun max Gig : le paiement est fait, rien ne change |

### 9.8 — Baisser un Gig ami, piocher s'il devient min · 011 Jackie Welles

011 Jackie Welles (Legend) : « The first time you play a Blue Unit or Blue Gear each turn, you may decrease a friendly
Gig by up to 2. If it becomes a min Gig, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La première Unit ou le premier Gear Blue joué ce tour | 3.5, 3.6, 5.8.3 | tous | badge « utilisé ce tour » |
| 1 | « Baisser un Gig ami ? » | 6.6 | tous | refus : fin |
| 2 | Choisir un Gig ami et de combien (0 à 2) | 6.4, 6.5 | tous | — |
| 3 | La valeur descend | 5.7.2 | tous | déjà à 1 : rien (5.7.5) |
| 4 | S'il devient min Gig : la marque min apparaît, piocher 1 | 5.7.9, 5.1.1 | tous, puis privé | sinon fin |

### 9.9 — Vaincre une Unit, une plus forte à la place · 016 Royce

016 Royce (Unit) : « {Play} Defeat a rival Unit with power 2 or less. If you have more ☆ (Street Cred) than a Rival,
defeat a rival Unit with power 3 or less instead. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive | 5.8.1 | tous | — |
| 1 | Les deux Street Cred sont comparés | 8.5 | tous | — |
| 2 | Choisir une Unit adverse de power 2 ou moins, ou 3 ou moins si le joueur a plus de ☆ — une seule défaite | 5.8.13, 6.3 | tous | aucune cible : rien |
| 3 | Elle part au trash de son propriétaire | 5.2.1 | tous | — |

### 9.10 — Jouer une Unit gratuitement, qui peut attaquer · 022 Yorinobu Arasaka

022 Yorinobu Arasaka (Unit) : « {Play} You may play a Unit with cost 4 or less from your hand or trash for free. It can
attack rival Units this turn. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive | 5.8.1 | tous | — |
| 1 | « Jouer une Unit ? » | 6.6 | tous | refus : fin |
| 2 | Choisir une Unit de coût 4 ou moins dans sa main ou son trash | 6.3 | privé (main) ou tous (trash) | aucune : fin |
| 3 | Elle est révélée et posée sur le field, ready, avec Lag, sans paiement ; son propre {Play} passe en attente | 3.5, 5.2.11, 5.6.5 | tous | — |
| 4 | Badge « peut attaquer les Units adverses ce tour » malgré le Lag | 5.2.19 | tous | — |

### 9.11 — Regarder une Legend, l'appeler gratuitement · 023 Arasaka Emergency Radioport

023 Arasaka Emergency Radioport (Gear) : « When this Unit or Legend is spent, you may look at a friendly face-down
Legend. If that Legend is ARASAKA or has {Go Solo}, you may Call it for free. (You may only Call a Legend once per
turn.) »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit ou la Legend équipée se dépense | 5.2.6 | tous | — |
| 1 | « Regarder une Legend ? » | 6.6 | tous | refus : fin |
| 2 | Choisir une Legend amie face cachée ; elle se soulève pour son seul joueur et devient connue | 6.3, 5.3.4, 5.3.5 | privé (la marque « connue » : tous) | aucune : fin |
| 3 | Si elle est ARASAKA ou porte {Go Solo} : « L'appeler gratuitement ? » | 6.6 | privé | sinon fin : elle reste face cachée, connue |
| 4 | Elle se retourne sans paiement ; son {Call} se déclenche | 5.3.3, 5.3.2 | tous | Call a Legend déjà fait ce tour : impossible (3.16) |

### 9.12 — Le Gear est vaincu à la place de l'Unit · 024 Deadman Transmitter

024 Deadman Transmitter (Gear) : « If this Unit would be defeated, defeat its "DEADMAN TRANSMITTER" instead. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit équipée va être vaincue, en combat ou par un effet | 4.3.6, 5.2.1 | tous | — |
| 1 | La destruction s'interrompt avant de la toucher (remplacement obligatoire) | 5.2.22 | tous | plusieurs remplacements possibles : on choisit lequel (6.13) |
| 2 | Deadman Transmitter part au trash à sa place ; l'Unit reste, son power baisse de celui du Gear | 5.4.4 | tous | — |

### 9.13 — Trash 3, en prendre une d'un type · 027 All is Lost, 114 Hacked Corpo

- 027 All is Lost (Program) : « Trash 3. Add a Unit from among them to your hand. »
- 114 Hacked Corpo (Unit) : « {Play} Trash 3. Add a Program from among them to your hand. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | 027 : le Program est joué ; 114 : l'Unit arrive | 3.7, 5.8.1 | tous | — |
| 1 | Trash 3 : trois cartes du dessus révélées et posées au trash, une à la fois | 5.1.6 | tous | deck plus court : ce qu'il y a |
| 2 | Choisir parmi ces trois cartes une Unit (027) ou un Program (114) | 6.3 | tous | aucune : rien |
| 3 | Elle passe du trash à la main | 5.1.7 | tous | — |

### 9.14 — Le prochain combat gagné de 3 vole aussi un Gig · 028 Appetite for Destruction

028 Appetite for Destruction (Program) : « The next time a friendly Unit wins a fight by 3+ power this turn, it also
steals a Gig. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué, puis part au trash ; l'effet reste armé | 3.7, 5.8.4 | tous | badge armé jusqu'à la fin du tour |
| 1 | Une Unit amie gagne un combat avec au moins 3 power d'écart | 4.3.3, 4.3.5 | tous | écart plus petit : l'effet reste armé ; fin du tour : il tombe (2.14) |
| 2 | Après le combat, elle vole un Gig : choisir un Gig adverse, il passe de son côté | 4.3.12, 6.4, 5.7.8 | tous | Gig area adverse vide : rien |

### 9.15 — Vaincre une Unit, ou deux à la place · 029 Bonnie and Clyde

029 Bonnie and Clyde (Program) : « Defeat a rival Unit with power 4 or less. You may defeat 2 instead if a Rival
controls at least 2 Gigs more than you. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Si l'adversaire a au moins 2 Gigs de plus : « En vaincre deux ? » | 8.3, 6.6 | tous | sinon une seule |
| 2 | Choisir une ou deux Units adverses de power 4 ou moins | 5.8.13, 6.3 | tous | une seule cible valide : une seule (6.3) |
| 3 | Elles partent au trash de leur propriétaire | 5.2.1 | tous | — |

### 9.16 — Deux effets donnés, ou un seul choisi par l'adversaire · 032 Gunpoint Diplomacy

032 Gunpoint Diplomacy (Program) : « Give a friendly Unit these effects. If you have less ☆ (Street Cred) than a Rival,
they instead choose one effect for you. » puis « The next time this Unit attacks this turn, it may attack ready
Units. // Give this Unit +3 power this turn. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir une Unit amie | 6.3 | tous | aucune : rien |
| 2 | Les deux Street Cred sont comparés | 8.5 | tous | — |
| 3a | Pas moins de ☆ : l'Unit reçoit les deux effets | 5.2.25, 5.2.13 | tous | — |
| 3b | Moins de ☆ : l'adversaire choisit pour vous une des deux options | 6.9, 6.8 | tous | attente côté joueur, invite côté adverse |
| 4 | « Prochaine attaque » : badge sur l'Unit ; à sa prochaine attaque de ce tour, les Units adverses ready deviennent des cibles, puis le badge tombe | 5.2.25, 4.1.2 | tous | pas d'attaque ce tour : le badge tombe en fin de tour (2.14) |
| 5 | « +3 power » : la valeur monte jusqu'à la fin du tour | 5.2.13 | tous | — |

### 9.17 — Monter un Gig, piocher si un Gig vaut 8 ou plus · 033 Industrial Assembly

033 Industrial Assembly (Program) : « Increase a Gig by up to 4. If you control a Gig with 8+ value, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir un Gig, ami ou adverse, et de combien (0 à 4) | 6.4, 6.5 | tous | — |
| 2 | La valeur monte | 5.7.1 | tous | déjà au max : rien (5.7.5) |
| 3 | Si le joueur contrôle un Gig de valeur 8 ou plus : piocher 1 | 5.1.1 | privé | sinon fin |

### 9.18 — Tout le monde défausse sa main, puis le total décide · 035 Shattered Memories

035 Shattered Memories (Program), deux paragraphes, donc deux effets résolus l'un après l'autre : « Each player
discards their hand and may draw 5. » puis « If the total number of discarded cards equals the value of a friendly
Gig, draw 2. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Les deux mains partent au trash, celle du joueur du tour d'abord | 5.1.5 | tous | main vide : zéro carte |
| 2 | Chaque joueur, celui du tour d'abord : « Piocher 5 ? », puis il pioche | 6.6, 5.1.1 | privé | refus : il garde une main vide |
| 3 | Le total des cartes défaussées par les **deux** joueurs s'affiche | 8.14 | tous | — |
| 4 | S'il égale la valeur d'un Gig ami : piocher 2 | 5.1.1 | privé | sinon fin |

### 9.19 — Sacrifier un Gear pour piocher 2, sinon 1 · 036 Dum Dum

036 Dum Dum (Legend) : « {Call} You may defeat a friendly Gear. If you do, draw 2. Otherwise, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La Legend se retourne | 5.3.2 | tous | — |
| 1 | « Vaincre un Gear ami ? » | 6.6 | tous | — |
| 2 | Oui : choisir un Gear ami, il part au trash | 6.3, 5.4.4 | tous | aucun Gear : c'est un refus |
| 3 | Gear vaincu : piocher 2 ; refus : piocher 1 | 5.1.1 | privé | — |

### 9.20 — Ignorer le jet du roll in et relancer · 037 Kerry Eurodyne

037 Kerry Eurodyne (Legend), première ligne : « When you roll in a Gig from your fixer area, you may ignore the result
and reroll it once. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le dé du roll in est lancé, sa face s'affiche | 2.9 | tous | — |
| 1 | « Garder ou relancer ? » | 6.18 | tous | garder : le Gig se pose (2.10) |
| 2 | Le premier jet s'efface, sans rien déclencher ; second lancer | 5.7.12 | tous | une seule relance |
| 3 | Le Gig se pose avec le second résultat | 2.10 | tous | — |

### 9.21 — À l'appel, un bouclier ou piocher · 038 Muamar Reyes

038 Muamar Reyes (Legend) : « {Call} Choose one effect. » puis « A friendly Unit can't be defeated in a fight this turn.
// Draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La Legend se retourne | 5.3.2 | tous | — |
| 1 | Choisir une des deux options | 6.8 | tous | — |
| 2a | Choisir une Unit amie : bouclier « ne peut pas être vaincue en combat » jusqu'à la fin du tour | 6.3, 5.2.21, 2.14 | tous | aucune Unit : rien |
| 2b | Piocher 1 | 5.1.1 | privé | — |

### 9.22 — River Ward : regarder 2 cartes, en mettre une au trash, reposer l'autre · 039 River Ward

039 River Ward (Legend), seconde ligne : « When a friendly equipped Unit is defeated, search the top 2 cards of your
deck and trash 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Une Unit amie équipée est vaincue (en combat ou par un effet) ; River Ward s'illumine | 4.3.6, 5.2.1, 5.8.2 | tous | l'effet attend son tour dans la file (5.8.5) |
| 1 | Les 2 cartes du dessus du deck s'ouvrent dans une fenêtre que seul leur propriétaire voit | 5.1.9 | privé | une seule carte au deck : elle seule ; deck vide : rien |
| 2 | Il choisit celle qui part au trash | 6.19 | privé | obligatoire : la carte ne dit pas « may » |
| 3 | Elle part au trash, face visible | 5.1.22 | tous | — |
| 4 | L'autre retourne sur le dessus du deck, face cachée | 5.1.12 | caché | — |

### 9.23 — Selon la parité du Gig volé : piocher, ou l'adversaire défausse · 040 Rogue Amendiares

040 Rogue Amendiares (Legend) : « When a friendly Legend steals a Gig, if its value is even, draw 1. If its value is
odd, a Rival discards 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Une Legend amie (jouée comme Unit) vole un Gig ; une fois par Gig volé, après son déplacement | 4.4.6 | tous | — |
| 1 | La valeur du Gig volé est mise en avant | 8.6 | tous | — |
| 2a | Paire : piocher 1 | 5.1.1 | privé | — |
| 2b | Impaire : l'adversaire choisit une carte de sa main et la défausse | 5.1.4 | tous | main adverse vide : rien |

### 9.24 — Défausser une carte pour garder son Gig · 042 Alt Cunningham

042 Alt Cunningham (Unit), seconde ligne : « When a rival Unit would steal a Gig, you may discard 1 with cost equal to
that Gig's value. If you do, the Gig isn't stolen. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Pendant le vol de l'adversaire, tous les Gigs sont choisis ; au moment où le dé d'un Gig bougerait | 4.4.3, 4.4.4 | tous | — |
| 1 | Invite chez le défenseur : « Défausser une carte de coût égal à la valeur de ce Gig ? » | 6.6, 6.13 | privé | refus, ou aucune carte de ce coût : le dé part (4.4.5) |
| 2 | Choisir la carte et la défausser | 5.1.3 | tous | — |
| 3 | Le dé part puis revient à sa place : ce Gig n'est pas volé | 4.4.4 | tous | — |
| 4 | Les pas 1 à 3 se répètent pour chaque Gig choisi | 4.4.4 | tous | — |

### 9.25 — L'adversaire défausse, et encore une si le coût tombe juste · 044 Caliber

044 Caliber (Unit), seconde ligne : « {Defeated} A Rival discards 1. If the card's cost equals the value of a friendly
Gig, that Rival discards 1 more. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Caliber est vaincue et arrive au trash ; son {Defeated} s'illumine | 4.3.7 | tous | — |
| 1 | L'adversaire choisit une carte de sa main et la défausse | 5.1.4 | tous | main vide : fin |
| 2 | Le coût de cette carte défaussée est comparé aux Gigs amis | 8.6 | tous | — |
| 3 | Égal à la valeur d'un Gig ami : l'adversaire défausse une carte de plus | 5.1.4 | tous | sinon fin |

### 9.26 — Sacrifier un Gear pour vaincre une Unit · 045 Gilded Matón

045 Gilded Matón (Unit) : « {Play} You may defeat a friendly Gear. If you do, defeat a rival Unit with cost 3 or less. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive | 5.8.1 | tous | — |
| 1 | « Vaincre un Gear ami ? » | 6.6 | tous | refus, ou aucun Gear : fin |
| 2 | Choisir un Gear ami, il part au trash | 6.3, 5.4.4 | tous | — |
| 3 | Choisir une Unit adverse de coût 3 ou moins, elle part au trash de son propriétaire | 6.3, 5.2.1 | tous | aucune : le Gear est perdu quand même |

### 9.27 — Vaincre un Gear, piocher si son coût tombe juste · 047 Heywood Ripperdoc

047 Heywood Ripperdoc (Unit) : « {Play} You may defeat a Gear. If its cost equals the value of a friendly Gig, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive | 5.8.1 | tous | — |
| 1 | « Vaincre un Gear ? » | 6.6 | tous | refus : fin |
| 2 | Choisir un Gear, ami ou adverse, il part au trash de son propriétaire | 6.3, 5.4.4 | tous | — |
| 3 | Son coût égale la valeur d'un Gig ami : piocher 1 | 8.6, 5.1.1 | privé | sinon fin |

### 9.28 — Se coucher et coucher une Unit adverse · 051 Offduty Malfini

051 Offduty Malfini (Unit) : « {Play} Spend this Unit and a rival Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive, ready | 5.8.1 | tous | — |
| 1 | Elle se couche | 5.2.4 | tous | — |
| 2 | Choisir une Unit adverse, elle se couche | 6.3, 5.2.4 | tous | aucune Unit adverse ready : seule Malfini est couchée |

### 9.29 — Regarder ses Legends, en appeler une · 055 T-Bug

055 T-Bug (Unit) : « {Defeated} Look at all friendly face-down Legends. Then, you may Call a Legend for free. (You can
only Call a Legend once per turn.) »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | T-Bug est vaincue et arrive au trash | 4.3.7 | tous | — |
| 1 | Toutes ses Legends face cachée se soulèvent pour lui seul et deviennent connues | 5.3.6, 5.3.5 | privé | aucune : le pas s'éteint |
| 2 | « Appeler une Legend gratuitement ? », puis laquelle | 6.6, 6.3 | tous | refus : fin |
| 3 | Elle se retourne sans paiement ; son {Call} se déclenche | 5.3.3, 5.3.2 | tous | Call a Legend déjà fait ce tour : impossible (3.16) |

### 9.30 — Un Gear CYBERWARE du trash, sur une autre Unit · 058 Viktor Vektor

058 Viktor Vektor (Unit) : « {Play} Play a CYBERWARE Gear with cost 2 or less from your trash for free. Equip it only to
another friendly Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive | 5.8.1 | tous | — |
| 1 | Choisir un Gear CYBERWARE de coût 2 ou moins dans son trash | 6.3 | tous | aucun : fin |
| 2 | Choisir une autre Unit amie (ni Viktor, ni une Legend) | 6.3, 5.4.1 | tous | aucune : le Gear ne peut pas être joué (3.4) |
| 3 | Le Gear passe du trash sous cette Unit, sans paiement | 5.4.6, 5.6.5 | tous | — |

### 9.31 — Rejouer une Unit du trash, puis bottom-deck · 063 The Relic

063 The Relic (Gear) : « {Defeated} Play another Unit with cost 9 or less from your trash for free. Then, bottom-deck
this Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La défaite qui déclenche l'effet `[N3]` ; la carte au trash s'illumine | 4.3.7 | tous | — |
| 1 | Choisir une autre Unit de coût 9 ou moins dans son trash | 6.3 | tous | aucune : le pas s'éteint, le pas 3 a lieu |
| 2 | Elle passe sur le field, ready, avec Lag, sans paiement | 5.2.11 | tous | — |
| 3 | « This Unit » part sous le deck `[N3]` | 5.1.24 ou 5.2.9 | tous, puis caché | — |

### 9.32 — Ajuster un Gig, piocher si trois valeurs diffèrent · 064 Zetatech Faceplate

064 Zetatech Faceplate (Gear) : « When this Unit or Legend is spent, adjust a Gig by up to 1. Then, if you control 3 or
more Gigs with different values, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit ou la Legend équipée se dépense | 5.2.6 | tous | — |
| 1 | Choisir un Gig, le sens et de combien (0 ou 1) | 6.4, 6.5 | tous | — |
| 2 | La valeur change | 5.7.3 | tous | — |
| 3 | Trois Gigs amis ou plus de valeurs différentes : piocher 1 | 5.1.1 | privé | sinon fin |

### 9.33 — Ajuster un Gig, piocher si deux valeurs diffèrent · 065 Afterparty at Lizzie's

065 Afterparty at Lizzie's (Program) : « Adjust a Gig by up to 1. If you control 2 or more Gigs with different values,
draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir un Gig, le sens et de combien (0 ou 1) | 6.4, 6.5 | tous | — |
| 2 | La valeur change | 5.7.3 | tous | — |
| 3 | Deux Gigs amis ou plus de valeurs différentes : piocher 1 | 5.1.1 | privé | sinon fin |

### 9.34 — Vendre la carte du dessus, piocher si pair et impair · 066 Bootleg Black Sapphire Show

066 Bootleg Black Sapphire Show (Program), deux paragraphes résolus l'un après l'autre : « Sell the top card of your
deck. » puis « If you control a Gig with an even value and a Gig with an odd value, draw 2. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | La carte du dessus du deck passe dans l'Eddies area, face cachée et ready, sans être montrée ; Sell for Turn reste offert | 5.6.1 | caché | deck vide : rien |
| 2 | Un Gig ami pair et un Gig ami impair : piocher 2 | 5.1.1 | privé | sinon fin |

### 9.35 — Cyberpsychosis : un bonus, et une défaite si l'Unit vole ou combat ensuite · 067 Cyberpsychosis

067 Cyberpsychosis (Program) : « {Quick} Give an equipped Unit +3 power this turn for each of its equipped Gears. If that
Unit steals or fights, defeat it at the end of this turn. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué, dans sa Main Phase ou en réaction à une attaque | 3.7, 4.2.5 | tous | — |
| 1 | Choisir une Unit équipée, amie ou adverse | 6.3 | tous | aucune : rien |
| 2 | Le nombre de ses Gears s'affiche ; son power monte de 3 par Gear, jusqu'à la fin du tour | 8.14, 5.2.13 | tous | — |
| 3 | Une marque de défaite retardée se pose sur l'Unit | 5.2.23, 5.8.12 | tous | — |
| 4 | Si l'Unit vole ou combat **après** la résolution de la carte, la marque s'arme | 5.2.23 | tous | un vol ou un combat d'avant la carte ne compte pas |
| 5 | À la fin de ce tour (celui de l'adversaire si la carte a été jouée en réaction) : marque armée, l'Unit est vaincue ; sinon la marque s'efface | 2.13, 5.2.1 | tous | l'Unit a déjà quitté le field : rien |

### 9.36 — La prochaine défaite en combat emporte l'adversaire · 069 Safety Override

069 Safety Override (Program) : « {Quick} The next time a friendly Unit loses a fight this turn, defeat the opposing
rival Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué, souvent en réaction ; l'effet reste armé | 4.2.5, 5.8.4 | tous | badge armé jusqu'à la fin du tour |
| 1 | Une Unit amie perd un combat | 4.3.3, 4.3.5 | tous | aucun combat perdu : le badge tombe en fin de tour (2.14) |
| 2 | Après le combat, l'Unit adverse de ce combat part au trash de son propriétaire | 4.3.12, 5.2.1 | tous | elle a déjà quitté le field : rien |

### 9.37 — Trash 4, prendre un Gear, ou le jouer gratuitement à la place · 070 The Heist

070 The Heist (Program) : « Trash 4. Add a Gear from among them to your hand. If that Gear's cost equals the value of a
friendly Gig, you may play it for free instead. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Trash 4, une carte à la fois | 5.1.6 | tous | — |
| 2 | Choisir un Gear parmi ces quatre cartes | 6.3 | tous | aucun : fin |
| 3 | Si son coût égale la valeur d'un Gig ami : « Le jouer gratuitement à la place ? » | 8.6, 6.6 | tous | sinon, ou refus : pas 4b |
| 4a | Oui : il passe du trash sous une Unit ou une Legend face visible amie | 5.4.6, 5.6.5 | tous | — |
| 4b | Il passe du trash à la main | 5.1.7 | tous | — |

### 9.38 — Donner {Blocker}, et du power avec une value-pair · 071 Goro Takemura (première ligne)

071 Goro Takemura (Legend) : « {Quick} 1 €$, {Spend} Give a friendly Unit with cost 4 or less {Blocker} this turn. If you
control a value-pair of Gigs, also give it +1 power this turn. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'effet est activé, aussi pendant le React Step | 4.2.4 | tous | — |
| 1 | Payer 1 €$, puis dépenser Goro | 3.14, 3.19 | tous | coût impayable : pas d'activation (3.15) |
| 2 | Choisir une Unit amie de coût 4 ou moins : badge {Blocker} jusqu'à la fin du tour | 6.3, 5.2.17 | tous | — |
| 3 | Si le joueur a une value-pair : +1 power jusqu'à la fin du tour | 5.7.10, 5.2.13 | tous | sinon fin |

### 9.39 — Après un {Blocker}, défausser pour piocher · 071 Goro Takemura (seconde ligne)

071 Goro Takemura (Legend) : « When a friendly Unit uses {Blocker}, you may discard 1. If you do, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Une Unit amie utilise {Blocker} | 4.2.3, 5.8.2 | tous | — |
| 1 | « Défausser une carte ? » | 6.6 | tous | refus, ou main vide : fin |
| 2 | Choisir la carte et la défausser | 5.1.3 | tous | — |
| 3 | Piocher 1 | 5.1.1 | privé | — |

### 9.40 — Payer pour que Jackie meure à la place · 073 Jackie Welles

073 Jackie Welles (Legend), seconde ligne : « If a friendly Unit would be defeated, you may pay 1 €$ to defeat this Legend
instead. (Remove it from the game.) »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Une Unit amie va être vaincue | 4.3.6, 5.2.1 | tous | — |
| 1 | Invite sur Jackie : « Payer 1 €$ pour qu'elle soit vaincue à la place ? » | 6.13, 6.7 | tous | refus, ou paiement impossible : l'Unit est vaincue |
| 2 | Payer 1 €$ | 3.1 | tous | — |
| 3 | L'Unit reste ; Jackie est vaincue à sa place et quitte le jeu | 5.3.10, 5.3.12 | tous | — |

### 9.41 — À l'appel, coucher une Unit ou piocher · 074 Padre

074 Padre (Legend) : « {Call} Choose one effect. » puis « Spend a rival Unit. // Draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | La Legend se retourne | 5.3.2 | tous | — |
| 1 | Choisir une des deux options | 6.8 | tous | — |
| 2a | Choisir une Unit adverse, elle se couche | 6.3, 5.2.4 | tous | aucune : rien |
| 2b | Piocher 1 | 5.1.1 | privé | — |

### 9.42 — Passer un Gear à une Unit et la redresser · 075 Panam Palmer (Legend)

075 Panam Palmer (Legend), première ligne : « 2 €$, {Spend} Move a Gear from this Legend to an unequipped friendly Unit.
If you do, ready that Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Payer 2 €$, puis dépenser Panam | 3.14, 3.19 | tous | coût impayable ou aucune cible : pas d'activation (3.15) |
| 1 | Choisir un Gear sous Panam et une Unit amie sans Gear | 6.3 | tous | — |
| 2 | Le Gear glisse d'une carte à l'autre | 5.4.3 | tous | — |
| 3 | L'Unit se redresse | 5.2.7 | tous | le Gear n'a pas bougé : rien |

### 9.43 — Défausser, puis piocher par Legend face visible · 085 Panam Palmer (Unit)

085 Panam Palmer (Unit), seconde ligne : « {Attack} Discard 1. If you do, draw 1 for each friendly face-up Legend. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit attaque | 4.1.7 | tous | — |
| 1 | Choisir une carte de sa main et la défausser (obligatoire) | 5.1.3 | tous | main vide : fin, sans pioche |
| 2 | Le nombre de Legends amies face visible s'affiche | 8.14 | tous | — |
| 3 | Piocher autant | 5.1.1 | privé | zéro : rien |

### 9.44 — Défausser, puis vaincre une Unit spent moins chère · 093 Overwatch

093 Overwatch (Gear) : « {Quick} 1 €$, {Spend} Discard 1. Defeat a spent rival Unit with cost equal to or less than the
discarded card's cost. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'effet est activé, aussi pendant le React Step ; payer 1 €$, puis dépenser l'Unit ou la Legend équipée | 4.2.4, 3.14 | tous | coût impayable : pas d'activation (3.15) |
| 1 | Choisir une carte de sa main et la défausser | 5.1.3 | tous | main vide : la suite n'a pas de coût de référence, rien |
| 2 | Le coût de la carte défaussée s'affiche | 8.14 | tous | — |
| 3 | Choisir une Unit adverse spent de coût égal ou inférieur, elle part au trash de son propriétaire | 6.3, 5.2.1 | tous | aucune : rien |

### 9.45 — Coucher toutes les Units adverses, puis en vaincre une · 098 (Don't Fear) The Reaper

098 (Don't Fear) The Reaper (Program) : « Spend all rival Units. Then, defeat a spent Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Toutes les Units adverses se couchent, en lot | 5.2.5 | tous | — |
| 2 | Choisir une Unit spent, adverse ou amie, elle part au trash de son propriétaire | 6.3, 5.2.1 | tous | aucune : rien |

### 9.46 — L'adversaire choisit : en main, ou au trash et piocher 2 · 099 Fool on the Hill

099 Fool on the Hill (Program) : « Reveal the top 2 cards of your deck. A Rival chooses whether you add them to your
hand or trash them. If you trash them, draw 2. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Les 2 cartes du dessus sont montrées au centre | 5.1.15 | tous | — |
| 2 | L'adversaire choisit : en main, ou au trash | 6.9, 5.1.16 | tous | attente côté joueur |
| 3a | En main : les deux cartes partent dans la main | 5.1.16 | tous, puis privé | — |
| 3b | Au trash : les deux cartes partent au trash, puis piocher 2 | 5.1.16, 5.1.1 | tous, puis privé | — |

### 9.47 — Coucher et verrouiller une Unit, piocher si ☆ pair · 100 Memory Relapse

100 Memory Relapse (Program) : « Spend a rival Unit. It can't ready until your next turn. If your ☆ (Street Cred) is an
even number, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir une Unit adverse, elle se couche | 6.3, 5.2.4 | tous | aucune : les pas 1 et 2 s'éteignent |
| 2 | Verrou « ne peut pas se redresser » jusqu'au prochain tour du joueur | 5.2.8, 5.8.8 | tous | retiré au début de son prochain tour (2.3) |
| 3 | Street Cred pair : piocher 1 | 8.4, 5.1.1 | privé | impair, ou Null : fin |

### 9.48 — Copier la valeur d'un Gig, piocher si une paire se forme · 101 Peace Offering

101 Peace Offering (Program) : « You may set a Gig's value to the value of another Gig. Then, if you control a
value-pair, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | « Changer un Gig ? » | 6.6 | tous | refus : passer au pas 4 |
| 2 | Choisir le Gig à changer, puis le Gig modèle, de n'importe quel côté | 6.4 | tous | — |
| 3 | La valeur est remplacée | 5.7.4 | tous | valeur absente de ce dé : rien (5.7.5) |
| 4 | Si le joueur a une value-pair : le lien apparaît, piocher 1 | 5.7.10, 5.1.1 | tous, puis privé | sinon fin |

### 9.49 — Une Unit adverse vole un Gig de moins · 103 Take Control

103 Take Control (Program) : « {Quick} A rival Unit steals 1 fewer Gig this turn. If that Unit is an AI, DRONE, or
VEHICLE, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué, souvent en réaction à une attaque | 4.2.5 | tous | — |
| 1 | Choisir une Unit adverse : badge « vole 1 Gig de moins » jusqu'à la fin du tour | 6.3, 5.7.8 | tous | — |
| 2 | Si elle est AI, DRONE ou VEHICLE : piocher 1 | 5.1.1 | privé | sinon fin |

### 9.50 — Rejouer un Program du trash, puis bottom-deck · 106 Alt Cunningham (seconde ligne)

106 Alt Cunningham (Legend) : « 1 €$, {Spend} Play a Program from your trash. Bottom-deck it after you play it. (You
still pay its cost.) »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Payer 1 €$, puis dépenser Alt | 3.14, 3.19 | tous | — |
| 1 | Choisir un Program dans son trash | 6.3 | tous | — |
| 2 | Payer son coût (une réduction armée s'applique, 5.6.6) | 3.1 | tous | coût impayable : jeu invalide (3.4) |
| 3 | Il passe au centre, se résout, puis part sous le deck au lieu du trash | 5.5.1 | tous, puis caché | — |

### 9.51 — Trash 1, et garder un Program · 108 Judy Álvarez (seconde ligne)

108 Judy Álvarez (Legend) : « {Spend} Trash the top card of your deck. If it's a Program, you may add it to your hand. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Dépenser Judy | 3.13, 3.19 | tous | — |
| 1 | La carte du dessus est révélée et posée au trash | 5.1.6 | tous | deck vide : rien |
| 2 | Si c'est un Program : « La prendre ? » | 6.6 | tous | sinon fin |
| 3 | Elle passe du trash à la main | 5.1.7 | tous | — |

### 9.52 — Révéler la carte du dessus, la prendre, gagner son coût en power · 109 Sasha Yakovleva

109 Sasha Yakovleva (Legend), seconde ligne : « {Attack} Reveal the top card of your deck and add it to your hand. This
Unit gains power equal to that card's cost this turn. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Sasha, jouée par {Go Solo}, attaque | 4.1.7 | tous | — |
| 1 | La carte du dessus est montrée | 5.1.15 | tous | deck vide : rien |
| 2 | Elle part dans la main | 5.1.10 | tous, puis privé | — |
| 3 | Le power de Sasha change du coût de cette carte jusqu'à la fin du tour `[N5]` | 5.2.15 | tous | — |

### 9.53 — Révéler la carte du dessus, la jouer gratuitement ou la prendre · 116 Judy Álvarez

116 Judy Álvarez (Unit) : « 1 €$, {Spend} Reveal the top card of your deck. You may play it for free. Otherwise, add it to
your hand. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Payer 1 €$, puis dépenser Judy | 3.14 | tous | — |
| 1 | La carte du dessus est montrée | 5.1.15 | tous | deck vide : rien |
| 2 | « La jouer gratuitement ? » | 6.6 | tous | — |
| 3a | Oui : elle est jouée sans paiement, selon son type | 5.2.12 | tous | jeu impossible (un Gear sans carte à équiper) : 3b |
| 3b | Non : elle part dans la main | 5.1.10 | tous, puis privé | — |

### 9.54 — Jouer un Program gratuitement, puis bottom-deck · 117 Lizzy Wizzy

117 Lizzy Wizzy (Unit) : « {Play} You may play a Program with cost 3 or less from your hand or trash for free.
Bottom-deck it after you play it. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit arrive | 5.8.1 | tous | — |
| 1 | « Jouer un Program ? » | 6.6 | tous | refus : fin |
| 2 | Choisir un Program de coût 3 ou moins dans sa main ou son trash | 6.3 | privé (main) ou tous (trash) | aucun : fin |
| 3 | Il est montré au centre, résolu sans paiement, puis part sous le deck au lieu du trash | 5.5.1, 5.6.5 | tous, puis caché | — |

### 9.55 — Défausser des Programs pour bottom-deck une Unit adverse · 118 Maman Brigitte, 123 Placide

- 118 Maman Brigitte (Unit) : « {Play} You may discard 2 Programs. If you do, bottom-deck a rival unequipped Unit. »
- 123 Placide (Unit) : « {Play} {Attack} You may discard 1 Program. If you do, bottom-deck a rival Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | 118 : l'Unit arrive ; 123 : elle arrive, puis à chacune de ses attaques | 5.8.1, 5.8.10 | tous | — |
| 1 | « Défausser 2 Programs (118) / 1 Program (123) ? » | 6.6 | tous | refus : fin |
| 2 | Choisir le ou les Programs et les défausser | 5.1.3 | tous | — |
| 3 | Choisir une Unit adverse (118 : sans Gear) ; elle part sous le deck de son propriétaire | 6.3, 5.2.9 | tous, puis caché | aucune : rien |

### 9.56 — Nommer un type, révéler, prendre ou trash · 119 Misty Olszewski

119 Misty Olszewski (Unit), seconde ligne : « At the end of your turn, choose a card type. Then, reveal the top card of
your deck. If it's the chosen type, add it to your hand and ready 1 Eddie. Otherwise, trash it. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Fin de son tour | 2.13 | tous | — |
| 1 | Choisir un type : Unit, Gear ou Program ; il est annoncé | 6.11 | tous | — |
| 2 | La carte du dessus est montrée | 5.1.17 | tous | deck vide : rien |
| 3a | Du type annoncé : elle part en main, et 1 Eddie se redresse | 5.1.17, 5.6.2 | tous, puis privé | aucun Eddie spent : le redressement ne fait rien |
| 3b | Sinon : elle part au trash | 5.1.17 | tous | — |

### 9.57 — Dying Night : baisser un Gig, et des Eddies en fin de tour si l'Unit est V · 128 Dying Night

128 Dying Night (Gear) : « {Attack} Decrease a Gig by up to 2. At the end of your turn, if this Unit is named "V", ready
2 Eddies. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit équipée attaque | 4.1.7 | tous | — |
| 1 | Choisir un Gig et de combien (0 à 2) | 6.4, 6.5 | tous | — |
| 2 | La valeur descend | 5.7.2 | tous | déjà à 1 : rien (5.7.5) |
| 3 | Une marque d'effet différé se pose sur l'Unit, pour ce tour seulement | 5.8.12 | tous | elle n'existe que si l'Unit a attaqué ce tour |
| 4 | Fin de son tour : si l'Unit s'appelle « V », 2 Eddies se redressent ; la marque s'efface | 2.13, 5.6.2 | tous | sinon la marque s'efface sans rien faire |

### 9.58 — Regarder la carte du dessus, la mettre au trash ou la garder · 130 Tetratronic Rippler

130 Tetratronic Rippler (Gear) : « When this Unit or Legend is spent, search the top card of your deck. You may trash
it. (Otherwise, keep it on the top of your deck.) »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | L'Unit ou la Legend équipée se dépense | 5.2.6 | tous | — |
| 1 | La carte du dessus s'ouvre pour son seul propriétaire | 5.1.9 | privé | deck vide : rien |
| 2 | « La mettre au trash ? » | 6.6 | privé | — |
| 3a | Oui : elle part au trash, face visible | 5.1.22 | tous | — |
| 3b | Non : elle reste sur le dessus, face cachée | 5.1.12 | caché | — |

### 9.59 — Verrouiller une attaque, appeler une Legend avec un min Gig · 131 Chrome Reverie

131 Chrome Reverie (Program) : « A rival Unit can't attack until your next turn. If you control a min Gig, you may Call a
Legend for free. (You can only Call a Legend once per turn.) »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir une Unit adverse : verrou « ne peut pas attaquer » jusqu'au prochain tour du joueur | 6.3, 5.2.18, 5.8.8 | tous | retiré au début de son prochain tour (2.3) |
| 2 | S'il a un min Gig : « Appeler une Legend gratuitement ? » | 5.7.9, 6.6 | tous | sinon, ou refus : fin |
| 3 | La Legend se retourne sans paiement ; son {Call} se déclenche | 5.3.3, 5.3.2 | tous | Call a Legend déjà fait ce tour : impossible (3.16) |

### 9.60 — Un malus de power, puis piocher · 132 Floor It

132 Floor It (Program) : « {Quick} Give a rival Unit -1 power this turn. Draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué, souvent en réaction | 4.2.5 | tous | — |
| 1 | Choisir une Unit adverse ; son power baisse de 1 jusqu'à la fin du tour | 6.3, 5.2.13 | tous | aucune : le pas s'éteint |
| 2 | Piocher 1 | 5.1.1 | privé | — |

### 9.61 — Moins cher avec un fixer area vide, puis un effet sur trois · 134 Nocturne OP55 N1

134 Nocturne OP55 N1 (Program) : « If your fixer area is empty, play this Program for 1 €$. Choose one effect. » puis
« Draw 2. // A Unit can't attack until your next turn. // A friendly Legend may use {Go Solo} for -2 €$ this turn, to a
minimum of 1 €$. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | En main, le coût affiché passe à 1 €$ quand le fixer area est vide | 5.7.13, 5.5.2 | privé | — |
| 1 | Le Program est joué | 3.7 | tous | — |
| 2 | Choisir une des trois options | 6.8 | tous | — |
| 3a | Piocher 2 | 5.1.1 | privé | — |
| 3b | Choisir une Unit, amie ou adverse : verrou « ne peut pas attaquer » jusqu'au prochain tour du joueur | 6.3, 5.2.18, 5.8.8 | tous | — |
| 3c | Le coût de {Go Solo} des Legends amies baisse de 2 €$ jusqu'à la fin du tour, sans descendre sous 1 €$ | 5.3.11 | tous | — |

### 9.62 — Un effet, ou les deux si la condition est remplie · 135 Pyramid Song, 138 Towerfall

- 135 Pyramid Song (Program) : « Choose one effect. If a friendly d4 is a min Gig, choose both instead. » puis « Give a
  rival Unit -4 power this turn. // Bottom-deck a rival Unit with power 0. »
- 138 Towerfall (Program) : « Choose one effect. If you have less ☆ (Street Cred) than a Rival, choose both instead. »
  puis « Give all rival Units -5 power this turn. // Bottom-deck all rival Units with power 0. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | La condition se lit : 135 un d4 ami est un min Gig ; 138 moins de ☆ que l'adversaire | 5.7.9, 8.5 | tous | — |
| 2 | Fausse : choisir une option ; vraie : les deux, dans l'ordre imprimé | 6.8 | tous | — |
| 3 | Option 1 : une Unit adverse (135, −4) ou toutes (138, −5) perdent du power jusqu'à la fin du tour | 6.3, 5.2.13, 5.2.14 | tous | — |
| 4 | Option 2 : une Unit adverse à 0 power (135) ou toutes (138) partent sous le deck de leur propriétaire ; avec les deux options, celles que le pas 3 a mises à 0 en font partie | 5.2.9 | tous, puis caché | aucune Unit à 0 : rien |

### 9.63 — Le prochain combat adverse ne tue pas · 136 Reboot Optics

136 Reboot Optics (Program) : « {Quick} The next time a rival Unit fights this turn, it doesn't defeat the opposing
friendly Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué, souvent en réaction ; l'effet reste armé | 4.2.5, 5.8.4 | tous | badge armé jusqu'à la fin du tour |
| 1 | Une Unit adverse combat | 4.3.2 | tous | aucun combat : le badge tombe en fin de tour (2.14) |
| 2 | Si l'Unit amie perd, elle n'est pas vaincue : le coup rebondit | 5.2.21, 4.3.9 | tous | — |

### 9.64 — Chercher 3, en prendre 1, et plus par min Gig · 137 Three Mouths, One Desire

137 Three Mouths, One Desire (Program) : « Search the top 3 cards of your deck. Add 1 to your hand. You may add 1 more for
each friendly min Gig. Bottom-deck the rest. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Les 3 cartes du dessus s'ouvrent pour le joueur seul | 5.1.9 | privé | — |
| 2 | Choisir une carte ; elle part en main sans être montrée | 6.19, 5.1.23 | privé | obligatoire |
| 3 | Le nombre de min Gigs amis s'affiche ; « En prendre autant de plus ? » | 8.14, 6.6 | tous | aucun min Gig, ou refus : pas 4 |
| 4 | Les cartes choisies partent en main, sans être montrées | 5.1.23 | privé | — |
| 5 | Le reste part sous le deck, dans un ordre au hasard | 5.1.13 | caché | — |

### 9.65 — Baisser un Gig, puis piocher avec un min Gig · 139 Trust No One

139 Trust No One (Program) : « Decrease a Gig by up to 3. Then, if you control a min Gig, draw 1. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir un Gig, ami ou adverse, et de combien (0 à 3) | 6.4, 6.5 | tous | — |
| 2 | La valeur descend | 5.7.2 | tous | déjà à 1 : rien (5.7.5) |
| 3 | Si le joueur a un min Gig : piocher 1 | 5.7.9, 5.1.1 | privé | sinon fin |

### 9.66 — Bottom-deck une Unit amie, puis une Unit adverse · 140 Unlikely Bond

140 Unlikely Bond (Program) : « Bottom-deck a ready friendly Unit. If you do, bottom-deck a spent rival Unit. »

| Pas | Geste | Ligne | Visibilité | Choix, refus, impossibilité |
|---|---|---|---|---|
| 0 | Le Program est joué | 3.7 | tous | — |
| 1 | Choisir une Unit amie ready ; elle part sous son deck | 6.3, 5.2.9 | tous, puis caché | aucune : fin, rien chez l'adversaire |
| 2 | Choisir une Unit adverse spent ; elle part sous le deck de son propriétaire | 6.3, 5.2.9 | tous, puis caché | aucune : rien |

---

## Les mots-clefs

Les neuf termes entre accolades du texte des cartes, et les deux symboles que le texte imprime. Quatre termes sont des
**déclencheurs** (un moment), quatre des **mots-clefs d'effet** (une capacité), un est un **coût** (11.19) ; les deux
symboles sont des valeurs.

| Terme | Ce qui se voit sur le plateau | Lignes | Règle | Cartes (occurrences) |
|---|---|---|---|---|
| `{Play}` | un déclencheur : la carte s'illumine en arrivant, puis son effet | 5.8.1, 5.8.10 | 11.24 (et 11.7, l'action de jouer) | 27 · 016 Royce |
| `{Attack}` | un déclencheur : l'attaquant s'illumine au moment où il se dépense, avant la réaction adverse | 4.1.7, 5.8.10 | 11.25 (et 8.15, l'action d'attaquer) | 13 · 019 Swordwise Huscle |
| `{Call}` | la Legend s'illumine en se retournant | 5.3.2 | 11.22 | 8 · 001 Viktor Vektor |
| `{Defeated}` | la carte (Unit, Legend ou Gear) passe en attente une fois arrivée au trash, puis s'illumine | 4.3.7, 5.2.24 | 11.23 (et 11.6, la défaite) | 7 · 018 Screw |
| `{Spend}` | la carte se couche pour payer, puis son effet ; `{Spend}:` est le même terme | 3.13, 3.14, 3.19 | 11.19 | 18 · 012 Kerry Eurodyne |
| `{Blocker}` | en réaction, l'Unit se couche et la flèche d'attaque se redirige sur elle | 4.2.3, 4.2.8, 4.2.9, 5.2.17 | 11.28 | 16 · 013 La Llorona |
| `{Quick}` | un effet ou un Program utilisé pendant le React Step de l'adversaire | 4.2.4, 4.2.5 | 11.30 | 12 · 031 Detonate |
| `{Adrenaline}` | badge « peut attaquer ce tour » malgré le Lag | 4.1.1, 5.2.17, 5.2.19 | 11.27 | 4 · 087 Riding Nomad |
| `{Go Solo}` | la Legend passe sur le field ready, peut attaquer ce tour ; si elle part, vaincue comprise, elle quitte le jeu | 4.1.1, 5.3.1, 5.3.9, 5.3.11 | 11.29 | 11 · 001 Adam Smasher |
| `☆` (Street Cred) | la somme des Gigs d'un joueur, comparée par les cartes : les deux valeurs visibles en permanence | 8.4, 8.5 | 11.2 | 15 · 001 Yorinobu Arasaka |
| `€$` (Eddies) | un coût payé en dépensant des Eddies ou des Legends ; un coût modifié s'affiche sur la carte | 3.1, 3.14, 5.6.3 à 5.6.6 | 11.20 | 25 · 036 Dum Dum |

## Les animations de base à produire

Toutes les lignes ci-dessus se composent de trente-quatre primitives. Les quinze premières sont celles de One Piece et
valent ici ; les dix suivantes, ce jeu les demande seul ; les neuf dernières, ce sont les effets composés (section 9)
qui les demandent.

**Comment lire la table.** « Lignes qui l'emploient » : les gestes simples animés par la primitive, et, pour les
primitives 26 à 34, les effets composés qui en ont besoin. « Lignes » : leur nombre. « Cartes » : le nombre de cartes à
texte (sur 151) dont l'index cite au moins une de ces lignes — la mesure de ce qu'une primitive rapporte. Une primitive
de la boucle de base (bannière, refus, lancer de dé) sert à chaque partie, quel que soit son compte de cartes.

| # | Primitive | Lignes qui l'emploient | Lignes | Cartes |
|---|---|---|---|---|
| 1 | Déplacement d'une carte d'une zone à une autre (face visible, face cachée, ou qui se retourne en route) | 1.1, 1.6, 1.8, 1.11, 2.7, 3.5, 3.6, 3.7, 3.8, 3.10, 4.2.5, 4.3.6, 5.1.1, 5.1.3, 5.1.4, 5.1.7, 5.1.8, 5.1.10, 5.1.18, 5.1.22, 5.1.23, 5.1.24, 5.2.1, 5.2.9, 5.2.10, 5.2.11, 5.2.12, 5.3.1, 5.3.8, 5.3.9, 5.3.12, 5.4.4, 5.4.6, 5.5.1, 5.5.3, 5.6.1 | 36 | 150 |
| 2 | Déplacement en lot (N cartes, N Eddies, toutes les Units adverses) | 1.10, 1.11, 1.12, 2.5, 4.4.5, 5.1.5, 5.1.13, 5.1.14, 5.1.20, 5.1.21, 5.2.2, 5.2.5, 5.4.5 | 13 | 7 |
| 3 | Dépenser / redresser (rotation de 90°, spent / ready) | 1.9, 2.5, 2.6, 3.1, 3.13, 3.14, 3.19, 4.1.4, 4.2.3, 5.2.4, 5.2.5, 5.2.7, 5.3.7, 5.6.2 | 14 | 45 |
| 4 | Retourner une carte sur place (Call a Legend, une carte vendue par Sell for Turn) | 3.10, 3.11, 4.2.2, 5.3.2, 5.3.3 | 5 | 33 |
| 5 | Mélanger une pile (deck, Legends, cartes bottom-deckées ou top-deckées ensemble) | 1.4, 1.5, 1.7, 1.12, 5.1.13, 5.1.20, 5.2.9 | 7 | 11 |
| 6 | Montrer au centre (Program, carte révélée, carte vendue par Sell for Turn avant de se retourner) | 3.5, 3.6, 3.7, 3.10, 4.2.5, 5.1.6, 5.1.10, 5.1.15, 5.1.16, 5.1.17, 5.2.12, 5.5.1 | 12 | 129 |
| 7 | Illumination d'une carte dont l'effet s'active ou se déclenche | 2.4, 2.13, 3.12, 3.19, 4.1.7, 4.2.4, 4.3.7, 4.4.6, 5.2.6, 5.3.2, 5.7.11, 5.8.1, 5.8.2, 5.8.9, 5.8.10, 5.8.11, 7.7 | 17 | 87 |
| 8 | Flèche d'attaque ou de ciblage, et sa redirection ({Blocker}) | 3.17, 4.1.2, 4.1.5, 4.1.8, 4.2.3, 4.5.1, 4.5.2 | 7 | 14 |
| 9 | Choc de combat et son résultat (un gagnant, ou deux perdants) | 4.3.2, 4.3.3, 4.3.4, 4.3.8, 4.3.9, 4.3.13 | 6 | 4 |
| 10 | Destruction (defeated), distincte d'un simple départ au trash | 4.3.6, 4.3.10, 5.2.1, 5.2.2, 5.2.3, 5.2.23, 5.3.12, 5.4.4 | 8 | 23 |
| 11 | Valeur qui change (power, coût, compteur) | 4.1.6, 4.3.1, 4.3.11, 4.4.1, 4.4.2, 5.2.13, 5.2.14, 5.2.15, 5.2.16, 5.2.24, 5.4.2, 8.3, 8.7 | 13 | 23 |
| 12 | Badge qui apparaît / disparaît (mot-clef, bouclier, verrou, obligation, « utilisé ce tour », durée) | 2.3, 2.14, 4.2.8, 5.2.8, 5.2.17, 5.2.18, 5.2.20, 5.2.21, 5.3.1, 5.7.8, 5.8.3, 5.8.7, 5.8.8, 5.7.13, 7.9 | 15 | 54 |
| 13 | Surlignage des cartes ou des dés éligibles, et sélection | 2.8, 4.1.1, 4.4.3, 4.4.8, 6.3, 6.4, 6.12, 6.14, 8.2 | 9 | 81 |
| 14 | Bannière (phase, tour, attaque, overtime, début et fin de partie) | 1.14, 2.1, 2.2, 2.11, 2.16, 2.17, 4.1.5, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.8 | 14 | 1 |
| 15 | Refus (secousse et message) | 3.2, 3.3, 3.4, 3.9, 3.15, 3.16, 4.1.3, 4.2.9, 5.7.5, 6.17 | 10 | 0 |
| 16 | Lancer d'un dé (roll in, tirage au sort, relance), la face s'affichant à l'arrêt | 1.2, 2.9, 5.7.12, 6.18 | 4 | 1 |
| 17 | Dé qui change de valeur sur place (increase, decrease, adjust, set), avec la marque min / max | 5.7.1, 5.7.2, 5.7.3, 5.7.4, 5.7.9, 6.5, 8.6 | 7 | 23 |
| 18 | Dé qui change de côté : roll in, vol (tous les dés choisis d'abord, puis déplacés ensemble), swap | 2.10, 4.4.4, 4.4.5, 4.4.7, 5.7.6, 5.7.7 | 6 | 5 |
| 19 | Lien de value-pair entre deux dés de même valeur | 5.7.10 | 1 | 2 |
| 20 | Compteur de Street Cred de chaque joueur, avec l'état Null | 2.10, 4.4.5, 5.7.6, 8.4, 8.5 | 5 | 17 |
| 21 | Marqueur Lag, posé à l'arrivée, retiré en fin de tour | 2.15, 3.5, 3.8, 5.3.1, 8.8 | 5 | 81 |
| 22 | Legend connue : un marqueur ou un écart sur une Legend face cachée | 5.3.5 | 1 | 3 |
| 23 | Gear glissé sous une carte, qui la suit et s'en sépare quand elle quitte le field | 3.6, 5.4.1, 5.4.2, 5.4.3, 5.4.5, 5.4.6, 8.9 | 7 | 22 |
| 24 | File des effets en attente (dont la marque « en attente » posée pendant un combat), et fenêtre de réaction | 4.2.1, 4.2.6, 4.2.7, 4.3.5, 4.3.7, 4.3.12, 4.4.9, 5.8.5, 6.12, 6.16 | 10 | 11 |
| 25 | Retrait du jeu vers la pile « removed », distinct de la destruction et du trash | 5.1.18, 5.1.19, 5.3.8, 5.3.9, 5.3.10, 5.3.12 | 6 | 8 |
| 26 | Fenêtre privée : les N cartes du dessus du deck (ou une Legend face cachée) montrées à leur seul joueur, avec choix | 5.1.9, 5.1.11, 5.1.12, 5.1.22, 5.1.23, 5.3.4, 5.3.6, 6.15, 6.19 ; effets composés 9.2, 9.11, 9.22, 9.29, 9.58, 9.64 | 9 | 9 |
| 27 | Retour sur le deck, face cachée : sur le dessus dans l'ordre gardé, ou dessous et mélangé | 1.12, 5.1.12, 5.1.13, 5.1.14, 5.1.20, 5.1.21, 5.1.24, 5.2.9, 5.5.1, 5.5.3 ; effets composés 9.2, 9.22, 9.31, 9.50, 9.54, 9.55, 9.58, 9.62, 9.64, 9.66 | 10 | 15 |
| 28 | Effet armé ou différé, visible jusqu'à ce qu'il se résolve ou tombe | 5.2.23, 5.6.6, 5.8.4, 5.8.12 ; effets composés 9.14, 9.35, 9.36, 9.57, 9.63 | 4 | 7 |
| 29 | Permission bornée affichée sur une Unit, consommée par l'événement qu'elle attend | 5.2.19, 5.2.25, 5.8.3 ; effets composés 9.1, 9.4, 9.8, 9.10, 9.16 | 3 | 15 |
| 30 | Coût modifié affiché (carte en main, Legend, effet activé) | 5.3.11, 5.3.13, 5.5.2, 5.6.3, 5.6.4, 5.6.5, 5.6.6 ; effets composés 9.4, 9.10, 9.30, 9.37, 9.54, 9.61 | 7 | 16 |
| 31 | Branche d'un effet : le pas retenu s'allume, l'autre s'éteint (« If you do », « Otherwise », « instead ») | 5.2.22, 5.3.10, 5.8.6, 5.8.13, 6.7, 6.13 ; effets composés 9.5, 9.7, 9.9, 9.12, 9.15, 9.24, 9.40 | 6 | 9 |
| 32 | Compte lu pendant la résolution (« for each », « the total number of ») | 5.2.16, 8.14 ; effets composés 9.18, 9.35, 9.43, 9.44, 9.64 | 2 | 12 |
| 33 | Choix fait par l'adversaire : invite chez lui, attente chez le joueur | 5.1.16, 6.9, 6.16 ; effets composés 9.16, 9.46 | 3 | 2 |
| 34 | Invite de décision : oui / non, options côte à côte, sélecteur de nombre ou de type | 1.3, 1.13, 2.12, 3.18, 4.2.7, 5.1.2, 6.1, 6.2, 6.5, 6.6, 6.7, 6.8, 6.10, 6.11, 6.13, 6.15, 6.18 ; effets composés 9.3, 9.7, 9.8, 9.10, 9.11, 9.15, 9.16, 9.17, 9.18, 9.19, 9.20, 9.21, 9.24, 9.26, 9.27, 9.29, 9.32, 9.33, 9.37, 9.39, 9.40, 9.41, 9.48, 9.51, 9.53, 9.54, 9.55, 9.56, 9.57, 9.58, 9.59, 9.61, 9.62, 9.64, 9.65 | 17 | 45 |

Restent hors des primitives, parce qu'ils sont des gestes d'interface sans mouvement de jeu : le survol d'une carte
(8.1), la consultation d'un trash ou de la pile « removed » (8.10), le réordonnancement de sa main ou de son trash
(8.11), le journal (8.12) et le rejeu du geste adverse (8.13).

---

## Ce qui a été tranché

Décisions de Raulnet ; les lignes qui en dépendent les suivent.

- **`{Play}` et `{Attack}` en tête de ligne sont des déclencheurs ; deux déclencheurs en tête déclenchent chacun
  l'effet** ([ADR 0518](../../../adr/0518-play-et-attack-entre-accolades-sont-des-declencheurs.md)). Lignes 4.1.7,
  5.8.1, 5.8.10.
- **`{Spend}` et `{Spend}:` sont le même terme** ([ADR 0519](../../../adr/0519-spend-avec-ou-sans-deux-points-est-le-meme-terme.md)).
  Lignes 3.13, 3.14.
- **`defeat` vise une unité en jeu et l'envoie au trash ; `discard` envoie de la main au trash**
  ([ADR 0520](../../../adr/0520-defeat-et-discard-envoient-au-trash-defeat-depuis-le-board-discard-depuis-la-main.md)).
  Lignes 4.3.6, 5.1.3 à 5.1.5, 5.2.1 à 5.2.3, 5.3.12, 5.4.4.
- **« can't be blocked » : l'adversaire ne peut pas utiliser `{Blocker}`**
  ([ADR 0521](../../../adr/0521-can-t-be-blocked-l-adversaire-ne-peut-pas-utiliser-blocker.md)). Ligne 4.2.8.
- **Gagner un Gig, c'est lancer un dé du fixer area vers son Gig area, en Start Phase ; le reroll le relance**
  ([ADR 0522](../../../adr/0522-gagner-un-gig-c-est-lancer-un-de-du-fixer-vers-sa-zone-de-gigs-en-start-phase-et-le-reroll-le-relance.md)).
  Lignes 2.8 à 2.10, 5.7.12, 6.18.
- **Un jet ignoré par la relance ne déclenche rien** ([ADR 0523](../../../adr/0523-un-jet-ignore-par-la-relance-ne-declenche-rien.md)).
  Lignes 5.7.11, 5.7.12.
- **Le rappel de `{Go Solo}`, « If » ou « When », dit la même chose ; vaincue, la Legend quitte le jeu**
  ([ADR 0524](../../../adr/0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md)). Ligne 5.3.9.
- **Une Unit ou une Legend arrive toujours ready sur le field, et n'attaque pas ce tour sauf `{Go Solo}`**
  ([ADR 0525](../../../adr/0525-une-unit-ou-une-legend-arrive-toujours-ready-sur-le-field-et-n-attaque-pas-ce-tour-sauf-go-solo.md)).
  Lignes 3.5, 3.8, 4.1.1, 5.3.1.
- **Une vente par effet ne consomme pas la vente du tour** ([ADR 0526](../../../adr/0526-une-vente-par-effet-ne-consomme-pas-la-vente-du-tour.md)).
  Lignes 3.10, 3.16, 5.6.1.
- **Une carte vaincue va dans le trash de son propriétaire**, au combat comme par un effet
  ([ADR 0527](../../../adr/0527-une-carte-vaincue-va-dans-le-trash-de-son-proprietaire.md)). Lignes 4.3.6, 5.2.1, 5.2.2.
- **Une protection contre le vol annule le déplacement du dé, au moment où il bougerait**
  ([ADR 0528](../../../adr/0528-une-protection-contre-le-vol-annule-le-deplacement-du-de-au-moment-ou-il-bougerait.md)).
  Lignes 4.4.4, effet composé 9.24.
- **`{Call}:` est `{Call}`**, le deux-points n'est qu'affiché
  ([ADR 0529](../../../adr/0529-le-deux-points-apres-call-est-retire-a-l-affichage.md)). Ligne 5.3.2, effet composé 9.5.
- **Search regarde le dessus du deck, puis la carte offre une option (trash, dessous du deck…), sinon les cartes
  reviennent dessus dans le même ordre ; Trash X révèle X cartes du deck et les pose au trash**
  ([ADR 0536](../../../adr/0536-search-regarde-le-dessus-du-deck-trash-x-revele-x-cartes-et-les-pose-au-trash.md)).
  Lignes 5.1.6, 5.1.9, 5.1.12, 5.1.22, 6.19 ; effets composés 9.2, 9.6, 9.13, 9.37, 9.51, 9.58, 9.64.
- **River Ward : on regarde deux cartes, on en met une au trash, on repose l'autre**
  ([ADR 0537](../../../adr/0537-river-ward-on-regarde-deux-cartes-on-en-trash-une-on-repose-l-autre.md)). Ligne 5.1.22,
  effet composé 9.22.
- **Shattered Memories compte les cartes défaussées par les deux joueurs**
  ([ADR 0538](../../../adr/0538-shattered-memories-compte-les-cartes-defaussees-par-les-deux-joueurs.md)). Ligne 8.14,
  effet composé 9.18.
- **Dying Night : la fin de tour fait partie de l'effet d'attaque** — un déclencheur écrit en clair après un mot-clef
  déclencheur, dans le même paragraphe, ne joue que si le mot-clef a déclenché
  ([ADR 0539](../../../adr/0539-dying-night-la-fin-de-tour-fait-partie-de-l-effet-d-attaque.md)). Ligne 5.8.12, effet
  composé 9.57.
- **`+N` donne un bonus de N ; `N+` veut dire « N ou plus »**
  ([ADR 0541](../../../adr/0541-plus-n-donne-un-bonus-n-plus-veut-dire-a-partir-de-n.md)). Lignes 5.2.13, 5.6.4 ;
  effets composés 9.4, 9.14, 9.17, 9.38.
- **Gunpoint Diplomacy : « The next time this Unit attacks this turn, it may attack ready Units » est une permission
  pour la prochaine attaque**, pas un effet déclenché par l'attaque
  ([ADR 0543](../../../adr/0543-gunpoint-diplomacy-une-permission-pour-la-prochaine-attaque.md)). Ligne 5.2.25, effet
  composé 9.16.
- **Cyberpsychosis : seuls un vol ou un combat postérieurs à la résolution de la carte comptent ; un effet suit la
  chaîne, il ne regarde pas en arrière**
  ([ADR 0544](../../../adr/0544-cyberpsychosis-seuls-un-vol-ou-un-combat-posterieurs-a-la-carte-comptent.md)).
  Ligne 5.2.23, effet composé 9.35.
- **Sur Caliber, « the card » est la carte défaussée**
  ([ADR 0545](../../../adr/0545-caliber-the-card-est-la-carte-defaussee.md)). Effet composé 9.25.

Les décisions sur le symbole `€$` ([ADR 0540](../../../adr/0540-le-symbole-des-eddies-entre-au-dictionnaire.md)) et sur
la recherche d'une règle ([ADR 0542](../../../adr/0542-chercher-des-regles-par-titre-de-sommaire-demande-toujours-le-chapitre.md))
ne changent aucun geste.

## Les questions ouvertes

Ni le règlement, ni une carte, ni une décision ne les tranche ; les lignes marquées ne choisissent pas.

- **`[N3]` — The Relic : qui est vaincu, et quelle Unit part sous le deck ?** 063 The Relic (Gear) imprime
  « {Defeated} Play another Unit with cost 9 or less from your trash for free. Then, bottom-deck this Unit. » et n'a pas
  de rappel d'équipement. Lecture A : le texte est hérité par l'Unit équipée (4.11.3) — l'Unit est vaincue, on joue une
  autre Unit du trash, puis l'Unit vaincue part du trash sous le deck (ligne 5.1.24). Lecture B : c'est la défaite du
  Gear lui-même (11.23.1) — on joue une Unit du trash, puis l'Unit qui le portait part du field sous le deck
  (ligne 5.2.9). Lignes 5.1.24, effet composé 9.31.
- **`[N4]` — Le coût réduit d'un effet activé peut-il descendre à 0 €$ ?** 003 Johnny Silverhand (Legend) : « 2 €$,
  {Spend} … This effect costs -1 €$ for each friendly Gig with 8+ value. » `11.11.2` vise le jeu d'une carte et
  l'activation d'un effet ; `11.11.3` (« cannot reduce the amount below 1 €$ ») ne nomme que le jeu d'une carte, et la
  carte n'imprime pas « to a minimum of 1 €$ ». Lecture A : le minimum de 1 €$ vaut aussi pour un effet. Lecture B :
  le coût de l'effet peut tomber à 0 €$, Johnny se dépensant seul. Effet composé 9.4.
- **`[N5]` — « gains power equal to X » : un bonus de X, ou un power qui devient X ?** 009 El Sombrerón (« this Unit
  gains power equal to a friendly max Gig this turn »), 109 Sasha Yakovleva (« gains power equal to that card's
  cost »), 126 Rogue Amendiares (« loses power equal to this Unit's power »). Aucune règle ne définit la forme
  (`3.17.2` dit seulement que le power courant ajoute « any current effect modifiers »). Lecture A : un modificateur
  de +X (ou −X), qui s'ajoute au power courant. Lecture B : le power devient X. La tranche 2 écrivait « la valeur est
  remplacée » (lecture B) sans source. Ligne 5.2.15, effets composés 9.7, 9.52.

## Ce que la complétude laisse sans ligne

Vérifié dans les deux sens contre la lecture compilée des 154 cartes, contre ses vocabulaires et contre le règlement.

- **Chaque instruction de chaque carte a une ligne** : 268 instructions sur 268 (les coûts modifiés compris), et 94
  déclencheurs sur 94.
- **Les 43 verbes du vocabulaire des cartes** ont une ligne, sauf deux qui ne disent aucun geste : `control` (« if you
  control 2 or more Gigs » : une condition) et `name` (« if this Unit is named "V" » : une condition). `become` (« if
  it becomes a min Gig ») est la marque min / max (5.7.9).
- **Les onze mots-clefs et symboles** ont tous une ligne (tableau des mots-clefs).
- **Les 28 entrées du glossaire** (chapitre 11) ont toutes une ligne, et l'action **Move** (11.9.6) aussi.
- **Les phases et étapes du tour** ont toutes une ligne : les cinq actions de la Start Phase (8.6.1 à 8.6.5), les cinq
  actions de la Main Phase (8.11 à 8.15) et le passage du tour (8.9), les trois temps de l'End of Turn (8.16 à 8.18) ;
  les cinq temps d'une attaque (déclaration, React Step, Fight Step, Steal Step, fin).
- **Les 151 cartes à texte** ont toutes une ligne dans l'index, sauf cinq dont le texte ne fait aucun geste : quatre
  Units dont la seule ligne est d'ambiance (007 Animals Wrecker, 052 Rockn' Rockerboy, 077 Emergency Atlus, 124 Psycho
  Squad) et un Gear dont le texte est son rappel d'équipement et une ligne d'ambiance (025 Mantis Blades). Elles se
  jouent comme toute carte de leur type (3.5, 3.6).
- **Restent hors de la liste, volontairement** : la construction d'un deck (7.3, la RAM 3.20) — elle précède la
  partie ; les règles de conduite (2.11 à 2.13) et la disposition du tapis (5.2.1.1) ; la méthode de lancer d'un dé
  (6.2.1 à 6.2.5) ; le renvoi à la FAQ d'une carte (10.1.1) et les noms de carte (3.9.2, 3.9.3), qui ne font aucun
  geste ; les trois cartes sans texte (003 David Martinez, 007 Rebecca, 055 Guts).

## Index « carte → animations »

Une ligne par carte à texte, dans l'ordre de leur numéro (deux cartes partagent parfois un numéro : ce sont deux
cartes). « Se joue par » : le geste de base de son type (une Legend est posée face cachée à la mise en place, puis
appelée). « Son texte demande » : les gestes simples, y compris les demandes faites au joueur (section 6). « Effets
composés » : les entrées de la section 9.

| Carte | Type | Se joue par | Son texte demande | Effets composés |
|---|---|---|---|---|
| 001 Adam Smasher | Legend | 1.8, 3.11 | 5.2.1, 5.3.1, 5.3.9, 5.8.1, 6.3 | — |
| 001 Viktor Vektor | Legend | 1.8, 3.11 | 5.1.9, 5.1.10, 5.1.13, 5.3.2, 6.3, 6.19 | 9.2 |
| 001 Yorinobu Arasaka | Legend | 1.8, 3.11 | 4.1.5, 5.1.1, 5.1.3, 5.8.3, 8.4, 8.5 | 9.1 |
| 002 Dexter DeShawn | Unit | 3.5 | 4.1.7, 4.3.7, 5.1.1, 5.7.3, 5.8.1, 5.8.10, 6.4, 6.5, 8.4, 8.5 | — |
| 002 Dexter DeShawn | Legend | 1.8, 3.11 | 2.14, 3.13, 3.19, 5.1.1, 5.2.13, 5.3.2, 5.7.1, 6.3, 6.4, 6.5, 6.8 | 9.3 |
| 003 Johnny Silverhand | Legend | 1.8, 3.11 | 2.14, 3.14, 3.19, 5.2.13, 5.2.19, 5.6.3 | 9.4 |
| 003 Minotaur | Unit | 3.5 | 5.2.1, 5.8.1, 6.3, 8.4, 8.5 | — |
| 004 Royce | Legend | 1.8, 3.11 | 5.2.16, 5.3.1, 5.3.9, 8.14 | — |
| 004a Lucyna Kushinada | Legend | 1.8, 3.11 | 5.1.1, 5.3.2, 5.8.13 | 9.5 |
| 005a V | Legend | 1.8, 3.11 | 5.1.6, 5.1.8, 5.3.1, 5.3.2, 5.3.9 | 9.6 |
| 006 6th Street Recruits | Unit | 3.5 | 4.4.6, 5.7.1, 5.8.2, 6.4, 6.5 | — |
| 007 Animals Wrecker | Unit | 3.5 | — (ambiance seule) | — |
| 008 Chrome Fang | Unit | 3.5 | 2.3, 5.7.8, 5.8.1, 5.8.8, 6.4 | — |
| 009 El Sombrerón | Unit | 3.5 | 2.14, 3.1, 4.1.7, 5.2.15, 6.6, 6.7 | 9.7 |
| 010 Japantown Jonin | Unit | 3.5 | 2.14, 5.2.13, 5.8.1, 6.3 | — |
| 011 Jackie Welles | Legend | 1.8, 3.11 | 3.5, 5.1.1, 5.7.2, 5.7.9, 5.8.3, 6.4, 6.5, 6.6 | 9.8 |
| 011 Johnny Silverhand | Unit | 3.5 | 4.3.4, 4.3.5, 5.2.7, 5.8.3 | — |
| 012 Goro Takemura | Legend | 1.8, 3.11 | 4.2.3, 5.3.1, 5.3.9 | — |
| 012 Kerry Eurodyne | Unit | 3.5 | 3.13, 5.1.1 | — |
| 012 V | Legend | 1.8, 3.11 | 5.3.1, 5.3.9 | — |
| 013 La Llorona | Unit | 3.5 | 4.2.3, 5.7.1, 5.8.2, 6.4, 6.5 | — |
| 013 Saburo Arasaka | Legend | 1.8, 3.11 | 4.1.6 | — |
| 014 Meredith Stout | Unit | 3.5 | 4.2.3, 4.3.1, 5.1.8, 5.8.2, 5.8.9, 6.3, 6.6 | — |
| 015 MT0D12 Flathead | Unit | 3.5 | 4.2.8, 8.4, 8.5 | — |
| 015 Octant | Unit | 3.5 | 5.6.3 | — |
| 016 Royce | Unit | 3.5 | 5.2.1, 5.8.1, 5.8.13, 6.3, 8.4, 8.5 | 9.9 |
| 017 Goro Takemura | Unit | 3.5 | 2.14, 4.1.7, 5.2.13 | — |
| 017 Ruthless Lowlife | Unit | 3.5 | 5.2.18 | — |
| 018 Screw | Unit | 3.5 | 4.3.7, 5.1.8 | — |
| 019 Swordwise Huscle | Unit | 3.5 | 4.1.7, 5.1.1 | — |
| 020 V | Unit | 3.5 | 2.13, 4.4.6, 5.1.1, 5.7.1, 5.8.2, 6.5 | — |
| 021 Valentino Guerrera | Unit | 3.5 | 5.2.19, 8.4, 8.5 | — |
| 022 Yorinobu Arasaka | Unit | 3.5 | 2.14, 4.3.6, 5.1.1, 5.2.1, 5.2.11, 5.2.19, 5.8.1, 5.8.3, 6.3, 6.6 | 9.10 |
| 023 Arasaka Emergency Radioport | Gear | 3.6 | 5.2.6, 5.3.3, 5.3.4, 5.3.5, 5.8.2, 6.3, 6.6 | 9.11 |
| 024 Deadman Transmitter | Gear | 3.6 | 5.2.22 | 9.12 |
| 025 Mantis Blades | Gear | 3.6 | — (ambiance seule) | — |
| 026 Satori | Gear | 3.6 | 4.3.5, 5.1.1, 5.8.2 | — |
| 027 All is Lost | Program | 3.7 | 5.1.6, 5.1.7, 6.3 | 9.13 |
| 028 Appetite for Destruction | Program | 3.7 | 4.3.5, 5.7.8, 5.8.4, 5.8.12, 6.4 | 9.14 |
| 029 Bonnie and Clyde | Program | 3.7 | 5.2.1, 5.8.13, 6.3, 6.6 | 9.15 |
| 030 Carnage at the Colosseum | Program | 3.7 | 5.2.1, 5.6.3, 6.3 | — |
| 031 Detonate | Program | 3.7 | 4.2.5, 5.4.4, 6.3 | — |
| 032 Gunpoint Diplomacy | Program | 3.7 | 2.14, 5.2.13, 5.2.25, 6.3, 6.8, 6.9, 8.4, 8.5 | 9.16 |
| 033 Industrial Assembly | Program | 3.7 | 5.1.1, 5.7.1, 6.4, 6.5 | 9.17 |
| 034 Over the Edge | Program | 3.7 | 5.2.1, 6.3 | — |
| 035 Shattered Memories | Program | 3.7 | 5.1.1, 5.1.5, 6.6 | 9.18 |
| 036 Dum Dum | Legend | 1.8, 3.11 | 2.14, 3.14, 3.19, 4.2.4, 5.1.1, 5.2.13, 5.3.2, 5.4.4, 6.3, 6.6, 8.14 | 9.19 |
| 037 Kerry Eurodyne | Legend | 1.8, 3.11 | 2.9, 5.1.1, 5.7.11, 5.7.12, 5.8.2, 5.8.13, 6.6, 6.18 | 9.5, 9.20 |
| 038 Muamar Reyes | Legend | 1.8, 3.11 | 2.14, 3.13, 3.19, 5.1.1, 5.2.21, 5.3.2, 5.7.3, 6.3, 6.4, 6.8 | 9.21 |
| 039 River Ward | Legend | 1.8, 3.11 | 3.13, 3.19, 4.2.4, 4.3.6, 5.1.9, 5.1.12, 5.1.22, 5.2.1, 5.4.6, 5.8.2, 6.3, 6.19 | 9.22 |
| 040 Rogue Amendiares | Legend | 1.8, 3.11 | 4.4.6, 5.1.1, 5.1.4, 5.3.1, 5.3.9, 5.8.2 | 9.23 |
| 041 Adam Smasher | Unit | 3.5 | 5.2.2, 5.8.1 | — |
| 042 Alt Cunningham | Unit | 3.5 | 4.4.4, 4.4.6, 5.1.1, 5.1.3, 5.2.6, 5.8.2, 6.4, 6.6 | 9.24 |
| 043 Augmented Negotiators | Unit | 3.5 | 4.2.3, 5.1.4, 5.8.2 | — |
| 044 Caliber | Unit | 3.5 | 4.3.7, 5.1.4, 5.2.1, 5.8.1, 6.3 | 9.25 |
| 045 Gilded Matón | Unit | 3.5 | 5.2.1, 5.4.4, 5.8.1, 6.3, 6.6 | 9.26 |
| 046 Hanako Arasaka | Unit | 3.5 | 5.1.9, 5.1.10, 5.1.13, 5.8.1, 6.19 | 9.2 |
| 047 Heywood Ripperdoc | Unit | 3.5 | 5.1.1, 5.4.4, 5.8.1, 6.3, 6.6 | 9.27 |
| 048 Jackie Welles | Unit | 3.5 | 2.14, 4.1.7, 4.3.7, 5.1.1, 5.2.13, 8.14 | — |
| 049 Maelstrom Goons | Unit | 3.5 | 4.4.6, 5.1.4, 5.8.2 | — |
| 050 MaxTac Suppression Team | Unit | 3.5 | 5.2.18 | — |
| 051 Offduty Malfini | Unit | 3.5 | 5.2.4, 5.8.1, 6.3 | 9.28 |
| 052 Rockn' Rockerboy | Unit | 3.5 | — (ambiance seule) | — |
| 053 Secondhand Bombus | Unit | 3.5 | 4.2.3 | — |
| 054 Sketchy Ripper | Unit | 3.5 | 4.1.7, 5.1.9, 5.1.10, 5.1.13, 6.3, 6.19 | 9.2 |
| 055 T-Bug | Unit | 3.5 | 4.3.7, 5.3.3, 5.3.6, 6.3, 6.6 | 9.29 |
| 056 Trauma Team Operatives | Unit | 3.5 | 5.6.3 | — |
| 057 Viktor Vektor | Unit | 3.5 | 5.6.6 | — |
| 058 Viktor Vektor | Unit | 3.5 | 5.4.1, 5.4.6, 5.8.1, 6.3 | 9.30 |
| 059 Adrenaline Converter | Gear | 3.6 | 5.2.17 | — |
| 060 Gorilla Arms | Gear | 3.6 | 4.4.6, 5.7.7, 5.8.3, 6.4 | — |
| 061 Kiroshi Optics | Gear | 3.6 | 4.1.7, 5.3.4, 5.3.5, 6.3 | — |
| 062 Mandibular Upgrade | Gear | 3.6 | 4.2.3 | — |
| 063 The Relic | Gear | 3.6 | 4.3.7, 5.1.24, 5.2.9, 5.2.11 | 9.31 |
| 064 Zetatech Faceplate | Gear | 3.6 | 5.1.1, 5.2.6, 5.7.3, 5.8.2, 6.4, 6.5 | 9.32 |
| 065 Afterparty at Lizzie's | Program | 3.7 | 5.1.1, 5.7.3, 6.4, 6.5 | 9.33 |
| 066 Bootleg Black Sapphire Show | Program | 3.7 | 5.1.1, 5.6.1 | 9.34 |
| 067 Cyberpsychosis | Program | 3.7 | 2.13, 2.14, 4.2.5, 5.2.13, 5.2.23, 5.8.12, 6.3, 8.14 | 9.35 |
| 068 Live with the Aftermath | Program | 3.7 | 5.2.3 | — |
| 069 Safety Override | Program | 3.7 | 4.2.5, 4.3.5, 5.2.1, 5.8.4, 5.8.12 | 9.36 |
| 070 The Heist | Program | 3.7 | 5.1.6, 5.1.7, 5.4.6, 5.8.13, 6.3, 6.6 | 9.37 |
| 071 Goro Takemura | Legend | 1.8, 3.11 | 2.14, 3.14, 3.19, 4.2.3, 4.2.4, 5.1.1, 5.1.3, 5.2.13, 5.2.17, 5.8.2, 6.3, 6.6 | 9.38, 9.39 |
| 072 Hanako Arasaka | Legend | 1.8, 3.11 | 2.4, 3.13, 3.19, 5.1.1, 5.7.6, 6.4, 8.14 | — |
| 073 Jackie Welles | Legend | 1.8, 3.11 | 3.1, 5.3.1, 5.3.9, 5.3.10, 6.6, 6.7 | 9.40 |
| 074 Padre | Legend | 1.8, 3.11 | 3.13, 3.19, 5.1.1, 5.2.4, 5.3.2, 5.7.4, 6.3, 6.4, 6.8 | 9.41 |
| 075 Panam Palmer | Legend | 1.8, 3.11 | 2.13, 3.14, 3.19, 5.2.7, 5.4.3, 6.3 | 9.42 |
| 076 Corpo Security | Unit | 3.5 | 4.2.3, 5.2.18 | — |
| 077 Emergency Atlus | Unit | 3.5 | — (ambiance seule) | — |
| 078 Field Operator | Unit | 3.5 | 5.1.1, 5.8.1, 8.4, 8.5 | — |
| 079 Maelstrom Zealots | Unit | 3.5 | 4.3.5, 5.2.1, 5.8.2 | — |
| 080 MaxTac AV | Unit | 3.5 | 5.7.6, 5.8.1, 6.4, 6.6 | — |
| 081 MaxTac Heavy | Unit | 3.5 | 5.6.3 | — |
| 082 MaxTac Squadron | Unit | 3.5 | 2.13, 5.3.7, 6.3 | — |
| 083 Nadia | Unit | 3.5 | 5.2.19 | — |
| 084 Pacifica Netrunner | Unit | 3.5 | 2.3, 5.2.8, 5.8.1, 5.8.8, 8.4, 8.5 | — |
| 085 Panam Palmer | Unit | 3.5 | 4.1.7, 5.1.1, 5.1.3, 5.3.13, 6.3, 6.6, 8.14 | 9.43 |
| 086 Pepe Najarro | Unit | 3.5 | 4.1.7, 5.3.7, 6.3 | — |
| 087 Riding Nomad | Unit | 3.5 | 4.1.1, 5.2.19 | — |
| 088 Sandayu Oda | Unit | 3.5 | 5.2.4, 5.2.19, 5.8.1, 6.3, 8.14 | — |
| 089 Saul Bright | Unit | 3.5 | 2.13, 4.1.6, 5.2.7, 6.3 | — |
| 090 Tyger's Whisper | Unit | 3.5 | 5.3.3, 5.8.1, 6.3, 6.6 | — |
| 091 Valentino Street Racer | Unit | 3.5 | 2.14, 5.2.17, 5.8.1 | — |
| 092 Wraith Marauders | Unit | 3.5 | 4.4.6, 5.2.7, 5.8.2 | — |
| 093 Overwatch | Gear | 3.6 | 3.14, 4.2.4, 5.1.3, 5.2.1, 6.3 | 9.44 |
| 094 Riot Shield | Gear | 3.6 | 4.2.3, 5.3.11, 5.6.4 | — |
| 095 Sandevistan | Gear | 3.6 | 2.13, 5.2.7 | — |
| 096 Zetatech Berserk | Gear | 3.6 | 5.6.3 | — |
| 097 Corporate Surveillance | Program | 3.7 | 5.2.4, 6.3 | — |
| 098 (Don't Fear) The Reaper | Program | 3.7 | 5.2.1, 5.2.5, 6.3 | 9.45 |
| 099 Fool on the Hill | Program | 3.7 | 5.1.1, 5.1.15, 5.1.16, 6.9 | 9.46 |
| 100 Memory Relapse | Program | 3.7 | 2.3, 5.1.1, 5.2.4, 5.2.8, 5.8.8, 6.3, 8.4, 8.5 | 9.47 |
| 101 Peace Offering | Program | 3.7 | 5.1.1, 5.7.4, 6.4, 6.6 | 9.48 |
| 102 Synapse Burnout | Program | 3.7 | 2.14, 4.2.5, 4.3.1, 8.14 | — |
| 103 Take Control | Program | 3.7 | 2.14, 4.2.5, 5.1.1, 5.7.8, 6.4 | 9.49 |
| 104 We Gotta Live Together | Program | 3.7 | 5.2.11, 5.5.2, 6.3 | — |
| 105 Wild in the Streets | Program | 3.7 | 5.2.1, 6.3 | — |
| 106 Alt Cunningham | Legend | 1.8, 3.11 | 2.14, 3.13, 3.14, 3.19, 5.5.1, 5.6.6, 6.3, 8.14 | 9.50 |
| 107 Evelyn Parker | Legend | 1.8, 3.11 | 3.14, 3.19, 4.4.6, 5.2.20, 5.6.2, 5.8.2 | — |
| 108 Judy Álvarez | Legend | 1.8, 3.11 | 2.14, 3.7, 3.13, 3.19, 5.1.6, 5.1.7, 5.2.13, 5.8.2, 6.3, 6.6 | 9.51 |
| 109 Sasha Yakovleva | Legend | 1.8, 3.11 | 2.14, 4.1.7, 4.3.7, 5.1.4, 5.1.10, 5.1.15, 5.2.15, 5.3.1, 5.3.9 | 9.52 |
| 110 Wakako Okada | Legend | 1.8, 3.11 | 2.14, 3.13, 3.19, 5.1.1, 5.2.13, 5.3.2, 5.7.2, 6.3, 6.4, 6.5, 6.8 | 9.3 |
| 111 Delamain | Unit | 3.5 | 5.1.1, 5.8.1 | — |
| 112 Delamain Cab | Unit | 3.5 | 2.13, 2.14, 5.6.2 | — |
| 113 Evelyn Parker | Unit | 3.5 | 4.1.7, 5.1.1, 5.1.3, 8.4, 8.5 | 9.1 |
| 114 Hacked Corpo | Unit | 3.5 | 5.1.6, 5.1.7, 5.8.1, 6.3 | 9.13 |
| 115 Jacked-In Voodoo Boy | Unit | 3.5 | 2.14, 5.2.18 | — |
| 116 Judy Álvarez | Unit | 3.5 | 3.14, 5.1.10, 5.1.15, 5.2.12, 6.6 | 9.53 |
| 117 Lizzy Wizzy | Unit | 3.5 | 4.2.3, 5.5.1, 5.8.1, 6.3, 6.6 | 9.54 |
| 118 Maman Brigitte | Unit | 3.5 | 5.1.3, 5.2.9, 5.8.1, 6.3, 6.6 | 9.55 |
| 119 Misty Olszewski | Unit | 3.5 | 2.13, 5.1.17, 5.2.18, 5.6.2, 6.3, 6.11 | 9.56 |
| 120 Modded Kusanagi | Unit | 3.5 | 2.13, 4.1.1, 5.2.10, 5.2.19 | — |
| 121 Modded Muramasa | Unit | 3.5 | 2.13, 5.2.7, 8.4, 8.5 | — |
| 122 Mox Inciters | Unit | 3.5 | 4.2.3, 5.2.20, 5.8.1 | — |
| 123 Placide | Unit | 3.5 | 4.1.7, 5.1.3, 5.2.9, 5.8.1, 5.8.10, 6.3, 6.6 | 9.55 |
| 124 Psycho Squad | Unit | 3.5 | — (ambiance seule) | — |
| 125 Rita Wheeler | Unit | 3.5 | 4.2.3, 5.1.1, 5.1.3, 5.2.6, 5.8.3 | 9.1 |
| 126 Rogue Amendiares | Unit | 3.5 | 2.14, 3.14, 4.2.4, 4.4.6, 5.2.15, 5.6.2, 5.8.3 | — |
| 127 Westbrook Netrunner | Unit | 3.5 | 2.3, 5.7.8, 5.8.1, 5.8.8, 6.4 | — |
| 128 Dying Night | Gear | 3.6 | 2.13, 4.1.7, 5.6.2, 5.7.2, 5.8.12, 6.4, 6.5 | 9.57 |
| 129 NetWatch Netdriver | Gear | 3.6 | 5.1.1, 5.2.6, 5.8.2 | — |
| 130 Tetratronic Rippler | Gear | 3.6 | 5.1.9, 5.1.12, 5.1.22, 5.2.6, 5.8.2, 6.6, 6.19 | 9.58 |
| 131 Chrome Reverie | Program | 3.7 | 2.3, 5.2.18, 5.3.3, 5.8.8, 6.3, 6.6 | 9.59 |
| 132 Floor It | Program | 3.7 | 2.14, 4.2.5, 5.1.1, 5.2.13, 6.3 | 9.60 |
| 133 Les Élémens | Program | 3.7 | 5.2.9, 6.3 | — |
| 134 Nocturne OP55 N1 | Program | 3.7 | 2.3, 2.14, 5.1.1, 5.2.18, 5.3.11, 5.5.2, 5.8.8, 6.6, 6.8 | 9.61 |
| 135 Pyramid Song | Program | 3.7 | 2.14, 5.2.9, 5.2.13, 6.3, 6.8 | 9.62 |
| 136 Reboot Optics | Program | 3.7 | 4.2.5, 4.3.2, 5.2.21, 5.8.4, 5.8.12 | 9.63 |
| 137 Three Mouths, One Desire | Program | 3.7 | 5.1.9, 5.1.13, 5.1.23, 6.6, 6.19, 8.14 | 9.64 |
| 138 Towerfall | Program | 3.7 | 2.14, 5.2.9, 5.2.13, 6.8, 8.4, 8.5 | 9.62 |
| 139 Trust No One | Program | 3.7 | 5.1.1, 5.7.2, 6.4, 6.5 | 9.65 |
| 140 Unlikely Bond | Program | 3.7 | 5.2.9, 6.3 | 9.66 |

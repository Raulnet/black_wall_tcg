# Cyberpunk TCG — liste des actions du plateau à animer

Liste destinée au designer : chaque ligne est un geste du jeu qui doit se voir sur le plateau.

**D'où elle est tirée.** Du règlement officiel (Comprehensive Rules, révision « NOV 17, 2026 ») et du texte anglais
des 154 cartes du corpus. **Il n'y a pas de moteur pour ce jeu** : rien ici ne vient d'une partie jouée, tout vient
d'une règle ou d'une carte qui l'imprime. Les termes anglais sont ceux du règlement et des cartes.

**Source** — la dernière colonne de chaque table : un numéro de règle (`9.20.1`), ou une forme du texte des cartes
entre accents graves suivie d'une carte qui l'imprime (`draw` · 004a Lucyna Kushinada). Une ligne sans source n'entre
pas.

**Priorité** — `P1` : la boucle de base, sans elle une partie ne se lit pas. `P2` : les effets de cartes courants.
`P3` : rare, peut partager l'animation d'une ligne voisine.

**Visibilité** — `tous` : les deux joueurs voient la carte. `caché` : le mouvement se voit, la face non.
`privé` : seul le joueur concerné voit la face. `—` : rien à montrer.

**Ce qui a été tranché** — là où le règlement se tait ou se contredit, les lignes suivent les décisions listées à la
fin, dans « Ce qui a été tranché ».

**[N1], [N2]** — la ligne dépend d'une question que la révision « NOV 17, 2026 » fait apparaître et que rien ne
tranche encore. Elle est écrite selon sa lecture la plus littérale ; les deux lectures sont à la fin, dans « Les
questions nouvelles ». Rien n'y est décidé.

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
| 4.3.6 | Le perdant est defeated par l'Unit adverse : il part au trash, ses Gears avec lui | field → trash (destruction) [N1] | tous | P1 | 11.4.2.3, 11.6.1, 11.6.3, 4.12 |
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
| 4.4.4 | Un Gig choisi est protégé (« would steal … isn't stolen ») : l'effet se résout après le choix, avant le vol [N2] | le dé reste, l'effet rebondit | tous | P2 | 11.5.1.5 ; `would` · 042 Alt Cunningham |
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
| 5.1.9 | Search N : regarder les N cartes du dessus (elles restent dans le deck) | deck → fenêtre de consultation | privé | P1 | 11.17.1.1, 11.17.3 ; `search · impératif` · 054 Sketchy Ripper |
| 5.1.10 | Révéler une carte trouvée et l'ajouter à sa main | fenêtre → montrée → main | tous | P1 | 11.18.1 ; `reveal · impératif` · 054 Sketchy Ripper |
| 5.1.11 | Ne rien trouver, même volontairement : rien n'est montré | fenêtre fermée | privé | P3 | 11.17.4, 11.17.4.1 |
| 5.1.12 | Remettre ce qui n'est pas pris, dans le même ordre | fenêtre → dessus du deck | caché | P2 | 11.17.2, 5.3.2.6 ; `search · impératif` · 130 Tetratronic Rippler |
| 5.1.13 | Bottom-deck : sous le deck de son propriétaire, dans un ordre au hasard | → dessous du deck, mélangées entre elles | caché | P1 | 11.15.1, 11.15.1.2, 11.15.1.3 ; `in a random order` · 001 Viktor Vektor |
| 5.1.14 | Bottom-deck « in any order » : le joueur choisit l'ordre | → dessous du deck, dans l'ordre choisi | caché | P3 | 11.15.2 |
| 5.1.15 | Reveal : montrer une carte (le dessus du deck), puis elle reste ou part | montrée au centre | tous | P1 | 11.18.1, 11.18.2 ; `reveal · impératif` · 109 Sasha Yakovleva |
| 5.1.16 | Un Rival choisit si les cartes révélées vont en main ou au trash | invite chez l'adversaire, puis → main ou → trash | tous | P3 | `chooses whether` · 099 Fool on the Hill |
| 5.1.17 | Nommer un type de carte, révéler le dessus : en main s'il correspond, sinon au trash | annonce, révélation, puis mouvement | tous | P3 | `choose a card type` · 119 Misty Olszewski |
| 5.1.18 | Remove from the game : une carte quitte le jeu | → pile « removed », face visible | tous | P2 | 5.13.2.1 ; `(Remove it from the game.)` · 073 Jackie Welles |
| 5.1.19 | Une carte entre dans une zone cachée : ses modificateurs tombent | badges retirés en route | — | P2 | 5.3.2.2 |
| 5.1.20 | Top-deck : sur le deck de son propriétaire, dans un ordre au hasard | → dessus du deck, mélangées entre elles | caché | P3 | 11.16.1, 11.16.1.1, 11.16.1.2, 11.16.1.3 |
| 5.1.21 | Top-deck « in any order » : le joueur choisit l'ordre | → dessus du deck, dans l'ordre choisi | caché | P3 | 11.16.2 |

### 5.2 Units et Legends sur le field

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.2.1 | Defeat une Unit par un effet : elle part au trash, ses Gears avec elle | field → trash (destruction) [N1] | tous | P1 | 11.6.1, 11.6.3 ; `defeat · impératif` · 016 Royce |
| 5.2.2 | Defeat toutes les autres Units | destruction en lot [N1] | tous | P2 | 11.6.1 ; `defeat · impératif` · 041 Adam Smasher |
| 5.2.3 | Chaque joueur défait une de ses Units (le joueur du tour choisit d'abord) | choix des deux côtés, puis destruction | tous | P3 | 10.33, 11.6.1 ; `defeat · conjugué` · 068 Live with the Aftermath |
| 5.2.4 | Spend une Unit adverse | ready → spent | tous | P1 | `spend · impératif` · 097 Corporate Surveillance |
| 5.2.5 | Spend toutes les Units adverses | ready → spent, en lot | tous | P2 | `spend · impératif` · 098 (Don't Fear) The Reaper |
| 5.2.6 | Effets « when … is spent » | la carte s'illumine, puis son effet | tous | P2 | `spend · passif` · 129 NetWatch Netdriver |
| 5.2.7 | Ready une Unit | spent → ready | tous | P1 | `ready · impératif` · 089 Saul Bright |
| 5.2.8 | « can't ready until your next turn » | badge de verrou | tous | P2 | `until your next turn` · 100 Memory Relapse |
| 5.2.9 | Bottom-deck une Unit, ses Gears avec elle, au hasard ; chez son propriétaire | field → dessous du deck | caché | P1 | 4.12.3, 11.15.1.2 ; `bottom-deck · impératif` · 133 Les Élémens |
| 5.2.10 | Renvoyer une Unit à la main de son propriétaire, ses Gears avec elle | field → main | tous | P2 | 4.12, 4.12.1 ; `return · impératif` · 120 Modded Kusanagi |
| 5.2.11 | Jouer une Unit depuis le trash, for free | trash → field | tous | P2 | 11.7.2, 11.11.4 ; `play · impératif` · 104 We Gotta Live Together |
| 5.2.12 | Jouer la carte révélée du dessus du deck, for free | deck → montrée → field | tous | P3 | `play · après modal` · 116 Judy Álvarez |
| 5.2.13 | Power +N / −N ce tour | la valeur change sur la carte | tous | P1 | `+N power` · 010 Japantown Jonin ; `-N power` · 132 Floor It |
| 5.2.14 | Un power négatif compte pour 0 | la valeur affichée s'arrête à 0 | tous | P3 | 2.10, 2.10.1 |
| 5.2.15 | Power égal à une autre valeur (« gains power equal to », « loses power equal to ») | la valeur est remplacée | tous | P2 | `power equal to` · 009 El Sombrerón ; `lose power` · 126 Rogue Amendiares |
| 5.2.16 | Power qui suit un compte (« +2 power for each of its equipped Gear ») | la valeur suit le compte | tous | P2 | 3.17.2 ; `have · conjugué` · 004 Royce |
| 5.2.17 | Gagner un mot-clef ce tour ({Blocker}, {Adrenaline}) | badge qui apparaît | tous | P2 | `give · impératif` · 091 Valentino Street Racer, 071 Goro Takemura |
| 5.2.18 | Interdiction : « can't attack », « can only attack rival Units » | badge de verrou | tous | P2 | 2.6 ; `can't` · 050 MaxTac Suppression Team ; `only` · 017 Ruthless Lowlife |
| 5.2.19 | Permission : « can attack ready Units », « can attack the turn it's played », « can attack their Gig area » | badge | tous | P2 | 2.5, 9.3.2.3, 9.3.2.3.1 ; `can` · 021 Valentino Guerrera ; `the turn it's played` · 003 Johnny Silverhand ; 083 Nadia |
| 5.2.20 | Obligation : « must attack next turn if it can » | badge | tous | P3 | `must` · 122 Mox Inciters |
| 5.2.21 | Protection en combat : « can't be defeated in a fight », « doesn't defeat » | bouclier | tous | P2 | 11.4.2.3.4 ; 038 Muamar Reyes ; `doesn't` · 136 Reboot Optics |
| 5.2.22 | Remplacement : « would be defeated … defeat … instead » | le premier geste s'interrompt, le second se joue | tous | P2 | 10.24, 10.25 ; `instead` · 024 Deadman Transmitter |
| 5.2.23 | Défaite retardée : « defeat it at the end of this turn » | marque de compte à rebours | tous | P3 | `at the end of this turn` · 067 Cyberpsychosis |
| 5.2.24 | Une Unit vaincue garde, le temps de résoudre son {Defeated}, l'état qu'elle avait sur le field (power, Gears) | la carte au trash affiche encore son dernier power et ses Gears | tous | P3 | 11.23.3, 11.6.2 ; `{Defeated} · tête` · 018 Screw |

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

### 5.4 Gears

| # | Action | Mouvement | Visibilité | Prio | Source |
|---|---|---|---|---|---|
| 5.4.1 | Equip : glisser un Gear sous une Unit ou une Legend face visible, seul son texte du bas dépasse | → sous la carte | tous | P1 | 11.9.1, 11.9.1.1, 4.10.2 ; `equip · impératif` · 058 Viktor Vektor |
| 5.4.2 | La carte équipée prend le power et le texte du bas du Gear | power et texte hérité affichés | tous | P1 | 3.17.3.1, 4.11.3, 11.9.4, 11.9.5 |
| 5.4.3 | Move : faire passer un Gear d'une carte à une autre | sous une carte → sous l'autre | tous | P2 | 11.9.6 ; `move · impératif` · 075 Panam Palmer |
| 5.4.4 | Defeat un Gear | sous la carte → trash ; le power de la carte baisse | tous | P2 | 11.6.1 ; `defeat · impératif` · 031 Detonate ; `defeat · après modal` · 036 Dum Dum |
| 5.4.5 | Les Gears suivent leur carte hors du field, puis cessent d'être équipés | mouvement en groupe, puis séparation à l'arrivée | tous | P1 | 4.12, 4.12.1, 11.6.3, 11.6.3.1 |
| 5.4.6 | Jouer un Gear for free, depuis la main ou le trash | → sous une Unit | tous | P2 | `play · impératif` · 039 River Ward, 058 Viktor Vektor |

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

---

## Les mots-clefs

Les neuf termes entre accolades du texte des cartes. Quatre sont des **déclencheurs** (un moment), quatre des
**mots-clefs d'effet** (une capacité), un est un **coût** (11.19).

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

## Les animations de base à produire

Presque toutes les lignes ci-dessus se composent de vingt-cinq primitives. Les quinze premières sont celles de
One Piece et valent ici ; les dix suivantes, ce jeu les demande seul.

Celles de One Piece, telles qu'elles valent ici :

1. **Déplacement** d'une carte d'une zone à une autre (face visible, face cachée, ou qui se retourne en route)
2. **Déplacement en lot** (N cartes, N Eddies, toutes les Units adverses)
3. **Dépenser / redresser** (rotation de 90°, spent / ready)
4. **Retourner** une carte sur place (Call a Legend, une carte vendue par Sell for Turn)
5. **Mélanger** une pile (deck, Legends, cartes bottom-deckées ou top-deckées ensemble)
6. **Montrer au centre** (Program, carte révélée, carte vendue par Sell for Turn avant de se retourner)
7. **Illumination** d'une carte dont l'effet s'active ou se déclenche
8. **Flèche** d'attaque ou de ciblage, et sa redirection ({Blocker})
9. **Choc** de combat et son résultat (un gagnant, ou deux perdants)
10. **Destruction** (defeated), distincte d'un simple départ au trash
11. **Valeur qui change** (power, coût, compteur)
12. **Badge** qui apparaît / disparaît (mot-clef, bouclier, verrou, obligation, « utilisé ce tour », durée)
13. **Surlignage** des cartes ou des dés éligibles, et sélection
14. **Bannière** (phase, tour, attaque, overtime, début et fin de partie)
15. **Refus** (secousse et message)

Celles que Cyberpunk TCG demande seul :

16. **Lancer d'un dé** (roll in, tirage au sort, relance), la face s'affichant à l'arrêt
17. **Dé qui change de valeur** sur place (increase, decrease, adjust, set), avec la marque **min** / **max**
18. **Dé qui change de côté** : roll in (fixer area → Gig area), vol (tous les dés choisis d'abord, puis déplacés
    ensemble), swap (deux dés qui se croisent)
19. **Lien de value-pair** entre deux dés de même valeur
20. **Compteur de Street Cred** de chaque joueur, avec l'état **Null**
21. **Marqueur Lag**, posé à l'arrivée, retiré en fin de tour
22. **Legend connue** : un marqueur ou un écart sur une Legend face cachée
23. **Gear glissé sous une carte**, qui la suit et s'en sépare quand elle quitte le field
24. **File des effets en attente** (dont la marque « en attente » posée pendant un combat), et la **fenêtre de
    réaction** (React Step) où l'adversaire a la main
25. **Retrait du jeu** vers la pile « removed », distinct de la destruction et du trash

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

## Les questions nouvelles

La révision « NOV 17, 2026 » fait apparaître ces points. Les lignes marquées les suivent sans les décider.

- **[N1] Une carte vaincue va dans quel trash ?** `11.6.1` : « *you move a Unit, Legend, or Gear from the field or
  Legends area to your trash* » ; la révision « SEP 1 » disait « *its owner moves it to their trash* » (règle
  retirée). Lecture A : le trash de son **propriétaire**, comme tout ce qui quitte le jeu ailleurs (bottom-deck et
  top-deck chez le propriétaire, `11.15.1.2`, `11.16.1.2` ; le trash rangé par le propriétaire, `5.9.4.1`). Lecture
  B : le trash du joueur qui **défait**, au pied de la lettre. Lignes 4.3.6, 5.2.1, 5.2.2.
- **[N2] Une protection de vol se résout-elle après chaque Gig choisi, ou après tous ?** `11.5.1.5` : l'effet se
  résout « *after the Gig is selected, but before the Gig changes control* », et `11.5.1.4.2` fait choisir les Gigs un
  à un. Lecture A : après le choix de **tous** les Gigs (`11.5.1.4`, `11.5.1.6` « *After all Gigs are chosen and
  prevention effects are applied* », et l'exemple sous `11.5.1.5`, où les deux Gigs sont choisis avant la défausse).
  Lecture B : juste après le choix de **chaque** Gig, avant le suivant. Ligne 4.4.4.

## Ce que la complétude laisse sans ligne

Vérifié dans les deux sens contre le recensement du texte des cartes et contre le règlement.

- **Les neuf termes entre accolades** ont tous une ligne (tableau des mots-clefs).
- **Les 44 verbes du recensement** : 39 ont une ligne. Cinq n'en ont pas, parce qu'ils ne décrivent aucun geste —
  ils disent un état ou comparent : `be` (« is spent », « is defeated » : le geste est celui du verbe qui suit),
  `control` (« if you control 2 or more Gigs » : une condition), `equal` (« its cost equals the value of … » : une
  comparaison), `name` (« if this Unit is named "V" » : une condition), `share` (« a value not shared by … » : un
  filtre).
- **Les 28 entrées du glossaire** (chapitre 11) ont toutes une ligne, et l'action **Move** (11.9.6) aussi.
- **Les phases et étapes du tour** ont toutes une ligne : les cinq actions de la Start Phase (8.6.1 à 8.6.5), les cinq
  actions de la Main Phase (8.11 à 8.15) et le passage du tour (8.9), les trois temps de l'End of Turn (8.16 à 8.18) ;
  les cinq temps d'une attaque (déclaration, React Step, Fight Step, Steal Step, fin).
- **Restent hors de la liste, volontairement** : la construction d'un deck (7.3, la RAM 3.20) — elle précède la
  partie ; les règles de conduite (2.11 à 2.13) et la disposition du tapis (5.2.1.1) ; la méthode de lancer d'un dé
  (6.2.1 à 6.2.5) ; le renvoi à la FAQ d'une carte (10.1.1) et les noms de carte (3.9.2, 3.9.3), qui ne font aucun
  geste ; les cartes sans texte (003 David Martinez, 055 Guts, 007 Rebecca) et les lignes d'ambiance (`[Flavour] …`,
  025 Mantis Blades, 077 Emergency Atlus).

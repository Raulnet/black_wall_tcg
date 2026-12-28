# ADR 0936 — Une chaîne est une suite de cartes qui ont réellement agi l'une sur l'autre, sa première carte est la racine d'un arbre dont elle suit une branche

**Date** : 2026-12-28
**Statut** : acceptée ; amende l'[ADR 0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) (ce qu'est une combo) et l'[ADR 0915](0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md) (le lien entre deux cartes)
**Décideur** : Raulnet (conversation du 2026-12-28) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.4-le-contrat-d-une-chaine.md`](../tasks/cyberpunk/E17-playbook/1.4-le-contrat-d-une-chaine.md), [`2.8`](../tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md)

## Contexte

Une combo est aujourd'hui une suite de 2 à 4 cartes jouées dans une fenêtre de quatre tours, où chaque carte après la première est liée à une carte d'avant : l'une fournit une clef que l'autre demande, dans l'index des interactions. Le contrat le dit : « un lien dit que les cartes **peuvent** se servir, pas qu'elles l'ont fait » ([le lien](../../src/Plugin/CyberpunkTCG/document/engine/combos.md#graphe)). Le moteur ne vérifie jamais que le lien a eu lieu.

Raulnet a joué les campagnes n° 16 à 19 de la base de développement (*yyr* contre *bbg_meta_2026*, `mcts` des deux côtés) et Fable a croisé leurs combos avec le graphe d'interaction des deux decks. Les suites de 3 et 4 cartes les plus fortes répètent une Legend : `Meredith Stout → River Ward → River Ward → River Ward`, 24 parties sur 312. *River Ward* y est activée trois fois, ce qui pose un Gear à chaque fois ; les deux cartes sont liées par `zone:trash`, que rien dans ces parties n'a forcément touché, et la suite ne dit ni quel Gear a été posé ni sur quelle Unit.

## Décision

Une chaîne est une suite où chaque carte a réellement agi sur une carte d'avant, ou grâce à elle : posée sur elle, jouée par son effet, ciblée, ou déclenchée par elle. Le lien sur le papier ne suffit plus.

La première carte est la racine. La chaîne suit ensuite l'arbre ; si un événement la perturbe, elle peut dériver sur une autre branche, s'il y en a une.

**Précisé le 2026-12-29** : le lien ne va pas forcément à la carte d'à côté, ni dans le sens du jeu. Dans une chaîne A-B-C-D, la carte D peut servir à activer de façon optimale la capacité de la carte A.

**Précisé le 2026-12-29** : une chaîne peut en ouvrir une autre, et la racine change alors, ce qui est un DRIFT. Le contexte est ouvert : les cartes d'une combo peuvent être en main ou sur le board.

## Conséquences

- **Une carte jouée puis des actions sans rapport avec elle ne font pas une chaîne**, seulement une suite d'événements : elles ne sont plus comptées.
- **Le moteur relève les liens réels pendant la partie** *(lecture de Fable)* : qui a posé quoi, sur qui, par l'effet de qui, déclenché par qui. Il exécute déjà ces faits ; il ne les garde pas.
- **Une chaîne peut revenir à sa racine** *(lecture de Fable)* : A est jouée d'abord, B, C et D préparent, puis la capacité de A s'exerce au mieux. Le lien de D va à A, pas à C ; et c'est D qui sert A, alors que A est venue avant.
- **« De façon optimale » demande une mesure** *(lecture de Fable)* : la capacité de A aurait pu s'exercer sans D, moins bien. Le contrat dit ce que le moteur en voit : que la capacité a lu ou pris ce que D a apporté.
- **L'arbre d'une racine se lit branche par branche, chacune avec sa value** (exemple de Raulnet) : ABC vaut 50, ABCD 200, ABD 10. Prolonger la ligne par D est un DRIFT comme en sortir ; il peut valoir plus qu'elle ou moins. ABCD et ACBD sont deux branches : l'ordre nomme toujours.
- **L'événement qui ouvre un DRIFT** *(lecture de Fable)* : ce qui a permis de jouer D n'est pas relevé par E17, qui garde seulement ce que l'adversaire a joué avant. Les conditions d'un play sont à E18 ([ADR 0932](0932-les-huit-lectures-du-contrat-d-un-play-sont-validees.md), lecture 8).
- **Le DRIFT de racine** *(lecture de Fable)* : jusqu'ici un DRIFT passait d'une branche à l'autre sous la même racine ; il passe aussi d'un arbre à un autre. Jouer C puis B fait piocher A : la chaîne C-B a ouvert l'arbre de A, où B et C sont déjà en place. Le relevé doit le lire comme un changement d'arbre, pas comme deux chaînes sans rapport.
- **La racine n'est plus forcément la première carte jouée** *(question ouverte, fiche 1.4)* : dans cet exemple A arrive après C et B, et c'est pourtant son arbre. Soit la racine reste la première carte jouée et la partie se lit C-B puis A, soit elle est la carte que les autres servent.
- **Reconnaître une combo possible depuis la main et le board est une lecture du livre par un siège**, pas une mesure de campagne *(lecture de Fable)* : le lien de l'index des interactions y retrouve son rôle. Elle est à E18, qui pèse les cartes en main, et à E19, le siège qui joue son livre.
- **Les quatre formes du lien réel sont celles que Fable a proposées et que Raulnet a acceptées** : posée sur elle (un Gear et son porteur), jouée par son effet, ciblée, déclenchée par elle. Le contrat (fiche 1.4) dit pour chacune ce que le moteur en voit, et ce qu'il laisse dehors.
- **L'arbre** *(lecture de Fable)* : toutes les chaînes d'une même racine font son arbre, chaque chaîne en est une branche. C'est le début et ses dérives de l'[ADR 0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md), lus sur des liens réels ; le DRIFT et le BREAK de l'[ADR 0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) ne changent pas de sens.
- **Un effet déclenché peut devenir un maillon** *(question ouverte, fiche 1.4)* : aujourd'hui il n'est pas une carte jouée, « personne ne le joue ».
- **Le porteur d'un Gear s'écrit** *(lecture de Fable)* : aujourd'hui « un Gear s'écrit sans son porteur ».
- **Une capacité activée de nouveau n'allonge une chaîne que si elle agit sur elle** *(lecture de Fable)* : `River Ward → River Ward` cesse d'en être une par la seule répétition.
- **L'index des interactions garde un rôle** : il dit ce qui est possible, la campagne ce qui s'est produit. Un lien réel peut exister hors de l'index ; le contrat dit s'il est gardé.
- **La value, le classement, la coupe et l'index par combo restent** ([ADR 0918](0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md), [ADR 0919](0919-la-value-d-une-combo-se-compte-en-points-d-avance-l-adversaire-releve-apres-sa-reponse.md), [ADR 0933](0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md)), appliqués aux chaînes.
- **Les combos des campagnes déjà stockées ne nourrissent pas le playbook** *(lecture de Fable)* : elles comptent des liens possibles. Leurs résultats de matchup, leurs durées et leur mémoire restent des mesures.
- **La synthèse change de sens, donc de version majeure** ([ADR 0911](0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)).
- **Les fiches 2.1, 2.2 et 2.4 attendent le contrat et le relevé** : les issues d'un début se construisent sur les chaînes.

## Corps

Raulnet, 2026-12-28, devant la combo `Meredith Stout → River Ward → River Ward → River Ward` :

> « c'est quoi le combo Meredith Stout → River Ward → River Ward → River Ward ? »

> « Ok, mais çà veux dire que riverward atach un equipement à Meredith ? »

Puis, Fable ayant répondu que la suite ne garde ni le Gear ni son porteur :

> « Oui, car la chaine n'as peu d'intérer Jouer une card X et ensuite divers action qui n'ont aucun lien avec la carte X, ce n'est pas une chaine, juste une suite dévènement »

À la question de Fable, « Une chaîne est-elle une suite où chaque carte a réellement agi sur une carte d'avant ou grâce à elle (posée sur elle, jouée par son effet, ciblée, ou déclenchée par elle), le lien sur le papier ne suffisant plus ? » :

> « oui, écris l'ADR et cadre la fiche, C'est pour çà que je parle de chaine ou d'arbre de combo. La première carte est Root en ensuite on suis l'arbre et Si un evenemnt perturbe la chiane celui-ci peu drift sur une autre branche (si il a une autre branche) »

Raulnet, 2026-12-29 :

> « Autre point pour la liason d'une chaine, on peut très bien avoir un combo A-b-c-d, ou la Carte D sert à activer de façon optimal la capacité de la carte A »

Puis, sur ce que cela donne à lire :

> « c'est ici qu'arrive la notion de drift, ABC est un combo mais un event nous permet de jouer D et de declencher A: Example ABC = 50 values, ABCD = 200 value, ABD = 10 values Voilà ce qu'on pourrais voir. Evidementt c'est un example à 4 carte ABCD, mais on peut avoir des combo a 3 carte ou même un combo a DRIFT ABCD ou ACBD, etc... »

Puis :

> « Si on garde notre logique, Le moteur devrais pouvoir detecter des combo potentiel, Si ma pioche me donne C-B ma que ensuite je trouve A, Alors je retrouve le combo ABC et donc je peu DRIFT pour jouer A puis D, ma racine à changer "DRIFT" »

À la question de Fable, les cartes C et B sont-elles déjà jouées ou encore en main :

> « En vrai le context est ouvert, les carte peuvent être en main ou sur le board, Example: je commence pour tour j'ai B et C en main, je selectionne le combo C B (car il me fait piocher une carte docn + values) et la carte piocher est A, mon action B et C vienne de mouvrir le combo A »

## Origine

Rédigé le 2026-12-28 depuis la conversation ; les comptes viennent de la campagne n° 17 de la base de développement, lue par Fable dans l'index par combo.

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

## Conséquences

- **Une carte jouée puis des actions sans rapport avec elle ne font pas une chaîne**, seulement une suite d'événements : elles ne sont plus comptées.
- **Le moteur relève les liens réels pendant la partie** *(lecture de Fable)* : qui a posé quoi, sur qui, par l'effet de qui, déclenché par qui. Il exécute déjà ces faits ; il ne les garde pas.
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

## Origine

Rédigé le 2026-12-28 depuis la conversation ; les comptes viennent de la campagne n° 17 de la base de développement, lue par Fable dans l'index par combo.

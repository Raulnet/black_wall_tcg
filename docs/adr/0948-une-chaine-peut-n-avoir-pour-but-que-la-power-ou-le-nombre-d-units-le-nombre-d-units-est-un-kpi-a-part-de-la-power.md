# ADR 0948 — Une chaîne peut n'avoir pour but que la Power ou le nombre d'Units ; le nombre d'Units est un KPI à part de la Power

**Date** : 2026-12-29
**Statut** : acceptée ; complète l'[ADR 0945](0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/README.md`](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

En validant les lectures du relevé des counters (ADR 0947), Raulnet a précisé ce qu'une chaîne peut viser. Les mesures du plugin additionnent la Power des Units qui peuvent attaquer ; aucune ne compte ces Units.

## Décision

- **Une chaîne peut n'avoir pour but que d'augmenter la Power au field, ou seulement le nombre d'Units.** Elle n'a pas à voler, à vaincre ni à prendre quoi que ce soit dans sa fenêtre pour être une chaîne qui vaut.
- **Le nombre d'Units est un KPI à part de la Power.** Une Unit peut voler un Gig : le siège qui a plus d'Units que son adversaire a plus de value que lui, même si l'adversaire a plus de Power.

## Conséquences

- **La mesure actuelle ne le voit pas.** Une attaque sur la zone de Gigs vole ⌊Power ÷ 10⌋ + 1 Gigs (règle 9.20.1.2 de Cyberpunk TCG) : trois Units de Power 2 en volent trois, une Unit de Power 9 en vole un. La mesure de la Power donne 6 aux premières et 9 à la seconde, et son document dit qu'elle ne dit pas combien de Gigs cette Power peut voler.
- **Une chaîne qui pose des Units est sous-pesée** face à une chaîne qui pose la même Power sur une seule Unit, tant que la value ne lit que la Power.
- **Un counter qui retire une petite Unit est sous-classé** : il est rangé par la Power prise, alors qu'il retire un vol entier à l'adversaire. Les cibles d'un counter (ADR 0945) ne nomment pas le nombre d'Units.
- **La mesure reste à cadrer**, dans une fiche, avant la fiche 3.2 d'E17 qui classe les chaînes et les counters : ce qu'on compte (les Units qui peuvent attaquer, ou les Gigs qu'un field peut voler en un tour), et où cela s'écrit. Rien de livré ne change par cet ADR.
- **Le choix d'un play en hérite** (ADR 0940, 0942) : le nombre d'Units de chaque côté est un fait public du contexte, à lire par le siège.

## Corps

Raulnet, 2026-12-29 :

> « Important une chaine peut très bien avoir pour seul but d'augmenter le Power sur le boargame ou simplement le nombre d'unit. Example pour Cyberpunk une unit peu voler 1 gig, si j'ai plus d'unit que mon adversaire j'ai plus de value que lui même si il à plus de power »

## Origine

Rédigé le 2026-12-29 depuis la conversation. La décision est la phrase de Raulnet ; les conséquences (ce que la mesure ne voit pas, la fiche à cadrer avant la 3.2) sont une lecture de Fable, qu'il n'a pas encore validée.

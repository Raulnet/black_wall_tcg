# ADR 0926 — Le raccord entre la recherche et le playbook reçoit ses étapes dans la feuille de route de Cyberpunk, cadrées avant E10

**Date** : 2026-12-27
**Statut** : acceptée ; précise l'[ADR 0923](0923-riftbound-est-un-prototype-cyberpunk-recoit-le-plan-de-jeu-et-le-playbook-que-la-recherche-decouvre.md) — l'étape qui porte le raccord n'y était pas tranchée
**Décideur** : Raulnet (conversation du 2026-12-27) — rédigé par Fable
**Task** : aucune — [`docs/tasks/cyberpunk/ROADMAP.md`](../tasks/cyberpunk/ROADMAP.md) reçoit les étapes ; chacune se cadre en tasks avec Raulnet

## Contexte

L'ADR 0923 laissait ouverte l'étape qui porte le raccord entre la recherche et le playbook, et Fable recommandait une étape propre placée avant E10 plutôt qu'un élargissement d'E10. Fable venait de lister ce qui manque à Cyberpunk en plus d'E10 : le coup appris, le playbook, le plan de jeu, la réponse au mulligan, un siège qui suit son livre, et la boucle de découverte des ADR 0705, 0706 et 0887.

## Décision

Les étapes nécessaires sont ajoutées à la feuille de route de Cyberpunk et E10 est mise à jour, pour le suivi ; les étapes manquantes se cadrent ensuite, avant E10.

## Conséquences

- **Quatre étapes sont décrites, non cadrées** *(découpage de Fable, à confirmer à leur cadrage)* : **E17 — Playbook** (le coup appris et le livre d'un deck, tirés des combos), **E18 — Plans de jeu et mulligan** (le plan par adversaire et par main de départ, la réponse au mulligan), **E19 — Siège à plan** (un comportement qui suit son livre, et le scénario « plan contre recherche »), **E20 — Boucle de découverte** (le « What if », l'arrêt quand les livres ne bougent plus).
- **E10 garde la chaîne à quatre étages et son numéro** : elle se cadre après ces étapes, lit le playbook qu'elles livrent, et reçoit à son cadrage ce que les fiches lui renvoyaient sans qu'elle le porte — la croyance sur l'adversaire, les positions de référence, le coach.
- **Les renvois « attend les plans d'E10 » sont corrigés** dans la feuille de route et dans les README d'E14, d'E15 et d'E16 : ils nomment l'étape qui livre ce qu'ils attendent. Les fiches livrées ne sont pas réécrites.
- **L'ordre n'est pas celui des numéros** *(lecture de Fable)* : E10 vient après E17 à E19. La règle 2 du découpage n'admet dans un en-tête qu'une dépendance vers une étape de numéro inférieur ou égal ; ce qu'E10 attend d'elles s'écrit donc dans la prose de son README, comme E15 l'a fait pour E16.
- **Une étape décrite n'a ni dossier ni README** : elle tient dans une ligne et une section de la feuille de route, comme E10, et n'entre dans l'index généré qu'à son cadrage.
- **Les critères de sortie écrits dans la feuille de route sont des propositions** *(lecture de Fable)* : chaque étape se cadre en tasks avec Raulnet au moment de la démarrer, et ses ⚖️ s'y tranchent.
- **Ce qui reste sans étape est nommé dans la feuille de route** : l'étiquette d'un deck (ADR 0910, point 31), la mémoire du siège (ADR 0913), une recherche notée par les values (ADR 0912), la courbe de values d'une combo.

## Corps

Raulnet, 2026-12-27, à la lecture de ce qui manque à Cyberpunk en plus d'E10 :

> « Ok, rajouter les Etapes necessaire et mes à jours E10, pour le suivis, ensuite on cadre les étapes manquantes avant E10 »

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.

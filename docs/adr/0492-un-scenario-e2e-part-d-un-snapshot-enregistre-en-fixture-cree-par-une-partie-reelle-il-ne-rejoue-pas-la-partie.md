# ADR 0492 — Un scénario e2e part d'un snapshot enregistré en fixture, créé par une partie réelle ; il ne rejoue pas la partie

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

La suite e2e du plateau One Piece compte 142 scénarios dans 39 fichiers, 35 à 45 minutes à quatre workers (task 241). Chaque scénario monte sa propre partie et la joue depuis le début jusqu'à la position qu'il veut montrer, parfois au tour 10 ou au-delà ; certains la jouent deux fois, une pour trouver le rang par son contenu, une pour le jouer à l'écran. Quand le moteur ou la politique du CPU change, ces parties se déroulent autrement : la E5/4.24.1 en a déplacé 57 sur 70, et des scénarios ont dû retrouver leur position sur d'autres graines. Deux scénarios seulement partent d'un plateau pré-monté (`app:e2e:stage`, task 22, ADR 0483), que le moteur rejoue à chaque construction de la base e2e.

## Décision

Raulnet, le 2026-12-02 : « Ok, donc on à un problème ici, le test ne devrais pas à avoir besoin de rejouer toute la partie pour tester une action au tour 10, on devrais avoir un snapshot d'une partie, Et le test charge le snapshot et commence direct au tour 10 et çà pour tout les scenario ».

Puis, à la question de l'origine du snapshot (A, rejoué par le moteur à chaque construction de la base ; B, un fichier enregistré dans le dépôt et chargé tel quel) : « Le snapshot doit être créer via une Partie et sauvegarder en Fixture pour être charger au debut des test. Tu peux donc lancer des pârtie en locale pour sauvegarder des snapshot pour tes scenario ».

## Conséquences

- Un scénario e2e ne joue plus une partie pour atteindre sa position : il charge un snapshot et commence à cette position. La règle vaut pour tous les scénarios.
- Un snapshot de fixture est **créé par une partie réelle** — jouée en local par le moteur, par les mêmes services que les routes — puis **enregistré dans le dépôt** comme fixture. Il n'est jamais écrit à la main, et il n'est pas rejoué à la construction de la base.
- Les fixtures sont chargées au début des tests.
- La doctrine de la task 22 (« zéro snapshot posé à la main », la partie rejouée à `make db-e2e`) est amendée pour ces fixtures : l'état enregistré vient toujours d'une partie que le moteur a jouée, mais il est gardé d'un passage à l'autre au lieu d'être rejoué.
- Ce que cela demande, et que la task cadre : l'outil qui joue une partie et enregistre un snapshot avec sa provenance (listes, graine, rang, révision), le chargement au début des tests, et un garde qui dit quand une fixture ne se relit plus sous le contrat d'état courant.
- Lecture de Fable, à confirmer : la décision est prise sur le plateau One Piece ; les scénarios Riftbound gardent leur mécanisme tant que Raulnet ne dit pas de les y passer.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.

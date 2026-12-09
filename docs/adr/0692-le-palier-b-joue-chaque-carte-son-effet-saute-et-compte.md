# ADR 0692 — Le palier B joue chaque carte, son effet sauté et compté

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 5 sur 6 du palier B, 2026-12-09, réponse « *Jouable, effet sauté et compté* ») — rédigé par Fable
**Task** : cadrage du palier B de `docs/tasks/cyberpunk/E8-moteur/README.md`

## Contexte

Le palier B joue sans effet de carte. Restait à dire ce qu'il fait d'une carte dont l'intérêt est son effet : un Program, le `{CALL}` d'une Legend appelée, le texte d'un Gear ou d'une Unit.

## Décision

Toute carte se joue selon son type : le Program se paie et part au trash sans rien résoudre (`4.14`), le Gear s'équipe et donne sa Power (`4.10`, `3.17`), la Legend appelée se retourne (`11.14`). Chaque effet qui aurait dû se résoudre est noté dans le pas et compté par la mesure.

## Conséquences

- **Le compte des effets sautés est le backlog du palier C**, publié par la mesure du palier B.
- **Aucun mot-clef ne s'exécute au palier B** : ni `{BLOCKER}`, ni `{QUICK}` ; la React Step n'offre que « Call a Legend » et sa clôture.
- **La Power lue est la Power imprimée plus celle des Gears équipés**, sans modificateur d'effet.

## Corps

Voir le README de l'étape E8, section « ⚖️ à trancher au cadrage de l'étape », palier B.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.

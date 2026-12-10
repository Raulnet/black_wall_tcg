# ADR 0698 — `baseline` applique tout effet facultatif et prend le premier choix

**Date** : 2026-12-10
**Statut** : acceptée
**Décideur** : Raulnet (cadrage du palier C de cyberpunk E8, 2026-12-10, question « *Devant un effet facultatif (« you may … »), que répond-il ?* », réponse « *Il l'applique toujours* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md` (cadrage du palier C)

## Contexte

`baseline` joue la première action légale dans un ordre écrit (ADR 0693). Au palier C il reçoit les choix des effets : un « may », une cible, une option d'un « choose one », un nombre, l'ordre de ses effets en attente.

## Décision

`baseline` applique tout effet facultatif, prend la première cible légale et la première option dans l'ordre où la demande les sert, et résout ses effets en attente dans l'ordre où ils sont arrivés. Un nombre « up to N » se choisit à N.

## Conséquences

- **C'est un aveu, pas une stratégie** : la mesure exécute ainsi le plus d'effets possible, ce qui les éprouve.
- **L'ordre où une demande sert ses options est écrit par le moteur** et fait partie du contrat de la demande.

## Corps

Voir le README de l'étape E8, « ⚖️ à trancher au cadrage de l'étape », palier C.

## Origine

Réponse de Raulnet du 2026-12-10, sans texte antérieur à recopier.

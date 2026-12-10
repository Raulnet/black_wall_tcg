# ADR 0699 — `baseline` appelle une Legend et active un effet

**Date** : 2026-12-10
**Statut** : acceptée
**Décideur** : Raulnet (cadrage du palier C de cyberpunk E8, 2026-12-10, question « *`baseline` doit-il faire ces deux gestes ?* », réponse « *Oui, les deux* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md` (cadrage du palier C)

## Contexte

La mesure du palier B a montré que `baseline` n'appelle jamais une Legend : l'appel n'est pas dans son ordre (vendre, jouer, attaquer, passer). Le palier C ajoute l'activation d'un effet (`8.14`).

## Décision

L'ordre écrit de `baseline` devient : vendre, appeler une Legend, jouer, activer un effet, attaquer, passer.

## Conséquences

- **Les `{CALL}` et les effets activés sont exécutés par les 64 parties mesurées.**
- **Les chiffres de la mesure du palier B ne se comparent plus partie à partie** à ceux du palier C ; la fiche qui change l'ordre publie l'avant et l'après.
- **Une activation répétable sans borne est un défaut à nommer**, pas à contourner : la partie mesurée lève sous sa borne de tours.

## Corps

Voir le README de l'étape E8, « ⚖️ à trancher au cadrage de l'étape », palier C.

## Origine

Réponse de Raulnet du 2026-12-10, sans texte antérieur à recopier.

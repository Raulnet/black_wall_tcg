# ADR 0663 — Qui commence et le mulligan, à Cyberpunk, sont deux décisions de siège

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ `CP-3` et `CP-4` de la feuille de route, réponse « *Deux décisions de siège* » à la question de cadrage de E8) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md`

## Contexte

Le règlement de Cyberpunk TCG fait **choisir** au joueur tiré au sort s'il joue premier ou second (`7.5.2`) et donne à
chaque joueur un mulligan, celui qui commence se déclarant le premier (`7.9.2`).

## Décision

Le moteur s'arrête sur ces deux choix et les demande au siège, humain ou CPU. Le comportement par défaut d'un siège
CPU est un aveu nommé : il choisit de commencer, et il garde sa main.

## Conséquences

- **La graine tire le joueur qui choisit, jamais celui qui commence** : c'est la lecture de `7.5.1` puis `7.5.2`.
- **Chaque réponse est une ligne `session_decisions`**, avec ses alternatives ; pour un siège CPU, `decided_by` nomme
  la politique qui a répondu.
- **Le comportement par défaut s'appelle `baseline`** : un profil complet (ADR 0087) dont les deux premières
  politiques sont `go_first` et `keep_hand` ; chaque palier y ajoute celles de ses demandes.
- **Ce que vaut une politique de mulligan se mesure** (ADR 0065) : aucune task du palier A ne décide d'un seuil.

## Corps

Voir `docs/tasks/cyberpunk/ROADMAP.md`, ⚖️ `CP-3` et `CP-4`.

## Origine

Réponse de Raulnet à la question de cadrage du 2026-12-08, sans texte antérieur à recopier.

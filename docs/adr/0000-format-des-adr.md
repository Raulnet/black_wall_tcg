# ADR 0000 — Format des ADR

**Date** : 2026-09-04
**Statut** : acceptée
**Décideur** : Raulnet (task-62, recadrage du 2026-09-03)
**Task** : `docs/tasks/task-62-alleger-le-contexte-auto-charge.md`

## Contexte

Ce fichier se décrit lui-même : c'est le premier ADR du dépôt, et sa forme est la forme de
tous les suivants. Avant la task-62, l'historique des décisions de conception (chaque
« ⚖️ tranché », chaque « décision Raulnet ») vivait mélangé à la doctrine courante dans les
fichiers `.agent/*.md` importés par `CLAUDE.md` à chaque tour — un poids mesuré à ≈ 168 000
tokens par appel d'outil, dont l'essentiel ne sert jamais la tâche en cours.

## Décision

Une décision de conception s'écrit désormais dans un fichier `docs/adr/NNNN-titre.md` — un
fichier par décision, numéroté chronologiquement par **date de décision** (`0001` = la plus
ancienne), quatre chiffres. Le corps est le texte d'origine **mot pour mot**, ancres
comprises ; seul l'en-tête est composé.

## Conséquences

- **En-tête** : `# ADR NNNN — Titre`, puis six champs — **Date** (celle de la décision, pas
  du déménagement), **Statut** (`acceptée` / `remplacée par ADR-…` / `écartée`),
  **Décideur** (Raulnet, ou « tranché par la règle N »), **Task** (le dossier qui l'a
  cadrée), **Contexte** (une phrase), **Décision** (une phrase), **Conséquences** (une
  phrase par conséquence nommée dans le corps) ;
- **Corps** : le texte d'origine, mot pour mot, ses ancres `<a id="...">` comprises —
  jamais réécrit, jamais résumé ;
- **Origine** : le fichier et l'ancre d'où le corps vient, avec le commit ;
- `docs/adr/README.md` est **généré** par `tools/docs/adr_index.py` (`make adr-index`),
  jamais tenu à la main — la stance de `tools/rules/` pour l'index du règlement ;
- réécrire ou résumer un corps d'ADR est **hors périmètre** de toute task de rangement : un
  ADR est une preuve, et une preuve reformulée n'en est plus une.

## Corps

*(ce fichier est l'unique ADR dont le corps EST la décision elle-même — les suivants
recopient un texte antérieur.)*

## Origine

Rédigé directement pour la task-62, sans texte antérieur à recopier.

# ADR 0183 — Les numéros du règlement One Piece s'écrivent à points

**Date** : 2026-11-14
**Statut** : acceptée
**Décideur** : Raulnet (« *On peut reformater les règles avec des . point ça marche aussi pas besoin de garder les -* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E0-reglement/1.1.3-les-numeros-du-reglement-s-ecrivent-a-points.md`

## Contexte

Les Règles complètes de One Piece Card Game numérotent à tirets (`1-2-1-1.`). Le markdown de la E0/1.1 recopiait
cette forme, le parseur (2.1) et l'extracteur de renvois (2.2) la lisaient. La 2.1 a relevé que tout ce qui sert un
règlement dans ce dépôt suppose des points : le calcul des ancêtres (`GameRuleRepository::findAncestors()`), les deux
routes de `/rules`, la recherche par numéro. Deux tasks (3.1, 5.1.1) étaient cadrées pour retirer cette supposition
du code commun, la première au risque de changer ce que Riftbound et Magic affichent.

## Décision

Le markdown du règlement One Piece écrit ses numéros **à points** (`1.2.1.1.`), en tête d'entrée comme dans les
renvois du texte. Le PDF officiel reste suivi tel quel ; le markdown est notre forme de travail, et un numéro y est
une adresse, pas une citation typographique.

## Conséquences

- Le convertisseur réécrit les numéros ; le texte, lui, ne change pas d'un mot. Les cinq numéros que le document
  imprime hors forme (`2-13`, `3-1-3`, `8-1-3-4` sans point final ; `8.4.`, `8.6.3.` déjà à points) sont tous rendus
  à la forme commune, et restent publiés comme anomalies du document.
- ⚖️ E0-7 (un `ruleIndex` canonique à tirets) n'a plus d'objet : le numéro imprimé dans le markdown et le
  `ruleIndex` sont la même chaîne.
- La 3.1 (les ancêtres lus du parent) et la 5.1.1 (un numéro à tirets s'adresse et s'affiche) sont **abandonnées** :
  le code commun n'a pas à changer pour ce jeu. Ce qui restait vrai de la 5.1.1 — `lang="en"` en dur, le fil d'Ariane
  d'une entrée sans titre, les liens de renvoi par une regex anglaise — devient la 5.1.2.
- Un numéro de règle One Piece cité dans le dépôt (fiches, docblocks, dictionnaires) s'écrit à points.
- Le faux ami `Version 1.2.1` a désormais la forme d'un numéro : il vit dans l'en-tête, jamais dans le texte d'une
  entrée, et l'extracteur de renvois le tient par un test.

## Corps

Voir la fiche 1.1.3.

## Origine

Conversation du 2026-11-14, pendant la E0/3.1 (arrêtée).

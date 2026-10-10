# ADR 0140 — La révision RUP5 du règlement est installée : ses décalages, ses disparues, trois mots-clefs déclarés

**Date** : 2026-10-10
**Statut** : acceptée
**Décideur** : Raulnet (la date de la source officielle, 2026-10-09 ; la task insérée entre la 212 et la 213 ; ⚖️
tranché d'avance — les mots-clefs sont *déclarés* ici et *interprétés* chacun dans sa task), appliqué par la task-216.
**Task** : `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`

## Contexte

Le dépôt suivait la révision `2026-07-16` du règlement Riftbound. Radiance imprime trois mots-clefs que cette révision
ne définit pas (`[Deploy]`, `[Disarm]`, `[Show Off]`) et un jeton qu'elle ne nomme pas (Bomb) ; 30 noms, 38
impressions, attendaient la révision suivante. Raulnet a déposé la révision **RUP5**, « dernière mise à jour : 9
octobre 2026 » selon la source officielle (l'en-tête du PDF dit encore 2026-06-18).

La révision **décale** le bloc des Game Actions (+1 de 386 à 445, +2 de 446 à 491, deux règles insérées : 446 *Copy*,
la couche Copy en 479.1) et des numéros épars (103, 108.4, 143.2, 191, 204.3, 323, 355.17, 805, 811). Ce dépôt cite
chaque règle par son numéro dans le code, les dictionnaires, les tests et la documentation : un décalage rend chaque
citation fausse sans qu'une ligne ne plante.

## Décision

1. **Le document suivi est la révision 2026-10-09**, reconvertie depuis le PDF par `make rules-convert`, avec deux
   retouches manuelles nommées (la date, ligne 3 ; la 490.2 que le convertisseur rendait en titre), puis une troisième
   (les sept sous-sections des 400 rétablies en titres, décision Raulnet du 2026-10-10).
   `game.rules_version` vaut `2026-10-09`.
2. **Toute citation vivante est renumérotée par une table de correspondance alignée sur le TEXTE** (818 numéros), et
   non sur les blocs du diff, qui n'apparie que des textes identiques : la table est publiée au dossier de la task-216
   (`#correspondance`). Les citations structurelles (code, dictionnaires, tests) l'ont été famille par famille.
3. **L'historique ne bouge pas** : les dossiers de task et les ADR gardent les numéros de 2026-07-16 sous une note datée
   qui renvoie à la table.
4. **Cinq règles disparaissent**, et chaque citation est redirigée vers la règle qui porte aujourd'hui ce qu'elle disait :
   323.4 (les déclenchements de mort, étape « 3a » du Cleanup) → **808.1.d.2**, qui l'exigeait déjà ; 323.9.a → **323.9** ;
   464.2.d (« *The Attacker gains Focus* ») → **466.2.c.1.a** ; 477.1.a.1 (la Might posée dans la couche Trait) →
   **479.2.a** ; 751.1 → **753**, qui dit le contraire. Le comportement du moteur ne change pas dans cette décision —
   mesuré : Lux / Garen identique graine par graine ; ce que les textes changés demandent est cadré à part (task-217).
5. **Deploy (830), Disarm (831) et Show Off (832) sont DÉCLARÉS** — `KeywordDictionary.json` 1.2, `KeywordId` du
   schéma CardAst 2.182 — avec leur numéro et leur forme, **sans mécanique** : le compilateur les refuse nommément
   (`unsupported_keyword:{id}`). Le jeton Bomb (187.12) entre au vocabulaire des tags. Interpréter chaque mot-clef est
   une task, dans l'ordre Deploy, Disarm, Show Off.

## Conséquences

- `make rules-check` tient le dépôt contre la révision 2026-10-09 ; les citations vers un numéro inexistant hors de
  l'historique sont celles qui l'étaient déjà avant elle.
- Sept sous-sections des 400 ne sont plus des titres dans le PDF converti ; Raulnet a tranché (2026-10-10) de les
  rétablir à la main dans la forme de la révision précédente — 45 sections, 35 actions à l'index (task-216,
  `#sept-sections`).
- Les étiquettes de règle écrites en dur dans le JS gardent l'ancienne numérotation : une remontée d'écran
  (`plateau.md#les-etiquettes-de-regle-en-dur`) ; les cinq assertions e2e qui attendaient l'ancien identifiant servi
  sont corrigées.
- Le PDF suivi est celui de RUP5 ; la révision 2026-07-16 (`.pdf` et `.md`) est gardée dans `document/history/`.
- Une prochaine révision se traite de la même façon : l'alignement par texte est ce qui rend la table complète.

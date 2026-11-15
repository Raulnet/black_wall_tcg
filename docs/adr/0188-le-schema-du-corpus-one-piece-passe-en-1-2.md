# ADR 0188 — Le schéma du corpus One Piece passe en 1.2

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, sur la mesure de la E1/4.1, ⚖️ E1-15, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui laisse les ⚖️ d'étape à leur recommandation — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/2.1.3-le-normaliseur-tient-le-corpus-entier.md`

## Contexte

Le schéma 1.1 du corpus normalisé (`src/Plugin/OnePieceCardGame/Resources/Schema/Cards.schema.json`,
[ADR 0186](0186-le-schema-du-corpus-one-piece-passe-en-1-1.md)) a été écrit sur un Set, OP-16. Sur les 39 Sets de la
liste officielle (mesure de la 4.1), le normaliseur refusait 795 cartes et son résultat échouait au schéma :

- 561 refus parce que le Set d'une impression se retrouvait par son libellé imprimé `extension`, qui ne se rapproche
  pas toujours d'une option du sélecteur — le brut 1.1 ([ADR 0187](0187-le-brut-one-piece-passe-en-1-1.md)) porte
  désormais la série qui a servi chaque impression ;
- 233 refus sur des identifiants `_r1`, `_r2` que le schéma et le normaliseur ne connaissaient pas ;
- un coût imprimé en chiffre pleine chasse (`１`, `OP13-058`) ;
- un déclenchement imprimé `[Déclenchement] :` avec une espace insécable et un deux-points (`OP09-062`), que le
  motif `^\[Déclenchement\] ` refusait.

## Décision

Le schéma passe en **1.2** :

- **le Set d'une impression est la série qui l'a SERVIE** (⚖️ E1-15) ; le Set d'une carte reste celui de son
  impression de base. Quand une même impression est servie par plusieurs séries, une seule est retenue : la plus
  petite dont le code nomme le préfixe du numéro (`OP-16` pour `OP16-…`, l'une ou l'autre moitié de `OP15-EB04`),
  sinon la plus petite. Le champ `set` d'une impression ne change pas de forme, seulement de source ;
- **une impression porte `extension`** (requis, chaîne non vide), le libellé de produit qu'elle imprime, tel
  qu'imprimé : il ne rattache plus rien ;
- **l'identifiant d'une impression prend le suffixe `_pN` (parallèle) ou `_rN` (réimpression)** ; le lien
  `base` ↔ identifiant suit (`base: false` ⇔ `_[pr][0-9]+$`). Une réimpression se rattache à son numéro comme une
  parallèle ; une réimpression qui imprime une caractéristique différente de sa base n'est PAS rattachée — sa carte
  est refusée par nom, faute de décision ; un numéro qui n'a qu'une réimpression reste une base absente, jamais
  promue ;
- **le déclenchement exige l'intitulé `[Déclenchement]` en tête** (`^\[Déclenchement\]`), pas l'espace qui le suit ;
  le texte reste tel qu'imprimé.

Ce que le normaliseur change sans que le schéma bouge : un chiffre pleine chasse est ramené à sa forme ASCII avant
la lecture d'un entier (puissance, coût, Vie, Contre) ; le brut garde la valeur imprimée.

## Conséquences

- **Le corpus suivi est écrit** (`src/Plugin/OnePieceCardGame/Cards/cards.json`, `cards.normalized.json`) : 1 616
  cartes, 2 326 impressions rattachées ; il valide la 1.2 (validateur des tests et `jsonschema` 4.19.2, zéro erreur).
- **Restent 31 refus, tous d'une raison** : une réimpression qui diverge de sa base (texte surtout : `−` pour `-`,
  espace insécable ôtée, « perd » devenu « reçoit », un déclenchement passé dans le texte). Ce n'est pas tranché ici.
- **L'importeur (E1/3.1) ne lit que la 1.2** : sa garde de version change, et c'est sa seule ligne de code qui change
  — `extension` sur une impression n'est pas lue (l'importeur ne lit des impressions que celle de base, son Set, sa
  rareté et son image).
- **Ce qu'un document 1.1 signifie** : seule la fixture `tests/Plugin/OnePieceCardGame/Fixtures/cards.normalized.sample.json`
  en existait ; elle est réécrite en 1.2 (version, et l'`extension` de ses dix impressions). Aucun corpus 1.1 n'a été
  suivi ni importé.

## Corps

**E1-15 — La série fait foi pour le Set d'une impression** (mesure de la 4.1 : 561 refus sur le libellé
`extension`), tranché sur recommandation, 2.1.2 et 2.1.3.

## Origine

`docs/tasks/one-piece/E1-corpus-et-mots-clefs/README.md`, ⚖️ E1-15, au commit `3b8f618e` — recopié mot pour mot ;
le livrable de la fiche 2.1.3 au même commit : « `Cards.schema.json` passe en **1.2** (suffixe d'impression `_p` ou
`_r`, `extension` sur l'impression, motif du déclenchement) ».

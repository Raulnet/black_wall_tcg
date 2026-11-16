# ADR 0209 — Les dictionnaires du compilateur One Piece nomment sans forme imprimée, et se réfèrent aux mots-clefs par leur rôle

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/1.3 (« ne duplique pas `keywords.json` […] choisis le plus simple et dis pourquoi ») — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/1.3-les-dictionnaires-fermes-du-compilateur.md`

## Contexte

Le compilateur du texte anglais (E4, [ADR 0207](0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md))
a besoin de listes fermées — fenêtres, restrictions, verbes, parties du sélecteur, zones, états, durées,
modificateurs. Une partie de ce vocabulaire est déjà définie par `keywords.json` (schéma 1.1) : les fenêtres entre
crochets (`[On Play]`), les conditions de validité (`[Your Turn]`), les verbes `K.O.` et `trash`, le coût
`DON!! −X`. Deux formes anglaises y manquaient (`[Rush: Character]`, `[Unblockable]`).

## Décision

- `Keywords.schema.json` passe en **1.2** : chaque entrée porte `role` — `automatic_window`, `activation_window`,
  `validity_condition`, `effect_keyword`, `cost`, `instruction` — et `roleRule`, la règle qui l'y range (8.1.3.1.1,
  8.1.3.2.1, 8.3.2.3 à 8.3.2.5, 10.1.N.1, 8.3.1.6, 10.2.1.2, 10.2.14.1…). `rush_character` et `unblockable` reçoivent
  leur forme anglaise, chacune avec sa carte témoin (EB04-011, OP16-032).
- **Un champ et non un dictionnaire de plus**, parce que c'est le plus simple : un mot-clef a exactement un rôle,
  son entrée existe déjà, et un dictionnaire des fenêtres qui listerait des identifiants de `keywords.json` serait une
  seconde liste à tenir d'accord avec la première. Les fenêtres que le texte écrit **sans** crochets (« When … »,
  « at the end of this turn ») n'ont pas d'entrée de mot-clef : elles vivent dans `windows.json`.
- Les dictionnaires du compilateur (`Resources/Dictionary/`, un schéma chacun) **nomment** un élément et disent ce
  qu'il fait en une phrase ; ils ne portent **aucune forme imprimée** (c'est le lexique, E4/1.4). Ce que
  `keywords.json` définit déjà y est une **référence** (`keywordReferences`, par identifiant), jamais une seconde
  entrée : un identifiant n'est défini qu'une fois dans tout le plugin.
- Chaque entrée cite sa règle quand le règlement la définit, `null` sinon, et pointe vers les lignes du recensement
  qu'elle couvre (`evidence`, la clef normalisée de la ligne et ses comptes) : aucune entrée sans carte qui l'imprime.

## Conséquences

- Les lecteurs actuels de `keywords.json` (`/cards`, la fiche, l'extracteur, le garde `onepiece:keywords:discover`)
  ne lisent pas `role` ; ils reconnaissent désormais `[Rush: Character]` et `[Unblockable]` sur une carte anglaise.
- Le recensement (E4/0.2) range ces deux crochets comme mots-clefs ; sa sortie publiée est rejouée.
- Ce que les entrées couvrent du recensement se remesure par `tools/onepiece/ast/dictionary-coverage.php`, sur le
  cache anglais ; aucun test ne le lit.
- `end_of_opponents_turn` garde `english: null` : aucune carte anglaise n'imprime `[End of Your Opponent's Turn]`.

## Origine

Fiche 1.3 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.

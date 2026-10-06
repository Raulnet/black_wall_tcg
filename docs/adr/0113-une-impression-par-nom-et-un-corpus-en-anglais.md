# ADR 0113 — Une impression par nom, et un corpus en anglais

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : cadrage de la task-188 (T0 — « *une impression déterministe et nommée* ») ; ⚖️ n°1 (la galerie en
`en-us`) et ⚖️ n°2 (les noms suivent la source sauf faute et sauf identité) tranchés en A par Raulnet le 2026-10-06
**Task** : `docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md`

## Contexte

```
132.1.  Each card has a name that identifies it uniquely.
132.3.  Cards that are printed in different languages but represent the same card are considered to have the same
        name for the purposes of deckbuilding and gameplay.
132.4.  Some cards have both a short name and a subtitle. For all purposes, including rules and deckbuilding, such a
        card's name is "[Short Name], [Subtitle]".
```

Une liste de deck nomme des CARTES ; le corpus porte des IMPRESSIONS (alternatives, étoilées, réimpressions d'un
Set à l'autre). Par les 132.1 et 132.3, deux impressions d'un nom sont la même carte : laquelle une liste reçoit n'est
pas une question de règle. Mais un identifiant d'instance (`p0:ven-r05:4`) et un artefact CardAst sont par
impression, et les actions d'une partie rejouée (la 303) les nomment. `riftbound:decks:import` départageait deux
impressions sans numéro de collection (`VEN-R05`) par leur identifiant : Radiance réimprimant les runes sous les mêmes
codes (`RAD-R05`), `rad-r05` passait devant `ven-r05` et un `make db` aurait donné une autre rune à chaque deck, en
silence.

Le fichier suivi mêlait deux langues : types et raretés en français, Sets et domaines en anglais, et un tag traduit
(« Maître Yi ») qu'aucun texte de carte ne peut désigner.

## Décision

**Une impression par nom, et elle ne change pas quand un Set entre** (`RiftboundDeckCardResolver`
`#une-impression-par-nom`) : non-showcase, puis non-variante, puis le plus petit numéro de collection, puis le **Set
le plus ancien** (`SETS_BY_RELEASE`, un Set non listé se range après tous), puis l'identifiant. Aucune résolution ne
bouge sur le corpus suivi avant Radiance ; une impression qui change malgré tout (une réimpression sous un numéro plus
bas, une rareté réécrite par la source) est **rapportée** par `riftbound:decks:import` (`printingsChanged`), jamais
tue.

**Le corpus se lit en `en-us`**, la langue du règlement : `riftbound:cards:fetch` lit cette galerie par défaut, les
libellés suivis passent en anglais, et les noms suivent la source (« Master Yi, Honed », « Recruit », « Corinna
Veraza ») **sauf faute** — « Sky Cruiser », corrigé par une table nommée du normaliseur clefée par l'id et la faute —
**et sauf identité** : une Legend de démarrage garde « nom - Starter », recomposé depuis son `subtitle`.

## Conséquences

- Le « Set le plus ancien » est une **donnée**, pas une règle : le runbook d'ingestion d'un Set l'ajoute à
  `SETS_BY_RELEASE`, et un test rougit tant qu'un Set du corpus n'y est pas.
- Ce qui reste ouvert est nommé : une réimpression sous un numéro de collection plus bas prend le nom. Le rapport
  d'import le dit ; une base reconstruite de zéro n'a pas de ligne antérieure à comparer.
- L'écran affiche les libellés en anglais (« Unit », « Colorless », « Master Yi ») : un libellé est un texte de
  source, jamais une clef — le code lit les `id`.
- Aucun schéma d'état, aucune version de CardAst.

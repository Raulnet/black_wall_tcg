# ADR 0603 — CardAst Cyberpunk 1.6 — l'antécédent d'un pronom, le côté de la cible d'une attaque, le « all » de « all other »

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, par l'[ADR 0602](0602-le-compilateur-cyberpunk-apprend-les-formes-non-lues-aucune-carte-ne-reste-incomplete.md) — rédigé par l'agent, relu par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.8-le-compilateur-apprend-les-renvois.md`

## Contexte

L'ADR 0602 demande que le compilateur du texte anglais de Cyberpunk TCG apprenne les formes que l'analyse de deck et
l'index d'interactions listent comme non lues, et qu'aucune carte ne reste incomplète. Le CardAst 1.5 gardait trois
manques :

- **un pronom n'était pas résolu** : « it », « its », « that Unit », « them », « they », « their » restaient des `ref`
  sans désignation (`document/ast/README.md`, « Un renvoi n'est pas résolu ») ; l'index d'interactions en nommait 11
  entrées `unresolved_reference` sur 7 cartes, l'analyse 4 lectures `reads_a_gig_designated_by_reference` sur 3 ;
- **la cible d'une attaque ou d'un combat sans côté imprimé** (« can attack ready Units with {Blocker} », « wins all
  fights against CORPO Units ») ne disait pas qu'elle est rivale, alors que la règle le fixe : une cible d'attaque est
  une Unit rivale ou une zone de Gigs rivale (9.3.2.1, 9.3.2.2), l'Unit qu'on combat est l'Unit qui défend (9.16,
  9.4.4) ; la FAQ le lit ainsi (Q133, Q277) — 2 entrées `opposing_side_unstated` sur 2 cartes ;
- **« all other Units »** était compilé `quantifier: other`, le « all » imprimé perdu.

## Décision

**CardAst 1.6** :

- un pronom (`ref` `it`, `its`, `that`, `them`, `they`, `their`) porte **`antecedent`** : le groupe nominal le plus
  proche qui le précède dans sa ligne, dans l'ordre de lecture, et qui lui convient — même nombre (« it » une carte ou
  un Gig, « them » plusieurs, « they » / « their » plusieurs ou un joueur), un type compatible avec ce que la phrase lit
  du pronom (ses propres types, l'objet de sa condition `is` / `becomes`, la propriété lue, ce qu'il possède, le verbe
  dont il est la cible), une carte, un Gig ou un joueur, jamais « you », jamais le groupe qui le contient, et pour
  « that » jamais « this ». L'antécédent dit son chemin (`at`), le champ qui le porte (`role`), le verbe de
  l'instruction ou de l'événement qui le porte (`verbs`) et recopie son identité (`ref: this`, `designates`,
  `quantifier`, `count`, `allegiance`, `owner`, `players`, `types`) ; « Trash N » (11.10.2) désigne ses N cartes. Un
  pronom qu'aucun groupe ne satisfait ne porte rien ;
- la cible d'une attaque ou d'un combat sans côté, joueur, propriétaire ni renvoi porte **`allegianceByRule`** :
  `{allegiance: rival, rule: 9.3.2.1, faq: Q277}` pour `attack`, `{allegiance: rival, rule: 9.16, faq: Q133}` pour
  `fight`, `win_fight`, `lose_fight` ; `allegiance` reste ce qui est imprimé ;
- « other » devient le champ **`other: true`** d'une cible, et sort des quantificateurs : « all other Units » est
  `quantifier: all, other: true`, « Other friendly Units » `other: true` sans quantificateur, comme tout pluriel nu.

## Conséquences

- Les 154 artefacts changent de `schemaVersion` ; 44 changent au-delà, et chaque changement est un champ ajouté (sauf
  les deux cartes de « other ») — le diff carte par carte est dans la fiche de la task (`## Mesures`).
- Les lecteurs lisent ces champs : le côté d'un pronom est celui de son antécédent, `allegianceByRule` est rival
  (`CyberpunkNodeSide`) ; le Gig d'un pronom se lit sur son antécédent (`CyberpunkDesignatedGig`). L'index
  d'interactions ne liste plus aucune entrée `unread` ; la raison `reads_a_gig_designated_by_reference` ne reste que
  pour un pronom sans antécédent, et le corpus n'en porte aucun.
- La version d'algorithme de l'analyse Cyberpunk porte le schéma : `1.2+cardast-1.6`.
- Les facettes de l'import (`ast_keywords`, `ast_genres`, `ast_verbs`) ne bougent pour aucune carte.

## Corps

*(décision de schéma prise par la task sur la demande de l'ADR 0602 : les sections « Décision » et « Conséquences »
sont le corps.)*

## Origine

Rédigé directement le 2026-12-06, sans texte antérieur à recopier.

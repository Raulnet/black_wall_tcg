# ADR 0236 — Le lexique du compilateur One Piece 1.16 : « removed » est un participe, et deux familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.10-op-07.md`

## Contexte

La E4/5.1.10 mène `OP-07` à zéro reste `unnamed`. Sa forme la plus portée tient dans le schéma 1.8 : « This effect can
be activated when a Character **is removed from the field by your effect** » (`OP07-038` ; dix cartes du corpus
impriment « is removed from … » dans une fenêtre). `ConditionReader` lit l'événement subi d'une fenêtre après `is`
quand le verbe est un **participe passé** — une forme repliée `past_participle` (« K.O.'d », « placed ») —, et la forme
« removed » de `instructions:leave` (lexique 1.7, ADR 0219) n'en est pas une : le repli `past_participle` relie une
forme à une forme de BASE imprimée de la même entrée, et aucune carte n'imprime « remove ». L'inventer pour la replier
serait une forme sans carte (⚖️ E4-7). Deux autres restes d'`OP-07` n'ont pas de famille au registre : une anaphore au
pluriel qui reprend deux sélections (« The selected cards », `OP07-059`) et une quantité distribuée sur deux groupes
(« up to 1 each of your opponent's Leader and Character cards », `OP07-075`). La règle 3 du découpage veut qu'un
contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**Une forme d'une entrée de `instructions` peut porter `participle: true`** : elle est le participe passé d'un verbe
dont aucune carte n'imprime l'impératif, et se lit comme une forme repliée `past_participle`, sans forme de base. La
seule à le porter est « removed » (`leave`, 4.11 « Quitter »). `fold` et `of` gardent leur sens : un repli vers une
forme IMPRIMÉE.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.16, `card-ledger.json` et `CardLedger.schema.json` en 1.8** :
deux familles entrent, chacune avec sa carte et ce qui la débloquerait — `plural_anaphora` (`OP07-059` : `refersTo` nomme
un nœud ; une liste est proposée pour la montée 1.9, la recopie de l'instruction est l'autre voie) et `each_of_groups`
(`OP07-075` : une instruction par groupe, la quantité recopiée, une représentation à décider).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : aucune carte ne recule dans le registre ; `OP-07` passe à zéro `unnamed`. « is removed from
  … » fait passer neuf cartes à `treated`, dont huit hors d'`OP-07` ; aucune carte des listes de deck ne change
  d'artefact. Les mesures sont dans la fiche E4/5.1.10.
- `instruction.md`, `lexicon.md`, `assembler.md` et `op-07.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.10, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.10-op-07.md`, section « Livrée ».

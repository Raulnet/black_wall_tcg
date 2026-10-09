# ADR 0003 — Le retrait de `legalActions`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-20
**Statut** : acceptée
**Décideur** : Raulnet (⚖️, sous-tranche 5.5 de la task-19)
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

`GET /state` servait la liste entière des actions offertes, et le navigateur y puisait l'identifiant du geste qu'il envoyait.

## Décision

La clef est retirée de la réponse — absente, ni `null` ni `[]` — et le front COMPOSE l'identifiant qu'il envoie.

## Conséquences

- `POST /action` vérifie l'appartenance à l'offre, donc rien ne devient « accepté parce que bien formé ».
- L'offre reste, avec trois lecteurs : `unplayable`, la validation, et les `alternatives` du journal.
- Un seul genre d'attente y a perdu sa porte humaine — `target` (355.8) —, rendue par la tranche 7a via `awaiting.detail`.

## Corps

> **⚠️ `legalActions` N'EST PLUS SERVI depuis le 2026-08-20** (⚖️ Raulnet, sous-tranche 5.5 de la
> task-19), et chaque fois que ce fichier écrit « X est dans `legalActions` », il faut lire « X est
> dans l'**offre du moteur** ». La clef est **absente** de la réponse de `GET /state` — ni `null`,
> ni `[]` — et le front **compose** l'identifiant du geste qu'il envoie ; `POST /action` en vérifie
> l'appartenance à cette même offre, donc rien ne devient « accepté parce que bien formé »
> (`.agent/routing.md`).
>
> **L'offre, elle, est intacte** : elle nourrit `unplayable` par carte, la validation ci-dessus et
> les `alternatives` du journal, et c'est toujours la liste unique que `RiftboundSeatOffer`
> construit — donc une politique CPU et un joueur décident encore *de la même liste*
> (`MainPhaseView` `#masquage`).
>
> **Un seul genre d'attente y a perdu sa porte humaine**, et c'est nommé : `target` (355.8), dont
> les `target:{rang}:{instance}` ne vivaient QUE là — un rang n'est pas composable sans connaître
> l'instruction pendante. La tranche 7 les servira par `awaiting.detail`, la forme que le
> `{energy, power}` de la 444 a installée. Le chemin CPU est indemne.
>
> **C'EST FAIT — tranche 7a, 2026-08-22.** `awaiting.detail` porte `{stepIndex, source, candidates}`
> sous `kind: target` (⚖️ n°1 de la tranche 7, forme pleine), et le front compose
> `target:{stepIndex}:{instance}` depuis le rang qu'on lui sert. Ce n'est **pas** un retour de la
> liste globale : aucune candidate ne porte d'identifiant d'action, l'offre reste vérifiée par
> `POST /action`, et le `detail` est une **projection** de la même énumération
> (`RiftboundTargetActions` `#candidates`). L'écart de deux jours a existé et il est daté ici plutôt
> qu'effacé.

## Origine

`.agent/moteur.md` (lignes 56–79), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.

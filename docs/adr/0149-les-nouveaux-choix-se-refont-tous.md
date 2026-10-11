# ADR 0149 — Les nouveaux choix se refont TOUS : « garder » disparaît, aucun choix légal nie l'instruction

**Date** : 2026-10-11
**Statut** : acceptée
**Décideur** : Raulnet, deux ⚖️ tranchés en option A au lancement de la task-226 ; et la règle elle-même (753, 754 de la
révision 2026-10-09, RUP5) pour ce qu'elle impose sans alternative.
**Task** : `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`

## Contexte

La 753 de la révision 2026-07-16 laissait refaire « *any subset of the possible choices* » ; celle de RUP5 dit le
contraire, et la 753.2 donne une issue à l'absence de choix légal :

```
753.   When making new choices in this way, a player must choose to remake all choices made for a chain item, even
       if they choose to make the same choice that was previously made.
753.2. A player may not choose to make new choices for a chain item if there aren't legal choices that they could
       make in this way. In such a case, the instruction to make new choices is negated.
754.   If, as a result of new choices, the chain item targets a Game Object, even if it previously targeted the same
       Game Object, any Targeting Effects of that Game Object will trigger as appropriate.
```

Le moteur (task-162, task-175) offrait `target:{rang}:keep` à chaque rang, gardait sans question un rang sans autre
candidate, et ne criait `chosen` que sur une cible nouvelle.

## Décision

- **753** : tout se refait — le mode, puis chaque rang. La réponse `target:{rang}:keep` n'est plus offerte (⚖️ n°2 en
  A) : l'ancienne cible est une candidate comme une autre, et la rechoisir est un choix de cible. Une réponse unique est
  prise d'office (355.10.d.2).
- **753.2** : quand un rang (ou le mode) n'a AUCUNE réponse légale, l'instruction de nouveaux choix ENTIÈRE est niée
  (⚖️ n°1 en A) — l'item reprend tous ses choix d'origine, ceux déjà refaits compris. Le lecteur rend une issue à trois
  valeurs (`NewChoicesSettlement` : `Asking`, `Made`, `Negated`).
- **754** : chaque cible des choix refaits crie `chosen`, la même comprise ; une instruction niée ne crie rien.

## Conséquences

- `AnswerVerb::Keep` reste, pour la 437.1.a, la 412.1 et la 355.13 (`predict:{rang}:keep`) ; `target:{rang}:keep` n'est
  plus un identifiant offert, et `RiftboundTargetActions::keepId()` disparaît.
- Aucun schéma d'état, aucun CardAst : les clefs `new_choices:{rang}` et `new_choices:{rang}:former` gardent leur forme ;
  la seconde sert désormais à reprendre les choix d'une instruction niée.
- L'écran garde un chemin mort (`answers.js` sait composer `target:{rang}:keep`) — remontée consignée dans `plateau.md`.
- Le « *may* » de « *You may make new choices* » n'a pas de réponse à lui : décliner (ne rien refaire, ne rien crier)
  n'est pas offert, écart nommé dans le dossier de la task.

## Corps

**⚖️ n°1 — la portée de la 753.2.** Un item à deux rangs dont UN seul n'a aucune cible légale : **A** — l'instruction
entière est niée, l'item garde tous ses choix (la règle parle de l'instruction, pas du rang) ; **B** — le rang sans choix
est gardé, les autres se refont. **Recommandation A.**

**⚖️ n°2 — « garder » comme synonyme.** **A** — la réponse `keep` disparaît de l'arrêt `new_choices` : rechoisir
l'ancienne cible est un choix de cible comme un autre, et c'est ce qui fait crier la 754 ; **B** — `keep` reste offerte
et vaut « la même », avec le cri. **Recommandation A** : un synonyme est une seconde manière d'écrire la même ligne de
journal, et ce dépôt n'en veut pas.

**Les deux ⚖️ sont TRANCHÉS par Raulnet le 2026-10-11, au lancement, en option A** : l'instruction entière est niée
quand un rang n'a aucune cible légale (n°1) ; la réponse `keep` disparaît de l'arrêt `new_choices` (n°2).

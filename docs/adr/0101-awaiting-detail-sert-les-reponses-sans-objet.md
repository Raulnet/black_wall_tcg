# ADR 0101 — `awaiting.detail` sert les réponses sans objet, jamais leur identifiant

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-30
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°1 et n°2 de la task-172 tranchés d'avance (« *un panneau générique d'abord* » ; « *servir
les verbes offerts* »)
**Task** : `docs/tasks/task-172-le-panneau-des-reponses.md`

## Contexte

`legalActions` n'est plus servi ([ADR 0003](0003-le-retrait-de-legalactions.md)) et l'écran compose ses
identifiants. Plusieurs réponses ne désignent aucun objet — garder, s'arrêter, payer, accepter, décliner, un
montant — et plusieurs ne sont offertes que **parfois** : `predict:{rang}:keep` sur un « *You may play one* » et pas
sur un « *Put 1 into your hand* » (436.1.a), `replace:accept:` seulement si le pool couvre (371.2.a),
`basecost:pay:` seulement si le pool couvre (383.3.a). L'écran ne pouvait ni les dessiner en dur ni les deviner, et
un joueur humain qui rencontrait une de ces questions restait devant sans geste.

## Décision

`awaiting.detail` gagne un champ **`answers`** : la liste, en **vocabulaire fermé** (`AnswerVerb` — `keep`, `done`,
`pay`, `accept`, `decline`, `amount`), des réponses sans objet **réellement offertes** au siège attendu pour cette
attente, plus **`amount: {min, max}`** quand un montant est offert (204.3.b).

```json
{ "kind": "choice", "rule": "371.2.a",
  "detail": { "replacement": { "…": "…" }, "answers": ["accept", "decline"] } }
```

## Conséquences

- **l'ADR 0003 tient** : aucun identifiant n'est servi, le navigateur compose toujours (`replace:accept:{instance}`)
  depuis le verbe et ce que le `detail` porte déjà ;
- **c'est la doctrine existante, pas une exception** : `awaiting.detail` énumère déjà des modes, des cases et des
  joueurs ; un verbe offert dit ce que l'attente peut entendre, il ne compose aucune réponse pour le joueur ;
- **une clef absente dit « aucune réponse sans objet »**, jamais `[]` ; elle est aussi absente pour le siège qui
  n'est pas attendu (« pas ta question ») ;
- **une offre doit être vraie** : `answers` est projeté de la liste que `POST /action` valide et que le journal
  consigne (`RiftboundApplySessionAction::answers()`), jamais recalculé à côté ;
- **un montant n'est pas une liste** : `rescost:amount:{X}:{source}` donne UN verbe `amount` et une borne ;
- **les modes, les cases, les joueurs et la répartition n'ont pas de verbe** : leur `detail` les énumère déjà ;
- **aucun schéma d'état ne monte** : `answers` est une projection, dérivée de l'offre à chaque lecture.

## Corps

*(rédigé pour la task-172 : le ⚖️ n°2 de son dossier est la décision elle-même.)*

> `awaiting.detail` gagne donc un champ **`answers`** : la liste, en **vocabulaire fermé**, des réponses sans objet
> **réellement offertes** à ce siège pour cette attente.
>
> - **l'ADR 0003 tient** : aucun identifiant n'est servi, l'écran compose toujours (`replace:accept:{instance}`) à
>   partir du verbe et de ce que le `detail` porte déjà ;
> - **c'est la doctrine existante, pas une exception** : `awaiting.detail` énumère déjà des modes, des cases et des
>   joueurs. Un verbe offert dit ce que l'attente **peut entendre**, il ne compose aucune réponse pour le joueur — la
>   ligne que `.agent/routing.md` trace entre désigner et payer ;
> - **un verbe absent n'est pas dessiné**, et une clef `answers` **absente** dit « cette attente n'a aucune réponse
>   sans objet » — jamais `[]` par défaut (une absence et un vide ne disent pas la même chose) ;
> - **une offre doit être vraie** : `answers` est produit par le **même** site que l'offre que `POST /action` valide,
>   jamais recalculé à côté (« un champ ne se calcule jamais deux fois ») ;
> - **un montant n'est pas une liste** : `rescost:amount:{X}` sert `amount: {min, max}`, pas N verbes.

## Origine

`docs/tasks/task-172-le-panneau-des-reponses.md`, § « ⚖️ n°2 — le contrat », cadré au commit `ea9f5c08`.

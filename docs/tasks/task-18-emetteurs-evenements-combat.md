# Task 18 — Les émetteurs des événements de combat

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**En file (Raulnet, 2026-08-16 soir) — derrière la task-17.** Pur moteur.

## Le fait

La task-06 a créé les FAITS (les désignations Attacker/Defender assignées par la 323.2, les
Conquers, les Moves) sans écrire les ÉMETTEURS d'événements correspondants. Résultat mesuré :
**136 cartes refusées sous `unemitted_event`** — `conquered` ×30, `move_completed` ×19 (côté
écouteurs), `gains_attacker_designation` ×16, `gains_defender_designation` ×9, etc. Cas
motivant, trouvé par Raulnet en partie : `Overzealous Fan` (« *When I defend…* ») — injouable
parce que rien n'émet « je deviens défenseur », alors que le Cleanup l'assigne déjà.

## Ce que la task fait

Émettre les événements depuis les faits existants — la même mécanique que `PlayCard::begin()`
(353) et `ScoreHolds` (469.2) : `EmittedEvent` + la file transitoire de `Boardgame`, jamais
sérialisée. Les sites sont les producteurs de faits : la 323.2 (désignations), le Scoring
(Conquer), `StandardMove` (le Move côté écouteurs — vérifier ce qui est déjà émis par la
319.8 et ce qui manque aux triggers). Chaque événement avec sa règle, vérifiée au grep.

> **La mesure de départ a bougé le 2026-08-16, et une partie du travail a changé de sens.** La
> décision « le grain d'un refus est l'action » (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`) a ramené
> `unemitted_event` de **136 à 103 cartes** : 26 sont devenues exécutables parce que leur
> déclencheur est **inerte** dans ce moteur, et 7 ont changé pour un motif plus profond. Le cas
> motivant, lui, n'a pas bougé — `Overzealous Fan` est un cas 3 (« *When I defend* » : la
> désignation vient de l'attaque adverse, il n'y a aucune action à retenir), et c'est exactement
> ce que cette task doit débloquer.
>
> **Ce que la task-18 doit re-mesurer, et pas seulement mesurer.** Un émetteur neuf **referme** des
> cartes que l'inertie avait ouvertes : `riftbound:effects:coverage` compte désormais les
> déclencheurs neutralisés dans une section à part (`no_producer` 18, `own_standard_move` 8), et
> chacun de ces verdicts est daté du moteur qui le porte (`UnemittedEvent` `#date`). Deux
> conséquences concrètes :
>
> - **écrire l'émetteur de `move_completed` referme le cas 2 en entier** : les 8 unités « *When I
>   move* » redeviennent refusées si leur effet n'est pas exécutable, et le refus nommé
>   `RefusalCode::ListenerEventUnemitted` **doit disparaître avec son dernier site** (le contrat de
>   `RefusalCodeTest` : pas de code sans site). `Traveling Merchant` en est le témoin ;
> - **la liste jouable RACCOURCIT**, et `RiftboundPlayableCardsTest` rougira : c'est le
>   comportement voulu, à mesurer et à écrire, jamais à contourner.

## Réserve honnête

L'émetteur est nécessaire, pas toujours suffisant : l'effet de la carte doit AUSSI être
exécutable (`Overzealous Fan` enchaîne un choix optionnel + un kill de soi + un move ciblé —
elle touchera peut-être `choose`/ciblage ensuite). La mesure avant/après d'`effects:coverage`
dit ce qui s'ouvre réellement ; les cartes qui restent refusées changent de motif, jamais ne
disparaissent en silence.

## Critères

- `effects:coverage` avant/après par motif **et par cas d'inertie** ; la liste jouable ne gagne
  que des cartes dont l'effet complet est exécutable, et **perd** celles dont l'inertie tombe.
- Un scénario rejouable où un événement de combat déclenche réellement une capacité en partie.
- `make test`/`stan`/`cs` verts ; roadmap et doc à jour dans le même geste.

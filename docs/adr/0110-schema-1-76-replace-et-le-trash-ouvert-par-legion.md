# ADR 0110 — Schéma 1.76 — Replace, et le Trash ouvert par une Legion Ability

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-05
**Statut** : acceptée
**Décideur** : cadrage de la task-179 (plan 29), ⚖️ n°1 tranché en A (consigne de Raulnet pour le plan : « *⚖️ en A* ») : écrire la 438 entière, avec `Green Father` comme producteur du jeton `Brush` ; « *UN numéro pour la task* »
**Task** : `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`

## Contexte

```
438.1.   Replacing is the act of Creating a token in the place of another card or token without playing it
         while inheriting all effects or statuses of the game object it replaced.
438.1.a. The replacing token is treated as the same Game Object as the card or token it replaced …
438.5.   The card or token that is Replaced is placed in Banishment.
438.5.a. While it resides in Banishment, it is considered to have been Replaced and not Banished.
438.7.b. To Swap Back, the token stops existing and the original card is returned to the space that the token
         just occupied, inheriting all current effects and statuses.
438.7.c. If there is nothing in Banishment to swap back to then this object can never swap back.
366.1.   Passive Abilities of cards in zones that are outside of the Board will self-describe their context.
         … Undying Legion … That passive ability only applies while that card is in the trash.
812.1.c. As long as a card different than the one with the Legion ability has been Finalized by you on the
         same turn then the Dependent Ability is Active on the card with Legion.
```

`Green Father` (« *When you conquer or hold, you may exhaust me to replace that battlefield with a Brush
battlefield token* ») et `Brush` (« *When you score here, you may replace this with the battlefield it replaced* »)
demandent qu'une carte du Bannissement SACHE qu'elle a été remplacée, et par quoi : rien d'autre ne dit, au Swap
Back, quelle carte revient à quelle place. `Undying Legion` (« *[Legion][>] You may play me from your trash for
[3][C]* ») est une carte jouée depuis le Trash pour un coût qui remplace l'imprimé, sans le bannissement que la
829.1.b.1 attache au seul `[Flow]`.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.75 à 1.76**, un seul numéro pour la task :

- **`replacedBy` sur une carte du Bannissement** (`CardInstance` `#remplace-par`) — l'instance du jeton qui l'a
  remplacée. Le jeton GARDE l'instance du remplacé (438.1.a, `Replace` `#le-meme-objet`), donc ce qui visait le
  lieu le vise encore et les effets sont hérités sans une ligne ; la carte remplacée part au Bannissement de son
  propriétaire sous une instance neuve, marquée. ABSENT quand `null`, effacé par tout changement de zone (124).
- **`chain.items[].alternateCost` gagne `legion`** (`AlternatePlayCost` `#legion`) — une valeur de plus dans un
  champ existant monte la version comme une clef de plus. `LeaveChain` ne la lit pas : elle ne bannit rien.

Un payload 1.75 se lit « ***rien n'a été remplacé, aucune carte jouée pour un coût de Legion*** », lecture
EXACTE : le compilateur refusait `replace`, `optional:replace` et `static:optional:alternate_cost:legion`. La
relecture **LÈVE** sur un `replacedBy` qui n'est pas un identifiant et sur un coût alternatif inconnu.

## Conséquences

- Seul un **Battlefield** se remplace : les quatre impressions du corpus qui écrivent la 438 remplacent un lieu ;
  tout autre objet ignore l'instruction (359.3.e.6). Le contrôle, Contested, les unités présentes et la Facedown
  Zone sont ceux du lieu (`Battlefield::withCard()`).
- Un jeton remplacé cesse d'exister (438.6) : un Brush remplacé par un autre Brush ne laisse rien à échanger.
- La politique CPU `declines_optional_costs` décline le « *you may exhaust me* » de `Green Father` : aucun siège
  CPU ne remplace jamais un lieu. C'est l'aveu de l'ADR 0065 — le mécanisme est livré, la décision viendra du plan.

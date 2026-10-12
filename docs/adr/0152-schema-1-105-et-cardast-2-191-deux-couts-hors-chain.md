# ADR 0152 — Schéma 1.105 et CardAst 2.191 — un Replacement payé par un Kill une fois par tour, un coût appliqué que le moteur paie

**Date** : 2026-10-12
**Statut** : acceptée
**Décideur** : la task-229 (troisième et dernière du plan 33), sur quatre ⚖️ tranchés par Raulnet au lancement — n°1 A,
n°2 B précisé, n°3 A, n°4 B (numérotation RUP5).
**Task** : `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`

## Contexte

```
371.1.       These Replacement Effects may only be applied to the specified number of events each turn.
371.2.a.     When an event the Replacement Effect could apply to occurs, the player who controls the Replacement
             Effect may choose to apply it to the event.
204.3.       Costs within Instructions: These Costs are part of the resolution of a spell or ability, and will take the
             form "[do X] to [do Y]."
204.4.b.     Applied Costs are paid as the Game Action is performed. They do not use the chain and cannot be reacted to.
204.4.c.     If a player can't pay or chooses not to pay the Applied Cost, they cannot perform the associated Game Action.
359.3.e.11.  Instructions that can be partially followed are followed as much as possible and negated otherwise.
```

Trois impressions de Radiance demandent deux coûts que la Chain ne voit pas : `Mordekaiser, Twice Slain` ×2 (« *Once
each turn, if I would die, you may kill a friendly unit to heal me, exhaust me, and recall me instead* ») se paie au
point d'interception d'une mort, par le Kill d'une unité que son contrôleur choisit ; `Gravity Field` (« *Opponents must
pay [1][A] to move one or more units to this battlefield* ») se paie pendant une Game Action, au Standard Move comme au
Move par effet. Deux choix survivent au pas qui les pose : l'unité tuée, et qu'un Move a payé.

## Décision

**CardAst 2.191** : `WouldInsteadEffectNode.useRestriction` (optionnel) — « *Once each turn* » sur un `would_instead` ;
le coût optionnel d'un `would_instead` peut être un `kill` (`CostClauseParser`) et son corps une liste « *<verbe> me|it* » ;
`AppliedCostNode.costs` (une liste, à la place de `cost`) et la phrase « *must pay <symboles> to move one or more units to
this battlefield* » à `perUnitBeyondFirst: false`, `simultaneous: false`.

**Schéma d'état 1.105**, deux clefs et une valeur :

- la décision `{applies, kills}` de `ReplacementChoices` — `applies` vaut `true` (371.2.a) ou la clef du Replacement
  retenu (372), `kills` l'instance de l'unité tuée ; une forme distincte par son type, jamais une chaîne à préfixe ;
- le fait `applied_cost_paid` d'`EventFacts` — la Location dont un Move a payé la taxe ; le déclencheur l'emporte sur la
  Chain, et un Move qu'il instruit vers ce même Battlefield est couvert (« *one or more units* », un paiement par cause) ;
- la valeur `applied_cost` de `ReplacementSite` — la question de la taxe d'un Move par effet, posée par le point d'entrée
  unique `StandardMove::byInstruction()` dans la file qui abandonne puis rejoue le pas (`#rejouer-le-pas`). Annoncée au
  dossier avant l'écriture (`#ecarts-annonces-229`) : aucune forme existante ne disait quelle sorte de question la file
  porte.

Rien d'autre ne monte : « *Once each turn* » passe par le registre du tour (`usedAbilities`, 1.69), la taxe et le coût de
Kill se recompilent de l'artefact.

**Les quatre ⚖️** : n°1 A — la population du Kill exclut la source et l'objet qui allait mourir (359.3.e.11, une offre
vraie) ; n°2 B précisé — chaque Move vers le Battlefield taxé paie, par Standard Move comme par effet, le payeur est le
siège qui CAUSE le Move (jamais le contrôleur de l'unité déplacée), un paiement par cause ; n°3 A — une unité par action,
la 144.3 reste écartée et deux Moves paient deux fois ; n°4 B — le CPU tue l'unité amie de plus faible Might
(`kills_weakest_friendly_unit`), et tape puis paie une taxe qu'il couvre (`pays_applied_cost_it_covers`).

## Conséquences

- Les trois impressions entrent ; Radiance n'a plus qu'une refusée (`Neeko, Blending In`, task-221).
- Une destination de Move peut porter un prix (`moves[].costs`), une question de Replacement peut servir plusieurs
  `accept`, et un paiement peut être demandé en pleine résolution : trois remontées d'écran consignées dans `plateau.md`.
- La couverture ne suit que le fait du Move payé : un déclencheur sur un autre fait (« *When I attack* ») repaie, nommé
  dans `StandardMove` `#ecarte`.

## Corps

Voir le dossier de la task, sections `## Livrée` (`#ecarts-229`) et `## Mesures`.

## Origine

`docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`, tranches T1 à T6.

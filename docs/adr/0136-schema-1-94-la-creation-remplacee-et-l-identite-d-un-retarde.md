# ADR 0136 — Schéma 1.94 — la création remplacée et l'identité d'un retardé

**Date** : 2026-10-09
**Statut** : acceptée
**Décideur** : la task-209 (plan 31, la dernière), sans ⚖️ — le cadrage annonçait « *un schéma d'état (le compte de
Replacement par tour, l'identité d'un retardé) et son ADR* », un seul numéro pour la task.
**Task** : `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md`

## Contexte

```
370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
371.1.   These Replacement Effects may only be applied to the specified number of events each turn.
371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the Replacement
         Effect may choose to apply it to the event.
371.2.b. If they do not, it has not been applied this turn.
374.     A Replacement Effect's controller is the player that controls the source of the Replacement Effect.
```

`Zilean, Time Mage` (unl-086-219) — « *Once each turn, if you would play a token unit while I'm at a battlefield,
you may play that token and an additional copy of it instead.* » — est un Replacement OPTIONNEL dont l'événement est
la CRÉATION d'un jeton (439). La question de Replacement de la task-160 (schéma 1.67) ne connaissait qu'un événement,
la mort, et se clefait par l'instance de l'objet qui allait mourir : un jeton qui n'existe pas encore n'a aucune
instance sur le plateau, et la relecture de la question (son coût, sa source) passait par cet objet.

## Décision

**Schéma d'état 1.94**, ce qu'un payload peut désormais PORTER :

- **la clef de question `site`** (`ReplacementSite`, `#deux-sites`) — `death` (absente : la lecture de 1.93) ou
  `token_creation` — et sa **`sourceInstanceId`** (374), la source que rien d'autre ne retrouverait. La question
  d'une création est clefée par l'identifiant que le jeton RECEVRA (`CreateToken::instanceIdFor()`), déterministe
  puisque le rang vient du plateau : le pas rejoué (`ReplacementChoices` `#rejouer-le-pas`) retrouve sa décision ;
- **l'application d'un Replacement au registre du tour** (371.1) — la liste `usedAbilities` de `TurnLedger`
  (377.2.b, task-199) porte désormais aussi « *ce Replacement a été appliqué* », sous la même clef
  `{source}#{rang}` : la valeur est de la même forme, ce qu'elle peut dire est nouveau. Décliner ne l'inscrit pas
  (371.2.b).

Un payload 1.93 se lit « ***toute question de Replacement portait sur une mort*** », lecture EXACTE : le compilateur
refusait `replacement:card_played`. La relecture **LÈVE** sur un site inconnu (`ReplacementSite::from()`).

## Conséquences

- `Zilean, Time Mage` entre. Le site est UN : `CreateToken::create()` (`#le-site-de-creation`), par lequel passe
  toute création d'un jeton par un effet (`EffectExecutor::createTokens()`).
- La politique CPU est nommée dans `Game/Decision/Replacement/` — `applies_token_copies`, un aveu
  (`AppliesTokenCopiesPolicy` `#laveu`) : rien à payer, donc « oui » ; aucune règle ne borne le Board.
- Aucune ligne de JS : la question est servie sous le genre `choice` existant, avec `replacement.site` dans son
  `detail`.

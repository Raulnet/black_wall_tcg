# ADR 0136 — Schéma 1.94 — la création remplacée et l'identité d'un retardé

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

`Iascylla` (unl-050-219) — « *When I hold, at the start of your next Main Phase, you may move an enemy unit to this
battlefield.* » — inscrit une capacité RETARDÉE (390.2) dont l'effet s'arrête sur un « *you may* » (383.3.a.3). Un
arrêt de résolution nomme l'item qui attend ; une capacité retardée n'a aucune source (392), et la seule question
qu'elle savait poser était sa cible à l'étape 2, sur une frame sans nom (schéma 1.56). Son « *this battlefield* » est
le lieu qu'elle a TENU, noté quand la capacité génératrice part (359.3.f.3.b), et non celui où elle se trouve quand
la capacité retardée résout.

```
359.3.f.3.a. In the case of a delayed triggered ability, the information is referenced when the triggered ability
             is created unless specified otherwise.
359.3.f.3.b. … that information may be referenced from the trigger condition of the linked triggered ability …
392.         … they are executed when their condition and/or specified time occurs regardless of whether the
             source of the Delayed Ability is still on the board or not.
```

## Décision

**Schéma d'état 1.94**, ce qu'un payload peut désormais PORTER :

- **la clef de question `site`** (`ReplacementSite`, `#deux-sites`) — `death` (absente : la lecture de 1.93) ou
  `token_creation` — et sa **`sourceInstanceId`** (374), la source que rien d'autre ne retrouverait. La question
  d'une création est clefée par l'identifiant que le jeton RECEVRA (`CreateToken::instanceIdFor()`), déterministe
  puisque le rang vient du plateau : le pas rejoué (`ReplacementChoices` `#rejouer-le-pas`) retrouve sa décision ;
- **l'application d'un Replacement au registre du tour** (371.1) — la liste `usedAbilities` de `TurnLedger`
  (377.2.b, task-199) porte désormais aussi « *ce Replacement a été appliqué* », sous la même clef
  `{source}#{rang}` : la valeur est de la même forme, ce qu'elle peut dire est nouveau. Décliner ne l'inscrit pas
  (371.2.b) ;
- **la clef d'item et de déclenchement en attente `delayedId`** (392) — l'IDENTITÉ d'une capacité retardée :
  l'identifiant de l'entrée qui l'a fait partir (`d:{n}`, déjà porté par `DelayedAbility`), recopié sur le
  `PendingTrigger` puis sur le `ChainItem` (`#lidentite-dun-retarde`). Les deux arrêts d'`Iascylla` — sa cible à
  l'étape 2, son « *you may* » en résolution — nomment l'item par elle (`ChainItem::identityKey()`,
  `waitingKey()`) ;
- **la clef d'entrée retardée `notedLocation`** (359.3.f.3.a / 359.3.f.3.b, `DelayedAbility` `#le-lieu-note`) — le
  lieu que l'effet retardé nommera, noté à l'inscription depuis le fait qui a fait partir la capacité génératrice
  (la clef de fait `at`, que le Hold porte désormais : 383.4.a), ou à défaut le lieu de la source à la création. Il
  voyage jusqu'à l'item sous la même clef de fait, et `EffectExecutor` `#le-lieu-dun-retarde` le lit quand la source
  manque. Seule une entrée dont l'effet nomme un lieu de sa source en note un.

Un payload 1.93 se lit « ***toute question de Replacement portait sur une mort, et aucune capacité retardée ne
s'arrêtait en résolution*** », lecture EXACTE : le compilateur refusait `replacement:card_played` et
`delayed:applied:suspends:move`. La relecture **LÈVE** sur un site inconnu (`ReplacementSite::from()`) et sur une
identité portée par un item qui n'est pas retardé.

## Conséquences

- `Zilean, Time Mage` entre. Le site est UN : `CreateToken::create()` (`#le-site-de-creation`), par lequel passe
  toute création d'un jeton par un effet (`EffectExecutor::createTokens()`).
- La politique CPU est nommée dans `Game/Decision/Replacement/` — `applies_token_copies`, un aveu
  (`AppliesTokenCopiesPolicy` `#laveu`) : rien à payer, donc « oui » ; aucune règle ne borne le Board.
- `Iascylla` entre. Un « *you may* » NU ou une porte de coût dans l'effet d'une capacité retardée passe désormais
  (l'arrêt `ResolutionCost`) ; les autres arrêts (une main, le dessus du deck, une case, un jeu) lisent la SOURCE de
  l'item et restent refusés par leur nom (`RiftboundEffectCompiler` `#une-retardee-ne-suspend-pas`), sans occupant.
- Le `detail` du « *you may* » d'une capacité retardée sert l'identité sous `sourceInstanceId` — la clef que le
  navigateur compose (`rescost:accept:d:{n}`) ; la remontée est consignée au plateau.
- Aucune ligne de JS : la question est servie sous le genre `choice` existant, avec `replacement.site` dans son
  `detail`.

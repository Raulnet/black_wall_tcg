# ADR 0143 — Schéma 1.98 et CardAst 2.185 — ce qu'un pas note pour plus tard

**Date** : 2026-10-10
**Statut** : acceptée
**Décideur** : la task-218 (le reliquat de RAD, 1/3), sans ⚖️ ouvert — le cadrage annonçait « *Schéma d'état 1.98 (le X
d'un coût libre sur l'item ; la taille d'un acte de pioche sur le fait, si persistée) — un ADR (0143) ; CardAst 2.185 si
la grammaire gagne une forme* », chaque carte suivant une règle lue (numérotation RUP5).
**Task** : `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`

## Contexte

```
355.2.b.  Some Game Effects may grant players permission to play Units to locations that are not normally Valid.
391.2.    Delayed Triggered Abilities …
391.4.    Delayed Passive Abilities are Passive Abilities that are applicable only during a specified window of time.
811.1.d.1. A hidden permanent must be played to that battlefield.
414.1.    Drawing a card takes a single card from a zone and adds it to the player's Hand.
383.2.a.1. Any additional conditional statement immediately after the Condition must be true in order for the
          Condition to be fulfilled. Such a conditional statement is part of the Trigger Condition and not the Effect.
711.      Units in Non-Board Zones are evaluated according to their printed Might.
```

`Last Caress` (rad-154-167) écrit « *The next unit you play this turn (even from face down) can be played to any
battlefield. When you play it, [Buff] it.* » : un droit de Location retardé, que rien ne savait écrire, et qui lève la
Location forcée d'une carte cachée. `Boy Who Shattered Time` (rad-139-167, rad-168-167) écrit « *Reduce the cost of the
next unit you play this turn by [2][A] and give it "Kill me at end of turn."* » : la remise de `Raging Firebrand` en
tête de phrase, puis une capacité ACCORDÉE depuis l'effet d'une capacité retardée — l'adresse d'une capacité accordée
était le rang d'un pas de l'effet d'une CARTE. `Transpositionist` (rad-115-167) compare une carte en main à la Might
« *that unit HAD* ». `Zero Point Inflection` (rad-069-167) écoute « *When you draw 1 or more cards with 9 or more other
cards in your hand* » : la pioche crie par carte (414.1), et rien ne disait où finit un acte.

## Décision

**Schéma d'état 1.98**, ce qu'un payload peut désormais PORTER : la clef de fait `act_size` (`EventFact`
`#la-taille-de-lacte`), posée sur le DERNIER cri d'un acte de pioche et sur lui seul. Une écoute « *1 or more cards* »
part sur ce cri-là, une fois par acte ; « *other cards* » se compte hors de ces cartes. Les cris partent une fois l'acte
fini, un par carte, dans l'ordre pioché — rien ne détecte entre deux cris d'un même acte.

**Aucune autre clef d'état** : le droit de Location retardé se recompile depuis l'adresse que l'entrée porte (la stance
de `Firelights' Hideout`) ; la capacité accordée depuis un effet retardé est adressée par un ENTIER, comme avant
(`GrantedAbilityIndex` `#deux-adresses` : le rang nu pour un pas de l'effet de la carte, `10 000 + (a + 1) × 1 000 + s ×
10 + r` pour le pas `r` de l'effet retardé inscrit au rang `s` de la capacité `a`) ; la Might « *had* » est la note de la
186 (`ChainItem` `#la-might-notee`), déjà portée par l'item.

**CardAst 2.185**, ce qu'un artefact peut désormais PORTER : la valeur `play_to_any_battlefield` de `permissionId` et le
champ `evenFromFacedown` d'un `modifier` ; la restriction de sujet `act` (`atLeast`) ; le champ `excludes: event_cards`
d'un `stat_ref`. Sans nouveau champ : « *Reduce the cost of the next unit … by* » est la remise retardée de `Raging
Firebrand`, « *and give it "…"* » un second nœud `delayed` sur le même objet, « *When you play it, [Buff] it* » celui de
`Nami, Headstrong`, « *with less Might than that unit had* » la comparaison de `Public Execution`, « *, and choose an
opponent* » la phrase que la carte aurait pu imprimer.

## Conséquences

- `Last Caress`, `Boy Who Shattered Time` ×2, `Transpositionist` et `Zero Point Inflection` entrent.
- Un payload 1.97 se lit « *aucun cri de pioche ne disait son acte* », lecture EXACTE ; la relecture LÈVE sur une valeur
  qui n'est pas un entier positif.
- `Chronobreak` garde son refus (`unsupported_node` · `unresolved`) : son X porté par l'item n'est pas écrit ici, et le
  schéma ne monte donc pas pour lui.

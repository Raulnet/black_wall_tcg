# ADR 0145 — Schéma 1.100 — `[Deploy]`, et le jeton Bomb compilé une fois depuis le règlement

**Date** : 2026-10-10
**Statut** : acceptée
**Décideur** : la task-222 (la première des trois tasks de mot-clef de la 217), sans ⚖️ ouvert — le cadrage annonçait
« *Schéma d'état 1.100 probable (le jeton Bomb n'est qu'un objet nommé — mais une taxe sur le Move ou un Deathknell
répété peuvent porter un état : un numéro si un payload porte du neuf), ADR 0145, CardAst 2.187 (le mot-clef lu, le
filtre par mot-clef, le jeton nommé)* » (numérotation RUP5).
**Task** : `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`

## Contexte

```
830.1.   Deploy is a Passive Ability and a Triggered Ability keyword.
830.1.b. Deploy is short for "This may be played or created to any battlefield," "Play or create this only to a
         battlefield," "If this is not a unit, it is not recalled in cleanups," and "When an opponent holds here, kill
         this."
830.3.   Deploy, and whether or not a card has Deploy, is a characteristic of the card …
187.12.  A Bomb gear token is a domainless gear token with "[Deploy]" and "[Deathknell][>] Deal 2 to an enemy unit here
         and kill all other Bombs you control here."
186.1.   If a token is put into any Non-Board Zone besides the chain, it ceases to exist immediately after moving to its
         new zone.
808.1.d.3. Before the card is moved to the Trash, note its location, its attributes, and any other details related to
         the effect of its triggered ability to process the trigger after it has been Finalized.
170.11.a. Battlefields can be "occupied." This means they have a Unit present.
```

`[Deploy]` met pour la première fois un gear NON-UNITÉ, non attaché, à un Battlefield de façon durable : la 149.2 le
laissait à la Base, la 149.3 le rappelait. Le jeton Bomb est le premier jeton dont la règle écrit des CAPACITÉS (et pas
seulement des types, une Might et des tags), et aucune carte du corpus ne l'imprime. Et un token tué cesse d'exister
au Trash (186.1) alors que son `[Deathknell]` doit encore se traiter (808.1.d.3).

## Décision

**Schéma d'état 1.100**, ce qu'un payload peut désormais PORTER :

- `chain.items[].sourceKeyword` et son jumeau `pendingTriggers[].keyword` gagnent **`deploy`** : « *When an opponent
  holds here, kill this* » est une capacité que la règle dicte, synthétisée comme le « *kill this* » de `[Temporary]`
  (`TriggeredKeyword` `#deploy`) ;
- la clef de plateau **`ceasedTokens`** (`Boardgame` `#les-tokens-qui-ont-cesse`) : un token tué reste trouvable,
  hors de toute zone, tant qu'un fait pas encore lu, une capacité en attente d'ordre ou un item de la Chain le nomme —
  la note de la 808.1.d.3, sans laquelle la résolution du `[Deathknell]` du Bomb lèverait sur une source introuvable.
  ABSENTE quand vide.

**`[Deploy]` est un `TriggeredKeyword`**, la famille de sa moitié déclenchée ; sa moitié passive est trois questions
posées au même `KeywordsResolver::has()` — la pose (Battlefields seuls, jamais la Base), le Cleanup (pas de rappel,
830.1.b.3 / 459.1) — et la présence : **un gear non-unité NON ATTACHÉ est à un Battlefield sans l'occuper**
(`Battlefield` `#un-gear-n-occupe-rien`). Les lectures d'UNITÉS d'un Battlefield (occupation, contrôle, Contested,
Showdown, Combat et ses participants, Ambush) reçoivent le lecteur de caractéristiques et filtrent ce gear ; un gear
attaché garde la lecture d'avant.

**Le jeton Bomb est compilé UNE fois, depuis le règlement** : `Resources/Knowledge/RuleTokens.json` porte la citation
de la 187.12, `riftbound:ast:generate` la compile après la boucle du corpus dans `CardAst/rule-tokens/{id}.json`, `id`
étant l'identité synthétique que l'objet créé porte (`token:bomb:gear:none`). Le sous-répertoire tient le jeton hors de
tout balayage du corpus : il n'est compté par aucun rapport de couverture.

**« *here* » après la mort est la Location NOTÉE** (808.1.d.3) : une source au Trash (ou qui a cessé d'exister) n'a
aucune Location, et la désignation comme l'ensemble lisent la clef `at` du fait (`RiftboundTargetView`
`#ici-apres-la-mort`).

**CardAst reste 2.186** : la grammaire ne gagne aucun champ — le filtre par mot-clef (`hasKeywordIds`), la portée
`here` d'un amplificateur et l'option de `choice` qui lit un vivier existaient ; seules des phrases que la grammaire
lâchait en silence ou découpait trop sont désormais lues.

## Conséquences

- 18 des 24 impressions de la task entrent ; 6 gardent un refus nommé avec leur coût (`Demacian Standard`,
  `Dockside Lock-Up`, `Gravity Field`, `Hexplosive Minefield`, `Ziggs, Short-Fused` ×2).
- `Petal Pixie` (unl-076-219) : « *for each of your units with [Temporary] at my battlefield* » perdait « *at my
  battlefield* » sans trace — le compte est désormais borné au lieu de la source.
- Un jeton que le règlement écrit est décrit à la désignation par ses caractéristiques déclarées (`RiftboundHandView`
  `#un-jeton-du-reglement`) ; les autres tokens synthétiques gardent la lecture d'avant (aucune classification), un
  défaut latent nommé dont la correction déplace un scénario e2e.
- La pose d'un gear à un Battlefield et le nom d'un jeton synthétique sont des remontées d'écran (`plateau.md`).

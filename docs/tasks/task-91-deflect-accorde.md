# Task 91 — `[Deflect]` ACCORDÉ (809) : une sixième famille de mot-clef, et un surcoût qui relit le plateau

**Cadrée le 2026-09-07, plan 12 (la première) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS.
**Un schéma monte** (⚖️ n°1) : une valeur de plus dans `activeEffects[].keyword`, la stance des
ADR 0023 et 0033.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

`unsupported_keyword:grant_keyword:deflect` — **11 cartes** (10 seul obstacle), 9 textes distincts.
Toutes ACCORDENT `[Deflect]` par une **passive** relue, jamais par un effet posé « this turn » :

| forme | cartes | ce que la carte écrit |
|---|---|---|
| passive amie, conditionnée au lieu | Allay, Eager Admirer `unl-041-219` | « *While I'm at a battlefield, your **other** units here have [Deflect]* » — `condition: is_at_battlefield(self)`, cible `each unit friendly is_at_my_battlefield excludes: self` |
| passive amie, inconditionnelle | Petricite Monument `sfd-104-221` (gear `[Temporary]`) | « *Friendly units have [Deflect]* » |
| passive amie, filtrée `is_buffed` | Spirit's Refuge `ogn-063-298` | « *Friendly buffed units have [Deflect] **if they didn't already*** » |
| `self` sous `[Level N]` (824) | Master Yi, Tempered `unl-113-219`/`113a` ; Mosstomper `unl-047-219` | « *[Level 6] I have [Deflect] and [Ganking]* » ; « *[Level 3] I have +1 [M] and [Deflect]* » |
| `self` sous `[Empowered]` (828) | Renekton, Brute `ven-092-166`/`092a`/`ven-177-166` ; Serene Ascetic `ven-030-166` | « *[Empowered] I have [Deflect] and [Ganking]* » ; « *[Empowered] I have [Deflect] and [Shield 3]* » |

Le nœud est partout le même : `static`, `modifier.operation: grant_keyword`, `grantedKeywordId:
"deflect"`, en séquence avec un second `grant_keyword` (`ganking`, `shield`) ou un `increase might`
déjà compilés. **Aucune valeur autre que 1** au corpus (809.1.b.3, « *If X is omitted, it is presumed
to be 1* ») — la 809.2, elle, SOMME les valeurs de plusieurs sources.

```
809.1.   Deflect is a Passive Ability keyword.
809.1.b. It is formatted as "Deflect [X]". 809.1.b.2 The X is referred to as the Deflect Value.
         809.1.b.3 If X is omitted, it is presumed to be 1.
809.1.c. It is functionally short for "Spells and abilities an opponent controls that target [me/this]
         cost an amount of Power equal to [Deflect Value] more to play as an additional cost for each
         time they choose [me/this]."
809.1.d. It is an effect that imposes a Mandatory Additional Cost on Spells and Abilities that choose
         the Game Object that has this ability.
809.2.   If a Game Object has Deflect, or has been granted Deflect, and is granted Deflect by an
         additional source, the Deflect Value of all granted Deflect keywords is summed.
809.3.   Deflect, and whether or not a Game Object has Deflect, is a characteristic of the permanent
         and may be checked or referenced by other Game Effects.
477.2.a. This layer deals with non-Copy effects that grant, remove, or replace the abilities or rules
         text of Game Objects. Keywords …
```

**Deux moitiés, et c'est la seconde qui coûte.** `[Deflect]` n'est dans AUCUNE des cinq familles de
`GrantableKeywords`, et `AdditionalCost.php` `#pourquoi-pas-grantable` dit pourquoi : la 809 ne
modifie pas ce qu'un objet FAIT sur le plateau, elle impose un coût additionnel au moment du ciblage
(356.2, 809.1.d). Mais la 809.2 (« *has been granted* ») et la 809.3 (« *a characteristic* ») en font
bien une caractéristique accordable de la couche 477.2 ; ce qui la distingue de `[Ganking]` est son
**lecteur** — le Total Cost et non le résolveur de Might. Et ce lecteur lit aujourd'hui la carte
**IMPRIMÉE** : `RiftboundDeflectCost::valueOf()` appelle `RiftboundEffectCompiler::deflectValueOf(cardId)`
qui relit l'artefact CardAst. Un Deflect accordé serait invisible même une fois accordé.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` : la ligne ci-dessus et, pour chaque
carte, le **second** obstacle (la sonde jetable de la 52) — le relevé en nomme deux à VÉRIFIER plutôt
qu'à croire : que `ganking` en second pas de séquence serait encore refusé (il est accordable depuis
le schéma 1.20, donc probablement faux), et que `[Temporary]` bloquerait Petricite Monument (synthétisé
par la task-57, donc probablement faux). `game:measure` Lux/Garen (référence du moment) — aucune des
11 n'y est ; **Vex Champion Deck** (Allay ×2, Mosstomper ×2), **Shen Champion Deck** (Serene Ascetic
×2), **Renekton Draft / Renekton Nexus** (Renekton, Brute en Champion) sont les listes qui peuvent
bouger : mesurer Vex contre Shen, 30 parties, avant/après.

## Ce qui existe, `fichier:ligne`

- `Game/Layers/GrantableKeywords.php:63-69` — `FAMILIES = [MightKeyword, MoveKeyword, PlayKeyword,
  AssignmentKeyword, TriggeredKeyword]` ; `deflect` dans aucune ;
- `Game/Layers/KeywordsResolver.php:91-107` `has()` (imprimé → `activeEffectsOn()` →
  `grantedByAContinuousAbility()`), `:177-209` Level 824.1.c puis Empowered 828 — ne prend que
  `MoveKeyword|PlayKeyword|TriggeredKeyword` ;
- `Game/Layers/LayersResolver.php:462-476` `continuousGrants()` = `friendlyGrants()` (363) +
  `levelGrants()` (824) + `empoweredGrants()` (828) ;
- `Service/GameSetup/RiftboundDeflectCost.php:86-95` `valueOf()` → `RiftboundEffectCompiler.php:
  1105-1125` `deflectValueOf(cardId)` — **la carte imprimée**, docblock `:1097-1099` « *la Deflect
  accordée n'est pas lue et ne peut pas l'être* » ;
- `Game/Play/AdditionalCost.php:64-76` `#pourquoi-pas-grantable` ;
- le refus : `RiftboundEffectCompiler.php:5666-5671` `abilityModifier()`, `GrantableKeywords::tryFrom()
  ?? throw UnsupportedKeyword 'grant_keyword:'.$granted` ;
- `Boardgame::SCHEMA_VERSION` `1.38` au relevé (la 90 prend `1.39`) ; ADR 0033 (1.20, Ganking accordé —
  « une valeur de plus dans un champ existant fait monter la version »).

## Spécification — trois tranches, un commit chacune

### T1 — la famille (809.3, 477.2)

1. **⚖️ n°1 — OÙ vit un Deflect accordé** : **option A (recommandée)** — une **sixième famille**
   de `GrantableKeywords`, `AdditionalCostKeyword` (une seule valeur, `deflect`), portant sa **valeur**
   (809.1.b) dans `ActiveEffect::$amount` quand elle est posée par un effet et dans le nœud de grant
   quand elle est relue ; `activeEffects[].keyword` PEUT désormais porter `deflect`, donc **schéma
   1.40** (ADR à écrire, corps mot pour mot) — même si aucune carte du corpus ne le pose « this turn »
   aujourd'hui : « *une version dit ce qu'un payload peut PORTER* » ; **option B** — un vocabulaire à
   part, hors `GrantableKeywords`, relu par les seules passives, sans schéma : deux façons de dire
   « mot-clef accordé », et la première carte « *give a unit [Deflect] this turn* » demanderait de
   tout refaire.
2. **`KeywordsResolver` gagne `deflectValueOf(CardInstance): int`** — imprimé (809.1.b.3 : 1 si
   omis) **plus** chaque source accordée, **SOMMÉS** (809.2), par les trois lecteurs continus
   existants (363 amis, 824 Level, 828 Empowered) et par `activeEffectsOn()`. Il ne relance **pas** le
   point fixe de la 476 : Deflect n'entre dans aucune Might.
3. **⚖️ n°3 — « *if they didn't already* » (Spirit's Refuge)** : **option A (recommandée)** — lu
   comme écrit : la source n'accorde rien à une unité qui a DÉJÀ Deflect (imprimé ou accordé par une
   AUTRE source) à l'instant de la lecture, donc sa valeur ne s'ajoute pas (c'est une exception
   explicite à la 809.2, écrite sur la carte, 002 Golden Rule) — un `FriendlyGrant` avec une
   condition `lacks_keyword: deflect` évaluée sur la **cible** et jamais sur la source, relue et
   jamais stockée ; **option B** — ignorer la clause et sommer : offrirait un surcoût de 2 que la
   carte refuse. **Cycle à nommer** : deux Spirit's Refuge s'excluent-elles ? Non — la condition lit
   les autres sources SAUF celles de même forme conditionnelle, sinon le point fixe oscille ; un
   test le tient.
4. Le second pas des séquences (`ganking`, `shield`, `increase might`) compile déjà — **mesurer**, ne
   pas réécrire.

### T2 — le lecteur (809.1.c, 809.1.d)

5. **⚖️ n°2 — QUI chiffre le surcoût** : **option A (recommandée)** — `RiftboundDeflectCost::valueOf()`
   lit la valeur **RÉSOLUE** de la candidate par `KeywordsResolver::deflectValueOf()` quand la cible
   est un objet du Board, et garde la lecture imprimée pour ce qui n'y est pas (un item de la Chain,
   355.9.a.2 — une carte sur la Chain n'a ni couche ni accord) ; `deflectValueOf(cardId)` du
   compilateur devient le lecteur de l'**imprimé** que le résolveur appelle, jamais un second
   chiffrage (`#jamais-deux-listes`) ; **option B** — deux lecteurs (imprimé ici, accordé là) sommés
   par l'appelant : deux endroits pour un nombre, et l'offre et le paiement pourraient diverger.
6. Les trois lecteurs du Total Cost (`.agent/moteur.md#le-total-cost` — l'offre, le paiement, l'attente
   `pay`) voient le même nombre par construction : ils passent tous par `CostResolver::totalFor()`,
   qui passe par `RiftboundDeflectCost`. **Le surcoût est payé « each time they choose »** (809.1.c) :
   un Deflect accordé entre le choix et le paiement — une source qui meurt ou arrive — fait bouger
   le prix, la 358.2 le permet, et c'est la stance de `CostModifier` `#derive-jamais-stocke`.
7. **`chosen` (task-87) ne change rien ici** : le cri part à la finalisation, le surcoût est chiffré
   à l'étape 3 (356.2), avant.

### T3 — la mesure

8. Coverage avant/après, somme close des 11 (entrantes / refus suivant, nommé) ; `GameEvent`
   inchangé ; **Vex Champion Deck / Shen Champion Deck** 30 parties avant/après (les deux listes
   jouent une porteuse) et Lux/Garen (doit rester identique graine par graine : aucune porteuse) ;
   un test sur plateau monté à la main : Allay à un Battlefield, un sort adverse qui vise son voisin
   paie une rune de plus, et ne la paie plus quand Allay est à la Base ; deux sources → 2 (809.2).
9. Documentation : ce dossier ; `.agent/database.md` (la ligne 1.40 du tableau des schémas, une
   phrase) ; l'ADR ; `.agent/moteur.md` (les « sept sources » du résolveur de couches deviennent huit,
   une phrase au présent) ; `docs/rules-citations.md` (`make rules-index`) ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 11 = entrantes + refus suivants nommés, schéma 1.40 avec son ADR,
Vex/Shen et Lux/Garen publiés tels quels.

## Hors périmètre — nommé

- **un Deflect posé par un EFFET « this turn »** — zéro occupant au corpus ; la famille le rend
  portable (⚖️ n°1) sans qu'aucun handler ne le pose ;
- **`[Deflect X]` avec X > 1 imprimé** (Kayle, Justified : « *[Deflect 3]* » sous « *Empowered three
  times* », `be_empowered_again` — task-93 hors périmètre, un compteur d'Empowered) ;
- **la 809.1.c.1** (« *any Domain* ») est déjà écrite (`anyPower`, `.agent/routing.md`) ;
- **Master Yi, Tempered** si `[Hunt 2]` ou un second pas bute — nommé, pas contourné ;
- tout JS/CSS.

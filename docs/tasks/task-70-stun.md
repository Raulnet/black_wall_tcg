# Task 70 — `Stun` (423) : l'état, l'effet, l'événement — et le plan de Vex devient réel

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 16 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, TROISIÈME task du plan 7 (après la 69) — affectée à OPUS** (`opus-moteur`,
effort medium). **Deux ⚖️ tranchés par la règle, un troisième nommé hors périmètre.** Zéro JS/CSS.

## Le fait

`stun` est « sans handler » (`make effects-coverage`) : **11 cartes** sont refusées à ce seul motif
(`unsupported_effect: stun ×11`), 28 nœuds `stun` existent dans le corpus, et **6 capacités**
écoutent `unit_stunned` que rien n'émet (`no_producer`, `UnemittedEvent::UnitStunned`). Le playbook
dérivé de `Vex Champion Deck` nomme la chaîne `event:unit_stunned` comme **son plan** — un plan dont
l'événement n'a aucun producteur, donc une chaîne que la simulation ne peut ni confirmer ni
infirmer (« Le cycle du plan », `.agent/plan-de-deck.md`). La 64 a mesuré Vex contre Vex sans
qu'un Stun tombe jamais.

```
423.     Stun
423.1.   Stunning is the act of selecting one or more Units on the Board and rendering them Stunned.
423.1.a. Stunned is a binary state. A Unit is Stunned or it isn't.
423.1.a.1. A Stunned Unit can not be Stunned again. [Eclipse Herald : elle ne se déclenche pas]
423.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of turn cleanup.
423.1.b. A Stunned Unit does not contribute its might to damage in the combat damage step. (465)
423.1.c. A Stunned Unit must still have damage applied to it equal to, or greater than, its full
         might value to be killed.
423.2.   Stunning is a Limited Action. 423.2.a. … only when directed to by Game Effects.
```

**Ce que Stun ne fait PAS, et qu'il ne faut pas lui faire faire** : il ne touche ni la Might
(423.1.c : la Might reste entière pour mourir), ni le Move, ni l'épuisement. Les cartes qui
ajoutent « *They can't move it this turn* » (`Vex, Apathetic`) le disent par une **seconde**
instruction (`restrict_permission`), hors périmètre.

## Mesure d'entrée (à rejouer)

Coverage 39 / 215 / 926, inert 7 ; `unsupported_effect: stun ×11` ; `no_producer: unit_stunned
×6` ; listes de corpus 120 / 132 ; `game:measure` Vex/Vex sous `deck_plan` (à prendre — la 64 l'a
prise sous `unplayable_first_turn` sur un faux motif, `task-64 #rouges-du-worktree`).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/CardInstance.php:85` `$buffed`, `:127` `$empowered`, `:178`
  `$exhausted` — les trois statuts binaires stockés ; `:579-591` leur sérialisation ;
- `src/Plugin/Riftbound/Game/Boardgame.php` `SCHEMA_VERSION = '1.32'` (task-65) ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php:213-227` — la description
  d'une unité servie (`exhausted`, `damage`, `might`, `buffed`, `empowered`, `attachments`) ; le
  **même** décrivant sert `seats[i].base[]` (`.agent/routing.md`) ;
- `src/Plugin/Riftbound/Game/Combat/CombatProcess.php:787-795` — `totalMight()`, 465.2.a/b ;
- `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php:284` — l'appel du 3d, `:658`
  `expireThisTurnEffects()` (317.2.c) ; `SpecialCleanup.php:36-50` — où 3c/3d/3e s'insèrent ;
- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php:228` `UnitStunned`, `:265`
  `NoProducer`, `:290` la règle ; `EventProducer.php:57` — « *écrire le handler `stun` fait
  exister le fait* » ; `Ast/Grammar/TriggerVerbMap.php:97` `'stun' => ['unit_stunned']` ;
- `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` (`GainXp :357`, `Predict :381` — les
  deux derniers ajoutés), `EffectExecutor.php:405-440` — le `match` exhaustif ; les **six sites**
  qu'un effet traverse, mesurés sur `gain_xp` : `RiftboundEffectCompiler`, `ExecutableEffect`,
  `EffectExecutor`, `Ast/Grammar/EffectWrapperParser`, `EffectVerbMap`, `ActionEffectParser` (les
  trois derniers existent déjà pour `stun` : le nœud est produit) ;
- `src/Plugin/Riftbound/Game/Action/Kill.php` — le modèle : un effet ciblé, un handler
  `#deux-appelants`, une annonce ; la 355.5.a écrit que « *Stun a unit at a battlefield* » **est un
  Choice** (une désignation, 355.8), donc le même énumérateur `RiftboundTargetChoice` ;
- `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` — l'entrée `stun` (cible
  `unit`, « *cleared at the beginning of the next Ending Step* » — **à corriger** : la 423.1.a.2 dit
  le 3d, qui est DANS l'Ending Step, pas à son début) ;
- `src/Plugin/Riftbound/Resources/Decks/vex_champion_deck.playbook.json` — `criterion:
  chain_distance:event:unit_stunned:d0`.

## Spécification — trois tranches, un commit chacune

### T1 — l'état Stunned, stocké, servi, effacé au 3d, ignoré au combat

1. **⚖️ n°1 — un champ stocké, schéma 1.33. Tranché par la règle** : la 423.1.a en fait un
   « *binary state* » exactement comme la 441.1.a pour Empowered (schéma 1.26), et rien ne le
   redérive. `CardInstance::$stunned`, `stun()`, `isStunned()`, sérialisé à côté d'`empowered` ;
   **un payload 1.32 signifie « aucune unité n'est Stunned »** — la lecture exacte, puisqu'aucun
   handler ne pouvait le poser. ADR 0045, ligne dans le tableau de `.agent/database.md`.
2. **Servi** : `stunned` (booléen, toujours présent) dans la description d'unité — les deux sièges,
   la 124.2 en fait un statut public. **Aucun pixel ne le rend** : sixième ligne du tableau
   `#unite-blessee` de `.agent/plateau.md`, et rien de plus.
3. **Effacé au 3d** : `Cleanup::expireThisTurnEffects()` (317.2.c) retire aussi le statut Stunned
   de chaque unité (423.1.a.2) — dans le **même** pas, parce que la règle nomme le même point.
   Test : une unité stunnée au tour N ne l'est plus au tour N+1, et l'est encore pendant tout le
   tour N, Showdown compris.
4. **Ignoré au combat** : `CombatProcess::totalMight()` compte **zéro** pour une unité Stunned
   (423.1.b) — et `LayersResolver` ne bouge pas d'une ligne : la `might` servie reste entière
   (423.1.c), c'est la **somme** qui l'ignore. Test dans les deux sens : une unité Stunned de 5
   Might n'ajoute rien au camp, et meurt à 5 dégâts et pas à 1. Une unité Stunned qui **défend**
   est dans le même cas (la règle ne distingue pas).

### T2 — l'effet `stun` et l'événement `unit_stunned`

5. `ExecutableEffect::Stun` + le bras du `match` + le compilateur (`RiftboundEffectCompiler` : la
   cible est une `TargetRequirement` `unit`, avec le contrôleur que le filtre porte — `enemy`,
   `friendly`, ou aucun) ; la 355.8 s'applique (pas de cible légale → injouable, `no_legal_choice`) ;
   `EffectStep::assertCoherent()` refuse un `stun` sans cible. **Un Stun sur une unité déjà
   Stunned est LÉGAL et ne fait rien** (423.1.a.1, l'exemple d'Eclipse Herald) : la désignation reste
   offerte, l'état ne change pas, **et l'événement n'est pas émis**.
6. **`unit_stunned` passe d'`UnemittedEvent` à `GameEvent`**, émis sur la seule **transition**
   (non-Stunned → Stunned), avec le siège responsable (« *When **you** stun* », 411.4) et l'instance.
   `UnemittedEventTest` doit rester fermé sur les artefacts : le `case` disparaît d'un côté et
   apparaît de l'autre. Les six écoutantes changent de motif — mesurer lesquelles **entrent** : cinq
   des six ont un sujet non enregistré (`Vex, Mocking` : « *at a battlefield* », task-71) et ne
   compileront qu'après la 71 ; le dire, pas le forcer.
7. **Coverage** : `unsupported_effect: stun` 11 → N ; publier les cartes qui entrent et pour
   chacune des autres le motif suivant (`restrict_permission` pour « *can't move it* »,
   `conditional` pour Kennen…). La somme close est **11 = entrées + motifs suivants**.

### T3 — la mesure, et le plan de Vex

8. `game:measure` Lux/Garen graine par graine (attendu : identique — dire si un des deux decks
   porte un Stun) ; **Vex Champion Deck contre Zed Champion Deck et contre elle-même, sous
   `deck_plan`** : `decided_by` doit porter `keeps_for:chain_distance:event:unit_stunned:d0`, et
   le journal compte les `unit_stunned` émis par partie, les écoutantes qui ont **réellement**
   déclenché (la chaîne du plan, confrontée pour la première fois — temps 2 du cycle), et les
   unités Stunned à un Combat. Si la 69 est mergée, rejouer aussi sous `deck_plan:first_play_
   activate_move` (Vex a des activations ?). Publier tel quel, y compris « zéro déclenchement ».
9. Documentation : ce dossier ; `.agent/database.md` (1.33 + ADR 0045) ; `.agent/routing.md` (le
   tableau `battlefields[].units[]` / `seats[i].base[]` : `stunned`) ; `.agent/plateau.md`
   `#unite-blessee` (sixième état, aucun pixel) ; `.agent/moteur.md` (`GameEvent` gagne
   `unit_stunned`, la ligne `no_producer` du compte des neutralisés descend — « *le seul chiffre
   dont une remontée soit une bonne nouvelle* » descend, dire pourquoi c'en est une aussi) ;
   `EffectDictionary.json` (la durée corrigée) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 11, `no_producer` 7 → 1 (`card_seen_while_looking` reste) ou
le chiffre réel, listes de corpus, `GameEvent` **+1**, schéma **1.33**. `make test`/
`test-suites-check`/`stan`/`cs`/`rules-check`, `make db-e2e` (la projection sert une clef de
plus : les `expect` des scénarios ne la lisent pas, vérifier qu'ils restent verts).

## Hors périmètre — nommé

- **« *They can't move it this turn* »** (`Vex, Apathetic`, `Kennen`) — un `restrict_permission`
  sur une unité, la famille `static:operation:restrict_permission` (20 cartes) ; le Stun compile,
  la seconde instruction reste refusée et la carte avec elle. Nommer la carte, ne pas la forcer ;
- **« *While there's a stunned enemy unit* »** (`Kennen`) — une condition sur l'état, `is_stunned`
  comme condition nommée : un `BoardPredicate` de dix lignes, mais une **passive** conditionnelle,
  donc la 43 T2 ; à cadrer avec ce qui rouvre les passives ;
- les **cinq écoutantes** au sujet non enregistré (task-71) ;
- le rendu (`.agent/plateau.md`), tout JS/CSS.

---

## Mesures

**Livrée le 2026-09-05.** Toutes les mesures ci-dessous sont rejouables : `make effects-coverage`,
et `riftbound:game:measure` avec les paires et `--runs=30` nommés (graines 1..30, `deck_plan` des
deux côtés). L'avant a été pris en ramenant `src/` à `6588a06`, la base et les artefacts inchangés.

<a id="mesures"></a>
### Couverture des effets — avant / après

| | avant | après |
|---|---|---|
| jouables avec effet | 39 | **40** |
| exécutables sans effet | 215 | 215 |
| refusées | 926 | **925** |
| exécutables par un déclencheur **inerte** | 7 | **1** |
| `no_producer` | 7 (`unit_stunned` ×6, `card_seen_while_looking` ×1) | **1** (`card_seen_while_looking`) |
| `unsupported_effect: stun` | 11 | **0** |
| `GameEvent` (émetteurs) | 23 | **24** |
| schéma `Boardgame` | 1.32 | **1.33** |
| liste jouable (plateau vide / une unité) | 120 / 132 | **121 / 133** |
| auditeurs des deux désignations (464.2.c.3) | 8 | **13** |

### La somme close des onze

`unsupported_effect: stun` valait **11 cartes**. Elles se répartissent **sans reste** :

| Issue | Cartes |
|---|---|
| **entrent (7)** | `Rune Prison` (ogn-050-298, la seule « jouable **avec effet** »), `Solari Shieldbearer` (ogn-051-298), `Leona, Determined` ×3 (ogn-238-298, ogn-238a-298, ven-184-166), `Vi, Peacekeeper` ×2 (unl-176-219, unl-176a-219) — les six dernières « exécutables sans effet » |
| **`targeting_effect: stun:zone:battlefield` (2)** | `Facebreaker` (ogn-220-298), `Heroic Charge` (unl-155-219) |
| **`unsupported_node` (2)** | `Zenith Blade` (ogn-262-298 → `optional:sequence`, « *you may move a friendly unit* »), `Back Off` (unl-042-219 → `conditional:named:was_played_from_hand`) |

**7 + 2 + 2 = 11.** Une seule des sept entre dans la liste jouable des tests (`ogn-051-298`) :
`Rune Prison` compile un effet mais reste impayable sous le balayage à runes Mind (164.2.b).

### Les six écoutantes, et l'écart au cadrage

Le cadrage annonçait « *cinq des six ont un sujet non enregistré* ». **Mesuré : deux, pas cinq.**

| Nouveau motif | Cartes |
|---|---|
| `unsupported_trigger: filter.controller` (4) | `Eclipse Herald` (ogn-059-298), `Radiant Dawn` ×3 (ogn-261-298, ogn-306-298, ogn-306-star-298) |
| `trigger_subject_unknown: any/unrecorded` (2) | `Vex, Mocking` ×2 (unl-055-219, unl-055a-219) |

Les six cessent d'être inertes et redeviennent **refusées** : c'est exactement ce que
`EventProducer` `#vacuite` annonce, et la première fois qu'un `no_producer` se referme sur des cartes
qui l'écoutaient réellement.

<a id="un-gel-trouve-par-la-mesure"></a>
### Un GEL trouvé par la mesure, et il est ANTÉRIEUR à la task

`Vex Champion Deck` contre lui-même, **graine 25** : `LogicException` — « *Rule 383.3.d: triggers are
still waiting to be ordered; detecting again would lose them.* » `advance()` pose la question du
MOTEUR avant celle du SIÈGE, et seul `RiftboundTurnEngine::awaitedSeat()` lisait le lot ; un lot
doublé d'une tâche de tour faisait donc gagner la tâche, dont `detect()` lève.

**Ce que la mesure a corrigé dans le diagnostic** — la première rédaction l'attribuait au Stun :

- les **55** lots réellement produits sont tous des `card_played` (`ogs-006-024` + `ogs-021-024`),
  plus deux `held` (`unl-034-219`). **Aucun `gains_attacker_designation`** : aucune des cinq
  « *when I attack, stun an enemy unit here* » ne produit de lot ;
- les deux mêmes appariements gèlent **0 fois sur 30 graines** sur le code d'avant la task-70.

Ce que la task déplace est donc la **liste jouable** (7 entrent, 6 sortent) : la suite des coups
change, et un lot finit par coïncider avec une tâche Outstanding — ce qu'aucune partie mesurée
n'avait produit (`.agent/plateau.md` : « *210 parties sur six appariements, aucune ligne
`order_triggers`* »). Le correctif est `engineStepIsOutstanding()` qui répond `false` sur un lot en
attente ; un test le tient dans les **deux** sens.

### Remesures CPU contre CPU — 30 graines, `deck_plan` des deux côtés

| Paire | avant | après | demi-tours (moy.) | effets résolus |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 24-6 | **24-6** | 23,7 → 23,7 | inchangés |
| Vex Champion Deck / Zed Champion Deck | 28-2 | **18-12** | 20,7 → 22,1 | `draw` 48 → 85, `gain_xp` 71 → 63, `ready` 52 → 62 |
| Vex Champion Deck / Vex Champion Deck | 19-11 | **15-15** | 21,9 → 23,6 | `gain_xp` 101 → 132 |

**Lux/Garen est identique GRAINE PAR GRAINE** — les 30 valeurs, le compte de pas (12 645), les taps
(2 502) et les quatre effets résolus ne bougent d'aucune unité. C'est attendu : **ni Lux ni Garen ne
porte de carte à Stun**, donc la task ne peut rien y déplacer. La paire reste le témoin.

**Les deux paires Vex bougent beaucoup, et AUCUN Stun n'y est résolu** : `stun` n'apparaît dans
aucune table « effet résolu ». Ce qui les déplace est la liste jouable — `Vex, Mocking` ×2 était
jouable (déclencheur inerte) et ne l'est plus, `Back Off` ×3 reste refusée en changeant de motif.
Le plan de Vex reste donc **non confronté** sur son propre événement.

### Le plan de Vex A décidé, et sa chaîne n'a JAMAIS été déclenchée

`session_decisions.decided_by` porte **`keeps_for:chain_distance:event:unit_stunned:d0` sur 842
lignes** : le playbook dérivé de `Vex Champion Deck` décide bien ses mulligans, ce que le cadrage
demandait de vérifier. Mais le temps 2 du cycle du plan (`.agent/plan-de-deck.md`) **ne se referme
pas** :

| Ce qu'on voulait compter | Mesuré |
|---|---|
| `unit_stunned` émis par partie | **0** — aucune source de Stun du deck ne compile |
| écoutantes qui ont réellement déclenché | **0**, et c'est STRUCTUREL : les six sont refusées |
| unités Stunned à un Combat | **0** |

**Publié tel quel.** Les trois sources de Stun de `Vex Champion Deck` sont `Back Off` ×3 (refusée sur
`conditional:named:was_played_from_hand`), `Vex, Apathetic` (Chosen Champion, `restrict_permission`,
hors périmètre) et `Vex, Mocking` ×2 (refusée sur son sujet, task-71). Le plan de Vex nomme donc un
événement que **son propre deck ne peut pas produire** : la chaîne reste une hypothèse, et ce qui la
confrontera est la task-71 (les sujets `at a battlefield`) plus la famille `restrict_permission`.

### `order_triggers` a son PREMIER occupant réel

`.agent/plateau.md` mesurait « *210 parties sur six appariements, aucune ligne
`kind = 'order_triggers'`* ». Il y en a désormais **55**, toutes en `card_played` sur la paire
Lux/Garen. La remontée « un plateau pré-monté pour `order_triggers` » reste ouverte pour le
**navigateur** ; le chemin moteur, lui, est exercé.

## Écarts au cadrage — nommés

- **le cadrage annonçait 5 écoutantes au sujet non enregistré ; la mesure en donne 2** (4 tombent
  sur `unsupported_trigger: filter.controller`). Publié tel quel ;
- **`deck_plan:first_play_activate_move` n'a pas été rejoué** : ce profil est de la task-69, mergée
  sur `main` **après** le `6588a06` sur lequel ce worktree est basé — il n'existe pas ici
  (`grep` : aucune occurrence dans `src/`) ;
- **un correctif de moteur a été livré en plus des trois tranches** (`#un-gel-trouve-par-la-mesure`).
  Il n'était pas au cadrage, et il n'était pas évitable : sans lui la T3 ne pouvait pas être prise ;
- **`ADR 0044` est devenu `ADR 0045`** — le numéro a été pris par la task-69 pendant la tranche ;
- **la suite e2e NAVIGATEUR n'a PAS été jouée**, et c'est un trou nommé plutôt qu'un vert supposé :
  `make db-e2e` est vert (les **8** scénarios montés, 630 pas), mais `make js-install` n'a jamais
  démarré son conteneur `node` dans ce worktree, donc ni `make js-e2e` ni `make js-e2e-full` n'ont
  tourné. Ce que la task change côté navigateur est **une clef de plus** dans une description
  d'unité (`stunned`), qu'aucun `expect` ne lit — mais ça reste à confirmer par un passage réel.

## Hors périmètre — inchangé

- « *They can't move it this turn* » (`Vex, Apathetic`, `Kennen`) — `restrict_permission`, 20 cartes ;
- « *While there's a stunned enemy unit* » (`Kennen`) — une passive conditionnelle, la 43 T2 ;
- les écoutantes que la task-71 débloquera ;
- le **rendu** : zéro ligne de JS, zéro ligne de CSS. `stunned` est servi et rien ne le pose
  (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`, sixième ligne).

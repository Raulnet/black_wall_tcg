# Task 107 — QUI channel, et dans quel ÉTAT (430, 430.2, 411.1) : « *Channel 1 rune exhausted* », « *Its owner channels* », « *each player channels* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-08, plan 15 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Deux ⚖️, recommandations = options A, À CONFIRMER par Raulnet
avant le lancement.** Zéro JS/CSS, **aucun schéma** : une rune channelée est une `CardInstance` à
la Base avec son `exhausted` (414.1), que le plateau porte déjà — rien de nouveau n'est stocké.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `ffad6b13`, 2026-09-08)

**La plus grande famille du backlog à obstacle unique** : `unsupported_field:channel.target` —
**9 cartes, 9 « seul obstacle »**, plus 1 sous un mode (`choice:mode:1:unsupported_field:
channel.target`). L'effet `channel` a un handler (la tâche de tour `ChannelRunes`, 316, channelle
deux runes chaque tour), ce qui manque est un CHAMP : qui channel, et dans quel état la rune entre.

| ce que la carte écrit | cartes | qui | état |
|---|---|---|---|
| « *[Deathknell] — Channel 1 rune exhausted* » | Soaring Scout `ogn-216-298`, Black Rose Dignitary `unl-152-219` | le contrôleur | **exhausted** |
| « *When you play me, channel 1 rune exhausted* » | Stormclaw Ursine `ogn-137-298` | le contrôleur | exhausted |
| « *[Deathknell] — Channel 2 runes exhausted and draw 1* » | Tasty Faefolk `ogn-075-298` | le contrôleur | exhausted |
| « *[Empowered] [Deathknell] Channel 2 runes exhausted* » | Baccai Witherclaw `ven-078-166` | le contrôleur | exhausted |
| « *you may exhaust me to channel 1 rune exhausted* » | Grand Duelist `sfd-205-221`/`sfd-251-221` | le contrôleur (un « you may » à coût, 383.3.a.3 — la 81) | exhausted |
| « *Return a friendly unit to its owner's hand. **Its owner** channels 1 rune exhausted* » | Retreat `ogn-104-298` | le PROPRIÉTAIRE d'un binding (411.1) | exhausted |
| « *When you hold here, **each player** channels 1 rune exhausted* » | The Papertree `sfd-219-221` | CHAQUE joueur (411.1) | exhausted |

**Les dix nœuds disent « exhausted »**, et c'est la 430.2 qui le permet ; aucune n'écrit « ready »
(la 430.2.a en fait le défaut, et une carte qui le dirait ne dirait rien).

```
430.1.   Channeling is the action of taking one or more Runes from the top of a player's Rune
         Deck and putting them on the board.
430.2.   The Game Effect that instructs a player to channel 1 or more runes may specify the
         conditions or circumstances under which those runes enter the board.
         Example: A spell reads "Channel 1 rune exhausted."
430.2.a. By default, runes are channeled readied.
430.3.   If there aren't sufficient runes in the Rune Deck, channel as many as possible.
411.1.   Game Actions may be the responsibility of up to one player. The player that performs
         the Game Action is responsible for it.
316.3.   1. Each player's Rune Pool empties. …
```

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement (76/422/682) ; `make mechanics-backlog` ; Lux/Garen (12-18,
17 121 pas) ; **une paire qui JOUE une entrante** : Stormclaw Ursine, Soaring Scout et Tasty Faefolk
sont des cartes d'Origins — chercher dans les 37 listes (`grep -l`) et publier la paire avant/après ;
Retreat et The Papertree de même.

## Ce qui existe, `fichier:ligne`

- `Game/Turn/` — la tâche `ChannelRunes` (316.2, deux runes, un pas — ADR 0008) : **le geste
  existe**, pour un siège, prêt ; `Game/Action/` — vérifier s'il y a une Game Action `Channel`
  séparée de la tâche, sinon l'extraire (430.1 est une action de jeu nommée, table des 34 têtes
  de `408`-`444`, `DictionaryRulebookAnchorTest`) ;
- `Game/Player.php` — le Rune Deck, la Base ; `Game/CardInstance.php` — `exhausted`,
  `setExhausted()` (appelé **une fois**, la stance de la 805.6) ; `EntryStateResolver` (task-85) —
  l'état d'entrée d'un objet, **écrit pour les unités et les tokens**, pas pour une rune ;
- `Service/GameSetup/RiftboundEffectCompiler.php` — le refus `unsupported_field:channel.target`
  (grep) ; `EffectStep` `#qui-accomplit` (task-97 : QUI accomplit voyage par un RANG, jamais par un
  siège — `performerRole`, les quatre effets qui l'acceptent : défausse, Burn, point, token) ;
- `Game/Effect/EffectExecutor.php` — les handlers `burn` (440, `#le-burn` : « *QUI brûle est le
  siège qui ACCOMPLIT l'action, 411.1* ») et `draw` : **le patron** ;
- `TargetRequirement::$zoneOwner` (task-99) — « à qui est la zone » ; le rôle `owner_of_binding`
  (task-94, « *its owner plays it* », 411.1) ;
- `document/sections/407-game-actions.md` — le bloc 430 ; `tests/.../EffectExecutorTest.php`.

## Spécification — deux tranches, un commit chacune

### T1 — l'état d'entrée (430.2) et le contrôleur qui channel (six cartes)

1. Le compilateur lit `channel.target` (le nom du champ est celui de la grammaire, à vérifier dans
   l'artefact : il porte l'ÉTAT — `exhausted` — et le JOUEUR) et produit un `EffectStep` `channel`
   avec `amount` et `entersExhausted: bool` ; `EffectExecutor::channel()` prend N runes du dessus du
   Rune Deck du siège qui accomplit (430.1), les pose à la Base et pose `exhausted` **une fois**
   (430.2) ; « *as many as possible* » (430.3) borne comme le Burn (440.4, « *une borne NATURELLE* »).
2. **⚖️ n°1 — ce que la tâche de tour et l'effet partagent** : **option A (recommandée)** — UNE Game
   Action `Channel` (430.1) appelée par la tâche `ChannelRunes` (deux runes, prêtes, 316.2) et par le
   handler (N runes, exhausted ou non) — « *un champ ne se calcule jamais deux fois* » ; la tâche ne
   change pas d'un pas (le compte de snapshots par partie ne bouge pas, ce qu'une remesure vérifie) ;
   **option B** — un second déplacement de rune écrit dans le handler : deux chemins vers la Base.
3. **Le fait crié** : `GameEvent::Channel` s'il existe (`grep`), sinon vérifier au backlog qu'aucune
   carte n'écoute « *when you channel* » — un cri sans écouteur n'entre pas (la stance de `burn_out`).
4. Tests : Stormclaw Ursine pose une rune **exhausted** à la Base de son contrôleur et le Rune Deck
   perd une carte ; Tasty Faefolk en pose deux et pioche ; un Rune Deck à une carte en channelle une
   (430.3) ; la tâche de tour rend toujours deux runes **prêtes** par le même geste.

### T2 — QUI channel (411.1) : le propriétaire d'un binding, et chaque joueur

5. **⚖️ n°2 — le joueur désigné par la carte** : **option A (recommandée)** — `channel` rejoint les
   quatre effets qui acceptent d'être accomplis par un autre (`EffectStep` `#qui-accomplit`, task-97
   : défausse, Burn, point, token), par les DEUX rôles que le corpus écrit — `owner_of_binding`
   (Retreat : « *its owner* », le propriétaire de l'unité rendue, la lecture de la 94) et
   `each_player` (The Papertree : un pas par siège dans l'ordre du tour, la stance de « N tokens sont
   N questions » — sans question ici) ; **option B** — les deux cartes en réserve : Retreat est un
   sort d'Origins que des listes jouent, et « *each player* » est la forme la plus simple de la 411.1.
6. Tests : Retreat rend l'unité et fait channeler **son propriétaire**, pas le contrôleur du sort
   (une unité volée par `gain_control` n'a pas d'occupant — le test se fait sur une unité amie et
   sur le contrôleur adverse d'un sort qui rend une unité ennemie, si un texte du corpus l'écrit,
   sinon sur le seul cas ami) ; The Papertree fait channeler les deux sièges, chacun de SON Rune
   Deck, dans l'ordre du tour.

### Documentation et mesure

7. Coverage avant/après, somme close des 10 (le nœud sous mode compris ; chaque second obstacle
   nommé — Baccai Witherclaw est un `[Empowered]` sur un `[Deathknell]`, Grand Duelist un « you may »
   à coût, Black Rose Dignitary un `[Assault]`), la paire CPU retenue avant/après, Lux/Garen
   identique (à vérifier — Lux Proving Grounds est un deck d'Origins) ; ce dossier ;
   `.agent/moteur.md` (une ligne : `channel` est le cinquième effet accompli par un joueur désigné ;
   et la Game Action unique si ⚖️ n°1 A) ; `make rules-index` ; `make measures-index`.

## Hors périmètre — nommé

- **« *channel a rune from your trash* »** ou toute origine autre que le Rune Deck : aucun occupant ;
- **un `channel` dont le MONTANT est dérivé** (« *for each* ») : aucun occupant ;
- **`[Accelerate]` de Tasty Faefolk** : entré par la 805 (task-42), rien à faire ;
- tout JS/CSS.

---

## Livrée — 2026-09-12

Deux tranches, deux commits, **zéro schéma** : une rune channelée est une `CardInstance` à la Base
avec son `exhausted` (414.1), que le plateau porte déjà, et `EffectStep` est un objet de
**compilation** qu'aucun snapshot ne sérialise.

**Les deux ⚖️ ont été tranchés option A par Raulnet le 2026-09-12, et le premier était déjà à
moitié écrit** : `Game/Action/Channel.php` existait comme Game Action de la 430.1 depuis la
task-60, avec son `$exhausted` en paramètre et **aucun appelant pour lui** — son docblock disait
« *a card-effect stipulation with no caller yet* ». Il en a un.

## Mesures

<a id="mesures"></a>

### Couverture — `make effects-coverage`

| Moment | jouables avec effet | exécutables sans effet | refusées | inertes |
|---|---|---|---|---|
| avant (main `4222d9c0`) | 76 | 436 | 668 | 4 |
| après T1 | 76 | 445 | 659 | 4 |
| après T2 | **77** | **446** | **657** | **4** |

`make test` : **3 049 tests / 56 633 assertions** avant, **3 062 / 56 635** après (13 tests neufs ;
les assertions bougent à peine, cinq tests datés ayant échangé des assertions contre des lignes de
liste). `make stan`, `make cs`, `make test-suites-check` propres.

**Le backlog ne porte plus AUCUNE ligne `channel`** : `unsupported_field:channel.target` (9),
`unsupported_field:optional:channel` (1) et `unsupported_node:choice:mode:1:unsupported_field:
channel.target` (1) ont toutes disparu de `var/mechanics-backlog-riftbound.md`.

<a id="somme-close-107"></a>
### La somme close — ONZE cartes, pas dix

Le cadrage nommait **9 cartes + 1 nœud sous mode**. Il y en a **onze**, et la onzième est un écart
au cadrage nommé plutôt que passé sous silence.

| Carte | Ce qu'elle écrit | Rôle | Issue |
|---|---|---|---|
| `ogn-216-298` — Soaring Scout | « *[Deathknell] — Channel 1 rune exhausted* » | contrôleur | **entre** (T1) |
| `unl-152-219` — Black Rose Dignitary | idem, sous un `[Assault]` | contrôleur | **entre** (T1) |
| `ogn-137-298` — Stormclaw Ursine | « *When you play me, channel 1 rune exhausted* » | contrôleur | **entre** (T1) |
| `ogn-075-298` — Tasty Faefolk | « *[Deathknell] — Channel 2 runes exhausted and draw 1* » | contrôleur | **entre** (T1) |
| `ven-078-166` — Baccai Witherclaw | « *[Empowered] [Deathknell] Channel 2 runes exhausted* » | contrôleur | **entre** (T1) |
| `sfd-205-221` — Grand Duelist | « *you may exhaust me to channel 1 rune exhausted* » | contrôleur | **entre** (T1) |
| `sfd-251-221` — Grand Duelist | idem | contrôleur | **entre** (T1) |
| `ogn-155-298` — Qiyana, Victorious | le nœud sous le **mode 1** d'une liste à puces (355.3) | contrôleur | **entre** (T1) |
| `ogn-288-298` — Startipped Peak | « *you may channel 1 rune exhausted* » | contrôleur | **entre** (T1) — **pas dans le cadrage** |
| `ogn-104-298` — Retreat | « *Return a friendly unit to its owner's hand. **Its owner** channels 1 rune exhausted* » | `owner_of_binding` | **entre** (T2) |
| `sfd-219-221` — The Papertree | « *When you hold here, **each player** channels 1 rune exhausted* » | `each_player` | **entre** (T2) |

**ONZE sur onze. Aucune n'a de second obstacle**, ce qu'aucune prédiction n'aurait donné : le
cadrage annonçait trois seconds obstacles possibles (le `[Empowered]` de `Baccai Witherclaw`, le
« you may » à coût des `Grand Duelist`, l'`[Assault]` de `Black Rose Dignitary`) et les trois
étaient déjà écrits. C'est la leçon que `RiftboundPlayableCardsTest` répète depuis la task-25 lue
dans l'autre sens — **un refus nomme la marche du dessus, jamais la seule qui reste**, et il faut
la **mesurer** plutôt que la prédire.

**La ONZIÈME n'était pas dans le cadrage parce qu'elle ne portait pas le même refus** :
`Startipped Peak` écrit son `channel` sous un « *you may* » (383.3.a.3), donc son premier refus
était `unsupported_field:optional:channel` et non `channel.target` — une ligne à part du backlog,
qu'un relevé par **détail de refus** ne pouvait pas rapprocher de la famille. C'est le même champ
qui la débloque, et c'est elle qui déplace la paire de référence.

### Ce qui reste refusé porte son nom

**Aucun de ces refus n'a d'occupant qui ne bute pas ailleurs**, et chacun nomme son chantier :

| Refus | Ce qu'il faudrait |
|---|---|
| `channel.source:controller` | rien — il dit le défaut, et l'accepter sans le vérifier ferait passer un rôle que personne n'a lu |
| `channel.source:chosen_player` | un joueur DÉSIGNÉ (355.9.a) sur un `channel` : la task-97 l'a écrit pour quatre effets, pas pour celui-ci |
| `channel.source:event_param` | une charge utile d'événement qui porte un JOUEUR (la famille F de la task-71) |
| `channel.target:determiner:{x}` | une clause qui décrit autre chose qu'« *a rune* » |
| `channel.target:{quantity,zone,reference}` | une origine autre que le Rune Deck (430.1 n'en connaît aucune) ou une quantité portée par la clause |
| `channel.target:filter:{champ}` | une restriction sur ce qu'on channelle, que la 430.1 ne laisse pas écrire |
| `channel.enterExhausted:malformed` | rien — un artefact incomplet |

<a id="deux-listes-107"></a>
### L'écart entre les deux listes jouables bouge — 18 → 19

`RiftboundPlayableCardsTest` `#deux-listes` : les **cinq** entrantes de la tranche 1 qui atteignent
une main (`Soaring Scout`, `Stormclaw Ursine`, `Tasty Faefolk`, `Black Rose Dignitary`,
`Baccai Witherclaw`) entrent dans les **deux** listes — aucune ne cible —, donc l'écart ne bouge
pas d'un cran. `Retreat` **cible** l'unité qu'elle rend (355.8), donc elle n'entre que dans la
seconde : **18 → 19**, le premier mouvement de cet écart depuis la task-101 et la douzième fois que
seul le **ciblage** le déplace.

Les quatre autres entrantes n'atteignent aucune main : `Qiyana, Victorious` et les deux
`Grand Duelist` sont des **Legends** (107.4.d), `Startipped Peak` et `The Papertree` des
**Battlefields** — le montage les pose.

### Trois gardes datés REMESURÉS, jamais corrigés

| Garde | avant | après | ce qui a bougé |
|---|---|---|---|
| `RiftboundPlayableCardsTest` — la somme close des « you may » | 43 | **42** | `Startipped Peak` quitte la somme et ENTRE |
| `RiftboundPlayableCardsTest` — les quatre écoutantes de `became_mighty` | 4 refusées | **2 refusées** | les deux `Grand Duelist` finissent leur descente, entamée aux tasks 25, 80 et 81 |
| `RiftboundUseRestrictionTest` — les `[Empower]` offrables dont la carte compile | 20 | **21** | `Baccai Witherclaw`, seule entrante de cette task ici |

Le second vaut d'être lu : le test s'appelle toujours
`test_the_four_became_mighty_listeners_are_refused_again` et **la moitié de son titre a cessé
d'être vraie**. Il est gardé sous ce nom avec la phrase qui le dit, parce que ce qu'il mesure est
la **descente** d'une carte de marche en marche et non un compte — quatre tasks, quatre marches,
et celle-ci est la dernière.

<a id="duree-cpu-107"></a>
### CPU contre CPU — deux paires, 30 parties, graines 1..30, ZÉRO gel

| Paire | Moment | Victoires | Pas | Terminées | `channel` résolus |
|---|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | avant | 14-16 | 17 040 | 30/30 | — |
| | après T1 | 14-16 | 17 270 | 30/30 | 37 |
| | après T2 | **14-16** | **17 270** | **30/30** | **37** |
| Lux Infinite 1 / Ambessa Fox And Wolf | avant | 0-30 | 16 065 | 30/30 | — |
| | après T1 | 0-30 | 17 606 | 30/30 | 96 |
| | après T2 | **1-29** | **17 232** | **30/30** | **154** |

**La paire de référence a bougé, et la carte est nommée** : `Lux Proving Grounds` pose
`Startipped Peak` (ogn-288-298), dont le « *you may channel 1 rune exhausted* » cesse d'être
refusé. Le score et les **demi-tours graine par graine** sont **identiques** — 17, 21, 21, 22, 20,
25, 25, 29, 18, 23, 23, 19, 20, 18, 18, 19, 27, 22, 19, 22, 19, 23, 21, 24, 23, 21, 27, 21, 20, 21
— et ce qui monte est le nombre de **pas** (+230) et de **résolutions** (635 → 672) : la même
partie, avec un pas de résolution de plus là où la carte tient. La tranche 2 ne la touche pas
d'un pas : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte `Retreat` ou
`The Papertree`.

**La paire d'entrantes a été choisie pour en JOUER quatre** — `Lux Infinite 1` porte
`Soaring Scout`, `Retreat` et `The Papertree`, `Ambessa Fox And Wolf` porte `Retreat` et
`Qiyana, Victorious`. Les deux tranches se lisent dans son tableau d'effets résolus : `channel`
apparaît à la T1 (96) et **monte à 154** à la T2, quand `return` (39) apparaît avec `Retreat`.
L'issue passe de 0-30 à 1-29 — une partie sur trente, dans le bruit, et c'est le genre de
mouvement qu'une carte de plus produit.

**Zéro gel des deux côtés, aux quatre passages** : 30/30 terminées à chaque fois.

<a id="la-tache-de-tour-ne-gagne-aucun-pas"></a>
### La tâche de tour ne gagne AUCUN pas — le critère de l'ADR 0008

Le ⚖️ n°1 tient parce que la Game Action est **partagée** et non dupliquée : la tâche
`ChannelRunes` (316.2) appelle `Channel::fromRuneDeck()` avec son défaut, le handler d'effet
l'appelle avec ce que la carte stipule, et aucun des deux ne déplace une rune autrement. Le pas
de phase reste **un** — `RiftboundTurnEngineTest::test_the_channel_phase_puts_two_readied_runes_on_the_board()`
tient les deux runes **prêtes** dans un seul `perform()`, et la 485.7 (la rune de plus du second
joueur) passe par le même geste.

La remesure le vérifie plutôt que de le promettre : les **demi-tours par graine** de la paire de
référence sont identiques au chiffre près avant et après. Un découpage de la tâche en deux pas les
aurait fait bouger sur les **trente** parties, y compris celles où aucune carte ne channelle.

## Journal des .agent

`.agent/moteur.md` — deux entrées au présent, et rien d'autre :

- `#letat-dentree` gagne `#letat-dentree-dune-rune` — une rune channelée a son propre état d'entrée
  (430.2), qui ne passe par aucune des quatre sources de la 359.2.c, et la clause « *a rune* » n'est
  pas une cible ;
- `#choisir-un-joueur` gagne une ligne : le `channel` est le cinquième effet qu'un autre siège
  accomplit, et il nomme son responsable deux façons de plus.

L'historique — les onze cartes, les gardes remesurés, les paires CPU — est **ici** ; la doctrine est
**là-bas**, au présent et en deux paragraphes.

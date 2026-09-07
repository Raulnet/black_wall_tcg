# Task 107 — QUI channel, et dans quel ÉTAT (430, 430.2, 411.1) : « *Channel 1 rune exhausted* », « *Its owner channels* », « *each player channels* »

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

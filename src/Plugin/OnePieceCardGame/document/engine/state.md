# Le contrat d'état 1.2 — ce qu'un snapshot One Piece porte

<a id="contrat"></a>

Une partie écrit **un snapshot par fait**
([ADR 0364](../../../../../docs/adr/0364-le-moteur-one-piece-sort-du-draft-par-les-contrats-du-core-un-snapshot-par-fait-e6-s-ouvre.md)),
et ce snapshot porte **l'état du moteur tel quel** : `Game/State/GameState::toArray()`, sans rien y ajouter ni en
retirer ([ADR 0365](../../../../../docs/adr/0365-un-snapshot-one-piece-porte-l-etat-tel-quel-les-mouvements-sont-servis-a-cote.md)).
Ce fichier dit chaque clef telle que le code l'écrit, et la règle qu'elle cite. La forme est tenue par
[`Resources/Schema/GameState.schema.json`](../../Resources/Schema/GameState.schema.json), la relecture par
[`Game/State/GameStateVersion.php`](../../Game/State/GameStateVersion.php).

## La version

<a id="version"></a>

- **`1.2`** est `GameStateVersion::CURRENT`, ce que `game_snapshots.schema_version` reçoit — **à côté** du payload,
  jamais dedans ; le `$comment` du schéma nomme la même. **Un payload `1.1` se relit tel quel**, sa graine entière :
  la 1.2 ne fait que permettre `seed: null` ([plus bas](#seed-null)), et un payload `1.1` ou `1.0` qui le porterait
  lève. **Un payload `1.0` se relit encore** : il n'a pas `lastGestureTurn`, que la relecture écrit au tour d'avant le
  sien (`turn − 1`, `0` avant le premier) — un compte de tours passés à zéro, le tour en cours pouvant encore l'être
  ([plus bas](#last-gesture-turn)).
- **La relecture lève** (`GameStateVersion::read()`) sur une version inconnue, et sur un payload qu'elle ne réécrirait
  pas à l'identique : une clef manquante, un type faux, une valeur hors d'un vocabulaire fermé (ce que
  `GameState::fromArray()` refusait déjà), **et** une clef que l'état ne lit pas ou une clef écrite là où l'état
  n'écrit rien (`blocked: false`). Les objets se comparent clefs triées, l'ordre d'une liste compte.
- **La relecture qui reprend une partie** (`GameStateVersion::resume()`) est `read()` plus une question : les artefacts
  `CardAst` servis sont-ils ceux que l'état nomme (`artefacts`, [plus bas](#artefacts)) ? Sinon elle lève
  `OtherArtefacts` en nommant les deux versions : la partie se relit, elle ne se reprend pas
  ([ADR 0366](../../../../../docs/adr/0366-le-contrat-d-etat-one-piece-1-0-garde-outcomes-revealed-et-number-et-nomme-la-version-des-artefacts.md)).
- **Une clef n'est présente que quand elle dit quelque chose** pour les drapeaux et les champs facultatifs ci-dessous
  (« écrit seulement vrai », « seulement non vide ») : l'absence est la valeur par défaut, jamais `false` ni `[]`.

## La racine

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `seed` | la graine de la partie, la seule source de hasard (`Chance`) ; `null` pour une partie dont les tirages sont déclarés ([plus bas](#seed-null)) | — |
| `artefacts` | la version des artefacts `CardAst` qui jouent la partie ([plus bas](#artefacts)) | — |
| `draws` | le nombre de tirages déjà faits sur la graine : un rejeu retombe sur les mêmes | — |
| `policyPicks` | le compteur de hasard de la politique de chaque siège, `[siège 0, siège 1]` : les tirages qu'elle a déjà faits ([plus bas](#policy-picks)) | — |
| `turn` | le tour, `0` avant le premier | `5.2.1.8`, `6.1.1` |
| `lastGestureTurn` | le dernier tour où un geste qui compte a été fait, `0` avant le premier ([plus bas](#last-gesture-turn)) | ADR 0462 |
| `firstPlayer` | le siège qui joue en premier, `null` avant qu'il soit annoncé | `5.2.1.5` |
| `activeSeat` | le joueur au tour actif, `null` avant le premier tour | `6.1.1` |
| `phase` | `refresh`, `draw`, `don`, `main`, `end`, ou `null` avant le premier tour | `6.2` → `6.6` |
| `battle` | le combat en cours, ou `null` ([plus bas](#battle)) | `7.1` |
| `outcome` | la fin, ou `null` ([plus bas](#outcome)) | `1.2` |
| `pending` | **la** demande en attente, ou `null` ([plus bas](#pending)) | — |
| `effects` | les effets en cours, une liste ([plus bas](#effects)) | `8.1.3`, `4.9.2` |
| `resolution` | les effets entre leur fenêtre et leur fin, `null` quand rien n'est en vol ([plus bas](#resolution)) | `8.6` |
| `seats` | les deux sièges, `0` puis `1` ([plus bas](#seats)) | `3.1.1` |

Toutes ces clefs sont **toujours** écrites, `null` compris.

## La version des artefacts — `artefacts`

<a id="artefacts"></a>

Le numéro du schéma `CardAst` que déclarent les artefacts des cartes des deux listes (`schemaVersion`, `1.10`
aujourd'hui ; `Game/Card/ArtefactFiles::version()`, qui lève si ces artefacts en déclarent deux) : écrit à l'origine par
`DraftRules::origin()`, recopié tel quel dans chaque état. Les effets de l'état (`effects[].source.effect`, la file,
`designated`) sont nommés par les identifiants que ces artefacts leur donnent ; un correctif du compilateur qui les
renumérote sans monter le schéma ne change pas la version, une limite acceptée
([ADR 0369](../../../../../docs/adr/0369-la-mise-en-place-one-piece-s-ecrit-en-trois-snapshots-la-clef-artefacts-porte-le-numero-du-schema.md)).
Elle entre dans la 1.0 sans en changer le numéro, aucun snapshot d'une partie jouée n'ayant été écrit avant elle
([ADR 0366](../../../../../docs/adr/0366-le-contrat-d-etat-one-piece-1-0-garde-outcomes-revealed-et-number-et-nomme-la-version-des-artefacts.md)).

## Une partie sans graine — `seed: null`

<a id="seed-null"></a>

**`seed: null` est une partie dont les tirages ne sont pas tirés mais déclarés** (one-piece E5/5.4,
[ADR 0495](../../../../../docs/adr/0495-la-graine-nulle-one-piece-est-null-contrat-d-etat-1-2-et-rng-seed-nullable-dans-le-core.md)) :
la déclaration n'est pas dans l'état, elle est persistée à côté de la session par la fabrique
(`Service/GameSetup/OnePieceDeclaredGames`, qui ne crée qu'en environnement `test`) dans la table du plugin
[`one_piece_declaration`](../../.agent/database.md#declaration), relue par tout processus qui joue la session
([ADR 0498](../../../../../docs/adr/0498-une-partie-de-fixture-one-piece-porte-sa-declaration-le-serveur-de-l-e2e-la-relit.md)),
et indexée par les rangs que l'état porte déjà — `draws` pour un tirage, `policyPicks[siège]`
pour une réponse d'un siège CPU —, si bien qu'un retour arrière la reprend au bon rang. Un tirage ou une réponse CPU
qu'elle ne porte pas lève : `Chance` et `PolicyChance` ne tirent rien sans graine. `game_sessions.rng_seed` est
`null` avec elle. Comment en déclarer une : [la fiche E5/5.4](../../../../../docs/tasks/one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md#declarer-une-partie).

## Le compteur de hasard du CPU — `policyPicks`

<a id="policy-picks"></a>

Deux entiers, siège 0 puis siège 1 : le nombre de tirages que la politique du siège a déjà faits sur la graine de la
partie (`Policy/PolicyChance`, sa propre chance, jamais celle du jeu) — pour une partie sans graine, le rang de la
prochaine réponse déclarée du siège ([plus haut](#seed-null)). `[0, 0]` à l'origine ; **écrit par chaque
réponse d'un siège CPU** (`State/StatePolicy::picked()` — `Run/DraftGame` et `Service/GameSetup/OnePieceSessionAdvance`),
recopié tel quel par toute règle ; un siège humain le laisse à 0. Il est dans l'état pour qu'un snapshot seul reprenne
un siège CPU sur les mêmes tirages, retour arrière compris
([ADR 0372](../../../../../docs/adr/0372-un-enchainement-de-phases-one-piece-ecrit-un-snapshot-le-compteur-de-hasard-du-cpu-vit-dans-l-etat.md)) ;
il entre dans la 1.0 sans en changer le numéro. **Aucune règle ne le lit, et la projection ne le sert à aucun siège.**
Un rejeu des faits (`Referee::replay()`) ne demande rien à une politique et le laisse à `[0, 0]` : la comparaison d'une
partie à son rejeu se fait sans lui (`StatePolicy::engine()`).

## Le dernier geste qui compte — `lastGestureTurn`

<a id="last-gesture-turn"></a>

Le tour où le joueur au tour actif a pour la dernière fois joué une carte, déclaré une attaque, activé un effet, répondu
à une demande d'effet ou remis le compte à zéro (`reset_idle_turns`, [ADR 0469](../../../../../docs/adr/0469-quatre-reponses-de-raulnet-sur-la-partie-nulle-one-piece-et-une-action-qui-remet-le-compte-des-tours-passes-a-zero.md))
(`Game/End/CountedGestures`), `0` avant le premier ; toute autre règle le recopie. La partie nulle de six tours passés
de suite, trois par joueur, se lit dessus — **une règle de la plateforme**, aucun numéro du règlement
([ADR 0462](../../../../../docs/adr/0462-une-partie-one-piece-est-nulle-quand-les-deux-joueurs-passent-leur-tour-trois-fois-de-suite.md),
[ADR 0463](../../../../../docs/adr/0463-trois-reponses-de-raulnet-sur-la-partie-nulle-one-piece-une-don-donnee-ne-compte-pas-un-compte-commun-le-compte-montre.md)).
Le compte n'est pas stocké : c'est le tour moins cette clef (`Game/End/IdleTurns`), et la projection le sert
([`idleTurns`](#idle-turns)). Entrée par la `1.1`.

## Un siège — `seats[]`

<a id="seats"></a>

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `seat` | `0` ou `1` | — |
| `zones` | les sept zones qui tiennent des cartes, toujours toutes, dans l'ordre `deck`, `hand`, `trash`, `leader`, `character`, `stage`, `life` ; chacune une liste dont **l'indice 0 est le dessus** | `3.2`, `3.4` → `3.8`, `3.10` |
| `don` | les DON!! du siège, dans l'ordre de leur identité | `5.1.2` |
| `leaderDamagedWithoutLife` | un dégât a été infligé au Leader sans Vie — écrit seulement `true` | `7.1.4.1.1.1`, `9.2.1.1` |
| `battled` | les cartes du siège qui ont combattu un Personnage adverse ce tour — écrit seulement non vide | ADR 0306 |

Le deck DON!! (`3.3`) et la zone de Coût (`3.9`) ne sont **pas** des zones écrites : ce sont les DON!! dont l'état le
dit.

**Une carte** (`zones.*[]`, et `resolution.outside[]`) :

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `id` | l'identité, `s0-c00` le Leader, `s0-c01` → `s0-c50` le deck dans l'ordre de la liste | — |
| `card` | le numéro imprimé (`OP01-001`), seul lien vers la carte imprimée | — |
| `arrived` | le tour où la carte est entrée dans sa zone, `0` pour la mise en place | `3.7.4` |
| `state` | `active` ou `rested`, écrit seulement dans une zone orientée (Leader, Personnage, Lieu) | `4.4.1` |
| `faceUp` | une carte de Vie posée face visible — écrit seulement `true` | `3.10.2.1` |

**Une DON!!** (`don[]`) : `id` (`s0-d01` → `s0-d10`) ; `state`, `deck` (`3.3`), `active` (`4.4.1.1`), `rested`
(`4.4.1.2`) ou `given` (`4.4.2`) ; `holder`, la carte qui la porte, **présent exactement quand** `state` est `given`
(`6.5.5.1`). La carte ne liste pas ses DON!!.

## Le combat — `battle`

<a id="battle"></a>

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `step` | `attack`, `block`, `counter`, `damage`, `end` | `7.1.1` → `7.1.5` |
| `attacker` | l'identité de la carte qui attaque | `7.1.1.1` |
| `target` | l'identité de la cible, `null` entre la déclaration et le choix | `7.1.1.2` |
| `damages` | les dégâts que le combat gagné doit encore infliger — écrit seulement non nul | `7.1.4.1.1`, `10.1.2.1` |
| `replacement` | `asked` ou `settled`, le remplacement de ce dégât — écrit seulement non nul, jamais sans `damages` | `8.1.3.4.1` |
| `blocked` | un `[Bloqueur]` dont les effets « en bloquant » se résolvent — écrit seulement `true` | `7.1.2.2` |
| `ending` | les effets « à la fin de ce combat » ouverts — écrit seulement `true` | `7.1.5.2` |
| `checked` | l'identité de la carte de Vie qu'un dégât a prise et dont le `[Déclenchement]` n'est demandé qu'après les effets « When … deals damage to your opponent's Life » que ce dégât a ouverts ; la carte reste sur le dessus de sa Vie — écrit seulement non nul ([`DamageEvents`](README.md#degats-infliges)) | `7.1.4.1.1.2`, FAQ `qa_op03` |

## La fin — `outcome`

<a id="outcome"></a>

`result` (`victory`, `1.2.1` ; `double_defeat`, `9.2.1` ; `draw`, `11.1.1.1`), `winner` (le siège, `null` hors d'une
victoire), `causes` (une par siège, `null` pour le vainqueur : `no_life` `9.2.1.1`, `deck_out` `9.2.1.2`,
`concession` `1.2.3`, `card_effect` `1.2.5`, `loop` `11.1.1.1`, `idle_turns` — un `draw`, les deux sièges la
portant — ADR 0462, une règle de la plateforme). La relecture refuse un résultat, un vainqueur et des
causes qui ne s'accordent pas.

## La demande — `pending`

<a id="pending"></a>

`kind`, un des douze genres de `Request/RequestKind` (chacun cite sa règle) ; `seat`, le siège qui doit répondre ;
`about`, les identités sur lesquelles elle porte (jamais un numéro) ; `amount`, le nombre qu'elle porte (le X de
« jusqu'à X »), `null` sinon. Toujours ces quatre clefs. La demande `pay` est servie par le tampon de paiement et
n'entre pas dans l'état ([plus bas](#ce-qui-n-y-est-pas)).

## Les effets en cours — `effects[]`

<a id="effects"></a>

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `seat` | le siège de l'effet | — |
| `source` | `{card, effect}` : la carte et l'identifiant de l'effet dans son artefact | — |
| `modifies` | `power` `2.6.3`, `cost` `2.7.6`, `base_power` `4.9.2.1`, `base_cost` `4.9.2.2`, `keyword` `10.1`, `negate` `8.2.1.1`, `cannot` `1.3.3`, `deferred` `6.6.1.1`, `can` `7.1.1.2` | `ModifiedValue` |
| `amount` / `count` | pour une valeur, un nombre **ou** l'identifiant du `Count` à compter à chaque lecture — exactement un des deux | `1.3.6` |
| `keyword` / `window` / `verb` | pour un nom : le mot-clef accordé (`keyword`, `can`), la fenêtre invalidée ou différée (`negate`, `deferred`), le verbe interdit (`cannot`) | — |
| `cards` | les cartes auxquelles l'effet s'applique, vide pour un effet sur un joueur | `3.1.6` |
| `until` | la durée : `this_turn` `6.6.1.2`, `this_battle` `7.1.5.3`, `until_start_of_your_next_turn` `6.2.1`, `until_end_of_opponents_next_turn` et `until_end_of_opponents_next_end_phase` `6.6.1.3`, `next_refresh_phase` `6.2.4` | `EffectDuration` |
| `player` | le joueur dont les effets sont visés, présent exactement quand `cards` est vide | — |

## La résolution — `resolution`

<a id="resolution"></a>

`null` quand ses sept parties sont vides. Sinon :

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `queue` | les effets dont la fenêtre est ouverte et qui attendent, dans l'ordre d'ouverture | `8.6.1`, `8.6.3` |
| `current` | l'effet en cours de résolution, ou `null` | `8.6` |
| `outcomes` | ce que sont devenus les effets ouverts **depuis le dernier fait** : `executed`, `skipped` (avec `cause` `ast` ou `moteur` et `missing`, parfois `node`) ou `not_activated` (avec `missing`, la règle qui l'a écarté) — vidé avant chaque fait | — |
| `outside` | les cartes dans aucune zone pendant l'activation de leur `[Déclenchement]` — écrit seulement non vide | `10.1.5.3` |
| `activated` | les `{card, effect}` `[Une fois par tour]` activés ce tour, et les `end_of_your_turn:{effect}` ouverts ce tour — écrit seulement non vide | `10.2.13.1`, `6.6.1.1.1` |
| `knockOut` | le K.O. qui attend la réponse à un remplacement — écrit seulement quand il y en a un | `8.1.3.4.1` |
| `revealed` | les cartes qu'un effet a révélées d'une zone secrète depuis le dernier fait — écrit seulement non vide | `11.2.1` |

**Un effet en file** (`queue[]`, `current.effect`, `knockOut.applying`) : `seat`, `card` (l'identité), `number` (le
numéro de cette carte), `effect` (l'identifiant de l'effet dans l'artefact), `window` (la fenêtre qui l'a ouvert),
`together` (le groupe ouvert ensemble, écrit seulement non nul).

**L'effet en cours** (`current`) : `effect`, `next` (l'instruction suivante), `designated` (ce que chaque nœud a
désigné, par identité — un nœud suivi de `.top`, `.chosen` ou `#owner{siège}` garde une seconde désignation du même
nœud, la dernière l'ordre qu'un propriétaire a donné à ses cartes, `Resolve/OwnersOrder`), `decisions` (une instruction
facultative appliquée ou refusée), `blocked`, `chosen` (les nombres annoncés, `1.3.5`, écrit seulement non vide).
`designated` et `decisions` sont toujours écrits, même vides.

**Le K.O. en attente** (`knockOut`) : `seat`, `card`, `byEffectOf` (le siège de l'effet qui K.O., `null` en combat),
`declined` (les sièges qui ont refusé leur remplacement), `then`, `applying`, `chosen`, et `to` (la zone où la carte
va, une valeur de `ZoneKind`), `top` et `faceUp` (`3.10.2`) écrits seulement quand ils disent quelque chose.

## Ce qui n'y est pas

<a id="ce-qui-n-y-est-pas"></a>

**Rien de dérivé** (ADR 0365). Chacune de ces valeurs a été cherchée dans le code : elle se recalcule à chaque
lecture, et aucune ne s'écrit dans l'état.

| Ce qui n'est pas stocké | Où cela se recalcule |
|---|---|
| la puissance courante | `Battle/CurrentPower` par `Effect/DerivedValue` : la carte imprimée, les DON!! données pendant le tour de leur propriétaire (`6.5.5.2`), `effects` et les effets permanents |
| le coût courant | `Play/CurrentCost` par `Effect/DerivedValue` |
| les mots-clefs qu'une carte a | `Effect/CurrentKeywords` : portés par son texte, ou accordés (`effects[].modifies: keyword`) |
| les comptes (`Count`) | `Effect/FieldCounts`, au moment de la lecture — `effects[].count` n'en garde que l'identifiant |
| les actions légales | `Request/LegalActionSources`, l'offre d'une demande servie à chaque appel |
| la projection par siège | `Service/GameSetup/OnePieceProjection`, à chaque lecture ([plus bas](#projection)) : l'état est complet, l'identité et l'ordre des cartes cachées gardés |
| le deck DON!! et la zone de Coût | les DON!! dont `state` le dit |

`GameStateTest` refuse toute clef de l'état sérialisé qui porterait une puissance ou un coût, et `GameStateContractTest`
vérifie, sur chaque état des soixante-dix parties de `make onepiece-draft-measure`, que l'état relu sert la même offre
et donne le même état suivant que celui que la partie tenait.

Ne sont pas non plus dans le snapshot :

- **le fait** qui a produit l'état — il va dans `session_decisions` ;
- **le tampon de paiement**
  ([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
  celui d'un siège humain vit dans sa ligne `one_piece_payment_buffer`, sans historique
  ([ADR 0363](../../../../../docs/adr/0363-le-tampon-de-paiement-one-piece-d-un-humain-vit-dans-une-ligne-en-base-sans-historique.md),
  [plus bas](#payment)) ;
- **les mouvements que l'écran anime**, servis à côté de l'état, jamais stockés (ADR 0365).

## Ce qu'un siège en voit — la projection

<a id="projection"></a>

La projection n'est jamais stockée : `GameSessionPlayInterface::project(…, forSeat)` la calcule à chaque lecture
(`Service/GameSetup/OnePieceProjection`, `OnePieceSeatMask`, `OnePieceHiddenCards`,
[fiche E5/4.5](../../../../../docs/tasks/one-piece/E5-moteur/4.5-la-projection-par-siege.md)). Pour un siège
(`masked: true`), chaque clef de l'état reste à sa place, ce que le siège ne voit pas en moins ; sans siège
(`forSeat: null`), l'état entier, `policyPicks` excepté.

**Une carte cachée** est servie `{"id": "s1-hand-03", "hidden": true}` : son nom est sa **place** (siège, zone, rang
depuis le dessus), jamais son identité — ni numéro, ni tour d'arrivée. Le nombre de cartes de chaque zone reste servi
(`3.1.4`). Toute autre mention d'une carte cachée est son nom de place ; une mention qui porterait son numéro ou son
effet n'est pas servie du tout.

| Clef | Ce qu'un siège en voit | Règle |
|---|---|---|
| `seed`, `draws` | **rien** : avec la graine, les mélanges — donc les deux decks et les deux mains — se recalculent | `3.2.2` |
| `policyPicks` | **rien**, ni un siège ni l'appelant sans siège | ADR 0372 |
| `artefacts`, `turn`, `lastGestureTurn`, `firstPlayer`, `activeSeat`, `phase`, `outcome` | tels quels | — |
| `pending` | la demande **s'il est le siège interrogé** ; `null` sinon, une demande `trigger` comprise — sauf la demande **publique** : `discard_character` posée par l'action de jouer un sixième Personnage (aucun effet en cours de résolution), servie entière aux deux sièges ([ci-dessous](#demande-publique)) | `10.1.5.2`, `3.7.6.1` |
| `battle` | tel quel, `attacker` et `target` publics ; **sans `checked`**, posé seulement pour une carte de Vie à `[Déclenchement]` | `7.1`, `10.1.5.1` |
| `effects[]` | tels quels ; `cards` et `source.card` par leur nom de place quand la carte est cachée | `3.1.6` |
| `resolution.queue`, `outcomes`, `activated` | sans les entrées d'une carte cachée (leur numéro et leur effet la nommeraient) | `8.6` |
| `resolution.current` | tel quel si sa carte est visible, `null` sinon ; `designated` : les cartes de ses propres zones secrètes que son effet a désignées — celles qu'il regarde — en clair pour le siège de l'effet, par leur nom de place pour l'autre | `11.3.1`, `8.4.4.2` |
| `resolution.outside` | tel quel : une carte dont le `[Déclenchement]` est activé est révélée | `10.1.5.1` |
| `resolution.knockOut` | tel quel, les cartes cachées par leur nom de place, `applying` `null` si sa carte est cachée | `8.1.3.4.1` |
| `resolution.revealed` | `[{id, card}]` : l'identité et le **numéro** des cartes révélées depuis le dernier fait ; dans leur zone elles restent cachées, l'ordre que leur propriétaire leur donne ensuite au dessous du deck aussi | `11.2.1`, `3.1.8` |
| `seats[].zones.deck` | cachées, les deux decks, le sien compris — sauf les cartes de son deck que son propre effet regarde | `3.2.2`, `11.3.1` |
| `seats[].zones.hand` | la sienne en clair, celle de l'adversaire cachée — sauf la carte dont la demande publique parle | `3.4.2`, `3.4.3`, `3.7.6.1` |
| `seats[].zones.life` | cachées, les deux Vies, la sienne comprise — sauf une carte face visible, et la carte de sa Vie qu'une demande `trigger` lui pose | `3.10.2`, `3.10.2.1` |
| `seats[].zones.trash`, `leader`, `character`, `stage` | telles quelles | `3.5.2`, `3.1.5` |
| `seats[].don`, `battled`, `leaderDamagedWithoutLife` | tels quels, `holder` et `battled` par nom de place si la carte est cachée | `6.5.5.1` |

<a id="idle-turns"></a>

**Le compte des tours passés, `idleTurns`**, est servi à côté de l'état, **le même à chaque lecteur**, un siège comme
l'appelant sans siège (ADR 0463, point 3 — `Game/End/IdleTurns::served()`) : `turns`, les tours passés de suite et
**terminés** (le tour en cours ne compte qu'une fois fini), `limit` (`6`), `seats`, la part de chaque siège, siège 0
puis siège 1, et `seatLimit` (`3`). Toujours servi : à zéro partout avant le premier tour et dès qu'un geste a compté
dans le tour qui vient de finir ; `turns: 6` sur la partie qu'il a finie.

```json
{"turns": 4, "limit": 6, "seats": [2, 2], "seatLimit": 3}
```

**C'est là que se lit le compte que remet `reset_idle_turns`** : l'action est servie dans `legalActions` sous un
identifiant nu, sans valeur (`{"id": "reset_idle_turns", "kind": "reset_idle_turns", …, "value": null}`,
[ADR 0481](../../../../../docs/adr/0481-trois-reponses-de-raulnet-sur-la-remise-a-zero-du-compte-des-tours-passes-one-piece.md),
point 3) ; l'écran et l'appelant d'une politique CPU lisent le compte ici.

**À côté de l'état**, la projection sert `derived` — par identité visible du terrain et de la main que le siège voit :
`power`, `cost`, `keywords` (les `EffectKeyword` qu'elle a), `don` (les DON!! qui lui sont données), `donX` (le seuil
`[DON!! xX]` de chacun de ses effets qui en porte un, pour un Leader ou un Personnage du terrain, [ci-dessous](#seuil-don)),
une clef absente disant « pas de telle valeur » ([`OnePieceDerivedValues`](../../Service/GameSetup/OnePieceDerivedValues.php)) —, et
`awaiting`, `legalActions`, `arrangements` au seul siège interrogé. **Chaque action `declare_attack` de
`legalActions` porte `targets`** : les cartes que cet attaquant peut viser, celles que la demande `attack_target`
offrira une fois l'attaque déclarée — une vue, l'identifiant de l'action et le fait inchangés, rien dans un snapshot
([ADR 0384](../../../../../docs/adr/0384-une-attaque-one-piece-se-vise-puis-se-valide-a-l-ecran-les-cibles-sont-servies-avec-l-offre.md),
[`OnePieceLegalActions`](../../Service/GameSetup/OnePieceLegalActions.php#cibles)).

```json
{"id": "declare_attack:s0-c00", "kind": "declare_attack", "label": "Attaquer avec cette carte",
 "designates": ["s0-c00"], "value": null, "targets": ["s1-c00"]}
```

<a id="seuil-don"></a>

**Le seuil `[DON!! xX]` d'une carte du terrain** (`8.3.2.3`, `10.2.9.1`) est servi par `derived.donX`, une entrée par
effet de son texte compilé dont les conditions portent `don_x`, dans l'ordre de l'artefact : `effect` son identifiant,
`x` la valeur imprimée, `reached` si `x` DON!! ou plus sont données à la carte, par la lecture du moteur
(`Cost/Restrictions::donReached()`, celle que `failed()` demande). `reached` ne lit que cette condition, ni les autres
conditions de l'effet (`[Votre tour]`, `[Une fois par tour]`), ni sa négation (`8.2.1.1`). Clef absente d'une carte sans
tel effet, et de toute carte en main ; le terrain étant public, le même aux deux sièges et au spectateur
([`OnePieceDerivedValues#seuil`](../../Service/GameSetup/OnePieceDerivedValues.php),
[ADR 0490](../../../../../docs/adr/0490-trois-reponses-de-raulnet-sur-les-don-par-effet-a-l-ecran-le-seuil-atteint-s-illumine-la-languette-descend-la-don-redressee-devant-les-epuisees-one-piece.md)) —
une vue, rien dans un snapshot.

OP16-027 (« [DON!! x1] This Character gains +2000 power. ») au premier rang des soixante-dix parties où son seuil
s'atteint, cinq DON!! données dans le tour de son joueur (`demonstration-ace-rouge / demonstration-luffy-vert-bleu`,
graine 3) :

```json
"s1-c16": {"power": 9000, "cost": 2, "keywords": [], "don": 5,
  "donX": [{"effect": "t0", "x": 1, "reached": true}]}
```

**Une action dont le « si » de tête est faux porte `idle: true`**, écrit seulement vrai : offerte et légale, choisie
son coût se paie et rien ne se passe pour ce que le « si » gouverne — le « activable · sans effet » de l'écran (6.13),
une vue, l'identifiant et le fait inchangés (`LegalAction#idle`, [`OnePieceLegalActions`](../../Service/GameSetup/OnePieceLegalActions.php#idle)).

<a id="demande-d-effet"></a>

**La demande d'un effet** (`target`, `choice`, `order`) porte dans `awaiting`, à côté de ses quatre clefs, ce que
l'écran doit pouvoir dire ([`OnePieceEffectRequest`](../../Service/GameSetup/OnePieceEffectRequest.php#les-clefs),
[fiche E5/4.23](../../../../../docs/tasks/one-piece/E5-moteur/4.23-les-demandes-d-effet-servies-ce-que-l-ecran-doit-pouvoir-dire-et-leurs-reponses.md)) —
une vue, rien dans un snapshot :

| Clef | Ce qu'elle dit |
|---|---|
| `source` | `{card, effect, text}` : l'effet en cours qui demande, `text` son texte anglais tel que l'artefact le découpe ; `null` pour la demande d'un remplacement et pour `order` ; une carte que le lecteur ne voit pas, par sa place, `hidden: true`, `effect` et `text` nuls |
| `upTo` | l'offre permet moins que `amount` (« Ne rien choisir », une taille plus petite) : le nombre est un plafond |
| `declinable` | l'offre porte une réponse qui refuse (`ActionKind::declines()`) |
| `zones` | `[{key, min, max, ranked, destination, order}]`, les cases de chaque rangement (`arrangements`) : `chosen`, ou `top` et `bottom` pour un rangement avec côtés ; vide sans rangement. `destination` dit où vont les cartes de la case (`deck_top`, `deck_bottom`, `life_top`, `life_bottom`, `life`, `trash`), `order` comment se lit son ordre (`first_on_top` : la première désignée est la carte du dessus ; `last_at_bottom` : la dernière est celle du dessous ; `last_on_top` : la dernière finit dessus), tous deux lus sur l'instruction de l'artefact et `null` quand elle n'en nomme pas ([`#destination`](../../Service/GameSetup/OnePieceAskingInstruction.php#destination)) |
| `verb` | pour `target` seul : le verbe de l'instruction qui demande, tel que l'artefact l'écrit (`trash`, `play`, `reveal`…), `null` sans verbe (un prédicat) ou pour un remplacement ; `trash` sur des cartes de sa main est une défausse ([`#verbe`](../../Service/GameSetup/OnePieceAskingInstruction.php#verbe)) |
| `options` | pour `choice` seul : `[{id, text}]`, une entrée par réponse `choose_option` dans l'ordre de l'offre, `text` le texte anglais de la branche tel que l'artefact le découpe, `null` pour une branche sans texte à elle (plusieurs instructions) ; `null` sans option ([`#options`](../../Service/GameSetup/OnePieceAskingInstruction.php#options)) |
| `entries` | pour `order` seul : `[{card, effect, text}]`, un par réponse, dans l'ordre de l'offre |
| `next` | pour `target` seul : la demande à venir d'un « regarder, garder, ranger le reste » — une entrée par réponse énumérée de l'offre, dans l'ordre de `legalActions`, `{answer, awaiting, arrangements}`, le rangement du même effet que le serveur posera si cette réponse est envoyée, servi comme il le sera (son propre `next` nul) ; `awaiting: null, arrangements: []` pour une réponse qui mène ailleurs ; `null` quand aucune n'y mène, pour une demande servie en `arrangements`, et à un lecteur à qui la carte de l'effet est cachée ([`OnePieceNextRequest`](../../Service/GameSetup/OnePieceNextRequest.php#la-suivante)) |
| `cost` | pour `choice` seul : le coût qui précède l'effet facultatif demandé (un « You may … : », `8.3.1.4`), `null` quand aucun ne le précède — `{due: {rest, return, cards}, parts: [{kind, count}]}`, `due` les nombres que le paiement demandera (les ① à épuiser, le `DON!! −X` à renvoyer, les cartes à choisir, comme `payment.due` les dira), `parts` chaque action du coût dans son ordre, `kind` le vocabulaire fermé du moteur (`Cost/CostPart` : `rest_don`, `return_don`, `trash_hand`, `rest_this`…) ([`#cout`](../../Service/GameSetup/OnePieceEffectRequest.php#cout)) |

```json
{"kind": "target", "seat": 0, "about": ["s0-c13"], "amount": 1,
 "source": {"card": "s0-c13", "effect": "t0",
   "text": "[On Play] K.O. up to 2 of your opponent's Characters with 2000 base power or less."},
 "upTo": true, "declinable": true, "zones": [], "verb": "ko"}
```

La question d'un coût « You may … : » (OP17-086, servie au siège interrogé, `GameSessionOnePieceEffectCostTest`) :

```json
{"kind": "choice", "seat": 0, "about": ["s0-c08"], "amount": null,
 "source": {"card": "s0-c08", "effect": "t0",
   "text": "[On Play] You may trash 1 {Elbaph} type card from your hand: Draw 2 cards."},
 "upTo": false, "declinable": true, "zones": [],
 "cost": {"due": {"rest": 0, "return": 0, "cards": 1}, "parts": [{"kind": "trash_hand", "count": 1}]},
 "options": null}
```

`verb`, `options` et la destination des cases ne disent rien (`null`) à un lecteur à qui la carte de l'effet est
cachée (`source.hidden`). Une défausse (OP17-082 « [On Play] Draw 2 cards and trash 2 cards from your hand », servie au
siège interrogé et au spectateur, rien à l'autre siège, `GameSessionOnePieceEffectDiscardTest`) :

```json
{"kind": "target", "seat": 0, "about": ["s0-c08"], "amount": 2,
 "source": {"card": "s0-c08", "effect": "t1", "text": "[On Play] Draw 2 cards and trash 2 cards from your hand."},
 "upTo": false, "declinable": false, "verb": "trash",
 "zones": [{"key": "chosen", "min": 2, "max": 2, "ranked": true, "destination": "trash", "order": "last_on_top"}]}
```

Les options d'OP16-118 (« … reveal up to 1 [Monkey.D.Luffy] or up to 1 card with a type including "Whitebeard
Pirates" … ») : `"options": [{"id": "choose_option=0", "text": "reveal up to 1 [Monkey.D.Luffy]"}, {"id":
"choose_option=1", "text": "up to 1 card with a type including \"Whitebeard Pirates\""}]` ; le rangement qui suit
(« place the rest at the bottom of your deck in any order ») : `"verb": "place"`, la case `chosen` à `"destination":
"deck_bottom", "order": "last_at_bottom"`.

**Regarder, garder, ranger le reste** se joue en deux demandes au même siège, dans l'ordre que la règle impose (1.3.7 :
garder, puis ranger ; le reste ne se connaît qu'une fois la première appliquée) ; la première sert la seconde par
`next`, pour qu'un écran pose la fenêtre entière et envoie deux réponses de suite. OP16-034 « Look at 3 cards …; reveal
up to 1 {Impel Down} type card and add it to your hand. Then, place the rest at the bottom of your deck in any order »
(`GameSessionOnePieceLookKeepTest`, au siège interrogé et au spectateur, rien à l'autre siège) :

```json
{"kind": "target", "seat": 0, "about": ["s0-c08"], "amount": 1, "verb": "reveal", "upTo": true, "declinable": true,
 "zones": [], "next": [
  {"answer": "choose_nothing",
   "awaiting": {"kind": "target", "amount": 3, "verb": "place", "next": null, "zones": [{"key": "chosen", "min": 3,
     "max": 3, "ranked": true, "destination": "deck_bottom", "order": "last_at_bottom"}], "…": "…"},
   "arrangements": [{"kind": "place_in_order", "candidates": ["s0-c13", "s0-c33", "s0-c14"], "sizes": [3], "…": "…"}]},
  {"answer": "choose_target:s0-c13", "…": "amount 2, candidates s0-c33, s0-c14"},
  {"answer": "choose_target:s0-c33", "…": "amount 2, candidates s0-c13, s0-c14"}]}
```

Celle d'OP17-058 (« You may DON!! −1: … ») porte `"cost": {"due": {"rest": 0, "return": 1, "cards": 0}, "parts":
[{"kind": "return_don", "count": 1}]}`.

### La demande publique — le sixième Personnage

<a id="demande-publique"></a>

Entre le paiement d'un sixième Personnage et sa défausse (deux rangs, [`#step`](#step)), la carte jouée attend dans la
main sous la demande `discard_character`. Payée et révélée par la règle (`2.7.2`, `3.7.6.1`), elle est servie **par son
identité aux trois lecteurs** dès le rang du paiement, dans la main où elle est, les autres cartes de cette main restant
cachées ; la demande est servie aux deux sièges sous `state.pending` et `awaiting` (`kind`, `seat`, `about`, `amount`),
ses réponses (`legalActions`) au seul siège interrogé
([ADR 0429](../../../../../docs/adr/0429-le-sixieme-personnage-one-piece-est-montre-dans-le-panneau-aux-deux-joueurs-pendant-qu-on-demande-la-defausse.md),
[fiche E5/4.31](../../../../../docs/tasks/one-piece/E5-moteur/4.31-la-carte-du-sixieme-personnage-servie-aux-deux-joueurs-des-son-paiement.md),
`OnePieceHiddenCards#publique`). Au rang de la défausse, son `move` de la main à la zone de Personnage ne porte donc
plus `revealed` pour l'adversaire. Une défausse demandée pendant qu'un effet se résout reste au seul siège interrogé.

### Le paiement en cours — `payment` et `awaiting: pay`

<a id="payment"></a>

Le paiement en cours d'un siège humain est servi **à côté** de l'état, aux deux sièges et au spectateur, sous `payment`
— `null` quand aucun ne l'est
([fiche E5/4.11](../../../../../docs/tasks/one-piece/E5-moteur/4.11-le-tampon-de-paiement-d-un-humain.md),
[fiche E5/4.24](../../../../../docs/tasks/one-piece/E5-moteur/4.24-le-cout-d-un-effet-paye-par-un-humain-et-l-activation-gestes-mouvements-ligne.md)) :

```json
{"seat": 0, "for": {"kind": "activate_effect", "card": "s0-c08"}, "due": {"rest": 1, "return": 0, "cards": 0},
 "engaged": ["s0-d02"], "returning": [], "chosen": ["s0-c08"]}
```

| Clef | Ce qu'elle dit | Qui la lit ainsi |
|---|---|---|
| `seat` | le siège qui paie | tous |
| `for.kind` | le fait que le paiement réglera — `play_card` (une carte jouée, l'Événement dont le `[Principale]` porte son coût compris), `counter` (un Événement `[Contre]` à l'étape de Contre), `activate_effect` (une activation), `respond_to_effect` (le « Oui » à un coût « You may … : » qui attend dans la résolution) | tous |
| `for.card` | la carte payée — jouée, activée, ou celle dont l'effet attend son coût : son identité pour le siège qui paie ; pour l'adversaire et le spectateur, son **nom de place** dans sa main (`s0-hand-03`) jusqu'au rang du fait payé ([ADR 0373](../../../../../docs/adr/0373-la-carte-en-cours-de-paiement-one-piece-reste-cachee-a-l-adversaire-jusqu-au-paiement.md)), son identité si elle est sur le terrain | — |
| `due.rest` | les DON!! à épuiser (①) | tous |
| `due.return` | les DON!! à renvoyer au deck DON!! (`DON!! −X`) | tous |
| `due.cards` | les cartes du coût encore à choisir — tant qu'il y en a, la demande est `target` ([plus bas](#payment-cartes)) | tous |
| `engaged` | les DON!! engagées pour être épuisées, dans l'ordre des gestes ; elles restent `active` dans l'état | tous |
| `returning` | les DON!! engagées pour être renvoyées, dans l'ordre des gestes ; elles restent où l'état les a | tous |
| `chosen` | les cartes que le coût prend déjà, dans son ordre — « cette carte » comprise ; une carte de la main nommée comme `for.card` | — |

Pendant un paiement, `awaiting` est la demande `pay` (`amount` : les DON!! à épuiser, `about` : la carte, nommée comme
`for.card`) pour le siège qui paie et le spectateur, `null` pour l'adversaire ; `legalActions` porte les gestes du
tampon au seul siège qui paie : `engage_don:{don}`, `return_don:{don}`, `disengage_don:{don}`, `pay_cost` —
`pay_cost:{dons}` une fois par répartition des DON!! encore dues au renvoi —, puis `decline_play:{carte}` pour une
carte jouée, `decline_cost` pour tout autre coût. `step` et `journal` ne bougent pas : un geste n'écrit aucun rang.
<a id="ne-pas-payer"></a>**`decline_cost` d'un « You may … : »** (le tampon ouvert par `apply_effect`) **est le
« Non »** ([`CostGestures#ne-pas-payer`](../../Game/Cost/CostGestures.php#ne-pas-payer)) : le tampon est vidé et le
fait `respond_to_effect` `decline` enregistré d'un geste — un rang, son `effect` `not_activated`, la ligne
`effect.decline_cost` ; la question n'est pas reposée. Pour une activation, un Événement ou un `[Contre]`, il vide le
tampon sans rang.

<a id="payment-cartes"></a>
**Les cartes d'un coût d'abord** (« trash 1 card from your hand ») : la demande servie est `target` (`8.4.4`, `amount`
le nombre de cartes) avec `choose_target:{cartes}`, `choose_nothing` et `decline_cost` ; la carte choisie est écrite
dans `chosen`, puis les DON!! dues sont demandées par `pay` — ou, s'il n'en est dû aucune, le choix paie.
`choose_nothing` y vide le tampon (la question d'un « You may … : » est reposée) ; `decline_cost` y est le refus
[ci-dessus](#ne-pas-payer). Un coût qui ne choisit rien et ne doit aucune DON!! (« trash 3 cards from the top of
your deck ») n'ouvre aucun tampon : la réponse est le paiement, un rang. **Aucune question sans de quoi payer** : le
moteur n'offre ni l'activation ni le « Oui » d'un coût qu'il ne peut pas payer en entier (`8.3.1.3`).

**La ligne** (`Service/GameSetup/OnePiecePayments`, entité `OnePiecePaymentBufferRow`) porte la partie, le rang sur
lequel le tampon a été ouvert, `PaymentBuffer::toArray()` et `about` (la carte que nomment les demandes du paiement) ;
`play_card`, `counter_event`, `activate_effect` et le « Oui » (`apply_effect`) l'écrivent, les gestes l'écrasent,
`decline_play`, `decline_cost`, `choose_nothing` et le paiement la suppriment — `decline_cost` d'un « You may … : »
en écrivant le rang de son « Non ». **Une ligne qui ne porte pas le dernier
rang est nulle** : ignorée et supprimée à la lecture — un retour arrière, ou tout rang écrit depuis, perd le tampon
(ADR 0224). **Tout tampon que le moteur ouvre est servi** : aucun paiement n'est plus refusé pour sa forme.

**Le fait payé** écrit un rang et sa ligne `session_decisions` comme celle d'un CPU : `action_id` la réponse qui a
ouvert le tampon, `alternatives` l'offre de l'état (`main`, `counter`, la `choice` du coût), `detail.answers` cette
réponse puis le geste qui a payé (`pay_cost`, ou `choose_target:…` quand aucune DON!! n'est due).

#### Les DON!! engagées d'avance — `payment.for: null`

<a id="payment-d-avance"></a>

Un siège humain peut aussi **engager des DON!! avant de jouer une carte**
([ADR 0424](../../../../../docs/adr/0424-une-carte-one-piece-se-paie-par-deux-chemins-incliner-ses-don-puis-jouer-ou-jouer-puis-payer-dans-le-panneau.md),
[fiche E5/4.29](../../../../../docs/tasks/one-piece/E5-moteur/4.29-incliner-des-don-d-avance-le-tampon-sans-carte-en-paiement.md),
`Service/GameSetup/OnePieceDonsAhead`) : pendant sa demande `main`, en phase Principale de son tour, ou pendant sa
demande `counter` à l'étape de Contre du siège attaqué (fiche E5/4.30), sans paiement ouvert et tant que l'autre siège
n'en tient aucune, son `legalActions` porte `engage_don:{don}` pour chaque DON!! active de sa zone de coût non engagée et
`disengage_don:{don}` pour chaque engagée — à côté de l'offre `main` du moteur, triés avec elle. Engager n'est pas un
fait : aucun rang, aucune ligne de journal, la DON!! reste `active` dans l'état.

```json
{"seat": 0, "for": null, "due": null, "engaged": ["s0-d03", "s0-d01"]}
```

| Ce qui arrive | Ce que deviennent les DON!! engagées d'avance |
|---|---|
| `play_card` (ou `counter_event`) d'un coût qu'elles couvrent | la carte est jouée sur-le-champ : un rang, un fait payé, la ligne de journal d'un paiement par le tampon (`answers` : le jeu, puis `pay_cost`) ; les premières engagées paient |
| `play_card` (ou `counter_event`) d'un coût qu'elles ne couvrent pas | le tampon s'ouvre (`awaiting: pay`) avec elles déjà dans `engaged` ; `pay_cost` complète, `decline_play` (`decline_cost`) rend la carte et les garde engagées d'avance |
| il y en a plus que le coût | celles en trop restent engagées après la pose |
| `give_don` | n'est offert que jusqu'au nombre de DON!! non engagées ; le moteur donnant les premières actives par identité, une engagée prise est remplacée par une active libre — le nombre engagé est gardé |
| un rang de la même phase Principale (un pas imposé, une réponse de l'adversaire) | gardées, la ligne réécrite sur le nouveau rang ; une engagée qui n'est plus active est remplacée par une active libre, s'il en reste |
| un rang de l'étape de Contre, pour celles du siège attaqué | gardées, comme ci-dessus |
| la fin de la phase Principale, la fin de l'étape de Contre pour le siège attaqué, la fin du tour, la fin de la partie, un retour arrière | perdues |

**Servies aux deux sièges et au spectateur**
([ADR 0435](../../../../../docs/adr/0435-les-don-one-piece-inclinees-d-avance-se-voient-des-deux-joueurs-durent-la-phase-principale-et-paient-les-premieres.md)) :
le même `payment` pour chaque lecteur, l'état les portant `active` jusqu'au fait qui les paie ; les gestes
`engage_don` et `disengage_don` restent au seul siège interrogé. Une fois le tampon ouvert, c'est le paiement
ci-dessus, la carte en paiement restant cachée à l'adversaire (ADR 0373). La ligne les porte sous `ahead`
(`{seat, dons}`), avec ou sans tampon ouvert.

**Le fait enregistre un NOMBRE** (3.9.2) : la règle épuise les premières DON!! actives par identité, quelles que soient
celles qui ont été engagées, d'avance ou dans le tampon.

## Ce qui a bougé — `step`

<a id="step"></a>

**À côté de l'état encore, `step`** : ce qui a écrit le rang lu et ses mouvements dans l'ordre, recalculés à chaque
lecture depuis l'état du rang précédent, l'état du rang lu et la ligne `session_decisions` du rang — rien de stocké
([ADR 0365](../../../../../docs/adr/0365-un-snapshot-one-piece-porte-l-etat-tel-quel-les-mouvements-sont-servis-a-cote.md),
[`Step/OnePieceStep`](../../Service/GameSetup/Step/OnePieceStep.php),
[fiche E5/4.6](../../../../../docs/tasks/one-piece/E5-moteur/4.6-les-mouvements-d-un-pas-servis-a-cote-de-l-etat.md)).

```json
{"sequence": 5, "kind": "mulligan", "seat": 0, "moves": [
  {"kind": "move", "card": "s0-deck-45", "hidden": true, "from": {"seat": 0, "zone": "hand"},
   "to": {"seat": 0, "zone": "deck"}, "faceDown": true},
  {"kind": "shuffle", "seat": 0, "zone": "deck"}
]}
```

| Clef | Ce qu'elle dit |
|---|---|
| `kind` | le genre du fait (`choose_turn_order`, `mulligan`, `play_card`…), `imposed` pour un pas imposé par les règles, `origin` au rang 0, `rollback` pour un rang recopié |
| `seat` | le siège du fait, `null` sinon |
| `moves` | la liste ordonnée, vide pour `origin` et `rollback`, et vide sans `partial` pour un pas imposé qui ne pose que la demande suivante ([plus bas](#rang-vide)) ; un vocabulaire fermé, [`StepMoveKind`](../../Service/GameSetup/Step/StepMoveKind.php) : `move`, `shuffle`, `designate`, `turn_order`, `turn_start`, `phase`, `don`, `ready`, `no_draw`, `expire`, `rest`, `attack`, `power`, `clash`, `game_over`, `effect`, `choose`, `ko`, `reveal`, `flip`, `cost`, `mark`, `replace`, `prevent`, `battle_step` |
| `partial` | présente et `true` quand le pas n'est pas encore dit par le vocabulaire : les mouvements sont alors la différence des deux états, les `effect` du rang à leur place ([plus bas](#effet)) |

L'ordre de chaque pas de la mise en place suit sa règle ([`SetupSteps`](../../Service/GameSetup/Step/SetupSteps.php)),
celui du début d'un tour aussi ([`TurnSteps`](../../Service/GameSetup/Step/TurnSteps.php#ordre)) : `phase` Fin quand le
pas enchaîne la fin du tour précédent, puis les `expire` du siège actif et de l'autre, `turn_start`, `phase` Recharge, les DON!! données qui reviennent (`don`, une par
carte qui les portait), `ready`, les DON!! qui se redressent, `phase` Pioche, la pioche ou `no_draw`, `phase` DON!!, les
DON!! placées, `phase` Principale — un pas coupé par une demande n'en sert que la part qu'il a faite. Le fait
`end_main_phase` sert `phase` Fin seul ([`TurnEndSteps`](../../Service/GameSetup/Step/TurnEndSteps.php)), le fait
`reset_idle_turns` aucun mouvement ([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#remettre-a-zero)) ; les rangs
d'une phase de Fin coupée par une demande (un effet `[Fin de votre tour]`) restent `partial`, et le rang qui finit le
tour sert `expire` puis le début du suivant. Le fait `give_don` sert un `don` seul, d'`active` à `given`, `card` la
carte qui reçoit et `count` le nombre donné par ce fait, jamais le total qu'elle porte
([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#donner)). Le fait `play_card` d'un Personnage sert le paiement
— `don` d'`active` à `rested`, `card: null`, `count` le coût payé, absent pour un coût de zéro — puis la pose, `move` de
`hand` à `character` ([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#jouer-un-personnage)). Le fait
`play_card` d'un Lieu sert le même paiement, puis le Lieu en place s'il y en a un, `move` de `stage` à `trash`, puis la
pose, `move` de `hand` à `stage` ([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#jouer-un-lieu)). Un
sixième Personnage écrit deux rangs : son `play_card` sert le paiement seul, la carte restant dans la main sous la
demande `discard_character` ; le fait `discard_character` sert `don` de `given` à `rested` si le Personnage défaussé
portait des DON!!, son `move` de `character` à `trash` — ce n'est pas un K.O. —, puis la pose de la carte demandée,
`move` de `hand` à `character`, sans `revealed` : la carte est publique depuis son paiement
([`#demande-publique`](#demande-publique)) ([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#sixieme)) ; une défausse
demandée pendant un effet (« play … from your trash » avec cinq Personnages) sert le même `don` et le même `move`, rien
de plus : la carte demandée reste où elle était, l'effet la pose au rang suivant. Le fait `play_card` d'un Événement sert le même paiement, puis `move` de
`hand` à `trash` — la carte « placée en haut de la défausse pour l'activer », révélée au siège qui ne la voyait pas ;
l'état ne la tient dans aucune autre place pendant sa résolution
([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#jouer-un-evenement)). **Le coût de l'effet joué, réglé avec
la carte** (le `DON!! −2` d'un `[Principale]`, ADR 0255 ; le coût d'un `[Contre]`) suit, dans l'ordre du moteur, par
les mouvements du coût d'une activation ([`CostSteps`](../../Service/GameSetup/Step/CostSteps.php#ordre)) : `don`
vers `don_deck` (`card` la carte qui portait une DON!! donnée), la carte de la main défaussée, révélée
([`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#cout-de-l-effet),
[`EventPlaced`](../../Service/GameSetup/Step/EventPlaced.php#etat), fiche E5/5.2.4) ; l'effet n'est qu'en file. Son
effet se résout aux rangs imposés qui suivent, qui restent `partial` ; **le rang où l'effet d'un Événement n'applique rien** — un « si » de tête faux,
un « jusqu'à 1 » sans rien à choisir : tous les effets en file `executed`, rien d'autre ne change que la demande
reposée — **est dit en entier par son `effect`** ([plus bas](#effet),
[`MainSteps`](../../Service/GameSetup/Step/MainSteps.php#evenement-sans-effet)). **Le fait `activate_effect`** sert son coût et rien d'autre ([`CostSteps`](../../Service/GameSetup/Step/CostSteps.php#ordre),
fiche E5/4.24) : `don` d'`active` à `rested` (①) puis vers `don_deck` (`DON!! −X`, `card` la carte qui portait une
DON!! donnée), chaque carte qui change de place — le `don` de `given` à `rested` d'une carte qui quitte le terrain, son
`move`, révélé quand une carte de la main arrive à la défausse —, `flip`, puis `rest` des cartes du terrain qu'il
épuise ; l'effet n'est qu'en file, son `effect` est servi au rang imposé qui le résout. Les deux faits d'une attaque gardent leurs deux rangs : le fait
`declare_attack` sert `rest` de l'attaquant, le fait `choose_attack_target` sert `attack`
([`AttackSteps`](../../Service/GameSetup/Step/AttackSteps.php)) ; le rang qui suit la cible et s'arrête à l'étape de
Blocage ou de Contre sert `battle_step` ([plus bas](#etape-du-combat)). Le fait `block` sert, quand il désigne un bloqueur, `rest`
du bloqueur puis `attack` vers lui ; quand il n'en désigne aucun, aucun mouvement
([`BlockSteps`](../../Service/GameSetup/Step/BlockSteps.php)) ; les rangs d'un effet « quand vous bloquez » restent
`partial`, `battle.blocked` servi tel que l'état le porte. Le fait `counter` d'un Personnage de la main sert `move` de
`hand` à `trash`, révélé au siège qui ne voyait pas la carte, puis `power` sur la carte qui reçoit le Contre, `amount`
la valeur de l'effet en cours que le fait a écrit ; « Ne pas contrer » ne sert aucun mouvement
([`CounterSteps`](../../Service/GameSetup/Step/CounterSteps.php)) ; chaque contre est un rang ; un contre par un
Événement `[Contre]` sert le paiement, `don` d'`active` à `rested` (absent pour un coût de zéro), puis `move` de `hand`
à `trash`, révélé — la forme d'un Événement joué ([`CounterSteps`](../../Service/GameSetup/Step/CounterSteps.php#evenement)),
puis le coût de son `[Contre]` réglé avec la carte, comme celui d'un Événement joué ; son `[Contre]` restant `partial`
au rang qui l'applique, sauf s'il n'applique rien. Le rang imposé qui suit la dernière demande d'un combat — parti de l'étape de
Contre, de Dégât ou de Fin au repos, ou de l'étape d'Attaque ou de Blocage quand ni blocage ni contre ne sont offerts et qu'aucun
effet ne s'ouvre dans le rang ([`DamageSteps#attaque`](../../Service/GameSetup/Step/DamageSteps.php#attaque), ADR 0430 :
les étapes de Blocage et de Contre traversées n'écrivent ni mouvement ni ligne) — enchaîne le dégât et la fin du combat (ADR 0372) et sert `clash`, puis, le combat
gagné, un `move` par dégât, dans l'ordre, de la carte du dessus de la Vie — de `life` à `hand`, privée, nommée par sa
place pour l'autre siège ; de `life` à `trash`, publique, sous `[Exil]` ; deux sous `[Double attaque]`
([`LifeSteps`](../../Service/GameSetup/Step/LifeSteps.php)) — ou le Personnage mis K.O., `ko`, `don` de `given` à `rested`
s'il portait des DON!! puis `move` de `character` à `trash` — ou, un effet en cours `cannot` interdisant ce K.O.,
`prevent` et le Personnage reste ([plus bas](#remplacement)) —, puis les `expire` « pendant ce combat » du siège actif et
de l'autre ; `battle` est levé ([`DamageSteps`](../../Service/GameSetup/Step/DamageSteps.php)). **Une carte de Vie à
`[Déclenchement]` coupe le rang** : elle reste sur le dessus de la Vie, sans mouvement, le rang finit sur la demande
`trigger`, `battle.damages` disant les dégâts restants ; le fait `respond_to_trigger` refusé sert `move` de `life` à
`hand` — servi à l'autre siège et sans siège sous le genre `imposed`, sans siège, comme le rang d'un dégât simple —,
activé `move` de `life` à `outside` (la carte révélée hors de toute zone, `revealed` pour l'autre siège) ; le rang
imposé qui suit reprend l'étape de Dégât (sans `clash`), en commençant, quand l'effet d'un `[Déclenchement]` activé est
fini, par `move` d'`outside` à `trash` ([`TriggerSteps`](../../Service/GameSetup/Step/TriggerSteps.php)). **Le rang
où l'effet d'un `[Déclenchement]` activé s'applique** sert les mouvements de l'effet, puis `move` d'`outside` à `trash`,
puis ce qui reste du combat ([plus bas](#fin-du-combat-et-effet)) ; « Play this card » sert `move` d'`outside` à
`character` parmi les mouvements de l'effet, dans un rang de combat comme ailleurs ([plus bas](#cartes)). Reste `partial` le rang où un effet « pendant ce combat » se résout avant le
Dégât ([plus bas](#fin-du-combat-et-effet)). **Un effet qui s'ouvre, se résout ou se clôt dans le rang du Dégât ou de
la Fin** y est dit avec le combat ([plus bas](#fin-du-combat-et-effet)). **Le rang où la partie finit se termine par `game_over`**, `outcome` recopié, qu'il soit
`partial` ou non ([`EndSteps`](../../Service/GameSetup/Step/EndSteps.php#fin)) : le coup final sert `clash`, les cartes
de Vie prises s'il y en a, puis `game_over` — repris après un remplacement réglé, le dégât restant sans `clash` ni
carte de Vie, `game_over` seul —, le combat reste à son étape de Fin, sans `expire`
([`DamageSteps`](../../Service/GameSetup/Step/DamageSteps.php#coup-final)), après les mouvements d'un effet qui s'ouvre
ou se clôt dans le rang ([plus bas](#fin-du-combat-et-effet)) ; le deck vide sert le début du tour jusqu'à
`phase` DON!!, la pioche comprise, puis `game_over` ; le fait `concede` et le traitement des règles seul servent
`game_over` seul. **Un tour pris après le sien** porte `extra: true` sur son `turn_start`, écrit seulement vrai
([`TurnSteps`](../../Service/GameSetup/Step/TurnSteps.php#tour-supplementaire)).

| Genre | Champs | Ce qu'il dit |
|---|---|---|
| `don` | `seat`, `count`, `from`, `to`, `card` | `count` DON!! changent de place ou d'état ; `from`, `to` : `don_deck`, `active`, `rested`, `given` ; `card` la carte qui les portait ou les reçoit, sinon `null` ; un `seat` le propriétaire des DON!!, pour celles qu'un effet déplace aussi ([ci-dessous](#don)) |
| `ready` | `seat`, `cards` | ces cartes du terrain se redressent, en lot |
| `no_draw` | `seat` | la Pioche est sautée (premier tour du premier joueur) |
| `expire` | `seat`, `cards`, `modifies` | les effets de `seat` qui modifient `modifies` s'arrêtent sur ces cartes du terrain, en lot, un par `modifies` — « pendant ce tour » et « prochain tour adverse » ([`TurnEndSteps`](../../Service/GameSetup/Step/TurnEndSteps.php#expire)), « pendant ce combat » ([`DamageSteps`](../../Service/GameSetup/Step/DamageSteps.php#ordre)), à la Recharge ([`TurnSteps`](../../Service/GameSetup/Step/TurnSteps.php#ordre), `6.2.1`, `6.2.4`) ; `player` et `cards: []` pour un effet sur un joueur ; `once_per_turn` pour les `[Une fois par tour]` utilisés, en fin de tour ([ci-dessous](#valeurs)) |
| `rest` | `seat`, `cards` | ces cartes du terrain s'épuisent, en lot — l'attaquant déclaré ou le bloqueur, le pendant de `ready` |
| `attack` | `attacker`, `target` | l'attaque vise cette carte — la cible choisie ou le bloqueur ; deux cartes du terrain, publiques, servies par leur identité |
| `power` | `seat`, `card`, `amount`, `until` | `card` gagne `amount` de puissance jusqu'à `until` — le Contre d'un Personnage (`this_battle`), un effet en cours posé ([ci-dessous](#valeurs)), `set` au lieu d'`amount` pour une puissance de base fixée (`4.9.2.1`) ; `StepTally` vérifie l'écart des effets en cours `power` sur la carte |
| `clash` | `attacker`, `target`, `attack`, `defense`, `won` | les deux puissances comparées à l'étape de Dégât, lues par `CurrentPower` sur l'état d'avant, et si l'attaque passe (`attack` au moins `defense`) |
| `game_over` | `result`, `winner`, `causes` | la partie finit, recopié d'[`outcome`](#outcome) : `victory`, `double_defeat`, `draw` ; une cause par siège, `null` pour le vainqueur ; le dernier mouvement de son rang ; la carte d'une fin par effet n'est pas servie, l'état n'en nomme aucune |
| `effect` | `seat`, `card`, `effect`, `window`, `outcome` (`cause`, `missing` pour un `skipped`) | la carte `card` voit son effet `effect` ouvert par la fenêtre `window` ; `outcome` : `executed`, `skipped` ou `not_activated`, lu dans `resolution.outcomes`, `null` tant qu'il attend son coût ([ci-dessous](#effet)) |
| `choose` | `seat`, `cards`, `top` | `seat` a choisi ces cartes pour l'effet qui demandait, dans son ordre ; chacune `{card}`, ou son nom de place et `hidden: true` pour un lecteur qui ne la voit pas (une DON!! par son identité, comme `payment.engaged`) ; `top`, écrit seulement pour un rangement avec côtés, combien vont au-dessus d'un deck ([ci-dessous](#reponse)) |
| `ko` | `card` | le Personnage est mis K.O. (`10.2.1`) — avant le `don` de ses DON!! et son `move` vers la défausse, par un effet ([ci-dessous](#cartes)) ou par le combat |
| `reveal` | `seat`, `from: {seat, zone}`, `cards: [{card, number}]` | ces cartes de `seat`, révélées de la zone secrète `from` aux deux joueurs, servies avec leur numéro à tout lecteur : celles de `resolution.revealed` (`11.2.1`), et la carte qu'une recherche révèle puis ajoute à la main ([ci-dessous](#recherche-revelee)) |
| `flip` | `card`, `faceUp` | la carte de Vie est retournée face visible ou face cachée, sur place (`3.10.2.1`) |
| `cost` | `seat`, `card`, `amount` ou `set`, `until` | le coût de `card` change de `amount` (signé, `2.7.6`), ou sa base est fixée à `set` (`4.9.2.2`), jusqu'à `until` ([ci-dessous](#valeurs)) |
| `replace` | `seat`, `card`, `effect`, `instead` | l'effet `effect` de `card` remplace ce qui allait arriver : `instead` vaut `ko` (le K.O. qui attend), `leave` (un départ du terrain, `knockOut.to`) ou `damage` (le dégât du combat) ; les mouvements de son action suivent ([plus bas](#remplacement)) |
| `prevent` | `seat`, `card`, `by`, `source` | le K.O. visant `card`, au siège `seat`, échoue : l'effet en cours `cannot` nommé `by` le protège, venu de la carte `source` (`effects[].source.card`, la carte protégée elle-même quand elle se protège) ; `source` est absente pour un lecteur qui ne voit cette carte dans aucun des deux états (`1.3.3`, [plus bas](#remplacement)) |
| `battle_step` | `step`, `from` | le combat atteint l'étape `step` (`block` `7.1.2`, `counter` `7.1.3`) depuis l'étape `from` (`attack`, `block`), lues dans les deux états ; le dernier mouvement de son rang ([ci-dessous](#etape-du-combat)) |
| `mark` | `seat`, `cards`, `modifies`, `name`, `until` | ce qui se pose sur ces cartes, lu tel quel dans `effects[]` : `keyword` (le mot-clef accordé), `cannot` (le verbe interdit), `negate` (la fenêtre annulée), `can`, `deferred` — `player` et `cards: []` pour un effet sur un joueur — ou un `[Une fois par tour]` utilisé (`once_per_turn`, `name` l'effet, lu dans `resolution.activated`) ([ci-dessous](#valeurs)) |

<a id="rang-vide"></a>

**Un rang servi par une liste vide** : un pas imposé dont les deux états ne diffèrent que par `pending` — rien n'a
bougé, seule la demande suivante est posée (après un `give_don`, un contre, un `play_card`, un `block`, un
`respond_to_effect`, un `discard_character`) — sert `moves: []` sans `partial`. Aucun genre de mouvement ne nomme la
demande : elle est la clef `pending` de l'état, servie à côté. Toute autre différence et le rang est dit par une autre
lecture, ou reste `partial` ([`RequestSteps`](../../Service/GameSetup/Step/RequestSteps.php#demande),
[ADR 0475](../../../../../docs/adr/0475-deux-reponses-de-raulnet-sur-la-mesure-de-cloture-one-piece-le-rang-qui-ne-pose-qu-une-demande-est-servi-par-une-liste-vide-le-genre-du-garde-se-lit-dans-les-etats.md),
fiche E5/5.2.1).

<a id="etape-du-combat"></a>

**L'étape du combat franchie** : un pas imposé parti de l'étape d'Attaque ou de Blocage, qui s'arrête à l'étape de
Blocage ou de Contre, le même attaquant et la même cible, sert `battle_step {step, from}` en dernier — d'Attaque à
Contre, l'étape de Blocage traversée sans demande, un seul mouvement. Ce que le rang a fait d'autre est dit par les
lectures qui le disent ailleurs, entre l'état d'avant porté à l'étape atteinte et l'état d'après : l'effet qui s'ouvre,
se clôt ou laisse son issue, ses cartes et ses valeurs ([plus bas](#cartes)), ou la demande posée seule
([plus haut](#rang-vide)). Un rang qui atteint le Dégât ou la Fin n'est pas celui-là (`DamageSteps`, ADR 0430). Le
changement d'étape n'écrit aucune ligne de journal ([`BattleStepSteps`](../../Service/GameSetup/Step/BattleStepSteps.php#etape),
[ADR 0477](../../../../../docs/adr/0477-l-etape-du-combat-franchie-est-servie-par-un-genre-de-mouvement-nouveau-battle-step-one-piece.md),
fiche E5/5.2.2).

<a id="fin-du-combat-et-effet"></a>

**Le Dégât et la Fin du combat, avec l'effet qui s'y résout** : un pas imposé qui atteint l'étape de Dégât ou va
au-delà — le combat levé, gardé au Dégât pour un `[Déclenchement]`, ou gardé à la Fin par l'effet que son K.O. ouvre —
pendant qu'un effet s'ouvre, se résout ou se clôt dans le même rang, sert les mouvements du combat et ceux de l'effet,
chacun lu sur sa moitié du rang. Les deux moitiés se rejoignent à un état : l'état d'avant avec tout ce que l'effet a
fait (sa résolution, ses cartes, ses DON!!, ses valeurs posées) et rien de ce que le combat a fait (sa cible mise K.O.,
ses cartes de Vie, sa demande). `EffectCards` lit la première moitié ([plus bas](#cartes)), `DamageSteps` la seconde
([plus haut](#step)). **L'effet d'un `[Déclenchement]` activé** (`10.1.5.3`) se lit de même : la carte reste dans
aucune zone à l'état du milieu, l'effet fini ; elle part d'`outside` vers la défausse de son propriétaire dans la
seconde moitié, avant les `expire` de la Fin
([`BattleEffectSteps#declenchement`](../../Service/GameSetup/Step/BattleEffectSteps.php#declenchement), fiche E5/5.2.6)
— sauf la carte que son propre effet joue sur le terrain (« Play this card »), posée par la première moitié
([`#joue`](../../Service/GameSetup/Step/BattleEffectSteps.php#joue)). **Un combat au repos à l'étape d'Attaque ou de
Blocage dont le rang n'ouvre que des `[En cas de KO]`** franchit les étapes jusqu'au Dégât comme un rang qui n'ouvre
rien ([`#franchi`](../../Service/GameSetup/Step/BattleEffectSteps.php#franchi)) : rien ne s'est ouvert avant le Dégât.
**L'ordre est celui du moteur, lu dans la fenêtre de l'effet** : un effet à l'œuvre avant le rang,
ou ouvert à l'étape d'Attaque (`7.1.1.3`), vient avant le `clash` ; un `[En cas de KO]` (`10.2.17`) ou un « quand …
est mis K.O. » vient après le K.O. et avant les `expire` de la Fin ; les `effect` sont placés comme partout
([plus bas](#effet)). Le combat gardé à la Fin sert `clash`, `ko`, ses `don` et son `move`, sans `expire`. Un effet
à l'œuvre avant le rang vient aussi avant le `clash` quand le K.O. en ouvre un autre qui n'a encore rien fait (il
demande) ([`BattleEffectSteps#ko-qui-ouvre`](../../Service/GameSetup/Step/BattleEffectSteps.php#ko-qui-ouvre)). **Le
coup final** est la seconde moitié quand la partie finit dans le rang : les mouvements de l'effet, `clash`, puis
`game_over` ([`BattleEffectSteps#coup-final`](../../Service/GameSetup/Step/BattleEffectSteps.php#coup-final), fiche
E5/5.2.7). **Reste `partial`** le rang où un effet de durée « pendant ce combat » se résout (un `[Contre]`,
`7.1.3.1.2`) : sa valeur est posée, comparée au Dégât et retirée à la Fin dans le même rang, et aucun des deux états ne
la montre ([`BattleEffectSteps`](../../Service/GameSetup/Step/BattleEffectSteps.php#fin-du-combat), fiche E5/5.2.3) ;
de même le rang où un effet pose sa valeur sur la cible du combat, que le K.O. retire avec elle.

<a id="effet"></a>

**Un effet** ([`EffectSteps`](../../Service/GameSetup/Step/EffectSteps.php), [`EffectWindow`](../../Service/GameSetup/Step/EffectWindow.php),
[fiche E5/4.19](../../../../../docs/tasks/one-piece/E5-moteur/4.19-l-effet-qui-s-ouvre-et-se-resout-sa-carte-sa-fenetre-son-issue.md)) :
un `effect` par **issue neuve** du rang — `resolution.outcomes` est vidé avant chaque fait, un rang imposé AJOUTE donc
aux issues de l'état d'avant —, puis un `effect` à `outcome: null` pour l'effet `current` neuf qui n'a pas d'issue (il
attend la réponse à son coût, `8.3.1.4`). L'issue s'écrit quand l'effet est pris de la file : un effet `executed` peut
rester `current` le temps de ses demandes, servi une fois. Un effet en file n'est pas servi. **Sa place** : après le
`move` de sa carte qui arrive sur le terrain dans le rang (le `[Jouée]` après l'arrivée), sinon avant les mouvements du
rang, après un `phase` Fin qui l'ouvre — avant le départ d'un Personnage mis K.O. (`10.2.17.1`), avant les `expire` et
le `turn_start` d'un rang qui finit le tour (`6.6.1.1`, `6.6.1.2`). **Une carte cachée** au siège qui lit, dans l'état
d'après : son `effect` ne lui est pas servi, le masquage de `resolution`. **Un rang imposé que ses effets disent en
entier** — au moins un `effect`, aucun effet en cours ni en file, l'état d'après égal à l'état d'avant hors
`resolution` et `pending`, aucun K.O. en attente, aucune carte révélée, `outside` inchangé — sert ses `effect` seuls,
sans `partial` ; tout autre rang d'un effet reste `partial`, ses `effect` servis quand même. Les fenêtres, une liste
fermée : `on_play`, `when_attacking`, `on_opponents_attack`, `on_block`, `on_ko`, `activate_main`, `main`, `counter`,
`trigger`, `end_of_your_turn`, `at_end_of_turn`, `at_end_of_battle`, `when`, `replacement`, `played_by_effect`.

<a id="reponse"></a>

**La réponse à un effet qui demande** ([`AnswerSteps`](../../Service/GameSetup/Step/AnswerSteps.php),
[fiche E5/4.23](../../../../../docs/tasks/one-piece/E5-moteur/4.23-les-demandes-d-effet-servies-ce-que-l-ecran-doit-pouvoir-dire-et-leurs-reponses.md)) :
le fait `respond_to_effect` écrit le choix dans la résolution, l'instruction s'applique au rang imposé suivant, qui
reste `partial`. Son rang est **dit en entier** quand l'état d'après égale l'état d'avant hors `resolution` et
`pending`, sans K.O. ni dégât qui attende un remplacement, sans carte révélée : il sert `choose` pour les cartes
désignées (« Choisir cette cible », « Placer dans cet ordre »), rien pour « Ne rien choisir », un refus, une option, un
nombre annoncé, puis ses `effect` (un coût refusé y garde son `not_activated`). Le fait `order_effects` ne sert aucun
mouvement : l'effet choisi passe en tête de la file, et son `effect` est servi au rang imposé qui le prend. **Le « Oui »
à un coût « You may … : »** (`apply`, `8.3.1.4`) est dit en entier par les mouvements de son coût, ceux d'une
activation ([`AnswerSteps#cout`](../../Service/GameSetup/Step/AnswerSteps.php#cout)), quand l'effet y est noté
`executed` et que rien d'autre de la résolution n'attend : les mouvements du coût d'abord, puis son `effect` (la marque
`[Once Per Turn]` de sa carte à côté). La réponse à un remplacement
est dite [plus bas](#remplacement).

<a id="remplacement"></a>

**Un remplacement et une protection qui joue** ([`ReplacementSteps`](../../Service/GameSetup/Step/ReplacementSteps.php),
[`ProtectionSteps`](../../Service/GameSetup/Step/ProtectionSteps.php),
[fiche E5/4.27](../../../../../docs/tasks/one-piece/E5-moteur/4.27-les-remplacements-et-la-protection-qui-joue-leurs-mouvements-et-leurs-lignes.md)) :
le fait `respond_to_effect` qui répond à un K.O. en attente (`resolution.knockOut`) ou à un dégât en attente
(`battle.replacement: asked`), `8.1.3.4`. **Appliqué** (`t{n}`, sa carte d'abord) : `replace {seat, card, effect,
instead}`, puis les mouvements de son action par leurs genres — les DON!! renvoyées (`don`), les cartes déplacées
(`move`, précédé du `don` des DON!! d'une carte qui quitte le terrain), `flip`, `rest` et ce qu'il pose ; « K.O. this
Character instead » sert `ko` avant les mouvements de sa carte, lu dans l'artefact. Une action qui demande encore
(« place 3 cards from your trash … in any order ») sert `replace` seul à ce rang ; chaque carte désignée ensuite est
un `choose`, et le rang de la dernière désignation sert son `choose` puis les mouvements de l'action. **Refusé**
(`decline`) : aucun mouvement propre, son `effect` garde `not_activated` ; quand le K.O. a lieu alors, `ko`, le `don`
de ses DON!! et son `move` vers la défausse, et le journal écrit après le refus la ligne de ce K.O. ([plus
bas](#journal)) ; quand l'autre siège est demandé à son tour (`8.1.3.4.2`), rien d'autre.
Ses `effect` viennent d'abord, comme dans tout rang. **Le rang qui pose la demande d'un remplacement dans un combat**
— le dégât au Leader (`battle.replacement: asked`, le combat gardé à son étape de Dégât) ou le K.O. du Personnage
(`resolution.knockOut`, le combat à son étape de Fin) — sert `clash` seul : ce qui attend ne déplace rien, la demande
est la clef de l'état ([`DamageSteps#demande`](../../Service/GameSetup/Step/DamageSteps.php#demande)). **Le combat
repris après la réponse** (`settled`, écrit jusqu'à la fin du combat) se lit comme tout combat repris : les cartes de
Vie que le dégât refusé prend, le `[Déclenchement]` demandé, la carte d'un `[Déclenchement]` fini vers la défausse, puis
les `expire` de la Fin ([`DamageSteps#repris`](../../Service/GameSetup/Step/DamageSteps.php#repris)) ; le refus du
`[Déclenchement]` qui suit sert son `move` ([`TriggerSteps#refuse`](../../Service/GameSetup/Step/TriggerSteps.php#refuse)).
Reste `partial` un rang où la même instruction met K.O. un autre Personnage après celui-ci (`knockOut.then`). **La protection qui joue** — un
K.O. qu'un effet en cours `cannot` (`ko`, `ko_in_battle`, `ko_by_opponents`, `ko_by_your`, `ko_by_effect`) interdit —
sert `prevent {seat, card, by, source}` là où l'état nomme la carte visée : la cible d'un combat gagné, après `clash` et à la
place de `ko` ; la carte qu'une instruction `ko` a désignée (`resolution.current.designated`). Une interdiction
imprimée (fenêtre `permanent`) n'est pas servie : son issue nomme la carte qui protège, jamais la carte protégée.

<a id="cartes"></a>

**Les cartes qu'un effet déplace** ([`EffectCards`](../../Service/GameSetup/Step/EffectCards.php),
[fiche E5/4.20](../../../../../docs/tasks/one-piece/E5-moteur/4.20-les-cartes-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes-de-journal.md)) :
un rang imposé où un effet travaille est **dit en entier** quand tout ce qui change, hors `resolution` et `pending`, est
dit par ses mouvements — les places des cartes, les DON!! d'une carte qui quitte le terrain, l'orientation d'une carte
qui y arrive, la face d'une carte de Vie, l'ordre d'un deck, les effets en cours que le seul départ d'une carte retire,
et ce que l'effet pose ([plus bas](#valeurs)) ; un effet qui tombe, une DON!! hors des routes servies ([plus bas](#don)), le combat qui change, un K.O. en
attente ou une carte hors zone le laissent `partial` — sauf la carte d'un `[Déclenchement]` « Play this card » que
son propre effet, neuf au rang, pose sur le terrain de son propriétaire : `move` d'`outside` à `character`, `play`,
publique avant comme après ([`EffectCardRest#joue`](../../Service/GameSetup/Step/EffectCardRest.php#joue)). Un rang dont seule la résolution change — un effet pris qui attend sa cible, une
instruction qui ne déplace rien — est dit par ses `effect`. **La raison de chaque carte** se lit dans les deux zones de
son propriétaire qu'elle relie et, pour un départ du terrain vers la défausse, dans l'artefact de l'effet
([`EffectVerbs`](../../Service/GameSetup/Step/EffectVerbs.php#verbe)) : piochée, cherchée (désignée par l'effet),
défaussée de la main, du deck ou de la Vie, renvoyée en main, posée dans le deck, jouée (de la main ou d'aucune zone), mise K.O. ou défaussée du
terrain, ajoutée à la Vie, prise de la Vie ; une carte dont la raison ne se lit pas laisse le rang `partial`.
**L'ordre** : les `effect` à leur place, `reveal`, puis chaque carte dans l'ordre de l'état d'après — `ko`, `don` de
`given` à `rested`, `move` —, les cartes d'un deck reposées au-dessus ou au-dessous (`move` de `deck` à `deck`), `flip`,
`shuffle`, puis les DON!! que l'effet déplace ([plus bas](#don)). **`move` y gagne deux champs**, écrits seulement quand ils disent quelque chose : `position`
(`top`, `bottom`) pour une arrivée dans un deck ou une Vie et pour une carte reposée — absente dans un deck mélangé
ensuite —, `rested: true` pour une carte posée épuisée ; `revealed` (la clef de la 4.12) pour le siège qui ne voyait pas
la carte là où elle était et la voit là où elle arrive (la défausse, le terrain). Un mélange se lit au compteur du hasard
de l'état (`draws`) et à l'ordre relatif du deck ; une carte reposée doit être désignée par l'effet, et l'ordre se lit
par la plus petite lecture dont les cartes reposées le sont toutes — dans un deck court, le reste posé au-dessous
plutôt que les autres posées au-dessus ([`ZoneOrder`](../../Service/GameSetup/Step/ZoneOrder.php#set-back)).

<a id="recherche-revelee"></a>

**La carte qu'une recherche révèle** (« reveal up to 1 … and add it to your hand »,
[fiche E5/4.20.1](../../../../../docs/tasks/one-piece/E5-moteur/4.20.1-la-carte-revelee-par-une-recherche-se-montre.md),
[ADR 0454](../../../../../docs/adr/0454-quatre-reponses-de-raulnet-sur-les-cartes-deplacees-par-un-effet-one-piece-la-carte-revelee-par-une-recherche-se-montre.md),
[ADR 0457](../../../../../docs/adr/0457-trois-reponses-de-raulnet-sur-les-cartes-deplacees-par-un-effet-a-l-ecran-one-piece-le-reveal-dit-d-ou-part-la-carte-et-ou-elle-va.md)) :
la carte qu'une instruction `reveal` a désignée et qui va du deck à la main dans le rang est servie `reveal`, `from`
son deck, avant son `move`, son numéro servi aux deux sièges ; un lecteur qui ne la voit pas la lit sous le nom de place
que son `move` lui donne dans la main (`s1-hand-09`), le même que ce `move` : jamais son identité. L'état servi ne la
montre jamais, et dès le rang suivant elle est une carte de la main comme une autre. « Jusqu'à 1 » sans carte choisie
ne révèle rien ; une carte ajoutée sans `reveal` imprimé reste servie cachée à l'autre siège.

<a id="valeurs"></a>

**Les valeurs et les états qu'un effet pose** ([`EffectValues`](../../Service/GameSetup/Step/EffectValues.php),
[`OncePerTurnMarks`](../../Service/GameSetup/Step/OncePerTurnMarks.php),
[fiche E5/4.21](../../../../../docs/tasks/one-piece/E5-moteur/4.21-les-etats-et-les-valeurs-poses-par-un-effet-leurs-mouvements-et-leurs-lignes.md)) :
un rang imposé où un effet travaille, et la réponse à un effet, sont dits en entier aussi quand ils **posent** des effets
en cours (ajoutés à la fin d'`effects[]`) et épuisent ou redressent des cartes du terrain qui restent ; un effet qui
tombe dans ce rang, hors départ d'une carte, le laisse `partial`. **L'ordre**, après les mouvements de cartes : `rest`,
`ready` (un par siège propriétaire), puis un mouvement par effet posé, dans l'ordre d'`effects[]` — `power` ou `cost`
par carte (`seat` le siège de l'effet, `amount` signé ou `set`, `until`), `mark` pour un nom (`modifies` et `name` tels
qu'`effects[]` les écrit). Un `count` de puissance est servi par sa valeur du moment (la puissance que `CurrentPower` lit
avec l'effet, moins sans), la suite se lit dans `derived` ; un `count` de coût laisse le rang `partial`. Une carte
cachée au lecteur (un coût en main) y est nommée par sa place, `hidden: true`. **Un `[Une fois par tour]` utilisé**
sert `mark {seat, cards: [card], modifies: once_per_turn, name, until: this_turn}` dans **tout rang**, `partial` ou non,
juste après l'`effect` de sa carte et de son effet s'il est servi, sinon après le dernier `effect`, sinon en dernier ;
non servi au lecteur qui ne voit pas sa carte ; les entrées `end_of_your_turn:` n'en servent pas ; il tombe par `expire`
(`once_per_turn`, un par propriétaire) dans le rang qui finit le tour.

<a id="don"></a>

**Les DON!! qu'un effet déplace** ([`EffectDons`](../../Service/GameSetup/Step/EffectDons.php),
[fiche E5/4.22](../../../../../docs/tasks/one-piece/E5-moteur/4.22-les-don-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes.md)) :
un rang imposé où un effet travaille est dit en entier aussi quand ses DON!! changent par une route servie, chacune un
`don` de la forme de toujours — `don_deck → active | rested` (ajoutées), `active | rested | given → don_deck`
(renvoyées, `card` la carte qui portait), `rested → given` (données épuisées, `card` la carte qui reçoit),
`rested → active` (redressées), `active → rested` (épuisées hors d'un paiement). **Un `don` par siège, par route et par
carte**, `seat` le propriétaire des DON!! — l'adversaire pour un effet sur les siennes —, par siège puis dans l'ordre de
`seats[].don` de la première de chaque groupe, après les mouvements de cartes et avant ce que l'effet pose. Une DON!!
se suit par son identité d'un état à l'autre ; toute autre route (une DON!! qui change de porteur, donnée active…) laisse
le rang `partial`, comme le coût `DON!! −X` d'un effet (fiche 4.24). Le seuil `[DON!! xX]` n'est pas un mouvement :
`derived.don` sert le nombre de DON!! données à une carte, `derived.donX` le `X` de ses effets et s'il est atteint
([plus haut](#seuil-don)).

Une DON!! n'a pas d'identité servie : le mouvement porte un compte. **Un ordre écrit n'est jamais servi contre l'état** :
s'il ne finit pas là où l'état met chaque carte, chaque DON!!, chaque orientation et la cible du combat
([`StepTally`](../../Service/GameSetup/Step/StepTally.php)), le pas est `partial`.
**Un mouvement nomme sa carte comme le siège la voit** dans l'un des deux états qu'il relie, sinon par son nom de place
et `hidden: true` ([`StepNames`](../../Service/GameSetup/Step/StepNames.php), le masquage d'`OnePieceHiddenCards`). **Une
carte que son mouvement révèle** — le Personnage joué depuis une main que l'autre siège ne voit pas — porte en plus,
pour ce siège seul, `revealed` : son nom de place au départ (`s1-hand-03`), à côté de son identité à l'arrivée
([`StepMove`](../../Service/GameSetup/Step/StepMove.php#revele)).

## Le journal léger — `journal`

<a id="journal"></a>

**À côté de l'état enfin, `journal`** : les dernières lignes du journal léger jusqu'au rang lu, la plus récente en
dernier, chacune une phrase à gabarit traduite par le serveur — la même pour les deux sièges et pour un spectateur ;
une carte n'y est nommée que publique. Rien n'est stocké : la ligne se recompose à chaque lecture depuis ce que `step` lit
([ADR 0371](../../../../../docs/adr/0371-le-journal-leger-one-piece-s-ecrit-en-phrases-a-gabarit-facon-cucumber.md),
[ADR 0374](../../../../../docs/adr/0374-le-sujet-d-une-ligne-du-journal-one-piece-est-le-nom-du-siege.md),
[`Journal/OnePieceJournal`](../../Service/GameSetup/Journal/OnePieceJournal.php),
[fiche E5/4.7](../../../../../docs/tasks/one-piece/E5-moteur/4.7-le-journal-leger-gabarits-et-lignes-servies.md)).

```json
{"sequence": 6, "turn": 1, "seat": 1, "key": "turn.start", "params": {"subject": "Player 2", "turn": 1},
 "text": "Player 2 start turn 1"}
```

| Clef | Ce qu'elle dit |
|---|---|
| `sequence` | le rang qui a écrit la ligne ; un rang en écrit plusieurs (le mélange et le tirage, un début de tour) ou aucune (une phase) |
| `turn` | le tour où elle a lieu — celui du rang précédent, celui qui commence à partir de son `turn.start` |
| `seat` | le siège qu'elle nomme, `null` sinon |
| `key`, `params` | la clef de la liste fermée [`JournalKey`](../../Service/GameSetup/Journal/JournalKey.php) et les valeurs de ses trous ; pour un genre de fait sans gabarit, le genre du fait lui-même |
| `text` | la phrase dans la langue servie (le pool `onepiece_journal`, l'anglais par défaut) ; `null` pour un genre de fait sans gabarit — un aveu |

**Un début de tour écrit quatre lignes au plus** — `turn.start`, `turn.refresh` si quelque chose s'est redressé ou si
une DON!! est revenue, `turn.draw` ou `turn.no_draw`, `turn.don` si une DON!! est placée
([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#debut-de-tour)). **Une fin de tour en écrit une**,
`turn.end` au fait `end_main_phase` ; un `expire` n'en écrit aucune. **Une remise à zéro du compte des tours passés en
écrit une**, `main.reset_idle_turns`, le siège pour seul trou. **Un don de DON!! en écrit une**,
`main.give_don` : `params` porte `count`, le numéro de la carte (`number`) et son nom dans la langue servie
(`cardname`, le nom français en français, l'anglais en anglais, l'autre s'il manque —
[`JournalCardNames`](../../Service/GameSetup/Journal/JournalCardNames.php#cardname)), recomposé à chaque lecture. **Un Personnage joué en écrit une**, `main.play_character` : `params` porte `cost`, le
coût payé, et la carte comme `main.give_don` (`number`, `cardname`) ; **un Lieu joué en écrit une**,
`main.play_stage`, aux mêmes `params` — le Lieu qu'il remplace n'en a pas ; **un Événement joué en écrit une**,
`main.play_event`, aux mêmes `params`, son effet aucune, le coût de son effet réglé avec elle non plus ; **un sixième Personnage en écrit deux**,
`main.play_character` au rang de son paiement, la carte nommée étant celle que la demande `discard_character` désigne,
et `main.discard_character` au rang de la défausse, le Personnage défaussé (`number`, `cardname`) ; un `play_card` resté
`partial` garde l'aveu. **Une activation en écrit une**, `main.activate`, la carte activée (`number`, `cardname`) — son
coût n'en écrit aucune, ses mouvements le disent ([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#activer)).
**Une attaque en écrit deux, une par fait** : `battle.declare_attack` nomme l'attaquant, `battle.attack_target` la
cible, chacune par `number` et `cardname` ([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#attaquer)).
**Un blocage en écrit une** : `battle.block` nomme le bloqueur (`number`, `cardname`), `battle.no_block` dit le refus
([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#bloquer)). **Un contre en écrit une** :
`battle.counter_character` nomme la carte défaussée (`number`, `cardname`) et porte `amount`, la valeur du `power`
servi ; `battle.counter_event` nomme l'Événement (`number`, `cardname`) et porte `cost`, le coût payé — le coût de son
`[Contre]` n'en écrit aucune, ses mouvements le disent ;
`battle.no_counter` dit le refus
([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#contrer)). **L'étape de Dégât écrit la comparaison à la place de son `clash`**, en tête du
rang ou derrière l'effet qui le précède ([plus haut](#fin-du-combat-et-effet)), chaque ligne du combat à la place de
son mouvement parmi celles de l'effet : `battle.clash` (`attack`,
`defense`, au siège de l'attaquant), **puis une ligne par carte prise** : `battle.damage` nomme le siège qui subit
(`subject`) — deux sous `[Double attaque]` —, `battle.banish` la carte de Vie exilée (`number`, `cardname`),
`battle.ko` le Personnage mis K.O. (`number`, `cardname`) ; `battle.failed` quand l'attaque échoue, ses puissances
redites (`attack`, `defense`, ADR 0452) ; **le coup final sur un Leader
sans Vie écrit son dégât**, `battle.damage` avant `game.victory` (même ADR) ; la
carte de Vie dont le `[Déclenchement]` est demandé n'en écrit pas à ce rang, la fin du combat aucune
([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#degat)). **Un `[Déclenchement]` écrit son dégât au rang
de la réponse** : refusé, `battle.damage`, la ligne d'un dégât simple ; activé, `battle.damage` puis `battle.trigger`
(`subject`, `number`, `cardname`) ([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#declenchement)). **La fin de partie en écrit
une, la dernière de son rang** : `game.victory` (`subject` le vainqueur), `game.double_defeat` ou `game.draw` (sans
siège ni trou) ; le fait `concede` écrit `game.concede` avant elle ; un `turn_start` à `extra` écrit `turn.extra` après
`turn.start` ([`RankLines`](../../Service/GameSetup/Journal/RankLines.php#fin)). **Un effet résolu en écrit une, à sa
place parmi les mouvements, `partial` ou non** ([`EffectLines`](../../Service/GameSetup/Journal/EffectLines.php)) :
`effect.resolve` pour un `effect` `executed`, `effect.nothing` quand son rang est dit en entier par ses effets (« rien ne
se passe »), `effect.skipped` pour un `skipped` ; aucune pour `not_activated` ni pour `outcome: null` ; `params` porte
`number` (d'où `cardname`) et `window`, l'identifiant du moteur, que le texte remplace par son libellé (`window.{id}` du
pool, `[Jouée]`, `[On Play]`…). **Une réponse à un effet en écrit une**, quand son rang est dit en entier
([`AnswerLines`](../../Service/GameSetup/Journal/AnswerLines.php)) : `effect.choose` (`number`, une carte publique),
`effect.choose_count` (`count` : plusieurs cartes, ou une qu'un siège ne voit pas), `effect.choose_nothing`,
`effect.decline` (la carte de l'effet refusé), `effect.decline_cost` (un coût « You may … : » non payé, `8.3.1.4`, la
même carte), `effect.pay_cost` (le même coût payé, la même carte), `effect.option` (`count`, le rang de l'option à
partir de 1), et pour la réponse à un remplacement `effect.replace` (`number` la carte qui remplace, `instead` le fait
remplacé, que le texte remplace par son libellé `instead.{id}` du pool : « X : à la place du K.O. ») ou `effect.decline`
(la carte du premier remplacement refusé), suivie, quand le K.O. refusé a lieu dans le rang, de `battle.ko` (en combat)
ou `effect.ko` (par un effet), au siège du Personnage mis K.O. ; une instruction facultative appliquée, un nombre annoncé et un ordre gardent l'aveu. **Les cartes qu'un effet déplace en écrivent une par siège ou par
carte**, à la place de leur premier mouvement ([`EffectCardLines`](../../Service/GameSetup/Journal/EffectCardLines.php)) :
`effect.draw`, `effect.discard`, `effect.mill`, `effect.search`, `effect.to_deck_count` (`subject`, `count`) ;
`effect.to_hand`, `effect.to_deck`, `effect.ko`, `effect.trash` (`number`, `cardname`) ; `effect.play`, `effect.reveal`
(`subject`, `number`, `cardname` — une par carte révélée, celle d'une recherche comprise, avant l'`effect.search` de
son siège) ; `effect.life_add`, `effect.life_take` (`subject`) — une carte n'y est nommée que si
les deux sièges la voient dans l'un des deux états, sinon la ligne prend la forme au compte ; `ko`, `don`, `shuffle` et
`flip` n'en écrivent pas d'autre. **Les DON!! qu'un effet déplace en écrivent une par `don`**, à sa place
([`EffectDonLines`](../../Service/GameSetup/Journal/EffectDonLines.php)) : `effect.don_add`, `effect.don_return`,
`effect.don_ready`, `effect.don_rest` (`subject` le propriétaire des DON!!, `count`), `effect.don_give` (la carte qui
reçoit en plus, `number`, `cardname`). **Les valeurs et les états qu'un effet pose en écrivent une par carte**, à la place
de leur mouvement, dans tout rang dit en entier ([`EffectValueLines`](../../Service/GameSetup/Journal/EffectValueLines.php)) :
`effect.rest`, `effect.ready`, `effect.negate` (`number`, `cardname`) ; `effect.power`, `effect.cost` (`amount` signé,
`+1000`), `effect.power_set`, `effect.cost_set` (`amount` la valeur fixée) ; `effect.keyword` (`keyword`), `effect.cannot`
(`verb`), que le texte remplace par leur libellé (`keyword.{id}`, `verb.{id}` du pool) ; `effect.negate_player`
(`subject` le joueur, `window`) ; **chacune de ces six dernières écrit sa durée** : `until`, l'identifiant du moteur
que le texte remplace par une espace et son libellé (`until.{id}` du pool, « … jusqu'à la fin du tour »), et
`until_subject`, le siège que ce libellé nomme (celui de l'effet pour « votre prochain tour », l'autre pour « le prochain
… adverse », le propriétaire de la carte pour sa prochaine phase de Recharge) — sans durée, ni l'un ni l'autre, et la
phrase est la valeur seule ; une durée « … prochain tour adverse » ou « … prochaine phase de Fin adverse » posée pendant
le tour du siège qu'elle nomme finit à la fin de ce tour, et la ligne écrit quand elle finit : `until_label`
(`this_turn`, « jusqu'à la fin du tour », ou `this_end_phase`, « jusqu'à la fin de la phase de Fin ») à la place
d'`until_subject`, `until` gardant la durée du mouvement
([`EffectValueLines`](../../Service/GameSetup/Journal/EffectValueLines.php#finit-ce-tour),
[ADR 0488](../../../../../docs/adr/0488-trois-reponses-de-raulnet-sur-la-duree-ecrite-au-journal-et-ses-six-libelles-valides-one-piece.md)) ([`EffectValueLines`](../../Service/GameSetup/Journal/EffectValueLines.php#duree),
[ADR 0456](../../../../../docs/adr/0456-six-reponses-de-raulnet-sur-les-etats-et-les-valeurs-poses-par-un-effet-one-piece-la-ligne-ecrit-la-duree.md)) ;
une carte cachée à un siège n'y est pas nommée ; `deferred`, `can`, une interdiction
sur un joueur, `once_per_turn` et `expire` n'en écrivent pas. **Une protection qui joue en écrit une**,
`effect.prevent` (`number`, `cardname`), à la place de son `prevent`, après `battle.clash` dans un combat
([`ReplacementLines`](../../Service/GameSetup/Journal/ReplacementLines.php)). **Six lignes au plus** (`OnePieceJournal::LIMIT`) : la lecture remonte rang par rang et s'arrête dès qu'elle en tient
six ou atteint l'origine. **Un rang de `/rollback` n'écrit rien, et la lecture reprend au rang qu'il recopie** : après
un retour arrière, le journal est celui du rang repris.

<a id="journal-par-pages"></a>

**Le reste se demande par page** ([ADR 0426](../../../../../docs/adr/0426-le-journal-one-piece-sert-ses-six-dernieres-lignes-et-le-reste-a-la-demande-quand-le-joueur-remonte.md),
[fiche E5/4.34](../../../../../docs/tasks/one-piece/E5-moteur/4.34-le-journal-par-pages.md)). À côté de `journal`,
**`journalBefore`** dit où commence la page d'avant : `{"sequence": S, "skip": K}` — le rang de la plus ancienne ligne
servie et combien de lignes de ce rang le sont déjà —, `null` quand la lecture a atteint l'origine. **`GET
/api/sessions/{id}/state?journalBefore=S&journalSkip=K`** sert en plus **`journalPage`** : `{"lines": [...],
"before": {...}|null}`, les vingt lignes (`OnePieceJournal::PAGE`) qui précèdent les `K` plus récentes du journal lu au
rang `S`, la plus récente en dernier, chacune servie comme une ligne de `journal` — même forme, même langue, même pour
tout lecteur —, et le curseur de la page d'avant. Le paramètre se lit dans le plugin
([`JournalPages`](../../Service/GameSetup/Journal/JournalPages.php#page-servie)), le contrat du Core n'en portant
aucun ; sans `journalBefore`, aucune clef `journalPage` ; un curseur qui n'est pas deux entiers positifs ou nuls, ou un
rang au-delà du rang lu, sert `journalPage: null`. **Le curseur dit le rang et le compte** parce qu'une lecture coupe
un rang en son milieu ([`JournalCursor`](../../Service/GameSetup/Journal/JournalCursor.php#curseur)) ; une page ne
relit que les snapshots de ses rangs ([`OnePieceJournal`](../../Service/GameSetup/Journal/OnePieceJournal.php#page)).

## Ce que le schéma ne tient pas

<a id="limites"></a>

Le schéma tient la forme. Les capacités de zone, les dix DON!! d'un siège, les cinquante et une cartes et un porteur
introuvable sont des invariants (`GameStateInvariants`) ; l'exclusivité d'`amount`, `count` et d'un nom, et les
valeurs de `designated`, `decisions` et `chosen` sont tenues par la relecture. Les identifiants d'effet, de fenêtre,
de nœud, de `Count`, de mot-clef et de verbe sont ceux des artefacts `CardAst` : ni le schéma ni la relecture n'en
ferment la liste.

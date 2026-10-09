# Task 124 — la PILE DE CONTINUATIONS : un pas du moteur qui s'interrompt au milieu et reprend là où il était (359.3, 419.3, 466.1, 370.1.c)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 13 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les trois ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base », les recommandations en A).** Zéro JS/CSS. **Un schéma de partie monte,
1.49, avec son ADR 0070 écrit dans la task** : le plateau porte une PILE là où il portait un
enregistrement plat.

## Le fait — deux familles butent sur la même absence, et elle est nommée depuis la task-04

`SuspendedResolution` (`Game/Play/SuspendedResolution.php:65-84`) est **un enregistrement plat, un
seul rang** : `{instanceId, seatIndex, stepIndex, remaining, stage}`. Il porte UNE question, posée
par UN item en résolution, et c'est ce qui a permis neuf arrêts sans jamais empiler. Deux mécaniques
demandent d'interrompre un pas **au milieu** et de reprendre PLUS TARD, après que quelqu'un d'autre
a agi — ce qu'un enregistrement plat ne dit pas :

| Famille | Cartes | Ce qui manque | Où c'est nommé |
|---|---|---|---|
| **un SORT joué en résolution** (419.3) | `Fizz, Trickster` (sfd-140-221), `Kai'Sa, Evolutionary` ×2 (ogn-112-298, -a) — « *you may play a spell from your trash… ignoring its Energy cost* » | un sort « *lingers on the Chain* » (359.3) et ouvre la fenêtre de la 359.3.c : la résolution EXTÉRIEURE doit rendre la parole à l'autre siège au milieu d'un pas, puis reprendre au rang suivant quand le sort a résolu | `LimitedPlay` `#le-perimetre` (88) : « *ce qui le débloquerait est la pile de continuations que `SuspendedResolution` nomme depuis la task-04* » ; refus `optional:play:spell` |
| **un Replacement de mort OPTIONNEL à coût** (370, 371.2) | `The Boss` ×3, `Altar of Blood` — « *may pay … to recall it instead* » | la question se pose au MILIEU d'un Cleanup (323.5 / 466.1.a.1 3b), appelé synchroniquement depuis le milieu d'un pas ; reprendre entre la 466.1 et la 466.3 demande une position que rien ne stocke | task-120 T2 ARRÊTÉE : « *un Cleanup n'est pas un pas du moteur* » ; refus `would_instead:die:optional` |

**Ce qu'il faut est UNE chose** : que l'endroit où un pas s'est interrompu soit un FAIT du plateau,
relu à la reprise — une **continuation** —, et qu'il puisse y en avoir plusieurs empilées (un sort
joué depuis une résolution peut lui-même poser une question). C'est le chantier structurel que
quatre plans ont contourné ; il ouvre 7 cartes aujourd'hui et une classe de mécaniques demain.

```
359.3.   (un sort finalisé reste sur la Chain jusqu'à sa résolution — il « lingers »)
359.3.c. (la fenêtre de Reactions qu'un sort ouvre)
419.3.   Game effects may result in cards being played as part of their resolution.
419.3.b. Treat all steps of Play as normal, except as noted by the game effect…
466.1.   (le Combat Cleanup — 3a dégâts, 3b morts, 3c dégâts effacés, 3d Recall)
370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
371.2.a. …the player who controls the Replacement Effect may choose to apply it to the event.
```

## Ce qui existe, `fichier:ligne`

- `Game/Play/SuspendedResolution.php:65-140` — l'enregistrement plat, `answered()`,
  `allAnswered()`, `fromArray()` ; `Boardgame::suspendedResolution()` (1.15) ; `SuspensionStage`
  (neuf arrêts) ; `EffectExecutor::execute()` :240 (« *jusqu'à celle qui demande quelque chose*,
  `#suspendre` »), `resumeResolution()` ; `RiftboundPlayCardAction` `#apres-une-reponse` (la
  continuation d'une réponse, :539 de `RiftboundApplySessionAction`) ;
- `Game/Play/LimitedPlay.php:20-40` — `#le-perimetre`, `#deux-questions-un-rang` (88) : un permanent
  joué en résolution est UN pas synchrone ; un sort ne l'est pas ; `PlayEffectShape.php:55,112,159` —
  le refus `play:spell` et sa raison ;
- `Game/Combat/CombatProcess.php:498-524` — `resolveCombat()` : `invokeSpecial(SpecialCleanup::
  Combat)` puis `becomesOutstanding(StateChanged)` — les sous-étapes de la 466.1 en séquence
  synchrone ; `Game/Cleanup/Cleanup.php:164-186` — `becomesOutstanding()`, `invokeSpecial()`,
  `perform()` ; **56 fichiers de `Game/` nomment le Cleanup** ;
- `Game/Action/Kill.php` — le point d'interception de la 370 (120), `DeathReplacements` (relu) ;
  le refus `would_instead:die:optional` ; `docs/tasks/task-120-…md` § « Où la T2 s'est arrêtée » ;
- `Service/GameSetup/RiftboundAdvanceSession.php:155,273,357,531` — `advance()`, un pas = un
  snapshot ; `.agent/routing.md` (« *chaque pas écrit son propre snapshot* ») ;
- `docs/adr/0069` — le modèle d'un ADR de schéma ; `.agent/database.md` — la table des versions.

## Spécification — trois tranches, un commit chacune

### T1 — la pile (schéma 1.49)

1. **⚖️ n°1 — UNE pile de continuations remplace l'enregistrement plat** : **option A** —
   `Boardgame::$continuations` (schéma **1.49**, ADR 0070), une liste ordonnée de FRAMES dont la
   tête est ce que `suspendedResolution()` rendait ; chaque frame porte **où** un pas s'est
   interrompu et **quoi** reprendre : `kind` (vocabulaire fermé, `from()` LÈVE), la position, et ce
   que la reprise doit savoir. Deux `kind` dans cette task : `resolution` (l'actuel `{instanceId,
   seatIndex, stepIndex, remaining, stage}` — la relecture d'un payload 1.48 le convertit en une
   pile d'UNE frame, donc **un payload 1.48 est lu exactement**) et `combat_cleanup` (T3). La
   question ouverte est TOUJOURS celle de la frame de tête ; les frames dessous attendent. `advance()`
   ne change pas de contrat : un pas, un snapshot. **Option B** — un second champ à côté de
   `suspendedResolution` pour « ce qui attend » : deux vérités sur l'arrêt courant.
2. **Ce qui ne change pas** : les neuf arrêts, leurs énumérateurs, `awaiting.detail`, les identifiants
   d'action, `SuspendedResolution::answered()` — ils opèrent sur la frame de tête. Un test tient
   qu'aucun `awaiting` servi ne bouge sur les plateaux pré-montés (`app:e2e:stage`) et que la
   relecture 1.48 → 1.49 rend une pile d'une frame partout où une suspension existait.

### T2 — le sort joué en résolution (419.3)

3. **⚖️ n°2 — `play:spell` par la pile** : **option A** — quand une résolution fait jouer un SORT
   (`LimitedPlay`), la frame `resolution` de l'appelant reste sur la pile au rang du pas ; le sort
   suit le Process of Play (419.3.b) et reste finalisé sur la Chain ; la fenêtre de la 359.3.c
   s'ouvre pour l'autre siège (`reaction`, la 74 — `pass_always` par défaut) ; quand le sort
   résout, `EffectExecutor` reprend la frame de tête au rang SUIVANT (`#suspendre`). Si le sort
   pose lui-même une question, une frame `resolution` de plus s'empile — c'est la pile. Fizz et
   Kai'Sa : « *from your trash* » (origine `trash`, 65/88), « *ignoring its Energy cost* »
   (`ignoresCost`, 88), « *recycle that spell after* » (416). **Option B** — résoudre le sort
   « inline » sans fenêtre : jouer PLUS que la règle (aucune Reaction possible), l'inverse de la
   stance de l'ADR 0006.
4. Tests : Fizz joué, un sort du Trash choisi et joué gratuitement ; la fenêtre s'ouvre à
   l'adversaire (un `[Reaction]` en main y est offert) ; le sort résout puis la résolution de Fizz
   reprend au rang suivant (le recycle) ; un sort qui cible → deux frames, la question du sort est
   celle de tête ; un CPU des deux côtés → 0 gel ; relecture 1.48.

### T3 — le Cleanup interrompu (466.1, 323.5) et le Replacement optionnel

5. **⚖️ n°3 — la frame `combat_cleanup`** : **option A** — `resolveCombat()` (466.1) devient
   RE-ENTRANT : la 3b (323.5, les morts) tue les unités une par une par `Kill::perform()`, et quand
   un Replacement OPTIONNEL s'applique (120, `would_instead:die:optional`), le pas s'interrompt avec
   une frame `combat_cleanup {battlefieldIndex, subStep: 3b, pending: [instances restant à
   tuer], killedSoFar: [...]}` et la question `replace:accept/decline` (la forme de la 83 —
   l'attente `choice`, le `detail` du `rescost:`) ; à la réponse, le Kill reprend (remplacé ou non),
   puis les morts restantes, puis 3c/3d et la 466.3 depuis la frame. Le Cleanup ORDINAIRE (322/323
   hors Combat) reçoit le même traitement au même site — `Cleanup::perform()` sait s'interrompre
   sur une mort et reprendre — **ou** est nommé hors périmètre si sa reprise demande plus qu'une
   position : le dire, avec le site. **Si la re-entrance de la 466.1 demande plus qu'une frame
   (par exemple parce que la 465.2 recalcule le Combat Result APRÈS 3b), la T3 S'ARRÊTE et le dit**,
   comme la 120 — cette fois avec la pile écrite, donc avec une frame à montrer. **Option B** —
   différer la mort après le Cleanup : refusé par la règle (le 3c efface les dégâts, l'unité
   survivrait gratuitement — mesuré par la 120).
6. Tests : The Boss avec une unité buffée qui meurt en Combat → la question posée AU MILIEU du
   Combat Cleanup, `accept` (rune + exhaust) → l'unité à la Base, le buff dépensé, le Combat reprend
   avec les morts restantes, le résultat juste ; `decline` → la mort a lieu ; un CPU décline
   (`declines_optional_costs`) ; deux unités qui meurent en même temps, une seule remplacée ;
   Altar of Blood hors Combat → rien.

### T4 — la mesure

7. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des 7, le backlog ;
   **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen (référence
   **14-16, 17 226 pas**) et une paire qui porte Fizz ou Kai'Sa Evolutionary (les listes Kai'Sa en
   portent) ; 0 gel ; le compte de frames empilées (profondeur max), de sorts joués en résolution,
   de fenêtres ouvertes par eux. **Les plateaux pré-montés** (`make db-e2e`, `js-e2e`) doivent
   rester verts : un `awaiting` qui change de forme casserait le navigateur.
8. Documentation : ce dossier ; ADR 0070 ; `.agent/database.md` (1.49, « *un payload 1.48 est une
   pile d'une frame* ») ; `.agent/moteur.md` — « *Une résolution SAIT S'ARRÊTER pour demander* » et
   `#le-play-en-resolution` réécrits au présent, la ligne « *un Cleanup n'est pas un pas* » de la
   120 remplacée ; `.agent/routing.md` si `awaiting` gagne une source ; `make adr-index` ;
   `make measures-index`.

## Hors périmètre — nommé

- **les autres Replacements** (dégâts « would be dealt », 437 ; Zilean ; Symbol of the Solari) :
  chacun son site d'interception, la pile ne les écrit pas ;
- **une politique CPU qui accepte** un Replacement ou joue un sort depuis une résolution : la
  décision viendra du plan de jeu (ADR 0065) ;
- **le geste incrémental d'ordonnancement** (383.3.d au-delà de 4).

---

## Livrée le 2026-09-15 — T1 ÉCRITE, T2 et T3 ARRÊTÉES, et l'arrêt est une MESURE

| Tranche | État | Ce qui la résume |
|---|---|---|
| **T1 — la pile** | **écrite** | `Boardgame::$continuations`, schéma **1.49**, ADR **0070**, relecture 1.48 → une pile d'une frame |
| **T2 — `play:spell`** | **ARRÊTÉE** | la pile ne manque plus ; ce qui manque est mesuré, et **aucune carte n'est derrière le refus** |
| **T3 — le Cleanup interrompu** | **ARRÊTÉE** | la 466.1 demande **trois** choses qu'une frame ne porte pas, chacune lue au code |
| **T4 — la mesure** | **écrite** | deux paires CPU, 60 parties, 32 197 snapshots, profondeur max **1** |

**Le cadrage annonçait « *il ouvre 7 cartes aujourd'hui* ». Il en ouvre ZÉRO, et c'est le
résultat** — pas un défaut. Les sept cartes existent, leur refus est réel, et ce que la mesure
montre est que la **pile n'était pas ce qui les tenait dehors**. La pile, elle, est écrite : c'est le
chantier structurel que quatre plans avaient contourné, et il ne sera plus à refaire.

<a id="tranche-1"></a>
### Tranche 1 — la pile (`389dfdf0`)

`Boardgame::$continuations` remplace `$suspended`. Trois classes nouvelles, toutes dans
`Game/Play/` :

| Fichier | Ce qu'il porte |
|---|---|
| `ContinuationKind` | le vocabulaire fermé — `resolution`, `combat_cleanup` — dont `from()` LÈVE |
| `Continuation` | le contrat d'une frame : sa sorte, et le siège qu'elle fait attendre |
| `Continuations` | la pile immuable — `head()`, `pushed()`, `popped()`, `withHead()`, `count()` |

`SuspendedResolution` devient une **frame** : elle gagne `kind()`, `awaitedSeat()`, un cinquième
champ `awaitsChainItem` (l'item dont elle attend la sortie de Chain — `#parquee`) et rien d'autre.
Ses quatre champs, `answered()`, `allAnswered()` et `isAnswered()` sont inchangés.

**Ce qui n'a pas bougé d'un caractère** : les neuf arrêts, leurs énumérateurs, `awaiting.detail`,
les identifiants d'action, `advance()` (un pas, un snapshot) et `projection`. Tous opèrent sur la
TÊTE, c'est-à-dire sur ce que `Boardgame::suspendedResolution()` leur rendait déjà.

**Deux gestes là où il y en avait un** :

- `clearSuspendedResolution()` **dépile** la tête — ce que faisait le `= null` ;
- `clearFinishedResolution()` dépile **seulement si la tête n'est pas parquée**, et c'est le geste
  que `PlayCard::resolveTopItem()` appelle. La propriété « *une suspension ne survit jamais à l'item
  qui l'a posée* » se lit autrement sur une pile : la tête peut être la frame d'un **autre** item —
  c'est même ce qu'une frame parquée est —, et la dépiler ferait perdre la résolution extérieure
  d'un `play:spell`.

**Le refus de `suspendResolution()` ne disparaît pas, il se resserre** : deux questions ouvertes au
même moment restent une `LogicException` (340.1, 321) ; une frame au-dessus d'une frame **parquée**
est licite, et c'est la pile.

**La relecture 1.48** est tenue par deux tests : `continuations` absent + `suspended` présent → une
pile d'une frame ; les deux absents → une pile vide. Un `kind` inconnu LÈVE, `combat_cleanup` aussi
— elle n'a aucun lecteur.

<a id="tranche-2"></a>
### Tranche 2 — `play:spell` : ARRÊTÉE (`6068e03e`)

> ⚖️ n°2, option A : « *le sort suit le Process of Play (419.3.b) et reste finalisé sur la Chain* ».

**La mesure a été faite AVANT d'écrire**, en levant le refus et en recompilant les trois cartes :

| Carte | `cardId` | Premier refus une fois `play:spell` levé |
|---|---|---|
| `Fizz, Trickster` | sfd-140-221 | `unsupported_node: delayed:scope:none` — sa seconde moitié (« *recycle that spell* ») est une capacité RETARDÉE sans fenêtre (390.2) |
| `Kai'Sa, Evolutionary` | ogn-112-298 | `targeting_effect: optional:play:filter:statComparisons:energy_cost` — un plafond de coût **DÉRIVÉ** (« *costing less than your points* ») |
| `Kai'Sa, Evolutionary` | ogn-112a-298 | idem |

**Ce sont les trois seules du corpus**, et `LimitedPlaySpellCorpusTest` le PIN sur les artefacts :
un set qui en ajoute une quatrième fait rougir le test et l'arrêt se relit. C'est la stance
d'`UnemittedEventTest`.

**Ce qui manque n'est donc plus la pile**, et les deux manques réels sont lus au code :

- **l'étape 2 d'un sort ARBITRAIRE** (355.3, 355.5, 383.3.b). `playByEffect()` n'en résout aucun
  parce qu'un permanent joué par effet n'en a aucun ; un sort en a la plupart du temps. Les répondre
  demande `RiftboundTargetChoice` et `RiftboundModeChoice`, qui vivent dans `Service/GameSetup/` —
  `Game/Play/PlayCard` ne peut pas les appeler sans faire de deux collaborateurs un cycle, ce que le
  commentaire `#jouer-sarrete-aussi` d'`EffectExecutor` refuse déjà pour la même raison ;
- **les termes de la Limited Play ne survivent pas à la question.** Un item resté Pending le temps
  d'un choix est relu par `RiftboundPlayableCards::pending()`, qui rebâtit son prix **depuis la
  carte** via `among()`. `ChainItem` porte `alternateCost` (829.1.c.1) et **rien** de la 419.3.b,
  donc un « *ignoring its Energy cost* » serait repayé au tarif imprimé au second passage. Le
  combler est une montée de schéma à part.

**Écrire le chemin quand même aurait été une infrastructure sans besoin mesuré** — ce que
`.agent/ai.md` refuse pour Messenger (⚖️ n°2 de la task-36) — et, pire, un chemin qu'**aucune partie
ne traverse** : seuls des plateaux montés à la main sur un nœud `play` fabriqué l'exerceraient.

<a id="tranche-3"></a>
### Tranche 3 — le Cleanup interrompu : ARRÊTÉE (`708ff3ca`)

> ⚖️ n°3 : « *Si la re-entrance de la 466.1 demande plus qu'une frame … la T3 S'ARRÊTE et le dit,
> cette fois avec la pile écrite, donc avec une frame à montrer.* »

**Elle en demande trois**, et la frame proposée par le cadrage n'en porte aucune :

```
combat_cleanup { battlefieldIndex, subStep: '3b', pending: [...], killedSoFar: [...] }
```

| Ce qu'il faudrait reprendre | Pourquoi la frame ne le porte pas |
|---|---|
| **quel appelant** | `Cleanup::becomesOutstanding()` / `invokeSpecial()` sont invoqués depuis **29 sites** (`PlayCard` ×18, `CombatProcess` ×4, `AddAbilities` ×4, `StandardMove`, `ExpireTurn`, `RiftboundTurnEngine`), chacun une ligne au milieu d'une méthode qui **continue après**. `combat_cleanup` n'en couvre qu'un — et « *would die* » de `The Boss` n'est pas borné au Combat, donc l'accepter ne serait juste que sur une fraction de son texte |
| **où dans le Cleanup** | `replaceDeaths()` vit dans `sequence()`, dans la boucle de point fixe de `toFixedPoint()` (322), dans `perform()` et son garde de réentrance. Reprendre demande l'**itération** et les **sept accumulateurs** du `CleanupReport` — dont `recalled`, que `resolveCombat()` relit pour le « *No Result* » de la 466.3.d |
| **où dans l'appelant** | `resolveCombat()` enchaîne 466.3 → 466.5 → 466.7 après la 466.1, et les trois lisent les unités **restantes**. C'est la position d'un pas du moteur dans sa propre méthode — le seul objet de cette liste que la T1 n'a pas écrit |

**Rejouer le Cleanup à zéro après la réponse ne les retrouve pas** : la 323.1 peut conclure et la
323.2 mute des désignations **avant** qu'on atteigne `replaceDeaths()`, et les accumulateurs des
itérations précédentes seraient perdus ou doublés. **Différer la mort** reste refusé par la mesure de
la task-120 — le 3c efface les dégâts du plateau entier dans le même passage, donc l'unité
survivrait gratuitement.

**Ce que la T3 livre est donc le refus RE-VISÉ** : `would_instead:die:optional` ne dit plus « il
manque la pile » mais nomme le travail réel — **une file de décisions demandées AVANT le Cleanup**,
que le Cleanup relirait sans jamais s'interrompre. `ContinuationKind::CombatCleanup` reste écrite et
sans producteur, avec sa relecture qui LÈVE.

---

## Mesures

<a id="couverture-124"></a>
### La couverture des effets, avant et après

`make effects-coverage`, corpus de 1 180 cartes, rejouée sur le même arbre.

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant (`152e0cfd`) | 93 | 505 | 582 | 4 |
| après (`708ff3ca`) | 93 | 505 | 582 | 4 |

**Aucun chiffre ne bouge, et c'est le résultat de la task** : les deux tranches qui auraient fait
entrer des cartes se sont arrêtées, chacune pour une raison mesurée. Un schéma de partie peut monter
sans qu'une seule carte change de colonne — la pile est un état du plateau, pas une lecture du
corpus.

<a id="somme-close-124"></a>
### La somme close — les SEPT cartes du cadrage, carte par carte

| Carte | `cardId` | Verdict | Ce qui la tient dehors |
|---|---|---|---|
| `Fizz, Trickster` | sfd-140-221 | refusée | `optional:play:spell`, puis `delayed:scope:none` (390.2) |
| `Kai'Sa, Evolutionary` | ogn-112-298 | refusée | `optional:play:spell`, puis un plafond de coût **dérivé** |
| `Kai'Sa, Evolutionary` | ogn-112a-298 | refusée | idem |
| `The Boss` | ogn-269-298 | refusée | `would_instead:die:optional` — la file de décisions d'avant-Cleanup |
| `The Boss` | ogn-310-298 | refusée | idem |
| `The Boss` | ogn-310-star-298 | refusée | idem |
| `Altar of Blood` | unl-206-219 | refusée | idem, **plus** le trou de grammaire que la task-120 nomme (« *here* » et « *during combat* » absents de l'artefact) |

**Aucune carte n'entre, aucune ne sort.** Les deux motifs de refus gardent leur **nom** et changent
leur **raison** — ce qui est la seule chose qu'un refus ait le droit de faire quand le travail qu'il
attendait a été fait ailleurs.

<a id="cpu-124"></a>
### Les deux paires CPU — la pile ne déplace RIEN

`riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`, `deck_plan` des deux
côtés.

| Paire | Score | Pas | Terminées | Gels |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 226** | 30/30 | **0** |
| `Endless Jinx` / `Zed Lex 1` (Fizz ×3 des deux côtés) | **28-2** | **14 911** | 30/30 | **0** |

**La première est la référence du plan 19 au chiffre près** — 14-16 et 17 226 pas —, ce qui est la
propriété qu'on cherchait : un schéma qui change la FORME d'un champ ne doit déplacer aucun coup.

**La seconde a été choisie pour l'entrante et n'en a aucune**, ce que la tranche 2 avait mesuré :
aucune liste du corpus ne porte `Kai'Sa, Evolutionary`, et les cinq qui portent `Fizz, Trickster`
le jouent sans que sa capacité compile. Elle reste utile — **445 arrêts de défausse (422.1.a) et
1 223 résolutions** y traversent la pile.

<a id="profondeur-124"></a>
### La PROFONDEUR de la pile, mesurée et jamais bornée

Requête sur les 32 197 snapshots que les 60 parties ci-dessus ont écrits :

| | |
|---|---|
| snapshots écrits | **32 197** |
| profondeur **maximale** | **1** |
| snapshots portant au moins une frame | **1 107** |
| frames **parquées** | **0** |
| payloads portant encore la clef `suspended` | **0** |
| `schemaVersion` | **1.49** partout |
| sorts joués en résolution / fenêtres ouvertes par eux | **0 / 0** |
| morts remplacées / déclinées | **0 / 0** |

**Une profondeur de 1 est exactement ce que le corpus permet aujourd'hui** : les deux seuls chemins
qui en demanderaient deux sont ceux que les tranches 2 et 3 ont arrêtés. Le nombre est publié parce
que c'est une **mesure** — ce moteur ne se donne aucune borne de profondeur, la 419.3 n'en écrivant
aucune.

<a id="les-plateaux-pre-montes"></a>
### ⚠️ `make db-e2e` est ROUGE sur `main`, et il l'était AVANT cette task

Le cadrage demandait `make db-e2e` puis `make js-e2e` verts. Le premier échoue, **identiquement
avant et après** :

```
[ERROR] Scénario « attaque-cible », pas 33 : « pass » refusé pour le siège 0
        — "pass" is not a legal action during a Showdown.
```

Vérifié en rejouant `make db-e2e` sur `152e0cfd` (la base, `main`) avec une base reconstruite de
zéro : **même scénario, même pas, même message**. Le défaut est donc antérieur à la task-124, et
`make js-e2e` ne peut tourner ni avant ni après — les parcours consomment des plateaux que la
huitième étape de `db-e2e` n'a pas écrits.

**Ce que l'équivalence prouve quand même** : la mise en scène est un rejeu de gestes à travers le
moteur, et elle atteint le **même pas** avec le **même refus** des deux côtés. Aucun `awaiting` n'a
changé de forme. Le diff ne touche par ailleurs **aucune ligne** de `public/js/`, `public/css/` ni
`templates/`.

**Ce qui le débloquerait n'est pas dans le périmètre de cette task** : c'est une lecture du scénario
`attaque-cible` contre le moteur courant, à cadrer à part.

## Journal des .agent

**`.agent/database.md`** — la ligne **1.49** dans la table des versions, et `ContinuationKind::from()`
ajouté à la liste des relectures qui LÈVENT. La phrase « *La dernière est la 1.48* » devient
« *1.49* ».

**`.agent/moteur.md`** — trois passages réécrits au présent :

- « *Une résolution SAIT S'ARRÊTER pour demander* » gagne l'ancre `#la-pile-de-continuations` et dit
  ce que le plateau porte **aujourd'hui** : une pile, sa tête, sa frame parquée, et la profondeur
  mesurée. Le compte d'arrêts y passe de « huit » à « neuf » (il avait vieilli depuis la 1.44) ;
- `#le-play-en-resolution` — le refus `play:spell` ne renvoie plus à « la pile de continuations que
  ce fichier nomme depuis la task-04 » mais aux **deux manques mesurés** ;
- la ligne « *un Cleanup n'est pas un pas du moteur* » de la task-120 est **remplacée** par
  `#le-replacement-optionnel` : la pile est écrite, et ce qui manque est nommé en trois points.

**`.agent/routing.md`** — **AUCUNE ligne**. `awaiting` ne gagne aucune source : les deux tranches qui
lui en auraient donné une se sont arrêtées, et `projection` ne sert pas `continuations` — le
navigateur ne lit pas `state` (`.agent/moteur.md` § « Le masquage s'arrête à `projection` »).

**`.agent/plateau.md`** — **AUCUNE ligne**, pour la même raison : aucune question nouvelle n'atteint
l'écran.

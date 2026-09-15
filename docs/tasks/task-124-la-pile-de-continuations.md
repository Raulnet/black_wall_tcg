# Task 124 — la PILE DE CONTINUATIONS : un pas du moteur qui s'interrompt au milieu et reprend là où il était (359.3, 419.3, 466.1, 370.1.c)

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

# Moteur Riftbound — La Chain, le Cleanup, et le masquage

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 2826 à 2967 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
### Ce que la Chain attend encore de ses producteurs

La Chain est une liste ordonnée de `ChainItem` (statut Pending/Finalized, 329) sur `Boardgame`,
unique par construction (330.1) ; Open/Closed s'en **dérive** (`TurnState`, 310) et n'est jamais
stocké ; Priority et Focus sont deux droits distincts dont les quatre lois de la 311 vivent dans les
mutateurs de `PriorityAndFocus` (313.2 à 313.5), et le cycle FEPR (337-340) tourne sur
`ChainProcess`. `projection.chain` la sert — items, statut, contrôleur, choix, la carte décrite et
la **source** d'une capacité ([ADR 0013](../../../../../docs/adr/0013-chain-items-source.md)) — publique, parce
que la 328 pose le carton face visible.

**L'ordre est lu et jamais recalculé** : `items` va du plus ancien au plus récent, la 340.1 résout
du plus récent, donc la pile s'affiche à l'envers et l'écran écrit « résout du haut » — §12.13
refuse la flèche seule, qui se lit aussi bien « A puis B » que « B nourrit A ».

- [x] **337.2** — un Unit ou un Gear résout dès sa finalisation, donc `ChainProcess::finalize()`
      n'accorde Priority à personne dans ce cas. La troisième moitié de la règle, la capacité qui
      `[Add]`, n'atteint **jamais** la Chain — la 430.2 la fait résoudre à côté (`AddAbilities`
      `#chain`).
- [x] **426 — le CONTRE** : un sort finalisé quitte la Chain et sa carte va au Trash (426.1.a.1),
      ou au **Bannissement** s'il avait été joué pour son `[Flow]` (829.1.b.1 — « *leave the Chain*
      » sans nommer la cause). **Un troisième cas existe depuis la task-94 et n'est pas un
      remplacement** : un sort qui s'est banni LUI-MÊME (428, « *Banish this* ») a déjà quitté la
      Chain, donc la sortie ne trouve aucune carte et rend `null` (`#le-banish`). Trois clauses sont **gratuites** et c'est ce qui rend la règle
      courte : la 426.1.b (« *not considered to have been played* ») est vraie parce que
      `card_played` ne part plus qu'à la résolution, la 426.1.c parce que rien ne rend jamais un
      coût, et l'oubli des cibles parce qu'elles vivent dans l'item qui part. Un item **Pending**
      n'est pas contrable (337.1 : il n'a pas fini d'être joué), et « *Counter an ability* » n'est
      **pas** écrit — les 11 nœuds du corpus disent tous `spell`, et une capacité contrée
      demanderait de nommer un **item** que rien n'identifie (377.3.a.1).
- [ ] **338.1.a** — il n'y a **pas** de méthode `execute()` sur `ChainProcess` : elle ne saurait
      faire que la moitié de sa règle, l'autre moitié étant le Process of Play lui-même. Le code de
      refus `not_a_reaction` (338.1.a.2) a son site — `PlayCard::begin()` refuse une seconde carte
      tant que l'état est Closed.
- [x] **340.1** — `EffectExecutor` exécute les effets de l'item qui résout, « *in their entirety* »,
      sans jamais rendre la main au moteur de pas : l'atomicité de §52/RFT-GAME-012 est garantie par
      la **structure de la boucle** plutôt que par une vérification.
- [x] **340.2.a / 346** — le Focus passe au joueur suivant si la résolution a lieu pendant un
      Showdown, **sauf** si la Chain s'est ouverte sur un déclenchement ou une capacité `[Add]`
      (346.1). Le « *chain opened as a result of* » se **DÉRIVE** sans champ de plus — la Chain est
      une pile, donc le dernier item retiré est le premier posé —, et ce qu'il faut lire est
      « déclenchée » et non « capacité » : `awaitsItsController()` (schéma 1.21) distingue
      exactement une **activée** (que son contrôleur a décidé de jouer) d'une **déclenchée**. La
      seconde moitié de la 346.1 est **VIDE et le restera** : un `[Add]` n'atteint jamais la Chain.
      `ChainProcess::returnToAnOpenState()` `#346`.
- [x] **420.3 — la résolution suspendable**, écrite pour les **PERMANENTS** (task-88) : voir
      `#le-play-en-resolution`. `Death from Below` (unl-186-219) reste dehors, et **au-dessus du
      `play`** — la carte est refusée sur son `conditional:comparison`, donc le « it **had** » et son
      *look-back* (359.3.e.13) ne sont même pas atteints (task-84 `#le-look-back-de-might`).
- [x] **318-324, le Cleanup** — les **quatorze** sous-étapes de la 323 dans l'ordre du règlement
      (dont les vides, nommées), le point fixe de la 322 avec un plafond qui **lève**, les Special
      Cleanups de la 324, et les deux exclusions mutuelles encodées dans la **structure** : la 320
      parce que `Cleanup` ne connaît pas `ChainProcess` et n'atteint la Chain que par un
      **événement**, la 321 parce que `EffectExecutor` ne connaît pas `Cleanup` (un test le vérifie
      sur le fichier lui-même).

### Ce que le Cleanup constate, et ce qu'il ne décide jamais

Neuf des quatorze sous-étapes de la 323 ont été **écrites et vides** ; ce qui reste vide aujourd'hui
l'est pour une raison nommée.

| 323 | État | Pourquoi |
|---|---|---|
| 323.2 | écrite | **seul écrivain** des désignations d'unités, ce que la 466.2.c.3.a impose |
| 323.5 | écrite | perdre le contrôle d'un battlefield qu'aucune Unit n'occupe (190.4.c) |
| 323.6 | écrite | le rappel, y compris le **gear orphelin** de la 149.3 (un attaché dont le porteur est mort à un Battlefield) |
| 323.7 / 323.8 / 323.9 | **dérivées** | `Battlefield::showdownIsStaged()` / `combatIsStaged()` — la 323.7.a donne la condition sous laquelle la marque survit, donc la marque n'est que le nom de cette condition |
| 323.10 | écrite | avec le rebond de la 323.10.a |
| 323.11 / 323.12 | **vides, et elles doivent le rester** | la condition entière est **dérivable du plateau**, donc `CombatProcess::outstanding()` la lit et le Cleanup n'appelle personne |
| 323.13 | écrite, atteignable | un Showdown devient un Combat Showdown quand un Move par effet y amène une unité adverse : la promotion désigne les joueurs (466.2.c.1), crie `combat_opened` par l'émetteur de `CombatProcess::open()` (466.1, seconde voie) et ne touche pas au Focus (466.2.c.1.b) — [task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t1-focus) |

**370.1.c — et une mort qu'un Replacement remplace n'entre dans AUCUNE de ces quatorze
sous-étapes** : le Cleanup pose la question au point d'interception unique (`#un-replacement-de-mort`)
**avant** la 808.1.d.2, et ce qu'il retire de son inventaire est publié — `CleanupReport::$replaced`,
une liste à part parce que « cette unité avait des Lethal Damage et n'est pas morte » est un fait
qu'aucune autre ne dit et que la 322 doit compter comme un changement.

**Un Cleanup ne décide rien : il pose l'Outstanding Task et rend la main.** C'est aussi ce qui évite
un cycle — `CombatProcess` a besoin du `Cleanup` (468.1 invoque un Combat Special Cleanup) ; un
`Cleanup` qui l'aurait appelé en retour aurait fait se tenir les deux.

**Le choix de la 323.11/323.12 n'a pas de producteur, et pour une raison de plateau** : plusieurs
Battlefields Staged simultanément demanderaient deux Moves dans le même tour, or un siège n'en fait
qu'un (144.3, le Move simultané, est écarté). Un seul candidat ne laisse aucune alternative.

<a id="pas-la-might"></a>
**UN AVEU EST SÛR LÀ OÙ IL EST LU, ET PAS EN SOI** — la leçon la plus transférable de cette
routine. `UnitMight::of()` rend `null` pour « ce n'est pas une Unit », ce qui est exact du **corpus**
et faux d'un plateau monté sur des identifiants déclarés : la 323.4 en tire une **inaction** (« ne la
tue pas »), donc un défaut d'information y est inoffensif, là où la 323.6 en aurait tiré une
**action**. Un aveu ne se recycle pas d'un appelant à l'autre sans relire ce qu'il fait faire.

**Une exception de fin de partie est écrite et vaut d'être connue** : la 432.3.c.1 fait gagner
*immédiatement* sur un Burn Out, sans attendre un Cleanup, là où la 474 se constate au Cleanup
suivant (321). [ADR 0007](../../../../../docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md).

**Un écart assumé, écrit plutôt que subi** : la 432.3.c exempte les points gagnés **après le
premier** Burn Out d'une séquence, et `BurnOut` demande à **chaque** fois. La différence est un
moment, jamais une issue — un premier Burn Out qui franchirait le seuil serait constaté par le
Cleanup suivant — et la resserrer demanderait un compteur que rien d'autre ne lirait.

### Ce qu'une relecture externe du tour a ajouté

Une guideline « tour et contrôleur » rédigée hors du dépôt a été relue contre le moteur le
2026-08-11. L'essentiel confirme ce qui était déjà écrit ou le redit sous d'autres noms, dont un
vocabulaire d'événements que §12.12 interdit. **Quatre points sont du gain net**, et chacun a son
ADR :

- [ADR 0008](../../../../../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md) — le critère de découpe d'une
  tâche : un pas se termine là où une **fenêtre d'opportunité** s'ouvre ;
- [ADR 0009](../../../../../docs/adr/0009-un-code-de-refus-en-vocabulaire-ferme.md) — `RefusalCode`, un code
  fermé à côté du numéro de règle ; le `rule` dit **qui** a refusé, le code dit **ce qui** n'allait
  pas ;
- [ADR 0010](../../../../../docs/adr/0010-le-test-de-scenario-rejouable.md) — le test de scénario rejouable, le
  seul qui attrape une position de tour sautée ;
- [ADR 0011](../../../../../docs/adr/0011-la-retention-des-snapshots.md) — ne rien élaguer.

**Une correction de règle à ne pas reperdre**, parce que la relecture s'est trompée dessus et que
la question reviendra : en Duel, le seul ajustement de premier tour est la rune supplémentaire du
joueur qui joue **second** (487.7). Le premier joueur **pioche** normalement — c'est 489.7, 490.7
et 491.7, les autres Modes, qui suppriment cette pioche. Généraliser l'exception au 1v1 fausserait
toutes les parties sans jamais rien faire planter, et `GameMode::extraRuneOnTheDraw()` existe
précisément pour que l'ajustement reste une propriété du Mode.

### Le masquage s'arrête à `projection`, et `state` est servi à côté

`GET /api/sessions/{id}/state` rend **deux** choses : `projection`, masquée par siège, et `state`,
qui est le snapshot brut. Or un snapshot est complet par contrat (`.agent/database.md`) — il porte
la main de l'adversaire et **l'ordre des deux decks**. Un compte connecté **sans siège** lit donc la
partie entière, et le masque de `RiftboundSessionProjection` n'y change rien.

Ce n'est pas un oubli d'implémentation : la route sert le snapshot brut **exprès**, parce que
`?sequence=N` et le replay en ont besoin. [ADR 0012](../../../../../docs/adr/0012-state-reste-servi-tel-quel.md)
— et la parade nommée, si un second joueur réel arrive, est de réserver la lecture de `state` à
`ROLE_ADMIN` : une garde de sécurité, pas une restructuration de route.

**La discipline d'écriture, elle, reste entière** : ne pas construire d'écran qui lise `state` pour
ce que `projection` sait dire — c'est ce qui garde la parade à trois lignes le jour où on la pose.
Elle est **tenue** : `public/js/` ne lit plus `state` du tout, et le grep n'y rend que des lectures
de `projection.state` — les deux axes de la 310, qui portent le même mot et ne sont pas le snapshot.

**Ce que ça ne remet pas en cause** : l'IA, elle, ne triche pas. Une politique lit une
`MulliganView`, pas le plateau, et ce masquage-là est structurel (`MulliganView`).

<a id="un-jeton-dans-la-projection"></a>
**UN JETON SYNTHÉTIQUE EST SERVI AVEC SES TYPES** (185, 440.2) : la Base et les Battlefields de `projection` portent
les types que l'effet a écrits sur un jeton que le corpus ne décrit pas (`RiftboundBaseView` `#un-jeton-sur-le-plateau`),
donc un jeton unité y est une unité pour les faits publics. Mesure : [E3/1.1.1](../../../../../docs/tasks/phase-3/E3-evaluateur/1.1.1-un-jeton-en-base-est-une-unite-pour-les-faits-publics.md#mesures-1-1-1).

<a id="deploy-au-cleanup"></a>
**UN GEAR `[DEPLOY]` N'EST PAS RAPPELÉ, ET IL N'OCCUPE RIEN** (830.1.b.3 / 459.1 / 323.6, 170.11.a / 190.4, task-222) :
`Cleanup` `#deploy-reste` est l'exception écrite dans la 459.1 (« *without deploy* ») à l'élargissement de la task-220 ; et
`Battlefield` `#un-gear-n-occupe-rien` retire un gear non-unité NON ATTACHÉ de toute lecture d'UNITÉS — occupation,
contrôle (323.5), Contested (323.10), Showdown, Combat et ses participants, Ambush — quand le lecteur de caractéristiques
est passé. Un gear attaché garde la lecture d'avant. Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

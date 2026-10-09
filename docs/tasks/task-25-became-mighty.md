# Task 25 — `became_mighty` (709), le premier détecteur de TRANSITION

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 14 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25, sur `main` à `ad39c08` (task-24 livrée).** Pur moteur, une tranche, un
schéma (**1.19**), zéro CSS, zéro JS. C'est la deuxième des huit suites planifiées dans
`.local/last_task_reporting.md`, et c'est le reste le plus daté de la task-23 : un refus **reconduit
trois fois** avec le même motif (`UnemittedEvent` `#became-mighty-relu`), dont la condition de levée
— « *il arrive avec les quatre producteurs, pas avec le deuxième* » — est remplie depuis la tranche 4.

## Le fait

```
707.  Mighty is a description that applies to some units. Other game effects can check whether a
      unit is Mighty.
708.  A Unit "is Mighty" as long as its Might is 5 or greater.
709.  A Unit "becomes Mighty" at the moment its Might changes from being less than 5 to being 5 or
      greater. Example: A Unit with Might 4 that gets +1 [M] becomes Mighty. Example: A Unit with
      Might 5 that gets +1 [M] does not become Mighty, because it was already Mighty.
710.  Units on the board are evaluated according to their current Might. Example: A unit with a
      base Might of 3 is targeted by a spell that reads "A unit gets +3 [M] this turn." As that
      spell resolves, its Might changes from 3 to 6, and it becomes Mighty. When that effect
      expires at the end of the turn, it will no longer be Mighty.
```

**Quatre capacités du corpus l'écoutent, et ce sont deux cartes** — chacune en deux impressions :

| Carte | Type | Texte | Ce qui la refusera APRÈS l'émetteur |
|---|---|---|---|
| `Fiora, Worthy` (sfd-180-221, sfd-180a-221) | Unit Champion, 3 Energy, Might 3 | « *When a unit you control becomes [Mighty], you may pay :rb_rune_order: to ready it.* » | `unsupported_node: cost_gated` (un paiement optionnel en résolution — la 419.3 de `Death from Below`) |
| `Grand Duelist` (sfd-205-221, sfd-251-221) | Legend | « *When one of your units becomes [Mighty], you may exhaust me to channel 1 rune exhausted.* » | `unsupported_node: cost_gated` (un coût `exhaust:self`) |

Les quatre sont au **cas 1** de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` — vacuité : aucun émetteur —, donc
**jouables** (ou, pour la Legend, exécutables) avec une capacité inerte. Or le fait **arrive** depuis
la task-23, par quatre sources sans point de passage commun : la désignation du Cleanup (323.2, qui
active un `[Assault X]` — 807.1.d.1), la résolution d'un `modifier` (477.3), la pose d'un Buff
(703) et un mot-clef accordé (477.2). `#became-mighty-relu` le dit en toutes lettres : « *c'est la
première fois que la table dit "vacuité" d'un fait qui arrive* ». Une carte jouable dont le texte
promet quelque chose qui se produit sans jamais partir est exactement ce que « jamais silencieusement
faux » interdit — et c'est le seul cas 1 du dépôt qui soit faux au sens strict.

**Ce que la tranche livre est un émetteur, et rien d'autre** : les quatre cartes **retournent au
refus** (cas 1 → cas 3), sous `cost_gated`, comme `Flame Chompers` et `Mask Mother` l'ont fait à la
7b (`#7b-remesure`). Aucune n'entre en échange, et c'est attendu : le handler du `cost_gated` est un
autre chantier (task-29 pour l'`exhaust`, la 419.3 pour le paiement).

## Références

- Règlement : 707-710 (Mighty), 473-480 (les couches — 476 le point fixe, 480 les timestamps),
  318-324 (le Cleanup — 319 ce qui le rend Outstanding, 321 jamais pendant une Resolution, 322 le
  point fixe), 323.2 (les désignations), 317.2.c (l'expiration), 124.1 (un objet qui change de
  zone est un nouvel objet), 383 (les Triggered Abilities), 142.4.b (la Might courante).
- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` `#became-mighty-relu` — le refus reconduit
  et sa condition de levée.
- `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `EventProducer.php` `#vacuite` — la table
  fermée des événements émis, et la lecture à refaire.
- `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` — la routine, ses quatorze sous-étapes et le point
  fixe ; `deathTriggers()` est le précédent d'un **événement émis depuis le Cleanup**
  (`permanent_killed`, 323.4).
- `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` — la Might courante, recalculée à chaque
  lecture ; `#point-fixe`.
- `src/Plugin/Riftbound/Game/CardInstance.php` — `damage`, `buffed` : les deux entrées du calcul
  déjà rangées sur l'objet, et la doctrine §7.3.
- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, `#7b-remesure`, `#buff-remesure` — les deux précédents d'un
  émetteur qui fait **remonter** le compte des refus.
- `.agent/database.md` — la discipline des montées de version (1.12 → 1.18).

## Existant

- **Le fait a quatre producteurs et aucun point de passage commun**, ce que trois relectures ont
  établi. `LayersResolver::of()` recalcule la Might à chaque lecture depuis l'imprimé, les
  désignations, le compteur et `activeEffects` ; rien ne mémorise la valeur **précédente**, donc
  rien ne sait dire qu'elle a changé.
- **Le Cleanup est déjà le point de passage de tout changement d'état** — 319 le rend Outstanding
  après chaque Move, résolution et transition, 322 le répète au point fixe — et il **émet déjà** :
  `deathTriggers()` (323.4) crie `permanent_killed` par `Kill::announce()`. Un événement émis depuis
  le Cleanup est drainé par `RiftboundTriggerDetector` à la fin du pas comme les autres, et la
  capacité déclenchée se pose sur la Chain (383). Le chemin entier existe ; il manque le cri.
- **`CardInstance` porte déjà deux entrées du calcul** (`damage`, `buffed`) et refuse une
  statistique **résolue par couches** (§7.3). La frontière écrite à la tranche 3 est « ce qui se
  DÉRIVE ne se range pas ».
- **`UnemittedEventTest` tient la table fermée sur les artefacts** : retirer `BecameMighty` de
  `UnemittedEvent` sans l'ajouter à `GameEvent` rougit, et l'inverse aussi.

## Spécification — une tranche

**Un détecteur de transition, au Cleanup, adossé à une mémoire par objet.**

1. **`CardInstance::$lastObservedMight` (`?int`)** — la dernière Might **constatée** par un Cleanup
   pour cet objet, `null` tant qu'aucun ne l'a lue. Sérialisée sous `lastObservedMight`, schéma
   **1.19**. Elle tombe à `null` dans `moveTo()` avec les dégâts et le compteur (124.1 — la carte
   qui change de zone est un nouvel objet, et une Might hors du Board vaut `null` par 142.4).
   Un payload 1.18 se lit `null` partout, et c'est la lecture **exacte** : aucun Cleanup n'avait
   jamais rien constaté, puisque rien ne constatait.

2. **Une sous-étape du Cleanup, `observeMight()`**, une passe sur les unités du Board (`onBoard()`,
   filtrées aux Units — la 709 ne parle que d'elles) : pour chacune, la Might courante par
   `UnitMight::of()` ; si la mémoire est `null`, **on l'écrit sans crier** (première observation —
   une unité qui entre à 6 imprimés « n'a pas changé », et une unité relue depuis un 1.18 non
   plus) ; sinon, si `mémoire < 5 && courante >= 5`, **on émet** `GameEvent::BecameMighty` (siège =
   le contrôleur de l'unité, sujet = l'unité) ; dans tous les cas la mémoire prend la valeur
   courante. Une baisse ne crie jamais (il n'y a pas d'événement « cesse d'être Mighty » au
   corpus, et la 710 dit simplement « *it will no longer be Mighty* »). Une Might qui remonte
   au-dessus de 5 après y être redescendue crie **de nouveau** — c'est la 709 à la lettre.

   **Sa place dans la séquence est prescrite : la DERNIÈRE passe de `sequence()`**, après la
   323.14. Deux raisons de règle : la 323.2 pose les désignations qui activent un Assault, donc la
   Might lue **avant** elle serait celle d'avant le Combat ; et la 3d (317.2.c) retire les
   `this turn`, donc la mémoire écrite **avant** elle serait fausse d'un tour. La 322 répète la
   séquence jusqu'à stabilité ; la seconde passe relit la même valeur et ne crie pas, ce qui est
   la garde structurelle contre un double cri. L'agent vérifie que l'émission ne fait pas boucler
   le point fixe (un événement dans la file n'est pas « quelque chose de constaté » au sens de la
   322 — il est consommé à la fin du pas, pas du Cleanup).

3. **`GameEvent::BecameMighty`** entre (5 émetteurs → **6**), `UnemittedEvent::BecameMighty` sort
   (29 → **28**) ; son docblock `#became-mighty-relu` n'est **pas** effacé mais déménagé sur le
   `case` de `GameEvent`, avec la date de levée — l'erreur est le renseignement, et c'est le
   précédent de `CardDiscarded` et `UnitBuffed`. `looksBack()` répond `false` : l'unité est sur le
   Board quand elle devient Mighty.

4. **`RiftboundEffectCompiler`** ne change pas d'une ligne : la table de `EventProducer` se
   recalcule, les quatre capacités cessent d'être inertes et tombent sur le `cost_gated` qui vient
   après. **Si une ligne du compilateur doit bouger, c'est un écart à nommer.**

5. **`SCHEMA_VERSION` 1.18 → 1.19**, docblock dans la discipline des sept précédentes ; `.agent/
   database.md` gagne son paragraphe.

### Ce que la tranche livre aussi

- **Un scénario task-08** (`ReplayableScenarioTest`) : une unité à Might 4 reçoit un `+1 this turn`
  (n'importe quel `modifier` compilé — `En Garde`, ou un `DeclaredCharacteristics` à 4) et
  `became_mighty` est émis **une fois** ; le même sort sur une unité à 5 n'émet rien (709, second
  exemple) ; l'expiration à la 3d puis un second `+1` au tour suivant émet **de nouveau**. Le
  scénario ne porte pas d'écoutante (les quatre sont `cost_gated`) : il affirme l'émission par
  `drainEvents()` ou par le rapport du Cleanup, ce que l'agent tranche et nomme.
- **Un test daté** sur les quatre cartes : `Fiora, Worthy` et `Grand Duelist` refusées sous
  `cost_gated`, avec la phrase qui dit ce qui les rouvrira.
- **Un test de sérialisation** : `lastObservedMight` voyage, un 1.18 se lit `null`, `moveTo()` le
  remet à `null`.
- **Un test du Combat** : une unité à `[Assault 2]` et Might 3 désignée Attacker crie au Cleanup de
  la 323.2 (elle passe à 5), et ne crie pas au Step suivant ; à la fin du Combat (466.7.a) sa Might
  redescend sans cri, et un second Combat la fait crier de nouveau.

## Décisions ⚖️

### ⚖️ n°1 — le moment : au Cleanup, ou dans chacun des quatre producteurs ?

La 709 dit « *at the moment* ». **Option A** : émettre au Cleanup — le seul moment où un moteur qui
DÉRIVE la Might peut la comparer à sa valeur précédente, et le point de passage unique que trois
relectures ont nommé. Coût nommé : une Might qui monte à 5 et redescend sous 5 **dans la même
résolution** (deux instructions d'un même sort, ou un `+2` puis un Kill) n'est pas vue, et la
transition est constatée **après** la résolution qui l'a produite (321 interdit un Cleanup pendant,
319 en impose un après) — donc la capacité se pose sur la Chain un Cleanup plus tard que la lettre
ne le dit. Aucune carte exécutable du corpus ne produit le premier cas, et le second est
indistinguable pour un joueur (la Chain est de toute façon consultée après la résolution, 340).
**Option B** : un cri dans chacun des quatre producteurs — c'est ce que le refus reconduit récusait
(« un détecteur écrit dans un seul handler crierait pour un sort et se tairait pour un
`[Assault 2]` »), et quatre cris demandent quatre lectures de la Might d'avant, donc quatre façons
de se tromper. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.** L'objection instruite — « le fait se produit avant le Cleanup » —
est exacte et sans effet : la 340.1 interdit qu'une capacité s'intercale dans une résolution, la 383.3
la pose sur la Chain APRÈS, et la 319.5/319.7 rend un Cleanup Outstanding dans le même pas, avant que
le détecteur ne draine. La séquence observable est identique à la lettre.

### ⚖️ n°2 — la Might « d'avant » est-elle un fait du plateau ?

§7.3 refuse à `CardInstance` les statistiques résolues par couches, et `lastObservedMight` **est**
une Might. Mais elle n'est pas une **dérivation** — c'est une **mémoire** : « ce qu'un Cleanup a lu
la dernière fois », de la même nature que `scoredThisTurn` (« un fait du passé qu'aucune lecture du
plateau ne retrouve », 1.13). Le résolveur ne la lit jamais ; seul le détecteur la compare. La
frontière de la tranche 3 tient donc telle quelle — « ce qui se dérive ne se range pas » — à
condition que **rien d'autre ne la lise** : ni la projection, ni le Combat, ni le Cleanup 323.5.
**Option A** : sur `CardInstance`, à côté de `damage` et `buffed`, avec un test qui affirme que
`UnitMight`/`LayersResolver` ne la lisent pas et que `moveTo()` l'efface. **Option B** : une table
`instanceId => int` sur `Boardgame`, à côté d'`activeEffects` — plus loin de §7.3 en apparence,
mais un second endroit à vider quand un objet quitte le Board, ce que `dropEffectsOnAbsentObjects()`
fait déjà pour les effets… et donc une seconde liste à tenir d'accord avec la première.
**Recommandation : A**, avec le nom qui dit ce qu'elle est (*observed*, pas *might*).

**Tranché (Raulnet, 2026-08-25) : A.**

## Prescrit sans arbitrage

- **La première observation ne crie pas.** Une unité qui entre sur le Board à 6 n'a pas « changé »
  ; une unité relue depuis un 1.18 non plus. Le coût est nommé et accepté : un objet posé à 4 et
  porté à 5 **dans le même pas avant tout Cleanup** ne serait pas vu — or la 319 impose un Cleanup
  après la résolution qui l'a posé, donc le cas n'existe pas.
- **Seules les Units** (709), sur le **Board** (710 : « *Units on the board* »). Un Gear, un
  Battlefield, une Legend n'ont pas de Might qui compte.
- **Le siège de l'événement est le contrôleur de l'unité** — c'est ce que « *a unit you control* »
  et « *one of your units* » filtrent (`controller: friendly`).
- **Aucune carte n'entre**, et `RiftboundEffectCompiler` ne bouge pas.
- **`riftbound:game:measure`** est rejouée : Lux/Garen attendu **identique** graine par graine
  (ni deck ne porte Fiora), et une seconde paire choisie POUR la carte — `Fiora Champion Deck`
  contre `Garen Proving Grounds` — publie ce que la tranche déplace (une carte jouable de moins).

## La recette

`make test` complet, `test-suites-check`, `stan`, `cs`, `effects-coverage` avant/après, les deux
paires de `game:measure` sur base jetable, `make db-e2e` (les quatre plateaux pré-montés doivent
remonter aux mêmes comptes — aucun ne joue Fiora), `js-e2e` (le champ n'est pas servi par la
projection, donc rien ne bouge à l'écran ; le passage est un contrôle de non-régression).

## Critères d'acceptation

- [ ] `GameEvent::BecameMighty` émis par le Cleanup, une fois par franchissement de 5 vers le haut,
      jamais sur une baisse, jamais à la première observation.
- [ ] Schéma 1.19 ; un payload 1.18 se lit `lastObservedMight: null`.
- [ ] `effects:coverage` : jouables avec effet **18 → 18**, exécutables sans effet **63 → 59**,
      refusées **1 099 → 1 103**, déclencheurs neutralisés **20 → 16** (`no_producer` 12 → 8),
      `unsupported_node: cost_gated` +4. Chosen Champions exécutables **7 / 4 → 5 / 3** (les deux
      `Fiora, Worthy` sortent).
- [ ] Les quatre tests de « Ce que la tranche livre aussi ».
- [ ] `UnemittedEventTest` vert sans qu'une ligne de fixture soit retirée à la main.
- [ ] Lux/Garen identique ; Fiora/Garen publié avant/après.

## Hors périmètre — nommé

- **le handler `cost_gated`** — l'`exhaust:self` de `Grand Duelist` (task-29, une capacité qui coûte)
  et le paiement optionnel de `Fiora, Worthy` (la 419.3, sans producteur) ;
- **« *is Mighty* » comme condition** (708, `Fiora, Victorious` de la 476.3 : « *While I'm Mighty* »)
  — une passive, `unsupported_ability: static`, et le cas de dépendance de la 478-479 que
  `LayersResolver` `#point-fixe` nomme comme non produit ;
- **un événement « cesse d'être Mighty »** — aucune carte du corpus ne l'écoute ;
- **`statComparisons` sur Might** dans un filtre de cible (« *a unit with 5+ [M]* ») — un refus de
  ciblage, pas un événement.

---

## Tranche 1 — livrée (2026-08-25)

Une seule tranche, comme le cadrage l'annonçait. **Zéro CSS, zéro JS, zéro ligne de
`RiftboundEffectCompiler`**, et la paire CPU vs CPU de référence identique graine par graine. Ce que
la tranche n'avait pas prévu tient en une ligne et vaut d'être lu : **le motif sous lequel les quatre
cartes retournent au refus n'est pas `cost_gated`.**

### Livré

**`CardInstance::$lastObservedMight` (`?int`) `#une-memoire`** — la dernière Might qu'un Cleanup a
constatée sur cet objet, sérialisée sous `lastObservedMight`, **schéma 1.19**. Elle tombe à `null`
dans `moveTo()` avec les dégâts (417.1.b) et le compteur de Buff (705), sous la condition qui y est
déjà écrite : la 124.1 fait d'une carte qui franchit la ligne Board / Non-Board un **nouvel** objet,
qui n'a rien constaté — et hors du Board une Might vaut l'imprimée (711), donc la comparaison
suivante serait fausse.

**Ce qui l'autorise sur l'instance malgré §7.3 est qu'elle n'est pas une dérivation** (⚖️ n°2,
option A) : elle ne répond pas à « combien de Might a cette unité » — le `LayersResolver` seul y
répond, et il le recalcule à chaque lecture — mais à « combien un Cleanup en a lu la dernière
fois ». C'est un fait du **passé**, de la même nature que le `scoredThisTurn` de la 1.13, et le seul
champ de cette classe dont l'absence rendrait une règle **inapplicable** plutôt que plus lente.
L'exclusivité est vérifiée sur les fichiers : aucun `.php` de `Game/Layers/` ne nomme
`lastObservedMight` ni `noteMight` (`BecameMightyTest` `#jamais-lue-par-le-resolveur`), la même forme
de garde que la 321 sur `EffectExecutor` — deux sources pour la même valeur, dont une périmée d'un
Cleanup, divergeraient en **silence** puisqu'elles coïncident la plupart du temps.

**`Cleanup::observeMight()` `#pourquoi-ici` — la quinzième passe, après les quatorze de la 323.**
Elle balaie les objets du Board, écarte ceux dont `UnitMight::of()` rend `null` (709/710 : seules les
Units), lit la Might courante, écrit la mémoire **dans tous les cas**, et crie
`GameEvent::BecameMighty` quand — et seulement quand — la mémoire précédente existait, valait moins
de 5, et la courante vaut 5 ou plus. Le siège porté est le **contrôleur** de l'unité (189), ce que
les quatre capacités filtrent (« *a unit you control* », « *one of your units* ») et la seule réponse
qu'un détecteur de transition puisse donner : il sait que la valeur a monté, jamais qui l'a fait
monter.

**Sa PLACE est prescrite et les deux raisons pointent en sens opposés**, ce qui est ce qui ferme la
position : la **323.2** pose les désignations qui activent un `[Assault X]` (807.1.d.1), donc une
Might lue avant elle serait celle d'avant le Combat ; la **3d (317.2.c)** retire les `this turn`,
donc une mémoire écrite avant elle porterait une valeur que le tour suivant a déjà perdue. Une seule
place satisfait les deux : la dernière.

**Elle ne fait pas boucler le point fixe de la 322, et la garde est structurelle** — pas une
condition. Rien de ce qu'elle fait n'entre dans `CleanupReport`, donc `changedAnything()` ne la voit
pas ; et même si elle y entrait, la seconde passe relirait la **même** valeur contre une mémoire qui
vaut désormais cette valeur. Un test le montre sur un plateau qui reboucle vraiment
(`assertGreaterThan(1, $report->iterations)`), pas sur un plateau où la question ne se pose pas.

**`GameEvent::BecameMighty` entre (5 émetteurs → 6), `UnemittedEvent::BecameMighty` sort
(29 verdicts → 28).** Le docblock `#became-mighty-relu` est **déménagé** sur le `case` de `GameEvent`
avec sa date de levée plutôt qu'effacé — le précédent de `CardDiscarded` et d'`UnitBuffed`, et
l'erreur est ici le renseignement : c'est la seule ligne du dépôt dont la table ait dit « vacuité »
d'un fait qui **arrive**, et le raisonnement qui a fait attendre trois tranches plutôt qu'écrire un
cri partiel est celui qui avait raison. `looksBack()` rend `false` : la 710 borne le fait aux
« *Units on the board* », donc rien n'a quitté sa zone d'écoute.

**C'est le SIXIÈME émetteur et le premier qui ne suive aucun geste.** Les cinq autres partent d'un
endroit qui *fait* quelque chose ; celui-ci part d'une **comparaison**. C'est aussi le premier livré
**seul** — sans handler, sans carte qui entre : la règle « un handler arrive avec son cri » demande
qu'un geste s'accompagne de son annonce, pas l'inverse, et ce qui manquait ici était l'annonce.

**`Boardgame::pendingEvents()`** — trois lignes, le pendant **lisant** de `hasPendingEvents()`. Lire
n'est pas consommer : `drainEvents()` reste le geste du détecteur et de lui seul (deux drains
feraient partir deux fois la même capacité), et compter ce qui attend n'en fait partir aucune. Ses
lecteurs sont ceux de `hasPendingEvents()` — un test, et le runner de scénarios rejouables, qui n'a
**aucun** détecteur à faire tourner et pour qui la file est la seule trace d'un cri.

**Les tests** :

- **`BecameMightyTest`** (10 tests, fichier neuf) — les **deux exemples de la 709 mot pour mot**
  (« 4 puis +1 » crie, « 5 puis +1 » ne crie pas : sans le second, un détecteur qui lirait
  `might >= 5` serait vert), le re-franchissement après expiration, le point fixe qui ne crie pas
  deux fois, le **Combat** (désignée → crie, Step suivant → silence, fin de Combat → silence, second
  Combat → crie de nouveau), le filtre des Units, le siège porté, et les deux moitiés de la 124.1 —
  Board → Trash oublie, Base → Battlefield **garde** (c'est la même unité qui marche, 141.1.a.1) ;
- **un scénario rejouable** (`ReplayableScenarioTest`, 46 tests) : « *an attacker crosses five Might
  when it is designated* », et le runner rend un fait `becameMighty` de plus. C'est le seul
  franchissement qu'un scénario puisse produire **pendant** sa marche — voir « Écarté nommément » ;
- **un test daté sur les quatre cartes** (`RiftboundPlayableCardsTest`) : refusées, sous
  `unsupported_trigger: role:none`, et **aucun `inertTrigger`** — un déclencheur de la 709 ne peut
  plus être inerte, il a son émetteur ;
- **trois tests de sérialisation** (`BoardgameSerializationTest`) : le champ voyage, un payload 1.18
  se lit `null`, et quitter le Board l'efface.

### Trouvé — ce que le cadrage ne prévoyait pas

**⚠️ Le motif de refus n'est pas `cost_gated`, et les deux comptes le disent ensemble.** Le cadrage
annonçait `unsupported_node: cost_gated` (un paiement optionnel en résolution pour `Fiora, Worthy`,
un `exhaust:self` pour `Grand Duelist`). C'est vrai de leur **effet** ; ce n'est pas ce que le
compilateur rapporte. Il refuse **plus tôt** — sur le `reference.role` du déclenchement, absent de
l'artefact — et la mesure le confirme des deux côtés : `unsupported_trigger` 79 → **83**
(`role:none` 20 → **24**), `unsupported_node` **inchangé à 163** et `cost_gated` inchangé à ×22.

Ce n'est pas une nuance de rangement. Un refus sur le **rôle** dit qu'on ne sait pas à quoi « *it* »
renvoie une fois le déclenchement parti (383) : ces cartes se rouvriront donc d'abord par la
grammaire du sujet, et **ensuite** seulement par un handler de `cost_gated`. Le cadrage nommait la
seconde marche en croyant nommer la première, et le hors-périmètre qu'il écrit (« le handler
`cost_gated` ») reste juste — il est simplement une marche plus loin qu'annoncé.

**Un piège de test qui serait passé vert à l'envers.** La première rédaction du test de Combat posait
`Showdown::ATTACKER` à la main : la 323.2 est le **seul** écrivain des désignations (464.2.c.3.a) et
elle *retire* toute désignation qu'aucun Combat ne justifie, donc le marqueur était effacé à la
deuxième sous-étape avant d'être lu à la dernière. Le test rougissait — pour la bonne raison —, et le
correctif est un vrai `Showdown` de Combat sur le plateau, c'est-à-dire le seul chemin par lequel ça
arrive en partie. C'est la démonstration que la place de la sous-étape (`#la-derniere-passe`) n'est
pas une préférence : le franchissement se produit **à l'intérieur** d'un Cleanup, entre sa deuxième
sous-étape et sa dernière.

**Le compte du cas 1 de `#grain-action` était déjà périmé de deux**, et personne ne l'avait relu : le
tableau annonçait « 14 capacités » là où `riftbound:effects:coverage` en comptait 12 avant cette
tranche (la tranche 3 de la task-23 en avait retiré deux avec `unit_buffed` sans corriger la ligne).
Il est remis à la mesure — **8** — plutôt qu'ajusté de quatre.

**`might_changed` (710) a vu son motif remplacé, pour la troisième fois de ce fichier.** Il disait
« *même vacuité que `BecameMighty` … rien ici ne modifie une Might* » : les deux moitiés sont mortes
le même jour — quatre choses modifient une Might depuis la task-23, et `became_mighty` a son émetteur
depuis cette tranche. Le **verdict** tient et il est plus étroit : `observeMight()` ne crie qu'au
franchissement de 5 vers le haut, là où un `might_changed` demanderait un cri à chaque delta, dans
les deux sens. L'y adosser ferait passer un seuil pour un changement et se tairait sur toutes les
variations qui ne le traversent pas.

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 702 (34 832 assertions) | **1 718** (34 928 assertions) |
| suite `engine` | 922 | **938** |
| `test-suites-check` | 1 702 = 922+195+497+88 | **1 718 = 938+195+497+88** |
| `make stan` | muet | **muet**, baseline inchangée (0 ligne) |
| `make cs` | 0 diff | **0 diff** (633 fichiers) |
| `make db-e2e` | 114 / 15 / 20 / 108 pas | **114 / 15 / 20 / 108** — inchangés |

**`riftbound:effects:coverage`** :

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **59** |
| refusées | 1 099 | **1 103** |
| déclencheurs neutralisés | 20 | **16** (`no_producer` 12 → **8**) |
| `unsupported_trigger` | 79 | **83** (`role:none` 20 → **24**) |
| `unsupported_node` | 163 | **163** (`cost_gated` ×22 inchangé) |
| liste jouable, plateau vide | 28 | **26** |
| liste jouable, une unité au Battlefield | 35 | **33** |
| Chosen Champions exécutables | 7 cartes / 4 noms | **5 / 3** |

Les trois premières lignes de compte sont **exactement** celles que le cadrage annonçait ; seul le
motif de refus diffère (`#pas-cost-gated`).

**`riftbound:game:measure`**, base jetable montée puis **supprimée**, 30 graines chacune :

- **`Lux Proving Grounds` / `Garen Proving Grounds` — identique graine par graine.** 17 / 52 /
  **29,2** / σ 9,6, 17-13, 30/30 terminées, 399 cartes, 1 918 taps, 33 cibles, 254 résolutions
  (`draw` 127, `deal_damage` 77, `kill` 50), 0 Burn Out, 12 013 pas en 86,8 s. Aucun des deux decks
  ne porte l'une des deux cartes déplacées ;
- **`Fiora Champion Deck` / `Garen Proving Grounds` — choisie POUR la carte**, ce deck portant les
  **deux** écoutantes de la 709 (`Fiora, Worthy` au main deck, `Fiora, Grand Duelist` en Legend) :

| | avant | après |
|---|---|---|
| demi-tours | 17 / 43 / **22,9** / σ 6,0 | 17 / 43 / **23,1** / σ 6,1 |
| victoires | **4 / 26** | **3 / 27** |
| cartes jouées | 176 | **168** |
| taps | 711 | **691** |
| choix de cible | 18 | **19** |
| résolutions | 37 (`kill` 17, `modifier` 20) | **38** (`kill` 17, `modifier` 21) |

**Huit cartes jouées de moins, et c'est exactement ce que la tranche RETIRE** : `Fiora, Worthy`
cesse d'être offerte, donc les huit poses de trente parties n'ont plus lieu. **Une seule graine
change de longueur** (la 8 : 23 → 28) et **une seule partie change de gagnant**, ce qui est ce qu'on
attend d'une unité à 3 Energy qu'un siège ne pose plus. C'est la première remesure de ce dossier
dont le déplacement aille dans le sens du **retrait**, ce qui est la seule direction qu'un émetteur
puisse donner.

**Ce qu'aucune paire ne peut voir** : le déclenchement lui-même. Les quatre capacités sont refusées à
la compilation, donc l'événement part et **personne ne l'entend** — un émetteur écrit et sans
auditeur, exactement comme le handler `discard` entre la 7b et la tranche 1 de la task-23.

### Écarté nommément

- **le scénario rejouable ne porte PAS les trois cas du `+1 this turn`** que le cadrage décrivait, et
  c'est structurel plutôt qu'un choix : `GameScenario::$board` s'applique **avant** la marche, donc
  une unité qu'il porterait déjà à 5 serait lue à 5 par le premier Cleanup — une **première
  observation**, qui par la 709 ne crie pas. Et rien d'autre ne fait monter une Might sur ce chemin :
  un `modifier` viendrait d'une carte, donc du corpus, que ce runner ne lit pas
  (`GameScenarioRunner` `#cout-declare`). Le scénario porte donc la transition par le **Combat** —
  la seule qu'une marche sans corpus produise —, et les trois cas du `+1` sont tenus par
  `BecameMightyTest`, où le Cleanup s'appelle à la main. C'est nommé dans le scénario lui-même
  (`#pourquoi-par-le-combat`) ;
- **`[Assault 3]` et non `[Assault 2]` dans ce scénario**, pour une raison qui n'est pas le
  franchissement : l'attaquant imprime 2, donc `[Assault 2]` le porte à 4 (sous le seuil). Le Combat
  se décide à l'identique dans les deux cas — 4 comme 5 dépassent les 3 du défenseur, 3 ne suffit ni
  contre l'un ni contre l'autre —, donc **tous les autres faits sont ceux du scénario voisin, ligne
  pour ligne** et le seul écart est le cri ;
- **le rapport de Cleanup ne porte pas la transition.** L'y mettre et la compter dans
  `changedAnything()` ferait rejouer la séquence pour observer la même valeur ; l'y mettre sans la
  compter donnerait un champ que `changedAnything()` ignore — deux vérités à tenir. **L'événement
  EST la trace**, comme `card_played` l'est pour la 353 ;
- **aucun `might_changed`** (710), pour la raison ci-dessus ; **aucun « cesse d'être Mighty »**,
  qu'aucune carte du corpus n'écoute ; **« *is Mighty* » comme condition** (708, la passive de la
  476.3) reste `unsupported_ability: static` ;
- **aucun scénario task-22 ni parcours Playwright neuf** : le champ n'est pas servi par la
  projection, aucune carte du corpus n'atteint le déclenchement, et ce qu'un navigateur verrait est
  exactement ce qu'il voyait la veille ;
- **`RiftboundEffectCompiler` n'a pas bougé d'une ligne**, ce que le cadrage exigeait au point 4 :
  c'est la table `GameEvent`/`UnemittedEvent` qui se recalcule.

### À vérifier au merge

- **`make js-e2e` n'a pas été rejoué** (~7,5 min) : rien de cette tranche n'atteint le navigateur —
  aucun champ de projection, aucune ligne de `public/js/` — et `make db-e2e` remonte les quatre
  plateaux pré-montés aux mêmes comptes de pas (114 / 15 / 20 / 108), ce qui est la moitié qui
  pouvait bouger. C'est une prédiction, pas une mesure ;
- **le parcours `@long` n'a pas été rejoué** non plus : il déroule une partie CPU contre CPU sur
  `Lux` / `Garen`, dont la mesure est identique graine par graine, donc les mêmes 45 relances
  jusqu'à T46 sont attendues — même raisonnement, même statut de prédiction ;
- **l'environnement de ce worktree a demandé trois artefacts dérivés que `make db-test` ne produit
  pas** : `riftbound:ast:generate`, `riftbound:index:build` et `make db`. Sans le second, quinze
  tests de `DeckChainsControllerTest` échouent d'une façon qui ressemble à une régression et n'en est
  pas — à savoir avant de conclure quoi que ce soit d'un `make test` rouge sur une base fraîche.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="became-mighty-remesure-offre"></a>
**ET 18 ET 59 DEPUIS LE 2026-08-25 — task-25, `became_mighty` (709).** C'est le mouvement du
**cas 1** de `#grain-action` pour la troisième fois, et le plus net des trois : **aucune carte
n'entre, quatre capacités reviennent au refus, aucune ne change de motif**.

| | task-23 tranche 4 | task-25 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **59** |
| refusées | 1 099 | **1 103** |
| déclencheurs neutralisés | 20 | **16** |
| `unsupported_trigger` | 79 | **83** |
| liste jouable, plateau vide | 28 | **26** |
| liste jouable, une unité au Battlefield | 35 | **33** |
| Chosen Champions exécutables | 7 / 4 | **5 / 3** |

**Les deux listes de corpus perdent les mêmes deux cartes**, et c'est ce qui les rend lisibles :
`Fiora, Worthy` ×2 est une Unit Champion à 3 Energy que le balayage offrait, donc elle sort des
deux ; `Grand Duelist` ×2 est une **Legend**, que le montage pose et qu'aucune main ne tient —
elle n'y était pas et n'en sort pas. L'écart entre les deux listes reste **7**, inchangé : rien
de ce que la tranche déplace ne cible.

<a id="became-mighty-remesure"></a>
**CE JOUR EST LE LENDEMAIN — task-25, 2026-08-25, et c'est le TROISIÈME émetteur qui fait remonter
ce compte.** `Cleanup::observeMight()` crie `became_mighty` (709), donc l'événement a quitté
`UnemittedEvent` pour `GameEvent` (5 émetteurs → **6**, 29 verdicts → **28**) et les **quatre**
capacités qui l'écoutaient ont cessé d'être inertes. Leurs cartes sont **retournées au refus** :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Fiora, Worthy` (sfd-180-221 et sfd-180a-221) | `unsupported_trigger: role:none` |
| `Grand Duelist` (sfd-205-221 et sfd-251-221) | `unsupported_trigger: role:none` |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **59** |
| refusées | 1 099 | **1 103** |
| déclencheurs neutralisés | 20 | **16** (`no_producer` 12 → **8**) |
| `unsupported_trigger` | 79 | **83** (`role:none` 20 → **24**) |
| `unsupported_node` | 163 | **163** — `cost_gated` ne bouge pas (×22) |
| liste jouable, plateau vide | 28 | **26** |
| liste jouable, une unité au Battlefield | 35 | **33** |
| Chosen Champions exécutables | 7 cartes / 4 noms | **5 / 3** |

<a id="duree-cpu-25"></a>
#### Ce que `became_mighty` y a changé — remesuré le 2026-08-25 (task-25)

**La paire de référence ne bouge pas d'un chiffre**, pour la raison qui vaut depuis la tranche 2 de
la task-23 : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des deux cartes que
la tranche déplace.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-24 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| task-25 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

Suite identique **graine par graine**, et les trois effets résolus aussi (`draw` 127,
`deal_damage` 77, `kill` 50).

**La seconde paire est CHOISIE POUR LA CARTE**, et c'est la quatrième fois que ce dossier le fait :
`Fiora Champion Deck` porte les **deux** écoutantes de la 709 — `Fiora, Worthy` au main deck et
`Fiora, Grand Duelist` en Legend —, l'adversaire reste `Garen Proving Grounds` pour ne faire varier
qu'une chose.

| `Fiora Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| avant (task-24) | 17 / 43 / **22,9** / 6,0 | **4 / 26** | 176 | 711 | 18 | 37 | 20 |
| après (task-25) | 17 / 43 / **23,1** / 6,1 | **3 / 27** | **168** | **691** | 19 | 38 | 21 |

**Huit cartes jouées de moins, et c'est exactement ce que la tranche RETIRE** : `Fiora, Worthy`
cesse d'être offerte, donc les huit fois où la politique la posait sur trente parties n'ont plus
lieu. **Une seule graine change de longueur** (la 8 : 23 → 28) et **une seule partie change de
gagnant**, ce qui est ce qu'on attend d'une unité à 3 Energy qu'un siège ne pose plus.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux cinq mesures précédentes : rien ici ne juge
`first_play_then_first_move`. Le déplacement mesuré est celui du **nombre de cartes jouables**, et
il va dans le sens du **retrait** — ce qui est la seule direction qu'un émetteur puisse donner
(`#grain-action`).

**Et ce qu'aucune de ces deux paires ne peut voir** : le déclenchement lui-même. Les quatre
capacités qui écoutent `became_mighty` sont refusées à la compilation, donc l'événement part et
**personne ne l'entend** — c'est un émetteur écrit et sans auditeur, comme le handler `discard` l'a
été entre la 7b et la tranche 1. Ce qui le rendrait audible est nommé : la grammaire du sujet
d'abord (`#pas-cost-gated`), un handler de `cost_gated` ensuite.

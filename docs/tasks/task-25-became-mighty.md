# Task 25 — `became_mighty` (709), le premier détecteur de TRANSITION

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

Les quatre sont au **cas 1** de `.agent/moteur.md#grain-action` — vacuité : aucun émetteur —, donc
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
- `.agent/moteur.md#grain-action`, `#7b-remesure`, `#buff-remesure` — les deux précédents d'un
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

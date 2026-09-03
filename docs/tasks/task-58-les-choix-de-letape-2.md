# Task 58 — Les choix de l'étape 2 (355) : un objet désigné en pas séparé, et les modes à puces

**Cadrée le 2026-09-03, TROISIÈME task du plan 5 — affectée à OPUS** (`opus-moteur`, effort
medium). **Discipline de contexte** : jamais un fichier >400 lignes ni une sortie volumineuse en
entier ; `grep`/`sed -n` par tranches ≤ 80 lignes ; coverage par `--format=json --output=fichier`
+ script filtré ; `make test` par `tail -6`. Un Opus est MORT de saturation sur la task-56 en lisant
trop : c'est la règle qui a tué, pas une suggestion. **Règle transverse** : rejoue la mesure
d'entrée ; contradiction de périmètre → arrêt et rapport. **Sa remesure s'écrit dans
`.agent/mesures.md`** avec un renvoi d'une ligne dans `.agent/moteur.md`.

## Le fait

```
355.    2. Make relevant choices.
355.3.  For Spells and Abilities with a bulleted list of modes to choose from, make the appropriate
        choices now.
355.5.  If a card requires you to specifically choose one or more Game Objects, that choice is made now.
355.5.a This does not include cards that affect one or more Game Objects based on criteria.
355.7.  When a card Chooses one or more specific Game Objects to affect, it is Targeted unless
        indicated otherwise by the rules in this section.
355.15. These choices cannot be changed after this step unless instructed to by a spell or ability.
402.2.  Make all choices required for this ability, such as targets, modes, or other relevant decisions.
359.3.e.14. Some instructions may reference Game Objects affected by […] other instructions in a card.
        The referenced and referencing instructions are called "linked instructions."
```

**La 355 est UNE étape** — la deuxième du Process of Play, « *Make relevant choices* » — et la 355.3
(les modes) comme la 355.5 (les objets) en sont deux alinéas. Même moment (après l'annonce de la
354, avant le Total Cost de la 356), même décideur (le contrôleur), et la 402.2 le redit en une
phrase pour les capacités. **Cadrage corrigé par Raulnet le 2026-09-03** : le premier découpage
suivait deux nœuds de la grammaire (`choose` porte un objet, `choice` porte des modes) et non deux
règles — c'est la même décision, seul ce qui est choisi diffère, et ça ne change que le `detail`
servi. La grammaire distingue des FORMES de texte ; le moteur suit des RÈGLES.

Trois choses que la règle décide d'avance, et qu'il ne faut pas rediscuter :

- **c'est une ATTENTE du contrôleur, jamais un segment d'action.** L'étape 2 est une décision prise
  APRÈS l'annonce, exactement ce que ce moteur fait déjà pour une cible (attente `target`, item
  Pending, `SuspensionStage::Target`, task-40 T3). Le précédent d'Accelerate (le choix voyage dans
  `play:…:accelerate`) est celui d'un COÛT déclaré à l'étape 3 (356.2.b), pas d'un choix de la 355 ;
  et une capacité DÉCLENCHÉE n'a aucune action d'annonce — 8 des 20 nœuds de modes du corpus en
  sont. Une seule porte pour une question, la forme qui vaut pour tous les producteurs ;
- **l'ORDRE est celui du règlement** : le mode d'abord (355.3), puis les cibles du mode retenu
  (355.5 → 355.8), le tout à l'étape 2 et figé par la 355.15 ;
- **un objet choisi en pas séparé est une DÉSIGNATION PURE** (355.5, 355.7 : donc une cible) que les
  pas suivants LISENT (359.3.e.14). Le compilateur porte déjà la table des liaisons (`#liaisons`,
  task-35) et l'exécuteur `EffectStep::$boundToStep` : ce qui manque est le pas qui pose la question
  sans rien exécuter.

## Mesure d'entrée (2026-09-03, `main` `00e10b3`, coverage 31/180/969, inert 7 — à REJOUER)

Sondes sur les artefacts (`Resources/Knowledge/CardAst`) et sur le JSON de couverture :

- **`choose` : 97 nœuds sur 77 cartes ; 44 cartes refusées dessus en premier obstacle**
  (`unsupported_node: choose`). Forme : `{kind: choose, target: TargetNode}` avec `bindingId`
  toujours posé ; 90 des 97 sont suivis d'un pas qui lit la liaison (`reference.role:
  target_binding`). Déterminants : `a` (89), `exactly` (4, `Divine Judgment`), `up_to` (3), `the`
  (1). Filtres au-delà de `cardTypeIds`/`controller` : `excludes` 5, `namedConditions` 4,
  `statComparisons` 2, `controllerRef` 1, `domainIds` 1. **9 nœuds choisissent autre chose qu'une
  carte** (un battlefield, un joueur, un sort — `cardTypeIds` vide) ;
- **`choice` : 20 nœuds sur 20 artefacts (17 cartes distinctes) ; 11 refusées dessus en premier
  obstacle** (`unsupported_node: choice`). Forme : `{kind: choice, modes: [EffectNode × 2..4]}`, à la
  RACINE de l'effet dans 19 cas sur 20 (`Angle Shot` le niche au rang 3 d'une `sequence`). Par
  nature : 8 déclenchées (`Qiyana`, `Royal Entourage`, `Aphelios` ×3, `Buhru Captain`, `Jayce` ×2,
  `Minah`), 5 activées (`Udyr`, `Unforgiven` ×3), 7 sorts (`Angle Shot`, `Rocket Barrage`, `Flurry
  of Feathers`, `Disposal Order`, `Curtain Call`, `Sanction`, `Mesmerize`). Les modes ciblent
  (`deal_damage(a)`, `kill(a)`), nomment leur source (`ready(self)`, `modifier(self)`) ou ne
  désignent rien (`draw`) ;
- **SONDE JETABLE (compilateur patché pour compiler `choose` comme désignation pure, couverture
  relue, fichier restauré à l'octet)** : `unsupported_node: choose` **44 → 0**, remplacé par
  `targeting_effect: choose:filter:no_type` ×9, `choose:filter:excludes` ×2, `choose:zone:*` ×2,
  `choose:filter:namedConditions:is_attached` ×1, et **41 cartes refusées PLUS PROFOND**
  (`counter` +2, `reveal`, `double`, `gain_control`, `place_in_zone`, `prevent_damage`,
  `deal_damage.source` +3, `delayed` +2, `choice` +1…). **3 jouables entrantes** : `Decree of
  Focus` (ven-040-166), `Friendship` (unl-046-219), `Shadow's Call` (unl-165-219) — **et les TROIS
  ont un artefact INCOMPLET à zéro diagnostic** (voir T1). Aucune exécutable ne bouge, `inert`
  inchangé ;
- **QUATRE pertes silencieuses de plus sur les modes** : `Udyr` (« *Choose one you've not chosen
  this turn* »), `Aphelios` ×3 (« *choose one that hasn't been chosen this turn* ») et `Curtain
  Call` (« *Choose one you haven't already chosen* ») portent une restriction d'unicité par tour que
  le nœud `choice` n'écrit nulle part (aucune clef en plus de `kind` et `modes`, zéro diagnostic).
  Aucun site `SILENT_DISCARD` ne tarife ni celles-ci ni les trois de `choose`.

## Références

`RiftboundEffectCompiler::flattenInto()` (le `kind !== 'action'` qui refuse `choose` et `choice`
par leur nom), `#liaisons` / `push()` (la table `bindingId → rang`), `boundToStep()`,
`requirement()` (la forme d'une cible acceptée — `SUPPORTED_DETERMINER`, `targetTypes()`,
`assertOnlyHere()`), `CompiledInstruction` (`#pourquoi-deux` — PÉRIMÉ : trois natures existent
déjà avec `ConditionalInstruction`, la quatrième arrive), `EffectStep` (`#la-troisieme`,
`assertCoherent()`), `EffectExecutor::perform()`/`chosenFor()`/`#ignorees`,
`CompiledEffect::targetRequirements()`, `RiftboundTargetChoice` (`satisfiable()`,
`resolveObviousChoices()`, `record()`, `choiceKey()`), `RiftboundTargetActions` (la forme du
`detail` de la 7a, `#candidates`), `RiftboundDiscardChoice` / `RiftboundChoiceActions` (la seconde
question sous `choice`, masquée), `AwaitingKind::Choice` `#pas-355-3` (sa règle d'ORIGINE était la
355.3), `SuspensionStage` (`#deux-axes`, quatre valeurs), `ChainItem::$choices` (`#choices`, la
clef `location`), `PlayCard::begin()`/`activate()`/`complete()`, `RiftboundPlayCardAction::
pendingTargets()`/`pendingAbility()`, `OptionalCostPolicy` `#une-seconde-question-sous-pay` (une
politique hors `policyFor()`), `docs/CARDAST.md` (la discipline du pipeline), `report-gaps`
(quatre sites `SILENT_DISCARD`, `ModifierGrantParser::trailingClause` le modèle d'un site posé pour
une carte et qui en trouve quatorze). Règles : 355 (entière), 359.3.e.14, 402.2, 383.3, 328,
355.16, 355.17, 750.

## Spécification

### T1 — GRAMMAIRE d'abord : tarifer et réparer les sept pertes, coverage IDENTIQUE au byte

Le précédent est la tranche 1 de la task-43 (le « here ») : une tranche de pipeline dont
l'assertion de fin est que `riftbound:effects:coverage --format=json` **ne bouge pas d'un octet**
— parce que le compilateur refuse encore les deux nœuds. Sans elle, T2 ferait entrer trois cartes
qui appliquent PLUS que leur texte (Decree donnerait +4 à n'importe quelle unité amie), le sens NON
sûr que la task-43 T1 existait pour éviter.

1. **Un CINQUIÈME site `SILENT_DISCARD`** (le journal `var/cardast-run.json`, lu par `report-gaps`)
   au(x) parseur(s) qui produisent `choose` et `choice` (`SequenceEffectParser` lignes ~260/295/1831,
   et le parseur des modes) : toute clause consommée sur la cible d'un `choose` ou sur la tête d'un
   `choice` qui n'atterrit dans aucun champ est tarifée AVEC sa carte. Poser le site pour les sept
   nommées et **publier ce qu'il trouve d'autre** (la 43 T1 en avait posté un pour une carte et en
   avait trouvé quatorze). Un site monte, jamais ne se retire.
2. **Représenter ce qui l'est**, sans montée de schéma quand le champ existe : `Shadow's Call`
   « *without [Temporary]* » → `filter.lacksKeywordIds: ['temporary']` (le champ est au schéma,
   ligne 510) ; `Friendship` « *+1 for each of the following tags among your units* » → un `amount`
   dérivé (`kind: count` ou la forme que `AmountNode` porte déjà — mesurer), JAMAIS `constant: 1`.
3. **Deux formes que le vocabulaire fermé ne porte pas — AVEU explicite, donc montée CardAst 2.153**
   (rule-grounded, `PROJECT_GUIDELINES`) : la restriction d'unicité par tour d'un `choice` (Udyr,
   Aphelios ×3, Curtain Call — 355.15 ne la couvre pas, c'est un texte de carte) → une clef
   optionnelle sur `ChoiceEffectNode` (nom d'après ce qu'elle dit : « pas déjà choisi ce tour »),
   requise `false`, que le compilateur refusera PAR SON NOM ; et la clause relative de `Decree of
   Focus` (« *in combat with an enemy Fury unit or being chosen by an enemy Fury spell* ») → un aveu
   sur le `TargetNode` sur le modèle de `TriggerNode.subject: unrecorded` (task-04/13), pour qu'un
   artefact qui a PERDU une restriction ne ressemble plus à un artefact qui n'en avait pas. Les
   deux aveux sont des lectures « la carte restreint et la grammaire ne l'a pas enregistré »,
   exactement ce que `link: indeterminate` dit déjà côté chaînes.
4. **Mesures T1** : `make ast-report` (unresolved/unparsed à ZÉRO sur le Rules Text, INCHANGÉS),
   `report-gaps` (le site monte, CARD count publié), artefacts régénérés (diff purement additif,
   compter les fichiers), `effects:coverage --format=json` **identique au byte**, `deck-remeasure`
   0 écart, `make test`/`stan`/`cs`.

### T2 — MOTEUR : la désignation pure (355.5) et les modes (355.3)

5. **⚖️ n°1 (tranché par la règle) — `choose` compile en PAS DE DÉSIGNATION PURE**, quatrième nature
   de `CompiledInstruction` (règle 355.5, nommée d'après sa nature — elle désigne, elle n'exécute
   pas ; `needsTarget()` vrai, tout le reste faux). Sa cible passe par le MÊME `requirement()` que
   celle d'une action (donc `exactly`/`up_to`/`excludes`/`statComparisons`… refusés PAR LEUR NOM
   sous `choose:…`, et `choose:filter:no_type` pour les neuf qui choisissent un battlefield, un
   joueur ou un sort — un `TargetNode` sans type n'est pas une cible que `RiftboundTargetView`
   énumère). `push()` retient sa liaison comme aujourd'hui, donc les pas suivants la lisent par
   `boundToStep` SANS une ligne de plus. `EffectExecutor::perform()` la traite AVANT `apply()` comme
   `ConditionalInstruction` : rien à faire au rang — la cible est déjà dans la table. **La
   359.3.e.14.a tient par construction** : si l'objet désigné a quitté le plateau, `chosenFor()` des
   pas liés rend l'identifiant figé et `#ignorees` les ignore — un test le CONSTATE (« *Hidden
   Blade* » : tuer la cible en réaction fait ignorer le second pas). Réécrire `#pourquoi-deux` : il
   y a QUATRE natures, et dire pourquoi la troisième (task-35) n'avait pas fait bouger le texte.
6. **⚖️ n°2 (tranché par la règle) — un mode se DEMANDE par l'attente `choice`**, qui retrouve sa
   règle d'origine (355.3) comme SECONDE SOURCE — le mouvement des tasks 39 (coût de base) et 40 T3
   (cible d'une déclenchée). Ce qui diffère des deux précédents et doit être écrit : le `detail`
   change de FORME sous un même `kind` — `{stepIndex, source, modes: [{rank, steps: [effectId…]}]}`,
   des identifiants du moteur et jamais une phrase (le précédent `playable[].steps`), **servi aux
   DEUX sièges** (la carte est face visible sur la Chain, 328 — à l'inverse de la 422.1.a qui
   décrit une main : `asksForACardInHand()` répond `false`). Aucune entrée ne porte d'`id` : le
   navigateur compose, `POST /action` vérifie l'appartenance à l'offre. L'identifiant composé est à
   choisir en évitant DEUX grammaires sous un même préfixe (`choice:{step}:{instance}` porte déjà
   une instance ; un rang de mode n'en est pas une) — `mode:{stepIndex}:{rank}` sur le modèle de
   `order:{rangs}`, dont le préfixe ne porte pas le nom du `kind` non plus. Le `stepIndex` vaut le
   rang du nœud `choice` (0 pour les 19 racines).
7. **Le mode est un ARRÊT de plus sur un item Pending** — `SuspensionStage` gagne une CINQUIÈME
   valeur (schéma Boardgame **1.30**, le précédent 1.25/1.27 : « une valeur de plus dans un champ
   existant est une montée ») : `onAPendingItem()` vrai, `asksForACardInHand()` faux. Il se lit
   AVANT `Target` dans le flux (`pendingTargets()`, `pendingAbility()`, le chemin d'activation), pour
   un sort comme pour une déclenchée — 355.3 précède 355.5. **Le choix vit dans
   `ChainItem::$choices`** sous une clef par rang (le précédent `location`, et `choiceKey()` des
   cibles), figé par la 355.15 ; la relecture d'un payload 1.29 se lit « aucun mode n'a été choisi,
   rien ne pouvait en poser un ». Le compilateur produit le `CompiledEffect` de la BRANCHE retenue —
   une compilation reste une fonction pure de (`cardId`, choix figés), donc recompilable depuis le
   snapshot comme aujourd'hui (`RiftboundDiscardChoice` `#recompile`). **Un `choice` à un seul mode
   satisfiable ne pose aucune question** (355.10.d.2 et la 444 pour la troisième fois) ; un `choice`
   dont AUCUN mode n'est satisfiable n'est pas offert (355.8 par mode, `satisfiable()` étendu, code
   `no_legal_target`).
8. **TOUS les modes doivent compiler, ou la carte est refusée** sous `unsupported_node:
   choice:mode:{rank}:{motif}` : offrir « *Choose one — A. B.* » avec B absent appliquerait MOINS
   que la carte, et le refus se pose sur la plus petite action qui mentirait (`#grain-action`) —
   ici c'est la carte, puisque le mode est choisi à l'annonce. Un `choice` porté par la clef d'aveu
   de T1 (unicité par tour) est refusé PAR SON NOM ; un `choice` NICHÉ (`Angle Shot`, 1 carte) est
   refusé par son nom (`choice:nested`) sauf si le flux général le porte gratuitement — mesurer, ne
   pas écrire une branche pour une carte.
9. **La politique CPU est un AVEU**, livrée dans le même commit que le chemin humain (les deux
   moitiés, task-07) : `first_mode` — le premier mode offert. Elle répond sous le genre `choice` À
   CÔTÉ de `first_card_in_hand`, donc HORS `policyFor()` — le précédent exact d'`OptionalCostPolicy`
   `#une-seconde-question-sous-pay`, à citer. `decided_by` la nomme, `alternatives` porte les
   modes déclinés.
10. **Refus par leur nom, vérifiés tête pour tête** : `choose` à `exactly`/`up_to` (355.13, 7 nœuds,
    inchangé depuis la task-56), `choose:filter:no_type` ×9, un `choose` dont la cible porte
    l'aveu de T1, `make_new_choices` (750, `Mystic Reversal`, 1 carte — hors périmètre), la 355.17
    (un choix « *not outlined in this section* » se fait à la résolution — AUCUN producteur, ne pas
    l'employer pour différer un mode).

### Mesures de fin

Coverage avant/après avec DEUX sommes closes : les **44** de `choose` (entrantes + nommées + plus
profond) et les **11** de `choice` (idem), au chiffre près ; `inert` (publier) ; les deux listes de
corpus ; le vocabulaire du rapport **identique** (ni `choose` ni `choice` n'est un `effectId` — le
précédent `create_token → create_object`). Le nombre d'entrantes RÉELLES après T1 — la sonde en
annonce trois pour `choose` dont aucune ne doit entrer telle quelle ; `Shadow's Call` entre si
`lacksKeywordIds` est LU par `requirement()` (sinon refusée par son nom, le dire) ; pour `choice`,
mesurer sans annoncer (candidates par la forme : `Qiyana`, `Royal Entourage`, `Mesmerize`, `Minah`,
`Unforgiven` — chacune butera ou non sur SES modes). `game:measure` Lux/Garen graine par graine
(avant par WIP-commit, jamais `git stash` nu) + une paire choisie sur ce que le deck JOUE —
balayer les 36 listes contre les entrantes AVANT ; publier le nombre de modes choisis par un siège
CPU (zéro se publie, avec sa cause). `make test`/`test-suites-check`/`stan` (baseline
inchangée)/`cs`/`rules-index` + `rules-check`/**`db-e2e`** (re-dériver si un plateau pré-monté
diverge, précédent task-56) ; `make js-check`/`js-test` si une ligne de `public/js/` bouge — et
**aucune n'est attendue** pour `choose` (l'attente `target` est servie dans la forme de la 7a) ;
pour le mode, le navigateur n'a PAS de porte (le `detail` de `choice` est lu par `discard.js` pour
une main) : l'écart est DATÉ ici comme celui de `target` avant la 7a et de `basecost:` à la
task-52, ZÉRO JS dans cette task. Documentation : dossier (« livrée », écarts), **`.agent/mesures.md`**
(`#duree-cpu-58`, `#choix-remesure`) + renvoi dans `.agent/moteur.md`, `.agent/routing.md` (la
seconde source de `choice` et sa forme, servie aux deux sièges), `.agent/database.md` (la version
1.30, et la 2.153 côté CardAst), `docs/CARDAST.md` si un site de tarif change la discipline, bloc
`effects:coverage` du `CLAUDE.md` racine, le CLAUDE.md du plugin (schéma CardAst).

## Hors périmètre — nommé

`make_new_choices` (750, `Mystic Reversal`) ; `choose_option`/`for_each_choice` (`Party Favors`,
« *Cards or Runes* » — un choix entre OPTIONS NOMMÉES par chaque joueur, pas un objet ni un mode) ;
le `[Repeat]` (820, `Rocket Barrage`, `Curtain Call` — sa propre salve de choix, task-42 T3) ; la
355.14 (le Splitting, `Alpha Strike`) ; la 355.4 (une Location de Move choisie à l'étape 2 —
`Unforgiven` « *to or from its base* » est un `choice` de deux `move` et entre par les modes, pas par
la 355.4 ; `Resonating Strike` choisit un battlefield = `no_type`) ; tout JS/CSS (la porte
navigateur du mode est une tranche de plateau à part, datée) ; `replacement`, `[Flow]`,
`static:cost_modifier` (task-59), les émetteurs de phase (task-60).

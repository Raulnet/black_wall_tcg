# ADR 0053 — Schéma CardAst 2.158 — `replacesEvent`, le « *instead* » qui sépare la 390.2 de la 390.3

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-90 (option A), tranché d'avance
**Task** : `docs/tasks/task-90-le-declencheur-retarde.md`

## Contexte

```
390.2.  Delayed Triggers are Triggered Abilities that can be recognized by describing a specific
        time of the turn, or by structuring a Triggered Ability with a specific frame of time as a
        restriction.
390.3.  Delayed Replacements are Replacement Effects that can be recognized by specifying the
        effect they are replacing at a specific time, or "the [Nth] time" in the description of
        the effect as it resolves.
```

Deux cartes qui disent le **contraire** l'une de l'autre produisaient le **même** nœud `delayed`,
champ pour champ :

> `Deadly Flourish` (unl-073-219) — « *Deal 3 to an enemy unit. **When it dies this turn**, play a
> Gold gear token exhausted.* »
>
> `Highlander` (ogs-020-024) — « *Choose a friendly unit. **The next time it dies this turn**,
> recall it exhausted **instead**.* »

La première est un déclencheur (390.2) : l'unité meurt, **puis** le token arrive. La seconde est un
Replacement (390.3) : le rappel arrive **à la place** de la mort. `SequenceEffectParser::
splitNextTimeIt` retirait le mot « *instead* » des tokens de l'effet et sautait le modal
« *would* », au motif — écrit dans son propre commentaire — que « *le nœud dit déjà que l'effet
remplace l'événement, en étant ce qui arrive à sa place* ». C'était faux : `quantifier`, `scope`,
`eventId`, `boundTo` et `appliedEffect` sont identiques d'une carte à l'autre, et rien dans
l'artefact ne portait la distinction. Un lecteur qui aurait fait partir `Highlander` **après** la
mort aurait rappelé une unité déjà au Trash — un texte faux exécuté sans erreur, invisible aux trois
rapports (`docs/CARDAST.md` § 2).

## Décision

**`DelayedEffectNode` gagne `replacesEvent: boolean`, REQUIS** (schéma **2.158**), posé sur les deux
marqueurs que la 390.3 nomme elle-même et sur eux seuls : un « *instead* » en fin de la clause
retardée, ou le modal « *would* » devant le verbe surveillé (« *The next time it **would** die this
turn … **instead*** », `Tactical Retreat` unl-175-219).

**Requis et non émis-quand-vrai.** Neuf sites construisent ce nœud ; un dixième doit être forcé à
**décider** plutôt qu'à hériter d'un défaut, et c'est exactement la discipline de
`CostGatedEffectNode.optional` (schéma 2.152) — un champ dont l'absence se lirait « ce n'est pas un
Replacement » ferait affirmer sur tout nœud futur une lecture que personne n'a faite.

**L'option B — une heuristique côté moteur** (« un `appliedEffect` qui vise `boundTo` après
`permanent_killed` est un Replacement ») est refusée : elle rangerait `Deadly Flourish`
(`create_token`, qui ne vise pas l'objet) du bon côté et `Highlander` de l'autre **par accident**,
sur une lecture que le texte de la carte ne fonde pas.

### Ce qui a été VÉRIFIÉ avant de monter — et pourquoi la version monte quand même

L'[ADR 0052](0052-unless-est-une-condition-niee.md) a montré la veille qu'un schéma annoncé peut ne
**pas** monter quand la forme existe déjà. Elle existe ici aussi, et à moitié seulement :
`WouldInsteadEffectNode` (`kind: would_instead`) porte la **même règle** — 9 artefacts du corpus,
dont `Zhonya's Hourglass` « *The next time a friendly unit would die, kill this instead* », qui est
littéralement la forme « *the next time* » à un coup.

Elle n'a pas été réemployée, et l'écart est **nommé** plutôt que tu :

- ce que `would_instead` surveille est un **sujet** (`TargetNode`, un filtre d'objets présents) ;
  ce que `delayed` surveille est un **binding** qu'un pas antérieur a désigné (`boundTo`, schéma
  2.101, dont le `$comment` explique qu'un filtre y serait sémantiquement FAUX — il partirait aussi
  sur la mort d'une autre unité). Y router les trois cartes demanderait de faire remplir le
  `subject` par la passe d'antécédents, c'est-à-dire **plus** de grammaire que le champ, pour une
  seconde façon d'écrire la même chose ;
- `would_instead` n'a pas de `quantifier` ni de `boundTo`, donc la forme `each` et le lien à l'objet
  désigné seraient inexprimables ;
- un champ **ajouté** est un champ **ajouté** : la version dit ce qu'un payload peut PORTER
  ([ADR 0024](0024-la-task-30-ne-fait-pas-monter-la-version.md)), et `replacesEvent` n'existait dans
  aucune forme du nœud `delayed`.

## Conséquences

- **mesuré : 19 nœuds `delayed` au corpus, 3 portent `replacesEvent: true`** — `Highlander`,
  `Tactical Retreat` et **`Unlicensed Armory`** (ogn-023-298, « *The next time it dies this turn,
  you may pay [Fury] to recall it exhausted **instead*** »), le troisième trouvé par la **mesure**
  et non par la lecture, comme le cadrage l'avait demandé ;
- **19 artefacts diffèrent sur 1 180**, d'une ligne chacun et purement additive : aucun `binding_N`
  renumérotée, `report-unparsed` reste à zéro, `report-unresolved` et `report-gaps` sont inchangés ;
- **`riftbound:effects:coverage` est IDENTIQUE** — 56 / 328 / 796 avant comme après. Une grammaire
  qui dit PLUS ne fait pas jouer le moteur davantage ; ce qui change est **le nom du refus** :
  `DelayedAbilityShape` refuse `delayed:replacement` (370, 390.3) au lieu de ranger ces cartes sous
  `delayed:trigger:permanent_killed`, qui tombe de 3 cartes à **1** ;
- **le Replacement retardé reste hors périmètre**, et il est maintenant refusé par son **nom** :
  ce qu'il demande est un point d'interception AVANT l'événement (370.1.c), avec les Replacements de
  la 370.

## Corps

*(la décision est écrite ci-dessus ; le ⚖️ n°1 est tranché dans le dossier de la task-90 et son
option A est reprise mot pour mot.)*

## Origine

Rédigé pour la task-90, tranche 1.

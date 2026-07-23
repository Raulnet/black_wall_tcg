# Riftbound CardAst — Guide de passation pour Claude Code

> Document vivant, mis à jour à la fin de chaque session de travail sur le pipeline
> CardAst. Lis aussi `docs/PROJECT_GUIDELINES.md` (design de référence, principes
> d'architecture) avant de commencer. Ce guide-ci est opérationnel : état courant,
> méthodologie de debug, trous connus, prochaine étape.

## 1. Contexte

Le pipeline (`riftbound:ast:generate`) parse le texte de règles de chaque carte en AST
structuré (`CardAst.schema.json`). Il tourne entièrement en PHP réel — **exécute toujours
la vraie commande, ne devine jamais le comportement d'un parseur en le relisant**. Une
session de conception antérieure a tourné sur un miroir Python (faute d'exécution PHP
disponible à l'époque) ; ce miroir n'existe plus dans ce repo et n'est plus pertinent —
le PHP réel est la seule source de vérité depuis longtemps.

```bash
# Une carte
php bin/console riftbound:ast:generate --card-id ogn-XXX-298 --show-diagnostics

# Tout le corpus (résumé + comptage)
php bin/console riftbound:ast:generate --show-diagnostics

# Lister les cartes non résolues (préférer à un script Python ad hoc)
php bin/console app:riftbound:cards:report-unresolved --limit=20
```

`report-unresolved` accepte aussi `--format=json|csv`, `--output=FILE`,
`--fail-on-find`. Trie par ordre alphabétique de fichier, ce qui correspond à l'ordre
des IDs pour `ogn-XXX-298` tant que XXX reste à 3 chiffres (les variantes
`ogn-XXXa-298`/`-star-` s'intercalent).

## 2. État actuel

- **868/952 cartes résolues (91.2%)**, mesuré en PHP réel. **Toutes les cartes `ogn-*`
  et `ogs-*` sont résolues.** Le scope `sfd-*`/`unl-*` reste explicitement demandé par
  l'utilisateur (confirmé à nouveau plusieurs fois) — la liste `report-unresolved`
  commence désormais à `unl-020-219` (partiellement améliorée cette session, voir §7 —
  reste 1 sous-problème réel non résolu).
- **877/952 cartes résolues (92.1%)** — mise à jour la plus récente de ce compteur ;
  voir §7 pour le détail des cartes résolues après `unl-020-219`. **Le trou "position
  Predict" documenté depuis plusieurs sessions a été comblé cette session** (23+
  fichiers déjà "résolus" corrigés silencieusement, voir §7) — le compteur de 952 ne
  bouge pas pour ce fix précis (c'était déjà compté "résolu", juste faux), mais la
  fiabilité du corpus déjà "résolu" s'améliore nettement.
- **881/952 cartes résolues (92.5%)** — les 4 dernières cartes `sfd-*` de la liste
  `report-unresolved` (`sfd-201-221`/`sfd-249-221` Chem-Baroness, `sfd-211-221` Marai
  Spire, `sfd-213-221` Ornn's Forge) sont maintenant résolues, sur instruction explicite
  de l'utilisateur de suivre STRICTEMENT l'ordre du `report-unresolved` plutôt que de
  sauter aux cartes `unl-*` suivantes. **La liste `report-unresolved` ne contient plus
  aucune carte `sfd-*`** — elle recommence désormais à `unl-016-219`. Voir §7 pour le
  détail des 3 nouveaux concepts de schéma construits.
- **883/952 cartes résolues (92.8%)** — `unl-016-219` (Scorchclaw) et `unl-035-219`
  (Monch) résolus, sur demande explicite ("continue sur unl-016-219"). Le gap "and
  enter ready/exhausted comme second grant d'un Static composé" (documenté depuis la
  session qui avait ajouté les bail-outs `return null` explicites dans
  `ModifierGrantParser`/`DynamicCostReductionParser`) est comblé SANS nouveau nœud de
  schéma — voir §7 pour le détail (`_companionReplacement`, un DEUXIÈME `AbilityNode`
  top-level construit par `AstAssembler`). Aucun bump de `schemaVersion` pour ce fix.
- **884/952 cartes résolues (92.9%)** — `unl-020-219` (Dancing Grenade) résolu, sur
  demande explicite ("continue sur unl-020-219"). Deux sous-problèmes ("If they do,"
  généralisé au-delà de "If you do," ; "deals N additional Bonus Damage for each
  time X" via `ModifierEffectNode.attribute='bonus_damage'` + `EventCountValueNode`
  avec `of.role='self'`) — voir §7. Aucun bump de `schemaVersion` non plus (seulement
  de nouveaux sites de construction PHP pour des concepts déjà dans le schéma).
- **887/952 cartes résolues (93.2%)** — `unl-051-219`/`unl-051a-219` (Ivern, Nurturer)
  résolues, sur demande explicite ("continue sur unl-051-219"), + `unl-192-219`
  (Alpha Strike) résolue en bonus par le même fix partagé (`splitAtDoThisOrFirstComma`,
  voir §7). Nouveau branchement `InEffectConditionParser` pour "you revealed X"
  (`EventOccurredConditionNode`, `eventId='reveal'`). **2 sous-problèmes silencieux
  restent sur Ivern malgré 0 diagnostic** (partitif "from among them" / "the rest") —
  voir §8. Aucun bump de `schemaVersion`.
- **888/952 cartes résolues (93.3%)** — `unl-073-219` (Deadly Flourish) résolu, sur
  demande explicite ("continue sur unl-073-219"). Nouveau `DelayedEffectNode.boundTo`
  (schéma 2.101) pour "When IT dies this turn, <effect>" - regarde un objet DÉJÀ LIÉ
  (target_binding) plutôt qu'une catégorie de futurs objets via `filter` (mutuellement
  exclusifs) — voir §7.
- **908/952 cartes résolues (95.4%)** — session la plus longue à ce jour : 17 cartes
  résolues d'affilée (`unl-078` → `unl-140`, en STRICT ordre `report-unresolved`, sur
  confirmation répétée de l'utilisateur à chaque point d'étape). Schéma **2.101 → 2.108**
  (7 bumps : `boundTo`/`TypeBranchEffectNode`/`CreateTokenEffectNode.bindingId`/
  `CreateTokenEffectNode.copySource`/`TriggerSuppressorNode`/`ReplacementAbilityNode.
  useRestriction`/`LethalDamageOverrideNode`/`NameTagEffectNode`+`hasNamedTag`). Voir §7
  pour le détail complet, session par session. Une régression a été introduite ET
  corrigée EN COURS DE SESSION (widening `ActionEffectParser`'s "and"/"then" continuation
  à un verbe nu a cassé `ogn-071/134/138-298` — "channel N rune(s) EXHAUSTED" partage le
  même canonical que l'action "exhaust" - corrigé en exigeant qu'il reste au moins un mot
  après le verbe). `unl-095-219` (Grim Resolve) a été commencée puis EXPLICITEMENT
  abandonnée sur demande de l'utilisateur ("continus vers la carte suivante") — reste
  non résolue, voir §9 pour l'état exact où elle a été laissée.
- **908/952 cartes résolues (95.4%) — INCHANGÉ** : session de correction d'un bug
  **silencieux-mais-faux** (aucune carte non résolue traitée, donc le compteur ne bouge
  pas — c'était déjà compté "résolu", juste sémantiquement faux). Point de départ : une
  question de l'utilisateur sur `ogn-048-298` (Meditation) — l'AST écrasait la **phase de
  lancement** (rule 349/356) et la **phase de résolution** en un seul `cost_gated`, avec
  `additionalCost: null`. Diagnostic : `SequenceEffectParser::stripAsAdditionalCostToPlay()`
  jetait le marqueur "As an additional cost to play this" puis laissait la machinerie de
  résolution absorber le coût. **3 sorts corrigés** (Meditation `ogn-048-298`, Heedless
  Resurrection `unl-142-219`, Sacrifice `unl-173-219`) : le coût de lancement va désormais
  sur `SpellEffectAbilityNode.additionalCost` (un `AdditionalCostAbilityNode`), et l'effet
  lit `paid_additional_cost` via un `conditional` (Meditation) — voir §7. Schéma **2.108 →
  2.109** (champ `optional` requis sur `AdditionalCostAbilityNode`, rule 356 optionnel vs
  mandatory). Bonus : gap `TargetPhraseParser` "friendly **Mighty** unit" (adjectif APRÈS
  contrôleur) comblé (Sacrifice était doublement cassée : cible perdue dans
  `_unparsedContext` EN PLUS de la mauvaise phase). **Filet anti-régression ajouté**
  (`report-unresolved` est aveugle à ce bug, 0 diagnostic) : `AstAssemblerFactory` extrait
  le câblage du pipeline, et `tests/Plugin/Riftbound/Ast/AdditionalCostPhaseTest.php`
  verrouille la forme d'AST des 3 sorts + un invariant corpus (tout nœud `additional_cost`
  porte un `optional` booléen). Diff corpus complet before/after (snapshots comparés,
  `schemaVersion` neutralisé) : 48 fichiers touchés = 44 `optional=true` + 4
  `optional=false` (exactement les coûts mandatory) + 3 sorts restructurés + 4
  renumérotations cosmétiques de `bindingId` ; **zéro régression**.
- **909/952 cartes résolues (95.5%)** — `unl-095-219` (Grim Resolve) résolu, sur demande
  explicite ("continuons ... en suivant l'ordre de l'id"). AUCUN bump de schéma
  (`combat_won` était déjà dans l'enum EventId) : `SequenceEffectParser` accepte un premier
  step `'modifier'` comme antécédent-binding (gaté sur un `target_binding` dangling
  réellement présent en aval, via `hasDanglingTargetBinding()`) + nouvelle méthode
  `EffectWrapperParser::parseWhenBoundWinsCombatDelayedEffect`. `gain_xp` reste
  `target: null` (convention corpus, l'XP est une ressource de JOUEUR — rule 729/731).
  Voir §9. Diff corpus : 1 seul changement sémantique réel + 123 renumérotations
  cosmétiques `binding_N` ; zéro régression.
- **911/952 cartes résolues (95.7%)** — `unl-143-219`/`unl-143a-219` (Kha'Zix, Mutating
  Horror) résolues, AUCUN bump de schéma. (1) Condition "an enemy unit is alone here" via
  un nouveau branchement `InEffectConditionParser` réutilisant le nœud `existence(exactly
  1)` d'Isolate (unl-124), `zone.location = self`. (2) Bug SILENCIEUX corpus-wide corrigé :
  "give <target> <grant> AND <effet>" perdait la clause "and <effet>" (0 diagnostic) —
  `EffectWrapperParser` produit maintenant une `sequence [grant, action]` quand le membre
  après "and" est une action (corrige aussi ogn-027/027a "and ready me", améliore unl-155
  "and Stun"). Voir §9. Diff : 6 changements sémantiques réels (tous améliorations) + 123
  renumérotations cosmétiques ; zéro régression.
- **913/952 cartes résolues (95.9%)** — `unl-145-219`/`unl-145a-219` (Pyke, Returned)
  résolues, **schéma bumpé 2.109 → 2.110** (`TriggeredAbilityNode.useRestriction`
  optionnel). "Once each turn, when an enemy unit dies while I'm at a battlefield, play a
  Gold gear token exhausted." — 3 pièces : (1) classifieur route "Once each turn, when..."
  (sans would/instead) vers Triggered ; (2) `AstAssembler::buildTriggeredAbility` strippe
  "Once each turn," → `useRestriction(once_per_turn)` ET extrait la condition intervenante
  "while I'm at a battlefield" → `TriggeredAbilityNode.condition` (slot existant, jamais
  construit avant ; **`InEffectConditionParser` injecté dans `AstAssembler`** — le besoin
  documenté en §8 pour unl-211) ; (3) l'effet token créé était déjà géré. **Bug SILENCIEUX
  corrigé au passage** : l'extraction générale de "while <cond>" dans le trigger a aussi
  rempli la condition de `unl-150-219`/`unl-150a-219` ("When an opponent plays a unit while
  I'm at a battlefield, ...") qui la perdait silencieusement (elles gardent leur diagnostic
  préexistant SANS RAPPORT sur /effect/steps/1). Diff : 10 changements sémantiques réels
  (tous améliorations) + 123 renumérotations cosmétiques ; zéro régression, tests au vert.
- **914/952 cartes résolues (96.0%)** — `unl-146-219` (Syndra, Transcendent) résolue,
  **schéma 2.110 → 2.111** (`is_in_showdown` dans `NamedConditionId`). "While I'm in a
  showdown, your spells have [Repeat]..." — la condition "I'm in a showdown" (Showdown =
  état de jeu formel, rules 144.1.c/154/806) via un nouveau branchement additif dans
  `InEffectConditionParser`, sibling exact d'`is_in_combat`. 1 carte, changement purement
  additif (branche exact-match), zéro risque de régression.
- **917/952 cartes résolues (96.3%)** — `unl-147-219`/`unl-147a-219`/`unl-238-219` (Baron
  Nashor) résolues, **schéma 2.111 → 2.112** (`TokenSpecNode.name` + `CreateTokenEffectNode
  .onlyIfAbsent`, deux champs optionnels non-required). "As you play me, add the Baron Pit
  battlefield token to the board if it's not there already. If you do, I enter there." —
  skeleton matcher dédié `tryParseAddNamedBattlefieldTokenEntry` (même discipline que
  Tideturner/Bone Skewer) : produit un TriggeredAbilityNode (card_played/self, comme
  unl-138 "As you play this") dont l'effet est `sequence[create_token(battlefield token
  NOMMÉ "Baron Pit", destination=board, onlyIfAbsent=true, bindingId), move self →
  toZone.location=target_binding]`. **Le "If you do," est plié dans la séquence** (le
  token de battlefield nommé est garanti présent après le create quoi qu'il arrive — même
  classe de gap "dépendance inter-étapes runtime" que pronom→binding Choose, §8). Les
  tokens de battlefield NOMMÉS restent sinon non modélisés ("Brush" de unl-195/233 tombe
  toujours en `_unparsedContext` — ce matcher ne couvre QUE la forme "As you play me, add",
  pas "replace that battlefield with"). Diff corpus : 3 changements sémantiques réels
  (unl-147/147a nouvellement résolues, unl-238 corrigée silencieusement), zéro cosmétique
  (bindingId fixe, pas le compteur global), zéro régression, tests au vert.
- **919/952 cartes résolues (96.5%)** — `unl-150-219`/`unl-150a-219` (Ashe, Frost Archer)
  résolues, **schéma 2.112 → 2.113** (`move` dans `PermissionId`). "...[Stun] it. They
  can't move it this turn." — le step "They can't move it this turn" (non résolu) devient
  un `restrict_permission` sur l'OBJET "it" (target_binding dangling, cohérent avec le
  "[Stun] it" du step précédent), `permissionId='move'`, duration this_turn ; branche
  dédiée dans `SequenceEffectParser::parseWithPossiblePronounSubject` ("They" mover est
  redondant — seul le contrôleur peut bouger l'unité, même convention que "Units can't
  move to base"). La condition "while I'm at a battlefield" avait déjà été remplie à la
  session unl-145. 2 cartes, zéro régression.
- **920/952 cartes résolues (96.6%)** — `unl-156-219` (Deathknell) résolue, AUCUN bump de
  schéma. "If I didn't die alone, draw 1." — la NÉGATION de "I died alone" (déjà géré) :
  "not alone" = il y AVAIT d'autres unités amies = même nœud `existence` mais `negated:
  false` (le reminder de la carte le confirme verbatim). Branche additive exact-match dans
  `InEffectConditionParser`, 1 carte.
- `CardAst.schema.json` en version **2.113**. Historique des bumps (tous avec grounding
  précis dans le rulebook, voir §7 pour le détail ; **2.50→2.57 : sessions non
  journalisées ici, voir les messages de commit de la période**) :

  | Version | Ajout |
  |---|---|
  | 2.37 | `ignoresCost` / `fromZone` / `toZone` sur `ActionEffectNode` |
  | 2.38 | `take_additional_turn` dans `EffectId` |
  | 2.39 | `grant_ability_pool` + nœud `AbilityPoolNode` |
  | 2.40 | `spend_buff` dans `EffectId` |
  | 2.41 | `OrdinalOccurrenceConditionNode` dans `ConditionNode` |
  | 2.42 | `quantifier` (`'first'\|'each'`) sur `DelayedEffectNode` |
  | 2.43 | nouveau `ShortfallEffectNode` dans `EffectNode` |
  | 2.44 | `EventOccurredConditionNode` dans `ConditionNode` |
  | 2.45 | `WaiveOwnCostEffectNode` + champ optionnel `additionalCost` sur `SpellEffectAbilityNode` |
  | 2.46 | `is_at_my_battlefield` dans `NamedConditionId` |
  | 2.47 | `CostGatedEffectNode.cost` élargi en single-ou-array |
  | 2.48 | `CreateTokenEffectNode.destination` élargi en nullable (voir §7) |
  | 2.49 | `self_before_move` dans `ReferenceNode.role` (voir §7, Tideturner) |
  | 2.50–2.57 | (sessions non journalisées ici — voir git log : ogn-157/164 ChoiceEffectNode, ogn-200 domain-branch, ogn-221 DelayedEffectNode.eventId, ogn-227 combat_tied...) |
  | 2.58 | `TriggerAmplifierNode` (Karthus/Red Brambleback, commit 21a19e2) |
  | 2.59 | `UseRestrictionNode` + champ optionnel `ActivatedAbilityNode.useRestriction` (rules 377.2.b/429.3, "Use only to play spells" — Daughter of the Void ×3, Lux ogs-014) |
  | 2.60 | `hide_ignoring_costs` dans PermissionId (rule 811.1.b, Guerilla Warfare ogn-264) |
  | 2.61 | `ChosenAmountValueNode` ("Pay any amount of X … that much" — Bullet Time ogn-268 + 2 sœurs sfd ; hypothèse text-grounded documentée, pas de règle numérotée) |
  | 2.62 | `VictoryScoreModifierNode` (rule 478.3, Aspirant's Climb ogn-276) |
  | 2.63 | `this_game` dans `OrdinalOccurrenceConditionNode.scope` (Obelisk of Power ogn-284, The Arena's Greatest ogn-290) |
  | 2.64 | `ActivateTriggersEffectNode` (rule 383.4.c, Reckoner's Arena ogn-286) |
  | 2.65 | `at_least` dans `TargetNode.determiner` (forme "N+" — Grand Plaza ogn-293, ogs-004, ogs-023) + EffectId `win_game` (rule 323.1, EffectDictionary v1.8) |
  | 2.66 | `BonusDamageModifierNode` (rules 712-715 + 417.1.e.1, Annie ogs-001 / Void Gate ogn-296) |
  | 2.67 | `reveal` dans `EventId` (rule 424, Void Hatchling sfd-018-221 — nouveau sous-cas `ReplacementAbilityNode` "would reveal" sans "instead") |
  | 2.68 | `ActionEffectNode.costReduction` (rule 356.4.b, Rumble Hotheaded sfd-026/026a — réduction dynamique via `StatRefValueNode` sur un objet lié, distinct de `CostModifierNode`) |
  | 2.69 | `was_played_from_hand` dans `NamedConditionId` (Rek'Sai, Breacher sfd-029/029a — filtre "played from anywhere OTHER THAN hand") |
  | 2.70 | `UseRestrictionNode.frequency` (`'once_per_turn'`, Azir Ascendant sfd-050/050a — le "sibling gap" que ce nœud flaggait lui-même depuis sa création) |
  | 2.71 | `EventCountValueNode` (Needlessly Large Yordle sfd-055-221 — compte d'ÉVÉNEMENTS, pas d'objets, pour `CostModifierNode.countedBy`) |
  | 2.72 | `ModifierEffectNode.copyScope` (`'text_only'`) + `attached_to` dans `ReferenceNode.role` (Svellsongur sfd-059-221 — copie dynamique du texte d'une unité liée) |
  | 2.73 | `is_attached_to_me` dans `NamedConditionId` + `double_attribute` dans `ModifierEffectNode.operation` + `might_bonus` dans `.attribute` (Gearhead sfd-068-221 — doublement multiplicatif du Might Bonus, rule 137) |
  | 2.74 | `ModifierEffectNode.grantedCost` (Temporal Portal sfd-078/unl-216 — cost-shaped, distinct de `amount` car Repeat/Accelerate déclarent un paramètre "cost", pas "number") |
  | 2.75 | `EachPlayerOptionalActionNode` dans `EffectNode` (Card Sharp sfd-081-221 — action optionnelle "may X" jouée indépendamment par chaque joueur, réutilise `ForEachChoiceEffectNode` pour compter les "did") |
  | 2.76 | `activate_my_abilities` dans `PermissionId` (Renata Glasc sfd-088/088a — restriction "Use only while..." portant sur TOUTES les habilités, pas une seule) |
  | 2.77 | `keywords_only` dans `ModifierEffectNode.copyScope` (Kato the Arm sfd-112-221 — copie des mots-clés actifs de la source, distinct de `grant_ability_pool` qui ne couvre que les habilités à coût Exhaust) |
  | 2.78 | `reductionIsChoice` sur `CostModifierNode` + `targets_me` dans `NamedConditionId` (Irelia sfd-141/141a — "cost X or Y less" = alternative, pas cumul ; "spells that choose me" = rule 355.10 targeting) |
  | 2.79 | `optional_additional_costs_paid` dans `CostModifierNode.appliesTo` (Ezreal sfd-149/149a — réduction universelle des coûts additionnels optionnels, rule 356.2.b) |
  | 2.80 | `ResourceSpentValueNode` (Sivir sfd-143/143a — total cumulatif d'une ressource dépensée ce tour, distinct de `EventCountValueNode` qui compte des événements discrets) |
  | 2.81–2.82 | `is_in_combat` + `CostModifierNode.direction` (Vex, Cheerless sfd-146-221 — première carte du corpus à AUGMENTER un coût plutôt qu'à le réduire ; session non journalisée en détail ici, trouvée déjà appliquée non-committée en début de session suivante) |
  | 2.83 | `WouldInsteadEffectNode.condition` (Soraka, Wanderer sfd-173/239/239-star — "if it has less Might than me" greffé sur le mécanisme `would_instead` existant, qualificatif absent jusqu'ici) |
  | 2.84 | `became_mighty` dans `EventId` (rule 709, Fiora Worthy sfd-180/180a + Grand Duelist sfd-205/251 — "becomes Mighty" est un événement nommé formellement par la règle, distinct du prédicat continu `is_mighty`) |
  | 2.85 | `activate_ability` dans `UseRestrictionNode.purposes[].action` (Fire Below the Mountain sfd-189/244 — "Use only to play gear OR use gear abilities", deux purposes à la fois) |
  | 2.86 | `UseRestrictionNode.condition` (Emperor of the Sands sfd-197/247 — "Use only if you've played an Equipment this turn", réutilise `EventOccurredConditionNode`) |
  | 2.87 | `score` dans `PermissionId` (Forgotten Monument sfd-209-221 — action Scoring nue, rule 462/463, distincte de `score_points` déjà existant) |
  | 2.88 | `until_turn` dans `DurationNode.kind` + champ `ordinal` (même carte — "until their third turn", une vraie expiration temporelle plutôt que `permanent`) |
  | 2.89 | `count` + `sourceCardTypeIds` sur `EventOccurredConditionNode` (Prodigal Explorer sfd-199/248 — "chosen enemy units and/or gear TWICE this turn WITH spells or unit abilities" : compte ≥N au lieu d'"au moins un", + filtre sur la SOURCE de l'événement plutôt que sur l'objet affecté) |
  | 2.90 | `activityCardTypeIds` sur `ResourceSpentValueNode` (Prepared Neophyte unl-004 + Jhin unl-089/089a — "spent [E]4 or more TO PLAY A SPELL this turn", total scopé à une activité plutôt qu'à tout paiement du tour) |
  | 2.91 | `scope: 'triggering_play'` sur `ResourceSpentValueNode` (Revna the Lorekeeper unl-005 + 4 sœurs — "if you spent [E]4 or more" SANS "this turn", scopé au paiement de LA carte qui vient de déclencher le trigger, pas un total cumulatif du tour) |
  | 2.92 | `to` nullable sur `ExcessDamageValueNode` (Yeti Brawler unl-018 + 4 sœurs — "if you assigned 3 or more excess damage" SANS "to <cible>", en fait la forme MAJORITAIRE du corpus, Tryndamere avec "to enemy units" étant l'exception) |
  | 2.93 | `phase` sur `EventOccurredConditionNode` (Shadow Watcher unl-037 — "died DURING YOUR BEGINNING PHASE this turn", vocabulaire fermé à 3 phases réutilisé de `PhaseTriggerParser`) |
  | 2.94 | `main_phase_started` dans `EventId` (Iascylla unl-050 + Blue Sentinel unl-087/087a — "at the start of your next Main Phase", 4e phase jamais évidencée jusqu'ici dans `PhaseTriggerParser::PHASE_EVENT_MAP`) |
  | 2.95 | `position` sur `ZoneRefNode` (`'top'\|'bottom'`) — comble le trou "Predict position" documenté depuis plusieurs sessions (30+ cartes "look/reveal the top N cards of your Main Deck" perdant silencieusement la position), sur confirmation explicite de l'utilisateur |
  | 2.96 | `look_at_facedown_cards` dans `PermissionId` (Scuttle Crab unl-053 — "You can look at their facedown cards this turn", rule 128 Privacy, exception temporaire) |
  | 2.97 | `filtered_object` dans `ReferenceNode.role` — premier câblage réel de `SelectorFilterNode.statComparisons` (existait dans le schéma sans jamais être construit) : "with less/more Might than X" et "with N Might or less/more" (Alpha Wildclaw unl-057 + 11 autres cartes du corpus, dont Windsinger sfd-138 déjà documentée comme trou depuis plusieurs sessions) |
  | 2.98 | `ResourceBonusModifierNode` (Chem-Baroness sfd-201/249 — "your Gold [ADD] an additional [E]1" ; amplifie le MONTANT d'un `add_resource` exécuté par un objet filtré, par ANALOGIE avec `BonusDamageModifierNode` plutôt que sur une règle citée directement — rule 713 scope explicitement Bonus Damage aux actions Deal, flaggé comme hypothèse de confiance moindre) |
  | 2.99 | `matching_keyword_additional_cost` dans `CostModifierNode.appliesTo` + `appliesToKeywordId` (Marai Spire sfd-211 — "friendly [Repeat] costs cost [E]1 less" ; réduit le coût additionnel du mot-clé Repeat/Accelerate lui-même, rule 820/805, pas un coût de jeu — nouvelle dépendance `KeywordIdLookupInterface` injectée dans `StaticAbilityParser`) |
  | 2.100 | `appliesToOrdinal` dans `CostModifierNode` (Ornn's Forge sfd-213 — "the first friendly non-token gear played each turn costs [E]1 less" ; réutilise `OrdinalOccurrenceConditionNode` (ordinal=1, scope='this_turn', eventId='card_played') pour restreindre une réduction à la seule PREMIÈRE correspondance par tour, au lieu de toutes comme `matching_play_cost` seul) |
  | 2.101 | `boundTo` dans `DelayedEffectNode` (+ `filter` élargi en nullable) — Deadly Flourish unl-073-219 : "When it dies this turn, ..." regarde un objet DÉJÀ LIÉ (target_binding) plutôt qu'une catégorie de futurs objets, mutuellement exclusif avec `filter` |
  | 2.102 | `TypeBranchEffectNode` (Hwei, Brooding Painter unl-080-219 — sibling de `DomainBranchEffectNode` (Twisted Fate) keyé par `CardTypeId` au lieu de `DomainId`, pour "do the following based on the discarded card's type: TYPE — EFFECT.") |
  | 2.103 | `CreateTokenEffectNode.bindingId` (Keeper of Masks unl-081-219 — "They become copies of me." référence un token juste créé, jamais possible avant) |
  | 2.104 | `CreateTokenEffectNode.token` élargi en nullable + `copySource` (Zilean, Time Mage unl-086-219 — "play that token and an additional copy of it instead", rule 375 : une copie RUNTIME d'un objet référencé, pas un `TokenSpecNode` imprimé) + `ReplacementAbilityNode.useRestriction` (le même `UseRestrictionNode` qu'`ActivatedAbilityNode`, réutilisé pour "Once each turn, if you would...") |
  | 2.105 | `TriggerSuppressorNode` (LeBlanc, Everywhere at Once unl-090-219 — sibling NÉGATIF de `TriggerAmplifierNode` : suppression totale d'une catégorie plutôt qu'amplification) |
  | 2.106 | `LethalDamageOverrideNode` (Elder Dragon unl-118-219 — renversement de la règle 460.2.c.2 pour une catégorie source/cible, sibling de `TriggerAmplifierNode`/`BonusDamageModifierNode`) |
  | 2.107 | `AdditionalCostAbilityNode` accepté directement dans `StaticAbilityNode.modifier` (Crescent Guardian unl-122-219 — condition ability-level sur un coût additionnel via le slot `condition` existant, jamais possible avant) |
  | 2.108 | `NameTagEffectNode` + `SelectorFilterNode.hasNamedTag` (The List unl-138-219 — mécanique "Name" **non ancrée dans une règle citée**, hypothèse text-grounded confirmée explicitement par l'utilisateur, même niveau de confiance que `is_open`/`combat_tied`) |
  | 2.109 | `optional` (booléen, requis) sur `AdditionalCostAbilityNode` (rule 356 : coût additionnel OPTIONNEL "you may" vs MANDATORY "As an additional cost..." — essentiel pour le générateur de coups légaux : optional=true crée 2 variantes de lancement, optional=false une seule ; Meditation/Heedless/Sacrifice, voir §7) |
  | 2.110 | `useRestriction` (optionnel, non-required) sur `TriggeredAbilityNode` (Pyke, Returned unl-145-219/unl-145a-219 — "Once each turn," sur une habileté déclenchée, rule 383.1 ; réutilise le `UseRestrictionNode` frequency='once_per_turn' déjà porté par Activated/Replacement ; clé OMISE sur les autres triggered, présente seulement quand le préfixe est strippé) |
  | 2.111 | `is_in_showdown` dans `NamedConditionId` (Syndra, Transcendent unl-146-219 — "While I'm in a showdown, ..." ; Showdown = état de jeu formel rules 144.1.c/154/806, sibling exact d'`is_in_combat`) |
  | 2.112 | `TokenSpecNode.name` + `CreateTokenEffectNode.onlyIfAbsent` (Baron Nashor unl-147-219/unl-147a-219/unl-238-219 — "add the Baron Pit battlefield token to the board if it's not there already" ; token de battlefield PRÉDÉFINI NOMMÉ (rule 184) + garde d'unicité ; deux champs optionnels non-required, omis pour tout token anonyme) |
  | 2.113 | `move` dans `PermissionId` (Ashe, Frost Archer unl-150-219/unl-150a-219 — "They can't move it this turn" ; restriction de déplacement d'un OBJET, target=l'objet comme move_to_base, distinct des move_to_base/move_here_from_anywhere spécifiques) |

- **Bug de désynchronisation corrigé** : `AstAssembler::SCHEMA_VERSION` était figé à
  `'1.8'` alors que le schéma déclarait `'2.36'` — tous les fichiers générés étaient
  invalides contre leur propre schéma depuis un moment, jamais détecté car
  `src/Core/Validation/NoopJsonSchemaValidator.php` ne valide rien réellement.
  Resynchronisé, mais **aucune validation JSON Schema réelle n'est câblée dans le
  pipeline** — reste un vrai trou de robustesse, pas corrigé cette session.

## 3. Architecture rapide

```
Ast/
├── Lexing/        Lexer, LexicalToken, LexiconIndex, SymbolIndex
├── Segmentation/   AbilitySegmenter, AbilityGrouper, dictionnaires JSON
└── Grammar/        ~28 classes, un parseur par "forme" de grammaire
    ├── AbilityShapeClassifier   → décide Static/Triggered/Activated/Replacement/SpellEffect
    ├── AstAssembler             → orchestrateur final, assemble tout
    ├── TargetPhraseParser       → LE parseur le plus réutilisé (sujets, cibles, filtres)
    ├── StaticAbilityParser, TriggerClauseParser, SequenceEffectParser, EffectWrapperParser,
    │   ActionEffectParser, CostClauseParser, PlayCostAbilityParser, InEffectConditionParser, ...
    └── ...
Command/GenerateCardAstCommand.php   → point d'entrée CLI, câble toutes les dépendances
Command/ (app:riftbound:cards:report-unresolved) → outil de diagnostic/régression
Resources/Schema/CardAst.schema.json → LE contrat de sortie, versionné
Resources/Knowledge/
    ├── Lexicon.json, KeywordDictionary.json, TagDictionary.json, EffectDictionary.json,
    │   EventDictionary.json → dictionnaires (vocabulaire fermé)
    └── CardAst/*.json        → sortie générée (pas versionnée à la main)
```

`TargetPhraseParser` est le cœur du système — la majorité des correctifs passent par lui
(sujets de phrase, cibles d'effet, filtres de zone/type/contrôleur). Quand un nouveau
patron de texte échoue, vérifie toujours en premier si c'est un problème de
**sujet/cible** avant de chercher ailleurs.

## 4. Méthodologie de debug

**Principe numéro un : ne jamais deviner un token, toujours le vérifier.** La quasi-
totalité des bugs trouvés viennent de la même famille d'erreur : supposer qu'un mot se
canonicalise d'une façon sans vérifier. Piège classique : deux mots différents
("you"/"friendly", "an"/"a") canonicalisent parfois vers **le même token**, créant des
ambiguïtés que le code doit lever explicitement (voir §7, régressions "buff").

**Procédure standard pour chaque carte :**
```bash
# 1. Vérifier la tokenisation RÉELLE (petit script scratch, jamais à la main) :
#    require vendor/autoload.php; instancier Lexer+LexiconIndex+SymbolIndex, tokenize().
# 2. Comparer avec ce que le parseur attend (grep la constante/le tableau concerné,
#    ne pas supposer sa forme).
# 3. Corriger, tester sur LA CARTE RÉELLE (texte exact du JSON du corpus, jamais retapé) :
php bin/console riftbound:ast:generate --card-id XXX --show-diagnostics
# 4. Mesurer l'impact global et détecter les régressions :
php bin/console riftbound:ast:generate --show-diagnostics
php bin/console app:riftbound:cards:report-unresolved --limit=20
```

## 5. Pièges récurrents (check-list avant de fermer un ticket)

- [ ] **Texte EXACT du JSON du corpus**, jamais une reformulation à la main.
- [ ] **Champ requis ajouté à un type existant du schéma** → `grep -rn "'kind' =>
      'ton_type'"` côté PHP pour retrouver TOUS les points de construction et y ajouter
      le champ. Sinon les sorties existantes deviennent invalides silencieusement.
- [ ] **Revalidé les cartes déjà "résolues"**, pas juste la nouvelle ? Un fix peut
      changer discrètement le comportement d'autres cartes qui passaient déjà par le
      même code — mesure toujours le diff AVANT/APRÈS sur tout le corpus
      (`--show-diagnostics` sans `--card-id`), pas juste la carte ciblée.
- [ ] **Le nouveau code est-il vraiment atteint ?** Vérifie avec le JSON généré réel, pas
      en relisant le code — un patron peut être intercepté plus tôt par un autre
      parseur, ou une mauvaise variable utilisée (ex. `tokens` brut au lieu de `words`
      déjà nettoyé).
- [ ] **Volume vérifié avant d'investir** (`grep`/script Python rapide sur
      `cards.json`) ? 1-2 cartes isolées avec un concept nouveau = documenter comme
      trou connu par défaut — mais si l'utilisateur demande explicitement de construire
      quand même (c'est arrivé plusieurs fois cette session), le faire proprement plutôt
      que de réinsister sur le volume.
- [ ] **Une carte "résout" avec 0 diagnostic ne veut pas dire qu'elle est correcte.**
      Piège découvert plusieurs fois cette session : un motif peut "matcher" un chemin
      de code générique qui produit un résultat structurellement valide mais
      SÉMANTIQUEMENT FAUX (ex. `determiner: 'each'` au lieu de `'a'`, ou une info entière
      perdue dans `_unparsedContext` sans jamais lever de diagnostic). Inspecte le JSON
      généré, pas seulement le compteur de diagnostics, surtout pour un patron qui
      touche beaucoup de cartes d'un coup.
- [ ] **Un fix touchant un mot/token partagé (canonicalisation) peut casser d'autres
      cartes qui passent par la MÊME branche de code pour une raison différente.**
      Découvert deux fois cette session avec le mot "buff" (nom vs adjectif vs verbe,
      trois lectures possibles du même token canonique) : teste explicitement quelques
      cartes voisines qui touchent la même zone de `TargetPhraseParser`, pas seulement
      la carte ciblée par le fix.
- [ ] **Bump `schemaVersion`** dans `CardAst.schema.json` ET dans
      `AstAssembler::SCHEMA_VERSION` (les deux doivent rester synchronisés — c'est
      justement ce qui avait dérivé avant cette session, voir §2).

## 6. Discipline de schéma (rappel de PROJECT_GUIDELINES.md §2)

- Vocabulaire fermé partout — jamais de texte libre à deviner en aval. Nouveau concept
  de jeu → l'ajouter au dictionnaire concerné (`EffectDictionary.json`,
  `EventDictionary.json`, `KeywordDictionary.json`, `Lexicon.json`) plutôt que de
  l'absorber comme cas particulier dans un parseur.
- Chaque nouveau nœud de schéma **doit** citer un numéro de règle exact (`grep` dans
  `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md`), ou être marqué
  explicitement comme hypothèse non confirmée.
- Avant d'inventer un nouveau nœud : vérifier si un mécanisme existant peut être
  réutilisé/élargi (ex. `appliesTo: 'matching_play_cost'` existait déjà pour Eager
  Apprentice et n'a eu besoin que d'un second point d'entrée grammatical pour Herald of
  Scales — pas de nouveau nœud du tout). Quand un élargissement est nécessaire, préférer
  la forme "single-ou-array" déjà utilisée par `CostModifierNode.reductionPerMatch` et
  `CostGatedEffectNode.cost` plutôt qu'une refonte de structure.
- Un champ optionnel non-required est presque toujours plus sûr qu'un changement de
  structure existante — voir `SpellEffectAbilityNode.additionalCost` (§7).

## 7. Journal des correctifs de cette session (pour comprendre le "pourquoi" du code)

Chronologique, du premier au dernier ticket fermé. Sert de référence si un comportement
semble étrange — la raison est probablement ici plutôt qu'un bug à re-corriger.

- **ogn-101-298 (Mushroom Pouch)** — préfixe de zone nu ("a facedown card") déjà résolu
  avant le début de cette session.
- **Bug racine `EffectWrapperParser`** : le scan du premier "to" dans toute la phrase
  pour trouver la frontière coût/effet se faisait piéger quand un "then" précédait un
  "to" interne à l'effet lui-même (`"Banish a unit, then play it TO base..."`). Un
  `then` qui apparaît AVANT tout `to` est maintenant préféré comme séparateur. A réparé
  ogn-102-298, ogn-123-298, unl-184-219 (ce dernier a aussi nécessité de rejouer
  `EffectSubjectParser` dans la récursion de `EffectWrapperParser::parse()`, qui se
  situe SOUS la couche de strip de sujet de `SequenceEffectParser`).
- **Bug silencieux de déterminant de cible** (`TargetPhraseParser` +
  `ActionEffectParser`) : tout motif `VERBE N NOM-sans-article` (ex. "Channel 1 rune
  exhausted") tombait sur `determiner: 'each'` au lieu de `'a'` — un bare-noun default
  conçu pour les règles statiques ("Units can't move to base") appliqué à tort après un
  montant numérique déjà consommé. Touchait ~25 cartes déjà comptées "résolues" mais
  sémantiquement fausses (Mobilize, Catalyst of Aeons, Aphelios Exalted, Virtuoso,
  Sona Harmonious...). Corrigé dans `ActionEffectParser::parse()` juste après l'appel à
  `targetParser->parse()` — ne touche PAS les vrais "all"/"each" explicites.
- **`ActionEffectNode.ignoresCost` + `fromZone`/`toZone` pour l'effet `play`** (schéma
  2.37) : rule 356.1.b.1/b.2. 22 cartes avec "ignoring (its/their) (Energy/Power)
  cost(s)" après `play`, dont ~18 "résolvaient" déjà silencieusement en perdant cette
  info dans `_unparsedContext`.
- **`take_additional_turn`** nouvel EffectId (schéma 2.38, rule 734-738, Time Warp — le
  seul cas cité par le rulebook lui-même comme exemple canonique malgré 1 seule
  occurrence corpus). Token Lexicon multi-mots `take_turn`.
- **`set_trait` (layer=trait) câblé** pour "increase/decrease POSSESSIF Might to
  VALEUR" (rule 472.1.a.1 : assignation de Might, pas un delta arithmétique malgré le
  verbe "increase"). + strip du préfixe "This turn," en tête de phrase avec application
  correcte de la `duration` sur le `ModifierEffectNode` résultant.
- **Bug de tokenisation apostrophe possessive** dans le lookup de tags : "Dragons'" ne
  matchait jamais le tag "Dragon" car `rtrim(..., 's')` ne strippe pas l'apostrophe
  finale. `rtrim(..., "s'")` corrige.
- **Alias Lexicon manquant `"mights"` → STAT `might`** (le pluriel n'avait aucun alias) —
  bloquait "equal to their/our Mights" sur 6 cartes.
- **"Choose A and B" (deux cibles distinctes) + échange mutuel de dégâts** ("They/We deal
  damage equal to {their,our} Mights to each other", 6 cartes + 3 cartes bonus qui
  perdaient aussi silencieusement leur second binding : Crescent Strike, Riposte, Stare
  Down). `isChoose` ne vérifiait jamais s'il restait du texte après le premier match —
  corrigé pour tenter un second `targetParser->parse()` après un "and". Nouvelle
  méthode `tryParseMutualDamage()` + `resolveMutualParticipants()` : aucun nouveau nœud
  de schéma, juste deux `ActionEffectNode(deal_damage)` standards se ciblant l'un
  l'autre via `ReferenceNode(role: target_binding)`. Cas volontairement non géré :
  "Choose two units." (Clash of Giants, unl-110-219) — un seul binding `quantity=2`, pas
  deux bindings nommés ; renvoie un `UnresolvedEffectNode` honnête plutôt qu'un résultat
  faux.
- **`ogn-111-298` (Heimerdinger, Inventor)** : nouveau
  `ModifierEffectNode.operation = 'grant_ability_pool'` + nœud `AbilityPoolNode` (schéma
  2.39), rule 472.2.a. A aussi révélé un bug distinct : la boucle de fusion de types
  multi-mots ne gérait que "X or/and Y" et cassait sur les listes Oxford-comma à 3+
  éléments ("legends, units, and gear") car les virgules sont supprimées avant l'appel.
- **"Buff" comme nom propre** (rule 426.1.a/702.2.b) : `TargetPhraseParser` ne
  reconnaissait "buff" QUE comme adjectif, jamais comme nom ("a buff"/"any number of
  buffs"). A résolu ogn-150-298 (Kraken Hunter). + nouveau `EffectId = 'spend_buff'`
  (schéma 2.40) pour "spend" en position d'effet (pas de coût) — a résolu ogn-230-298
  (Albus Ferros). **Ce fix a causé deux régressions distinctes, corrigées plus tard dans
  la session — voir plus bas.**
- **`ogn-118-298` + 4 cartes sœurs** (ordinal "the Nth time... each turn") : correction
  d'une erreur de CATÉGORISATION, pas un vrai trou technique — j'avais classé ceci comme
  "a besoin d'un compteur runtime pour EXISTER dans l'AST", ce qui était faux. Le
  parseur (`FirstTimeTriggerParser.php`) extrayait déjà l'ordinal et le scope, juste sans
  nœud typé pour les recevoir. Nouveau `OrdinalOccurrenceConditionNode` (schéma 2.41,
  rule 383.1) — même séparation offline/online qu'`ExistenceConditionNode` (décrire une
  condition ≠ l'évaluer contre l'état de partie ; le COMPTAGE réel reste un problème
  Couche 3). Reste non résolu : `unl-174-219` (Shard of Undoing) — clause de phase
  supplémentaire ("during your Beginning Phase") entre le verbe et "each turn", le
  trailer n'est reconnu que s'il vaut EXACTEMENT `['each','turn']`/`['in','a','turn']`.
- **`ogn-129-298` (Confront)**, sur demande explicite malgré 1 carte : nouveau champ
  `DelayedEffectNode.quantifier` (`'first'|'each'`, schéma 2.42). `'first'` = sujet
  "the NEXT X" (comportement historique, 4 cartes). `'each'` = sujet pluriel nu sans
  "the next" ("Units you play this turn enter ready.") — applique l'effet à CHAQUE futur
  objet correspondant, pas juste le premier.
- **`ogn-134-298`/`ogn-138-298`**, sur demande explicite malgré la complexité
  architecturale : nouveau `ShortfallEffectNode` (schéma 2.43, `action` +
  `ifShort`) — bundle les deux étapes dans un seul nœud plutôt qu'un mécanisme de
  référence croisée vers "le résultat de l'étape précédente". Rule 430.4 cite
  littéralement Catalyst of Aeons comme son propre exemple canonique.
- **`ogn-140-298` (Herald of Scales)** — pas de bump schéma : `appliesTo:
  'matching_play_cost'` existait déjà (Eager Apprentice), juste jamais relié à la forme
  grammaticale "SUJET Energy/Power costs are reduced by X" (sujet en tête au lieu
  d'après "for"). Le fix apostrophe "Dragons'" servait déjà cette carte.
- **`ogn-144-298`/`unl-008-219`**, sur demande explicite malgré 2 cartes : nouveau
  `EventOccurredConditionNode` (schéma 2.44) — condition sur un ÉVÉNEMENT HISTORIQUE
  filtré ("if an enemy unit has died this turn"), distinct des `NamedConditionId` fixes
  `has_X_this_turn` qui sont scopés au controller.
- **`ogn-146-298`/`ogn-207-298` (Wallop, Call to Glory)**, sur demande explicite malgré
  le changement architectural : `SpellEffectAbilityNode` gagne un champ optionnel
  `additionalCost` (schéma 2.45) plutôt que de scinder un groupe en deux entrées
  top-level d'`abilities`. `PlayCostAbilityParser` gagne `parseWithRemainder()`
  (refactor interne, `parse()` devient un wrapper fin) pour rapporter les tokens NON
  consommés après le coût. Nouveau `WaiveOwnCostEffectNode` pour "ignore this spell's
  cost" (rule 356.1.b.1 appliqué à SOI, pas à un autre objet joué). Vérifié : le chemin
  existant pour les permanents (Brazen Buccaneer, Clockwork Keeper, Commander Ledros,
  Kraken Hunter) n'a pas régressé.
- **`ogn-151-298` (Lee Sin, Centered) — RÉGRESSION #1 du fix "buff"** : "Other buffed
  FRIENDLY UNITS at my battlefield" — le check `$nextIsType` (décide si "buff"/"token"
  est un nom nu ou un adjectif) ne regardait qu'UN mot après, sans sauter par-dessus un
  mot de contrôleur intercalé. Corrigé pour sauter un mot contrôleur optionnel avant de
  vérifier le mot-type. Bonus : nouveau `NamedConditionId is_at_my_battlefield` (schéma
  2.46) pour "at my battlefield" (8 cartes, même classe de perte silencieuse que le bug
  de déterminant plus haut — Kog'Maw, LeBlanc, Petal Pixie, Sett Kingpin...), distinct de
  `is_at_battlefield` (qui vérifie juste "suis-je à UN battlefield").
- **`ogn-152-298` (Mistfall) — RÉGRESSION #2 du fix "buff"** : "When YOU BUFF a friendly
  unit" — 'you' et 'friendly' partagent le MÊME token canonique, donc
  `TargetPhraseParser` prenait "you buff" pour un `[Buff]` nu précédé d'un préfixe
  contrôleur implicite au lieu de "vous" (sujet du trigger) + "buff" (le verbe). Corrigé
  avec un flag `$viaControllerPrefix` : dans cette position précise, "buff" est TOUJOURS
  traité comme l'adjectif `is_buffed`, jamais comme le nom nu. A aussi débloqué
  `sfd-047-221` (Simian Ancestor). Découvert ensuite : "pay SYMBOL and exhaust this/me"
  (coût composé joint par "and") faisait planter `CostClauseParser::parseSymbolGroup`.
  Corrigé en isolant la série de symboles avant de vérifier "and exhaust" —
  `CostGatedEffectNode.cost` élargi en single-ou-array (schéma 2.47). A résolu Mistfall +
  Spirit Wheel (3 cartes au total).

**Leçon retenue deux fois cette session** : un fix touchant un mot dont la
canonicalisation est PARTAGÉE avec un autre mot (ex. "buff" = nom objet ET adjectif ET
verbe ; "you"/"friendly" = même token) doit être testé contre plusieurs cartes voisines
touchant la même branche de code, pas seulement la carte ciblée par le fix initial.

- **Nouvelle session — `CreateTokenEffectNode`/`TokenSpecNode` enfin câblés** (schéma
  2.48). Point de départ : `ogn-177-298` (prochaine carte dans l'ordre des IDs,
  "When a friendly unit moves from my location, I may be moved with it.") s'est révélé
  nécessiter un nouveau concept — une destination de `move`/`play` qui RÉFÉRENCE
  l'emplacement noté au moment du trigger ("there"/"its location"), grounding solide
  (rule 359.3.f.3 exemple canonique Lillia, Fae Fawn ; rule 811.1.d.2 exemple canonique
  Tideturner) mais touchant une architecture réelle (Move/Play destination-par-référence)
  sur seulement 4 textes de cartes. Question posée à l'utilisateur : construire cette
  architecture maintenant, ou d'abord corriger un bug plus grave découvert en creusant
  (`unl-082-219`/`unl-082a-219`, déjà comptées "résolues" à zéro diagnostic, perdaient
  silencieusement TOUT le contenu d'un effet `play` de création de token — Might, tag,
  mot-clé, destination — dans `_unparsedContext`). L'utilisateur a choisi de traiter le
  bug `play`/token en premier ; **`ogn-177-298` reste donc la prochaine carte non
  traitée, et le concept "destination par référence" (`there`/`its location`) reste un
  trou ouvert** — voir §8 pour le detail des 4 cartes concernées, à reprendre en
  premier lors de la prochaine session.
- **Bug racine identifié** : `CardAst.schema.json` avait DÉJÀ un `CreateTokenEffectNode`
  + `TokenSpecNode` conçus (commentaire citant Assembly Rig/Bashful Bloom comme
  exemples) et un `RepeatEffectNode` générique, mais AUCUN des deux n'était construit
  nulle part dans le PHP (`grep -rln "create_token\|TokenSpec" src/.../Ast/` ne
  remontait aucun fichier avant cette session) — un schéma conçu puis jamais câblé, pas
  un manque de conception. `ActionEffectParser`'s branche `effectId === 'play'` tombait
  systématiquement sur son chemin générique pour tout "Play [N] [ready] [X Might] TYPE
  unit|gear token(s)...", produisant `amount: null, target: null` et TOUT le texte
  descriptif (Might, tag, mot-clé, destination) dans `_unparsedContext` — **sans jamais
  lever de diagnostic**, donc invisible à `report-unresolved`. Mesuré sur le corpus :
  **93 mentions de "play...token" à travers ~70 cartes**, dont au moins
  `unl-082-219`/`unl-082a-219`/`ogn-222-298`/`sfd-019-221`/`ogn-265-298`/etc. déjà
  comptées "résolues" avec ce résultat silencieusement faux.
- **Fix** : nouvelle méthode privée `ActionEffectParser::tryParseTokenCreation()`,
  appelée en tout premier dès que `effectId === 'play'` (avant l'extraction
  amount/target générique, qui échoue de toute façon sur cette forme mais silencieusement).
  Reconnaît `[a|COUNT] [ready]? [N Might]? TAG-WORDS (unit|gear) token(s) [with
  KEYWORD]* [to/into/in/at ZONE | here | there]? [exhausted]? [for each SCALE]?` et
  construit un `CreateTokenEffectNode`, enveloppé dans un `RepeatEffectNode` si le
  compte réel (littéral pluriel OU scaling "for each") n'est pas 1. Règles utilisées :
  181.1 (le texte peut renverser l'état ready/exhausted par défaut), 182.1.d (un token
  UNIT entre EXHAUSTED par défaut), 149.1 (le Gear entre READY par défaut), 184.5 (Gold
  gear token = nom canonique du rulebook lui-même), 355.2 (destinations Play valides).
  **Discipline "honnête" appliquée strictement** : la méthode ne renvoie un résultat que
  si elle a consommé TOUT le texte de la clause — tout reste non reconnu (`bail out`,
  retourne `null`) fait retomber sur l'ancien chemin générique (`UnresolvedEffectNode`
  ou `_unparsedContext` selon le cas), jamais un résultat partiel qui prétendrait être
  complet.
- **`CreateTokenEffectNode.destination` élargi en nullable** (schéma 2.48, seul bump de
  version cette entrée) : `null` = aucune destination énoncée dans le texte, le token
  peut être joué vers n'importe quelle destination Play légale (rule 355.2) — confirmé
  par le texte de rappel de `ogs-015-024` lui-même ("They can be played to your base or
  to battlefields you control."). Distinct d'un `here`/`there` explicite, qui résout
  vers l'emplacement courant de la SOURCE de l'habileté (même
  `TargetNode(reference={role:'self'})` que sfd-050-221 utilise déjà pour `move`).
- **Bugs annexes NON corrigés, découverts en creusant** (voir §8 pour le detail) :
  `sfd-198-221` ("for each Equipment you control" scaling le COMPTE de tokens créés) et
  `unl-160-219` (donnée source suspecte : une icône Energy-1 apparaît là où un chiffre
  de Might est attendu — aucune autre carte "Bird unit token" du corpus n'a cette
  forme). Les deux retombent proprement sur l'ancien comportement (`_unparsedContext`,
  zéro diagnostic, **pas une régression** — c'était déjà leur état avant cette session)
  plutôt que de produire un résultat inventé.
- **Diff avant/après mesuré sur les 952 cartes** (stash/pop du fix, régénération complète
  des deux côtés + `report-unresolved --limit=500 --format=json`) : ensemble EXACT de
  200 fichiers / 250 diagnostics identique des deux côtés — zéro régression, zéro
  nouvelle résolution comptée (attendu : les cartes fixées avaient déjà 0 diagnostic
  avant, donc n'apparaissaient pas dans ce rapport). Nouveau contrôle indépendant :
  `grep -l '"create_token"' CardAst/*.json | wc -l` → **49 cartes** construisent
  maintenant un vrai `CreateTokenEffectNode`.

- **Nouvelle session — groupe "destination par référence"** (`unl-082-219`/
  `unl-082a-219`, `ogn-177-298`), traité en 2 sous-cas distincts. **Aucun bump de
  schéma nécessaire** — les deux réutilisent des champs déjà existants
  (`ZoneRefNode.location: TargetNode`, `ReferenceNode.role='event_param'` +
  `eventParam`, `ReferenceNode.role='target_binding'` + `targetBindingId`), juste
  jamais câblés pour ce cas précis.
  - **`unl-082-219`/`unl-082a-219` (Lillia, Fae Fawn)** — "When I move from a
    location, play a 3 Might Sprite unit token with Temporary THERE." Rule 359.3.f.3
    cite ce texte comme son propre exemple canonique : "her triggered ability will...
    note the location she moved from". Problème : "there" ici est l'emplacement
    D'ORIGINE (avant le move), PAS l'emplacement courant de soi (qui a déjà changé au
    moment où l'effet se résout) — contrairement à TOUS les autres "here"/"there" du
    corpus (`ogn-222-298` "moves TO a battlefield... here" = nouvel emplacement =
    self ; `unl-199-219` "conquer/hold... there" = pas de move du tout = self aussi).
    `ActionEffectParser::tryParseTokenCreation()` (leaf parser) n'a AUCUNE visibilité
    sur la clause de trigger qui a produit l'effet — plutôt que de faire remonter le
    contexte du trigger à travers toute la chaîne d'appel (`SequenceEffectParser` →
    `EffectWrapperParser` → `ActionEffectParser`, ~4 signatures à toucher pour 2
    cartes), **nouvelle méthode `AstAssembler::markMoveOriginLocationWord()`** : le
    SEUL point du pipeline qui a déjà à la fois le `TriggerNode` construit ET les
    tokens de l'effet pas encore parsés. Si `events` contient `move_completed` ET le
    premier mot du `_unparsedContext` de la clause de trigger (déjà capturé par
    `TriggerClauseParser` mais jusqu'ici jamais LU par `AstAssembler` — bug annexe
    corrigé au passage) vaut "from", réécrit le token "there" en un sentinel
    (`ActionEffectParser::MOVE_ORIGIN_SENTINEL`, une nouvelle constante PUBLIC) avant
    de passer au parseur de séquence. `tryParseTokenCreation()` reconnaît ce sentinel
    et construit `reference: {role: 'event_param', eventParam: 'from'}` au lieu de
    `{role: 'self'}`. Un "there" ordinaire (n'importe quel autre trigger) n'est jamais
    réécrit et continue de résoudre vers self, sans changement.
  - **`ogn-177-298` (Stealthy Pursuer)** — "When a friendly unit moves from my
    location, I may be moved with it." Trois pièces manquantes, toutes ajoutées :
    (1) `EffectSubjectParser` ne reconnaissait jamais "I" comme sujet de PHRASE
    D'EFFET (seulement "it"/"them"/"they"/"you"/"its controller"/etc.) — ajouté,
    `role: 'self'` (même lecture que `TriggerSubjectParser::ROLE_PATTERNS['i']`, qui
    existait déjà côté trigger). (2) Le sujet du TRIGGER ("a friendly unit") n'avait
    jamais de `bindingId` nulle part dans le pipeline — `AstAssembler` en assigne
    maintenant un (`EffectWrapperParser::TRIGGER_SUBJECT_BINDING_ID`, nom fixe
    'trigger_subject', pas de compteur par-carte : aucune carte du corpus n'a besoin
    de PLUS d'un binding de sujet de trigger) chaque fois que `trigger.reference` est
    un TargetNode filtré (pas un rôle fixe) sans bindingId déjà posé. (3) Nouvelle
    méthode `EffectWrapperParser::tryParsePassiveMoveWith()` reconnaissant
    spécifiquement "be moved with it/them" (voix PASSIVE — `ActionEffectParser` ne
    reconnaît QUE la voix active SUJET-VERBE, documenté explicitly dans son propre
    docblock) après que "I"/"may" ont déjà été strippés : construit un
    `ActionEffectNode(move, target=self, toZone={battlefield, location=
    {role:'target_binding', targetBindingId:'trigger_subject'}})`. Pas de mécanisme
    général de voix passive construit — cette forme exacte n'a qu'UNE occurrence dans
    tout le corpus, grounding scopé à cette carte précisément plutôt que généralisé
    sans second exemple pour le confirmer.
  - **Diff avant/après mesuré sur les 952 cartes** (avant = snapshot de la session
    précédente, `after_files2.txt`) : exactement **UN SEUL** fichier disparaît du
    rapport (`ogn-177-298.json`, désormais résolu), aucun autre changement, zéro
    régression. Compteur global : 752 → **753/952** cartes résolues (`unl-082-219`/
    `unl-082a-219` restent comptées "résolues" comme avant — leur fix corrige une
    incorrection SÉMANTIQUE silencieuse, ne change pas leur statut diagnostic, même
    classe de correction que la session précédente).
  - **`ogn-199-298`/`sfd-050-221`/`sfd-050a-221` (Tideturner)** — traité dans la
    FOULÉE de la même session, sur confirmation explicite de l'utilisateur malgré la
    complexité annoncée à l'avance (3 mécanismes distincts identifiés avant de
    commencer, voir le paragraphe juste au-dessus pour l'estimation initiale).
    Résolu via UNE méthode dédiée et étroitement scopée plutôt que 3 mécanismes
    généraux — `SequenceEffectParser::tryParseChooseThenSwapMove()` reconnaît le
    SQUELETTE structurel exact "[you may] choose <FILTRE libre>. move me to its
    location and it to my original location." (seul le FILTRE du Choose varie ; tout
    le reste est vérifié mot-à-mot en canonique) et construit directement les 3 steps
    (`choose` + 2× `move`), plutôt que de généraliser la résolution pronom→binding
    Choose (qui reste un vrai trou ouvert PARTOUT ailleurs dans le pipeline — voir
    juste ci-dessous) ou l'analyse elliptique "and X to Y" pour un futur cas encore
    non vu. `ogn-199-298` : Choose précédé de "you may" → tout le triplet
    [choose, move, move] enveloppé dans UN SEUL `OptionalEffectNode` (décliner le
    choix invalide "its"/"it" pour le reste, donc invalide le swap entier).
    `sfd-050-221`/`sfd-050a-221` : Choose SANS "you may" (obligatoire) → les 3 steps
    posés à plat dans la séquence, sans enveloppe optional. Nouveau
    `ReferenceNode.role = 'self_before_move'` (schéma 2.49, rule 811.1.d.2 citée mot
    pour mot) pour "my original location" : la position de self AVANT le premier Move
    de CETTE MÊME séquence, distincte d'un `role='self'` classique (qui lirait déjà
    la NOUVELLE position au moment où le second Move se résout). `sfd-050-221`/
    `sfd-050a-221` gardent leurs 2 autres diagnostics pré-existants et SANS RAPPORT
    (condition "it's equipped" non reconnue, "Use only once per turn" non reconnu) —
    pas dans le périmètre de ce fix, juste décalés d'un cran dans `/effect/steps/N`
    par l'insertion du second Move.
  - **Diff avant/après** (même méthode, snapshot `after2_files.txt` de juste avant ce
    fix) : `ogn-199-298.json` disparaît seul du rapport, rien d'autre ne bouge.
    754/952 cartes résolues au final pour la session complète (752 → 753 → 754).

- **Nouvelle session — fin du bloc ogn/ogs (772 → 796/952, schéma 2.58 → 2.66).**
  Cartes résolues dans l'ordre du rapport : ogn-244 (Divine Judgment,
  `for_each(each_player)` + 4 `choose` `exactly 2` — attention : `card` n'est PAS un
  `CardTypeId`, filtre vide + zone hand), ogn-247/299/299-star + ogs-014 ("Use only to
  play spells" → `useRestriction`), ogn-252 (split AstAssembler des paragraphes de
  spell qui sont des triggered abilities hors-board, rule 385.2 qui cite la carte mot
  pour mot — discriminant : "When" + "from your trash" + PAS de "this turn"), ogn-264,
  ogn-266 (méthode dédiée `tryParseChooseBattlefieldAreaGrant`, "there" → zone
  battlefield `location=target_binding` du Choose), ogn-268 (Bullet Time), ogn-269/310/
  310-star (The Boss : classifieur `when`+would+instead → Replacement AVANT la branche
  Triggered ; squelette exact dans `ReplacementAbilityParser` réutilisant
  static+`would_instead` comme ogn-077 ; "spend" canonicalise en "lose" !), ogn-276,
  ogn-284/290 (ordinal `this_game` + sujet "that player" → `event_param:player` +
  `gain N point` dans matchGain), ogn-286 (`activate_triggers`), ogn-293 + ogs-004 +
  ogs-023 (forme "N+" : le Lexer gardait "7+" comme "7" — pattern élargi à
  `[0-9]+\+?`, déterminant `at_least`), ogn-296 + ogs-001 (BonusDamageModifierNode),
  ogs-019 (défenseur seul, binding `defending_unit` pour le "it" du corps).
- **TROIS bugs silencieux corpus-wide corrigés au passage** (même classe "0 diagnostic
  mais sémantiquement faux" que les sessions précédentes) :
  1. **Inversion de signe des débuffs** : le "-" de "-N Might" est un token Punctuation
     que TOUS les appelants de `ModifierGrantParser` filtraient avant l'appel — les ~25
     débuffs du corpus étaient enregistrés `operation: increase`. Nouveau helper
     `ModifierGrantParser::stripPunctuationKeepSigns()` (garde un '-' devant un
     Number), appliqué dans `EffectWrapperParser` et `StaticAbilityParser`. 23 fichiers
     générés portent maintenant `decrease` (0 avant).
  2. **Branche "up to" morte** dans `TargetPhraseParser` : elle testait deux mots
     séparés `'up','to'` alors que le Lexer émet UN token canonique `'up to'` — les 15
     cartes "up to N X" perdaient cible+quantité dans `_unparsedContext`. Corrigé
     (+ 'one' accepté comme nombre dans cette position, + "other" après "up to N").
  3. **Grant composé "Give X +N … and Y -N …"** : la seconde moitié disparaissait
     silencieusement (sfd-196, ogn-266). Continuation "and" dans le give-branch
     d'`EffectWrapperParser`, avec re-liaison de "another" → `target_binding` de la
     première cible (`compound_grant_first`) au lieu du `excludes: self` par défaut.
- Autres verbes/permissions câblés : `win` → `win_game` (+ "the game" consommé),
  `hide_ignoring_costs`, alias `mights`… voir table des versions.
- **Les 2 échecs phpunit sont préexistants** (mock anonyme `LlmClientInterface` sans
  `generateCardAst`, et `OpenAiSchemaCompatibilityTest` qui interdit `const`/`oneOf`
  alors que le schéma commité en contient 58 — jamais vert depuis le commit initial).
  Le filet de sécurité reste le diff corpus avant/après, appliqué à chaque fix de
  cette session (zéro régression à chaque mesure).

- **Nouvelle session — début du scope `sfd-*`/`unl-*` (796 → 817/952, schéma 2.66 →
  2.73).** Confirmé explicitement par l'utilisateur en début de session (le scope
  n'avait été que suggéré, pas validé, à la fin de la session précédente — voir §9 de
  l'époque). Deux fixes trouvés déjà en cours (non commités) au début de cette session
  et validés/conservés tels quels : `sfd-004-221` (Bushwhack, "Friendly units enter
  ready this turn" — collision de canonicalisation "you"/"friendly", même famille de
  bug que les régressions "buff" de sessions antérieures) et `sfd-017-221` (Sudden
  Storm, "If it's attacking, deal 4 to it instead" — `is_attacker`/`is_defender`
  réutilisés sur une référence liée plutôt que `self`). Cartes résolues dans l'ordre du
  rapport ensuite :
  - **`sfd-018-221` (Void Hatchling)** — "If you would reveal cards from a deck, look
    at the top card first. You may recycle it. Then reveal those cards." Un TROISIÈME
    sous-motif "would" sans "instead" (les deux autres : `would+instead` → Replacement,
    et le "enter ready/exhausted" bare). Nouveau `EventId 'reveal'` (rule 424, schéma
    2.67) + nouvelle branche dans `AbilityShapeClassifier` (match littéral exact, PAS
    généralisé à "if...would..." sans "instead" — trop risqué de confondre avec un
    conditionnel ordinaire) + `ReplacementAbilityParser::tryParseWouldRevealFromDeck()`
    reconstruisant à la main le processus Predict (rule 436) + reveal, avec un vrai
    `bindingId` liant "the top card" → "those cards" (pas de `targetBindingId: null`
    pendant). **Découverte en creusant, PAS corrigée (voir §8)** : le motif "look at the
    top N card(s) of your Main Deck" (Predict) perd systématiquement la position/zone
    dans `_unparsedContext` sur 30+ cartes déjà comptées "résolues" (ex. ogn-025-298,
    ogn-291-298, unl-032-219…) — direction confirmée avec l'utilisateur : documenter,
    pas corriger cette session (aurait demandé un concept "position top/bottom" sur
    `ZoneRefNode`, hors scope du fix ciblé).
  - **`sfd-026-221`/`sfd-026a-221` (Rumble, Hotheaded)** — "you may recycle another
    friendly unit to play a Mech from your trash. Reduce its Energy cost by the Might
    of the unit you recycled." Nouveau `ActionEffectNode.costReduction` (schéma 2.68,
    rule 356.4.b) — distinct de `CostModifierNode` car la valeur est un
    `StatRefValueNode` lisant le Might d'un objet lié PAR une étape antérieure de la
    MÊME séquence, pas un compte/montant fixe. Nouvelle méthode
    `SequenceEffectParser::tryParseRecycleThenPlayCostReducedByRecycledMight()` : fusionne
    la 2e phrase (orpheline sinon, le coût ayant déjà été payé au moment où elle
    s'exécuterait séparément) directement dans le nœud `play` de la 1re phrase, en
    posant un vrai `bindingId` sur la cible du coût `recycle`.
  - **`sfd-027-221` (Dunebreaker)** — "If you have two or fewer cards in your hand, I
    enter ready." Nouvelle branche dans `InEffectConditionParser` : `ComparisonConditionNode`
    sur `StatRefValueNode.stat='hand_size'` (déjà dans le schéma, jamais câblé à cette
    phrase) — aucun bump de schéma nécessaire.
  - **`sfd-029-221`/`sfd-029a-221` (Rek'Sai, Breacher)** — "Friendly units played from
    anywhere other than a player's hand have [Accelerate]." Nouveau
    `NamedConditionId 'was_played_from_hand'` (schéma 2.69) utilisé via
    `lacksNamedConditions` (cette carte le NIE) — comble le trou "'other than <zone>'
    comme préposition de négation" documenté depuis longtemps dans le `$comment` de
    `SelectorFilterNode.excludes`. Nouvelle branche dans `TargetPhraseParser` consommant
    "played from anywhere other than a player's hand" comme qualificatif de filtre.
  - **`sfd-036-221` (Lonely Poro) + `unl-221-219`** — "[Deathknell] — If I died alone,
    draw 1." Réutilise TEL QUEL le concept "alone" (rule 741.1, existence négée "no
    other friendly units") déjà construit pour Wielder of Water ("I'm attacking or
    defending alone"), juste au passé ("died" au lieu de "'m") — aucun bump de schéma.
  - **`sfd-050-221`/`sfd-050a-221` (Azir, Ascendant)** — les 2 SEULS diagnostics
    restants sur cette carte après le fix Tideturner d'une session antérieure : "If
    it's equipped" (`ADJECTIVE_STATE_WORDS['attach'] = 'is_equipped'` — "equipped" ET
    "attached" canonicalisent vers le MÊME token 'attach', mappé vers `is_equipped` ici
    faute d'une carte "it's attached" concurrente à cette position exacte — à revisiter
    si une apparaît) et "Use only once per turn" (nouveau `UseRestrictionNode.frequency`,
    schéma 2.70, exactement le "sibling gap" que ce nœud flaggait lui-même dans son
    propre `$comment` depuis sa création à la session 2.59). Reste un trou silencieux
    NON corrigé sur cette carte : "attach one of its Equipment to me" perd son contenu
    dans `_unparsedContext` sans lever de diagnostic (voir §8).
  - **`sfd-054-221`/`sfd-054a-221` (Jax, Unmatched)** — "Each Equipment in your hand has
    [Quick-Draw]." Bug de tokenisation : le Lexer découpe "Quick-Draw" en 3 tokens
    (Word "Quick" + Punctuation "-" + Action "draw", "Draw" seul matchant le verbe
    ordinaire de pioche) plutôt qu'un seul token hyphéné — MAIS la couche appelante
    (`StaticAbilityParser`) strip déjà toute la ponctuation AVANT d'atteindre
    `ModifierGrantParser`, donc même le hyphen a disparu : "Quick" et "Draw" arrivent
    ADJACENTS sans séparateur du tout. Nouvelle méthode
    `ModifierGrantParser::mergeHyphenatedKeywordTokens()` fusionnant deux tokens
    adjacents en un seul si leur jonction `mot1_mot2` est un `KeywordId` connu — 'quick_draw'
    est le SEUL id hyphéné du dictionnaire, donc cette fusion ne matche jamais rien
    d'autre par accident.
  - **`sfd-055-221` (Needlessly Large Yordle)** — "I cost [Energy]2[Calm] less for each
    point you scored from holding this turn." Nouveau `EventCountValueNode` (schéma
    2.71, rule 466.2.b) — un compte d'ÉVÉNEMENTS (`eventId='held'`, scope
    `this_turn`), pas d'OBJETS (`CountValueNode.of` est un `TargetNode`, ne peut pas
    représenter ceci). `CostModifierNode.countedBy` élargi pour accepter les deux.
    Confirmé explicitement par l'utilisateur avant de construire (investissement réel
    pour 1 seule carte).
  - **`sfd-059-221` (Svellsongur)** — "As this is attached to a unit, copy that unit's
    text to this Equipment's effect text for as long as this is attached to it."
    Nouveau `ReferenceNode.role='attached_to'` (schéma 2.72, rule 719 — le Top-Most Card
    qu'un objet Attached référence, une lecture LIVE comme `self`, pas un binding
    Choose) + nouveau `ModifierEffectNode.copyScope='text_only'` (distinct du
    `become_copy_of` existant de Deceiver/Mirror Image, qui copie TOUT l'objet — ici
    seul le texte de règles est copié, Might/coût/type restent ceux de l'Equipment).
    Squelette exact dans `StaticAbilityParser` (aucun sujet ordinaire à parser du tout).
    Confirmé explicitement par l'utilisateur avant de construire.
  - **`sfd-068-221` (Gearhead)** — "Each Equipment attached to me gives double its base
    Might bonus." DEUX concepts nouveaux à la fois, confirmés explicitement par
    l'utilisateur avant de construire : `NamedConditionId 'is_attached_to_me'` (schéma
    2.73 — direction MIROIR de `attached_to` ci-dessus : filtre les objets QUI pointent
    vers self, plutôt que de référencer ce vers quoi self pointe) et
    `ModifierEffectNode.operation='double_attribute'` + `.attribute='might_bonus'`
    (rule 137, un modificateur MULTIPLICATIF ×2 fixe — pas de "multiply by N" générique
    faute d'une 2e carte pour confirmer une généralisation). Squelette exact dans
    `StaticAbilityParser`.
  - **`sfd-071-221` (Breakneck Mech)** — "I enter ready if you control another Mech."
    Le "if" traînant sur un `ReplacementAbilityNode` (motif "enter ready/exhausted, if
    ...") était déjà repéré comme trou dans le docblock de `ReplacementAbilityParser`
    lui-même, citant CETTE carte. Fix trivial : brancher l'`InEffectConditionParser`
    déjà injecté au lieu de construire un `UnresolvedConditionNode` à la main. **Bonus
    gratuit** : a aussi résolu `sfd-094-221`, qui passait par exactement le même chemin
    de code (même classe de bug partagé que "buff" — un fix touchant un point de
    branchement commun profite à toutes les cartes qui y passent, pas seulement la
    carte ciblée).
  - **`sfd-072-221` (Dropboarder)** — "if you control two or more gear, ready me."
    `TargetPhraseParser` ne reconnaissait que la forme numérique "N+" (schéma 2.65)
    pour `determiner='at_least'`, jamais la forme en toutes lettres "N or more" — nouvelle
    branche acceptant les deux formes (chiffre OU `NUMBER_WORDS`) suivies de "or more".
    **Bonus gratuit** : a aussi résolu `sfd-176-221` (Xin Zhao, Vigilant — "two or more
    other units in your base"), qui a en plus révélé un sous-bug distinct (l'exclusion
    "other" après un déterminant `at_least` n'était jamais vérifiée, contrairement à
    `up_to`/`all` qui l'étaient déjà) — corrigé dans la même passe.
  - **Diff avant/après mesuré après CHAQUE fix individuel** (pas seulement en fin de
    session) via `riftbound:ast:generate --show-diagnostics` (corpus entier) +
    `report-unresolved --limit=15` : zéro régression détectée à chaque étape. Compteur
    final : 796 → **817/952** (+21, dont 2 déjà en cours au début de session).
  - **Trois décisions de scope posées explicitement à l'utilisateur cette session**
    (`sfd-055-221`, `sfd-059-221`, `sfd-068-221`) — dans les 3 cas la réponse a été de
    construire plutôt que documenter, contrairement à la discipline par défaut
    "1-2 cartes isolées = documenter" des sessions précédentes. Une 4e proposition
    (généraliser le fix Predict/Reveal aux 30+ cartes touchées par le gap "top N
    cards", voir `sfd-018-221` ci-dessus) a reçu la réponse inverse : isoler, documenter,
    ne pas généraliser cette session.

- **Nouvelle session — suite du scope `sfd-*`/`unl-*` (817 → 825/952, schéma 2.73 →
  2.77).** Confirmé à nouveau explicitement par l'utilisateur en début de session
  ("continue avec sfd-078-221 en suivant l'ordre"). Cartes résolues dans l'ordre :
  - **`sfd-078-221` (Temporal Portal) + `unl-216-219` (The Academy)** — "Give the next
    spell you play this turn [Repeat] equal to its cost." / "give your next spell this
    turn [Repeat] equal to its base cost." Motif déjà repéré comme trou dans le
    `$comment` d'`AdditionalCostAbilityNode` depuis la session où ce nœud a été
    construit ("~4 corpus cards", "GRANTED via a modifier rather than printed"). Trois
    correctifs séparés : (1) `EffectWrapperParser::parseDelayedEffect()` accepte
    désormais un "Give" en tête (jamais géré, la branche "Give <target> <grant>"
    échouait avant même d'atteindre ce code puisque `TargetPhraseParser` n'a aucune
    grammaire "the next X you play this turn") ; (2) la même méthode accepte "your
    next TYPE" en plus de "the next TYPE", et rend "you play" OPTIONNEL (unl-216-219 ne
    l'a pas du tout) ; (3) nouveau `ModifierEffectNode.grantedCost` (schéma 2.74) —
    Repeat/Accelerate déclarent un paramètre "cost" dans `KeywordDictionary.json`, pas
    "number" comme Shield/Deflect/Predict, donc `amount` (un `ValueNode` numérique) ne
    convient pas ; "equal to its cost" devient une référence EN BLOC (`ReferenceNode`,
    pas un `ResourceCostNode` décomposé) vers l'objet dont le coût est copié, car le
    DOMAINE du coût de la carte pas encore jouée est inconnu au moment du parsing.
    Nouvelle méthode `ModifierGrantParser::matchEqualToItsCost()`. "base" canonicalise
    en Zone ('base', le terrain) — collision positionnelle résolue en ne vérifiant ce
    mot qu'immédiatement avant le mot littéral "cost".
  - **`sfd-081-221` (Card Sharp)** — "you and each opponent may play a Gold gear token
    exhausted. For each opponent who did, you play a Gold gear token exhausted."
    Confirmé explicitement par l'utilisateur avant de construire. Nouveau
    `EachPlayerOptionalActionNode` (schéma 2.75) — distinct de `ChooseOptionEffectNode`
    (choix entre options NOMMÉES comme "Cards or Runes") car "may X" n'a aucune option
    nommée, juste accepter/décliner, effectué indépendamment par chaque joueur nommé
    par `chooser` (`role='each_player'` ici). Réutilise `ForEachChoiceEffectNode`
    (`matchingOption='did'`, une valeur sentinelle fixe plutôt qu'un nom d'option
    imprimé) pour compter/itérer les joueurs ayant accepté — pas de nouveau mécanisme
    de comptage. Nouvelle méthode
    `SequenceEffectParser::tryParseEachPlayerOptionalThenForEachWhoDid()`.
  - **`sfd-088-221`/`sfd-088a-221` (Renata Glasc, Mastermind)** — "Use my abilities
    only while I'm at a battlefield." La MÊME restriction rule 377.2.b que "Use this
    ability only while..." (déjà câblée comme étape finale À L'INTÉRIEUR d'un
    `ActivatedAbilityNode` précis), mais ici une phrase autonome restreignant TOUTES
    les habilités de la carte à la fois. Nouveau `PermissionId 'activate_my_abilities'`
    (schéma 2.76), squelette exact dans `StaticAbilityParser`.
  - **`sfd-096-221` (Laurent Bladekeeper) + `sfd-138-221` (Windsinger)** — "Ganking (I
    can move...)" / "Hidden (Hide now...)" IMPRIMÉS SANS CROCHETS dans la donnée
    source (vérifié jusque dans `cards.json` brut ET le `richText`/`accessibilityText`
    d'origine — un vrai défaut de donnée, pas un bug de normalisation de ce projet).
    Seulement 2 cartes sur tout le corpus affectées (recherché systématiquement).
    Plutôt que documenter comme trou de données et abandonner, nouveau chemin dans
    `AbilitySegmenter` reconnaissant un mot-clé NU (sans crochets) quand (a) c'est
    l'unique contenu de la ligne après le retrait du rappel entre parenthèses ET (b)
    `KeywordDictionary.isKnownKeywordId()` le confirme — pas une supposition sur du
    texte libre : les DEUX conditions (forme + dictionnaire fermé) doivent tenir, donc
    aucune phrase ordinaire commençant par un mot qui ressemble à un mot-clé ne peut
    déclencher ceci par accident. `AbilitySegmenter` est une classe FONDAMENTALE (stage
    1, traverse chaque carte) — diff avant/après tout le corpus vérifié malgré
    l'absence de test dédié (`AbilitySegmenterTest` mentionné dans son propre docblock
    n'existe pas dans ce repo).
  - **`sfd-112-221` (Kato the Arm)** — "give a friendly unit my keywords and +Might
    equal to my Might this turn." Confirmé explicitement par l'utilisateur avant de
    construire. Nouveau `copyScope='keywords_only'` (schéma 2.77, troisième valeur
    sœur de `text_only` ajouté pour Svellsongur) + nouvelle méthode
    `ModifierGrantParser::tryParseMyKeywordsAndMightGrant()` reconnaissant le squelette
    exact "my keywords and might equal to my might" et construisant DEUX
    `ModifierEffectNode` (copie des mots-clés + gain de Might dynamique via
    `StatRefValueNode`) plutôt qu'un mécanisme de don composé générique.
  - **Diff avant/après mesuré après CHAQUE fix** (comme la session précédente) : zéro
    régression à chaque étape, y compris pour les deux changements touchant des classes
    partagées/fondamentales (`AbilitySegmenter`, `TargetPhraseParser` déjà touché à la
    session précédente). Compteur final : 817 → **825/952** (+8).
  - **Un trou silencieux annexe repéré en cours de route, non corrigé** :
    `sfd-138-221` (Windsinger) — "return another unit at a battlefield with 3 Might or
    less to its owner's hand" perd "with 3 Might or less" (une comparaison de stat sur
    le filtre de cible, `SelectorFilterNode.statComparisons` existe déjà mais n'est
    câblé nulle part) dans `_unparsedContext` SANS lever de diagnostic — la carte
    compte quand même comme "résolue" (0 diagnostic) avant et après ce fix, donc hors
    du périmètre direct de cette session ; documenté en §8.
  - **Correction de communication** : les questions posées à l'utilisateur via
    `AskUserQuestion` doivent être phrasées ENTIÈREMENT en français (citations
    littérales du texte anglais des cartes exceptées) — une première formulation
    mélangeait du français et de l'anglais, corrigée immédiatement par l'utilisateur.
    Sauvegardé en mémoire persistante pour les sessions futures.

- **Suite immédiate de la même session — 825 → 831/952, schéma 2.77 → 2.80.**
  - **`sfd-141-221`/`sfd-141a-221` (Irelia, Graceful)** — "Your spells that choose me
    cost [Energy]1 or [Rainbow] less." Deux ajouts : (1) `NamedConditionId 'targets_me'`
    (schéma 2.78, rule 355.10 — "choose" est le verbe formel du jeu pour le ciblage),
    câblé comme qualificatif de filtre "that chosen me" dans `TargetPhraseParser`
    (piège découvert en testant : "choose" canonicalise en 'chosen', pas 'choose' —
    vérifié contre le tokenizer réel, pas supposé) ; (2) `CostModifierNode.
    reductionIsChoice` (schéma 2.78) — "or" entre deux symboles de coût signifie une
    réduction ALTERNATIVE (le payeur choisit laquelle appliquer), pas cumulée comme
    Master Yi's "and" — `DynamicCostReductionParser`'s boucle de scan de symboles
    étendue pour accepter "or" entre deux Symbols en plus d'une suite consécutive.
    `StaticAbilityParser` route désormais vers `appliesTo='matching_play_cost'` quand
    le sujet du "cost(s) X less" n'est pas un pronom self (`$subjectMatch['target']
    ['reference'] === null`), pas seulement via la forme "X costs are reduced by Y"
    déjà câblée.
  - **`sfd-149-221`/`sfd-149a-221` (Ezreal, Prodigy)** — "Optional additional costs you
    pay cost [Energy]1 or [Rainbow] less." Nouveau `appliesTo='optional_additional_costs_paid'`
    (schéma 2.79, rule 356.2.b) — réduction universelle de TOUT coût additionnel
    optionnel payé par le contrôleur, sans filtre de type de carte du tout (contrairement
    à `matching_play_cost`). Squelette exact dans `StaticAbilityParser`, délègue
    directement à `costReductionParser` pour la partie "cost X or Y less" déjà
    réutilisable depuis le fix Irelia.
  - **Bug silencieux corpus-wide corrigé au passage** : `ModifierGrantParser::
    tryParseArithmetic` n'avait AUCUNE notion d'une continuation "and KEYWORD" après un
    gain de Might (seulement "to a minimum/maximum of..."/"for each...") — "I have +2
    Might and [Ganking]" perdait silencieusement le don du mot-clé, SANS diagnostic, sur
    **5 cartes** dont 3 déjà comptées "résolues" avant ce fix (`unl-075-219`,
    `unl-047-219`, `unl-108-219` — découvert en creusant `sfd-143-221`/`sfd-143a-221`
    qui présentaient le même motif). Corrigé en détectant "and KEYWORD_CONNU" en fin de
    tokens AVANT d'appeler `tryParseArithmetic`, et en construisant les deux
    `ModifierEffectNode` (arithmétique + `grant_keyword`) séparément plutôt que
    d'essayer de faire gérer les deux formes par une seule méthode.
  - **`sfd-143-221`/`sfd-143a-221` (Sivir, Mercenary)** — "If you've spent at least
    [Rainbow][Rainbow] this turn, I have +2 Might and [Ganking]." Confirmé
    explicitement par l'utilisateur avant de construire. Nouveau `ResourceSpentValueNode`
    (schéma 2.80) — un TOTAL CUMULATIF d'une ressource dépensée ce tour (compte le
    nombre de symboles Rainbow consécutifs après "at least", pas un seul token
    numérique), distinct d'`EventCountValueNode` (compte des ÉVÉNEMENTS discrets, pas
    un montant de ressource) et de `StatRefValueNode` (lit une valeur ACTUELLE, pas un
    cumul par tour). "spent" canonicalise en 'lose' (même alias que "spend a buff"
    déjà noté pour The Boss, vérifié à nouveau contre le tokenizer réel).
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur final de cette session complète : 796 → **831/952** (+35, sur les deux
    tours de travail cumulés).

- **Nouvelle session — suite du scope `sfd-*`/`unl-*` (831 → 851/952, schéma 2.80 →
  2.85).** En arrivant, `sfd-146-221` (Vex, Cheerless) et son bump 2.81/2.82
  (`is_in_combat`, `CostModifierNode.direction`) étaient déjà résolus dans l'arbre de
  travail mais NON committés et non journalisés ici — travail conservé tel quel, pas
  re-vérifié en détail (juste confirmé par `report-unresolved` que `sfd-146-221` ne
  réapparaissait plus). Cartes résolues ensuite, dans l'ordre du rapport :
  - **`sfd-173-221`/`sfd-239-221`/`sfd-239-star-221` (Soraka, Wanderer)** — "If another
    unit you control here would die, if it has less Might than me, instead heal it,
    exhaust it, and recall it." Le pattern `repl_instead_event_effect` (forme "If
    <subject> would <event>, instead <effect>") était documenté comme NON géré depuis
    la création de `ReplacementAbilityParser`. Nouvelle méthode
    `tryParseWouldDieConditionalInsteadHealExhaustRecall()` (skeleton EXACT, comme
    `tryParseBuffedWouldDieCostGatedRecall`/The Boss avant elle) — réutilise le même
    encodage `StaticAbilityNode` + `WouldInsteadEffectNode` plutôt que
    `ReplacementAbilityNode` (l'enum `EventId` de `TriggerNode` n'a pas d'événement
    "mourrait" hypothétique, seulement des événements RÉELLEMENT survenus). Nouveau
    `WouldInsteadEffectNode.condition` (schéma 2.83, requis, nullable) — le nœud n'avait
    aucune place pour un qualificatif embarqué avant ; les 2 sites de construction
    existants (The Boss ici, et `EffectWrapperParser::parseWouldInsteadEffect` pour "The
    next time... would...") mis à jour avec `condition: null`.
  - **`sfd-175-221` (Undertitan)** — "As I'm revealed from your deck, [Add] Energy2."
    Rule 709... pardon, rule 424.1.a.1 : "the act of being Revealed" est référençable
    par une carte elle-même. `AbilityShapeClassifier` routait tout "As X," vers Static
    (branche déjà existante pour "While/As <condition>, <replacement>"/conditions
    passives) — nouvelle branche EXACTE (`as i'm reveal from your main deck`) routant
    vers Triggered à la place, puisque c'est un événement discret, pas une condition
    continue. `TriggerClauseParser::tryParseRevealedFromDeckTrigger()` (même patron que
    `tryParseSeenWhileLookingTrigger`, juste amorcé par "As" au lieu de "When") construit
    `events: ['reveal']`, `reference: {role: self}`. "from your deck" consommé sans
    représentation dédiée (même convention que "here").
  - **`sfd-180-221`/`sfd-180a-221` (Fiora, Worthy) + `sfd-205-221`/`sfd-251-221` (Grand
    Duelist)** — "When a unit you control becomes [Mighty], ..." Rule 709 définit
    formellement "becomes Mighty" comme la transition Might <5 → Might ≥5, un événement
    NOMMÉ par la règle elle-même, distinct du prédicat continu `is_mighty` (rule 706).
    Nouveau `EventId 'became_mighty'` (schéma 2.84) + entrée `TriggerVerbMap::PHRASES`
    (`'become mighty' => ['became_mighty']`) — 4 cartes résolues d'un coup (2 texte
    partagés en double-print).
  - **`sfd-184-221` (Relentless Pursuit)** — "Move a friendly unit. You may attach an
    Equipment with the same controller to it. This turn, that unit has "When I conquer,
    you may move me to my base."" Trois correctifs distincts :
    1. **Nouveau mécanisme "grant d'une habileté Triggered complète mi-effet"** — le
       mécanisme `grant_ability` existant (schéma, `StaticAbilityParser`) ne gérait que
       le cas Activated (COÛT:EFFET, un deux-points comme marqueur). Nouvelle méthode
       `EffectWrapperParser::tryParseGrantedTriggeredAbility()`, appelée en tout premier
       dès que le premier mot non-ponctuation vaut "have" (jamais atteint autrement à ce
       niveau) — reconstruit un vrai `TriggeredAbilityNode` en réutilisant
       `TriggerClauseParser` + son propre `parse()` récursivement, exactement les deux
       mêmes briques qu'`AstAssembler` utilise pour une habileté Triggered top-level.
       Nouvelle méthode publique `TriggerClauseParser::parseInline()` — nécessaire car
       `SequenceEffectParser::parseWithPossiblePronounSubject()` (le chemin emprunté ici,
       sujet pronom "that unit") strip TOUTE la ponctuation AVANT d'appeler
       `EffectWrapperParser::parse()`, contrairement à l'appelant top-level
       d'`AstAssembler` qui passe des tokens ponctués intacts — la virgule attendue par
       `parse()` pour séparer trigger/effet n'existe donc plus à ce niveau ;
       `parseInline()` retrouve la même frontière via le nombre de mots consommés par
       sujet+verbe plutôt que via une virgule.
    2. **"that unit" comme sujet d'effet** — `EffectSubjectParser` ne reconnaissait
       "that PLAYER" que pour un joueur, jamais "that OBJECT-TYPE" pour un objet lié
       (21 cartes du corpus utilisent cette forme). Nouvelle branche
       `role: 'target_binding'`, symétrique à "it"/"them".
    3. **Bug silencieux corpus-wide `move ... to <zone>`** : `ActionEffectParser` ne
       capturait JAMAIS de destination pour l'effet `move` (le bloc `fromZone`/`toZone`
       n'était câblé que pour `play`/`return`) — 18 cartes du corpus perdaient
       silencieusement "to (my/your/its/their) base/hand/..." dans `_unparsedContext`
       SANS diagnostic. `move` ajouté au même bloc, + gestion des déterminants
       "my/your/its/their" (absents de `ZONE_TRAILER_DETERMINERS`, qui ne couvre que
       "your/the/a/an/any/that/their" au sens ZONE, pas OWNER) : "my"/"your" →
       `owner: {role: controller}` (le contrôleur de l'HABILETÉ, pas de l'objet déplacé —
       confirmé par sfd-109-221 "move an enemy gear to YOUR base") ; "its"/"their" →
       `owner: {role: controller_of_binding}` sur la cible déplacée elle-même (bindingId
       assigné à la demande, même patron que la branche `return`'s owner's-hand
       existante).
  - **`sfd-189-221`/`sfd-244-221` (Fire Below the Mountain)** — "Use only to play gear or
    use gear abilities." Extension du mécanisme `UseRestrictionNode` existant (schéma
    2.59) : nouveau `action: 'activate_ability'` dans `purposes[]` (schéma 2.85) en plus
    de `'play'` — cette carte a DEUX purposes à la fois plutôt qu'un seul. Nouvelle
    branche dans `AstAssembler::extractUseRestriction()`, vérifiée AVANT la branche
    simple à 4 mots (aucune collision : tailles de tableau différentes).
  - **Diff avant/après mesuré après CHAQUE fix** (corpus complet, `--show-diagnostics`
    sans `--card-id` + `report-unresolved --format=json --limit=1000`) : zéro
    régression à chaque étape, uniquement les fichiers ciblés disparaissent du rapport.
    Compteur : 831 → **851/952** (dont sfd-146-221 déjà résolu en arrivant, non recompté
    ici).

- **Suite immédiate de la même session — 851 → 856/952, schéma 2.85 → 2.88.**
  - **`sfd-197-221`/`sfd-247-221` (Emperor of the Sands)** — "Your Sand Soldiers have
    [Weaponmaster]." / "Sand Soldiers you play have [Weaponmaster]." + "Use only if
    you've played an Equipment this turn." Quatre correctifs distincts, tous des trous
    de dictionnaire/grammaire plutôt que des cas particuliers : (1) tag `"Sand Soldier"`
    manquant dans `TagDictionary.json` (le token créé par la MÊME carte utilisait déjà ce
    nom, juste jamais enregistré comme tag filtrable) ; (2) le lookup de tag à DEUX MOTS
    ne gérait pas le pluriel du second mot ("Soldiers" vs "Soldier" enregistré) —
    corrigé dans `TargetPhraseParser` avec un rtrim symétrique au cas un-mot déjà
    existant ; (3) nouveau branchement pour un sujet TAG NU sans déterminant du tout
    ("Sand Soldiers you play have...", jamais géré — seul le cas bare OBJECT_TYPE_WORDS
    l'était) ; (4) `you play` ajouté comme qualificatif contrôleur-impliquant, symétrique
    à `you control` déjà câblé. Nouveau `UseRestrictionNode.condition` (schéma 2.86,
    optionnel) réutilisant `EventOccurredConditionNode` (déjà construit pour "if a unit
    has died this turn", jamais branché depuis `AstAssembler::extractUseRestriction`) —
    seul le squelette "you've played a/an TYPE this turn" est reconnu ; "Equipment" est
    codé en dur comme TAG (pas de lookup de tag disponible dans `AstAssembler`).
  - **`sfd-209-221` (Forgotten Monument)** — "Players can't score here until their third
    turn." Nouveau sujet bare "Players"/"player" dans `TargetPhraseParser` (retour
    anticipé vers `role: 'each_player'`, aucun filtre à construire pour un sujet
    JOUEUR). Nouveau `PermissionId 'score'` (schéma 2.87, rule 462/463 — l'action
    Scoring nue, distincte de `score_points` déjà existant qui exige le mot "points"
    après). **Piège évité** : le match de `PermissionModifierParser` est un match de
    PRÉFIXE (`array_slice($words,0,$n)===$phrase`) — matcher juste "score" et retourner
    `duration: permanent` aurait SILENCIEUSEMENT perdu "until their third turn" (une
    vraie carte "peut ne jamais scorer" transformée en "ne peut jamais scorer, point
    final" — bien pire que la classe habituelle de perte "location qualifier"). Nouveau
    `DurationNode.kind = 'until_turn'` + champ `ordinal` (schéma 2.88) construit
    explicitement pour ce trailer plutôt que de laisser `duration` par défaut à
    `permanent`.
  - **`sfd-207-221` (Emperor's Dais)** — "When you conquer here, you may pay [E]1 and
    return a unit you control here to its owner's hand. If you do, play a 2 Might Sand
    Soldier unit token here." `RecallCostNode` existait déjà dans le schéma (construit
    pour Legion Quartermaster sfd-044-221) mais explicitement PAS câblé dans
    `CostClauseParser` partagé — son propre `$comment` avertit qu'un branchement
    généraliste de "return"/"recall" comme verbe de coût CASSE le motif bien plus
    fréquent "Return it to its owner's hand instead of..." (une phrase d'EFFET normale,
    pas un coût), régression mesurée +24 à l'époque. Câblé ici de façon volontairement
    ÉTROITE : uniquement à l'intérieur de la branche déjà gardée "SYMBOL suivi de 'and
    VERBE'" (la même qui gère déjà "pay [rune] and exhaust"), jamais dans
    l'aiguillage général des verbes de coût — donc aucun risque de raviver la
    régression déjà mesurée. Diff avant/après : zéro régression, y compris sur
    `sfd-044-221` lui-même (toujours identique, pas construit via ce chemin).
  - **Trou annexe repéré en creusant `sfd-044-221` (Legion Quartermaster), NON
    corrigé** : cette carte "résout" déjà avec 0 diagnostic, mais via une
    misclassification — "As an additional cost to play me, return a friendly gear to
    its owner's hand." (un coût PUR, sans conséquence séparée) produit un
    `StaticAbilityNode` dont le `modifier` est une simple `ActionEffectNode(return)`,
    au lieu d'un `AdditionalCostAbilityNode`. Schema-légal (l'union `EffectNode` de
    `StaticAbilityNode.modifier` inclut `ActionEffectNode`) mais sémantiquement FAUX —
    même classe "0 diagnostic mais faux" que d'habitude, découverte incidemment, pas
    dans le périmètre de ce fix ciblé sur `sfd-207-221`.
  - **Tag `"Gold"` ajouté à `TagDictionary.json`** (même trou que "Sand Soldier" —
    utilisé par le token créé, jamais enregistré) en creusant `sfd-201-221`/
    `sfd-249-221` (Chem-Baroness) : a débloqué le SUJET de la 2e habileté ("your Gold
    [ADD]...") mais PAS la carte entière — voir §8, nouveau concept "amplificateur de
    montant de ressource" non construit.
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur : 851 → **856/952**.
  - **Deux cartes de battlefield laissées de côté délibérément** (`sfd-211-221` Marai
    Spire — "friendly [Repeat] costs cost [E]1 less", réduction du coût additionnel du
    mot-clé Repeat, pas du coût de jeu d'une carte ; `sfd-213-221` Ornn's Forge — "the
    first friendly non-token gear played each turn costs [E]1 less", réduction limitée
    à la PREMIÈRE occurrence par tour) — chacune 1 seule carte du corpus, chacune un
    concept nouveau réel non trivial, non proposées explicitement à l'utilisateur cette
    fois (session déjà longue) ; documentées ci-dessous plutôt que construites, à
    reprendre en priorité si l'utilisateur confirme l'investissement.

- **Suite immédiate — 856 → 858/952, schéma 2.88 → 2.89, sur demande explicite de
  l'utilisateur ("continue sur sfd-199-221").**
  - **`sfd-199-221`/`sfd-248-221` (Prodigal Explorer)** — "Use only if you've chosen
    enemy units and/or gear twice this turn with spells or unit abilities." Le shape
    `UseRestrictionNode.condition` le plus complexe rencontré jusqu'ici — trois
    dimensions à la fois : (1) TYPE/CONTRÔLEUR de l'objet choisi ("enemy units and/or
    gear" → `filter.cardTypeIds=['unit','gear']`, lecture inclusive : l'un OU l'autre
    OU les deux suffisent, cohérente avec "and/or") ; (2) un COMPTE minimum plutôt
    qu'une simple existence ("twice" → nouveau champ `EventOccurredConditionNode.count`,
    schéma 2.89 — ce nœud ne représentait jusqu'ici que "au moins un", jamais un seuil
    explicite) ; (3) la SOURCE de l'événement plutôt que l'objet affecté ("with spells
    or unit abilities" → nouveau champ `EventOccurredConditionNode.sourceCardTypeIds`,
    schéma 2.89 — aucun champ existant ne représentait "quel TYPE d'objet a PROVOQUÉ
    l'événement", seulement "sur quel objet l'événement est arrivé"). Réutilise
    l'`EventId 'chosen'` déjà existant (rule 355.10) plutôt qu'un nouveau nœud dédié —
    les deux nouveaux champs sont optionnels/nullables, donc les 2 sites de
    construction préexistants (Spoils of War, Towering Pairofant) n'ont eu besoin que
    d'ajouter `count: null, sourceCardTypeIds: null` pour rester valides. Skeleton
    EXACT (même discipline que les autres cas à 1-2 cartes de cette session) — "and/or"
    se tokenise en DEUX tokens Connector séparés ("and" puis "or"), le "/" ne portant
    aucun token propre.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 856 → **858/952**.
  - **Suite immédiate, cartes `unl-*`** — **`unl-004-219`/`unl-089-219`/`unl-089a-219`
    (Prepared Neophyte, Jhin, Meticulous Killer)** : "If you've spent [E]4 or more TO
    PLAY A SPELL this turn, ..." Nouveau `ResourceSpentValueNode.activityCardTypeIds`
    (schéma 2.90) — le nœud (construit pour Sivir) ne comptait jusqu'ici qu'un total
    NON scopé ; ici la dépense doit spécifiquement avoir eu lieu EN JOUANT une carte du
    type donné. **`unl-005-219` (Revna the Lorekeeper) + 4 sœurs** : "When you play a
    spell, if you spent [E]4 or more, ..." — même comparaison mais SANS "this turn" ni
    clause d'activité, les deux étant déjà implicites du trigger "When you play a
    spell," englobant. Réutiliser `scope: 'this_turn'` (cumulatif) aurait été
    **sémantiquement faux** ici (un joueur ayant dépensé en dessous du seuil sur CETTE
    carte pourrait quand même satisfaire la condition via une dépense antérieure non
    liée le même tour) — nouveau `scope: 'triggering_play'` (schéma 2.91) au lieu de
    réutiliser l'existant. Seul `unl-005-219` entièrement résolu par ce fix ; les 4
    autres cartes partageant ce texte butent sur un SECOND problème distinct (voir §8 :
    `unl-211-219` a un classifieur cassé pour "While X, when Y," ; `unl-181/226/226-star
    -219` (Virtuoso) ont une seconde condition "if there are four spells banished with
    me" nécessitant un concept "Linked Abilities" (rule 393) non construit).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 858 → **862/952**.
  - **`unl-016-219` (Scorchclaw) / `unl-035-219` (Monch) — correctif de PRÉCISION,
    compteur inchangé.** "[Level 3][>] I have +1 Might and enter ready." /
    "...I cost [E]2 less and enter ready." `AbilityShapeClassifier` classifiait ces
    deux cartes en Replacement à tort : son scan "entered_board suivi de ready/exhaust"
    ne s'arrêtait qu'à la ponctuation, jamais à "and" — trouvait "enter ready" plus loin
    dans la phrase alors que le VRAI verbe de la phrase est "have"/"cost" (un grant
    Static composé, "and enter ready" n'étant que la SECONDE moitié). Corrigé (les DEUX
    boucles de scan du classifieur, la nue et celle après une condition "While/As/If"
    en tête) en arrêtant aussi sur "and" — vérifié : aucune carte du corpus n'a de
    SUJET multi-mots joint par "and" avant "enter ready" (seul le cas "compound
    predicate" existe). **Mais** une fois reclassifiées en Static, `ModifierGrantParser`
    et `DynamicCostReductionParser` acceptaient TOUS DEUX silencieusement le grant
    principal ("+1 Might" / "cost [E]2 less") en ignorant purement et simplement le
    "and enter ready" qui suivait (AUCUN diagnostic) — la carte serait passée de
    "honnêtement non résolue" à "faussement résolue", perdant l'info "entre en jeu prêt"
    sans laisser de trace. Les deux parseurs bloquent maintenant EXPLICITEMENT sur ce
    trailer précis (`return null`, retombe sur le chemin honnête `unresolved` avec le
    texte complet) plutôt que de le construire (aucun nœud du schéma ne représente
    "override continu de l'état d'entrée par défaut" — voir §8). **Piège découvert en
    testant** : un premier `return null` générique dans `DynamicCostReductionParser`
    ("si un reliquat quelconque existe, refuser") a régressé 6 cartes qui toléraient
    déjà un reliquat légitime non entièrement compris (Battering Ram, Master Yi
    Unstoppable...) — retiré, remplacé par un match EXACT du seul trailer visé.

- **RÉSOLU cette session — `unl-016-219` (Scorchclaw) / `unl-035-219` (Monch), sur
  demande explicite ("continue sur unl-016-219"). 881 → 883/952.** Le concept
  "override continu de l'état d'entrée par défaut" que le bail-out ci-dessus
  documentait comme absent du schéma a été construit, SANS ajouter de nouveau nœud :
  plutôt qu'un troisième schéma concept, le "and enter ready/exhausted" final devient
  un DEUXIÈME `AbilityNode` de niveau supérieur (`ReplacementAbilityNode`, la même
  forme que `ReplacementAbilityParser` construit déjà pour "I enter ready." en
  autonome), partageant la MÊME condition que la Static ability principale — une
  restructuration de `KeywordAbilityResolver`/`AstAssembler` plutôt qu'un nouveau
  concept de schéma, la seconde option que le gap documenté avait elle-même
  envisagée.
  - **`ModifierGrantParser::parse()`** : au lieu de `return null` sur le trailer "and
    enter ready/exhausted" (l'ancien bail-out), le détecte et le retire AVANT
    `tryParseArithmetic` (même mécanisme que le trailing "and KEYWORD" déjà existant
    pour "have +2 Might and [Ganking]"), puis ajoute une entrée marqueur
    `['kind' => 'entry_state', 'effectId' => ...]` en dernière position de la liste
    retournée au lieu d'un second `'modifier'`.
  - **`DynamicCostReductionParser::parse()`** : même principe côté "I cost X less" —
    au lieu de `return null`, retourne le `CostModifierNode` complet avec une clé
    interne `_companionEntryStateEffectId` (jamais exposée dans la sortie finale,
    retirée par l'appelant).
  - **`StaticAbilityParser`** : aux deux sites d'appel ("have" → `grantParser`, "cost
    X less" → `costReductionParser`), extrait le marqueur/la clé interne et l'expose
    comme `_companionReplacement` (`{effectId, target}`) sur le `StaticAbilityNode`
    retourné — toujours une clé interne, jamais un champ du schéma.
  - **`KeywordAbilityResolver::buildDependentStatic`** : pour le cas Level/Legion
    (Scorchclaw), le trailer "I have +1 Might and enter ready" n'a PAS de condition
    "if" à lui — la condition pertinente pour le companion Replacement est celle du
    Level/Legion lui-même (`$condition`, XP >= N), pas celle (absente) que
    `StaticAbilityParser::parse()` aurait résolue en interne. Récupère le résultat
    complet de `staticParser->parse()` (au lieu de n'en garder que `['modifier']`
    comme avant) pour faire suivre `_companionReplacement` jusqu'à l'appelant.
  - **`AstAssembler::assemble()`** : point d'expansion UNIQUE (les deux chemins,
    top-level via `buildStaticAbility` et Level/Legion via `KeywordAbilityResolver`,
    convergent ici) — après chaque `buildAbilityNode()`, si `_companionReplacement`
    est présent, retire la clé (jamais dans la sortie finale) et ajoute une SECONDE
    entrée à `$abilities` via la nouvelle méthode `buildEntryStateReplacement($condition,
    $target, $effectId)`, qui construit le `ReplacementAbilityNode` en réutilisant
    EXACTEMENT la même forme que `ReplacementAbilityParser` (watchedEvent sur
    `entered_board`, `filters=[$condition]`) — narrowé au cas sujet=self uniquement
    (les deux cartes du corpus sont "I have.../I cost...", pas de sujet filtré non-self
    évidencé).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 881 → **883/952**.

- **RÉSOLU cette session — `unl-020-219` (Dancing Grenade), sur demande explicite
  ("continue sur unl-020-219"). 883 → 884/952.** "Deal 2 to a unit. Its controller
  may play this spell again for [Rainbow]. If they do, this deals 1 additional Bonus
  Damage for each time this spell has dealt damage this turn." Deux sous-problèmes
  distincts, tous les deux résolus SANS bump de `schemaVersion` (aucun nouveau nœud
  ni champ requis — seulement de nouveaux sites de construction PHP pour des concepts
  déjà dans le schéma) :
  - **"If THEY do,"** — `SequenceEffectParser::isIfYouDo()` (utilisée par le merge
    "you may X. If you do, Y." -> UN SEUL `cost_gated`) ne reconnaissait que le
    pronom "you" littéralement. Ici le coût optionnel est payé par "its controller"
    (le contrôleur de l'UNITÉ CIBLÉE, pas forcément le joueur qui contrôle le sort),
    d'où "If THEY do,". Mais la phrase 2 ("Its controller may play this spell again
    for [Rainbow].") était en fait DÉJÀ résolue à part entière comme un `cost_gated`
    complet et autonome (via `parseWithPossiblePronounSubject` ->
    `EffectWrapperParser::tryParsePlayForCost`, coût et effet dans LA MÊME phrase,
    ordre inversé — pas le merge "phrase 1 = coût, phrase 2 = effet" habituel). "If
    they do, <effet>" est donc une TROISIÈME phrase dont l'effet doit s'ajouter au
    'then' du `cost_gated` DÉJÀ construit (un second step, pas un nouveau step
    top-level 'conditional' avec `condition="they do"` — qui n'est de toute façon pas
    une vraie condition de règles, juste le vocabulaire interne de ce pipeline pour
    "le coût optionnel précédent a été payé"). Nouvelle méthode
    `isIfPronounDo()` (généralise `isIfYouDo` à "you"/"they"/"it") + nouveau bloc de
    fusion après `parseWithPossiblePronounSubject` dans la boucle principale : si le
    step qui vient d'être construit est déjà un `cost_gated` ET que la phrase
    suivante est "If <pronom> do,", son `then` devient un `sequence` des DEUX effets.
  - **"this deals 1 additional Bonus Damage for each time this spell has dealt
    damage this turn"** — un octroi Bonus Damage (rule 712-715) PONCTUEL sur un objet
    SPÉCIFIQUE ("this"), pas une grant Static continue (`BonusDamageModifierNode`,
    catégorie-large) : réutilise `ModifierEffectNode.attribute='bonus_damage'`, le
    MÊME mécanisme déjà câblé pour "The next spell you play this turn deals 1 Bonus
    Damage" (Ravenborn Tome), avec un montant DYNAMIQUE au lieu d'un nombre imprimé.
    "for each time X has dealt damage this turn" est un COMPTE D'ÉVÉNEMENTS
    (`EventCountValueNode`, `eventId='deal_damage'`), pas un compte d'objets
    (`isLeadingForEach`'s propre commentaire, écrit lors d'une session antérieure,
    avait déjà anticipé ce cas exact sans le construire). Le "this spell" interne
    compte les événements SOURCÉS PAR CETTE MÊME CARTE — `EventCountValueNode.of`
    (jusqu'ici documenté comme "le JOUEUR dont on compte les occurrences",
    role=controller pour Needlessly Large Yordle) accepte déjà `role='self'` SANS
    aucun changement de schéma (`ReferenceNode.role` l'a toujours inclus
    génériquement) — seulement une clarification du `$comment` pour documenter le
    double usage joueur/objet. Nouvelle méthode
    `tryParseDealsAdditionalBonusDamageForEachTime()` dans `EffectWrapperParser`,
    squelette EXACT (1 seule carte du corpus) — voit encore le "this" en tête (le
    seul branchement de cette classe où le pronom-sujet n'a PAS déjà été retiré par
    l'appelant : `EffectSubjectParser` ne reconnaît pas "this" comme sujet du tout,
    seulement "it"/"they"/"its X").
  - **Diff avant/après mesuré** : zéro régression. Compteur : 883 → **884/952**.

- **RÉSOLU cette session — `unl-051-219`/`unl-051a-219` (Ivern, Nurturer), sur demande
  explicite ("continue sur unl-051-219"). 884 → 887/952 (+3, `unl-192-219` Alpha
  Strike résolue en bonus par le même fix partagé).** "...Recycle the rest. Then if
  you revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit." Deux
  sous-problèmes, aucun bump de `schemaVersion` (nouveaux sites de construction PHP
  uniquement) :
  - **"if you revealed a Bird, Cat, Dog, or Poro,"** — nouveau branchement dans
    `InEffectConditionParser` : "you revealed X" -> `EventOccurredConditionNode`
    (`eventId='reveal'`, déjà dans `EventId` depuis Void Hatchling schéma 2.67),
    délègue le TAIL "a Bird, Cat, Dog, or Poro" directement à
    `TargetPhraseParser::parse()` — vérifié en isolation (script scratch instanciant
    la vraie classe) que cette liste de tags jointe par virgules/or SANS mot de type
    de carte trailing ("units") est déjà l'exemple ILLUSTRÉ dans le propre docblock
    de cette méthode, jamais construit avec ce genre d'exemple avant. `tags` en
    array = sémantique OR (même convention que `cardTypeIds`).
  - **"do this:" comme séparateur condition/effet** — `splitAtFirstComma` (utilisé
    par les deux branches `isEmbeddedIf`/`isLeadingForEach`) coupait à la PREMIÈRE
    virgule rencontrée, qui ici tombe À L'INTÉRIEUR de la liste de tags elle-même
    ("if you revealed a Bird," ',' Cat, Dog, or Poro, do this: ...") — tronquant la
    condition à "you revealed a Bird" et perdant ", Cat, Dog, or Poro" (silencieusement
    absorbé dans le 'then', qui devenait donc lui-même incompréhensible). Nouvelle
    méthode `splitAtDoThisOrFirstComma()` : cherche explicitement le triplet de tokens
    "do"/"this"/":" (vocabulaire PROPRE À CE PIPELINE pour introduire un effet, jamais
    une grammaire de règles) avant de retomber sur le comportement `splitAtFirstComma`
    d'origine si absent — partagée par les deux branches, ce qui a aussi débloqué
    `unl-192-219` (Alpha Strike : "for each unit this kills, do this: Gain 1 XP.")
    SANS action explicite dessus, en bonus, zéro régression mesurée.
  - **2 sous-problèmes SILENCIEUX restent sur `unl-051-219`/`unl-051a-219` malgré 0
    diagnostic** (sélection partitive "from among them" + complément "the rest") —
    voir §8, PAS corrigés cette session (n'ont jamais levé de diagnostic, donc hors
    du périmètre de ce fix ciblé).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 884 → **887/952**.

- **RÉSOLU cette session — `unl-073-219` (Deadly Flourish), sur demande explicite
  ("continue sur unl-073-219"). 887 → 888/952.** "Deal 3 to an enemy unit. When IT
  dies this turn, play a Gold gear token exhausted." Nouveau champ
  `DelayedEffectNode.boundTo` (schéma 2.101, `filter` élargi en nullable en
  contrepartie — exactement un des deux non-null). Tous les `DelayedEffectNode`
  précédents (Ravenborn Tome, Sun Disc, Temporal Portal, Confront, Imperial Decree)
  regardent une CATÉGORIE de futurs objets via `filter` (aucun objet concret n'existe
  encore au moment de la résolution — "the next spell you play this turn"). Ici "it"
  réfère au MÊME objet déjà ciblé par un step antérieur du même effet (l'unité qui
  vient de subir les dégâts) — un `filter` aurait été sémantiquement FAUX (se
  déclencherait aussi si une AUTRE unité ennemie meurt ce tour pour une raison sans
  rapport, ce que "it" exclut explicitement). `boundTo` porte une référence
  `target_binding` DANGLING (`targetBindingId: null`) — pas besoin de câblage
  supplémentaire : la passe de post-traitement déjà existante de
  `SequenceEffectParser` (`fillDanglingTargetBindings`, qui résout déjà "it"/"its"
  ailleurs) parcourt tout l'arbre construit RÉCURSIVEMENT et l'a comblée
  automatiquement en `binding_1`, vérifié dans le JSON généré. Nouvelle méthode
  `parseWhenBoundDiesDelayedEffect()` dans `EffectWrapperParser`, essayée AVANT les
  deux branches sœurs déjà existantes (`parseWhenTakesDamageDelayedEffect`/
  `parseWhenPlayedDelayedEffect`) pour que "it"/"that" comme sujet nu (pas un mot de
  type filtrable) ne tombe pas dedans et échoue. Squelette EXACT, narrowé à l'événement
  "dies" uniquement (1 seule carte du corpus avec ce motif "when it/that <event> this
  turn"). Les 4 sites de construction PHP préexistants de `DelayedEffectNode` mis à
  jour avec `boundTo: null` (nouveau champ requis).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 887 → **888/952**.

  - **`unl-018-219` (Yeti Brawler) + `unl-187-219`/`unl-229-219`/`unl-229-star-219`
    (Piltover Enforcer) + `unl-217-219` (Trapping Grounds)** — "if you assigned 3 or
    more excess damage" SANS "to <cible>" du tout. `ExcessDamageValueNode.to` élargi en
    nullable (schéma 2.92) — c'est en fait la forme MAJORITAIRE du corpus (5 cartes sur
    6), Tryndamere ("to enemy units") étant l'unique carte à nommer une cible. 5 cartes
    résolues d'un coup.
  - **`unl-037-219` (Shadow Watcher)** — "If a friendly unit died DURING YOUR BEGINNING
    PHASE this turn, I enter ready." Nouveau champ `EventOccurredConditionNode.phase`
    (schéma 2.93, vocabulaire fermé à 3 valeurs `beginning`/`awaken`/`draw`, réutilisant
    le même mapping que `PhaseTriggerParser::PHASE_EVENT_MAP` sans le partager
    directement — celui-ci est privé et clé sur des EventId, pas sur cet enum `phase`).
    `unl-174-219` (Shard of Undoing, trou déjà documenté depuis une session antérieure)
    a besoin du MÊME concept mais sur `OrdinalOccurrenceConditionNode` (un filtre de
    trigger, pas une condition embarquée) — pas câblé là, voir §8.
  - **`unl-020-219` (Dancing Grenade), sur demande explicite ("continue sur
    unl-020-219") — AMÉLIORÉE mais toujours non résolue, 2 des 3 sous-problèmes
    corrigés.** "Deal 2 to a unit. Its controller may play this spell again for
    [Rainbow]. If they do, this deals 1 additional Bonus Damage for each time this
    spell has dealt damage this turn."
    1. **"Its controller may play this spell again for [Rainbow]"** résolu :
       `EffectWrapperParser::tryParsePlayForCost()` (déjà construit pour "you may play
       me for Rainbow", Nocturne) élargi pour accepter "play this spell again for
       SYMBOL" en plus de "play me for SYMBOL" (même lecture self, juste épelée
       différemment).
    2. **"Its controller" comme ACTEUR (pas le contrôleur par défaut)** résolu : (a)
       `SequenceEffectParser::parseWithPossiblePronounSubject()` propageait déjà le
       sujet-pronom stripé vers `ActionEffectNode.source` pour un effet `action`/
       `modifier` nu, mais PAS pour un effet enveloppé `optional`/`cost_gated` (trou
       documenté explicitement dans son propre commentaire) — élargi pour les DEUX
       formes d'enveloppe. (b) `SequenceEffectParser::fillDanglingTargetBindings()` ne
       remplissait que le rôle `target_binding`, jamais `controller_of_binding`/
       `owner_of_binding` (qui partagent exactement la même forme `role`+
       `targetBindingId` par la propre description de `ReferenceNode`) — élargi aux
       trois rôles. Résultat : `source: {role: controller_of_binding, targetBindingId:
       binding_1}` correctement lié à la cible de "Deal 2 to a unit" du step 1.
       **Bonus découvert en vérifiant l'absence de régression** : 2 autres cartes déjà
       "résolues" (`ogn-213-298`, `sfd-005-221`) avaient aussi un `targetBindingId`
       DANGLANT sur ce même rôle, maintenant correctement rempli — même classe
       silencieuse que d'habitude, corrigée en passant par le même fix générique.
    3. **"If they do, this deals 1 additional Bonus Damage for each time this spell
       has dealt damage this turn" — NON résolu, laissé délibérément.** Vérifié contre
       le rulebook (rule 713 : "Bonus Damage is an intrinsic property that can be
       GRANTED TO Deal actions" — ce n'est jamais une action autonome, toujours un
       amendement d'un Deal EN COURS). "if they do" ici signifie "si la RELECTURE du
       sort a eu lieu", et le Bonus Damage s'applique à l'action Deal 2 REJOUÉE par
       cette relecture — un amendement récursif à une ré-exécution du sort lui-même,
       que l'architecture actuelle (séquence linéaire d'étapes) ne peut pas exprimer
       sans un vrai nouveau concept de "rattachement à l'instance Deal en cours de
       relecture". Bâtir une approximation (une action `deal_damage` autonome) aurait
       été un GUESS non conforme à la règle citée — délibérément non fait plutôt que
       deviner. `EventCountValueNode(eventId='deal_damage', of={role:'self'},
       scope='this_turn')` couvrirait bien le compte auto-référentiel SI le mécanisme
       de rattachement existait — la seule pièce manquante est ce rattachement.
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur : 862 → **868/952** (unl-020-219 non comptée, reste non résolue).

- **Suite immédiate, sur demande explicite ("continue sur unl-042-219" puis
  suivantes) — 868 → 871/952, schéma 2.93 → 2.94.**
  - **`unl-042-219` (Back Off)** — "If you played this from your hand, draw 1." La
    forme POSITIVE du `NamedConditionId 'was_played_from_hand'` déjà construit (schéma
    2.69, Rek'Sai Breacher) pour sa lecture NÉGATIVE ("played from anywhere OTHER THAN
    a player's hand" via `lacksNamedConditions`) — aucun nouveau schéma nécessaire,
    juste un second site de construction dans `InEffectConditionParser` pour la forme
    positive nue sur soi-même.
  - **`unl-049-219` (Honeyfruit)** — "[Level 6][>] [Reaction] :rb_exhaust:: [Add]
    [E]1[Rainbow]. (Use this ability only while you have 6+ XP.)" Le "cas bizarre du
    corpus" explicitement flaggé comme non géré depuis la construction de
    `KeywordAbilityResolver::buildDependentStatic` : un trailer Level/Legion de FORME
    ACTIVATED (colon cost:effect), que `StaticAbilityNode.modifier` ne peut pas
    représenter du tout (son union n'a pas de variante Activated). Le texte de rappel
    donne lui-même la bonne représentation, quasiment mot pour mot : rule 377.2.b cite
    littéralement "Use this ability only while I'm at a battlefield" comme exemple
    canonique — nouveau `KeywordAbilityResolver::buildDependentAbility()` : essaie
    D'ABORD de construire un `ActivatedAbilityNode` top-level (pas un wrapper Static)
    avec `useRestriction.condition` = la comparaison XP du Level (réutilise
    `UseRestrictionNode.condition`, schéma 2.86), retombe sur `buildDependentStatic`
    sinon.
  - **`unl-050-219` (Iascylla) + `unl-087-219`/`unl-087a-219` (Blue Sentinel)** —
    "When I hold, at the start of your next Main Phase, you may move an enemy unit to
    this battlefield." / "When I hold, [Add] Rainbow at the start of your next Main
    Phase." Rule 390.2 (Delayed Triggers, "recognized by describing a specific time of
    the turn") : un trigger dont la RÉSOLUTION crée un second trigger différé. Nouveau
    `EventId 'main_phase_started'` (schéma 2.94, 4e phase jamais évidencée dans
    `PhaseTriggerParser::PHASE_EVENT_MAP` jusqu'ici) + support de "next" dans
    `PhaseTriggerParser` (consommé sans filtre, contrairement à "first" qui a besoin
    d'un `OrdinalOccurrenceConditionNode(this_game)` — "next" est déjà intrinsèquement
    un coup unique du simple fait d'être un trigger IMBRIQUÉ créé par la résolution
    d'un autre). DEUX formes de phrase distinctes selon où tombe la clause temporelle :
    (1) EN TÊTE ("at the start of..., EFFECT" — Iascylla) — nouvelle branche dans
    `AstAssembler::buildTriggeredAbility` déléguant directement à
    `PhaseTriggerParser::parse()`, réutilisant le même mécanisme d'imbrication que
    `KeywordAbilityResolver::buildNestedTriggered` pour les trailers Legion/Level ; (2)
    EN QUEUE, SANS VIRGULE ("EFFECT at the start of..." — Blue Sentinel, "[Add] Rainbow
    at the start of...") — nouvelle branche séparée scannant un token Duration n'importe
    où dans les tokens d'effet, découpant en tête+queue, et injectant une virgule
    SYNTHÉTIQUE avant d'appeler `PhaseTriggerParser::parse()` sur la queue (qui exige
    toujours une virgule pour séparer clause/effet), puis réinjectant la tête comme
    l'effet réel du trigger imbriqué. **`unl-087-219`/`unl-087a-219` comptaient déjà
    "résolues" (0 diagnostic) AVANT ce fix** — "at the start of your next Main Phase"
    silencieusement perdu dans `_unparsedContext`, rendant un effet DIFFÉRÉ
    indiscernable d'un effet IMMÉDIAT (même classe "0 diagnostic mais faux" que
    d'habitude) ; corrigé au passage sans changer le compteur de diagnostics de ces
    deux cartes précises.
  - **Bonus trouvé en creusant Iascylla** : `effectId='move'` perdait aussi "to THIS
    battlefield" (déterminant "this" absent de `ZONE_TRAILER_DETERMINERS`, qui n'avait
    que your/the/a/an/any/that/their) — ajouté, avec une lecture self-référentielle
    (`location: {reference: {role: 'self'}}`) pour "this battlefield" spécifiquement,
    même idée que "here"/"there" ailleurs dans cette classe. A aussi amélioré (sans
    changer leur statut diagnostic) `sfd-177-221`/`sfd-177a-221` (Azir, Sovereign), qui
    partagent la même clause de destination mais ont un problème de cible séparé
    ("any number of your token units") non corrigé ici.
    - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
      Compteur : 868 → **871/952**.

- **`unl-051-219`/`unl-051a-219` (Ivern, Nurturer) — trou "Predict position" comblé sur
  confirmation EXPLICITE de l'utilisateur (question posée, réponse "construire
  maintenant" plutôt que documenter/traiter étroitement).** "When you play me or when
  I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among
  them and draw it. Recycle the rest. Then if you revealed a Bird, Cat, Dog, or Poro,
  do this: [Buff] a friendly unit."
  - **Le trou lui-même** : `ZoneRefNode` n'avait aucun concept de POSITION (top/bottom)
    dans une zone ordonnée (un deck) — "look at/reveal the top N cards of your Main
    Deck" perdait systématiquement cette info, un trou documenté depuis la session
    `sfd-018-221` (Void Hatchling) et grossièrement mesuré à 30+ cartes. Nouveau champ
    `ZoneRefNode.position` (`'top'|'bottom'`, schéma 2.95, 'bottom' spéculatif — jamais
    évidencé dans le corpus, ajouté pour éviter un second bump le jour où une carte
    "bottom" apparaît).
  - **Mécanisme déjà à moitié construit, jamais branché pour "look"** :
    `ActionEffectParser::tryParseRevealTop()` existait déjà (construit pour
    `effectId='reveal'`, ex. "Reveal the top 5 cards of your Main Deck") mais n'était
    JAMAIS appelé pour `effectId='predict'` (le verbe "look" canonicalise en 'predict',
    pas en 'reveal' — vérifié contre le tokenizer réel) — élargi pour couvrir les deux,
    plus la gestion du "at" que "look" a et que "reveal" n'a pas ("look AT the top..."
    vs "reveal the top...").
  - **Mesure de l'impact** : `grep` sur les fichiers déjà générés — **23 fichiers**
    contenant `zoneId=main_deck` ont maintenant `position:'top'` correctement posé
    (silencieusement corrigés, aucun ne change de statut diagnostic puisqu'ils
    comptaient déjà "résolus" avec 0 diagnostic malgré la perte). `sfd-018-221` (Void
    Hatchling, construction à la main dans `ReplacementAbilityParser` pour le motif
    "would reveal") mis à jour au passage pour la même cohérence.
  - **`unl-051-219`/`unl-051a-219` elles-mêmes restent NON résolues** — le step 1
    (`predict`, la cible "the top 3 cards") est maintenant correct, mais 3
    sous-problèmes RESTANTS sur cette carte précise n'ont pas été construits cette
    session (voir §8) : sélection PARTITIVE "a unit FROM AMONG THEM" (choisir un
    élément du groupe déjà lié `reveal_target_1`, un concept de binding jamais câblé
    ainsi nulle part dans ce pipeline), "recycle THE REST" (le complémentaire d'une
    sélection partitive — encore un concept absent), et la condition finale "if you
    revealed a Bird, Cat, Dog, or Poro, do this: [Buff]..." (vérifie le TAG de ce qui a
    été révélé au step précédent, plus le motif "do this:" comme séparateur
    cost-less). Compteur de diagnostics de la carte réduit (de ~4-5 à 2), mais toujours
    non comptée résolue.
  - **Diff avant/après mesuré sur tout le corpus** : zéro régression.

- **`unl-052-219` (Nami, Headstrong) — 871 → 872/952, sur demande explicite ("continue
  sur unl-052-219").** "When I hold, the next time you play a unit this turn, ready it
  and [Buff] it." Une DEUXIÈME forme de surface pour le `DelayedEffectNode` déjà
  construit ("the next TYPE you play this turn") : "the next TIME you play a TYPE this
  turn" — nouvelle branche dans `EffectWrapperParser::parseDelayedEffect()` reconnaissant
  ce squelette et retombant sur exactement le même `quantifier='first'` que la forme
  déjà câblée. `appliedEffect` ("ready it and [Buff] it") avait aussi besoin d'une
  nouvelle branche : deux VERBES D'ACTION NUS ("ready"/"buff", pas la forme replacement
  "enters ready" déjà gérée) joints par "and" — déléguée à `ActionEffectParser`
  directement pour chaque moitié (résout déjà le pronom "it" via
  `TargetPhraseParser::PRONOUNS`) plutôt que construite à la main, avec le
  `target.reference` de chaque action réécrit vers `event_param` après coup.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 871 → **872/952**.

- **`unl-053-219` (Scuttle Crab) — 872 → 873/952, sur demande explicite ("continue sur
  unl-053-219").** "[Deathknell][>] Choose an opponent. They reveal their hand. You can
  look at their facedown cards this turn. Gain 1 XP." Deux correctifs :
  1. **"They reveal THEIR HAND"** — `ActionEffectNode` n'avait aucune façon de
     représenter "révéler tout le contenu d'une ZONE" (contrairement à `target`, objet
     par objet) — nouvelle utilisation de `fromZone` (déjà existant pour play/return)
     pour `effectId='reveal'` avec `target=null`. Propriétaire de la zone laissé comme
     référence `target_binding` DANGLANTE (`targetBindingId: null`) plutôt que résolue
     à la main — le mécanisme de remplissage d'antécédent déjà existant dans
     `SequenceEffectParser` (qui remplit déjà `source` sur ce même nœud) la résout
     automatiquement vers le MÊME binding, sans logique nouvelle. **Bonus gratuit** :
     a aussi corrigé silencieusement 2 cartes déjà "résolues" (`ogn-192-298`
     Mindsplitter, `ogn-156-298` Sabotage) qui perdaient "their hand" de la même façon.
  2. **"You can look at their facedown cards this turn"** — nouveau
     `PermissionId 'look_at_facedown_cards'` (schéma 2.96, rule 128 Privacy) : "look"
     canonicalise en Action 'predict' (le même token que le processus Predict), mais
     ici c'est une permission temporaire de VOIR des cartes normalement illisibles, pas
     une résolution Predict — matché comme sa propre phrase fermée dans
     `PermissionModifierParser` pour ne pas confondre les deux lectures.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 872 → **873/952**.

- **`unl-056-219` (Yuumi, Magical Cat) — 873 → 874/952, sur demande explicite
  ("continue sur unl-056-219").** "When I attack or defend, give one of your OTHER
  units here +3 Might and [Tank] this turn." `TargetPhraseParser`'s "one of your..."
  branch (déjà construite) n'avait jamais de vérification "other" après "of your" —
  contrairement aux branches sœurs `all`/`up_to`/`at_least`, qui l'ont déjà (le même
  genre de trou trouvé et corrigé pour Xin Zhao, Vigilant plus tôt cette session).
  "other units" tombait alors sur la boucle de mots-type attendant directement un
  mot-type/tag et échouait entièrement. Nouvelle vérification symétrique, même
  discipline que les 3 autres.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 873 → **874/952**.

- **`unl-057-219` (Alpha Wildclaw) — 874 → 877/952, sur demande explicite ("continue sur
  unl-057-219"). Comble le trou `statComparisons` documenté depuis la session
  Windsinger.** "Your units here WITH LESS MIGHT THAN ME can't be chosen by enemy
  spells and abilities." `SelectorFilterNode.statComparisons` existait dans le schéma
  depuis plusieurs sessions mais n'était JAMAIS construit nulle part (aucun site de
  construction dans tout le PHP) — premier câblage réel dans `TargetPhraseParser`,
  juste avant le check existant "with KEYWORD" (les deux commencent par "with").
  Nouveau `ReferenceNode.role='filtered_object'` (schéma 2.97) : `statComparisons`
  vit À L'INTÉRIEUR du filtre qui décrit déjà l'objet candidat, donc son propre
  `ComparisonConditionNode.left` doit nommer CE MÊME candidat implicite — aucun rôle
  fixe existant ('self', 'controller'...) ne convenait, ni un binding (il n'y a
  toujours qu'un seul `filtered_object` en jeu à la fois, contrairement à
  `target_binding`). Deux formes reconnues : "with less/more Might THAN X" (X = "me"
  → self, ou "the chosen unit" → target_binding dangling, rempli par le mécanisme
  d'antécédent déjà existant) et "with N Might OR LESS/MORE" (seuil constant).
  - **Volume mesuré AVANT de construire** : 12 cartes du corpus au total pour les deux
    formes combinées (`unl-057-219`/`unl-105-219`/`unl-107-219`/`unl-060-219`/
    `unl-060a-219` pour "than X" ; `sfd-138-221` Windsinger/`unl-132-219`/`sfd-162-221`/
    `unl-140-219`/`ogn-169-298`/`sfd-158-221`/`unl-159-219` pour "N Might or less/more").
  - **10 des 11 autres cartes (hors unl-057-219 elle-même) comptaient déjà "résolues"
    AVANT ce fix** — silencieusement fausses (le qualificatif de comparaison perdu sans
    diagnostic), la même classe de bug que d'habitude ; seules `unl-057-219`,
    `unl-060-219`/`unl-060a-219` ont réellement changé de statut diagnostic (elles
    avaient un AUTRE problème en plus, désormais résolu aussi). `unl-140-219`
    (Conscription) reste non résolue pour une raison SÉPARÉE, sans rapport
    (structure de coût additionnel), non régressée par ce fix.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 874 → **877/952**.

- **Les 4 dernières cartes `sfd-*` non résolues (`sfd-201-221`/`sfd-249-221`,
  `sfd-211-221`, `sfd-213-221`) — 877 → 881/952, sur instruction explicite de
  l'utilisateur ("Il reste 4 cartes sfd non résolus, il faut suivre l'ordre fournis par
  la command resolve").** J'étais sur le point de sauter à `unl-073-219` en traitant ces
  4 cartes comme des trous déjà documentés (§8) ; l'utilisateur a corrigé : l'ordre
  retourné par `report-unresolved` doit être suivi STRICTEMENT, y compris en revenant en
  arrière sur des cartes déjà documentées comme trou, plutôt que de sauter aux cartes
  "neuves" suivantes. Les 3 concepts ci-dessous ont donc été construits au lieu d'être
  laissés comme trous.
  - **`sfd-201-221`/`sfd-249-221` (Chem-Baroness)** — "While your score is within 3
    points of the Victory Score, your Gold [ADD] an additional Energy1." Nouveau
    `ResourceBonusModifierNode` (schéma 2.98) : amplifie le MONTANT de ressource qu'un
    effet `add_resource` produit pour des objets filtrés (`sourceFilter` = "your Gold",
    tags=['Gold'], controller='friendly' — PAS un TargetNode d'effet normal, mais QUI
    exécute l'action bonifiée). Grounding par ANALOGIE avec `BonusDamageModifierNode`
    plutôt que par une règle citée directement pour le mécanisme d'amplification
    lui-même (rule 713 ne scope explicitement que les actions Deal) — flaggé comme
    hypothèse de confiance moindre dans le `$comment` du schéma, à l'instar de
    `is_open`/`combat_tied`/`was_played_from_hand`. Nouveau branchement dans
    `StaticAbilityParser` juste avant le check existant "have"/"give" (le verbe "[ADD]"
    n'est ni l'un ni l'autre).
  - **`sfd-211-221` (Marai Spire)** — "While you control this battlefield, friendly
    [Repeat] costs cost [E]1 less." Nouveau `CostModifierNode.appliesTo=
    'matching_keyword_additional_cost'` + `appliesToKeywordId` (schéma 2.99) : réduit le
    COÛT ADDITIONNEL du mot-clé Repeat/Accelerate lui-même (rule 820/805, Optional
    Additional Cost), pas un coût de jeu de carte comme `matching_play_cost`. "Repeat"
    n'est pas un type/tag de carte que la grammaire de sujet partagée connaît (les noms
    de mots-clés vivent dans `KeywordDictionary`, pas `Lexicon.json`) — reconnu comme
    squelette exact avant même toute tentative de parsing du sujet, plutôt que
    d'enseigner à la grammaire partagée une lecture "nom de mot-clé comme nom commun"
    sur un seul exemple. A nécessité l'ajout d'une nouvelle dépendance
    `KeywordIdLookupInterface` (déjà utilisée par `TargetPhraseParser`) dans le
    constructeur de `StaticAbilityParser` — seul site de construction mis à jour
    (`GenerateCardAstCommand.php`, vérifié par grep).
  - **`sfd-213-221` (Ornn's Forge)** — "While you control this battlefield, the first
    friendly non-token gear played each turn costs [E]1 less." Nouveau
    `CostModifierNode.appliesToOrdinal` (schéma 2.100) : réutilise
    `OrdinalOccurrenceConditionNode` (ordinal=1, scope='this_turn',
    eventId='card_played') — le même nœud déjà utilisé par `TriggerNode.filters` pour
    "the first time X each turn" (rule 383.1) — plutôt que d'inventer un nouveau type de
    nœud, pour restreindre la réduction à la seule PREMIÈRE correspondance par tour, au
    lieu de chaque correspondance comme `matching_play_cost` seul (Eager Apprentice).
    "the first friendly non-token gear" ne passe pas par la grammaire de sujet partagée
    (le "non-token" intercalé entre le mot de contrôleur et le mot de type de carte
    n'est pas un cas que le préfixe contrôleur-puis-type/adjectif reconnaît) — reconnu
    comme squelette exact, comme les deux fixes précédents de ce lot.
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur final : 877 → **881/952**. La liste `report-unresolved` ne contient plus
    aucune carte `sfd-*`.

- **Nouvelle session (la plus longue à ce jour) — poursuite stricte de `unl-*`
  (888 → 908/952, schéma 2.101 → 2.108).** Confirmée en début de session
  ("Continuons les AST des cartes en suivant le HANDOFF.md, on ne fait que les cartes
  commençant par sfd et unl en suivant l'ordre de l'id"). L'utilisateur a validé la
  poursuite à PLUSIEURS reprises via des points d'étape explicites (après 7, 13, 14, 15,
  16 puis 17 cartes) plutôt qu'une seule confirmation initiale — pattern à reproduire :
  proposer un point d'arrêt après un lot de cartes plutôt que d'enchaîner indéfiniment
  sans check-in. 17 cartes résolues dans l'ordre STRICT du rapport :
  - **`unl-078-219` (Sprite Fountain)** — "Repeat this gear's play effect." Aucun bump de
    schéma : réutilise `ActivateTriggersEffectNode` (déjà construit pour "activate the
    conquer effects of..." Reckoner's Arena) avec `eventId='card_played'` (rule 383.4.a,
    "Play Effects" est une catégorie nommée par la règle) et `of={role:self}` — force la
    PROPRE Play Effect de cette carte à se redéclencher, plutôt qu'une catégorie
    multi-objets.
  - **`unl-079-219`/`unl-079a-219` (Diana, Lunari)** — "When a showdown begins here,
    ..." Nouvelle branche `TriggerClauseParser::tryParseShowdownBeginsTrigger()` pour le
    cas "sujet nom d'événement abstrait" documenté depuis longtemps comme non géré
    (`showdown_started`, déjà dans `EventId`, jamais construit). **Deux bugs corpus-wide
    "0 diagnostic mais faux" trouvés en inspectant le JSON généré malgré la résolution
    apparente** : (1) `ActionEffectParser`'s continuation "X, then Y" dupliquait le
    contenu de la seconde moitié dans le `_unparsedContext` de la PREMIÈRE action
    (présent depuis la création de ce mécanisme, ex. ogn-200-298) — corrigé en vidant
    `_unparsedContext` quand une seconde action est effectivement séparée ; (2)
    `SequenceEffectParser`'s antécédent-binding ne captait jamais le cas où
    `tryParseRevealTop()` avait déjà posé un bindingId FIXE (`reveal_target_1`) sur
    `steps[0]` — nouvelle méthode `findAlreadyBoundBindingId()`, corrige aussi
    silencieusement `sfd-041-221` (déjà "résolue").
  - **`unl-080-219` (Hwei, Brooding Painter)** — "do the following based on the
    discarded card's type: Spell — X. Gear — Y. Unit — Z." Nouveau `TypeBranchEffectNode`
    (schéma 2.102, sibling de `DomainBranchEffectNode`/Twisted Fate keyé par `CardTypeId`
    au lieu de `DomainId`) + `ActionEffectParser` assigne désormais toujours un
    `bindingId` fixe (`discarded_card_1`) à un "discard 1" nu, même précédent que
    `reveal_target_1`.
  - **`unl-081-219` (Keeper of Masks)** — "play two Reflection unit tokens here. They
    become copies of me." Nouveau `CreateTokenEffectNode.bindingId` (schéma 2.103,
    jamais possible de référencer un token venant d'être créé avant) +
    `SequenceEffectParser::tryParseTokensBecomeCopiesOf()` pour le sibling PLURIEL du
    "becomes a copy of" singulier déjà construit.
  - **`unl-083-219` (Smoke and Mirrors)** — "Choose A and (another) B. If at least one of
    them has [Temporary], move each to the other's location." Aucun nouveau nœud :
    `resolveMutualParticipants()` (déjà bâti pour l'échange mutuel de dégâts) réutilisé
    pour résoudre les deux bindings, condition = `LogicalConditionNode(or)` de deux
    `matches_filter`, effet = deux `move` réciproques (même schéma que le "each other"
    de dégâts, juste pour `move`).
  - **`unl-086-219` (Zilean, Time Mage)** — "Once each turn, if you would play a token
    unit while I'm at a battlefield, you may play that token and an additional copy of
    it instead." Le plus gros morceau architectural de la session : schéma 2.104
    (`CreateTokenEffectNode.token` nullable + `copySource`, rule 375 — une copie RUNTIME
    d'un objet référencé, jamais un `TokenSpecNode` imprimé connu au parsing ;
    `ReplacementAbilityNode.useRestriction`, le même `UseRestrictionNode`
    qu'`ActivatedAbilityNode`). `AbilityShapeClassifier` route désormais "Once each
    turn," + would+instead vers Replacement (strip du marqueur avant le check déjà
    existant). Nouvelle `ReplacementAbilityParser::tryParseWouldPlayTokenAdditionalCopyInstead()`.
  - **`unl-088-219` (Gutter Palace)** — "if you have exactly 4 cards in hand and exactly
    4 units at battlefields, you win the game." Aucun bump de schéma :
    `LogicalConditionNode(and)` de `ComparisonConditionNode` (hand_size, "exactly" →
    OPERATOR 'equal') et `ExistenceConditionNode` avec `determiner='exactly'` (compte au
    lieu d'une simple présence).
  - **`unl-090-219`/`unl-090a-219` (LeBlanc, Everywhere at Once)** — "Your [Temporary]
    effects at my battlefield don't trigger." Nouveau `TriggerSuppressorNode` (schéma
    2.105), sibling NÉGATIF de `TriggerAmplifierNode` (suppression totale au lieu d'une
    amplification). `StaticAbilityParser`'s reconnaisseur "Your <catégorie> effects..."
    (bâti pour Karthus/Red Brambleback) étendu au mot-clé `temporary` et au trailer "at
    my battlefield" (forme alternative de "for X-ing here").
  - **`unl-095-219` (Grim Resolve) — COMMENCÉE PUIS ABANDONNÉE sur demande explicite de
    l'utilisateur** ("continus vers la carte suiviante" en pleine investigation). État
    exact où le travail a été laissé : le widening de l'antécédent-binding pour accepter
    `kind==='modifier'` (pas seulement `'action'`) avait été ÉCRIT mais était REVERT via
    `git checkout` avant le commit suivant — **aucune trace dans le code actuel**. Le
    besoin réel : "Give a friendly unit +3 Might this turn. When it wins a combat this
    turn, gain 2 XP." a besoin (1) du widening ci-dessus (steps[0] est `'modifier'`, pas
    `'action'`) et (2) d'un nouveau branchement dans `EffectWrapperParser::parseDelayedEffect()`
    (`parseWhenBoundWinsCombatDelayedEffect`, sibling de `parseWhenBoundDiesDelayedEffect`
    pour `eventId='combat_won'`) qui devra explicitement RÉÉCRIRE le `target` de l'action
    `gain_xp` construite (normalement `null` = self implicite, FAUX ici car "it" = l'unité
    liée, pas la carte source du sort). Reste la PREMIÈRE carte du `report-unresolved`.
  - **`unl-103-219` (Disposal Order)** — "Choose one — Choose up to 3 cards from
    opponents' trashes. Their owners recycle them. Draw 1." Deux bugs : (1)
    `tryParseChooseOneOption()` supposait 1 phrase = 1 mode (vrai partout ailleurs), ici
    le PREMIER mode contient 2 phrases (aucune info de retour-à-la-ligne ne survit à la
    tokenisation) — un mode "Choose"-mené re-rentre dans `parse()` lui-même plutôt que
    `wrapperParser` seul ; (2) `TargetPhraseParser` gagne un trailer "from opponents'
    ZONE" (`owner={role:all_opponents}`).
  - **`unl-110-219` (Clash of Giants)** — "Choose two units. They deal damage equal to
    their Mights to each other." Comble le trou documenté depuis le fix mutual-damage
    original : `resolveMutualParticipants()` gagne un Cas 0 qui SPLIT un unique `choose`
    quantity=2 en deux `choose` distincts (second excluant le premier) — représentation
    seulement, pas un changement de sens de règle. Aucun nouveau nœud.
  - **`unl-118-219`/`unl-118a-219` (Elder Dragon)** — "Any amount of your damage is
    enough to kill enemy units." Nouveau `LethalDamageOverrideNode` (schéma 2.106,
    sibling de `TriggerAmplifierNode`/`BonusDamageModifierNode`) — renverse la règle
    460.2.c.2 pour une catégorie source/cible.
  - **`unl-122-219` (Crescent Guardian)** — "If you've played a spell this turn, you may
    pay [Chaos] as an additional cost to play me. If you do, I enter ready." Schéma
    2.107 : `AdditionalCostAbilityNode` accepté directement dans `StaticAbilityNode.modifier`
    (réutilise le slot `condition` existant plutôt que d'ajouter un champ condition à
    `AdditionalCostAbilityNode` lui-même). `PlayCostAbilityParser` reçoit désormais
    `StaticAbilityParser` comme second appelant (APRÈS extraction de la condition
    ability-level). + "you've played a spell this turn" via `EventOccurredConditionNode`
    (`filter.controller='friendly'` suffit, pas besoin de nouveau champ) + "I enter
    ready" comme conséquence "if you do" (réutilise le même effet que
    `ReplacementAbilityParser` construit pour un "enter ready" autonome).
  - **`unl-124-219` (Isolate)** — "Move an enemy unit from a battlefield to its base.
    Then, if there's an enemy unit alone at that battlefield, draw 1." Aucun nouveau
    nœud : `ZoneRefNode.location` (déjà dans le schéma, jamais peuplé pour un "from a
    battlefield" nu) reçoit un bindingId frais, référencé par la condition. "an enemy
    unit is alone" = `ExistenceConditionNode(determiner='exactly', quantity=1)` (rule
    741.1 : pour un objet quantifié existentiellement, "alone" ⟺ un compte de 1 exact).
  - **`unl-135-219` (Insightful Investigator)** — "pay 2 XP to choose a card from their
    hand. ... If you do, they discard that card and draw 1." Quatre pièces, aucun
    schéma : `CostClauseParser` accepte "N XP" après "pay" (existait déjà après
    "spend"/"lose") ; `EffectWrapperParser` gagne un branchement "choose" en position de
    leaf effect cost_gated (bindingId fixe `cost_gated_choice_1`, `isChoose()` vit sur
    `SequenceEffectParser` seul, inaccessible sans dépendance circulaire) ;
    `TargetPhraseParser` gagne "from their ZONE" (owner = target_binding pendant) ;
    nouveau `fillDanglingActionTarget()` (remplit UNIQUEMENT le champ `target`, jamais
    `source`, quand un même `followUpEffect` porte DEUX références pendantes vers des
    antécédents DIFFÉRENTS) + `parseWithPossiblePronounSubject` propage désormais le
    sujet-pronom stripé dans les steps internes d'un résultat `'sequence'`, pas
    seulement une `'action'` nue.
  - **`unl-138-219` (The List)** — "As you play this, name a tag. ... Give a unit with
    the named tag -2 Might this turn." Schéma 2.108 : `NameTagEffectNode` +
    `SelectorFilterNode.hasNamedTag` — **AUCUNE règle du CoreRules ne définit "Name"
    formellement**, hypothèse text-grounded uniquement, construite sur confirmation
    explicite de l'utilisateur malgré l'absence de citation (même niveau de confiance
    que `is_open`/`combat_tied`). `AbilityShapeClassifier` route "As you play this,"
    vers Triggered (même discriminant que "As I'm revealed..." pour Undertitan).
  - **`unl-139-219` (Bone Skewer)** — "An opponent reveals their hand. You may choose a
    unit from it. They play that unit to that battlefield, ignoring any and all costs.
    When they do, [Stun] it." Aucun nouveau schéma : `ReferenceNode.role='chosen_opponent'`
    était DÉJÀ dans l'enum fermé mais JAMAIS construit nulle part (même trou que
    `CreateTokenEffectNode` avant sa découverte) — utilisé comme rôle FIXE (pas un
    binding par-carte), donc "their hand"/"it"/"they" se construisent directement à
    chaque mention sans mécanisme de cross-référence. "When they do, [Stun] it." n'est
    PAS un vrai trigger différé (rule 391) : jouer et stun ne peuvent qu'arriver
    ENSEMBLE, conditionnés par LE MÊME choix optionnel — tout le reste (choose + play +
    stun) enveloppé dans UN SEUL `OptionalEffectNode` (même raisonnement que Tideturner).
  - **`unl-140-219` (Conscription)** — "You may spend 5 XP as an additional cost to play
    this.\nChoose an enemy unit... If you paid the additional cost, choose any enemy
    unit... instead. Take control of it, exhaust it, and recall it." Trois pièces,
    aucun schéma : (1) `PlayCostAbilityParser` consommait INCONDITIONNELLEMENT la phrase
    suivant le coût comme "conséquence" — correct pour un permanent (Static-shape, rien
    après en général) mais FAUX pour un sort (toujours du texte après) — ne consomme
    désormais que si `parseConsequence()` résout réellement quelque chose ; (2)
    `ActionEffectParser`'s continuation "and"/"then" élargie à un verbe nu via
    `EffectVerbMap` (liste à virgules dont la virgule médiane est déjà strippée) — **a
    causé une régression** (ogn-071/134/138-298, "channel N rune(s) EXHAUSTED" partage
    le canonical 'exhaust') corrigée en exigeant au moins un mot après le verbe (l'état
    modificateur terminal n'a jamais d'objet propre, contrairement à un vrai "exhaust
    IT" autonome) ; `EffectVerbMap` gagne `'exhaust'` (déjà un `EffectId` valide, jamais
    câblé comme verbe, contrairement à son sibling `'ready'`) ; (3) nouvelle
    `tryParseConditionalWiderChoiceInstead()` — un "choose X. If Y, choose Z instead."
    est UN SEUL choix dont la contrainte se relâche conditionnellement, pas deux choix
    indépendants : réutilise le bindingId du premier `choose` plutôt que d'en créer un
    nouveau. **Bonus gratuit** : `unl-170-219` corrigée par le même fix #1 sans action
    dédiée.
  - **Diff avant/après mesuré après CHAQUE fix** (corpus complet, `--show-diagnostics`
    sans `--card-id` + `report-unresolved --format=json --limit=500`, + un `git stash`
    complet pour les changements touchant des classes fondamentales) : zéro régression
    NETTE à chaque étape (une régression a été trouvée ET corrigée EN COURS DE SESSION,
    voir `unl-140-219` ci-dessus — jamais committée seule). Compteur final : **888 →
    908/952 (95.4%)**.

### Session suivante — bug de PHASE d'un coût additionnel de sort (silencieux, 0 diagnostic)

- **Point de départ** : question de l'utilisateur sur `ogn-048-298` (Meditation, "As an
  additional cost to play this, you may exhaust a friendly unit. If you do, draw 2.
  Otherwise, draw 1."). L'AST produisait un `cost_gated` (construction de RÉSOLUTION,
  cf. Adaptatron/Ancient Henge) avec `additionalCost: null` — écrasant la phase de
  lancement (rule 349/356) et la phase de résolution. Résout à 100% sans diagnostic →
  `report-unresolved` NE PEUT PAS le détecter, seule l'inspection de l'AST le révèle.
- **Cause racine** : `SequenceEffectParser::stripAsAdditionalCostToPlay()` reconnaissait
  le marqueur "As an additional cost to play me/this," et retournait UNIQUEMENT les tokens
  après la virgule — jetant l'information de phase, puis la machinerie générique
  `looksLikeCostGateStart`/`isIfYouDo` absorbait le coût dans l'effet. Documenté comme
  simplification intentionnelle dans le docblock du parseur.
- **Portée corpus** : 6 cartes portent le marqueur en TÊTE. 3 **unités** ("play me")
  passaient déjà correctement par le dispatch Static → `PlayCostAbilityParser`
  (`additional_cost`). 3 **sorts** ("play this") passaient par `SequenceEffectParser` et
  étaient TOUS mal modélisés : Meditation (optionnel → `cost_gated`), Heedless
  Resurrection `unl-142-219` + Sacrifice `unl-173-219` (mandatory → l'action `kill` du
  coût atterrissait comme premier step de la séquence de résolution).
- **Correctif** (aucun sort ne passait par le bon chemin ; le champ `additionalCost` de
  `SpellEffectAbilityNode` existait DÉJÀ pour Wallop/Call to Glory, réutilisé) :
  1. `PlayCostAbilityParser` — branche du marqueur de tête élargie de `me` à `me|this` ;
     sous-forme optionnelle "...to play this, **you may** `<cost>`" détectée séparément
     (`optional=true`, le "If you do/Otherwise" reste dans le remainder = l'effet du
     sort) ; pour le mandatory "play this", garde anti-absorption (ne consomme la phrase
     suivante comme conséquence que si `parseConsequence()` la résout vraiment — sinon
     c'est l'effet du sort, comme le fix Conscription §7). Le comportement "play me"
     (permanents, Cruel Patron/Stalking Wolf) est **inchangé mot pour mot**.
  2. `SequenceEffectParser` — nouvelle branche : "If you do, X[. Otherwise, Y]." en
     PREMIER step (aucun step précédent) ne peut référencer qu'un coût additionnel
     extrait en amont → `conditional` sur le prédicat `paid_additional_cost` (rule 356),
     la lecture de résolution du choix de lancement. Purement additive : aucun effet du
     corpus ne commence par "if you do" SAUF si son coût a été extrait (garde
     `count($steps)===0`, ne concurrence jamais le merge cost_gated).
  3. `TargetPhraseParser` — gap orthogonal exposé par Sacrifice ("kill a friendly
     **[Mighty]** unit") : l'adjectif-prédicat était géré AVANT le contrôleur ("Mighty
     friendly unit") mais pas APRÈS ("friendly Mighty unit"), bloquant le mot de type et
     faisant échouer TOUTE la cible (perdue dans `_unparsedContext`, target=null).
     Miroir ajouté après consommation du contrôleur (exclut `token`/`buff`, dont la
     lecture nom-nu n'a de sens qu'en position pré-contrôleur). Purement additif :
     contrôleur+adjectif échouait TOUJOURS avant, donc null→résolu uniquement. Blast
     radius mesuré = **Sacrifice seule** (seule carte du corpus en ordre
     contrôleur-puis-adjectif).
  4. `KeywordAbilityResolver` — `optional=true` sur Repeat/Accelerate (rule 356.2,
     famille des coûts optionnels).
- **Modèle final** (validé conceptuellement avec l'utilisateur AVANT implémentation) :
  `additionalCost` = coût de la phase de lancement ; `effect` = résolution, lisant
  éventuellement `paid_additional_cost`. Pour Meditation : `additionalCost{optional:true,
  exhaust friendly unit}` + `effect{conditional(paid_additional_cost, draw 2, draw 1)}`.
- **Infra anti-régression** (le cœur de la demande de l'utilisateur) :
  `AstAssemblerFactory` extrait le câblage à-la-main du pipeline
  (`GenerateCardAstCommand::buildAssembler` y délègue désormais) pour que les tests
  régénèrent l'AST via le MÊME câblage que la commande — pas un artefact figé.
  `tests/Plugin/Riftbound/Ast/AdditionalCostPhaseTest.php` : 5 tests / 1079 assertions —
  forme d'AST des 3 sorts, garde du chemin permanent inchangé (Cruel Patron), et
  **invariant corpus** (tout nœud `additional_cost` de tout le corpus porte un `optional`
  booléen — seul garde-fou vu que `NoopJsonSchemaValidator` ne valide rien).
- **Diff corpus before/after** (snapshots dans un scratch, comparés en neutralisant la
  ligne `schemaVersion` qui bouge partout) : 48 fichiers = 44 `optional=true` + 4
  `optional=false` (exactement Cruel Patron/Heedless/Stalking Wolf/Sacrifice) + 3 sorts
  restructurés + 4 renumérotations cosmétiques de `bindingId` (compteur global-séquentiel
  pré-existant). **Zéro régression**, résolution 908/952 inchangée. À noter : `bin/phpunit`
  complet a 2 échecs **pré-existants** sans rapport (prouvés en rejouant sur le code
  stashé) — `RiftboundParseCardsCommandTest` (mock `LlmClientInterface` sans
  `generateCardAst`) et `OpenAiSchemaCompatibilityTest` (bannit tout `"const"`, alors que
  le schéma en a 71 depuis toujours).

## 8. Trous connus, documentés et volontairement laissés ouverts

- **Résolution générale pronom→binding Choose** — "its"/"it" dans une phrase
  référençant un objet choisi dans une phrase PRÉCÉDENTE reste NON câblée de façon
  générale, malgré le fix Tideturner (§7) : ce fix reconnaît un squelette de phrase
  EXACT plutôt que de résoudre le pronom génériquement. Le mécanisme de binding EXISTE
  (`TargetNode.bindingId`, `ReferenceNode.role='target_binding'` + `targetBindingId`)
  mais n'est câblé nulle part de façon générale — grep sur `targetBindingId'] = ` dans
  `Ast/Grammar/*.php` : les SEULES résolutions réelles actuelles sont le cas spécial
  mutual-damage d'une session antérieure (`resolveMutualParticipants()`) et
  `tryParseChooseThenSwapMove()` de cette session (Tideturner uniquement) ; partout
  ailleurs (`EffectSubjectParser`, `TargetPhraseParser`, `InEffectConditionParser`,
  `EffectWrapperParser`), le pronom résout en `targetBindingId: null` — un binding
  JAMAIS rempli, silencieusement dangling. Généraliser nécessiterait de suivre "quel
  est le dernier binding établi" à travers `SequenceEffectParser::parse()` (qui
  connaît déjà `$this->nextBindingId` mais ne le passe à aucun sous-parseur) — pas
  fait, volume/cartes concrètes concernées non mesuré cette session.
- **`sfd-198-221`** — "Play a 2 Might Sand Soldier unit token FOR EACH Equipment you
  control." : le scaling "for each X" du nouveau `tryParseTokenCreation()` (§7) délègue
  à `TargetPhraseParser::parse()` pour résoudre X, qui échoue sur "Equipment" seul (un
  TAG sans mot de cardType/déterminant devant — "Equipment" n'est jamais précédé de
  "a"/"each" ici). Gap pré-existant dans `TargetPhraseParser`, pas nouveau ni propre à
  cette carte (le même `for each` scaling échouerait pareil ailleurs, ex.
  `ModifierGrantParser`) — 1 carte isolée, documenté plutôt que corrigé. La carte a
  aussi une seconde phrase ("Then ready two of them.") qui référence les tokens
  fraîchement créés via "them" — `CreateTokenEffectNode` n'a pas de `bindingId`
  actuellement, autre gap lié si cette carte est reprise.
- **`unl-160-219`** — "Play two :rb_energy_1: :rb_might: Bird unit tokens with
  [Deflect]." : une icône Energy-1 apparaît là où un chiffre de Might est attendu (les
  4 autres cartes "N Might Bird unit token" du corpus n'ont jamais cette forme) —
  probable défaut de la donnée source normalisée, pas un vrai nouveau patron
  grammatical. `tryParseTokenCreation()` refuse honnêtement (bail out) plutôt que de
  deviner ; retombe sur l'ancien comportement `_unparsedContext`, pas une régression.
- **`unl-174-219` (Shard of Undoing)** — clause de phase supplémentaire dans un trigger
  ordinal ("during your Beginning Phase"), voir §7.
- **`unl-110-219` (Clash of Giants)** — "Choose two units" (binding unique
  `quantity=2`), pas de rôle "premier/second membre d'une paire" dans le schéma, voir
  §7 (échange mutuel de dégâts).
- **`ogn-071-298` (Party Favors)** — déjà résolu avec des concepts dédiés
  (`ChooseOptionEffectNode`, `ForEachChoiceEffectNode`, rôle `chosen_player`) — bon
  exemple de référence si un futur cas similaire réapparaît.
- **"for each" dans une conséquence de coût additionnel** (2 cartes) — référence
  implicite à la cible du coût additionnel lui-même, pas encore résolu
  (`PlayCostAbilityParser::parseReduceMyCost`).
- **`unl-188-219` (Hextech Gauntlets)** — "non-symbol token interrupting a symbol cost
  run", cas différent de la régression Mistfall (celui-ci concerne une réduction de coût
  dynamique, pas un "and exhaust"), pas encore investigué.
- **Validation JSON Schema réelle absente du pipeline** (`NoopJsonSchemaValidator`) —
  voir §2. Le seul filet de sécurité actuel est la mesure diff avant/après sur tout le
  corpus ; une vraie validation attraperait les schémas structurellement invalides
  immédiatement plutôt que de compter sur ça.
- **RÉSOLU cette session (schéma 2.95, voir §7 `unl-051-219`)** — le motif "look
  at/reveal the top N card(s) of your Main Deck" perdant la POSITION (top/bottom) est
  comblé : nouveau `ZoneRefNode.position`, `ActionEffectParser::tryParseRevealTop()`
  élargi à `effectId='predict'` (le verbe "look") en plus de `'reveal'`. 23+ fichiers
  déjà "résolus" corrigés silencieusement. Reste : les cartes utilisant une
  STRUCTURE DE SUJET différente ("Each opponent reveals the top card of THEIR Main
  Deck" — ogn-025-298 — passe par un chemin `for_each_player` distinct, non couvert
  par ce fix) peuvent encore avoir le même trou ; non ré-audité exhaustivement après
  ce fix, seule la forme verbe-en-tête directe est confirmée corrigée.
- **`sfd-050-221`/`sfd-050a-221` (Azir, Ascendant)** — "you may attach one of its
  Equipment to me" (dans le `then` du `conditional` sur `is_equipped`) perd tout son
  contenu (`target=null`, `_unparsedContext=['one','of','its','Equipment','to','me']`)
  SANS lever de diagnostic — même classe "0 diagnostic mais faux" que d'autres trous
  déjà documentés. Nécessiterait un concept "un objet parmi les Equipment attachés à
  une référence liée" (partitif depuis un objet lié, pas une zone) — pas construit
  cette session, la carte comptait déjà comme "résolue" avant et après ce fix (seuls
  les 2 VRAIS diagnostics de la carte ont été corrigés, voir §7).
- **`InEffectConditionParser::ADJECTIVE_STATE_WORDS['attach'] = 'is_equipped'`** —
  "equipped" ET "attached" canonicalisent vers le MÊME token Action 'attach' (vérifié
  contre le tokenizer réel). Mappé vers `is_equipped` uniquement parce qu'aucune carte
  du corpus n'utilise "it's attached" à cette position exacte pour l'instant — si une
  carte future en ajoute une, il faudra désambiguïser par le TYPE de l'objet lié
  (unit → `is_equipped`, gear → `is_attached`), pas par le mot seul. Même famille de
  piège que les régressions "buff"/"you"-"friendly" de sessions antérieures.
- **`unl-020-219` (Dancing Grenade) — reste 1 sous-problème après le fix de cette
  session (voir §7 pour les 2 déjà résolus)** — "If they do, this deals 1 additional
  Bonus Damage FOR EACH TIME THIS SPELL HAS DEALT DAMAGE THIS TURN." Rule 713 confirme
  que le Bonus Damage est TOUJOURS un amendement d'une action Deal EN COURS, jamais une
  action autonome — ici, l'action Deal amendée est celle de la RELECTURE du sort
  elle-même (déclenchée par le step précédent), un rattachement récursif à une
  ré-exécution du sort qu'aucun mécanisme actuel ne représente. `EventCountValueNode`
  couvrirait le compte auto-référentiel ("for each time this spell has dealt damage
  this turn" → `eventId='deal_damage', of={role:'self'}`) SI le rattachement existait —
  seule la pièce "amender le Deal en cours de relecture" manque. 1 carte, pas construit
  cette session (deviner une approximation aurait contredit la règle citée).
- **`unl-051-219`/`unl-051a-219` (Ivern, Nurturer) — 2 sous-problèmes SILENCIEUX
  restants (0 diagnostic, carte comptée "résolue" depuis le fix ci-dessous, voir §7)** :
  (1) sélection PARTITIVE "a unit FROM AMONG THEM" — choisir un élément parmi un
  groupe déjà lié (`reveal_target_1`), un filtre + une référence de binding combinés
  simultanément, jamais câblé nulle part dans ce pipeline (le mécanisme
  `target_binding` existant est toujours soit un pronom NU soit un filtre NU, jamais
  les deux à la fois) — les mots "from among them and draw it" tombent dans
  `_unparsedContext` de l'action 'reveal' SANS diagnostic ; (2) "recycle THE REST" —
  le complémentaire d'une sélection partitive (tout ce qui n'a PAS été choisi dans un
  groupe lié), concept absent également — "the rest" tombe pareillement dans
  `_unparsedContext` de l'action 'recycle'. Ni (1) ni (2) ne lèvent de diagnostic
  (l'action 'reveal'/'recycle' elle-même RÉSOUT, juste incomplètement) - même classe
  de bug "0 diagnostic mais faux" que d'habitude, PAS corrigée cette session (hors
  scope du fix ci-dessous, qui n'a résolu que le 3e sous-problème, celui qui LEVAIT
  effectivement un diagnostic).
- **RÉSOLU cette session (voir §7 `unl-016-219`/`unl-035-219`)** — "and enter
  ready/exhausted" comme second grant d'un Static composé (`unl-016-219` Scorchclaw,
  `unl-035-219` Monch). Résolu SANS nouveau nœud de schéma : restructuration de
  `KeywordAbilityResolver`/`AstAssembler` (la seconde option envisagée ici) pour
  qu'une seule phrase produise DEUX `AbilityNode` top-level (un Static + un
  `ReplacementAbilityNode` partageant la même condition) via un marqueur interne
  `_companionReplacement`, jamais exposé dans la sortie finale.
- **`unl-211-219` (Forgotten Library)** — "While you control this battlefield, WHEN YOU
  PLAY A SPELL, if you spent [E]4 or more, [Predict]." Un `AbilityShapeClassifier`
  cassé pour "While <condition>, when <trigger>...", jamais rencontré avant : la
  classifieur route tout ce qui commence par "While"/"As" vers Static par défaut (sauf
  le sous-cas Replacement "enter ready"), donc `StaticAbilityParser` essaie de lire
  "when you play a spell, if you spent..." comme un SUJET de cible ordinaire et échoue.
  `TriggeredAbilityNode.condition` existe déjà dans le schéma mais n'est JAMAIS
  construit nulle part dans le pipeline (`AstAssembler::buildTriggeredAbility` code en
  dur `'condition' => null`) — le mécanisme correct existe, juste jamais câblé.
  Corriger proprement demanderait (1) une branche classifieur dédiée "While X, when Y"
  → Triggered, (2) extraire "While X," comme `TriggeredAbilityNode.condition` (besoin
  d'injecter `InEffectConditionParser` dans `AstAssembler`, qui ne l'a pas
  actuellement). 1 seule carte du corpus avec ce motif — pas construit cette session.
- **`unl-181-219`/`unl-226-219`/`unl-226-star-219` (Virtuoso)** — après le fix
  `triggering_play` de cette session, il ne reste qu'UN second diagnostic sur ces 3
  cartes : "Then, if there are FOUR SPELLS BANISHED WITH ME, put each in its trash,
  channel 4 runes, and draw 1." "Banished WITH ME" fait référence à la règle 393
  (Linked Abilities)/427.3.a : les cartes bannies PAR l'effet banish de CETTE carte
  spécifique restent LIÉES à elle, distinctes d'objets bannis par un autre effet du
  même nom. Aucun champ existant ne représente "objets dans une zone, liés à une
  source spécifique" (`ZoneRefNode` n'a que `owner`/`location`, pas de concept de
  lien) — un vrai nouveau concept "Linked Abilities", pas construit cette session
  (1 carte, 3 impressions).
- **RÉSOLU (schéma 2.98, voir §7)** — "your Gold [ADD] an additional [E]1"
  (`sfd-201-221`/`sfd-249-221`, Chem-Baroness) : nouveau `ResourceBonusModifierNode`,
  câblé par analogie avec `BonusDamageModifierNode`.
- **RÉSOLU (schéma 2.99, voir §7)** — `sfd-211-221` (Marai Spire) : nouveau
  `CostModifierNode.appliesTo='matching_keyword_additional_cost'` + `appliesToKeywordId`.
- **RÉSOLU (schéma 2.100, voir §7)** — `sfd-213-221` (Ornn's Forge) : nouveau
  `CostModifierNode.appliesToOrdinal`, réutilisant `OrdinalOccurrenceConditionNode`.
- **`sfd-044-221` (Legion Quartermaster)** — "As an additional cost to play me, return
  a friendly gear to its owner's hand." Compte "résolue" (0 diagnostic) mais
  MAL-CLASSIFIÉE : produit un `StaticAbilityNode` dont le modifier est une simple
  `ActionEffectNode(return)`, au lieu d'un `AdditionalCostAbilityNode` (schema-légal,
  sémantiquement faux — même classe que les autres trous "0 diagnostic mais faux").
  Découvert en creusant `sfd-207-221` cette session (voir §7), pas dans le périmètre
  de ce fix, pas corrigé.
- **`effectId='attach'` a AUCUNE destination** — `ActionEffectNode` capture l'Equipment
  ciblé (`target`) mais n'a aucun champ pour "attach EQUIPMENT TO UNIT" (l'objet auquel
  on l'attache), contrairement à `move`/`play`/`return` qui ont `toZone`. Trouvé en
  creusant `sfd-184-221` (Relentless Pursuit) cette session : "attach an Equipment...
  to it" perd "to it" dans `_unparsedContext` SANS diagnostic (carte comptée "résolue"
  quand même, le seul VRAI diagnostic de la carte était ailleurs — voir §7). Même gap
  confirmé sur `sfd-011-221` (Angle Shot, déjà "résolue" avant cette session) : "Attach
  that Equipment to that unit" perd "to that unit" (ET "or detach that Equipment from
  that unit", une clause alternative jamais du tout regardée) de la même façon. Corriger
  proprement demanderait un nouveau champ (`attachTo: TargetNode|null`, `toZone` n'étant
  pas la bonne forme puisque la destination est un OBJET, pas une zone) — pas construit
  cette session (repéré en marge d'un autre fix, documenté plutôt que généralisé
  immédiatement). `sfd-011-221` a aussi "an Equipment WITH THE SAME CONTROLLER" (un
  filtre de contrôleur DYNAMIQUE comparé à un objet lié, alors que
  `SelectorFilterNode.controller` n'accepte qu'une valeur fixe `'friendly'|'enemy'`) —
  un second sous-problème distinct, également non résolu.
- **RÉSOLU cette session (schéma 2.97, voir §7 `unl-057-219`)** — `sfd-138-221`
  (Windsinger) et le trou `SelectorFilterNode.statComparisons` plus généralement sont
  comblés : "with N Might or less/more" et "with less/more Might than X" sont
  maintenant câblés dans `TargetPhraseParser` (12 cartes du corpus au total).
- **`unl-117-219` (Arachnoid Horror)** — "I can be played to an occupied battlefield if
  an enemy unit is alone there. Friendly units can be played to an occupied battlefield
  if an enemy unit is alone there." Compte "résolue" (0 diagnostic) mais SILENCIEUSEMENT
  FAUSSE : `permissionId='play_to_occupied_battlefield'` est construit sans AUCUNE
  condition, perdant entièrement "if an enemy unit is alone there" — le permis devient
  "toujours autorisé" au lieu de "autorisé seulement si...". Découvert en creusant
  `unl-124-219`/`unl-143-219` (même sous-concept "alone" ⟺ exactement 1, voir §7), pas
  corrigé cette session : `PermissionId`/le mécanisme `grant_permission` n'a actuellement
  aucun slot pour une condition par-instance (contrairement à `UseRestrictionNode.condition`,
  qui gate l'ability ENTIÈRE, pas une décision de destination ponctuelle) — nécessiterait
  soit un nouveau champ sur le `ModifierEffectNode(operation='grant_permission')`, soit
  une réutilisation détournée de `duration.while_condition` (sémantiquement imprécis :
  ce n'est pas un état continu mais une condition évaluée AU MOMENT de jouer vers CETTE
  battlefield précise). 1 carte, à reprendre si l'investissement est confirmé.
- **`unl-140-219` (Conscription) — RÉSOLU cette session (voir §7)** — a aussi révélé et
  corrigé une régression corpus-wide en cours de route (`ActionEffectParser`'s
  continuation "and"/"then" élargie à un verbe nu a d'abord cassé
  `ogn-071/134/138-298`, "channel N rune(s) EXHAUSTED" partageant le canonical `exhaust`
  avec l'action autonome — corrigé avant tout commit en exigeant au moins un mot après
  le verbe candidat).
- **`sfd-044-221` (Legion Quartermaster) — incohérence de modélisation révélée par la
  session "phase de coût additionnel" (§7)** : "As an additional cost to play me, return
  a friendly gear to its owner's hand." est un coût additionnel MANDATORY sur un
  permanent, mais est modélisé comme un `static` (pas un `additional_cost`) — il ne fait
  donc PAS partie des 4 nœuds `optional=false` de l'audit corpus (Cruel Patron, Heedless,
  Stalking Wolf, Sacrifice). Cohérent en apparence (0 diagnostic) mais route par un
  chemin différent des autres coûts mandatory de permanent. Non corrigé cette session
  (hors périmètre du bug de phase des SORTS) — à harmoniser si confirmé.
- **`unl-166-219` (Stalking Wolf) — conséquence `unresolved` pré-existante** : "As an
  additional cost to play me, kill a Bird/Cat/Dog/Poro... **You may play me to its
  battlefield** (even if you don't have other units there)." La 2e phrase (placement
  conditionnel du permis de jeu) tombe en `consequence: {kind: unresolved}` — le même
  gap "play me to a specific battlefield" que d'autres cartes. Intact cette session (le
  chemin `additional_cost` "play me" a été délibérément laissé mot pour mot inchangé) —
  documenté, pas nouveau.
- **`unl-163-219` (Mageseeker Investigator) — GAP documenté, non résolu (péage de
  mouvement scalé)** : "Opponents must pay :rb_rune_rainbow: for each unit beyond the first
  to move multiple units to my battlefield at the same time." Les opposants paient 1
  Rainbow PAR unité au-delà de la première lorsqu'ils déplacent PLUSIEURS unités vers mon
  battlefield SIMULTANÉMENT. Reste `{kind: unresolved}` (diagnostic "static ability verb
  after subject was not have/has, ni cost-reduction ni permission catalog"). C'est un
  **PÉAGE "must pay X to <action>"** : ni un `grant_permission` ni un `restrict_permission`
  (le catalogue permission ne modélise QUE autorisé/interdit, pas "autorisé mais à un
  coût"). Analogue CONCEPTUEL = Deflect (rule 809 : "cost an amount of Power ... more to
  play as an additional cost for each time they choose me") — mais Deflect est un KEYWORD
  opaque (résolu comme `keyword`, jamais décomposé en nœud de schéma), donc aucun nœud
  "payer-pour-agir" réutilisable n'existe. SEULE carte du corpus avec ce motif, AUCUN
  numéro de règle propre (bespoke). Résolution propre = concevoir un nouveau nœud de péage
  (payeur=`opponents`, coût=1 Rainbow, scaling `for each <X> beyond the first`, action
  déclenchante="move ≥2 units to my battlefield at the same time"), à marquer comme
  hypothèse text-grounded (même niveau de confiance que `is_open`/`combat_tied`). Volume 1
  carte — délibérément laissé ouvert sur demande de l'utilisateur, à reprendre avec une
  vraie phase de conception plutôt qu'un cas mineur.
- **2 tests `bin/phpunit` cassés, PRÉ-EXISTANTS et sans rapport** (prouvés en rejouant
  sur le code stashé avant les changements de la session §7 phase) : (1)
  `RiftboundParseCardsCommandTest` — son mock anonyme de `LlmClientInterface` n'implémente
  pas la méthode `generateCardAst` (l'interface a dérivé après l'écriture du test),
  fatal error ; (2) `OpenAiSchemaCompatibilityTest` — `assertStringNotContainsString('"const"')`
  alors que `CardAst.schema.json` contient 71 `const` (un par node kind) depuis toujours.
  Aucun des deux n'est causé par le travail CardAst ; à corriger séparément si le harnais
  de test doit repasser au vert.

## 9. Prochaine étape

**919/952 (96.5%)**. Le scope `unl-*` reste confirmé — continuer STRICTEMENT dans
l'ordre `report-unresolved` (rappel constant depuis plusieurs sessions : ne jamais
sauter à une carte "neuve" avant d'avoir traité/documenté celle qui précède).

**`unl-095-219` (Grim Resolve) — RÉSOLU cette session** ("Give a friendly unit +3 Might
this turn. When it wins a combat this turn, gain 2 XP."). Deux pièces, aucune bump de
schéma :
1. `SequenceEffectParser`'s antécédent-binding accepte désormais `kind==='modifier'` en
   plus de `'action'` — MAIS gaté (nouveau helper `hasDanglingTargetBinding()`) : le cas
   modifier n'adopte le premier step comme antécédent QUE si un step ultérieur porte un
   `target_binding` réellement dangling. Le cas `'action'` reste inconditionnel (son
   comportement committé). Sans ce garde-fou, le widening pulvérisait un `bindingId`
   inutile sur 254 cartes "Give X +Y" dont aucun pronom ne référence le premier step —
   changement sémantique silencieux et inutile.
2. Nouvelle méthode `EffectWrapperParser::parseWhenBoundWinsCombatDelayedEffect`
   (sibling de `parseWhenBoundDiesDelayedEffect`, `eventId='combat_won'` déjà dans l'enum
   EventId, seule l'entrée grammaticale manquait). `boundTo` = `target_binding` dangling
   rempli par le pass antécédent de `SequenceEffectParser` (pointe sur l'unité +Might).
   **Contrairement à ce que le §9 précédent anticipait**, `gain_xp` garde `target: null`
   — c'est la convention CORPUS-WIDE constante (15+ cartes : unl-092/127/129/... toutes
   `target: null`) : l'XP est une ressource de JOUEUR (rule 729/730.1), jamais d'une unité
   (rule 731 : l'XP ne peut être ciblée/posée sur un objet), donc `null` = "le contrôleur
   gagne", exactement le raccourci Hunt (rule 823.1.c.1 "my controller gains X XP"). La
   réécrire vers l'unité aurait violé la rule 731. Aucun code de rewrite conservé.

Diff corpus before/after (snapshots, binding_N canonicalisés + schemaVersion neutralisé) :
**UN SEUL changement sémantique réel = unl-095-219** ; les 123 autres fichiers touchés
sont du pur renumérotage `binding_N` off-by-one (compteur global `nextBindingId` partagé,
décalé de 1 par le binding supplémentaire — même artefact cosmétique que les sessions
précédentes). Zéro régression, `AdditionalCostPhaseTest` (5 tests/1079 assertions) au vert.

**`unl-143-219`/`unl-143a-219` (Kha'Zix, Mutating Horror) — RÉSOLUES cette session**
("When I attack or defend, if an enemy unit is alone here, give me +2 Might this turn and
gain 2 XP."). Deux corrections, aucun bump de schéma :
1. Condition "an enemy unit is alone here" → nouveau branchement dans
   `InEffectConditionParser` construisant le MÊME nœud `existence(exactly 1, enemy unit)`
   que `tryParseMoveThenAloneAtOrigin` (Isolate unl-124-219), juste `zone.location =
   {reference: {role: 'self'}}` (here = battlefield de la source au moment du trigger) au
   lieu du bindingId de move-origin.
2. **Bug SILENCIEUX corpus-wide corrigé au passage** : "give <target> <grant> AND
   <effet>" perdait entièrement la clause "and <effet>" (0 diagnostic). Nouveau cas dans
   `EffectWrapperParser` (branche "give") : quand le membre après "and" n'est pas un
   second target+grant mais une ACTION (`actionParser` renvoie `kind='action'`), produit
   une `sequence [grant, action]`. Restreint à `kind='action'` pour que les
   continuations PROPRES à `ModifierGrantParser` ("Shield 3 and Tank", "and enter
   ready/exhausted") continuent de tomber sur le chemin single-grant inchangé. A aussi
   corrigé `ogn-027-298`/`ogn-027a-298` ("...and ready me") et amélioré `unl-155-219`
   ("...and [Stun] an enemy unit at its location" — le Stun est désormais capturé ; seul
   "at its location" reste en `_unparsedContext`, gap "its location" préexistant, PAS une
   régression : avant, toute la clause "and [Stun]" disparaissait).

Diff corpus before/after (baseline = HEAD, binding_N + schemaVersion neutralisés) : **6
changements sémantiques réels** (unl-095, unl-143, unl-143a, ogn-027, ogn-027a, unl-155 —
tous des résolutions/améliorations, aucune régression) + 123 renumérotations cosmétiques
`binding_N`. `AdditionalCostPhaseTest` (5 tests/1079 assertions) au vert.

**`unl-117-219` (Arachnoid Horror)** partage un texte proche ("...if an enemy unit is
alone there") mais compte déjà "résolue" (0 diagnostic) — silencieusement FAUSSE (le
`permissionId='play_to_occupied_battlefield'` perd entièrement la condition, jamais
construite) ; pas touchée (PermissionId n'a pas de slot condition), documentée en §8.

**`unl-145-219`/`unl-145a-219` (Pyke, Returned) — RÉSOLUES cette session** (schéma
2.110). "Once each turn, when an enemy unit dies while I'm at a battlefield, play a Gold
gear token exhausted." Trois pièces : (1) `AbilityShapeClassifier` route "Once each turn,
when..." (sans would/instead) → Triggered ; (2) `AstAssembler::buildTriggeredAbility`
strippe "Once each turn," → `TriggeredAbilityNode.useRestriction(once_per_turn)` (nouveau
champ optionnel, rule 383.1) ET extrait "while I'm at a battlefield" → `condition`
(`is_at_battlefield`, slot existant jamais construit — a nécessité d'injecter
`InEffectConditionParser` dans `AstAssembler`, le besoin flaggé en §8 pour unl-211) ;
(3) l'effet token était déjà géré. L'extraction "while <cond>" est GÉNÉRALE (tout trigger)
et a aussi rempli la condition de `unl-150-219`/`unl-150a-219` qui la perdait
silencieusement (elles gardent leur diagnostic préexistant sans rapport sur
/effect/steps/1 — "They can't move it this turn").

**`unl-146-219` (Syndra, Transcendent) — RÉSOLUE cette session** (schéma 2.111,
`is_in_showdown`). "While I'm in a showdown, your spells have [Repeat]..." — condition
"I'm in a showdown" via un branchement additif `InEffectConditionParser`, sibling exact
d'`is_in_combat` (Showdown = état de jeu formel, rules 144.1.c/154/806).

**`unl-147-219`/`unl-147a-219`/`unl-238-219` (Baron Nashor) — RÉSOLUES cette session**
(schéma 2.112, skeleton matcher `tryParseAddNamedBattlefieldTokenEntry` + `TokenSpecNode
.name` + `CreateTokenEffectNode.onlyIfAbsent`). Voir §2/§7 pour le détail.

**`unl-150-219`/`unl-150a-219` (Ashe, Frost Archer) — RÉSOLUES cette session** (schéma
2.113, `move` dans `PermissionId`). Voir §2.

**`unl-156-219` (Deathknell) — RÉSOLUE cette session** ("If I didn't die alone" = négation
de "I died alone", `existence` negated:false ; branche additive, pas de bump). Voir §2.

**`unl-163-219` (Mageseeker Investigator) — GAP DOCUMENTÉ, délibérément laissé ouvert** sur
demande de l'utilisateur (péage de mouvement scalé, nouveau nœud de péage à concevoir — voir
§8 pour le détail complet). Reste `{kind: unresolved}`.

**La prochaine carte à traiter est donc `unl-164-219`** (2 diagnostics : `/effect/steps/0`
et `/effect/steps/1/then`). Puis `unl-166-219` (`/consequence`, gap `additional_cost`
"play me to a specific battlefield" déjà documenté §8), `unl-169-219` (`/effect/steps/3`),
etc.

```bash
php bin/console riftbound:ast:generate --card-id unl-164-219 --show-diagnostics
```

Pour la liste à jour (le classement peut changer à chaque correctif) :

```bash
php bin/console app:riftbound:cards:report-unresolved --limit=20
```

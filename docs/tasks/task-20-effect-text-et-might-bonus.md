# Task 20 — L'Effect Text (136) et le Might Bonus (137) entrent dans le corpus

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Hors de la série 01→13, comme la task-14** : cette task ne traduit pas la guideline workflow
mais une **perte de données mesurée** par la seconde confrontation « dérivation contre guide »
(`document/deck-analyse/limits.md#derivation-contre-guide-azir`, 2026-08-17). Cadrée le
2026-08-17, **⚖️ rendu par Raulnet le même jour** (« OK, cadre la task pour l'agent Opus avec
cette forme ») — la forme est écrite plus bas, elle ne se rouvre pas.

## Objectif

Les **40 Equipment** du corpus cessent d'être lus à moitié. Aujourd'hui `cards.normalized.json`
ne porte d'eux que le rappel `[Equip]` : `RiftboundCardNormalizer` ne lit ni `effect` (l'**Effect
Text**, règle 136 — « *a separate section of text below the Rules Text* », dont les capacités
« *are appended to the Rules Text of the card to which the card with the Effect Text is
Attached* », 136.2.c) ni `mightBonus` (le **Might Bonus**, règle 137 — « *in their lower right
corner, expressed as an operator plus an integer* », qui « *modulates the Might of the card to
which the card that has the Might Bonus is Attached* », 137.3). La 150.2 les rattache aux
Equipment : « *Equipment have effect text and a Might bonus.* »

À la fin de la task :

- la carte normalisée porte les deux, l'entité les porte, la fiche `/cards/{id}` les montre ;
- l'artefact CardAst porte les capacités de l'Effect Text **dans une section à part**, analysées
  par la même grammaire, jamais confondues avec le Rules Text ;
- l'index d'interactions voit ce que ces capacités produisent et écoutent, **et** `keyword:` est
  enfin écrit ;
- les KPI voient le Might Bonus là où ils comptent déjà ce qui modifie le Might ;
- **le deck de contrôle est `azir_emperor_of_the_sands_germany_rocklho`** (décision Raulnet) : la
  chaîne `event:move_completed` — `Azir, Sovereign` fournit, `Eye of the Herald` écoute — doit
  apparaître dans son inventaire, la dérivation doit cesser de le refuser, et le résultat se
  confronte au guide qui l'a fait trouver.

Le comportement obtenu n'est pas « deux champs de plus » : c'est « la seule chaîne
`trigger_enabling` d'un deck vainqueur de tournoi devient visible, et rien de ce qui était mesuré
avant ne bouge sans que le diff le dise ».

## Références

- `document/deck-analyse/limits.md#derivation-contre-guide-azir` — l'instruction entière : les
  quatre causes, les chiffres, le ⚖️. **Lire en premier.**
- Règles **136**, **137**, **150**, **716** (Attachment), **720** (Inactive), **821**
  (Weaponmaster), **818** (Equip), **819** (Quick-Draw), **434.1.d** (le Top-Most Card a son Might
  modulé par tous les Might Bonus attachés). Index : `src/Plugin/Riftbound/document/RULES_INDEX.md`.
- `docs/CARDAST.md` — le point d'entrée obligé pour tout travail sur la grammaire, et la
  discipline des trois rapports (`make ast-report`). Le piège que cette task doit éviter y est
  écrit : *structurellement valide, sémantiquement faux, invisible aux trois rapports*.
- `document/deck-analyse/roadmap.md#etape-12` (l'index et ses cinq natures),
  `#etape-12-plafond` (« *un plafond compte une branche conditionnelle : elle est atteignable,
  et c'est tout ce qu'un plafond affirme* »), `#etape-14-1` (le lien fournisseur → écouteur).
- `document/deck-analyse/kpi-board.md#kpi-18`, `#kpi-21`, `#kpi-24`.
- `.agent/database.md` — `banned` et `card_legality` sont les seuls champs que l'importeur
  n'écrit pas ; tout le reste se réimporte. `.agent/plugin.md` — CTI, `cards_riftbound`.

## Existant — ce qui est écrit, et le verdict

| Quoi | Verdict |
|---|---|
| `RiftboundCardNormalizer` (`Analyzer/`) — lit `text.richText.body` → `rules.text`, `might` → `might` | **Mettre à jour** : lire `effect.richText.body` → `rules.effectText` (`string\|null`) par le **même** `htmlToPlainText()`, et `mightBonus.value.id` → `mightBonus` (`int\|null`) à côté de `might`. Un Equipment sans `effect` (B.F. Sword) rend `effectText: null` ; `Shadows of the Past` porte `effect: "1"` dans la source — un défaut de donnée, à **journaliser et écarter** (ce n'est pas un texte), pas à normaliser en capacité. |
| `cards.normalized.json` — **suivi dans git** | **Régénérer** (`app:riftbound:cards:normalize`) : le diff doit toucher exactement les 40 cartes à `mightBonus` (+ les cartes non-Equipment gagnant `effectText: null` si le champ est ajouté partout — dire lequel des deux, et pourquoi). |
| `CardRiftbound` (`Entity/`) — `might`, `rulesText` | **Mettre à jour** : `mightBonus` (`?int`) et `effectText` (`?string`, `text`) — deux colonnes, une migration, `RiftboundCardImporter` les écrit. C'est la doctrine du schéma CardAst lui-même : « *Printed identity/cost/might/type live in the normalized card record and are cross-referenced by cardId, not duplicated here* » — le Might Bonus est une caractéristique imprimée, sa place est **à côté de `might`**, pas dans l'artefact. |
| `templates/card/riftbound/detail.html.twig` — affiche `rulesText` | **Mettre à jour** : l'Effect Text sous le Rules Text, séparé (la 136.1 dit « *a separate section* ») ; le Might Bonus avec les caractéristiques imprimées, sous la forme imprimée (`+3`, `+0`). Bootstrap + tokens `--rb-*`, aucun style inline. |
| `CardAst.schema.json` (2.150) — `abilities[]`, `computedFromRulesTextHash`, `diagnostics[]` (`abilityIndex`) | **Mettre à jour — schéma 2.151** : voir la forme ci-dessous. |
| `AstAssembler` / `AstAssemblerFactory` / `GenerateCardAstCommand` — `assemble($cardId, $rulesText, $isSpell)` | **Mettre à jour** : la commande lit `rules.effectText` et l'assemble dans la section à part ; l'assembleur reçoit les deux textes. Le journal `var/cardast-run.json` compte les cartes à Effect Text et celles dont l'Effect Text produit un diagnostic. |
| La grammaire (`Ast/Grammar/`, `Segmentation/`, `Lexing/`) | **Étendre où c'est rule-grounded, ne pas forcer.** Les 31 textes sont listés dans l'instruction ; beaucoup sont déjà de la grammaire (« *When I conquer, …* », « *[Tank]* », « *[Shield 2]* », « *When I move, play a 1 Might Recruit unit token here* »). Quelques-uns ne le sont peut-être pas (« *I am a Mech* », « *My hold effects are also conquer effects, and vice versa* », « *Your spells and abilities deal 3 Bonus Damage (while this is attached)* »). Un texte qui résiste sort en **diagnostic nommé** dans les rapports, jamais en devinette — voir Critères. |
| Les trois rapports (`report-unresolved`, `report-unparsed`, `report-gaps`) et `AstAssembler` qui recopie `_unparsedContext` | **Mettre à jour** : les trois lisent **les deux sections**. La leçon de la task-04 est écrite dans `CLAUDE.md` : `report-unparsed` a annoncé zéro sur un corpus qui jetait ~300 restrictions parce que l'assembleur ne recopiait pas un champ. Un test doit prouver qu'un `_unparsedContext` dans l'Effect Text **est** vu. |
| `RiftboundEffectCompiler` / `RiftboundCardAstReader` (moteur) — lisent `abilities` | **Conserver — et le prouver.** L'Effect Text est **inactif** hors attachement (136.2.b) et le moteur n'a pas d'attachement (`[Equip]` refusé, `unsupported_keyword`). Le compilateur ne lit donc PAS la nouvelle section : la liste jouable (`RiftboundPlayableCardsTest`, 24 / 27) et `riftbound:effects:coverage` (12 compilations, 61 exécutables, 1 107 refus) doivent être **inchangés**, et un test le tient — un gear dont l'Effect Text « *When I move, play a token* » serait compilé comme sa propre capacité serait exactement le faux silencieux que la doctrine interdit. |
| `InteractionIndexBuilder::indexCard()` — lit `trigger.events`, `fromZone`, `effectId`… ; `grantedKeywordId` lu **après** le `continue` | **Mettre à jour** (tranche 2) : parcourir aussi la section Effect Text ; **déplacer** la lecture de `grantedKeywordId` **avant** le `continue` — 112 nœuds sur 92 cartes, `keyword:` n'a jamais été écrit, `roadmap.md#etape-12` l'affirmait faux (note datée du 2026-08-17). |
| `RiftboundDeckInteractions`, `ChainCeiling`, `ChainLink`, `ChainYield`, `NodeEffect` | **Conserver, vérifier** : ils lisent l'artefact ; s'ils parcourent `abilities` par le nom, ils ne verront pas la section — dire lesquels doivent la voir (le plafond et le lien, oui : un écouteur d'Effect Text est un écouteur) et lesquels non. |
| `RiftboundBoardKpi` — KPI 18 (`might` en base), KPI 21 (`combatModifiers`, modificateurs lus dans l'artefact), KPI 24 (tokens) | **Mettre à jour le 21, pas le 18** : voir tranche 3. |
| `resources/deck-baseline/riftbound.json`, `.playbook.json` ×26, `riftbound:deck-analyse:remeasure`, `kpi-board.md` (chiffres publiés) | **Régénérer et publier le diff**, chemin par chemin, avec ce qui l'a déplacé. Aucun de ces fichiers ne bouge en silence. |
| `RiftboundCardImporter` — idempotent, rejoué par `make db` | **Mettre à jour** (les deux colonnes), et garder le test qui balaie tous les importeurs pour `banned` / `card_legality`. |

## La forme — ⚖️ rendu, ne se rouvre pas

**Le Might Bonus** est une **caractéristique imprimée** (137.1) : `mightBonus: int|null` sur la
carte normalisée à côté de `might`, une colonne sur `CardRiftbound`, **rien dans l'artefact**.
`+0` est une valeur (137.2 : « *can be +0* »), `null` veut dire « la carte n'en a pas » — les deux
ne se confondent pas.

**L'Effect Text** est **du texte de capacités** (136.2 : « *can contain additional Abilities* »),
donc il passe par la grammaire — mais **pas** dans `rules.text` :

- concaténé au Rules Text, « *When I move* » se lirait comme le Move du gear, « *[Tank]* » comme
  un mot-clef du gear, et 40 artefacts sortiraient **structurellement valides et sémantiquement
  faux** — le piège de `docs/CARDAST.md`, invisible aux trois rapports ;
- la 136.2.c en fait les capacités de la carte **porteuse**, inactives autrement (136.2.b), et la
  136.2.d dit que « *this* » y désigne l'attachement quand « *I* » désigne le porteur.

Donc : `rules.effectText: string|null` sur la carte normalisée, et dans l'artefact une **section à
part**, `effectTextAbilities: AbilityNode[]` (requise, vide pour toute carte sans Effect Text),
analysée par **la même grammaire** que `abilities` — pas de second parseur, pas de second
vocabulaire. Le nom porte celui de la règle. Le `$comment` de tête du schéma (« *CardAst encodes
ONLY the semantics of rules.text* ») est corrigé pour dire « of `rules.text` and, in its own
section, of the Effect Text (136) ». `computedFromRulesTextHash` couvre les deux textes quand
le second existe (sinon inchangé — les 1 140 cartes sans Effect Text gardent leur hash) ; son
`$comment` le dit. Un `DiagnosticNode` doit pouvoir dire **de quelle section** il parle — un
`abilityIndex` seul est ambigu dès qu'il y a deux listes ; la forme (un champ `section`, ou un
`abilityIndex` négatif refusé) est au choix de l'agent, mais elle est **testée**.

**L'index** lit la section comme il lit `abilities` — un écouteur d'Effect Text **est** un
écouteur, un producteur d'Effect Text **est** un producteur —, et la condition d'attachement se
tient par ce que l'index sait déjà dire : la carte **fournit `event:attach`** par son `[Equip]`
(elle le fait déjà), et ses capacités d'Effect Text agissent derrière ce fait, comme une capacité
déclenchée agit derrière son déclencheur. C'est la doctrine du plafond (`#etape-12-plafond`) —
une branche conditionnelle compte, elle est atteignable — et elle s'applique telle quelle. Aucun
champ nouveau dans `InteractionIndex.json` **sauf si la mesure montre qu'un lecteur en a besoin**,
auquel cas c'est un rapport, pas une décision d'agent.

## Spécification

### Tranche 1 — la donnée entre (normalisation, entité, fiche, schéma, artefacts)

1. `RiftboundCardNormalizer` : `rules.effectText`, `mightBonus`. `Shadows of the Past`
   (`effect: "1"`) écarté et journalisé dans le rapport de la commande.
2. `cards.normalized.json` régénéré ; **le diff est publié dans le message de commit** — combien
   de cartes, quels champs.
3. `CardRiftbound::$mightBonus`, `::$effectText`, migration, importeur, fiche de carte.
4. Schéma **2.151** : `effectTextAbilities`, `$comment` de tête, `computedFromRulesTextHash`,
   `DiagnosticNode` avec sa section. Le fichier `Schema/README.md` s'il décrit les versions.
5. `GenerateCardAstCommand` + `AstAssembler` : assembler les deux textes ; journal
   `var/cardast-run.json` enrichi (cartes à Effect Text, diagnostics par section).
6. Les trois rapports lisent les deux sections. `report-gaps` garde ses **3 sites
   SILENT_DISCARD** — n'en supprimer aucun ; en ajouter un si un parseur consomme un morceau
   d'Effect Text sans le représenter.
7. Grammaire : étendre pour les 31 textes **là où une règle fonde le nœud** ; ce qui résiste
   reste en diagnostic nommé, et la liste des cartes qui résistent est dans le rapport de fin —
   c'est Raulnet qui décide ce qu'on en fait, pas l'agent.
8. `make ast-report` avant / après : `report-unresolved` doit rester à **zéro sur `abilities`**
   (rien de ce qui parsait ne doit cesser de parser — le hash des 1 140 cartes sans Effect Text
   ne bouge pas, leurs artefacts non plus, et un `diff` sur le dossier le prouve) ; sur
   `effectTextAbilities`, chaque nœud non résolu est **compté et nommé**.
9. Le compilateur ne lit pas la section : `RiftboundPlayableCardsTest` inchangé,
   `effects-coverage` inchangé (les trois tableaux), un test qui le tient.

### Tranche 2 — l'index voit

1. `InteractionIndexBuilder` parcourt `effectTextAbilities` comme `abilities` ; `keyword:` écrit
   (déplacement de la lecture de `grantedKeywordId`).
2. `riftbound:index:build`, puis mesure **avant / après**, publiée : nombre de clefs, de cartes par
   clef pour `event:move_completed`, `event:conquered`, `event:held`, `event:attach`, et toutes
   les clefs `keyword:*` (attendu : `ganking` 28, `assault` 25, `deflect` 20, `shield` 11,
   `temporary` 8, `tank` 7, `repeat` 3, `flow` 2, plus `weaponmaster` par la Legend d'Azir).
3. `riftbound:deck:interactions` sur les 36 decks : la colonne `keyword` cesse d'être à zéro **si**
   une carte exige un mot-clef (aujourd'hui aucune — le dire si ça ne bouge pas, ce n'est pas
   un échec), et les 15 decks à Equipment gagnent ou non des appariements — tableau avant /
   après, deck par deck.
4. **Le deck de contrôle** : `riftbound:deck:interactions --deck="Azir Emperor Of The Sands
   Germany Rocklho" --detail` doit montrer `event:move_completed` avec `sfd-177-221` (Azir,
   Sovereign) → `sfd-153-221` (Eye of the Herald). Puis `riftbound:playbook:derive
   --deck=… --candidates` : la candidate existe, sa nature est `trigger_enabling`, son lien
   (14.1) est mesuré — **le publier tel quel**, `practical`, `nominal` ou `indeterminate`.
5. `riftbound:playbook:derive` sur tout le corpus : diff des 26 fichiers existants (attendu : la
   plupart inchangés — le dire fichier par fichier s'ils bougent, et pourquoi), et le 27e si Azir
   en obtient un. **Si la dérivation refuse encore Azir**, c'est un résultat : dire quel motif
   (`out_of_hand` ? `practically_inert` ? autre) et s'arrêter là — l'instruction en discute
   déjà le cas `out_of_hand`, qui est une décision de Raulnet.

### Tranche 3 — les KPI voient le Might Bonus

1. **KPI 21** (`combatModifiers`) gagne une facette **imprimée** : `equipment: {copies, cards,
   bonusTotal, byBonus: {…}}` — les exemplaires d'Equipment du main deck, la somme de leurs Might
   Bonus, la distribution. Lu depuis `CardRiftbound::mightBonus`, comme le 18 lit `might`. **Pas
   d'addition avec le Might imprimé du 18** : un bonus se porte, il ne se pose pas — la 434.1.d
   dit que c'est le Top-Most Card qui est modulé, et un deck sans unité (Azir : `unitCopies` 1)
   n'a rien à moduler sans ses tokens. Le KPI compte, il n'estime pas.
2. **KPI 18** inchangé. **KPI 24** inchangé.
3. `kpi-board.md#kpi-21` documenté (le fondement 137/434.1.d, ce que la facette dit et ne dit
   pas), la ligne `<!-- remeasure: -->` étendue si un chiffre est publié.
4. `riftbound:deck-analyse:remeasure` : **384 valeurs, 0 écart** avant d'ajouter la publication ;
   puis les nouvelles valeurs publiées avec leur ligne de remesure.
5. `app:deck:baseline` : le diff a **des chemins apparus** (la facette) — c'est le cas
   **justifié**, à écrire dans le commit avec le même contrôle que le 36e deck (identités des
   chemins existants inchangées, 0 valeur déplacée hors des nouveaux chemins).

### Tranche 4 — la confrontation, sur le deck de contrôle

Si Azir a un playbook après la tranche 2 : `riftbound:mulligan:measure` en croisé, protocole de
l'étape 13 (20 000 parties par case, adversaire `Zed Champion Deck`, les quatre blocs,
`keeps_for:…` contre `keep` et `unplayable_first_turn`), et `--chain1=event:move_completed` sur
les politiques génériques. Publier dans `limits.md#derivation-contre-guide-azir` une sous-section
datée « ce que la task-20 a changé », **sous** l'instruction et sans la réécrire (« un chiffre
remplacé en silence ne dirait pas ce qui l'a déplacé »), avec le tableau croisé et la lecture
par colonne. **Le guide dit que le mulligan cherche un gear à 1** — si le critère dérivé dit
autre chose, c'est un écart à instruire, pas à écraser.

Si Azir n'a pas de playbook : la même sous-section dit pourquoi, chiffres à l'appui, et s'arrête.

## Critères d'acceptation

- **Normalisation** : test unitaire — un Equipment de la source rend `effectText` et
  `mightBonus` ; une carte sans les champs rend `null` / `null` ; `effect: "1"` rend `null` et
  une ligne de journal ; `+0` rend `0` et pas `null`.
- **Entité / importeur** : test DB — après import, `B.F. Sword` a `mightBonus = 3` et
  `effectText = null` ; `Eye of the Herald` a `mightBonus = 0` et son Effect Text ; le test
  « aucun importeur n'écrit `banned` » reste vert.
- **Schéma / artefacts** : `effectTextAbilities` requis et validé ; un test assemble
  `Eye of the Herald` et trouve **une** capacité déclenchée `move_completed` → `create_token`
  dans `effectTextAbilities` et **zéro** dans `abilities` (qui ne porte que le `[Equip]`) ; le
  diagnostic d'une section se distingue de l'autre ; les 1 140 artefacts sans Effect Text sont
  **byte-identiques** avant / après (à `schemaVersion` et au champ vide près — dire lequel).
- **Rapports** : un `_unparsedContext` posé dans l'Effect Text est vu par `report-unparsed`
  (test qui rougit si l'assembleur ne le recopie pas) ; `report-gaps` conserve ses 3 sites.
- **Moteur** : `RiftboundPlayableCardsTest` inchangé (24 / 27) ; `riftbound:effects:coverage`
  inchangé sur ses trois tableaux ; un test tient que le compilateur ignore
  `effectTextAbilities`.
- **Index** : `keyword:weaponmaster` contient `sfd-197-221` ; `event:move_completed` en
  `requires` contient `sfd-153-221` ; le deck Azir apparie `sfd-177-221 → sfd-153-221`.
- **KPI** : la facette du 21 vaut, sur Azir, `copies 16, bonusTotal 19` (3×3 + 3×1 + 3×1 + 3×0 +
  3×1 + 1×1 = 19 — le message du commit `c442f8c` disait 21, c'était une erreur d'addition ; le
  test le tient carte par carte) ; `remeasure` 0 écart sur les
  384 valeurs existantes.
- **Suite complète** : `make test` vert, `make stan` sans nouveau finding, `make cs-check`
  propre, `make ast-report` lu et rapporté, `make js` non concerné.

## Hors périmètre — nommé, avec ce qui le débloque

- **La condition `event_occurred` en `requires`** (cause 2 de l'instruction, 14 cartes) et la
  **clef typée** « une carte *avec le tag Equipment* est jouée » : une décision de forme sur
  l'index (`condition_enabling`), à poser à Raulnet séparément — pas ici, sinon la task mesure
  deux changements à la fois et le diff ne dit plus lequel a bougé quoi.
- **« Pour chaque Equipment que vous contrôlez »** (cause 4, `Arise!`) : troisième rôle,
  `CardKnowledge`.
- **Le motif `out_of_hand`** et la chaîne à bout garanti : décision de Raulnet, instruite dans
  `limits.md#derivation-contre-guide-azir-garanti`. La task **rapporte** si elle le rencontre.
- **L'attachement dans le moteur** (716, 818, 819, 821) : le jour où `[Equip]` sera joué,
  `effectTextAbilities` sera la section que le compilateur active **sur le porteur** — c'est
  pour ça qu'elle est à part. Rien de tout ça ici.
- **Un texte d'Effect Text que la grammaire ne fonde pas** : reste en diagnostic, listé, décidé
  après.

## Méthode

Agent Opus, **worktree** (la task touche `src/`, le corpus normalisé et le schéma — le serveur de
dev exécute l'arbre principal). Leçons écrites : `vendor/` copié **depuis le conteneur**,
artefacts CardAst et `InteractionIndex.json` régénérés dans le worktree (non suivis), `make test`
marche depuis le worktree en conteneur. Quatre tranches = quatre commits au moins, chacun avec
ses mesures. Rapport de fin : **les découvertes en premier**, puis les chiffres avant / après, puis
la liste des textes qui résistent.

## Journal des .agent

Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le 2026-09-04 (task-62), mot pour mot.

# The three CardAst health reports — run all of them before/after any grammar change, and
# measure the whole corpus, not just the card you touched.
#   report-unresolved: nodes the grammar could not build at all. ZERO on the Rules Text, and it
#                      MUST stay there. It is no longer zero corpus-wide since 2026-08-17: the
#                      Effect Text (rule 136) became its own artifact section that day, and **6
#                      diagnostics on 5 cards** live in it — every one carries `section:
#                      effect_text`, which is exactly what that field is for. A diagnostic that
#                      appears with `section: rules_text` is a regression; one in the other
#                      section is a text the grammar does not found yet, listed by name in the
#                      task-20 report and awaiting a decision, never a silent guess.
#   report-unparsed:   nodes it did build while dropping part of their text into
#                      `_unparsedContext`. Also ZERO since 2026-08-06 — it went 21.4% ->
#                      15.2% -> 8.2% -> 0 (docs/CARDAST.md). It is therefore a SECOND
#                      regression guard now, not a progress metric: it must stay silent
#                      too, and it can no longer tell you whether a change helped.
#   ALL THREE AT ZERO IS NOT "THE CORPUS IS CORRECT". A structurally valid artifact can be
#   semantically wrong, and nothing here looks for a schema field left `null` that should be
#   filled. The cost-reduction grammar was instrumented on 2026-08-07 for exactly that:
#   the two cards read by hand (`Battering Ram`, `Shadowblade Lurker`) turned out to be
#   **11**, the nine others found only by the site nobody had asked for. Fixed the same day
#   (12 artifacts), leaving one card whose condition nothing can represent. report-gaps
#   therefore sits at SIX SILENT_DISCARD sites and NOT at zero, on purpose: it is what a
#   priced, named loss looks like, and the CARD counts must go DOWN, never up. Adding a
#   site is how a loss stops being invisible — never delete one to get the report green.
#   The third site (TriggerClauseParser::subjectRestriction, 93 cards, 2026-08-13) is the
#   biggest ever priced, and it proved the warning above the hard way: the trigger-subject
#   grammar found ~300 trigger restrictions being dropped with ALL THREE reports silent —
#   the parser put the rest of the clause in `_unparsedContext`, and the assembler never
#   wrote that field into the artifact report-unparsed reads.
#   A FOURTH site since 2026-08-25 (task-27): ModifierGrantParser::trailingClause, 13 cards,
#   the second most expensive. It prices whatever follows an arithmetic grant's amount and
#   that nothing reads. It was posted for ONE card — `En Garde`, whose "then an additional
#   +1 [M] this turn if …" vanished whole — and instrumenting it found FOURTEEN, across TEN
#   unrelated idioms; the card it was posted for was one line in fourteen, and is repaired in
#   the same commit (hence 13). Two things it teaches, both new: a site can price losses that
#   point in OPPOSITE directions — `En Garde` applied LESS than its card, while five others
#   ("Other friendly units have +1 Might HERE") apply MORE, the unsafe way — and three cards
#   were deliberately EXCLUDED from the tariff ("(including me)", whose meaning the model
#   already carries), because a site that over-reports by three is exactly the kind of wrong
#   number this journal exists to prevent.
#   IT IS DOWN TO **8 CARDS** SINCE 2026-08-29 (task-43, slice 1), and the five that left are
#   exactly the ones that were losing in the UNSAFE direction — "Other friendly units have
#   +1 Might HERE" (`Darius, Executioner` x4, `Garen, Commander`), whose artifact wrote a
#   GLOBAL bonus where the card bounds it to a Location. The word is now handed back to the
#   TARGET, under a predicate the corpus already carries on 102 artifacts and the engine
#   already reads. A SITE GOES DOWN BECAUSE A LOSS WAS REPAIRED, never because it stopped
#   being counted: the three other sites are untouched, tete pour tete, and the eight that
#   remain are eight other idioms — the site was never one loss, it was ten.
#   NOTHING ELSE MOVED, and that is the measurement rather than a hope: exactly 5 artifacts
#   differ corpus-wide (one line each, purely additive), and `effects:coverage --format=json`
#   is identical TO THE BYTE — 19 / 123 / 1 038. A grammar that says MORE does not make the
#   engine play more: these five stay refused under `unsupported_ability: static`, which is
#   what slices 2 to 4 of that task are for.
#   See document/deck-analyse/roadmap.md#etape-11-onze.
#   report-gaps:       everything the pipeline skipped, dropped, collapsed or left
#                      unresolved, WITH the cards. Half of it is read from the run journal
#                      `riftbound:ast:generate` writes on EVERY run (var/cardast-run.json):
#                      a card the generator gave up on and why, an id the corpus lists
#                      twice, and every clause a parser consumes ON PURPOSE without
#                      representing it (SILENT_DISCARD — instrumenting it priced the bare
#                      `here` skip at 77 cards and got it fixed). The other half is a scan — orphan
#                      artifacts, and a pronoun whose antecedent was never resolved.
# all support: --format --output=FILE --fail-on-find

### La dérivation contre le guide d'Azir — le REFUS, et ce que l'Effect Text en a fermé — déménagé de `.agent/plan-de-deck.md`

- [ ] **La confrontation « dérivation contre guide », SECONDE fois — et c'est un REFUS (2026-08-17).**
      `azir_emperor_of_the_sands_germany_rocklho`, 36e liste, déposée par Raulnet **avec** la
      transcription du débrief vidéo qui la commente — le deck vainqueur du premier tournoi
      européen. La dérivation ne lui trouve **aucune** chaîne `trigger_enabling` (une seule clef,
      `zone:self:battlefield`, de coût : les tokens nourrissent `Deathgrip`), donc pas de playbook,
      là où le guide décrit trois moteurs et un mulligan en toutes lettres. C'est le premier deck à
      plan décrit ailleurs qui tombe dans les « sans chaîne » (9 → 10), et exactement le cas que le
      contrat existe pour attraper.

      **La première cause n'est PAS la dérivation, c'est le corpus normalisé** :
      `RiftboundCardNormalizer` ne lit ni `effect` ni `mightBonus`, les deux champs de la source qui
      portent l'**Effect Text** (règle 136) et le **Might Bonus** (137) des Equipment (150.2). Mesuré :
      **40 cartes** — la totalité des Equipment du corpus —, 32 Effect Texts absents du texte
      normalisé sur 32, 15 decks sur 36 concernés, et sur ce deck **16 exemplaires sur 39**
      (+19 de Might Bonus, 9 par les trois B.F. Sword ; `Brutalizer`, `Doran's Shield [Tank]`, et surtout
      `Eye of the Herald` — « *When I move, play a Recruit token* » — l'**écouteur** de la seule
      chaîne `event:move_completed` que ce deck aurait, `Azir, Sovereign` la fournissant déjà).
      Trois autres causes, plus bas dans la pile : une condition `event_occurred` (« *use only if
      you've played an Equipment this turn* », la Legend) n'entre jamais en `requires` — 14 cartes,
      18 occurrences, la colonne `condition_enabling` toujours vide ; `keyword:` n'est **écrit par
      personne** (112 nœuds `grant_keyword` sur 92 cartes, la lecture est placée après un
      `continue` qui l'écarte — et l'étape 12 affirmait le contraire) ; et « *pour chaque Equipment
      que vous contrôlez* » (`Arise!`) est le troisième rôle déjà tarifé sur Rhasa.

      **Le point 1 est un chantier à cadrer, avec un ⚖️ avant une ligne de code** : où vont l'Effect
      Text et le Might Bonus dans l'artefact. Pas dans `rules.text` — la 136.2.c en fait les
      capacités de la carte **porteuse**, inactives autrement (136.2.b), et « *this* » y désigne
      l'attachement (136.2.d) : concaténé, « *When I move* » se lirait comme le Move du gear, et la
      grammaire produirait 40 artefacts structurellement valides et sémantiquement faux. La forme
      rule-grounded est une **section à part** de la carte normalisée et de l'artefact, analysée par
      la même grammaire, plus un champ numérique nullable pour le bonus, fondé sur la 137. Ensuite
      seulement l'index a sa question : ces capacités produisent et écoutent **sous condition
      d'attachement**, donc derrière un `event:attach` — l'`[Equip]` de la carte, ou le
      `[Weaponmaster]` que la Legend de ce deck donne à ses tokens (821.1.b).

      Rien n'a été écrasé : `remeasure` 384 valeurs / 0 écart, aucun dictionnaire complété, le
      normaliseur intact, aucun playbook écrit à la main. La moitié mesurable est publiée avec — le
      critère générique **sature** sur cette liste (0,9923 de mains jouables T1 sans mulligan, 15
      cartes à 1 sur 39) et `unplayable_first_turn` y mulligane trois mains sur quatre en écartant
      précisément les 3+ que le guide nomme (`Arise!`, `B.F. Sword`). L'instruction complète :
      `document/deck-analyse/limits.md#derivation-contre-guide-azir`.

      **RÉPONDU LE MÊME JOUR PAR LA TASK-20, ET LE REFUS TIENT — sous un motif plus précis.**
      Les points **1 et 3** sont fermés : l'Effect Text (136) et le Might Bonus (137) entrent dans
      le corpus, avec la forme que le ⚖️ avait tranchée — carte normalisée, deux colonnes
      d'entité, fiche de carte, et une **section à part** de l'artefact (`effectTextAbilities`,
      schéma **2.151**) analysée par la même grammaire ; et `keyword:` est enfin écrit (la lecture
      de `grantedKeywordId` était placée après un `continue` qui la rendait inatteignable,
      `provides` 55 → **67 clefs**). Les points **2 et 4** restent ouverts, délibérément.

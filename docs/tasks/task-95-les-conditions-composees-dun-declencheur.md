# Task 95 — les CONDITIONS COMPOSÉES d'un déclencheur (383.2.a, 383.3.a.3) : « *When you play me **or when I hold*** »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 13 (la première) — affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A) ; T1 est de la
GRAMMAIRE et précède tout.** Zéro JS/CSS ; **le schéma CardAst monte** (2.159) ; **le schéma
Boardgame ne monte pas** — un rang de capacité reste un rang, et c'est la raison du ⚖️ n°1.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6a730a4e`, 2026-09-07)

`trigger_subject_unknown:unrecorded/any` — **26 cartes** « première », 24 seul obstacle, 10 textes
distincts, en tête du backlog depuis le plan 11 et reportée deux fois. **Aucune ne manque d'un
émetteur** : `attach`, `returned`, `conquered`, `held` et `gains_defender_designation` ont chacun le
leur. Le refus est purement grammatical, et **cinq causes** le produisent, dont une pour la moitié
des cartes :

| cause | cartes | ce que la carte écrit | ce que la grammaire en fait |
|---|---|---|---|
| **B — une phrase, DEUX conditions** (« *or when* », « *and when* ») | Ivern `unl-051-219`, Ornn `sfd-058-221`, Sett `ogn-164-298`, Kennen `ven-135-166`, Teemo `ogn-121-298` | « *When you play me **or when I hold*** », « *When I'm played **and when I conquer*** », « *When you play me **or I attack*** », « *When I defend **or I'm played from [Hidden]*** » | la seconde condition disparaît **en silence** (`TriggerClauseParser:171-179` ne compose que « *or VERBE* ») ; Teemo est la forme aggravée : le « *from [Hidden]* » de la condition perdue est recollé en `restrictions[]` sur la PREMIÈRE, ce qui dit « ET » à la place de « OU » |
| **B′ — un verbe, DEUX objets** | Gentle Gemdragon `unl-104-219` | « *When you play **me or another Dragon*** » | `TargetPhraseParser` ne lit pas un « or » interne à l'objet |
| **B″ — un ordinal caché derrière un « or »** | Jayce `ven-068-166` | « *When you play me **or the first time you play a non-token gear each turn*** » | `stripRestrictions()` cite cette carte en commentaire : le « or » s'interpose devant l'ordinal |
| **A — un objet qui est un PARTICIPANT** | Aphelios `sfd-049-221`, Jax `sfd-119-221` | « *When you attach an Equipment **to me*** » | « *an equipment to me* » n'est ni un self-word ni un objet parsable |
| **C — un lieu hors vocabulaire, voix passive** | Ripper's Bay `unl-214-219` | « *When a unit here is returned **to a player's hand**, **that player** may pay…* » | `hand` n'est dans aucune `PLACE_PHRASES`, et « *that player* » est un rôle que `reference` ne connaît pas |

```
383.2.    Triggered Abilities have a Condition and an Effect.
383.2.a.  The Condition is the clause with When, At, or the Nth Time.
383.3.a.3 … Ornn, Blacksmith reads "When you play me or when I hold, look at the top 4 cards of
          your Main Deck…" …
383.1.    … An ability triggers once for each time its condition is met …
383.1.b.  If an ability triggers "the [Nth] time" something happens …
434.1.a.1 One card will be designated as the one being Attached … The other will become the
          Top-Most Card.
```

**La 383.3.a.3 cite Ornn mot pour mot comme UNE capacité** dont la Condition tient deux clauses —
elle ne dit pas comment les séparer, et c'est le vide de règle que la grammaire hérite. Ce que le
schéma doit pouvoir dire est « une capacité, N conditions », et c'est le ⚖️ n°1.

## Mesure d'entrée (à rejouer)

`make ast-report` (les trois : `unresolved` 1 ligne `rules_text` — Sacred Protector, task-89 ;
`unparsed` 0 ; `gaps` 6 sites) et **`var/cardast-run.json` → `silentDiscards`** : le site
`TriggerClauseParser::subjectRestriction` journalise **38 cartes**, c'est LE chiffre de cette task ;
coverage sur le `main` du lancement ; `make mechanics-backlog`. `game:measure` : Lux/Garen
(référence depuis la 92 : 16-14, 15 239 pas, doit rester identique — aucune porteuse) ;
**Teemo Turbo Tempo / Kai'Sa** (Teemo ×3) et **Ornn Poro Attack Force / Voilbear Dragon Storm** (Ornn,
Gentle Gemdragon ×3) 30 parties avant/après ; Kennen Draft et Shen portent Kennen, Jayce Aurora
Blue 1 porte Jayce, Best Of Ivern porte Ivern.

## Ce qui existe, `fichier:ligne`

- `Ast/Grammar/TriggerClauseParser.php:158-168` (sujet par `TriggerSubjectParser`, verbes par
  `TriggerVerbMap::match()`), `:171-179` (la boucle « *or VERBE* » → `events[]`, `logic: or`, mais UN
  `subject`/`reference` pour toute la clause), `:181-208` (un second scan pour « *or at the start
  of* » — la preuve que le point de composition est étroit à dessein) ;
- `Ast/Grammar/TriggerSubjectClassifier.php:195-244` `classify()` → `stripRestrictions()` `:438` →
  `readObject()` `:398-424` (le point d'échec de A, B′, B″) → `journalDiscard()` + `unrecorded`
  `:241-243` ; docblock `:124-139` : « *20 cartes, 8 phrasings* » ; `RESTRICTION_PHRASES`
  (`['from','hidden'] → {kind: origin}`) ; `:462-469` cite `ven-068-166` ;
- `Resources/Schema/CardAst.schema.json:3744` `TriggerNode` (`subject` requis depuis 2.150,
  `reference` = ReferenceNode|TargetNode), `:3792` `TriggerSubjectNode` (`object` ∈ self/filtered/
  any/unrecorded ; commentaire `:3833` : une 5ᵉ valeur `none` a été écrite puis **retirée**) ;
  `AstAssembler::SCHEMA_VERSION = '2.158'` ;
- `Service/GameSetup/RiftboundEffectCompiler.php:2691-2711` `subject()` → `TriggerSubjectUnknown` ;
  `:253-258` `MATCHABLE_ROLES = [controller, self, opponent, none]` ;
  `RiftboundTriggerDetector::matches()` `:854-916` (rôle, source, battlefield, circonstances, rang,
  objet filtré — sur UN sujet) ;
- `Game/Trigger/GameEvent.php` : `Attached` `:347` (434), `Returned` `:840` (124.1, « *aucune règle
  ne nomme un retour en main* »), `Conquered` `:603`, `Held` `:145`, `GainsDefenderDesignation` `:522`.

## Spécification — trois tranches, un commit chacune

### T1 — la grammaire (schéma CardAst 2.159)

1. **⚖️ n°1 — la FORME d'une capacité à N conditions** : **option A (recommandée)** —
   `TriggerNode` gagne **`alternatives[]`** (0..n), chaque entrée portant son propre `{events,
   logic, subject, reference, restrictions}` ; les champs de tête restent la PREMIÈRE condition, donc
   un artefact 2.158 se lit « une seule condition » sans conversion, et **le rang de capacité ne
   bouge pas** — `abilityIndex` est adressé par les snapshots (`sourceAbilityIndex` 1.22,
   `delayedAbilityIndex` 1.39) ; **option B** — scinder en DEUX capacités `triggered` de même effet :
   la 383.3.a.3 lit Ornn comme UNE capacité, et toute capacité qui suit changerait de rang.
2. **`TriggerClauseParser` compose « *or when* », « *and when* », « *or I VERBE* »** en une
   alternative chacun, avec SON sujet, SA référence et SES restrictions — donc le « *from [Hidden]* »
   de Teemo tombe sur la seconde alternative et cesse de contraindre la première (la forme aggravée
   est le premier test), et l'ordinal de Jayce (`the first time … each turn`, famille B de la 71)
   se lit sur la sienne. **`AstDiscardJournal` doit descendre** : c'est le chiffre à publier.
3. **⚖️ n°2 — « *me or another Dragon* »** : **option A (recommandée)** — DEUX alternatives sur le
   MÊME événement (`self` ; `filtered {tags: [Dragon], excludes: self}`), la 383.1 faisant partir
   la capacité une fois par condition remplie — jouer Gemdragon ne remplit que la première ;
   **option B** — une cinquième valeur d'`object` (`self_or_filtered`) : le schéma en a déjà écrit
   puis retiré une (`:3833`), et le détecteur devrait comparer deux choses sous un mot.
4. **⚖️ n°3 — « *attach an Equipment to me* »** : **option A (recommandée)** — sujet `self` (c'est
   « me » que le fait atteint, 434.1.a.1 : le Top-Most) et une restriction de **PARTICIPANT**,
   `{kind: participant, filter: {cardTypeIds: [gear], tags: [Equipment]}}` — la seule restriction
   nouvelle de cette task, lue contre `participantInstanceIds` d'`EmittedEvent` ; **à MESURER
   d'abord** sur `GameEvent::Attached` : lequel des deux est la source et lequel le participant, et
   si `Attach` crie les deux ; **option B** — sujet `filtered` Equipment : le fait n'arrive pas à
   l'Equipment seul, et « *to me* » serait perdu.
5. **Ripper's Bay est HORS PÉRIMÈTRE, nommé** : la voix passive + un lieu `hand` + un rôle « *that
   player* » (le propriétaire du sujet) sont trois manques, aucun partagé avec les 25 autres.
6. `make ast-report` après régénération ; les artefacts qui bougent sont COMPTÉS (attendu : les
   9 textes de A/B/B′/B″ et leurs réimpressions, ≈ 24 fichiers) ; ADR (le 0057 ou le suivant
   libre) pour le schéma 2.159 ; **`CardAst.schema.json` et `docs/CARDAST.md`** disent la forme.

### T2 — le compilateur et le détecteur

7. `RiftboundEffectCompiler::subject()` lit chaque alternative comme il lit le sujet de tête —
   **même fonction, une boucle** — et refuse par le nom de l'alternative qui bute
   (`trigger_subject_unknown:alt:{n}:{object}/{location}`) ; `RiftboundTriggerDetector::matches()`
   répond vrai dès qu'UNE alternative est remplie, et la 383.1.b (le rang) se compte **par
   alternative** — le registre du tour (1.35) porte des faits, la question « *the first time* » est
   posée sur celle qui porte l'ordinal. **Une seule capacité part** même si deux alternatives sont
   remplies par le même fait (383.1 : « *once for each time its condition is met* » — un fait, une
   fois).
8. La restriction `participant` (⚖️ n°3) devient une septième circonstance lisible à côté de
   `turn_owner`, `window`, `ordinal` ; `origin`, `designation`, `event_qualifier` gardent leur refus.

### T3 — la mesure

9. Coverage avant/après, somme close des 26 (entrantes attendues : Ivern, Ornn, Sett, Kennen, Teemo,
   Gemdragon, Jayce, Aphelios, Jax et leurs réimpressions **si** rien ne bute au-dessus — Aphelios
   porte un `choose one that hasn't been chosen this turn`, Teemo un `reveal` + « *for each* », à
   nommer) ; `silentDiscards` 38 → N ; **Teemo/Kai'Sa** et **Ornn/Voilbear** avant/après ; Lux/Garen
   identique ; tests : Ornn part au `held` ET au `card_played`, Teemo part en défendant SANS venir de
   Hidden, Gemdragon part quand un AUTRE Dragon est joué et une seule fois quand elle l'est.
10. Documentation : ce dossier ; `docs/CARDAST.md` (la forme, et le journal des discards comme
    signal) ; `.agent/moteur.md` § « Les déclenchements » (le tableau des quatre questions gagne
    « et N alternatives », une phrase au présent) ; `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, `silentDiscards` avant/après, somme close 26, schéma CardAst 2.159 avec son
ADR, les artefacts qui bougent comptés, deux paires CPU publiées telles quelles.

## Hors périmètre — nommé

- **Ripper's Bay** (voix passive, `hand`, « *that player* ») ;
- **`event_qualifier`, `origin`, `designation`** — la 98 pour le premier, les deux autres attendent ;
- **ce qui bute AU-DESSUS du sujet** une fois lu (Aphelios « *hasn't been chosen this turn* »,
  Teemo « *for each card with [Hidden]* ») — nommé par son refus, jamais forcé ;
- tout JS/CSS.

---

## Livrée — 2026-09-07

Trois tranches, trois commits. Schéma CardAst **2.159**,
[ADR 0057](../adr/0057-schema-cardast-2-159-les-conditions-composees.md). Le schéma **Boardgame ne
monte pas** : un rang de capacité reste un rang, ce qui est la raison même du ⚖️ n°1.

- **T1 (grammaire)** — `TriggerNode.alternatives[]`, `TriggerAlternativeNode`, la septième sorte de
  `TriggerRestrictionNode` (`participant`), `TriggerSubjectClassifier::classifyStrict()`, et le
  split dans `TriggerClauseParser::splitAlternatives()`. Le compilateur refuse `alternatives` par
  son nom pendant cette tranche : les ignorer aurait fait partir la capacité sur la seule première
  clause, en silence.
- **T2 (moteur)** — `TriggerListener::$alternatives`, `RiftboundEffectCompiler::alternativeListeners()`
  (la MÊME fonction `subject()`, une boucle, un refus préfixé du rang), et
  `RiftboundTriggerDetector::matches()` qui répond dès qu'UNE clause est remplie et s'arrête là
  (383.1, « *once for each time its condition is met* »).
- **T3 (mesure)** — ce dossier, `.agent/moteur.md`, `docs/CARDAST.md`, et **un gel corrigé**.

<a id="mesures"></a>
## Mesures

### La grammaire

| | avant | après |
|---|---|---|
| `silentDiscards` — `TriggerClauseParser::subjectRestriction` | **38 cartes** | **13** |
| sites de rejet volontaire | 6 | **6** (aucun retiré) |
| `report-unresolved` | 7 diagnostics, 1 `rules_text` | **identique** |
| `report-gaps` | 6 sites | **identique** |
| artefacts qui bougent | — | **25 / 1 180** (`schemaVersion` et `binding_N` canonisés) |

Les 13 qui restent sont nommées : 7 un lieu hors vocabulaire, 5 une condition sur la SOURCE
(383.2.a.1), 1 un objet qu'aucun `TargetNode` ne sait dire. **Aucun site n'a été retiré pour rendre
le rapport vert.**

### La couverture

| | avant | T1 | T2 |
|---|---|---|---|
| jouables avec effet | 64 | 64 | **64** |
| exécutables sans effet | 353 | 353 | **360** |
| refusées | 763 | 763 | **756** |
| `trigger_subject_unknown` | 31 cartes | 6 | **6** |

**T1 ne bouge d'aucune carte, et c'est la mesure qui compte** : une grammaire qui dit PLUS ne fait
pas jouer le moteur davantage. Les 31 passent à 6 en **changeant de camp**, pas en s'ouvrant.

### La somme close des 24 cartes au plafond

Tenue par `RiftboundPlayableCardsTest::test_the_compound_condition_family_sums_to_exactly_these_lines()`.

| Cartes | Où elles vont |
|---|---|
| `Sett, Brawler` ×5, `Kennen, Keeper of Balance` ×2 | **ENTRENT** — exécutables sans effet |
| `Ivern, Nurturer` ×2, `Ornn, Blacksmith` ×2 | `unsupported_field:optional:reveal` — une couche plus bas |
| `Teemo, Strategist` ×4 | `unsupported_trigger_restriction:alt:0:origin` (419.1.a) |
| `Aphelios, Exalted` ×3, `Jax, Unrelenting` ×2 | `unsupported_trigger_restriction:participant` (⚖️ n°3, voir l'écart) |
| `Gentle Gemdragon` ×1 | `unsupported_trigger:alt:0:filter.tags` |
| `Jayce, Brilliant Inventor` ×2 | `unsupported_trigger:alt:0:filter.lacksNamedConditions` |
| `Ripper's Bay` ×1 | inchangée — **hors périmètre nommé** |

**Deux cartes de plus sortent du journal sans être dans les 26** : `Illaoi, Prophet of the Great
Kraken` (ven-109-166, ven-182-166), « *When you play me or when I score* », dont le premier obstacle
était ailleurs.

### Les remesures CPU contre CPU

30 parties chacune, graines 1..30, `deck_plan` des deux côtés.

| Paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 16-14, 15 239 pas | **16-14, 15 239 pas — identique** |
| `Teemo Turbo Tempo` / `Kai Sa …` | 1-29, 11 975 pas | **identique** |
| `Ornn Poro Attack Force` / `Voilbear Dragon Storm` | 25-5, 14 476 pas | **identique** |
| `Kennen Draft` / `Shen Champion Deck` | 2-28, 11 094 pas, 30/30 finies | **2-28, 12 429 pas, 30/30 finies** |

**Trois paires sur quatre ne bougent pas d'un pas**, et c'est cohérent : aucune ne joue une des sept
entrantes. La quatrième a été ajoutée pour cette raison même — `Kennen` est la seule entrante qu'un
deck du corpus joue (`Kennen Draft`, `Shen Champion Deck` ; `Sett` n'est dans aucun) — et elle joue
**63 cartes de plus** et **49 résolutions de plus** parce que sa seconde clause existe enfin.

<a id="le-gel"></a>
## Le gel que la quatrième paire a trouvé — et il est ANTÉRIEUR

La première remesure de `Kennen Draft` / `Shen Champion Deck` a rendu **10 parties terminées sur
30**, `awaiting: none`, `advance: false`, `status: in_progress` — le gel muet que
`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel` interdit de laisser passer pour une fin de partie.

**La cause n'est pas cette task** : `PlayCard::withdrawPendingAbility()` (383.3.a.2) appelait
`Boardgame::removeChainItem()` **nu**, qui retire Priority à tout le monde dès que la Chain se vide
(340.2) — là où les deux sorties par RÉSOLUTION repassent par `returnToAnOpenState()` depuis la
task-40. Une capacité déclenchée retirée **pendant un Showdown** laissait donc le détenteur du Focus
sans Priority, et plus personne ne pouvait faire avancer le plateau.

**Ce qu'il fallait pour l'atteindre** : une capacité déclenchée qui CIBLE, ouvre la Chain pendant un
Showdown, et n'y trouve aucune cible légale (355.8). `Kennen` écrit exactement ça — « *When you play
me **ou quand j'attaque**, you may pay [E]2 to [Stun] a unit* » — et sa seconde clause n'a commencé
d'exister qu'avec cette task.

`ChainProcess::withdraw()` porte le correctif, le Focus **ne passe pas** (346.1, la 383.3.a.2
déclarant la capacité « *to have not triggered* »), et un test l'affirme dans les trois valeurs.

## Écarts au cadrage — nommés

1. **⚖️ n°3, la moitié « lisible » n'est PAS livrée, et la mesure que le cadrage demandait dit
   pourquoi.** `Attach::perform()` (`Attach.php:112`) crie `GameEvent::Attached` avec **l'objet
   ATTACHÉ** en `sourceInstanceId` et **aucun participant** : ni le sujet `self` (« me », le
   Top-Most) ni la restriction `participant` n'ont quoi que ce soit à lire. La grammaire écrit donc
   la forme que le ⚖️ a tranchée (option A, 434.1.a.1) et le moteur la **refuse par son nom**,
   `unsupported_trigger_restriction: participant`, au lieu d'en faire une septième circonstance
   lisible comme l'annonçait le point 8. Ce qui la débloquerait est le Top-Most dans
   `participantInstanceIds` **plus** un moyen pour `EmittedEvent::concerns()` de distinguer les deux
   rôles : « quand je suis attaché » et « quand on m'attache quelque chose » sont deux lectures
   opposées du même fait, et l'union actuelle les confondrait.
2. **Une carte de plus est réparée au passage** : `TriggerSubject::fromReference()` **jetait** les
   `restrictions` sur une référence de rôle `self`. C'était déjà faux avant cette task pour toute
   clause de cette forme, et c'est ce qui faisait disparaître le « *from [Hidden]* » de
   l'alternative de Teemo.
3. **Une quatrième paire CPU** a été mesurée en plus des trois du cadrage, parce qu'aucune des trois
   ne joue une entrante — sans elle, la task se serait publiée « aucun changement » sur des parties
   qui ne pouvaient pas en avoir, et le gel ci-dessus serait passé.

## Hors périmètre — inchangé

`Ripper's Bay` (voix passive, un lieu `hand`, « *that player* ») ; `event_qualifier`, `origin`,
`designation` ; ce qui bute AU-DESSUS du sujet une fois lu ; tout JS/CSS.

# Task 95 — les CONDITIONS COMPOSÉES d'un déclencheur (383.2.a, 383.3.a.3) : « *When you play me **or when I hold*** »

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

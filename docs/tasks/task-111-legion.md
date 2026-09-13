# Task 111 — `[Legion]` (812) : la SECONDE capacité dépendante du corpus, lue au registre du tour

**Cadrée le 2026-09-14, plan 16 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-14
(options A, les recommandations — « on suit les recommandations en A et on peut les enchaîner »).** Zéro JS/CSS, **aucun schéma de partie** : ce que la 812.1.c demande de savoir
— « *une carte différente a-t-elle été Finalized par ce joueur ce tour-ci* » — est un fait que le
registre du tour porte depuis le schéma 1.35 (`Boardgame::turnLedger()`), et une capacité
dépendante se RELIT à chaque question, jamais stockée (`LevelAbility`, 824, task-64).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `3cc7b4ce`, 2026-09-14)

`unsupported_ability:static:triggered` — **8 cartes, toutes à obstacle unique**, et les huit sont
des `[Legion]` dont le texte dépendant est une capacité DÉCLENCHÉE « *When you play me* » :

| Carte | Le texte dépendant |
|---|---|
| `Dangerous Duo` (ogn-016-298) | give a unit +2 [M] this turn |
| `Darius, Executioner` (ogn-243-298, -a, sfd-236-221, -star) | ready me — **plus une passive à part** (« *Other friendly units have +1 [M] here* ») |
| `Scrapyard Champion` (ogn-020-298) | discard 2, then draw 2 |
| `Trifarian Gloryseeker` (ogn-217-298) | buff me |
| `Vanguard Captain` (ogn-218-298) | play two 1 [M] Recruit unit tokens here |

Les quatre effets dépendants sont **tous écrits** (modify, ready, discard/draw, buff, create_token —
tasks 19, 41, 96) : ce qui manque est la lecture du mot-clef, pas un handler.

```
812.1.    Legion is a Dependent Keyword.
812.1.b.1 Legion is functionally short for "If you have played another card this turn, this card
          gains [Text]."
812.1.c   As long as a card different than the one with the Legion ability has been Finalized by
          you on the same turn then the Dependent Ability is Active on the card with Legion.
812.2     All instances of Legion on cards a player controls are satisfied by that player playing a
          single card.
812.3     Legion, and whether or not a card has Legion, is a characteristic of the card and may be
          checked or referenced by other Game Effects.
```

**La grammaire l'écrit déjà comme une capacité dépendante** (`Ast/Grammar/KeywordAbilityResolver.php:35`,
`:93`) : un nœud `static` à condition `has_played_card_this_turn` dont le `grant` **dispatche sur la
forme du [Text]** — « *same dispatch as legion* » pour `level` (:37). C'est la raison du refus :
`PassiveAbility::friendlyGrantsIn()` lit la SORTE d'abord (`#lordre-des-refus`, :286) et refuse un
`static` dont le pas est un `triggered` par son nom. `[Level N]` (824) a la **même** forme et un
lecteur à lui, `LevelAbility` (`isDependentAbility()` :103, `grantsIn()` :123, `restrictionsIn()`
:178) — mais ses douze cartes portent des **accords** (Might, mot-clef), jamais une déclenchée.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/LevelAbility.php` — le modèle : une capacité dépendante RELUE à chaque calcul
  (`.agent/moteur.md`, « *la SEPTIÈME source* »), sa condition lue sur le joueur (`PlayerXpAtLeast`),
  jamais un `ActiveEffect` ;
- `Game/Trigger/TurnLedger.php:64` — les faits du tour courant, appendus au seul site d'émission
  (`Boardgame.php:1989`), vidés là où `scoredThisTurn` l'est ; **`card_played` y est crié à la
  résolution d'un sort et à la POSE d'un permanent** (419.4.a, task-72), avec le siège ;
- `Service/GameSetup/RiftboundEffectCompiler.php` — le compilateur des déclenchées
  (`TriggerListener`, les `alternatives` de la 95) ; `Game/Trigger/` — `RiftboundTriggerDetector`,
  qui lit un `TriggerListener` et décide si la capacité PART ;
- `Ast/Grammar/InEffectConditionParser.php:633` — le **même** `NamedConditionId`
  `has_played_card_this_turn` sert aussi des conditions d'effet (« *if you've played another card
  this turn* » : Noxian Guillotine, Battering Ram, Undying Legion…) — un second lecteur du même
  fait, à mesurer, pas à supposer ;
- `Game/TriggeredKeyword.php` (schéma 1.29, `sourceKeyword`) — les mots-clefs qui ÉCRIVENT une
  déclenchée (`temporary`, `hunt`, `quick_draw`, `vision`, `weaponmaster`) ; `[Legion]` n'y est
  pas, et **c'est un ⚖️** ;
- `tests/Plugin/Riftbound/Service/GameSetup/LevelAbilityTest.php`, `RiftboundTriggerDetectorTest`.

## Spécification — deux tranches, un commit chacune

### T1 — la lecture

1. **⚖️ n°1 — OÙ la condition de la 812.1.c se lit** : **option A (recommandée)** — au moment où
   la déclenchée PART (`RiftboundTriggerDetector`), comme une restriction de plus sur l'écouteur :
   le `TriggerListener` compilé depuis un `[Legion]` porte `dependsOnLegion: true`, et le détecteur
   ne fait partir la capacité que si le registre du tour porte un `card_played` du **même siège**
   pour une **autre** instance, ANTÉRIEUR au fait courant (812.1.c : « *has been Finalized … on
   the same turn* » — le « *When you play me* » de la carte elle-même ne compte pas, 812.1.c dit
   « *a card different* »). C'est la stance de `[Level N]` : relu à l'instant, jamais stocké, et
   l'ordre du registre porte l'antériorité (la 383.1.b, `#la-nieme-fois`). **Option B** — poser la
   déclenchée sur la Chain et la RETIRER à la résolution si la condition n'est pas remplie
   (383.3.a.2) : un item qui apparaît puis disparaît pour une capacité qui, par la 812.1.c, n'est
   pas Active — donc n'a jamais dû partir (383.2).
2. **Le `[Text]` dépendant se compile comme s'il était nu** — la 812.1.b.2 en fait une capacité,
   et `KeywordAbilityResolver` la range déjà dans le nœud ; ce qui change est **un** champ sur le
   `TriggerListener` et **un** test dans le détecteur. Un `[Legion]` dont le [Text] n'est PAS une
   déclenchée (une passive, une activée — 812.1.b.1 « *any text* ») garde son refus par son nom
   (`static:legion:{forme}`), zéro occupant au corpus pour la déclenchée, à mesurer.
3. **⚖️ n°2 — `sourceKeyword`** : **option A (recommandée)** — `TriggeredKeyword` gagne `legion`
   (schéma 1.29 : « *une valeur de plus dans un champ existant monte la version comme une clef de
   plus* », ADR 0023) — **c'est un schéma, 1.46**, parce que `ChainItem::$sourceKeyword` voyage dans
   un snapshot et que `TriggeredKeyword::from()` LÈVE sur une valeur inconnue. Il dit d'où vient
   l'item que le navigateur décrit, ce que `hunt` et `vision` disent déjà. **Option B** — ne pas le
   marquer : un item de Legion sur la Chain se lirait comme une déclenchée imprimée, et la 812.3
   (« *may be checked by other Game Effects* ») n'aurait aucune prise. Si A : ADR et ligne de la
   table de `.agent/database.md`, le docblock de `SCHEMA_VERSION` disant ce qu'un payload 1.45
   signifie (« *aucune déclenchée n'est née d'un `[Legion]`* »).
4. **⚠️ FINALISÉE N'EST PAS RÉSOLUE, et le registre ne crie pas ce que la 812.1.c demande** (posé
   par Raulnet le 2026-09-14, « définis-moi une carte finalisée »). La 812.1.c compte une carte
   **Finalized** — l'item a passé la 358 (Check Legality) et est devenu un Finalized Chain Item
   (329.3), que son effet ait eu lieu ou non. Or `card_played` est crié à la RÉSOLUTION d'un sort
   (419.4.a, task-72) : un sort **contré** (425) a été finalisé, quitte la Chain sans résoudre et
   **ne crie jamais `card_played`** — il compte pourtant pour `[Legion]`. Un permanent, lui, résout
   dès sa finalisation (337.2), donc son cri est au bon instant. **Ce que la T1 fait** : lire le
   registre sur le fait de la FINALISATION et non de la résolution — soit un fait existant crié à la
   358 (à mesurer : `GameEvent::Chosen` est crié à la finalisation, `#trois-engine-facts-de-moins`,
   mais par CIBLE et pas par carte), soit un fait de plus, `card_finalized` (329.3), crié par le
   site unique qui finalise (`ChainProcess::finalize()`), un cri par carte, avec son siège. S'il
   est ajouté : c'est une valeur de plus de `GameEvent` dans un champ que le registre du tour
   sérialise — **vérifier si `TurnLedger` relit les événements par un `from()` qui lève** ; si oui
   c'est une ligne de plus dans le même schéma 1.46, pas un second. Aucune capacité du corpus
   n'écoute « when a card is finalized » (à mesurer), donc le fait n'entre dans aucun déclencheur.
   Zéro occupant CPU attendu du cas contré (un siège CPU ne contre jamais — `pass_always`), à dire.
5. **812.2 est vraie sans une ligne** — chaque instance lit le même registre —, et **812.3 reste
   nommée** : « *has Legion* » comme critère d'une autre carte n'a aucun occupant lisible, à
   mesurer (`grep -l legion` sur les artefacts hors des huit).
6. Tests : un `[Legion]` joué en PREMIÈRE carte du tour ne part pas ; joué après une autre carte
   du même siège, il part ; une carte de l'ADVERSAIRE jouée avant ne compte pas (812.1.c « *by
   you* ») ; le registre vidé au tour suivant (1.35) ; **un sort du même siège CONTRÉ plus tôt dans le tour compte** (finalisé, pas résolu) ; `Darius` — la déclenchée dépendante ET sa
   passive indépendante coexistent.

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **77/446/657**) ; la somme close des huit ;
   `make mechanics-backlog` — la ligne `static:triggered` doit disparaître ou nommer ce qui reste ;
   **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen (référence
   **14-16, 17 270 pas**) et une paire dont une liste porte un `[Legion]` (Darius est dans plusieurs
   listes : à mesurer, `grep -l "Darius" Resources/Decks/*.txt`), avec le compte de déclenchées
   parties / retenues dans `session_decisions` et les snapshots. 0 gel.
8. Documentation : ce dossier (Livrée, `## Mesures`, `## Journal des .agent`) ; `.agent/moteur.md`
   — la table des sources de `LayersResolver` ne bouge pas (ce n'est pas une couche), une phrase
   sous « Les déclenchements » ; `.agent/database.md` si le schéma monte ; `make measures-index`.

## Hors périmètre — nommé

- **`has_played_card_this_turn` comme condition d'EFFET** (`InEffectConditionParser.php:633`) :
  le même fait, un autre lecteur (`BoardPredicate`, task-84) — à mesurer dans la T2 et, s'il a des
  occupants, à cadrer à part : ce dossier lit le registre pour une déclenchée, pas pour un pas ;
- **un `[Legion]` dont le [Text] est une passive ou une activée** — refusé par son nom, zéro
  occupant attendu ;
- **812.3**, « *has Legion* » lu par une autre carte — nommé, sans occupant connu.

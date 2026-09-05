# Task 82 — exécuter N FOIS : le nœud `repeat` (« *play four tokens* ») et le mot-clef `[Repeat]` (820)

**Cadrée le 2026-09-05, QUATRIÈME et dernière task du plan 9 (après la 81) — affectée à OPUS**
(`opus-moteur`, effort medium, en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec
recommandation, un troisième tranché par la règle.** Zéro JS/CSS ; **aucun schéma** pour T1, **un
champ de `ChainItem`** pour T2 (le nombre de Repeat payés — schéma +1).

**⚖️ CONFIRMÉS par Raulnet le 2026-09-06 (les recommandations, option A partout où une option est nommée).** Chaîne validée : 74 → 75 → 76 → 79 → 80 → 81 → 82, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

Le plan 9 disait « `cost_gated` + `repeat` », et le relevé sépare **deux mécaniques sous un même
mot**, dont aucune n'est un coût :

| ligne (`main e57ca3c8`) | première | seul obstacle | ce que c'est |
|---|---|---|---|
| `unsupported_node: repeat` | 14 | 14 | **un nœud de GRAMMAIRE** : « *Play four 1 [M] Recruit unit tokens* » = `repeat {times: 4, effect: create_object}` — 19 nœuds (11 × 2, 3 × 3, 3 × 4, 1 « *for each Equipment* », 1 « *until you reveal a unit* ») |
| `unsupported_ability: additional_cost:repeat` | 19 | 6 | **le mot-clef `[Repeat] [coût]`** (820) : un Optional Additional Cost payé à l'annonce, qui fait exécuter l'effet une seconde fois à la résolution, avec **sa propre salve de choix** (820.2.a) |
| `unsupported_ability: additional_cost:repeat:instances` | 1 | 0 | plusieurs `[Repeat]` sur une carte (820.3) |

```
820.1.   Repeat is an Optional Additional Cost keyword.
820.1.b. … a player may pay to execute the effect of their spells and abilities a second time.
820.1.c.1. The Cost is an Additional Cost to be paid during the steps of playing the spell or ability.
820.1.c.3. Each Repeat Cost can be paid only a single time.
820.1.d. … "You may pay [Cost] as an additional cost as you play this. If you do, execute the
         instructions of this chain item one additional time during resolution."
820.2.   … choices must be made at the usual time during the Make Relevant Choices step.
820.2.a. Choices made for the additional execution do not have to be the same as the choices made
         for the initial execution. [Rocket Barrage : deux modes, deux cibles, dans l'ordre]
820.3.   Multiple instances of Repeat can be paid for separately.
```

**Ce que les deux ont en commun, et c'est le titre** : une instruction (ou un item entier)
s'exécute **N fois**, et `EffectExecutor` n'exécute chaque pas qu'une fois. Ce qui les sépare est
**qui décide de N** — la carte (T1, N est écrit) ou le joueur (T2, N est payé).

## Mesure d'entrée (à rejouer)

Coverage et backlog **après la 81** ; les 19 nœuds `repeat` par `times` et par effet enveloppé
(`create_object` pour presque tous — vérifier), les 14 cartes et leur motif suivant (`create_token:
no_corpus_card`, `create_token:destination:*` sont déjà des lignes du backlog) ; les 19 `[Repeat]`
par coût (énergie / Power / `discard` — Called Shot, Double Trouble, Blood Rush, Downstage
Dramatics, Hard Bargain…), et pour chacune si son effet **sans** Repeat compile aujourd'hui
(sinon le Repeat n'est pas l'obstacle) ; `game:measure` Lux/Garen et **une paire qui porte
`Recruit the Vanguard`, `Sprite Burst` ou `Blood Rush`**.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:3190` — « *Recruits sont un
  `repeat` autour d'UN nœud, `ExecutableEffect::CreateObject` `#pas-un-cas-de-plus`* » : le nœud est
  **déjà lu** quelque part pour les tokens — trouver où et pourquoi il refuse encore (probablement
  `times` non constant ou une destination) ; `:3901` la table des mots-clefs accordés (`:repeat`) ;
- `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php:40-90` — `#deux-formes-avant-tout`
  : `[Repeat]` refusé **par son mot-clef** (« *le travail est la répétition, jamais le coût* »),
  `:repeat:instances` ; `Game/Play/AdditionalCost.php` — `[Accelerate]` (805) déclaré à l'annonce
  (task-42 T1 : `play:{instance}:{location}:accelerate`, `ChainItem::$choices`, `gestures.accelerate`
  par présence) — **le modèle exact d'un coût additionnel optionnel payé à l'annonce** ;
- `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php:203` `execute()` — la boucle sur `steps`,
  `fromStep` ; `CompiledEffect` ; `EffectStep` ;
- `src/Plugin/Riftbound/Game/Play/PlayCard.php` — les choix de l'étape 2 (`ChainItem::$choices`,
  355.15 : `location`, `mode:`, `target:{stepIndex}`), la résolution ; `RiftboundTargetChoice::
  requirementsOf()` — **les cibles sont indexées par rang de pas** : une seconde exécution demande
  des rangs **de plus** (820.2.a) ;
- `docs/tasks/task-42-couts-additionnels.md` (T3) — `[Repeat]` mesuré : « *bloqué par 820.1.d.1 +
  820.2.a, sa propre salve de choix* », 6 `[Repeat]` sur 16 cartes écrivables ;
- `src/Plugin/Riftbound/Game/Action/CreateToken.php` — jouer un token, `nextTokenOrdinal()`.

## Spécification — trois tranches, un commit chacune

### T1 — le nœud `repeat` à N constant : dérouler à la compilation

1. **Tranché par la règle (135.2.b)** : « *Play four Recruit tokens* » est quatre instructions
   « *Play a Recruit token* » — le compilateur **déroule** un `repeat {times: constant N}` en N
   copies du pas enveloppé, **à la compilation** ; l'exécuteur ne gagne aucune boucle. Chaque copie
   est un pas à part entière : une cible par copie si l'effet cible (820.2.a par analogie, et la
   355.2 pour la Location d'un token — quatre tokens, quatre Locations, ou une seule ? **⚖️ n°1** :
   **option A (recommandée)** — une Location **par token** (la 355.2 est par unité jouée, et
   `Recruit the Vanguard` dit « *to your base or to battlefields you control* » au pluriel) ;
   **option B** — une seule Location pour tous : refusée, elle offrirait moins que la carte ; si
   l'arrêt `Location` de la 73 s'y prête, quatre questions successives, sinon **la Base** pour tous
   et le dire (le refus `create_token:destination:choice` existe déjà : le laisser si c'est ça).
2. `times: for_each` (Arise! « *for each Equipment you control* ») et `until` (Dazzling Aurora
   « *until you reveal a unit* ») : **refusés par leur nom** (`repeat:times:for_each`,
   `repeat:times:until`) — un N lu au plateau et une boucle à condition, deux chantiers.
3. Coverage : `repeat` 14 → N, somme close carte par carte (beaucoup tomberont sur
   `create_token:*`, le dire — le backlog les distingue déjà).

### T2 — `[Repeat]` (820) : payé à l'annonce, exécuté deux fois à la résolution

4. **Le modèle est `[Accelerate]` mot pour mot** (task-42 T1) : `play:{instance}[:{location}]
   :repeat` déclare le coût (820.1.c.1, à l'annonce) ; l'offre porte la seconde forme **seulement
   si le pool peut payer le total** (805.1.a.1 lue pour la 820) ; `gestures.repeat: true` par
   présence ; `AdditionalCost` gagne la sorte `repeat` avec le coût **écrit sur la carte** (à la
   différence d'Accelerate, écrit par la règle — c'est l'écart que la 42 T3 nommait « *par QUI
   écrit le montant* ») ; `ChainItem::$choices['repeat']` porte le **nombre** payé (0 ou 1 pour
   une instance ; `:instances` reste refusé, 820.3 : une carte, 1 → hors périmètre). Schéma **+1**
   si `choices` ne suffit pas (il devrait suffire : « *la déclaration dans `ChainItem::$choices` →
   aucun schéma* », 42 T1 — **vérifier**, et ne monter que si un champ naît).
5. **⚖️ n°2 — la seconde exécution et SES choix (820.2, 820.2.a)** : **option A (recommandée)** —
   à la compilation d'un item dont `repeat` vaut 1, le `CompiledEffect` est la **concaténation**
   `steps ++ steps` (les rangs sont dédoublés, donc `target:{stepIndex}` demande naturellement une
   seconde cible pour les rangs de la seconde moitié, et un `mode:` un second mode — c'est
   exactement la salve de la 820.2.a, sans une ligne de plus dans `RiftboundTargetChoice`) ;
   **option B** — une boucle dans l'exécuteur avec relecture des choix : refusée, elle demanderait
   de stocker deux jeux de choix sous une clef de rang. Les choix « *do not have to be the same* » :
   ils **peuvent** l'être (Rocket Barrage : « *may choose the same target* ») — ne pas exclure la
   cible déjà prise.
6. Politique CPU : **aucune** ne déclare (`declines_optional_costs` vaut ici aussi, et le siège CPU
   « *prend la forme nue offerte en tête* », task-44) — l'occupant est le chemin HTTP, et la
   mesure dira **0 Repeat payé**, ce qui est l'aveu. Test de scénario rejouable : `Blood Rush` avec
   Repeat payé donne `[Assault]` à **deux** unités (ou deux fois à la même).

### T3 — la mesure

7. Lux/Garen graine par graine (attendu : identique) ; la paire de la mesure d'entrée : tokens
   joués par `repeat` déroulé (Recruit the Vanguard : 4 par sort), Locations choisies (la Base
   sous `first_location`), `[Repeat]` offerts / payés (0 attendu côté CPU, le dire).
8. Documentation : ce dossier ; `.agent/moteur.md` (§ « Ce que l'OFFRE porte » : `repeat` déroulé ;
   la table des mots-clefs : `[Repeat]` écrit) ; `.agent/routing.md` (`gestures.repeat`,
   `play:…:repeat`) ; `.agent/plateau.md` (le menu contextuel offre-t-il la forme `:repeat` comme
   il offre `:accelerate` ? — **zéro JS** : si le menu compose déjà à partir de `gestures`, dire
   qu'il l'affiche, sinon nommer la remontée) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, sommes closes 14 et 19, `AdditionalCost` +1 sorte, schéma **+0 ou +1** (dit),
listes de corpus, `make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make db-e2e`,
`make js-test` (zéro JS attendu), backlog.

## Hors périmètre — nommé

- **`times: for_each` / `until`** (2 cartes) ;
- **plusieurs `[Repeat]`** sur une carte (820.3, 1 carte) ;
- **`[Repeat]` sur une CAPACITÉ** (« *My abilities have [Repeat] — Discard 1* », l'exemple de la
  820.1.d.1) — un coût additionnel sur une déclenchée, que `AdditionalCost` ne porte que pour une
  carte jouée ;
- une politique CPU qui déclare un coût optionnel (Accelerate, Empower, Repeat — le même aveu, une
  task à part) ;
- tout JS/CSS.

# Task 51 — le handler `add_resource` (429), la 164.2 généralisée

**Cadrée le 2026-08-30, première task du QUATRIÈME plan (ordre et affectations validés par
Raulnet : 51 add_resource/Sonnet → 52 optional/Opus → 53 return+move/Sonnet → 54 Tank/Sonnet →
55 create_token/Opus).** Affectée à **Sonnet** : le mécanisme existe (`AddAbilities` joue la 164.2
hors Chain depuis la task-03). **Règle transverse du plan, écrite ici pour la première fois : si ta
mesure d'entrée contredit ce cadrage sur un point qui change le périmètre, tu t'ARRÊTES et tu
rapportes avant d'écrire une ligne — la task repasse à Opus.** Zéro schéma attendu, zéro CSS,
zéro JS.

## Le fait

```
429.2.   Triggered and activated abilities that Add resources resolve as soon as they are finalized.
429.2.a. Priority and Focus will not pass from Add abilities being finalized or resolving, and will
         resolve before any other outstanding items on the chain are finalized.
429.2.b. Spells that Add resources will linger on the chain as normal when they are finalized.
```

L'effet `add_resource` est « sans handler » depuis le premier jour, alors que le moteur JOUE déjà
des ajouts de ressources — les deux capacités de la 164.2 des runes, par `AddAbilities`, hors de la
Chain, exactement ce que la 429.2 décrit. La task-29 tranche 3 l'a nommé « où chercher ensuite » :
23 des 55 capacités à permission étaient refusées sous ce motif, et les fenêtres 338.1.a / 347.1
sont ouvertes sur ZÉRO occupant depuis (`#activees-fenetres`).

## Mesure d'entrée (2026-08-30, `main` = `f48d03f`, sondes rejouables)

- **47 nœuds `add_resource` sur 42 cartes** (37 dans une `activated`, 8 dans une `triggered`, 2
  dans une `static`). **25** ont ce motif comme PREMIER obstacle (`unsupported_effect:
  add_resource`) ; **17** sont refusées plus tôt (13 `unsupported_ability`, 2 `unsupported_node`,
  1 `targeting_effect`, 1 `unemitted_event`) — le mouvement de Ganking/Ambush/Accelerate/Deflect,
  à re-mesurer en sortie.
- **Montants** : `constant` ×45, `chosen_amount` ×2 (`Hextech Anomaly` sfd-083-221, « pay any
  amount of [rainbow] to Add that much Energy »).
- **Ressource/domaine** : `energy` ×20 ; `power` à domaine NOMMÉ ×12 (2 par domaine — les six
  Seals) ; **`power` à domaine `null` ×15 — c'est le Power UNIVERSEL** (`:rb_rune_rainbow:`,
  163.2.b), qu'AUCUNE source ne produit aujourd'hui et que `PaymentSolver` écarte nommément
  (« aucune carte du corpus n'en produit » — cette task serait le premier producteur).
- **13 cartes portent une restriction de dépense** au texte (« Use only to play spells », « Spend
  this Energy only to play units »), et la grammaire les REPRÉSENTE — deux formes, vérifiées sur
  artefact : `useRestriction.purposes` (ogn-247-298, déjà refusée plus tôt sous
  `activated:use_restriction:purposes`, task-41 T2) et un pas `modifier` à
  `permissionId: "spend_added_resource"` avec `permissionFilter` et `duration` (ven-141-166).
  **Aucun prérequis pipeline** : rien n'est perdu en silence, tout est refusable par son nom.

## Références

`AddAbilities` (`#chain`, `#undo`, `stillInPool()`), `ChainProcess::finalize()` (le précédent de la
337.2 : une sorte qui résout sans accorder Priority), `PlayCard::activate()` / `resolveTopItem()`,
`EffectExecutor`, `ExecutableEffect`, `RiftboundEffectCompiler` (`#appliques`, les refus par nom),
`PaymentSolver` (le Power universel écarté), `CardCost` `#domaine` et `anyPower` (task-42 T2 — le
précédent « pas une clef de `power` »), `TurnTaskId::MainRunePool` (316.3 — dont l'effet est
« invisible tant que rien ne peut ajouter des ressources » : cette task le rend OBSERVABLE),
`RiftboundSeatOffer::smartPasses()` et `#activees-fenetres`, `.agent/moteur.md`
(`#lannulation-suit-la-ressource`, `#429-1-nautorise-rien`). Règles : 429, 163, 316.3, 337.2,
338.1.a, 347.1 — par `grep` sur `document/sections/`, jamais le règlement entier.

## Spécification — une tranche moteur, une mesure

### Tranche 1 — le handler, et la voie de la 429.2

1. **Le handler `add_resource`** (`ExecutableEffect`) pour les formes SÛRES : montant `constant`,
   `energy` OU `power` à domaine nommé, SANS restriction de dépense. Il crédite le Rune Pool du
   contrôleur — la même écriture que ce que `AddAbilities` produit, jamais une seconde
   représentation du pool.
2. **Les refus PAR LEUR NOM**, chacun avec zéro assouplissement ailleurs :
   `add_resource:power_without_domain` (le Power universel — le miroir exact
   d'`activated_cost:power_without_domain` : le POOL n'a pas de case pour lui, et lui en écrire une
   toucherait `PaymentSolver`, `CardCost` et l'attente `pay` — une task à part, nommée en réserve
   du plan) ; `add_resource:amount:chosen` (les 2 « pay X ») ; `add_resource:spend_restriction`
   (le pas `spend_added_resource` — une ressource FLÉCHÉE demanderait au pool de se souvenir
   d'un filtre, la machinerie sans entrée tant que le reste n'entre pas). Les `useRestriction`
   restent refusées plus tôt, rien à faire.
3. **La voie de la 429.2** : une capacité activée ou déclenchée dont l'effet compile et qui Add
   **résout dès sa finalisation, sans fenêtre** — le mouvement de la 337.2 pour les Units/Gear,
   appliqué à une sorte de plus dans `ChainProcess::finalize()`/l'appelant. La 429.2.a dit l'ordre
   (avant tout autre item Outstanding). Un **sort** qui Add n'a AUCUNE branche : il linger déjà
   (429.2.b), le handler suffit. La détection « cet item est un Add » se lit sur l'effet compilé,
   jamais sur un nom de carte.
4. **Les fenêtres gagnent leurs premiers occupants** : `#activees-fenetres` disait « 55 capacités à
   permission, AUCUNE carte exécutable » — mesurer combien le deviennent, mettre à jour le garde
   daté (`RiftboundActivationWindowsTest` `#tranche-3-sans-carte` doit rougir et être repris), et
   vérifier le Smart Pass : un siège humain qui tient une telle capacité doit VOIR la fenêtre
   s'arrêter (`#la-liste-entiere` lit déjà la liste entière — constater, pas réécrire).
5. **L'annulation** : un `add:` de carte n'a PAS les annulations de la 164.2 (`add:ready:`/
   `add:takeback:` sont des gestes de RUNE) — ne rien offrir, et le dire dans le dossier.
6. **La 316.3 devient observable** : le pool vidé à l'entrée en Main Phase peut enfin recevoir
   quelque chose hors Main — un test le constate (le docblock de `MainRunePool` l'attend depuis la
   task-03).

### Mesure de fin

- `riftbound:effects:coverage` avant/après : `unsupported_effect: add_resource` 25 → N nommés
  restants (somme close motif par motif), les entrantes listées, les refusées-plus-profond
  comptées. Les listes de corpus (`RiftboundPlayableCardsTest`) re-mesurées — attendu : elles ne
  bougent PAS (une capacité activée ne se joue pas depuis une main), à vérifier et non supposer.
- `riftbound:game:measure` sur Lux/Garen (attendu identique — un CPU n'active jamais,
  `#never-activates` : une preuve de non-régression, la phrase des vingt remesures) ET sur une
  paire choisie sur ce que le deck JOUE (`#la-densite-de-liste-nest-pas-une-densite-de-plateau`) —
  si aucun deck ne joue une porteuse, le dire est la mesure.
- `make test` +N, `test-suites-check`, `stan` (baseline inchangée), `cs`, `rules-check` après
  régénération du census. `db-e2e`/`js-*` : à ne rejouer que si une ligne servie bouge — sinon
  nommer la prédiction.
- Documentation : ce dossier (« livrée », écarts mesurés), `.agent/moteur.md` (`#activees-fenetres`
  mis à jour + `#duree-cpu-51`), le bloc `effects:coverage` du `CLAUDE.md` racine, le vocabulaire
  (`add_resource` passe « sans handler » → « exécutable »).

## Décisions ⚖️ — TRANCHÉES AU CADRAGE (règle du plan 4)

- **⚖️ n°1 — le Power universel : REFUSÉ par son nom, pas écrit.** Lui donner une case au pool
  déborde sur `PaymentSolver`, `CardCost` et l'attente `pay` — c'est la réserve du plan, pas cette
  task. 15 nœuds attendront.
- **⚖️ n°2 — la ressource fléchée (`spend_added_resource`) : REFUSÉE par son nom.** Un pool qui se
  souvient d'un filtre est un schéma qui monte ; sans le reste, machinerie sans entrée.
- **⚖️ n°3 — la 429.2 vit dans la CHAIN et pas dans un contournement** : l'item est posé puis
  résolu immédiatement (le précédent 337.2), jamais « exécuté sans item » — sinon le journal, la
  projection et la 429.2.a n'auraient rien à lire.

## Hors périmètre — nommé

Le Power universel au pool ; les ressources fléchées ; `chosen_amount` ; les 2 nœuds `static` ;
toute politique CPU qui ACTIVE (task-44 l'a donnée à `best_score`, le défaut n'active pas) ; les
annulations d'un Add de carte ; `recycle`/`channel` (d'autres effets).

# Task 52 — les « you may » (383.3.a), le coût de base OPTIONNEL et l'optionnel en résolution

**Cadrée le 2026-08-31, deuxième task du plan 4 — affectée à OPUS** : c'est la task du plan la
plus exposée à un cadrage faux, et la règle transverse vaut dans les deux sens — chaque point
ci-dessous se REJOUE en mesure d'entrée avant d'écrire. Zéro CSS, zéro JS attendus ; **zéro
montée de schéma sauf si une suspension nouvelle l'exige — à nommer si c'est le cas.**

## Le fait

```
383.3.a.   If a Triggered Ability says "you may" … as the FIRST part of its Effect, the controller
           chooses whether or not to perform the Triggered Ability during finalization.
383.3.a.2. [si décliné] the Triggered Ability is removed from the chain and is considered to have
           not triggered.
383.3.a.3. If "you may" appears in any LATER part of the Effect, it is decided ON RESOLUTION.
383.3.b.   [le coût qui suit le « you may » de tête est le coût de BASE de la capacité]
```

La task-39 a écrit le coût de base OBLIGATOIRE (383.3.b) et a laissé les « you may » hors
périmètre (⚖️ n°1 option B de l'époque, `cost_gated:optional`). Deux motifs du rapport les
portent : `unsupported_node: cost_gated:optional` (**22** cartes en premier obstacle) et
`unsupported_node: optional` (**32**).

## Mesure d'entrée (2026-08-31, `main` = task-51 mergée, sondes rejouables)

- **`cost_gated` : 126 nœuds / 123 cartes.** Formes optionnelles dominantes : coût `resource`
  ×51 (39 triggered + 9 static + 3 spell_effect), `exhaust` ×27 (quasi tous `self`), `kill` ×7,
  `recycle` ×2, `xp` et divers. Les non-optionnels (`discard` ×8…) sont la 383.3.b déjà écrite ou
  refusée ailleurs — ne pas y toucher.
- **`optional` : 104 nœuds / 96 cartes.** L'effet INTERNE est le plus souvent lui-même SANS
  handler : `move` ×16, `play` ×15, `reveal` ×9 (+9 `static`/play, `return` ×5, `banish` ×3) —
  ouvrir l'enveloppe ne fera donc entrer que la minorité dont l'intérieur compile (`ready` ×5,
  `deal_damage` ×4, `discard` ×3…), le reste tombant sur un refus PLUS PROFOND, qui est le
  mouvement voulu.
- **Le vocabulaire d'attente est FERMÉ à neuf** (`AwaitingKind`, §12.12 : « c'est ce qui empêche
  d'inventer un dixième `kind` en passant »). Il n'existe AUCUNE attente oui/non nue.

## Références

`docs/tasks/task-39-*.md` (le coût de base, `#le-cout-de-base`), `SuspensionStage` `#deux-axes`
(schémas 1.23/1.25 — les trois moments, la relecture qui LÈVE), `PlayCard::withdrawPendingAbility()`
`#retiree` (383.3.a.2 a DÉJÀ son geste : la cible introuvable de la task-40 T3 retire l'item
« considered to have not triggered »), l'attente `pay` et ses DEUX sorties (444.2.a/c, `.agent/
moteur.md`), `AwaitingKind::producers()`, `RiftboundTriggerDetector`, `ChainProcess`,
`.agent/routing.md` (les quatre `detail`), `.agent/database.md` (`session_decisions`, les aveux).
Règles par `grep` sur `document/sections/` : 383.3, 356.2.b, 359.3.e.

## Spécification — deux tranches

### Tranche 1 — le coût de base optionnel en RESSOURCES (383.3.a + 383.3.b)

1. **Périmètre : les `cost_gated:optional` dont le coût est `resource`** (Energy / Power à domaine
   nommé — les formes que `CardCost` sait dire). L'item déclenché est posé Pending, et son
   contrôleur décide s'il paie — la question est servie par **l'attente `pay` EXISTANTE** sur
   l'item Pending (elle attend déjà le contrôleur d'un Pending, sert un reste-à-payer, et a le
   précédent des deux sorties). La sortie « non » est un identifiant composé (la forme d'`unplay:`,
   mais PAS `unplay:` — personne n'a joué cette capacité, rien à reprendre par la 358.5) qui
   applique la 383.3.a.2 par `withdrawPendingAbility()`, déjà écrit.
2. **⚖️ n°1 (tranché) — AUCUN dixième `AwaitingKind`.** Tout ce qui ne se sert pas par une attente
   existante sans la tordre est REFUSÉ PAR SON NOM : `cost_gated:optional:exhaust` (le oui/non nu —
   aucune attente ne le porte), `:kill`, `:recycle`, `:xp`. La ligne `cost_gated:optional` (22)
   se SCINDE en lignes nommées, somme close — le mouvement des cinq refus opaques précédents, qui
   est un livrable même si peu de cartes entrent.
3. **⚖️ n°3 (tranché) — un optionnel ne s'auto-répond JAMAIS.** Le « pool couvre → le moteur paie
   sans insérer de pas » de la 444 ne s'applique PAS ici : payer sans demander déciderait OUI à la
   place du contrôleur (383.3.a donne le choix, le moteur ne le prend pas). L'attente se pose
   TOUJOURS, même à coût nul couvert.
4. **⚖️ n°2 (tranché) — la politique CPU est un AVEU : `declines_optional_costs`** — un siège CPU
   décline toujours (ne jamais payer est le seul choix sans jugement ; payer demanderait un
   `CardScorer`). Les deux moitiés dans le même commit (chemin humain + politique), la ligne de
   journal porte l'option déclinée dans `alternatives` — « il a choisi de ne pas payer » doit se
   distinguer de « il n'avait pas le choix ».
5. **Le plateau porte LEQUEL des arrêts est ouvert** : si un moment nouveau de suspension est
   nécessaire (`SuspensionStage`), c'est une montée de version du schéma Boardgame, à faire dans
   la discipline de la 1.25 (la relecture LÈVE sur une valeur inconnue, la lecture ancienne est
   EXACTE et dite). Si l'existant suffit, le dire et pourquoi.

### Tranche 2 — l'optionnel EN RÉSOLUTION (383.3.a.3), bornée par la mesure

1. **Mesurer d'abord** : parmi les 32 cartes en premier obstacle `optional`, lesquelles enveloppent
   un effet exécutable ? Et parmi celles-ci, lesquelles CIBLENT ?
2. **N'ouvrir QUE ce qu'une attente existante sert sans se tordre.** Piste à instruire (pas un
   acquis) : un optionnel qui CIBLE peut se répondre par l'attente `target` existante avec une
   porte « aucune » — MAIS la 355.8 exige des cibles pour poser, et un optionnel en résolution
   n'est pas un ciblage de pose : lire la 359.3.e avant, et si la règle ne le fonde pas, NE PAS
   l'écrire. Un optionnel sans cible (« you may draw 1 ») est le oui/non nu : refusé par son nom.
3. **Le repli est un livrable** : si rien n'entre proprement, la tranche 2 se réduit à SCINDER
   `optional` (32) en lignes nommées par effet interne (`optional:move`, `optional:play`…), somme
   close — la lisibilité, sixième fois — PLUS une **remontée au design écrite** : le dixième
   `kind` (une confirmation oui/non) est un amendement de §12.12, pas une invention en passant.
   La remontée se rédige dans le dossier, elle ne s'implémente pas.

### Mesures de fin

Coverage avant/après (somme close par ligne scindée, entrantes listées, refusées-plus-profond
comptées), les deux listes de corpus re-mesurées, `riftbound:game:measure` Lux/Garen (attendu :
identique si aucun des deux decks ne porte d'entrante — vérifier) + une paire choisie sur ce que
le deck JOUE ; `make test`/`test-suites-check`/`stan` (baseline inchangée)/`cs`/`rules-check` ;
documentation (dossier, `.agent/moteur.md` `#duree-cpu-52` + l'entrée `cost_gated` mise à jour,
bloc `effects:coverage` du `CLAUDE.md` racine, `.agent/routing.md` si l'attente `pay` gagne une
sortie, `.agent/database.md` si `decided_by` gagne un aveu).

## Hors périmètre — nommé

Les coûts optionnels non-ressource (exhaust/kill/recycle/xp — refusés par leur nom) ; le oui/non
nu et le dixième `AwaitingKind` (remontée au design) ; les `optional` de `static` (×9, la famille
des passives) ; les 356.2.b sur une CARTE jouée (task-42 T3 les a tarifés — `Clockwork Keeper`
attend son lecteur de montant) ; toute politique CPU qui PAIE un optionnel (task-44/`CardScorer`).

# Task 56 — les determiners `self` et `each` : agir sans DÉSIGNER

**Cadrée le 2026-09-02, PREMIÈRE task du plan 5 — affectée à OPUS** (décision du 2026-08-31 :
toutes les tranches moteur vont à Opus). **Discipline de contexte** : jamais un fichier
>400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` ; coverage par
`--format=json --output=fichier` + python filtré ; `make test` par `tail -5`. **Règle
transverse** : rejoue la mesure d'entrée ; contradiction de périmètre → arrêt et rapport.

## Le fait

Deux formes de cible que le Process of Play n'a **pas à demander** :

- **`determiner: self`** — l'instruction agit sur sa propre SOURCE (« *ready me* », « *buff
  me* », « *I get +2 [M]* »). Rien à désigner : l'objet est connu avant que la question ne se
  pose. Le mécanisme existe depuis la task-41 — `EffectStep` `#la-quatrieme` (`onSource`), écrit
  pour les 64 nœuds `empower` dont la 827.1.b.1 déclare que « this » n'est **pas** une cible.
- **`determiner: each`** — l'instruction s'applique à TOUS les objets qui satisfont le filtre
  (« *deal 1 to each enemy unit* »). La **355.10.d** dit que « each » n'est pas un ciblage,
  donc pas d'attente, pas de candidates à l'annonce, pas de mistargeting (359.3.e sans objet).

## Mesure d'entrée (2026-09-02, `main` vert 2 281/41 466/0, coverage 23/165/992, inert 7 — à REJOUER)

En PREMIER obstacle (`targeting_effect`), **35 cartes** :

- `determiner:self` = **16** : `modifier` 8, `ready` 4, `buff` 3, `grant_keyword` 1
- `determiner:each` = **19** : `deal_damage` 6, `modifier` 4, `return` 2, `ready` 2, `kill` 2,
  `grant_keyword` 2, `heal` 1

Hors périmètre mesurés à côté : `up_to` ~8 (355.13, un choix 0..N), `any` ~6, `exactly` 1, les
`filter:*` (excludes/tags/statComparisons/…) chacun sa ligne. D'autres cartes tomberont PLUS
PROFOND en entrant — la somme close le dira.

## Références

`EffectStep` `#la-quatrieme` (le pas `onSource` — RÉUTILISER, jamais un second),
`RiftboundEffectCompiler::requirement()` (le refus actuel par la forme),
`RiftboundTargetView::admits()`/`legalFor()` (l'évaluateur d'éligibilité — le MÊME pour `each`,
`#jamais-deux-listes`), `EffectExecutor` (l'application à un ensemble lu à la résolution),
`LayersResolver` (un `modifier:self` sur une passive est DÉJÀ ailleurs — ne pas confondre avec
la portée `self` des passives, refusée par la task-43 `#pas-la-portee-self`). Règles : 355.9,
355.10.d, 355.15, 359.3.e, 136.2.d.

## Spécification

1. **⚖️ n°1 (tranché) — `self` compile en pas `onSource`**, la forme de la task-41, jamais une
   `requirement`. La règle qui fonde « me = la source » se RELIT au règlement avant d'écrire
   (la 827.1.b.1 le dit pour Empower ; trouver la forme générale — 355.9 dit ce qu'est cibler,
   « me » n'en est pas). Un `self` accompagné d'une `reference` qui n'est ni nulle ni `role:
   self` reste refusé (la liaison de la 359.3.e.14 — le resserrement `namesItsSource()` de la
   task-53, à ne pas défaire).
2. **⚖️ n°2 (tranché) — `each` se lit à la RÉSOLUTION** : l'ensemble des objets satisfaisant le
   filtre est énuméré au moment où l'instruction s'exécute, par le MÊME évaluateur que les
   candidates d'une cible (355.9.b pour `enemy`/`friendly`, les filtres existants), jamais un
   second. Ensemble vide = l'instruction ne fait rien, sans erreur (rien n'est « ignoré » au
   sens de la 359.3.e — il n'y a pas de cible). Ordre d'application : l'ordre du plateau,
   déterministe ; si une règle impose un ordre, la citer, sinon le dire en docblock.
3. **Refus par leur nom, chacun mesuré** : `up_to` (355.13 — une attente multi-désignation, task
   à part), `any` (MESURER ce que la grammaire entend par ce determiner — si la forme est
   ambiguë ou plurielle, refus par son nom avec le constat), `exactly`, chaque `filter:*` non
   lu. Un `each` dont le filtre porte une forme non servie par l'évaluateur reste refusé sur le
   FILTRE (`targeting_effect: {effet}:filter:{forme}`), jamais accepté à moitié.
4. **Attention aux faux frères** : un `modifier:determiner:self` dans une capacité STATIC est la
   portée `self` des passives — refusée par la task-43 (`#pas-la-portee-self`, quatorze montants
   dérivés + `Crimson Pigeons`) et ce refus est DATÉ par un test : ne pas le rouvrir ici. Le
   périmètre de cette task est l'instruction EXÉCUTÉE (spell effect, triggered, activated),
   jamais la passive.
5. **`grant_keyword:self`/`:each`** passent par `GrantableKeywords` : un mot-clef inconnu de la
   famille reste refusé par son nom (le mouvement de la task-43 T3).

### Mesures de fin

Coverage avant/après (somme close : 35 = entrantes + refus nommés + plus profond, au chiffre
près), les deux listes de corpus, les neutralisés, `game:measure` Lux/Garen graine par graine +
une paire choisie sur ce que le deck JOUE (vérifier les 36 listes AVANT — densité de plateau,
pas de liste). Avant par WIP-commit (`git checkout HEAD~1 -- src/`), jamais `git stash` nu.
`make test`/`test-suites-check`/`stan` (baseline inchangée)/`cs`/`rules-check` après
régénération du census. **`make db-e2e`** — la task-55 a montré qu'une capacité qui se met à
crier déplace un plateau pré-monté par le MONTAGE : vérifier, re-dériver si besoin (précédent
task-23/40 T3). Documentation : dossier (« livrée », écarts mesurés), `.agent/moteur.md`
(`#duree-cpu-56`), bloc `effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

`up_to` (355.13), `any`/`exactly` (mesurés puis refusés par leur nom), les `filter:*` non lus
(chacun sa ligne), la portée `self` des passives (task-43, refus daté), `replacement`/`[Flow]`/
`[Repeat]`/`choose` (le plan 5 et sa réserve), tout JS/CSS (un `each` ne pose aucune question —
vérifier que rien de servi ne change de forme, et nommer ce qui manquerait sans l'écrire).

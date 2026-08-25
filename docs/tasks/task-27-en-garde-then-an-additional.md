# Task 27 — `En Garde` : « *then an additional … if …* », un trou de grammaire

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Pipeline **CardAst**, pas moteur : une
tranche, zéro schéma de partie, zéro CSS. Quatrième des huit suites du plan, et la seule qui touche
la grammaire. Elle est ici parce qu'elle corrige un artefact **livré en connaissance de cause**
(`.agent/moteur.md#en-garde-incomplet`) avant que d'autres « *, then* » n'entrent dans le moteur.

## Le fait

`En Garde` (ogn-046-298) lit :

> *Give a friendly unit +1 [M] this turn, **then an additional +1 [M] this turn if it is the only
> unit you control there**.*

Son artefact ne porte **que le premier `+1`**, avec zéro diagnostic et un `_unparsedContext` vide —
le piège que `docs/CARDAST.md` décrit mot pour mot (structurellement valide, sémantiquement faux,
invisible aux trois rapports). Depuis la tranche 2 de la task-23, la carte est **jouable** avec un
effet incomplet. C'est le côté sûr (le moteur applique moins que la carte, jamais plus) et c'est
nommé ; ça reste un artefact faux qui a franchi les trois gardes.

**Elle est seule, mesuré** : une seule carte du corpus porte « *then an additional* » ; les cinq
autres textes en « *, then* » sont des `cost_gated` refusés en bloc, donc rien d'autre n'y est
perdu en silence.

## Références

- `docs/CARDAST.md` — la discipline de débogage, et le rappel que « tous les rapports à zéro » ne
  prouve rien.
- `report-gaps` et ses trois sites `SILENT_DISCARD` — la doctrine : une perte se **tarife** avant de
  se corriger ; on n'efface jamais un site pour verdir le rapport.
- `SequenceEffectParser` (« *, then* » → `sequence`), `ConditionalEffectParser` (le nœud
  `conditional`, 26 cartes refusées sous ce nom), le vocabulaire des conditions.
- Règlement : 355.9.b (« *here* »), 477.3 (le `modifier`), 143.2 (Might).
- `.agent/moteur.md#en-garde-incomplet`, `#modifier-remesure`.

## Existant

- La grammaire sait produire une `sequence` de deux `modifier` et un `conditional` ; ce qu'elle
  ne sait pas, c'est la **condition** — « *it is the only unit you control there* », un compte
  d'unités amies à une Location (« *here* » = 355.9.b), ce qui n'est ni un `event_occurred` ni un
  `statComparison`.
- Le moteur refuse tout `conditional` (`unsupported_node: conditional`, 26 cartes) : un artefact
  juste fera donc **sortir** `En Garde` de la liste jouable.

## Spécification — une tranche, en deux temps

1. **Tarifer d'abord** : un site `SILENT_DISCARD` dans `SequenceEffectParser` (ou là où la clause
   est consommée) sur « *then an additional … if …* », qui compte les cartes — **une** attendue.
   `make ast-report` le montre ; rien d'autre ne bouge.
2. **Représenter ensuite, si le vocabulaire le porte** : second `modifier` sous un `conditional`
   dont la condition est une forme existante ou une forme **rule-grounded** nouvelle
   (« *only unit you control here* » = un filtre `controller: friendly` + `zone: here` + un
   compte `exactly 1`). Si ça demande un champ de plus au schéma CardAst, c'est le ⚖️. Régénération,
   diff corpus **additif sur une seule carte**, `report-unresolved` et `report-unparsed` toujours
   à zéro sur le Rules Text.

**Conséquence moteur, annoncée et non découverte** : `En Garde` sort — jouables avec effet
18 → 17, liste jouable avec une unité 35 → 34, `unsupported_node: conditional` 26 → 27. C'est le
résultat correct : le moteur cessait de jouer une carte à moitié. `riftbound:game:measure` : Lux/
Garen identique (aucun des deux ne la porte) ; `Lee Sin`/`Garen` à remesurer si `Lee Sin` la porte.

## Décisions ⚖️

### ⚖️ n°1 — représenter ou seulement tarifer ?

**Option A** : écrire le nœud, y compris s'il faut une forme de condition nouvelle — à la condition
qu'elle soit fondée sur une règle (355.9.b) et réutilisable (d'autres cartes disent « *if you
control no other units here* »). **Option B** : ne poser que le site `SILENT_DISCARD`, carte
comptée, correctif remis à un chantier « conditions de plateau » quand le moteur saura exécuter un
`conditional`. **Recommandation : A si une forme existante ou quasi-existante porte la condition,
B sinon** — un schéma qui monte pour une carte est ce que `PROJECT_GUIDELINES` refuse, et le
compte des autres textes « *if … here* » du corpus est ce qui départage (à mesurer au démarrage).

**Tranché (Raulnet, 2026-08-25) : A si une forme existante ou quasi-existante porte la condition, B sinon — le compte des autres « *if … here* » du corpus départage, mesuré au démarrage.**

## Prescrit sans arbitrage

- Le site `SILENT_DISCARD` est posé **quelle que soit l'option**, et il reste posé après le
  correctif s'il compte encore une carte (ce qu'un site fait par contrat).
- Aucun handler moteur : le `conditional` reste refusé, et c'est la task qui le lira (aucune n'est
  planifiée — la nommer dans le hors périmètre).
- Remesure `riftbound:deck-analyse:remeasure` : 0 écart attendu (aucun KPI ne lit ce nœud) ; un
  écart est un résultat.

## Mesure de fin

`report-gaps` +1 site (1 carte), artefact d'`En Garde` à deux instructions, `effects:coverage`
bouge d'**une** carte dans le sens annoncé, diff corpus sur un seul fichier, baseline inchangée.

## Hors périmètre — nommé

- l'exécution du `conditional` par le moteur (26 → 27 cartes) — un chantier « conditions » sans
  numéro dans le plan ;
- les cinq `cost_gated` en « *, then* » ;
- « *an additional* » ailleurs que derrière un `then` (à compter au démarrage — s'il y en a, le
  site les tarife aussi).

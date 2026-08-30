# Task 49 — le tableau des motifs de refus sur l'accueil

**Cadrée le 2026-08-30 (demande Raulnet : « le tableau des motifs, et ensuite les trois
chiffres »).** Première des deux tasks « suivi moteur sur la homepage » ; la task-50 (la ligne de
santé) vient APRÈS et s'appuiera sur ce que celle-ci pose. Front + un service lecteur, **zéro
moteur, zéro schéma, zéro JS attendu** (rendu Twig côté serveur).

## Le fait

`riftbound:effects:coverage` écrit à CHAQUE passage `var/effects-coverage-run.json` — posé avec
« même contrat que `var/kpi-coverage-run.json` : un écran lit une mesure, il n'en recalcule jamais
une » dans son propre docblock — et **personne ne le lit** : aucun service ne le consomme, aucun
écran ne l'affiche. C'est un journal écrit pour un lecteur qui n'est jamais venu.

L'accueil, lui, est déjà une **console** (archétype G, `docs/getdesign.md` §8.4 — « que des
chiffres réels, tous menant à leur source ») : `HomeController` compose un bloc « Pipeline
health » depuis des lecteurs de journaux (`CardAstPipelineHealth`, `KpiCoverageHealth`, composés
par `RiftboundPipelineHealth` derrière `PipelineHealthInterface`), et sa règle est écrite dans son
docblock : *rien n'est recalculé ici ; un accueil qui relance un pipeline est un accueil qu'on
n'ouvre plus*.

## Mesure d'entrée (2026-08-30, `main` = task-44 mergée)

Le journal porte DÉJÀ tout ce qu'un tableau demande — **aucune tranche « enrichir le journal »** :
`measuredAt`, `totals {corpus: 1180, playable: 19, effectFree: 125, refused: 1036, inert: 6}`,
`refusals` (les **9** motifs, chacun détaillé par sous-motif), `playable` (19 entrées), `inert`.
**Vérifier la forme exacte des feuilles de `refusals` avant d'écrire le lecteur** (comptes ?
listes de cartes ?) — c'est la première chose que la task mesure, pas une hypothèse.

## Références

- `src/Controller/HomeController.php` (le contrat de la console), `templates/home/index.html.twig`
  (le bloc « Pipeline health », les composants `rb-health` / `rb-hud-title`).
- `src/Plugin/Riftbound/Service/KpiCoverageHealth.php` — **le calque** : lecteur d'un journal,
  chiffre daté, absent = « jamais mesuré ici » avec la **commande exacte** (§14.3), jamais une
  table vide. `RiftboundPipelineHealth`, `App\Core\Contract\PipelineHealthInterface`,
  `App\Core\Health\HealthCheck`.
- `RiftboundReportEffectCoverageCommand` (`#pendant`, `#lire`, et la constante `JOURNAL`).
- `.agent/frontend.md` (Bootstrap 5.3 seul, thème Neon Rift jamais édité, aucune couleur
  littérale, aucun `style=""`, surcharges dans `app.css` commentées), `.agent/routing.md` (thin
  shell), `.agent/conventions.md`.

## Spécification — une tranche

1. **Un lecteur côté plugin** (`Service/`, voisin de `KpiCoverageHealth`) qui lit le journal et
   rend le tableau des motifs : par motif, le **compte de cartes** et les **têtes** (les 3-4
   sous-motifs les plus fournis, comme la sortie console). Trois états, chacun testé : journal
   présent, absent (la commande exacte à relancer, §14.3), illisible (une levée, jamais une table
   à moitié).
2. **La couture Core/plugin est le ⚖️ résolu d'avance** : le Core ne connaît ni le CardAst ni un
   motif de refus. La forme qui traverse est **générique** — soit un second contrat Core à côté de
   `PipelineHealthInterface` (des lignes `{label, count, detail, url?}` + une date), soit une
   extension du contrat existant si sa forme le permet sans le tordre. Aucun numéro de règle,
   aucun mot du vocabulaire Riftbound **interprété** côté Core : le Core transporte des chaînes
   opaques, le gabarit les imprime — la doctrine de `session_decisions.kind`.
3. **L'affichage** : un bloc de la console (placement selon §8.4 — lire la spec avant de choisir),
   titre du registre existant, tableau Bootstrap avec les tokens du thème. Le `measuredAt` est
   affiché (« un chiffre sans sa date laisserait croire qu'il vaut pour le code d'aujourd'hui »),
   et chaque ligne dit son identifiant de motif TEL QUEL — imprimé, jamais traduit : c'est ce qui
   garde `effects:coverage`, la roadmap et l'écran d'accord sur le même mot. Total refusées en
   pied ou en tête (1 036), qui doit DESCENDRE — reprendre la phrase du rapport.
4. **Si un composant manque au thème** : surcharge minimale dans `app.css`, chaque règle
   commentée, remontée au design écrite dans le dossier — jamais une édition du thème.

## Mesure de fin

`make test` +N (test fonctionnel de l'accueil : le tableau rend les 9 motifs depuis un journal de
fixture, l'état absent rend la commande ; test unitaire du lecteur), `make test-suites-check`
(chaque test dans exactement une suite), `make stan` (baseline inchangée), `make cs` ;
`riftbound:effects:coverage` rejouée une fois pour un journal frais et l'écran vérifié dessus
(capture ou description). Documentation : ce dossier (section « livrée »), et le docblock de la
commande mis à jour (« le journal a un lecteur depuis la task-49 »).

## LIVRÉE — 2026-08-30

**Une tranche, comme cadré. Zéro moteur, zéro schéma, zéro JS, ZÉRO ligne de CSS.** Le journal
portait déjà tout, et le tableau se rend avec les composants du thème (`.rb-table-wrap`,
`.rb-table`, `.rb-num`, `.rb-hud-title`, `.rb-empty__cmd`) — donc **aucune surcharge dans
`app.css` et aucune remontée au design**, ce qui n'était pas acquis : la task-32 avait dû en
écrire trois pour un menu contextuel.

### La forme des feuilles de `refusals`, MESURÉE avant d'écrire une ligne

Le cadrage demandait de la vérifier plutôt que de la supposer (« comptes ? listes de cartes ? »).
Relevée sur le journal réel :

```
refusals: array<motif, array<sous-motif, int>>   — le int compte des CARTES
inert:    array<cas,   array<événement, int>>    — le int compte des CAPACITÉS
```

Les neuf motifs et leur somme, telle quelle :

| motif | cartes | sous-motifs |
|---|---|---|
| `unsupported_ability` | 308 | 75 |
| `unsupported_node` | 263 | 38 |
| `unsupported_effect` | 125 | 20 |
| `unsupported_keyword` | 101 | 15 |
| `unsupported_trigger` | 74 | 8 |
| `trigger_subject_unknown` | 60 | 4 |
| `targeting_effect` | 52 | 23 |
| `unemitted_event` | 39 | 12 |
| `unsupported_field` | 14 | 6 |

**La somme est 1 036 au chiffre près**, c'est-à-dire exactement `totals.refused` — ce qui est
la vérification qui compte : une feuille qui aurait compté des occurrences plutôt que des cartes
aurait rendu un total plus grand, et le tableau aurait affiché neuf chiffres justes sous un
total faux.

### Le ⚖️ de la couture Core/plugin, tranché en SECOND CONTRAT

`PipelineBreakdownInterface` à côté de `PipelineHealthInterface`, et non une extension : un
`HealthCheck` répond « une chose, une valeur, une sévérité », ce qui est la bonne forme pour
« 17 / 101 » et jamais pour une répartition. L'y forcer aurait produit **neuf lignes de santé
dont aucune n'est un état** — ce ne sont pas neuf choses qui se dégradent, c'est une mesure vue
par ses parts.

**Les deux contrats sont portés par la MÊME classe** (`RiftboundPipelineHealth`), et c'est son
propre docblock qui l'imposait : « un plugin n'expose qu'une implémentation », sans quoi le
service locator par `Game::getSlug()` que les deux interfaces annoncent n'aurait plus de clef.

**Le Core ne lit rien de ce qui traverse** : `HealthBreakdownRow` porte trois champs dont deux
chaînes **opaques** — la doctrine de `session_decisions.kind`. Aucun numéro de règle, aucun mot
du vocabulaire Riftbound interprété côté Core.

### ⚠️ ÉCART AU CADRAGE n°1 — il n'y a PAS de `url` sur une ligne

Le point 2 proposait des lignes `{label, count, detail, url?}`. Le champ n'est pas écrit, et
c'est **mesuré** : aucun écran de ce dépôt ne liste les cartes refusées pour un motif — la seule
source est `riftbound:effects:coverage --refusal={motif}`, c'est-à-dire une **commande**. Un
champ nullable qui vaudrait `null` sur les neuf lignes serait la machinerie sans entrée que la
task-04 a écrite puis retirée une fois.

Ce que §8.4 demande — « chaque chiffre mène à sa source » — est tenu autrement, et plus
honnêtement : `HealthBreakdown::$command` est **toujours** présente, tableau plein comme
tableau vide, parce que la commande n'est pas ici un correctif (la stance de `HealthCheck`,
§14.3) mais la **source** — ce qui a écrit le tableau, ce qui le réécrira, et ce qui en sort le
détail carte par carte. `HealthBreakdownRow` `#pas-d-url` porte le raisonnement au point exact
où le champ s'ajoutera le jour où l'écran existera.

### ⚠️ ÉCART AU CADRAGE n°2 — un `anchor` de plus, et il a un consommateur immédiat

Le cadrage ne nommait pas ce champ ; il est servi plutôt que composé du titre, pour la raison du
`rank` de `awaiting.detail` (`.agent/routing.md`) : un identifiant dérivé du titre changerait le
jour où le titre change, et la ligne de santé de la task-50 pointerait alors dans le vide **sans
qu'une ligne ne plante**. Le plugin pose les deux bouts (`EffectsCoverageRefusals::ANCHOR`).

### ⚠️ ET LA TROISIÈME DÉCISION EST UNE TENSION AVEC LE CODE VOISIN — nommée, pas cachée

Le point 1 demande qu'un journal **illisible** soit « une levée, jamais une table à moitié ».
C'est écrit (`EffectsCoverageRefusals` `#illisible-leve`), et ça **contredit** le docblock de
`CardAstPipelineHealth::decode()` : « *un journal illisible est traité comme un journal absent :
l'accueil doit s'afficher quoi qu'il arrive, il n'est le bon endroit ni pour lever ni pour
diagnostiquer* ».

Les deux ont raison de ce qu'elles gardent, et c'est ce qui les réconcilie : une **ligne** de
santé qui ne sait pas lire son journal écrit « unreadable » dans sa cellule et n'affirme rien ;
un **tableau** de répartition à moitié lu afficherait des comptes faux sans le dire. La
conséquence est publiée plutôt que masquée — **un `var/effects-coverage-run.json` corrompu fait
échouer l'accueil**. C'est un fichier qu'une seule commande écrit d'un seul `file_put_contents`,
sur un poste de développement ; si Raulnet préfère l'autre bord, c'est une ligne à changer et le
raisonnement est au bon endroit.

L'absence, elle, ne lève **jamais** : c'est le cas nominal d'un clone frais, et §14.3 y veut la
commande exacte. Un test tient les trois états.

### L'ORDRE DES LIGNES est celui des comptes, et aucun nombre ne bouge

Le journal `ksort()` ses motifs, donc `targeting_effect` (52) y précède `unsupported_ability`
(308) : un ordre alphabétique, c'est-à-dire aucun ordre pour qui lit. §8.4 veut qu'« un état qui
se dégrade soit vu sans le chercher », donc le tableau range par ce qu'il compte.

**C'est une permutation de lignes et rien d'autre**, et le test affirme les deux moitiés
ensemble — l'ordre, ET la somme inchangée. Sans la seconde, un tri serait indistinguable d'un
recomptage. Les ex æquo gardent l'ordre du journal (`uasort` est stable depuis PHP 8.0), donc
deux affichages successifs rendent le même tableau.

**Les têtes sont celles de la console** — quatre au plus, format `motif ×N`, dans l'ordre que le
journal a déjà `arsort()`é. Deux façons d'abréger la même liste finiraient par ne plus dire la
même chose.

### Le placement, décidé APRÈS avoir relu §8.4

§8.4 compte **trois** blocs sous le bandeau (Reprendre, Santé du pipeline, Aller directement),
dans l'ordre de la probabilité d'usage. Le tableau n'en est pas un quatrième : c'est le **détail
d'un chiffre de santé**, donc il reste contigu à « Pipeline health » et devant les tuiles —
personne ne va aux raccourcis pour savoir pourquoi le moteur refuse une carte.

**Pleine largeur, et c'est mesuré plutôt qu'esthétique** : la colonne de droite fait 5/12, et la
troisième colonne du tableau porte quatre sous-motifs par ligne (`unsupported_ability ×26,
operation:grant_keyword ×21, …`) — elle y déborderait à chaque ligne.

### Vérifié à l'écran

Un `php -S` jetable sur l'arbre de travail (port 8002, dans le conteneur `php` déjà là, arrêté
après lecture) rend le bloc :

```
Engine refusals
1036 of 1180 cards refused — the number must go down · 2026-08-30
Refusal                  Cards  Leading detail
unsupported_ability        308  replacement ×29, static:cost_modifier ×26, …
unsupported_node           263  choose ×44, optional ×32, create_token ×25, …
…
unsupported_field           14  channel.target ×4, discard.target:none ×4, …
php bin/console riftbound:effects:coverage
```

### Mesuré

`make test` **2 224 → 2 234** (41 172 → 41 209 assertions), `test-suites-check` vert —
2 234 = 1 415 + 218 + 499 + **102** (la suite `core` passe de 101 à 102, là où vit le test
d'accueil ; le test unitaire du lecteur va dans `engine`, dont le sujet est ce que le MOTEUR
sait jouer). `make stan` [OK] No errors, `phpstan-baseline.neon` **INCHANGÉE**. `make cs`
**0 fichier sur 765**. `riftbound:effects:coverage` rejouée pour un journal frais :
**19 / 125 / 1 036**, déclencheurs neutralisés 6 — les chiffres de `main`.

⚠️ `make test` rend « OK, but there were issues! » — **3 notices PHPUnit, toutes ANTÉRIEURES**
et déjà nommées par les tranches 1 et 2 de la task-42 ; le compte est le même avant et après.

⚠️ **`make rules-check` a rougi, et le recensement a été régénéré** : `docs/rules-citations.md`
passe de **17 961 à 17 963** citations. **Aucune n'est une citation** — ce sont les deux nombres
du tableau ci-dessus (`308`, et le déplacement de `101` / `102` dans le classement) que la
grammaire range dans les **faux amis**, la famille que `.agent/moteur.md` alimente depuis vingt
tableaux de mesure. Le compte de numéros inexistants ne bouge pas (**94**), l'index et les
45 sections ne bougent pas d'un octet, et les 99 tests des outils passent.

**À VÉRIFIER AU MERGE** : `make db-e2e`, `make js-check`, `make js-test` et `make js-e2e` n'ont
pas été rejoués — **aucune ligne de JS ni de CSS ne bouge**, et le gabarit ne gagne qu'un bloc
statique qu'aucun module de `public/js/` ne lit. C'est une prédiction, pas une mesure.

## Hors périmètre — nommé

La ligne « Pipeline health » trois chiffres (task-50) ; tout croisement avec `ast-gaps` ou
`kpi:coverage` (la vue transversale est une autre question) ; un rafraîchissement JS ; toute
écriture du journal (la commande reste seule à écrire).

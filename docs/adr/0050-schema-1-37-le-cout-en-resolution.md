# ADR 0050 — Schéma Boardgame 1.37 — `resolution_cost`, le HUITIÈME arrêt (383.3.a.3)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-06
**Statut** : acceptée
**Décideur** : ⚖️ n°2 de la task-81 (option A), confirmé par Raulnet le 2026-09-06
**Task** : `docs/tasks/task-81-les-couts-en-resolution.md`

## Contexte

`.agent/moteur.md` nommait depuis la task-19 ce qui restait non payé de la 419.3 : « *le paiement
en cours de résolution* ». Le corpus l'écrit sous la forme d'un `cost_gated` **niché** dans un
effet — 34 nœuds, dont 15 au premier obstacle — et le compilateur les refusait tous d'un mot,
`cost_gated`.

```
383.3.a.3.  If "you may" or "they may" appears in any later part of the Effect of a triggered
            ability, it is decided on resolution.
359.3.e.6.  Instructions that can't be followed, either because of illegal targets or other
            circumstances, are ignored.
356.7.      Costs may be Energy costs, Power costs, or non-standard costs.
```

La question — « *payes-tu ?* » — est **exactement** celle que l'arrêt `OptionalCost` porte depuis la
task-52 (383.3.a, schéma 1.27). D'où le ⚖️ : un huitième arrêt, ou le septième réemployé avec un
`stepIndex` ?

## Décision

### 1. Un HUITIÈME arrêt, `SuspensionStage::ResolutionCost` (option A)

**La question est la même, ce que la réponse PRODUIT ne l'est pas**, et c'est précisément ce que ce
champ existe pour dire :

| | `OptionalCost` (383.3.a) | **`ResolutionCost`** (383.3.a.3) |
|---|---|---|
| l'item est | **Pending** (329) | Finalized, en train de résoudre (340.1) |
| décliner | **RETIRE** la capacité (383.3.a.2) | **SAUTE un pas** (359.3.e.6) |
| qui referme | `pendingAbility()` | `resumeResolution()`, au rang suivant |
| l'identifiant | `basecost:pay:` / `basecost:decline:` | `rescost:pay:` / `rescost:decline:` |

La deuxième ligne décide seule : la 383.3.a.2 déclare la capacité « *to have not triggered* », alors
que la 359.3.e.6 ne fait ignorer **que l'instruction** — le reste du texte s'exécute. Réemployer
l'arrêt aurait fait perdre tout ce qui suit un « you may » décliné au milieu d'un effet.

**Le préfixe d'action est distinct pour la même raison.** Les deux questions se ressemblent au mot
près ; un identifiant partagé aurait fait router la mauvaise réponse au premier plateau qui porte
les deux à une seconde d'écart.

### 2. Le `then` vit DANS l'instruction, et c'est ce qui rend « décliner » réalisable

La forme évidente — le coût à un rang, ce qu'il paie au rang suivant — rend le renoncement
**infaisable** : `resumeResolution()` repart au rang suivant (schéma 1.15, une suspension porte UN
rang et jamais un chemin), donc décliner au rang N reprendrait exactement sur l'instruction qu'on
vient de refuser de payer.

`CostGatedInstruction` porte donc son `then`, comme les branches d'un `ConditionalInstruction`, et
les deux réponses tombent d'elles-mêmes : payer exécute le `then` au même rang puis referme,
décliner referme sans rien faire. Les bornes d'un pas niché sont les mêmes que celles d'une branche
de condition — aucune cible neuve (la table des cibles est clefée par le rang), aucune suspension
nichée (une suspension porte un rang) — et le refus qui les tient les nomme.

### 3. Le paiement se fait DEPUIS LES SOURCES, par la 444.2.c (⚖️ n°3, option A)

Le Rune Pool est vide en résolution — la 444 paie à la finalisation. `rescost:pay:` n'est donc offert
que si le coût est payable **maintenant**, et le contrôleur tape ses runes pendant l'attente : les
`add:*` restent dans la même offre, exactement comme pour la 383.3.a. Un pool réservé aurait
demandé un champ que rien ne stocke.

**Le `pay` de la 444 n'est PAS rouvert** : c'est un `choice` de plus, la **cinquième** source de ce
genre, et sa forme servie est celle du reste-à-payer de la 444 au caractère près — produite par le
même code, donc un client qui sait afficher un coût optionnel sait afficher celui-ci.

### 4. Ce qu'un payload 1.36 signifie

« *Tout arrêt est une résolution, un coût de base, une cible, un coût optionnel, un mode, une
prédiction ou une destination* » — la lecture **exacte** et non un défaut : le compilateur refusait
par son nom tout `cost_gated` niché, donc aucun plateau antérieur ne pouvait porter cet arrêt.

**Rien du coût n'est stocké** : il se recompile du `cardId` et du rang, une compilation étant une
fonction pure des choix figés (355.15). **La relecture LÈVE sur une valeur inconnue**
(`SuspensionStage::from()`) — un huitième arrêt ne doit pas se relire comme un septième, et
celui-ci partage sa question avec le septième sans partager sa façon de se refermer.

## Conséquences

**Le corpus n'a AUCUN occupant, et c'est mesuré** : zéro carte des 1 180 compile un
`CostGatedInstruction`. Les quatre nœuds `cost_gated` **optionnels** au premier obstacle passent
désormais la porte et retombent tous sur un `play` **en résolution** (419.3), que le cadrage de la
task-81 nomme lui-même hors périmètre. La couverture ne bouge donc pas d'une carte.

C'est le régime de la tranche 2 de la task-65 (« *3 nœuds, 0 occupant exécutable* ») : l'arrêt est
écrit, éprouvé en unitaire, et ce qui l'ouvrira est nommé — un handler de `play` en résolution, pas
une ligne de plus ici.

**La politique CPU ne gagne aucun nom** : `declines_optional_costs` répond aux deux moments, parce
que c'est le même aveu sur la même question. Deux noms dans `session_decisions.decided_by` pour un
seul comportement auraient fait croire à une mesure qu'il y avait deux stratégies.

**Zéro ligne de JS** : le navigateur compose `rescost:pay:` / `rescost:decline:` depuis
`chain.items[]` comme il compose déjà `basecost:` — et cette ligne de front n'est pas écrite, ce que
`.agent/plateau.md` date déjà pour son jumeau.

# ADR 0090 — Le défaut du plugin ne nomme pas un profil `measured`, même quand il bat l'aveu

**Date** : 2026-08-30
**Statut** : acceptée
**Décideur** : tranché par la structure (⚖️ n°3 de la task-36 rempli, défaut inchangé)
**Task** : `docs/tasks/task-44-activer-dans-le-score.md`

## Contexte

Le second passage de l'optimiseur (`lux-v3`) remplit pour la première fois la condition littérale du ⚖️ n°3 : battre l'aveu sur les deux paires, graines vierges.

## Décision

Le défaut reste `deck_plan` : un profil `measured` n'existe dans aucune base fraîche, et un `behaviour` sans profil est refusé en `422`.

## Conséquences

- La marge d'une partie sur trente sur la paire de référence ne décide de rien.
- Ce qui débloquerait le changement est un chemin par lequel un `measured` existe dans une base fraîche — un ⚖️ à part, les deux formes possibles contredisant chacune une doctrine du dépôt.

## Corps

**⚠️ ET LE SECOND PASSAGE LE BAT — task-44, tranche 2 (2026-08-30), et le défaut ne change QUAND
MÊME PAS.** Deux runs de plus (`fiora-v1` et `lux-v3`, 768 parties chacun, σ 1,2, même graine de
run, une paire chacun), et `lux-v3` fait **17-13 contre 16-14** sur la paire de référence **et**
**9-21 contre 1-29** sur la seconde : la condition littérale du ⚖️ n°3 (« battre l'aveu sur les deux
paires, graines vierges ») est **remplie** pour la première fois.

**Ce qui l'empêche est STRUCTUREL et n'avait pas été envisagé** : un défaut ne peut pas nommer un
profil `measured`. Une base fraîche n'en porte **aucun** — `make db` ne rejoue aucun run, parce
qu'une mesure ne se reconstruit pas —, et un `behaviour` dont le profil n'existe pas est refusé en
**`422` à la création de la partie**. Le poser en défaut ferait échouer toute création de siège CPU
sur une installation neuve. **La marge d'UNE partie sur trente** sur la paire de référence est
publiée à côté, dans le bruit, et ne décide de rien : le premier motif suffit.

**Ce qui débloquerait le changement est nommé plutôt que laissé ouvert** : un chemin par lequel un
`measured` existe dans une base fraîche. Les deux formes possibles se contredisent chacune avec une
doctrine de ce dépôt (rejouer un run à chaque `make db` ; promouvoir un vecteur en `design`, ce qui
lui retire l'étiquette qui le fonde), donc c'est un **⚖️ à part** et pas une ligne de code.
`.agent/mesures.md#duree-cpu-44-2`.

## Origine

`.agent/roadmap.md` (lignes 137–154), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.

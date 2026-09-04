# ADR 0037 — Le cycle du plan — un plan est DÉRIVÉ de l'étude, puis confronté

**Date** : 2026-08-14
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-14-deriveur-de-playbook-v1.md`

## Contexte

La guideline en vigueur disait « un plan est déclaré, jamais dérivé », ce qui contredisait la stratégie de validation du projet (analyse → simulation → parties réelles).

## Décision

C'est la GUIDELINE qui cède, pas la stratégie : le plan d'un deck est dérivé de son étude, puis confronté dans l'ordre des trois temps, et tout écart corrige l'ÉTUDE.

## Conséquences

- Un plan dérivé est une HYPOTHÈSE, pas un verdict : choisir « la meilleure chaîne » sans boucle de confrontation reste interdit.
- Aucun seuil choisi : chaque valeur se trace à une mesure, ce qui rend un écart IMPUTABLE.
- La provenance devient plus importante, pas moins — un plan dérivé bouge quand l'étude bouge.
- `ChainCriteriaFactory` garde son contrat : résoudre une chaîne nommée, jamais de repli silencieux.

## Corps

**Le cycle du plan — guideline corrigée le 2026-08-14 (décision Raulnet, énoncée plusieurs fois
avant d'être enfin écrite ici).** La formule qui vivait dans cette section — « un plan est
déclaré, jamais dérivé » — contredisait la stratégie de validation du projet, et c'est la
guideline qui cède, pas la stratégie. Le plan d'un deck est **dérivé de son étude** (KPI,
inventaire de chaînes, synergies), puis **confronté** dans l'ordre des trois temps : à la
simulation d'abord (`riftbound:mulligan:measure`, `riftbound:mulligan:oracle`), aux parties
réelles ensuite (les snapshots) — et **tout écart corrige l'étude**, jamais les résultats. Une
analyse doit être confrontable avant d'être juste ; un plan aussi.

Ce que l'ancienne formule protégeait ne disparaît pas, il change de gardien :

- **un plan dérivé est une hypothèse, pas un verdict.** Choisir « la meilleure chaîne » *sans
  boucle de confrontation* reste interdit ; la choisir et la confronter est le projet lui-même.
  La différence est vérifiable : une hypothèse cite les mesures qui la fondent et celles qui
  l'ont validée, un verdict n'en cite aucune ;
- **aucun seuil choisi**, inchangé : chaque valeur d'un playbook dérivé se trace à une mesure
  (un KPI, une distribution de la baseline), jamais à un poids au goût — c'est ce qui rend un
  écart *imputable* quand la confrontation le montre ;
- **la provenance devient plus importante, pas moins** : un plan dérivé bouge quand l'étude
  bouge, donc le snapshot doit dire quel plan — et quelle version de l'étude — a réellement
  joué. Le contrat « le repli se lit dans la partie » (`.agent/database.md`) s'étend à la
  version du plan ;
- **`ChainCriteriaFactory` garde son contrat** : résoudre une chaîne nommée, jamais de repli
  silencieux. Ce qui change est *qui nomme* — la dérivation en amont, plus une main humaine.
  Son docblock cite l'ancienne doctrine et sera repris avec le dériveur.

## Origine

`.agent/plan-de-deck.md` (lignes 16–41), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.

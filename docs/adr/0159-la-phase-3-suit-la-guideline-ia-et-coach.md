# ADR 0159 — La phase 3 de la roadmap suit la guideline de l'IA et du coach ; le BehaviorTree n'est pas construit

**Date** : 2026-11-01
**Statut** : acceptée
**Décideur** : Raulnet (Q13 et les 45 fiches de l'étude validées le 2026-11-01 ; roadmap demandée le même jour)
**Task** : aucune — décision de cadrage, prise à la sortie de l'étude `docs/etude/` et avant la première task de la phase 3

## Contexte

La phase 3 de `.agent/roadmap.md` listait depuis l'origine un `BehaviorTree` à cinq priorités, un `AiEngine` et le
scripting Lua ; l'étude du livre *The Mathematics of Winning Positions* (douze unités, 45 fiches, 40 questions tranchées)
a produit une guideline écrite dans le dépôt, `docs/guideline-ia-coach.md`, dont le mécanisme de décision n'est pas un
arbre de comportement.

## Décision

La phase 3 de la roadmap suit la guideline `docs/guideline-ia-coach.md`, en six étapes (§14) ; le `BehaviorTree`,
l'`AiEngine` et le scripting Lua de la liste d'origine ne sont pas construits.

## Conséquences

- La décision du siège CPU est une **chaîne à quatre étages** (portes terminales, espace de décision `D(S)`, comparaison
  des lignes en cinq étages puis tirage à graine, profil de qualité qui explique) — guideline §7 ; une « priorité d'arbre »
  n'a pas d'endroit où vivre.
- Ce qui existe **reste** : le scorer linéaire et ses poids à provenance sont l'étage 4 de la comparaison ; le Playbook
  `formatVersion: 1` est englobé par la v2 ; les politiques par genre d'attente et `RiftboundSeatPolicyResolver` accueillent
  la chaîne comme une politique de plus (guideline §13).
- Trois passages de la doctrine écrite décrivent l'IA écartée et sont **à remplacer par ADR** à l'étape 0, jamais par
  édition silencieuse : `.agent/ai.md` (arbre, phase par numéro de tour, scorer en produit), `docs/PROJECT_GUIDELINES.md`
  §6 (« le game plan est un profil de poids ») et §8 (matrice de poids interpolée), §7 (moteur Maxn / Expectiminimax / PIMC)
  — guideline §11.2.
- `.agent/lua.md` reste ce qu'il est : une couche d'exécution des effets de cartes, non implémentée, distincte de la
  décision ; cette ADR n'en décide rien.

## Corps

`docs/guideline-ia-coach.md`, commit `fb461062`, §0 points 1 et 3, mot pour mot :

« **Le coach est le produit.** Le même code calcule en partie et explique en revue ; il n'existe pas de seconde
implémentation. Ce qui ne peut pas être expliqué ne peut pas être joué. »

« **La décision est une chaîne à quatre étages** : les portes terminales, l'espace de décision `D(S)`, la comparaison des
lignes en cinq étages puis un tirage à graine, et le profil de qualité qui explique sans décider. »

Et §11.2, première ligne du tableau, mot pour mot : « `.agent/ai.md` : un `BehaviorTree` à cinq priorités, une phase par
numéro de tour, un `CardScorer` en produit de modificateurs » → « la chaîne à quatre étages (§7) ; la phase par la position
et l'horloge (§6.3) ; le scorer linéaire existant **reste l'étage 4** et rien d'autre ».

La demande de Raulnet, 2026-11-01 : « *on passe à la roadmap* », après « *on passe à la guideline* » le même jour.

**Origine** : `docs/guideline-ia-coach.md` (commit `fb461062`) et conversation du 2026-11-01 ; consignée ici le jour même.

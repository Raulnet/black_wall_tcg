# ADR 0169 — Le découpage de E3 est validé A → F, ses treize ⚖️ sur leur recommandation

**Date** : 2026-11-10
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour le cadrage E3, tu peux écrire les fiches* », puis « *rédige les Task pour E3 et on lance les task une par une* », après lecture de `CADRAGE.md` : le découpage et les treize ⚖️ pris sur leur recommandation)
**Task** : `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` (le découpage proposé ; les cinquante-deux fiches `1.1` → `5.5` se cadrent dans ce dossier le même jour (le cadrage en annonçait cinquante : sa table en porte cinquante-deux, 18 + 19 + 7 + 3 + 5))

## Contexte

L'étape E3 de la phase 3 (l'évaluateur, guideline §14 point 3) a eu son découpage **proposé** le 2026-11-09
(`CADRAGE.md`, commit `a6991d36`), le jour de la fermeture de E2 : six blocs A → F, cinquante-deux tasks (annoncées « cinquante ») au grain de
l'ADR 0167, les ⚖️ n°7, n°8 et Q17 de la guideline et dix ⚖️ `E3-1` → `E3-10` que le découpage faisait apparaître,
chacun avec une recommandation. E3 est la première étape de la phase 3 qui peut changer une décision.

## Décision

Le découpage A (les lectures) → B (le mode et l'horloge) → C (l'évaluateur) → D (les portes et `D(S)`) → E (la
comparaison) → F (l'ancrage) est validé tel quel, et les treize ⚖️ sont tranchés sur leur recommandation.

## Conséquences

- **n°7 (guideline), les noms** : l'évaluateur est `StateEvaluator` et ses lecteurs, dans `Game/Decision/Evaluation/`,
  sous le test de frontière de E1 ; l'arbitre reste `Service/GameSetup/` (`RiftboundAdvanceSession`), étendu de
  `ChainViewFactory` et `TerminalSweep`, qui jouent des copies ; la politique est `ChainMainPhasePolicy` dans
  `Game/Decision/MainPhase/`, `behaviour` `chain:{profil}` ; les portes et la comparaison dans `Game/Decision/Chain/`.
  La phase de position s'appelle `PositionPhase`, jamais `Phase`. Rien au Core que `Term`, qui transporte sans lire.
- **n°8 (guideline), l'échelle** : ne se tranche pas au cadrage. E3 garde **0-10 à titre provisoire** avec des bandes
  nommées (1.9), livre l'outillage du test d'accord (2.19, 4.3) et ses positions (5.4) ; le passage à 0-5 se tranche
  **par un ADR sur la mesure de la 5.4** : deux relecteurs à plus d'un point d'écart sur une même position.
- **Q17, les positions de référence** : des parties jouées par Raulnet contre le CPU (`deck_plan`) dans l'application,
  sur les deux paires mesurées (Lux / Garen, Azir / Viktor) ; huit à douze positions réparties sur toute l'étendue de
  l'échelle, deux au moins par bande, extrémités comprises ; chacune gelée en fichier suivi (4.2) et classée à la main
  par Raulnet ; la seconde lecture est celle d'une seconde personne que Raulnet nomme, et tant qu'elle n'existe pas le
  test d'accord est en attente et dit. Les trois scénarios de `10-8-3` et la porte ouverte de la 5.3 comptent comme
  positions de référence. Écartés : CPU contre CPU, les VOD d'Utrecht (ADR 0166), Fable comme second relecteur.
- **E3-1** : la chaîne n'est pas le défaut. `chain:{profil}` est un `behaviour` nommé, `deck_plan` reste le défaut
  jusqu'à la confrontation (E5) ; chaque task rejoue `game:measure` identique graine par graine, et à partir de la 3.7
  une ligne de plus, chain contre `deck_plan` sur les deux paires, publiée sans verdict.
- **E3-2** : un étage dont la donnée est un aveu est muet et le dit — `D(S) = A(S)` avec `theta: unavailable` dans la
  trace, dominance pure sans classes d'importance, étage 3 muet. Aucune valeur par défaut nulle part ; les valeurs
  déclarées n'existent qu'en fixtures de test ; le dériveur n'écrit toujours rien.
- **E3-3** : les termes gardent le grain du lieu (un `Term` par lecture et par champ) ; le vecteur plat de l'étage 4
  reçoit une entrée par lecture, agrégée sur les lieux : cinq clefs à la place d'`on_board` (`base_units`,
  `battlefield_units`, `battlefield_might`, `battlefield_hidden`, `battlefield_deployed_gear`).
- **E3-4** : l'horloge est déclarée, jamais mesurée. Le temps atteint est un fait déclaré à la partie (une action de
  session ou l'option d'un scénario) ; le moteur compte le tour en cours puis trois tours et termine en 408.2.b ; l'état
  porte l'horloge (contrat 1.106 → 1.107) ; le serveur ne lit jamais l'heure ; une partie non chronométrée a une horloge
  inerte et dite.
- **E3-5** : sans portefeuille, un plan viable est un Play servi par l'index du deck du siège dont les préconditions de
  l'étape courante tiennent sur les faits publics ; le Play actif est le premier d'entre eux dans l'ordre du Playbook.
  E4 remplace cette lecture par insertion. Sur les 34 decks réels, ces termes sont `unavailable (no_play_served)`.
- **E3-6** : les dérivées entrent dans `PreconditionVariable` en une task (1.10), chacune avec son origine `derived`,
  son lecteur et sa case ; `Play.schema.json` passe en `formatVersion` 2, le lecteur lit les deux ; dès la première
  variable à case, `hidden_at_level` devient atteignable et le compilateur compile au niveau des cases du siège (3.2).
  Le contexte de jeu porte l'index du deck et la classification lus, jamais l'AST.
- **E3-7** : le tirage à graine est `RandomOperations::pickOne()` sous une opération clefée par le numéro de décision
  (`decision_tiebreak:{n}`) ; sous `DeclaredRandomOperations` (graine `null`) le recours est la première option de
  l'ordre de l'offre.
- **E3-8** : les portes 1 et 2 jouent sur des copies avec un adversaire qui passe (politique déclarée) ; l'audit de
  réponse dit s'il pouvait répondre ; la porte 2 ne lit que le plateau public adverse et rend *incertain* quand sa main
  pourrait l'ouvrir ; les bornes sont le but et le budget du tour, jamais un nombre de nœuds.
- **E3-9** : une position de référence est un fichier suivi : `Scenario.schema.json` 2 ajoute `from_state` (l'état gelé)
  et la bande de référence d'une position ; `riftbound:scenario:freeze` l'écrit depuis une session ; un v1 reste exact.
- **E3-10** : `session_decisions.detail` porte un sous-objet `versions` (`evaluator`, `belief`, `playbook`, `plays`,
  `classification`, `deckIndex`) plus `seed` et `boxes`, écrit par la seule politique qui lit ces données, absent sous
  `deck_plan` ; aucune colonne, aucun enum côté Core.
- L'ordre des tasks est celui des vagues (`1.1` → `5.5`), un seul agent à la fois ; chaque task rejoue les deux
  `riftbound:game:measure` et publie l'écart, qui doit être nul graine par graine sur toute l'étape ; `js-e2e-full`
  une fois, à la fermeture (5.5).

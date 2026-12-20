# ADR 0884 — Aucun LLM dans le dépôt ; un LLM extérieur peut interpréter les résultats publiés

**Date** : 2026-12-20
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-20) — rédigé par Fable
**Task** : aucune

## Contexte

L'étude `.local/studies/black_wall_tcg_studies.md` fait intervenir un LLM « traducteur » à deux endroits — raconter les résultats du mining et d'un matchup, traduire une phrase libre vers un vecteur cible — alors que le dépôt n'a plus aucun LLM dans le code qui tourne depuis le 2026-08-02.

## Décision

Aucun LLM n'entre dans le dépôt. Un LLM extérieur (Claude, Mistral ou un autre) peut être interrogé sur un lot de résultats que le dépôt a publié, pour les interpréter.

## Conséquences

- **La doctrine du dépôt n'est pas amendée** : le runtime reste non-LLM, et le chemin retiré le 2026-08-02 n'est pas réintroduit.
- **La sortie du coach reste son gabarit** *(lecture de Fable)* : reproductible, donc testable par scénario ; aucun texte généré ne la remplace.
- **Une demande exprimée en phrase libre n'est pas un besoin du dépôt** *(lecture de Fable)* : elle s'exprime dans le vocabulaire fermé, par un écran.
- **Un lot de résultats se suffit à lui-même** *(lecture de Fable)* : il porte ses graines, sa révision de règlement, son nombre de parties par cellule et le nombre de comparaisons faites, puisqu'un lecteur extérieur n'a que lui.
- **Ce qu'un LLM y lit est une hypothèse** *(lecture de Fable)* : elle n'entre dans le dépôt que par la voie de toute découverte, rejouée et confirmée par une mesure.

## Corps

Raulnet, 2026-12-20 :

> « On est d'accord, pas de LLM dans le repot. par contre un LLM comme claude/mistral au autre pourras être utiliser pour interprété les resultats. En gros je pourrais te demander via ce canal, que vois tu dans ce pull de résultat ? »

## Origine

Conversation du 2026-12-20, sans texte antérieur à recopier.

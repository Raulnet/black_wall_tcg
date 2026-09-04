# ADR 0014 — Le JS de la vue de partie est supprimé et repris interaction par interaction

**Date** : 2026-08-16
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

Les modules du plateau portaient de la logique métier — surlignage calculé à l'écran, modale de paiement qui pré-choisissait les runes, consommation directe de `legalActions`.

## Décision

On supprime tout le JS du boardgame et on reprend étape par étape, sur un principe unique : le JS rend et envoie un geste, il ne décide rien.

## Conséquences

- Le HTML et le CSS sont conservés intégralement — c'est le shell contre lequel les modules reviennent.
- Pas de légalité calculée dans le navigateur, pas de choix pré-fait.
- Les remontées au design que les anciens modules portaient restent valables : ce que le thème n'a pas, il ne l'a toujours pas.

## Corps

### ⚠️ 2026-08-16 — le JS de la vue de partie a été SUPPRIMÉ en entier

Décision de Raulnet, le soir : **on supprime tout le JS du boardgame et on reprend étape par
étape**. Le motif est que ces modules portaient trop de logique métier — surlignage des cartes
jouables calculé à l'écran, modale de paiement qui pré-choisissait les runes, consommation directe
de `legalActions`. Ils se réécrivent **interaction par interaction**, sur un principe unique : **le
JS rend et envoie un geste, il ne décide rien** — pas de légalité calculée dans le navigateur, pas
de choix pré-fait.

**Le HTML et le CSS sont conservés**, intégralement : le gabarit, ses crochets `data-*`, ses hôtes
vides, la modale de retour arrière, le thème et les `rb-bd-*.css`. C'est le shell contre lequel les
modules reviendront.

**Les paragraphes ci-dessous décrivent des modules qui n'existent plus** (`session-play.js`,
`session-highlight.js`, `session-drag.js` et les huit autres). Ils sont gardés **comme historique de
ce qui avait été appris**, pas comme description de l'écran courant — et les **remontées au design**
qu'ils portent restent valables : ce que le thème n'a pas, il ne l'a toujours pas.

## Origine

`.agent/plateau.md` (lignes 8–24), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.

# ADR 0089 — `/advance` fait UN seul pas : le navigateur donne le rythme, jamais la décision

**Date** : 2026-08-11
**Statut** : acceptée
**Décideur** : non nommé dans le texte d'origine (commit 4db59905)
**Task** : `— (antérieur aux dossiers de task ; commit 4db59905)`

## Contexte

La méthode bouclait côté serveur jusqu'à ce que la partie attende un humain, et l'écran n'animait qu'un résultat cumulé.

## Décision

`POST /api/sessions/{id}/advance` exécute un seul pas et le client rappelle tant qu'un pas revient.

## Conséquences

- La création et l'action n'avancent plus rien.
- Chaque pas écrit son propre snapshot, donc aucun `events[]` à côté.
- `step: null` n'est pas une erreur : le client lit `projection.awaiting` et `projection.advance`.
- La route exige un compte et un siège, sauf dans une partie sans siège humain.

## Corps

C'est la répartition de §12.12 poussée jusqu'au bout : **le navigateur donne le rythme, jamais la
décision**. Il ne choisit pas ce qui se passe, seulement quand le montrer. La méthode bouclait
autrefois côté serveur jusqu'à ce que la partie attende un humain, si bien qu'une réponse portait
plusieurs choses déjà faites et que l'écran ne pouvait animer que leur résultat cumulé.

Trois conséquences, toutes vérifiées par un test :

- **la création et l'action n'avancent plus rien.** Il n'y a qu'une façon de jouer un pas, sinon
  un `201` rendrait un état qui n'est ni celui du montage ni celui de la partie ;
- **chaque pas écrit son propre snapshot**, donc la suite des états *est* le flux que le replay
  rejouera. C'est ce qui permet de ne pas écrire d'`events[]` à côté, et donc de ne pas produire
  les deux structures que §12.12 interdit ;
- **`step: null` n'est pas une erreur** : le moteur n'a plus rien à faire seul. Le client lit alors
  `projection.awaiting` (qui attend-on ?) et `projection.advance` (reste-t-il un pas ?) — deux
  questions distinctes, `none` couvrant aussi bien « une tâche attend le moteur » que « la partie
  est finie ».

Tout ce bloc exige un compte, lectures comprises ; ce que celle-ci exige **en plus** est un
siège — sauf dans une partie qui n'en a aucun d'humain, la partie de mesure que personne ne
pourrait dérouler autrement.

## Origine

`.agent/routing.md` (lignes 214–233), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.

# ADR 0036 — Tout le bloc « session » demande un compte — lectures comprises

**Date** : 2026-08-16
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

La liste et la vue de partie étaient ouvertes aux visiteurs anonymes, au nom de « une partie jouée est un résultat de mesure, et ce projet publie ses mesures ».

## Décision

REVIREMENT : les lectures du bloc « session » demandent un compte, parce que ces écrans ont cessé d'être une publication pour devenir l'écran où l'on JOUE.

## Conséquences

- Un anonyme y recevait un plateau dont chaque geste allait se faire refuser par l'API — une porte ouverte sans lecteur.
- Le masquage par SIÈGE est inchangé : se connecter ouvre la porte, ça ne donne rien derrière.
- `/rules`, `/decks`, `/cards` et `/api/rules/…` restent publics — ce sont des publications.
- Le refus garde ses DEUX formes : `IsGranted` (redirection) pour un écran HTML, `401` JSON écrit à la main pour une route API.

## Corps

### Tout le bloc « session » demande un compte — lectures comprises

**C'est un REVIREMENT, daté et assumé (décision Raulnet, 2026-08-16 soir, à la reprise du
plateau).** Cette section disait « lire une partie est public : une partie jouée est un
résultat de mesure, et ce projet publie ses mesures », et la liste comme la vue de partie
étaient ouvertes aux visiteurs anonymes. Elles ne le sont plus.

Ce qui a changé n'est pas la doctrine de publication mais **ce que ces écrans sont devenus** :
`/sessions/{id}` n'est pas la publication d'une manche, c'est l'écran où on la **joue** — la
main, le glisser-déposer, le retour arrière. Un anonyme y recevait un plateau dont chaque
geste allait se faire refuser par l'API, et une projection de spectateur. Publier une mesure
reste un objectif du projet ; ce n'est simplement pas le travail d'un écran de jeu, et le lui
faire faire donnait une porte ouverte sans lecteur. `/sessions` a suivi la même porte : la
laisser ouverte pendant que la vue se ferme n'aurait donné qu'un catalogue de liens vers
`/login`.

**Ce que le revirement ne touche pas**, et c'est ce qui le garde petit :

- **le masquage par siège est inchangé.** Un compte connecté qui ne tient aucun siège voit
  exactement ce qu'un spectateur voyait — le siège seul donne une main (108.7, 128). Se
  connecter ouvre la porte, ça ne donne rien derrière ;
- **`state` reste servi brut à côté de `projection`** (décision task-09) ;
- **`/sessions` liste toujours TOUT**, y compris les parties des autres comptes et celles de
  `{jeu}:game:init` qui n'ont pas de joueur. Le filtre `?user=` reste un **critère**, jamais
  une garde — les cacher ferait de la liste une vue partielle sans le dire ;
- **les règles de siège des écritures** (« l'appelant doit tenir un siège, sauf partie sans
  siège humain ») ne bougent pas. La frontière entre lire et écrire a simplement changé de
  place : elle n'est plus dans l'authentification, elle est dans le **siège** ;
- **`/rules`, `/decks`, `/cards` et `/api/rules/…` restent publics.** Ce sont des
  publications, et rien de ce qui précède ne les concerne.

La **création** demandait déjà un compte, et sa raison n'a jamais été la protection d'une
écriture : un siège humain *est* un compte (`game_session_seats.user_id`), donc une partie
créée par un anonyme aurait un joueur que rien ne nomme. Elle a maintenant de la compagnie, et
le refus garde ses **deux formes** — c'est la seule chose à retenir en ajoutant une route ici :

## Origine

`.agent/routing.md` (lignes 61–95), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.

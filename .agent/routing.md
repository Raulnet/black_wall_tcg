# Routing et controllers

## Approche hybride Twig + API async

Le projet n'est pas une SPA. L'architecture est "thin shell" :
- Les controllers Twig rendent un shell HTML minimal avec les données d'initialisation
- Le JS charge les données dynamiques via des appels API asynchrones
- La session Symfony standard gère l'authentification (pas de JWT)

## Controllers Twig (`src/Controller/`)

Rendent uniquement la structure HTML et les données initiales via `data-*` attributes.
Aucune logique de jeu lourde — juste la récupération des données minimales pour le shell.

Le HTML rendu utilise Bootstrap 5.3 comme unique librairie de design — voir
`.agent/frontend.md`.

| Route              | Controller         | Description                    |
|--------------------|--------------------|--------------------------------|
| `GET /`            | HomeController     | Page d'accueil                 |
| `GET /cards`       | CardController     | Grille de cartes paginée       |
| `GET /cards/{id}`  | CardController     | Fiche d'une carte              |
| `GET /rules`       | RuleController     | Navigateur de règlement        |
| `GET /rules/{index}` | RuleController   | Fiche d'une règle (`103.2.b`)  |
| `GET /deck`        | DeckController     | Shell du deck builder          |
| `GET /game/{id}`   | GameController     | Shell de la partie             |
| `GET /replay/{id}` | ReplayController   | Shell d'analyse de partie      |

### Les vues collection filtrent par la query string

`/cards` et `/decks` lisent leurs critères dans la query string via un objet de filtre
dédié (`CardListFilter`, `DeckListFilter`) qui **valide contre ses propres listes
blanches** — c'est ce même objet qui fournit les `<option>` du formulaire, donc une clé de
tri inconnue ne peut jamais atteindre le query builder.

**Le règlement fait exception, et c'est délibéré.** `/rules` porte bien un `?game=`, mais le
jeu n'y est pas un critère : c'est l'identité du document. Le paramètre est optionnel et se
résout au seul jeu dont le règlement est chargé, pour que `/rules/103.2.b` reste l'URL
courte et citable que décrit `docs/getdesign.md` §12.6 — une règle se cite par son numéro,
jamais par un identifiant de ligne.

Conséquence recherchée : une liste filtrée est une URL partageable, et une page peut en
pré-sélectionner une autre par un simple lien — la fiche d'un jeu envoie vers
`/cards?game=1&set=3` (set déjà sélectionné) et `/decks?game=1`, sans une ligne de JS.
La pagination (`templates/_pagination.html.twig`) rejoue ces mêmes paramètres, sinon les
critères disparaîtraient dès la page 2.

## Controllers API (`src/Api/`)

Retournent exclusivement du JSON. Utilisés par le JS pour les interactions dynamiques.

| Route                                  | Méthode | Description                        |
|----------------------------------------|---------|------------------------------------|
| `/api/session`                         | POST    | Créer une partie                   |
| `/api/session/{id}/state`              | GET     | État courant de la partie          |
| `/api/session/{id}/action`             | POST    | Soumettre une action joueur        |
| `/api/session/{id}/decisions`          | GET     | Logs décisionnels IA               |
| `/api/rules/{gameSlug}/{index}`       | GET     | Une règle depuis son numéro        |
| `/api/deck/{id}/profile`              | GET     | Profil analysé d'un deck           |
| `/api/replay/{snapshotId}`            | GET     | Charger un snapshot                |
| `/api/replay/{snapshotId}/what-if`    | POST    | Simuler une décision alternative   |

## Format de réponse API

Succès :
```json
{
    "success": true, 
    "data": { ... }, 
    "meta": { ... }
}
```
Erreur :
```json
{ 
    "success": false, 
    "error": { 
        "code": "INVALID_ACTION", 
        "message": "..."
    }
}
```
## Règles

- Aucune logique de jeu dans les controllers — uniquement appel de services
- Les controllers API catchent les exceptions métier et les transforment en JSON
- Les routes API sont préfixées `/api/` et retournent toujours `application/json`
- Les routes Twig redirigent vers `/` si la session est expirée
- Les controllers respectent les limites de `.agent/conventions.md` (méthodes < 50
  lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10 dépendances par
  constructeur) — un controller trop chargé signale une action à déplacer dans un service

